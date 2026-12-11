<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class OrderItem extends Model
{
    protected $guarded = [];
 
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
 
    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
 
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
 
    public function review()
    {
        return $this->hasOne(Review::class);
    }
 
    public function exchangeRequests()
    {
        return $this->hasMany(ExchangeRequest::class);
    }
}
