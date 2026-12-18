<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Application services are resolved through Laravel's container.
    }

    public function boot(): void
    {
        // No runtime customization required.
        if (app()->environment('production')) {
        URL::forceHttps();
    }
    }
}
