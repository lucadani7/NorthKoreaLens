import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            locale: string;
            locales: { code: string; name: string }[];
            languageChoice: {
                chosen: boolean;
                suggested: string | null;
                prompts: Record<string, string>;
            };
            translations: Record<string, string>;
            sections: App.Data.CategoryData[];
            launchCounter: App.Data.LaunchCounterData;
            report: { url: string; pageField: string | null } | null;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
