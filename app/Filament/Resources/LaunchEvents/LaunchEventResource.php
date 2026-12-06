<?php

namespace App\Filament\Resources\LaunchEvents;

use App\Filament\Resources\LaunchEvents\Pages\CreateLaunchEvent;
use App\Filament\Resources\LaunchEvents\Pages\EditLaunchEvent;
use App\Filament\Resources\LaunchEvents\Pages\ListLaunchEvents;
use App\Filament\Resources\LaunchEvents\Schemas\LaunchEventForm;
use App\Filament\Resources\LaunchEvents\Tables\LaunchEventsTable;
use App\Models\LaunchEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** The launch log: every North Korean missile launch or weapons test, with its sources. */
class LaunchEventResource extends Resource
{
    protected static ?string $model = LaunchEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $navigationLabel = 'Launches';

    protected static ?string $modelLabel = 'launch';

    protected static ?int $navigationSort = 5;

    public static function getNavigationBadge(): ?string
    {
        $reported = LaunchEvent::where('status', LaunchEvent::REPORTED)->count();

        return $reported > 0 ? (string) $reported : null;
    }

    public static function form(Schema $schema): Schema
    {
        return LaunchEventForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LaunchEventsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLaunchEvents::route('/'),
            'create' => CreateLaunchEvent::route('/create'),
            'edit' => EditLaunchEvent::route('/{record}/edit'),
        ];
    }
}
