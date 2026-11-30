import { router, usePage } from '@inertiajs/react';
import { Globe } from 'lucide-react';
import { useEffect, useState } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { update as updateLocale } from '@/routes/locale';

/** Search engines and link previews must see the page itself, not this screen. */
const BOT =
    /bot|crawl|spider|slurp|preview|facebookexternalhit|embedly|whatsapp|telegram/i;

/**
 * Shown once, on a new visitor's first page: every language listed alike, each in its own
 * name, the browser's language first as a suggestion. Closing it keeps the current language.
 * It opens only in the browser, after the page has loaded, so the page underneath stays readable
 * for anyone who arrived through a shared link.
 */
export default function LanguageWelcome() {
    const { locales, locale, languageChoice } = usePage().props;
    const [open, setOpen] = useState(false);

    useEffect(() => {
        if (!languageChoice.chosen && !BOT.test(navigator.userAgent)) {
            setOpen(true);
        }
    }, [languageChoice.chosen]);

    if (languageChoice.chosen) {
        return null;
    }

    const suggested = languageChoice.suggested;
    const ordered = suggested
        ? [
              ...locales.filter(({ code }) => code === suggested),
              ...locales.filter(({ code }) => code !== suggested),
          ]
        : locales;

    const promptCode = suggested ?? locale;
    const prompt = languageChoice.prompts[promptCode];
    const english = languageChoice.prompts.en;

    const choose = (code: string) => {
        setOpen(false);
        router.post(
            updateLocale.url(),
            { locale: code },
            { preserveScroll: true },
        );
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!next) {
                    choose(locale);
                }
            }}
        >
            <DialogContent className="max-h-[90dvh] overflow-y-auto rounded-2xl sm:max-w-md">
                <DialogTitle
                    lang={promptCode}
                    className="flex items-center gap-2 font-display text-xl font-bold"
                >
                    <Globe
                        aria-hidden="true"
                        className="size-6 text-nk-blue dark:text-sky-300"
                    />
                    {prompt}
                </DialogTitle>
                {promptCode !== 'en' && (
                    <DialogDescription lang="en">{english}</DialogDescription>
                )}

                <ul className="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                    {ordered.map(({ code, name }) => (
                        <li key={code}>
                            <button
                                type="button"
                                lang={code}
                                onClick={() => choose(code)}
                                className={cn(
                                    'flex min-h-12 w-full cursor-pointer items-center rounded-xl px-4 text-left text-base transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                    code === suggested
                                        ? 'bg-nk-blue font-semibold text-white hover:bg-nk-blue/90'
                                        : 'border border-border text-foreground hover:bg-muted active:bg-muted',
                                )}
                            >
                                {name}
                            </button>
                        </li>
                    ))}
                </ul>
            </DialogContent>
        </Dialog>
    );
}
