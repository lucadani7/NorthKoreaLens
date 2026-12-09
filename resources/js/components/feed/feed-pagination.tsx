import { Link } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';

const pagerLink =
    'flex h-11 items-center rounded-full border border-nk-blue px-5 text-sm font-semibold text-nk-blue hover:bg-nk-blue/10 dark:border-sky-300 dark:text-sky-300';

export default function FeedPagination({
    pagination,
}: {
    pagination: App.Data.PaginationData;
}) {
    const { t } = useTranslation();

    if (pagination.lastPage <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={t('Pages')}
            className="flex items-center justify-between gap-4 py-2"
        >
            {pagination.previousPageUrl ? (
                <Link href={pagination.previousPageUrl} className={pagerLink}>
                    {t('Newer')}
                </Link>
            ) : (
                <span />
            )}
            <span className="text-sm text-slate-600 dark:text-slate-400">
                {t('Page :current of :last', {
                    current: pagination.currentPage,
                    last: pagination.lastPage,
                })}
            </span>
            {pagination.nextPageUrl ? (
                <Link href={pagination.nextPageUrl} className={pagerLink}>
                    {t('Older')}
                </Link>
            ) : (
                <span />
            )}
        </nav>
    );
}
