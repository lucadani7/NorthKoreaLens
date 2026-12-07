import {
    about,
    editorialPolicy,
    howToHelp,
    sources,
    team,
    updates,
} from '@/routes';
import { index as editorialReports } from '@/routes/editorial-reports';

/** Pages about NK Lens: the "About NK Lens" tab of the ribbon of sections. */
export function siteLinks(locale: string) {
    return [
        { title: 'Who we are', href: about({ locale }) },
        { title: 'Team', href: team({ locale }) },
        { title: 'Editorial policy', href: editorialPolicy({ locale }) },
        { title: 'Sources', href: sources({ locale }) },
        {
            title: 'Editorial report journal',
            href: editorialReports({ locale }),
        },
        { title: 'How you can help', href: howToHelp({ locale }) },
        { title: 'Major updates', href: updates({ locale }) },
    ];
}
