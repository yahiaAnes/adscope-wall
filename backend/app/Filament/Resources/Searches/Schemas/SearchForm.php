<?php

namespace App\Filament\Resources\Searches\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SearchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ownership')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Select::make('guest_trial_id')
                            ->relationship('guestTrial', 'id')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->getOptionLabelFromRecordUsing(fn ($record): string => '#'.$record->id.' • '.($record->ip_hash ?? 'guest')),
                    ]),

                Section::make('Search')
                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                    ->columns(2)
                    ->schema([
                        Select::make('type')
                            ->options([
                                'keywords' => 'Keywords',
                                'image' => 'Image',
                            ])
                            ->default('keywords')
                            ->required(),
                        TextInput::make('query_text')
                            ->label('Query text')
                            ->maxLength(500),
                        TagsInput::make('keywords')
                            ->required()
                            ->columnSpanFull(),
                        Select::make('sources')
                            ->options([
                                'ads' => 'Ads',
                                'tiktok' => 'TikTok',
                            ])
                            ->multiple()
                            ->required()
                            ->native(false)
                            ->columnSpanFull(),
                        KeyValue::make('filters')
                            ->columnSpanFull(),
                        TextInput::make('country')
                            ->maxLength(2)
                            ->default('DZ')
                            ->required(),
                        Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'running' => 'Running',
                                'completed' => 'Completed',
                                'failed' => 'Failed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('pending')
                            ->required(),
                        Textarea::make('error_message')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Results')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->columns(2)
                    ->schema([
                        TextInput::make('ads_count')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('videos_count')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        DateTimePicker::make('started_at')
                            ->native(false)
                            ->seconds(false),
                        DateTimePicker::make('completed_at')
                            ->native(false)
                            ->seconds(false),
                    ]),
            ]);
    }
}
