<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources\LinkResource\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Js;
use Linkxtr\FilamentLinks\Actions\BuildQrCodeAction;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Qr\LinkQrUrlBuilder;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use Linkxtr\FilamentQrCode\Tables\Columns\QrCodeColumn;
use Linkxtr\Links\Enums\LinkStatus;
use Linkxtr\Links\Facades\Links;
use Linkxtr\Links\Models\Link;
use Linkxtr\Links\Models\LinkCampaign;

final class LinksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->filters([
                SelectFilter::make('status')
                    ->options(self::statusFilterOptions()),
                SelectFilter::make('campaign')
                    ->relationship(
                        'campaign',
                        'name',
                        modifyQueryUsing: static fn (Builder $query): Builder => LinkCampaign::applyTenantFilter(
                            $query,
                            PanelTenantResolver::resolveTenantId(),
                        ),
                    )
                    ->visible(static fn (): bool => FilamentLinksPlugin::find()?->isCampaignsEnabled() ?? true),
            ])
            ->recordActions(self::recordActions())
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    /**
     * @return list<Column>
     */
    private static function columns(): array
    {
        return [
            QrCodeColumn::make('qr')
                ->label('QR')
                ->payload(static fn (Link $record): string => LinkQrUrlBuilder::buildQrUrl($record->slug))
                ->qrSize(44)
                ->qrMargin(1)
                ->previewable()
                ->downloadable()
                ->downloadFilename(static fn (Link $record): string => pathinfo(
                    LinkQrUrlBuilder::buildFilename($record->slug, 'svg'),
                    PATHINFO_FILENAME,
                ))
                ->visible(static fn (): bool => FilamentLinksPlugin::find()?->isQrCodeEnabled() ?? true),
            TextColumn::make('slug')
                ->label('Short URL')
                ->state(static fn (Link $record): string => Links::shortUrl($record->slug))
                ->copyable()
                ->copyMessage('Short link copied!')
                ->searchable()
                ->sortable(),
            TextColumn::make('destination_url')
                ->label('Destination')
                ->limit(45)
                ->tooltip(static fn (Link $record): string => $record->destination_url)
                ->searchable(),
            TextColumn::make('campaign.name')
                ->label('Campaign')
                ->badge()
                ->placeholder('Direct')
                ->sortable()
                ->visible(static fn (): bool => FilamentLinksPlugin::find()?->isCampaignsEnabled() ?? true),
            TextColumn::make('status')
                ->badge()
                ->formatStateUsing(static fn (LinkStatus $state): string => $state->label())
                ->color(static fn (LinkStatus $state): string => match ($state) {
                    LinkStatus::Active => 'success',
                    LinkStatus::Paused => 'warning',
                    default => 'gray',
                })
                ->sortable(),
            TextColumn::make('clicks_count')
                ->label('Clicks')
                ->numeric()
                ->sortable(),
            TextColumn::make('expires_at')
                ->label('Expires')
                ->dateTime()
                ->placeholder('Never')
                ->sortable(),
            TextColumn::make('max_clicks')
                ->label('Limit')
                ->state(static fn (Link $record): string => $record->max_clicks !== null
                    ? "{$record->clicks_count}/{$record->max_clicks}"
                    : 'Unlimited'),
        ];
    }

    /**
     * @return list<Action>
     */
    private static function recordActions(): array
    {
        return [
            BuildQrCodeAction::make()
                ->visible(static fn (): bool => FilamentLinksPlugin::find()?->isQrCodeEnabled() ?? true),
            Action::make('copyShortLink')
                ->label('Copy')
                ->icon('heroicon-o-clipboard-document')
                ->color('gray')
                ->extraAttributes(static fn (Link $record): array => [
                    'x-on:click' => 'window.navigator.clipboard?.writeText('.Js::from(Links::shortUrl($record->slug)).')',
                ])
                ->action(static function (): void {
                    Notification::make()
                        ->title('Short link copied!')
                        ->success()
                        ->send();
                }),
            Action::make('toggleStatus')
                ->label(static fn (Link $record): string => $record->status === LinkStatus::Active ? 'Pause' : 'Activate')
                ->icon(static fn (Link $record): string => $record->status === LinkStatus::Active
                    ? 'heroicon-o-pause-circle'
                    : 'heroicon-o-play-circle')
                ->color(static fn (Link $record): string => $record->status === LinkStatus::Active ? 'warning' : 'success')
                ->action(static function (Link $record): void {
                    $nextStatus = $record->status === LinkStatus::Active
                        ? LinkStatus::Paused
                        : LinkStatus::Active;

                    Links::update($record, ['status' => $nextStatus->value]);

                    Notification::make()
                        ->title("Link {$nextStatus->label()}")
                        ->success()
                        ->send();
                }),
            EditAction::make(),
            DeleteAction::make(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function statusFilterOptions(): array
    {
        $options = [];
        foreach (LinkStatus::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }
}
