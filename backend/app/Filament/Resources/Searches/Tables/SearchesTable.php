<?php

namespace App\Filament\Resources\Searches\Tables;

use App\Models\Search;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SearchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->placeholder('Guest')
                    ->icon(Heroicon::OutlinedUser),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'keywords' => 'info',
                        'image' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('query_text')
                    ->label('Query')
                    ->searchable()
                    ->limit(60)
                    ->placeholder('—'),
                TextColumn::make('keywords')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? implode(', ', $state) : (string) $state)
                    ->limit(60)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('sources')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? implode(', ', $state) : (string) $state)
                    ->badge()
                    ->separator(','),
                TextColumn::make('country')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'completed' => 'success',
                        'running' => 'info',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        'cancelled' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('ads_count')
                    ->label('Ads')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('videos_count')
                    ->label('Videos')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('started_at')
                    ->dateTime('M j, Y H:i')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('completed_at')
                    ->dateTime('M j, Y H:i')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime('M j, Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'keywords' => 'Keywords',
                        'image' => 'Image',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'running' => 'Running',
                        'completed' => 'Completed',
                        'failed' => 'Failed',
                        'cancelled' => 'Cancelled',
                    ]),
                SelectFilter::make('country')
                    ->options(fn () => Search::query()->distinct()->orderBy('country')->pluck('country', 'country')),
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
