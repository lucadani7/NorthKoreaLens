import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/calendar';

type Series = {
    place: App.Data.MarketPlaceData;
    points: App.Data.MarketObservationData[];
};

type Props = {
    series: Series[];
    /** Read out by screen readers; the table below the chart has every value. */
    label: string;
};

/** The color of each place's line, the same in the legend. */
export const PLACE_COLORS: Record<string, string> = {
    pyongyang: '#024fa2',
    sinuiju: '#b5141d',
    hyesan: '#15803d',
    'north-provinces': '#6d28d9',
};

const WIDTH = 640;
const HEIGHT = 280;
const PAD = { top: 16, right: 16, bottom: 36, left: 64 };

function time(date: string): number {
    return Date.parse(`${date}T00:00:00Z`);
}

/** A round step for the price axis: 1, 2 or 5 times a power of ten. */
function niceStep(range: number): number {
    const rough = range / 4;
    const power = 10 ** Math.floor(Math.log10(rough));

    return [1, 2, 5, 10].map((m) => m * power).find((s) => s >= rough) ?? rough;
}

/** Prices over time, one line per place. Drawn by hand, so the site needs no chart library. */
export default function PriceChart({ series, label }: Props) {
    const { locale } = useTranslation();
    const all = series.flatMap((s) => s.points);

    if (all.length === 0) {
        return null;
    }

    const times = all.map((p) => time(p.date));
    const minTime = Math.min(...times);
    const maxTime = Math.max(...times);
    const maxPrice = Math.max(...all.map((p) => p.price));
    const step = niceStep(maxPrice);
    const top = Math.ceil((maxPrice * 1.05) / step) * step;
    const ticks = Array.from(
        { length: Math.round(top / step) + 1 },
        (_, i) => i * step,
    );
    const number = new Intl.NumberFormat(locale);
    const x = (date: string) =>
        maxTime === minTime
            ? (PAD.left + WIDTH - PAD.right) / 2
            : PAD.left +
              ((time(date) - minTime) / (maxTime - minTime)) *
                  (WIDTH - PAD.left - PAD.right);
    const y = (price: number) =>
        HEIGHT - PAD.bottom - (price / top) * (HEIGHT - PAD.top - PAD.bottom);
    const first = all.reduce((a, b) => (a.date < b.date ? a : b)).date;
    const last = all.reduce((a, b) => (a.date > b.date ? a : b)).date;

    return (
        <svg
            viewBox={`0 0 ${WIDTH} ${HEIGHT}`}
            role="img"
            aria-label={label}
            className="h-auto w-full text-slate-500 dark:text-slate-400"
        >
            {ticks.map((tick) => (
                <g key={tick}>
                    <line
                        x1={PAD.left}
                        x2={WIDTH - PAD.right}
                        y1={y(tick)}
                        y2={y(tick)}
                        stroke="currentColor"
                        strokeOpacity={0.2}
                    />
                    <text
                        x={PAD.left - 8}
                        y={y(tick)}
                        textAnchor="end"
                        dominantBaseline="middle"
                        fontSize={12}
                        fill="currentColor"
                    >
                        {number.format(tick)}
                    </text>
                </g>
            ))}
            {[first, last].map((date, index) => (
                <text
                    key={date}
                    x={x(date)}
                    y={HEIGHT - 12}
                    textAnchor={index === 0 ? 'start' : 'end'}
                    fontSize={12}
                    fill="currentColor"
                >
                    {formatDate(date, locale)}
                </text>
            ))}
            {series.map(({ place, points }) => (
                <g key={place.key} color={PLACE_COLORS[place.key] ?? '#475569'}>
                    {points.length > 1 && (
                        <polyline
                            points={points
                                .map((p) => `${x(p.date)},${y(p.price)}`)
                                .join(' ')}
                            fill="none"
                            stroke="currentColor"
                            strokeWidth={2.5}
                            strokeLinejoin="round"
                        />
                    )}
                    {points.map((p) => (
                        <circle
                            key={`${p.date}-${p.source}`}
                            cx={x(p.date)}
                            cy={y(p.price)}
                            r={4}
                            fill="currentColor"
                        >
                            <title>
                                {`${place.name}, ${formatDate(p.date, locale)}: ${number.format(p.price)}`}
                            </title>
                        </circle>
                    ))}
                </g>
            ))}
        </svg>
    );
}
