<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A black market price found in a market report, shown on the site only once a person accepts it.
 *
 * @property int $id
 * @property int|null $post_id
 * @property string $source_name
 * @property string $source_title
 * @property string $source_url
 * @property Carbon $date
 * @property string $place
 * @property string $item
 * @property int $price
 * @property int|null $previous_price
 * @property string $sentence
 * @property list<string> $flags
 * @property string $status
 * @property Carbon|null $reviewed_at
 */
class MarketPriceProposal extends Model
{
    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    public const REJECTED = 'rejected';

    /** A change from the last known value at least this large (in %) is flagged. */
    public const BIG_CHANGE = 25;

    protected $fillable = [
        'post_id',
        'source_name',
        'source_title',
        'source_url',
        'date',
        'place',
        'item',
        'price',
        'previous_price',
        'sentence',
        'flags',
        'status',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'price' => 'integer',
            'previous_price' => 'integer',
            'flags' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * @param  Builder<MarketPriceProposal>  $query
     */
    public function scopeAccepted(Builder $query): void
    {
        $query->where('status', self::ACCEPTED);
    }

    /** The change from the last known value, in %, or null when there is none. */
    public function changePercent(): ?float
    {
        return $this->previous_price ? round(($this->price - $this->previous_price) / $this->previous_price * 100, 1) : null;
    }

    public function accept(): void
    {
        $this->update(['status' => self::ACCEPTED, 'reviewed_at' => now()]);
    }

    public function reject(): void
    {
        $this->update(['status' => self::REJECTED, 'reviewed_at' => now()]);
    }
}
