<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class StockMovement extends Model
{
    protected $guarded = [];
 
    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
 
    public function user()
    {
        return $this->belongsTo(User::class);
    }
 
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
