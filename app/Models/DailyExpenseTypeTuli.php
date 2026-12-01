<?php

namespace App\Models;

class DailyExpenseTypeTuli extends DailyExpenseType
{
	protected $table = 'daily_expense_types_tuli';

	public function expenses()
	{
		return $this->hasMany(DailyExpenseTuli::class, 'expense_type_id');
	}
}
