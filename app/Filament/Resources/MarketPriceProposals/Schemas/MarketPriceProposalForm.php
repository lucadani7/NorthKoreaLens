<?php

namespace App\Filament\Resources\MarketPriceProposals\Schemas;

use App\Markets\MarketPrices;
use App\Models\MarketPriceProposal;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MarketPriceProposalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('sentence')
                ->label('Sentence in the article')
                ->disabled()
                ->rows(3)
                ->columnSpanFull(),
            DatePicker::make('date')
                ->label('Survey date')
                ->required(),
            Select::make('place')
                ->options(self::options('places'))
                ->required(),
            Select::make('item')
                ->options(self::options('items'))
                ->required(),
            TextInput::make('price')
                ->label('Price (won)')
                ->numeric()
                ->minValue(1)
                ->required(),
            Select::make('status')
                ->options([
                    MarketPriceProposal::PENDING => 'Pending',
                    MarketPriceProposal::ACCEPTED => 'Accepted',
                    MarketPriceProposal::REJECTED => 'Rejected',
                ])
                ->required(),
            TextInput::make('source_url')
                ->label('Article')
                ->disabled()
                ->columnSpanFull(),
        ]);
    }

    /**
     * The places or items of the data file, by key, with their English names.
     *
     * @return array<string, string>
     */
    public static function options(string $list): array
    {
        $options = [];

        foreach (MarketPrices::fromFile()->list($list) as $entry) {
            $options[(string) $entry['key']] = MarketPrices::name($entry, 'en');
        }

        return $options;
    }
}
