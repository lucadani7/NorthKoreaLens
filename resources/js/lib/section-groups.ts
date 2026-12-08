/**
 * The sections the feed is split into, grouped as Section > Subsection. A section that is in no group
 * is still listed, under "More"; Propaganda is never in a group, because it has its own warning.
 * The glossary, the calendar and the market prices are not feed sections but are listed with them.
 */
/** The section the home page shows (Category::DEFAULT). */
export const DEFAULT_SECTION = 'news';

export const GEOGRAPHY = 'geography';

export const GLOSSARY = 'glossary';

export const CALENDAR = 'calendar';

export const MARKET_PRICES = 'market-prices';

export type SectionGroup = { key: string; items: string[] };

export const SECTION_GROUPS: SectionGroup[] = [
    { key: 'current-affairs', items: [DEFAULT_SECTION, 'analysis'] },
    {
        key: 'security',
        items: [
            'missiles-nuclear-program',
            'human-rights',
            'technology-surveillance',
        ],
    },
    {
        key: 'daily-life',
        items: ['society-culture', MARKET_PRICES],
    },
    { key: 'media', items: ['travel-vlogs', 'documentaries', 'korea-now'] },
    { key: 'context', items: [GEOGRAPHY] },
    { key: 'reference', items: [GLOSSARY, CALENDAR] },
];

/** Entries listed on their own, after the groups: none at the moment. */
export const SINGLE_ENTRIES: string[] = [];

/** The key of the group a section or page belongs to, e.g. "security" for the missiles section. */
export function groupKeyOf(slug: string | null): string | null {
    if (slug === null) {
        return null;
    }

    return (
        SECTION_GROUPS.find((group) => group.items.includes(slug))?.key ?? null
    );
}
