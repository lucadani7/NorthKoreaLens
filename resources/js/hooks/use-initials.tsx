import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

export type GetInitialsFn = (fullName: string) => string;

function getInitial(name: string): string {
    return Array.from(name)[0] ?? '';
}

/** Capitals follow the interface language: in Turkish the capital of "i" is "İ", not "I". */
export function useInitials(): GetInitialsFn {
    const { locale } = usePage().props;

    return useCallback(
        (fullName: string): string => {
            const names = fullName.trim().split(/\s+/u).filter(Boolean);

            if (names.length === 0) {
                return '';
            }

            if (names.length === 1) {
                return getInitial(names[0]).toLocaleUpperCase(locale);
            }

            const firstInitial = getInitial(names[0]);
            const lastInitial = getInitial(names[names.length - 1]);

            return `${firstInitial}${lastInitial}`.toLocaleUpperCase(locale);
        },
        [locale],
    );
}
