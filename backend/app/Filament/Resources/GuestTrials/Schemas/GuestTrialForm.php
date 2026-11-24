<?php

namespace App\Filament\Resources\GuestTrials\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class GuestTrialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Trial')
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->columns(2)
                    ->schema([
                        TextInput::make('ip_hash')
                            ->label('IP hash')
                            ->required()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true),
                        TextInput::make('cookie_token_hash')
                            ->label('Cookie token hash')
                            ->maxLength(64),
                        Textarea::make('user_agent')
                            ->label('User agent')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Relations')
                    ->icon(Heroicon::OutlinedLink)
                    ->columns(2)
                    ->schema([
                        Select::make('search_id')
                            ->relationship('search', 'id')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->getOptionLabelFromRecordUsing(fn ($record): string => '#'.$record->id.' • '.($record->query_text ?? $record->type)),
                        Select::make('converted_user_id')
                            ->label('Converted user')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                    ]),

                Section::make('Timing')
                    ->icon(Heroicon::OutlinedClock)
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('used_at')
                            ->default(now())
                            ->required()
                            ->native(false)
                            ->seconds(false),
                        DateTimePicker::make('released_at')
                            ->native(false)
                            ->seconds(false),
                    ]),
            ]);
    }
}
