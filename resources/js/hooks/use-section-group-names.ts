import { useTranslation } from '@/hooks/use-translation';

/** The names of the section groups ("Security", "Daily life", ...) in the visitor's language. */
export function useSectionGroupNames(): Record<string, string> {
    const { t } = useTranslation();

    return {
        'current-affairs': t('Current affairs'),
        security: t('Security'),
        'daily-life': t('Daily life'),
        media: t('Media'),
        context: t('Context'),
        reference: t('Reference'),
        other: t('More'),
    };
}
