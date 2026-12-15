<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\Tenant;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\User;
use Linkxtr\Links\Models\Link;

covers(PanelTenantResolver::class);

it('resolves tenancy awareness and column configuration', function (): void {
    expect(PanelTenantResolver::isTenantAware())->toBeTrue()
        ->and(PanelTenantResolver::configuredTenancyColumn())->toBe('tenant_id');

    config()->set('laravel-links.tenancy.column', 'workspace_id');
    expect(PanelTenantResolver::configuredTenancyColumn())->toBe('workspace_id');

    config()->set('laravel-links.tenancy.column', '');
    expect(PanelTenantResolver::configuredTenancyColumn())->toBe('tenant_id');

    $user = User::query()->create(['name' => 'Tenancy Check', 'email' => 'tc@example.com']);
    $this->actingAs($user);
    $tenant = Tenant::query()->create(['name' => 'Disabled Tenant', 'slug' => 'disabled-tenant']);

    $panel = Panel::make()
        ->id('non-tenant')
        ->path('non-tenant')
        ->tenant(Tenant::class)
        ->plugin(FilamentLinksPlugin::make()->tenantAware(false));

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    expect(PanelTenantResolver::isTenantAware())->toBeFalse()
        ->and(PanelTenantResolver::resolveTenantId())->toBeNull();
});

it('falls back to default tenant awareness when plugin is not registered on panel', function (): void {
    $panel = Panel::make()->id('plain')->path('plain');
    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(PanelTenantResolver::isTenantAware())->toBeTrue()
        ->and(PanelTenantResolver::resolveTenantId())->toBeNull();
});

it('extracts tenant key and scopes eloquent queries cleanly', function (): void {
    $tenant = Tenant::query()->create(['name' => 'Acme', 'slug' => 'acme']);
    $unsavedTenant = new Tenant(['name' => 'Unsaved', 'slug' => 'unsaved']);
    $emptyStringKeyTenant = new class extends Model
    {
        public function getKey(): string
        {
            return '';
        }
    };
    $nonScalarKeyTenant = new class extends Model
    {
        /** @return array<int, string> */
        public function getKey(): array
        {
            return ['invalid'];
        }
    };

    expect(PanelTenantResolver::extractTenantKey(null))->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($unsavedTenant))->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($emptyStringKeyTenant))->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($nonScalarKeyTenant))->toBeNull()
        ->and(PanelTenantResolver::extractTenantKey($tenant))->toBe((string) $tenant->getKey());

    Link::factory()->create(['slug' => 't1', 'tenant_id' => (string) $tenant->getKey()]);
    Link::factory()->create(['slug' => 't2', 'tenant_id' => '999']);

    $unscoped = PanelTenantResolver::scopeQueryToTenant(Link::query(), null)->pluck('slug')->all();
    $scoped = PanelTenantResolver::scopeQueryToTenant(Link::query(), $tenant)->pluck('slug')->all();

    expect($unscoped)->toBe(['t1', 't2'])
        ->and($scoped)->toBe(['t1']);

    $user = User::query()->create(['name' => 'Tenancy Tester', 'email' => 'tt@example.com']);
    $this->actingAs($user);

    $panel = Panel::make()
        ->id('fallback-tenant-scope')
        ->path('fallback-tenant-scope')
        ->tenant(Tenant::class);

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    expect(PanelTenantResolver::scopeQueryToTenant(Link::query(), null)->pluck('slug')->all())->toBe(['t1']);
});

it('resolves active filament tenant id and observes model creation', function (): void {
    $user = User::query()->create(['name' => 'Owner', 'email' => 'owner@example.com']);
    $this->actingAs($user);

    $tenant = Tenant::query()->create(['name' => 'Beta', 'slug' => 'beta']);

    $panel = Panel::make()
        ->id('tenanted')
        ->path('tenanted')
        ->tenant(Tenant::class)
        ->plugin(FilamentLinksPlugin::make()->tenantAware(true));

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    expect(PanelTenantResolver::resolveTenantId())->toBe((string) $tenant->getKey());

    PanelTenantResolver::observeCreation($panel, Link::class);

    $autoScoped = Link::query()->create([
        'slug' => 'auto-tenant',
        'destination_url' => 'https://example.com',
    ]);
    $emptyStringScoped = Link::query()->create([
        'slug' => 'empty-tenant',
        'destination_url' => 'https://example.com',
        'tenant_id' => '',
    ]);
    $preScoped = Link::query()->create([
        'slug' => 'explicit-tenant',
        'destination_url' => 'https://example.com',
        'tenant_id' => 'custom-99',
    ]);

    expect($autoScoped->tenant_id)->toBe((string) $tenant->getKey())
        ->and($emptyStringScoped->tenant_id)->toBe((string) $tenant->getKey())
        ->and($preScoped->tenant_id)->toBe('custom-99');

    Filament::setTenant(null);
    $noTenantLink = Link::query()->create([
        'slug' => 'no-tenant',
        'destination_url' => 'https://example.com',
    ]);
    expect($noTenantLink->tenant_id)->toBeNull();

    // Switching panel skips observer for the other panel
    $otherPanel = Panel::make()->id('other')->path('other');
    Filament::registerPanel($otherPanel);
    Filament::setCurrentPanel($otherPanel);
    Filament::setTenant($tenant);

    $otherPanelLink = Link::query()->create([
        'slug' => 'other-panel',
        'destination_url' => 'https://example.com',
    ]);
    expect($otherPanelLink->tenant_id)->toBeNull();
});

it('does not observe model creation when tenantAware is false', function (): void {
    $user = User::query()->create(['name' => 'No Observe', 'email' => 'no-observe@example.com']);
    $this->actingAs($user);

    $tenant = Tenant::query()->create(['name' => 'Gamma', 'slug' => 'gamma']);

    $panel = Panel::make()
        ->id('no-observe')
        ->path('no-observe')
        ->tenant(Tenant::class)
        ->plugin(FilamentLinksPlugin::make()->tenantAware(false));

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    PanelTenantResolver::observeCreation($panel, Link::class);

    $link = Link::query()->create([
        'slug' => 'unobserved',
        'destination_url' => 'https://example.com',
    ]);

    expect($link->tenant_id)->toBeNull();
});
