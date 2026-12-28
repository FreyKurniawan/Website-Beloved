<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class ProductImage extends Model
{
    protected $guarded = [];
 
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
 
    public function getUrlAttribute(): string
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = \Illuminate\Support\Facades\Storage::disk('public');

        return $disk->url($this->path);
    }
}
