<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class UsersInfolist
{
    private static function money(float $v, int $decimals = 4): string
    {
        return '$'.number_format($v, $decimals);
    }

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

                Section::make('Apify cost')
                    ->description('What this user has spent on Apify actors. Actual cost is read from Apify after each run; falls back to the configured price list.')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->columns(3)
                    ->schema([
                        TextEntry::make('apify_total_cost')
                            ->label('Total spent')
                            ->state(fn ($record): string => self::money(
                                \App\Models\ApifyUsageEvent::where('user_id', $record->id)->sum(DB::raw('COALESCE(actual_cost_usd, estimated_cost_usd)'))
                            ))
                            ->weight('bold')
                            ->size('lg')
                            ->icon(Heroicon::OutlinedBanknotes)
                            ->color('warning'),
                        TextEntry::make('apify_cost_30d')
                            ->label('Last 30 days')
                            ->state(fn ($record): string => self::money(
                                \App\Models\ApifyUsageEvent::where('user_id', $record->id)
                                    ->where('recorded_at', '>=', now()->subDays(30))
                                    ->sum(DB::raw('COALESCE(actual_cost_usd, estimated_cost_usd)'))
                            ))
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->color('info'),
                        TextEntry::make('apify_runs')
                            ->label('Actor runs')
                            ->state(fn ($record): string => (string) \App\Models\ApifyUsageEvent::where('user_id', $record->id)->count())
                            ->badge()
                            ->color('gray')
                            ->icon(Heroicon::OutlinedBolt),

                        RepeatableEntry::make('apify_by_actor')
                            ->label('Per actor')
                            ->columnSpanFull()
                            ->state(function ($record): array {
                                return \App\Models\ApifyUsageEvent::where('user_id', $record->id)
                                    ->selectRaw('actor, count(*) as runs, sum(results) as results, sum(COALESCE(actual_cost_usd, estimated_cost_usd)) as cost')
                                    ->groupBy('actor')->get()
                                    ->map(fn ($r) => [
                                        'actor' => \App\Services\Apify\ApifyCostCalculator::label($r->actor),
                                        'runs' => (int) $r->runs,
                                        'results' => (int) $r->results,
                                        'cost' => self::money((float) $r->cost),
                                    ])->all();
                            })
                            ->schema([
                                TextEntry::make('actor')->label('Actor')->badge()->color('primary'),
                                TextEntry::make('runs')->label('Runs')->numeric(),
                                TextEntry::make('results')->label('Results')->numeric(),
                                TextEntry::make('cost')->label('Cost'),
                            ])
                            ->columns(4),

                        RepeatableEntry::make('apify_recent')
                            ->label('Recent runs')
                            ->columnSpanFull()
                            ->state(fn ($record): array => \App\Models\ApifyUsageEvent::where('user_id', $record->id)
                                ->latest('id')->limit(10)->get()
                                ->map(fn ($e) => [
                                    'actor' => \App\Services\Apify\ApifyCostCalculator::label($e->actor),
                                    'keyword' => $e->keyword ?? '—',
                                    'status' => $e->status ?? '—',
                                    'results' => $e->results,
                                    'cost' => self::money((float) $e->cost(), 5),
                                    'at' => $e->recorded_at?->format('M j, H:i') ?? '—',
                                ])->all())
                            ->schema([
                                TextEntry::make('actor')->label('Actor')->badge()->color('gray'),
                                TextEntry::make('keyword')->label('Keyword'),
                                TextEntry::make('status')->label('Status'),
                                TextEntry::make('results')->label('Results')->numeric(),
                                TextEntry::make('cost')->label('Cost'),
                                TextEntry::make('at')->label('When'),
                            ])
                            ->columns(6),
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
