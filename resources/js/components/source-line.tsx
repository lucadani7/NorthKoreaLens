/** A "Title: https://…" source line, shown as the title linked to the address. */
export default function SourceLine({ source }: { source: string }) {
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
