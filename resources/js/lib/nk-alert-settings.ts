const STORAGE_KEY = 'nk-alert';

export type NkAlertSettings = {
    enabled: boolean;
    /** 0 to 1. */
    volume: number;
    quietHours: boolean;
};

export const DEFAULT_SETTINGS: NkAlertSettings = {
    enabled: false,
    volume: 0.5,
    quietHours: true,
};

/** The choices live on this device only; storage can be blocked, so every access is guarded. */
export function loadSettings(): NkAlertSettings {
    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}');

        return {
            enabled: saved.enabled === true,
            volume:
                typeof saved.volume === 'number'
                    ? Math.min(Math.max(saved.volume, 0), 1)
                    : DEFAULT_SETTINGS.volume,
            quietHours: saved.quietHours !== false,
        };
    } catch {
        return DEFAULT_SETTINGS;
    }
}

export function saveSettings(settings: NkAlertSettings): void {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(settings));
    } catch {
        // The choices then last until the page is closed.
    }
}

const HANDLED_KEY = 'nk-alert-handled';

/** The launches whose alarm already played or was dismissed in this tab, as "level:key". */
export function wasHandled(id: string): boolean {
    try {
        return (sessionStorage.getItem(HANDLED_KEY) ?? '')
            .split(',')
            .includes(id);
    } catch {
        return false;
    }
}

export function markHandled(id: string): void {
    try {
        const handled = (sessionStorage.getItem(HANDLED_KEY) ?? '')
            .split(',')
            .filter(Boolean);

        sessionStorage.setItem(
            HANDLED_KEY,
            [...handled, id].slice(-20).join(','),
        );
    } catch {
        // Without storage, the banner can come back after a reload.
    }
}
