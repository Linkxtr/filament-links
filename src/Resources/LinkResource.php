<?php

declare(strict_types=1);

namespace Linkxtr\FilamentLinks\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Linkxtr\FilamentLinks\Resources\Concerns\ScopesToPluginTenant;
use Linkxtr\FilamentLinks\Resources\LinkResource\Pages\CreateLink;
use Linkxtr\FilamentLinks\Resources\LinkResource\Pages\EditLink;
use Linkxtr\FilamentLinks\Resources\LinkResource\Pages\ListLinks;
use Linkxtr\FilamentLinks\Resources\LinkResource\Schemas\LinkForm;
use Linkxtr\FilamentLinks\Resources\LinkResource\Tables\LinksTable;
use Linkxtr\Links\Models\Link;

/**
 * @extends resource<Link>
 */
final class LinkResource extends Resource
{
    use ScopesToPluginTenant;

    protected static ?string $model = Link::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationLabel = 'Short Links';

    public static function getNavigationSort(): int
    {
        return 10;
    }

    public static function form(Schema $schema): Schema
    {
        return LinkForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LinksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLinks::route('/'),
            'create' => CreateLink::route('/create'),
            'edit' => EditLink::route('/{record}/edit'),
        ];
    }
}
