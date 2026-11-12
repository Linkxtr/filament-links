# Architecture Blueprint & Technical PRD: `linkxtr/filament-links`
## Filament Short Links & QR Analytics Manager

**Document Version:** 1.0.0-PROD  
**Lead Software Architect & QA Gatekeeper:** Omar Fathy (`ApricotCake` / `Linkxtr`)  
**Package Identifier:** `linkxtr/filament-links`  
**Paperclip Task Reference:** [APR-59](https://zenbook.tail140811.ts.net:8443/APR/issues/APR-59)  
**Status:** Approved for Implementation  
**Target Release:** Q4 2026 / Q1 2027  

---

## 1. Executive Summary & Product Vision

### 1.1 Mission Statement
`linkxtr/filament-links` is a production-grade, high-throughput short link management and click analytics engine designed natively for the Filament admin panel ecosystem. It bridges ultra-fast URL redirection (< 5ms response time) with rich QR code customization—powered directly by `linkxtr/filament-qr` and `linkxtr/laravel-qrcode`—and privacy-first, GDPR-compliant analytics tracking.

### 1.2 Architectural Tenets
1. **Zero-Latency Redirection (< 5ms SLA):** Redirection happens cache-first (Redis / Memory Tagged Cache). Database reads are bypassed during active traffic; analytics click ingestion is completely decoupled and executed asynchronously via background queues or post-response termination hooks.
2. **First-Class QR Synergy:** Seamless integration with `linkxtr/filament-qr` and `linkxtr/laravel-qrcode` v3.x. Short links and their styled QR codes share a unified lifecycle, featuring live reactive previews during creation, vector/raster downloads, and print-ready assets.
3. **Strict Zero-Bloat Analytics:** Avoids multi-megabyte third-party database dependencies. Employs a blazing-fast, in-memory regex User-Agent parser, native Cloudflare/proxy geo-header extraction, and salted SHA-256 IP anonymization.
4. **Hexagonal Modularity (Ports & Adapters):** Core domain logic (slug generation, link resolution, access restriction validation, click logging) remains completely independent of Filament UI, allowing execution in headless APIs, CLI workers, or custom frontends.
5. **ApricotCake 6-Gate 100% Quality Standard:** Uncompromising commitment to 100% Pest unit/feature coverage, 100% type coverage, 100% mutation score on core domain methods, PHPStan Level Max, Pint code style, and Rector modernizations.

---

## 2. Package Identity & Runtime Compatibility Matrix

### 2.1 Package Identifiers
- **Composer Package:** `linkxtr/filament-links`
- **Root Namespace:** `Linkxtr\FilamentLinks\`
- **Filament Plugin ID:** `'filament-links'`
- **Config Key:** `config('filament-links')`
- **View Namespace:** `filament-links::`
- **Database Prefix:** Configurable, defaults to `linkxtr_` or none.

### 2.2 Compatibility Matrix

| Dependency / Runtime | Supported Version(s) | Notes |
|---|---|---|
| **PHP** | `^8.2 \|\| ^8.3 \|\| ^8.4 \|\| ^8.5` | Strict typing (`declare(strict_types=1);`), constructor property promotion, match expressions. |
| **Laravel Framework** | `^11.0 \|\| ^12.0 \|\| ^13.0` | Compatible with Laravel 11.x, 12.x, and future 13.x foundation packages. |
| **Filament Admin** | `^3.0 \|\| ^4.0 \|\| ^5.0` | Implements `Filament\Contracts\Plugin`, forms, tables, infolists, and chart widgets. |
| **`linkxtr/filament-qr`** | `^1.0 \|\| ^2.0` | Reuses `QrCodeColumn`, `QrCodeEntry`, `DownloadQrAction`, and `QrCodeRenderer`. |
| **`linkxtr/laravel-qrcode`**| `^3.0` | Core QR engine powering live reactive preview, styling enums, and exports. |

### 2.3 Comprehensive `composer.json` Specification

```json
{
  "name": "linkxtr/filament-links",
  "description": "High-performance short link redirection engine, reactive QR code manager, and privacy-first analytics for Filament.",
  "license": "MIT",
  "type": "library",
  "keywords": [
    "linkxtr",
    "laravel",
    "filament",
    "filament-plugin",
    "short-links",
    "url-shortener",
    "qrcode",
    "analytics"
  ],
  "authors": [
    {
      "name": "Khaled Sadek",
      "email": "khaledsadek286@gmail.com",
      "homepage": "https://github.com/khaled-sadek"
    },
    {
      "name": "Omar Fathy",
      "email": "omar@apricotcake.com",
      "role": "Lead Architect"
    }
  ],
  "require": {
    "php": "^8.2 || ^8.3 || ^8.4 || ^8.5",
    "filament/filament": "^3.0 || ^4.0 || ^5.0",
    "illuminate/contracts": "^11.0 || ^12.0 || ^13.0",
    "illuminate/support": "^11.0 || ^12.0 || ^13.0",
    "linkxtr/filament-qr": "^1.0 || ^2.0",
    "linkxtr/laravel-qrcode": "^3.0"
  },
  "require-dev": {
    "ergebnis/composer-normalize": "^2.54",
    "laravel/pint": "^1.18",
    "orchestra/testbench": "^9.0 || ^10.0 || ^11.0",
    "pestphp/pest": "^3.0 || ^5.0",
    "pestphp/pest-plugin-laravel": "^3.0 || ^5.0",
    "pestphp/pest-plugin-type-coverage": "^3.0 || ^5.0",
    "phpstan/phpstan": "^2.0",
    "phpstan/phpstan-deprecation-rules": "^2.0",
    "rector/rector": "^2.0"
  },
  "minimum-stability": "stable",
  "prefer-stable": true,
  "autoload": {
    "psr-4": {
      "Linkxtr\\FilamentLinks\\": "src/"
    }
  },
  "autoload-dev": {
    "psr-4": {
      "Linkxtr\\FilamentLinks\\Tests\\": "tests/"
    }
  },
  "extra": {
    "laravel": {
      "providers": [
        "Linkxtr\\FilamentLinks\\FilamentLinksServiceProvider"
      ]
    }
  },
  "scripts": {
    "lint": "pint --parallel",
    "refactor": "rector",
    "test:lint": "pint --parallel --test",
    "test:refactor": "rector --dry-run",
    "test:types": "phpstan analyse --ansi",
    "test:type-coverage": "pest --type-coverage --min=100",
    "test:unit": "pest --parallel --coverage --min=100",
    "test:mutate": "pest --mutate --min=100",
    "test": [
      "@test:refactor",
      "@test:lint",
      "@test:types",
      "@test:type-coverage",
      "@test:unit"
    ]
  },
  "config": {
    "sort-packages": true,
    "allow-plugins": {
      "pestphp/pest-plugin": true,
      "ergebnis/composer-normalize": true
    }
  }
}
```

---

## 3. High-Performance Data Architecture & Schema

### 3.1 Domain-Driven Design (DDD) Bounded Contexts
1. **ShortLinks Bounded Context:**
   - **Aggregate Root:** `Link`
   - **Value Objects:** `Slug`, `DestinationUrl`, `UtmParameters`, `QrConfiguration`, `CachedLink`
   - **Enums:** `LinkStatus` (`active`, `inactive`, `expired`, `limit_reached`), `RedirectType` (`301`, `302`, `307`)
2. **ClickAnalytics Bounded Context:**
   - **Aggregate Root:** `LinkClick`
   - **Value Objects:** `SaltedIpHash`, `GeoLocation`, `ClientDeviceProfile`, `ReferrerInfo`
   - **Enums:** `DeviceType` (`desktop`, `mobile`, `tablet`, `bot`, `other`)

---

### 3.2 Database Schema Specification

```
┌────────────────────────────────────────────────────────┐
│                        links                           │
├────────────────────────────────────────────────────────┤
│ PK  id               : unsigned bigint auto_increment  │
│     uuid             : uuid unique                     │
│     slug             : varchar(64) binary unique       │
│     destination_url  : text                            │
│     utm_params       : json nullable                   │
│     status           : varchar(20) default 'active'    │
│     redirect_type    : smallint default 302            │
│     expires_at       : timestamp nullable              │
│     max_clicks       : unsigned int nullable           │
│     clicks_count     : unsigned bigint default 0       │
│     password_hash    : varchar(255) nullable           │
│     qr_options       : json nullable                   │
│     created_by       : unsigned bigint nullable        │
│     created_at       : timestamp nullable              │
│     updated_at       : timestamp nullable              │
│     deleted_at       : timestamp nullable (soft-delete)│
└───────────────────────────┬────────────────────────────┘
                            │ 1
                            │
                            │ hasMany
                            │
                            ▼ N
┌────────────────────────────────────────────────────────┐
│                     link_clicks                        │
├────────────────────────────────────────────────────────┤
│ PK  id               : unsigned bigint auto_increment  │
│ FK  link_id          : unsigned bigint (cascade)       │
│     ip_hash          : char(64) not null               │
│     country_code     : char(2) nullable                │
│     city             : varchar(100) nullable           │
│     device_type      : varchar(20) not null            │
│     os               : varchar(50) nullable            │
│     browser          : varchar(50) nullable            │
│     referrer_domain  : varchar(255) nullable           │
│     referrer_url     : text nullable                   │
│     is_robot         : boolean default false           │
│     created_at       : timestamp not null              │
└────────────────────────────────────────────────────────┘
```

#### Migration Definition: `create_links_table.php`
```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('links', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug', 64)->collation('utf8mb4_bin')->unique();
            $table->text('destination_url');
            $table->json('utm_params')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->unsignedSmallInteger('redirect_type')->default(302);
            $table->timestamp('expires_at')->nullable()->index();
            $table->unsignedInteger('max_clicks')->nullable();
            $table->unsignedBigInteger('clicks_count')->default(0);
            $table->string('password_hash', 255)->nullable();
            $table->json('qr_options')->nullable();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('links');
    }
};
```

#### Migration Definition: `create_link_clicks_table.php`
```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('link_clicks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('link_id')->constrained('links')->cascadeOnDelete();
            $table->char('ip_hash', 64);
            $table->char('country_code', 2)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('device_type', 20)->default('other');
            $table->string('os', 50)->nullable();
            $table->string('browser', 50)->nullable();
            $table->string('referrer_domain', 255)->nullable();
            $table->text('referrer_url')->nullable();
            $table->boolean('is_robot')->default(false);
            $table->timestamp('created_at')->index();

            // High-Performance Aggregation Indexes
            $table->index(['link_id', 'created_at'], 'idx_clicks_link_time');
            $table->index(['link_id', 'device_type'], 'idx_clicks_link_device');
            $table->index(['link_id', 'country_code'], 'idx_clicks_link_country');
            $table->index(['link_id', 'referrer_domain'], 'idx_clicks_link_referrer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_clicks');
    }
};
```

---

## 4. High-Speed Redirection Engine (< 5ms SLA)

### 4.1 Cache-Aside Redirection Architecture
To achieve sub-5ms redirection response times under high concurrency:
1. **Cache Resolution:** Upon arrival at `GET /{prefix}/{slug}`, the engine queries the cache store via `Cache::tags(['filament-links'])->get("slug:{$slug}")` (or flat keys if the cache driver lacks tag support).
2. **DTO Deserialization:** The cache stores an optimized, lightweight `CachedLink` DTO. If present, zero database queries are executed.
3. **Cache Miss Fallback:** If the link is not cached, the engine queries `Link::where('slug', $slug)->first()`, constructs the `CachedLink` DTO, stores it in cache with a configurable TTL (default: 86,400s / 24h), and proceeds.
4. **Instant Invalidation:** Cache tags or slug-specific keys are immediately purged upon Eloquent lifecycle events: `Link::saved`, `Link::updated`, and `Link::deleted`.

### 4.2 Redirection Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor Client as Visitor Browser
    participant HTTP as RedirectController
    participant Cache as Redis / Memory Cache
    participant Engine as RedirectionEngine
    participant Queue as Laravel Queue (Async)
    participant DB as MariaDB / MySQL

    Client->>HTTP: GET /s/promo2026
    HTTP->>Cache: GET "filament-links:slug:promo2026"
    alt Cache Hit (< 2ms)
        Cache-->>HTTP: CachedLink DTO
    else Cache Miss
        HTTP->>DB: SELECT * FROM links WHERE slug = 'promo2026' LIMIT 1
        DB-->>HTTP: Link Record
        HTTP->>Cache: SET "filament-links:slug:promo2026" (TTL: 24h)
    end

    HTTP->>Engine: evaluateAccess(CachedLink, Request)
    alt Link Expired OR Max Clicks Reached
        Engine-->>HTTP: LinkExpiredException
        HTTP-->>Client: 410 Gone / Configured Expired View
    else Password Protected & Unauthenticated
        Engine-->>HTTP: PasswordRequiredException
        HTTP-->>Client: 200 OK (Render Password Challenge Form)
    else Active & Valid
        Engine-->>HTTP: ResolvedDestinationUrl (with compiled UTMs)
        HTTP->>Queue: ProcessLinkClickJob::dispatch(ClickPayload) (Deferred)
        HTTP-->>Client: 301 / 302 / 307 Redirect (Location Header)
    end
```

### 4.3 Redirection Engine Core Implementation Logic

#### Value Object: `CachedLink`
```php
<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\DTOs;

final readonly class CachedLink
{
    /**
     * @param array<string, string|null>|null $utmParams
     */
    public function __construct(
        public int $id,
        public string $uuid,
        public string $slug,
        public string $destinationUrl,
        public ?array $utmParams,
        public string $status,
        public int $redirectType,
        public ?int $expiresAtTimestamp,
        public ?int $maxClicks,
        public int $clicksCount,
        public ?string $passwordHash,
    ) {}

    public function isExpired(): bool
    {
        return $this->expiresAtTimestamp !== null && $this->expiresAtTimestamp < time();
    }

    public function isLimitReached(): bool
    {
        return $this->maxClicks !== null && $this->clicksCount >= $this->maxClicks;
    }

    public function isPasswordProtected(): bool
    {
        return ! empty($this->passwordHash);
    }
}
```

#### Service: `RedirectionEngine`
```php
<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Services;

use Illuminate\Http\Request;
use Linkxtr\FilamentLinks\DTOs\CachedLink;
use Linkxtr\FilamentLinks\Exceptions\LinkExpiredException;
use Linkxtr\FilamentLinks\Exceptions\LinkLimitReachedException;
use Linkxtr\FilamentLinks\Exceptions\LinkPasswordRequiredException;

final class RedirectionEngine
{
    public function resolveDestinationUrl(CachedLink $link, Request $request): string
    {
        if ($link->status !== 'active' || $link->isExpired()) {
            throw new LinkExpiredException('This short link has expired or is inactive.');
        }

        if ($link->isLimitReached()) {
            throw new LinkLimitReachedException('This short link has reached its maximum click limit.');
        }

        if ($link->isPasswordProtected()) {
            $sessionKey = 'link_auth_' . $link->uuid;
            if (! $request->session()->has($sessionKey)) {
                throw new LinkPasswordRequiredException('Password required to access this destination.');
            }
        }

        return $this->appendUtmParameters($link->destinationUrl, $link->utmParams);
    }

    /**
     * @param array<string, string|null>|null $utmParams
     */
    private function appendUtmParameters(string $url, ?array $utmParams): string
    {
        if (empty($utmParams)) {
            return $url;
        }

        $filteredUtm = array_filter($utmParams, fn (?string $value): bool => $value !== null && $value !== '');

        if (empty($filteredUtm)) {
            return $url;
        }

        $query = http_build_query($filteredUtm);
        $separator = str_contains($url, '?') ? '&' : '?';

        return $url . $separator . $query;
    }
}
```

---

## 5. Privacy-First, Zero-Bloat Analytics Pipeline

### 5.1 GDPR Compliance & IP Anonymization
To ensure 100% compliance with GDPR, ePrivacy, and CCPA standards:
- **No Raw IP Storage:** The visitor's raw IP address is NEVER written to disk, database, or logs.
- **Salted Rolling HMAC:** Raw IP is salted with `config('app.key')` combined with a monthly rolling salt window:
  ```php
  $salt = config('app.key') . '-' . date('Y-m');
  $ipHash = hash_hmac('sha256', $request->ip() ?? '127.0.0.1', $salt);
  ```
  This allows unique monthly visitor aggregation without enabling cross-month tracking or rainbow table deanonymization.

### 5.2 Lightweight Geo & User-Agent Detection (Zero External Bloat)
Rather than requiring massive GeoIP2 binary databases or heavy browser parsing packages:
1. **Cloudflare & Reverse Proxy Geo Detection:** Out of the box, `CloudflareGeoDetector` extracts headers populated automatically by Cloudflare, AWS CloudFront, Fastly, or Nginx:
   - `CF-IPCountry` -> `country_code` (e.g., `US`, `DE`, `EG`)
   - `CF-IPCity` -> `city` (e.g., `San Francisco`, `Berlin`, `Cairo`)
2. **Pluggable Geo Driver Contract:** Extensible via `Linkxtr\FilamentLinks\Contracts\GeoDetectorInterface`. Developers can bind custom MaxMind, IPinfo, or DB-IP drivers via container binding if desired.
3. **Zero-Dependency Device & Bot Detection:** `LightweightAgentDetector` executes fast, pre-compiled regex operations against the `User-Agent` string:
   - **Device Types:** `Mobile`, `Tablet`, `Desktop`, `Bot`
   - **Operating Systems:** `iOS`, `Android`, `macOS`, `Windows`, `Linux`, `ChromeOS`
   - **Browsers:** `Chrome`, `Safari`, `Firefox`, `Edge`, `Opera`
   - **Bots / Crawlers:** Detects `Googlebot`, `Bingbot`, `YandexBot`, `DuckDuckBot`, `Twitterbot`, `facebookexternalhit`, `Slackbot`, `AhrefsBot`, etc., and flags `is_robot = true`.

### 5.3 Asynchronous Click Recording Job: `ProcessLinkClickJob`

```php
<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Linkxtr\FilamentLinks\Contracts\DeviceDetectorInterface;
use Linkxtr\FilamentLinks\Contracts\GeoDetectorInterface;
use Linkxtr\FilamentLinks\Models\Link;
use Linkxtr\FilamentLinks\Models\LinkClick;

final class ProcessLinkClickJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param array{
     *     link_id: int,
     *     ip_hash: string,
     *     user_agent: ?string,
     *     headers: array<string, string>,
     *     referrer: ?string,
     *     clicked_at: string
     * } $payload
     */
    public function __construct(
        public array $payload
    ) {}

    public function handle(
        GeoDetectorInterface $geoDetector,
        DeviceDetectorInterface $deviceDetector
    ): void {
        $geo = $geoDetector->detect($this->payload['headers']);
        $device = $deviceDetector->detect($this->payload['user_agent'] ?? '');

        $referrerDomain = null;
        if (! empty($this->payload['referrer'])) {
            $parsed = parse_url($this->payload['referrer'], PHP_URL_HOST);
            $referrerDomain = is_string($parsed) ? strtolower($parsed) : null;
        }

        DB::transaction(function () use ($geo, $device, $referrerDomain): void {
            LinkClick::query()->create([
                'link_id' => $this->payload['link_id'],
                'ip_hash' => $this->payload['ip_hash'],
                'country_code' => $geo->countryCode,
                'city' => $geo->city,
                'device_type' => $device->deviceType->value,
                'os' => $device->os,
                'browser' => $device->browser,
                'referrer_domain' => $referrerDomain,
                'referrer_url' => $this->payload['referrer'],
                'is_robot' => $device->isRobot,
                'created_at' => $this->payload['clicked_at'],
            ]);

            Link::query()
                ->where('id', $this->payload['link_id'])
                ->increment('clicks_count');
        });
    }
}
```

---

## 6. Integrated QR Code Customizer (`filament-qr` & `laravel-qrcode`)

### 6.1 Direct Reuse & Architectural Synergy
`linkxtr/filament-links` does not re-invent QR generation. It builds on the battle-tested foundations of:
1. `linkxtr/filament-qr`:
   - Reuses `QrCodeColumn` in `LinkResource` tables to show instant QR thumbnails.
   - Reuses `QrCodeEntry` in `LinkResource` infolists.
   - Reuses `DownloadQrAction` to enable 1-click SVG/PNG downloads.
   - Reuses `QrCodeRenderer` to convert configuration options to SVG/PNG data streams.
2. `linkxtr/laravel-qrcode`:
   - Directly exposes and maps styling Enums: `Style`, `EyeStyle`, `ErrorCorrectionLevel`, `GradientType`, `Format`.

### 6.2 Reactive In-Form QR Customizer Component

The link creation/edit form contains a dedicated **QR Code Customizer** tab with two reactive columns:
- **Left Column (Customization Controls):**
  - **Dot Style:** Select (`square`, `dot`, `round`).
  - **Eye Style:** Select (`square`, `circle`).
  - **Foreground & Background Colors:** ColorPicker with live hex update.
  - **Gradient Switch:** Toggle to enable 2-color linear/radial gradient.
  - **Error Correction:** Select (`L: 7%`, `M: 15%`, `Q: 25%`, `H: 30%`).
  - **Embedded Logo:** FileUpload for branding (automatically adjusts error correction to `H` to maintain scannability).
- **Right Column (Live Reactive Preview):**
  - Renders a live SVG preview container that updates synchronously as any option changes via Livewire `wire:model.live`.
  - Includes a direct "Download Test QR" button within the form view.

```
┌────────────────────────────────────────────────────────────────────────┐
│ Tab: QR Code Customizer                                                │
├───────────────────────────────────┬────────────────────────────────────┤
│ Controls (Left 60%)               │ Live Reactive Preview (Right 40%)  │
│                                   │                                    │
│ [ Eye Style: Circle         ▼ ]   │   ┌────────────────────────────┐   │
│ [ Module Style: Round       ▼ ]   │   │  ███████   ██  ███████     │   │
│ [ Foreground: #1E40AF       ■ ]   │   │  █     █ █ █   █     █     │   │
│ [ Background: #FFFFFF       □ ]   │   │  █ ███ █ ▄▄▄▄  █ ███ █     │   │
│ [ Enable Gradient: [x]        ]   │   │  ███████ █ █ █ ███████     │   │
│   - Type: Linear                  │   │   ▄▄▄ ▄▄   ▀▄▄▄ ▄▄▄        │   │
│   - End Color: #3B82F6            │   │  ███████ █ █ █ ███████     │   │
│ [ Error Correction: H (High)▼ ]   │   │  █ ███ █ ▄  ▄▄ █ ███ █     │   │
│ [ Logo Upload: [ Choose file ] ]  │   │  ███████ █ █ █ ███████     │   │
│                                   │   └────────────────────────────┘   │
│                                   │   [ Download SVG ] [ Download PNG ]│
└───────────────────────────────────┴────────────────────────────────────┘
```

---

## 7. Filament Admin UI & Analytics Dashboard Architecture

### 7.1 `LinkResource` Specification
- **Navigation:** Group `'Short Links'`, Icon `'heroicon-o-link'`, Sort `1`.
- **Form Layout (Tabs):**
  1. **Tab 1: Link & Destination:**
     - Title / Internal Note (`TextInput`)
     - Vanity Slug with random generator action button (`TextInput` with prefix `yourdomain.com/s/`)
     - Destination URL (`TextInput`, URL validation)
     - Redirect Type (`Select`: 301 Permanent, 302 Temporary, 307 Temporary with Method)
  2. **Tab 2: UTM Campaign Builder:**
     - UTM Source (`TextInput`, e.g., `newsletter`, `twitter`)
     - UTM Medium (`TextInput`, e.g., `email`, `social`)
     - UTM Campaign (`TextInput`, e.g., `black_friday_2026`)
     - UTM Term & UTM Content (`TextInput`)
     - Live preview of final appended destination URL.
  3. **Tab 3: QR Code Customizer:**
     - Reactive controls and live preview as detailed in Section 6.
  4. **Tab 4: Access Rules & Limits:**
     - Status Toggle (`active` / `inactive`)
     - Expiration Date & Time (`DateTimePicker`)
     - Max Clicks Limit (`TextInput` numeric)
     - Password Protection (`TextInput` password, hashed on save)
- **Table Columns:**
  - `slug`: TextColumn with 1-click clipboard copy action and searchability.
  - `destination_url`: TextColumn with URL truncation and external link icon.
  - `qr_preview`: `Linkxtr\FilamentQr\Tables\Columns\QrCodeColumn` rendering a crisp 40x40 thumbnail with modal expansion.
  - `clicks_count`: TextColumn with badge counter.
  - `status`: TextColumn with color badges (`active` -> green, `expired` -> gray, `limit_reached` -> orange).
  - `created_at`: TextColumn (diffForHumans).
- **Table Actions:**
  - `ViewAnalyticsAction`: Opens slide-over modal or navigates to dedicated Analytics Infolist page.
  - `DownloadQrAction`: Direct SVG/PNG download (reusing `Linkxtr\FilamentQr\Actions\DownloadQrAction`).
  - `EditAction`, `DeleteAction`.

### 7.2 Analytics Dashboard Widgets

The package provides four standalone, embeddable Filament widgets:

1. **`ClicksOverTimeChart` (`ChartWidget`):**
   - Line chart plotting daily / hourly click volume.
   - Filterable by timeframe: Last 24 Hours, Last 7 Days, Last 30 Days, Last 90 Days.
2. **`DeviceBreakdownChart` (`ChartWidget`):**
   - Doughnut chart segmenting clicks into Desktop, Mobile, Tablet, and Robot/Crawlers.
3. **`TopLocationsTableWidget` (`TableWidget`):**
   - Ranks top visiting countries and cities with ISO country flags, total click count, and percentage share.
4. **`TopReferrersTableWidget` (`TableWidget`):**
   - Displays top traffic sources (e.g., `t.co`, `linkedin.com`, `google.com`, `Direct Traffic`).

---

## 8. ApricotCake 6-Gate 100% OSS Quality Standard Plan

To satisfy the strict ApricotCake Engineering Gold Standard, `linkxtr/filament-links` requires 100% pass rates across all 6 verification gates before version 1.0.0 tagging.

```
┌────────────────────────────────────────────────────────────────────────┐
│               ApricotCake 6-Gate OSS Quality Standard Pipeline         │
├─────────┬──────────────┬───────────────────────────────────────────────┤
│ Gate 1  │ Style/Syntax │ Laravel Pint (--test, strict preset)          │
│ Gate 2  │ Static Check │ PHPStan Level Max + Deprecation Rules         │
│ Gate 3  │ Clean Code   │ Rector (Modern PHP 8.2+ refactorings)         │
│ Gate 4  │ Unit/Feature │ Pest --coverage --min=100 (100% Statements)   │
│ Gate 5  │ Types        │ Pest --type-coverage --min=100 (100% Types)   │
│ Gate 6  │ Mutation     │ Pest --mutate --min=100 (Zero Escaped Mutants)│
└─────────┴──────────────┴───────────────────────────────────────────────┘
```

### Gate 1: Code Style & Syntax (Laravel Pint)
- **Configuration:** `pint.json` enforcing strict rules, single quotes, ordered imports, strict types declaration, and trailing commas.
- **Verification Command:** `composer lint` / `vendor/bin/pint --test` (0 violations permitted).

### Gate 2: Static Analysis (PHPStan Level Max)
- **Configuration:** `phpstan.neon` set to `level: max` with zero baseline suppressions.
- **Verification Command:** `vendor/bin/phpstan analyse --ansi`.

### Gate 3: Automated Refactoring (Rector)
- **Configuration:** `rector.php` enforcing PHP 8.2 sets, constructor property promotion, return type declarations, and dead code elimination.
- **Verification Command:** `vendor/bin/rector --dry-run`.

### Gate 4: 100% Unit & Feature Coverage (Pest)
- **Configuration:** Full suite of Pest feature and unit tests with Orchestra Testbench simulating Filament panels, Livewire components, and Redis caching.
- **Requirement:** 100% statement and branch coverage on all domain services, models, controllers, and jobs.
- **Verification Command:** `vendor/bin/pest --parallel --coverage --min=100`.

### Gate 5: 100% Type Coverage (Pest Type Coverage)
- **Requirement:** Every method parameter, return type, and class property must have explicit native PHP types or psalm/phpstan annotations.
- **Verification Command:** `vendor/bin/pest --type-coverage --min=100`.

### Gate 6: Mutation Testing (Pest Mutation Testing)
- **Requirement:** Pest mutation engine tests every logic branch (inverting conditions, changing operators) to guarantee assertions actually verify behavior. Minimum mutation score: 100% on domain and redirection logic.
- **Verification Command:** `vendor/bin/pest --mutate --min=100`.

---

## 9. Phased Implementation Roadmap

### Phase 1: Package Skeleton & Core Domain (Days 1–2)
- [ ] Initialize repository structure, `composer.json`, `pint.json`, `phpstan.neon`, `rector.php`, and GitHub Actions CI.
- [ ] Implement `links` and `link_clicks` database migrations with complete indexing.
- [ ] Implement `Link` and `LinkClick` Eloquent models with attribute casting, UUID generation, and relationships.
- [ ] Implement Domain Enums: `LinkStatus`, `RedirectType`, `DeviceType`.
- [ ] Implement DTOs: `CachedLink`, `UtmParameters`.

### Phase 2: Redirection Engine & Cache Pipeline (Days 3–4)
- [ ] Implement `SlugGeneratorInterface` with `NanoIdSlugGenerator` and `Base62SlugGenerator`.
- [ ] Implement `LinkCacheManager` for cache-aside tag management and invalidation hooks.
- [ ] Implement `RedirectionEngine` for access rule validation, expiration, and UTM concatenation.
- [ ] Implement `RedirectController` and route registration via `FilamentLinksServiceProvider`.
- [ ] Benchmark response latency under simulated load to confirm < 5ms SLA.

### Phase 3: Analytics Detectors & Queue Pipeline (Days 5–6)
- [ ] Implement `GeoDetectorInterface` with `CloudflareGeoDetector` and generic proxy fallback.
- [ ] Implement `DeviceDetectorInterface` with `LightweightAgentDetector` (OS, Browser, Device, Bot detection).
- [ ] Implement `ProcessLinkClickJob` with salted IP hashing and atomic click counter increments.
- [ ] Write end-to-end tests verifying async execution and non-blocking redirects.

### Phase 4: QR Code Customizer & `filament-qr` Integration (Days 7–8)
- [ ] Build `QrCodeCustomizerSection` Livewire/Filament component supporting real-time reactive preview.
- [ ] Bind customizer controls to `linkxtr/filament-qr` rendering service and `laravel-qrcode` enums.
- [ ] Integrate `QrCodeColumn` into table view and `DownloadQrAction` into table actions.
- [ ] Integrate `QrCodeEntry` into infolist view.

### Phase 5: Filament Admin UI & Dashboard Widgets (Days 9–10)
- [ ] Implement `FilamentLinksPlugin` implementing `Filament\Contracts\Plugin`.
- [ ] Implement `LinkResource` (List, Create, Edit, View) with Tabbed form layout.
- [ ] Implement analytics widgets: `ClicksOverTimeChart`, `DeviceBreakdownChart`, `TopLocationsTableWidget`, `TopReferrersTableWidget`.
- [ ] Implement configurable permissions / authorization policies.

### Phase 6: QA Verification & 6-Gate Certification (Days 11–12)
- [ ] Execute Pint formatting (`@test:lint`).
- [ ] Execute PHPStan Level Max analysis (`@test:types`).
- [ ] Execute Rector automated refactoring (`@test:refactor`).
- [ ] Run Pest unit suite with 100% coverage target (`@test:unit`).
- [ ] Run Pest type coverage check with 100% target (`@test:type-coverage`).
- [ ] Run Pest mutation testing with 100% threshold on core domain (`@test:mutate`).
- [ ] Publish documentation and initial tagged release.

---

## 10. Conclusion & Approval

This document represents the definitive architectural blueprint and technical PRD for `linkxtr/filament-links`. It provides unambiguous direction, precise data models, clean hexagonal boundaries, and a ruthless quality assurance process.

**Lead Architect Sign-Off:**  
*Omar Fathy*  
Lead Software Architect & QA Gatekeeper  
ApricotCake / Linkxtr
