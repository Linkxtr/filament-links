<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Linkxtr\FilamentLinks\FilamentLinksPlugin;
use Linkxtr\FilamentLinks\Tenancy\PanelTenantResolver;
use Linkxtr\Links\Enums\LinkStatus;
use Linkxtr\Links\Models\Link;
use Linkxtr\Links\Models\LinkClick;

final class ClicksOverviewStatsWidget extends StatsOverviewWidget
{
    protected ?string $heading = 'Link Analytics Overview';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $tenantId = PanelTenantResolver::resolveTenantId();
        $excludeBioPageLinks = FilamentLinksPlugin::find()?->isExcludeBioPageLinksEnabled() ?? false;

        $totalClicks = $this->clicksQuery($tenantId, $excludeBioPageLinks)->count();
        $uniqueVisitors = $this->clicksQuery($tenantId, $excludeBioPageLinks)
            ->distinct('ip_hash')
            ->count('ip_hash');
        $qrScans = $this->clicksQuery($tenantId, $excludeBioPageLinks)
            ->where('is_qr_scan', true)
            ->count();
        $directClicks = $totalClicks - $qrScans;

        $activeLinksQuery = Link::applyTenantFilter(Link::query(), $tenantId)
            ->where('status', LinkStatus::Active->value)
            ->where(static function (Builder $query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });

        if ($excludeBioPageLinks) {
            $activeLinksQuery->where('slug', 'not like', 'bp-%');
        }

        $activeLinks = $activeLinksQuery->count();

        return [
            Stat::make('Total Clicks', number_format($totalClicks))
                ->description('All tracked link hits')
                ->color('primary'),
            Stat::make('Unique Visitors', number_format($uniqueVisitors))
                ->description('Distinct anonymized IP hashes')
                ->color('info'),
            Stat::make('QR Scans', number_format($qrScans))
                ->description(number_format($directClicks).' direct clicks')
                ->color('success'),
            Stat::make('Active Links', number_format($activeLinks))
                ->description('Live non-expired short links')
                ->color('warning'),
        ];
    }

    /**
     * @return Builder<LinkClick>
     */
    private function clicksQuery(?string $tenantId, bool $excludeBioPageLinks): Builder
    {
        $query = LinkClick::applyTenantFilter(LinkClick::query(), $tenantId);

        if ($excludeBioPageLinks) {
            $query->whereHas('link', static fn (Builder $linkQuery): Builder => $linkQuery->where('slug', 'not like', 'bp-%'));
        }

        return $query;
    }
}
