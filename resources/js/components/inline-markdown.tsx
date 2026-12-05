import { Link } from '@inertiajs/react';
import { Fragment } from 'react';
import type { ReactNode } from 'react';
import KeepHyphenated from '@/components/keep-hyphenated';

type Segment = {
    text: string;
    strong: boolean;
    href?: string;
    start: number;
    end: number;
};

export type ParsedInlineText = {
    plainText: string;
    segments: Segment[];
};

export function parseInlineText(text: string): ParsedInlineText {
    const segments: Segment[] = [];
    let plainText = '';
    let sourcePosition = 0;

    const append = (value: string, strong: boolean, href?: string) => {
        if (value === '') {
            return;
        }

        const start = plainText.length;
        plainText += value;
        const segment = {
            text: value,
            strong,
            start,
            end: plainText.length,
        };
        segments.push(href === undefined ? segment : { ...segment, href });
    };

    for (const match of text.matchAll(
        /\*\*([^\n]+?)\*\*|\[([^\]\n]+)\]\((\/(?!\/)[^\s)]*|https:\/\/[^\s)]*)\)/g,
    )) {
        const index = match.index;
        const strongText = match[1];
        const linkText = match[2];
        const href = match[3];

        if (index === undefined || strongText === undefined) {
            if (
                index === undefined ||
                linkText === undefined ||
                href === undefined ||
                href.includes('\\')
            ) {
                continue;
            }

            append(text.slice(sourcePosition, index), false);
            append(linkText, false, href);
            sourcePosition = index + match[0].length;
            continue;
        }

        append(text.slice(sourcePosition, index), false);
        append(strongText, true);
        sourcePosition = index + match[0].length;
    }

    append(text.slice(sourcePosition), false);

    return { plainText, segments };
}

export function renderInlineTextRange(
    parsed: ParsedInlineText,
    start: number,
    end: number,
): ReactNode[] {
    return parsed.segments.flatMap((segment) => {
        const rangeStart = Math.max(start, segment.start);
        const rangeEnd = Math.min(end, segment.end);

        if (rangeStart >= rangeEnd) {
            return [];
        }

        const text = segment.text.slice(
            rangeStart - segment.start,
            rangeEnd - segment.start,
        );
        const content = <KeepHyphenated text={text} />;

        if (segment.href !== undefined) {
            if (segment.href.startsWith('https://')) {
                return [
                    <a
                        key={rangeStart}
                        href={segment.href}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="underline decoration-slate-400 decoration-dotted underline-offset-4 hover:decoration-solid dark:decoration-slate-500"
                    >
                        {content}
                    </a>,
                ];
            }

            return [
                <Link
                    key={rangeStart}
                    href={segment.href}
                    className="underline decoration-slate-400 decoration-dotted underline-offset-4 hover:decoration-solid dark:decoration-slate-500"
                >
                    {content}
                </Link>,
            ];
        }

        return [
            segment.strong ? (
                <strong key={rangeStart}>{content}</strong>
            ) : (
                <Fragment key={rangeStart}>{content}</Fragment>
            ),
        ];
    });
}

export default function InlineMarkdown({ text }: { text: string }) {
    const parsed = parseInlineText(text);

    return <>{renderInlineTextRange(parsed, 0, parsed.plainText.length)}</>;
}
