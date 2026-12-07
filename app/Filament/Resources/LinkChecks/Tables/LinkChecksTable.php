<?php

namespace App\Filament\Resources\LinkChecks\Tables;

use App\Links\LinkResult;
use App\Models\LinkCheck;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class LinkChecksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        LinkResult::DEAD => 'danger',
                        LinkResult::UNREACHABLE => 'warning',
                        LinkResult::MOVED => 'info',
                        LinkResult::OK => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('url')
                    ->label('Address')
                    ->searchable()
                    ->wrap()
                    ->width('26rem')
                    ->limit(90)
                    ->url(fn (LinkCheck $record) => $record->url, shouldOpenInNewTab: true),
                TextColumn::make('http_status')
                    ->label('Answer')
                    ->state(fn (LinkCheck $record) => $record->http_status ?? $record->error)
                    ->description(fn (LinkCheck $record) => $record->http_status !== null ? $record->error : null),
                TextColumn::make('final_url')
                    ->label('Now leads to')
                    ->limit(60)
                    ->placeholder('–'),
                TextColumn::make('failures')
                    ->label('Runs in a row')
                    ->sortable(),
                TextColumn::make('used_in')
                    ->label('Used in')
                    ->listWithLineBreaks()
                    ->wrap(),
                TextColumn::make('failing_since')
                    ->label('Failing since')
                    ->date()
                    ->placeholder('–')
                    ->sortable(),
                TextColumn::make('checked_at')
                    ->label('Checked')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('failures', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        LinkResult::DEAD => 'Dead',
                        LinkResult::UNREACHABLE => 'Unreachable',
                        LinkResult::MOVED => 'Moved',
                        LinkResult::BLOCKED => 'Blocked (refuses robots)',
                        LinkResult::OK => 'Working',
                    ])
                    ->multiple()
                    ->default([LinkResult::DEAD, LinkResult::UNREACHABLE]),
            ])
            ->recordActions([
                DeleteAction::make()->label('Forget'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Forget'),
                ]),
            ]);
    }
}
