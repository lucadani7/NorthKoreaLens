<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /** The sections of the MVP, in the order they appear in the menu. */
    private const SLUGS = [
        'news',
        'analysis',
        'missiles-nuclear-program',
        'human-rights',
        'education-research',
        'inter-korean-literature-philosophy',
        'inter-korean-gastronomy',
        'technology-surveillance',
        'curiosities',
        'travel-vlogs',
        'documentaries',
        Category::KOREA_NOW,
        Category::PROPAGANDA,
    ];

    public function run(): void
    {
        foreach (self::SLUGS as $index => $slug) {
            Category::updateOrCreate(['slug' => $slug], ['sort_order' => $index + 1]);
        }
    }
}
