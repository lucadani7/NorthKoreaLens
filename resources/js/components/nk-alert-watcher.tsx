import { Link } from '@inertiajs/react';
import { useEchoPublic } from '@laravel/echo-react';
import {
    Component,
    useCallback,
    useEffect,
    useState,
    useSyncExternalStore,
} from 'react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { loadSettings, markHandled, wasHandled } from '@/lib/nk-alert-settings';
import {
    canPlayAlertSound,
    isAlertSoundPlaying,
    isQuietHour,
    startMissileAlert,
    stopMissileAlert,
    subscribeToAlertSound,
    unlockAlertSound,
} from '@/lib/nk-alert-sound';
import { cn } from '@/lib/utils';
import { launches } from '@/routes';

type Latest = {
    level: 'alarm' | 'notice' | null;
    status: string | null;
    key: string | null;
    type: string | null;
};

const POLL_MS = 30_000;

/** Reverb needs its app key in the build; without it the pages only poll. */
const REVERB_ON = Boolean(import.meta.env.VITE_REVERB_APP_KEY);

/** Hears the server the moment the alert changes, over Reverb. */
function ReverbListener({ onChange }: { onChange: (latest: Latest) => void }) {
    useEchoPublic<Latest>('nk-alert', 'NkAlertChanged', onChange);

    return null;
}

/** If Reverb cannot connect, the page must go on: the 30-second poll still works. */
class Quiet extends Component<{ children: ReactNode }, { failed: boolean }> {
    state = { failed: false };

    static getDerivedStateFromError() {
        return { failed: true };
    }

    render() {
        return this.state.failed ? null : this.props.children;
    }
}

/**
 * Asks the server every 30 seconds whether a launch is under way. A banner shows what was reported. When a
 * ballistic missile was just confirmed, the alert sound plays for visitors who turned it on, outside their
 * quiet hours, until they press Stop. Without a click or key press on the page the browser keeps the sound
 * silent, so the banner then offers a button.
 */
export default function NkAlertWatcher() {
    const { t } = useTranslation();
    const [latest, setLatest] = useState<Latest | null>(null);
    const [hidden, setHidden] = useState<string | null>(null);
    const playing = useSyncExternalStore(
        subscribeToAlertSound,
        isAlertSoundPlaying,
        () => false,
    );

    const load = useCallback(async () => {
        try {
            const response = await fetch('/nk-alert/latest', {
                headers: { Accept: 'application/json' },
            });

            if (response.ok) {
                setLatest((await response.json()) as Latest);
            }
        } catch {
            // The next poll tries again.
        }
    }, []);

    useEffect(() => {
        void load();
        const timer = setInterval(() => {
            if (document.visibilityState === 'visible') {
                void load();
            }
        }, POLL_MS);
        const onVisible = () => {
            if (document.visibilityState === 'visible') {
                void load();
            }
        };

        document.addEventListener('visibilitychange', onVisible);

        return () => {
            clearInterval(timer);
            document.removeEventListener('visibilitychange', onVisible);
        };
    }, [load]);

    // The first click or key press lets the browser play the alert sound later, without another click.
    useEffect(() => {
        const settings = loadSettings();

        if (!settings.enabled) {
            return;
        }

        const unlock = () => unlockAlertSound();

        window.addEventListener('pointerdown', unlock, { once: true });
        window.addEventListener('keydown', unlock, { once: true });

        return () => {
            window.removeEventListener('pointerdown', unlock);
            window.removeEventListener('keydown', unlock);
        };
    }, []);

    const id =
        latest?.level && latest.key ? `${latest.level}:${latest.key}` : null;

    // A fresh alarm plays once per launch, if the visitor turned the sound on and it is not quiet hours.
    useEffect(() => {
        if (latest?.level !== 'alarm' || id === null || wasHandled(id)) {
            return;
        }

        const settings = loadSettings();

        if (!settings.enabled) {
            return;
        }

        if (settings.quietHours && isQuietHour(new Date())) {
            markHandled(id);

            return;
        }

        if (canPlayAlertSound()) {
            markHandled(id);
            startMissileAlert(settings.volume);
        }
    }, [latest, id]);

    const listener = REVERB_ON ? (
        <Quiet>
            <ReverbListener onChange={setLatest} />
        </Quiet>
    ) : null;

    if (
        latest === null ||
        latest.level === null ||
        id === null ||
        hidden === id ||
        wasHandled(`dismissed:${id}`)
    ) {
        return listener;
    }

    const alarm = latest.level === 'alarm';
    const message = alarm
        ? t('A ballistic missile launch has been confirmed.')
        : latest.type === 'nuclear-test'
          ? t(
                'A seismic event was detected near North Korea’s nuclear test site. It is not confirmed as a nuclear test.',
            )
          : latest.status === 'confirmed'
            ? t(
                  'A North Korean launch has been confirmed. It is not a confirmed ballistic missile.',
              )
            : t(
                  'A North Korean missile launch has been reported. It is not confirmed yet.',
              );
    // The alarm is enabled, but the browser has not been allowed to play it yet.
    const blocked =
        alarm && !playing && loadSettings().enabled && !wasHandled(id);

    const dismiss = () => {
        stopMissileAlert();
        markHandled(`dismissed:${id}`);
        setHidden(id);
    };

    return (
        <>
            {listener}
            <div
                role={alarm ? 'alert' : 'status'}
                className={cn(
                    'px-4 py-2 text-sm font-semibold md:px-6',
                    alarm
                        ? 'bg-nk-red text-white'
                        : 'bg-amber-200 text-amber-950',
                )}
            >
                <div className="mx-auto flex max-w-7xl flex-wrap items-center gap-x-4 gap-y-2">
                    <p className="min-w-0 flex-1">{message}</p>
                    <Link
                        href={launches()}
                        className="min-h-11 content-center underline underline-offset-2"
                    >
                        {t('Open the launch log')}
                    </Link>
                    {playing && (
                        <button
                            type="button"
                            onClick={stopMissileAlert}
                            className="min-h-11 rounded-full bg-white px-5 font-bold text-nk-red"
                        >
                            {t('Stop')}
                        </button>
                    )}
                    {blocked && (
                        <button
                            type="button"
                            onClick={() => {
                                markHandled(id);
                                startMissileAlert(loadSettings().volume);
                            }}
                            className="min-h-11 rounded-full bg-white px-4 font-bold text-nk-red"
                        >
                            {t('Play the alarm sound')}
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={dismiss}
                        className="min-h-11 rounded-full border border-current px-4"
                    >
                        {t('Dismiss')}
                    </button>
                </div>
            </div>
        </>
    );
}
