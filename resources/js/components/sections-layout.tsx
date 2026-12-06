import type { ReactNode } from 'react';
import SectionRibbon from '@/components/feed/section-ribbon';
import { cn } from '@/lib/utils';

type Props = {
    /** Slug of the section to highlight, e.g. the one a post belongs to. */
    active?: string | null;
    children: ReactNode;
    /** Classes for the page below the ribbon, e.g. a narrower width for articles. */
    className?: string;
};

/**
 * Every public page: the feed sections as a ribbon on large screens (on phones they are in
 * the header menu), and the page below it.
 */
export default function SectionsLayout({
    active = null,
    children,
    className,
}: Props) {
    return (
        <main className="mx-auto flex max-w-7xl flex-col px-4 py-6 sm:px-6">
            <SectionRibbon active={active} />

            <div
                className={cn(
                    'mx-auto mt-6 flex w-full max-w-4xl min-w-0 flex-col gap-4',
                    className,
                )}
            >
                {children}
            </div>
        </main>
    );
}
