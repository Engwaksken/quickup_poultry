<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Currency helper directive: @money($amount)
        Blade::directive('money', function ($expression) {
            return "<?php echo 'UGX ' . number_format((float)($expression), 0); ?>";
        });

        // Quantity helper: @qty(2.50) => 2.5
        Blade::directive('qty', function ($expression) {
            return "<?php echo e(\\App\\Support\\Format::quantity({$expression})); ?>";
        });

        Paginator::defaultView('partials.pagination');
    }
}
