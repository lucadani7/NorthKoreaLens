import { Minus, Plus, RotateCcw, Star } from 'lucide-react';
import type { KeyboardEvent, PointerEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import geography from './natural-earth.json';

const WIDTH = 760;
const HEIGHT = 650;
const INITIAL_VIEW = { x: 0, y: 0, zoom: 1 };

const cities = [
    {
        point: geography.cities.Pyongyang,
        name: 'Pyongyang',
        description:
            'The capital, on the Taedong River in western North Korea.',
    },
    {
        point: geography.cities.Sinuiju,
        name: 'Sinuiju',
        description:
            'A border city on the Yalu River, across from Dandong in China.',
    },
    {
        point: geography.cities.Hyeson,
        name: 'Hyesan',
        description:
            'A northern city on the upper Yalu River, near the border with China.',
    },
    {
        point: geography.cities.Chongjin,
        name: 'Chongjin',
        description: 'An industrial port on the northeastern coast.',
    },
    {
        point: geography.cities.Rason,
        name: 'Rason',
        description:
            'A northeastern port city and special economic zone near China and Russia.',
    },
    {
        point: geography.cities.Wonsan,
        name: 'Wonsan',
        description:
            'A port on the eastern coast, on the bay that bears its name.',
    },
    {
        point: geography.cities.Kaesong,
        name: 'Kaesong',
        description:
            'The historic capital of the Goryeo kingdom, close to the border with South Korea.',
    },
];

const labels = [
    { text: 'China', x: 185, y: 145 },
    { text: 'Russia', x: 690, y: 85 },
    { text: 'North Korea', x: 385, y: 332 },
    { text: 'South Korea', x: 425, y: 600 },
    { text: 'Yellow Sea', x: 130, y: 495, water: true },
    { text: 'Sea of Japan (East Sea)', x: 650, y: 465, water: true },
];

const control =
    'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-border bg-background px-3 text-sm font-medium hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nk-blue disabled:opacity-50';

export default function KoreaMap() {
    const { t } = useTranslation();
    const [view, setView] = useState(INITIAL_VIEW);
    const [selected, setSelected] = useState(0);
    const canvas = useRef<HTMLCanvasElement>(null);
    const drag = useRef<{ id: number; x: number; y: number } | null>(null);
    const paths = useRef<{
        land: [string, Path2D][];
        borders: Path2D[];
    } | null>(null);

    useEffect(() => {
        const context = canvas.current?.getContext('2d');
        if (!context) {
            return;
        }

        // Natural Earth 1:10m: Admin 0 Countries 5.1.1, Admin 0 Land Boundaries 5.1.0,
        // and Populated Places 5.1.2. GDAL clipped and simplified the land and borders
        // to 119°–135°E and 35°–46°N. The view uses an equirectangular projection.
        paths.current ??= {
            land: Object.entries(geography.land).map(([code, path]) => [
                code,
                new Path2D(path),
            ]),
            borders: Object.values(geography.borders).map(
                (path) => new Path2D(path),
            ),
        };
        context.setTransform(2, 0, 0, 2, 0, 0);
        context.clearRect(0, 0, WIDTH, HEIGHT);
        context.translate(WIDTH / 2 + view.x, HEIGHT / 2 + view.y);
        context.scale(view.zoom, view.zoom);
        context.translate(-WIDTH / 2, -HEIGHT / 2);

        for (const [code, path] of paths.current.land) {
            context.fillStyle = code === 'PRK' ? '#e5c88c' : '#f0e8d1';
            context.fill(path, 'evenodd');
            context.lineWidth = 1 / view.zoom;
            context.strokeStyle = '#9b977d';
            context.stroke(path);
        }

        context.lineJoin = 'round';
        context.lineCap = 'round';
        for (const path of paths.current.borders) {
            context.lineWidth = 5 / view.zoom;
            context.strokeStyle = '#fff4d8';
            context.stroke(path);
            context.lineWidth = 2.6 / view.zoom;
            context.strokeStyle = '#a1352c';
            context.stroke(path);
        }
    }, [view]);

    const pan = (x: number, y: number) => {
        setView((current) => {
            const limitX = (WIDTH * (current.zoom - 0.6)) / 2;
            const limitY = (HEIGHT * (current.zoom - 0.6)) / 2;

            return {
                ...current,
                x: Math.max(-limitX, Math.min(limitX, current.x + x)),
                y: Math.max(-limitY, Math.min(limitY, current.y + y)),
            };
        });
    };

    const zoom = (factor: number) => {
        setView((current) => {
            const zoom = Math.max(1, Math.min(4, current.zoom * factor));
            const ratio = zoom / current.zoom;
            const limitX = (WIDTH * (zoom - 0.6)) / 2;
            const limitY = (HEIGHT * (zoom - 0.6)) / 2;

            return {
                zoom,
                x: Math.max(-limitX, Math.min(limitX, current.x * ratio)),
                y: Math.max(-limitY, Math.min(limitY, current.y * ratio)),
            };
        });
    };

    const position = (x: number, y: number) => {
        const left = WIDTH / 2 + (x - WIDTH / 2) * view.zoom + view.x;
        const top = HEIGHT / 2 + (y - HEIGHT / 2) * view.zoom + view.y;

        return {
            left: `${(100 * left) / WIDTH}%`,
            top: `${(100 * top) / HEIGHT}%`,
            visible:
                left > 20 && left < WIDTH - 20 && top > 20 && top < HEIGHT - 20,
        };
    };

    const startDrag = (event: PointerEvent<HTMLCanvasElement>) => {
        if (!event.isPrimary || event.button !== 0) {
            return;
        }

        event.currentTarget.setPointerCapture(event.pointerId);
        drag.current = {
            id: event.pointerId,
            x: event.clientX,
            y: event.clientY,
        };
    };

    const moveDrag = (event: PointerEvent<HTMLCanvasElement>) => {
        const last = drag.current;
        if (last?.id !== event.pointerId) {
            return;
        }

        const rect = event.currentTarget.getBoundingClientRect();
        pan(
            ((event.clientX - last.x) * WIDTH) / rect.width,
            ((event.clientY - last.y) * HEIGHT) / rect.height,
        );
        drag.current = {
            id: event.pointerId,
            x: event.clientX,
            y: event.clientY,
        };
    };

    const handleKeys = (event: KeyboardEvent<HTMLCanvasElement>) => {
        switch (event.key) {
            case 'ArrowLeft':
                pan(48, 0);
                break;
            case 'ArrowRight':
                pan(-48, 0);
                break;
            case 'ArrowUp':
                pan(0, 48);
                break;
            case 'ArrowDown':
                pan(0, -48);
                break;
            case '+':
            case '=':
                zoom(1.35);
                break;
            case '-':
                zoom(1 / 1.35);
                break;
            default:
                return;
        }

        event.preventDefault();
    };

    return (
        <figure className="mt-6">
            <div className="relative isolate aspect-76/65 overflow-hidden rounded-xl border border-[#a3b6b5] bg-[#cae0e0] bg-[radial-gradient(#51727b26_1px,transparent_1px)] bg-size-[12px_12px] text-slate-950">
                <canvas
                    ref={canvas}
                    width={WIDTH * 2}
                    height={HEIGHT * 2}
                    tabIndex={0}
                    aria-label={t('Map of North Korea and its neighbours')}
                    aria-describedby="korea-map-instructions"
                    className="absolute inset-0 size-full cursor-grab touch-none focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-nk-blue active:cursor-grabbing"
                    onKeyDown={handleKeys}
                    onPointerDown={startDrag}
                    onPointerMove={moveDrag}
                    onLostPointerCapture={() => {
                        drag.current = null;
                    }}
                />
                {labels.map((label) => {
                    const { visible, ...style } = position(label.x, label.y);
                    return (
                        visible && (
                            <span
                                key={label.text}
                                aria-hidden="true"
                                style={style}
                                className={cn(
                                    'pointer-events-none absolute -translate-1/2 text-center font-display text-[11px] leading-tight font-bold sm:text-base',
                                    label.water
                                        ? 'max-w-24 text-[#234f64] italic sm:max-w-36'
                                        : 'whitespace-nowrap text-[#4c442e]',
                                )}
                            >
                                {t(label.text)}
                            </span>
                        )
                    );
                })}
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute top-3 left-3 flex flex-col items-center text-xs font-bold text-[#234f64]"
                >
                    <span>↑</span>
                    <span>{t('North')}</span>
                </div>
                {cities.map((city, index) => {
                    const { visible, ...style } = position(
                        city.point[0],
                        city.point[1],
                    );
                    return (
                        visible && (
                            <button
                                key={city.name}
                                type="button"
                                style={style}
                                aria-label={t(city.name)}
                                aria-pressed={selected === index}
                                onClick={() => setSelected(index)}
                                className="group absolute grid size-9 -translate-1/2 place-items-center rounded-full focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-nk-blue aria-pressed:z-10 sm:size-11"
                            >
                                {index === 0 ? (
                                    <Star
                                        aria-hidden="true"
                                        className="size-5 fill-[#a1352c] stroke-white drop-shadow-sm"
                                    />
                                ) : (
                                    <span
                                        aria-hidden="true"
                                        className="size-3 rounded-full border-2 border-white bg-[#483b2d] shadow-sm group-aria-pressed:bg-[#a1352c]"
                                    />
                                )}
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'pointer-events-none absolute top-1/2 left-[calc(50%+0.55rem)] -translate-y-1/2 rounded bg-[#fff9e8] px-1 text-[10px] font-semibold whitespace-nowrap sm:block sm:text-xs',
                                        selected === index || index === 0
                                            ? 'block'
                                            : 'hidden',
                                    )}
                                >
                                    {t(city.name)}
                                </span>
                            </button>
                        )
                    );
                })}
            </div>

            <div className="mt-3 flex flex-wrap gap-2">
                <button
                    type="button"
                    className={control}
                    disabled={view.zoom === 4}
                    onClick={() => zoom(1.35)}
                    aria-label={t('Zoom in')}
                >
                    <Plus aria-hidden="true" className="size-4" />
                </button>
                <button
                    type="button"
                    className={control}
                    disabled={view.zoom === 1}
                    onClick={() => zoom(1 / 1.35)}
                    aria-label={t('Zoom out')}
                >
                    <Minus aria-hidden="true" className="size-4" />
                </button>
                <button
                    type="button"
                    className={control}
                    onClick={() => setView(INITIAL_VIEW)}
                >
                    <RotateCcw aria-hidden="true" className="size-4" />
                    {t('Reset map view')}
                </button>
            </div>
            <p
                id="korea-map-instructions"
                className="mt-2 text-sm text-muted-foreground"
            >
                {t('Drag or use the arrow keys to move the map.')}
            </p>

            <div
                className="mt-4 flex flex-wrap gap-2"
                role="group"
                aria-label={t('Cities on the map')}
            >
                {cities.map((city, index) => (
                    <button
                        key={city.name}
                        type="button"
                        className={cn(
                            control,
                            selected === index &&
                                'border-nk-blue bg-nk-blue/10 dark:border-sky-300',
                        )}
                        aria-pressed={selected === index}
                        onClick={() => setSelected(index)}
                    >
                        {t(city.name)}
                    </button>
                ))}
            </div>
            <div
                aria-live="polite"
                className="mt-3 rounded-lg bg-muted px-4 py-3"
            >
                <h2 className="font-display font-bold">
                    {t(cities[selected].name)}
                </h2>
                <p className="text-sm">{t(cities[selected].description)}</p>
            </div>
            <figcaption className="mt-3 text-sm text-muted-foreground">
                {t('Map data')}{' '}
                <a
                    className="underline underline-offset-2"
                    href="https://www.naturalearthdata.com/about/terms-of-use/"
                >
                    Natural Earth
                </a>
                {' · '}
                {t('Public domain')}
            </figcaption>
        </figure>
    );
}
