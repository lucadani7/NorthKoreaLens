import type { LucideIcon } from 'lucide-react';
import { Monitor, Moon, Sun } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { Appearance } from '@/hooks/use-appearance';
import { useAppearance } from '@/hooks/use-appearance';
import { useTranslation } from '@/hooks/use-translation';
import { ribbonButton } from '@/lib/ribbon-styles';

const OPTIONS: { value: Appearance; icon: LucideIcon; label: string }[] = [
    { value: 'light', icon: Sun, label: 'Light mode' },
    { value: 'dark', icon: Moon, label: 'Dark mode' },
    { value: 'system', icon: Monitor, label: 'Use system setting' },
];

/** One large button in the ribbon of sections, "Theme": a menu with light, dark and the system setting. */
export default function ThemePicker() {
    const { appearance, updateAppearance } = useAppearance();
    const { t } = useTranslation();
    const Current =
        OPTIONS.find((option) => option.value === appearance)?.icon ?? Monitor;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button type="button" className={ribbonButton(false)}>
                    <Current
                        aria-hidden="true"
                        strokeWidth={1.5}
                        className="size-8 shrink-0 text-nk-blue dark:text-sky-300"
                    />
                    <span>{t('Theme')}</span>
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="min-w-52 rounded-xl p-1.5"
            >
                <DropdownMenuRadioGroup
                    value={appearance}
                    onValueChange={(value) =>
                        updateAppearance(value as Appearance)
                    }
                >
                    {OPTIONS.map(({ value, icon: Icon, label }) => (
                        <DropdownMenuRadioItem
                            key={value}
                            value={value}
                            className="cursor-pointer gap-2 rounded-lg py-2 text-sm"
                        >
                            <Icon aria-hidden="true" className="size-4" />
                            {t(label)}
                        </DropdownMenuRadioItem>
                    ))}
                </DropdownMenuRadioGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
