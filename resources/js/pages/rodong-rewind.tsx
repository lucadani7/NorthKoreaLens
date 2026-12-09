import { Head } from '@inertiajs/react';
import FeedPagination from '@/components/feed/feed-pagination';
import CheckInterval from '@/components/propaganda/check-interval';
import SectionsLayout from '@/components/sections-layout';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    revisions: {
        id: number;
        title: string;
        from: string | null;
        to: string;
        explanation: string | null;
        comparisonUrl: string;
    }[];
    pagination: App.Data.PaginationData;
};

export default function RodongRewind({ revisions, pagination }: Props) {
    const { t } = useTranslation();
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
                                    <h2 className="text-lg font-semibold">
                                        {revision.title}
                                    </h2>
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
