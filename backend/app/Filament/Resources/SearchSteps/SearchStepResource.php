<?php

namespace App\Filament\Resources\SearchSteps;

use App\Filament\Resources\SearchSteps\Pages\CreateSearchStep;
use App\Filament\Resources\SearchSteps\Pages\EditSearchStep;
use App\Filament\Resources\SearchSteps\Pages\ListSearchSteps;
use App\Filament\Resources\SearchSteps\Schemas\SearchStepForm;
use App\Filament\Resources\SearchSteps\Tables\SearchStepsTable;
use App\Models\SearchStep;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SearchStepResource extends Resource
{
    protected static ?string $model = SearchStep::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?string $slug = 'search-steps';

    protected static \UnitEnum|string|null $navigationGroup = 'AdScope';

    protected static ?int $navigationSort = 40;

    protected static ?string $navigationLabel = 'Search Steps';

    protected static ?string $modelLabel = 'Search Step';

    protected static ?string $pluralModelLabel = 'Search Steps';

    protected static ?string $recordTitleAttribute = 'keyword';

    public static function form(Schema $schema): Schema
    {
        return SearchStepForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SearchStepsTable::configure($table);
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
            'index' => ListSearchSteps::route('/'),
            'create' => CreateSearchStep::route('/create'),
            'edit' => EditSearchStep::route('/{record}/edit'),
        ];
    }
}
