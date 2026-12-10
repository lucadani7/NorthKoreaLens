import { Link, router } from '@inertiajs/react';
import type { LatLngTuple, Map as LeafletMap } from 'leaflet';
import { Minus, Plus, RotateCcw } from 'lucide-react';
import { useEffect, useEffectEvent, useRef } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { geography as geographyPage, home } from '@/routes';
import { show } from '@/routes/posts';
import places from '../../../data/map-places.json';
import 'leaflet/dist/leaflet.css';

const cities = places.map((place) => ({
    ...place,
    point: place.point as LatLngTuple,
}));
const region: [LatLngTuple, LatLngTuple] = [
    [37.4, 123.6],
    [43.2, 131.1],
];
const placeZoom = 10;
const control =
    'inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-border bg-background px-3 text-sm font-medium hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nk-blue';

export type PlaceNews = {
    id: number;
    title: string;
    publishedAt: string;
};

export default function KoreaMap({
    activePlace,
    centerOnPlace,
    news,
}: {
    activePlace: string;
    centerOnPlace: boolean;
    news: PlaceNews[];
}) {
    const { t, locale } = useTranslation();
    const selected =
        cities.find((city) => city.id === activePlace) ?? cities[0];
    const container = useRef<HTMLDivElement>(null);
    const map = useRef<LeafletMap | null>(null);
    const buttons = useRef(new Map<string, HTMLButtonElement>());

    const selectPlace = (place: string) => {
        if (place === activePlace && centerOnPlace) {
            map.current?.setView(selected.point, placeZoom);

            return;
        }

        router.get(
            geographyPage.url({ locale }),
            { place },
            {
                preserveScroll: true,
                preserveState: true,
            },
        );
    };

    const syncSelection = useEffectEvent(() => {
        if (centerOnPlace) {
            map.current?.setView(selected.point, placeZoom, { animate: false });
        } else {
            map.current?.fitBounds(region, {
                padding: [24, 24],
                animate: false,
            });
        }

        for (const city of cities) {
            buttons.current
                .get(city.id)
                ?.setAttribute('aria-pressed', String(city.id === selected.id));
        }
    });
    const displayName = useEffectEvent((name: string) => t(name));
    const onMarkerClick = useEffectEvent((place: string) => selectPlace(place));

    useEffect(() => {
        const element = container.current;
        if (!element) {
            return;
        }

        let disposed = false;
        // The map library reads the DOM on import, so load it after client hydration.
        void import('leaflet').then(
            ({
                map: createMap,
                tileLayer,
                marker,
                divIcon,
                DomEvent,
                control,
            }) => {
                if (disposed) {
                    return;
                }

                const instance = createMap(element, {
                    zoomControl: false,
                    attributionControl: false,
                    scrollWheelZoom: false,
                    maxZoom: 19,
                });
                tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    referrerPolicy: 'strict-origin-when-cross-origin',
                }).addTo(instance);
                control.scale({ imperial: false }).addTo(instance);

                for (const city of cities) {
                    const name = displayName(city.name);
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.title = name;
                    button.setAttribute('aria-label', name);
                    button.setAttribute('aria-controls', 'map-place-detail');
                    button.className =
                        'grid size-11 place-items-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nk-blue';
                    const dot = document.createElement('span');
                    dot.className =
                        'size-4 rounded-full border-2 border-white bg-nk-blue shadow-md';
                    button.classList.add('group');
                    dot.classList.add(
                        'group-aria-pressed:scale-125',
                        'group-aria-pressed:bg-nk-red',
                    );
                    button.append(dot);
                    DomEvent.disableClickPropagation(button);
                    button.addEventListener('click', () =>
                        onMarkerClick(city.id),
                    );
                    marker(city.point, {
                        icon: divIcon({
                            html: button,
                            className: '',
                            iconSize: [44, 44],
                            iconAnchor: [22, 22],
                        }),
                        keyboard: false,
                        zIndexOffset: city.id === 'pyongyang' ? 100 : 0,
                    }).addTo(instance);
                    buttons.current.set(city.id, button);
                }

                map.current = instance;
                syncSelection();
            },
        );

        const markerButtons = buttons.current;
        return () => {
            disposed = true;
            map.current?.remove();
            map.current = null;
            markerButtons.clear();
        };
    }, []);

    useEffect(() => {
        syncSelection();
    }, [activePlace, centerOnPlace]);

    useEffect(() => {
        for (const city of cities) {
            const button = buttons.current.get(city.id);
            if (button) {
                button.title = t(city.name);
                button.setAttribute('aria-label', button.title);
            }
        }
    }, [t]);

    const publicationDate = new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeZone: 'UTC',
    });

    return (
        <figure className="mt-6">
            <div className="relative isolate overflow-hidden rounded-xl border border-border">
                <div
                    ref={container}
                    role="region"
                    aria-label={t('Map of North Korea and its neighbours')}
                    aria-describedby="korea-map-instructions"
                    className="h-[clamp(22rem,65vh,36rem)] w-full bg-slate-100"
                />
                <div className="absolute top-3 right-3 z-[1000] grid gap-1">
                    <button
                        type="button"
                        className={control}
                        onClick={() => map.current?.zoomIn()}
                        aria-label={t('Zoom in')}
                    >
                        <Plus aria-hidden="true" className="size-4" />
                    </button>
                    <button
                        type="button"
                        className={control}
                        onClick={() => map.current?.zoomOut()}
                        aria-label={t('Zoom out')}
                    >
                        <Minus aria-hidden="true" className="size-4" />
                    </button>
                    <button
                        type="button"
                        className={control}
                        onClick={() =>
                            map.current?.fitBounds(region, {
                                padding: [24, 24],
                            })
                        }
                        aria-label={t('Reset map view')}
                    >
                        <RotateCcw aria-hidden="true" className="size-4" />
                    </button>
                </div>
            </div>
            <p className="mt-1 text-right text-xs text-muted-foreground">
                ©{' '}
                <a
                    className="underline"
                    href="https://www.openstreetmap.org/copyright"
                >
                    OpenStreetMap
                </a>
            </p>
            <p
                id="korea-map-instructions"
                className="mt-2 text-sm text-muted-foreground"
            >
                {t('Drag or use the arrow keys to move the map.')}
            </p>

            <p
                id="korea-map-city-guide"
                className="mt-3 text-sm text-muted-foreground"
            >
                {t(
                    'The base map uses local names, some written in Korean, Chinese or Japanese. Choose a place by name below to center the map and open its details. The selected marker is red.',
                )}
            </p>
            <div
                className="mt-4 flex flex-wrap gap-2"
                role="group"
                aria-describedby="korea-map-city-guide"
                aria-label={t('Cities on the map')}
            >
                {cities.map((city) => (
                    <button
                        key={city.id}
                        type="button"
                        className={cn(
                            control,
                            selected.id === city.id &&
                                'border-nk-blue bg-nk-blue/10 dark:border-sky-300',
                        )}
                        aria-controls="map-place-detail"
                        aria-pressed={selected.id === city.id}
                        onClick={() => selectPlace(city.id)}
                    >
                        {t(city.name)}
                    </button>
                ))}
            </div>
            <div
                id="map-place-detail"
                aria-live="polite"
                className="mt-3 rounded-lg bg-muted px-4 py-3"
            >
                <h2 className="font-display font-bold">{t(selected.name)}</h2>
                <p className="text-sm">{t(selected.description)}</p>
                {news.length > 0 ? (
                    <>
                        <ul className="mt-3 space-y-2">
                            {news.map((post) => (
                                <li
                                    key={post.id}
                                    className="flex flex-wrap items-baseline gap-x-3"
                                >
                                    <Link
                                        href={show({ locale, post: post.id })}
                                        className="font-medium text-nk-blue underline dark:text-sky-300"
                                    >
                                        {post.title}
                                    </Link>
                                    <time
                                        dateTime={post.publishedAt}
                                        className="text-sm text-muted-foreground"
                                    >
                                        {publicationDate.format(
                                            new Date(post.publishedAt),
                                        )}
                                    </time>
                                </li>
                            ))}
                        </ul>
                        <Link
                            href={home(
                                { locale },
                                { query: { place: selected.id } },
                            )}
                            className="mt-3 inline-flex min-h-11 items-center font-semibold text-nk-blue underline dark:text-sky-300"
                        >
                            {t('See all news about this place')}
                        </Link>
                    </>
                ) : (
                    <p className="mt-3 text-sm text-muted-foreground">
                        {t('We do not have any news linked to this place yet.')}
                    </p>
                )}
            </div>
        </figure>
    );
}
