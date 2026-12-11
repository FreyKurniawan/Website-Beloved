<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class Voucher extends Model
{
    protected $guarded = [];
 
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'expires_at' => 'datetime'];
    }
 
    public function isUsableBy(User $user, int $subtotal): bool
    {
        return $this->is_active
            && ($this->expires_at === null || $this->expires_at->isFuture())
            && $user->tier >= $this->min_tier
            && $subtotal >= $this->min_subtotal;
    }
}
