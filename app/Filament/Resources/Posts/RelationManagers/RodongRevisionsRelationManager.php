<?php

namespace App\Filament\Resources\Posts\RelationManagers;

use App\Enums\RodongChangeType;
use App\Models\Post;
use App\Models\RodongRevision;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class RodongRevisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'rodongRevisions';

    protected static ?string $title = 'RodongRewind';

    public function boot(): void
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $user = $panel->auth()->user();

        abort_unless($user instanceof User && $user->canAccessPanel($panel), 403);
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Post
            && parent::canViewForRecord($ownerRecord, $pageClass)
            && ($ownerRecord->rodongRevisions()->exists() || $ownerRecord->newQuery()->forRodongRewind()->whereKey($ownerRecord->getKey())->exists());
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('previous'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('checked_at')->label('Checked at')->dateTime('Y-m-d H:i:s T'),
                TextColumn::make('last_confirmed_at')->label('Last confirmed')->dateTime('Y-m-d H:i:s T')->placeholder('—'),
                TextColumn::make('status')->badge(),
                TextColumn::make('change_type')->label(__('Change type'))->badge()->placeholder('—'),
                TextColumn::make('title')->limit(80),
                TextColumn::make('error')->label('Failure')->wrap(),
            ])
            ->recordActions([
                Action::make('inspect')
                    ->label('View check')
                    ->modalContent(fn (RodongRevision $record) => view('filament.rodong-rewind.check', ['revision' => $record]))
                    ->modalSubmitAction(false),
                $this->reviewAction(true),
                $this->reviewAction(false),
                Action::make('editChangeType')
                    ->label(__('Edit change type'))
                    ->visible(fn (RodongRevision $record): bool => $record->status === RodongRevision::APPROVED)
                    ->fillForm(fn (RodongRevision $record): array => ['change_type' => $record->change_type?->value])
                    ->schema([$this->changeTypeSelect()])
                    ->action(fn (RodongRevision $record, array $data) => $record->changeClassification(
                        $data['change_type'] ?? null,
                    )),
            ]);
    }

    private function reviewAction(bool $approve): Action
    {
        $label = $approve ? 'Approve change' : 'Reject change';

        $schema = [Textarea::make('explanation')->label('Editorial explanation')->maxLength(4000)];
        if ($approve) {
            $schema[] = $this->changeTypeSelect();
        }

        return Action::make($approve ? 'approve' : 'reject')
            ->label($label)
            ->color($approve ? 'success' : 'danger')
            ->visible(fn (RodongRevision $record): bool => $record->status === RodongRevision::PENDING)
            ->modalHeading($label)
            ->modalContent(fn (RodongRevision $record) => view('filament.rodong-rewind.check', ['revision' => $record]))
            ->schema($schema)
            ->action(fn (RodongRevision $record, array $data) => $record->review(
                $approve,
                $data['explanation'] ?? null,
                $data['change_type'] ?? null,
            ));
    }

    private function changeTypeSelect(): Select
    {
        return Select::make('change_type')
            ->label(__('Change type'))
            ->options(RodongChangeType::class)
            ->rules([Rule::enum(RodongChangeType::class)]);
    }
}
