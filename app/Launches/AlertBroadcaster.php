<?php

namespace App\Launches;

use App\Events\NkAlertChanged;
use App\Http\Controllers\NkAlertController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Called when a launch is saved: refreshes the answer of /nk-alert/latest and, when the alert really changed,
 * tells the open pages through Reverb. If Reverb is down the site keeps working: the pages still ask
 * /nk-alert/latest every 30 seconds.
 */
class AlertBroadcaster
{
    private const LAST_KEY = 'nk-alert:last-broadcast';

    public static function refresh(): void
    {
        Cache::forget(NkAlertController::CACHE_KEY);

        $alert = NkAlertController::latest();

        if (Cache::get(self::LAST_KEY) === $alert) {
            return;
        }

        Cache::forever(self::LAST_KEY, $alert);

        try {
            NkAlertChanged::dispatch($alert);
        } catch (Throwable $exception) {
            Log::warning('nk-alert: the broadcast failed', ['error' => $exception->getMessage()]);
        }
    }
}
