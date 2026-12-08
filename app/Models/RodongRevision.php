<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $source_url
 * @property string $status
 * @property Carbon $checked_at
 * @property Carbon|null $last_confirmed_at
 * @property Carbon|null $previous_checked_at
 * @property string|null $title
 * @property list<string>|null $paragraphs
 * @property array{before: list<string>, after: list<string>}|null $differences
 * @property string|null $explanation
 * @property-read RodongRevision|null $previous
 */
class RodongRevision extends Model
{
    public const BASELINE = 'baseline';

    public const FAILED = 'failed';

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public $timestamps = false;

    protected $fillable = [
        'source_url', 'status', 'checked_at', 'last_confirmed_at', 'previous_checked_at',
        'previous_id', 'title', 'paragraphs', 'differences', 'error',
    ];

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
            'last_confirmed_at' => 'datetime',
            'previous_checked_at' => 'datetime',
            'paragraphs' => 'array',
            'differences' => 'array',
        ];
    }

    /** @return BelongsTo<RodongRevision, $this> */
    public function previous(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_id');
    }

    public function review(bool $approve, ?string $explanation): void
    {
        // A second editor cannot overwrite a decision made while the modal was open.
        static::whereKey($this->getKey())->where('status', self::PENDING)->update([
            'status' => $approve ? self::APPROVED : self::REJECTED,
            'explanation' => $explanation,
        ]);
    }
}
