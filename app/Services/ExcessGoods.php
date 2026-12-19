<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceGoodsMove;
use App\Models\InvoiceItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Excess (Mbao): goods a customer paid for but has not collected yet.
 *
 * Each invoice line has qty_uncollected (0 = all taken). Stock still leaves
 * at Confirm, so these pieces are sold but still physically in the yard.
 * Every change is kept in invoice_goods_moves (qty > 0 left behind,
 * qty < 0 given out), which the End Day report reads.
 *
 * Money held ("excess") on an invoice = what was paid minus the value of the
 * goods already taken, never below 0 nor above the value still in the yard.
 */
class ExcessGoods
{
    // Only invoices whose stock already left the store (confirmed).
    const STATUSES = ['Confirmed', 'Partial_Paid', 'Paid'];

    /**
     * Set how many of each line are still in the yard. $left: [item_id => qty].
     * Lines not named stay as they are.
     */
    public static function set(User $user, $invoiceId, array $left)
    {
        return DB::transaction(function () use ($user, $invoiceId, $left) {
            $invoice = Invoice::visibleToUser()->lockForUpdate()->findOrFail($invoiceId);
            if (!in_array($invoice->status, self::STATUSES, true)) {
                self::fail('Confirm the invoice first. / Thibitisha ankara kwanza.');
            }

            $items = InvoiceItem::where('invoice_id', $invoice->id)->lockForUpdate()->get()->keyBy('id');
            $now = Carbon::now();

            foreach ($left as $itemId => $qty) {
                $item = $items[(int) $itemId] ?? null;
                if (!$item) {
                    self::fail('An item is not on this invoice. / Bidhaa moja haipo kwenye ankara hii.');
                }
                $qty = round((float) $qty, 2);
                if ($qty < 0 || $qty > (float) $item->qty + 0.001) {
                    self::fail('Left behind must be from 0 to '.(float) $item->qty.'. / Kiasi kilichobaki kiwe kati ya 0 na '.(float) $item->qty.'.');
                }

                $delta = round($qty - (float) $item->qty_uncollected, 2);
                if (abs($delta) < 0.001) {
                    continue;
                }

                $item->qty_uncollected = $qty;
                $item->save();

                InvoiceGoodsMove::create([
                    'invoice_id' => $invoice->id,
                    'invoice_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'store_id' => $invoice->store_id,
                    'qty' => $delta,
                    'price' => (float) $item->price,
                    'user_id' => $user->id,
                    'created_at' => $now,
                ]);
            }

            return $invoice;
        });
    }

    /** The customer took everything still in the yard. */
    public static function releaseAll(User $user, $invoiceId)
    {
        $left = InvoiceItem::where('invoice_id', $invoiceId)->where('qty_uncollected', '>', 0)
            ->pluck('id')->mapWithKeys(fn ($id) => [$id => 0])->all();

        return self::set($user, $invoiceId, $left);
    }

    /** Keep qty_uncollected within qty after a line's quantity went down. */
    public static function clampItem(InvoiceItem $item, ?User $user = null)
    {
        if ((float) $item->qty_uncollected > (float) $item->qty) {
            $invoice = $item->invoice;
            InvoiceGoodsMove::create([
                'invoice_id' => $item->invoice_id,
                'invoice_item_id' => $item->id,
                'product_id' => $item->product_id,
                'store_id' => optional($invoice)->store_id,
                'qty' => round((float) $item->qty - (float) $item->qty_uncollected, 2),
                'price' => (float) $item->price,
                'user_id' => optional($user)->id,
                'created_at' => Carbon::now(),
            ]);
            $item->qty_uncollected = max(0, (float) $item->qty);
            $item->save();
        }
    }

    /**
     * Sold pieces still in the yard per product: [product_id => qty]. Not in
     * qty_remained (stock left at Confirm), but physically still there.
     */
    public static function yardQty($productIds)
    {
        $ids = collect($productIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        return InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->whereIn('invoices.status', self::STATUSES)
            ->whereIn('invoice_items.product_id', $ids)
            ->where('invoice_items.qty_uncollected', '>', 0)
            ->groupBy('invoice_items.product_id')
            ->selectRaw('invoice_items.product_id, SUM(invoice_items.qty_uncollected) AS yard')
            ->pluck('yard', 'invoice_items.product_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    /** Goods value still in the yard and money held for it, on one invoice. */
    public static function forInvoice(Invoice $invoice)
    {
        $items = $invoice->relationLoaded('invoice_items') ? $invoice->invoice_items : $invoice->invoice_items()->with('product')->get();

        $linesValue = 0;
        $goodsValue = 0;
        $lines = [];
        foreach ($items as $it) {
            $linesValue += (float) $it->qty * (float) $it->price;
            $left = (float) $it->qty_uncollected;
            if ($left > 0) {
                $value = $left * (float) $it->price;
                $goodsValue += $value;
                $lines[] = [
                    'item_id' => $it->id,
                    'name' => optional($it->product)->product_name,
                    'unit' => optional($it->product)->unit_of_measuer,
                    'qty' => $left,
                    'price' => (float) $it->price,
                    'value' => $value,
                ];
            }
        }

        $taken = $linesValue - $goodsValue;
        $money = max(0, min($goodsValue, (float) $invoice->amount_paid - $taken));

        return ['goods_value' => round($goodsValue, 2), 'money' => round($money, 2), 'lines' => $lines];
    }

    /**
     * Every invoice with goods still in the yard. $storeIds: null = all stores.
     */
    public static function outstanding($storeIds = null)
    {
        $invoices = Invoice::with(['customer', 'store', 'invoice_items.product'])
            ->whereIn('status', self::STATUSES)
            ->whereHas('invoice_items', fn ($q) => $q->where('qty_uncollected', '>', 0))
            ->when($storeIds !== null, fn ($q) => $q->whereIn('store_id', (array) $storeIds))
            ->orderBy('invoice_date')
            ->get();

        $rows = $invoices->map(function (Invoice $i) {
            $x = self::forInvoice($i);

            return [
                'id' => $i->id,
                'number' => 'OP000'.$i->id.'/025',
                'date' => optional($i->invoice_date)->format('d/m/Y'),
                'age_days' => $i->invoice_date ? Carbon::parse($i->invoice_date)->startOfDay()->diffInDays(Carbon::today()) : null,
                'customer' => optional($i->customer)->name,
                'customer_id' => $i->customer_id,
                'store' => optional($i->store)->name,
                'status' => $i->status,
                'paid' => (float) $i->amount_paid,
                'remained' => (float) $i->amount_remained,
                'goods_value' => $x['goods_value'],
                'money' => $x['money'],
                'lines' => $x['lines'],
            ];
        })->values()->all();

        return [
            'rows' => $rows,
            'count' => count($rows),
            'goods_value' => round(array_sum(array_column($rows, 'goods_value')), 2),
            'money' => round(array_sum(array_column($rows, 'money')), 2),
        ];
    }

    /** Goods left behind and given out on one day, for one store. */
    public static function movesOn($storeId, ?Carbon $day = null)
    {
        $day = $day ?? Carbon::today();
        $moves = InvoiceGoodsMove::with(['invoice.customer', 'product', 'user'])
            ->when($storeId !== null, fn ($q) => $q->where('store_id', $storeId))
            ->whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->orderBy('id')
            ->get()
            ->map(fn ($m) => [
                'time' => $m->created_at->format('H:i'),
                'invoice_id' => $m->invoice_id,
                'number' => 'OP000'.$m->invoice_id.'/025',
                'customer' => optional(optional($m->invoice)->customer)->name,
                'name' => optional($m->product)->product_name,
                'qty' => abs($m->qty),
                'value' => round(abs($m->qty) * $m->price, 2),
                'by' => optional($m->user)->first_name,
                'held' => $m->qty > 0,
            ]);

        $held = $moves->where('held', true)->values();
        $released = $moves->where('held', false)->values();

        return [
            'held' => $held->all(),
            'held_value' => round($held->sum('value'), 2),
            'released' => $released->all(),
            'released_value' => round($released->sum('value'), 2),
        ];
    }

    /** Excess block of the Mbao End Day report (also saved in the snapshot). */
    public static function dayReport($storeId)
    {
        return ['outstanding' => self::outstanding($storeId === null ? null : [$storeId])] + self::movesOn($storeId);
    }

    private static function fail($message)
    {
        throw ValidationException::withMessages(['items' => $message]);
    }
}
