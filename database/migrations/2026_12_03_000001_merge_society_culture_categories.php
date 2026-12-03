<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_SLUG = 'society-culture';

    private const MERGED_SLUGS = [
        'education-research',
        'inter-korean-literature-philosophy',
        'inter-korean-gastronomy',
        'curiosities',
    ];

    private const NEW_ORDER = [
        'technology-surveillance' => 6,
        'travel-vlogs' => 7,
        'documentaries' => 8,
        'korea-now' => 9,
        'propaganda' => 10,
    ];

    public function up(): void
    {
        $category = DB::table('categories')->where('slug', self::NEW_SLUG)->first();

        if ($category === null) {
            $curiosities = DB::table('categories')->where('slug', 'curiosities')->first();

            if ($curiosities !== null) {
                DB::table('categories')->where('id', $curiosities->id)->update([
                    'slug' => self::NEW_SLUG,
                    'sort_order' => 5,
                    'updated_at' => now(),
                ]);
                $categoryId = $curiosities->id;
            } else {
                $categoryId = DB::table('categories')->insertGetId([
                    'slug' => self::NEW_SLUG,
                    'sort_order' => 5,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } else {
            $categoryId = $category->id;
        }

        DB::table('categories')->where('id', $categoryId)->update([
            'sort_order' => 5,
        ]);

        $oldCategoryIds = DB::table('categories')
            ->whereIn('slug', self::MERGED_SLUGS)
            ->where('id', '!=', $categoryId)
            ->pluck('id');

        if ($oldCategoryIds->isNotEmpty()) {
            DB::table('posts')->whereIn('category_id', $oldCategoryIds)->update([
                'category_id' => $categoryId,
            ]);
            DB::table('categories')->whereIn('id', $oldCategoryIds)->delete();
        }

        foreach (self::NEW_ORDER as $slug => $order) {
            DB::table('categories')->where('slug', $slug)->update(['sort_order' => $order]);
        }
    }

    public function down(): void
    {
        $categoryId = DB::table('categories')->where('slug', self::NEW_SLUG)->value('id');

        if ($categoryId === null) {
            return;
        }

        $curiositiesId = DB::table('categories')->where('slug', 'curiosities')->value('id');

        if ($curiositiesId === null) {
            DB::table('categories')->where('id', $categoryId)->update([
                'slug' => 'curiosities',
                'sort_order' => 9,
                'updated_at' => now(),
            ]);
            $curiositiesId = $categoryId;
        } else {
            DB::table('posts')->where('category_id', $categoryId)->update([
                'category_id' => $curiositiesId,
            ]);
            DB::table('categories')->where('id', $categoryId)->delete();
        }

        foreach ([
            'education-research' => 5,
            'inter-korean-literature-philosophy' => 6,
            'inter-korean-gastronomy' => 7,
        ] as $slug => $order) {
            DB::table('categories')->updateOrInsert(
                ['slug' => $slug],
                ['sort_order' => $order, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        foreach ([
            'technology-surveillance' => 8,
            'travel-vlogs' => 10,
            'documentaries' => 11,
            'korea-now' => 12,
            'propaganda' => 13,
        ] as $slug => $order) {
            DB::table('categories')->where('slug', $slug)->update(['sort_order' => $order]);
        }
    }
};
