<?php

namespace App\Http\Controllers\Tuli;

use App\Http\Controllers\Stock\ProfitReportController;
use App\Models\StoresTuli;
use Illuminate\Support\Facades\Auth;

/**
 * Hardware daily profit: same report as Mbao, on the tuli tables.
 */
class TuliProfitReportController extends ProfitReportController
{
    protected $role = 'Hardware';
    protected $route = 'profit-report-tuli';
    protected $moduleLabel = 'Hardware';
    protected $breadcrumb = 'Inventory (hard ware)';
    protected $salesTable = 'sales_tuli';
    protected $productsTable = 'products_tuli';
    protected $expensesTable = 'daily_expenses_tuli';
    protected $expenseTypesTable = 'daily_expense_types_tuli';
    protected $csvPrefix = 'hardware-daily-profit';
    protected $topRoute = 'top-products-tuli';
    protected $walkInCustomer = 1; // HardwareSales::WALK_IN_CUSTOMER

    // Hardware has one store.
    protected function storeId()
    {
        return StoresTuli::currentId();
    }

    protected function storeName()
    {
        return '';
    }

    protected function storeNote()
    {
        return '';
    }

    // Same filter as before: company, except company 1 sees all.
    protected function scopeSales($query)
    {
        $companyId = Auth::user()->company_id;

        return $query->when($companyId != 1, fn ($q) => $q->where('s.company_id', $companyId));
    }
}
