<?php

namespace App\Providers;

use App\Services\Oracle\OracleConnectionService;
use App\Services\Oracle\SelectAiService;
use App\Services\Oracle\VectorSearchService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(OracleConnectionService::class);
        $this->app->singleton(VectorSearchService::class);
        $this->app->singleton(SelectAiService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
