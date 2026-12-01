import { Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import KeepHyphenated from '@/components/keep-hyphenated';
import MarkdownArticle from '@/components/markdown-article';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    page: App.Data.PageData;
    terms: App.Data.GlossaryTermData[];
    /** The groups, in the order they are shown. */
    types: string[];
};

/** Lowercase, without accents, so "phenian" finds "Phenian" and "kim jong" finds "Kim Jong Un". */
function normalize(text: string): string {
    return text.normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase();
}

/** "Title: https://…" as the title, linked to the address. */
function SourceLine({ source }: { source: string }) {
    const match = source.match(/^(.*):\s+(https?:\/\/\S+)$/u);

    if (!match) {
        return <>{source}</>;
    }

    return (
        <a
            href={match[2]}
            target="_blank"
            rel="noopener noreferrer"
            className="underline underline-offset-2 hover:text-nk-blue-dark dark:hover:text-white"
        >
            {match[1]}
        </a>
    );
}

export default function Glossary({ page, terms, types }: Props) {
    const { t } = useTranslation();
    const [query, setQuery] = useState('');

    // Written out one by one, so the translation check finds every label.
    const titles: Record<string, string> = {
        person: t('People'),
        institution: t('Institutions'),
        publication: t('Publications'),
        ideology: t('Ideology'),
        place: t('Places'),
        term: t('Terms'),
    };

    const found = useMemo(() => {
        const needle = normalize(query.trim());

        if (needle === '') {
            return terms;
        }

        return terms.filter((term) =>
            normalize(
                [
                    term.name,
                    term.korean ?? '',
                    term.press ?? '',
                    term.birthName ?? '',
                    ...term.avoid,
                ].join(' '),
            ).includes(needle),
        );
    }, [query, terms]);

    return (
        <MarkdownArticle page={page} active="glossary">
            <div className="mt-8 flex flex-col gap-8">
                <label className="relative block">
                    <span className="sr-only">{t('Search the glossary')}</span>
                    <Search
                        aria-hidden="true"
                        className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-slate-500"
                    />
                    <input
                        type="search"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder={t('Search the glossary')}
                        className="min-h-12 w-full rounded-lg border border-slate-300 bg-white py-2 pr-3 pl-10 text-base dark:border-slate-700 dark:bg-slate-950"
                    />
                </label>

                {found.length === 0 && (
                    <p className="text-slate-600 dark:text-slate-400">
                        {t('No term matches your search.')}
                    </p>
                )}

                {types.map((type) => {
                    const group = found.filter((term) => term.type === type);

                    if (group.length === 0) {
                        return null;
                    }

                    return (
                        <section key={type}>
                            <h2 className="font-display text-xl font-bold">
                                {titles[type] ?? type}
                            </h2>

                            <dl className="mt-3 divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 dark:divide-slate-800 dark:border-slate-800">
                                {group.map((term) => (
                                    <div
                                        key={term.key}
                                        id={term.key}
                                        className="scroll-mt-24 px-4 py-4"
                                    >
                                        <dt className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                            <span className="text-lg font-bold">
                                                <KeepHyphenated
                                                    text={term.name}
                                                />
                                            </span>
                                            {term.korean && (
                                                <span
                                                    lang="ko"
                                                    className="text-slate-600 dark:text-slate-400"
                                                >
                                                    {term.korean}
                                                </span>
                                            )}
                                        </dt>
                                        <dd className="mt-2 flex flex-col gap-2">
                                            {term.birthName && (
                                                <p className="text-sm text-slate-600 dark:text-slate-400">
                                                    <span className="font-semibold">
                                                        {t('Name at birth:')}
                                                    </span>{' '}
                                                    {term.birthName}
                                                </p>
                                            )}

                                            {term.press && (
                                                <p className="text-sm text-slate-600 dark:text-slate-400">
                                                    <span className="font-semibold">
                                                        {t('In the press:')}
                                                    </span>{' '}
                                                    {term.press}
                                                </p>
                                            )}

                                            <p>{term.description}</p>

                                            {term.avoid.length > 0 && (
                                                <p className="text-sm text-slate-600 dark:text-slate-400">
                                                    <span className="font-semibold">
                                                        {t('We do not write:')}
                                                    </span>{' '}
                                                    {term.avoid.join(', ')}
                                                </p>
                                            )}

                                            {term.sources.length > 0 && (
                                                <details className="text-sm text-slate-600 dark:text-slate-400">
                                                    <summary className="cursor-pointer font-semibold">
                                                        {t('Sources')}
                                                    </summary>
                                                    <ul className="mt-1 list-disc pl-5">
                                                        {term.sources.map(
                                                            (source) => (
                                                                <li
                                                                    key={source}
                                                                    className="break-words"
                                                                >
                                                                    <SourceLine
                                                                        source={
                                                                            source
                                                                        }
                                                                    />
                                                                </li>
                                                            ),
                                                        )}
                                                    </ul>
                                                </details>
                                            )}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </section>
                    );
                })}
            </div>
        </MarkdownArticle>
    );
}
