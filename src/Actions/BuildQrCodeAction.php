<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as ViewFacade;
use Linkxtr\FilamentLinks\Config\PluginConfig;
use Linkxtr\FilamentLinks\Qr\LinkQrUrlBuilder;
use Linkxtr\Links\Models\Link;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class BuildQrCodeAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label('QR Code');
        $this->icon('heroicon-o-qr-code');
        $this->color('gray');
        $this->modalHeading(static fn (Link $record): string => "QR Code: {$record->slug}");
        $this->modalDescription(static fn (Link $record): string => LinkQrUrlBuilder::buildQrUrl($record->slug));
        $this->modalWidth('md');
        $this->modalSubmitActionLabel('Download QR Code');
        $this->modalContent(static fn (Link $record): View => self::renderPreviewView($record));

        $this->schema([
            Select::make('format')
                ->label('Export Format')
                ->options([
                    'svg' => 'SVG (Vector — Print & Signboards)',
                    'png' => 'PNG (1024px — Web & Social)',
                ])
                ->default('svg')
                ->required(),
        ]);

        $this->action(static fn (array $data, Link $record): ?StreamedResponse => self::handleDownload($data, $record));
    }

    public static function getDefaultName(): string
    {
        return 'buildQrCode';
    }

    private static function renderPreviewView(Link $record): View
    {
        $qrUrl = LinkQrUrlBuilder::buildQrUrl($record->slug);
        $previewSize = PluginConfig::positiveInt('filament-links.qr.preview_size', 240);
        $margin = PluginConfig::positiveInt('filament-links.qr.margin', 2);

        return ViewFacade::first(['filament-links::actions.build-qr-code-preview'], [
            'qrUrl' => $qrUrl,
            'svg' => LinkQrUrlBuilder::renderSvgPreview($qrUrl, $previewSize, $margin),
        ]);
    }

    /**
     * @param  array<mixed>  $data
     */
    private static function handleDownload(array $data, Link $record): ?StreamedResponse
    {
        $rawFormat = $data['format'] ?? 'svg';
        $format = $rawFormat === 'png' ? 'png' : 'svg';

        if ($format === 'png' && ! LinkQrUrlBuilder::supportsPng()) {
            Notification::make()
                ->title('PNG export requires GD or Imagick')
                ->body('Neither ext-gd nor ext-imagick is available. Choose SVG vector format instead.')
                ->warning()
                ->send();

            return null;
        }

        $qrUrl = LinkQrUrlBuilder::buildQrUrl($record->slug);
        $size = PluginConfig::positiveInt(
            $format === 'png' ? 'filament-links.qr.download_size' : 'filament-links.qr.preview_size',
            $format === 'png' ? 1024 : 240,
        );
        $margin = PluginConfig::positiveInt('filament-links.qr.margin', 2);

        $content = LinkQrUrlBuilder::renderExport($qrUrl, $format, $size, $margin);
        $filename = LinkQrUrlBuilder::buildFilename($record->slug, $format);
        $mime = $format === 'png' ? 'image/png' : 'image/svg+xml';

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, $filename, ['Content-Type' => $mime]);
    }
}
