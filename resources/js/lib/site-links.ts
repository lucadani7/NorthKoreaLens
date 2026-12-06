import {
    about,
    editorialPolicy,
    howToHelp,
    sources,
    team,
    updates,
} from '@/routes';

/** Pages about NK Lens: the "About NK Lens" tab of the ribbon of sections, and the footer of every public page. */
export const SITE_LINKS = [
    { title: 'Who we are', href: about() },
    { title: 'Team', href: team() },
    { title: 'Editorial policy', href: editorialPolicy() },
    { title: 'Sources', href: sources() },
    { title: 'How you can help', href: howToHelp() },
    { title: 'Major updates', href: updates() },
];
