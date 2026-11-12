<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Linkxtr\FilamentLinks\DTOs\CachedLink;
use Linkxtr\FilamentLinks\Exceptions\LinkExpiredException;
use Linkxtr\FilamentLinks\Exceptions\LinkLimitReachedException;
use Linkxtr\FilamentLinks\Exceptions\LinkNotFoundException;
use Linkxtr\FilamentLinks\Exceptions\LinkPasswordRequiredException;
use Linkxtr\FilamentLinks\Models\Link;

final class LinkRedirectionEngine
{
    public const CACHE_PREFIX = 'filament-links:slug:';

    public static function forgetCachedSlug(string $slug): void
    {
        /** @var string $tag */
        $tag = config('filament-links.cache.tag', 'filament-links');

        $key = self::CACHE_PREFIX.$slug;

        if (Cache::supportsTags()) {
            Cache::tags([$tag])->forget($key);
        }

        Cache::forget($key);
    }

    public function resolveBySlug(string $slug): CachedLink
    {
        $cachedLink = $this->getCachedLink($slug);

        if ($cachedLink !== null) {
            return $cachedLink;
        }

        /** @var Link|null $link */
        $link = Link::query()->where('slug', $slug)->first();

        if ($link === null) {
            throw new LinkNotFoundException("Short link not found for slug: {$slug}");
        }

        $cachedLink = $link->toCachedLink();
        $this->cacheLink($cachedLink);

        return $cachedLink;
    }

    public function resolveDestinationUrl(CachedLink $link, Request $request): string
    {
        if ($link->status !== 'active' || $link->isExpired()) {
            throw new LinkExpiredException('This short link has expired or is inactive.');
        }

        if ($link->isLimitReached()) {
            throw new LinkLimitReachedException('This short link has reached its maximum click limit.');
        }

        if ($link->isPasswordProtected()) {
            $sessionKey = 'link_auth_'.$link->uuid;
            if (! $request->hasSession() || ! $request->session()->has($sessionKey)) {
                throw new LinkPasswordRequiredException('Password required to access this destination.');
            }
        }

        return $this->appendUtmParameters($link->destinationUrl, $link->utmParams);
    }

    /**
     * @param  array<string, string|null>|null  $utmParams
     */
    private function appendUtmParameters(string $url, ?array $utmParams): string
    {
        if (empty($utmParams)) {
            return $url;
        }

        $filteredUtm = array_filter(
            $utmParams,
            fn (?string $value): bool => $value !== null && $value !== ''
        );

        if (empty($filteredUtm)) {
            return $url;
        }

        $query = http_build_query($filteredUtm);
        $separator = str_contains($url, '?') ? '&' : '?';

        return $url.$separator.$query;
    }

    private function getCachedLink(string $slug): ?CachedLink
    {
        /** @var bool $cacheEnabled */
        $cacheEnabled = config('filament-links.cache.enabled', true);
        if (! $cacheEnabled) {
            return null;
        }

        $cacheStore = $this->getCacheStore();
        $key = self::CACHE_PREFIX.$slug;

        $cached = $cacheStore->get($key);

        return $cached instanceof CachedLink ? $cached : null;
    }

    private function cacheLink(CachedLink $link): void
    {
        /** @var bool $cacheEnabled */
        $cacheEnabled = config('filament-links.cache.enabled', true);
        if (! $cacheEnabled) {
            return;
        }

        /** @var int $ttl */
        $ttl = config('filament-links.cache.ttl', 86400);
        $cacheStore = $this->getCacheStore();
        $key = self::CACHE_PREFIX.$link->slug;

        $cacheStore->put($key, $link, $ttl);
    }

    private function getCacheStore(): CacheRepository
    {
        /** @var string $tag */
        $tag = config('filament-links.cache.tag', 'filament-links');

        if (Cache::supportsTags()) {
            return Cache::tags([$tag]);
        }

        return Cache::store();
    }
}
