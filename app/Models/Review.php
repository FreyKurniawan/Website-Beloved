<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class Review extends Model
{
    public const FIT_LABELS = [
        'small' => 'Kekecilan',
        'true' => 'Pas di badan',
        'large' => 'Kebesaran',
    ];
 
    public const HIGHLIGHTS = [
        'Bahan tebal & nyaman',
        'Jahitan rapi',
        'Sesuai foto',
        'Pengiriman cepat',
    ];
 
    protected $guarded = [];
 
    protected function casts(): array
    {
        return ['highlights' => 'array'];
    }
 
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
 
    public function user()
    {
        return $this->belongsTo(User::class);
    }
 
    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }
 
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }
}
