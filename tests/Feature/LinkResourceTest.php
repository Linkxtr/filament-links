<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Js;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Resources\Concerns\ScopesToPluginTenant;
use Linkxtr\FilamentLinks\Resources\LinkResource;
use Linkxtr\FilamentLinks\Resources\LinkResource\Pages\CreateLink;
use Linkxtr\FilamentLinks\Resources\LinkResource\Pages\EditLink;
use Linkxtr\FilamentLinks\Resources\LinkResource\Pages\ListLinks;
use Linkxtr\FilamentLinks\Resources\LinkResource\Schemas\LinkForm;
use Linkxtr\FilamentLinks\Resources\LinkResource\Tables\LinksTable;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\Tenant;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\User;
use Linkxtr\FilamentQrCode\Tables\Columns\QrCodeColumn;
use Linkxtr\Links\Enums\LinkStatus;
use Linkxtr\Links\Enums\RedirectType;
use Linkxtr\Links\Facades\Links;
use Linkxtr\Links\Models\Link;
use Linkxtr\Links\Models\LinkCampaign;
use Linkxtr\Links\Models\LinkPixel;

use function Pest\Livewire\livewire;

covers(
    LinkResource::class,
    LinkForm::class,
    LinksTable::class,
    ListLinks::class,
    CreateLink::class,
    EditLink::class,
    ScopesToPluginTenant::class,
);

beforeEach(function (): void {
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
    $this->actingAs($user);
});

it('exposes expected navigation metadata and resource pages', function (): void {
    expect(LinkResource::getNavigationIcon())->toBe('heroicon-o-link')
        ->and(LinkResource::getNavigationLabel())->toBe('Short Links')
        ->and(LinkResource::getNavigationSort())->toBe(10)
        ->and(LinkResource::getPages())->toHaveKeys(['index', 'create', 'edit']);
});

it('lists links with qr preview, short url, campaign, status, expiry, click limits, sorting, and search', function (): void {
    $campaign = LinkCampaign::factory()->create(['name' => 'Spring Sale']);
    $active = Link::factory()->create([
        'slug' => 'active-go',
        'destination_url' => 'https://example.com/landing-page-with-a-very-long-path-that-exceeds-forty-five-chars',
        'campaign_id' => $campaign->id,
        'status' => LinkStatus::Active,
        'clicks_count' => 12,
        'max_clicks' => 100,
        'expires_at' => now()->addDays(7),
    ]);
    $paused = Link::factory()->create([
        'slug' => 'paused-go',
        'destination_url' => 'https://example.com/paused',
        'status' => LinkStatus::Paused,
        'clicks_count' => 30,
        'max_clicks' => null,
        'expires_at' => null,
    ]);
    $archived = Link::factory()->create([
        'slug' => 'archived-go',
        'destination_url' => 'https://example.com/archived',
        'status' => LinkStatus::Archived,
        'clicks_count' => 5,
    ]);

    $list = livewire(ListLinks::class)
        ->assertSuccessful()
        ->assertActionExists('create')
        ->assertCanSeeTableRecords([$archived, $paused, $active], inOrder: true)
        ->assertTableColumnExists('qr', function (QrCodeColumn $column) use ($active): bool {
            $column->record($active);

            return $column->getLabel() === 'QR'
                && $column->getQrSize() === 44
                && $column->getQrMargin() === 1
                && $column->isPreviewable()
                && $column->isDownloadable()
                && $column->getDownloadFilename() === 'qr-active-go'
                && str_ends_with((string) $column->getQrPayload(), '/l/active-go?src=qr');
        }, $active)
        ->assertTableColumnExists('slug', fn (TextColumn $column): bool => $column->getLabel() === 'Short URL'
            && $column->isCopyable(Links::shortUrl('active-go'))
            && $column->getCopyMessage($active) === 'Short link copied!'
            && $column->isSearchable()
            && $column->isSortable(), $active)
        ->assertTableColumnStateSet('slug', Links::shortUrl('active-go'), $active)
        ->assertTableColumnExists('destination_url', fn (TextColumn $column): bool => $column->getLabel() === 'Destination'
            && $column->getCharacterLimit() === 45
            && $column->getTooltip($active->destination_url) === $active->destination_url
            && $column->isSearchable(), $active)
        ->assertTableColumnExists('campaign.name', fn (TextColumn $column): bool => $column->getLabel() === 'Campaign'
            && $column->isBadge()
            && $column->getPlaceholder() === 'Direct'
            && $column->isSortable(), $active)
        ->assertTableColumnExists('status', fn (TextColumn $column): bool => $column->isBadge()
            && $column->formatState(LinkStatus::Active) === 'Active'
            && $column->getColor(LinkStatus::Active) === 'success'
            && $column->getColor(LinkStatus::Paused) === 'warning'
            && $column->getColor(LinkStatus::Archived) === 'gray'
            && $column->isSortable(), $active)
        ->assertTableColumnExists('clicks_count', fn (TextColumn $column): bool => $column->getLabel() === 'Clicks'
            && $column->isNumeric()
            && $column->isSortable(), $active)
        ->assertTableColumnExists('expires_at', fn (TextColumn $column): bool => $column->getLabel() === 'Expires'
            && $column->getPlaceholder() === 'Never'
            && $column->isSortable(), $active)
        ->assertTableColumnExists('max_clicks', fn (TextColumn $column): bool => $column->getLabel() === 'Limit', $active)
        ->assertTableColumnStateSet('max_clicks', '12/100', $active)
        ->assertTableColumnStateSet('max_clicks', 'Unlimited', $paused)
        ->assertTableFilterExists('status', fn (SelectFilter $filter): bool => count($filter->getOptions()) === count(LinkStatus::cases()))
        ->assertTableFilterExists('campaign')
        ->assertTableActionExists('buildQrCode', null, $active)
        ->assertTableActionExists('edit', null, $active)
        ->searchTable('paused-go')
        ->assertCanSeeTableRecords([$paused])
        ->assertCanNotSeeTableRecords([$active])
        ->searchTable('')
        ->sortTable('clicks_count', 'desc')
        ->assertCanSeeTableRecords([$paused, $active, $archived], inOrder: true)
        ->filterTable('status', LinkStatus::Paused->value)
        ->assertCanSeeTableRecords([$paused])
        ->assertCanNotSeeTableRecords([$active])
        ->resetTableFilters()
        ->filterTable('campaign', (string) $campaign->id)
        ->assertCanSeeTableRecords([$active])
        ->assertCanNotSeeTableRecords([$paused]);

    expect($list)->not->toBeNull();
});

it('validates form schema structure, defaults, and creates links with utms, pixels, limits, and hashed password', function (): void {
    $campaign = LinkCampaign::factory()->create(['name' => 'Q4 Launch']);
    $pixel = LinkPixel::factory()->create(['name' => 'Meta Main']);

    config()->set('filament-links.slug_length', 8);

    $component = livewire(CreateLink::class)
        ->assertSuccessful()
        ->assertSchemaComponentExists('destination_url', 'form', fn (TextInput $field): bool => $field->getLabel() === 'Destination URL'
            && $field->isRequired()
            && $field->getMaxLength() === 2048
            && $field->getColumnSpan('default') === 'full')
        ->assertSchemaComponentExists('slug', 'form', fn (TextInput $field): bool => $field->getLabel() === 'Short Slug'
            && $field->isRequired()
            && $field->getMaxLength() === 64)
        ->assertSchemaComponentExists('title', 'form', fn (TextInput $field): bool => $field->getMaxLength() === 255
            && ! $field->isRequired())
        ->assertSchemaComponentExists('campaign_id', 'form', fn (Select $field): bool => $field->getLabel() === 'Campaign'
            && $field->isSearchable()
            && $field->isPreloaded()
            && ! $field->isRequired())
        ->assertSchemaComponentExists('status', 'form', fn (Select $field): bool => $field->isRequired()
            && $field->getDefaultState() === LinkStatus::Active->value
            && count($field->getOptions()) === count(LinkStatus::cases()))
        ->assertSchemaComponentExists('redirect_type', 'form', fn (Select $field): bool => $field->getLabel() === 'Redirect Type'
            && $field->isRequired()
            && $field->getDefaultState() === RedirectType::Found302->value
            && count($field->getOptions()) === count(RedirectType::cases()))
        ->assertSchemaComponentExists('pixels', 'form', fn (Select $field): bool => $field->getLabel() === 'Retargeting Pixels'
            && $field->isMultiple()
            && $field->isSearchable()
            && $field->isPreloaded())
        ->assertSchemaComponentExists('utm_params.utm_source', 'form', fn (TextInput $field): bool => $field->getLabel() === 'UTM Source'
            && $field->getMaxLength() === 100)
        ->assertSchemaComponentExists('utm_params.utm_medium', 'form', fn (TextInput $field): bool => $field->getLabel() === 'UTM Medium'
            && $field->getMaxLength() === 100)
        ->assertSchemaComponentExists('utm_params.utm_campaign', 'form', fn (TextInput $field): bool => $field->getLabel() === 'UTM Campaign'
            && $field->getMaxLength() === 100)
        ->assertSchemaComponentExists('utm_params.utm_content', 'form', fn (TextInput $field): bool => $field->getLabel() === 'UTM Content'
            && $field->getMaxLength() === 100)
        ->assertSchemaComponentExists('utm_params.utm_term', 'form', fn (TextInput $field): bool => $field->getLabel() === 'UTM Term'
            && $field->getMaxLength() === 100)
        ->assertSchemaComponentExists('expires_at', 'form', fn (DateTimePicker $field): bool => $field->getLabel() === 'Expires At')
        ->assertSchemaComponentExists('max_clicks', 'form', fn (TextInput $field): bool => $field->getLabel() === 'Max Clicks'
            && $field->isNumeric()
            && $field->getMinValue() === 1)
        ->assertSchemaComponentExists('password_hash', 'form', fn (TextInput $field): bool => $field->getLabel() === 'Password Protection'
            && $field->isPassword()
            && $field->isPasswordRevealable())
        ->assertSee('Leave blank to keep the existing password.');

    $sections = array_values(array_filter(
        $component->instance()->form->getComponents(withHidden: true),
        static fn (object $item): bool => $item instanceof Section,
    ));
    expect($sections)->toHaveCount(3)
        ->and($sections[0]->getHeading())->toBe('Short Link Details')
        ->and($sections[0]->getColumns('lg'))->toBe(2)
        ->and($sections[1]->getHeading())->toBe('UTM Builder')
        ->and($sections[1]->isCollapsed())->toBeTrue()
        ->and($sections[1]->getColumns('lg'))->toBe(2)
        ->and($sections[2]->getHeading())->toBe('Access & Expiry Limits')
        ->and($sections[2]->isCollapsed())->toBeTrue()
        ->and($sections[2]->getColumns('lg'))->toBe(3);

    $defaultSlug = $component->get('data.slug');
    expect($defaultSlug)->toBeString()->and(strlen($defaultSlug))->toBe(8);

    $component->callAction(TestAction::make('regenerateSlug')->schemaComponent('slug'));
    $regeneratedSlug = $component->get('data.slug');
    expect($regeneratedSlug)->toBeString()->and(strlen($regeneratedSlug))->toBe(8)->and($regeneratedSlug)->not->toBe($defaultSlug);

    // Fallback slug length when config is invalid
    config()->set('filament-links.slug_length', 0);
    $fallbackComponent = livewire(CreateLink::class);
    expect(strlen((string) $fallbackComponent->get('data.slug')))->toBe(6);

    // Validation errors for invalid URL, non-alpha-dash slug, and max_clicks < 1
    $component->fillForm([
        'destination_url' => 'not-a-valid-url',
        'slug' => 'bad slug!',
        'max_clicks' => 0,
    ])
        ->call('create')
        ->assertHasFormErrors([
            'destination_url' => 'url',
            'slug' => 'alpha_dash',
            'max_clicks' => 'min',
        ]);

    $component->fillForm([
        'destination_url' => 'https://linkx.tr/pricing',
        'slug' => 'pricing-q4',
        'title' => 'Q4 Pricing',
        'campaign_id' => $campaign->id,
        'status' => LinkStatus::Active->value,
        'redirect_type' => RedirectType::Permanent301->value,
        'pixels' => [$pixel->id],
        'utm_params' => [
            'utm_source' => 'newsletter',
            'utm_medium' => 'email',
            'utm_campaign' => 'q4-launch',
            'utm_content' => 'hero-cta',
            'utm_term' => 'pricing',
        ],
        'max_clicks' => 500,
        'password_hash' => 'secret-pass',
    ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var Link $created */
    $created = Link::query()->where('slug', 'pricing-q4')->firstOrFail();

    expect($created->destination_url)->toBe('https://linkx.tr/pricing')
        ->and($created->title)->toBe('Q4 Pricing')
        ->and($created->campaign_id)->toBe($campaign->id)
        ->and($created->status)->toBe(LinkStatus::Active)
        ->and($created->redirect_type)->toBe(RedirectType::Permanent301)
        ->and($created->max_clicks)->toBe(500)
        ->and($created->utm_params)->toBe([
            'utm_source' => 'newsletter',
            'utm_medium' => 'email',
            'utm_campaign' => 'q4-launch',
            'utm_content' => 'hero-cta',
            'utm_term' => 'pricing',
        ])
        ->and($created->pixels->pluck('id')->all())->toBe([$pixel->id])
        ->and(Hash::check('secret-pass', (string) $created->password_hash))->toBeTrue();
});

it('edits a link without overwriting password when blank, updates password when provided, and deletes from header', function (): void {
    $link = Link::factory()->create([
        'slug' => 'keep-pass',
        'destination_url' => 'https://example.com/old',
        'password_hash' => Hash::make('original-secret'),
    ]);

    livewire(EditLink::class, ['record' => $link->getRouteKey()])
        ->assertSuccessful()
        ->assertActionExists('delete')
        ->assertFormSet([
            'slug' => 'keep-pass',
            'password_hash' => null,
        ])
        ->fillForm([
            'destination_url' => 'https://example.com/updated',
            'password_hash' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $link->refresh();
    expect($link->destination_url)->toBe('https://example.com/updated')
        ->and(Hash::check('original-secret', (string) $link->password_hash))->toBeTrue();

    livewire(EditLink::class, ['record' => $link->getRouteKey()])
        ->fillForm([
            'password_hash' => 'new-secret',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $link->refresh();
    expect(Hash::check('new-secret', (string) $link->password_hash))->toBeTrue();

    livewire(EditLink::class, ['record' => $link->getRouteKey()])
        ->callAction('delete');

    expect(Link::query()->find($link->id))->toBeNull();
});

it('supports copy, pause/activate toggle, delete, and bulk delete actions on ListLinks', function (): void {
    $link = Link::factory()->create([
        'slug' => 'toggle-me',
        'status' => LinkStatus::Active,
    ]);
    $second = Link::factory()->create([
        'slug' => 'bulk-me',
        'status' => LinkStatus::Active,
    ]);

    $list = livewire(ListLinks::class)
        ->assertTableActionHasLabel('copyShortLink', 'Copy', $link)
        ->assertTableActionHasIcon('copyShortLink', 'heroicon-o-clipboard-document', $link)
        ->assertTableActionHasColor('copyShortLink', 'gray', $link)
        ->assertTableActionHasLabel('toggleStatus', 'Pause', $link)
        ->assertTableActionHasIcon('toggleStatus', 'heroicon-o-pause-circle', $link)
        ->assertTableActionHasColor('toggleStatus', 'warning', $link);

    $copyAction = $list->instance()->getTable()->getAction('copyShortLink');
    $copyAction?->record($link);
    expect($copyAction?->getExtraAttributes()['x-on:click'] ?? '')
        ->toBe('window.navigator.clipboard?.writeText('.Js::from(Links::shortUrl('toggle-me')).')');

    $list->callAction(TestAction::make('copyShortLink')->table($link));
    Notification::assertNotified('Short link copied!');

    $list->callAction(TestAction::make('toggleStatus')->table($link));
    expect($link->refresh()->status)->toBe(LinkStatus::Paused);
    Notification::assertNotified('Link Paused');

    $list->assertTableActionHasLabel('toggleStatus', 'Activate', $link)
        ->assertTableActionHasIcon('toggleStatus', 'heroicon-o-play-circle', $link)
        ->assertTableActionHasColor('toggleStatus', 'success', $link);

    $list->callAction(TestAction::make('toggleStatus')->table($link));
    expect($link->refresh()->status)->toBe(LinkStatus::Active);
    Notification::assertNotified('Link Active');

    $list->callAction(TestAction::make('delete')->table($link));
    expect(Link::query()->find($link->id))->toBeNull();

    $list->callTableBulkAction('delete', [$second->id]);
    expect(Link::query()->find($second->id))->toBeNull();
});

it('resolves navigation group and tenant scoping from plugin configuration', function (): void {
    config()->set('filament-links.navigation.group', 'Growth');
    expect(LinkResource::getNavigationGroup())->toBe('Growth')
        ->and(LinkResource::isScopedToTenant())->toBeTrue();

    config()->set('filament-links.navigation.group', '');
    expect(LinkResource::getNavigationGroup())->toBe('Links');

    $barePanel = Panel::make()->id('bare-nav')->path('bare-nav');
    Filament::registerPanel($barePanel);
    Filament::setCurrentPanel($barePanel);
    expect(LinkResource::getNavigationGroup())->toBe('Links');

    $customPanel = Panel::make()
        ->id('custom-nav')
        ->path('custom-nav')
        ->plugin(
            FilamentLinksPlugin::make()
                ->navigationGroup('Custom Links')
                ->tenantAware(false),
        );

    Filament::registerPanel($customPanel);
    Filament::setCurrentPanel($customPanel);

    expect(LinkResource::getNavigationGroup())->toBe('Custom Links')
        ->and(LinkResource::isScopedToTenant())->toBeFalse();

    $tenant = Tenant::query()->create(['name' => 'Tenant X', 'slug' => 'tenant-x']);
    $tenantedPanel = Panel::make()
        ->id('tenanted-res')
        ->path('tenanted-res')
        ->tenant(Tenant::class)
        ->plugin(FilamentLinksPlugin::make()->tenantAware(true));

    Filament::registerPanel($tenantedPanel);
    Filament::setCurrentPanel($tenantedPanel);
    Filament::setTenant($tenant);

    Link::factory()->create(['slug' => 'mine', 'tenant_id' => (string) $tenant->id]);
    Link::factory()->create(['slug' => 'theirs', 'tenant_id' => '999']);

    $scopedSlugs = LinkResource::scopeEloquentQueryToTenant(Link::query(), $tenant)->pluck('slug')->all();
    expect($scopedSlugs)->toBe(['mine']);

    LinkResource::observeTenancyModelCreation($tenantedPanel);
    $created = Link::query()->create([
        'slug' => 'res-observed',
        'destination_url' => 'https://example.com',
    ]);
    expect($created->tenant_id)->toBe((string) $tenant->id);
});

it('respects lazy qrCode, campaigns, pixels, and excludeBioPageLinks toggles across resource, form, table, and edit page', function (): void {
    $qrEnabled = false;
    $campaignsEnabled = false;
    $pixelsEnabled = false;
    $excludeBioPageLinks = true;

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $plugin = FilamentLinksPlugin::get();
    $plugin
        ->qrCode(static function () use (&$qrEnabled): bool {
            return $qrEnabled;
        })
        ->campaigns(static function () use (&$campaignsEnabled): bool {
            return $campaignsEnabled;
        })
        ->pixels(static function () use (&$pixelsEnabled): bool {
            return $pixelsEnabled;
        })
        ->excludeBioPageLinks(static function () use (&$excludeBioPageLinks): bool {
            return $excludeBioPageLinks;
        });

    try {
        $normal = Link::factory()->create(['slug' => 'normal-link']);
        $bioPage = Link::factory()->create(['slug' => 'bp-creator-link']);

        expect(LinkResource::getEloquentQuery()->pluck('slug')->all())->toBe(['normal-link']);

        $hiddenTable = livewire(ListLinks::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$normal])
            ->assertCanNotSeeTableRecords([$bioPage])
            ->assertTableColumnHidden('qr')
            ->assertTableColumnHidden('campaign.name')
            ->assertActionHidden(TestAction::make('buildQrCode')->table($normal));

        expect($hiddenTable->instance()->getTable()->getFilter('campaign'))->toBeNull();

        livewire(CreateLink::class)
            ->assertFormFieldHidden('campaign_id')
            ->assertFormFieldHidden('pixels');

        livewire(EditLink::class, ['record' => $normal->getRouteKey()])
            ->assertFormFieldHidden('campaign_id')
            ->assertFormFieldHidden('pixels')
            ->assertActionHidden('buildQrCode');

        $qrEnabled = true;
        $campaignsEnabled = true;
        $pixelsEnabled = true;
        $excludeBioPageLinks = false;

        expect(LinkResource::getEloquentQuery()->pluck('slug')->all())
            ->toEqualCanonicalizing(['normal-link', 'bp-creator-link']);

        $visibleTable = livewire(ListLinks::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$normal, $bioPage])
            ->assertTableColumnVisible('qr')
            ->assertTableColumnVisible('campaign.name')
            ->assertActionVisible(TestAction::make('buildQrCode')->table($normal));

        expect($visibleTable->instance()->getTable()->getFilter('campaign'))->not->toBeNull();

        livewire(EditLink::class, ['record' => $normal->getRouteKey()])
            ->assertFormFieldVisible('campaign_id')
            ->assertFormFieldVisible('pixels')
            ->assertActionVisible('buildQrCode');
    } finally {
        $plugin->qrCode()->campaigns()->pixels()->excludeBioPageLinks();
    }
});
