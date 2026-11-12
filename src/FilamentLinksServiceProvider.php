<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Linkxtr\FilamentLinks\Contracts\DeviceDetectorInterface;
use Linkxtr\FilamentLinks\Contracts\GeoDetectorInterface;
use Linkxtr\FilamentLinks\Http\Controllers\RedirectController;
use Linkxtr\FilamentLinks\Services\CloudflareGeoDetector;
use Linkxtr\FilamentLinks\Services\LightweightAgentDetector;
use Linkxtr\FilamentLinks\Services\LinkRedirectionEngine;

final class FilamentLinksServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filament-links.php', 'filament-links');

        $this->app->singleton(LinkRedirectionEngine::class, fn (): LinkRedirectionEngine => new LinkRedirectionEngine);

        $this->app->bind(GeoDetectorInterface::class, CloudflareGeoDetector::class);
        $this->app->bind(DeviceDetectorInterface::class, LightweightAgentDetector::class);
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
                __DIR__.'/../database/migrations/create_filament_links_tables.php.stub' => database_path('migrations/'.date('Y_m_d_His').'_create_filament_links_tables.php'),
            ], 'filament-links-migrations');

            $this->publishes([
                __DIR__.'/../config/filament-links.php' => config_path('filament-links.php'),
                __DIR__.'/../resources/views' => resource_path('views/vendor/filament-links'),
                __DIR__.'/../database/migrations/create_filament_links_tables.php.stub' => database_path('migrations/'.date('Y_m_d_His').'_create_filament_links_tables.php'),
            ], 'filament-links');
        }

        $this->registerRoutes();
    }

    private function registerRoutes(): void
    {
        /** @var string $prefix */
        $prefix = config('filament-links.prefix', 's');
        /** @var string|null $domain */
        $domain = config('filament-links.domain');

        $router = Route::middleware(['web']);

        if (! empty($domain)) {
            $router = $router->domain($domain);
        }

        $trimmedPrefix = trim($prefix, '/');
        $uri = $trimmedPrefix === '' ? '{slug}' : "{$trimmedPrefix}/{slug}";

        $router->get($uri, RedirectController::class)
            ->where('slug', '[a-zA-Z0-9_\-]+')
            ->name('filament-links.redirect');
    }
}
