<?php

namespace App\Http\Controllers\API\App;

use App\Http\Controllers\Controller;
use App\Http\Livewire\SalesManagement\QuickSale;
use App\Models\AppSyncRequest;
use App\Models\BankDeposist;
use App\Models\Customer;
use App\Models\DailyExpense;
use App\Models\DailyExpenseType;
use App\Models\DayClosure;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Services\ExcessGoods;
use App\Services\MbaoDay;
use App\Services\MbaoSales;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mbao cashier screens of the staff app (Phase 2): cash sale, invoices,
 * payments, customers, daily expenses, End Day and bank deposits.
 * Same rules as the portal: the user's current store only, and after End
 * Day a Mbao cashier can only look until 06:00 (admins are never locked).
 * Every write takes the app's own uuid, so a retry after a dropped
 * connection returns the first result instead of saving twice.
 */
class MbaoController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            abort_unless($user->role === 'Mbao' || $user->hasFullAccess(), 403, 'Only for Mbao. / Ni kwa Mbao tu.');
            abort_unless(Store::currentId(), 403, 'You have no store assigned. Ask an admin. / Hujapangiwa stoo. Muone msimamizi.');

            return $next($request);
        });
    }

    /* ----------------------------------------------------------- home */

    /** Home chart (?period=week|month|year) and today; profit for admins only. */
    public function dashboard(Request $request)
    {
        $report = new \App\Http\Controllers\Stock\ProfitReportController();
        $data = \App\Services\AppDashboard::build([fn ($from, $to) => $report->report($from, $to)], (string) $request->query('period', 'month'), Auth::user()->hasFullAccess());
        $data['debt'] = (float) Invoice::forCurrentStore()->where('amount_remained', '>', 0)->where('status', '!=', 'Expired')->sum('amount_remained');

        return $data;
    }

    /* ------------------------------------------------------------ products */

    public function products(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $products = Product::where('status', 'Active')
            ->where('store_id', Store::currentId())
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('product_name', 'like', "%$q%")->orWhere('barcode', $q)))
            ->orderByDesc(DB::raw('qty_remained > 0'))
            ->orderBy('product_name')
            ->limit(80)
            ->get();

        $yard = ExcessGoods::yardQty($products->pluck('id'));

        return ['products' => $products->map(fn ($p) => $this->product($p) + ['in_yard' => $yard[$p->id] ?? 0])->all()];
    }

    /* ----------------------------------------------------------- cash sale */

    public function cashSale(Request $request)
    {
        $this->ensureDayOpen();
        $data = $request->validate([
            'uuid' => ['nullable', 'string', 'max:64'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.price' => ['nullable', 'numeric', 'gt:0'],
            'received' => ['required', 'numeric', 'min:0'],
        ]);

        $user = Auth::user();
        if ($ref = AppSyncRequest::find_ref($user->id, $data['uuid'] ?? null, 'mbao_cash_sale')) {
            return ['receipt' => MbaoSales::cashReceipt($ref), 'repeat' => true];
        }

        $receipt = MbaoSales::cashSale($user, $data['items'], (float) $data['received']);
        AppSyncRequest::remember($user->id, $data['uuid'] ?? null, 'mbao_cash_sale', $receipt['id']);

        return ['receipt' => $receipt + ['received' => (float) $data['received'], 'change' => round((float) $data['received'] - $receipt['total'], 2)]];
    }

    // Today's cash sales of this store (the cashier's own, all for admins).
    public function cashSalesToday()
    {
        $user = Auth::user();

        $rows = DB::table('sales as s')
            ->join('products as p', 'p.id', '=', 's.product_id')
            ->leftJoin('users as u', 'u.id', '=', 's.sold_by')
            ->where('s.customer_id', QuickSale::WALK_IN_CUSTOMER)
            ->whereIn('s.status', QuickSale::SOLD_STATUSES)
            ->where('p.store_id', Store::currentId())
            ->whereBetween('s.date_sold', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()])
            ->when(!$user->hasFullAccess(), fn ($q) => $q->where('s.sold_by', $user->id))
            ->groupBy('s.sold_by', 's.date_sold', 'u.first_name')
            ->orderByDesc('s.date_sold')
            ->get(['s.date_sold', 'u.first_name', DB::raw('MIN(s.id) as first_id'), DB::raw('COUNT(*) as items'), DB::raw('SUM(s.selling_price * s.quantity) as total')]);

        return [
            'sales' => $rows->map(fn ($r) => [
                'id' => (int) $r->first_id,
                'receipt' => 'QUICK-'.$r->first_id,
                'time' => Carbon::parse($r->date_sold)->format('H:i'),
                'items' => (int) $r->items,
                'total' => (float) $r->total,
                'by' => $r->first_name,
            ])->all(),
            'total' => (float) $rows->sum('total'),
        ];
    }

    public function cashReceipt($id)
    {
        $sale = Sale::where('customer_id', QuickSale::WALK_IN_CUSTOMER)->whereIn('status', QuickSale::SOLD_STATUSES)->findOrFail($id);
        abort_unless(optional($sale->product)->store_id == Store::currentId(), 404);

        return ['receipt' => MbaoSales::cashReceipt($sale->id)];
    }

    /* ----------------------------------------------------------- customers */

    public function customers(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $customers = Customer::where('store_id', Store::currentId())
            ->where('status', 'Active')
            ->when($q !== '', fn ($query) => $this->matchCustomer($query, $q))
            ->orderBy('name')
            ->limit(100)
            ->get();

        $owing = Invoice::forCurrentStore()
            ->whereIn('customer_id', $customers->pluck('id'))
            ->where('amount_remained', '>', 0)
            ->groupBy('customer_id')
            ->selectRaw('customer_id, SUM(amount_remained) as owing')
            ->toBase()
            ->pluck('owing', 'customer_id');

        return ['customers' => $customers->map(fn ($c) => $this->customer($c, (float) ($owing[$c->id] ?? 0)))->all()];
    }

    // Name contains the text; phone too, but only when the text has digits
    // (an empty phone pattern matched every customer, so search did nothing).
    protected function matchCustomer($query, $q)
    {
        $digits = ltrim(preg_replace('/\D/', '', $q), '0');

        return $query->where(function ($w) use ($q, $digits) {
            $w->where('name', 'like', '%'.$q.'%');
            if ($digits !== '') {
                $w->orWhere('phone', 'like', '%'.$digits.'%');
            }
        });
    }

    public function addCustomer(Request $request)
    {
        $this->ensureDayOpen();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:20'],
            'tin' => ['nullable', 'string', 'max:50'],
            'vrn' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:150'],
            'physical_addres' => ['nullable', 'string', 'max:200'],
        ]);

        $name = trim(preg_replace('/\s+/', ' ', $data['name']));
        // Stored like the portal: digits without the leading 0 / 255.
        $phone = isset($data['phone']) ? preg_replace('/^(255|0)/', '', preg_replace('/\D/', '', $data['phone'])) : null;

        // Same rule as the portal: one customer per name.
        $existing = Customer::where('name', $name)->first();
        if ($existing) {
            if ($existing->store_id == Store::currentId()) {
                return ['customer' => $this->customer($existing), 'existing' => true];
            }
            throw ValidationException::withMessages(['name' => 'A customer with this name is already registered at another store. / Mteja wa jina hili ameshasajiliwa stoo nyingine.']);
        }

        $customer = Customer::create([
            'name' => $name,
            'tin' => $data['tin'] ?? null,
            'vrn' => $data['vrn'] ?? null,
            'phone' => $phone ?: null,
            'email' => $data['email'] ?? null,
            'physical_addres' => $data['physical_addres'] ?? null,
            'company_id' => (int) Auth::user()->company_id,
            'status' => 'Active',
            'created_at' => now(),
            'created_by' => Auth::id(),
            'store_id' => Store::currentId(),
        ]);

        return ['customer' => $this->customer($customer)];
    }

    /* ------------------------------------------------------------ invoices */

    public function invoices(Request $request)
    {
        $filter = $request->query('filter', 'unpaid');
        $q = trim((string) $request->query('q', ''));

        $query = Invoice::forCurrentStore()->with('customer')
            ->withCount(['invoice_items as goods_left' => fn ($w) => $w->where('qty_uncollected', '>', 0)])
            ->when($request->query('customer_id'), fn ($w, $id) => $w->where('customer_id', $id))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->whereHas('customer', fn ($c) => $c->where('name', 'like', "%$q%"))
                ->orWhere('id', (int) preg_replace('/\D/', '', $q))));

        match ($filter) {
            'pending' => $query->where('status', 'Pending'),
            'today' => $query->whereBetween('invoice_date', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()]),
            'all' => $query,
            'excess' => $query->whereIn('status', ExcessGoods::STATUSES)->whereHas('invoice_items', fn ($w) => $w->where('qty_uncollected', '>', 0)),
            default => $query->where('amount_remained', '>', 0)->where('status', '!=', 'Expired'),
        };

        $total = (clone $query)->sum('amount_remained');
        $invoices = $query->orderByDesc('id')->limit(100)->get();

        return ['invoices' => $invoices->map(fn ($i) => $this->invoice($i))->all(), 'total_remained' => (float) $total];
    }

    public function invoiceShow($id)
    {
        $invoice = Invoice::forCurrentStore()->with(['customer', 'invoice_items.product', 'invoice_payment_details'])->findOrFail($id);

        return ['invoice' => $this->invoice($invoice, true)];
    }

    public function createInvoice(Request $request)
    {
        $this->ensureDayOpen();
        $data = $request->validate([
            'uuid' => ['nullable', 'string', 'max:64'],
            'customer_id' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.price' => ['nullable', 'numeric', 'gt:0'],
            'confirm' => ['boolean'],
            'paid_now' => ['nullable', 'numeric', 'min:0'],
        ]);

        $user = Auth::user();
        if ($ref = AppSyncRequest::find_ref($user->id, $data['uuid'] ?? null, 'mbao_invoice')) {
            return $this->invoiceShow($ref) + ['repeat' => true];
        }

        Customer::where('store_id', Store::currentId())->findOrFail($data['customer_id']);

        $items = array_map(fn ($i) => ['product_id' => $i['product_id'], 'qty' => $i['qty'], 'price' => $i['price'] ?? null], $data['items']);
        $invoice = MbaoSales::createInvoice($user, (int) $data['customer_id'], $items, (bool) ($data['confirm'] ?? true), (float) ($data['paid_now'] ?? 0));
        AppSyncRequest::remember($user->id, $data['uuid'] ?? null, 'mbao_invoice', $invoice->id);

        return $this->invoiceShow($invoice->id);
    }

    /** Change a proforma (Pending invoice): its items, quantities and prices. */
    public function updateInvoice(Request $request, $id)
    {
        $this->ensureDayOpen();
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.price' => ['nullable', 'numeric', 'gt:0'],
        ]);
        Invoice::forCurrentStore()->findOrFail($id);
        $items = array_map(fn ($i) => ['product_id' => $i['product_id'], 'qty' => $i['qty'], 'price' => $i['price'] ?? null], $data['items']);
        MbaoSales::updateInvoice(Auth::user(), $id, $items);

        return $this->invoiceShow($id);
    }

    public function confirmInvoice($id)
    {
        $this->ensureDayOpen();
        Invoice::forCurrentStore()->findOrFail($id);
        MbaoSales::confirmInvoice($id);

        return $this->invoiceShow($id);
    }

    public function payInvoice(Request $request, $id)
    {
        $this->ensureDayOpen();
        $data = $request->validate([
            'uuid' => ['nullable', 'string', 'max:64'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);
        Invoice::forCurrentStore()->findOrFail($id);

        $user = Auth::user();
        if (AppSyncRequest::find_ref($user->id, $data['uuid'] ?? null, 'mbao_payment')) {
            return $this->invoiceShow($id) + ['repeat' => true];
        }

        $payment = MbaoSales::pay($user, $id, (float) $data['amount']);
        AppSyncRequest::remember($user->id, $data['uuid'] ?? null, 'mbao_payment', $payment->id);

        return $this->invoiceShow($id) + ['payment' => [
            'receipt' => $payment->receipt_number,
            'amount' => (float) $payment->amount_submitted,
            'date' => Carbon::parse($payment->date_payed)->format('d/m/Y H:i'),
        ]];
    }

    /**
     * Excess: goods the customer has not taken yet. Either
     * {items: [{item_id, qty_left}]} or {all_taken: true}.
     */
    public function invoiceGoods(Request $request, $id)
    {
        $this->ensureDayOpen();
        $data = $request->validate([
            'all_taken' => ['boolean'],
            'items' => ['required_without:all_taken', 'array', 'max:100'],
            'items.*.item_id' => ['required', 'integer'],
            'items.*.qty_left' => ['required', 'numeric', 'min:0'],
        ]);
        Invoice::forCurrentStore()->findOrFail($id);

        if ($data['all_taken'] ?? false) {
            ExcessGoods::releaseAll(Auth::user(), $id);
        } else {
            $left = collect($data['items'])->mapWithKeys(fn ($i) => [(int) $i['item_id'] => (float) $i['qty_left']])->all();
            ExcessGoods::set(Auth::user(), $id, $left);
        }

        return $this->invoiceShow($id);
    }

    /** Excess list of this store: every invoice with goods still in the yard. */
    public function excess()
    {
        return ExcessGoods::outstanding([Store::currentId()]) + ExcessGoods::movesOn(Store::currentId());
    }

    /* ------------------------------------------------------ daily expenses */

    public function expenses(Request $request)
    {
        $date = $this->date($request->query('date')) ?? Carbon::today();
        $user = Auth::user();

        $rows = DailyExpense::active()->with(['type', 'user'])
            ->where('store_id', Store::currentId())
            ->whereDate('expense_date', $date)
            ->orderByDesc('id')
            ->get();

        return [
            'date' => $date->toDateString(),
            'min_date' => $this->minExpenseDate()->toDateString(),
            'types' => DailyExpenseType::where('company_id', $user->company_id)->where('status', 'Active')->orderBy('name')->get(['id', 'name']),
            'expenses' => $rows->map(fn ($e) => [
                'id' => $e->id,
                'type_id' => $e->expense_type_id,
                'type' => optional($e->type)->name,
                'amount' => (float) $e->amount,
                'description' => $e->description,
                'by' => optional($e->user)->first_name,
                'time' => Carbon::parse($e->created_at)->format('H:i'),
                'can_change' => $e->canBeChangedBy($user),
            ])->all(),
            'total' => (float) $rows->sum('amount'),
        ];
    }

    public function addExpense(Request $request)
    {
        $this->ensureDayOpen();
        $data = $request->validate([
            'uuid' => ['nullable', 'string', 'max:64'],
            'expense_type_id' => ['required', 'integer', 'exists:daily_expense_types,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_date' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:'.$this->minExpenseDate()->toDateString()],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'expense_date.after_or_equal' => 'You can only record the last '.DailyExpense::BACKDATE_DAYS.' days. / Unaweza kurekodi siku '.DailyExpense::BACKDATE_DAYS.' zilizopita tu.',
            'expense_date.before_or_equal' => 'The date cannot be in the future. / Tarehe isiwe ya mbeleni.',
        ]);

        $user = Auth::user();
        if (!AppSyncRequest::find_ref($user->id, $data['uuid'] ?? null, 'mbao_expense')) {
            $expense = DailyExpense::create([
                'expense_type_id' => $data['expense_type_id'],
                'amount' => $data['amount'],
                'expense_date' => $data['expense_date'] ?? Carbon::today()->toDateString(),
                'description' => $data['description'] ?? null,
                'store_id' => Store::currentId(),
                'company_id' => $user->company_id,
                'recorded_by' => $user->id,
                'status' => 'Active',
            ]);
            AppSyncRequest::remember($user->id, $data['uuid'] ?? null, 'mbao_expense', $expense->id);
        }

        $request->query->set('date', $data['expense_date'] ?? null);

        return $this->expenses($request);
    }

    public function addExpenseType(Request $request)
    {
        $this->ensureDayOpen();
        $request->validate(['name' => ['required', 'string', 'max:200']]);

        $type = DailyExpenseType::firstOrCreate(
            ['name' => strtoupper(trim($request->name)), 'company_id' => Auth::user()->company_id],
            ['status' => 'Active', 'created_by' => Auth::id()]
        );

        return ['type' => ['id' => $type->id, 'name' => $type->name]];
    }

    public function deleteExpense(Request $request, $id)
    {
        $this->ensureDayOpen();
        $expense = DailyExpense::active()->where('store_id', Store::currentId())->findOrFail($id);
        abort_unless($expense->canBeChangedBy(Auth::user()), 403, 'You can only delete your own entries, and only before End Day. / Unaweza kufuta zako tu, kabla ya kufunga siku.');

        $expense->update(['status' => 'Deleted']);
        $request->query->set('date', $expense->expense_date ? Carbon::parse($expense->expense_date)->toDateString() : null);

        return $this->expenses($request);
    }

    /* ------------------------------------------------------ End Day, bank */

    public function day()
    {
        $day = new MbaoDay();
        $figures = $day->figures();
        $num = fn ($v) => (float) str_replace(',', '', $v);
        $s = $figures['summary'];

        return [
            'store' => $figures['store'],
            'date' => $figures['date'],
            'closed' => (bool) $figures['lock'],
            'lock' => $figures['lock'],
            'can_reopen' => Auth::user()->hasFullAccess(),
            'figures' => [
                'paid_today' => $num($s['paid_amount']),
                'generated_today' => $num($s['generated_amount']),
                'unpaid_today' => $num($s['unpaid_amount']),
                'unpaid_all' => $num($s['unpaid_overall']),
                'daily_expenses' => $num($s['daily_today']),
                'inventory_expenses' => $num($s['expenses_today']),
                'balance' => (float) $s['balance_today_raw'],
                'deposited' => $num($s['deposited_today']),
                'to_deposit' => (float) $s['to_deposit_raw'],
                'stock_value' => $num($s['sumProduct']),
            ],
            'expenses_by_type' => $figures['daily_by_type'],
            'banks' => $day->bankSuggestions(),
            'deposits' => $day->deposits(10),
            'excess' => ExcessGoods::dayReport(Store::currentId()),
        ];
    }

    public function endDay(Request $request)
    {
        $user = Auth::user();
        $request->validate(['uuid' => ['nullable', 'string', 'max:64']]);

        $day = new MbaoDay();
        $storeId = $day->storeIdNow();
        $closure = DayClosure::activeLock($storeId);

        if (!$closure) {
            $closure = DB::transaction(function () use ($day, $storeId) {
                // One closing per store at a time, even if two phones press together.
                Store::whereKey($storeId)->lockForUpdate()->first();

                return DayClosure::activeLock($storeId) ?? $day->closeDay();
            });
        }

        return $this->day() + ['closure_id' => $closure->id, 'closed_by' => optional($closure->closer)->first_name ?? $user->first_name];
    }

    public function reopenDay()
    {
        abort_unless(Auth::user()->hasFullAccess(), 403);
        $lock = DayClosure::activeLock(Store::currentId());
        if ($lock) {
            $lock->update(['status' => 'Reopened', 'reopened_by' => Auth::id(), 'reopened_at' => Carbon::now()]);
        }

        return $this->day();
    }

    public function deposit(Request $request)
    {
        $this->ensureDayOpen();
        $user = Auth::user();

        $request->merge(['amount' => str_replace(',', '', (string) $request->input('amount'))]);
        $data = $request->validate([
            'uuid' => ['nullable', 'string', 'max:64'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'bank' => ['required', 'string', 'max:100'],
            'account' => ['required', 'string', 'max:100'],
            'slips' => ['required', 'array', 'min:1', 'max:5'],
            'slips.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'slips.required' => 'Attach a photo of the bank slip. / Weka picha ya risiti ya benki.',
            'slips.*.mimes' => 'Slips must be JPG, PNG or PDF. / Risiti iwe JPG, PNG au PDF.',
            'slips.*.max' => 'Each slip must be 5 MB or smaller. / Kila risiti isizidi MB 5.',
        ]);

        if (AppSyncRequest::find_ref($user->id, $data['uuid'] ?? null, 'mbao_deposit')) {
            return $this->day() + ['repeat' => true];
        }

        $day = new MbaoDay();
        $left = $day->leftToDeposit();
        $amount = round((float) $data['amount'], 2);

        if ($left <= 0) {
            throw ValidationException::withMessages(['amount' => 'There is no balance left to deposit today. / Hakuna salio la kuweka benki leo.']);
        }
        if ($amount > $left + 0.001) {
            throw ValidationException::withMessages(['amount' => 'You can deposit at most '.number_format($left, 2).' today. / Unaweza kuweka hadi '.number_format($left, 2).' leo.']);
        }

        $deposit = BankDeposist::create([
            'bank_name' => trim($data['bank']),
            'account_number' => trim($data['account']),
            'deposited_amount' => $amount,
            'deposited_by' => $user->id,
            'status' => 'Pending',
            'deposited_date' => Carbon::now(),
            'deposit_origin' => 'Mbao daily balance '.Carbon::today()->format('d/m/Y').' (app)',
            'source' => BankDeposist::SOURCE_MBAO,
            'store_id' => $day->storeIdNow(),
            'balance_date' => Carbon::today()->toDateString(),
            'created_at' => Carbon::now(),
        ]);

        foreach ($request->file('slips', []) as $slip) {
            $deposit->files()->create(['file_path' => $slip->store('bank_deposits', 'public')]);
        }
        AppSyncRequest::remember($user->id, $data['uuid'] ?? null, 'mbao_deposit', $deposit->id);

        return $this->day() + ['deposit_id' => $deposit->id];
    }

    /* ------------------------------------------------------------- helpers */

    /** Most sold and most profitable products (same numbers as the portal's Top Products). */
    public function topProducts(Request $request)
    {
        $from = $this->date($request->query('from')) ?? Carbon::now()->startOfMonth();
        $to = $this->date($request->query('to')) ?? Carbon::today();
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366);
        }

        return (new \App\Http\Controllers\Stock\ProfitReportController())->topSummary($from, $to);
    }

    private function ensureDayOpen()
    {
        $lock = DayClosure::lockFor(Auth::user());
        abort_if($lock, 423, 'The day is closed (End Day). You can work again after '.optional($lock)->locked_until?->format('H:i').'. / Siku imefungwa. Utaendelea baada ya saa '.optional($lock)->locked_until?->format('H:i').'.');
    }

    private function minExpenseDate()
    {
        return Auth::user()->hasFullAccess() ? Carbon::create(2000, 1, 1) : Carbon::today()->subDays(DailyExpense::BACKDATE_DAYS);
    }

    private function date($value)
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function product(Product $p)
    {
        return [
            'id' => $p->id,
            'name' => $p->product_name,
            'barcode' => $p->barcode,
            'price' => (float) $p->selling_price,
            'stock' => (float) $p->qty_remained,
            'unit' => $p->unit_of_measuer,
        ];
    }

    private function customer(Customer $c, $owing = 0)
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'phone' => $c->phone ? '0'.ltrim($c->phone, '0') : null,
            'whatsapp' => $c->phone ? '255'.ltrim(preg_replace('/\D/', '', $c->phone), '0') : null,
            'tin' => $c->tin,
            'address' => $c->physical_addres,
            'owing' => (float) $owing,
        ];
    }

    private function invoice(Invoice $i, $full = false)
    {
        $data = [
            'id' => $i->id,
            'number' => 'OP000'.$i->id.'/025',
            'date' => optional($i->invoice_date)->format('d/m/Y H:i'),
            'customer' => optional($i->customer)->name,
            'customer_id' => $i->customer_id,
            'status' => $i->status,
            'total' => (float) $i->total_invoice_amount,
            'paid' => (float) $i->amount_paid,
            'remained' => (float) $i->amount_remained,
            'age_days' => $i->invoice_date ? Carbon::parse($i->invoice_date)->startOfDay()->diffInDays(Carbon::today()) : null,
            // Paid-for goods still in the yard (Excess).
            'goods_left' => isset($i->goods_left) ? $i->goods_left > 0 : $i->invoice_items->contains(fn ($it) => $it->qty_uncollected > 0),
        ];

        if ($full) {
            $data['customer_phone'] = optional($i->customer)->phone ? '0'.ltrim($i->customer->phone, '0') : null;
            $data['customer_whatsapp'] = optional($i->customer)->phone ? '255'.ltrim(preg_replace('/\D/', '', $i->customer->phone), '0') : null;
            // Same public link as the QR code printed on the invoice.
            $data['pdf_url'] = route('free-quotation-download', $i->id);
            $data['items'] = $i->invoice_items->map(fn ($it) => [
                'name' => optional($it->product)->product_name,
                // For editing a proforma in the app (same fields as the product picker).
                'product_id' => $it->product_id,
                'normal_price' => (float) optional($it->product)->selling_price,
                'stock' => (float) optional($it->product)->qty_remained,
                'unit' => optional($it->product)->unit_of_measuer,
                'qty' => (float) $it->qty,
                'price' => (float) $it->price,
                'total' => (float) $it->qty * (float) $it->price,
                'item_id' => $it->id,
                'qty_left' => (float) $it->qty_uncollected,
            ])->all();
            $data['can_hold_goods'] = in_array($i->status, ExcessGoods::STATUSES, true);
            $data['excess'] = ExcessGoods::forInvoice($i);
            $data['payments'] = $i->invoice_payment_details->sortByDesc('id')->map(fn ($p) => [
                'receipt' => $p->receipt_number,
                'amount' => (float) $p->amount_submitted,
                'date' => Carbon::parse($p->date_payed)->format('d/m/Y H:i'),
                'by' => $p->payer_id,
            ])->values()->all();
        }

        return $data;
    }
}
