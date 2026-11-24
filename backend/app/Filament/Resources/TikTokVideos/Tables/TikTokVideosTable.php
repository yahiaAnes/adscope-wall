<?php

namespace App\Filament\Resources\TikTokVideos\Tables;

use App\Models\TikTokVideo;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TikTokVideosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_url')
                    ->label('')
                    ->square(),
                TextColumn::make('external_id')
                    ->label('External ID')
                    ->searchable()
                    ->copyable()
                    ->weight('medium'),
                TextColumn::make('author_username')
                    ->label('Author')
                    ->searchable()
                    ->placeholder('—')
                    ->icon(Heroicon::OutlinedUser),
                TextColumn::make('description')
                    ->limit(60)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('play_count')
                    ->label('Plays')
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('like_count')
                    ->label('Likes')
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('comment_count')
                    ->label('Comments')
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('share_count')
                    ->label('Shares')
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('posted_at')
                    ->dateTime('M j, Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('oembed_status')
                    ->label('oEmbed')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'ok' => 'success',
                        'gone' => 'danger',
                        'unknown' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('oembed_author')
                    ->label('oEmbed author')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('oembed_checked_at')
                    ->dateTime('M j, Y H:i')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('fetched_at')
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
                SelectFilter::make('oembed_status')
                    ->label('oEmbed status')
                    ->options([
                        'ok' => 'OK',
                        'gone' => 'Gone',
                        'unknown' => 'Unknown',
                    ]),
                SelectFilter::make('author_username')
                    ->label('Author')
                    ->options(fn () => TikTokVideo::query()->whereNotNull('author_username')->distinct()->orderBy('author_username')->pluck('author_username', 'author_username')),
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
