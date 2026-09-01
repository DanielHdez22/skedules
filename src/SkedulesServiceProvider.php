<?php

namespace Crimson\Skedules;

use Illuminate\Support\ServiceProvider;

class SkedulesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/skedules.php' => config_path('skedules.php'),
        ], 'skedules-config');

        $this->mergeConfigFrom(
            __DIR__.'/../config/skedules.php', 'skedules'
        );
    }

    public function register(): void
    {
        $this->app->singleton('skedules', function ($app) {
            return new Skedules($app->make('config')->get('skedules', []));
        });
    }

    public function provides(): array
    {
        return ['skedules'];
    }
}
