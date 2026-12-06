<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Sent to every open page the moment the state of the alert changes (a launch reported, confirmed or retracted).
 * The payload is the same as the answer of /nk-alert/latest, so a page handles both the same way.
 */
class NkAlertChanged implements ShouldBroadcastNow
{
    use Dispatchable;

    /** @param  array{level: string|null, status: string|null, key: string|null, type: string|null, at: string|null}  $alert */
    public function __construct(public array $alert) {}

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        // A public channel: the alert is public information and there is nothing to log in for.
        return [new Channel('nk-alert')];
    }

    /** @return array{level: string|null, status: string|null, key: string|null, type: string|null, at: string|null} */
    public function broadcastWith(): array
    {
        return $this->alert;
    }
}
