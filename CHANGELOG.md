# Changelog

All notable changes to `linkxtr/filament-links` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-15

### Added

- Ultra-thin Filament v5 plugin (`FilamentLinksPlugin`, `FilamentLinksServiceProvider`) backed by `linkxtr/laravel-links` and `linkxtr/filament-qrcode`.
- Fluent panel configuration toggles: `links()`, `campaigns()`, `pixels()`, `analytics()`, `navigationGroup()`, and `tenantAware()`.
- Full CRUD Filament v5 resources: `LinkResource` (UTM builder, retargeting pixels, expiry & max-click limits, non-overwriting password protection, live `?src=qr` QR column, copy & Pause/Active toggles), `CampaignResource`, and `PixelResource` (with opt-in `custom_script` gated by `laravel-links.pixels.allow_custom_scripts`).
- Dedicated `BuildQrCodeAction` modal with live SVG preview of `?src=qr` short URL, 1024px PNG + vector SVG export, GD/Imagick availability guard with friendly Filament warning notification, and sanitized `qr-{slug}.png|svg` filenames.
- Five analytics dashboard widgets backed by `Links::analytics()`: `ClicksOverviewStatsWidget`, `ClicksTrendChartWidget`, `SourceDeviceChartWidget`, `CountryLinkMatrixWidget`, and `LinkPerformanceTableWidget`.
