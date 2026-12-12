<?php

namespace App\Http\Controllers\API\App;

use App\Http\Controllers\Controller;
use App\Models\AppSyncRequest;
use App\Models\CustomersTuli;
use App\Models\DailyExpense;
use App\Models\DailyExpenseTuli;
use App\Models\DailyExpenseTypeTuli;
use App\Models\InvoicesTuli;
use App\Models\ProductsTuli;
use App\Models\SalesTuli;
use App\Models\StoresTuli;
use App\Services\HardwareProfit;
use App\Services\HardwareSales;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hardware cashier screens of the staff app: cash sale, invoices, payments,
 * customers, daily expenses and Daily Profit. Answers have the same shape
 * as MbaoController, so the app uses one set of screens for both.
 * Hardware has one store and no End Day. Every write takes the app's uuid,
 * so a retry after a dropped connection never saves twice.
 */
class HardwareController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            abort_unless($user->role === 'Hardware' || $user->hasFullAccess(), 403, 'Only for Hardware. / Ni kwa Hardware tu.');
            abort_unless(StoresTuli::currentId() > 0, 403, 'No active hardware store. Ask an admin. / Hakuna stoo ya hardware iliyo hai. Muone msimamizi.');

            return $next($request);
        });
    }

    /* ----------------------------------------------------------- home */

    /** Home chart (?period=week|month|year) and today, with profit. */
    public function dashboard(Request $request)
    {
        $report = new HardwareProfit();
        $data = \App\Services\AppDashboard::build([fn ($from, $to) => $report->report($from, $to)], (string) $request->query('period', 'month'), true);
        $data['debt'] = (float) HardwareSales::invoices()->where('amount_remained', '>', 0)->where('status', '!=', 'Expired')->sum('amount_remained');

        return $data;
    }

    /* ------------------------------------------------------------ products */

    public function products(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $products = ProductsTuli::where('status', 'Active')
            ->where('store_id', StoresTuli::currentId())
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('product_name', 'like', "%$q%")->orWhere('barcode', $q)))
            ->orderByDesc(DB::raw('qty_remained > 0'))
            ->orderBy('product_name')
            ->limit(80)
            ->get();

        return ['products' => $products->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->product_name,
            'barcode' => $p->barcode,
            'price' => (float) $p->selling_price,
            'stock' => (float) $p->qty_remained,
            'unit' => $p->unit_of_measuer,
        ])->all()];
    }

    /* ----------------------------------------------------------- cash sale */

    public function cashSale(Request $request)
    {
        $data = $request->validate([
            'uuid' => ['nullable', 'string', 'max:64'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.price' => ['nullable', 'numeric', 'gt:0'],
            'received' => ['required', 'numeric', 'min:0'],
        ]);

        $user = Auth::user();
        if ($ref = AppSyncRequest::find_ref($user->id, $data['uuid'] ?? null, 'hw_cash_sale')) {
            return ['receipt' => HardwareSales::cashReceipt($ref), 'repeat' => true];
        }

        $receipt = HardwareSales::cashSale($user, $data['items'], (float) $data['received']);
        AppSyncRequest::remember($user->id, $data['uuid'] ?? null, 'hw_cash_sale', $receipt['id']);

        return ['receipt' => $receipt + ['received' => (float) $data['received'], 'change' => round((float) $data['received'] - $receipt['total'], 2)]];
    }

    // Today's cash sales (the cashier's own, all for admins).
    public function cashSalesToday()
    {
        $user = Auth::user();

        $rows = DB::table('sales_tuli as s')
            ->join('products_tuli as p', 'p.id', '=', 's.product_id')
            ->leftJoin('users as u', 'u.id', '=', 's.sold_by')
            ->where('s.customer_id', HardwareSales::WALK_IN_CUSTOMER)
            ->whereIn('s.status', HardwareSales::SOLD_STATUSES)
            ->where('s.company_id', $user->company_id)
            ->whereBetween('s.date_sold', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()])
            ->when(!$user->hasFullAccess(), fn ($q) => $q->where('s.sold_by', $user->id))
            ->groupBy('s.sold_by', 's.date_sold', 'u.first_name')
            ->orderByDesc('s.date_sold')
            ->get(['s.date_sold', 'u.first_name', DB::raw('MIN(s.id) as first_id'), DB::raw('COUNT(*) as items'), DB::raw('SUM(s.selling_price * s.quantity) as total')]);

        return [
            'sales' => $rows->map(fn ($r) => [
                'id' => (int) $r->first_id,
                'receipt' => 'HW-'.$r->first_id,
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
        SalesTuli::where('customer_id', HardwareSales::WALK_IN_CUSTOMER)
            ->whereIn('status', HardwareSales::SOLD_STATUSES)
            ->where('company_id', Auth::user()->company_id)
            ->findOrFail($id);

        return ['receipt' => HardwareSales::cashReceipt($id)];
    }

    /* ----------------------------------------------------------- customers */

    public function customers(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $customers = CustomersTuli::where('company_id', Auth::user()->company_id)
            ->where('id', '!=', HardwareSales::WALK_IN_CUSTOMER)
            ->where('status', 'Active')
            ->when($q !== '', fn ($query) => $this->matchCustomer($query, $q))
            ->orderBy('name')
            ->limit(100)
            ->get();

        $owing = HardwareSales::invoices()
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
        $existing = CustomersTuli::where('name', $name)->first();
        if ($existing) {
            if ($existing->company_id == Auth::user()->company_id && $existing->id != HardwareSales::WALK_IN_CUSTOMER) {
                return ['customer' => $this->customer($existing), 'existing' => true];
            }
            throw ValidationException::withMessages(['name' => 'A customer with this name is already registered. / Mteja wa jina hili ameshasajiliwa.']);
        }

        $customer = CustomersTuli::create([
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
            'store_id' => StoresTuli::currentId(),
        ]);

        return ['customer' => $this->customer($customer)];
    }

    /* ------------------------------------------------------------ invoices */

    public function invoices(Request $request)
    {
        $filter = $request->query('filter', 'unpaid');
        $q = trim((string) $request->query('q', ''));

        $query = HardwareSales::invoices()->with('customers_tuli')
            ->when($request->query('customer_id'), fn ($w, $id) => $w->where('customer_id', $id))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->whereHas('customers_tuli', fn ($c) => $c->where('name', 'like', "%$q%"))
                ->orWhere('id', (int) preg_replace('/\D/', '', $q))));

        match ($filter) {
            'pending' => $query->where('status', 'Pending'),
            'today' => $query->whereBetween('invoice_date', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()]),
            'all' => $query,
            default => $query->where('amount_remained', '>', 0)->where('status', '!=', 'Expired'),
        };

        $total = (clone $query)->sum('amount_remained');
        $invoices = $query->orderByDesc('id')->limit(100)->get();

        return ['invoices' => $invoices->map(fn ($i) => $this->invoice($i))->all(), 'total_remained' => (float) $total];
    }

    public function invoiceShow($id)
    {
        $invoice = HardwareSales::invoices()
            ->with(['customers_tuli', 'invoice_items_tuli.products_tuli', 'invoice_payment_details_tuli'])
            ->findOrFail($id);

        return ['invoice' => $this->invoice($invoice, true)];
    }

    public function createInvoice(Request $request)
    {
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
        if ($ref = AppSyncRequest::find_ref($user->id, $data['uuid'] ?? null, 'hw_invoice')) {
            return $this->invoiceShow($ref) + ['repeat' => true];
        }

        CustomersTuli::where('company_id', $user->company_id)->findOrFail($data['customer_id']);

        $items = array_map(fn ($i) => ['product_id' => $i['product_id'], 'qty' => $i['qty'], 'price' => $i['price'] ?? null], $data['items']);
        $invoice = HardwareSales::createInvoice($user, (int) $data['customer_id'], $items, (bool) ($data['confirm'] ?? true), (float) ($data['paid_now'] ?? 0));
        AppSyncRequest::remember($user->id, $data['uuid'] ?? null, 'hw_invoice', $invoice->id);

        return $this->invoiceShow($invoice->id);
    }

    /** Change a proforma (Pending invoice): its items, quantities and prices. */
    public function updateInvoice(Request $request, $id)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.price' => ['nullable', 'numeric', 'gt:0'],
        ]);
        HardwareSales::invoices()->findOrFail($id);
        $items = array_map(fn ($i) => ['product_id' => $i['product_id'], 'qty' => $i['qty'], 'price' => $i['price'] ?? null], $data['items']);
        HardwareSales::updateInvoice(Auth::user(), $id, $items);

        return $this->invoiceShow($id);
    }

    public function confirmInvoice($id)
    {
        HardwareSales::invoices()->findOrFail($id);
        HardwareSales::confirmInvoice($id);

        return $this->invoiceShow($id);
    }

    public function payInvoice(Request $request, $id)
    {
        $data = $request->validate([
            'uuid' => ['nullable', 'string', 'max:64'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ]);
        HardwareSales::invoices()->findOrFail($id);

        $user = Auth::user();
        if (AppSyncRequest::find_ref($user->id, $data['uuid'] ?? null, 'hw_payment')) {
            return $this->invoiceShow($id) + ['repeat' => true];
        }

        $payment = HardwareSales::pay($user, $id, (float) $data['amount']);
        AppSyncRequest::remember($user->id, $data['uuid'] ?? null, 'hw_payment', $payment->id);

        return $this->invoiceShow($id) + ['payment' => [
            'receipt' => $payment->receipt_number,
            'amount' => (float) $payment->amount_submitted,
            'date' => Carbon::parse($payment->date_payed)->format('d/m/Y H:i'),
        ]];
    }

    /* ------------------------------------------------------ daily expenses */

    public function expenses(Request $request)
    {
        $date = $this->date($request->query('date')) ?? Carbon::today();
        $user = Auth::user();

        $rows = DailyExpenseTuli::active()->with(['type', 'user'])
            ->where('store_id', StoresTuli::currentId())
            ->whereDate('expense_date', $date)
            ->orderByDesc('id')
            ->get();

        return [
            'date' => $date->toDateString(),
            'min_date' => $this->minExpenseDate()->toDateString(),
            'types' => DailyExpenseTypeTuli::where('company_id', $user->company_id)->where('status', 'Active')->orderBy('name')->get(['id', 'name']),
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
        $data = $request->validate([
            'uuid' => ['nullable', 'string', 'max:64'],
            'expense_type_id' => ['required', 'integer', 'exists:daily_expense_types_tuli,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_date' => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:'.$this->minExpenseDate()->toDateString()],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'expense_date.after_or_equal' => 'You can only record the last '.DailyExpense::BACKDATE_DAYS.' days. / Unaweza kurekodi siku '.DailyExpense::BACKDATE_DAYS.' zilizopita tu.',
            'expense_date.before_or_equal' => 'The date cannot be in the future. / Tarehe isiwe ya mbeleni.',
        ]);

        $user = Auth::user();
        if (!AppSyncRequest::find_ref($user->id, $data['uuid'] ?? null, 'hw_expense')) {
            $expense = DailyExpenseTuli::create([
                'expense_type_id' => $data['expense_type_id'],
                'amount' => $data['amount'],
                'expense_date' => $data['expense_date'] ?? Carbon::today()->toDateString(),
                'description' => $data['description'] ?? null,
                'store_id' => StoresTuli::currentId(),
                'company_id' => $user->company_id,
                'recorded_by' => $user->id,
                'status' => 'Active',
            ]);
            AppSyncRequest::remember($user->id, $data['uuid'] ?? null, 'hw_expense', $expense->id);
        }

        $request->query->set('date', $data['expense_date'] ?? null);

        return $this->expenses($request);
    }

    public function addExpenseType(Request $request)
    {
        $request->validate(['name' => ['required', 'string', 'max:200']]);

        $type = DailyExpenseTypeTuli::firstOrCreate(
            ['name' => strtoupper(trim($request->name)), 'company_id' => Auth::user()->company_id],
            ['status' => 'Active', 'created_by' => Auth::id()]
        );

        return ['type' => ['id' => $type->id, 'name' => $type->name]];
    }

    public function deleteExpense(Request $request, $id)
    {
        $expense = DailyExpenseTuli::active()->where('store_id', StoresTuli::currentId())->findOrFail($id);
        abort_unless($expense->canBeChangedBy(Auth::user()), 403, 'You can only delete your own entries on the same day. / Unaweza kufuta zako tu, siku ileile.');

        $expense->update(['status' => 'Deleted']);
        $request->query->set('date', $expense->expense_date ? Carbon::parse($expense->expense_date)->toDateString() : null);

        return $this->expenses($request);
    }

    /* -------------------------------------------------------- daily profit */

    // ?from=&to= (default: this month); ?day= adds that day's products and expenses.
    public function profit(Request $request)
    {
        $from = $this->date($request->query('from')) ?? Carbon::now()->startOfMonth();
        $to = $this->date($request->query('to')) ?? Carbon::today();
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366);
        }

        $profit = new HardwareProfit();
        $data = $profit->report($from, $to);

        if ($day = $this->date($request->query('day'))) {
            $data['day'] = ['date' => $day->toDateString()] + $profit->day($day->toDateString());
        }

        return $data;
    }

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

        return (new HardwareProfit())->topSummary($from, $to);
    }

    /* ------------------------------------------------------------- helpers */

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

    private function customer(CustomersTuli $c, $owing = 0)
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

    private function invoice(InvoicesTuli $i, $full = false)
    {
        $customer = $i->customers_tuli;
        $data = [
            'id' => $i->id,
            'number' => 'OP000'.$i->id.'/025',
            'date' => optional($i->invoice_date)->format('d/m/Y H:i'),
            'customer' => optional($customer)->name,
            'customer_id' => $i->customer_id,
            'status' => $i->status,
            'total' => (float) $i->total_invoice_amount,
            'paid' => (float) $i->amount_paid,
            'remained' => (float) $i->amount_remained,
            'age_days' => $i->invoice_date ? Carbon::parse($i->invoice_date)->startOfDay()->diffInDays(Carbon::today()) : null,
        ];

        if ($full) {
            $data['customer_phone'] = optional($customer)->phone ? '0'.ltrim($customer->phone, '0') : null;
            $data['customer_whatsapp'] = optional($customer)->phone ? '255'.ltrim(preg_replace('/\D/', '', $customer->phone), '0') : null;
            // Signed PDF link (30 days) the app downloads to share on WhatsApp.
            $data['pdf_url'] = URL::temporarySignedRoute('hardware-invoice-pdf', now()->addDays(30), ['id' => $i->id]);
            $data['items'] = $i->invoice_items_tuli->map(fn ($it) => [
                'name' => optional($it->products_tuli)->product_name,
                // For editing a proforma in the app (same fields as the product picker).
                'product_id' => $it->product_id,
                'normal_price' => (float) optional($it->products_tuli)->selling_price,
                'stock' => (float) optional($it->products_tuli)->qty_remained,
                'unit' => optional($it->products_tuli)->unit_of_measuer,
                'qty' => (float) $it->qty,
                'price' => (float) $it->price,
                'total' => (float) $it->qty * (float) $it->price,
            ])->all();
            $data['payments'] = $i->invoice_payment_details_tuli->sortByDesc('id')->map(fn ($p) => [
                'receipt' => $p->receipt_number,
                'amount' => (float) $p->amount_submitted,
                'date' => Carbon::parse($p->date_payed)->format('d/m/Y H:i'),
                'by' => $p->payer_id,
            ])->values()->all();
        }

        return $data;
    }
}
