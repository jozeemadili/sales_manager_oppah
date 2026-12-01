<?php

namespace App\Models;

/**
 * Hardware daily (running) expenses. Same rules as the Mbao ones, own tables.
 */
class DailyExpenseTuli extends DailyExpense
{
	protected $table = 'daily_expenses_tuli';

	public function type()
	{
		return $this->belongsTo(DailyExpenseTypeTuli::class, 'expense_type_id');
	}

	public function store()
	{
		return $this->belongsTo(StoresTuli::class, 'store_id');
	}
}
