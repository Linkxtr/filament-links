<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Resources\PixelResource;
use Linkxtr\FilamentLinks\Resources\PixelResource\Pages\CreatePixel;
use Linkxtr\FilamentLinks\Resources\PixelResource\Pages\EditPixel;
use Linkxtr\FilamentLinks\Resources\PixelResource\Pages\ListPixels;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\User;
use Linkxtr\Links\Enums\PixelProvider;
use Linkxtr\Links\Models\Link;
use Linkxtr\Links\Models\LinkPixel;

use function Pest\Livewire\livewire;

covers(
    PixelResource::class,
    ListPixels::class,
    CreatePixel::class,
    EditPixel::class,
);

beforeEach(function (): void {
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
    $this->actingAs($user);
});

it('exposes expected navigation metadata and resource pages', function (): void {
    expect(PixelResource::getNavigationIcon())->toBe('heroicon-o-signal')
        ->and(PixelResource::getNavigationLabel())->toBe('Retargeting Pixels')
        ->and(PixelResource::getNavigationSort())->toBe(30)
        ->and(PixelResource::getPages())->toHaveKeys(['index', 'create', 'edit']);
});

it('lists pixels with provider badges, copyable pixel id, link counts, search, sort, and bulk delete', function (): void {
    $first = LinkPixel::factory()->create([
        'name' => 'Alpha Pixel',
        'provider' => PixelProvider::Ga4,
        'pixel_id' => 'G-ALPHA',
    ]);
    $second = LinkPixel::factory()->create([
        'name' => 'Meta Ads Pixel',
        'provider' => PixelProvider::Meta,
        'pixel_id' => '9988776655',
    ]);
    $link = Link::factory()->create();
    $second->links()->attach($link->id);

    livewire(ListPixels::class)
        ->assertSuccessful()
        ->assertActionExists('create')
        ->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->assertTableColumnExists('name', fn (TextColumn $column): bool => $column->isSearchable() && $column->isSortable(), $second)
        ->assertTableColumnExists('provider', fn (TextColumn $column): bool => $column->isBadge()
            && $column->formatState(PixelProvider::Meta) === 'Meta Pixel', $second)
        ->assertTableColumnExists('pixel_id', fn (TextColumn $column): bool => $column->getLabel() === 'Pixel ID'
            && $column->isCopyable('9988776655')
            && $column->isSearchable(), $second)
        ->assertTableColumnExists('links_count', fn (TextColumn $column): bool => $column->getLabel() === 'Links'
            && $column->isNumeric()
            && $column->isSortable(), $second)
        ->assertTableColumnExists('is_active', fn (IconColumn $column): bool => $column->getLabel() === 'Active'
            && $column->isBoolean(), $second)
        ->assertTableActionExists('edit', null, $second)
        ->assertTableActionExists('delete', null, $second)
        ->searchTable('9988776655')
        ->assertCanSeeTableRecords([$second])
        ->assertCanNotSeeTableRecords([$first])
        ->searchTable('')
        ->sortTable('links_count', 'desc')
        ->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->callTableBulkAction('delete', [$first->id]);

    expect(LinkPixel::query()->find($first->id))->toBeNull();
});

it('validates form schema and gates custom_script visibility via config', function (): void {
    config()->set('laravel-links.pixels.allow_custom_scripts', false);

    $create = livewire(CreatePixel::class)
        ->assertFormFieldHidden('custom_script')
        ->assertSchemaComponentExists('name', 'form', fn (TextInput $field): bool => $field->isRequired() && $field->getMaxLength() === 150)
        ->assertSchemaComponentExists('provider', 'form', fn (Select $field): bool => $field->isRequired()
            && $field->getDefaultState() === PixelProvider::Meta->value
            && count($field->getOptions()) === count(PixelProvider::cases()) - 1
            && ! array_key_exists(PixelProvider::Custom->value, $field->getOptions()))
        ->assertSchemaComponentExists('pixel_id', 'form', fn (TextInput $field): bool => $field->getLabel() === 'Pixel / Measurement ID'
            && $field->isRequired()
            && $field->getMaxLength() === 120)
        ->assertSchemaComponentExists('is_active', 'form', fn (Toggle $field): bool => $field->getLabel() === 'Active' && $field->getDefaultState() === true)
        ->assertSchemaComponentExists('custom_script', 'form', fn (Textarea $field): bool => $field->getLabel() === 'Custom Script'
            && $field->getRows() === 4
            && $field->getColumnSpan('default') === 'full');

    // Non-strict-true config values must also exclude Custom provider
    config()->set('laravel-links.pixels.allow_custom_scripts', 'true');
    livewire(CreatePixel::class)
        ->assertSchemaComponentExists('provider', 'form', fn (Select $field): bool => ! array_key_exists(PixelProvider::Custom->value, $field->getOptions()))
        ->fillForm([
            'name' => 'Blocked Custom Pixel',
            'provider' => PixelProvider::Custom->value,
            'pixel_id' => 'blocked-1',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['provider']);

    config()->set('laravel-links.pixels.allow_custom_scripts', false);

    $sections = array_values(array_filter(
        $create->instance()->form->getComponents(withHidden: true),
        static fn (object $item): bool => $item instanceof Section,
    ));
    expect($sections)->toHaveCount(1)
        ->and($sections[0]->getHeading())->toBe('Retargeting Pixel')
        ->and($sections[0]->getColumns('lg'))->toBe(2);

    $create->fillForm([
        'name' => 'GA4 Tracker',
        'provider' => PixelProvider::Ga4->value,
        'pixel_id' => 'G-12345678',
        'is_active' => true,
    ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var LinkPixel $ga4 */
    $ga4 = LinkPixel::query()->where('pixel_id', 'G-12345678')->firstOrFail();
    expect($ga4->provider)->toBe(PixelProvider::Ga4);

    config()->set('laravel-links.pixels.allow_custom_scripts', true);

    livewire(CreatePixel::class)
        ->assertFormFieldVisible('custom_script')
        ->assertSchemaComponentExists('provider', 'form', fn (Select $field): bool => count($field->getOptions()) === count(PixelProvider::cases())
            && array_key_exists(PixelProvider::Custom->value, $field->getOptions()))
        ->fillForm([
            'name' => 'Custom Webhook Pixel',
            'provider' => PixelProvider::Custom->value,
            'pixel_id' => 'custom-1',
            'is_active' => true,
            'custom_script' => '<script>window.tracked = true;</script>',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var LinkPixel $custom */
    $custom = LinkPixel::query()->where('pixel_id', 'custom-1')->firstOrFail();
    expect($custom->custom_script)->toBe('<script>window.tracked = true;</script>');
});

it('edits and deletes pixels through Filament resource pages', function (): void {
    $pixel = LinkPixel::factory()->tiktok('TT-999')->create(['name' => 'TikTok Pixel']);

    livewire(EditPixel::class, ['record' => $pixel->getRouteKey()])
        ->assertSuccessful()
        ->assertActionExists('delete')
        ->fillForm([
            'name' => 'TikTok Pixel Updated',
            'is_active' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($pixel->refresh()->name)->toBe('TikTok Pixel Updated')
        ->and($pixel->is_active)->toBeFalse();

    livewire(EditPixel::class, ['record' => $pixel->getRouteKey()])
        ->callAction('delete');

    expect(LinkPixel::query()->find($pixel->id))->toBeNull();

    $second = LinkPixel::factory()->create();
    livewire(ListPixels::class)
        ->callAction(TestAction::make('delete')->table($second));
    expect(LinkPixel::query()->find($second->id))->toBeNull();
});

it('gates navigation and access lazily using pixels plugin closure', function (): void {
    $enabled = false;

    $panel = Panel::make()
        ->id('lazy-pixels-gate')
        ->path('lazy-pixels-gate')
        ->plugin(
            FilamentLinksPlugin::make()
                ->pixels(static function () use (&$enabled): bool {
                    return $enabled;
                }),
        );

    Filament::registerPanel($panel);
    Filament::setCurrentPanel($panel);

    expect(PixelResource::shouldRegisterNavigation())->toBeFalse()
        ->and(PixelResource::canAccess())->toBeFalse();

    $enabled = true;

    expect(PixelResource::shouldRegisterNavigation())->toBeTrue()
        ->and(PixelResource::canAccess())->toBeTrue();
});
