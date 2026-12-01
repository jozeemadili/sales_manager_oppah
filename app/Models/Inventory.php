<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Class Inventory
 * 
 * @property int $id
 * @property string $company_name
 * @property string $vihecle_no
 * @property string $description
 * @property Carbon $inventory_date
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
class Inventory extends Model
{
	protected $table = 'inventories';
	public $timestamps = false;

	protected $casts = [
		'reg_by' => 'int',
		'company_id' => 'int',
		'store_id' => 'int'
	];

	protected $dates = [
		'inventory_date',
		'reg_at'
	];

	protected $fillable = [
		'company_name',
		'vihecle_no',
		'description',
		'inventory_date',
		'reg_by',
		'reg_at',
		'status',
		'company_id',
		'store_id',
	];

	public function user()
	{
		return $this->belongsTo(User::class, 'reg_by');
	}

	public function company()
	{
		return $this->belongsTo(Company::class);
	}
	public function store()
{
    return $this->belongsTo(Store::class, 'store_id');
}

	// Lists: admins see every store, everyone else only their own store.
	public function scopeVisibleToUser($query)
	{
		$query->where('inventories.company_id', Auth::user()->company_id);

		return Auth::user()->hasFullAccess() ? $query : $query->where('inventories.store_id', Store::currentId() ?? -1);
	}

	// Can the logged-in user open / change this delivery?
	public function isVisibleToUser()
	{
		return (int) $this->company_id === (int) Auth::user()->company_id
			&& (Auth::user()->hasFullAccess() || (int) $this->store_id === (int) Store::currentId());
	}

	// Lines of stock received in this delivery.
	public function items()
	{
		return $this->hasMany(ProductsInventory::class, 'inventory_id');
	}
}
