<?php

namespace App\Services;

use App\Http\Controllers\Stock\ProfitReportController;
use App\Models\BankDeposist;
use App\Models\DayClosure;
use App\Models\Invoice;
use App\Models\InvoicesTuli;
use App\Models\Product;
use App\Models\ProductsTuli;
use App\Models\Store;
use App\Models\StoresTuli;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The owner's 360° view for the staff app (admins): Mbao (every store),
 * Hardware and Trucks side by side, each store's day, and what needs the
 * owner's attention. Every number comes from the code the portal already
 * uses (Daily Profit, End Day, the trucks formula), so app and portal agree.
 */
class OwnerOverview
{
    // Invoices that are issued and not fully paid = money customers owe.
    const DEBT_STATUSES = ['Confirmed', 'Partial_Paid'];
    const OVERDUE_DAYS = 30;

    /** Active Mbao stores the admin can see. */
    public function stores()
    {
        $companyId = Auth::user()->company_id;

        return Store::where('status', 'Active')
            ->when($companyId != 1, fn ($q) => $q->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /** Daily Profit for one Mbao store, or every store when $storeId is null. */
    public function mbaoProfit($storeId = null)
    {
        return (new ProfitReportController())->forStores($storeId ? [(int) $storeId] : $this->stores()->pluck('id')->all());
    }

    public function overview(Carbon $from, Carbon $to)
    {
        $storeIds = $this->stores()->pluck('id')->all();

        $mbao = $this->round($this->mbaoProfit()->totals($from, $to)) + [
            'debt' => (float) Invoice::whereIn('store_id', $storeIds)->whereIn('status', self::DEBT_STATUSES)->sum('amount_remained'),
            'stock_value' => (float) Product::where('status', 'Active')->whereIn('store_id', $storeIds)->sum(DB::raw('purchasing_price * qty_remained')),
        ];

        $hardware = $this->round((new HardwareProfit())->totals($from, $to)) + [
            'debt' => (float) $this->hardwareInvoices()->whereIn('status', self::DEBT_STATUSES)->sum('amount_remained'),
            'stock_value' => (float) ProductsTuli::where('status', 'Active')->where('store_id', StoresTuli::currentId())->sum(DB::raw('purchasing_price * qty_remained')),
        ];

        $trucks = (new TruckProfit())->totals($from, $to);

        $sum = fn ($key) => ($mbao[$key] ?? 0) + ($hardware[$key] ?? 0) + ($trucks[$key] ?? 0);
        $all = [
            'sales' => $sum('sales'),
            'cost' => $sum('cost'),
            'expenses' => $sum('expenses'),
            'net' => $sum('net'),
            'debt' => $mbao['debt'] + $hardware['debt'],
        ];
        $all['margin'] = $all['sales'] > 0 ? round($all['net'] / $all['sales'] * 100, 1) : null;

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'all' => $all,
            'mbao' => $mbao,
            'hardware' => $hardware,
            'trucks' => $trucks,
            'stores' => $this->storesToday(),
            'alerts' => $this->alerts(),
        ];
    }

    /** Each Mbao store today: sales, profit, cash, deposit and End Day status. */
    public function storesToday()
    {
        return $this->inStore(fn () => $this->stores()->map(fn ($store) => $this->storeToday($store))->all());
    }

    /** Maduka: each store today plus its debt, stock value and cashiers. */
    public function storesFull()
    {
        return $this->inStore(fn () => $this->stores()->map(fn ($store) => $this->storeToday($store) + $this->storeExtras($store->id))->all());
    }

    /**
     * One store for the owner: today's row, End Day figures, recent deposits
     * (with slip ids), and whether the day can be reopened.
     */
    public function storeDetail($storeId)
    {
        $store = $this->stores()->firstWhere('id', (int) $storeId);
        abort_unless($store, 404, 'Store not found. / Stoo haipo.');

        return $this->inStore(function () use ($store) {
            $row = $this->storeToday($store) + $this->storeExtras($store->id);
            $day = new MbaoDay();
            $figures = $day->figures();
            $s = $figures['summary'];

            return [
                'store' => $row,
                'date' => $figures['date'],
                'lock' => $figures['lock'],
                'figures' => [
                    'paid_today' => $this->num($s['paid_amount']),
                    'generated_today' => $this->num($s['generated_amount']),
                    'unpaid_today' => $this->num($s['unpaid_amount']),
                    'daily_expenses' => $this->num($s['daily_today']),
                    'inventory_expenses' => $this->num($s['expenses_today']),
                    'balance' => (float) $s['balance_today_raw'],
                    'deposited' => $this->num($s['deposited_today']),
                    'to_deposit' => (float) $s['to_deposit_raw'],
                ],
                'expenses_by_type' => $figures['daily_by_type'],
                'deposits' => $day->deposits(20),
            ];
        });
    }

    /** Reopen a store's closed day (admins). Returns the store detail. */
    public function reopenDay($storeId)
    {
        abort_unless($this->stores()->contains('id', (int) $storeId), 404, 'Store not found. / Stoo haipo.');
        $lock = DayClosure::activeLock((int) $storeId);
        if ($lock) {
            $lock->update(['status' => 'Reopened', 'reopened_by' => Auth::id(), 'reopened_at' => Carbon::now()]);
        }

        return $this->storeDetail($storeId);
    }

    protected function storeToday($store)
    {
        $today = Carbon::today();
        // The End Day figures are worked out for the store in the session.
        session()->put(Store::SESSION_KEY, $store->id);
        $figures = (new MbaoDay())->figures();
        $s = $figures['summary'];
        $profit = $this->mbaoProfit($store->id)->totals($today, $today);

        return [
            'id' => $store->id,
            'name' => $store->name,
            'sales' => (float) $profit['sales'],
            'net' => (float) $profit['net'],
            'cash' => $this->num($s['paid_amount']),
            'expenses' => $this->num($s['expenses_today']) + $this->num($s['daily_today']),
            'balance' => (float) $s['balance_today_raw'],
            'deposited' => $this->num($s['deposited_today']),
            'to_deposit' => (float) $s['to_deposit_raw'],
            'closed' => $figures['lock'] !== null,
            'closed_at' => $figures['lock']['closed_at'] ?? null,
            'closed_by' => $figures['lock']['by'] ?? null,
        ];
    }

    protected function storeExtras($storeId)
    {
        return [
            'debt' => (float) Invoice::where('store_id', $storeId)->whereIn('status', self::DEBT_STATUSES)->sum('amount_remained'),
            'stock_value' => (float) Product::where('status', 'Active')->where('store_id', $storeId)->sum(DB::raw('purchasing_price * qty_remained')),
            'cashiers' => User::where('role', User::ROLE_MBAO)->where('status', 'Active')->where('office_location', $storeId)
                ->orderBy('first_name')->get(['first_name', 'last_name'])
                ->map(fn ($u) => trim($u->first_name.' '.$u->last_name))->all(),
        ];
    }

    // Runs $work, then puts back the store the admin had picked.
    protected function inStore(callable $work)
    {
        $picked = session(Store::SESSION_KEY);
        try {
            return $work();
        } finally {
            $picked ? session()->put(Store::SESSION_KEY, $picked) : session()->forget(Store::SESSION_KEY);
        }
    }

    /** What needs the owner, most urgent first. Texts are "English / Kiswahili". */
    public function alerts()
    {
        $alerts = [];
        $yesterday = Carbon::yesterday();

        foreach ($this->stores() as $store) {
            $closure = DayClosure::where('store_id', $store->id)->whereDate('business_date', $yesterday)->orderByDesc('id')->first();
            $sold = $this->mbaoProfit($store->id)->totals($yesterday, $yesterday)['sales'] > 0;

            if (!$closure && $sold) {
                $alerts[] = [
                    'type' => 'not_closed', 'level' => 'warn', 'store_id' => $store->id,
                    'text' => "{$store->name}: the day was not closed yesterday / {$store->name}: siku haikufungwa jana",
                ];
            }

            if ($closure) {
                $balance = (float) ($closure->snapshot['balance_today'] ?? 0);
                $deposited = (float) BankDeposist::where('source', BankDeposist::SOURCE_MBAO)->where('store_id', $store->id)
                    ->whereDate('balance_date', $yesterday)->sum('deposited_amount');
                $left = round($balance - $deposited, 2);
                if ($left > 0) {
                    $alerts[] = [
                        'type' => 'not_deposited', 'level' => 'warn', 'store_id' => $store->id, 'amount' => $left,
                        'text' => "{$store->name}: yesterday's cash not fully banked / {$store->name}: pesa ya jana haijawekwa benki yote",
                    ];
                }
            }
        }

        $cutoff = Carbon::today()->subDays(self::OVERDUE_DAYS);
        $storeIds = $this->stores()->pluck('id')->all();
        $overdue = [
            'Mbao' => Invoice::whereIn('store_id', $storeIds)->whereIn('status', self::DEBT_STATUSES)->where('amount_remained', '>', 0)->where('invoice_date', '<', $cutoff),
            'Hardware' => $this->hardwareInvoices()->whereIn('status', self::DEBT_STATUSES)->where('amount_remained', '>', 0)->where('invoice_date', '<', $cutoff),
        ];
        foreach ($overdue as $module => $query) {
            $count = (clone $query)->count();
            if ($count > 0) {
                $alerts[] = [
                    'type' => 'overdue', 'level' => 'warn', 'module' => strtolower($module), 'count' => $count, 'amount' => (float) $query->sum('amount_remained'),
                    'text' => "$module: $count invoices unpaid for over ".self::OVERDUE_DAYS." days / $module: ankara $count hazijalipwa kwa zaidi ya siku ".self::OVERDUE_DAYS,
                ];
            }
        }

        $waiting = (new OwnerApprovals())->count();
        if ($waiting > 0) {
            $alerts[] = [
                'type' => 'approvals', 'level' => 'warn', 'count' => $waiting,
                'text' => "$waiting product change(s) waiting for your approval / Mabadiliko $waiting ya bidhaa yanasubiri idhini yako",
            ];
        }

        $out = $this->outOfStock();
        if ($out) {
            $names = collect($out)->take(5)->implode(', ');
            $alerts[] = [
                'type' => 'out_of_stock', 'level' => 'info', 'count' => count($out),
                'text' => 'Sold out (still selling): '.$names.' / Zimeisha stoo (bado zinauzwa): '.$names,
            ];
        }

        return $alerts;
    }

    /** Products at zero stock that sold in the last 30 days. */
    protected function outOfStock()
    {
        $since = Carbon::today()->subDays(30);
        $list = function ($products, $sales, $storeFilter) use ($since) {
            return DB::table($products.' as p')
                ->where('p.status', 'Active')
                ->where('p.qty_remained', '<=', 0)
                ->tap($storeFilter)
                ->whereExists(fn ($q) => $q->from($sales.' as s')->whereColumn('s.product_id', 'p.id')->where('s.date_sold', '>=', $since)->whereIn('s.status', ProfitReportController::SOLD_STATUSES))
                ->orderBy('p.product_name')
                ->pluck('p.product_name')
                ->map(fn ($n) => strtoupper($n));
        };

        $storeIds = $this->stores()->pluck('id')->all();

        return $list('products', 'sales', fn ($q) => $q->whereIn('p.store_id', $storeIds))
            ->merge($list('products_tuli', 'sales_tuli', fn ($q) => $q->where('p.store_id', StoresTuli::currentId())))
            ->unique()->values()->all();
    }

    protected function hardwareInvoices()
    {
        $companyId = Auth::user()->company_id;

        return InvoicesTuli::query()->when($companyId != 1, fn ($q) => $q->where('company_id', $companyId));
    }

    // "1,234.50" (the dashboard's display strings) -> 1234.5
    protected function num($text)
    {
        return (float) str_replace(',', '', (string) $text);
    }

    protected function round(array $totals)
    {
        $totals['margin'] = $totals['margin'] === null ? null : round($totals['margin'], 1);

        return $totals;
    }
}
