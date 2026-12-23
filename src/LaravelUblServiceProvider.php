<?php

declare(strict_types=1);

namespace Knppy\LaravelUbl;

use Illuminate\Support\ServiceProvider;

class LaravelUblServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ubl.php', 'ubl');

        $this->app->singleton(LaravelUbl::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/ubl.php' => config_path('ubl.php'),
        ], ['laravel-ubl', 'laravel-ubl-config']);
    }
}
