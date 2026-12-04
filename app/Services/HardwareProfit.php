<?php

namespace App\Services;

use App\Http\Controllers\Tuli\TuliProfitReportController;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Hardware Daily Profit for the staff app. Reuses the portal report's own
 * queries (TuliProfitReportController), so the app and the website always
 * show the same numbers.
 */
class HardwareProfit extends TuliProfitReportController
{
    /** Totals and one row per day, newest first. */
    public function report(Carbon $from, Carbon $to)
    {
        $days = $this->dailyRows($from, $to);
        $totals = [
            'qty' => $days->sum('qty'),
            'sales' => $days->sum('sales'),
            'cost' => $days->sum('cost'),
            'gross' => $days->sum('gross'),
            'expenses' => $days->sum('expenses'),
            'net' => $days->sum('net'),
        ];
        $totals['margin'] = $totals['sales'] > 0 ? round($totals['net'] / $totals['sales'] * 100, 1) : null;

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => $totals,
            'days' => $days->map(fn ($d) => $d + ['margin' => $d['margin'] === null ? null : round($d['margin'], 1)])->all(),
        ];
    }

    /** What was sold and spent on one day. */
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
}
