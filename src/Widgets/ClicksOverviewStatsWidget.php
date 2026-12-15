<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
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

        $totalClicks = LinkClick::applyTenantFilter(LinkClick::query(), $tenantId)->count();
        $uniqueVisitors = LinkClick::applyTenantFilter(LinkClick::query(), $tenantId)
            ->distinct('ip_hash')
            ->count('ip_hash');
        $qrScans = LinkClick::applyTenantFilter(LinkClick::query(), $tenantId)
            ->where('is_qr_scan', true)
            ->count();
        $directClicks = $totalClicks - $qrScans;
        $activeLinks = Link::applyTenantFilter(Link::query(), $tenantId)
            ->where('status', LinkStatus::Active->value)
            ->where(static function (Builder $query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->count();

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
}
