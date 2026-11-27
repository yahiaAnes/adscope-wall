<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('User')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record): string => $record->email)
                    ->weight('medium')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->iconColor('primary'),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('role')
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
                    ->sortable(),

                TextColumn::make('email_verified_at')
                    ->label('Verified')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => filled($state) ? 'Verified' : 'Pending')
                    ->color(fn ($state): string => filled($state) ? 'success' : 'gray')
                    ->icon(fn ($state): Heroicon => filled($state) ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedClock)
                    ->sortable(),

                TextColumn::make('searches_count')
                    ->label('Searches')
                    ->counts('searches')
                    ->badge()
                    ->color('info')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('last_login_at')
                    ->label('Last login')
                    ->dateTime('M j, Y H:i')
                    ->placeholder('Never')
                    ->since()
                    ->sortable(),

                TextColumn::make('apify_cost')
                    ->label('Apify cost')
                    ->state(fn ($record): string => '$'.number_format(
                        (float) \App\Models\ApifyUsageEvent::where('user_id', $record->id)
                            ->sum(DB::raw('COALESCE(actual_cost_usd, estimated_cost_usd)')), 4
                    ))
                    ->badge()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->alignCenter()
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy(
                        \App\Models\ApifyUsageEvent::selectRaw('sum(COALESCE(actual_cost_usd, estimated_cost_usd))')
                            ->whereColumn('apify_usage_events.user_id', 'users.id'),
                        $direction,
                    )),

                TextColumn::make('apify_usage_count')
                    ->label('Actor runs')
                    ->counts('apifyUsage')
                    ->badge()
                    ->color('gray')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Joined')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('locale')
                    ->options([
                        'ar' => 'Arabic',
                        'fr' => 'French',
                        'en' => 'English',
                    ]),
                TernaryFilter::make('email_verified_at')
                    ->label('Email verified')
                    ->placeholder('All users')
                    ->trueLabel('Verified only')
                    ->falseLabel('Unverified only')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('email_verified_at'),
                        false: fn ($query) => $query->whereNull('email_verified_at'),
                        blank: fn ($query) => $query,
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
