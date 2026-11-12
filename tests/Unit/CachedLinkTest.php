<?php

declare(strict_types=1);

use Linkxtr\FilamentLinks\DTOs\CachedLink;

it('correctly evaluates expiration', function (): void {
    $pastLink = new CachedLink(
        id: 1,
        uuid: 'uuid-1',
        slug: 'slug-past',
        destinationUrl: 'https://example.com',
        utmParams: null,
        status: 'active',
        redirectType: 302,
        expiresAtTimestamp: time() - 3600,
        maxClicks: null,
        clicksCount: 0,
        passwordHash: null,
    );

    $futureLink = new CachedLink(
        id: 2,
        uuid: 'uuid-2',
        slug: 'slug-future',
        destinationUrl: 'https://example.com',
        utmParams: null,
        status: 'active',
        redirectType: 302,
        expiresAtTimestamp: time() + 3600,
        maxClicks: null,
        clicksCount: 0,
        passwordHash: null,
    );

    $noExpiryLink = new CachedLink(
        id: 3,
        uuid: 'uuid-3',
        slug: 'slug-none',
        destinationUrl: 'https://example.com',
        utmParams: null,
        status: 'active',
        redirectType: 302,
        expiresAtTimestamp: null,
        maxClicks: null,
        clicksCount: 0,
        passwordHash: null,
    );

    expect($pastLink->isExpired())->toBeTrue()
        ->and($futureLink->isExpired())->toBeFalse()
        ->and($noExpiryLink->isExpired())->toBeFalse();
});

it('correctly evaluates click limit reached status', function (): void {
    $reached = new CachedLink(
        id: 1,
        uuid: 'uuid-1',
        slug: 'slug-reached',
        destinationUrl: 'https://example.com',
        utmParams: null,
        status: 'active',
        redirectType: 302,
        expiresAtTimestamp: null,
        maxClicks: 10,
        clicksCount: 10,
        passwordHash: null,
    );

    $notReached = new CachedLink(
        id: 2,
        uuid: 'uuid-2',
        slug: 'slug-not-reached',
        destinationUrl: 'https://example.com',
        utmParams: null,
        status: 'active',
        redirectType: 302,
        expiresAtTimestamp: null,
        maxClicks: 10,
        clicksCount: 9,
        passwordHash: null,
    );

    $unlimited = new CachedLink(
        id: 3,
        uuid: 'uuid-3',
        slug: 'slug-unlimited',
        destinationUrl: 'https://example.com',
        utmParams: null,
        status: 'active',
        redirectType: 302,
        expiresAtTimestamp: null,
        maxClicks: null,
        clicksCount: 1000,
        passwordHash: null,
    );

    expect($reached->isLimitReached())->toBeTrue()
        ->and($notReached->isLimitReached())->toBeFalse()
        ->and($unlimited->isLimitReached())->toBeFalse();
});

it('correctly evaluates password protection status', function (): void {
    $protected = new CachedLink(
        id: 1,
        uuid: 'uuid-1',
        slug: 'slug-protected',
        destinationUrl: 'https://example.com',
        utmParams: null,
        status: 'active',
        redirectType: 302,
        expiresAtTimestamp: null,
        maxClicks: null,
        clicksCount: 0,
        passwordHash: 'hashed-password',
    );

    $open = new CachedLink(
        id: 2,
        uuid: 'uuid-2',
        slug: 'slug-open',
        destinationUrl: 'https://example.com',
        utmParams: null,
        status: 'active',
        redirectType: 302,
        expiresAtTimestamp: null,
        maxClicks: null,
        clicksCount: 0,
        passwordHash: null,
    );

    expect($protected->isPasswordProtected())->toBeTrue()
        ->and($open->isPasswordProtected())->toBeFalse();
});
