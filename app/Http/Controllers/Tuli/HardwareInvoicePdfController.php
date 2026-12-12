<?php

namespace App\Http\Controllers\Tuli;

use App\Http\Controllers\Controller;
use App\Models\InvoicesTuli;
use App\TIRAClient\Scripts\Classes\Utils;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * A Hardware invoice (or proforma) as a PDF, from a signed link: the app
 * downloads it to share on WhatsApp. Same page as the Mbao invoice PDF.
 */
class HardwareInvoicePdfController extends Controller
{
    public function show($id)
    {
        $invoice = InvoicesTuli::with(['invoice_items_tuli.products_tuli', 'customers_tuli', 'company'])->findOrFail($id);

        // The PDF page reads the Mbao names: items, item->Product, customer.
        $items = $invoice->invoice_items_tuli->each(fn ($item) => $item->setRelation('Product', $item->products_tuli));
        $invoice->setRelation('invoice_items', $items);
        $invoice->setRelation('customer', $invoice->customers_tuli);

        $utils = new Utils();
        $qrcode = $utils->svgToBase64($utils->getQrcode(url()->current(), 50, 'svg'));
        $name = ($invoice->status === 'Pending' ? 'proforma_' : 'invoice_').'HW'.$invoice->id.'.pdf';

        return Pdf::loadView('admin.tuli_sales_management.invoice-download', ['quotation' => $invoice, 'qrcode' => $qrcode])->download($name);
    }
}
