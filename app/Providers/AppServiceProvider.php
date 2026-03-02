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
        RateLimiter::for('api', function (Request $request) {
            // Check the .env file for API_RATE_LIMIT. If it's missing, default to 60.
            $limit = (int) env('API_RATE_LIMIT', 60);
            
            // Apply the limit per user ID (if logged in), otherwise by their IP address
            return Limit::perMinute($limit)->by($request->user()?->id ?: $request->ip());
        });
    }
}