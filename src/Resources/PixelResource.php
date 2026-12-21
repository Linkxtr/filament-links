<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources;

use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Resources\Concerns\ScopesToPluginTenant;
use Linkxtr\FilamentLinks\Resources\PixelResource\Pages\CreatePixel;
use Linkxtr\FilamentLinks\Resources\PixelResource\Pages\EditPixel;
use Linkxtr\FilamentLinks\Resources\PixelResource\Pages\ListPixels;
use Linkxtr\Links\Enums\PixelProvider;
use Linkxtr\Links\Models\LinkPixel;

/**
 * @extends resource<LinkPixel>
 */
final class PixelResource extends Resource
{
    use ScopesToPluginTenant;

    protected static ?string $model = LinkPixel::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-signal';

    protected static ?string $navigationLabel = 'Retargeting Pixels';

    public static function getNavigationSort(): int
    {
        return 30;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return parent::shouldRegisterNavigation()
            && (FilamentLinksPlugin::find()?->isPixelsEnabled() ?? true);
    }

    public static function canAccess(): bool
    {
        return parent::canAccess()
            && (FilamentLinksPlugin::find()?->isPixelsEnabled() ?? true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Retargeting Pixel')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(150),
                    Select::make('provider')
                        ->options(static fn (): array => self::providerOptions())
                        ->default(PixelProvider::Meta->value)
                        ->required(),
                    TextInput::make('pixel_id')
                        ->label('Pixel / Measurement ID')
                        ->required()
                        ->maxLength(120),
                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                    Textarea::make('custom_script')
                        ->label('Custom Script')
                        ->rows(4)
                        ->columnSpanFull()
                        ->visible(static fn (): bool => self::allowsCustomScripts()),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('provider')
                    ->badge()
                    ->formatStateUsing(static fn (PixelProvider $state): string => $state->label()),
                TextColumn::make('pixel_id')
                    ->label('Pixel ID')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('links_count')
                    ->label('Links')
                    ->counts('links')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPixels::route('/'),
            'create' => CreatePixel::route('/create'),
            'edit' => EditPixel::route('/{record}/edit'),
        ];
    }

    /**
     * Build allowed pixel provider dropdown options with XSS custom-script guard.
     *
     * @return array<string, string>
     */
    private static function providerOptions(): array
    {
        $allowCustomScripts = self::allowsCustomScripts();
        $options = [];

        foreach (PixelProvider::cases() as $provider) {
            if ($provider !== PixelProvider::Custom || $allowCustomScripts) {
                $options[$provider->value] = $provider->label();
            }
        }

        return $options;
    }

    /** Check whether custom HTML script pixels are explicitly enabled. */
    private static function allowsCustomScripts(): bool
    {
        return config('laravel-links.pixels.allow_custom_scripts') === true;
    }
}
