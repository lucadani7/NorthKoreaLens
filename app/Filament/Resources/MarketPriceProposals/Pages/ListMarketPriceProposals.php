<?php

namespace App\Filament\Resources\MarketPriceProposals\Pages;

use App\Filament\Resources\MarketPriceProposals\MarketPriceProposalResource;
use Filament\Resources\Pages\ListRecords;

class ListMarketPriceProposals extends ListRecords
{
    protected static string $resource = MarketPriceProposalResource::class;

    public function getSubheading(): string
    {
        return 'Accept a price only if its sentence says that this product cost this much in this place on this date. '
            .'Reject earlier values ("up from…"), averages, ranges and prices of something else. '
            .'Orange flags mean: read the sentence and the article before deciding; fix the date or the city with Edit if needed.';
    }
}
