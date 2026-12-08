import { Link, usePage } from '@inertiajs/react';
import type { KeyboardEvent, ReactNode } from 'react';
import { useEffect, useRef, useState } from 'react';
import LaunchBadge from '@/components/launches/launch-badge';
import { useSectionTree } from '@/hooks/use-section-tree';
import type { SectionTab } from '@/hooks/use-section-tree';
import { useTranslation } from '@/hooks/use-translation';
import { ribbonButton } from '@/lib/ribbon-styles';
import { cn } from '@/lib/utils';

/** The open tab's subsections as large buttons, with the name of the group underneath. */
function RibbonStrip({
    tab,
    id,
    grid = false,
    onPick,
    corner,
}: {
    tab: SectionTab;
    id?: string;
    /** Three buttons to a row, as on phones, instead of a row that wraps. */
    grid?: boolean;
    onPick?: (key: string) => void;
    /** Something small in the right-hand corner of the strip. */
    corner?: ReactNode;
}) {
    return (
        <div
            role="tabpanel"
            id={id}
            aria-labelledby={`ribbon-${grid ? 'menu-' : ''}tab-${tab.key}`}
            className={cn(
                'flex flex-col rounded-md border border-[#8fb0df] bg-gradient-to-b from-[#e9f1fc] via-[#d7e5f8] to-[#c2d6f0] shadow-sm dark:border-[#3f67a6] dark:from-[#23467d] dark:via-[#1b3a6b] dark:to-[#152e57]',
            )}
        >
            <div className="flex items-start">
                <ul
                    className={cn(
                        'gap-1 p-1.5',
                        grid ? 'grid grid-cols-3' : 'flex flex-wrap',
                    )}
                >
                    {tab.items.map((link) => {
                        if (link.node) {
                            return (
                                <li
                                    key={link.key}
                                    className={
                                        grid ? '[&>button]:w-full' : undefined
                                    }
                                >
                                    {link.node}
                                </li>
                            );
                        }

                        const Icon = link.icon;
                        const inside = (
                            <>
                                <Icon
                                    aria-hidden="true"
                                    strokeWidth={1.5}
                                    className={cn(
                                        'size-8 shrink-0',
                                        ICON[tab.tone],
                                    )}
                                />
                                <span>{link.label}</span>
                            </>
                        );

                        return (
                            <li key={link.key}>
                                {link.external ? (
                                    <a
                                        href={link.external}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        onClick={() => onPick?.(link.key)}
                                        className={ribbonButton(false, grid)}
                                    >
                                        {inside}
                                    </a>
                                ) : link.href ? (
                                    <Link
                                        href={link.href}
                                        onClick={() => onPick?.(link.key)}
                                        aria-current={
                                            link.active ? 'page' : undefined
                                        }
                                        className={ribbonButton(
                                            link.active,
                                            grid,
                                        )}
                                    >
                                        {inside}
                                    </Link>
                                ) : (
                                    <button
                                        type="button"
                                        onClick={link.onSelect}
                                        aria-pressed={link.active}
                                        className={ribbonButton(
                                            link.active,
                                            grid,
                                        )}
                                    >
                                        {inside}
                                    </button>
                                )}
                            </li>
                        );
                    })}
                </ul>
                {corner && (
                    <div className="ml-auto shrink-0 self-center p-2">
                        {corner}
                    </div>
                )}
            </div>
            <p
                aria-hidden="true"
                className="border-t border-[#aec7ea] py-0.5 text-center text-[11px] text-[#274b8a] dark:border-[#2f5190] dark:text-[#b9cff0]"
            >
                {tab.label}
            </p>
        </div>
    );
}

/** The colour of the name of a tab, and of the icons of its buttons: blue, red for Propaganda, teal for About. */
const TEXT: Record<SectionTab['tone'], string> = {
    blue: 'text-[#15428b] dark:text-[#e4eefc]',
    red: 'text-nk-red-dark dark:text-red-200',
    teal: 'text-teal-700 dark:text-teal-300',
};

const ICON: Record<SectionTab['tone'], string> = {
    blue: 'text-nk-blue dark:text-sky-300',
    red: 'text-nk-red-dark dark:text-red-300',
    teal: 'text-teal-700 dark:text-teal-300',
};

/** The look of a tab, open or not. */
function tabClass(tab: SectionTab, isOpen: boolean): string {
    return cn(
        '-mb-px rounded-t-md border border-b-0 px-4 py-1.5 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-nk-blue',
        TEXT[tab.tone],
        isOpen
            ? 'border-[#8fb0df] bg-gradient-to-b from-[#f4f8fe] to-[#e3edfa] dark:border-[#3f67a6] dark:from-[#2b5290] dark:to-[#23467d]'
            : 'border-transparent hover:border-[#b9cfee] hover:bg-[#e3edfa] dark:hover:border-[#2f5190] dark:hover:bg-[#1b3a6b]',
    );
}

/**
 * The sections as a ribbon, as in the office programs of the 2000s: the groups are tabs, and the tab
 * that is open shows its subsections as large buttons. The whole ribbon stays under the header while
 * the page scrolls. Large screens only; phones use the menu.
 */
export default function SectionRibbon({
    active = null,
}: {
    /** Slug of the section or page to highlight. */
    active?: string | null;
}) {
    const { t } = useTranslation();
    const { sections, activeSource } = usePage<{
        activeSource?: string | null;
    }>().props;
    const tabs = useSectionTree(sections, active, activeSource ?? null);
    const current = tabs.find((tab) => tab.items.some((link) => link.active));
    const [selected, setSelected] = useState<string | null>(
        current?.key ?? null,
    );
    const buttons = useRef<Record<string, HTMLButtonElement | null>>({});

    // Going to another section opens its tab.
    useEffect(() => {
        if (current) {
            setSelected(current.key);
        }
    }, [current?.key]);

    const open = tabs.find((tab) => tab.key === selected) ?? tabs[0];

    if (open === undefined) {
        return null;
    }

    const move = (event: KeyboardEvent, index: number) => {
        const step =
            event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;

        if (step === 0) {
            return;
        }

        event.preventDefault();
        const next = tabs[(index + step + tabs.length) % tabs.length];

        setSelected(next.key);
        buttons.current[next.key]?.focus();
    };

    return (
        <nav
            aria-label={t('Sections')}
            className="sticky top-[var(--sticky-header-height,0px)] z-30 hidden bg-slate-100 pt-2 pb-3 lg:block dark:bg-slate-950"
        >
            <div role="tablist" className="flex items-end gap-0.5 px-1">
                {tabs.map((tab, index) => {
                    const isOpen = tab.key === open.key;
                    const isCurrent = tab.key === current?.key;

                    return (
                        <button
                            key={tab.key}
                            ref={(element) => {
                                buttons.current[tab.key] = element;
                            }}
                            type="button"
                            role="tab"
                            id={`ribbon-tab-${tab.key}`}
                            aria-selected={isOpen}
                            aria-current={isCurrent ? 'true' : undefined}
                            aria-controls="ribbon-panel"
                            tabIndex={isOpen ? 0 : -1}
                            onClick={() => setSelected(tab.key)}
                            onKeyDown={(event) => move(event, index)}
                            className={cn(
                                tabClass(tab, isOpen),
                                tab.apart && 'ml-auto',
                            )}
                        >
                            {tab.label}
                        </button>
                    );
                })}
            </div>

            <RibbonStrip
                tab={open}
                id="ribbon-panel"
                corner={<LaunchBadge onRibbon />}
            />
        </nav>
    );
}

/**
 * The same ribbon for phones, inside the menu (with the Preferences tab, which holds the language, the theme and the account): the tabs scroll sideways and the subsections are three
 * buttons to a row. The caller decides whether navigation closes the menu.
 */
export function SectionRibbonMenu({
    active = null,
    onNavigate,
    className,
}: {
    active?: string | null;
    onNavigate?: (key: string) => void;
    className?: string;
}) {
    const { t } = useTranslation();
    const { sections, activeSource } = usePage<{
        activeSource?: string | null;
    }>().props;
    const tabs = useSectionTree(sections, active, activeSource ?? null);
    const current = tabs.find((tab) => tab.items.some((link) => link.active));
    const [selected, setSelected] = useState<string | null>(
        current?.key ?? null,
    );
    const open = tabs.find((tab) => tab.key === selected) ?? tabs[0];

    if (open === undefined) {
        return null;
    }

    return (
        <nav aria-label={t('Sections')} className={className}>
            <div
                role="tablist"
                className="flex items-end gap-0.5 overflow-x-auto px-1 pt-1"
            >
                {tabs.map((tab) => (
                    <button
                        key={tab.key}
                        type="button"
                        role="tab"
                        id={`ribbon-menu-tab-${tab.key}`}
                        aria-selected={tab.key === open.key}
                        aria-controls="ribbon-menu-panel"
                        onClick={() => setSelected(tab.key)}
                        className={cn(
                            tabClass(tab, tab.key === open.key),
                            'min-h-11 shrink-0 whitespace-nowrap',
                        )}
                    >
                        {tab.label}
                    </button>
                ))}
            </div>
            <RibbonStrip
                tab={open}
                id="ribbon-menu-panel"
                grid
                onPick={(key) => onNavigate?.(key)}
            />
        </nav>
    );
}
