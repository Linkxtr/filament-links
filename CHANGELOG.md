# Changelog

All notable changes to `linkxtr/filament-links` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-17

### Added

- Fluent `->tenantKeyAttribute(?string $attribute = null)` / `getTenantKeyAttribute()` option on `FilamentLinksPlugin` (plus `PanelTenantResolver::configuredTenantKeyAttribute()`) so panels can store `Workspace.uuid` or any custom tenant attribute instead of `$tenant->getKey()`.

### Fixed

- Implemented `FilamentLinksPlugin::boot(Panel $panel)` to register tenant creation observers (and global tenancy scopes on tenanted panels) for enabled resources when tenant-aware, and made `PanelTenantResolver::isTenantAware(?Panel $panel = null)` and `observeCreation()` resolve per-panel settings.
- Scoped `LinkForm` (`campaign_id`, `pixels`) and `LinksTable` (`campaign` filter) relationship queries using `applyTenantFilter(..., PanelTenantResolver::resolveTenantId())` to prevent cross-tenant option leakage.
- Scoped `CampaignResource` slug unique validation per tenant (`where($column, $tenantId)` or `whereNull($column)` when unscoped) and bumped `linkxtr/laravel-links` requirement to `^1.0.1`.
- Excluded `PixelProvider::Custom` from `PixelResource::providerOptions()` unless `config('laravel-links.pixels.allow_custom_scripts') === true`.

## [1.0.0] - 2026-12-15

### Added

- Ultra-thin Filament v5 plugin (`FilamentLinksPlugin`, `FilamentLinksServiceProvider`) backed by `linkxtr/laravel-links` and `linkxtr/filament-qrcode`.
- Fluent panel configuration toggles: `links()`, `campaigns()`, `pixels()`, `analytics()`, `navigationGroup()`, and `tenantAware()`.
- Full CRUD Filament v5 resources: `LinkResource` (UTM builder, retargeting pixels, expiry & max-click limits, non-overwriting password protection, live `?src=qr` QR column, copy & Pause/Active toggles), `CampaignResource`, and `PixelResource` (with opt-in `custom_script` gated by `laravel-links.pixels.allow_custom_scripts`).
- Dedicated `BuildQrCodeAction` modal with live SVG preview of `?src=qr` short URL, 1024px PNG + vector SVG export, GD/Imagick availability guard with friendly Filament warning notification, and sanitized `qr-{slug}.png|svg` filenames.
- Five analytics dashboard widgets backed by `Links::analytics()`: `ClicksOverviewStatsWidget`, `ClicksTrendChartWidget`, `SourceDeviceChartWidget`, `CountryLinkMatrixWidget`, and `LinkPerformanceTableWidget`.
