import type { ReactNode } from 'react';
import { useEffect, useRef } from 'react';
import DisclaimerBanner from '@/components/disclaimer-banner';
import LanguageWelcome from '@/components/language-welcome';
import NkAlertWatcher from '@/components/nk-alert-watcher';
import SiteHeader from '@/components/site-header';
import { Link } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';
import { useUrlLocale } from '@/hooks/use-url-locale';
import { SITE_LINKS } from '@/lib/site-links';
import { rss } from '@/routes';

/** Layout for the public pages that guests can see: the feed and, later, the map and documentaries. */
export default function PublicLayout({ children }: { children: ReactNode }) {
    useUrlLocale();

    const { t } = useTranslation();
    const layoutRef = useRef<HTMLDivElement>(null);
    const stickyHeaderRef = useRef<HTMLDivElement>(null);

    // The ribbon of sections sticks right under the header, whatever its height is.
    useEffect(() => {
        const layout = layoutRef.current;
        const stickyHeader = stickyHeaderRef.current;

        if (!layout || !stickyHeader) {
            return;
        }

        const update = () => {
            layout.style.setProperty(
                '--sticky-header-height',
                `${stickyHeader.getBoundingClientRect().height}px`,
            );
        };
        const observer = new ResizeObserver(update);

        observer.observe(stickyHeader);
        update();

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
                <NkAlertWatcher />
            </div>
            <LanguageWelcome />

            <div className="flex-1">{children}</div>

            <footer className="border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <nav
                    aria-label={t('About NK Lens')}
                    className="mx-auto flex max-w-7xl flex-wrap gap-x-5 gap-y-1 px-6 pt-5 text-sm font-medium"
                >
                    {SITE_LINKS.map(({ title, href }) => (
                        <Link
                            key={title}
                            href={href}
                            className="py-1 text-nk-blue-dark underline-offset-4 hover:underline dark:text-sky-300"
                        >
                            {t(title)}
                        </Link>
                    ))}
                    <a
                        href={rss.url()}
                        className="py-1 text-nk-blue-dark underline-offset-4 hover:underline dark:text-sky-300"
                    >
                        RSS
                    </a>
                </nav>
                <p className="mx-auto max-w-7xl px-6 pt-3 pb-5 text-sm text-slate-600 dark:text-slate-400">
                    © {new Date().getFullYear()} NK Lens ·{' '}
                    {t(
                        'We are not affiliated with the government of the DPRK and do not support the regime in Pyongyang.',
                    )}
                </p>
            </footer>
        </div>
    );
}
