import { Link } from '@inertiajs/react';
import KeepHyphenated from '@/components/keep-hyphenated';
import SourceLine from '@/components/source-line';
import { useTranslation } from '@/hooks/use-translation';
import {
    calendarNote,
    formatDate,
    formatDayMonth,
    formatFullDate,
    yearCount,
} from '@/lib/calendar';
import { cn } from '@/lib/utils';
import { show } from '@/routes/posts';

type Props = {
    item: App.Data.CalendarItemData;
    /** "day": only the day and month (the year is the page's); "full": the whole date. */
    dateStyle?: 'day' | 'full' | 'none';
    /** Headings inside the card, one level below the section's. */
    headingLevel?: 'h3' | 'h4';
};

/** The colors of the North, South and inter-Korean labels. */
export const SIDE_BADGE: Record<string, string> = {
    north: 'bg-nk-red-dark text-white',
    south: 'bg-nk-blue text-white',
    intercorean: 'bg-violet-700 text-white',
};

export function SideBadge({ side }: { side: string }) {
    const { t } = useTranslation();
    // Written out one by one, so the translation check finds every label.
    const labels: Record<string, string> = {
        north: t('North'),
        south: t('South'),
        intercorean: t('Inter-Korean'),
    };

    return (
        <span
            className={cn(
                'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                SIDE_BADGE[side],
            )}
        >
            {labels[side] ?? side}
        </span>
    );
}

/** One holiday, religious day or event of the Inter-Korean Calendar. */
export default function CalendarItem({
    item,
    dateStyle = 'day',
    headingLevel = 'h3',
}: Props) {
    const { t, locale } = useTranslation();
    const Heading = headingLevel;
    const kinds: Record<string, string> = {
        holiday: t('Holiday'),
        religious: t('Religious day'),
        event: t('Historical event'),
    };
    const communities: Record<string, string> = {
        buddhist: t('Buddhists'),
        christian: t('Christians'),
        cheondoist: t('Cheondoists'),
        'won-buddhist': t('Won Buddhists'),
        confucian: t('Confucians'),
        muslim: t('Muslims'),
    };
    const note = calendarNote(item.date, t);
    const anniversary = item.original && item.years !== null && item.years > 0;

    return (
        <article id={item.key} className="scroll-mt-24 px-4 py-4">
            <div className="flex flex-wrap items-center gap-2 text-sm">
                {dateStyle !== 'none' && (
                    <span className="font-semibold text-slate-700 dark:text-slate-300">
                        {dateStyle === 'day'
                            ? formatDayMonth(item.date.date, locale)
                            : formatDate(item.date.date, locale)}
                        {note && !anniversary && (
                            <span className="font-normal text-slate-600 dark:text-slate-400">
                                {' '}
                                ({note})
                            </span>
                        )}
                    </span>
                )}
                <SideBadge side={item.side} />
                <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {kinds[item.kind] ?? item.kind}
                    {item.community && communities[item.community]
                        ? ` · ${communities[item.community]}`
                        : ''}
                </span>
            </div>

            <Heading className="mt-2 text-lg font-bold">
                <KeepHyphenated text={item.name} />
            </Heading>

            {anniversary && item.original && (
                <p className="mt-1 text-sm text-slate-600 dark:text-slate-400">
                    {formatFullDate(item.original, locale, t)} ·{' '}
                    {yearCount(item.years ?? 0, locale)}
                </p>
            )}

            <p className="mt-2">{item.description}</p>

            {item.daysOff.length > 0 && (
                <p className="mt-2 text-sm font-medium text-nk-blue-dark dark:text-sky-300">
                    {item.daysOff.length > 1
                        ? t('Days off in South Korea: :dates', {
                              dates: item.daysOff
                                  .map((day) => formatDayMonth(day, locale))
                                  .join(', '),
                          })
                        : t('Day off in South Korea')}
                    {item.substitutes.length > 0 &&
                        ` · ${t('substitute day off: :dates', {
                            dates: item.substitutes
                                .map((day) => formatDayMonth(day, locale))
                                .join(', '),
                        })}`}
                </p>
            )}

            {item.posts.length > 0 && (
                <ul className="mt-2 flex flex-col gap-1 text-sm">
                    {item.posts.map((post) => (
                        <li key={post.id}>
                            <span className="text-slate-600 dark:text-slate-400">
                                {t('Read our article:')}
                            </span>{' '}
                            <Link
                                href={show({ post: post.id })}
                                className="font-semibold text-nk-blue underline underline-offset-2 dark:text-sky-300"
                            >
                                <KeepHyphenated text={post.title} />
                            </Link>
                        </li>
                    ))}
                </ul>
            )}

            {item.sources.length > 0 && (
                <details className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                    <summary className="cursor-pointer font-semibold">
                        {t('Sources')}
                    </summary>
                    <ul className="mt-1 list-disc pl-5">
                        {item.sources.map((source) => (
                            <li key={source} className="break-words">
                                <SourceLine source={source} />
                            </li>
                        ))}
                    </ul>
                </details>
            )}
        </article>
    );
}
