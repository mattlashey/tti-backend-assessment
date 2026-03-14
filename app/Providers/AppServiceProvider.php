<?php

namespace App\Providers;

use App\Models\Instrument;
use App\Models\Patient;
use App\Models\Submission;
use App\Observers\InstrumentObserver;
use App\Observers\PatientObserver;
use App\Observers\SubmissionObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
            $key = $request->user()
                ? 'user:' . $request->user()->getAuthIdentifier()
                : 'ip:' . $request->ip();

            // Keep test suite stable while enforcing limits in app environments.
            $maxAttempts = app()->environment('testing') ? 1000 : 60;

            return Limit::perMinute($maxAttempts)->by($key);
        });

        Patient::observe(PatientObserver::class);
        Instrument::observe(InstrumentObserver::class);
        Submission::observe(SubmissionObserver::class);
    }
}
