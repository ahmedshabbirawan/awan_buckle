<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleReturn extends Model
{
    use HasFactory;
    protected $table        = "sale_return";
    protected $fillable     = [
        'customer_id', 
        'order_id', 
        'shop_id', 
        'item_count', 
        'total_amount', 
        'total_price', 
        'total_offer_price', 
        'total_discount', 
        'description', 
        'status', 
        'created_by', 
        'updated_by', 
        'deleted_by', 
        'deleted_at', 
        'created_at', 
        'updated_at'
    ];

    protected $casts = [
        'total_amount'      => 'decimal:2',
        'total_price'       => 'decimal:2',
        'total_offer_price' => 'decimal:2',
        'total_discount'    => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(SaleReturnItem::class, 'sale_return_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function order()
    {
        return $this->belongsTo(SaleOrder::class, 'order_id');
    }

    public function ledgerTransaction()
    {
        return $this->hasOne(LedgerTransaction::class, 'reference_id')
            ->where('reference_type', LedgerTransaction::REF_SALE_RETURN);
    }
}
