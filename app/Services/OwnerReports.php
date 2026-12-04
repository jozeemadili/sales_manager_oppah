<?php

namespace App\Services;

use App\Http\Controllers\Stock\CustomerStatementController;
use App\Http\Controllers\Stock\StoresController;
use App\Models\Invoice;
use App\Models\InvoicesTuli;
use App\Models\StoresTuli;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Ripoti (owner reports) for the staff app and its Excel/PDF exports:
 * sales (cash vs invoices), invoices by status, expenses by type and stock.
 * Mbao: one store or every store; Hardware: its one store. Sales and
 * expenses use the Daily Profit code, so the numbers match that report.
 */
class OwnerReports
{
    const TYPES = ['sales', 'invoices', 'expenses', 'stock'];
    const MODULES = ['mbao', 'hardware'];
    const INVOICE_STATUSES = ['Pending', 'Confirmed', 'Partial_Paid', 'Paid'];

    // Rows sent to the app per list; the Excel/PDF exports get every row.
    const APP_ROWS = 200;

    const TITLES = [
        'sales' => 'Sales / Mauzo',
        'invoices' => 'Invoices / Ankara',
        'expenses' => 'Expenses / Matumizi',
        'stock' => 'Stock / Stoo',
    ];

    public function report($type, $module, $storeId, Carbon $from, Carbon $to, $allRows = false)
    {
        $limit = $allRows ? null : self::APP_ROWS;
        $stores = (new OwnerOverview())->stores();

        $head = [
            'type' => $type,
            'module' => $module,
            'title' => self::TITLES[$type],
            'store' => $module === 'mbao' ? $storeId : null,
            'store_name' => $module === 'hardware' ? 'Hardware' : ($storeId ? $stores->firstWhere('id', $storeId)->name : 'All stores / Stoo zote'),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'generated' => now()->format('d/m/Y H:i'),
        ];

        return $head + match ($type) {
            'sales' => $this->sales($module, $storeId, $from, $to, $stores),
            'invoices' => $this->invoices($module, $storeId, $from, $to, $stores, $limit),
            'expenses' => $this->expenses($module, $storeId, $from, $to, $stores, $limit),
            'stock' => $this->stock($module, $storeId, $stores, $limit),
        };
    }

    /* ---------------------------------------------------------------- sales */

    protected function sales($module, $storeId, $from, $to, $stores)
    {
        $days = $this->profit($module, $storeId)->salesSplit($from, $to);
        $totals = $this->sumSales($days);

        // Every Mbao store: one line per store as well.
        $byStore = [];
        if ($module === 'mbao' && !$storeId) {
            foreach ($stores as $s) {
                $byStore[] = ['store' => $s->name] + $this->sumSales($this->profit('mbao', $s->id)->salesSplit($from, $to));
            }
        }

        return ['totals' => $totals, 'by_store' => $byStore, 'days' => $days->all()];
    }

    protected function sumSales($days)
    {
        $t = [];
        foreach (['cash', 'invoiced', 'total', 'cost'] as $k) {
            $t[$k] = round($days->sum($k), 2);
        }
        $t['gross'] = round($t['total'] - $t['cost'], 2);

        return $t;
    }

    /* ------------------------------------------------------------- invoices */

    protected function invoices($module, $storeId, $from, $to, $stores, $limit)
    {
        $base = $this->invoiceQuery($module, $storeId)
            ->whereBetween('i.invoice_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('i.status', self::INVOICE_STATUSES);

        $sums = (clone $base)->groupBy('i.status')
            ->get(['i.status', DB::raw('COUNT(*) as n'), DB::raw('SUM(i.total_invoice_amount) as total'), DB::raw('SUM(i.amount_paid) as paid'), DB::raw('SUM(i.amount_remained) as remained')])
            ->keyBy('status');

        $byStatus = collect(self::INVOICE_STATUSES)->map(fn ($st) => [
            'status' => $st,
            'count' => (int) ($sums[$st]->n ?? 0),
            'total' => round((float) ($sums[$st]->total ?? 0), 2),
            'paid' => round((float) ($sums[$st]->paid ?? 0), 2),
            // Only issued, unpaid invoices are owed (a few old "Paid" rows still carry a balance).
            'remained' => in_array($st, OwnerOverview::DEBT_STATUSES) ? round((float) ($sums[$st]->remained ?? 0), 2) : 0,
        ]);

        $customers = $module === 'hardware' ? 'customers_tuli' : 'customers';
        $storeNames = $stores->pluck('name', 'id');
        $count = (clone $base)->count();
        $rows = (clone $base)
            ->leftJoin($customers.' as c', 'c.id', '=', 'i.customer_id')
            ->orderByDesc('i.invoice_date')->orderByDesc('i.id')
            ->when($limit, fn ($q) => $q->limit($limit))
            ->get(['i.id', 'i.invoice_date', 'i.status', 'i.total_invoice_amount', 'i.amount_paid', 'i.amount_remained', 'c.name as customer', $module === 'mbao' ? 'i.store_id' : DB::raw('NULL as store_id')])
            ->map(fn ($i) => [
                'number' => CustomerStatementController::invoiceNumber($i),
                'date' => substr((string) $i->invoice_date, 0, 10),
                'customer' => $i->customer ?? '-',
                'store' => $storeNames[$i->store_id] ?? null,
                'status' => $i->status,
                'total' => round((float) $i->total_invoice_amount, 2),
                'paid' => round((float) $i->amount_paid, 2),
                'remained' => in_array($i->status, OwnerOverview::DEBT_STATUSES) ? round((float) $i->amount_remained, 2) : 0,
            ]);

        return [
            'totals' => [
                'count' => $byStatus->sum('count'),
                'total' => round($byStatus->sum('total'), 2),
                'paid' => round($byStatus->sum('paid'), 2),
                'remained' => round($byStatus->sum('remained'), 2),
            ],
            'by_status' => $byStatus->all(),
            'rows' => $rows->all(),
            'rows_total' => $count,
        ];
    }

    protected function invoiceQuery($module, $storeId)
    {
        $companyId = Auth::user()->company_id;
        $table = $module === 'hardware' ? (new InvoicesTuli())->getTable() : (new Invoice())->getTable();

        return DB::table($table.' as i')
            ->when($module === 'mbao', fn ($q) => $q->whereIn('i.store_id', $storeId ? [(int) $storeId] : (new OwnerOverview())->stores()->pluck('id')->all()))
            ->when($module === 'hardware' && $companyId != 1, fn ($q) => $q->where('i.company_id', $companyId));
    }

    /* ------------------------------------------------------------- expenses */

    protected function expenses($module, $storeId, $from, $to, $stores, $limit)
    {
        $all = $this->profit($module, $storeId)->expenseRows($from, $to);
        $total = round($all->sum('amount'), 2);
        $storeNames = $stores->pluck('name', 'id');

        $byType = $all->groupBy('type')->map(fn ($g, $type) => [
            'type' => $type,
            'count' => $g->count(),
            'amount' => round($g->sum('amount'), 2),
            'share' => $total > 0 ? round($g->sum('amount') / $total * 100, 1) : 0,
        ])->sortByDesc('amount')->values();

        $rows = $all->sortByDesc('expense_date')
            ->when($limit, fn ($c) => $c->take($limit))
            ->map(fn ($e) => [
                'date' => substr((string) $e->expense_date, 0, 10),
                'type' => $e->type,
                'description' => $e->description,
                'store' => $module === 'mbao' ? ($storeNames[$e->store_id] ?? null) : null,
                'amount' => round((float) $e->amount, 2),
            ])->values();

        return [
            'totals' => ['total' => $total, 'count' => $all->count(), 'types' => $byType->count()],
            'by_type' => $byType->all(),
            'rows' => $rows->all(),
            'rows_total' => $all->count(),
        ];
    }

    /* ---------------------------------------------------------------- stock */

    protected function stock($module, $storeId, $stores, $limit)
    {
        $low = StoresController::LOW_STOCK;
        $storeNames = $stores->pluck('name', 'id');
        $products = DB::table($module === 'hardware' ? 'products_tuli as p' : 'products as p')
            ->where('p.status', 'Active')
            ->when($module === 'hardware', fn ($q) => $q->where('p.store_id', StoresTuli::currentId()))
            ->when($module === 'mbao', fn ($q) => $q->whereIn('p.store_id', $storeId ? [(int) $storeId] : $stores->pluck('id')->all()))
            ->orderBy('p.product_name')
            ->get(['p.product_name', 'p.store_id', 'p.unit_of_measuer', 'p.qty_remained', 'p.purchasing_price', 'p.selling_price']);

        $row = fn ($p) => [
            'name' => $p->product_name,
            'store' => $module === 'mbao' ? ($storeNames[$p->store_id] ?? null) : null,
            'unit' => $p->unit_of_measuer,
            'qty' => (float) $p->qty_remained,
            'buy' => (float) $p->purchasing_price,
            'sell' => (float) $p->selling_price,
            // Negative stock shows as a negative value, so the columns add up to the totals.
            'value' => round((float) $p->qty_remained * (float) $p->purchasing_price, 2),
            'sell_value' => round((float) $p->qty_remained * (float) $p->selling_price, 2),
        ];

        $out = $products->filter(fn ($p) => $p->qty_remained <= 0);
        $lowList = $products->filter(fn ($p) => $p->qty_remained > 0 && $p->qty_remained <= $low)->sortBy('qty_remained');
        $all = $products->map($row);

        return [
            'low_level' => $low,
            'totals' => [
                'products' => $products->count(),
                'value' => round($all->sum('value'), 2), // same as the overview's stock value
                'sell_value' => round($all->sum('sell_value'), 2),
                'low' => $lowList->count(),
                'out' => $out->count(),
            ],
            'low' => $lowList->map($row)->values()->all(),
            'out' => $out->map($row)->values()->all(),
            // The app shows the biggest values first; exports list everything A-Z.
            'rows' => $limit ? $all->sortByDesc('value')->take($limit)->values()->all() : $all->values()->all(),
            'rows_total' => $all->count(),
        ];
    }

    /* -------------------------------------------------------------- exports */

    /**
     * The report as titled tables, for the Excel and PDF exports:
     * [['title' => ..., 'cols' => [[label, numeric?], ...], 'rows' => [[...]], 'foot' => [...]|null], ...]
     */
    public function tables(array $r)
    {
        $t = $r['totals'];
        $mbao = $r['module'] === 'mbao';
        $allStores = $mbao && !$r['store'];
        $table = fn ($title, $cols, $rows, $foot = null) => compact('title', 'cols', 'rows', 'foot');
        $c = fn ($label, $num = false) => [$label, $num];

        switch ($r['type']) {
            case 'sales':
                $out = [$table('Summary / Muhtasari', [$c('Item'), $c('Amount (TSh)', true)], [
                    ['Cash sales / Mauzo ya cash', $t['cash']],
                    ['Invoice sales / Mauzo ya ankara', $t['invoiced']],
                    ['Total sales / Jumla ya mauzo', $t['total']],
                    ['Cost of goods / Gharama ya bidhaa', $t['cost']],
                    ['Gross profit / Faida ghafi', $t['gross']],
                ])];
                if ($r['by_store']) {
                    $out[] = $table('By store / Kwa stoo', [$c('Store'), $c('Cash', true), $c('Invoices', true), $c('Total', true), $c('Gross profit', true)],
                        array_map(fn ($s) => [$s['store'], $s['cash'], $s['invoiced'], $s['total'], $s['gross']], $r['by_store']),
                        ['TOTAL', $t['cash'], $t['invoiced'], $t['total'], $t['gross']]);
                }
                // Only days that had sales.
                $days = array_filter($r['days'], fn ($d) => $d['total'] != 0 || $d['cost'] != 0);
                $out[] = $table('By day (days with sales) / Kwa siku (zenye mauzo)', [$c('Date'), $c('Cash', true), $c('Invoices', true), $c('Total', true), $c('Cost', true), $c('Gross profit', true)],
                    array_map(fn ($d) => [$d['date'], $d['cash'], $d['invoiced'], $d['total'], $d['cost'], round($d['total'] - $d['cost'], 2)], array_values($days)),
                    ['TOTAL', $t['cash'], $t['invoiced'], $t['total'], $t['cost'], $t['gross']]);

                return $out;

            case 'invoices':
                $cols = array_merge([$c('Number'), $c('Date'), $c('Customer')], $allStores ? [$c('Store')] : [], [$c('Status'), $c('Amount', true), $c('Paid', true), $c('Balance', true)]);

                return [
                    $table('By status / Kwa hali', [$c('Status'), $c('Invoices', true), $c('Amount', true), $c('Paid', true), $c('Balance', true)],
                        array_map(fn ($s) => [$s['status'], $s['count'], $s['total'], $s['paid'], $s['remained']], $r['by_status']),
                        ['TOTAL', $t['count'], $t['total'], $t['paid'], $t['remained']]),
                    $table('Invoices / Ankara', $cols, array_map(fn ($i) => array_merge([$i['number'], $i['date'], $i['customer']], $allStores ? [$i['store']] : [], [$i['status'], $i['total'], $i['paid'], $i['remained']]), $r['rows'])),
                ];

            case 'expenses':
                return [
                    $table('By type / Kwa aina', [$c('Type'), $c('Entries', true), $c('Amount', true), $c('Share %', true)],
                        array_map(fn ($x) => [$x['type'], $x['count'], $x['amount'], $x['share']], $r['by_type']),
                        ['TOTAL', $t['count'], $t['total'], $t['total'] > 0 ? 100 : 0]),
                    $table('All expenses / Matumizi yote', array_merge([$c('Date'), $c('Type'), $c('Description')], $allStores ? [$c('Store')] : [], [$c('Amount', true)]),
                        array_map(fn ($x) => array_merge([$x['date'], $x['type'], $x['description']], $allStores ? [$x['store']] : [], [$x['amount']]), $r['rows']),
                        array_merge(['TOTAL', '', ''], $allStores ? [''] : [], [$t['total']])),
                ];

            default: // stock
                $cols = array_merge([$c('Product')], $allStores ? [$c('Store')] : [], [$c('Unit'), $c('Qty', true), $c('Buy price', true), $c('Sell price', true), $c('Value (buy)', true), $c('Value (sell)', true)]);
                $line = fn ($p) => array_merge([$p['name']], $allStores ? [$p['store']] : [], [$p['unit'], $p['qty'], $p['buy'], $p['sell'], $p['value'], $p['sell_value']]);
                $blank = array_fill(0, count($cols) - 3, '');

                return [
                    $table('Summary / Muhtasari', [$c('Item'), $c('Value', true)], [
                        ['Products / Bidhaa', $t['products']],
                        ['Stock value at buying price / Thamani (bei ya kununua)', $t['value']],
                        ['Stock value at selling price / Thamani (bei ya kuuza)', $t['sell_value']],
                        ['Low stock (1-'.$r['low_level'].') / Zinakaribia kuisha', $t['low']],
                        ['Out of stock / Zimeisha', $t['out']],
                    ]),
                    $table('Out of stock / Zimeisha', $cols, array_map($line, $r['out'])),
                    $table('Low stock / Zinakaribia kuisha (1-'.$r['low_level'].')', $cols, array_map($line, $r['low'])),
                    $table('All products / Bidhaa zote', $cols, array_map($line, $r['rows']), array_merge(['TOTAL'], $blank, [$t['value'], $t['sell_value']])),
                ];
        }
    }

    public function fileName(array $r, $ext)
    {
        $place = $r['module'] === 'hardware' ? 'hardware' : 'mbao-'.preg_replace('/[^a-z0-9]+/', '-', strtolower($r['store'] ? $r['store_name'] : 'all-stores'));

        return 'oppah-'.$r['type'].'-'.trim($place, '-').'_'.$r['from'].'_to_'.$r['to'].'.'.$ext;
    }

    /* -------------------------------------------------------------- helpers */

    protected function profit($module, $storeId)
    {
        return $module === 'hardware' ? new HardwareProfit() : (new OwnerOverview())->mbaoProfit($storeId);
    }
}
