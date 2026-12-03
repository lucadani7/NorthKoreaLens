import { Link } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';
import { useEffect, useState, useSyncExternalStore } from 'react';
import { SideBadge } from '@/components/calendar/calendar-item';
import KeepHyphenated from '@/components/keep-hyphenated';
import { useTranslation } from '@/hooks/use-translation';
import {
    formatDate,
    formatFullDate,
    formatKoreanTime,
    inDays,
    yearsAgo,
} from '@/lib/calendar';
import { cn } from '@/lib/utils';
import { warningBox } from '@/lib/warning-colors';
import { calendar } from '@/routes';

type Props = {
    today: App.Data.CalendarTodayData;
    /** On the home page the card links to the whole calendar; on the calendar page it does not. */
    linkToCalendar?: boolean;
};

/** The date never changes while the card is open, so there is nothing to subscribe to. */
function noChanges(): () => void {
    return () => {};
}

/** Today in the visitor's own time zone, as YYYY-MM-DD. */
function visitorDate(): string {
    const now = new Date();
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}

function ItemLine({ item }: { item: App.Data.CalendarItemData }) {
    const { locale } = useTranslation();

    return (
        <li className="flex flex-wrap items-baseline gap-x-2 gap-y-1">
            <SideBadge side={item.side} />
            <Link
                href={`${calendar().url}#${item.key}`}
                className="font-semibold hover:underline"
            >
                <KeepHyphenated text={item.name} />
            </Link>
            {item.years !== null && item.years > 0 && (
                <span className="text-sm text-slate-600 dark:text-slate-400">
                    ({yearsAgo(item.years, locale)})
                </span>
            )}
        </li>
    );
}

/**
 * "Today in the Inter-Korean Calendar": what falls on today's date on the Korean Peninsula, or,
 * on a day with nothing, an apology and the next day that has something.
 */
export default function TodayCard({ today, linkToCalendar = false }: Props) {
    const { t, locale } = useTranslation();
    const next = today.next;
    const [koreanTime, setKoreanTime] = useState<string | null>(null);
    // The visitor's own date: null on the server, so the page it sends and the one React
    // hydrates are the same; the browser then fills it in.
    const localDate = useSyncExternalStore(noChanges, visitorDate, () => null);

    useEffect(() => {
        const updateKoreanTime = () =>
            setKoreanTime(formatKoreanTime(new Date(), locale));

        updateKoreanTime();
        const interval = window.setInterval(updateKoreanTime, 60_000);

        return () => window.clearInterval(interval);
    }, [locale]);

    return (
        <section
            aria-labelledby="calendar-today"
            className="rounded-xl border-l-4 border-violet-700 bg-white px-5 py-4 shadow-sm dark:bg-slate-900"
        >
            <h2
                id="calendar-today"
                className="flex items-center gap-2 font-display text-lg font-bold"
            >
                <CalendarDays
                    aria-hidden="true"
                    className="size-5 text-violet-700 dark:text-violet-300"
                />
                {t('Today in the Inter-Korean Calendar')}
            </h2>
            <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                {formatFullDate(today.today.date, locale, t)}
                {koreanTime && (
                    <>
                        {' · '}
                        <time>{koreanTime}</time>
                    </>
                )}{' '}
                · {t('Korean Peninsula time (UTC+9)')}
            </p>
            {localDate !== null && localDate !== today.today.date.date && (
                <p
                    role="note"
                    className={cn(
                        'mt-2 rounded-lg border-2 px-3 py-2 text-sm',
                        warningBox,
                    )}
                >
                    {localDate < today.today.date.date
                        ? t(
                              'Note: on the Korean Peninsula it is already :date. The calendar follows the time in Seoul and Pyongyang (UTC+9), which might differ from the time where you are.',
                              {
                                  date: formatDate(
                                      today.today.date.date,
                                      locale,
                                  ),
                              },
                          )
                        : t(
                              'Note: on the Korean Peninsula it is still :date. The calendar follows the time in Seoul and Pyongyang (UTC+9), which might differ from the time where you are.',
                              {
                                  date: formatDate(
                                      today.today.date.date,
                                      locale,
                                  ),
                              },
                          )}
                </p>
            )}

            {today.today.items.length > 0 ? (
                <ul className="mt-3 flex flex-col gap-2">
                    {today.today.items.map((item) => (
                        <ItemLine key={item.key} item={item} />
                    ))}
                </ul>
            ) : (
                <div className="mt-3 flex flex-col gap-2">
                    <p>
                        {t(
                            'Sorry, but nothing important is happening on the Korean Peninsula today. Try again tomorrow.',
                        )}
                    </p>
                    {next && (
                        <>
                            <p className="text-sm text-slate-600 dark:text-slate-400">
                                {t('Until then: :when, :date', {
                                    when:
                                        next.inDays !== null
                                            ? inDays(next.inDays, locale)
                                            : '',
                                    date: formatFullDate(next.date, locale, t),
                                })}
                            </p>
                            <ul className="flex flex-col gap-2">
                                {next.items.map((item) => (
                                    <ItemLine key={item.key} item={item} />
                                ))}
                            </ul>
                        </>
                    )}
                </div>
            )}

            {linkToCalendar && (
                <p className="mt-3">
                    <Link
                        href={calendar()}
                        className="text-sm font-semibold text-nk-blue underline underline-offset-2 dark:text-sky-300"
                    >
                        {t('See the whole calendar')}
                    </Link>
                </p>
            )}
        </section>
    );
}
