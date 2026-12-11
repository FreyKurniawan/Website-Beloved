<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class DropReservation extends Model
{
    protected $guarded = [];
 
    public function drop()
    {
        return $this->belongsTo(Drop::class);
    }
 
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
