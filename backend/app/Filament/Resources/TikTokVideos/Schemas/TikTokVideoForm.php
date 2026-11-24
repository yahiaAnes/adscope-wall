<?php

namespace App\Filament\Resources\TikTokVideos\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class TikTokVideoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Video')
                    ->icon(Heroicon::OutlinedVideoCamera)
                    ->columns(2)
                    ->schema([
                        TextInput::make('external_id')
                            ->label('External ID')
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true),
                        TextInput::make('author_username')
                            ->label('Author')
                            ->maxLength(255),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('video_url')
                            ->label('Video URL')
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('cover_url')
                            ->label('Cover URL')
                            ->columnSpanFull(),
                        TextInput::make('play_count')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('like_count')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('comment_count')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('share_count')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        DateTimePicker::make('posted_at')
                            ->native(false)
                            ->seconds(false),
                    ]),

                Section::make('oEmbed')
                    ->icon(Heroicon::OutlinedLink)
                    ->columns(2)
                    ->schema([
                        Select::make('oembed_status')
                            ->options([
                                'ok' => 'OK',
                                'gone' => 'Gone',
                                'unknown' => 'Unknown',
                            ])
                            ->native(false),
                        TextInput::make('oembed_author')
                            ->label('oEmbed author'),
                        Textarea::make('oembed_title')
                            ->label('oEmbed title')
                            ->rows(2)
                            ->columnSpanFull(),
                        TextInput::make('oembed_thumb')
                            ->label('oEmbed thumbnail')
                            ->columnSpanFull(),
                        DateTimePicker::make('oembed_checked_at')
                            ->native(false)
                            ->seconds(false),
                    ]),

                Section::make('Sync')
                    ->icon(Heroicon::OutlinedClock)
                    ->columns(1)
                    ->schema([
                        DateTimePicker::make('fetched_at')
                            ->native(false)
                            ->seconds(false),
                    ]),
            ]);
    }
}
