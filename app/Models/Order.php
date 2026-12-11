<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class Order extends Model
{
    /** Urutan status normal, dipakai untuk timeline. */
    public const FLOW = ['pending_payment', 'paid', 'qc', 'packed', 'shipped', 'delivered'];
 
    public const STATUS_LABELS = [
        'pending_payment' => 'Menunggu Pembayaran',
        'paid'            => 'Pembayaran Terverifikasi',
        'qc'              => 'Pengecekan Kualitas (QC)',
        'packed'          => 'Pengemasan Pesanan',
        'shipped'         => 'Diserahkan ke Kurir',
        'delivered'       => 'Selesai Diterima',
        'cancelled'       => 'Dibatalkan',
        'returned'        => 'Retur',
    ];
 
    protected $guarded = [];
 
    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
 
    public function getRouteKeyName(): string
    {
        return 'order_number';
    }
 
    public function user()
    {
        return $this->belongsTo(User::class);
    }
 
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
 
    public function payment()
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }
 
    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('created_at');
    }
 
    public function exchangeRequests()
    {
        return $this->hasMany(ExchangeRequest::class);
    }
 
    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
 
    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['pending_payment', 'paid', 'qc', 'packed'], true);
    }
 
    public static function generateNumber(): string
    {
        do {
            $number = 'BLVD-' . random_int(1000, 9999);
        } while (static::where('order_number', $number)->exists());
 
        return $number;
    }
}
