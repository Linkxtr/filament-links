<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources\CampaignResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Linkxtr\FilamentLinks\Resources\CampaignResource;

final class CreateCampaign extends CreateRecord
{
    protected static string $resource = CampaignResource::class;
}
