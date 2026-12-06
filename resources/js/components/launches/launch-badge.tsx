import { Link, usePage } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { launches } from '@/routes';

/** "36 days since the last confirmed ballistic missile", linking to the launch log. */
export default function LaunchBadge({
    onNavigate,
    onRibbon = false,
}: {
    onNavigate?: () => void;
    /** In the corner of the ribbon of sections (large screens), in its blue or grey, instead of the menu. */
    onRibbon?: boolean;
}) {
    const { launchCounter } = usePage().props;
    const { t } = useTranslation();

    if (launchCounter.days === null) {
        return null;
    }

    return (
        <Link
            href={launches()}
            onClick={onNavigate}
            className={cn(
                'flex min-h-11 items-center gap-2 rounded-full border px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2',
                onRibbon
                    ? 'border-[#8fb0df] text-[#15428b] hover:bg-white/60 focus-visible:outline-nk-blue dark:border-[#3f67a6] dark:text-[#e4eefc] dark:hover:bg-[#2b5290]'
                    : 'border-border text-foreground hover:bg-muted focus-visible:outline-nk-blue',
            )}
        >
            <span className="font-display text-base font-bold tabular-nums">
                {launchCounter.days}
            </span>
            <span>{t('Days since the last confirmed ballistic missile')}</span>
        </Link>
    );
}
