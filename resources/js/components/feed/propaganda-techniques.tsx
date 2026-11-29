import { ScanSearch } from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type Props = {
    techniques: string[];
    /** Badges only, for the feed cards; the post page also explains each technique. */
    compact?: boolean;
    className?: string;
};

/** The propaganda techniques found in a state-media article, so readers can spot them. */
export default function PropagandaTechniques({
    techniques,
    compact = false,
    className,
}: Props) {
    const { t } = useTranslation();

    const known: Record<string, { name: string; explanation: string }> = {
        personality_cult: {
            name: t('Personality cult'),
            explanation: t(
                'The leader is presented as infallible, and every success is credited to him.',
            ),
        },
        mobilisation_slogans: {
            name: t('Mobilisation slogans'),
            explanation: t(
                'Readers are urged to work harder and follow the Party, with slogans instead of facts.',
            ),
        },
        enemy_image: {
            name: t('Enemy image'),
            explanation: t(
                'Other countries, above all the United States and South Korea, are presented as enemies.',
            ),
        },
        triumphalism: {
            name: t('Triumphalism'),
            explanation: t(
                'Victories and invincibility are claimed without evidence that can be checked.',
            ),
        },
        formulaic_language: {
            name: t('Formulaic state-media language'),
            explanation: t(
                'Set phrases of state media that praise without giving details that can be checked.',
            ),
        },
    };

    const shown = techniques.filter((code) => code in known);

    if (shown.length === 0) {
        return null;
    }

    return (
        <section
            className={cn(
                'rounded-xl border border-nk-red-dark/40 bg-nk-red-dark/5 px-4 py-3 dark:border-red-400/40 dark:bg-red-400/5',
                className,
            )}
        >
            <h3 className="mb-2 flex items-center gap-1.5 text-sm font-bold text-nk-red-dark dark:text-red-300">
                <ScanSearch aria-hidden="true" className="size-4 shrink-0" />
                {t('Propaganda techniques detected')}
            </h3>

            {compact ? (
                <ul className="flex flex-wrap gap-1.5">
                    {shown.map((code) => (
                        <li
                            key={code}
                            className="rounded-full bg-nk-red-dark px-2.5 py-0.5 text-xs font-semibold text-white"
                        >
                            {known[code].name}
                        </li>
                    ))}
                </ul>
            ) : (
                <>
                    <ul className="flex flex-col gap-2">
                        {shown.map((code) => (
                            <li
                                key={code}
                                className="text-[15px] leading-relaxed"
                            >
                                <span className="mr-2 inline-block rounded-full bg-nk-red-dark px-2.5 py-0.5 text-xs font-semibold text-white">
                                    {known[code].name}
                                </span>
                                <span className="text-slate-800 dark:text-slate-200">
                                    {known[code].explanation}
                                </span>
                            </li>
                        ))}
                    </ul>
                    <p className="mt-2 text-xs text-slate-600 dark:text-slate-400">
                        {t(
                            'Found automatically in the text and checked by our editors.',
                        )}
                    </p>
                </>
            )}
        </section>
    );
}
