<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * A Mbao day-to-day running cost recorded for a store on a given date.
 * Not tied to an inventory (inventory expenses live in `expenses_records`).
 */
class DailyExpense extends Model
{
	protected $table = 'daily_expenses';

	// Non-admins may record up to this many days back.
	const BACKDATE_DAYS = 7;

	protected $casts = [
		'expense_type_id' => 'int',
		'amount' => 'float',
		'store_id' => 'int',
		'company_id' => 'int',
		'recorded_by' => 'int',
	];

	protected $dates = [
		'expense_date',
	];

	protected $fillable = [
		'expense_type_id',
		'amount',
		'expense_date',
		'store_id',
		'description',
		'company_id',
		'recorded_by',
		'status',
	];

	public function type()
	{
		return $this->belongsTo(DailyExpenseType::class, 'expense_type_id');
	}

	public function store()
	{
		return $this->belongsTo(Store::class, 'store_id');
	}

	public function user()
	{
		return $this->belongsTo(User::class, 'recorded_by');
	}

	public function scopeActive($query)
	{
		return $query->where('status', 'Active');
	}

	// Admins can always change an entry. Others: only their own, and (Mbao)
	// only while that day is still open — once End Day closes the day for
	// this store the entry is locked. Same window as recording (BACKDATE_DAYS).
	public function canBeChangedBy(User $user)
	{
		if ($user->hasFullAccess()) {
			return true;
		}
		if ($this->recorded_by !== $user->id) {
			return false;
		}
		$date = Carbon::parse($this->expense_date)->startOfDay();
		if ($date->lt(Carbon::today()->subDays(static::BACKDATE_DAYS))) {
			return false;
		}

		return !$this->dayClosed();
	}

	// End Day done for this entry's store and date (a reopened day is open again).
	public function dayClosed()
	{
		$date = Carbon::parse($this->expense_date)->toDateString();
		// Remembered for this request only (a list asks once per row).
		$cache = request()->attributes;
		$key = 'mbao_day_closed:'.$this->store_id.':'.$date;
		if (!$cache->has($key)) {
			$cache->set($key, DayClosure::where('store_id', $this->store_id)
				->where('status', 'Closed')
				->whereDate('business_date', $date)
				->exists());
		}

		return $cache->get($key);
	}

	// Why a non-admin cannot change it (for the list).
	public function lockReason(User $user)
	{
		if ($user->hasFullAccess() || $this->canBeChangedBy($user)) {
			return null;
		}
		if ($this->recorded_by === $user->id && $this->dayClosed()) {
			return 'day_closed';
		}

		return 'other';
	}
}
