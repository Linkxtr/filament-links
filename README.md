# Filament Links

[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/Linkxtr/filament-links/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/Linkxtr/filament-links/actions?query=workflow%3Atests+branch%3Amain)
[![Plumb score](https://plumbphp.dev/badges/linkxtr/filament-links/composite.svg)](https://plumbphp.dev/packages/linkxtr/filament-links)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![PHP Version](https://img.shields.io/badge/PHP-8.4%20%7C%208.5%20%7C%208.6-blue.svg?style=flat-square)](https://php.net)
[![Laravel Version](https://img.shields.io/badge/Laravel-13-red.svg?style=flat-square)](https://laravel.com)
[![Filament Version](https://img.shields.io/badge/Filament-5-orange.svg?style=flat-square)](https://filamentphp.com)

**Drop-in Filament v5 admin UI for branded short links, print-ready QR codes, retargeting pixels, and funnel analytics.**

`linkxtr/filament-links` is an ultra-thin Filament v5 plugin powered 100% by [`linkxtr/laravel-links`](https://github.com/Linkxtr/laravel-links) and [`linkxtr/filament-qrcode`](https://github.com/Linkxtr/filament-qrcode). Zero duplicated redirect engines, zero extra database tables — just production-ready Filament resources, actions, and marketing analytics widgets.

---

## Why Use `linkxtr/filament-links` vs. Building DIY?

| Capability | Building DIY | `linkxtr/filament-links` |
|---|---|---|
| **Short Link CRUD + UTM Builder** | Custom forms, slug generators, JSON casts, password hashing edge cases | Ready out of the box with non-overwriting password updates |
| **QR Attribution (`?src=qr`)** | Manual URL assembly & broken binary downloads | Live `QrCodeColumn` + `BuildQrCodeAction` modal (1024px PNG & vector SVG) |
| **Extension-Safe PNG Exports** | Uncaught GD/Imagick exceptions in production | Automatic `ext-gd` / `ext-imagick` check with friendly Filament warning |
| **Retargeting Pixels** | Ad-hoc Blade snippets & XSS risks | `PixelResource` backed by `PixelScriptRenderer` + gated custom scripts |
| **Funnel & Geo Analytics** | Slow hand-written SQL charts | 5 pre-built Filament v5 widgets backed by `Links::analytics()` |
| **Multi-Tenancy** | Repeating tenant scopes across resources & widgets | Built-in `->tenantAware()` scoping across every query and dashboard widget |

---

## What's Included

### Filament v5 Resources

- **`LinkResource`** (`Linkxtr\Links\Models\Link`):
  - **Form:** Destination URL, auto-generated or custom slug (with one-click regenerate action), campaign selector, status (`Active`, `Paused`, `Archived`), HTTP redirect type (`301`, `302`, `307`, `308`), 5-field **UTM Builder**, multi-select **Retargeting Pixels**, `expires_at`, `max_clicks`, and non-overwriting **Password Protection**.
  - **Table:** Inline `?src=qr` previewable & downloadable **`QrCodeColumn`**, copyable short URL, destination URL with tooltip, campaign badge, status badge, `clicks_count`, expiry, click limits (`used/max` or `Unlimited`), status/campaign filters, and row actions (`BuildQrCodeAction`, Copy, Pause/Activate toggle, Edit, Delete).
- **`CampaignResource`** (`Linkxtr\Links\Models\LinkCampaign`):
  - Manage marketing campaigns with tenant-scoped slug uniqueness, default `utm_source`, `utm_medium`, `utm_campaign`, `starts_at` / `ends_at` schedule windows, and linked links counts.
- **`PixelResource`** (`Linkxtr\Links\Models\LinkPixel`):
  - Manage `Meta`, `TikTok`, `Ga4`, `Snapchat`, and `Custom` retargeting pixels. Both the `Custom` provider option and the `custom_script` field are automatically hidden unless `config('laravel-links.pixels.allow_custom_scripts')` is explicitly `true`.

### Marketing Analytics Widgets (`src/Widgets/`)

| Widget | Visualization | Data Source |
|---|---|---|
| `ClicksOverviewStatsWidget` | 4-card KPI overview (Total Clicks, Unique Visitors, QR Scans vs. Direct, Active Links) | `LinkClick` & `Link` |
| `ClicksTrendChartWidget` | Multi-series daily line chart with `7d` / `30d` / `90d` filter | `Links::analytics()->clicksPerDay()` |
| `SourceDeviceChartWidget` | Interactive doughnut chart with `By Device` / `By UTM Source` filter | `LinkClick` + `DeviceType` |
| `CountryLinkMatrixWidget` | Cross-tab Country × Link attribution table | `Links::analytics()->countryByLinkMatrix()` |
| `LinkPerformanceTableWidget` | Top-performing links leaderboard with QR scan counts & quick `BuildQrCodeAction` | `Link` + `BuildQrCodeAction` |

---

## Installation

### 1. Install via Composer

```bash
composer require linkxtr/filament-links
```

### 2. Publish & Run `laravel-links` Migrations

If you have not already set up `linkxtr/laravel-links`:

```bash
php artisan vendor:publish --tag="laravel-links-migrations"
php artisan migrate
```

### 3. Register the Plugin on Your Filament Panel

Add `FilamentLinksPlugin::make()` in your `PanelProvider` (e.g. `app/Providers/Filament/AdminPanelProvider.php`):

```php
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
            ->plugin(
                FilamentLinksPlugin::make()
                    ->links()
                    ->campaigns()
                    ->pixels()
                    ->analytics()
                    ->navigationGroup('Marketing')
                    ->tenantAware(),
            );
    }
}
```

### Fluent Plugin Toggles

| Method | Default | Purpose |
|---|---|---|
| `->links(bool $condition = true)` | `true` | Enable/disable `LinkResource` |
| `->campaigns(bool $condition = true)` | `true` | Enable/disable `CampaignResource` |
| `->pixels(bool $condition = true)` | `true` | Enable/disable `PixelResource` |
| `->analytics(bool $condition = true)` | `true` | Register all 5 analytics dashboard widgets |
| `->navigationGroup(?string $group = null)` | `null` | Override navigation group (falls back to `config('filament-links.navigation.group')`) |
| `->tenantAware(bool $condition = true)` | `true` | Scope all resources & widgets to `Filament::getTenant()` when tenancy is active |
| `->tenantKeyAttribute(?string $attribute = null)` | `null` | Use a custom tenant attribute (e.g. `'uuid'`) instead of `$tenant->getKey()` when scoping records |

---

## `BuildQrCodeAction` — Print & Web QR Export Modal

`BuildQrCodeAction` is included on `LinkResource` and `LinkPerformanceTableWidget`, and can also be attached to any custom Filament table:

```php
use Linkxtr\FilamentLinks\Actions\BuildQrCodeAction;

BuildQrCodeAction::make();
```

What it handles automatically:
- Appends the configured QR attribution query parameter (`?src=qr` by default via `laravel-links.tracking`) so QR scans are tracked separately from direct clicks.
- Renders a live inline **SVG preview** inside the Filament modal.
- Provides a format selector for **SVG (Vector — Print & Signboards)** and **PNG (1024px — Web & Social)**.
- Checks for `ext-imagick` or `ext-gd` before rendering PNG and displays a friendly Filament warning notification instead of throwing an uncaught exception if neither extension is installed.
- Streams downloads using sanitized, length-capped filenames (`qr-{slug}.svg` or `qr-{slug}.png`).

---

## Customization

Publish the UI configuration or Blade preview view if needed:

```bash
php artisan vendor:publish --tag="filament-links-config"
php artisan vendor:publish --tag="filament-links-views"
```

Default `config/filament-links.php`:

```php
return [
    'navigation' => [
        'group' => env('FILAMENT_LINKS_NAVIGATION_GROUP', 'Links'),
        'sort' => 10,
    ],
    'slug_length' => (int) env('FILAMENT_LINKS_SLUG_LENGTH', 6),
    'qr' => [
        'preview_size' => (int) env('FILAMENT_LINKS_QR_PREVIEW_SIZE', 240),
        'download_size' => (int) env('FILAMENT_LINKS_QR_DOWNLOAD_SIZE', 1024),
        'margin' => (int) env('FILAMENT_LINKS_QR_MARGIN', 2),
    ],
    'analytics' => [
        'trend_days' => (int) env('FILAMENT_LINKS_ANALYTICS_TREND_DAYS', 30),
        'top_links_limit' => (int) env('FILAMENT_LINKS_TOP_LINKS_LIMIT', 10),
    ],
];
```

To enable custom retargeting `<script>` tags in `PixelResource`, opt in explicitly in your `.env`:

```dotenv
LARAVEL_LINKS_ALLOW_CUSTOM_SCRIPTS=true
```

---

## Testing & Quality Gates

```bash
composer test:lint          # Laravel Pint (strict)
composer test:refactor      # Rector (PHP 8.4)
composer test:types         # PHPStan level:max + Larastan
composer test:type-coverage # Pest 100% type coverage
composer test:unit          # Pest 100% line coverage
composer mutate             # Pest 100% mutation score
pun check --test            # Pun format + lint + analyse
```

---

## Linkxtr Open-Source Ecosystem

- [`linkxtr/laravel-links`](https://github.com/Linkxtr/laravel-links) — Headless short links, retargeting pixels, GeoIP & funnel analytics engine
- [`linkxtr/filament-qrcode`](https://github.com/Linkxtr/filament-qrcode) — Filament v5 QR code columns, infolist entries, form fields & download actions
- [`linkxtr/laravel-qrcode`](https://github.com/Linkxtr/laravel-qrcode) — Modern PHP 8.4+ QR code generator with gradients, eyes, logos & fluent data types

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
