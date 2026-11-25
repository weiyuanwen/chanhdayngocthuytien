<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Anonymous checkout has a low per-IP ceiling and an independent global
        // ceiling to protect the DB if an attacker distributes requests across IPs.
        // These limits require a SHARED cache store across production replicas.
        RateLimiter::for('checkout', fn (Request $request) => [
            Limit::perMinute(10)->by('orders:ip:'.$request->ip()),
            Limit::perMinute(120)->by('orders:global'),
        ]);
        RateLimiter::for('consultations', fn (Request $request) => [
            Limit::perMinute(5)->by('consultations:ip:'.$request->ip()),
            Limit::perMinute(60)->by('consultations:global'),
        ]);
    }
}
