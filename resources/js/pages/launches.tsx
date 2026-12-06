import { useState } from 'react';
import LaunchCounter from '@/components/launches/launch-counter';
import NkAlertSettings from '@/components/launches/nk-alert-settings';
import TopicFilter from '@/components/feed/topic-filter';
import MarkdownArticle from '@/components/markdown-article';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate, formatKoreanTime } from '@/lib/calendar';
import { cn } from '@/lib/utils';

type Props = {
    page: App.Data.PageData;
    counter: App.Data.LaunchCounterData;
    /** Newest first. */
    launches: App.Data.LaunchData[];
};

type Filter = 'all' | 'ballistic' | 'confirmed';

const BALLISTIC = ['ballistic', 'crbm', 'srbm', 'mrbm', 'irbm', 'icbm'];

export default function Launches({ page, counter, launches }: Props) {
    const { t, locale } = useTranslation();
    const [filter, setFilter] = useState<Filter>('all');
    const number = new Intl.NumberFormat(locale);

    // Written out one by one, so the translation check finds every text.
    const types: Record<string, { name: string; meaning: string }> = {
        ballistic: {
            name: t('Ballistic missile'),
            meaning: t(
                'A missile that a rocket engine pushes up and that then falls toward its target along an arc, like a thrown ball.',
            ),
        },
        crbm: {
            name: t('Close-range ballistic missile (CRBM)'),
            meaning: t(
                'Flies up to about 300 km, far enough to reach Seoul from the border.',
            ),
        },
        srbm: {
            name: t('Short-range ballistic missile (SRBM)'),
            meaning: t(
                'Flies up to about 1,000 km. It can reach every part of South Korea.',
            ),
        },
        mrbm: {
            name: t('Medium-range ballistic missile (MRBM)'),
            meaning: t(
                'Flies roughly 1,000 to 3,000 km, far enough to reach Japan.',
            ),
        },
        irbm: {
            name: t('Intermediate-range ballistic missile (IRBM)'),
            meaning: t(
                'Flies roughly 3,000 to 5,500 km, far enough to reach as far as Guam.',
            ),
        },
        icbm: {
            name: t('Intercontinental ballistic missile (ICBM)'),
            meaning: t(
                'Flies more than 5,500 km. In theory it can reach the United States.',
            ),
        },
        cruise: {
            name: t('Cruise missile'),
            meaning: t(
                'A missile that flies low, like a small plane. United Nations resolutions ban North Korea’s ballistic missile launches, not cruise missiles.',
            ),
        },
        'air-defense': {
            name: t('Air-defense missile'),
            meaning: t(
                'A missile built to shoot down aircraft or other missiles, not to hit targets on the ground.',
            ),
        },
        rocket: {
            name: t('Rocket'),
            meaning: t(
                'A rocket fired from a launcher, such as the large-caliber multiple rocket launchers.',
            ),
        },
        satellite: {
            name: t('Satellite launch'),
            meaning: t(
                'A rocket that puts a satellite into orbit. It uses the same technology as a long-range ballistic missile.',
            ),
        },
        'nuclear-test': {
            name: t('Nuclear test'),
            meaning: t(
                'An underground explosion of a nuclear device, which instruments around the world record like an earthquake.',
            ),
        },
        unidentified: {
            name: t('Unidentified projectile'),
            meaning: t(
                'Something launched whose type the South Korean and Japanese militaries have not identified yet.',
            ),
        },
    };
    const statuses: Record<string, string> = {
        confirmed: t('Confirmed'),
        reported: t('Reported, not yet confirmed'),
        claimed: t('Announced by North Korean state media only'),
    };
    const areas: Record<string, string> = {
        'east-sea': t('East Sea (Sea of Japan)'),
        'yellow-sea': t('Yellow Sea'),
    };

    const shown = launches.filter((launch) => {
        if (filter === 'ballistic') {
            return BALLISTIC.includes(launch.type);
        }

        return filter !== 'confirmed' || launch.status === 'confirmed';
    });
    // The types that appear in the log, for the explanation below it.
    const used = Object.keys(types).filter((type) =>
        launches.some((launch) => launch.type === type),
    );

    const filters: { value: Filter; label: string }[] = [
        { value: 'all', label: t('All launches') },
        { value: 'ballistic', label: t('Ballistic missiles only') },
        { value: 'confirmed', label: t('Confirmed only') },
    ];

    return (
        <MarkdownArticle page={page} active="missiles-nuclear-program">
            <div className="mt-8 flex flex-col gap-6">
                <TopicFilter
                    category="missiles-nuclear-program"
                    topics={[]}
                    active={null}
                    launchLog="selected"
                />

                <LaunchCounter counter={counter} />

                <p className="text-sm text-slate-700 dark:text-slate-300">
                    {t(
                        'The counter counts ballistic missiles confirmed by an official source or by two different news outlets. It does not count cruise missiles, rockets, failed launches or tests announced only by North Korea.',
                    )}
                </p>

                <div
                    role="group"
                    aria-label={t('Show')}
                    className="flex flex-wrap gap-2"
                >
                    {filters.map((f) => (
                        <button
                            key={f.value}
                            type="button"
                            aria-pressed={filter === f.value}
                            onClick={() => setFilter(f.value)}
                            className={cn(
                                'min-h-11 rounded-full border px-4 text-sm font-semibold',
                                filter === f.value
                                    ? 'border-nk-blue bg-nk-blue text-white'
                                    : 'border-slate-300 text-slate-800 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800',
                            )}
                        >
                            {f.label}
                        </button>
                    ))}
                </div>

                <ul className="flex flex-col gap-3">
                    {shown.map((launch) => (
                        <li
                            key={launch.key}
                            className="rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-800"
                        >
                            <p className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                <span className="font-semibold">
                                    {formatDate(launch.launchedOn, locale)}
                                </span>
                                {launch.launchedAt !== null && (
                                    <span className="text-sm text-slate-600 dark:text-slate-400">
                                        {formatKoreanTime(
                                            new Date(launch.launchedAt),
                                            locale,
                                        )}{' '}
                                        ({t('Korean Peninsula time (UTC+9)')})
                                    </span>
                                )}
                            </p>
                            <p className="mt-1 flex flex-wrap items-center gap-2">
                                <span className="font-display text-lg font-bold">
                                    {types[launch.type]?.name ?? launch.type}
                                </span>
                                <span
                                    className={cn(
                                        'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                        launch.status === 'confirmed'
                                            ? 'bg-emerald-100 text-emerald-900 dark:bg-emerald-900/40 dark:text-emerald-200'
                                            : launch.status === 'claimed'
                                              ? 'bg-sky-100 text-sky-900 dark:bg-sky-900/40 dark:text-sky-200'
                                              : 'bg-amber-100 text-amber-900 dark:bg-amber-900/40 dark:text-amber-200',
                                    )}
                                >
                                    {statuses[launch.status] ?? launch.status}
                                </span>
                            </p>
                            <ul className="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-700 dark:text-slate-300">
                                {launch.distanceKm !== null && (
                                    <li>
                                        {t(':distance km', {
                                            distance: number.format(
                                                launch.distanceKm,
                                            ),
                                        })}
                                    </li>
                                )}
                                {launch.altitudeKm !== null && (
                                    <li>
                                        {t('Highest point: :altitude km', {
                                            altitude: number.format(
                                                launch.altitudeKm,
                                            ),
                                        })}
                                    </li>
                                )}
                                {launch.missileCount !== null && (
                                    <li>
                                        {t('Number of missiles: :count', {
                                            count: launch.missileCount,
                                        })}
                                    </li>
                                )}
                                {launch.launchSite !== null && (
                                    <li>
                                        {t('Launched from :place', {
                                            place: launch.launchSite,
                                        })}
                                    </li>
                                )}
                                {launch.landingArea !== null && (
                                    <li>
                                        {t('Landed in the :area', {
                                            area:
                                                areas[launch.landingArea] ??
                                                launch.landingArea,
                                        })}
                                    </li>
                                )}
                            </ul>
                            {launch.note !== null && (
                                <p className="mt-2 text-sm text-slate-700 dark:text-slate-300">
                                    {locale === 'en' ||
                                    t(launch.note) !== launch.note
                                        ? t('Note: :note', {
                                              note: t(launch.note),
                                          })
                                        : t('Note (in English): :note', {
                                              note: launch.note,
                                          })}
                                </p>
                            )}
                            <p className="mt-2 text-sm">
                                <span className="font-semibold">
                                    {t('Sources')}:
                                </span>{' '}
                                {launch.sources.map((source, index) => (
                                    <span key={source.url}>
                                        {index > 0 && ', '}
                                        <a
                                            href={source.url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="underline underline-offset-2"
                                        >
                                            {source.name}
                                        </a>
                                    </span>
                                ))}
                            </p>
                        </li>
                    ))}
                </ul>

                <NkAlertSettings />

                <section aria-labelledby="launch-types">
                    <h2
                        id="launch-types"
                        className="font-display text-xl font-bold"
                    >
                        {t('What the types mean')}
                    </h2>
                    <dl className="mt-3 flex flex-col gap-3">
                        {used.map((type) => (
                            <div key={type}>
                                <dt className="font-semibold">
                                    {types[type].name}
                                </dt>
                                <dd className="text-sm text-slate-700 dark:text-slate-300">
                                    {types[type].meaning}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </section>
            </div>
        </MarkdownArticle>
    );
}
