<?php

namespace App\Http\Livewire\TuliSalesManagement;

use Livewire\Component;
use App\Models\SalesTuli;
use App\Models\ProductsTuli;
use App\Models\DailyExpenseTuli;
use App\Models\StoresTuli;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class HardwareDashboard extends Component
{
    public $sales = [];

    public $summary = [];

    public $expenseTypes = [];

    public function render()
    {
        $companyId = Auth::user()->company_id;

        /*
        |--------------------------------------------------------------------------
        | Base Query
        |--------------------------------------------------------------------------
        */

        $query = SalesTuli::query();

        if ($companyId != 1) {
            $query->where('company_id', $companyId);
        }
        $productQuery = ProductsTuli::query();
        /*
        |--------------------------------------------------------------------------
        | Summary Cards
        |--------------------------------------------------------------------------
        */

        $this->summary = [

            // Total Generated Amount Today
            'generated_amount' => (clone $query)
                ->whereDate('date_sold', today())
                ->sum(DB::raw('quantity * selling_price')),
        
        
            // Total Paid Amount Today
            // Completed sales today
            'paid_amount' => (clone $query)
            ->whereDate('date_sold', today())
            ->whereIn('status', [
                'sold_invoiced_completed',
                'sold',
                'sold_discounted'
            ])
            ->sum(DB::raw('quantity * selling_price')),
        
        
            // Remaining Unpaid Today
            // Partial + Pending today
            'unpaid_amount' => (clone $query)
            ->whereDate('date_sold', today())
            ->whereNotIn('status', [
                'sold_invoiced_completed',
                'sold',
                'sold_discounted'
            ])
            ->sum(DB::raw('quantity * selling_price')),
        
        
            // Total Unpaid All Time
            'unpaid_overall' => (clone $query)
            ->whereNotIn('status', [
                'sold_invoiced_completed',
                'sold',
                'sold_discounted'
            ])
            ->sum(DB::raw('quantity * selling_price')),

                // Current Stock Value
            'sumProduct' => (clone $productQuery)
    ->sum(DB::raw('qty_remained * purchasing_price')),
        
        ];

        /*
        |--------------------------------------------------------------------------
        | Daily (running) expenses - hardware store
        |--------------------------------------------------------------------------
        */

        // Columns qualified: the by-type list joins the types table, which also
        // has company_id and status.
        $expenses = DailyExpenseTuli::where('daily_expenses_tuli.status', 'Active')
            ->where('daily_expenses_tuli.company_id', $companyId)
            ->where('daily_expenses_tuli.store_id', StoresTuli::currentId());

        $monthStart = now()->startOfMonth()->toDateString();

        $this->summary['expenses_today'] = (float) (clone $expenses)->whereDate('daily_expenses_tuli.expense_date', today())->sum('daily_expenses_tuli.amount');
        $this->summary['expenses_month'] = (float) (clone $expenses)->where('daily_expenses_tuli.expense_date', '>=', $monthStart)->sum('daily_expenses_tuli.amount');
        $this->summary['net_today'] = $this->summary['paid_amount'] - $this->summary['expenses_today'];

        // This month by type, biggest first.
        $this->expenseTypes = (clone $expenses)
            ->where('daily_expenses_tuli.expense_date', '>=', $monthStart)
            ->join('daily_expense_types_tuli as t', 't.id', '=', 'daily_expenses_tuli.expense_type_id')
            ->groupBy('t.name')
            ->orderByDesc('total')
            ->get(['t.name', DB::raw('COUNT(*) as entries'), DB::raw('SUM(daily_expenses_tuli.amount) as total')])
            ->map(fn ($r) => ['name' => $r->name, 'entries' => (int) $r->entries, 'total' => (float) $r->total])
            ->all();

        /*
        |--------------------------------------------------------------------------
        | Monthly Sales Chart
        |--------------------------------------------------------------------------
        */

        $chart = SalesTuli::select(
                DB::raw('MONTH(date_sold) as month'),
                DB::raw('SUM(quantity * selling_price) as total_sales')
            )
            ->whereYear('date_sold', now()->year);

        if ($companyId != 1) {
            $chart->where('company_id', $companyId);
        }

        $chart = $chart
            ->groupBy(DB::raw('MONTH(date_sold)'))
            ->orderBy(DB::raw('MONTH(date_sold)'))
            ->get();

        $this->sales = [];

        for ($month = 1; $month <= 12; $month++) {

            $record = $chart->where('month', $month)->first();

            $this->sales[] = $record
                ? (float) $record->total_sales
                : 0;
        }

        return view('livewire.tuli-sales-management.hardware-dashboard');
    }
}