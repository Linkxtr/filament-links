<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources\LinkResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Linkxtr\FilamentLinks\Resources\LinkResource;

final class ListLinks extends ListRecords
{
    protected static string $resource = LinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
