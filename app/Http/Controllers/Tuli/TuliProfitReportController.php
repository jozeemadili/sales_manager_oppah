<?php

namespace App\Http\Controllers\Tuli;

use App\Http\Controllers\Controller;
use App\Models\StoresTuli;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Hardware daily profit:
 *   sales value (goods sold that day, paid or not)
 * - cost of those goods (quantity x product buying price)
 * - daily expenses recorded for that day
 */
class TuliProfitReportController extends Controller
{
    // Sale rows that are real sales. "Pending" = still in the cart.
    const SOLD_STATUSES = ['sold', 'sold_discounted', 'sold_invoiced_completed', 'sold_invoiced_partial', 'invoiced'];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(Auth::user()->role === 'Hardware' || Auth::user()->hasFullAccess(), 403);

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        [$from, $to] = $this->period($request);

        $days = $this->dailyRows($from, $to);
        $totals = [
            'qty' => $days->sum('qty'),
            'sales' => $days->sum('sales'),
            'cost' => $days->sum('cost'),
            'gross' => $days->sum('gross'),
            'expenses' => $days->sum('expenses'),
            'net' => $days->sum('net'),
        ];
        $totals['margin'] = $totals['sales'] > 0 ? $totals['net'] / $totals['sales'] * 100 : null;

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
            ->join('daily_expense_types_tuli as t', 't.id', '=', 'e.expense_type_id')
            ->orderBy('e.id')
            ->get(['t.name', 'e.amount', 'e.description']) : collect();

        return view('admin.tuli_sales_management.profit-report', [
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

    // Default: this month. A single date works by setting from = to.
    private function period(Request $request)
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

    private function salesQuery($from, $to)
    {
        $companyId = Auth::user()->company_id;

        return DB::table('sales_tuli as s')
            ->join('products_tuli as p', 'p.id', '=', 's.product_id')
            ->whereIn('s.status', self::SOLD_STATUSES)
            ->when($companyId != 1, fn ($q) => $q->where('s.company_id', $companyId))
            ->whereBetween('s.date_sold', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()]);
    }

    private function expensesQuery($from, $to)
    {
        return DB::table('daily_expenses_tuli as e')
            ->where('e.status', 'Active')
            ->where('e.company_id', Auth::user()->company_id)
            ->where('e.store_id', StoresTuli::currentId())
            ->whereBetween('e.expense_date', [Carbon::parse($from)->toDateString(), Carbon::parse($to)->toDateString()]);
    }

    // Every day in the period, newest first, including days with no sales.
    private function dailyRows(Carbon $from, Carbon $to)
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

    private function csv($days, $totals, $from, $to)
    {
        $name = 'hardware-daily-profit_'.$from->toDateString().'_to_'.$to->toDateString().'.csv';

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
