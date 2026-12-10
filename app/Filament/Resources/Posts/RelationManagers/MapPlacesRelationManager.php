<?php

namespace App\Filament\Resources\Posts\RelationManagers;

use App\Filament\Tables\MapPlaceTable;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostPlace;
use App\Models\User;
use App\Services\MapPlaces;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class MapPlacesRelationManager extends RelationManager
{
    protected static string $relationship = 'mapPlaces';

    protected static ?bool $isLazyLoaded = false;

    public function boot(): void
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $user = $panel->auth()->user();

        abort_unless($user instanceof User && $user->canAccessPanel($panel), 403);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Places on the map');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Post && $ownerRecord->category->slug === Category::DEFAULT
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        $names = array_map(fn (string $name) => __($name), MapPlaces::names());

        return MapPlaceTable::configure($table)
            ->heading(__('Places on the map'))
            ->headerActions([
                Action::make('addPlaces')
                    ->label(__('Add places'))
                    ->schema([
                        Select::make('places')->label(__('Places on the map'))->multiple()->required()
                            ->options($names)->nestedRecursiveRules([Rule::in(array_keys($names))]),
                    ])
                    ->action(function (array $data): void {
                        $post = $this->getOwnerRecord();
                        abort_unless($post instanceof Post && $post->category->slug === Category::DEFAULT, 403);

                        $rows = array_map(fn (string $place) => [
                            'post_id' => $post->id,
                            'place' => $place,
                            'status' => PostPlace::CONFIRMED,
                        ], array_unique($data['places']));

                        PostPlace::upsert($rows, ['post_id', 'place'], ['status']);
                    }),
            ]);
    }
}
