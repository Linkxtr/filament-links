<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Linkxtr\FilamentLinks\Enums\LinkStatus;
use Linkxtr\FilamentLinks\Enums\RedirectType;
use Linkxtr\FilamentLinks\Jobs\ProcessLinkClickJob;
use Linkxtr\FilamentLinks\Models\Link;
use Linkxtr\FilamentLinks\Services\LinkRedirectionEngine;

it('handles cache hits on second resolution and cache invalidation on save', function (): void {
    $engine = app(LinkRedirectionEngine::class);

    /** @var Link $link */
    $link = Link::query()->create([
        'slug' => 'cache-test-slug',
        'destination_url' => 'https://example.com/original',
        'status' => LinkStatus::ACTIVE,
        'redirect_type' => RedirectType::FOUND,
    ]);

    // First resolve loads from DB and caches
    $first = $engine->resolveBySlug('cache-test-slug');
    expect($first->destinationUrl)->toBe('https://example.com/original');

    // Second resolve is served from cache
    $second = $engine->resolveBySlug('cache-test-slug');
    expect($second->destinationUrl)->toBe('https://example.com/original');

    // Updating link invalidates cached DTO
    $link->update([
        'destination_url' => 'https://example.com/updated',
    ]);

    $third = $engine->resolveBySlug('cache-test-slug');
    expect($third->destinationUrl)->toBe('https://example.com/updated');
});

it('dispatches click logging job with configured queue and connection', function (): void {
    Queue::fake();

    config()->set('filament-links.queue.connection', 'redis');
    config()->set('filament-links.queue.queue', 'analytics');

    Link::query()->create([
        'slug' => 'queued-link',
        'destination_url' => 'https://example.com/queued',
        'status' => LinkStatus::ACTIVE,
    ]);

    $this->get('/s/queued-link');

    Queue::assertPushed(ProcessLinkClickJob::class, function (ProcessLinkClickJob $job): bool {
        return $job->connection === 'redis' && $job->queue === 'analytics';
    });
});
