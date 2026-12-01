<?php

namespace App\Markets;

use App\Models\MarketPriceProposal;

/**
 * Black market prices in North Korea: database/data/market-prices/prices.json, plus the values
 * accepted in the admin panel (MarketPriceProposal, found by market-prices:scan). NK Lens cannot run
 * its own survey (independent journalism is not allowed in North Korea), so every value is a
 * figure published by a newsroom with sources inside the country, with a link to that article.
 *
 * {"items": [{"key": "rice", "unit": "kg", "names": {"en": "Rice", …}}],
 *  "places": [{"key": "pyongyang", "names": {…}}],
 *  "sources": [{"key": "dnk-2026-11-harvest", "name": "Daily NK", "title": "…", "url": "https://…"}],
 *  "observations": [{"date": "2026-11-22", "place": "pyongyang", "item": "rice", "price": 45300, "source": "dnk-2026-11-harvest"}]}
 *
 * Prices are in North Korean won: per kilogram for goods ("kg"), per unit for currencies ("usd", "cny").
 */
class MarketPrices
{
    public const UNITS = ['kg', 'usd', 'cny'];

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(private readonly array $data) {}

    public static function path(): string
    {
        return database_path('data/market-prices/prices.json');
    }

    public static function fromFile(?string $path = null): self
    {
        $path ??= self::path();
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return new self(is_array($data) ? $data : []);
    }

    /**
     * The file and the values accepted in the admin panel together: what the site shows.
     */
    public static function current(): self
    {
        $prices = self::fromFile();
        $accepted = MarketPriceProposal::query()->accepted()->get();

        if ($accepted->isEmpty()) {
            return $prices;
        }

        $data = $prices->data;

        foreach ($accepted as $proposal) {
            $key = "proposal-{$proposal->id}";
            $data['sources'][] = ['key' => $key, 'name' => $proposal->source_name, 'title' => $proposal->source_title, 'url' => $proposal->source_url];
            $data['observations'][] = [
                'date' => $proposal->date->toDateString(),
                'place' => $proposal->place,
                'item' => $proposal->item,
                'price' => $proposal->price,
                'source' => $key,
            ];
        }

        return new self($data);
    }

    /** Whether a value is already known for this day, place and item. */
    public function has(string $date, string $place, string $item): bool
    {
        foreach ($this->list('observations') as $observation) {
            if (($observation['date'] ?? null) === $date && ($observation['place'] ?? null) === $place && ($observation['item'] ?? null) === $item) {
                return true;
            }
        }

        return false;
    }

    /** The latest known price for a place and item before a day, to compare a new value with. */
    public function last(string $place, string $item, string $before): ?int
    {
        $last = null;

        foreach ($this->observations() as $observation) {
            if (($observation['place'] ?? null) === $place && ($observation['item'] ?? null) === $item && (string) ($observation['date'] ?? '') < $before) {
                $last = (int) $observation['price'];
            }
        }

        return $last;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function list(string $name): array
    {
        $values = $this->data[$name] ?? [];

        return is_array($values) ? array_values(array_filter($values, 'is_array')) : [];
    }

    /**
     * Observations in date order, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public function observations(): array
    {
        $observations = $this->list('observations');
        usort($observations, fn (array $a, array $b) => strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? '')));

        return $observations;
    }

    /**
     * A text in the given language, or in English when it has none.
     *
     * @param  array<string, mixed>  $entry
     */
    public static function name(array $entry, string $locale): string
    {
        $names = is_array($entry['names'] ?? null) ? $entry['names'] : [];

        return (string) ($names[$locale] ?? $names['en'] ?? $entry['key'] ?? '');
    }

    /**
     * What is wrong with the file, one message per problem: every item, place and source complete,
     * every observation with a valid date, a positive price and keys that exist.
     *
     * @param  list<string>  $locales
     * @return list<string>
     */
    public function problems(array $locales): array
    {
        $problems = [];
        /** @var array{items: array<string, true>, places: array<string, true>, sources: array<string, true>} $keys */
        $keys = ['items' => [], 'places' => [], 'sources' => []];

        foreach (['items', 'places'] as $list) {
            foreach ($this->list($list) as $entry) {
                $key = (string) ($entry['key'] ?? '');
                $keys[$list][$key] = true;

                if ($list === 'items' && ! in_array($entry['unit'] ?? null, self::UNITS, true)) {
                    $problems[] = "{$list}.{$key}: unknown unit, use one of ".implode(', ', self::UNITS).'.';
                }

                foreach ($locales as $locale) {
                    if (! is_string($entry['names'][$locale] ?? null) || trim($entry['names'][$locale]) === '') {
                        $problems[] = "{$list}.{$key}: the {$locale} name is missing.";
                    }
                }
            }
        }

        foreach ($this->list('sources') as $source) {
            $key = (string) ($source['key'] ?? '');
            $keys['sources'][$key] = true;

            foreach (['name', 'title'] as $field) {
                if (! is_string($source[$field] ?? null) || trim($source[$field]) === '') {
                    $problems[] = "sources.{$key}: the {$field} is missing.";
                }
            }

            if (preg_match('#\Ahttps://\S+\z#', (string) ($source['url'] ?? '')) !== 1) {
                $problems[] = "sources.{$key}: the address must start with https://.";
            }
        }

        $seen = [];

        foreach ($this->list('observations') as $index => $observation) {
            $date = (string) ($observation['date'] ?? '');
            $parts = explode('-', $date);
            $label = "observations.{$index} ({$date})";

            if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) !== 1 || ! checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
                $problems[] = "{$label}: the date must be YYYY-MM-DD.";
            }

            foreach (['item' => 'items', 'place' => 'places', 'source' => 'sources'] as $field => $list) {
                if (! isset($keys[$list][(string) ($observation[$field] ?? '')])) {
                    $problems[] = "{$label}: unknown {$field} \"".((string) ($observation[$field] ?? '')).'".';
                }
            }

            if (! is_int($observation['price'] ?? null) || $observation['price'] <= 0) {
                $problems[] = "{$label}: the price must be a whole number of won above 0.";
            }

            $id = implode('|', [$date, $observation['place'] ?? '', $observation['item'] ?? '', $observation['source'] ?? '']);

            if (isset($seen[$id])) {
                $problems[] = "{$label}: the same value from the same source is listed twice.";
            }

            $seen[$id] = true;
        }

        return $problems;
    }
}
