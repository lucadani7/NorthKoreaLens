<?php

namespace App\Launches;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A message to the site owner's phone through ntfy (https://ntfy.sh), when the scanner finds a launch. The topic
 * is the only secret: choose a long name nobody can guess and put it in .env (NTFY_TOPIC), never in the code.
 * Without a topic nothing is sent. A failure here never stops the scanner.
 */
class PhoneAlert
{
    /**
     * @param  'default'|'high'|'urgent'  $priority
     * @param  string|null  $click  What opens when the message is tapped; by default the launches in the admin panel
     * @param  string  $tag  The emoji of the message, by its ntfy name
     */
    public function send(string $title, string $message, string $priority = 'default', ?string $click = null, string $tag = 'rotating_light'): void
    {
        $topic = config('launch_alert.ntfy.topic');

        if (! is_string($topic) || $topic === '') {
            return;
        }

        try {
            Http::timeout(5)->post(rtrim((string) config('launch_alert.ntfy.server'), '/'), [
                'topic' => $topic,
                'title' => $title,
                'message' => $message,
                'priority' => match ($priority) {
                    'urgent' => 5,
                    'high' => 4,
                    default => 3,
                },
                'tags' => [$tag],
                // Opens the launches in the admin panel, where the launch can be confirmed or retracted.
                'click' => $click ?? url('/admin/launch-events'),
            ])->throw();
        } catch (Throwable $exception) {
            Log::warning('launch-scan: the phone message failed', ['error' => $exception->getMessage()]);
        }
    }
}
