import { Head, router } from '@inertiajs/react';
import { Rss } from 'lucide-react';
import FeedPagination from '@/components/feed/feed-pagination';
import CheckInterval from '@/components/propaganda/check-interval';
import SectionsLayout from '@/components/sections-layout';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { rodongRewind, rodongRewindRss } from '@/routes/propaganda';

type Props = {
    activeType: string | null;
    changeTypes: { value: string; label: string }[];
    revisions: {
        id: number;
        title: string;
        from: string | null;
        to: string;
        explanation: string | null;
        changeTypeLabel: string | null;
        comparisonUrl: string;
    }[];
    pagination: App.Data.PaginationData;
};

export default function RodongRewind({
    activeType,
    changeTypes,
    revisions,
    pagination,
}: Props) {
    const { t, locale } = useTranslation();
    const [beforeNewspaper, afterNewspaper] = t(
        'I revisit articles from :newspaper and compare them with the versions I saved. Here you can see what changed after the NK Lens editors review and approve each change.',
    ).split(':newspaper');

    return (
        <>
            <Head title="RodongRewind" />
            <SectionsLayout active="rodong-rewind" className="max-w-3xl">
                <section className="space-y-6 rounded-xl bg-white p-5 shadow-sm sm:p-8 dark:bg-slate-900">
                    <header className="space-y-3">
                        <h1 className="font-display text-3xl font-bold">
                            RodongRewind
                        </h1>
                        <p>
                            <strong>{t('Hi, I’m RodongRewind!')}</strong>{' '}
                            {beforeNewspaper}
                            <em>Rodong Sinmun</em>
                            {afterNewspaper}
                        </p>
                    </header>

                    <section aria-labelledby="rodong-rss">
                        <h2 id="rodong-rss" className="font-semibold">
                            {t('Follow changes via RSS')}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {t(
                                'Receive changes approved by the editors in your RSS reader. Copy the feed address and add it to your app.',
                            )}
                        </p>
                        <a
                            href={rodongRewindRss.url({ locale })}
                            className="inline-flex min-h-11 items-center gap-2 font-semibold text-nk-blue underline underline-offset-4 dark:text-sky-300"
                        >
                            <Rss aria-hidden="true" className="size-4" />
                            {t('Subscribe via RSS')}
                        </a>
                    </section>

                    <label className="flex flex-wrap items-center gap-2 text-sm font-semibold">
                        {t('Change type')}
                        <select
                            className="min-h-11 rounded-lg border border-border bg-background px-3 text-sm"
                            value={activeType ?? ''}
                            onChange={(event) => {
                                const type = event.currentTarget.value;
                                router.get(
                                    rodongRewind.url({ locale }),
                                    type ? { type } : {},
                                );
                            }}
                        >
                            <option value="">{t('All')}</option>
                            {changeTypes.map(({ value, label }) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </label>

                    {revisions.length === 0 ? (
                        <p className="text-muted-foreground">
                            {t('No changes have been published yet.')}
                        </p>
                    ) : (
                        <ul className="divide-y divide-border border-y border-border">
                            {revisions.map((revision) => (
                                <li
                                    key={revision.id}
                                    className="space-y-2 py-4"
                                >
                                    <div className="flex flex-wrap items-baseline gap-2">
                                        <h2 className="text-lg font-semibold">
                                            {revision.title}
                                        </h2>
                                        {revision.changeTypeLabel && (
                                            <Badge variant="secondary">
                                                {revision.changeTypeLabel}
                                            </Badge>
                                        )}
                                    </div>
                                    <CheckInterval
                                        from={revision.from}
                                        to={revision.to}
                                    />
                                    {revision.explanation && (
                                        <p className="whitespace-pre-wrap">
                                            {revision.explanation}
                                        </p>
                                    )}
                                    <a
                                        href={revision.comparisonUrl}
                                        className="inline-flex min-h-11 items-center font-semibold text-nk-blue underline underline-offset-4 dark:text-sky-300"
                                    >
                                        {t('See what changed')}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    )}
                    <FeedPagination pagination={pagination} />
                </section>
            </SectionsLayout>
        </>
    );
}
