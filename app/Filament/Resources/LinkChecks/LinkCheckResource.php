<?php

namespace App\Filament\Resources\LinkChecks;

use App\Filament\Resources\LinkChecks\Pages\ListLinkChecks;
use App\Filament\Resources\LinkChecks\Tables\LinkChecksTable;
use App\Links\LinkResult;
use App\Models\LinkCheck;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** What the weekly link check (links:check) found at the external addresses of the site. Read-only. */
class LinkCheckResource extends Resource
{
    protected static ?string $model = LinkCheck::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?string $navigationLabel = 'Dead links';

    protected static ?string $modelLabel = 'link';

    protected static ?int $navigationSort = 6;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $problems = LinkCheck::whereIn('status', [LinkResult::DEAD, LinkResult::UNREACHABLE])->count();

        return $problems > 0 ? (string) $problems : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return LinkChecksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLinkChecks::route('/'),
        ];
    }
}
