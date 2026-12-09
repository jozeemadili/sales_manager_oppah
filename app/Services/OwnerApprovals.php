<?php

namespace App\Services;

use App\Models\EditedProduct;
use App\Models\Product;
use App\Models\ProductTransferDetail;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Idhinisha (owner approvals). New requests come from StockRequests (nothing
 * changes until approved; types "edit" and "transfer"). What follows is the
 * old way, still shown as "edit_old" / "transfer_old" until none are left:
 *
 * What in the portal waits for an admin before
 * it can be sold again. Both are Mbao products:
 *  - edits: a product changed in the portal (status "edited"); the change is
 *    already saved and the product is hidden from selling until approved.
 *  - transfers: stock moved to another store (status "edited_transfer" on
 *    the source and the new product); both sides are hidden until approved.
 *
 * Approve = the portal's rule (product back to Active). Reject undoes the
 * change (old figures back, or the stock back to the source store) so the
 * product never disappears with wrong numbers.
 */
class OwnerApprovals
{
    const EDITED = 'edited';
    const TRANSFER = 'edited_transfer';

    public function pending()
    {
        $stores = (new OwnerOverview())->stores()->pluck('name', 'id');
        $users = fn ($ids) => User::whereIn('id', array_filter(array_unique($ids)))->get(['id', 'first_name', 'last_name'])
            ->mapWithKeys(fn ($u) => [$u->id => trim($u->first_name.' '.$u->last_name)]);

        // ---- edits
        $edited = Product::whereIn('store_id', $stores->keys())->where('status', self::EDITED)->orderByDesc('id')->get();
        $snapshots = EditedProduct::whereIn('product_id', $edited->pluck('id'))->orderByDesc('id')->get()->unique('product_id')->keyBy('product_id');
        $editors = $users($snapshots->pluck('edited_by')->all());

        $edits = $edited->map(function ($p) use ($snapshots, $stores, $editors) {
            $before = $snapshots->get($p->id);

            return [
                'type' => 'edit_old',
                'id' => $p->id,
                'product' => $p->product_name,
                'unit' => $p->unit_of_measuer,
                'store' => $stores[$p->store_id] ?? null,
                'by' => $before ? ($editors[$before->edited_by] ?? null) : null,
                'date' => $before ? substr((string) $before->date_edited, 0, 16) : null,
                'reason' => $before->reason_for_editing ?? null,
                'can_undo' => (bool) $before,
                // Only what changed, old → new.
                'changes' => $before ? $this->changes($before, $p) : [],
                'qty_now' => (float) $p->qty_remained,
            ];
        })->values();

        // ---- transfers
        $transfers = $this->transfers($stores);
        $movers = $users($transfers->pluck('detail.transfered_by')->all());

        $transferItems = $transfers->map(fn ($t) => [
            'type' => 'transfer_old',
            'id' => $t['detail']->id,
            'product' => $t['source']->product_name ?? $t['dest']->product_name ?? '-',
            'unit' => $t['source']->unit_of_measuer ?? null,
            'from' => $stores[$t['detail']->from_store] ?? null,
            'to' => $stores[$t['detail']->to_store] ?? null,
            'qty' => (float) $t['detail']->quantity_transfered,
            'by' => $movers[$t['detail']->transfered_by] ?? null,
            'date' => substr((string) $t['detail']->date_transfared, 0, 16),
            'reason' => $t['detail']->transfer_details,
            'can_undo' => $t['dest'] === null || $t['dest']->status === self::TRANSFER,
        ])->values();

        // New requests (nothing changed yet) first, then any left by the old code.
        $new = (new StockRequests())->pendingItems();
        $edits = array_merge($new['edits'], $edits->all());
        $transferItems = array_merge($new['transfers'], $transferItems->all());

        return [
            'counts' => ['edits' => count($edits), 'transfers' => count($transferItems), 'total' => count($edits) + count($transferItems)],
            'edits' => $edits,
            'transfers' => $transferItems,
        ];
    }

    public function count()
    {
        return $this->pending()['counts']['total'];
    }

    /** One decision from the app or the portal; returns the product name. */
    public function decide($type, $id, $approve, $note = null)
    {
        $new = new StockRequests();

        return match ($type) {
            'edit' => $approve ? $new->approveEdit($id, $note) : $new->rejectEdit($id, $note),
            'transfer' => $approve ? $new->approveTransfer($id, $note) : $new->rejectTransfer($id, $note),
            'edit_old' => $approve ? $this->approveEdit($id) : $this->rejectEdit($id),
            'transfer_old' => $approve ? $this->approveTransfer($id) : $this->rejectTransfer($id),
        };
    }

    /* --------------------------------------------------------------- edits */

    public function approveEdit($productId)
    {
        return DB::transaction(function () use ($productId) {
            $p = $this->product($productId, self::EDITED);
            $p->status = 'Active';
            $p->save();
            $this->log('approve edit', $p->id);

            return $p->product_name;
        });
    }

    /** Put back the figures from before the edit. */
    public function rejectEdit($productId)
    {
        return DB::transaction(function () use ($productId) {
            $p = $this->product($productId, self::EDITED);
            $before = EditedProduct::where('product_id', $p->id)->orderByDesc('id')->first();
            abort_unless($before, 422, 'No earlier figures to go back to. Use the portal. / Hakuna taarifa za awali, tumia portal.');

            // The edit added (qty_new − qty_old) to both qty and qty_remained.
            // A hidden product cannot be sold, so taking that back is exact.
            $added = (float) $p->qty - (float) $before->qty;
            $p->product_name = $before->product_name;
            $p->category = $before->category;
            $p->purchasing_price = $before->purchasing_price;
            $p->selling_price = $before->selling_price;
            $p->unit_of_measuer = $before->unit_of_measuer;
            $p->qty = $before->qty;
            $p->qty_remained = (float) $p->qty_remained - $added;
            $p->status = 'Active';
            $p->save();
            $this->log('undo edit', $p->id);

            return $p->product_name;
        });
    }

    /* ----------------------------------------------------------- transfers */

    public function approveTransfer($detailId)
    {
        return DB::transaction(function () use ($detailId) {
            $t = $this->transfer($detailId);
            foreach ([$t['source'], $t['dest']] as $p) {
                if ($p && $p->status === self::TRANSFER) {
                    $p->status = 'Active';
                    $p->save();
                }
            }
            $this->log('approve transfer', $detailId);

            return $t['source']->product_name ?? $t['dest']->product_name;
        });
    }

    /** Send the stock back to the store it came from and remove the new product. */
    public function rejectTransfer($detailId)
    {
        return DB::transaction(function () use ($detailId) {
            $t = $this->transfer($detailId);
            $qty = (float) $t['detail']->quantity_transfered;
            abort_unless($t['source'], 422, 'The product it came from is missing. Use the portal. / Bidhaa ya awali haipo, tumia portal.');
            abort_if($t['dest'] && $t['dest']->status !== self::TRANSFER, 422, 'The other store already has this stock. / Stoo nyingine tayari imeipokea.');

            $src = $t['source'];
            $src->qty = (float) $src->qty + $qty;
            $src->qty_remained = (float) $src->qty_remained + $qty;
            $src->status = 'Active';
            $src->save();
            optional($t['dest'])->delete();

            $t['detail']->status = 'Rejected';
            $t['detail']->save();
            $this->log('undo transfer', $detailId);

            return $src->product_name;
        });
    }

    /** Reject by product id (the portal links from either side of the transfer). */
    public function rejectTransferOfProduct($productId)
    {
        $t = $this->transfers((new OwnerOverview())->stores()->pluck('name', 'id'))
            ->first(fn ($t) => optional($t['source'])->id == $productId || optional($t['dest'])->id == $productId);
        abort_unless($t, 404, 'Already handled. / Tayari imeshughulikiwa.');

        return $this->rejectTransfer($t['detail']->id);
    }

    /* ------------------------------------------------------------- helpers */

    // Pending transfers: each transfer record with its source and new product,
    // kept when either side still waits.
    protected function transfers($stores)
    {
        $storeIds = $stores->keys()->all();
        $pending = Product::whereIn('store_id', $storeIds)->where('status', self::TRANSFER)->get()->keyBy('id');
        if ($pending->isEmpty()) {
            return collect();
        }

        $details = ProductTransferDetail::whereNotIn('status', ['Rejected', ProductTransferDetail::PENDING])
            ->where(fn ($q) => $q->whereIn('product_id', $pending->keys())->orWhereIn('to_store', $storeIds))
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        $sources = Product::whereIn('id', $details->pluck('product_id'))->get()->keyBy('id');
        $used = [];
        $out = collect();
        foreach ($details as $d) {
            $src = $sources->get($d->product_id);
            $dest = $this->destination($d, $src, $pending, $used);
            if ($dest) {
                $used[] = $dest->id;
            }
            $waiting = ($src && $src->status === self::TRANSFER) || $dest;
            if ($waiting) {
                $out->push(['detail' => $d, 'source' => $src, 'dest' => $dest]);
            }
        }

        return $out;
    }

    // The product the transfer created at the other store (not stored on the
    // record, so matched by store, name, quantity and time).
    protected function destination($d, $src, $pending, array $used)
    {
        if (!$src) {
            return null;
        }

        return $pending
            ->filter(fn ($p) => !in_array($p->id, $used) && $p->store_id == $d->to_store && $p->product_name === $src->product_name
                && (float) $p->qty == (float) $d->quantity_transfered)
            ->sortBy(fn ($p) => abs(strtotime((string) $p->reg_at) - strtotime((string) $d->date_transfared)))
            ->first();
    }

    protected function transfer($detailId)
    {
        $stores = (new OwnerOverview())->stores();
        $t = $this->transfers($stores->pluck('name', 'id'))->first(fn ($t) => $t['detail']->id == $detailId);
        abort_unless($t, 404, 'Already handled. / Tayari imeshughulikiwa.');

        // Lock both products while we change them.
        foreach (['source', 'dest'] as $side) {
            if ($t[$side]) {
                $t[$side] = Product::lockForUpdate()->find($t[$side]->id);
            }
        }

        return $t;
    }

    protected function product($id, $status)
    {
        $storeIds = (new OwnerOverview())->stores()->pluck('id');
        $p = Product::lockForUpdate()->whereIn('store_id', $storeIds)->find($id);
        abort_unless($p && $p->status === $status, 404, 'Already handled. / Tayari imeshughulikiwa.');

        return $p;
    }

    protected function changes($before, $p)
    {
        $out = [];
        $check = [
            'name' => ['product_name', $before->product_name, $p->product_name],
            'buy' => ['purchasing_price', (float) $before->purchasing_price, (float) $p->purchasing_price],
            'sell' => ['selling_price', (float) $before->selling_price, (float) $p->selling_price],
            // Stock in the store before and after (the edit adds the same amount to both totals).
            'qty' => ['qty_remained', (float) $p->qty_remained - ((float) $p->qty - (float) $before->qty), (float) $p->qty_remained],
            'unit' => ['unit_of_measuer', $before->unit_of_measuer, $p->unit_of_measuer],
        ];
        foreach ($check as $key => [, $old, $new]) {
            if ($old != $new) {
                $out[] = ['field' => $key, 'old' => $old, 'new' => $new];
            }
        }

        return $out;
    }

    protected function log($what, $id)
    {
        Log::info('Owner approvals: '.$what, ['id' => $id, 'by' => Auth::id()]);
    }
}
