<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class ProductTransferDetail
 * 
 * @property int $id
 * @property int $product_id
 * @property int $from_store
 * @property int $to_store
 * @property string $transfer_details
 * @property int $quantity_transfered
 * @property int $quantity_remained
 * @property string $status
 * @property int $transfered_by
 * @property Carbon $date_transfared
 * 
 * @property User $user
 * @property Product $product
 * @property Store $store
 *
 * @package App\Models
 */
class ProductTransferDetail extends Model
{
	protected $table = 'product_transfer_details';
	public $timestamps = false;

	protected $casts = [
		'product_id' => 'int',
		'from_store' => 'int',
		'to_store' => 'int',
		'quantity_transfered' => 'float',
		'quantity_remained'=> 'float',
		'transfered_by' => 'int',
		'dest_product_id' => 'int',
		'decided_by' => 'int'
	];

	protected $dates = [
		'decided_at',
		'date_transfared'
	];

	protected $fillable = [
		'product_id',
		'from_store',
		'to_store',
		'transfer_details',
		'quantity_transfered',
		'quantity_remained',
		'status',
		'transfered_by',
		'date_transfared',
		'dest_product_id',
		'decided_by',
		'decided_at',
		'decision_note',
	];

	// Transfer requests start Pending; the old code wrote 'Approved' at once.
	const PENDING = 'Pending';
	const APPROVED = 'Approved';
	const REJECTED = 'Rejected';

	public function scopePending($query)
	{
		return $query->where('status', self::PENDING);
	}

	public function decider()
	{
		return $this->belongsTo(User::class, 'decided_by');
	}

	public function user()
	{
		return $this->belongsTo(User::class, 'transfered_by');
	}

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function store()
	{
		return $this->belongsTo(Store::class, 'to_store');
	}
	public function store_from()
	{
		return $this->belongsTo(Store::class, 'from_store');
	}
}
