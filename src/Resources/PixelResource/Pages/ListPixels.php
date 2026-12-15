<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources\PixelResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Linkxtr\FilamentLinks\Resources\PixelResource;

final class ListPixels extends ListRecords
{
    protected static string $resource = PixelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
