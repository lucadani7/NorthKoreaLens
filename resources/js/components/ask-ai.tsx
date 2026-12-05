import { usePage } from '@inertiajs/react';
import { Check, Copy, ExternalLink, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type Props = {
    post: App.Data.PostData;
};

/** Assistants that open with the question already typed in (the reader still presses send). */
const ASSISTANTS = [
    { name: 'ChatGPT', url: 'https://chatgpt.com/?q=' },
    { name: 'Claude', url: 'https://claude.ai/new?q=' },
    { name: 'Perplexity', url: 'https://www.perplexity.ai/search/new?q=' },
];

/** Gemini cannot be opened with a question in the link, so the question is copied first. */
const GEMINI_URL = 'https://gemini.google.com/app';

const link =
    'inline-flex h-10 items-center gap-1.5 rounded-full border border-violet-300 px-4 text-sm font-semibold text-violet-800 hover:bg-violet-100 dark:border-violet-800 dark:text-violet-200 dark:hover:bg-violet-900/40';

/**
 * "Ask an AI assistant": links that open the reader's own ChatGPT, Claude or Perplexity with a
 * question about the post. NK Lens sends nothing and sees nothing of the conversation.
 */
export default function AskAi({ post }: Props) {
    const { t, locale } = useTranslation();
    const { locales } = usePage().props;
    const [copied, setCopied] = useState(false);

    const language =
        locales.find((item) => item.code === locale)?.name ?? 'English';

    // What the post is, so the box and the question name it right: a curiosity is an
    // article, not a news story, and a YouTube post is a video.
    const kind = post.isPropaganda
        ? 'propaganda'
        : post.youtubeId || /youtu\.?be/.test(post.originalUrl ?? '')
          ? 'video'
          : post.source && post.category.slug === 'news'
            ? 'news'
            : 'article';

    const instruction = {
        propaganda:
            'This headline comes from North Korean state media. Explain what message the regime wants to send with it, which propaganda techniques it uses, and what independent sources generally report about the subject. Do not treat its claims as facts. Answer in :language.',
        news: 'Explain the background of this news story about North Korea for a general reader: who or what is mentioned, why it matters and what is generally known about it. Keep it short and factual, and say clearly what is uncertain. Answer in :language.',
        article:
            'Explain the background of this article about North Korea for a general reader: who or what is mentioned, why it matters and what is generally known about it. Keep it short and factual, and say clearly what is uncertain. Answer in :language.',
        video: 'Explain the background of this video about North Korea for a general reader: who or what it shows, why it matters and what is generally known about it. Keep it short and factual, and say clearly what is uncertain. Answer in :language.',
    }[kind];

    const heading = {
        propaganda: 'Ask an AI assistant about this story',
        news: 'Ask an AI assistant about this story',
        article: 'Ask an AI assistant about this article',
        video: 'Ask an AI assistant about this video',
    }[kind];

    const lines = [
        t(instruction, { language }),
        '',
        `${kind === 'propaganda' || kind === 'news' ? t('Headline') : t('Title')}: ${post.title}`,
        `${t('Source')}: ${post.source?.name ?? 'NK Lens'}`,
        post.publishedAt
            ? `${t('Date')}: ${post.publishedAt.slice(0, 10)}`
            : null,
        post.excerpt ? `${t('Excerpt')}: ${post.excerpt}` : null,
        post.editorialNote
            ? `${t('NK Lens note')}: ${post.editorialNote}`
            : null,
        post.originalUrl ? `${t('Link')}: ${post.originalUrl}` : null,
    ];
    const question = lines
        .filter((line): line is string => line !== null)
        .join('\n');

    const copy = async (): Promise<boolean> => {
        try {
            await navigator.clipboard.writeText(question);
            setCopied(true);

            return true;
        } catch {
            return false;
        }
    };

    return (
        <section
            id="ask-ai"
            aria-label={t(heading)}
            className="rounded-xl border border-violet-200 bg-violet-50 p-4 dark:border-violet-900 dark:bg-violet-950/40"
        >
            <h2 className="flex items-center gap-2 text-sm font-bold text-violet-900 dark:text-violet-200">
                <Sparkles aria-hidden="true" className="size-4" />
                {t(heading)}
            </h2>

            {/* 1. Assistants that open with the question already typed in. */}
            <p className="mt-3 text-sm text-slate-700 dark:text-slate-300">
                <span className="mr-1.5 inline-flex size-5 items-center justify-center rounded-full bg-violet-700 text-xs font-bold text-white">
                    1
                </span>
                {t(
                    'These open with the question already written. Just press send:',
                )}
            </p>
            <div className="mt-2 flex flex-wrap gap-2">
                {ASSISTANTS.map(({ name, url }) => (
                    <a
                        key={name}
                        href={url + encodeURIComponent(question)}
                        target="_blank"
                        rel="noopener noreferrer"
                        className={link}
                    >
                        {name}
                        <ExternalLink aria-hidden="true" className="size-3.5" />
                    </a>
                ))}
            </div>

            {/* 2. Any other assistant: copy the question, then paste it there. */}
            <p className="mt-4 text-sm text-slate-700 dark:text-slate-300">
                <span className="mr-1.5 inline-flex size-5 items-center justify-center rounded-full bg-violet-700 text-xs font-bold text-white">
                    2
                </span>
                {t(
                    'Using Gemini, Copilot, DeepSeek or another assistant? Copy the question and paste it into its chat:',
                )}
            </p>
            <div className="mt-2 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <button
                    type="button"
                    onClick={() => void copy()}
                    className={cn(
                        link,
                        'w-full max-w-full justify-center sm:w-auto',
                    )}
                >
                    {copied ? (
                        <Check aria-hidden="true" className="size-4" />
                    ) : (
                        <Copy aria-hidden="true" className="size-4" />
                    )}
                    {t('Copy the question')}
                </button>
                <a
                    href={GEMINI_URL}
                    target="_blank"
                    rel="noopener noreferrer"
                    onClick={() => void copy()}
                    className={cn(
                        link,
                        'w-full max-w-full justify-center sm:w-auto',
                    )}
                >
                    {t('Copy and open Gemini')}
                    <ExternalLink aria-hidden="true" className="size-3.5" />
                </a>
            </div>
            <p
                aria-live="polite"
                className={cn(
                    'text-sm font-semibold text-violet-800 dark:text-violet-200',
                    copied && 'mt-2',
                )}
            >
                {copied &&
                    t(
                        'Copied. Now open your assistant and paste the question into the chat (on a phone: touch and hold, then Paste).',
                    )}
            </p>

            <details className="mt-2 text-sm">
                <summary className="cursor-pointer text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">
                    {t('See the question')}
                </summary>
                <pre className="mt-2 max-w-full rounded-lg bg-white p-3 font-sans text-xs leading-relaxed [overflow-wrap:anywhere] whitespace-pre-wrap text-slate-700 dark:bg-slate-900 dark:text-slate-300">
                    {question}
                </pre>
            </details>

            <p className="mt-3 text-xs text-slate-600 dark:text-slate-400">
                {t(
                    'The assistant opens in your own account. NK Lens does not see your questions or the answers.',
                )}
            </p>
        </section>
    );
}
