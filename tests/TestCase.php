<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Illuminate\Database\Migrations\Migration;
use Linkxtr\FilamentLinks\FilamentLinksServiceProvider;
use Linkxtr\FilamentQr\FilamentQrServiceProvider;
use Linkxtr\QrCode\QrCodeServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->runMigrations();
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            LivewireServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            InfolistsServiceProvider::class,
            ActionsServiceProvider::class,
            QrCodeServiceProvider::class,
            FilamentQrServiceProvider::class,
            FilamentServiceProvider::class,
            FilamentLinksServiceProvider::class,
        ];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     */
    protected function getEnvironmentSetUp($app): void
    {
        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        config()->set('app.key', 'base64:Hupx3yAyWxxx/z9eQV+IUQJxUibu/LYqSQDYv6ujnfY=');
        config()->set('filament-links.prefix', 's');
    }

    protected function runMigrations(): void
    {
        /** @var Migration $migration */
        $migration = require __DIR__ . '/../database/migrations/create_filament_links_tables.php.stub';
        $migration->up();
    }
}
