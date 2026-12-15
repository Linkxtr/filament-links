<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;

final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->plugin(FilamentLinksPlugin::make());
    }
}
