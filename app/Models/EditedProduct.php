<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class EditedProduct
 * 
 * @property int $id
 * @property int $product_id
 * @property string $product_name
 * @property int $qty
 * @property int $category
 * @property float $purchasing_price
 * @property float $selling_price
 * @property string $description
 * @property string|null $unit_of_measuer
 * @property int $edited_by
 * @property string $reason_for_editing
 * @property Carbon $date_edited
 * 
 * @property Product $product
 * @property User $user
 *
 * @package App\Models
 */
class EditedProduct extends Model
{
	protected $table = 'edited_products';
	public $timestamps = false;

	protected $casts = [
		'product_id' => 'int',
		'qty' => 'int',
		'category' => 'int',
		'purchasing_price' => 'float',
		'selling_price' => 'float',
		'edited_by' => 'int',
		'store_id' => 'int',
		'new_category' => 'int',
		'new_purchasing_price' => 'float',
		'new_selling_price' => 'float',
		'stock_before' => 'float',
		'stock_counted' => 'float',
		'decided_by' => 'int',
	];

	protected $dates = [
		'date_edited',
		'decided_at',
	];

	protected $fillable = [
		'product_id',
		'product_name',
		'qty',
		'category',
		'purchasing_price',
		'selling_price',
		'description',
		'unit_of_measuer',
		'edited_by',
		'reason_for_editing',
		'date_edited',
		// Stock edit requests (see App\Services\StockRequests)
		'request_status',
		'store_id',
		'new_product_name',
		'new_category',
		'new_purchasing_price',
		'new_selling_price',
		'new_unit',
		'stock_before',
		'stock_counted',
		'decided_by',
		'decided_at',
		'decision_note',
	];

	// request_status: NULL = written by the old code (a plain "before" snapshot).
	const PENDING = 'Pending';
	const APPROVED = 'Approved';
	const REJECTED = 'Rejected';
	const RETURNED = 'Return'; // stock back from an invoice (history only)

	public function scopePending($query)
	{
		return $query->where('request_status', self::PENDING);
	}

	public function decider()
	{
		return $this->belongsTo(User::class, 'decided_by');
	}

	public function product()
	{
		return $this->belongsTo(Product::class);
	}

	public function user()
	{
		return $this->belongsTo(User::class, 'edited_by');
	}

	public function category()
	{
		return $this->belongsTo(Category::class, 'category');
	}
}
