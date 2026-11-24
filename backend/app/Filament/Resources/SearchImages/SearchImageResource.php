<?php

namespace App\Filament\Resources\SearchImages;

use App\Filament\Resources\SearchImages\Pages\CreateSearchImage;
use App\Filament\Resources\SearchImages\Pages\EditSearchImage;
use App\Filament\Resources\SearchImages\Pages\ListSearchImages;
use App\Filament\Resources\SearchImages\Schemas\SearchImageForm;
use App\Filament\Resources\SearchImages\Tables\SearchImagesTable;
use App\Models\SearchImage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SearchImageResource extends Resource
{
    protected static ?string $model = SearchImage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $slug = 'search-images';

    protected static \UnitEnum|string|null $navigationGroup = 'AdScope';

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationLabel = 'Search Images';

    protected static ?string $modelLabel = 'Search Image';

    protected static ?string $pluralModelLabel = 'Search Images';

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return SearchImageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SearchImagesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSearchImages::route('/'),
            'create' => CreateSearchImage::route('/create'),
            'edit' => EditSearchImage::route('/{record}/edit'),
        ];
    }
}
