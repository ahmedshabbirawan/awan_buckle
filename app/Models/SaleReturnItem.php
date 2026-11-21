<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Product;

class SaleReturnItem extends Model
{
    use HasFactory;
    protected $table        = "sale_return_items";
    protected $fillable     = [
        'sale_return_id', 
        'product_id', 
        'sale_order_item_id',
        'shop_id', 
        'qty', 
        'price',
        'offer_price',
        'discount',
        'cost_price',
        'status', 
        'created_by', 
        'updated_by', 
        'deleted_by', 
        'deleted_at', 
        'created_at', 
        'updated_at'
    ];

    protected $casts = [
        'price'       => 'decimal:2',
        'offer_price' => 'decimal:2',
        'discount'    => 'decimal:2',
        'cost_price'  => 'decimal:2',
    ];

    public function product(){
        return $this->belongsTo(Product::class);
    }

    public function saleReturn(){
        return $this->belongsTo(SaleReturn::class, 'sale_return_id');
    }

    public function saleOrderItem(){
        return $this->belongsTo(SaleOrderItem::class, 'sale_order_item_id');
    }

}
