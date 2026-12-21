<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Linkxtr\FilamentLinks\Actions\BuildQrCodeAction;
use Linkxtr\FilamentLinks\Config\PluginConfig;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use Linkxtr\Links\Facades\Links;
use Linkxtr\Links\Models\Link;

final class LinkPerformanceTableWidget extends TableWidget
{
    public function getColumnSpan(): string
    {
        return 'full';
    }

    public function table(Table $table): Table
    {
        $limit = $this->resolveTopLinksLimit();

        $query = Link::applyTenantFilter(Link::query(), PanelTenantResolver::resolveTenantId())
            ->with('campaign')
            ->withCount([
                'clicks as qr_scans_count' => static fn (Builder $query): Builder => $query->where('is_qr_scan', true),
            ]);

        if (FilamentLinksPlugin::find()?->isExcludeBioPageLinksEnabled() ?? false) {
            $query->where('slug', 'not like', 'bp-%');
        }

        $query->orderByDesc('clicks_count');
        $query->limit($limit);

        return $table
            ->heading('Top Performing Links')
            ->query($query)
            ->columns([
                TextColumn::make('slug')
                    ->label('Short Link')
                    ->state(static fn (Link $record): string => Links::shortUrl($record->slug))
                    ->copyable(),
                TextColumn::make('campaign.name')
                    ->label('Campaign')
                    ->badge()
                    ->placeholder('Direct')
                    ->visible(static fn (): bool => FilamentLinksPlugin::find()?->isCampaignsEnabled() ?? true),
                TextColumn::make('clicks_count')
                    ->label('Total Clicks')
                    ->numeric(),
                TextColumn::make('qr_scans_count')
                    ->label('QR Scans')
                    ->numeric(),
            ])
            ->recordActions([
                BuildQrCodeAction::make()
                    ->visible(static fn (): bool => FilamentLinksPlugin::find()?->isQrCodeEnabled() ?? true),
            ])
            ->paginated(false);
    }

    private function resolveTopLinksLimit(): int
    {
        return PluginConfig::positiveInt('filament-links.analytics.top_links_limit', 10);
    }
}
