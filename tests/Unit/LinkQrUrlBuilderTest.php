<?php

declare(strict_types=1);

use Linkxtr\FilamentLinks\Qr\LinkQrUrlBuilder;
use Linkxtr\Links\Facades\Links;
use Linkxtr\QrCode\Support\Environment;

covers(LinkQrUrlBuilder::class);

it('builds qr tracking url using configured query parameter and value', function (): void {
    config()->set('laravel-links.prefix', 'l');
    config()->set('laravel-links.domain', null);
    config()->set('laravel-links.tracking.qr_query_param', 'src');
    config()->set('laravel-links.tracking.qr_query_value', 'qr');

    expect(LinkQrUrlBuilder::buildQrUrl('promo'))
        ->toBe(Links::shortUrl('promo').'?src=qr');

    config()->set('laravel-links.tracking.qr_query_param', 'via');
    config()->set('laravel-links.tracking.qr_query_value', 'flyer');

    expect(LinkQrUrlBuilder::buildQrUrl('promo'))
        ->toBe(Links::shortUrl('promo').'?via=flyer');

    config()->set('laravel-links.tracking.qr_query_param', '');
    config()->set('laravel-links.tracking.qr_query_value', '');

    expect(LinkQrUrlBuilder::buildQrUrl('promo'))
        ->toBe(Links::shortUrl('promo').'?src=qr');
});

it('builds qr url using ampersand when short url already contains query string', function (): void {
    config()->set('laravel-links.prefix', 'l');
    config()->set('laravel-links.domain', 'go.example.com?ref=1');

    expect(LinkQrUrlBuilder::buildQrUrl('promo'))
        ->toBe('https://go.example.com?ref=1/l/promo&src=qr');
});

it('builds sanitized length-capped descriptive filenames with fallback', function (): void {
    expect(LinkQrUrlBuilder::buildFilename('summer-sale', 'png'))->toBe('qr-summer-sale.png')
        ->and(LinkQrUrlBuilder::buildFilename('summer sale!@#2026', 'svg'))->toBe('qr-summer-sale-2026.svg')
        ->and(LinkQrUrlBuilder::buildFilename('---!!!---', 'svg'))->toBe('qr-link.svg')
        ->and(LinkQrUrlBuilder::buildFilename(str_repeat('a', 80), 'png'))->toBe('qr-'.str_repeat('a', 50).'.png');
});

it('detects png raster support via imagick or gd extensions', function (): void {
    Environment::disableExtension('imagick');
    Environment::disableExtension('gd');
    expect(LinkQrUrlBuilder::supportsPng())->toBeFalse();

    Environment::enableExtension('gd');
    expect(LinkQrUrlBuilder::supportsPng())->toBeTrue();

    Environment::disableExtension('gd');
    Environment::enableExtension('imagick');
    expect(LinkQrUrlBuilder::supportsPng())->toBeTrue();
});

it('renders svg preview and png or svg export payloads with default and custom dimensions', function (): void {
    $defaultSvg = LinkQrUrlBuilder::renderSvgPreview('https://linkx.tr/l/promo?src=qr');
    $margin1Svg = LinkQrUrlBuilder::renderSvgPreview('https://linkx.tr/l/promo?src=qr', 240, 1);
    $margin3Svg = LinkQrUrlBuilder::renderSvgPreview('https://linkx.tr/l/promo?src=qr', 240, 3);

    expect($defaultSvg)->toContain('<svg')
        ->and($defaultSvg)->toContain('width="240"')
        ->and($defaultSvg)->not->toBe($margin1Svg)
        ->and($defaultSvg)->not->toBe($margin3Svg);

    $defaultExportSvg = LinkQrUrlBuilder::renderExport('https://linkx.tr/l/promo?src=qr', 'svg');
    $margin1ExportSvg = LinkQrUrlBuilder::renderExport('https://linkx.tr/l/promo?src=qr', 'svg', 1024, 1);
    $margin3ExportSvg = LinkQrUrlBuilder::renderExport('https://linkx.tr/l/promo?src=qr', 'svg', 1024, 3);

    expect($defaultExportSvg)->toContain('<svg')
        ->and($defaultExportSvg)->toContain('width="1024"')
        ->and($defaultExportSvg)->not->toBe($margin1ExportSvg)
        ->and($defaultExportSvg)->not->toBe($margin3ExportSvg);

    $png = LinkQrUrlBuilder::renderExport('https://linkx.tr/l/promo?src=qr', 'png', 256, 2);
    $imageInfo = getimagesizefromstring($png);

    expect($png)->toStartWith("\x89PNG")
        ->and($imageInfo)->toBeArray()
        ->and($imageInfo[0])->toBe(256);
});
