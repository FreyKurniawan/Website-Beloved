<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class Product extends Model
{
    public const LOW_STOCK = 15;
 
    protected $guarded = [];
 
    protected function casts(): array
    {
        return ['release_at' => 'datetime'];
    }
 
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
 
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
 
    public function drop()
    {
        return $this->belongsTo(Drop::class);
    }
 
    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }
 
    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
 
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
 
    public function wishlistItems()
    {
        return $this->hasMany(WishlistItem::class);
    }
 
    public function isWishlistedBy(?User $user): bool
    {
        return $user !== null && $this->wishlistItems()->where('user_id', $user->id)->exists();
    }
 
    public function scopeLive($query)
    {
        return $query->where('status', 'live');
    }
 
    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }
 
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('sku', 'like', "%{$term}%")
              ->orWhere('material', 'like', "%{$term}%");
        });
    }
 
    /** Harga setelah diskon, dibulatkan ke rupiah terdekat. */
    public function getFinalPriceAttribute(): int
    {
        return (int) round($this->price * (100 - $this->discount_percent) / 100);
    }
 
    public function getTotalStockAttribute(): int
    {
        return (int) $this->variants->sum('stock');
    }
 
    /** habis, kritis, atau aman. */
    public function getStockStatusAttribute(): string
    {
        $total = $this->total_stock;
 
        if ($total <= 0) {
            return 'habis';
        }
 
        return $total < self::LOW_STOCK ? 'kritis' : 'aman';
    }
 
    public function getMarginPercentAttribute(): float
    {
        $final = $this->final_price;
 
        return $final > 0 ? round(($final - $this->cost_price) / $final * 100, 1) : 0.0;
    }
 
    public function getCoverUrlAttribute(): ?string
    {
        $image = $this->images->first();

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = \Illuminate\Support\Facades\Storage::disk('public');

        return $image ? $disk->url($image->path) : null;
    }
}
