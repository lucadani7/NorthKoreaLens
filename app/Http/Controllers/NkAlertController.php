<?php

namespace App\Http\Controllers;

use App\Calendar\IntercoreanCalendar;
use App\Models\LaunchEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * What the open pages ask every half minute: is there a launch right now? The answer is cached for 10 seconds,
 * so many visitors cost one query.
 *
 * "alarm": a ballistic missile was confirmed in the last 30 minutes (the alert sound may play).
 * "notice": a launch was reported, or confirmed but not ballistic, in the last 2 hours (a banner, no sound).
 * null: nothing to show.
 */
class NkAlertController extends Controller
{
    public const CACHE_KEY = 'nk-alert:latest';

    public function __invoke(): JsonResponse
    {
        $latest = Cache::remember(self::CACHE_KEY, 10, fn () => self::latest());

        return response()->json($latest)->header('Cache-Control', 'public, max-age=10');
    }

    /** @return array{level: string|null, status: string|null, key: string|null, type: string|null, at: string|null} */
    public static function latest(): array
    {
        // Entries imported from the data file have old dates: only launches of the last two days can alert.
        $since = now(IntercoreanCalendar::TIME_ZONE)->subDay()->toDateString();

        $best = null;

        foreach (LaunchEvent::visible()
            ->whereIn('status', [LaunchEvent::REPORTED, LaunchEvent::CONFIRMED])
            ->where('launched_on', '>=', $since)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get() as $launch) {
            $moment = $launch->confirmed_at ?? $launch->created_at;
            $level = match (true) {
                $launch->status === LaunchEvent::CONFIRMED && $launch->isBallistic() && $launch->confirmed_at?->gte(now()->subMinutes(30)) === true => 'alarm',
                $moment->gte(now()->subHours(2)) => 'notice',
                default => null,
            };

            if ($level === null || ($best !== null && ($best['level'] === 'alarm' || $level === 'notice'))) {
                continue;
            }

            $best = ['level' => $level, 'status' => $launch->status, 'key' => $launch->key, 'type' => $launch->type, 'at' => $moment->toIso8601String()];
        }

        return $best ?? ['level' => null, 'status' => null, 'key' => null, 'type' => null, 'at' => null];
    }
}
