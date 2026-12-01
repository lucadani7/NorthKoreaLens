<?php

namespace Tests\Unit;

use App\Calendar\IntercoreanCalendar;
use App\Editorial\PostLinter;
use Tests\TestCase;

class IntercoreanCalendarTest extends TestCase
{
    /** The South Korean holidays whose days off and substitutes are checked below. */
    private function calendar(): IntercoreanCalendar
    {
        $fixed = fn (string $key, int $month, int $day, array $off = []) => ['key' => $key, 'kind' => 'holiday', 'side' => 'south', 'rule' => ['type' => 'fixed', 'month' => $month, 'day' => $day], 'off' => $off];
        $weekend = fn (int $from, bool $overlap = true) => [['from' => 1949, 'substitute' => ['from' => $from, 'on' => 'weekend', 'overlap' => $overlap]]];

        return new IntercoreanCalendar([
            ['key' => 'seollal', 'kind' => 'holiday', 'side' => 'intercorean', 'rule' => ['type' => 'lunar', 'month' => 1, 'day' => 1], 'off' => [['from' => 1989, 'span' => [-1, 1], 'substitute' => ['from' => 2014, 'on' => 'sunday']]]],
            ['key' => 'chuseok', 'kind' => 'holiday', 'side' => 'intercorean', 'rule' => ['type' => 'lunar', 'month' => 8, 'day' => 15], 'off' => [['from' => 1986, 'span' => [-1, 1], 'substitute' => ['from' => 2014, 'on' => 'sunday']]]],
            ['key' => 'buddha', 'kind' => 'religious', 'side' => 'south', 'rule' => ['type' => 'lunar', 'month' => 4, 'day' => 8], 'off' => $weekend(2023, false)],
            $fixed('march-first', 3, 1, $weekend(2021)),
            $fixed('childrens-day', 5, 5, $weekend(2014)),
            $fixed('foundation-day', 10, 3, $weekend(2021)),
            $fixed('hangul-day', 10, 9, $weekend(2021)),
            $fixed('christmas', 12, 25, $weekend(2023, false)),
            ['key' => 'easter', 'kind' => 'religious', 'side' => 'south', 'rule' => ['type' => 'easter', 'offset' => 0]],
            ['key' => 'seokjeon', 'kind' => 'religious', 'side' => 'south', 'rule' => ['type' => 'lunar_stem', 'month' => 2, 'stem' => 'jeong']],
            ['key' => 'korean-war', 'kind' => 'event', 'side' => 'intercorean', 'date' => '1950-06-25'],
        ]);
    }

    /**
     * @return list<string>
     */
    private function datesOf(IntercoreanCalendar $calendar, string $key, int $year): array
    {
        foreach ($calendar->entries() as $entry) {
            if ($entry['key'] === $key) {
                return $calendar->datesOf($entry, $year);
            }
        }

        return [];
    }

    public function test_lunisolar_holidays_move_with_the_moon(): void
    {
        $calendar = $this->calendar();

        $this->assertSame(['2026-02-17'], $this->datesOf($calendar, 'seollal', 2026));
        // Korea's lunar New Year in 2027 falls a day after China's (6 February).
        $this->assertSame(['2027-02-07'], $this->datesOf($calendar, 'seollal', 2027));
        $this->assertSame(['2026-09-25'], $this->datesOf($calendar, 'chuseok', 2026));
        $this->assertSame(['2026-05-24'], $this->datesOf($calendar, 'buddha', 2026));
        // The first "jeong" day of the 2nd lunar month: the spring Seokjeon Daeje of 2026 was held on 24 March.
        $this->assertSame(['2026-03-24'], $this->datesOf($calendar, 'seokjeon', 2026));
    }

    public function test_easter_follows_the_gregorian_computus(): void
    {
        $this->assertSame('2025-04-20', IntercoreanCalendar::easter(2025));
        $this->assertSame('2026-04-05', IntercoreanCalendar::easter(2026));
        $this->assertSame('2027-03-28', IntercoreanCalendar::easter(2027));
    }

    public function test_south_korean_substitute_days_off(): void
    {
        $calendar = $this->calendar();
        $substitutes = function (string $key, int $year) use ($calendar) {
            foreach ($calendar->entries() as $entry) {
                if ($entry['key'] === $key) {
                    return $calendar->dayOff($entry, $year)['substitutes'] ?? [];
                }
            }

            return [];
        };

        // 1 March 2026 was a Sunday; Buddha's Birthday 2026, 24 May, too.
        $this->assertSame(['2026-03-02'], $substitutes('march-first', 2026));
        $this->assertSame(['2026-05-25'], $substitutes('buddha', 2026));
        // 3 October 2026 was a Saturday.
        $this->assertSame(['2026-10-05'], $substitutes('foundation-day', 2026));
        // In 2025, Children's Day and Buddha's Birthday fell on the same day: one substitute, 6 May.
        $this->assertSame(['2025-05-06'], $substitutes('childrens-day', 2025));
        $this->assertSame([], $substitutes('buddha', 2025));
        // Chuseok 2025 ran from Sunday 5 to Tuesday 7 October.
        $this->assertSame(['2025-10-08'], $substitutes('chuseok', 2025));
        // Seollal 2027 ran from Saturday 6 to Monday 8 February: only the Sunday counts.
        $this->assertSame(['2027-02-09'], $substitutes('seollal', 2027));
        $this->assertSame(['2027-10-04'], $substitutes('foundation-day', 2027));
        $this->assertSame(['2027-10-11'], $substitutes('hangul-day', 2027));
        $this->assertSame(['2027-12-27'], $substitutes('christmas', 2027));
        // Before the substitute system there were none.
        $this->assertSame([], $substitutes('march-first', 2020));
    }

    public function test_days_off_include_the_days_around_seollal(): void
    {
        $calendar = $this->calendar();
        $seollal = $calendar->entries()[0];

        $this->assertSame(['2026-02-16', '2026-02-17', '2026-02-18'], $calendar->dayOff($seollal, 2026)['dates']);
    }

    public function test_dates_show_the_lunisolar_date_up_to_1896_and_the_juche_year_from_1912_to_2024(): void
    {
        $hangul = IntercoreanCalendar::label('1446-10-09');
        $this->assertSame([9, 10, false, null], [$hangul['lunarMonth'], $hangul['lunarDay'], $hangul['lunarLeap'], $hangul['juche']]);

        // Korea adopted the Gregorian calendar on the 17th day of the 11th lunar month of 1895.
        $gregorian = IntercoreanCalendar::label('1896-01-01');
        $this->assertSame([11, 17], [$gregorian['lunarMonth'], $gregorian['lunarDay']]);

        $this->assertSame(39, IntercoreanCalendar::label('1950-06-25')['juche']);
        $this->assertSame(113, IntercoreanCalendar::label('2024-01-15')['juche']);

        foreach (['1905-11-17', '2025-01-01', '2026-12-01'] as $date) {
            $label = IntercoreanCalendar::label($date);
            $this->assertNull($label['lunarMonth'], $date);
            $this->assertNull($label['juche'], $date);
        }
    }

    public function test_events_come_back_on_their_anniversaries(): void
    {
        $calendar = $this->calendar();

        $this->assertSame([], $this->datesOf($calendar, 'korean-war', 1949));
        $this->assertTrue($calendar->on('1950-06-25')[0]['original']);
        $this->assertFalse($calendar->on('2026-06-25')[0]['original']);
    }

    public function test_the_next_day_with_something(): void
    {
        $next = $this->calendar()->next('2026-12-01');

        $this->assertSame('2026-12-25', $next['date']);
        $this->assertSame(24, $next['days']);
        $this->assertSame('christmas', $next['items'][0]['entry']['key']);
        // Over the end of the year.
        $this->assertSame('2027-02-07', $this->calendar()->next('2026-12-25')['date']);
    }

    public function test_the_calendar_file_follows_the_editorial_rules(): void
    {
        $linter = new PostLinter;
        $keys = [];

        foreach (IntercoreanCalendar::fromFile()->entries() as $entry) {
            $errors = array_filter($linter->lintCalendarEntry($entry), fn ($violation) => $violation->isError());
            $this->assertSame([], array_map(fn ($violation) => $violation->describe(), array_values($errors)), (string) $entry['key']);
            $keys[] = $entry['key'];
        }

        $this->assertSame($keys, array_values(array_unique($keys)), 'Every key must be unique.');
    }

    public function test_the_linter_flags_an_incomplete_entry(): void
    {
        $violations = (new PostLinter)->lintCalendarEntry([
            'key' => 'broken',
            'kind' => 'party',
            'side' => 'west',
            'names' => ['en' => 'Kim Il-sung\'s birthday'],
            'descriptions' => ['en' => 'A day.'],
        ]);
        $found = array_map(fn ($violation) => $violation->rule.' '.($violation->locale ?? '').' '.$violation->field, $violations);

        $this->assertContains('calendar-entry  kind', $found);
        $this->assertContains('calendar-entry  side', $found);
        $this->assertContains('calendar-entry  rule', $found);
        $this->assertContains('calendar-entry  sources', $found);
        $this->assertContains('calendar-entry ro names', $found);
        $this->assertContains('kim-hyphen en names', $found);
    }

    public function test_24_december_is_both_christmas_eve_and_kim_jong_suks_birthday(): void
    {
        $keys = array_map(fn (array $item) => $item['entry']['key'], IntercoreanCalendar::fromFile()->on('2026-12-24'));

        $this->assertContains('christmas-eve', $keys);
        $this->assertContains('kim-jong-suk-birthday', $keys);
    }
}
