<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Qr;

use Illuminate\Support\Str;
use Linkxtr\FilamentQrCode\Services\QrCodeRenderer;
use Linkxtr\Links\Facades\Links;
use Linkxtr\QrCode\DTOs\Config;
use Linkxtr\QrCode\Support\Environment;

final class LinkQrUrlBuilder
{
    public static function buildQrUrl(string $slug): string
    {
        $shortUrl = Links::shortUrl($slug);
        $rawParam = config('laravel-links.tracking.qr_query_param');
        $rawValue = config('laravel-links.tracking.qr_query_value');

        $param = is_string($rawParam) && $rawParam !== '' ? $rawParam : 'src';
        $value = is_string($rawValue) && $rawValue !== '' ? $rawValue : 'qr';
        $separator = str_contains($shortUrl, '?') ? '&' : '?';

        return $shortUrl.$separator.rawurlencode($param).'='.rawurlencode($value);
    }

    public static function buildFilename(string $slug, string $format): string
    {
        $bounded = Str::of($slug)
            ->replaceMatches('/[^a-zA-Z0-9_-]+/', '-')
            ->trim('-')
            ->substr(0, 50)
            ->toString();

        return 'qr-'.($bounded !== '' ? $bounded : 'link').".{$format}";
    }

    public static function supportsPng(): bool
    {
        return Environment::hasExtension('imagick') || Environment::hasExtension('gd');
    }

    public static function renderSvgPreview(string $qrUrl, int $size = 240, int $margin = 2): string
    {
        return self::renderExport($qrUrl, 'svg', $size, $margin);
    }

    public static function renderExport(string $qrUrl, string $format, int $size = 1024, int $margin = 2): string
    {
        $config = new Config;
        $config->setFormat($format);
        $config->setSize($size);
        $config->setMargin($margin);

        /** @var QrCodeRenderer $renderer */
        $renderer = app(QrCodeRenderer::class);

        return $renderer->renderRaw($qrUrl, $config);
    }
}
