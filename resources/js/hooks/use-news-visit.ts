import { useEffect, useState } from 'react';

const LAST_SEEN_KEY = 'nk-lens:news:last-seen';
const VISIT_IDLE_SECONDS = 30 * 60;

type Visit = {
    cutoff: number | null;
    lastSeen: number;
};

// Inertia navigation keeps this document alive. A fresh page load starts a visit.
let visit: Visit | null = null;

export function useNewsVisit(isNews: boolean, serverNow: string) {
    const [cutoff, setCutoff] = useState<number | null>(null);

    useEffect(() => {
        if (!isNews) {
            return;
        }

        try {
            const now = Math.floor(Date.parse(serverNow) / 1000);
            const saved = Number(localStorage.getItem(LAST_SEEN_KEY));
            const currentVisit = visit;
            const stillVisiting =
                currentVisit !== null &&
                now - currentVisit.lastSeen < VISIT_IDLE_SECONDS;
            const previous = stillVisiting
                ? currentVisit.cutoff
                : saved > 0 && saved <= now
                  ? saved
                  : null;

            visit = {
                cutoff: previous,
                lastSeen: Math.max(now, currentVisit?.lastSeen ?? 0),
            };
            localStorage.setItem(
                LAST_SEEN_KEY,
                String(Math.max(now, saved || 0)),
            );
            setCutoff(previous);
        } catch {
            // The feed still works when browser storage is unavailable.
        }
    }, [isNews, serverNow]);

    return isNews ? cutoff : null;
}
