<?php

namespace App\Filament\Resources\MarketPriceProposals;

use App\Filament\Resources\MarketPriceProposals\Pages\EditMarketPriceProposal;
use App\Filament\Resources\MarketPriceProposals\Pages\ListMarketPriceProposals;
use App\Filament\Resources\MarketPriceProposals\Schemas\MarketPriceProposalForm;
use App\Filament\Resources\MarketPriceProposals\Tables\MarketPriceProposalsTable;
use App\Models\MarketPriceProposal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** Black market prices found by market-prices:scan, to accept or reject before they reach the site. */
class MarketPriceProposalResource extends Resource
{
    protected static ?string $model = MarketPriceProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Market prices';

    protected static ?string $modelLabel = 'market price';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $pending = MarketPriceProposal::where('status', MarketPriceProposal::PENDING)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function form(Schema $schema): Schema
    {
        return MarketPriceProposalForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MarketPriceProposalsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketPriceProposals::route('/'),
            'edit' => EditMarketPriceProposal::route('/{record}/edit'),
        ];
    }
}
