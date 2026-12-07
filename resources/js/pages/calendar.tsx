import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useMemo, useState } from 'react';
import CalendarItem from '@/components/calendar/calendar-item';
import TodayCard from '@/components/calendar/today-card';
import MarkdownArticle from '@/components/markdown-article';
import { useTranslation } from '@/hooks/use-translation';
import { monthName } from '@/lib/calendar';
import { cn } from '@/lib/utils';
import { calendar } from '@/routes';

type Props = {
    page: App.Data.PageData;
    year: number;
    firstYear: number;
    lastYear: number;
    today: App.Data.CalendarTodayData;
    /** Everything in the year shown, in date order. */
    items: App.Data.CalendarItemData[];
    /** Every historical event on the day it happened, oldest first. */
    timeline: App.Data.CalendarItemData[];
};

const yearLink =
    'flex h-11 items-center gap-1 rounded-full border border-nk-blue px-4 text-sm font-semibold text-nk-blue hover:bg-nk-blue/10 dark:border-sky-300 dark:text-sky-300';

export default function Calendar({
    page,
    year,
    firstYear,
    lastYear,
    today,
    items,
    timeline,
}: Props) {
    const { t, locale } = useTranslation();
    const [side, setSide] = useState<string | null>(null);

    const filters: { value: string | null; label: string }[] = [
        { value: null, label: t('All') },
        { value: 'north', label: t('North') },
        { value: 'south', label: t('South') },
        { value: 'intercorean', label: t('Inter-Korean') },
    ];

    const months = useMemo(() => {
        const shown = side ? items.filter((item) => item.side === side) : items;
        const byMonth = new Map<number, App.Data.CalendarItemData[]>();

        for (const item of shown) {
            const month = Number(item.date.date.slice(5, 7));
            byMonth.set(month, [...(byMonth.get(month) ?? []), item]);
        }

        return [...byMonth.entries()];
    }, [items, side]);

    return (
        <MarkdownArticle page={page} active="calendar">
            <div className="mt-8 flex flex-col gap-8">
                <TodayCard today={today} />

                <section aria-labelledby="calendar-year">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        {year > firstYear ? (
                            <Link
                                href={calendar(undefined, {
                                    query: { year: year - 1 },
                                })}
                                className={yearLink}
                                rel="prev"
                            >
                                <ChevronLeft
                                    aria-hidden="true"
                                    className="size-4"
                                />
                                <span className="sr-only">
                                    {t('Previous year')}
                                </span>
                                {year - 1}
                            </Link>
                        ) : (
                            <span />
                        )}
                        <h2
                            id="calendar-year"
                            className="font-display text-2xl font-bold"
                        >
                            {year}
                        </h2>
                        {year < lastYear ? (
                            <Link
                                href={calendar(undefined, {
                                    query: { year: year + 1 },
                                })}
                                className={yearLink}
                                rel="next"
                            >
                                <span className="sr-only">
                                    {t('Next year')}
                                </span>
                                {year + 1}
                                <ChevronRight
                                    aria-hidden="true"
                                    className="size-4"
                                />
                            </Link>
                        ) : (
                            <span />
                        )}
                    </div>

                    <div
                        role="group"
                        aria-label={t('Show')}
                        className="mt-4 flex flex-wrap gap-2"
                    >
                        {filters.map((filter) => (
                            <button
                                key={filter.label}
                                type="button"
                                aria-pressed={side === filter.value}
                                onClick={() => setSide(filter.value)}
                                className={cn(
                                    'min-h-11 rounded-full border px-4 text-sm font-semibold',
                                    side === filter.value
                                        ? 'border-nk-blue bg-nk-blue text-white'
                                        : 'border-slate-300 text-slate-800 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800',
                                )}
                            >
                                {filter.label}
                            </button>
                        ))}
                    </div>

                    {months.length === 0 && (
                        <p className="mt-6 text-slate-600 dark:text-slate-400">
                            {t('Nothing to show for this choice.')}
                        </p>
                    )}

                    {months.map(([month, monthItems]) => (
                        <div key={month} className="mt-6">
                            <h3 className="font-display text-xl font-bold first-letter:uppercase">
                                {monthName(month, locale)}
                            </h3>
                            <div className="mt-3 divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                                {monthItems.map((item) => (
                                    <CalendarItem
                                        key={`${item.key}-${item.date.date}`}
                                        item={item}
                                        headingLevel="h4"
                                    />
                                ))}
                            </div>
                        </div>
                    ))}
                </section>

                <details className="rounded-xl border border-slate-200 dark:border-slate-800">
                    <summary className="cursor-pointer px-4 py-3 font-display text-xl font-bold">
                        {t('Timeline of events')}
                    </summary>
                    <div className="divide-y divide-slate-200 border-t border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                        {timeline.map((item) => (
                            <CalendarItem
                                key={`timeline-${item.key}`}
                                item={{ ...item, key: `timeline-${item.key}` }}
                                dateStyle="full"
                            />
                        ))}
                    </div>
                </details>
            </div>
        </MarkdownArticle>
    );
}
