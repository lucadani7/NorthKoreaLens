import KeepHyphenated from '@/components/keep-hyphenated';
import { Head, Link } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { useEffect } from 'react';
import AskAi from '@/components/ask-ai';
import CheckInterval from '@/components/propaganda/check-interval';
import ArticleTable, { isTable } from '@/components/feed/article-table';
import EditorialNote from '@/components/feed/editorial-note';
import GlossaryText, { firstMentions } from '@/components/glossary-text';
import NoExcerptNotice from '@/components/feed/no-excerpt-notice';
import PropagandaTechniques from '@/components/feed/propaganda-techniques';
import NkLensLogo from '@/components/nk-lens-logo';
import PostAudioPlayer from '@/components/post-audio-player';
import PublishedAt from '@/components/published-at';
import SourceNotice from '@/components/feed/source-notice';
import StrongLanguageNotice from '@/components/feed/strong-language-notice';
import YouTubeEmbed from '@/components/youtube-embed';
import PropagandaBanner from '@/components/feed/propaganda-banner';
import SectionsLayout from '@/components/sections-layout';
import { Badge } from '@/components/ui/badge';
import { useTranslation } from '@/hooks/use-translation';
import { categoryBadge, isSocietyCulture } from '@/lib/category-colors';
import { cn } from '@/lib/utils';
import { warningBox } from '@/lib/warning-colors';
import { editorialPolicy, geography, home } from '@/routes';
import { create as createEditorialReport } from '@/routes/editorial-reports';
import { show } from '@/routes/posts';

type Revision = {
    id: number;
    before: string[];
    after: string[];
    anchor: string;
    from: string | null;
    to: string | null;
    explanation: string | null;
    changeTypeLabel: string | null;
};

type Props = {
    revisionHistory: Revision[];
    mapPlaces: { id: string; name: string }[];
    post: App.Data.PostData;
    /** Full text of a team post; null for articles from other sources. */
    body: string | null;
    /** Public MP3 URL only when this original article has current generated audio. */
    audioUrl: string | null;
    /** Server time as ISO 8601. */
    now: string;
    /** Up to three other posts that share a topic. */
    related: App.Data.PostData[];
    /** Glossary terms named in the text, linked at their first mention. */
    glossary: App.Data.GlossaryTermData[];
};

export default function Post({
    post,
    body,
    audioUrl,
    now,
    related,
    glossary,
    revisionHistory,
    mapPlaces,
}: Props) {
    const { t, locale } = useTranslation();
    useEffect(() => {
        const anchor = window.location.hash.slice(1);
        if (anchor.startsWith('rodong-revision-')) {
            document.getElementById(anchor)?.scrollIntoView();
        }
    }, [post.id, revisionHistory]);

    const author = post.source?.name ?? 'NK Lens';
    // Team posts use plain text with section headings, pipe tables and **strong** spans; raw HTML is never rendered.
    const paragraphs = (body ?? '')
        .split(/\n{2,}/)
        .filter((paragraph) => paragraph.trim() !== '');
    // Only ordinary paragraphs link to the glossary, not headings or tables.
    const glossaryLinks = firstMentions(
        paragraphs.map((paragraph) =>
            isTable(paragraph) || paragraph.startsWith('## ') ? '' : paragraph,
        ),
        glossary,
    );

    return (
        <>
            <Head title={post.title}>
                {post.excerpt && (
                    <meta name="description" content={post.excerpt} />
                )}
            </Head>

            <SectionsLayout active={post.category.slug} className="max-w-3xl">
                <article
                    className={cn(
                        'overflow-hidden rounded-xl bg-white shadow-sm dark:bg-slate-900',
                        post.isPropaganda && 'border-2 border-nk-red-dark',
                        isSocietyCulture(post.category.slug) &&
                            'border-t-4 border-nk-green',
                    )}
                >
                    {post.isPropaganda && <PropagandaBanner />}

                    <div className="flex flex-col gap-5 p-6 sm:p-8">
                        <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-slate-600 dark:text-slate-400">
                            {post.source?.logoUrl && (
                                <img
                                    src={post.source.logoUrl}
                                    alt=""
                                    loading="lazy"
                                    decoding="async"
                                    className="size-8 rounded-md border border-slate-200 bg-white object-contain p-0.5 dark:border-slate-700"
                                />
                            )}
                            {!post.source && (
                                <span
                                    aria-hidden="true"
                                    className="flex size-8 items-center justify-center rounded-md bg-nk-blue/10 dark:bg-nk-blue/30"
                                >
                                    <NkLensLogo className="size-6 text-nk-blue dark:text-sky-300" />
                                </span>
                            )}
                            <span className="font-semibold text-slate-900 dark:text-slate-100">
                                {author}
                            </span>
                            {post.publishedAt && (
                                <PublishedAt
                                    publishedAt={post.publishedAt}
                                    locale={locale}
                                    now={new Date(now)}
                                    hasExactTime={post.hasExactPublicationTime}
                                />
                            )}
                            {!post.isPropaganda && (
                                <span
                                    className={cn(
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        categoryBadge(post.category.slug),
                                    )}
                                >
                                    {post.category.name}
                                </span>
                            )}
                        </div>

                        {/* Team posts not yet translated into the reader's language. */}
                        {!post.source && post.contentLocale !== locale && (
                            <p
                                className={cn(
                                    'rounded-lg border-2 px-4 py-3 text-sm',
                                    warningBox,
                                )}
                            >
                                {t(
                                    'This post is not yet available in your language, so you are reading it in English.',
                                )}
                            </p>
                        )}

                        <h1
                            lang={post.contentLocale}
                            className="font-display text-3xl leading-tight font-bold sm:text-4xl"
                        >
                            <KeepHyphenated text={post.title} />
                        </h1>
                        {post.originalTitle && (
                            <p className="text-sm text-muted-foreground">
                                {post.originalTitle}
                            </p>
                        )}

                        {audioUrl && (
                            <PostAudioPlayer
                                postId={post.id}
                                audioUrl={audioUrl}
                                title={post.title}
                                category={post.category.name}
                                imageUrl={post.imageUrl}
                                label={t('Automated voice narration')}
                            />
                        )}

                        {post.youtubeId ? (
                            <div className="overflow-hidden rounded-lg">
                                <YouTubeEmbed
                                    videoId={post.youtubeId}
                                    title={post.title}
                                    thumbnailUrl={post.imageUrl}
                                />
                            </div>
                        ) : (
                            post.imageUrl && (
                                <figure className="flex flex-col gap-1.5">
                                    <img
                                        src={post.imageUrl}
                                        alt=""
                                        referrerPolicy="no-referrer"
                                        className="aspect-video w-full rounded-lg bg-slate-200 object-cover dark:bg-slate-800"
                                    />
                                    {/* Free licences (e.g. CC BY-SA) require the author and licence next to the photo. */}
                                    {post.imageCredit && (
                                        <figcaption className="text-xs text-slate-600 dark:text-slate-400">
                                            {t('Photo:')} {post.imageCredit}
                                        </figcaption>
                                    )}
                                </figure>
                            )
                        )}

                        {post.strongLanguage && <StrongLanguageNotice />}

                        {paragraphs.length > 0 ? (
                            <div
                                lang={post.contentLocale}
                                className="flex flex-col gap-4 text-[17px] leading-relaxed text-slate-800 dark:text-slate-200"
                            >
                                {post.epigraph && (
                                    <p className="py-2 text-center font-bold whitespace-pre-line italic">
                                        <KeepHyphenated text={post.epigraph} />
                                    </p>
                                )}
                                {paragraphs.map((paragraph, index) =>
                                    isTable(paragraph) ? (
                                        <ArticleTable
                                            key={index}
                                            text={paragraph}
                                        />
                                    ) : paragraph.startsWith('## ') ? (
                                        <h2
                                            key={index}
                                            className="pt-3 text-xl font-bold text-slate-900 dark:text-slate-100"
                                        >
                                            <KeepHyphenated
                                                text={paragraph.slice(3).trim()}
                                            />
                                        </h2>
                                    ) : (
                                        <p
                                            key={index}
                                            className="whitespace-pre-line"
                                        >
                                            <GlossaryText
                                                text={paragraph}
                                                terms={glossaryLinks[index]}
                                            />
                                        </p>
                                    ),
                                )}
                            </div>
                        ) : post.excerpt ? (
                            <p className="text-[17px] leading-relaxed text-slate-800 dark:text-slate-200">
                                <KeepHyphenated text={post.excerpt} />
                            </p>
                        ) : (
                            post.noExcerptReason && (
                                <NoExcerptNotice
                                    reason={post.noExcerptReason}
                                    hasEditorialNote={!!post.editorialNote}
                                    className="text-[17px]"
                                />
                            )
                        )}

                        <PropagandaTechniques
                            techniques={post.propagandaTechniques}
                        />

                        {post.source?.notice && (
                            <SourceNotice notice={post.source.notice} />
                        )}

                        {post.editorialNote && (
                            <EditorialNote note={post.editorialNote} />
                        )}

                        {/* Not on posts from sources that forbid AI tools (e.g. Yonhap). */}
                        {!post.source?.forbidsAi && <AskAi post={post} />}

                        {mapPlaces.length > 0 && (
                            <section
                                aria-labelledby="post-map-places"
                                className="space-y-2"
                            >
                                <h2
                                    id="post-map-places"
                                    className="text-xl font-semibold"
                                >
                                    {t('Places on the map')}
                                </h2>
                                <ul className="space-y-1">
                                    {mapPlaces.map((place) => (
                                        <li
                                            key={place.id}
                                            className="flex flex-wrap items-baseline gap-x-3"
                                        >
                                            <span>{place.name}</span>
                                            <Link
                                                href={geography(
                                                    { locale },
                                                    {
                                                        query: {
                                                            place: place.id,
                                                        },
                                                    },
                                                )}
                                                aria-label={
                                                    t('See on the map') +
                                                    ' · ' +
                                                    place.name
                                                }
                                                className="inline-flex min-h-11 items-center font-semibold text-nk-blue underline dark:text-sky-300"
                                            >
                                                {t('See on the map')}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        {revisionHistory.length > 0 && (
                            <section
                                aria-labelledby="revision-history"
                                className="space-y-4 border-t border-slate-200 pt-4 dark:border-slate-700"
                            >
                                <h2
                                    id="revision-history"
                                    className="text-xl font-semibold"
                                >
                                    {t('Revision history')}
                                </h2>
                                {revisionHistory.map((revision) => (
                                    <div
                                        key={revision.id}
                                        id={revision.anchor}
                                        className="scroll-mt-24 space-y-2"
                                    >
                                        <div className="flex flex-wrap items-baseline gap-2">
                                            <p className="font-semibold">
                                                {t(
                                                    'The article text changed between two checks',
                                                )}
                                            </p>
                                            {revision.changeTypeLabel && (
                                                <Badge variant="secondary">
                                                    {revision.changeTypeLabel}
                                                </Badge>
                                            )}
                                        </div>
                                        <CheckInterval
                                            from={revision.from}
                                            to={revision.to}
                                            explain
                                        />
                                        {revision.before.length > 0 && (
                                            <div>
                                                <h3 className="font-medium">
                                                    {t('Before')}
                                                </h3>
                                                {revision.before.map(
                                                    (passage, index) => (
                                                        <p key={index}>
                                                            <del>{passage}</del>
                                                        </p>
                                                    ),
                                                )}
                                            </div>
                                        )}
                                        {revision.after.length > 0 && (
                                            <div>
                                                <h3 className="font-medium">
                                                    {t('After')}
                                                </h3>
                                                {revision.after.map(
                                                    (passage, index) => (
                                                        <p key={index}>
                                                            <ins>{passage}</ins>
                                                        </p>
                                                    ),
                                                )}
                                            </div>
                                        )}
                                        {revision.explanation && (
                                            <p className="whitespace-pre-wrap">
                                                {revision.explanation}
                                            </p>
                                        )}
                                    </div>
                                ))}
                            </section>
                        )}

                        <div className="flex min-w-0 flex-wrap items-center gap-3">
                            {post.originalUrl && (
                                <a
                                    href={post.originalUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex h-11 w-fit items-center gap-2 rounded-full border border-nk-blue px-5 text-sm font-semibold text-nk-blue hover:bg-nk-blue/10 dark:border-sky-300 dark:text-sky-300"
                                >
                                    {post.youtubeId
                                        ? t('Watch on YouTube')
                                        : t('Read on :source', {
                                              source: author,
                                          })}
                                    <ExternalLink
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                </a>
                            )}
                            <Link
                                href={createEditorialReport.url(
                                    { locale },
                                    { query: { post: post.id } },
                                )}
                                className="inline-flex min-h-11 items-center gap-2 rounded-full border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-nk-blue dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                {t('Report an issue with this article')}
                            </Link>
                        </div>

                        {post.source?.forbidsAi && (
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                {t(
                                    'At the request of :source, we do not use AI tools on this content.',
                                    { source: post.source.name },
                                )}
                            </p>
                        )}

                        {post.linkWithheld && (
                            <p className="text-sm text-slate-600 dark:text-slate-400">
                                {t(
                                    'In South Korea the law restricts access to North Korean websites, so we do not link to the original.',
                                )}{' '}
                                <Link
                                    href={editorialPolicy()}
                                    className="font-semibold text-nk-blue underline underline-offset-4 dark:text-sky-300"
                                >
                                    {t('Learn more')}
                                </Link>
                            </p>
                        )}
                    </div>
                </article>

                {post.topics.length > 0 && (
                    <nav
                        aria-label={t('Topics')}
                        className="flex flex-wrap gap-2"
                    >
                        {post.topics.map((topic) => (
                            <Link
                                key={topic.id}
                                href={home(undefined, {
                                    query: {
                                        category: post.category.slug,
                                        topic: topic.slug,
                                    },
                                })}
                                className="flex min-h-9 items-center rounded-full border border-slate-300 bg-white px-3 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                {topic.name}
                            </Link>
                        ))}
                    </nav>
                )}

                {related.length > 0 && (
                    <section
                        aria-label={t('More on this topic')}
                        className="rounded-xl bg-white p-5 shadow-sm dark:bg-slate-900"
                    >
                        <h2 className="font-display text-lg font-bold">
                            {t('More on this topic')}
                        </h2>
                        <ul className="mt-3 flex flex-col divide-y divide-slate-100 dark:divide-slate-800">
                            {related.map((item) => (
                                <li key={item.id}>
                                    <Link
                                        href={show({ post: item.id })}
                                        lang={item.contentLocale}
                                        className="block py-3 font-semibold text-nk-blue hover:underline dark:text-sky-300"
                                    >
                                        {item.title}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </SectionsLayout>
        </>
    );
}
