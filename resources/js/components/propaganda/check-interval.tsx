import { useTranslation } from '@/hooks/use-translation';

export default function CheckInterval({
    from,
    to,
    explain = false,
}: {
    from: string | null;
    to: string | null;
    explain?: boolean;
}) {
    const { locale, t } = useTranslation();
    const date = new Intl.DateTimeFormat(locale, {
        dateStyle: 'medium',
        timeStyle: 'long',
        timeZone: 'UTC',
    });

    if (explain) {
        const checks = [
            { label: t('Last check with the previous text'), timestamp: from },
            { label: t('First check with the changed text'), timestamp: to },
        ];

        return (
            <div className="space-y-2 text-sm text-muted-foreground">
                <h3 className="font-semibold">
                    {t('How did RodongRewind check?')}
                </h3>
                <dl>
                    {checks.map(
                        ({ label, timestamp }) =>
                            timestamp && (
                                <div
                                    key={label}
                                    className="flex flex-wrap gap-x-2"
                                >
                                    <dt className="font-medium">{label}</dt>
                                    <dd>
                                        <time dateTime={timestamp}>
                                            {date.format(new Date(timestamp))}
                                        </time>
                                    </dd>
                                </div>
                            ),
                    )}
                </dl>
                <p>
                    {t(
                        'RodongRewind detected the difference between the two checks. The exact time of the edit is unknown.',
                    )}
                </p>
            </div>
        );
    }

    return (
        <p className="text-sm text-muted-foreground">
            {from && (
                <>
                    <time dateTime={from}>{date.format(new Date(from))}</time>
                    {to && ' – '}
                </>
            )}
            {to && <time dateTime={to}>{date.format(new Date(to))}</time>}
        </p>
    );
}
