<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public const PROPAGANDA = 'propaganda';

    public const SOCIETY_CULTURE = 'society-culture';

    /** The section of the launch log, which is a tag next to its topics. */
    public const MISSILES_NUCLEAR = 'missiles-nuclear-program';

    /** Old sections now served by the society-and-culture section. */
    public const MERGED_SECTION_SLUGS = [
        'education-research',
        'inter-korean-literature-philosophy',
        'inter-korean-gastronomy',
        'curiosities',
    ];

    /** The section the home page shows: there is no "All" view. */
    public const DEFAULT = 'news';

    /** Videos from Yonhap's KOREA NOW channel about North Korea. */
    public const KOREA_NOW = 'korea-now';

    protected $fillable = [
        'slug',
        'sort_order',
    ];

    /** @return HasMany<Post, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /** Translated display name, e.g. "Știri" in Romanian for the "news" slug. */
    public function name(): string
    {
        return __("categories.{$this->slug}");
    }

    public static function canonicalSectionSlug(string $slug): string
    {
        return in_array($slug, self::MERGED_SECTION_SLUGS, true)
            ? self::SOCIETY_CULTURE
            : $slug;
    }

    public function isPropaganda(): bool
    {
        return $this->slug === self::PROPAGANDA;
    }
}
