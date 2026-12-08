import { Head, Link, usePage } from '@inertiajs/react';
import { Rss } from 'lucide-react';
import TodayCard from '@/components/calendar/today-card';
import NewsEvent, { type NewsEventData } from '@/components/feed/news-event';
import PostCard from '@/components/feed/post-card';
import RodongIntroduction from '@/components/feed/rodong-introduction';
import { RODONG_SINMUN } from '@/hooks/use-section-tree';
import LaunchCounter from '@/components/launches/launch-counter';
import TopicFilter from '@/components/feed/topic-filter';
import SectionsLayout from '@/components/sections-layout';
import { useNewsVisit } from '@/hooks/use-news-visit';
import { useSectionGroupNames } from '@/hooks/use-section-group-names';
import { useTranslation } from '@/hooks/use-translation';
import { DEFAULT_SECTION, groupKeyOf } from '@/lib/section-groups';
import { home, rss } from '@/routes';
import { cn } from '@/lib/utils';
import { warningBox } from '@/lib/warning-colors';

type Props = {
    posts: App.Data.PostData[];
    events: NewsEventData[];
    pagination: App.Data.PaginationData;
    categories: App.Data.CategoryData[];
    activeCategory: string | null;
    activeSource?: string | null;
    showRodongIntro: boolean;
    showRodongSouthKoreaNote: boolean;
    activeSince: number | null;
    /** Topics with published posts in this section; empty outside a section. */
    topics: App.Data.TopicData[];
    activeTopic: string | null;
    /** Server time as ISO 8601. */
    now: string;
    /** "Today in the Inter-Korean Calendar", on the first page of the home page only. */
    calendarToday: App.Data.CalendarTodayData | null;
};

type SectionNote = {
    /** One string per paragraph. */
    paragraphs: string[];
    /** Shown in the warning yellow instead of the plain blue note. */
    warning?: boolean;
};

/** A short note at the top of a section, saying what it holds and how often it changes. */
const SECTION_NOTES: Record<string, SectionNote> = {
    'korea-now': {
        paragraphs: [
            'Videos about North Korea from KOREA NOW, the English YouTube channel of the South Korean news agency Yonhap. We check the channel every day; videos about other subjects are left out.',
        ],
    },
    'missiles-nuclear-program': {
        paragraphs: [
            'This section follows North Korea’s missile and nuclear programs: news and analysis, plus a log of the launches. The log gives the military term first and then says in plain words what it means.',
            'How the log is built: a launch counts as confirmed only when an official source (the South Korean Joint Chiefs of Staff or the Japanese Ministry of Defense) or two different news outlets report it. Every entry links its sources. Claims made only by North Korean state media are marked as claims, and we publish no total of our own.',
            'In the log you can turn on NK Alert, an optional alarm sound that plays when a ballistic missile launch is confirmed. It is off by default and is not an official warning.',
        ],
    },
    'travel-vlogs': {
        paragraphs: [
            'Governments generally advise you to avoid travel to North Korea altogether. Some YouTubers have visited the country, and this section collects their videos, but that does not mean you should go too. Remember that tourists see only what they are shown: an official guide accompanies them at all times.',
            'A small story of our own: in August 2026, the creator of NK Lens searched Booking for hotels in Pyongyang, just for fun. Booking offered only hotels in Seoul.',
        ],
        warning: true,
    },
};

/** What an empty section says, when it has something more useful to say than the default. */
const EMPTY_NOTES: Record<string, string> = {
    'korea-now':
        'No videos about North Korea yet. We check the channel every day, and new ones will appear here.',
    'travel-vlogs': 'No videos here yet.',
    documentaries: 'No videos here yet.',
};

const pagerLink =
    'flex h-11 items-center rounded-full border border-nk-blue px-5 text-sm font-semibold text-nk-blue hover:bg-nk-blue/10 dark:border-sky-300 dark:text-sky-300';

export default function Feed({
    posts,
    events,
    pagination,
    categories,
    activeCategory,
    activeSource,
    showRodongIntro,
    showRodongSouthKoreaNote,
    activeSince,
    topics,
    activeTopic,
    now: serverNow,
    calendarToday,
}: Props) {
    // The server's clock keeps relative times identical in the SSR HTML and after hydration.
    const now = new Date(serverNow);
    const previousVisit = useNewsVisit(
        activeCategory === DEFAULT_SECTION,
        serverNow,
    );
    const since = activeSince ?? previousVisit;
    const eventsByPost = new Map(
        events.map((event) => [event.leadPostId, event]),
    );
    const { t } = useTranslation();
    const { launchCounter } = usePage().props;
    // The Missiles and nuclear program section holds the launch log, as a tag next to its topics.
    const groupNames = useSectionGroupNames();
    const activeGroup = groupKeyOf(activeCategory);
    const activeGroupName = activeGroup ? groupNames[activeGroup] : null;
    const hasLaunchLog = activeCategory === 'missiles-nuclear-program';
    const current = categories.find(
        (category) => category.slug === activeCategory,
    );
    const isRodong = activeSource === RODONG_SINMUN;
    const title = isRodong ? 'Rodong Sinmun' : current?.name;
    const sectionNote = activeCategory ? SECTION_NOTES[activeCategory] : null;
    const emptyNote =
        (activeCategory && EMPTY_NOTES[activeCategory]) ??
        'Nothing here yet. New articles arrive every hour.';

    return (
        <>
            <Head title={title ?? t('Feed')} />

            <SectionsLayout active={activeCategory}>
                {/* On phones the sections are in the header menu; the current one is named here. */}
                <div className={isRodong ? undefined : 'lg:hidden'}>
                    {activeGroupName && (
                        <p className="text-sm font-medium text-slate-600 dark:text-slate-400">
                            {activeGroupName} <span aria-hidden="true">›</span>
                        </p>
                    )}
                    <h1 className="font-display text-2xl font-bold">{title}</h1>
                </div>

                {showRodongIntro && (
                    <RodongIntroduction
                        showSouthKoreaNote={showRodongSouthKoreaNote}
                    />
                )}

                {/* Not translated: RSS is called that everywhere. */}
                <div className="-mb-2 flex justify-end">
                    <a
                        href={rss.url(undefined, {
                            query: {
                                category: activeCategory ?? undefined,
                                topic: activeTopic ?? undefined,
                                source: activeSource ?? undefined,
                            },
                        })}
                        className="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-sm font-medium text-slate-600 hover:text-nk-blue hover:underline dark:text-slate-400 dark:hover:text-sky-300"
                    >
                        <Rss aria-hidden="true" className="size-4" />
                        RSS
                    </a>
                </div>

                <section
                    aria-label={t('Feed')}
                    className="flex max-w-2xl min-w-0 flex-1 flex-col gap-4"
                >
                    {sectionNote && (
                        <div
                            role={sectionNote.warning ? 'note' : undefined}
                            className={cn(
                                'flex flex-col gap-2 rounded-xl px-5 py-4 text-[15px] leading-relaxed',
                                sectionNote.warning
                                    ? cn('border-2', warningBox)
                                    : 'border-l-4 border-nk-blue bg-white text-slate-700 dark:bg-slate-900 dark:text-slate-300',
                            )}
                        >
                            {sectionNote.paragraphs.map((paragraph) => (
                                <p key={paragraph}>{t(paragraph)}</p>
                            ))}
                        </div>
                    )}

                    {calendarToday && (
                        <TodayCard today={calendarToday} linkToCalendar />
                    )}

                    {hasLaunchLog && activeTopic === null && (
                        <LaunchCounter counter={launchCounter} linkToLog />
                    )}

                    {since !== null && (
                        <Link
                            href={home(undefined, {
                                query: {
                                    topic: activeTopic ?? undefined,
                                    since:
                                        activeSince === null
                                            ? since
                                            : undefined,
                                },
                            })}
                            aria-current={
                                activeSince !== null ? 'true' : undefined
                            }
                            className={cn(
                                'self-start rounded-full border border-nk-blue px-4 py-2 text-sm font-semibold dark:border-sky-300',
                                activeSince === null
                                    ? 'text-nk-blue hover:bg-nk-blue/10 dark:text-sky-300'
                                    : 'bg-nk-blue text-white dark:bg-sky-300 dark:text-slate-950',
                            )}
                            preserveScroll
                        >
                            {t('Since your last visit')}
                        </Link>
                    )}

                    {activeCategory && (topics.length > 0 || hasLaunchLog) && (
                        <TopicFilter
                            category={activeCategory}
                            topics={topics}
                            active={activeTopic}
                            since={activeSince}
                            launchLog={hasLaunchLog ? 'link' : undefined}
                        />
                    )}

                    {posts.length === 0 ? (
                        <p className="rounded-xl bg-white p-8 text-center text-slate-600 dark:bg-slate-900 dark:text-slate-400">
                            {activeSince !== null
                                ? t('No articles since your last visit.')
                                : t(emptyNote)}
                        </p>
                    ) : (
                        posts.map((post) => {
                            const event = eventsByPost.get(post.id);

                            return event ? (
                                <NewsEvent
                                    key={`event-${event.id}`}
                                    event={event}
                                    now={now}
                                />
                            ) : (
                                <PostCard key={post.id} post={post} now={now} />
                            );
                        })
                    )}

                    {pagination.lastPage > 1 && (
                        <nav
                            aria-label={t('Pages')}
                            className="flex items-center justify-between gap-4 py-2"
                        >
                            {pagination.previousPageUrl ? (
                                <Link
                                    href={pagination.previousPageUrl}
                                    className={pagerLink}
                                >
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
                                <Link
                                    href={pagination.nextPageUrl}
                                    className={pagerLink}
                                >
                                    {t('Older')}
                                </Link>
                            ) : (
                                <span />
                            )}
                        </nav>
                    )}
                </section>
            </SectionsLayout>
        </>
    );
}
