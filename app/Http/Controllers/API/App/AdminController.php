<?php

namespace App\Http\Controllers\API\App;

use App\Http\Controllers\Controller;
use App\Models\BankDepositFile;
use App\Models\BankDeposist;
use App\Models\Store;
use App\Services\AppDashboard;
use App\Services\HardwareProfit;
use App\Services\OwnerDebts;
use App\Http\Controllers\OwnerReportExportController;
use App\Services\OwnerApprovals;
use App\Services\OwnerOverview;
use App\Services\OwnerReports;
use App\Services\OwnerTrucks;
use App\Services\TruckProfit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Owner (admin) screens of the staff app, Phase 4: the 360° view of Mbao
 * (every store), Hardware and Trucks. Read-only; every number comes from
 * the same code as the portal's reports (see OwnerOverview).
 */
class AdminController extends Controller
{
    const MODULES = ['all', 'mbao', 'hardware', 'trucks'];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(Auth::user()->hasFullAccess(), 403, 'Only for admins. / Ni kwa wasimamizi tu.');

            return $next($request);
        });
    }

    /** Owner home: today (or a period) across every module, each store, alerts. */
    public function overview(Request $request)
    {
        [$from, $to] = $this->period($request, Carbon::today());

        return (new OwnerOverview())->overview($from, $to);
    }

    /** Excess: paid-for goods still in the yard, every Mbao store. */
    public function excess()
    {
        return \App\Services\ExcessGoods::outstanding();
    }

    /** Owner home chart (?period=week|month|year): Mbao (every store) + Hardware. */
    public function dashboard(Request $request)
    {
        $owner = new OwnerOverview();
        $reports = [
            fn ($from, $to) => $owner->mbaoProfit()->report($from, $to),
            fn ($from, $to) => (new HardwareProfit())->report($from, $to),
        ];
        if (config('modules.trucks_app')) {
            $reports[] = fn ($from, $to) => (new TruckProfit())->report($from, $to);
        }

        return AppDashboard::build($reports, (string) $request->query('period', 'month'), true);
    }

    /** Mbao stores, for the store pickers. */
    public function stores()
    {
        return ['stores' => (new OwnerOverview())->stores()->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->all()];
    }

    /** Maduka: every Mbao store today with debt, stock value and cashiers. */
    public function storesToday()
    {
        return ['date' => Carbon::today()->toDateString(), 'stores' => (new OwnerOverview())->storesFull()];
    }

    /** One store: End Day figures, deposits with slips, open/closed. */
    public function store($id)
    {
        return (new OwnerOverview())->storeDetail($id);
    }

    /** Reopen a store's closed day (the app asks the owner to confirm first). */
    public function reopenDay($id)
    {
        return (new OwnerOverview())->reopenDay($id);
    }

    /** A bank slip photo or PDF of a deposit the admin can see. */
    public function slip($id)
    {
        $file = BankDepositFile::with('bank_deposist')->findOrFail($id);
        abort_unless($file->bank_deposist && $this->canSeeDeposit($file->bank_deposist), 404);
        abort_unless(Storage::disk('public')->exists($file->file_path), 404, 'Slip file missing. / Picha ya risiti haipo.');

        return Storage::disk('public')->response($file->file_path);
    }

    /** One bank deposit with its slips (opened from the deposit notification). */
    public function deposit($id)
    {
        $d = BankDeposist::with(['files', 'user'])->findOrFail($id);
        abort_unless($this->canSeeDeposit($d), 404);
        $mbao = $d->isMbao();

        return [
            'id' => $d->id,
            'amount' => (float) $d->deposited_amount,
            'bank' => strtoupper((string) $d->bank_name),
            'account' => $d->account_number,
            'module' => $mbao ? 'mbao' : 'trucks',
            'store' => $mbao ? optional(Store::find($d->store_id))->name : null,
            'store_id' => $d->store_id,
            'by' => trim(optional($d->user)->first_name.' '.optional($d->user)->last_name),
            'date' => optional($d->deposited_date)->format('d/m/Y H:i'),
            'recorded' => $d->created_at ? Carbon::parse($d->created_at)->format('d/m/Y H:i') : null,
            'balance_date' => optional($d->balance_date)->format('d/m/Y'),
            'status' => $d->status,
            'slips' => $d->files->map(fn (BankDepositFile $f) => ['id' => $f->id, 'image' => $f->isImage()])->values()->all(),
            'portal_url' => $mbao ? null : route('bank-deposit'),
        ];
    }

    // Mbao deposits: a store this admin sees. Trucks deposits have no store:
    // every admin sees them (same as the portal's Bank Deposit page).
    protected function canSeeDeposit(BankDeposist $d)
    {
        if (!$d->store_id) {
            return !$d->isMbao();
        }

        return (new OwnerOverview())->stores()->contains('id', $d->store_id);
    }

    /** Madeni: who owes what, oldest first. module=all|mbao|hardware, store, q. */
    public function debts(Request $request)
    {
        $module = in_array($request->query('module'), OwnerDebts::MODULES, true) ? $request->query('module') : 'all';
        $store = $module === 'hardware' ? null : $this->storeParam($request->query('store'));

        return ['module' => $module, 'store' => $store] + (new OwnerDebts())->debtors($module, $store, $request->query('q', ''));
    }

    /** One customer's unpaid invoices and statement link. */
    public function debtor($module, $id)
    {
        abort_unless(in_array($module, OwnerDebts::MODULES, true), 404);

        return (new OwnerDebts())->debtor($module, (int) $id);
    }

    /**
     * Daily Profit for one module or all of them. Mbao: one store (store=id)
     * or every store (store empty). Same answer shape as hardware/profit.
     */
    public function profit(Request $request)
    {
        [$from, $to] = $this->period($request, Carbon::now()->startOfMonth());
        $module = in_array($request->query('module'), self::MODULES, true) ? $request->query('module') : 'all';
        abort_if($module === 'trucks' && !config('modules.trucks_app'), 403, 'The Trucks (Magari) module is turned off for now. / Moduli ya Magari imezimwa kwa sasa.');
        $day = $this->date($request->query('day'));

        if ($module === 'all') {
            return $this->profitAll($from, $to, $day);
        }

        $report = $this->profitSource($module, $request->query('store'));
        $data = $report->report($from, $to);
        if ($day) {
            $data['day'] = ['date' => $day->toDateString()] + $report->day($day->toDateString());
        }

        return $data + ['module' => $module];
    }

    /** Best sellers and best earners. Mbao: one store or every store. */
    public function topProducts(Request $request)
    {
        [$from, $to] = $this->period($request, Carbon::now()->startOfMonth());
        $source = $request->query('module') === 'hardware'
            ? new HardwareProfit()
            : (new OwnerOverview())->mbaoProfit($this->storeParam($request->query('store')));

        return $source->topSummary($from, $to);
    }

    /**
     * Ripoti: type=sales|invoices|expenses|stock, module=mbao|hardware,
     * store (Mbao, empty = every store), from, to. Also gives short-lived
     * Excel and PDF links the app opens in the browser.
     */
    public function reports(Request $request)
    {
        [$from, $to] = $this->period($request, Carbon::now()->startOfMonth());
        $type = in_array($request->query('type'), OwnerReports::TYPES, true) ? $request->query('type') : 'sales';
        $module = in_array($request->query('module'), OwnerReports::MODULES, true) ? $request->query('module') : 'mbao';
        $store = $module === 'mbao' ? $this->storeParam($request->query('store')) : null;

        $params = ['type' => $type, 'module' => $module, 'store' => $store, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'u' => Auth::id()];
        $link = fn ($format) => URL::temporarySignedRoute('owner-report-export', now()->addMinutes(OwnerReportExportController::LINK_MINUTES), $params + ['format' => $format]);

        return (new OwnerReports())->report($type, $module, $store, $from, $to)
            + ['exports' => ['excel' => $link('excel'), 'pdf' => $link('pdf')]];
    }

    /** Idhinisha: product edits and stock transfers waiting for an admin. */
    public function trucks(Request $request)
    {
        [$from, $to] = $this->period($request, Carbon::now()->startOfMonth());

        return (new OwnerTrucks())->summary($from, $to);
    }

    public function trip($id)
    {
        return (new OwnerTrucks())->trip($id);
    }

    public function trucksMap(Request $request)
    {
        [$from, $to] = $this->period($request, Carbon::today()->subDays(6));
        $truck = $request->query('truck');

        return (new OwnerTrucks())->map($from, $to, is_numeric($truck) ? (int) $truck : null);
    }

    public function approvals()
    {
        return (new OwnerApprovals())->pending();
    }

    /** Approve or reject (undo) one edit or transfer. The app asks first. */
    public function decide(Request $request, $type, $id, $action)
    {
        $service = new OwnerApprovals();
        $approve = $action === 'approve';
        $name = $service->decide($type, (int) $id, $approve, $request->input('note'));
        $done = $approve
            ? ['Approved', 'Imeidhinishwa']
            : (str_ends_with($type, '_old') ? ['Rejected and undone', 'Imekataliwa na kurudishwa'] : ['Rejected', 'Imekataliwa']);

        return ['message' => "{$done[0]}: $name / {$done[1]}: $name"] + $service->pending();
    }

    /* ------------------------------------------------------------- helpers */

    private function profitSource($module, $store)
    {
        return match ($module) {
            'hardware' => new HardwareProfit(),
            'trucks' => new TruckProfit(),
            default => (new OwnerOverview())->mbaoProfit($this->storeParam($store)),
        };
    }

    /** The three modules added up per day, plus each module's totals. */
    private function profitAll(Carbon $from, Carbon $to, ?Carbon $day)
    {
        $parts = [];
        foreach (['mbao', 'hardware', 'trucks'] as $m) {
            $parts[$m] = $this->profitSource($m, null)->report($from, $to);
        }

        $keys = ['sales', 'cost', 'gross', 'expenses', 'net'];
        $days = collect($parts['mbao']['days'])->map(function ($row, $i) use ($parts, $keys) {
            $out = ['date' => $row['date']];
            foreach ($keys as $k) {
                $out[$k] = $parts['mbao']['days'][$i][$k] + $parts['hardware']['days'][$i][$k] + $parts['trucks']['days'][$i][$k];
            }
            $out['margin'] = $out['sales'] > 0 ? round($out['net'] / $out['sales'] * 100, 1) : null;

            return $out;
        });

        $totals = [];
        foreach ($keys as $k) {
            $totals[$k] = $days->sum($k);
        }
        $totals['margin'] = $totals['sales'] > 0 ? round($totals['net'] / $totals['sales'] * 100, 1) : null;

        $data = [
            'module' => 'all',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => $totals,
            'by_module' => collect($parts)->map(fn ($p) => $p['totals'])->all(),
            'days' => $days->all(),
        ];

        if ($day) {
            $d = $day->toDateString();
            $data['day'] = ['date' => $d, 'by_module' => collect($parts)->map(fn ($p) => collect($p['days'])->firstWhere('date', $d))->all()];
        }

        return $data;
    }

    // Default: $defaultFrom → today. At most 366 days.
    private function period(Request $request, Carbon $defaultFrom)
    {
        $from = $this->date($request->query('from')) ?? $defaultFrom->copy()->startOfDay();
        $to = $this->date($request->query('to')) ?? Carbon::today();
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366);
        }

        return [$from, $to];
    }

    // A store the admin can see, or null for every store.
    private function storeParam($store)
    {
        if (!ctype_digit((string) $store)) {
            return null;
        }
        abort_unless((new OwnerOverview())->stores()->contains('id', (int) $store), 404, 'Store not found. / Stoo haipo.');

        return (int) $store;
    }

    private function date($value)
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
