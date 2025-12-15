<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/dashboard'; // ubah sesuai dashboard utama
    public const HOMEADMIN = '/panel/dashboardadmin'; // ubah sesuai dashboard utama

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     * @return void
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            // Route untuk API
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            // Route untuk web
            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
