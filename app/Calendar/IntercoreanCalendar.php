<?php

namespace App\Calendar;

use DateTimeImmutable;
use DateTimeZone;
use IntlCalendar;

/**
 * The Intercorean Calendar: holidays, religious days and historical events of the Korean
 * Peninsula, read from database/data/calendar/calendar.json and worked out for any year.
 *
 * Holidays follow a rule rather than a date, so every year is computed, never typed in:
 * - "fixed": the same Gregorian day every year (9 September);
 * - "lunar": a day of the Korean lunisolar calendar (Chuseok, the 15th day of the 8th month);
 * - "lunar_stem": the first day of a lunar month with a given heavenly stem (Seokjeon Daeje);
 * - "easter": Easter Sunday plus an offset in days;
 * - "islamic": a day of the Islamic calendar (Eid al-Fitr, the 1st day of the 10th month).
 * Events have a date, and their anniversaries come back every year.
 *
 * The lunisolar dates come from ICU's Korean calendar ("dangi"), computed for Seoul. Dates are
 * handled in the proleptic Gregorian calendar, so 9 October 1446 is not turned into a Julian date.
 *
 * "off" lists the periods in which a holiday is a day off by law in South Korea, with the days
 * around it ("span", e.g. the day before and after Seollal) and the substitute day off it gets
 * when it falls on a weekend ("weekend") or only on a Sunday ("sunday"), or on another holiday
 * (unless "overlap" is false).
 */
class IntercoreanCalendar
{
    public const KINDS = ['holiday', 'religious', 'event'];

    public const SIDES = ['north', 'south', 'intercorean'];

    public const RULES = ['fixed', 'lunar', 'lunar_stem', 'easter', 'islamic'];

    /** The years the calendar can show. */
    public const FIRST_YEAR = 1900;

    public const LAST_YEAR = 2100;

    /** The Korean Peninsula's time zone: Seoul and Pyongyang have shared it again since 2018. */
    public const TIME_ZONE = 'Asia/Seoul';

    /** Dates up to this year also show the lunisolar date: Korea adopted the Gregorian calendar on 1 January 1896. */
    public const LUNAR_UNTIL = 1896;

    /** Dates in these years also show the Juche year, which North Korea used until 2024 and counted from 1912. */
    public const JUCHE_FROM = 1912;

    public const JUCHE_UNTIL = 2024;

    /** The heavenly stems, in order; Seokjeon Daeje falls on a "jeong" (丁) day. */
    private const STEMS = ['gap', 'eul', 'byeong', 'jeong', 'mu', 'gi', 'gyeong', 'sin', 'im', 'gye'];

    /** @var array<int, array<string, list<array{entry: array<string, mixed>, date: string, original: bool}>>> */
    private array $years = [];

    /** @var array<int, array<string, array{dates: list<string>, substitutes: list<string>}>> */
    private array $daysOff = [];

    /** @var array<int, array<string, list<string>>> Lunisolar dates by Gregorian year, shared by every instance. */
    private static array $lunarDays = [];

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    public function __construct(private readonly array $entries) {}

    public static function path(): string
    {
        return database_path('data/calendar/calendar.json');
    }

    public static function fromFile(?string $path = null): self
    {
        $path ??= self::path();
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $entries = is_array($data) && is_array($data['entries'] ?? null) ? $data['entries'] : [];

        return new self(array_values(array_filter($entries, 'is_array')));
    }

    /** @return list<array<string, mixed>> */
    public function entries(): array
    {
        return $this->entries;
    }

    public static function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::TIME_ZONE)))->format('Y-m-d');
    }

    /**
     * Everything that falls in a year, by date ("2026-09-25" => [...]), dates in order.
     * An event shows on its anniversaries; "original" marks the year it happened.
     *
     * @return array<string, list<array{entry: array<string, mixed>, date: string, original: bool}>>
     */
    public function year(int $year): array
    {
        if (isset($this->years[$year])) {
            return $this->years[$year];
        }

        $days = [];

        foreach ($this->entries as $entry) {
            foreach ($this->datesOf($entry, $year) as $date) {
                $original = ($entry['kind'] ?? null) === 'event' && $date === ($entry['date'] ?? null);
                $days[$date][] = ['entry' => $entry, 'date' => $date, 'original' => $original];
            }
        }

        ksort($days);

        return $this->years[$year] = $days;
    }

    /**
     * What falls on one day.
     *
     * @return list<array{entry: array<string, mixed>, date: string, original: bool}>
     */
    public function on(string $date): array
    {
        return $this->year((int) substr($date, 0, 4))[$date] ?? [];
    }

    /**
     * The first day after the given one that has something, within about a year.
     *
     * @return array{date: string, days: int, items: list<array{entry: array<string, mixed>, date: string, original: bool}>}|null
     */
    public function next(string $after): ?array
    {
        $year = (int) substr($after, 0, 4);

        foreach ([$year, $year + 1] as $candidate) {
            if ($candidate > self::LAST_YEAR) {
                break;
            }

            foreach ($this->year($candidate) as $date => $items) {
                if ($date > $after) {
                    return ['date' => $date, 'days' => self::daysBetween($after, $date), 'items' => $items];
                }
            }
        }

        return null;
    }

    /**
     * The South Korean days off of an entry in a year: the holiday with its span, and any
     * substitute days it earns.
     *
     * @param  array<string, mixed>  $entry
     * @return array{dates: list<string>, substitutes: list<string>}|null
     */
    public function dayOff(array $entry, int $year): ?array
    {
        return $this->daysOffIn($year)[(string) ($entry['key'] ?? '')] ?? null;
    }

    /**
     * The date shown with a day: the lunisolar date up to 1896, the Juche year from 1912 to 2024.
     *
     * @return array{date: string, lunarMonth: int|null, lunarDay: int|null, lunarLeap: bool, juche: int|null}
     */
    public static function label(string $date): array
    {
        $year = (int) substr($date, 0, 4);
        $lunar = $year <= self::LUNAR_UNTIL ? self::toLunar($date) : null;

        return [
            'date' => $date,
            'lunarMonth' => $lunar['month'] ?? null,
            'lunarDay' => $lunar['day'] ?? null,
            'lunarLeap' => (bool) ($lunar['leap'] ?? false),
            'juche' => $year >= self::JUCHE_FROM && $year <= self::JUCHE_UNTIL ? $year - 1911 : null,
        ];
    }

    /**
     * The Korean lunisolar date of a Gregorian day: the month, the day and whether the month is
     * a leap (intercalary) one. Only these fields are read from ICU; how it numbers the lunar
     * year differs between ICU versions.
     *
     * @return array{month: int, day: int, leap: bool}|null
     */
    public static function toLunar(string $date): ?array
    {
        $calendar = self::dangi();

        if ($calendar === null) {
            return null;
        }

        // Noon in Seoul, well inside the day.
        $calendar->setTime(self::millis($date) + 3 * 3600 * 1000);

        return [
            'month' => (int) $calendar->get(IntlCalendar::FIELD_MONTH) + 1,
            'day' => (int) $calendar->get(IntlCalendar::FIELD_DAY_OF_MONTH),
            'leap' => (int) $calendar->get(IntlCalendar::FIELD_IS_LEAP_MONTH) === 1,
        ];
    }

    /**
     * The Gregorian days of a year that have a given lunisolar date (not in a leap month): one
     * for most dates, two for some in the 11th and 12th months, which come back in December.
     *
     * @return list<string>
     */
    public static function fromLunar(int $year, int $month, int $day): array
    {
        return self::lunarDays($year)["{$month}-{$day}"] ?? [];
    }

    /**
     * Every day of a Gregorian year by its lunisolar date ("8-15" => ["2026-09-25"]), worked out
     * day by day so the lunar year never has to be named.
     *
     * @return array<string, list<string>>
     */
    private static function lunarDays(int $year): array
    {
        if (isset(self::$lunarDays[$year])) {
            return self::$lunarDays[$year];
        }

        $days = [];
        $date = "{$year}-01-01";

        while (str_starts_with($date, (string) $year)) {
            $lunar = self::toLunar($date);

            if ($lunar === null) {
                break;
            }

            if (! $lunar['leap']) {
                $days["{$lunar['month']}-{$lunar['day']}"][] = $date;
            }

            $date = self::addDays($date, 1);
        }

        return self::$lunarDays[$year] = $days;
    }

    /** Easter Sunday in the Gregorian calendar (the anonymous Gregorian algorithm). */
    public static function easter(int $year): string
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    /** The heavenly stem of a day: 0 for "gap" (甲) … 3 for "jeong" (丁) … 9 for "gye" (癸). */
    public static function stem(string $date): int
    {
        // Julian Day Number of the date; 1 January 2000 (JDN 2451545) was a "mu" (戊) day.
        $jdn = intdiv(self::millis($date), 86_400_000) + 2_440_588;

        return ($jdn + 9) % 10;
    }

    public static function daysBetween(string $from, string $to): int
    {
        return intdiv(self::millis($to) - self::millis($from), 86_400_000);
    }

    public static function addDays(string $date, int $days): string
    {
        return self::dateOf(self::millis($date) + $days * 86_400_000, 'UTC');
    }

    /** 1 for Monday … 7 for Sunday. */
    public static function weekday(string $date): int
    {
        return (int) (new DateTimeImmutable($date, new DateTimeZone('UTC')))->format('N');
    }

    /**
     * The days an entry falls on in a year.
     *
     * @param  array<string, mixed>  $entry
     * @return list<string>
     */
    public function datesOf(array $entry, int $year): array
    {
        if ($year < (int) ($entry['since'] ?? PHP_INT_MIN) || $year > (int) ($entry['until'] ?? PHP_INT_MAX)) {
            return [];
        }

        if (($entry['kind'] ?? null) === 'event') {
            $date = (string) ($entry['date'] ?? '');

            if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $date, $match) !== 1 || $year < (int) $match[1]) {
                return [];
            }

            return checkdate((int) $match[2], (int) $match[3], $year) ? [sprintf('%04d-%s-%s', $year, $match[2], $match[3])] : [];
        }

        $rule = is_array($entry['rule'] ?? null) ? $entry['rule'] : [];
        $month = (int) ($rule['month'] ?? 0);
        $day = (int) ($rule['day'] ?? 0);

        $dates = match ($rule['type'] ?? null) {
            'fixed' => checkdate($month, $day, $year) ? [sprintf('%04d-%02d-%02d', $year, $month, $day)] : [],
            'lunar' => self::fromLunar($year, $month, $day),
            'lunar_stem' => [self::firstStemDay($year, $month, (string) ($rule['stem'] ?? 'jeong'))],
            'easter' => [self::addDays(self::easter($year), (int) ($rule['offset'] ?? 0))],
            'islamic' => self::islamicDates($year, $month, $day),
            default => [],
        };

        return array_values(array_filter($dates, fn (?string $date) => $date !== null && str_starts_with($date, (string) $year)));
    }

    /**
     * Every South Korean day off in a year, by entry key, with the substitute days, following the
     * Public Holidays regulations: Seollal and Chuseok get a substitute when a day falls on a
     * Sunday or on another holiday; most others when they fall on a Saturday, a Sunday or another
     * holiday. The substitute is the first following day that is neither a weekend nor a holiday.
     *
     * @return array<string, array{dates: list<string>, substitutes: list<string>}>
     */
    private function daysOffIn(int $year): array
    {
        if (isset($this->daysOff[$year])) {
            return $this->daysOff[$year];
        }

        $periods = [];
        $taken = [];

        foreach ($this->entries as $entry) {
            $period = self::offPeriod($entry, $year);

            if ($period === null) {
                continue;
            }

            foreach ($this->datesOf($entry, $year) as $date) {
                $span = (array) ($period['span'] ?? [0, 0]);
                $dates = [];

                for ($offset = (int) ($span[0] ?? 0); $offset <= (int) ($span[1] ?? 0); $offset++) {
                    $dates[] = self::addDays($date, $offset);
                }

                $periods[] = ['entry' => $entry, 'dates' => $dates, 'period' => $period];

                foreach ($dates as $day) {
                    $taken[$day][] = (string) ($entry['key'] ?? '');
                }
            }
        }

        usort($periods, fn (array $a, array $b) => $a['dates'][0] <=> $b['dates'][0]);
        $result = [];

        foreach ($periods as $item) {
            $key = (string) ($item['entry']['key'] ?? '');
            $substitute = is_array($item['period']['substitute'] ?? null) ? $item['period']['substitute'] : null;
            $substitutes = [];

            if ($substitute !== null && $year >= (int) ($substitute['from'] ?? PHP_INT_MAX)) {
                $triggers = 0;

                foreach ($item['dates'] as $day) {
                    $weekday = self::weekday($day);
                    $weekend = ($substitute['on'] ?? 'weekend') === 'sunday' ? $weekday === 7 : $weekday >= 6;
                    // Buddha's Birthday and Christmas get a substitute for weekends only.
                    $shared = ($substitute['overlap'] ?? true) && count($taken[$day] ?? []) > 1;

                    if ($weekend || $shared) {
                        $triggers++;
                    }
                }

                $candidate = end($item['dates']);

                while ($triggers > 0) {
                    $candidate = self::addDays((string) $candidate, 1);

                    if (self::weekday($candidate) < 6 && ! isset($taken[$candidate])) {
                        $substitutes[] = $candidate;
                        $taken[$candidate][] = $key;
                        $triggers--;
                    }
                }
            }

            $result[$key] = [
                'dates' => [...($result[$key]['dates'] ?? []), ...$item['dates']],
                'substitutes' => [...($result[$key]['substitutes'] ?? []), ...$substitutes],
            ];
        }

        return $this->daysOff[$year] = $result;
    }

    /**
     * The period of "off" that covers a year, if any.
     *
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>|null
     */
    private static function offPeriod(array $entry, int $year): ?array
    {
        foreach ((array) ($entry['off'] ?? []) as $period) {
            if (is_array($period) && $year >= (int) ($period['from'] ?? PHP_INT_MAX) && $year <= (int) ($period['to'] ?? PHP_INT_MAX)) {
                return $period;
            }
        }

        return null;
    }

    private static function firstStemDay(int $year, int $month, string $stem): ?string
    {
        $first = self::fromLunar($year, $month, 1)[0] ?? null;
        $wanted = array_search($stem, self::STEMS, true);

        if ($first === null || $wanted === false) {
            return null;
        }

        for ($offset = 0; $offset < 10; $offset++) {
            $date = self::addDays($first, $offset);

            if (self::stem($date) === $wanted) {
                return $date;
            }
        }

        return null;
    }

    /**
     * The days in a Gregorian year that have a given Islamic date (Umm al-Qura calendar): an
     * Islamic year is 11 days shorter, so a date can fall twice in one Gregorian year, or once.
     * Like the lunisolar dates, only the month and the day are read from ICU.
     *
     * @return list<string>
     */
    private static function islamicDates(int $year, int $month, int $day): array
    {
        if (! class_exists(IntlCalendar::class)) {
            return [];
        }

        $calendar = IntlCalendar::createInstance('UTC', 'en_US@calendar=islamic-umalqura');
        $dates = [];
        $date = "{$year}-01-01";

        while (str_starts_with($date, (string) $year)) {
            $calendar->setTime(self::millis($date) + 12 * 3600 * 1000);

            if ((int) $calendar->get(IntlCalendar::FIELD_MONTH) + 1 === $month && (int) $calendar->get(IntlCalendar::FIELD_DAY_OF_MONTH) === $day) {
                $dates[] = $date;
            }

            $date = self::addDays($date, 1);
        }

        return $dates;
    }

    private static function dangi(): ?IntlCalendar
    {
        return class_exists(IntlCalendar::class) ? IntlCalendar::createInstance(self::TIME_ZONE, 'ko_KR@calendar=dangi') : null;
    }

    /** Midnight UTC of a date, in milliseconds; PHP's dates are proleptic Gregorian. */
    private static function millis(string $date): int
    {
        return (new DateTimeImmutable($date.' 00:00:00', new DateTimeZone('UTC')))->getTimestamp() * 1000;
    }

    private static function dateOf(float|int $millis, string $zone = self::TIME_ZONE): string
    {
        $seconds = (int) floor($millis / 1000);

        return (new DateTimeImmutable('@'.$seconds))->setTimezone(new DateTimeZone($zone))->format('Y-m-d');
    }
}
