<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Class Store
 * 
 * @property int $id
 * @property string $name
 * @property string $physica_addres
 * @property int $reg_by
 * @property Carbon $reg_at
 * @property string $status
 * @property int $company_id
 * 
 * @property User $user
 * @property Company $company
 *
 * @package App\Models
 */
class Store extends Model
{
	protected $table = 'stores';
	public $timestamps = false;

	protected $casts = [
		'reg_by' => 'int',
		'company_id' => 'int'
	];

	protected $dates = [
		'reg_at'
	];

	protected $fillable = [
		'name',
		'physica_addres',
		'reg_by',
		'reg_at',
		'status',
		'company_id'
	];

	public function user()
	{
		return $this->belongsTo(User::class, 'reg_by');
	}

	public function company()
	{
		return $this->belongsTo(Company::class);
	}

	// Default store for admins who have not picked one (matched by name).
	const MAIN_STORE_NAME = 'MZINGA';

	// Session key for the store an admin picked in the header switcher.
	const SESSION_KEY = 'current_store_id';

	public static function mainStore()
	{
		return static::where('name', 'like', '%'.self::MAIN_STORE_NAME.'%')->first();
	}

	/**
	 * The store the user is working in. Cashiers (and every other non-admin)
	 * are locked to their own store (users.office_location); admins work in
	 * the store picked in the header switcher, Mzinga until they pick one.
	 */
	public static function currentId(?User $user = null)
	{
		$user = $user ?: Auth::user();

		if (!$user) {
			return null;
		}

		if (!$user->hasFullAccess()) {
			return $user->office_location ? (int) $user->office_location : null;
		}

		$picked = session(self::SESSION_KEY);
		if ($picked && static::whereKey($picked)->exists()) {
			return (int) $picked;
		}

		return optional(static::mainStore())->id ?? ($user->office_location ? (int) $user->office_location : null);
	}

	public static function current(?User $user = null)
	{
		$id = static::currentId($user);

		return $id ? static::find($id) : null;
	}
}
