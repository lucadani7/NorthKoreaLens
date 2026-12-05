import { Link } from '@inertiajs/react';
import { Fragment } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { isSocietyCulture } from '@/lib/category-colors';
import { cn } from '@/lib/utils';
import { calendar, glossary, home, marketPrices } from '@/routes';

/** The section the home page shows (Category::DEFAULT). */
export const DEFAULT_SECTION = 'news';

/** The glossary, the calendar and the market prices are not feed sections, but they are listed among them, right after News. */
export const GLOSSARY = 'glossary';

export const CALENDAR = 'calendar';

export const MARKET_PRICES = 'market-prices';

type Props = {
    categories: App.Data.CategoryData[];
    active: string | null;
    compact?: boolean;
    /** Called after a section is picked, e.g. to close the menu it sits in. */
    onNavigate?: () => void;
    className?: string;
};

function NavLink({
    href,
    active,
    propaganda,
    societyCulture,
    reference,
    onNavigate,
    compact,
    children,
}: {
    href: ReturnType<typeof home>;
    active: boolean;
    propaganda?: boolean;
    societyCulture?: boolean;
    /** A reference page rather than a feed, e.g. the glossary or the calendar. */
    reference?: boolean;
    onNavigate?: () => void;
    compact?: boolean;
    children: string;
}) {
    return (
        <Link
            href={href}
            aria-current={active ? 'page' : undefined}
            onClick={onNavigate}
            className={cn(
                'flex min-h-11 items-center gap-3 rounded-lg px-3 text-[15px] whitespace-nowrap',
                compact &&
                    'min-h-9 gap-2 px-2 py-1 text-[15px] leading-5 whitespace-normal',
                active
                    ? 'bg-nk-blue/10 font-bold text-nk-blue-dark dark:bg-nk-blue/30 dark:text-white'
                    : 'font-medium text-slate-800 hover:bg-slate-200/70 dark:text-slate-200 dark:hover:bg-slate-800',
            )}
        >
            <span
                aria-hidden="true"
                className={cn(
                    'size-2.5 shrink-0 rounded-full',
                    propaganda
                        ? 'bg-nk-red-dark'
                        : societyCulture
                          ? 'bg-nk-green'
                          : reference
                            ? 'bg-slate-500'
                            : 'bg-nk-blue',
                )}
            />
            {compact ? <span className="min-w-0">{children}</span> : children}
        </Link>
    );
}

/** Sections of the feed, as a column: beside the feed on large screens, in the menu on phones. */
export default function CategoryNav({
    categories,
    active,
    compact = false,
    onNavigate,
    className,
}: Props) {
    const { t } = useTranslation();

    return (
        <nav
            aria-label={t('Sections')}
            className={cn('flex flex-col gap-1', className)}
        >
            {categories.map((category) => (
                <Fragment key={category.id}>
                    <NavLink
                        href={
                            // The home page is the News section: no "All" view.
                            category.slug === DEFAULT_SECTION
                                ? home()
                                : home({ query: { category: category.slug } })
                        }
                        active={active === category.slug}
                        propaganda={category.isPropaganda}
                        societyCulture={isSocietyCulture(category.slug)}
                        onNavigate={onNavigate}
                        compact={compact}
                    >
                        {category.name}
                    </NavLink>
                    {category.slug === DEFAULT_SECTION && (
                        <>
                            <NavLink
                                href={glossary()}
                                active={active === GLOSSARY}
                                reference
                                onNavigate={onNavigate}
                                compact={compact}
                            >
                                {t('Glossary of terms')}
                            </NavLink>
                            <NavLink
                                href={calendar()}
                                active={active === CALENDAR}
                                reference
                                onNavigate={onNavigate}
                                compact={compact}
                            >
                                {t('Inter-Korean Calendar')}
                            </NavLink>
                            <NavLink
                                href={marketPrices()}
                                active={active === MARKET_PRICES}
                                reference
                                onNavigate={onNavigate}
                                compact={compact}
                            >
                                {t('Black market prices')}
                            </NavLink>
                        </>
                    )}
                </Fragment>
            ))}
        </nav>
    );
}
