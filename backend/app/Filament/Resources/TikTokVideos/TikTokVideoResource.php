<?php

namespace App\Filament\Resources\TikTokVideos;

use App\Filament\Resources\TikTokVideos\Pages\CreateTikTokVideo;
use App\Filament\Resources\TikTokVideos\Pages\EditTikTokVideo;
use App\Filament\Resources\TikTokVideos\Pages\ListTikTokVideos;
use App\Filament\Resources\TikTokVideos\Schemas\TikTokVideoForm;
use App\Filament\Resources\TikTokVideos\Tables\TikTokVideosTable;
use App\Models\TikTokVideo;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TikTokVideoResource extends Resource
{
    protected static ?string $model = TikTokVideo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static ?string $slug = 'tiktok-videos';

    protected static \UnitEnum|string|null $navigationGroup = 'AdScope';

    protected static ?int $navigationSort = 60;

    protected static ?string $navigationLabel = 'TikTok Videos';

    protected static ?string $modelLabel = 'TikTok Video';

    protected static ?string $pluralModelLabel = 'TikTok Videos';

    protected static ?string $recordTitleAttribute = 'external_id';

    public static function form(Schema $schema): Schema
    {
        return TikTokVideoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TikTokVideosTable::configure($table);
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
            'index' => ListTikTokVideos::route('/'),
            'create' => CreateTikTokVideo::route('/create'),
            'edit' => EditTikTokVideo::route('/{record}/edit'),
        ];
    }
}
