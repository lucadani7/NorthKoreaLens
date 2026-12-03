type Translate = (
    key: string,
    replacements?: Record<string, string | number>,
) => string;

/** A YYYY-MM-DD day as a Date at midnight UTC; dates are proleptic Gregorian, like the server's. */
function utc(date: string): Date {
    return new Date(`${date}T00:00:00Z`);
}

/** "9 octombrie 1446", in the visitor's language. */
export function formatDate(date: string, locale: string): string {
    return new Intl.DateTimeFormat(locale, {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(utc(date));
}

/** The current time on the Korean Peninsula, independent of the visitor's time zone. */
export function formatKoreanTime(date: Date, locale: string): string {
    return new Intl.DateTimeFormat(locale, {
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
        timeZone: 'Asia/Seoul',
    }).format(date);
}

/** "9 octombrie", without the year. */
export function formatDayMonth(date: string, locale: string): string {
    return new Intl.DateTimeFormat(locale, {
        day: 'numeric',
        month: 'long',
        timeZone: 'UTC',
    }).format(utc(date));
}

/** The name of a month (1–12): "octombrie". */
export function monthName(month: number, locale: string): string {
    return new Intl.DateTimeFormat(locale, {
        month: 'long',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(2000, month - 1, 1)));
}

/**
 * What the calendar adds to a Gregorian date: the lunisolar date up to 1896, the Juche year
 * from 1912 to 2024, nothing otherwise.
 */
export function calendarNote(
    date: App.Data.CalendarDateData,
    t: Translate,
): string | null {
    if (date.lunarMonth !== null && date.lunarDay !== null) {
        return date.lunarLeap
            ? t('lunisolar calendar: day :day of leap month :month', {
                  day: date.lunarDay,
                  month: date.lunarMonth,
              })
            : t('lunisolar calendar: day :day of month :month', {
                  day: date.lunarDay,
                  month: date.lunarMonth,
              });
    }

    if (date.juche !== null) {
        return t('Juche :year', { year: date.juche });
    }

    return null;
}

/** "9 octombrie 1446 (lunisolar calendar: day 10 of month 9)". */
export function formatFullDate(
    date: App.Data.CalendarDateData,
    locale: string,
    t: Translate,
): string {
    const note = calendarNote(date, t);

    return note
        ? `${formatDate(date.date, locale)} (${note})`
        : formatDate(date.date, locale);
}

/** "mâine", "peste 23 de zile". */
export function inDays(days: number, locale: string): string {
    return new Intl.RelativeTimeFormat(locale, { numeric: 'auto' }).format(
        days,
        'day',
    );
}

/** "acum 76 de ani" (never "anul trecut": the number matters here). */
export function yearsAgo(years: number, locale: string): string {
    return new Intl.RelativeTimeFormat(locale, { numeric: 'always' }).format(
        -years,
        'year',
    );
}

/** "76 de ani". */
export function yearCount(years: number, locale: string): string {
    return new Intl.NumberFormat(locale, {
        style: 'unit',
        unit: 'year',
        unitDisplay: 'long',
    }).format(years);
}
