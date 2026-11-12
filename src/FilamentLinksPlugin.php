<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks;

use Filament\Contracts\Plugin;
use Filament\Panel;

final class FilamentLinksPlugin implements Plugin
{
    public static function make(): static
    {
        return app(self::class);
    }

    public static function get(): static
    {
        /** @var static $plugin */
        $plugin = filament(app(self::class)->getId());

        return $plugin;
    }

    public function getId(): string
    {
        return 'filament-links';
    }

    public function register(Panel $panel): void
    {
        // Panel-level resource and widget registrations
    }

    public function boot(Panel $panel): void
    {
        // Panel boot hooks
    }
}
