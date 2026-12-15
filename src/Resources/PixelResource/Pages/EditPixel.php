<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources\PixelResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Linkxtr\FilamentLinks\Resources\PixelResource;

final class EditPixel extends EditRecord
{
    protected static string $resource = PixelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
