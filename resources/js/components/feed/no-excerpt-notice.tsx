import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type Props = {
    reason: string;
    /** Whether the team's note follows, so the notice can point to it. */
    hasEditorialNote: boolean;
    className?: string;
};

/** Tells readers why a Rodong Sinmun post has no excerpt, instead of leaving the space empty. */
export default function NoExcerptNotice({
    reason,
    hasEditorialNote,
    className,
}: Props) {
    const { t } = useTranslation();

    const text =
        reason === 'propaganda_only'
            ? t(
                  'This Rodong Sinmun article contains only propaganda, with no verifiable facts, so there is nothing to summarise.',
              )
            : reason === 'text_not_found'
              ? t(
                    'The Rodong Sinmun site loads very slowly and often only in part, so we have not been able to read the text of this article yet. We will add the summary later.',
                )
              : null;

    if (text === null) {
        return null;
    }

    return (
        <p
            className={cn(
                'leading-relaxed text-slate-700 italic dark:text-slate-300',
                className,
            )}
        >
            {text}
            {reason === 'propaganda_only' && hasEditorialNote && (
                <> {t('The editorial note below explains the context.')}</>
            )}
        </p>
    );
}
