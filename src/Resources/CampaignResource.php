<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources;

use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Resources\CampaignResource\Pages\CreateCampaign;
use Linkxtr\FilamentLinks\Resources\CampaignResource\Pages\EditCampaign;
use Linkxtr\FilamentLinks\Resources\CampaignResource\Pages\ListCampaigns;
use Linkxtr\FilamentLinks\Resources\Concerns\ScopesToPluginTenant;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use Linkxtr\Links\Models\LinkCampaign;

/**
 * @extends resource<LinkCampaign>
 */
final class CampaignResource extends Resource
{
    use ScopesToPluginTenant;

    protected static ?string $model = LinkCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Campaigns';

    public static function getNavigationSort(): int
    {
        return 20;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return parent::shouldRegisterNavigation()
            && (FilamentLinksPlugin::find()?->isCampaignsEnabled() ?? true);
    }

    public static function canAccess(): bool
    {
        return parent::canAccess()
            && (FilamentLinksPlugin::find()?->isCampaignsEnabled() ?? true);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Campaign Details')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(150),
                    TextInput::make('slug')
                        ->required()
                        ->maxLength(100)
                        ->alphaDash()
                        ->unique(
                            LinkCampaign::class,
                            'slug',
                            ignoreRecord: true,
                            modifyRuleUsing: static function (Unique $rule): Unique {
                                $column = PanelTenantResolver::configuredTenancyColumn();
                                $tenantId = PanelTenantResolver::resolveTenantId();

                                return $tenantId !== null
                                    ? $rule->where($column, $tenantId)
                                    : $rule->whereNull($column);
                            },
                        ),
                    Textarea::make('description')
                        ->rows(2)
                        ->columnSpanFull(),
                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                ]),
            Section::make('Default UTM & Schedule')
                ->columns(3)
                ->schema([
                    TextInput::make('utm_source')
                        ->label('Default UTM Source')
                        ->maxLength(100),
                    TextInput::make('utm_medium')
                        ->label('Default UTM Medium')
                        ->maxLength(100),
                    TextInput::make('utm_campaign')
                        ->label('Default UTM Campaign')
                        ->maxLength(100),
                    DateTimePicker::make('starts_at')
                        ->label('Starts At'),
                    DateTimePicker::make('ends_at')
                        ->label('Ends At'),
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
                TextColumn::make('slug')
                    ->badge()
                    ->searchable(),
                TextColumn::make('utm_source')
                    ->label('Source')
                    ->placeholder('—'),
                TextColumn::make('utm_medium')
                    ->label('Medium')
                    ->placeholder('—'),
                TextColumn::make('utm_campaign')
                    ->label('Campaign UTM')
                    ->placeholder('—'),
                TextColumn::make('links_count')
                    ->label('Links')
                    ->counts('links')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('starts_at')
                    ->label('Starts')
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('ends_at')
                    ->label('Ends')
                    ->dateTime()
                    ->placeholder('—'),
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
            'index' => ListCampaigns::route('/'),
            'create' => CreateCampaign::route('/create'),
            'edit' => EditCampaign::route('/{record}/edit'),
        ];
    }
}
