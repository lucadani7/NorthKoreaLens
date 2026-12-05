import InlineMarkdown from '@/components/inline-markdown';

/** A paragraph whose lines all start with "|" is a table, written as in Markdown. */
export function isTable(paragraph: string): boolean {
    const lines = paragraph
        .trim()
        .split('\n')
        .filter((line) => line.trim() !== '');

    return (
        lines.length > 1 && lines.every((line) => line.trim().startsWith('|'))
    );
}

function cells(line: string): string[] {
    return line
        .trim()
        .replace(/^\||\|$/g, '')
        .split('|')
        .map((cell) => cell.trim());
}

/** Every cell has a line on its right, except the last one in the row, which sits on the outline. */
const CELL =
    'border-r border-slate-400 px-3 py-2 last:border-r-0 dark:border-slate-600';

/**
 * A comparison table inside an article: the first row is the heading, a "|---|" row is skipped,
 * and the first cell of every other row names it. Wide tables scroll sideways on small screens.
 */
export default function ArticleTable({ text }: { text: string }) {
    const rows = text
        .trim()
        .split('\n')
        .filter(
            (line) =>
                line.trim() !== '' && !/^\|[\s:|-]+\|?$/.test(line.trim()),
        )
        .map(cells);
    const [headings = [], ...body] = rows;

    return (
        <div className="overflow-x-auto rounded-lg border border-slate-500 dark:border-slate-500">
            <table className="w-full border-collapse text-left text-[15px] leading-snug">
                <thead className="border-b-2 border-slate-500 bg-slate-100 dark:border-slate-500 dark:bg-slate-800">
                    <tr>
                        {headings.map((heading, index) => (
                            <th
                                key={index}
                                scope="col"
                                className={`${CELL} font-semibold text-slate-900 dark:text-slate-100`}
                            >
                                <InlineMarkdown text={heading} />
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {body.map((row, rowIndex) => (
                        <tr
                            key={rowIndex}
                            className="border-t border-slate-400 align-top even:bg-slate-50 dark:border-slate-600 dark:even:bg-slate-800/40"
                        >
                            {row.map((cell, cellIndex) =>
                                cellIndex === 0 ? (
                                    <th
                                        key={cellIndex}
                                        scope="row"
                                        className={`${CELL} font-semibold text-slate-900 dark:text-slate-100`}
                                    >
                                        <InlineMarkdown text={cell} />
                                    </th>
                                ) : (
                                    <td key={cellIndex} className={CELL}>
                                        <InlineMarkdown text={cell} />
                                    </td>
                                ),
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
