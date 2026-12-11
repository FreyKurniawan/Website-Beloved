<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class Material extends Model
{
    protected $guarded = [];
 
    protected function casts(): array
    {
        return ['ordered_at' => 'datetime'];
    }
 
    public function trends()
    {
        return $this->hasMany(MaterialTrend::class)->orderBy('month');
    }
}
