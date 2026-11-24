<?php

namespace App\Filament\Resources\SearchSteps\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SearchStepsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('search.query_text')
                    ->label('Search')
                    ->limit(40)
                    ->placeholder(fn ($record): string => 'Search #'.$record->search_id),
                TextColumn::make('source')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'ads' => 'info',
                        'tiktok' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('keyword')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'completed' => 'success',
                        'running' => 'info',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        'skipped' => 'gray',
                        'cancelled' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('progress')
                    ->suffix('%')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('items_count')
                    ->label('Items')
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('error')
                    ->limit(50)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('started_at')
                    ->dateTime('M j, Y H:i')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('finished_at')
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
                SelectFilter::make('source')
                    ->options([
                        'ads' => 'Ads',
                        'tiktok' => 'TikTok',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'running' => 'Running',
                        'completed' => 'Completed',
                        'failed' => 'Failed',
                        'skipped' => 'Skipped',
                        'cancelled' => 'Cancelled',
                    ]),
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
