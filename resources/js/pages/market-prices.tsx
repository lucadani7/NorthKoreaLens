import { TriangleAlert } from 'lucide-react';
import { useMemo, useState } from 'react';
import MarkdownArticle from '@/components/markdown-article';
import PriceChart, {
    PLACE_COLORS,
} from '@/components/market-prices/price-chart';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/calendar';
import { cn } from '@/lib/utils';
import { warningBox, warningIcon } from '@/lib/warning-colors';

type Props = {
    page: App.Data.PageData;
    items: App.Data.MarketItemData[];
    places: App.Data.MarketPlaceData[];
    sources: App.Data.MarketSourceData[];
    /** Oldest first. */
    observations: App.Data.MarketObservationData[];
};

/** Why every value comes from someone else: the sources of the warning itself. */
const WARNING_SOURCES = [
    {
        name: 'RSF, World Press Freedom Index 2026: North Korea',
        url: 'https://rsf.org/en/country/north-korea',
    },
    {
        name: 'ASIAPRESS, 10 years of correctional labor for a Chinese phone (2024)',
        url: 'https://www.asiapress.org/rimjin-gang/2024/08/news/public-trial-2/',
    },
    {
        name: 'Daily NK, man sent to a political prison camp for using a Chinese phone',
        url: 'https://www.dailynk.com/english/north-hamgyong-province-man-sent-political-prison-camp-using-chinese-cell-phone/',
    },
];

export default function MarketPrices({
    page,
    items,
    places,
    sources,
    observations,
}: Props) {
    const { t, locale } = useTranslation();
    const [item, setItem] = useState(items[0]?.key ?? 'rice');
    const number = new Intl.NumberFormat(locale);
    const current = items.find((i) => i.key === item);
    // Written out one by one, so the translation check finds every label.
    const units: Record<string, string> = {
        kg: t('won per kg'),
        usd: t('won per US dollar'),
        cny: t('won per Chinese yuan'),
    };
    const unit = current ? (units[current.unit] ?? '') : '';
    const sourcesByKey = new Map(sources.map((s) => [s.key, s]));
    const placesByKey = new Map(places.map((p) => [p.key, p]));

    const shown = useMemo(
        () => observations.filter((o) => o.item === item),
        [observations, item],
    );
    const series = places
        .map((place) => ({
            place,
            points: shown.filter((o) => o.place === place.key),
        }))
        .filter((s) => s.points.length > 0);

    return (
        <MarkdownArticle page={page} active="market-prices">
            <div className="mt-8 flex flex-col gap-6">
                <div
                    role="note"
                    className={cn(
                        'flex gap-3 rounded-xl border-2 px-4 py-3 text-[15px] leading-relaxed',
                        warningBox,
                    )}
                >
                    <TriangleAlert
                        aria-hidden="true"
                        className={cn('mt-0.5 size-5 shrink-0', warningIcon)}
                    />
                    <div className="flex flex-col gap-2">
                        <p>
                            {t(
                                'We cannot run a survey of our own: independent journalism is not allowed in North Korea, and people who send information abroad risk years of forced labor, a political prison camp or even execution. The figures here come from the surveys of newsrooms that have sources inside the country, and every value has its source.',
                            )}
                        </p>
                        <ul className="list-disc pl-5 text-sm">
                            {WARNING_SOURCES.map((source) => (
                                <li key={source.url}>
                                    <a
                                        href={source.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="underline underline-offset-2"
                                    >
                                        {source.name}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>

                <div
                    role="group"
                    aria-label={t('Show')}
                    className="flex flex-wrap gap-2"
                >
                    {items.map((i) => (
                        <button
                            key={i.key}
                            type="button"
                            aria-pressed={item === i.key}
                            onClick={() => setItem(i.key)}
                            className={cn(
                                'min-h-11 rounded-full border px-4 text-sm font-semibold',
                                item === i.key
                                    ? 'border-nk-blue bg-nk-blue text-white'
                                    : 'border-slate-300 text-slate-800 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800',
                            )}
                        >
                            {i.name}
                        </button>
                    ))}
                </div>

                <section aria-labelledby="market-chart">
                    <h2
                        id="market-chart"
                        className="font-display text-xl font-bold"
                    >
                        {current?.name}{' '}
                        <span className="text-base font-normal text-slate-600 dark:text-slate-400">
                            ({unit})
                        </span>
                    </h2>

                    <ul className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                        {series.map(({ place }) => (
                            <li
                                key={place.key}
                                className="flex items-center gap-2"
                            >
                                <span
                                    aria-hidden="true"
                                    className="size-3 rounded-full"
                                    style={{
                                        backgroundColor:
                                            PLACE_COLORS[place.key] ??
                                            '#475569',
                                    }}
                                />
                                {place.name}
                            </li>
                        ))}
                    </ul>

                    <div className="mt-3">
                        <PriceChart
                            series={series}
                            label={`${current?.name ?? ''} (${unit})`}
                        />
                    </div>
                </section>

                <div className="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-slate-50 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <tr>
                                <th scope="col" className="px-3 py-2">
                                    {t('Date')}
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    {t('Place')}
                                </th>
                                <th
                                    scope="col"
                                    className="px-3 py-2 text-right"
                                >
                                    {t('Price')}
                                </th>
                                <th scope="col" className="px-3 py-2">
                                    {t('Source')}
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                            {[...shown].reverse().map((o) => {
                                const source = sourcesByKey.get(o.source);

                                return (
                                    <tr
                                        key={`${o.date}-${o.place}-${o.source}`}
                                    >
                                        <td className="px-3 py-2 whitespace-nowrap">
                                            {formatDate(o.date, locale)}
                                        </td>
                                        <td className="px-3 py-2">
                                            {placesByKey.get(o.place)?.name ??
                                                o.place}
                                        </td>
                                        <td className="px-3 py-2 text-right font-semibold whitespace-nowrap tabular-nums">
                                            {number.format(o.price)}
                                        </td>
                                        <td className="px-3 py-2">
                                            {source && (
                                                <a
                                                    href={source.url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    title={source.title}
                                                    className="underline underline-offset-2"
                                                >
                                                    {source.name}
                                                </a>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </div>
        </MarkdownArticle>
    );
}
