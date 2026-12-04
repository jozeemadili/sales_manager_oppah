<?php

namespace App\Services;

use App\Http\Controllers\Stock\CustomerStatementController;
use App\Models\Customer;
use App\Models\CustomersTuli;
use App\Models\Invoice;
use App\Models\InvoicesTuli;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

/**
 * Madeni (debts) for the owner: who owes what across Mbao (every store) and
 * Hardware, oldest debt first. A debt is an issued invoice that is not fully
 * paid (Confirmed / Partial_Paid), the same rule as the owner overview, so
 * the totals here equal the "Madeni" figure on Leo kwa ufupi.
 */
class OwnerDebts
{
    const MODULES = ['mbao', 'hardware'];

    // Age buckets in days, for the "how old is the money" bar.
    const BUCKETS = [30, 60, 90];

    /**
     * Customers who owe, oldest unpaid invoice first.
     * $module: all / mbao / hardware. $storeId: one Mbao store (null = all).
     */
    public function debtors($module = 'all', $storeId = null, $search = '')
    {
        $rows = collect();
        foreach (self::MODULES as $m) {
            if ($module === 'all' || $module === $m) {
                $rows = $rows->merge($this->debtorRows($m, $storeId, $search));
            }
        }
        $rows = $rows->sortBy('oldest')->values();

        $aging = array_fill_keys(['d30', 'd60', 'd90', 'older'], 0.0);
        foreach (self::MODULES as $m) {
            if ($module === 'all' || $module === $m) {
                foreach ($this->invoices($m, $storeId)->get(['invoice_date', 'amount_remained']) as $i) {
                    $aging[$this->bucket($i->invoice_date)] += (float) $i->amount_remained;
                }
            }
        }

        return [
            'totals' => [
                'owing' => round($rows->sum('owing'), 2),
                'customers' => $rows->count(),
                'invoices' => $rows->sum('invoices'),
                'overdue' => round($rows->sum('overdue'), 2),
            ],
            'aging' => $aging,
            'overdue_days' => OwnerOverview::OVERDUE_DAYS,
            'debtors' => $rows->all(),
        ];
    }

    /** One customer: their unpaid invoices and a text/link to send them. */
    public function debtor($module, $customerId)
    {
        $customer = $module === 'hardware' ? CustomersTuli::find($customerId) : Customer::find($customerId);
        abort_unless($customer && $this->visible($customer->company_id), 404, 'Customer not found. / Mteja hayupo.');

        $invoices = $this->invoices($module, null)
            ->where('customer_id', $customer->id)
            ->orderBy('invoice_date')
            ->get();

        $storeNames = $module === 'mbao' ? (new OwnerOverview())->stores()->pluck('name', 'id') : collect();

        $list = $invoices->map(fn ($i) => [
            'id' => $i->id,
            'number' => CustomerStatementController::invoiceNumber($i),
            'date' => optional($i->invoice_date)->format('d/m/Y'),
            'age_days' => $this->age($i->invoice_date),
            'status' => $i->status,
            'store' => $storeNames[$i->store_id ?? 0] ?? null,
            'total' => (float) $i->total_invoice_amount,
            'paid' => (float) $i->amount_paid,
            'remained' => (float) $i->amount_remained,
            // Mbao invoices have a public PDF (same as the QR on the invoice).
            'pdf_url' => $module === 'mbao' ? route('free-quotation-download', $i->id) : null,
        ])->values();

        // Mbao: the signed statement link printed as QR on reminders (no login needed).
        $statementUrl = $module === 'mbao'
            ? URL::temporarySignedRoute('customer-statement-public', now()->addDays(CustomerStatementController::QR_LINK_DAYS), ['id' => $customer->id])
            : null;

        return [
            'module' => $module,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $this->phone($customer->phone),
                'whatsapp' => $this->whatsapp($customer->phone),
                'address' => $customer->physical_addres,
            ],
            'totals' => [
                'owing' => round($list->sum('remained'), 2),
                'invoices' => $list->count(),
                'oldest_days' => $list->max('age_days'),
            ],
            'invoices' => $list->all(),
            'statement_url' => $statementUrl,
        ];
    }

    /* ------------------------------------------------------------- helpers */

    protected function debtorRows($module, $storeId, $search)
    {
        $customers = $module === 'hardware' ? 'customers_tuli' : 'customers';
        $cutoff = Carbon::today()->subDays(OwnerOverview::OVERDUE_DAYS);
        $search = trim((string) $search);

        return $this->invoices($module, $storeId, 'i')
            ->join($customers.' as c', 'c.id', '=', 'i.customer_id')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('c.name', 'like', "%$search%")->orWhere('c.phone', 'like', '%'.ltrim(preg_replace('/\D/', '', $search), '0').'%')))
            ->groupBy('c.id', 'c.name', 'c.phone')
            ->selectRaw('c.id, c.name, c.phone, COUNT(*) as invoices, SUM(i.amount_remained) as owing, MIN(i.invoice_date) as oldest,
                SUM(CASE WHEN i.invoice_date < ? THEN i.amount_remained ELSE 0 END) as overdue', [$cutoff])
            ->toBase()
            ->get()
            ->map(fn ($r) => [
                'module' => $module,
                'id' => (int) $r->id,
                'name' => $r->name,
                'phone' => $this->phone($r->phone),
                'whatsapp' => $this->whatsapp($r->phone),
                'invoices' => (int) $r->invoices,
                'owing' => round((float) $r->owing, 2),
                'overdue' => round((float) $r->overdue, 2),
                'oldest' => substr((string) $r->oldest, 0, 10),
                'oldest_days' => $this->age($r->oldest),
            ]);
    }

    /** Unpaid issued invoices of a module the admin can see. */
    // $alias: table alias when the caller joins other tables.
    protected function invoices($module, $storeId, $alias = null)
    {
        $model = $module === 'hardware' ? new InvoicesTuli() : new Invoice();
        $query = $model->newQuery();
        $col = fn ($c) => $alias ? "$alias.$c" : $c;
        if ($alias) {
            $query->from($model->getTable().' as '.$alias);
        }
        $companyId = Auth::user()->company_id;

        return $query
            ->whereIn($col('status'), OwnerOverview::DEBT_STATUSES)
            ->where($col('amount_remained'), '>', 0)
            ->when($module === 'mbao', fn ($q) => $q->whereIn($col('store_id'), $storeId ? [(int) $storeId] : (new OwnerOverview())->stores()->pluck('id')->all()))
            ->when($module === 'hardware' && $companyId != 1, fn ($q) => $q->where($col('company_id'), $companyId));
    }

    // Local number "07xx..." or null when the saved phone is not a number.
    protected function phone($raw)
    {
        $digits = ltrim(preg_replace('/\D/', '', (string) $raw), '0');
        if (str_starts_with($digits, '255') && strlen($digits) > 10) {
            $digits = substr($digits, 3);
        }

        return strlen($digits) >= 9 ? '0'.$digits : null;
    }

    protected function whatsapp($raw)
    {
        $local = $this->phone($raw);

        return $local ? '255'.substr($local, 1) : null;
    }

    protected function visible($companyId)
    {
        $mine = Auth::user()->company_id;

        return $mine == 1 || $companyId == $mine;
    }

    protected function age($date)
    {
        return $date ? Carbon::parse($date)->startOfDay()->diffInDays(Carbon::today()) : null;
    }

    protected function bucket($date)
    {
        $age = $this->age($date) ?? 0;
        foreach (self::BUCKETS as $limit) {
            if ($age <= $limit) {
                return 'd'.$limit;
            }
        }

        return 'older';
    }
}
