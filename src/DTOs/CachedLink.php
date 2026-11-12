<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\DTOs;

final readonly class CachedLink
{
    /**
     * @param  array<string, string|null>|null  $utmParams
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
