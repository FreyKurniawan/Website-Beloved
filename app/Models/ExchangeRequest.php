<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class ExchangeRequest extends Model
{
    public const STATUS_LABELS = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];
 
    protected $guarded = [];
 
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
 
    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }
 
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
