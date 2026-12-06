<?php

namespace App\Filament\Resources\LaunchEvents\Tables;

use App\Filament\Resources\LaunchEvents\Schemas\LaunchEventForm;
use App\Models\LaunchEvent;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LaunchEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('launched_on')
                    ->label('Date (Korea)')
                    ->date()
                    ->sortable(),
                TextColumn::make('type')
                    ->formatStateUsing(fn (string $state) => LaunchEventForm::TYPES[$state] ?? $state)
                    ->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        LaunchEvent::CONFIRMED => 'success',
                        LaunchEvent::RETRACTED => 'danger',
                        LaunchEvent::CLAIMED => 'info',
                        default => 'warning',
                    }),
                TextColumn::make('distance_km')
                    ->label('Distance')
                    ->suffix(' km')
                    ->placeholder('–'),
                TextColumn::make('missile_count')
                    ->label('Missiles')
                    ->placeholder('–'),
                IconColumn::make('counted')
                    ->label('Counts')
                    ->boolean()
                    ->state(fn (LaunchEvent $record) => $record->status === LaunchEvent::CONFIRMED
                        && $record->isBallistic()
                        && ! $record->excluded_from_counter),
                TextColumn::make('sources')
                    ->label('Sources')
                    ->state(fn (LaunchEvent $record) => count($record->sources))
                    ->suffix(' link(s)'),
            ])
            ->defaultSort('launched_on', 'desc')
            ->filters([
                SelectFilter::make('status')->options(LaunchEventForm::STATUSES),
                SelectFilter::make('type')->options(LaunchEventForm::TYPES),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (LaunchEvent $record) => in_array($record->status, [LaunchEvent::REPORTED, LaunchEvent::CLAIMED], true))
                    ->action(fn (LaunchEvent $record) => $record->confirm()),
                Action::make('retract')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('The launch stays in the log with the status "retracted" and stops counting.')
                    ->visible(fn (LaunchEvent $record) => $record->status !== LaunchEvent::RETRACTED)
                    ->action(fn (LaunchEvent $record) => $record->retract()),
                EditAction::make(),
            ]);
    }
}
