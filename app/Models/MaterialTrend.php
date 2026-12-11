<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class MaterialTrend extends Model
{
    protected $guarded = [];
 
    protected function casts(): array
    {
        return ['month' => 'date'];
    }
 
    public function material()
    {
        return $this->belongsTo(Material::class);
    }
}
