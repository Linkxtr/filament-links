<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Queue;
use Linkxtr\FilamentLinks\Enums\LinkStatus;
use Linkxtr\FilamentLinks\Enums\RedirectType;
use Linkxtr\FilamentLinks\Jobs\ProcessLinkClickJob;
use Linkxtr\FilamentLinks\Models\Link;
use Linkxtr\FilamentLinks\Models\LinkClick;

it('redirects active short link to its destination url', function (): void {
    Queue::fake();

    /** @var Link $link */
    $link = Link::query()->create([
        'slug' => 'test-promo',
        'destination_url' => 'https://example.com/target-page',
        'status' => LinkStatus::ACTIVE,
        'redirect_type' => RedirectType::FOUND,
    ]);

    $response = $this->get('/s/test-promo');

    $response->assertRedirect('https://example.com/target-page');
    $response->assertStatus(302);

    Queue::assertPushed(ProcessLinkClickJob::class, function (ProcessLinkClickJob $job) use ($link): bool {
        return $job->payload['link_id'] === $link->id;
    });
});

it('appends utm parameters to the destination url', function (): void {
    Queue::fake();

    Link::query()->create([
        'slug' => 'utm-link',
        'destination_url' => 'https://example.com/product?source=direct',
        'utm_params' => [
            'utm_source' => 'newsletter',
            'utm_medium' => 'email',
            'utm_campaign' => 'spring_sale',
        ],
        'status' => LinkStatus::ACTIVE,
        'redirect_type' => RedirectType::PERMANENT,
    ]);

    $response = $this->get('/s/utm-link');

    $response->assertRedirect('https://example.com/product?source=direct&utm_source=newsletter&utm_medium=email&utm_campaign=spring_sale');
    $response->assertStatus(301);
});

it('returns 404 when short link slug is not found', function (): void {
    $response = $this->get('/s/non-existent-slug');

    $response->assertNotFound();
});

it('returns 410 gone when short link has expired', function (): void {
    Link::query()->create([
        'slug' => 'expired-link',
        'destination_url' => 'https://example.com/expired',
        'status' => LinkStatus::ACTIVE,
        'expires_at' => now()->subHour(),
        'redirect_type' => RedirectType::FOUND,
    ]);

    $response = $this->get('/s/expired-link');

    $response->assertStatus(410);
});

it('returns 410 gone when short link is inactive', function (): void {
    Link::query()->create([
        'slug' => 'inactive-link',
        'destination_url' => 'https://example.com/inactive',
        'status' => LinkStatus::INACTIVE,
        'redirect_type' => RedirectType::FOUND,
    ]);

    $response = $this->get('/s/inactive-link');

    $response->assertStatus(410);
});

it('returns 410 gone when short link reaches max clicks limit', function (): void {
    Link::query()->create([
        'slug' => 'limit-link',
        'destination_url' => 'https://example.com/limit',
        'status' => LinkStatus::ACTIVE,
        'max_clicks' => 5,
        'clicks_count' => 5,
        'redirect_type' => RedirectType::FOUND,
    ]);

    $response = $this->get('/s/limit-link');

    $response->assertStatus(410);
});

it('returns 403 password challenge when link is password protected without session auth', function (): void {
    Link::query()->create([
        'slug' => 'secret-link',
        'destination_url' => 'https://example.com/secret',
        'status' => LinkStatus::ACTIVE,
        'password_hash' => bcrypt('secret123'),
        'redirect_type' => RedirectType::FOUND,
    ]);

    $response = $this->get('/s/secret-link');

    $response->assertStatus(403);
    $response->assertSee('Password Required');
});

it('allows access to password protected link when session authenticated', function (): void {
    Queue::fake();

    /** @var Link $link */
    $link = Link::query()->create([
        'slug' => 'authenticated-link',
        'destination_url' => 'https://example.com/secret-authenticated',
        'status' => LinkStatus::ACTIVE,
        'password_hash' => bcrypt('secret123'),
        'redirect_type' => RedirectType::FOUND,
    ]);

    $response = $this->withSession([
        'link_auth_'.$link->uuid => true,
    ])->get('/s/authenticated-link');

    $response->assertRedirect('https://example.com/secret-authenticated');
});

it('processes click logging job and updates statistics atomically', function (): void {
    /** @var Link $link */
    $link = Link::query()->create([
        'slug' => 'click-tracked-link',
        'destination_url' => 'https://example.com/tracked',
        'status' => LinkStatus::ACTIVE,
        'redirect_type' => RedirectType::FOUND,
    ]);

    $job = new ProcessLinkClickJob([
        'link_id' => $link->id,
        'ip_hash' => hash('sha256', '127.0.0.1'),
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'headers' => [
            'cf-ipcountry' => 'US',
            'cf-ipcity' => 'San Francisco',
        ],
        'referrer' => 'https://google.com/search?q=laravel',
        'clicked_at' => now()->toIso8601String(),
    ]);

    app()->call([$job, 'handle']);

    $link->refresh();
    expect($link->clicks_count)->toBe(1);

    /** @var LinkClick $click */
    $click = LinkClick::query()->where('link_id', $link->id)->firstOrFail();
    expect($click->country_code)->toBe('US')
        ->and($click->city)->toBe('San Francisco')
        ->and($click->device_type->value)->toBe('desktop')
        ->and($click->os)->toBe('macOS')
        ->and($click->browser)->toBe('Chrome')
        ->and($click->referrer_domain)->toBe('google.com')
        ->and($click->is_robot)->toBeFalse();
});
