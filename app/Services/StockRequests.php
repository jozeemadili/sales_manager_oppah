<?php

namespace App\Services;

use App\Models\Category;
use App\Models\EditedProduct;
use App\Models\Product;
use App\Models\ProductTransferDetail;
use App\Models\Store;
use App\Models\User;
use App\Services\Push\Notifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Mbao stock requests: moving stock to another store, or editing a product
 * (name, category, prices, unit, stock count). A cashier's request changes
 * NOTHING until an admin approves it; meanwhile the product stays on sale.
 * An admin's own request is approved at once (recorded as approved by them).
 *
 * Approve applies the change then, checking the stock again (sales may have
 * happened since the request). Reject only closes the request.
 *
 * Requests made by the old code (product hidden with status "edited" /
 * "edited_transfer") are still handled by OwnerApprovals.
 */
class StockRequests
{
    /* ------------------------------------------------------------ requests */

    /**
     * @param array $d product_name, category, purchasing_price, selling_price,
     *                 unit, stock (the count in the store now), reason
     */
    public function requestEdit(Product $p, array $d, User $by)
    {
        $this->mustBeAllowed($p, $by);
        abort_if(EditedProduct::pending()->where('product_id', $p->id)->exists(), 422,
            'This product already has an edit waiting for approval. / Bidhaa hii tayari ina ombi linalosubiri.');

        $row = EditedProduct::create([
            'product_id' => $p->id,
            // the figures before the edit (same as the old code kept)
            'product_name' => $p->product_name,
            'qty' => (int) $p->qty,
            'category' => $p->category,
            'purchasing_price' => $p->purchasing_price,
            'selling_price' => $p->selling_price,
            'description' => 'na',
            'unit_of_measuer' => $p->unit_of_measuer,
            'edited_by' => $by->id,
            'reason_for_editing' => trim($d['reason']),
            'date_edited' => Carbon::now(),
            // what is asked for
            'request_status' => EditedProduct::PENDING,
            'store_id' => $p->store_id,
            'new_product_name' => trim($d['product_name']),
            'new_category' => (int) $d['category'],
            'new_purchasing_price' => (float) $d['purchasing_price'],
            'new_selling_price' => (float) $d['selling_price'],
            'new_unit' => trim($d['unit']),
            'stock_before' => (float) $p->qty_remained,
            'stock_counted' => (float) $d['stock'],
        ]);

        if ($by->hasFullAccess()) {
            $this->approveEdit($row->id, 'Approved by the admin who made it. / Imeidhinishwa na admin aliyeiomba.', $by);
        }

        return $row->fresh();
    }

    public function requestTransfer(Product $p, $toStore, $qty, $reason, User $by)
    {
        $this->mustBeAllowed($p, $by);
        $qty = (float) $qty;
        $to = Store::where('company_id', $p->company_id)->where('status', 'Active')->find($toStore);
        abort_unless($to, 422, 'Choose a store to send to. / Chagua stoo ya kupeleka.');
        abort_if((int) $to->id === (int) $p->store_id, 422, 'Choose a different store. / Chagua stoo nyingine.');
        abort_unless($qty > 0, 422, 'Quantity must be above 0. / Idadi iwe juu ya 0.');
        abort_if($qty > (float) $p->qty_remained, 422,
            'Only '.$this->qty($p->qty_remained).' in stock. / Zimebaki '.$this->qty($p->qty_remained).' tu.');

        $row = ProductTransferDetail::create([
            'product_id' => $p->id,
            'from_store' => $p->store_id,
            'to_store' => $to->id,
            'transfer_details' => trim((string) $reason),
            'quantity_remained' => (float) $p->qty_remained,
            'quantity_transfered' => $qty,
            'status' => ProductTransferDetail::PENDING,
            'transfered_by' => $by->id,
            'date_transfared' => Carbon::now(),
        ]);

        if ($by->hasFullAccess()) {
            $this->approveTransfer($row->id, 'Approved by the admin who made it. / Imeidhinishwa na admin aliyeiomba.', $by);
        }

        return $row->fresh();
    }

    /* ----------------------------------------------------------- decisions */

    public function approveEdit($id, $note = null, ?User $by = null)
    {
        $by = $by ?? Auth::user();
        $this->mustDecide($by);

        $row = DB::transaction(function () use ($id, $note, $by) {
            $r = $this->pendingEdit($id);
            $p = Product::lockForUpdate()->find($r->product_id);
            abort_unless($p, 422, 'The product no longer exists. / Bidhaa haipo tena.');

            // The count is applied as a change, so sales since the request stay counted.
            $change = (float) $r->stock_counted - (float) $r->stock_before;
            $stock = (float) $p->qty_remained + $change;
            abort_if($stock < 0, 422, 'Stock would go below zero: '.$this->qty($p->qty_remained).' left now, change '
                .$this->qty($change).'. Reject and ask for a new count. / Stoo ingekuwa chini ya sifuri. Kataa uombe hesabu mpya.');

            $p->product_name = $r->new_product_name;
            $p->category = $r->new_category;
            $p->purchasing_price = $r->new_purchasing_price;
            $p->selling_price = $r->new_selling_price;
            $p->unit_of_measuer = $r->new_unit;
            $p->qty = (float) $p->qty + $change;
            $p->qty_remained = $stock;
            $p->save();

            $this->close($r, EditedProduct::APPROVED, $note, $by, 'request_status');

            return $r;
        });
        $this->log('approve edit', $row->id, $by);
        $this->tellRequester($row->edited_by, $by, 'edit', $row->id, true, $row->new_product_name, $note);

        return $row->new_product_name;
    }

    public function rejectEdit($id, $note = null, ?User $by = null)
    {
        $by = $by ?? Auth::user();
        $this->mustDecide($by);
        $row = DB::transaction(function () use ($id, $note, $by) {
            $r = $this->pendingEdit($id);
            $this->close($r, EditedProduct::REJECTED, $note, $by, 'request_status');

            return $r;
        });
        $this->log('reject edit', $row->id, $by);
        $this->tellRequester($row->edited_by, $by, 'edit', $row->id, false, $row->product_name, $note);

        return $row->product_name;
    }

    public function approveTransfer($id, $note = null, ?User $by = null)
    {
        $by = $by ?? Auth::user();
        $this->mustDecide($by);

        [$row, $name] = DB::transaction(function () use ($id, $note, $by) {
            $t = $this->pendingTransfer($id);
            $src = Product::lockForUpdate()->find($t->product_id);
            abort_unless($src, 422, 'The product no longer exists. / Bidhaa haipo tena.');
            $qty = (float) $t->quantity_transfered;
            abort_if($qty > (float) $src->qty_remained, 422, 'Only '.$this->qty($src->qty_remained).' left now at '
                .$this->storeName($t->from_store).'. Reject it or ask for a smaller transfer. / Zimebaki '.$this->qty($src->qty_remained).' tu.');

            $src->qty = (float) $src->qty - $qty;
            $src->qty_remained = (float) $src->qty_remained - $qty;
            $src->save();

            // Same product already at the other store: add to it; else a new line there.
            $dest = Product::lockForUpdate()
                ->where('company_id', $src->company_id)
                ->where('store_id', $t->to_store)
                ->where('status', 'Active')
                ->whereRaw('LOWER(TRIM(product_name)) = ?', [mb_strtolower(trim($src->product_name))])
                ->where('category', $src->category)
                ->where('selling_price', $src->selling_price)
                ->where('purchasing_price', $src->purchasing_price)
                ->where('unit_of_measuer', $src->unit_of_measuer)
                ->orderBy('id')
                ->first();
            if ($dest) {
                $dest->qty = (float) $dest->qty + $qty;
                $dest->qty_remained = (float) $dest->qty_remained + $qty;
                $dest->save();
            } else {
                $dest = Product::create([
                    'product_name' => $src->product_name,
                    'qty' => $qty,
                    'category' => $src->category,
                    'store_id' => $t->to_store,
                    'barcode' => $src->barcode,
                    'purchasing_price' => $src->purchasing_price,
                    'selling_price' => $src->selling_price,
                    'description' => $src->description,
                    'company_id' => $src->company_id,
                    'expire_date' => $src->expire_date,
                    'created_by' => $t->transfered_by,
                    'reg_at' => Carbon::now(),
                    'status' => 'Active',
                    'qty_sold' => 0,
                    'invoiced_qty' => 0,
                    'qty_remained' => $qty,
                    'unit_of_measuer' => $src->unit_of_measuer,
                ]);
            }

            $t->dest_product_id = $dest->id;
            $this->close($t, ProductTransferDetail::APPROVED, $note, $by, 'status');

            return [$t, $src->product_name];
        });
        $this->log('approve transfer', $row->id, $by);
        $this->tellRequester($row->transfered_by, $by, 'transfer', $row->id, true, $name, $note);

        return $name;
    }

    public function rejectTransfer($id, $note = null, ?User $by = null)
    {
        $by = $by ?? Auth::user();
        $this->mustDecide($by);
        $row = DB::transaction(function () use ($id, $note, $by) {
            $t = $this->pendingTransfer($id);
            $this->close($t, ProductTransferDetail::REJECTED, $note, $by, 'status');

            return $t;
        });
        $name = optional(Product::find($row->product_id))->product_name ?? '-';
        $this->log('reject transfer', $row->id, $by);
        $this->tellRequester($row->transfered_by, $by, 'transfer', $row->id, false, $name, $note);

        return $name;
    }

    /* -------------------------------------------------------------- lists */

    /** Waiting requests in the Idhinisha shape (app and portal). */
    public function pendingItems()
    {
        $storeIds = $this->storeIds();
        $stores = Store::whereIn('id', $storeIds)->pluck('name', 'id');

        $edits = EditedProduct::pending()->whereIn('store_id', $storeIds)->orderByDesc('id')->get();
        $transfers = ProductTransferDetail::pending()->whereIn('from_store', $storeIds)->orderByDesc('id')->get();
        $products = Product::whereIn('id', $edits->pluck('product_id')->merge($transfers->pluck('product_id')))->get()->keyBy('id');
        $names = $this->userNames($edits->pluck('edited_by')->merge($transfers->pluck('transfered_by')));
        $cats = Category::whereIn('id', $edits->pluck('category')->merge($edits->pluck('new_category')))->pluck('name', 'id');

        return [
            'edits' => $edits->map(fn ($r) => [
                'type' => 'edit',
                'id' => $r->id,
                'product' => $r->product_name,
                'unit' => $r->unit_of_measuer,
                'store' => $stores[$r->store_id] ?? null,
                'by' => $names[$r->edited_by] ?? null,
                'date' => substr((string) $r->date_edited, 0, 16),
                'reason' => $r->reason_for_editing,
                'can_undo' => true,
                'changes' => $this->changes($r, $cats),
                'qty_now' => (float) optional($products->get($r->product_id))->qty_remained,
            ])->values()->all(),
            'transfers' => $transfers->map(fn ($t) => [
                'type' => 'transfer',
                'id' => $t->id,
                'product' => optional($products->get($t->product_id))->product_name ?? '-',
                'unit' => optional($products->get($t->product_id))->unit_of_measuer,
                'from' => $stores[$t->from_store] ?? $this->storeName($t->from_store),
                'to' => $this->storeName($t->to_store),
                'qty' => (float) $t->quantity_transfered,
                'available' => (float) optional($products->get($t->product_id))->qty_remained,
                'by' => $names[$t->transfered_by] ?? null,
                'date' => substr((string) $t->date_transfared, 0, 16),
                'reason' => $t->transfer_details,
                'can_undo' => true,
            ])->values()->all(),
        ];
    }

    /** Pending request per product, for the products list (badges, buttons). */
    public static function pendingFor($productIds)
    {
        $ids = collect($productIds)->all();

        return [
            'edits' => EditedProduct::pending()->whereIn('product_id', $ids)->pluck('id', 'product_id')->all(),
            'transfers' => ProductTransferDetail::pending()->whereIn('product_id', $ids)
                ->selectRaw('product_id, SUM(quantity_transfered) as qty')->groupBy('product_id')->pluck('qty', 'product_id')->all(),
        ];
    }

    /** Requests for the Stock Requests page: admins all their stores, others their own. */
    public function history(User $user, $status = null, $type = null)
    {
        $storeIds = $user->hasFullAccess() ? $this->storeIds() : [Store::currentId($user)];

        $edits = collect();
        if ($type !== 'transfer') {
            $edits = EditedProduct::with(['user', 'decider'])
                ->whereNotNull('request_status')->where('request_status', '!=', EditedProduct::RETURNED)
                ->whereIn('store_id', $storeIds)
                ->when(!$user->hasFullAccess(), fn ($q) => $q->where('edited_by', $user->id))
                ->when($status, fn ($q) => $q->where('request_status', $status))
                ->orderByDesc('id')->limit(200)->get();
        }
        $transfers = collect();
        if ($type !== 'edit') {
            // New-style requests only: pending, or decided (old rows have no decided_at).
            $transfers = ProductTransferDetail::with(['user', 'decider', 'product'])
                ->whereIn('from_store', $storeIds)
                ->where(fn ($q) => $q->where('status', ProductTransferDetail::PENDING)->orWhereNotNull('decided_at'))
                ->when(!$user->hasFullAccess(), fn ($q) => $q->where('transfered_by', $user->id))
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderByDesc('id')->limit(200)->get();
        }

        return [$edits, $transfers];
    }

    public static function pendingCount(User $user)
    {
        if (!$user->hasFullAccess()) {
            return EditedProduct::pending()->where('edited_by', $user->id)->count()
                + ProductTransferDetail::pending()->where('transfered_by', $user->id)->count();
        }
        $storeIds = (new static())->storeIds();

        return EditedProduct::pending()->whereIn('store_id', $storeIds)->count()
            + ProductTransferDetail::pending()->whereIn('from_store', $storeIds)->count();
    }

    /* ------------------------------------------------------------ helpers */

    // Cashiers: products of their own store only. Admins: stores they can see.
    protected function mustBeAllowed(Product $p, User $by)
    {
        $ok = $by->hasFullAccess()
            ? in_array($p->store_id, $this->storeIds())
            : (int) $p->store_id === (int) Store::currentId($by);
        abort_unless($ok, 403, 'This product belongs to another store. / Bidhaa hii ni ya stoo nyingine.');
        abort_unless($p->status === 'Active', 422,
            'This product is waiting for an older approval. Approve or reject that first. / Bidhaa hii inasubiri idhini ya zamani.');
    }

    protected function mustDecide(?User $by)
    {
        abort_unless($by && $by->hasFullAccess(), 403, 'Only admins can approve or reject. / Ni admin tu wanaoweza kuidhinisha.');
    }

    protected function pendingEdit($id)
    {
        $r = EditedProduct::pending()->whereIn('store_id', $this->storeIds())->lockForUpdate()->find($id);
        abort_unless($r, 404, 'Already handled. / Tayari imeshughulikiwa.');

        return $r;
    }

    protected function pendingTransfer($id)
    {
        $t = ProductTransferDetail::pending()->whereIn('from_store', $this->storeIds())->lockForUpdate()->find($id);
        abort_unless($t, 404, 'Already handled. / Tayari imeshughulikiwa.');

        return $t;
    }

    protected function close($row, $status, $note, User $by, $statusColumn)
    {
        $row->{$statusColumn} = $status;
        $row->decided_by = $by->id;
        $row->decided_at = Carbon::now();
        $row->decision_note = $note ? mb_substr(trim($note), 0, 500) : null;
        $row->save();
    }

    // Only what changes, old → new (the app shows these lines).
    public function changes(EditedProduct $r, $cats)
    {
        $check = [
            'name' => [$r->product_name, $r->new_product_name],
            'category' => [$cats[$r->category] ?? $r->category, $cats[$r->new_category] ?? $r->new_category],
            'buy' => [(float) $r->purchasing_price, (float) $r->new_purchasing_price],
            'sell' => [(float) $r->selling_price, (float) $r->new_selling_price],
            'qty' => [(float) $r->stock_before, (float) $r->stock_counted],
            'unit' => [$r->unit_of_measuer, $r->new_unit],
        ];
        $out = [];
        foreach ($check as $field => [$old, $new]) {
            if ((string) $old !== (string) $new) {
                $out[] = ['field' => $field, 'old' => $old, 'new' => $new];
            }
        }

        return $out;
    }

    // Tell the cashier (push + Arifa) what happened to their request.
    protected function tellRequester($userId, User $by, $type, $id, $approved, $product, $note)
    {
        if (!$userId || (int) $userId === (int) $by->id) {
            return;
        }
        try {
            $user = User::find($userId);
            if (!$user) {
                return;
            }
            $what = $type === 'edit' ? ['Stock edit', 'Marekebisho ya stoo'] : ['Transfer', 'Uhamisho'];
            $title = $approved
                ? "{$what[0]} approved: $product / {$what[1]} yameidhinishwa: $product"
                : "{$what[0]} rejected: $product / {$what[1]} yamekataliwa: $product";
            $note = $note ? str_replace(' / ', ' - ', trim($note)) : null;
            $body = $note ? "$note / $note" : ($approved ? 'The change is now in stock. / Mabadiliko yamewekwa stoo.' : 'Nothing was changed. / Hakuna kilichobadilishwa.');
            (new Notifier())->send($user, 'request_decided', $title, $body, ['kind' => $type, 'request_id' => $id], "decided_$type:$id");
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function storeIds()
    {
        return (new OwnerOverview())->stores()->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    protected function storeName($id)
    {
        return Store::whereKey($id)->value('name') ?? 'Store #'.$id;
    }

    protected function userNames($ids)
    {
        return User::whereIn('id', collect($ids)->filter()->unique()->all())->get(['id', 'first_name', 'last_name'])
            ->mapWithKeys(fn ($u) => [$u->id => trim($u->first_name.' '.$u->last_name)]);
    }

    protected function qty($v)
    {
        return rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    }

    protected function log($what, $id, $by)
    {
        Log::info('Stock requests: '.$what, ['id' => $id, 'by' => optional($by)->id]);
    }
}
