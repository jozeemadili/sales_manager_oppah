<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Trucks profit for the owner app, with the portal's own formula
 * (Components\Reports\SalesChartTrucksCombined / OverviewDashboard):
 *   trip fees (going + return)
 * − route plan spend (fuel, allowances planned for the route)
 * − expenses recorded on the trip.
 * Answers in the same shape as the Mbao/Hardware Daily Profit, so the app
 * shows all three the same way: sales = trip fees, cost = route plans,
 * expenses = trip expenses.
 */
class TruckProfit
{
    /** One row per trip in the period, with its costs. */
    protected function trips(Carbon $from, Carbon $to)
    {
        // Trucks (Magari) switched off: no trips, so totals leave them out.
        if (!config('modules.trucks_app')) {
            return collect();
        }

        return DB::table('trucks_routes as r')
            ->leftJoin('our_trucks as t', 't.id', '=', 'r.truck_id')
            ->whereBetween('r.route_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderByDesc('r.route_date')
            ->orderByDesc('r.id')
            ->get([
                'r.id', 'r.route_date', 'r.trip_no', 'r.going_customer', 'r.return_customer', 'r.total_fee', 'r.status', 'r.truck_id', 't.plate_no',
                DB::raw('(SELECT COALESCE(SUM(amount_tsh),0) FROM route_plans WHERE route_id = r.id) as plan_cost'),
                DB::raw('(SELECT COALESCE(SUM(amount_used),0) FROM expenses_records_trucks WHERE route_id = r.id) as expenses'),
            ])
            ->map(function ($r) {
                $income = (float) $r->total_fee;
                $cost = (float) $r->plan_cost;
                $exp = (float) $r->expenses;

                return [
                    'id' => (int) $r->id,
                    'date' => Carbon::parse($r->route_date)->toDateString(),
                    'trip_no' => $r->trip_no,
                    'truck_id' => $r->truck_id ? (int) $r->truck_id : null,
                    'plate' => $r->plate_no,
                    'customer' => trim(($r->going_customer ?? '').($r->return_customer ? ' / '.$r->return_customer : '')),
                    'status' => $r->status,
                    'sales' => $income,
                    'cost' => $cost,
                    'expenses' => $exp,
                    'net' => $income - $cost - $exp,
                ];
            });
    }

    public function report(Carbon $from, Carbon $to)
    {
        $trips = $this->trips($from, $to);
        $byDate = $trips->groupBy('date');

        $days = collect(CarbonPeriod::create($from, $to))->map(function ($date) use ($byDate) {
            $d = $date->toDateString();

            return $this->row(['date' => $d, 'trips' => $byDate->get($d, collect())->count()], $byDate->get($d, collect()));
        })->reverse()->values();

        $trucks = $trips->groupBy(fn ($t) => $t['plate'] ?? '—')
            ->map(fn ($rows, $plate) => $this->row(['plate' => $plate, 'trips' => $rows->count()], $rows))
            ->sortByDesc('net')->values();

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => $this->row(['trips' => $trips->count(), 'qty' => $trips->count()], $trips),
            'days' => $days->all(),
            'trucks' => $trucks->all(),
        ];
    }

    /** The trips of a period with income, costs and net (newest first). */
    public function tripsIn(Carbon $from, Carbon $to)
    {
        return $this->trips($from, $to)->all();
    }

    public function totals(Carbon $from, Carbon $to)
    {
        $trips = $this->trips($from, $to);

        return $this->row(['trips' => $trips->count(), 'qty' => $trips->count()], $trips);
    }

    /** The trips of one day (for the day sheet). */
    public function day($date)
    {
        $d = Carbon::parse($date);

        return ['trips' => $this->trips($d, $d)->all(), 'products' => [], 'expenses' => []];
    }

    protected function row(array $head, $rows)
    {
        $sales = (float) $rows->sum('sales');
        $cost = (float) $rows->sum('cost');
        $exp = (float) $rows->sum('expenses');
        $net = $sales - $cost - $exp;

        return $head + [
            'sales' => $sales,
            'cost' => $cost,
            'gross' => $sales - $cost,
            'expenses' => $exp,
            'net' => $net,
            'margin' => $sales > 0 ? round($net / $sales * 100, 1) : null,
        ];
    }
}
