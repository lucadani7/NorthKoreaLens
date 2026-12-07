<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * An editorial correction or clarification suggested by a reader.
 *
 * @property int $id
 * @property int|null $post_id
 * @property string|null $page_url
 * @property string $category
 * @property string|null $excerpt
 * @property string $description
 * @property string|null $reporter_email
 * @property string $status
 * @property string|null $admin_reason
 * @property string|null $admin_note
 * @property bool $is_public
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Post|null $post
 * @property-read User|null $reviewer
 */
class EditorialReport extends Model
{
    public const CATEGORY_TRANSLATION = 'translation';

    public const CATEGORY_LABEL = 'label';

    public const CATEGORY_MISSING_CONTEXT = 'missing_context';

    public const CATEGORY_BROKEN_SOURCE = 'broken_source';

    public const CATEGORY_OTHER = 'other';

    /** @var array<string, string> */
    public const CATEGORIES = [
        self::CATEGORY_TRANSLATION => 'Translation',
        self::CATEGORY_LABEL => 'Label',
        self::CATEGORY_MISSING_CONTEXT => 'Missing context',
        self::CATEGORY_BROKEN_SOURCE => 'Broken source or link',
        self::CATEGORY_OTHER => 'Other',
    ];

    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    public const REJECTED = 'rejected';

    /** @var array<string, string> */
    public const STATUSES = [
        self::PENDING => 'Pending',
        self::ACCEPTED => 'Accepted',
        self::REJECTED => 'Rejected',
    ];

    /** @var array<string, string> */
    public const PUBLIC_LABELS = [
        self::ACCEPTED => 'Acceptat',
        self::REJECTED => 'Refuzat',
    ];

    protected $fillable = [
        'post_id',
        'page_url',
        'category',
        'excerpt',
        'description',
        'reporter_email',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<EditorialReport>  $query
     */
    public function scopePublic(Builder $query): void
    {
        $query->where('is_public', true)
            ->whereNotNull('reviewed_at')
            ->whereIn('status', [self::ACCEPTED, self::REJECTED]);
    }

    public function categoryLabel(): string
    {
        $label = self::CATEGORIES[$this->category] ?? $this->category;

        return __($label);
    }

    public function publicStatusLabel(): ?string
    {
        return self::PUBLIC_LABELS[$this->status] ?? null;
    }

    public function accept(?int $reviewedBy, ?string $adminNote = null, bool $isPublic = true): void
    {
        $this->forceFill([
            'status' => self::ACCEPTED,
            'admin_reason' => null,
            'admin_note' => $adminNote,
            'is_public' => $isPublic,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
        ])->save();
    }

    public function reject(string $adminReason, ?int $reviewedBy, bool $isPublic = true): void
    {
        if (blank($adminReason)) {
            throw ValidationException::withMessages([
                'admin_reason' => 'A reason is required to reject an editorial report.',
            ]);
        }

        $this->forceFill([
            'status' => self::REJECTED,
            'admin_reason' => $adminReason,
            'is_public' => $isPublic,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
        ])->save();
    }
}
