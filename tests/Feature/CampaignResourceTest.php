<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Resources\CampaignResource;
use Linkxtr\FilamentLinks\Resources\CampaignResource\Pages\CreateCampaign;
use Linkxtr\FilamentLinks\Resources\CampaignResource\Pages\EditCampaign;
use Linkxtr\FilamentLinks\Resources\CampaignResource\Pages\ListCampaigns;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\User;
use Linkxtr\Links\Models\Link;
use Linkxtr\Links\Models\LinkCampaign;

use function Pest\Livewire\livewire;

covers(
    CampaignResource::class,
    ListCampaigns::class,
    CreateCampaign::class,
    EditCampaign::class,
);

beforeEach(function (): void {
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
    $this->actingAs($user);
});

it('exposes expected navigation metadata and resource pages', function (): void {
    expect(CampaignResource::getNavigationIcon())->toBe('heroicon-o-megaphone')
        ->and(CampaignResource::getNavigationLabel())->toBe('Campaigns')
        ->and(CampaignResource::getNavigationSort())->toBe(20)
        ->and(CampaignResource::getPages())->toHaveKeys(['index', 'create', 'edit']);
});

it('lists campaigns with columns, link counts, sorting, search, and bulk delete', function (): void {
    $first = LinkCampaign::factory()->create([
        'name' => 'Alpha Campaign',
        'slug' => 'alpha-campaign',
        'utm_source' => null,
        'utm_medium' => null,
        'utm_campaign' => null,
        'starts_at' => null,
        'ends_at' => null,
    ]);
    $second = LinkCampaign::factory()->create([
        'name' => 'Black Friday',
        'slug' => 'black-friday',
        'utm_source' => 'email',
        'utm_medium' => 'newsletter',
        'utm_campaign' => 'bf-2026',
        'starts_at' => now(),
        'ends_at' => now()->addDays(5),
    ]);
    Link::factory()->count(2)->create(['campaign_id' => $second->id]);

    livewire(ListCampaigns::class)
        ->assertSuccessful()
        ->assertActionExists('create')
        ->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->assertTableColumnExists('name', fn (TextColumn $column): bool => $column->isSearchable() && $column->isSortable(), $second)
        ->assertTableColumnExists('slug', fn (TextColumn $column): bool => $column->isBadge() && $column->isSearchable(), $second)
        ->assertTableColumnExists('utm_source', fn (TextColumn $column): bool => $column->getLabel() === 'Source' && $column->getPlaceholder() === '—', $first)
        ->assertTableColumnExists('utm_medium', fn (TextColumn $column): bool => $column->getLabel() === 'Medium' && $column->getPlaceholder() === '—', $first)
        ->assertTableColumnExists('utm_campaign', fn (TextColumn $column): bool => $column->getLabel() === 'Campaign UTM' && $column->getPlaceholder() === '—', $first)
        ->assertTableColumnExists('links_count', fn (TextColumn $column): bool => $column->getLabel() === 'Links' && $column->isNumeric() && $column->isSortable(), $second)
        ->assertTableColumnExists('is_active', fn (IconColumn $column): bool => $column->getLabel() === 'Active' && $column->isBoolean(), $second)
        ->assertTableColumnExists('starts_at', fn (TextColumn $column): bool => $column->getLabel() === 'Starts' && $column->getPlaceholder() === '—', $first)
        ->assertTableColumnExists('ends_at', fn (TextColumn $column): bool => $column->getLabel() === 'Ends' && $column->getPlaceholder() === '—', $first)
        ->assertTableActionExists('edit', null, $second)
        ->assertTableActionExists('delete', null, $second)
        ->searchTable('Black Friday')
        ->assertCanSeeTableRecords([$second])
        ->assertCanNotSeeTableRecords([$first])
        ->searchTable('')
        ->sortTable('links_count', 'desc')
        ->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->callTableBulkAction('delete', [$first->id]);

    expect(LinkCampaign::query()->find($first->id))->toBeNull();
});

it('validates form schema and creates, edits, and deletes campaigns through Filament resource pages', function (): void {
    $create = livewire(CreateCampaign::class)
        ->assertSuccessful()
        ->assertSchemaComponentExists('name', 'form', fn (TextInput $field): bool => $field->isRequired() && $field->getMaxLength() === 150)
        ->assertSchemaComponentExists('slug', 'form', fn (TextInput $field): bool => $field->isRequired() && $field->getMaxLength() === 100)
        ->assertSchemaComponentExists('description', 'form', fn (Textarea $field): bool => $field->getRows() === 2 && $field->getColumnSpan('default') === 'full')
        ->assertSchemaComponentExists('is_active', 'form', fn (Toggle $field): bool => $field->getLabel() === 'Active' && $field->getDefaultState() === true)
        ->assertSchemaComponentExists('utm_source', 'form', fn (TextInput $field): bool => $field->getLabel() === 'Default UTM Source' && $field->getMaxLength() === 100)
        ->assertSchemaComponentExists('utm_medium', 'form', fn (TextInput $field): bool => $field->getLabel() === 'Default UTM Medium' && $field->getMaxLength() === 100)
        ->assertSchemaComponentExists('utm_campaign', 'form', fn (TextInput $field): bool => $field->getLabel() === 'Default UTM Campaign' && $field->getMaxLength() === 100)
        ->assertSchemaComponentExists('starts_at', 'form', fn (DateTimePicker $field): bool => $field->getLabel() === 'Starts At')
        ->assertSchemaComponentExists('ends_at', 'form', fn (DateTimePicker $field): bool => $field->getLabel() === 'Ends At');

    $sections = array_values(array_filter(
        $create->instance()->form->getComponents(withHidden: true),
        static fn (object $item): bool => $item instanceof Section,
    ));
    expect($sections)->toHaveCount(2)
        ->and($sections[0]->getHeading())->toBe('Campaign Details')
        ->and($sections[0]->getColumns('lg'))->toBe(2)
        ->and($sections[1]->getHeading())->toBe('Default UTM & Schedule')
        ->and($sections[1]->getColumns('lg'))->toBe(3);

    $create->fillForm([
        'name' => 'Ramadan Promo',
        'slug' => 'invalid slug!',
    ])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'alpha_dash']);

    $create->fillForm([
        'name' => 'Ramadan Promo',
        'slug' => 'ramadan-promo',
        'description' => 'Seasonal launch links',
        'is_active' => true,
        'utm_source' => 'instagram',
        'utm_medium' => 'social',
        'utm_campaign' => 'ramadan',
    ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var LinkCampaign $campaign */
    $campaign = LinkCampaign::query()->where('slug', 'ramadan-promo')->firstOrFail();
    expect($campaign->name)->toBe('Ramadan Promo')
        ->and($campaign->utm_source)->toBe('instagram');

    livewire(EditCampaign::class, ['record' => $campaign->getRouteKey()])
        ->assertSuccessful()
        ->assertActionExists('delete')
        ->fillForm([
            'name' => 'Ramadan Promo Updated',
            'is_active' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($campaign->refresh()->name)->toBe('Ramadan Promo Updated')
        ->and($campaign->is_active)->toBeFalse();

    livewire(EditCampaign::class, ['record' => $campaign->getRouteKey()])
        ->callAction('delete');

    expect(LinkCampaign::query()->find($campaign->id))->toBeNull();

    $second = LinkCampaign::factory()->create(['slug' => 'row-del']);
    livewire(ListCampaigns::class)
        ->callAction(TestAction::make('delete')->table($second));
    expect(LinkCampaign::query()->find($second->id))->toBeNull();
});

it('gates navigation and access lazily using campaigns plugin closure', function (): void {
    $enabled = false;

    $panel = Panel::make()
        ->id('lazy-campaigns-gate')
        ->path('lazy-campaigns-gate')
        ->plugin(
            FilamentLinksPlugin::make()
                ->campaigns(static function () use (&$enabled): bool {
                    return $enabled;
                }),
        );

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(CampaignResource::shouldRegisterNavigation())->toBeFalse()
        ->and(CampaignResource::canAccess())->toBeFalse();

    $enabled = true;

    expect(CampaignResource::shouldRegisterNavigation())->toBeTrue()
        ->and(CampaignResource::canAccess())->toBeTrue();
});
