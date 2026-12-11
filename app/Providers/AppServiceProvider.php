<?php
 
namespace App\Providers;
 
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
 
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }
 
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.beloved');
 
        Blade::directive('rupiah', function ($expression) {
            return "<?php echo 'Rp ' . number_format((int) ({$expression}), 0, ',', '.'); ?>";
        });
    }
}
