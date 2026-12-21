<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources\LinkResource\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Linkxtr\FilamentLinks\Config\PluginConfig;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use Linkxtr\Links\Enums\LinkStatus;
use Linkxtr\Links\Enums\RedirectType;
use Linkxtr\Links\Models\Link;
use Linkxtr\Links\Models\LinkCampaign;
use Linkxtr\Links\Models\LinkPixel;

final class LinkForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            self::coreSection(),
            self::utmSection(),
            self::accessSection(),
        ]);
    }

    private static function coreSection(): Section
    {
        return Section::make('Short Link Details')
            ->columns(2)
            ->schema([
                TextInput::make('destination_url')
                    ->label('Destination URL')
                    ->url()
                    ->required()
                    ->maxLength(2048)
                    ->columnSpanFull(),
                TextInput::make('slug')
                    ->label('Short Slug')
                    ->required()
                    ->maxLength(64)
                    ->alphaDash()
                    ->unique(Link::class, 'slug', ignoreRecord: true)
                    ->default(static fn (): string => Str::random(self::slugLength()))
                    ->suffixAction(
                        Action::make('regenerateSlug')
                            ->icon('heroicon-o-arrow-path')
                            ->tooltip('Generate random slug')
                            ->action(static function (Set $set): void {
                                $set('slug', Str::random(self::slugLength()));
                            }),
                    ),
                TextInput::make('title')
                    ->maxLength(255),
                Select::make('campaign_id')
                    ->label('Campaign')
                    ->relationship(
                        'campaign',
                        'name',
                        modifyQueryUsing: static fn (Builder $query): Builder => LinkCampaign::applyTenantFilter(
                            $query,
                            PanelTenantResolver::resolveTenantId(),
                        ),
                    )
                    ->searchable()
                    ->preload()
                    ->visible(static fn (): bool => FilamentLinksPlugin::find()?->isCampaignsEnabled() ?? true),
                Select::make('status')
                    ->options(self::statusOptions())
                    ->default(LinkStatus::Active->value)
                    ->required(),
                Select::make('redirect_type')
                    ->label('Redirect Type')
                    ->options(self::redirectTypeOptions())
                    ->default(RedirectType::Found302->value)
                    ->required(),
                Select::make('pixels')
                    ->label('Retargeting Pixels')
                    ->relationship(
                        'pixels',
                        'name',
                        modifyQueryUsing: static fn (Builder $query): Builder => LinkPixel::applyTenantFilter(
                            $query,
                            PanelTenantResolver::resolveTenantId(),
                        ),
                    )
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->visible(static fn (): bool => FilamentLinksPlugin::find()?->isPixelsEnabled() ?? true),
            ]);
    }

    private static function utmSection(): Section
    {
        return Section::make('UTM Builder')
            ->collapsed()
            ->columns(2)
            ->schema([
                TextInput::make('utm_params.utm_source')
                    ->label('UTM Source')
                    ->maxLength(100),
                TextInput::make('utm_params.utm_medium')
                    ->label('UTM Medium')
                    ->maxLength(100),
                TextInput::make('utm_params.utm_campaign')
                    ->label('UTM Campaign')
                    ->maxLength(100),
                TextInput::make('utm_params.utm_content')
                    ->label('UTM Content')
                    ->maxLength(100),
                TextInput::make('utm_params.utm_term')
                    ->label('UTM Term')
                    ->maxLength(100),
            ]);
    }

    private static function accessSection(): Section
    {
        return Section::make('Access & Expiry Limits')
            ->collapsed()
            ->columns(3)
            ->schema([
                DateTimePicker::make('expires_at')
                    ->label('Expires At'),
                TextInput::make('max_clicks')
                    ->label('Max Clicks')
                    ->numeric()
                    ->minValue(1),
                TextInput::make('password_hash')
                    ->label('Password Protection')
                    ->password()
                    ->revealable()
                    ->helperText('Leave blank to keep the existing password.')
                    ->formatStateUsing(static fn (): ?string => null)
                    ->dehydrated(static fn (?string $state): bool => filled($state))
                    ->dehydrateStateUsing(static fn (string $state): string => Hash::make($state)),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function statusOptions(): array
    {
        $options = [];
        foreach (LinkStatus::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private static function redirectTypeOptions(): array
    {
        $options = [];
        foreach (RedirectType::cases() as $redirectType) {
            $options[$redirectType->value] = $redirectType->label();
        }

        return $options;
    }

    private static function slugLength(): int
    {
        return PluginConfig::positiveInt('filament-links.slug_length', 6);
    }
}
