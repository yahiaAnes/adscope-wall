<?php

namespace App\Filament\Resources\SearchSteps\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SearchStepForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Step')
                    ->icon(Heroicon::OutlinedQueueList)
                    ->columns(2)
                    ->schema([
                        Select::make('search_id')
                            ->relationship('search', 'id')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->getOptionLabelFromRecordUsing(fn ($record): string => '#'.$record->id.' • '.($record->query_text ?? $record->type)),
                        Select::make('source')
                            ->options([
                                'ads' => 'Ads',
                                'tiktok' => 'TikTok',
                            ])
                            ->required(),
                        TextInput::make('keyword')
                            ->required()
                            ->maxLength(100),
                        Select::make('status')
                            ->options([
                                'pending' => 'Pending',
                                'running' => 'Running',
                                'completed' => 'Completed',
                                'failed' => 'Failed',
                                'skipped' => 'Skipped',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('pending')
                            ->required(),
                        TextInput::make('progress')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(0)
                            ->required(),
                        TextInput::make('items_count')
                            ->label('Items count')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('error')
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ]),

                Section::make('Timing')
                    ->icon(Heroicon::OutlinedClock)
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('started_at')
                            ->native(false)
                            ->seconds(false),
                        DateTimePicker::make('finished_at')
                            ->native(false)
                            ->seconds(false),
                    ]),
            ]);
    }
}
