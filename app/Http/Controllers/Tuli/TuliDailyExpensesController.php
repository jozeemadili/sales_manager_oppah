<?php

namespace App\Http\Controllers\Tuli;

use App\Http\Controllers\Stock\DailyExpensesController;
use App\Models\DailyExpenseTuli;
use App\Models\DailyExpenseTypeTuli;
use App\Models\StoresTuli;

/**
 * Hardware daily (running) expenses: same page and rules as Mbao, but its own
 * tables and the hardware store. Not affected by Mbao End Day.
 */
class TuliDailyExpensesController extends DailyExpensesController
{
    protected $expenseModel = DailyExpenseTuli::class;
    protected $typeModel = DailyExpenseTypeTuli::class;
    protected $role = 'Hardware';
    protected $routes = [
        'index' => 'daily-expenses-tuli',
        'store' => 'daily-expenses-tuli-store',
        'update' => 'daily-expenses-tuli-update',
        'delete' => 'daily-expenses-tuli-delete',
        'types' => 'daily-expense-types-tuli-store',
    ];
    protected $moduleLabel = 'Hardware';

    protected function mainStore()
    {
        $store = StoresTuli::find(StoresTuli::currentId());
        abort_unless($store, 403, 'No active hardware store found.');

        return $store;
    }
}
