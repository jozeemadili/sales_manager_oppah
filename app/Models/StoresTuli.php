<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class StoresTuli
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
 *
 * @package App\Models
 */
class StoresTuli extends Model
{
	protected $table = 'stores_tuli';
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

	/**
	 * The hardware store for the logged-in user's company. Hardware has one
	 * store; users.office_location holds the Mbao store, so it must not be
	 * used to pick hardware products.
	 */
	public static function currentId()
	{
		return static::where('company_id', \Illuminate\Support\Facades\Auth::user()->company_id)
			->where('status', 'Active')
			->orderBy('id')
			->value('id') ?? -1;
	}

	public function user()
	{
		return $this->belongsTo(User::class, 'reg_by');
	}
}
