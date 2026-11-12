<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Linkxtr\FilamentLinks\Database\Factories\LinkFactory;
use Linkxtr\FilamentLinks\DTOs\CachedLink;
use Linkxtr\FilamentLinks\Enums\LinkStatus;
use Linkxtr\FilamentLinks\Enums\RedirectType;
use Linkxtr\FilamentLinks\Services\LinkRedirectionEngine;

/**
 * @property int $id
 * @property string $uuid
 * @property string $slug
 * @property string $destination_url
 * @property array<string, string|null>|null $utm_params
 * @property LinkStatus $status
 * @property RedirectType|null $redirect_type
 * @property CarbonInterface|null $expires_at
 * @property int|null $max_clicks
 * @property int $clicks_count
 * @property string|null $password_hash
 * @property array<string, mixed>|null $qr_options
 * @property int|null $created_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 *
 * @method static Builder<static> active()
 * @method static Builder<static> expired()
 */
final class Link extends Model
{
    /** @use HasFactory<LinkFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'slug',
        'destination_url',
        'utm_params',
        'status',
        'redirect_type',
        'expires_at',
        'max_clicks',
        'clicks_count',
        'password_hash',
        'qr_options',
        'created_by',
    ];

    public function getTable(): string
    {
        /** @var string $tableName */
        $tableName = config('filament-links.table_names.links', 'links');

        return $tableName;
    }

    /**
     * @return HasMany<LinkClick, $this>
     */
    public function clicks(): HasMany
    {
        /** @var class-string<LinkClick> $clickModel */
        $clickModel = LinkClick::class;

        return $this->hasMany($clickModel, 'link_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', LinkStatus::ACTIVE->value)
            ->where(function (Builder $subQuery): void {
                $subQuery->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeExpired(Builder $query): Builder
    {
        /** @var Builder<self> $expiredQuery */
        $expiredQuery = $query
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());

        return $expiredQuery;
    }

    public function toCachedLink(): CachedLink
    {
        return new CachedLink(
            id: $this->id,
            uuid: $this->uuid,
            slug: $this->slug,
            destinationUrl: $this->destination_url,
            utmParams: $this->utm_params,
            status: $this->status->value,
            redirectType: ($this->redirect_type ?? RedirectType::FOUND)->value,
            expiresAtTimestamp: $this->expires_at?->getTimestamp(),
            maxClicks: $this->max_clicks,
            clicksCount: $this->clicks_count,
            passwordHash: $this->password_hash,
        );
    }

    protected static function booted(): void
    {
        self::creating(function (self $link): void {
            if (empty($link->uuid)) {
                $link->uuid = (string) Str::uuid();
            }

            if ($link->redirect_type === null) {
                /** @var int $defaultType */
                $defaultType = config('filament-links.default_redirect_type', 302);
                $link->redirect_type = RedirectType::tryFrom($defaultType) ?? RedirectType::FOUND;
            }
        });

        self::saved(function (self $link): void {
            LinkRedirectionEngine::forgetCachedSlug($link->slug);
        });

        self::deleted(function (self $link): void {
            LinkRedirectionEngine::forgetCachedSlug($link->slug);
        });
    }

    protected static function newFactory(): LinkFactory
    {
        return LinkFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'utm_params' => 'array',
            'status' => LinkStatus::class,
            'redirect_type' => RedirectType::class,
            'expires_at' => 'datetime',
            'max_clicks' => 'integer',
            'clicks_count' => 'integer',
            'qr_options' => 'array',
            'created_by' => 'integer',
        ];
    }
}
