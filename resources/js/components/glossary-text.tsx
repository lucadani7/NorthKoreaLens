import { Link } from '@inertiajs/react';
import { Fragment } from 'react';
import type { ReactNode } from 'react';
import KeepHyphenated from '@/components/keep-hyphenated';
import { glossary } from '@/routes';

type Term = App.Data.GlossaryTermData;

/** Escapes a name for use in a regular expression. */
function escape(text: string): string {
    return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/** Where a term's name first appears in a text, ignoring case, as a whole word; -1 when it does not. */
export function findTerm(text: string, term: Term): number {
    const match = new RegExp(
        `(?<![\\p{L}\\p{N}])${escape(term.name)}(?![\\p{L}\\p{N}])`,
        'iu',
    ).exec(text);

    return match ? match.index : -1;
}

/**
 * For each paragraph, the terms whose first mention in the article is in it: a term is linked
 * once, where the reader meets it first, not every time it comes up.
 */
export function firstMentions(paragraphs: string[], terms: Term[]): Term[][] {
    const linked = new Set<string>();

    return paragraphs.map((paragraph) =>
        terms.filter((term) => {
            if (linked.has(term.key) || findTerm(paragraph, term) === -1) {
                return false;
            }

            linked.add(term.key);

            return true;
        }),
    );
}

/**
 * A paragraph in which the first mention of each given term links to its glossary entry, with
 * the short explanation as a tooltip. The rest of the text is shown as usual.
 */
export default function GlossaryText({
    text,
    terms,
}: {
    text: string;
    terms: Term[];
}) {
    const marks = terms
        .map((term) => ({ term, index: findTerm(text, term) }))
        .filter(({ index }) => index !== -1)
        .sort((a, b) => a.index - b.index);

    if (marks.length === 0) {
        return <KeepHyphenated text={text} />;
    }

    const parts: ReactNode[] = [];
    let position = 0;

    for (const { term, index } of marks) {
        // Overlapping names (one inside another) keep only the first.
        if (index < position) {
            continue;
        }

        const end = index + term.name.length;

        parts.push(
            <Fragment key={`text-${index}`}>
                <KeepHyphenated text={text.slice(position, index)} />
            </Fragment>,
            <Link
                key={term.key}
                href={`${glossary().url}#${term.key}`}
                title={term.description}
                className="underline decoration-slate-400 decoration-dotted underline-offset-4 hover:decoration-solid dark:decoration-slate-500"
            >
                <KeepHyphenated text={text.slice(index, end)} />
            </Link>,
        );
        position = end;
    }

    parts.push(
        <Fragment key="text-end">
            <KeepHyphenated text={text.slice(position)} />
        </Fragment>,
    );

    return <>{parts}</>;
}
