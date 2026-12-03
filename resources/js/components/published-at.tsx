import { useEffect, useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import {
    dateAgoInTimeZone,
    formatPublishedAt,
    publishedAtDateTimeValue,
    timeAgo,
} from '@/lib/time';

type Props = {
    publishedAt: string;
    locale: string;
    now: Date;
    hasExactTime?: boolean;
    className?: string;
};

export default function PublishedAt({
    publishedAt,
    locale,
    now,
    hasExactTime = true,
    className,
}: Props) {
    const [dateTimeLabel, setDateTimeLabel] = useState<string | null>(null);
    const { t } = useTranslation();

    useEffect(() => {
        setDateTimeLabel(formatPublishedAt(publishedAt, locale, hasExactTime));
    }, [hasExactTime, locale, publishedAt]);
    const relativeLabel = hasExactTime
        ? timeAgo(publishedAt, locale, now, t)
        : dateAgoInTimeZone(publishedAt, locale, now, 'Asia/Pyongyang');

    return (
        <time
            dateTime={publishedAtDateTimeValue(publishedAt, hasExactTime)}
            className={className}
        >
            {dateTimeLabel && (
                <>
                    <span>{dateTimeLabel}</span>
                    <span aria-hidden="true"> · </span>
                </>
            )}
            {relativeLabel}
        </time>
    );
}
