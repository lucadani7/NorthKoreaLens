import { ChevronDown } from 'lucide-react';
import PostCard from '@/components/feed/post-card';
import { useTranslation } from '@/hooks/use-translation';

export type NewsEventData = {
    id: number;
    leadPostId: number;
    title: string;
    posts: App.Data.PostData[];
};

export default function NewsEvent({
    event,
    now,
}: {
    event: NewsEventData;
    now: Date;
}) {
    const { t } = useTranslation();
    const sources = new Map(
        event.posts.map((post) => [
            post.source?.id ?? null,
            post.source?.name ?? 'NK Lens',
        ]),
    );

    return (
        <details className="group rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
            <summary className="flex cursor-pointer list-none items-center justify-between gap-4 rounded-xl px-5 py-4 font-display text-lg font-bold focus-visible:outline-2 focus-visible:outline-nk-blue [&::-webkit-details-marker]:hidden">
                <span className="flex flex-col gap-1">
                    <span>{event.title}</span>
                    <span className="font-sans text-sm font-medium text-nk-blue group-open:hidden dark:text-sky-300">
                        {t('View articles and sources')}
                    </span>
                </span>
                <ChevronDown
                    aria-hidden="true"
                    className="size-5 shrink-0 group-open:rotate-180"
                />
            </summary>
            <div className="flex flex-col gap-4 px-4 pb-4">
                <div>
                    <p className="text-sm font-semibold">
                        {t('Reporting sources')}
                    </p>
                    <ul className="flex flex-wrap gap-2 pt-2">
                        {Array.from(sources, ([id, name]) => (
                            <li
                                key={id ?? 'nk-lens'}
                                className="rounded-full bg-slate-100 px-3 py-1 text-sm dark:bg-slate-800"
                            >
                                {name}
                            </li>
                        ))}
                    </ul>
                </div>
                {event.posts.map((post) => (
                    <PostCard key={post.id} post={post} now={now} />
                ))}
            </div>
        </details>
    );
}
