<?php

namespace App\Filament\Resources\MarketPriceProposals\Tables;

use App\Filament\Resources\MarketPriceProposals\Schemas\MarketPriceProposalForm;
use App\Models\MarketPriceProposal;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class MarketPriceProposalsTable
{
    /** What each flag asks the reviewer to check. */
    public const FLAGS = [
        'date-from-context' => 'No date in the sentence: check the date',
        'place-from-context' => 'No city in the sentence: check the city',
        'several-prices' => 'Several prices in the sentence: check the number',
        'several-items' => 'Several products in the sentence: check the product',
        'big-change' => 'Changed 25% or more since the last value: check the article',
    ];

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->date()
                    ->sortable(),
                TextColumn::make('place')
                    ->formatStateUsing(fn (string $state) => MarketPriceProposalForm::options('places')[$state] ?? $state),
                TextColumn::make('item')
                    ->formatStateUsing(fn (string $state) => MarketPriceProposalForm::options('items')[$state] ?? $state),
                TextColumn::make('price')
                    ->numeric()
                    ->suffix(' won')
                    ->sortable(),
                TextColumn::make('change')
                    ->label('Change')
                    ->state(fn (MarketPriceProposal $record) => $record->changePercent())
                    ->formatStateUsing(fn (?float $state) => $state === null ? '–' : sprintf('%+.1f%%', $state))
                    ->color(fn (?float $state) => $state !== null && abs($state) >= MarketPriceProposal::BIG_CHANGE ? 'warning' : null),
                TextColumn::make('flags')
                    ->label('Check')
                    ->badge()
                    ->listWithLineBreaks()
                    ->color('warning')
                    ->formatStateUsing(fn (string $state) => self::FLAGS[$state] ?? $state)
                    ->placeholder('Nothing to check'),
                TextColumn::make('sentence')
                    ->wrap()
                    ->width('28rem')
                    ->limit(240)
                    ->url(fn (MarketPriceProposal $record) => $record->source_url, shouldOpenInNewTab: true),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        MarketPriceProposal::ACCEPTED => 'success',
                        MarketPriceProposal::REJECTED => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('date', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        MarketPriceProposal::PENDING => 'Pending',
                        MarketPriceProposal::ACCEPTED => 'Accepted',
                        MarketPriceProposal::REJECTED => 'Rejected',
                    ])
                    ->default(MarketPriceProposal::PENDING),
            ])
            ->recordActions([
                Action::make('accept')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (MarketPriceProposal $record) => $record->status !== MarketPriceProposal::ACCEPTED)
                    ->action(fn (MarketPriceProposal $record) => $record->accept()),
                Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (MarketPriceProposal $record) => $record->status !== MarketPriceProposal::REJECTED)
                    ->action(fn (MarketPriceProposal $record) => $record->reject()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('accept')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn (Collection $records) => $records->each(fn ($record) => $record instanceof MarketPriceProposal ? $record->accept() : null)),
                    BulkAction::make('reject')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->action(fn (Collection $records) => $records->each(fn ($record) => $record instanceof MarketPriceProposal ? $record->reject() : null)),
                ]),
            ]);
    }
}
