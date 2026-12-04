<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Mbao daily profit (per store); Hardware extends this (Tuli\TuliProfitReportController):
 *   sales value (goods sold that day, paid or not)
 * - cost of those goods (quantity x product buying price)
 * - daily expenses recorded for that day
 */
class ProfitReportController extends Controller
{
    // Sale rows that are real sales. "Pending" = still in the cart.
    const SOLD_STATUSES = ['sold', 'sold_discounted', 'sold_invoiced_completed', 'sold_invoiced_partial', 'invoiced'];

    // Overridden by the Hardware version.
    protected $role = 'Mbao';
    protected $route = 'profit-report';
    protected $moduleLabel = 'Mbao';
    protected $breadcrumb = 'Inventory (mbao)';
    protected $salesTable = 'sales';
    protected $productsTable = 'products';
    protected $expensesTable = 'daily_expenses';
    protected $expenseTypesTable = 'daily_expense_types';
    protected $csvPrefix = 'mbao-daily-profit';
    protected $topRoute = 'top-products';

    // null = the current store; a list = these stores together (owner view).
    protected $storeIds = null;

    // customer_id of a cash (walk-in) sale; anything else is an invoice sale.
    protected $walkInCustomer = 0;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(Auth::user()->role === $this->role || Auth::user()->hasFullAccess(), 403);

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        [$from, $to] = $this->period($request);

        $days = $this->dailyRows($from, $to);
        $totals = $this->sumDays($days);

        if ($request->input('export') === 'csv') {
            return $this->csv($days, $totals, $from, $to);
        }

        // One day opened: its products and expense entries.
        $day = $request->filled('day') ? Carbon::parse($request->day)->toDateString() : null;
        $dayProducts = $day ? $this->salesQuery($day, $day)
            ->groupBy('p.id', 'p.product_name', 'p.unit_of_measuer')
            ->orderByDesc('sales')
            ->get(['p.product_name', 'p.unit_of_measuer', DB::raw('SUM(s.quantity) as qty'), DB::raw('SUM(s.quantity * s.selling_price) as sales'), DB::raw('SUM(s.quantity * p.purchasing_price) as cost')])
            : collect();
        $dayExpenses = $day ? $this->expensesQuery($day, $day)
            ->join($this->expenseTypesTable.' as t', 't.id', '=', 'e.expense_type_id')
            ->orderBy('e.id')
            ->get(['t.name', 'e.amount', 'e.description']) : collect();

        return view('admin.sales_management.profit-report', [
            'route' => $this->route,
            'moduleLabel' => $this->moduleLabel,
            'breadcrumb' => $this->breadcrumb,
            'storeName' => $this->storeName(),
            'storeNote' => $this->storeNote(),
            'days' => $days,
            'totals' => $totals,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'day' => $day,
            'dayProducts' => $dayProducts,
            'dayExpenses' => $dayExpenses,
            'dayRow' => $day ? $days->firstWhere('date', $day) : null,
        ]);
    }

    /**
     * Top products: what moves most (quantity sold) and what earns most
     * (sales − buying price), plus stock that did not sell at all.
     */
    public function top(Request $request)
    {
        [$from, $to] = $this->period($request);
        $rows = $this->topProducts($from, $to);

        $sort = in_array($request->sort, ['qty', 'lines', 'sales', 'profit', 'margin'], true) ? $request->sort : 'profit';

        if ($request->input('export') === 'csv') {
            return $this->topCsv($rows->sortByDesc($sort)->values(), $from, $to);
        }

        return view('admin.sales_management.top-products', [
            'route' => $this->topRoute,
            'moduleLabel' => $this->moduleLabel,
            'breadcrumb' => $this->breadcrumb,
            'storeName' => $this->storeName(),
            'storeNote' => $this->storeNote(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'sort' => $sort,
            'rows' => $rows->sortByDesc($sort)->values(),
            'moving' => $this->mostMoving($rows),
            'profitable' => $this->mostProfitable($rows),
            'notMoving' => $this->notMoving($from, $to),
            'totals' => [
                'products' => $rows->count(),
                'qty' => $rows->sum('qty'),
                'sales' => $rows->sum('sales'),
                'profit' => $rows->sum('profit'),
            ],
        ]);
    }

    /** One row per product sold in the period. */
    public function topProducts(Carbon $from, Carbon $to)
    {
        return $this->salesQuery($from, $to)
            ->groupBy('p.id', 'p.product_name', 'p.unit_of_measuer', 'p.qty_remained')
            ->get([
                'p.id', 'p.product_name', 'p.unit_of_measuer', 'p.qty_remained',
                DB::raw('SUM(s.quantity) as qty'),
                DB::raw('COUNT(*) as line_count'),
                DB::raw('COUNT(DISTINCT DATE(s.date_sold)) as day_count'),
                DB::raw('SUM(s.quantity * s.selling_price) as sales'),
                DB::raw('SUM(s.quantity * p.purchasing_price) as cost'),
            ])
            ->map(function ($r) {
                $sales = (float) $r->sales;
                $profit = $sales - (float) $r->cost;

                return [
                    'id' => (int) $r->id,
                    'name' => $r->product_name,
                    'unit' => $r->unit_of_measuer,
                    'qty' => (float) $r->qty,
                    'lines' => (int) $r->line_count,
                    'days' => (int) $r->day_count,
                    'sales' => $sales,
                    'cost' => (float) $r->cost,
                    'profit' => $profit,
                    'margin' => $sales > 0 ? round($profit / $sales * 100, 1) : null,
                    'stock' => (float) $r->qty_remained,
                ];
            })
            ->values();
    }

    /** The staff app's answer (api/app/v1/{mbao|hardware}/top-products). */
    public function topSummary(Carbon $from, Carbon $to, $limit = 20)
    {
        $rows = $this->topProducts($from, $to);

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => [
                'products' => $rows->count(),
                'qty' => $rows->sum('qty'),
                'sales' => $rows->sum('sales'),
                'profit' => $rows->sum('profit'),
            ],
            'moving' => $this->mostMoving($rows, $limit)->all(),
            'profitable' => $this->mostProfitable($rows, $limit)->all(),
            'not_moving' => $this->notMoving($from, $to, $limit)->all(),
        ];
    }

    public function mostMoving($rows, $limit = 10)
    {
        return $rows->sort(fn ($a, $b) => [$b['qty'], $b['lines']] <=> [$a['qty'], $a['lines']])->take($limit)->values();
    }

    public function mostProfitable($rows, $limit = 10)
    {
        return $rows->sortByDesc('profit')->take($limit)->values();
    }

    /** Products with stock that sold nothing in the period, biggest money tied up first. */
    public function notMoving(Carbon $from, Carbon $to, $limit = 10)
    {
        $sold = $this->salesQuery($from, $to)->distinct()->pluck('p.id');

        return DB::table($this->productsTable)
            ->where('status', 'Active')
            ->tap(fn ($q) => $this->whereStore($q, 'store_id'))
            ->where('qty_remained', '>', 0)
            ->whereNotIn('id', $sold)
            ->orderByDesc(DB::raw('qty_remained * purchasing_price'))
            ->limit($limit)
            ->get(['id', 'product_name', 'unit_of_measuer', 'qty_remained', 'purchasing_price'])
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'name' => $p->product_name,
                'unit' => $p->unit_of_measuer,
                'stock' => (float) $p->qty_remained,
                'value' => (float) $p->qty_remained * (float) $p->purchasing_price,
            ])
            ->values();
    }

    protected function topCsv($rows, $from, $to)
    {
        $name = str_replace('daily-profit', 'top-products', $this->csvPrefix).'_'.$from->toDateString().'_to_'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Product', 'Unit', 'Qty sold', 'Times sold', 'Days sold', 'Sales value', 'Cost of goods', 'Profit', 'Margin %', 'Stock left']);
            foreach ($rows as $r) {
                fputcsv($out, [$r['name'], $r['unit'], $r['qty'], $r['lines'], $r['days'], round($r['sales'], 2), round($r['cost'], 2), round($r['profit'], 2), $r['margin'] ?? '', $r['stock']]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }

    // Default: this month. A single date works by setting from = to.
    protected function period(Request $request)
    {
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : Carbon::now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to)->startOfDay() : Carbon::today();

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        // Keep the table a sensible size.
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366);
        }

        return [$from, $to];
    }

    /** Staff app: totals and one row per day, newest first. */
    public function report(Carbon $from, Carbon $to)
    {
        $days = $this->dailyRows($from, $to);
        $totals = $this->sumDays($days);
        $totals['margin'] = $totals['margin'] === null ? null : round($totals['margin'], 1);

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => $totals,
            'days' => $days->map(fn ($d) => $d + ['margin' => $d['margin'] === null ? null : round($d['margin'], 1)])->all(),
        ];
    }

    /** Staff app: what was sold and spent on one day. */
    public function day($date)
    {
        $products = $this->salesQuery($date, $date)
            ->groupBy('p.id', 'p.product_name', 'p.unit_of_measuer')
            ->orderByDesc('sales')
            ->get(['p.product_name', 'p.unit_of_measuer', DB::raw('SUM(s.quantity) as qty'), DB::raw('SUM(s.quantity * s.selling_price) as sales'), DB::raw('SUM(s.quantity * p.purchasing_price) as cost')]);

        $expenses = $this->expensesQuery($date, $date)
            ->join($this->expenseTypesTable.' as t', 't.id', '=', 'e.expense_type_id')
            ->orderBy('e.id')
            ->get(['t.name', 'e.amount', 'e.description']);

        return [
            'products' => $products->map(fn ($p) => [
                'name' => $p->product_name,
                'unit' => $p->unit_of_measuer,
                'qty' => (float) $p->qty,
                'sales' => (float) $p->sales,
                'cost' => (float) $p->cost,
                'profit' => (float) $p->sales - (float) $p->cost,
            ])->all(),
            'expenses' => $expenses->map(fn ($e) => [
                'type' => $e->name,
                'amount' => (float) $e->amount,
                'description' => $e->description,
            ])->all(),
        ];
    }

    /** Owner reports: sales per day split into cash (walk-in) and invoices, newest first. */
    public function salesSplit(Carbon $from, Carbon $to)
    {
        $cash = '(s.customer_id IS NULL OR s.customer_id = '.(int) $this->walkInCustomer.')';
        $rows = $this->salesQuery($from, $to)
            ->groupBy(DB::raw('DATE(s.date_sold)'))
            ->get([
                DB::raw('DATE(s.date_sold) as d'),
                DB::raw("SUM(CASE WHEN $cash THEN s.quantity * s.selling_price ELSE 0 END) as cash"),
                DB::raw("SUM(CASE WHEN $cash THEN 0 ELSE s.quantity * s.selling_price END) as invoiced"),
                DB::raw('SUM(s.quantity * p.purchasing_price) as cost'),
            ])
            ->keyBy('d');

        return collect(CarbonPeriod::create($from, $to))->map(function ($date) use ($rows) {
            $r = $rows->get($date->toDateString());
            $cash = round((float) ($r->cash ?? 0), 2);
            $invoiced = round((float) ($r->invoiced ?? 0), 2);

            return ['date' => $date->toDateString(), 'cash' => $cash, 'invoiced' => $invoiced, 'total' => $cash + $invoiced, 'cost' => round((float) ($r->cost ?? 0), 2)];
        })->reverse()->values();
    }

    /** Owner reports: every expense in the period, oldest first, with its type. */
    public function expenseRows(Carbon $from, Carbon $to)
    {
        return $this->expensesQuery($from, $to)
            ->leftJoin($this->expenseTypesTable.' as t', 't.id', '=', 'e.expense_type_id')
            ->orderBy('e.expense_date')->orderBy('e.id')
            ->get(['e.expense_date', 'e.amount', 'e.description', 'e.store_id', DB::raw("COALESCE(t.name, '-') as type")]);
    }

    /** Look at several stores together (owner view); empty list = none. */
    public function forStores(array $ids)
    {
        $this->storeIds = array_map('intval', $ids);

        return $this;
    }

    /** Totals of the period: sales, cost, gross, expenses, net, margin. */
    public function totals(Carbon $from, Carbon $to)
    {
        return $this->sumDays($this->dailyRows($from, $to));
    }

    protected function sumDays($days)
    {
        $totals = [
            'qty' => $days->sum('qty'),
            'sales' => $days->sum('sales'),
            'cost' => $days->sum('cost'),
            'gross' => $days->sum('gross'),
            'expenses' => $days->sum('expenses'),
            'net' => $days->sum('net'),
        ];
        $totals['margin'] = $totals['sales'] > 0 ? $totals['net'] / $totals['sales'] * 100 : null;

        return $totals;
    }

    // The current store, or the stores given to forStores().
    protected function whereStore($query, $column)
    {
        return $this->storeIds !== null ? $query->whereIn($column, $this->storeIds) : $query->where($column, $this->storeId());
    }

    // Mbao: the current store (cashier = own store, admin = header switcher).
    protected function storeId()
    {
        $id = Store::currentId();
        abort_unless($id, 403, 'You have no store assigned. Ask an admin to assign your store.');

        return $id;
    }

    protected function storeName()
    {
        return strtoupper(optional(Store::find($this->storeId()))->name ?? '');
    }

    protected function storeNote()
    {
        return Auth::user()->hasFullAccess() ? ' Admins: use the store switcher in the header to see another store.' : '';
    }

    // Sales of this store's products.
    protected function scopeSales($query)
    {
        return $this->whereStore($query, 'p.store_id');
    }

    protected function salesQuery($from, $to)
    {
        return $this->scopeSales(DB::table($this->salesTable.' as s')
            ->join($this->productsTable.' as p', 'p.id', '=', 's.product_id')
            ->whereIn('s.status', static::SOLD_STATUSES))
            ->whereBetween('s.date_sold', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()]);
    }

    protected function expensesQuery($from, $to)
    {
        return DB::table($this->expensesTable.' as e')
            ->where('e.status', 'Active')
            ->where('e.company_id', Auth::user()->company_id)
            ->tap(fn ($q) => $this->whereStore($q, 'e.store_id'))
            ->whereBetween('e.expense_date', [Carbon::parse($from)->toDateString(), Carbon::parse($to)->toDateString()]);
    }

    // Every day in the period, newest first, including days with no sales.
    protected function dailyRows(Carbon $from, Carbon $to)
    {
        $sales = $this->salesQuery($from, $to)
            ->groupBy(DB::raw('DATE(s.date_sold)'))
            ->get([DB::raw('DATE(s.date_sold) as d'), DB::raw('SUM(s.quantity) as qty'), DB::raw('COUNT(*) as line_count'), DB::raw('SUM(s.quantity * s.selling_price) as sales'), DB::raw('SUM(s.quantity * p.purchasing_price) as cost')])
            ->keyBy('d');

        $expenses = $this->expensesQuery($from, $to)
            ->groupBy('e.expense_date')
            ->get([DB::raw('e.expense_date as d'), DB::raw('SUM(e.amount) as total')])
            ->keyBy(fn ($r) => Carbon::parse($r->d)->toDateString());

        return collect(CarbonPeriod::create($from, $to))
            ->map(function ($date) use ($sales, $expenses) {
                $d = $date->toDateString();
                $s = $sales->get($d);
                $salesValue = (float) ($s->sales ?? 0);
                $cost = (float) ($s->cost ?? 0);
                $exp = (float) ($expenses->get($d)->total ?? 0);
                $gross = $salesValue - $cost;

                return [
                    'date' => $d,
                    'qty' => (float) ($s->qty ?? 0),
                    'lines' => (int) ($s->line_count ?? 0),
                    'sales' => $salesValue,
                    'cost' => $cost,
                    'gross' => $gross,
                    'expenses' => $exp,
                    'net' => $gross - $exp,
                    'margin' => $salesValue > 0 ? ($gross - $exp) / $salesValue * 100 : null,
                ];
            })
            ->reverse()
            ->values();
    }

    protected function csv($days, $totals, $from, $to)
    {
        $name = $this->csvPrefix.'_'.$from->toDateString().'_to_'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($days, $totals) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Qty sold', 'Sales value', 'Cost of goods', 'Gross profit', 'Daily expenses', 'Net profit', 'Net margin %']);
            foreach ($days as $r) {
                fputcsv($out, [$r['date'], $r['qty'], round($r['sales'], 2), round($r['cost'], 2), round($r['gross'], 2), round($r['expenses'], 2), round($r['net'], 2), $r['margin'] === null ? '' : round($r['margin'], 1)]);
            }
            fputcsv($out, ['TOTAL', $totals['qty'], round($totals['sales'], 2), round($totals['cost'], 2), round($totals['gross'], 2), round($totals['expenses'], 2), round($totals['net'], 2), $totals['margin'] === null ? '' : round($totals['margin'], 1)]);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }
}
