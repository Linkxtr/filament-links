<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Linkxtr\FilamentLinks\Contracts\DeviceDetectorInterface;
use Linkxtr\FilamentLinks\Contracts\GeoDetectorInterface;
use Linkxtr\FilamentLinks\Models\Link;
use Linkxtr\FilamentLinks\Models\LinkClick;

final class ProcessLinkClickJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param array{
     *     link_id: int,
     *     ip_hash: string,
     *     user_agent: ?string,
     *     headers: array<string, mixed>,
     *     referrer: ?string,
     *     clicked_at: string
     * } $payload
     */
    public function __construct(
        public array $payload
    ) {}

    public function handle(
        GeoDetectorInterface $geoDetector,
        DeviceDetectorInterface $deviceDetector
    ): void {
        $geo = $geoDetector->detect($this->payload['headers']);
        $device = $deviceDetector->detect($this->payload['user_agent'] ?? '');

        $referrerDomain = null;
        if (! empty($this->payload['referrer'])) {
            $parsed = parse_url($this->payload['referrer'], PHP_URL_HOST);
            $referrerDomain = is_string($parsed) ? strtolower($parsed) : null;
        }

        DB::transaction(function () use ($geo, $device, $referrerDomain): void {
            LinkClick::query()->create([
                'link_id' => $this->payload['link_id'],
                'ip_hash' => $this->payload['ip_hash'],
                'country_code' => $geo->countryCode,
                'city' => $geo->city,
                'device_type' => $device->deviceType->value,
                'os' => $device->os,
                'browser' => $device->browser,
                'referrer_domain' => $referrerDomain,
                'referrer_url' => $this->payload['referrer'],
                'is_robot' => $device->isRobot,
                'created_at' => $this->payload['clicked_at'],
            ]);

            Link::query()
                ->where('id', $this->payload['link_id'])
                ->increment('clicks_count');
        });
    }
}
