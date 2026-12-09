<?php

namespace App\Models;

use App\Enums\RodongChangeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $source_url
 * @property string $status
 * @property RodongChangeType|null $change_type
 * @property Carbon|null $approved_at
 * @property Carbon $checked_at
 * @property Carbon|null $last_confirmed_at
 * @property Carbon|null $previous_checked_at
 * @property string|null $title
 * @property list<string>|null $paragraphs
 * @property array{before: list<string>, after: list<string>}|null $differences
 * @property string|null $explanation
 * @property-read RodongRevision|null $previous
 * @property-read Post|null $post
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
        'previous_id', 'title', 'paragraphs', 'differences', 'error', 'last_confirmed_after_failure_id',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'change_type' => RodongChangeType::class,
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

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** @param Builder<RodongRevision> $query */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('status', self::APPROVED)
            ->whereHas('post', fn (Builder $post) => $post->feed()->forRodongRewind()
                ->whereColumn('posts.original_url', 'rodong_revisions.source_url'));
    }

    public function comparisonAnchor(): string
    {
        return 'rodong-revision-'.$this->getKey();
    }

    public function review(bool $approve, ?string $explanation, ?RodongChangeType $changeType = null): void
    {
        // A second editor cannot overwrite a decision made while the modal was open.
        static::whereKey($this->getKey())->where('status', self::PENDING)->update([
            'status' => $approve ? self::APPROVED : self::REJECTED,
            'explanation' => $explanation,
            'approved_at' => $approve ? now() : null,
            'change_type' => $approve ? $changeType?->value : null,
        ]);
    }

    public function changeClassification(?RodongChangeType $changeType): void
    {
        static::whereKey($this->getKey())->where('status', self::APPROVED)
            ->update(['change_type' => $changeType?->value]);
    }
}
