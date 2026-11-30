import { MessageSquareWarning } from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

/** Warns readers before a post that quotes vulgar language. */
export default function StrongLanguageNotice({
    className,
}: {
    className?: string;
}) {
    const { t } = useTranslation();

    return (
        <p
            className={cn(
                'flex items-center gap-2 rounded-lg bg-amber-100 px-3 py-2 text-sm font-semibold text-amber-900 dark:bg-amber-400/10 dark:text-amber-200',
                className,
            )}
        >
            <MessageSquareWarning
                aria-hidden="true"
                className="size-4 shrink-0"
            />
            {t('Warning: this article contains a quote with vulgar language.')}
        </p>
    );
}
