<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use Linkxtr\Links\DTOs\CountryLinkMatrixRow;
use Linkxtr\Links\Facades\Links;

final class CountryLinkMatrixWidget extends TableWidget
{
    public function getColumnSpan(): string
    {
        return 'full';
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Country × Link Attribution')
            ->records(static function (): array {
                $rows = Links::analytics()->countryByLinkMatrix(
                    tenantId: PanelTenantResolver::resolveTenantId(),
                );

                $excludeBioPageLinks = FilamentLinksPlugin::find()?->isExcludeBioPageLinksEnabled() ?? false;

                $mapped = [];
                foreach ($rows as $row) {
                    /** @var CountryLinkMatrixRow $row */
                    if ($excludeBioPageLinks && str_starts_with($row->slug, 'bp-')) {
                        continue;
                    }

                    $key = "{$row->countryCode}:{$row->linkId}";
                    $mapped[$key] = [
                        'country_code' => $row->countryCode,
                        'slug' => $row->slug,
                        'short_url' => Links::shortUrl($row->slug),
                        'total_clicks' => $row->totalClicks,
                        'unique_visitors' => $row->uniqueVisitors,
                    ];
                }

                return $mapped;
            })
            ->columns([
                TextColumn::make('country_code')
                    ->label('Country')
                    ->badge(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('short_url')
                    ->label('Short URL')
                    ->copyable(),
                TextColumn::make('total_clicks')
                    ->label('Total Clicks')
                    ->numeric(),
                TextColumn::make('unique_visitors')
                    ->label('Unique Visitors')
                    ->numeric(),
            ])
            ->paginated(false);
    }
}
