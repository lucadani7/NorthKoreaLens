<?php

namespace App\Filament\Resources\EditorialReports\Tables;

use App\Models\EditorialReport;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class EditorialReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => EditorialReport::CATEGORIES[$state] ?? $state)
                    ->color('info'),
                TextColumn::make('subject')
                    ->label('Article / page')
                    ->state(function (EditorialReport $record): string {
                        $post = $record->getRelationValue('post');
                        $title = $post instanceof Post ? $post->title : null;

                        return $title ?? $record->page_url ?? 'General report';
                    })
                    ->description(fn (EditorialReport $record) => $record->post !== null ? $record->page_url : null)
                    ->wrap(),
                TextColumn::make('description')
                    ->label('Report')
                    ->limit(180)
                    ->wrap(),
                TextColumn::make('excerpt')
                    ->limit(120)
                    ->wrap()
                    ->placeholder('No excerpt'),
                TextColumn::make('reporter_email')
                    ->label('Reply email')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('Not provided'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        EditorialReport::ACCEPTED => 'success',
                        EditorialReport::REJECTED => 'danger',
                        default => 'warning',
                    }),
                IconColumn::make('is_public')
                    ->label('Public')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options(EditorialReport::STATUSES)
                    ->default(EditorialReport::PENDING),
            ])
            ->recordActions([
                Action::make('accept')
                    ->label('Accept')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (EditorialReport $record) => $record->status !== EditorialReport::ACCEPTED)
                    ->schema([
                        Textarea::make('admin_note')
                            ->label('Optional public clarification')
                            ->maxLength(2000),
                        Toggle::make('is_public')
                            ->label('Include in the public journal')
                            ->default(true),
                    ])
                    ->action(function (EditorialReport $record, array $data): void {
                        abort_unless(Auth::check(), 403);

                        $record->accept(
                            reviewedBy: (int) Auth::id(),
                            adminNote: $data['admin_note'] ?? null,
                            isPublic: (bool) ($data['is_public'] ?? true),
                        );
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (EditorialReport $record) => $record->status !== EditorialReport::REJECTED)
                    ->schema([
                        Textarea::make('admin_reason')
                            ->label('Reason shown in the public journal')
                            ->helperText('Required. Explain why the report was not accepted.')
                            ->required()
                            ->maxLength(2000),
                        Toggle::make('is_public')
                            ->label('Include in the public journal')
                            ->default(true),
                    ])
                    ->action(function (EditorialReport $record, array $data): void {
                        abort_unless(Auth::check(), 403);

                        $record->reject(
                            adminReason: (string) ($data['admin_reason'] ?? ''),
                            reviewedBy: (int) Auth::id(),
                            isPublic: (bool) ($data['is_public'] ?? true),
                        );
                    }),
            ]);
    }
}
