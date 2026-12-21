<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Panel;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Route;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Resources\CampaignResource;
use Linkxtr\FilamentLinks\Resources\CampaignResource\Pages\CreateCampaign;
use Linkxtr\FilamentLinks\Resources\CampaignResource\Pages\EditCampaign;
use Linkxtr\FilamentLinks\Resources\CampaignResource\Pages\ListCampaigns;
use Linkxtr\FilamentLinks\Resources\Concerns\ScopesToPluginTenant;
use Linkxtr\FilamentLinks\Resources\LinkResource;
use Linkxtr\FilamentLinks\Resources\LinkResource\Pages\CreateLink;
use Linkxtr\FilamentLinks\Resources\LinkResource\Pages\EditLink;
use Linkxtr\FilamentLinks\Resources\LinkResource\Pages\ListLinks;
use Linkxtr\FilamentLinks\Resources\LinkResource\Schemas\LinkForm;
use Linkxtr\FilamentLinks\Resources\LinkResource\Tables\LinksTable;
use Linkxtr\FilamentLinks\Resources\PixelResource;
use Linkxtr\FilamentLinks\Resources\PixelResource\Pages\CreatePixel;
use Linkxtr\FilamentLinks\Resources\PixelResource\Pages\ListPixels;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\FakeTenant;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\User;
use Linkxtr\Links\Enums\LinkStatus;
use Linkxtr\Links\Enums\PixelProvider;
use Linkxtr\Links\Enums\RedirectType;
use Linkxtr\Links\Models\Link;
use Linkxtr\Links\Models\LinkCampaign;
use Linkxtr\Links\Models\LinkPixel;

use function Pest\Livewire\livewire;

covers(
    FilamentLinksPlugin::class,
    ScopesToPluginTenant::class,
    PanelTenantResolver::class,
    LinkResource::class,
    LinkForm::class,
    LinksTable::class,
    CreateLink::class,
    EditLink::class,
    ListLinks::class,
    CampaignResource::class,
    CreateCampaign::class,
    EditCampaign::class,
    ListCampaigns::class,
    PixelResource::class,
    CreatePixel::class,
    ListPixels::class,
);

beforeEach(function (): void {
    $user = User::query()->create(['name' => 'Tenant Admin', 'email' => 'tenant-admin@example.com']);
    $this->actingAs($user);
});

function bootFakeTenantedPanel(string $id, ?FilamentLinksPlugin $plugin = null): Panel
{
    $panel = Panel::make()
        ->id($id)
        ->path($id)
        ->tenant(FakeTenant::class)
        ->plugin($plugin ?? FilamentLinksPlugin::make());

    Filament::registerPanel($panel);

    Route::name("filament.{$id}.")
        ->prefix("{$id}/{tenant}")
        ->group(static function () use ($panel): void {
            foreach ($panel->getResources() as $resource) {
                $resource::registerRoutes($panel);
            }
        });

    app('router')->getRoutes()->refreshNameLookups();

    Filament::setCurrentPanel($panel);
    $panel->boot();

    return $panel;
}

it('registers tenancy creation observers in plugin boot only for enabled resources when tenant-aware', function (): void {
    $tenant = FakeTenant::query()->create(['name' => 'Boot Tenant', 'slug' => 'boot-tenant']);

    $plugin = FilamentLinksPlugin::make()
        ->links(true)
        ->campaigns(false)
        ->pixels(true)
        ->tenantAware(true);

    $panel = Panel::make()
        ->id('boot-partial')
        ->path('boot-partial')
        ->tenant(FakeTenant::class)
        ->plugin($plugin);

    Filament::registerPanel($panel);
    $plugin->boot($panel);
    Filament::setCurrentPanel($panel);
    Filament::setTenant($tenant);

    $link = Link::query()->create([
        'slug' => 'boot-link',
        'destination_url' => 'https://example.com/boot-link',
    ]);
    $campaign = LinkCampaign::factory()->create([
        'slug' => 'boot-campaign',
        'tenant_id' => null,
    ]);
    $pixel = LinkPixel::factory()->create([
        'name' => 'Boot Pixel',
        'tenant_id' => null,
    ]);

    expect($link->tenant_id)->toBe((string) $tenant->id)
        ->and($campaign->tenant_id)->toBeNull()
        ->and($pixel->tenant_id)->toBe((string) $tenant->id);
});

it('skips tenancy creation observers in plugin boot when tenantAware is false or links and pixels are disabled', function (): void {
    $tenant = FakeTenant::query()->create(['name' => 'Disabled Tenant', 'slug' => 'disabled-tenant']);

    $disabledPlugin = FilamentLinksPlugin::make()->tenantAware(false);
    $disabledPanel = Panel::make()
        ->id('boot-disabled')
        ->path('boot-disabled')
        ->tenant(FakeTenant::class)
        ->plugin($disabledPlugin);

    Filament::registerPanel($disabledPanel);
    $disabledPlugin->boot($disabledPanel);
    Filament::setCurrentPanel($disabledPanel);
    Filament::setTenant($tenant);

    $link = Link::query()->create([
        'slug' => 'unscoped-boot-link',
        'destination_url' => 'https://example.com/unscoped',
    ]);
    $campaign = LinkCampaign::factory()->create(['slug' => 'unscoped-boot-campaign', 'tenant_id' => null]);
    $pixel = LinkPixel::factory()->create(['name' => 'Unscoped Boot Pixel', 'tenant_id' => null]);

    expect($link->tenant_id)->toBeNull()
        ->and($campaign->tenant_id)->toBeNull()
        ->and($pixel->tenant_id)->toBeNull();

    $campaignsOnlyPlugin = FilamentLinksPlugin::make()
        ->links(false)
        ->campaigns(true)
        ->pixels(false)
        ->tenantAware(true);
    $campaignsOnlyPanel = Panel::make()
        ->id('boot-campaigns-only')
        ->path('boot-campaigns-only')
        ->tenant(FakeTenant::class)
        ->plugin($campaignsOnlyPlugin);

    Filament::registerPanel($campaignsOnlyPanel);
    $campaignsOnlyPlugin->boot($campaignsOnlyPanel);
    Filament::setCurrentPanel($campaignsOnlyPanel);
    Filament::setTenant($tenant);

    $linkIgnored = Link::query()->create([
        'slug' => 'ignored-link-boot',
        'destination_url' => 'https://example.com/ignored',
    ]);
    $campaignObserved = LinkCampaign::factory()->create(['slug' => 'observed-campaign-boot', 'tenant_id' => null]);
    $pixelIgnored = LinkPixel::factory()->create(['name' => 'Ignored Pixel Boot', 'tenant_id' => null]);

    expect($linkIgnored->tenant_id)->toBeNull()
        ->and($campaignObserved->tenant_id)->toBe((string) $tenant->id)
        ->and($pixelIgnored->tenant_id)->toBeNull();
});

it('associates created records and isolates Livewire resource pages in a real Filament v5 tenanted panel', function (): void {
    $tenantA = FakeTenant::query()->create(['name' => 'Alpha Corp', 'slug' => 'alpha-corp']);
    $tenantB = FakeTenant::query()->create(['name' => 'Beta Corp', 'slug' => 'beta-corp']);

    bootFakeTenantedPanel('real-tenancy');
    Filament::setTenant($tenantA);

    livewire(CreateCampaign::class)
        ->fillForm([
            'name' => 'Alpha Launch',
            'slug' => 'alpha-launch',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var LinkCampaign $campaignA */
    $campaignA = LinkCampaign::query()->withoutGlobalScopes()->where('slug', 'alpha-launch')->firstOrFail();
    expect($campaignA->tenant_id)->toBe((string) $tenantA->id);

    livewire(CreatePixel::class)
        ->fillForm([
            'name' => 'Alpha Meta Pixel',
            'provider' => PixelProvider::Meta->value,
            'pixel_id' => '111222333',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var LinkPixel $pixelA */
    $pixelA = LinkPixel::query()->withoutGlobalScopes()->where('pixel_id', '111222333')->firstOrFail();
    expect($pixelA->tenant_id)->toBe((string) $tenantA->id);

    livewire(CreateLink::class)
        ->fillForm([
            'destination_url' => 'https://alpha.example.com/offer',
            'slug' => 'alpha-offer',
            'title' => 'Alpha Offer',
            'campaign_id' => $campaignA->id,
            'status' => LinkStatus::Active->value,
            'redirect_type' => RedirectType::Found302->value,
            'pixels' => [$pixelA->id],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var Link $linkA */
    $linkA = Link::query()->withoutGlobalScopes()->where('slug', 'alpha-offer')->firstOrFail();
    expect($linkA->tenant_id)->toBe((string) $tenantA->id);

    // Seed Tenant B data directly
    $campaignB = LinkCampaign::factory()->create([
        'name' => 'Beta Launch',
        'slug' => 'beta-launch',
        'tenant_id' => (string) $tenantB->id,
    ]);
    $pixelB = LinkPixel::factory()->create([
        'name' => 'Beta Pixel',
        'pixel_id' => '999888777',
        'tenant_id' => (string) $tenantB->id,
    ]);
    $linkB = Link::factory()->create([
        'slug' => 'beta-offer',
        'destination_url' => 'https://beta.example.com/offer',
        'campaign_id' => $campaignB->id,
        'tenant_id' => (string) $tenantB->id,
    ]);

    livewire(ListLinks::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$linkA])
        ->assertCanNotSeeTableRecords([$linkB]);

    livewire(ListCampaigns::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$campaignA])
        ->assertCanNotSeeTableRecords([$campaignB]);

    livewire(ListPixels::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$pixelA])
        ->assertCanNotSeeTableRecords([$pixelB]);

    livewire(EditLink::class, ['record' => $linkA->getRouteKey()])
        ->assertSuccessful()
        ->fillForm([
            'destination_url' => 'https://alpha.example.com/offer-v2',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($linkA->refresh()->destination_url)->toBe('https://alpha.example.com/offer-v2');

    livewire(EditLink::class, ['record' => $linkB->getRouteKey()])
        ->assertNotFound();
});

it('isolates campaign and pixel select options in CreateLink, EditLink, and ListLinks filter by tenant', function (): void {
    $tenantA = FakeTenant::query()->create(['name' => 'Tenant One', 'slug' => 'tenant-one']);
    $tenantB = FakeTenant::query()->create(['name' => 'Tenant Two', 'slug' => 'tenant-two']);

    // Use a panel with campaigns(false) to prove LinkForm/LinksTable filter relationships even without CampaignResource global scope
    bootFakeTenantedPanel('select-isolation', FilamentLinksPlugin::make()->campaigns(false)->pixels(false));
    Filament::setTenant($tenantA);

    $campaignA = LinkCampaign::factory()->create(['name' => 'Tenant A Campaign', 'tenant_id' => (string) $tenantA->id]);
    $campaignB = LinkCampaign::factory()->create(['name' => 'Tenant B Campaign', 'tenant_id' => (string) $tenantB->id]);
    $pixelA = LinkPixel::factory()->create(['name' => 'Tenant A Pixel', 'tenant_id' => (string) $tenantA->id]);
    $pixelB = LinkPixel::factory()->create(['name' => 'Tenant B Pixel', 'tenant_id' => (string) $tenantB->id]);

    $linkA = Link::factory()->create([
        'slug' => 'tenant-a-link',
        'campaign_id' => $campaignA->id,
        'tenant_id' => (string) $tenantA->id,
    ]);

    livewire(CreateLink::class)
        ->assertSchemaComponentExists('campaign_id', 'form', static fn (Select $field): bool => array_key_exists($campaignA->id, $field->getOptions())
            && ! array_key_exists($campaignB->id, $field->getOptions()))
        ->assertSchemaComponentExists('pixels', 'form', static fn (Select $field): bool => array_key_exists($pixelA->id, $field->getOptions())
            && ! array_key_exists($pixelB->id, $field->getOptions()));

    livewire(EditLink::class, ['record' => $linkA->getRouteKey()])
        ->assertSchemaComponentExists('campaign_id', 'form', static fn (Select $field): bool => array_key_exists($campaignA->id, $field->getOptions())
            && ! array_key_exists($campaignB->id, $field->getOptions()))
        ->assertSchemaComponentExists('pixels', 'form', static fn (Select $field): bool => array_key_exists($pixelA->id, $field->getOptions())
            && ! array_key_exists($pixelB->id, $field->getOptions()));

    $listLinks = livewire(ListLinks::class);

    $table = $listLinks->instance()->getTable();
    /** @var SelectFilter $campaignFilter */
    $campaignFilter = $table->getFilter('campaign', withHidden: true);
    $campaignFilterField = $campaignFilter->getFormField()->container($table->getFiltersForm());

    expect($campaignFilterField->getOptions())
        ->toHaveKey($campaignA->id)
        ->not->toHaveKey($campaignB->id);
});

it('scopes campaign slug uniqueness per tenant and for unscoped records', function (): void {
    $tenantA = FakeTenant::query()->create(['name' => 'Scope A', 'slug' => 'scope-a']);
    $tenantB = FakeTenant::query()->create(['name' => 'Scope B', 'slug' => 'scope-b']);

    bootFakeTenantedPanel('campaign-slug-tenancy');

    // Tenant A creates 'q4-launch'
    Filament::setTenant($tenantA);
    livewire(CreateCampaign::class)
        ->fillForm([
            'name' => 'Tenant A Q4',
            'slug' => 'q4-launch',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    // Tenant A cannot duplicate 'q4-launch'
    livewire(CreateCampaign::class)
        ->fillForm([
            'name' => 'Tenant A Q4 Duplicate',
            'slug' => 'q4-launch',
        ])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);

    // Tenant B CAN create 'q4-launch'
    Filament::setTenant($tenantB);
    livewire(CreateCampaign::class)
        ->fillForm([
            'name' => 'Tenant B Q4',
            'slug' => 'q4-launch',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var LinkCampaign $tenantBCampaign */
    $tenantBCampaign = LinkCampaign::query()->where('slug', 'q4-launch')->firstOrFail();
    expect($tenantBCampaign->tenant_id)->toBe((string) $tenantB->id);

    // Editing Tenant B's own record keeps its slug via ignoreRecord: true
    livewire(EditCampaign::class, ['record' => $tenantBCampaign->getRouteKey()])
        ->fillForm([
            'name' => 'Tenant B Q4 Renamed',
            'slug' => 'q4-launch',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    // Tenant B cannot update a second campaign to collide with 'q4-launch'
    $tenantBOther = LinkCampaign::factory()->create([
        'name' => 'Tenant B Other',
        'slug' => 'other-campaign',
        'tenant_id' => (string) $tenantB->id,
    ]);
    livewire(EditCampaign::class, ['record' => $tenantBOther->getRouteKey()])
        ->fillForm([
            'slug' => 'q4-launch',
        ])
        ->call('save')
        ->assertHasFormErrors(['slug' => 'unique']);

    // Unscoped panel: allows 'q4-launch' when only tenant-scoped rows exist, blocks duplicate unscoped 'q4-launch'
    Filament::setTenant(null);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    livewire(CreateCampaign::class)
        ->fillForm([
            'name' => 'Unscoped Q4',
            'slug' => 'q4-launch',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    livewire(CreateCampaign::class)
        ->fillForm([
            'name' => 'Unscoped Q4 Duplicate',
            'slug' => 'q4-launch',
        ])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);
});

it('registers tenancy global scope in plugin boot and isolates Livewire operations via tenantKeyAttribute uuid', function (): void {
    $workspaceA = FakeTenant::query()->create([
        'uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
        'name' => 'Workspace A',
        'slug' => 'workspace-a',
    ]);
    $workspaceB = FakeTenant::query()->create([
        'uuid' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
        'name' => 'Workspace B',
        'slug' => 'workspace-b',
    ]);

    // First verify standalone plugin->boot($panel) registers global scope on tenanted panel
    $standalonePlugin = FilamentLinksPlugin::make()->tenantAware()->tenantKeyAttribute('uuid');
    $standalonePanel = Panel::make()
        ->id('standalone-uuid')
        ->path('standalone-uuid')
        ->tenant(FakeTenant::class)
        ->plugin($standalonePlugin);

    Filament::registerPanel($standalonePanel);
    Filament::setCurrentPanel($standalonePanel);
    $standalonePlugin->boot($standalonePanel);
    Filament::setTenant($workspaceA);

    Link::factory()->create(['slug' => 'ws-a-direct', 'tenant_id' => $workspaceA->uuid]);
    Link::factory()->create(['slug' => 'ws-b-direct', 'tenant_id' => $workspaceB->uuid]);

    expect(Link::query()->pluck('slug')->all())->toBe(['ws-a-direct']);

    // Now test full Livewire resource flow with tenantKeyAttribute('uuid')
    bootFakeTenantedPanel('uuid-tenancy', FilamentLinksPlugin::make()->tenantAware()->tenantKeyAttribute('uuid'));
    Filament::setTenant($workspaceA);

    livewire(CreateCampaign::class)
        ->fillForm([
            'name' => 'Workspace A Campaign',
            'slug' => 'shared-launch',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var LinkCampaign $campaignA */
    $campaignA = LinkCampaign::query()->withoutGlobalScopes()
        ->where('tenant_id', $workspaceA->uuid)
        ->where('slug', 'shared-launch')
        ->firstOrFail();

    expect($campaignA->tenant_id)->toBe($workspaceA->uuid)
        ->and($campaignA->tenant_id)->not->toBe((string) $workspaceA->id);

    // Duplicate slug within Workspace A is blocked
    livewire(CreateCampaign::class)
        ->fillForm([
            'name' => 'Workspace A Duplicate',
            'slug' => 'shared-launch',
        ])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);

    livewire(CreatePixel::class)
        ->fillForm([
            'name' => 'Workspace A Pixel',
            'provider' => PixelProvider::Ga4->value,
            'pixel_id' => 'G-WS-A',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var LinkPixel $pixelA */
    $pixelA = LinkPixel::query()->withoutGlobalScopes()
        ->where('pixel_id', 'G-WS-A')
        ->firstOrFail();
    expect($pixelA->tenant_id)->toBe($workspaceA->uuid);

    livewire(CreateLink::class)
        ->fillForm([
            'destination_url' => 'https://ws-a.example.com',
            'slug' => 'ws-a-link',
            'campaign_id' => $campaignA->id,
            'pixels' => [$pixelA->id],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var Link $linkA */
    $linkA = Link::query()->withoutGlobalScopes()->where('slug', 'ws-a-link')->firstOrFail();
    expect($linkA->tenant_id)->toBe($workspaceA->uuid);

    // Switch to Workspace B: can create same campaign slug 'shared-launch' and cannot see Workspace A data
    Filament::setTenant($workspaceB);

    livewire(CreateCampaign::class)
        ->fillForm([
            'name' => 'Workspace B Campaign',
            'slug' => 'shared-launch',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var LinkCampaign $campaignB */
    $campaignB = LinkCampaign::query()->withoutGlobalScopes()
        ->where('tenant_id', $workspaceB->uuid)
        ->where('slug', 'shared-launch')
        ->firstOrFail();
    expect($campaignB->tenant_id)->toBe($workspaceB->uuid);

    livewire(ListLinks::class)
        ->assertCanSeeTableRecords([])
        ->assertCanNotSeeTableRecords([$linkA]);

    livewire(EditLink::class, ['record' => $linkA->getRouteKey()])
        ->assertNotFound();

    livewire(CreateLink::class)
        ->assertSchemaComponentExists('campaign_id', 'form', static fn (Select $field): bool => array_key_exists($campaignB->id, $field->getOptions())
            && ! array_key_exists($campaignA->id, $field->getOptions()))
        ->assertSchemaComponentExists('pixels', 'form', static fn (Select $field): bool => ! array_key_exists($pixelA->id, $field->getOptions()));
});
