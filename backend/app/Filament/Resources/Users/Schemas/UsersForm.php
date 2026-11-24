<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class UsersForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->description('Basic profile information for this user.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Full name')
                            ->required()
                            ->maxLength(255)
                            ->autofocus()
                            ->columnSpan(1),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->columnSpan(1),
                        Select::make('locale')
                            ->label('Preferred locale')
                            ->options([
                                'ar' => 'Arabic',
                                'fr' => 'French',
                                'en' => 'English',
                            ])
                            ->default('ar')
                            ->required()
                            ->native(false)
                            ->columnSpan(1),
                        DateTimePicker::make('email_verified_at')
                            ->label('Email verified at')
                            ->native(false)
                            ->seconds(false)
                            ->columnSpan(1),
                    ]),

                Section::make('Security')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->description('Leave the password empty to keep the current one.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->maxLength(255)
                            ->columnSpan(1),
                        DateTimePicker::make('last_login_at')
                            ->label('Last login')
                            ->native(false)
                            ->seconds(false)
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpan(1),
                    ]),
            ]);
    }
}
