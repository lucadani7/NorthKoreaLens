import { useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';

export type Month = {
    month: string;
    analyzed: number;
    counts: Record<string, number>;
};

const WIDTH = 640;
const HEIGHT = 230;
const LEFT = 54;
const RIGHT = 24;
const TOP = 16;
const BOTTOM = 180;

export default function MonthlyChart({
    months,
    technique,
}: {
    months: Month[];
    technique: string;
}) {
    const { t, locale } = useTranslation();
    const [selected, setSelected] = useState<string | null>(null);
    const date = new Intl.DateTimeFormat(locale, {
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
    });
    const percentage = new Intl.NumberFormat(locale, {
        style: 'percent',
        maximumFractionDigits: 1,
    });
    const number = new Intl.NumberFormat(locale);
    const points = months.map((month, index) => {
        const count = month.counts[technique];
        const rate = month.analyzed > 0 ? count / month.analyzed : null;
        return {
            ...month,
            label: date.format(new Date(`${month.month}-01T00:00:00Z`)),
            x: LEFT + (index / (months.length - 1)) * (WIDTH - LEFT - RIGHT),
            y: rate === null ? null : BOTTOM - rate * (BOTTOM - TOP),
            rate,
            frequency: t(':count of :total analyzed posts', {
                count: number.format(count),
                total: number.format(month.analyzed),
            }),
        };
    });
    const path = points
        .map((point, index) =>
            point.y === null
                ? ''
                : `${points[index - 1]?.y == null ? 'M' : 'L'} ${point.x},${point.y}`,
        )
        .join(' ');
    const active = points.find(
        (point) => point.month === selected && point.y !== null,
    );

    return (
        <div className="space-y-4">
            <svg
                viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
                role="group"
                aria-label={t('Monthly trend')}
                className="w-full text-slate-600 dark:text-slate-300"
            >
                {[0, 0.25, 0.5, 0.75, 1].map((rate) => {
                    const y = BOTTOM - rate * (BOTTOM - TOP);
                    return (
                        <g key={rate} aria-hidden="true">
                            <line
                                x1={LEFT}
                                x2={WIDTH - RIGHT}
                                y1={y}
                                y2={y}
                                stroke="currentColor"
                                opacity={0.25}
                            />
                            <text
                                x={LEFT - 8}
                                y={y}
                                dominantBaseline="middle"
                                textAnchor="end"
                                fill="currentColor"
                                fontSize={13}
                            >
                                {percentage.format(rate)}
                            </text>
                        </g>
                    );
                })}
                <path
                    d={path}
                    fill="none"
                    stroke="currentColor"
                    strokeWidth={2.5}
                    className="text-nk-red-dark dark:text-red-300"
                />
                {points.map((point, index) => (
                    <g key={point.month}>
                        {point.y !== null && (
                            <circle
                                cx={point.x}
                                cy={point.y}
                                r={active?.month === point.month ? 7 : 5}
                                role="button"
                                tabIndex={0}
                                aria-label={`${point.label}, ${percentage.format(point.rate ?? 0)}, ${point.frequency}`}
                                aria-pressed={active?.month === point.month}
                                onClick={() => setSelected(point.month)}
                                onKeyDown={(event) => {
                                    if (
                                        event.key === 'Enter' ||
                                        event.key === ' '
                                    ) {
                                        event.preventDefault();
                                        setSelected(point.month);
                                    }
                                }}
                                fill="currentColor"
                                className="cursor-pointer text-nk-red-dark focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nk-blue dark:text-red-300"
                            />
                        )}
                        {(index === 0 || index === points.length - 1) && (
                            <text
                                x={point.x}
                                y={HEIGHT - 20}
                                textAnchor={index === 0 ? 'start' : 'end'}
                                fill="currentColor"
                                fontSize={13}
                            >
                                {point.label}
                            </text>
                        )}
                    </g>
                ))}
            </svg>
            <p className="min-h-6 text-sm font-medium" aria-live="polite">
                {active &&
                    `${active.label} · ${percentage.format(active.rate ?? 0)} · ${active.frequency}`}
            </p>
            <table className="w-full text-left text-sm">
                <caption className="sr-only">{t('Monthly trend')}</caption>
                <thead className="border-b border-border">
                    <tr>
                        <th scope="col" className="pr-3 pb-2">
                            {t('Month')}
                        </th>
                        <th scope="col" className="pb-2">
                            {t('Share of analyzed posts')}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {points.map((point) => (
                        <tr
                            key={point.month}
                            className="border-b border-border"
                        >
                            <th scope="row" className="py-2 pr-3 font-medium">
                                {point.label}
                            </th>
                            <td className="py-2">
                                {point.rate === null
                                    ? t('No data')
                                    : `${percentage.format(point.rate)} · ${point.frequency}`}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
