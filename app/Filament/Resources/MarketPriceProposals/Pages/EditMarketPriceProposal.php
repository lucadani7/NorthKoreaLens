<?php

namespace App\Filament\Resources\MarketPriceProposals\Pages;

use App\Filament\Resources\MarketPriceProposals\MarketPriceProposalResource;
use Filament\Resources\Pages\EditRecord;

/** To correct a date, a city or a number the scan got wrong, before accepting it. */
class EditMarketPriceProposal extends EditRecord
{
    protected static string $resource = MarketPriceProposalResource::class;
}
