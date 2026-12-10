<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Tables\MapPlaceTable;
use App\Models\Category;
use App\Models\PostPlace;
use App\Models\User;
use App\Services\MapPlaces;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MapPlacesPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'map-places';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected string $view = 'filament.pages.map-places';

    public static function canAccess(): bool
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $user = $panel->auth()->user();

        return $user instanceof User && $user->canAccessPanel($panel);
    }

    public static function getNavigationLabel(): string
    {
        return __('Places on the map');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    public function table(Table $table): Table
    {
        return MapPlaceTable::configure($table, TextColumn::make('post.title')
            ->label(__('Article'))->searchable()->wrap()
            ->url(fn (PostPlace $record): ?string => $record->post === null
                ? null
                : PostResource::getUrl('edit', ['record' => $record->post, 'relation' => 'map-places'])))
            ->query(PostPlace::query()->with('post')->whereHas('post.category', fn ($query) => $query->where('slug', Category::DEFAULT)))
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('place')->label(__('Places on the map'))
                    ->options(array_map(fn (string $name) => __($name), MapPlaces::names())),
                SelectFilter::make('status')->label(__('Status'))->options(MapPlaceTable::statuses())
                    ->default(PostPlace::PENDING),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    $this->bulkDecision(true),
                    $this->bulkDecision(false),
                ]),
            ]);
    }

    private function bulkDecision(bool $confirmed): BulkAction
    {
        return BulkAction::make($confirmed ? 'confirmSelectedPlaces' : 'rejectSelectedPlaces')
            ->label($confirmed ? __('Confirm') : __('Reject'))
            ->color($confirmed ? 'success' : 'danger')
            ->icon($confirmed ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedXCircle)
            ->requiresConfirmation()
            ->fetchSelectedRecords(false)
            ->deselectRecordsAfterCompletion()
            ->action(function (BulkAction $action) use ($confirmed): void {
                abort_unless(static::canAccess(), 403);

                $action->getSelectedRecordsQuery()
                    ->where('status', PostPlace::PENDING)
                    ->update(['status' => $confirmed ? PostPlace::CONFIRMED : PostPlace::REJECTED]);
            });
    }
}
