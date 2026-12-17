<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Tenancy;

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Stringable;

final class PanelTenantResolver
{
    /** Determine whether the current or specified panel enforces tenant isolation. */
    public static function isTenantAware(?Panel $panel = null): bool
    {
        return FilamentLinksPlugin::find($panel)?->isTenantAware() ?? true;
    }

    public static function resolveTenantId(): ?string
    {
        if (! self::isTenantAware()) {
            return null;
        }

        return self::extractTenantKey(Filament::getTenant());
    }

    public static function configuredTenancyColumn(): string
    {
        $column = config('laravel-links.tenancy.column');

        return is_string($column) && $column !== '' ? $column : 'tenant_id';
    }

    /** Resolve the custom tenant model attribute configured for tenant ID extraction. */
    public static function configuredTenantKeyAttribute(?Panel $panel = null): ?string
    {
        $attribute = FilamentLinksPlugin::find($panel)?->getTenantKeyAttribute();

        return is_string($attribute) && $attribute !== '' ? $attribute : null;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function scopeQueryToTenant(Builder $query, ?Model $tenant): Builder
    {
        $tenantId = self::extractTenantKey($tenant ?? Filament::getTenant());

        if ($tenantId === null) {
            return $query;
        }

        return $query->where($query->qualifyColumn(self::configuredTenancyColumn()), $tenantId);
    }

    /**
     * Attach a creating listener that stamps the active panel tenant key on new records.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function observeCreation(Panel $panel, string $modelClass): void
    {
        if (! self::isTenantAware($panel)) {
            return;
        }

        $modelClass::creating(static function (Model $record) use ($panel): void {
            if (Filament::getCurrentPanel() !== $panel) {
                return;
            }

            $tenantId = self::extractTenantKey(Filament::getTenant(), $panel);

            if ($tenantId === null) {
                return;
            }

            $column = self::configuredTenancyColumn();
            $current = $record->getAttribute($column);

            if ($current === null || $current === '') {
                $record->setAttribute($column, $tenantId);
            }
        });
    }

    /** Extract a non-empty string tenant identifier from the given tenant model. */
    public static function extractTenantKey(?Model $tenant, ?Panel $panel = null): ?string
    {
        if (! $tenant instanceof Model) {
            return null;
        }

        $attribute = self::configuredTenantKeyAttribute($panel);
        $key = $attribute !== null
            ? $tenant->getAttribute($attribute)
            : $tenant->getKey();

        if (! is_scalar($key) && ! $key instanceof Stringable) {
            return null;
        }

        $stringKey = (string) $key;

        return $stringKey !== '' ? $stringKey : null;
    }
}
