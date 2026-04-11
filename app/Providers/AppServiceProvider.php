<?php

namespace App\Providers;

use App\Repositories\Contracts\SubmissionRepositoryInterface;
use App\Repositories\Database\DatabaseSubmissionRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            SubmissionRepositoryInterface::class,
            DatabaseSubmissionRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
