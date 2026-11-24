<?php

namespace App\Filament\Resources\GuestTrials;

use App\Filament\Resources\GuestTrials\Pages\CreateGuestTrial;
use App\Filament\Resources\GuestTrials\Pages\EditGuestTrial;
use App\Filament\Resources\GuestTrials\Pages\ListGuestTrials;
use App\Filament\Resources\GuestTrials\Schemas\GuestTrialForm;
use App\Filament\Resources\GuestTrials\Tables\GuestTrialsTable;
use App\Models\GuestTrial;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GuestTrialResource extends Resource
{
    protected static ?string $model = GuestTrial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $slug = 'guest-trials';

    protected static \UnitEnum|string|null $navigationGroup = 'AdScope';

    protected static ?int $navigationSort = 50;

    protected static ?string $navigationLabel = 'Guest Trials';

    protected static ?string $modelLabel = 'Guest Trial';

    protected static ?string $pluralModelLabel = 'Guest Trials';

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return GuestTrialForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GuestTrialsTable::configure($table);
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
            'index' => ListGuestTrials::route('/'),
            'create' => CreateGuestTrial::route('/create'),
            'edit' => EditGuestTrial::route('/{record}/edit'),
        ];
    }
}
