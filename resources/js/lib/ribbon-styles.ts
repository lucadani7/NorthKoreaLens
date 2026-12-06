import { cn } from '@/lib/utils';

/** The look of a large button in the ribbon of sections, active (amber) or not. */
export function ribbonButton(active: boolean, wide = false): string {
    return cn(
        'flex min-h-20 flex-col items-center gap-1 rounded-md border px-2 py-2 text-center text-[13px] leading-4 font-medium text-[#15428b] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-nk-blue dark:text-[#e4eefc]',
        wide ? 'w-full' : 'w-28',
        active
            ? 'border-amber-500 bg-gradient-to-b from-amber-100 to-amber-300 dark:border-amber-400 dark:from-amber-900/60 dark:to-amber-800/70'
            : 'border-transparent hover:border-amber-400 hover:bg-gradient-to-b hover:from-amber-50 hover:to-amber-200 dark:hover:from-amber-900/40 dark:hover:to-amber-800/50',
    );
}
