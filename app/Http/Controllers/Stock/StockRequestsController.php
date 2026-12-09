<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Store;
use App\Services\OwnerApprovals;
use App\Services\StockRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Mbao Stock Requests: transfers to another store and stock edits.
 * Admins see every store's requests and approve or reject them; cashiers
 * see their own requests and what happened to them.
 */
class StockRequestsController extends Controller
{
    const STATUSES = ['Pending', 'Approved', 'Rejected'];

    public function index(Request $request)
    {
        $user = Auth::user();
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : null;
        if (!$request->has('status')) {
            $status = 'Pending';
        }
        $type = in_array($request->query('type'), ['edit', 'transfer'], true) ? $request->query('type') : null;

        $service = new StockRequests();
        [$edits, $transfers] = $service->history($user, $status, $type);
        [$allEdits, $allTransfers] = $service->history($user, null, null);
        $counts = [];
        foreach (self::STATUSES as $s) {
            $counts[$s] = $allEdits->where('request_status', $s)->count() + $allTransfers->where('status', $s)->count();
        }
        $counts['all'] = $allEdits->count() + $allTransfers->count();

        // Left by the old way (product hidden until approved).
        $legacy = $user->hasFullAccess() ? collect((new OwnerApprovals())->pending())->only(['edits', 'transfers'])
            ->map(fn ($items) => collect($items)->filter(fn ($i) => str_ends_with($i['type'], '_old'))->count()) : collect();

        return view('admin.sales_management.stock-requests', [
            'edits' => $edits,
            'transfers' => $transfers,
            'status' => $status,
            'type' => $type,
            'counts' => $counts,
            'legacy' => $legacy,
            'isAdmin' => $user->hasFullAccess(),
            'stores' => Store::pluck('name', 'id'),
            'categories' => Category::pluck('name', 'id'),
            'service' => $service,
        ]);
    }

    public function decide(Request $request, $type, $id, $action)
    {
        abort_unless(Auth::user()->hasFullAccess(), 403, 'Only admins can approve or reject. / Ni admin tu wanaoweza kuidhinisha.');
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
        $approve = $action === 'approve';

        try {
            $name = (new OwnerApprovals())->decide($type, (int) $id, $approve, $note);
        } catch (HttpException $e) {
            return redirect()->back()->withErrors([$e->getMessage()]);
        }

        return redirect()->back()->with('success', ($approve ? 'Approved' : 'Rejected').': <b>'.e($name).'</b> / '.($approve ? 'Imeidhinishwa' : 'Imekataliwa'));
    }
}
