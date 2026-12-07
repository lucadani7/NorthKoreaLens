<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * What the link checker last found at one external address.
 *
 * @property int $id
 * @property string $url_hash
 * @property string $url
 * @property string $status ok, moved, dead, blocked or unreachable
 * @property int|null $http_status
 * @property string|null $final_url Where a link that moved now leads
 * @property string|null $error
 * @property int $failures Runs in a row in which it was dead or unreachable
 * @property CarbonImmutable|null $failing_since
 * @property CarbonImmutable|null $alerted_at
 * @property list<string>|null $used_in
 * @property CarbonImmutable|null $checked_at
 * @property CarbonImmutable|null $last_ok_at
 */
class LinkCheck extends Model
{
    protected $fillable = [
        'url_hash', 'url', 'status', 'http_status', 'final_url', 'error', 'failures',
        'failing_since', 'alerted_at', 'used_in', 'checked_at', 'last_ok_at',
    ];

    protected function casts(): array
    {
        return [
            'used_in' => 'array',
            'failing_since' => 'datetime',
            'alerted_at' => 'datetime',
            'checked_at' => 'datetime',
            'last_ok_at' => 'datetime',
        ];
    }

    public static function hash(string $url): string
    {
        return md5($url);
    }
}
