<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks;

use Illuminate\Support\ServiceProvider;

final class FilamentLinksServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filament-links.php', 'filament-links');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-links');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/filament-links.php' => config_path('filament-links.php'),
            ], 'filament-links-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/filament-links'),
            ], 'filament-links-views');

            $this->publishes([
                __DIR__.'/../config/filament-links.php' => config_path('filament-links.php'),
                __DIR__.'/../resources/views' => resource_path('views/vendor/filament-links'),
            ], 'filament-links');
        }
    }
}
