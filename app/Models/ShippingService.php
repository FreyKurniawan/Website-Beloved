<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class ShippingService extends Model
{
    protected $guarded = [];
 
    protected function casts(): array
    {
        return ['is_free_eligible' => 'boolean', 'is_active' => 'boolean'];
    }
}
