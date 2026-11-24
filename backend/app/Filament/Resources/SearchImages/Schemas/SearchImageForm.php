<?php

namespace App\Filament\Resources\SearchImages\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SearchImageForm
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
                        Select::make('search_id')
                            ->relationship('search', 'id')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->getOptionLabelFromRecordUsing(fn ($record): string => '#'.$record->id.' • '.($record->query_text ?? $record->type)),
                        TextInput::make('ip_hash')
                            ->label('IP hash')
                            ->maxLength(64),
                    ]),

                Section::make('File')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->columns(2)
                    ->schema([
                        TextInput::make('path')
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('original_name')
                            ->label('Original name')
                            ->maxLength(255),
                        TextInput::make('mime')
                            ->required()
                            ->maxLength(50),
                        TextInput::make('size')
                            ->numeric()
                            ->minValue(0)
                            ->required(),
                        TextInput::make('sha256')
                            ->label('SHA-256')
                            ->required()
                            ->maxLength(64)
                            ->columnSpanFull(),
                    ]),

                Section::make('Extraction')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->columns(1)
                    ->schema([
                        TagsInput::make('extracted_keywords')
                            ->placeholder('Add keyword')
                            ->columnSpanFull(),
                        TextInput::make('model')
                            ->maxLength(100),
                    ]),
            ]);
    }
}
