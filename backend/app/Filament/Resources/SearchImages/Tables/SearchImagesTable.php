<?php

namespace App\Filament\Resources\SearchImages\Tables;

use App\Models\SearchImage;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SearchImagesTable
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
                TextColumn::make('search.query_text')
                    ->label('Search')
                    ->limit(40)
                    ->placeholder('—'),
                TextColumn::make('original_name')
                    ->label('File')
                    ->searchable()
                    ->limit(40)
                    ->placeholder(fn ($record): string => basename($record->path)),
                TextColumn::make('mime')
                    ->badge()
                    ->color('info'),
                TextColumn::make('size')
                    ->label('Size')
                    ->formatStateUsing(fn ($state): string => $state ? number_format((float) $state).' B' : '—')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('extracted_keywords')
                    ->label('Keywords')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? implode(', ', $state) : (string) $state)
                    ->limit(60)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('model')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('sha256')
                    ->label('SHA-256')
                    ->copyable()
                    ->limit(12)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('mime')
                    ->options(fn () => SearchImage::query()->distinct()->orderBy('mime')->pluck('mime', 'mime')),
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
