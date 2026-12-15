<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources\Concerns;

use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use UnitEnum;

trait ScopesToPluginTenant
{
    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $pluginGroup = FilamentLinksPlugin::find()?->getNavigationGroup();

        if ($pluginGroup !== null) {
            return $pluginGroup;
        }

        $configured = config('filament-links.navigation.group');

        return is_string($configured) && $configured !== '' ? $configured : 'Links';
    }

    public static function isScopedToTenant(): bool
    {
        return PanelTenantResolver::isTenantAware();
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public static function scopeEloquentQueryToTenant(Builder $query, ?Model $tenant): Builder
    {
        return PanelTenantResolver::scopeQueryToTenant($query, $tenant);
    }

    public static function observeTenancyModelCreation(Panel $panel): void
    {
        PanelTenantResolver::observeCreation($panel, static::getModel());
    }
}
