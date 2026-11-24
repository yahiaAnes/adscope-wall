<?php

namespace App\Filament\Resources\Ads\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class AdForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identity')
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->columns(2)
                    ->schema([
                        TextInput::make('platform')
                            ->required()
                            ->default('meta')
                            ->maxLength(20),
                        TextInput::make('external_id')
                            ->label('External ID')
                            ->required()
                            ->maxLength(100),
                        Select::make('media_type')
                            ->options([
                                'image' => 'Image',
                                'video' => 'Video',
                                'none' => 'None',
                            ])
                            ->default('none')
                            ->required(),
                        TextInput::make('display_format')
                            ->maxLength(50),
                        Toggle::make('is_active')
                            ->default(true),
                    ]),

                Section::make('Page')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->columns(2)
                    ->schema([
                        TextInput::make('page_id')
                            ->maxLength(100),
                        TextInput::make('page_name'),
                        TextInput::make('page_category'),
                        TextInput::make('page_url')
                            ->columnSpanFull(),
                        TextInput::make('page_avatar_url')
                            ->columnSpanFull(),
                    ]),

                Section::make('Creative')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->columns(1)
                    ->schema([
                        Textarea::make('title')
                            ->rows(2)
                            ->columnSpanFull(),
                        Textarea::make('ad_text')
                            ->label('Ad text')
                            ->rows(4)
                            ->columnSpanFull(),
                        TextInput::make('cta_text')
                            ->maxLength(100),
                        TextInput::make('thumbnail_url')
                            ->columnSpanFull(),
                        Repeater::make('media')
                            ->schema([
                                Select::make('type')
                                    ->options([
                                        'image' => 'Image',
                                        'video' => 'Video',
                                    ])
                                    ->required(),
                                TextInput::make('src')
                                    ->required()
                                    ->columnSpan(2),
                                TextInput::make('poster'),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->columnSpanFull(),
                        TagsInput::make('publisher_platforms')
                            ->placeholder('Add platform')
                            ->columnSpanFull(),
                        KeyValue::make('extra')
                            ->columnSpanFull(),
                    ]),

                Section::make('Links & dates')
                    ->icon(Heroicon::OutlinedLink)
                    ->columns(2)
                    ->schema([
                        TextInput::make('landing_url')
                            ->columnSpanFull(),
                        TextInput::make('ad_url')
                            ->label('Ad library URL')
                            ->columnSpanFull(),
                        DateTimePicker::make('started_at')
                            ->native(false)
                            ->seconds(false),
                        DateTimePicker::make('ended_at')
                            ->native(false)
                            ->seconds(false),
                        DateTimePicker::make('fetched_at')
                            ->native(false)
                            ->seconds(false),
                    ]),
            ]);
    }
}
