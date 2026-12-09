import { useTranslation } from '@/hooks/use-translation';

export default function CheckInterval({
    from,
    to,
}: {
    from: string | null;
    to: string;
}) {
    const { locale } = useTranslation();
    const date = new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeStyle: 'long',
        timeZone: 'UTC',
    });

    return (
        <p className="text-sm text-muted-foreground">
            {from && (
                <>
                    <time dateTime={from}>{date.format(new Date(from))}</time>
                    {' – '}
                </>
            )}
            <time dateTime={to}>{date.format(new Date(to))}</time>
        </p>
    );
}
