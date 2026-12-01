<?php

namespace App\Http\Controllers;

use App\Data\MarketItemData;
use App\Data\MarketObservationData;
use App\Data\MarketPlaceData;
use App\Data\MarketSourceData;
use App\Data\PageData;
use App\Markets\MarketPrices;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Black market prices in North Korea: an introduction in Markdown (resources/content/pages/market-prices)
 * and the prices published by newsrooms with sources inside the country, each with its article.
 */
class MarketPricesController extends Controller
{
    public function __invoke(): Response
    {
        $locale = app()->getLocale();
        $prices = MarketPrices::current();

        return Inertia::render('market-prices', [
            'page' => PageData::load('market-prices', $locale),
            'items' => array_map(fn (array $item) => new MarketItemData((string) $item['key'], MarketPrices::name($item, $locale), (string) $item['unit']), $prices->list('items')),
            'places' => array_map(fn (array $place) => new MarketPlaceData((string) $place['key'], MarketPrices::name($place, $locale)), $prices->list('places')),
            'sources' => array_map(fn (array $source) => new MarketSourceData((string) $source['key'], (string) $source['name'], (string) $source['title'], (string) $source['url']), $prices->list('sources')),
            'observations' => array_map(fn (array $observation) => new MarketObservationData(
                (string) $observation['date'], (string) $observation['place'], (string) $observation['item'], (int) $observation['price'], (string) $observation['source'],
            ), $prices->observations()),
            // Highlighted in the sections column and the phone menu.
            'activeCategory' => 'market-prices',
        ]);
    }
}
