import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import MonthlyChart from '@/components/propaganda/monthly-chart';
import type { Month } from '@/components/propaganda/monthly-chart';
import SectionsLayout from '@/components/sections-layout';
import { useTranslation } from '@/hooks/use-translation';
import { statistics } from '@/routes/propaganda';

type Props = {
    period: number;
    periods: number[];
    analyzed: number;
    excluded: number;
    counts: Record<string, number>;
    months: Month[];
};

const colors = ['#a51e40', '#035da3', '#04765f', '#694cad', '#a65313'];

const selectStyle =
    'min-h-11 rounded-lg border border-border bg-background px-3 text-sm';

export default function PropagandaStatistics({
    period,
    periods,
    analyzed,
    excluded,
    counts,
    months,
}: Props) {
    const { t, locale } = useTranslation();
    const [technique, setTechnique] = useState('personality_cult');
    const names: Record<string, string> = {
        personality_cult: t('Personality cult'),
        mobilisation_slogans: t('Mobilisation slogans'),
        enemy_image: t('Enemy image'),
        triumphalism: t('Triumphalism'),
        formulaic_language: t('Formulaic state-media language'),
    };
    const number = new Intl.NumberFormat(locale);
    const percentage = new Intl.NumberFormat(locale, {
        style: 'percent',
        maximumFractionDigits: 1,
    });
    const total = Object.values(counts).reduce((sum, count) => sum + count, 0);
    let cumulative = 0;
    const slices = Object.entries(counts).map(([code, count], index) => {
        const start = cumulative;
        cumulative += count;
        return { code, count, color: colors[index], start, end: cumulative };
    });
    const gradient =
        total === 0
            ? undefined
            : `conic-gradient(${slices
                  .filter((slice) => slice.count > 0)
                  .map(
                      ({ color, start, end }) =>
                          `${color} ${(100 * start) / total}% ${(100 * end) / total}%`,
                  )
                  .join(', ')})`;

    return (
        <>
            <Head title={t('Propaganda statistics')} />
            <SectionsLayout active="propaganda-statistics">
                <article className="space-y-8 rounded-xl bg-white p-5 shadow-sm sm:p-8 dark:bg-slate-900">
                    <header className="space-y-3">
                        <h1 className="font-display text-3xl font-bold">
                            {t('Propaganda statistics')}
                        </h1>
                        <p>
                            {t(
                                'These statistics use the labels saved on public Rodong Sinmun posts. Posts with no labels count as analyzed when a completed analysis or an applied editorial decision is recorded.',
                            )}
                        </p>
                        {excluded > 0 && (
                            <p className="text-sm text-muted-foreground">
                                {t(
                                    'Posts excluded because analysis could not be confirmed: :count.',
                                    { count: number.format(excluded) },
                                )}
                            </p>
                        )}
                        <label className="flex flex-wrap items-center gap-2 text-sm font-semibold">
                            {t('Period')}
                            <select
                                className={selectStyle}
                                value={period}
                                onChange={(event) =>
                                    router.get(
                                        statistics.url(),
                                        { months: event.currentTarget.value },
                                        {
                                            preserveScroll: true,
                                            preserveState: true,
                                        },
                                    )
                                }
                            >
                                {periods.map((months) => (
                                    <option key={months} value={months}>
                                        {t('Last :count months', {
                                            count: number.format(months),
                                        })}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </header>

                    <section
                        aria-labelledby="technique-distribution"
                        className="space-y-3"
                    >
                        <h2
                            id="technique-distribution"
                            className="font-display text-xl font-bold"
                        >
                            {t('Distribution of techniques')}
                        </h2>
                        {gradient === undefined ? (
                            <p>
                                {analyzed === 0
                                    ? t('No data')
                                    : t(
                                          'No techniques were recorded in this period.',
                                      )}
                            </p>
                        ) : (
                            <div className="flex flex-col items-center gap-5 sm:flex-row">
                                <div
                                    aria-hidden="true"
                                    className="size-44 shrink-0 rounded-full"
                                    style={{ backgroundImage: gradient }}
                                />
                                <ul className="w-full space-y-3">
                                    {slices
                                        .filter((slice) => slice.count > 0)
                                        .map(({ code, count, color }) => (
                                            <li
                                                key={code}
                                                className="flex gap-2"
                                            >
                                                <span
                                                    aria-hidden="true"
                                                    className="mt-1.5 size-3 shrink-0 rounded-full"
                                                    style={{
                                                        backgroundColor: color,
                                                    }}
                                                />
                                                <div>
                                                    <p className="font-semibold">
                                                        {names[code]}
                                                    </p>
                                                    <p className="text-sm">
                                                        {t(':share of labels', {
                                                            share: percentage.format(
                                                                count / total,
                                                            ),
                                                        })}{' '}
                                                        ·{' '}
                                                        {t(
                                                            ':count of :total analyzed posts',
                                                            {
                                                                count: number.format(
                                                                    count,
                                                                ),
                                                                total: number.format(
                                                                    analyzed,
                                                                ),
                                                            },
                                                        )}
                                                    </p>
                                                </div>
                                            </li>
                                        ))}
                                </ul>
                            </div>
                        )}
                        <p className="text-sm text-muted-foreground">
                            {t(
                                'One post can contribute to more than one slice. Each technique counts only once per post.',
                            )}
                        </p>
                    </section>

                    <section
                        aria-labelledby="monthly-trend"
                        className="space-y-3"
                    >
                        <h2
                            id="monthly-trend"
                            className="font-display text-xl font-bold"
                        >
                            {t('Monthly trend')}
                        </h2>
                        <label className="flex flex-wrap items-center gap-2 text-sm font-semibold">
                            {t('Technique')}
                            <select
                                className={selectStyle}
                                value={technique}
                                onChange={(event) =>
                                    setTechnique(event.currentTarget.value)
                                }
                            >
                                {Object.entries(names).map(([code, name]) => (
                                    <option key={code} value={code}>
                                        {name}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <MonthlyChart
                            key={`${period}-${technique}`}
                            months={months}
                            technique={technique}
                        />
                    </section>
                </article>
            </SectionsLayout>
        </>
    );
}
