import { usePage } from '@inertiajs/react';
import { setUrlDefaults } from '@/wayfinder';

/**
 * Public pages have the language in the address (/de/glossary). Links made with the generated
 * route functions, such as glossary(), take it from here: the language of the page being shown.
 * Called by every layout, which renders before the page inside it.
 */
export function useUrlLocale(): void {
    const { locale } = usePage<{ locale: string }>().props;

    setUrlDefaults({ locale });
}
