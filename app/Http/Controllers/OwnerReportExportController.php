<?php

namespace App\Http\Controllers;

use App\Exports\OwnerReportExport;
use App\Models\Company;
use App\Models\User;
use App\Services\OwnerReports;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Excel / PDF of an owner report (Ripoti), opened from the staff app in the
 * phone's browser. The link is signed and short-lived (see
 * AdminController::reports), so no portal login is needed.
 */
class OwnerReportExportController extends Controller
{
    const LINK_MINUTES = 30;

    public function show(Request $request, $type)
    {
        $user = User::find($request->query('u'));
        abort_unless($user && $user->status === 'Active' && $user->hasFullAccess(), 403);
        Auth::onceUsingId($user->id);

        abort_unless(in_array($type, OwnerReports::TYPES, true) && in_array($request->query('module'), OwnerReports::MODULES, true), 404);
        $store = $request->query('module') === 'mbao' && ctype_digit((string) $request->query('store')) ? (int) $request->query('store') : null;

        $service = new OwnerReports();
        $report = $service->report($type, $request->query('module'), $store, Carbon::parse($request->query('from')), Carbon::parse($request->query('to')), true);
        $tables = $service->tables($report);

        if ($request->query('format') === 'pdf') {
            $wide = collect($tables)->max(fn ($t) => count($t['cols'])) > 6;

            return Pdf::setOption(['isFontSubsettingEnabled' => true])
                ->setPaper('a4', $wide ? 'landscape' : 'portrait')
                ->loadView('admin.reports.owner-report-pdf', ['r' => $report, 'tables' => $tables, 'company' => Company::find($user->company_id)])
                ->stream($service->fileName($report, 'pdf'));
        }

        return Excel::download(new OwnerReportExport($report, $tables), $service->fileName($report, 'xlsx'));
    }
}
