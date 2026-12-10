<?php

namespace App\Models;

use App\Enums\SourceType;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;

/**
 * @property int $id
 * @property int|null $source_id
 * @property int|null $user_id
 * @property bool $news_event_manual_override
 * @property int|null $news_event_id
 * @property int $category_id
 * @property string $title
 * @property string|null $excerpt
 * @property string|null $no_excerpt_reason Why there is no excerpt, told to readers: text_not_found or propaganda_only
 * @property string|null $search_terms
 * @property string|null $body
 * @property string|null $editorial_note
 * @property list<string>|null $propaganda_techniques Codes from PROPAGANDA_TECHNIQUES, shown to readers
 * @property string|null $proposed_excerpt Excerpt suggested by the Unspun service, not shown until applied
 * @property string|null $proposed_editorial_note Editorial note suggested by the Unspun service
 * @property list<string>|null $proposal_techniques Propaganda techniques the service detected
 * @property string|null $proposal_status pending, applied, rejected, or unchanged (it matched the post)
 * @property string|null $proposal_reason Why no excerpt was proposed: text_not_found or propaganda_only
 * @property Carbon|null $proposal_analyzed_at
 * @property string|null $epigraph A short verse or quote shown above the text, in every language
 * @property string|null $title_language The language of a title kept the same in every translation, for the audio
 * @property string|null $epigraph_language The language of the epigraph (a supported locale), for the audio
 * @property bool $strong_language The post quotes vulgar language; readers are warned first
 * @property string|null $original_url
 * @property string|null $guid
 * @property string|null $image_url
 * @property string|null $image_credit Author and licence of the image, shown under it
 * @property string $language
 * @property bool $is_nklens_original
 * @property string|null $audio_path
 * @property string|null $audio_hash
 * @property Carbon|null $audio_generated_at
 * @property Carbon|null $published_at
 * @property Carbon|null $source_published_at When the source published it; drafts keep it until published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Source|null $source
 * @property-read NewsEvent|null $newsEvent
 * @property-read Category $category
 * @property-read User|null $author
 * @property-read Collection<int, PostTranslation> $translations
 * @property-read Collection<int, Topic> $topics
 * @property-read Collection<int, EditorialReport> $editorialReports
 */
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    use Searchable;
    use SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            if ($post->news_event_id !== null
                && $post->isDirty(['category_id', 'news_event_id'])
                && ! Category::whereKey($post->category_id)->where('slug', Category::DEFAULT)->exists()) {
                $post->news_event_id = null;
            }

            if ($post->exists && $post->isDirty('news_event_id')) {
                $post->news_event_manual_override = true;
            }
        });

        static::creating(function (Post $post): void {
            $post->is_nklens_original = $post->source_id === null;
        });

        static::updating(function (Post $post): void {
            if ($post->source_id !== null) {
                $post->is_nklens_original = false;
            }
        });
    }

    protected $fillable = [
        'source_id',
        'user_id',
        'category_id',
        'news_event_id',
        'title',
        'excerpt',
        'no_excerpt_reason',
        'search_terms',
        'body',
        'editorial_note',
        'propaganda_techniques',
        'proposed_excerpt',
        'proposed_editorial_note',
        'epigraph',
        'title_language',
        'epigraph_language',
        'strong_language',
        'original_url',
        'guid',
        'image_url',
        'image_credit',
        'language',
        'published_at',
        'source_published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'source_published_at' => 'datetime',
            'is_nklens_original' => 'boolean',
            'strong_language' => 'boolean',
            'news_event_manual_override' => 'boolean',
            'audio_generated_at' => 'datetime',
            'proposal_techniques' => 'array',
            'propaganda_techniques' => 'array',
            'proposal_analyzed_at' => 'datetime',
        ];
    }

    /** @return array<string, mixed> */
    public function toSearchableArray(): array
    {
        // Keep generated fields and embeddings out of the index, including for sources that forbid AI.
        $searchable = [
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'search_terms' => $this->search_terms,
            'body' => $this->body,
            'editorial_note' => $this->editorial_note,
            'epigraph' => $this->epigraph,
            'language' => $this->language,
        ];

        if (config('scout.driver') !== 'meilisearch') {
            return $searchable;
        }

        $filterDate = $this->source_id === null
            ? $this->published_at
            : ($this->source_published_at ?? $this->published_at);

        return [
            ...$searchable,
            'available_languages' => $this->translations
                ->pluck('locale')
                ->push($this->language)
                ->unique()
                ->values()
                ->all(),
            'category_id' => $this->category_id,
            'source_type' => $this->source?->type->value,
            'search_date' => $filterDate?->getTimestamp(),
        ];
    }

    /**
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->with([
            'source:id,type',
            'translations:id,post_id,locale',
        ]);
    }

    public function shouldBeSearchable(): bool
    {
        return $this->isPublished();
    }

    /** @return BelongsTo<Source, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<NewsEvent, $this> */
    public function newsEvent(): BelongsTo
    {
        return $this->belongsTo(NewsEvent::class);
    }

    /** @return HasMany<PostTranslation, $this> */
    public function translations(): HasMany
    {
        return $this->hasMany(PostTranslation::class);
    }

    /** @return HasMany<EditorialReport, $this> */
    public function editorialReports(): HasMany
    {
        return $this->hasMany(EditorialReport::class);
    }

    /** @return HasMany<PostPlace, $this> */
    public function mapPlaces(): HasMany
    {
        return $this->hasMany(PostPlace::class);
    }

    /** @param Builder<Post> $query */
    public function scopeAtMapPlace(Builder $query, string $place): void
    {
        $query->whereHas('mapPlaces', fn (Builder $matches) => $matches
            ->where('place', $place)->where('status', PostPlace::CONFIRMED));
    }

    /** @return HasMany<RodongRevision, $this> */
    public function rodongRevisions(): HasMany
    {
        return $this->hasMany(RodongRevision::class);
    }

    /** @param Builder<Post> $query */
    public function scopeForRodongRewind(Builder $query): void
    {
        $query->propaganda()
            ->whereHas('source', fn (Builder $source) => $source->where('slug', Source::RODONG_SINMUN))
            ->whereNotNull('original_url')
            ->where('original_url', '<>', '');
    }

    /** @return BelongsToMany<Topic, $this> */
    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class);
    }

    /** The translation into this language, if there is one (uses the loaded relation when present). */
    public function translationFor(string $locale): ?PostTranslation
    {
        if ($locale === $this->language) {
            return null;
        }

        return $this->relationLoaded('translations')
            ? $this->translations->firstWhere('locale', $locale)
            : $this->translations()->where('locale', $locale)->first();
    }

    /** The language the reader gets: theirs when translated (or written in it), otherwise the post's own. */
    public function contentLocale(string $locale): string
    {
        return $locale === $this->language || $this->translationFor($locale) !== null ? $locale : $this->language;
    }

    /**
     * A text field in the reader's language, falling back to the post's own text.
     *
     * @param  'title'|'excerpt'|'body'|'editorial_note'  $field
     */
    public function localized(string $field, string $locale): ?string
    {
        $translated = $this->translationFor($locale)?->{$field};

        return filled($translated) ? $translated : $this->{$field};
    }

    /**
     * Posts that are published, newest first.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeFeed(Builder $query): void
    {
        $query->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            // Posts often share a publication time (a batch published at once, a feed that
            // rounds to the minute). Without a tiebreaker their order is not stable, so the
            // same post could show up on two pages.
            ->latest('id');
    }

    /**
     * Posts that must carry the propaganda label.
     *
     * @param  Builder<Post>  $query
     */
    public function scopePropaganda(Builder $query): void
    {
        $query->where(function (Builder $query) {
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', Category::PROPAGANDA))
                ->orWhereHas('source', fn (Builder $q) => $q->where('type', SourceType::StateMedia));
        });
    }

    /**
     * A post is propaganda if it sits in the propaganda category
     * or comes from North Korean state media, whatever its category.
     */
    public function isPropaganda(): bool
    {
        return $this->category->isPropaganda()
            || ($this->source?->type->isPropaganda() ?? false);
    }

    /** Makes a draft public, with the date the source gave it (or now, when there is none). */
    public function publish(): void
    {
        if ($this->published_at !== null) {
            return;
        }

        $this->published_at = $this->source_published_at ?? Carbon::now();
        $this->save();
    }

    /** Visible to the public: it has a publication date and that date has come. */
    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    /** Posts without a source are authored by the NK Lens team in this application. */
    public function isOriginalByNkLens(): bool
    {
        return $this->is_nklens_original && $this->source_id === null;
    }

    /**
     * Propaganda techniques readers are shown: code => the label the Unspun service sends.
     * The reader-facing names and explanations live in the interface translations.
     */
    public const PROPAGANDA_TECHNIQUES = [
        'personality_cult' => 'Personality cult & infallible leadership framing',
        'mobilisation_slogans' => 'Ideological and economic mobilization slogans',
        'enemy_image' => 'Hostile framing & anti-Western / external adversary rhetoric',
        'triumphalism' => 'Ideological triumphalism & claimed invincibility',
        'formulaic_language' => 'Formulaic state-media framing',
    ];

    /**
     * The codes of the techniques named by the Unspun service; unknown names are left out.
     *
     * @param  array<mixed>|null  $labels
     * @return list<string>
     */
    public static function techniqueCodes(?array $labels): array
    {
        $codes = array_flip(self::PROPAGANDA_TECHNIQUES);

        return array_values(array_unique(array_filter(array_map(
            fn ($label) => is_string($label) ? ($codes[$label] ?? null) : null,
            $labels ?? [],
        ))));
    }

    /**
     * The techniques shown to readers, in a fixed order.
     *
     * @return list<string>
     */
    public function shownPropagandaTechniques(): array
    {
        return array_values(array_intersect(array_keys(self::PROPAGANDA_TECHNIQUES), (array) $this->propaganda_techniques));
    }

    /** Reasons for a missing excerpt that readers are told about. */
    public const NO_EXCERPT_REASONS = ['text_not_found', 'propaganda_only'];

    /**
     * Copies the Unspun proposal into the excerpt and the editorial note. An empty proposed field
     * keeps what the post already has. When the post is left without an excerpt, readers are told why.
     */
    public function applyProposal(): void
    {
        $excerpt = filled($this->proposed_excerpt) ? $this->proposed_excerpt : $this->excerpt;

        $this->forceFill([
            'excerpt' => $excerpt,
            'no_excerpt_reason' => blank($excerpt) ? $this->proposal_reason : null,
            'editorial_note' => filled($this->proposed_editorial_note) ? $this->proposed_editorial_note : $this->editorial_note,
            // The editor's ticks win; without any, the detected techniques are shown.
            'propaganda_techniques' => filled($this->propaganda_techniques) ? $this->propaganda_techniques : self::techniqueCodes($this->proposal_techniques),
            'proposal_status' => 'applied',
        ])->save();
    }

    /** Why readers see no excerpt, or null when there is one (in their language or the original). */
    public function noExcerptReasonFor(string $locale): ?string
    {
        return blank($this->localized('excerpt', $locale)) && in_array($this->no_excerpt_reason, self::NO_EXCERPT_REASONS, true)
            ? $this->no_excerpt_reason
            : null;
    }

    public function rejectProposal(): void
    {
        $this->forceFill(['proposal_status' => 'rejected'])->save();
    }
}
