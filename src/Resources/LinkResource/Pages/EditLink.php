<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources\LinkResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Linkxtr\FilamentLinks\Resources\LinkResource;

final class EditLink extends EditRecord
{
    protected static string $resource = LinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
