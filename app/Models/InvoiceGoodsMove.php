<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * History of goods left behind (qty > 0) or given out (qty < 0) on a Mbao
 * invoice line. See App\Services\ExcessGoods.
 */
class InvoiceGoodsMove extends Model
{
    protected $table = 'invoice_goods_moves';
    public $timestamps = false;

    protected $casts = [
        'qty' => 'float',
        'price' => 'float',
        'created_at' => 'datetime',
    ];

    protected $fillable = [
        'invoice_id', 'invoice_item_id', 'product_id', 'store_id', 'qty', 'price', 'user_id', 'created_at',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
