<?php

namespace App\Filament\Resources\Ads\Tables;

use App\Models\Ad;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AdsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('thumbnail_url')
                    ->label('')
                    ->square()
                    ->defaultImageUrl(null),
                TextColumn::make('platform')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('external_id')
                    ->label('External ID')
                    ->searchable()
                    ->copyable()
                    ->weight('medium'),
                TextColumn::make('page_name')
                    ->label('Page')
                    ->searchable()
                    ->description(fn ($record): ?string => $record->page_id)
                    ->placeholder('—'),
                TextColumn::make('title')
                    ->searchable()
                    ->limit(50)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('media_type')
                    ->label('Media')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'image' => 'info',
                        'video' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckCircle)
                    ->falseIcon(Heroicon::OutlinedXCircle)
                    ->trueColor('success')
                    ->falseColor('gray'),
                TextColumn::make('started_at')
                    ->dateTime('M j, Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('ended_at')
                    ->dateTime('M j, Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('fetched_at')
                    ->label('Fetched')
                    ->dateTime('M j, Y H:i')
                    ->since()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('platform')
                    ->options(fn () => Ad::query()->distinct()->orderBy('platform')->pluck('platform', 'platform')),
                SelectFilter::make('media_type')
                    ->options([
                        'image' => 'Image',
                        'video' => 'Video',
                        'none' => 'None',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Active')
                    ->placeholder('All ads')
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only'),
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
