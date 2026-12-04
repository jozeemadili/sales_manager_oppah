<?php

namespace App\Services;

use App\Http\Livewire\SalesManagement\QuickSale;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePaymentDetail;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mbao selling for the staff app: cash sale, invoice, confirm, payment.
 * Writes exactly the rows the portal screens write (QuickSale, OparateSales,
 * InvoiceController), so every report and the End Day figures include them.
 * Each method runs in one transaction and locks the products it touches, so
 * two phones selling the last pieces at once cannot both succeed.
 */
class MbaoSales
{
    /**
     * Completed walk-in sale. $items: [['product_id', 'qty', 'price'?]].
     * A price below the product's selling price is recorded as a discount
     * (a higher price is allowed and sold as is),
     * like the portal's discount button. Returns the receipt data.
     */
    public static function cashSale(User $user, array $items, float $received)
    {
        return DB::transaction(function () use ($user, $items, $received) {
            $lines = self::lockLines($items);
            $total = 0;

            foreach ($lines as &$line) {
                $original = (float) $line['product']->selling_price;
                $price = isset($line['price']) && $line['price'] !== null ? round((float) $line['price'], 2) : $original;

                // The cashier may go below (discount) or above the selling price.
                if ($price <= 0) {
                    self::fail('items', 'Price for '.$line['product']->product_name.' must be above 0. / Bei ya '.$line['product']->product_name.' iwe juu ya 0.');
                }

                $line['original'] = $original;
                $line['price'] = $price;
                $total += $price * $line['qty'];
            }
            unset($line);

            if ($received + 0.001 < $total) {
                self::fail('received', 'Money received is less than the total. / Fedha uliyopokea ni ndogo kuliko jumla.');
            }

            $now = Carbon::now()->format('Y-m-d H:i:s');
            $firstId = null;

            foreach ($lines as $line) {
                $discount = round($line['original'] - $line['price'], 2);

                $sale = Sale::create([
                    'product_id' => $line['product']->id,
                    'quantity' => $line['qty'],
                    'original_price' => $line['original'],
                    'selling_price' => $line['price'],
                    'discount_percent' => $discount > 0 && $line['original'] > 0 ? round($discount / $line['original'] * 100, 2) : 0,
                    'discount_amount' => max(0, $discount),
                    'sold_by' => $user->id,
                    'status' => $discount > 0 ? 'sold_discounted' : 'sold',
                    'date_sold' => $now,
                    'company_id' => $user->company_id,
                    'customer_id' => QuickSale::WALK_IN_CUSTOMER,
                ]);
                $firstId = $firstId ?? $sale->id;

                self::takeStock($line['product'], $line['qty'], true);
            }

            return self::cashReceipt($firstId);
        });
    }

    /** Receipt of one cash sale (all rows one cashier completed in one go). */
    public static function cashReceipt($firstSaleId)
    {
        $first = Sale::find($firstSaleId);
        if (!$first) {
            return null;
        }

        $rows = Sale::with('product')
            ->where('sold_by', $first->sold_by)
            ->where('customer_id', QuickSale::WALK_IN_CUSTOMER)
            ->whereIn('status', QuickSale::SOLD_STATUSES)
            ->where('date_sold', $first->date_sold)
            ->orderBy('id')
            ->get();

        return [
            'receipt' => 'QUICK-'.$first->id,
            'id' => $first->id,
            'date' => Carbon::parse($first->date_sold)->format('d/m/Y H:i'),
            'by' => optional(User::find($first->sold_by))->first_name,
            'store' => optional(optional($rows->first())->product)->store_id ? optional(Store::find($rows->first()->product->store_id))->name : null,
            'items' => $rows->map(fn ($s) => [
                'name' => optional($s->product)->product_name,
                'qty' => (float) $s->quantity,
                'price' => (float) $s->selling_price,
                'original_price' => (float) ($s->original_price ?: $s->selling_price),
                'total' => (float) $s->quantity * (float) $s->selling_price,
            ])->all(),
            'total' => (float) $rows->sum(fn ($s) => $s->quantity * $s->selling_price),
        ];
    }

    /**
     * New invoice for a customer at the products' selling prices (as on the
     * portal). With $confirm the stock is taken out at once, as the portal's
     * Confirm button does; $paidNow records a first payment.
     */
    public static function createInvoice(User $user, int $customerId, array $items, bool $confirm, float $paidNow = 0)
    {
        return DB::transaction(function () use ($user, $customerId, $items, $confirm, $paidNow) {
            $lines = self::lockLines($items);
            $total = array_sum(array_map(fn ($l) => $l['qty'] * (float) $l['product']->selling_price, $lines));

            if ($paidNow > $total + 0.001) {
                self::fail('paid_now', 'Payment is more than the invoice total. / Malipo yamezidi jumla ya ankara.');
            }

            $invoice = Invoice::create([
                'invoice_date' => Carbon::now(),
                'reg_by' => $user->id,
                'status' => 'Pending',
                'company_id' => $user->company_id,
                'customer_id' => $customerId,
                'total_invoice_amount' => $total,
                'amount_paid' => 0,
                'amount_remained' => $total,
                'store_id' => Store::currentId($user),
            ]);

            foreach ($lines as $line) {
                $item = InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $line['product']->id,
                    'qty' => $line['qty'],
                    'price' => $line['product']->selling_price,
                    'status' => 'Pending',
                ]);

                Sale::create([
                    'product_id' => $line['product']->id,
                    'quantity' => $line['qty'],
                    'selling_price' => $line['product']->selling_price,
                    'sold_by' => $user->id,
                    'status' => 'invoiced',
                    'date_sold' => Carbon::now()->format('Y-m-d H:i:s'),
                    'company_id' => $user->company_id,
                    'customer_id' => $customerId,
                    'invoice_issued_id' => $item->id,
                ]);
            }

            if ($confirm) {
                self::confirmInvoice($invoice->id);
            }

            if ($paidNow > 0) {
                self::pay($user, $invoice->id, $paidNow);
            }

            return $invoice->fresh();
        });
    }

    /** The portal's Confirm: date set to now, stock taken out. */
    public static function confirmInvoice($invoiceId)
    {
        return DB::transaction(function () use ($invoiceId) {
            $invoice = Invoice::visibleToUser()->lockForUpdate()->findOrFail($invoiceId);

            if ($invoice->status !== 'Pending') {
                self::fail('invoice', 'This invoice is already confirmed. / Ankara hii imeshathibitishwa.');
            }

            $items = InvoiceItem::where('invoice_id', $invoice->id)->get();
            foreach ($items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                if (!$product) {
                    continue;
                }
                if ((float) $product->qty_remained < (float) $item->qty) {
                    self::fail('items', 'Not enough '.$product->product_name.' in stock (left: '.(float) $product->qty_remained.'). / '.$product->product_name.' hazitoshi stoo (zimebaki: '.(float) $product->qty_remained.').');
                }
                $product->invoiced_qty = $item->qty;
                $product->qty_remained -= $item->qty;
                $product->save();
            }

            $invoice->status = 'Confirmed';
            $invoice->invoice_date = Carbon::now();
            $invoice->save();

            return $invoice;
        });
    }

    /** The portal's payment button (InvoiceController::invoiceStatusUpdatePaid). */
    public static function pay(User $user, $invoiceId, float $amount)
    {
        return DB::transaction(function () use ($user, $invoiceId, $amount) {
            $invoice = Invoice::visibleToUser()->lockForUpdate()->findOrFail($invoiceId);
            $amount = round($amount, 2);

            if ($invoice->status === 'Pending') {
                self::fail('amount', 'Confirm the invoice before taking payment. / Thibitisha ankara kwanza kabla ya kupokea malipo.');
            }
            if ($amount <= 0 || $amount > (float) $invoice->amount_remained + 0.001) {
                self::fail('amount', 'Amount must be above 0 and not more than '.number_format($invoice->amount_remained).'. / Kiasi kiwe juu ya 0 na kisizidi '.number_format($invoice->amount_remained).'.');
            }

            $invoice->amount_paid += $amount;
            $invoice->amount_remained -= $amount;

            if ($invoice->amount_remained <= 0.001) {
                $invoice->amount_remained = 0;
                $invoice->status = 'Paid';
                $invoice->paid_by = $user->first_name;
                $invoice->date_paid = Carbon::now();
            } else {
                $invoice->status = 'Partial_Paid';
            }
            $invoice->save();

            $payment = InvoicePaymentDetail::create([
                'invoice_no' => $invoice->id,
                'amount_submitted' => $amount,
                'date_payed' => Carbon::now(),
                'status' => 'Paid',
                'payer_id' => $user->first_name,
                'receipt_number' => 'REC-'.time().'-'.$invoice->id,
                'channel' => 'App',
            ]);

            if ($invoice->status === 'Paid') {
                InvoiceItem::where('invoice_id', $invoice->id)->update([
                    'status' => 'Paid', 'paid_by' => $user->first_name, 'date_paid' => Carbon::now(),
                ]);
            }

            return $payment;
        });
    }

    /** Products of the current store, locked, with quantities checked. */
    private static function lockLines(array $items)
    {
        $storeId = Store::currentId() ?? -1;
        $lines = [];

        foreach ($items as $item) {
            $id = (int) ($item['product_id'] ?? 0);
            $qty = round((float) ($item['qty'] ?? 0), 2);

            if ($qty <= 0) {
                self::fail('items', 'Quantity must be above 0. / Idadi iwe zaidi ya 0.');
            }

            $lines[$id] = [
                'qty' => ($lines[$id]['qty'] ?? 0) + $qty,
                'price' => $item['price'] ?? null,
            ];
        }

        if (!$lines) {
            self::fail('items', 'Add at least one item. / Ongeza angalau bidhaa moja.');
        }

        $products = Product::where('status', 'Active')
            ->where('store_id', $storeId)
            ->whereIn('id', array_keys($lines))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($lines as $id => &$line) {
            $product = $products[$id] ?? null;
            if (!$product) {
                self::fail('items', 'A product is not in this store any more. / Bidhaa moja haipo tena kwenye stoo hii.');
            }
            if ((float) $product->qty_remained < $line['qty']) {
                self::fail('items', 'Not enough '.$product->product_name.' in stock (left: '.(float) $product->qty_remained.'). / '.$product->product_name.' hazitoshi stoo (zimebaki: '.(float) $product->qty_remained.').');
            }
            $line['product'] = $product;
        }
        unset($line);

        return array_values($lines);
    }

    private static function takeStock(Product $product, $qty, $sold)
    {
        $product->qty_remained -= $qty;
        if ($sold) {
            $product->qty_sold += $qty;
        }
        $product->save();
    }

    private static function fail($field, $message)
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
