import { useEffect, useRef, useState, useSyncExternalStore } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import {
    DEFAULT_SETTINGS,
    loadSettings,
    saveSettings,
} from '@/lib/nk-alert-settings';
import type { NkAlertSettings as Settings } from '@/lib/nk-alert-settings';
import {
    isAlertSoundPlaying,
    startMissileAlert,
    stopMissileAlert,
    subscribeToAlertSound,
    unlockAlertSound,
} from '@/lib/nk-alert-sound';

/** The opt-in for the alert sound: off by default, with a preview, a volume and quiet hours. */
export default function NkAlertSettings() {
    const { t } = useTranslation();
    const [settings, setSettings] = useState<Settings>(DEFAULT_SETTINGS);
    const playing = useSyncExternalStore(
        subscribeToAlertSound,
        isAlertSoundPlaying,
        () => false,
    );

    // Read on the client only, so the server and the browser render the same first page.
    useEffect(() => {
        setSettings(loadSettings());
    }, []);

    // Leaving the page ends a preview, but never a real alarm (Escape and Stop are in the banner).
    const previewing = useRef(false);

    useEffect(() => {
        return () => {
            if (previewing.current) {
                stopMissileAlert();
            }
        };
    }, []);

    const update = (changes: Partial<Settings>) => {
        const next = { ...settings, ...changes };

        setSettings(next);
        saveSettings(next);
    };

    return (
        <section
            aria-labelledby="nk-alert"
            className="rounded-xl border border-slate-200 px-5 py-4 dark:border-slate-800"
        >
            <h2 id="nk-alert" className="font-display text-xl font-bold">
                {t('NK Alert')}
            </h2>
            <p className="mt-2 text-sm text-slate-700 dark:text-slate-300">
                {t(
                    'NK Alert is an optional sound for when South Korea or Japan report a North Korean missile launch. It is loud and unpleasant on purpose, and it plays until you press Stop.',
                )}
            </p>
            <p className="mt-2 text-sm font-semibold text-slate-800 dark:text-slate-200">
                {t(
                    'This is not an official warning. Never rely on it for your safety.',
                )}
            </p>

            <div className="mt-4 flex flex-col gap-3">
                <label className="flex min-h-11 items-center gap-3 text-[15px]">
                    <input
                        type="checkbox"
                        checked={settings.enabled}
                        onChange={(event) => {
                            // A click now lets the browser play the alarm later, by itself.
                            unlockAlertSound();
                            update({ enabled: event.target.checked });
                        }}
                        className="size-5"
                    />
                    {t('Enable NK Alert on this device')}
                </label>

                <label className="flex flex-col gap-1 text-[15px]">
                    <span>{t('Volume')}</span>
                    <input
                        type="range"
                        min={0}
                        max={100}
                        value={Math.round(settings.volume * 100)}
                        onChange={(event) =>
                            update({ volume: Number(event.target.value) / 100 })
                        }
                        className="h-11 w-full max-w-xs"
                    />
                </label>

                <label className="flex min-h-11 items-center gap-3 text-[15px]">
                    <input
                        type="checkbox"
                        checked={settings.quietHours}
                        onChange={(event) =>
                            update({ quietHours: event.target.checked })
                        }
                        className="size-5"
                    />
                    {t(
                        'Quiet hours: no sound from 22:00 to 07:00 on your device',
                    )}
                </label>

                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        onClick={() => {
                            previewing.current = true;
                            startMissileAlert(settings.volume);
                        }}
                        disabled={playing}
                        className="min-h-11 rounded-full border border-slate-300 px-4 text-sm font-semibold hover:bg-slate-100 disabled:opacity-50 dark:border-slate-700 dark:hover:bg-slate-800"
                    >
                        {t('Preview the sound')}
                    </button>
                    {playing && (
                        <button
                            type="button"
                            onClick={stopMissileAlert}
                            className="min-h-11 rounded-full bg-nk-red px-5 text-sm font-bold text-white"
                        >
                            {t('Stop')}
                        </button>
                    )}
                </div>

                <p
                    role="status"
                    className="text-sm text-slate-700 dark:text-slate-300"
                >
                    {playing
                        ? t(
                              'The sound is playing. Press Stop or Escape to end it.',
                          )
                        : ''}
                </p>
                <p className="text-sm text-slate-600 dark:text-slate-400">
                    {t(
                        'The sound stops by itself after 5 minutes. Your choices are saved on this device only.',
                    )}
                </p>
            </div>
        </section>
    );
}
