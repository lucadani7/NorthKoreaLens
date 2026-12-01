import type { ReactNode } from 'react';
import { useEffect, useRef } from 'react';
import DisclaimerBanner from '@/components/disclaimer-banner';
import LanguageWelcome from '@/components/language-welcome';
import SiteHeader from '@/components/site-header';
import { useTranslation } from '@/hooks/use-translation';

/** Layout for the public pages that guests can see: the feed and, later, the map and documentaries. */
export default function PublicLayout({ children }: { children: ReactNode }) {
    const { t, locale } = useTranslation();
    const layoutRef = useRef<HTMLDivElement>(null);
    const stickyHeaderRef = useRef<HTMLDivElement>(null);

    // The server sets <html lang> on the first load; keep it right after switching language.
    useEffect(() => {
        document.documentElement.lang = locale;
    }, [locale]);

    useEffect(() => {
        const layout = layoutRef.current;
        const stickyHeader = stickyHeaderRef.current;

        if (!layout || !stickyHeader) {
            return;
        }

        const updateSidebarOffset = () => {
            layout.style.setProperty(
                '--sections-nav-top',
                `${stickyHeader.getBoundingClientRect().height + 24}px`,
            );
        };
        const observer = new ResizeObserver(updateSidebarOffset);

        observer.observe(stickyHeader);
        updateSidebarOffset();

        return () => observer.disconnect();
    }, []);

    return (
        <div
            ref={layoutRef}
            className="flex min-h-svh flex-col bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100"
        >
            <div ref={stickyHeaderRef} className="sticky top-0 z-40">
                <SiteHeader />
                <DisclaimerBanner />
            </div>
            <LanguageWelcome />

            <div className="flex-1">{children}</div>

            <footer className="border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <p className="mx-auto max-w-7xl px-6 py-5 text-sm text-slate-600 dark:text-slate-400">
                    © {new Date().getFullYear()} NK Lens ·{' '}
                    {t(
                        'We are not affiliated with the government of the DPRK and do not support the regime in Pyongyang.',
                    )}
                </p>
            </footer>
        </div>
    );
}
