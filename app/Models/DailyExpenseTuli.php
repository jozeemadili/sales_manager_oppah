<?php

namespace App\Models;

use Carbon\Carbon;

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

	// Hardware has no End Day: own entries, on the day they were recorded.
	public function canBeChangedBy(User $user)
	{
		if ($user->hasFullAccess()) {
			return true;
		}

		return $this->recorded_by === $user->id
			&& Carbon::parse($this->created_at)->isToday();
	}

	public function dayClosed()
	{
		return false;
	}
}
