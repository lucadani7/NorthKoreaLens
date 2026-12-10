<?php

namespace App\Filament\Tables;

use App\Models\Category;
use App\Models\PostPlace;
use App\Services\MapPlaces;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;

class MapPlaceTable
{
    /** @return array<string, string> */
    public static function statuses(): array
    {
        return [
            PostPlace::PENDING => __('Pending'),
            PostPlace::CONFIRMED => __('Confirmed'),
            PostPlace::REJECTED => __('Rejected'),
        ];
    }

    public static function configure(Table $table, ?TextColumn $article = null): Table
    {
        $names = array_map(fn (string $name) => __($name), MapPlaces::names());
        $statuses = self::statuses();

        return $table
            ->columns([
                ...($article === null ? [] : [$article]),
                TextColumn::make('place')->label(__('Places on the map'))
                    ->formatStateUsing(fn (string $state): string => $names[$state] ?? $state),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (string $state): string => $statuses[$state]),
                TextColumn::make('snippet')->label(__('Excerpt'))->wrap(),
            ])
            ->recordActions([
                self::decision(true),
                self::decision(false),
            ], position: RecordActionsPosition::BeforeColumns);
    }

    private static function decision(bool $confirmed): Action
    {
        return Action::make($confirmed ? 'confirmPlace' : 'rejectPlace')
            ->label($confirmed ? __('Confirm') : __('Reject'))
            ->button()
            ->color($confirmed ? 'success' : 'danger')
            ->visible(fn (PostPlace $record): bool => $record->status !== ($confirmed ? PostPlace::CONFIRMED : PostPlace::REJECTED))
            ->action(function (PostPlace $record) use ($confirmed): void {
                abort_unless($record->post()->whereHas('category', fn ($query) => $query->where('slug', Category::DEFAULT))->exists(), 403);
                $record->decide($confirmed);
            });
    }
}
