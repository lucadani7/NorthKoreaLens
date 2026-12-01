<?php

namespace App\Markets;

use DateTimeImmutable;

/**
 * Finds black market prices in the text of a market report, such as Daily NK's survey articles:
 * "A kilogram of rice sold for 45,300 North Korean won at a market in Pyongyang on Nov. 22".
 *
 * It only proposes values; a person accepts or rejects each one in the admin panel. Every
 * proposal keeps the sentence it came from and the reasons to look twice ("flags"):
 * - date-from-context: the sentence has no date; the last date mentioned before it was used;
 * - place-from-context: the sentence names no city; the last one mentioned before it was used;
 * - several-prices: the sentence has more than one price in won;
 * - several-items: the sentence names more than one product or currency.
 * Prices that follow "from", "than", "previous" or "earlier" are earlier values and are skipped, and
 * so are rough figures ("above 70,000 won", "approached 52,000 won") and sentences about a period
 * ("in late October") with no day.
 */
class PriceExtractor
{
    /** Words for each item, as they appear in English reports. */
    private const ITEMS = [
        'rice' => '/\brice\b/i',
        'corn' => '/\b(?:corn|maize)\b/i',
        'gasoline' => '/\b(?:gasoline|petrol)\b/i',
        'diesel' => '/\bdiesel\b/i',
        'usd' => '/\b(?:dollars?|USD)\b/i',
        'cny' => '/\b(?:yuan|RMB|CNY)\b/i',
    ];

    private const PLACES = [
        'pyongyang' => '/\bPyongyang\b/',
        'sinuiju' => '/\bSinuiju\b/',
        'hyesan' => '/\bHyesan\b/',
    ];

    private const MONTHS = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6,
        'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12,
    ];

    private const DATE = '/\b(Jan(?:uary)?|Feb(?:ruary)?|Mar(?:ch)?|Apr(?:il)?|May|June?|July?|Aug(?:ust)?|Sept?(?:ember)?|Oct(?:ober)?|Nov(?:ember)?|Dec(?:ember)?)\.?\s+(\d{1,2})(?:st|nd|rd|th)?(?:,?\s+(\d{4}))?\b/';

    private const PRICE = '/(?<![\d,.])(\d{1,3}(?:,\d{3})+|\d{4,6})\s+(?:North\s+Korean\s+)?won\b/i';

    /** Words right before a number that make it an earlier value, not the new one. */
    private const EARLIER = '/\b(?:from|than|previous|previously|earlier|compared\s+(?:to|with)|last)\b[^.]{0,25}$/i';

    /** Words right before a number that make it a rough figure ("near its peak above 70,000 won"), not a survey value. */
    private const ROUGH = '/\b(?:above|over|below|under|near|nearly|around|about|almost|approached|approaching|approximately|roughly|more\s+than|less\s+than|close\s+to|topped|exceeded|surpassed|passed|broke|reached\s+as\s+much\s+as)\s+(?:the\s+)?$/i';

    /** A month without a day ("in late October") means a period, not a survey date. */
    private const PERIOD = '/\b(?:early|mid|late|mid-\s*to\s+late|end\s+of|beginning\s+of)[\s-]+(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\b/i';

    /**
     * @return list<array{date: string, place: string, item: string, price: int, sentence: string, flags: list<string>}>
     */
    public function extract(string $text, DateTimeImmutable $published): array
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5)));
        // Split after a full stop, not after "Nov." or "Sept." and not inside "0.6".
        $sentences = preg_split('/(?<![A-Z][a-z]\.)(?<![A-Z][a-z]{2}\.)(?<=[.!?])\s+(?=[A-Z"“])/u', $text) ?: [];
        $found = [];
        $lastDate = null;
        $lastPlace = null;

        foreach ($sentences as $sentence) {
            $dates = $this->dates($sentence, $published);
            $places = $this->matches(self::PLACES, $sentence);
            $items = $this->matches(self::ITEMS, $sentence);
            preg_match_all(self::PRICE, $sentence, $prices, PREG_OFFSET_CAPTURE);
            $current = array_values(array_filter($prices[1], fn (array $price) => preg_match(self::EARLIER, substr($sentence, 0, $price[1])) !== 1
                && preg_match(self::ROUGH, substr($sentence, 0, $price[1])) !== 1));

            // A sentence about a period ("in late October") gives no survey date: skip it rather than guess one.
            if ($dates === [] && preg_match(self::PERIOD, $sentence) === 1) {
                $current = [];
            }

            if ($current !== [] && $items !== []) {
                [$number, $offset] = $current[0];
                $flags = [];

                $date = $dates[0] ?? $lastDate;
                if ($dates === []) {
                    $flags[] = 'date-from-context';
                }

                $place = $this->closest($places, $offset) ?? $lastPlace;
                if ($places === []) {
                    $flags[] = 'place-from-context';
                }

                if (count($prices[1]) > 1) {
                    $flags[] = 'several-prices';
                }

                if (count($items) > 1) {
                    $flags[] = 'several-items';
                }

                $item = $this->closest($items, $offset);

                if ($date !== null && $place !== null && $item !== null) {
                    $found[] = [
                        'date' => $date,
                        'place' => $place,
                        'item' => $item,
                        'price' => (int) str_replace(',', '', $number),
                        'sentence' => $sentence,
                        'flags' => $flags,
                    ];
                }
            }

            $lastDate = $dates[0] ?? $lastDate;
            $lastPlace = $places === [] ? $lastPlace : (string) array_key_first($places);
        }

        return $found;
    }

    /**
     * The dates in a sentence, as YYYY-MM-DD: the year is the article's, or the one before when
     * the day would otherwise come after the article.
     *
     * @return list<string>
     */
    private function dates(string $sentence, DateTimeImmutable $published): array
    {
        preg_match_all(self::DATE, $sentence, $matches, PREG_SET_ORDER);
        $dates = [];

        foreach ($matches as $match) {
            $month = self::MONTHS[strtolower(substr($match[1], 0, 3))];
            $day = (int) $match[2];
            // The year group is left out of the match when the text gives no year.
            $hasYear = isset($match[3]);
            $year = $hasYear ? (int) $match[3] : (int) $published->format('Y');

            if (! $hasYear) {
                $candidate = sprintf('%04d-%02d-%02d', $year, $month, $day);
                $year = $candidate > $published->format('Y-m-d') ? $year - 1 : $year;
            }

            if (checkdate($month, $day, $year)) {
                $dates[] = sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        return $dates;
    }

    /**
     * Each key whose pattern appears in the text, with the offsets where it does.
     *
     * @param  array<string, string>  $patterns
     * @return array<string, list<int>>
     */
    private function matches(array $patterns, string $text): array
    {
        $found = [];

        foreach ($patterns as $key => $pattern) {
            if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE) > 0) {
                $found[$key] = array_map(fn (array $match) => (int) $match[1], $matches[0]);
            }
        }

        return $found;
    }

    /**
     * The key mentioned nearest to an offset.
     *
     * @param  array<string, list<int>>  $matches
     */
    private function closest(array $matches, int $offset): ?string
    {
        $best = null;
        $distance = PHP_INT_MAX;

        foreach ($matches as $key => $offsets) {
            foreach ($offsets as $position) {
                if (abs($position - $offset) < $distance) {
                    $distance = abs($position - $offset);
                    $best = $key;
                }
            }
        }

        return $best;
    }
}
