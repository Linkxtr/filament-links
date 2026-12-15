<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Linkxtr\FilamentLinks\Actions\BuildQrCodeAction;
use Linkxtr\FilamentLinks\Qr\LinkQrUrlBuilder;
use Linkxtr\FilamentLinks\Resources\LinkResource\Pages\ListLinks;
use Linkxtr\FilamentLinks\Tests\Fixtures\Models\User;
use Linkxtr\Links\Models\Link;
use Linkxtr\QrCode\Support\Environment;
use Symfony\Component\HttpFoundation\StreamedResponse;

use function Pest\Livewire\livewire;

covers(BuildQrCodeAction::class);

it('configures build qr code action modal with live svg preview, format selector, and configured dimensions', function (): void {
    $link = Link::factory()->create(['slug' => 'launch-qr']);
    $action = BuildQrCodeAction::make()->record($link);

    expect(BuildQrCodeAction::getDefaultName())->toBe('buildQrCode')
        ->and($action->getView())->toBe('filament::components.button.index')
        ->and($action->getLabel())->toBe('QR Code')
        ->and($action->getIcon())->toBe('heroicon-o-qr-code')
        ->and($action->getColor())->toBe('gray')
        ->and($action->getModalHeading())->toBe('QR Code: launch-qr')
        ->and($action->getModalDescription())->toContain('/l/launch-qr?src=qr')
        ->and($action->getModalWidth())->toBe('md')
        ->and($action->getModalSubmitActionLabel())->toBe('Download QR Code');

    $schemaComponents = $action->getSchema(Schema::make())?->getComponents() ?? [];
    /** @var Select $formatField */
    $formatField = $schemaComponents[0];

    expect($formatField)->toBeInstanceOf(Select::class)
        ->and($formatField->getName())->toBe('format')
        ->and($formatField->getLabel())->toBe('Export Format')
        ->and($formatField->getOptions())->toBe([
            'svg' => 'SVG (Vector — Print & Signboards)',
            'png' => 'PNG (1024px — Web & Social)',
        ])
        ->and($formatField->getDefaultState())->toBe('svg')
        ->and($formatField->isRequired())->toBeTrue();

    config()->set('filament-links.qr.preview_size', 180);
    config()->set('filament-links.qr.margin', 4);

    /** @var View $customView */
    $customView = $action->getModalContent();
    $customHtml = $customView->render();

    expect($customHtml)->toContain('<svg')
        ->and($customHtml)->toContain('width="180"')
        ->and($customHtml)->toContain('/l/launch-qr?src=qr');

    config()->set('filament-links.qr.preview_size', 'invalid');
    config()->set('filament-links.qr.margin', 'invalid');

    /** @var View $fallbackView */
    $fallbackView = $action->getModalContent();
    $fallbackHtml = $fallbackView->render();

    $expectedDefaultSvg = LinkQrUrlBuilder::renderSvgPreview(LinkQrUrlBuilder::buildQrUrl('launch-qr'), 240, 2);
    expect($fallbackHtml)->toContain('width="240"')
        ->and($fallbackHtml)->toContain($expectedDefaultSvg);
});

it('streams svg and 1024px png downloads with configured dimensions and fallback sizes', function (): void {
    $link = Link::factory()->create(['slug' => 'summer-2026']);

    config()->set('filament-links.qr.preview_size', 300);
    config()->set('filament-links.qr.download_size', 512);
    config()->set('filament-links.qr.margin', 3);

    /** @var StreamedResponse $svgResponse */
    $svgResponse = BuildQrCodeAction::make()
        ->record($link)
        ->call(['data' => ['format' => 'svg']]);

    expect($svgResponse)->toBeInstanceOf(StreamedResponse::class)
        ->and($svgResponse->headers->get('content-type'))->toBe('image/svg+xml')
        ->and($svgResponse->headers->get('content-disposition'))->toContain('qr-summer-2026.svg');

    ob_start();
    $svgResponse->sendContent();
    $svgBody = (string) ob_get_clean();
    expect($svgBody)->toContain('<svg')->and($svgBody)->toContain('width="300"');

    /** @var StreamedResponse $pngResponse */
    $pngResponse = BuildQrCodeAction::make()
        ->record($link)
        ->call(['data' => ['format' => 'png']]);

    expect($pngResponse)->toBeInstanceOf(StreamedResponse::class)
        ->and($pngResponse->headers->get('content-type'))->toBe('image/png')
        ->and($pngResponse->headers->get('content-disposition'))->toContain('qr-summer-2026.png');

    ob_start();
    $pngResponse->sendContent();
    $pngBody = (string) ob_get_clean();
    $customPngInfo = getimagesizefromstring($pngBody);
    expect($pngBody)->toStartWith("\x89PNG")
        ->and($customPngInfo)->toBeArray()
        ->and($customPngInfo[0])->toBe(512);

    // Fallback defaults when preview_size / download_size / margin config is non-numeric
    config()->set('filament-links.qr.preview_size', 'bad');
    config()->set('filament-links.qr.download_size', 'bad');
    config()->set('filament-links.qr.margin', 'bad');

    /** @var StreamedResponse $defaultSvgFallback */
    $defaultSvgFallback = BuildQrCodeAction::make()
        ->record($link)
        ->call(['data' => ['format' => 'svg']]);

    ob_start();
    $defaultSvgFallback->sendContent();
    $defaultSvgFallbackBody = (string) ob_get_clean();
    expect($defaultSvgFallbackBody)->toBe(
        LinkQrUrlBuilder::renderExport(LinkQrUrlBuilder::buildQrUrl('summer-2026'), 'svg', 240, 2),
    );

    /** @var StreamedResponse $defaultPngResponse */
    $defaultPngResponse = BuildQrCodeAction::make()
        ->record($link)
        ->call(['data' => ['format' => 'png']]);

    ob_start();
    $defaultPngResponse->sendContent();
    $defaultPngBody = (string) ob_get_clean();
    $defaultPngInfo = getimagesizefromstring($defaultPngBody);
    expect($defaultPngInfo)->toBeArray()->and($defaultPngInfo[0])->toBe(1024);
});

it('falls back to svg when an unrecognized export format is passed', function (): void {
    $link = Link::factory()->create(['slug' => 'fallback-fmt']);

    /** @var StreamedResponse $response */
    $response = BuildQrCodeAction::make()
        ->record($link)
        ->call(['data' => ['format' => 'bmp']]);

    expect($response)->toBeInstanceOf(StreamedResponse::class)
        ->and($response->headers->get('content-type'))->toBe('image/svg+xml')
        ->and($response->headers->get('content-disposition'))->toContain('qr-fallback-fmt.svg');
});

it('sends a friendly warning notification when png is requested without gd or imagick', function (): void {
    Environment::disableExtension('gd');
    Environment::disableExtension('imagick');

    $link = Link::factory()->create(['slug' => 'no-raster']);

    $result = BuildQrCodeAction::make()
        ->record($link)
        ->call(['data' => ['format' => 'png']]);

    expect($result)->toBeNull();

    Notification::assertNotified('PNG export requires GD or Imagick');
});

it('opens modal and downloads qr code directly from ListLinks table row action', function (): void {
    $user = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
    $this->actingAs($user);

    $link = Link::factory()->create(['slug' => 'table-qr']);

    $component = livewire(ListLinks::class)
        ->assertActionExists(TestAction::make('buildQrCode')->table($link))
        ->mountAction(TestAction::make('buildQrCode')->table($link))
        ->assertActionMounted(TestAction::make('buildQrCode')->table($link));

    expect($component->instance()->getMountedAction()?->getModalHeading())->toBe('QR Code: table-qr');

    $component
        ->fillForm(['format' => 'svg'])
        ->callMountedAction()
        ->assertFileDownloaded('qr-table-qr.svg');
});
