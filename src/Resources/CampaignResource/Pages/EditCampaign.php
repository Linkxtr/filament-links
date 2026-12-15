<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources\CampaignResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Linkxtr\FilamentLinks\Resources\CampaignResource;

final class EditCampaign extends EditRecord
{
    protected static string $resource = CampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
