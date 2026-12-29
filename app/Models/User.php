<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;


    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'tier',
        'member_code',
        'city',
        'height_cm',
        'weight_kg',
        'favorite_size',
        'terms_accepted_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function getTierLabelAttribute(): string
    {
        return match ((int) $this->tier) {
            3 => 'TIER III',
            2 => 'TIER II',
            default => 'TIER I',
        };
    }

    /** Nama tier untuk tampilan pelanggan. */
    public function getTierNameAttribute(): string
    {
        return match ((int) $this->tier) {
            3 => 'Member VIP',
            2 => 'Member Prioritas',
            default => 'Member',
        };
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function wishlistItems()
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}
