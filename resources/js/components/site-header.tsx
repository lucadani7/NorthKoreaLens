import { Link, usePage } from '@inertiajs/react';
import { SectionRibbonMenu } from '@/components/feed/section-ribbon';
import { Menu, Search as SearchIcon } from 'lucide-react';
import { useState } from 'react';
import LaunchBadge from '@/components/launches/launch-badge';
import NkLensLogo from '@/components/nk-lens-logo';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useTranslation } from '@/hooks/use-translation';
import { calendar, glossary, home, marketPrices, search } from '@/routes';

/** Thin stripe that recalls the flag without copying it. */
function FlagStripe() {
    return (
        <div aria-hidden="true" className="flex flex-col">
            <div className="h-1 bg-white" />
            <div className="h-1.5 bg-nk-red" />
            <div className="h-1 bg-white" />
            <div className="h-0.5 bg-nk-blue" />
        </div>
    );
}

/** The path of the current page, without the query string. */
/** The reference pages are listed with the sections but are not feed sections: found by their address. */
function referencePage(path: string): string | null {
    return (
        {
            [calendar().url]: 'calendar',
            [glossary().url]: 'glossary',
            [marketPrices().url]: 'market-prices',
        }[path] ?? null
    );
}

function useCurrentPath(): string {
    return usePage().url.split(/[?#]/)[0];
}

function SearchAction({ currentPath }: { currentPath: string }) {
    const { t } = useTranslation();
    const isSearchPage = currentPath === search().url;
    const className =
        'inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-full bg-white px-3 text-sm font-semibold text-nk-blue hover:bg-white/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';
    const content = (
        <>
            <SearchIcon aria-hidden="true" className="size-4" />
            <span className="hidden sm:inline">{t('Search')}</span>
        </>
    );

    if (isSearchPage) {
        return (
            <button
                type="submit"
                form="archive-search-form"
                aria-label={t('Search')}
                className={className}
            >
                {content}
            </button>
        );
    }

    return (
        <Link href={search()} aria-label={t('Search')} className={className}>
            {content}
        </Link>
    );
}

/** Phones and tablets: feed sections, account links and the colour theme in a sheet that slides up from the bottom. */
function MobileMenu() {
    const { t } = useTranslation();
    const { activeCategory } = usePage<{
        activeCategory?: string | null;
    }>().props;
    const [open, setOpen] = useState(false);
    const path = useCurrentPath();

    return (
        <Sheet open={open} onOpenChange={setOpen}>
            <SheetTrigger asChild>
                <button
                    type="button"
                    aria-label={t('Menu')}
                    className="flex size-11 items-center justify-center rounded-full bg-white/15 text-white hover:bg-white/25 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none"
                >
                    <Menu aria-hidden="true" className="size-5" />
                </button>
            </SheetTrigger>
            <SheetContent
                side="bottom"
                aria-describedby={undefined}
                className="max-h-[85dvh] gap-0 overflow-y-auto rounded-t-2xl pb-[max(1rem,env(safe-area-inset-bottom))]"
            >
                <div
                    aria-hidden="true"
                    className="mx-auto mt-3 h-1.5 w-10 rounded-full bg-muted-foreground/30"
                />
                <SheetHeader className="px-5 pt-3 pb-2">
                    <SheetTitle className="font-display text-lg font-bold">
                        {t('Menu')}
                    </SheetTitle>
                </SheetHeader>

                <SectionRibbonMenu
                    active={activeCategory ?? referencePage(path)}
                    onNavigate={(key) => {
                        if (key !== 'Editorial report journal') {
                            setOpen(false);
                        }
                    }}
                    className="px-3 pb-4"
                />

                <div className="grid border-t border-border px-5 py-3">
                    <LaunchBadge onNavigate={() => setOpen(false)} />
                </div>
            </SheetContent>
        </Sheet>
    );
}

/**
 * The search and language controls sit together in the header on every screen size.
 * Larger screens also show theme and account links beside them.
 */
export default function SiteHeader() {
    const { name } = usePage().props;
    const path = useCurrentPath();

    return (
        <header className="bg-nk-blue text-white">
            <div className="mx-auto flex min-h-16 max-w-7xl items-center gap-2 px-4 py-2 md:gap-6 md:px-6">
                <Link
                    href={home()}
                    className="mr-auto flex min-w-0 items-center gap-2.5 text-white"
                >
                    <NkLensLogo className="size-8 shrink-0" />
                    <span className="truncate font-display text-xl font-bold tracking-tight">
                        {name}
                    </span>
                </Link>

                <SearchAction currentPath={path} />

                <div className="lg:hidden">
                    <MobileMenu />
                </div>
            </div>
            <FlagStripe />
        </header>
    );
}
