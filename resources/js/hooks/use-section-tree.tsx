import { usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    BookOpen,
    CalendarDays,
    ChartLine,
    Clapperboard,
    Coins,
    FileText,
    Flag,
    HeartHandshake,
    LayoutDashboard,
    LogIn,
    Sun,
    UserPlus,
    History,
    Info,
    Landmark,
    Newspaper,
    Plane,
    Rocket,
    Scale,
    ScanEye,
    ScrollText,
    Library,
    Tv,
    Users,
} from 'lucide-react';
import LanguagePicker from '@/components/language-picker';
import ThemePicker from '@/components/theme-picker';
import { useSectionGroupNames } from '@/hooks/use-section-group-names';
import { useTranslation } from '@/hooks/use-translation';
import {
    CALENDAR,
    DEFAULT_SECTION,
    GLOSSARY,
    MARKET_PRICES,
    SECTION_GROUPS,
    SINGLE_ENTRIES,
} from '@/lib/section-groups';
import { SITE_LINKS } from '@/lib/site-links';
import {
    calendar,
    dashboard,
    glossary,
    home,
    login,
    marketPrices,
    register,
} from '@/routes';

/** The state media outlet that is a subsection of Propaganda (the slug of its source). */
export const RODONG_SINMUN = 'rodong-sinmun';

export type SectionLink = {
    key: string;
    label: string;
    /** A page to go to; without it, the button runs `onSelect` (and is pressed when `active`). */
    href?: ReturnType<typeof home>;
    /** Another site (opens in a new tab); used instead of `href`. */
    external?: string;
    onSelect?: () => void;
    icon: LucideIcon;
    active: boolean;
    /** Replaces the button: for a control of its own, such as the language menu. */
    node?: ReactNode;
};

export type SectionTab = {
    key: string;
    label: string;
    /** Propaganda is set apart, in red, and the pages about NK Lens in teal. */
    tone: 'blue' | 'red' | 'teal';
    /** Pushed to the right, away from the sections (the pages about NK Lens). */
    apart?: boolean;
    items: SectionLink[];
};

const ICONS: Record<string, LucideIcon> = {
    news: Newspaper,
    analysis: ChartLine,
    'missiles-nuclear-program': Rocket,
    'human-rights': Scale,
    'technology-surveillance': ScanEye,
    'society-culture': Landmark,
    [MARKET_PRICES]: Coins,
    'travel-vlogs': Plane,
    documentaries: Clapperboard,
    'korea-now': Tv,
    [GLOSSARY]: BookOpen,
    [CALENDAR]: CalendarDays,
    [RODONG_SINMUN]: FileText,
    'Who we are': Info,
    Team: Users,
    'Editorial policy': ScrollText,
    Sources: Library,
    'How you can help': HeartHandshake,
    'Major updates': History,
};

/**
 * The sections as Section > Subsection: one tab per group, each with its subsections. Sections that are
 * in no group go under "More"; Propaganda is last and apart.
 */
/** The form's address, with the page the reader is on already filled in when the form has a field for it. */
function reportUrl(report: { url: string; pageField: string | null }): string {
    if (!report.pageField || typeof window === 'undefined') {
        return report.url;
    }

    const glue = report.url.includes('?') ? '&' : '?';

    return `${report.url}${glue}usp=pp_url&${report.pageField}=${encodeURIComponent(window.location.href)}`;
}

export function useSectionTree(
    categories: App.Data.CategoryData[],
    active: string | null,
    activeSource: string | null,
): SectionTab[] {
    const { t } = useTranslation();
    const names = useSectionGroupNames();
    const { url, props } = usePage();
    const path = url.split(/[?#]/)[0];

    const pages = {
        [GLOSSARY]: { href: glossary(), label: t('Glossary of terms') },
        [CALENDAR]: { href: calendar(), label: t('Inter-Korean Calendar') },
        [MARKET_PRICES]: {
            href: marketPrices(),
            label: t('Black market prices'),
        },
    } as Record<string, { href: ReturnType<typeof home>; label: string }>;

    const item = (slug: string): SectionLink | null => {
        const page = pages[slug];

        if (page !== undefined) {
            return {
                key: slug,
                label: page.label,
                href: page.href,
                icon: ICONS[slug] ?? FileText,
                active: active === slug,
            };
        }

        const category = categories.find((section) => section.slug === slug);

        if (category === undefined) {
            return null;
        }

        return {
            key: slug,
            label: category.name,
            // The home page is the News section: no "All" view.
            href:
                slug === DEFAULT_SECTION
                    ? home()
                    : home(undefined, { query: { category: slug } }),
            icon: ICONS[slug] ?? Newspaper,
            active: active === slug,
        };
    };

    const listed = new Set([
        ...SECTION_GROUPS.flatMap((group) => group.items),
        ...SINGLE_ENTRIES,
    ]);
    const others = categories
        .filter(
            (category) => !listed.has(category.slug) && !category.isPropaganda,
        )
        .map((category) => category.slug);

    const tabs: SectionTab[] = [
        ...SECTION_GROUPS,
        { key: 'other', items: others },
    ]
        .map((group) => ({
            key: group.key,
            label: names[group.key],
            tone: 'blue' as const,
            items: group.items
                .map(item)
                .filter((link): link is SectionLink => link !== null),
        }))
        .filter((tab) => tab.items.length > 0);

    const propaganda = categories.find((category) => category.isPropaganda);

    if (propaganda !== undefined) {
        tabs.push({
            key: 'propaganda',
            label: propaganda.name,
            tone: 'red',
            items: [
                {
                    key: RODONG_SINMUN,
                    label: 'Rodong Sinmun',
                    href: home(undefined, {
                        query: {
                            category: propaganda.slug,
                            source: RODONG_SINMUN,
                        },
                    }),
                    icon: ICONS[RODONG_SINMUN],
                    active:
                        active === propaganda.slug &&
                        activeSource === RODONG_SINMUN,
                },
            ],
        });
    }

    // The pages about NK Lens: the last tab, on the right.
    tabs.push({
        key: 'about',
        label: t('About NK Lens'),
        tone: 'teal',
        apart: true,
        items: [
            ...SITE_LINKS.map(({ title, href }) => ({
                key: title,
                label: t(title),
                href,
                icon: ICONS[title] ?? Info,
                active: path === href.url,
            })),
            // The form for reporting a mistake (a Google Form), when the site has one.
            ...(props.report
                ? [
                      {
                          key: 'report',
                          label: t('Report a mistake'),
                          external: reportUrl(props.report),
                          icon: Flag,
                          active: false,
                      },
                  ]
                : []),
        ],
    });

    // Language, colour theme and account: last, after the pages about NK Lens.
    tabs.push({
        key: 'preferences',
        label: t('Preferences'),
        tone: 'blue',
        items: [
            {
                key: 'language',
                label: t('Language'),
                icon: Info,
                active: false,
                node: <LanguagePicker variant="ribbon" />,
            },
            {
                key: 'theme',
                label: t('Theme'),
                icon: Sun,
                active: false,
                node: <ThemePicker />,
            },
            ...(props.auth.user
                ? [
                      {
                          key: 'dashboard',
                          label: t('Dashboard'),
                          href: dashboard(),
                          icon: LayoutDashboard,
                          active: path === dashboard().url,
                      },
                  ]
                : [
                      {
                          key: 'login',
                          label: t('Log in'),
                          href: login(),
                          icon: LogIn,
                          active: path === login().url,
                      },
                      {
                          key: 'register',
                          label: t('Join NK Lens'),
                          href: register(),
                          icon: UserPlus,
                          active: path === register().url,
                      },
                  ]),
        ],
    });

    return tabs;
}
