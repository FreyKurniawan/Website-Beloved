<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class Payment extends Model
{
    protected $guarded = [];
 
    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }
 
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
 
    public function isExpired(): bool
    {
        return $this->status === 'pending'
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }
}
