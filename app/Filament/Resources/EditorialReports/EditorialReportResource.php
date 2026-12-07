<?php

namespace App\Filament\Resources\EditorialReports;

use App\Filament\Resources\EditorialReports\Pages\ListEditorialReports;
use App\Filament\Resources\EditorialReports\Tables\EditorialReportsTable;
use App\Models\EditorialReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EditorialReportResource extends Resource
{
    protected static ?string $model = EditorialReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Editorial reports';

    protected static ?string $modelLabel = 'editorial report';

    protected static ?int $navigationSort = 6;

    public static function getNavigationBadge(): ?string
    {
        $pending = EditorialReport::where('status', EditorialReport::PENDING)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return EditorialReportsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEditorialReports::route('/'),
        ];
    }
}
