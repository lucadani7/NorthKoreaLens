<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read Post|null $post
 * @property string $place
 * @property string $status
 * @property string|null $snippet
 */
class PostPlace extends Model
{
    public const PENDING = 'pending';

    public const CONFIRMED = 'confirmed';

    public const REJECTED = 'rejected';

    public $timestamps = false;

    protected $fillable = ['place', 'status', 'snippet'];

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function decide(bool $confirmed): void
    {
        $this->update(['status' => $confirmed ? self::CONFIRMED : self::REJECTED]);
    }
}
