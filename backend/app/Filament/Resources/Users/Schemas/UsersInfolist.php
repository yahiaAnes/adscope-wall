<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class UsersInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Profile')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Full name')
                            ->weight('bold')
                            ->size('lg')
                            ->icon(Heroicon::OutlinedUser),
                        TextEntry::make('email')
                            ->label('Email')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->copyable()
                            ->copyMessage('Email copied')
                            ->iconColor('gray'),
                        TextEntry::make('role')
                            ->label('Role')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'user' => 'User',
                                'seller' => 'Seller',
                                'boss' => 'Boss',
                                default => $state ?? '—',
                            })
                            ->color(fn (?string $state): string => match ($state) {
                                'user' => 'success',
                                'seller' => 'info',
                                'boss' => 'warning',
                                default => 'gray',
                            })
                            ->icon(Heroicon::OutlinedLanguage),
                    ]),

                Section::make('Account status')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columns(3)
                    ->schema([
                        IconEntry::make('email_verified_at')
                            ->label('Email verified')
                            ->boolean()
                            ->trueIcon(Heroicon::OutlinedCheckCircle)
                            ->falseIcon(Heroicon::OutlinedXCircle)
                            ->trueColor('success')
                            ->falseColor('danger'),
                        TextEntry::make('last_login_at')
                            ->label('Last login')
                            ->dateTime('M j, Y H:i')
                            ->placeholder('Never')
                            ->icon(Heroicon::OutlinedClock),
                        TextEntry::make('searches_count')
                            ->label('Searches')
                            ->counts('searches')
                            ->badge()
                            ->color('info')
                            ->icon(Heroicon::OutlinedMagnifyingGlass),
                    ]),

                Section::make('Timestamps')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Created at')
                            ->dateTime('M j, Y H:i')
                            ->icon(Heroicon::OutlinedPlusCircle)
                            ->iconColor('gray'),
                        TextEntry::make('updated_at')
                            ->label('Updated at')
                            ->dateTime('M j, Y H:i')
                            ->icon(Heroicon::OutlinedArrowPath)
                            ->iconColor('gray'),
                    ]),
            ]);
    }
}
