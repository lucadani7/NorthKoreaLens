<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use App\Models\User;
use App\Services\RodongCheckStatus;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RodongCheckStatusPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'rodong-rewind/check-status';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected string $view = 'filament.pages.rodong-check-status';

    public static function canAccess(): bool
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $user = $panel->auth()->user();

        return $user instanceof User && $user->canAccessPanel($panel);
    }

    public static function getNavigationGroup(): string
    {
        return 'RodongRewind';
    }

    public static function getNavigationLabel(): string
    {
        return __('Check status');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    public function table(Table $table): Table
    {
        $checks = app(RodongCheckStatus::class);

        return $table
            ->query($checks->articles())
            ->defaultSort('posts.title')
            ->columns([
                TextColumn::make('title')->label(__('Title'))->searchable()->sortable()
                    ->url(fn (Post $record): string => PostResource::getUrl('edit', ['record' => $record])),
                TextColumn::make('check_status')->label(__('Status'))->badge()
                    ->state(fn (Post $record): string => match (true) {
                        $record->getAttribute('consecutive_failures') > 0 => RodongCheckStatus::FAILED,
                        $record->getAttribute('last_success_at') !== null => RodongCheckStatus::SUCCEEDED,
                        default => RodongCheckStatus::NEVER_CHECKED,
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        RodongCheckStatus::FAILED => __('Last check failed'),
                        RodongCheckStatus::SUCCEEDED => __('Last check succeeded'),
                        default => __('Not checked yet'),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        RodongCheckStatus::FAILED => 'danger',
                        RodongCheckStatus::SUCCEEDED => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('last_attempt_at')->label(__('Last attempt'))
                    ->state(fn (Post $record) => $record->getAttribute('consecutive_failures') > 0
                        ? $record->getAttribute('last_failure_at')
                        : $record->getAttribute('last_success_at'))
                    ->dateTime('Y-m-d H:i:s T')->placeholder(__('Unavailable')),
                TextColumn::make('last_success_at')->label(__('Last successful check'))
                    ->dateTime('Y-m-d H:i:s T')->placeholder(__('Unavailable')),
                TextColumn::make('consecutive_failures')->label(__('Consecutive failures')),
                TextColumn::make('last_failure_reason')->label(__('Last failure reason'))
                    ->wrap()->placeholder(__('Unavailable')),
            ])
            ->filters([
                Filter::make('failed')
                    ->label(__('Failed checks only'))
                    ->query(fn (Builder $query): Builder => $query->whereExists($checks->consecutiveFailures())),
            ]);
    }
}
