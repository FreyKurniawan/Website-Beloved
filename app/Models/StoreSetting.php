<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class StoreSetting extends Model
{
    protected $guarded = [];
 
    public static function get(string $name, $default = null)
    {
        $value = static::where('name', $name)->value('value');
 
        return $value ?? $default;
    }
 
    public static function set(string $name, $value): void
    {
        static::updateOrCreate(['name' => $name], ['value' => $value]);
    }
}
