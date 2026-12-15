<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources\LinkResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Linkxtr\FilamentLinks\Resources\LinkResource;

final class CreateLink extends CreateRecord
{
    protected static string $resource = LinkResource::class;
}
