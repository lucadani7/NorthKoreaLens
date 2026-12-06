import { Link } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/calendar';
import { launches } from '@/routes';

type Props = {
    counter: App.Data.LaunchCounterData;
    /** On the missiles section: a link to the full log under the figures. */
    linkToLog?: boolean;
};

/** "Days since the last confirmed ballistic missile", in Korean time, with the last projectile of any kind below. */
export default function LaunchCounter({ counter, linkToLog = false }: Props) {
    const { t, locale } = useTranslation();

    return (
        <section
            aria-labelledby="launch-counter"
            className="rounded-xl border border-slate-200 bg-slate-50 px-5 py-4 dark:border-slate-800 dark:bg-slate-900"
        >
            {counter.days === null || counter.lastBallisticOn === null ? (
                <p id="launch-counter" className="text-[15px]">
                    {t(
                        'No confirmed ballistic missile launch is in the log yet.',
                    )}
                </p>
            ) : (
                <>
                    <p className="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <span className="font-display text-5xl leading-none font-bold tabular-nums">
                            {counter.days}
                        </span>
                        <span
                            id="launch-counter"
                            className="text-base font-semibold text-slate-800 dark:text-slate-200"
                        >
                            {t(
                                'Days since the last confirmed ballistic missile',
                            )}
                        </span>
                    </p>
                    <p className="mt-2 text-sm text-slate-700 dark:text-slate-300">
                        {t('Last confirmed ballistic missile: :date', {
                            date: formatDate(counter.lastBallisticOn, locale),
                        })}
                    </p>
                </>
            )}
            {counter.lastAnyOn !== null && (
                <p className="mt-1 text-sm text-slate-700 dark:text-slate-300">
                    {t('Last projectile of any kind: :date', {
                        date: formatDate(counter.lastAnyOn, locale),
                    })}
                </p>
            )}
            {linkToLog && (
                <p className="mt-3 text-sm">
                    <Link
                        href={launches()}
                        className="font-semibold underline underline-offset-2"
                    >
                        {t('See the full launch log')}
                    </Link>
                </p>
            )}
        </section>
    );
}
