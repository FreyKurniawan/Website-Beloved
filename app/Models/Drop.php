<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class Drop extends Model
{
    protected $guarded = [];
 
    protected function casts(): array
    {
        return ['release_at' => 'datetime'];
    }
 
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
 
    public function products()
    {
        return $this->hasMany(Product::class);
    }
 
    public function reservations()
    {
        return $this->hasMany(DropReservation::class);
    }
 
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }
}
