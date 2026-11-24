<?php

namespace App\Filament\Resources\GuestTrials\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class GuestTrialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('ip_hash')
                    ->label('IP hash')
                    ->searchable()
                    ->copyable()
                    ->limit(16)
                    ->weight('medium'),
                TextColumn::make('cookie_token_hash')
                    ->label('Cookie hash')
                    ->copyable()
                    ->limit(12)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user_agent')
                    ->label('User agent')
                    ->limit(50)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('search.query_text')
                    ->label('Search')
                    ->limit(40)
                    ->placeholder('—'),
                TextColumn::make('user.name')
                    ->label('Converted user')
                    ->searchable()
                    ->placeholder('—')
                    ->icon(Heroicon::OutlinedUser),
                TextColumn::make('used_at')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
                TextColumn::make('released_at')
                    ->label('Released')
                    ->dateTime('M j, Y H:i')
                    ->placeholder('Active')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime('M j, Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('used_at', 'desc')
            ->filters([
                TernaryFilter::make('released_at')
                    ->label('Trial status')
                    ->placeholder('All trials')
                    ->trueLabel('Released only')
                    ->falseLabel('Active only')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('released_at'),
                        false: fn ($query) => $query->whereNull('released_at'),
                        blank: fn ($query) => $query,
                    ),
                TernaryFilter::make('converted_user_id')
                    ->label('Converted')
                    ->placeholder('All trials')
                    ->trueLabel('Converted only')
                    ->falseLabel('Not converted only')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('converted_user_id'),
                        false: fn ($query) => $query->whereNull('converted_user_id'),
                        blank: fn ($query) => $query,
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
