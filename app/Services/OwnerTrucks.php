<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\ExpensesRecordsTruck;
use App\Models\OurTruck;
use App\Models\RoutePlan;
use App\Models\TripLocation;
use App\Models\TrucksRoute;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Magari (owner app): every truck now (open trip, driver, last known place,
 * "no signal"), its trips in a period with the portal's profit formula
 * (TruckProfit), one trip in full, and the points for the map — the same
 * data as the portal's Trips Map (TripLocationController::map).
 */
class OwnerTrucks
{
    const OPEN = 'Pending';
    const MAP_POINTS = 3000;

    public function summary(Carbon $from, Carbon $to)
    {
        $profit = new TruckProfit();
        $report = $profit->report($from, $to);
        $byPlate = collect($report['trucks'])->keyBy('plate');

        $trucks = OurTruck::with('driver:id,first_name,last_name,mobile')->orderBy('plate_no')->get();
        $open = TrucksRoute::where('status', self::OPEN)->orderByDesc('route_date')->orderByDesc('id')->get()->groupBy('truck_id');
        $last = $this->lastSeen($trucks->pluck('id')->all());
        $silent = TripLocation::silentTrips();

        $rows = $trucks->map(function ($t) use ($byPlate, $open, $last, $silent) {
            $trip = optional($open->get($t->id))->first();
            $seen = $last->get($t->id);
            $period = $byPlate->get($t->plate_no);

            return [
                'id' => $t->id,
                'plate' => $t->plate_no,
                'driver' => $this->name($t->driver),
                'phone' => $this->phone(optional($t->driver)->mobile),
                'open_trip' => $trip ? [
                    'id' => $trip->id,
                    'trip_no' => $trip->trip_no,
                    'customer' => $this->customer($trip),
                    'date' => Carbon::parse($trip->route_date)->toDateString(),
                ] : null,
                'open_trips' => $open->get($t->id, collect())->count(),
                'last_seen' => $seen,
                'no_signal' => $trip && $silent->has($trip->id),
                'trips' => $period['trips'] ?? 0,
                'sales' => $period['sales'] ?? 0,
                'net' => $period['net'] ?? 0,
            ];
        })
            // On the road first, then the most recently seen.
            ->sortBy(fn ($r) => [$r['open_trip'] ? 0 : 1, -strtotime($r['last_seen']['time'] ?? '1970-01-01')])
            ->values();

        $trips = collect($profit->tripsIn($from, $to))->map(fn ($r) => $r + ['open' => $r['status'] === self::OPEN])->values();

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => $report['totals'],
            'counts' => [
                'trucks' => $rows->count(),
                'on_road' => $rows->whereNotNull('open_trip')->count(),
                'no_signal' => $rows->where('no_signal', true)->count(),
            ],
            'trucks' => $rows->all(),
            'trips' => $trips->all(),
        ];
    }

    public function trip($id)
    {
        $r = TrucksRoute::with('our_truck.driver')->find($id);
        abort_unless($r, 404, 'Trip not found. / Safari haipo.');
        $plans = RoutePlan::where('route_id', $id)->orderBy('id')->get();
        $expenses = ExpensesRecordsTruck::where('route_id', $id)->orderBy('id')->get();
        $names = Expense::whereIn('id', $expenses->pluck('expense_id'))->pluck('e_name', 'id');
        $users = User::whereIn('id', $plans->pluck('created_by')->merge($expenses->pluck('reg_by'))->push($r->created_by)->filter()->unique())
            ->get(['id', 'first_name'])->pluck('first_name', 'id');

        $fee = (float) $r->total_fee;
        $cost = (float) $plans->sum('amount_tsh');
        $exp = (float) $expenses->sum('amount_used');
        $driver = optional($r->our_truck)->driver;

        return [
            'id' => $r->id,
            'trip_no' => $r->trip_no,
            'date' => Carbon::parse($r->route_date)->toDateString(),
            'status' => $r->status,
            'open' => $r->status === self::OPEN,
            'plate' => optional($r->our_truck)->plate_no,
            'driver' => $this->name($driver),
            'phone' => $this->phone(optional($driver)->mobile),
            'created_by' => $users[$r->created_by] ?? null,
            'going' => ['customer' => $r->going_customer, 'fee' => (float) $r->going_transport_fee],
            'return' => ['customer' => $r->return_customer, 'fee' => (float) $r->return_transport_fee],
            'totals' => [
                'sales' => $fee,
                'cost' => $cost,
                'expenses' => $exp,
                'net' => $fee - $cost - $exp,
            ],
            'plans' => $plans->map(fn ($p) => [
                'from' => $p->from_location,
                'to' => $p->to_location,
                'km' => (float) $p->distance_km,
                'litres' => (float) $p->fuel_litres,
                'amount' => (float) $p->amount_tsh,
                'note' => $p->description,
                'by' => $users[$p->created_by] ?? null,
            ])->all(),
            'expenses' => $expenses->map(fn ($e) => [
                'name' => $names[$e->expense_id] ?? '-',
                'amount' => (float) $e->amount_used,
                'note' => $e->desr,
                'date' => $e->reg_at ? Carbon::parse($e->reg_at)->format('Y-m-d H:i') : null,
                'by' => $users[$e->reg_by] ?? null,
            ])->all(),
            'points' => $this->points(TripLocation::where('route_id', $id))->all(),
        ];
    }

    /** Map: every located point in the period (oldest first) plus last seen per truck. */
    public function map(Carbon $from, Carbon $to, $truckId = null)
    {
        $query = TripLocation::whereRaw('COALESCE(recorded_at, created_at) BETWEEN ? AND ?', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($truckId, fn ($q) => $q->whereIn('route_id', TrucksRoute::where('truck_id', $truckId)->select('id')));
        $points = $this->points($query);

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'points' => $points->all(),
            'last_seen' => $points->groupBy('truck_id')->map(fn ($p) => $p->last())->values()->all(),
            'trucks' => OurTruck::orderBy('plate_no')->get(['id', 'plate_no as plate'])->all(),
        ];
    }

    /* ------------------------------------------------------------- helpers */

    protected function points($query)
    {
        $rows = (clone $query)
            ->where('status', 'ok')->whereNotNull('latitude')->whereNotNull('longitude')
            ->orderByRaw('COALESCE(recorded_at, created_at) DESC')
            ->limit(self::MAP_POINTS)
            ->get()
            ->reverse();
        $routes = TrucksRoute::with('our_truck:id,plate_no')->whereIn('id', $rows->pluck('route_id')->unique())->get()->keyBy('id');

        return $rows->map(function (TripLocation $l) use ($routes) {
            $route = $routes->get($l->route_id);

            return [
                'lat' => (float) $l->latitude,
                'lng' => (float) $l->longitude,
                'accuracy' => $l->accuracy_m,
                'event' => $l->event,
                'speed' => $l->speed_kmh !== null ? (float) $l->speed_kmh : null,
                'time' => $l->takenAt()->format('Y-m-d H:i'),
                'route_id' => $l->route_id,
                'trip_no' => optional($route)->trip_no,
                'truck_id' => optional($route)->truck_id,
                'plate' => optional(optional($route)->our_truck)->plate_no,
            ];
        })->values();
    }

    // Newest located point per truck.
    protected function lastSeen(array $truckIds)
    {
        if (!$truckIds) {
            return collect();
        }
        $latest = DB::table('trip_locations as l')
            ->join('trucks_routes as r', 'r.id', '=', 'l.route_id')
            ->whereIn('r.truck_id', $truckIds)
            ->where('l.status', 'ok')->whereNotNull('l.latitude')
            ->groupBy('r.truck_id')
            ->selectRaw('r.truck_id, MAX(l.id) as id')
            ->pluck('id', 'truck_id');

        return TripLocation::whereIn('id', $latest->values())->get()->keyBy('id')
            ->pipe(fn ($locs) => $latest->map(function ($id) use ($locs) {
                $l = $locs->get($id);

                return $l ? [
                    'lat' => (float) $l->latitude,
                    'lng' => (float) $l->longitude,
                    'time' => $l->takenAt()->format('Y-m-d H:i'),
                    'minutes' => (int) $l->takenAt()->diffInMinutes(now()),
                    'event' => $l->event,
                    'speed' => $l->speed_kmh !== null ? (float) $l->speed_kmh : null,
                ] : null;
            }));
    }

    protected function name($u)
    {
        if (!$u) {
            return null;
        }
        $first = trim((string) $u->first_name);
        $last = trim((string) $u->last_name);

        // Some accounts already hold the full name in first_name.
        return $last === '' || stripos($first, $last) !== false ? $first : "$first $last";
    }

    // Mobile numbers are stored as numbers, so 0745… arrives as 745….
    protected function phone($mobile)
    {
        $p = preg_replace('/[^0-9+]/', '', (string) $mobile);
        if ($p === '') {
            return null;
        }

        return strlen($p) === 9 && $p[0] !== '0' ? '0'.$p : $p;
    }

    protected function customer($r)
    {
        return trim(($r->going_customer ?? '').($r->return_customer ? ' / '.$r->return_customer : ''));
    }
}
