<?php

namespace App\Providers;

use App\Models\HireJob;
use App\Observers\HireJobObserver;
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
        HireJob::observe(HireJobObserver::class);
    }
}
