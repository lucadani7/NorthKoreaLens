/**
 * Each kind of post has its own colour: news blue, propaganda red, society and culture green.
 */
export function isSocietyCulture(slug: string | null | undefined): boolean {
    return slug === 'society-culture';
}

/** The small label with the section name on a post. */
export function categoryBadge(slug: string): string {
    return isSocietyCulture(slug)
        ? 'bg-nk-green/10 text-nk-green-dark dark:bg-nk-green/30 dark:text-white'
        : 'bg-nk-blue/10 text-nk-blue-dark dark:bg-nk-blue/30 dark:text-white';
}
