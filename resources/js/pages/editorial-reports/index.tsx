import { Head, Link } from '@inertiajs/react';
import {
    index as editorialReportsIndex,
    create as createEditorialReport,
} from '@/routes/editorial-reports';
import SectionsLayout from '@/components/sections-layout';
import { useTranslation } from '@/hooks/use-translation';

type Report = {
    id: number;
    categoryLabel: string;
    statusLabel: 'Acceptat' | 'Refuzat';
    isRejected: boolean;
    postTitle: string | null;
    pageUrl: string | null;
    excerpt: string | null;
    description: string;
    adminReason: string | null;
    adminNote: string | null;
    reviewedAt: string | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Props = {
    reports: {
        data: Report[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    filter: 'accepted' | 'rejected' | null;
};

export default function EditorialReportJournal({ reports, filter }: Props) {
    const { t, locale } = useTranslation();
    const filters = [
        { value: null, label: t('All') },
        { value: 'accepted' as const, label: 'Acceptat' },
        { value: 'rejected' as const, label: 'Refuzat' },
    ];

    return (
        <>
            <Head title={t('Editorial report journal')} />

            <SectionsLayout className="max-w-3xl gap-0">
                <header className="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="min-w-0">
                        <h1 className="font-display text-3xl leading-tight font-bold sm:text-4xl">
                            {t('Editorial report journal')}
                        </h1>
                        <p className="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                            {t(
                                'Reports appear here after editorial review. Private and pending reports are not shown.',
                            )}
                        </p>
                    </div>
                    <Link
                        href={createEditorialReport.url({ locale })}
                        className="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-nk-blue px-4 py-2 text-center text-sm font-semibold text-white hover:bg-nk-blue/90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nk-blue dark:bg-sky-700 dark:hover:bg-sky-600"
                    >
                        {t('Send a report')}
                    </Link>
                </header>

                <nav
                    aria-label={t('Filter reports')}
                    className="mt-6 flex flex-wrap gap-2"
                >
                    {filters.map((item) => {
                        const active = filter === item.value;
                        const href = editorialReportsIndex.url(
                            { locale },
                            {
                                query: item.value ? { status: item.value } : {},
                            },
                        );

                        return (
                            <Link
                                key={item.value ?? 'all'}
                                href={href}
                                aria-current={active ? 'page' : undefined}
                                className={`inline-flex min-h-10 items-center rounded-full border px-4 text-sm font-semibold ${
                                    active
                                        ? 'border-nk-blue bg-nk-blue text-white dark:border-sky-500 dark:bg-sky-700'
                                        : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800'
                                }`}
                            >
                                {item.label}
                            </Link>
                        );
                    })}
                </nav>

                {reports.data.length === 0 ? (
                    <p className="mt-6 rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                        {t('No public reports in this view yet.')}
                    </p>
                ) : (
                    <div className="mt-6 flex min-w-0 flex-col gap-4">
                        {reports.data.map((report) => (
                            <article
                                key={report.id}
                                className="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <div className="flex min-w-0 flex-wrap items-center gap-2">
                                    <span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        {report.categoryLabel}
                                    </span>
                                    <span
                                        className={`rounded-full px-3 py-1 text-xs font-semibold ${
                                            report.isRejected
                                                ? 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200'
                                                : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200'
                                        }`}
                                    >
                                        {report.statusLabel}
                                    </span>
                                    {report.reviewedAt && (
                                        <time
                                            dateTime={report.reviewedAt}
                                            className="ml-auto text-xs text-slate-500 dark:text-slate-400"
                                        >
                                            {new Intl.DateTimeFormat(locale, {
                                                dateStyle: 'medium',
                                            }).format(
                                                new Date(report.reviewedAt),
                                            )}
                                        </time>
                                    )}
                                </div>

                                {(report.postTitle || report.pageUrl) && (
                                    <p className="mt-3 text-sm font-semibold break-words text-nk-blue dark:text-sky-300">
                                        {report.postTitle ?? report.pageUrl}
                                        {report.postTitle && report.pageUrl && (
                                            <span className="mt-1 block font-normal break-all text-slate-500 dark:text-slate-400">
                                                {report.pageUrl}
                                            </span>
                                        )}
                                    </p>
                                )}

                                {report.excerpt && (
                                    <blockquote className="mt-3 min-w-0 border-l-2 border-slate-300 pl-3 text-sm leading-relaxed break-words text-slate-700 dark:border-slate-600 dark:text-slate-300">
                                        {report.excerpt}
                                    </blockquote>
                                )}

                                <p className="mt-3 text-sm leading-relaxed break-words whitespace-pre-line text-slate-800 dark:text-slate-200">
                                    {report.description}
                                </p>

                                {report.isRejected && report.adminReason && (
                                    <div className="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-3 dark:border-rose-900 dark:bg-rose-950/40">
                                        <h2 className="text-sm font-semibold text-rose-900 dark:text-rose-200">
                                            {t('Why it was rejected')}
                                        </h2>
                                        <p className="mt-1 text-sm leading-relaxed break-words whitespace-pre-line text-rose-900 dark:text-rose-100">
                                            {report.adminReason}
                                        </p>
                                    </div>
                                )}
                                {!report.isRejected && report.adminNote && (
                                    <div className="mt-4 rounded-lg border border-sky-200 bg-sky-50 p-3 dark:border-sky-900 dark:bg-sky-950/40">
                                        <h2 className="text-sm font-semibold text-sky-900 dark:text-sky-200">
                                            {t('Editorial clarification')}
                                        </h2>
                                        <p className="mt-1 text-sm leading-relaxed break-words whitespace-pre-line text-sky-900 dark:text-sky-100">
                                            {report.adminNote}
                                        </p>
                                    </div>
                                )}
                            </article>
                        ))}
                    </div>
                )}

                {reports.links.length > 3 && (
                    <nav
                        aria-label={t('Report pages')}
                        className="mt-6 flex flex-wrap justify-center gap-2"
                    >
                        {reports.links.map((link, index) => {
                            const label =
                                index === 0
                                    ? t('Previous')
                                    : index === reports.links.length - 1
                                      ? t('Next')
                                      : link.label;
                            const className = `inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg border px-3 text-sm ${
                                link.active
                                    ? 'border-nk-blue bg-nk-blue font-semibold text-white dark:border-sky-500 dark:bg-sky-700'
                                    : 'border-slate-300 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200'
                            }`;

                            return link.url ? (
                                <Link
                                    key={`${index}-${label}`}
                                    href={link.url}
                                    aria-current={
                                        link.active ? 'page' : undefined
                                    }
                                    className={className}
                                >
                                    {label}
                                </Link>
                            ) : (
                                <span
                                    key={`${index}-${label}`}
                                    aria-disabled="true"
                                    className={`${className} opacity-50`}
                                >
                                    {label}
                                </span>
                            );
                        })}
                    </nav>
                )}
            </SectionsLayout>
        </>
    );
}
