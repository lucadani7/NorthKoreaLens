<?php

namespace Tests\Unit;

use App\Markets\PriceExtractor;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class PriceExtractorTest extends TestCase
{
    /**
     * @return list<array{date: string, place: string, item: string, price: int, sentence: string, flags: list<string>}>
     */
    private function extract(string $text, string $published = '2026-11-27'): array
    {
        return (new PriceExtractor)->extract($text, new DateTimeImmutable($published));
    }

    public function test_a_price_with_its_product_city_and_date(): void
    {
        $found = $this->extract('A kilogram of North Korean rice sold for 45,300 North Korean won at a market in Pyongyang on Nov. 22, according to Daily NK.');

        $this->assertCount(1, $found);
        $this->assertSame(['2026-11-22', 'pyongyang', 'rice', 45300, []], [$found[0]['date'], $found[0]['place'], $found[0]['item'], $found[0]['price'], $found[0]['flags']]);
    }

    public function test_exchange_rates(): void
    {
        $found = $this->extract('The market exchange rate in Pyongyang stood at 69,100 won to the dollar on Sept. 27, down 0.6%. The won-yuan rate in Sinuiju was 11,340 won on Oct. 11.');

        $this->assertSame(['usd', 69100, '2026-09-27'], [$found[0]['item'], $found[0]['price'], $found[0]['date']]);
        $this->assertSame(['cny', 'sinuiju', 11340], [$found[1]['item'], $found[1]['place'], $found[1]['price']]);
    }

    public function test_earlier_values_are_skipped(): void
    {
        $found = $this->extract('That was 9.9% lower than the previous survey\'s 50,300 won for rice in Pyongyang on Nov. 8.');

        $this->assertSame([], $found);
    }

    public function test_rough_figures_and_periods_are_skipped(): void
    {
        $found = $this->extract('Rice sold for 45,300 won in Pyongyang on Nov. 22. The dollar rate is still holding near its peak above 70,000 won, however. '
            .'In mid- to late October, before the new crop began circulating widely, rice prices in North Korean markets approached 52,000 won per kilogram, the highest level on record.');

        $this->assertCount(1, $found);
        $this->assertSame(45300, $found[0]['price']);
    }

    public function test_the_date_and_city_of_an_earlier_sentence_are_used_and_flagged(): void
    {
        $found = $this->extract('Rice sold for 45,300 won at a market in Pyongyang on Nov. 22. Corn sold for 13,700 won per kilogram, down 3.5%. In Sinuiju, a kilogram of rice fetched 43,700 won, up 7.4% from two weeks before.');

        $this->assertSame(['2026-11-22', 'pyongyang', 'corn'], [$found[1]['date'], $found[1]['place'], $found[1]['item']]);
        $this->assertSame(['date-from-context', 'place-from-context'], $found[1]['flags']);
        $this->assertSame(['sinuiju', ['date-from-context']], [$found[2]['place'], $found[2]['flags']]);
    }

    public function test_a_sentence_with_several_prices_is_flagged(): void
    {
        $found = $this->extract('Rice sold for 31,200 won per kilogram in Pyongyang as of July 5, an 18.3% drop from the 38,200 won recorded on June 21.', '2026-07-10');

        $this->assertSame([31200, ['several-prices']], [$found[0]['price'], $found[0]['flags']]);
    }

    public function test_a_date_after_the_article_belongs_to_the_year_before(): void
    {
        $found = $this->extract('Rice sold for 21,500 won in Pyongyang on Dec. 28.', '2027-01-08');

        $this->assertSame('2026-12-28', $found[0]['date']);
    }

    public function test_asiapress_survey_tables(): void
    {
        $found = $this->extract('ASIAPRESS conducts surveys in North Hamgyong and Ryanggang. '
            .'2025/3/14 | 2026/3/6 | 2026/3/13 | Gasoline | 19,000 →45,000 →64,000 '
            .'| Diesel | 16,700 →42,000 →62,000 | White rice | 8,700 →23,000 →24,000');

        $this->assertSame(
            ['gasoline', 'diesel', 'rice'],
            array_map(fn (array $row) => $row['item'], $found),
        );
        $this->assertSame(['2026-03-13', 'north-provinces', 64000], [
            $found[0]['date'],
            $found[0]['place'],
            $found[0]['price'],
        ]);
        $this->assertContains('survey-table', $found[0]['flags']);
    }
}
