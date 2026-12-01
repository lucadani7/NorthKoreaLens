<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $category = DB::table('categories')->where('slug', 'discussions')->first(['id']);

        if ($category === null) {
            return;
        }

        if (DB::table('posts')->where('category_id', $category->id)->exists()) {
            throw new \RuntimeException('Cannot remove the discussions category while posts are assigned to it. Reassign those posts first.');
        }

        DB::table('categories')->where('id', $category->id)->delete();
    }

    public function down(): void
    {
        $sortOrder = ((int) DB::table('categories')->max('sort_order')) + 1;
        $now = now();

        DB::table('categories')->updateOrInsert(
            ['slug' => 'discussions'],
            ['sort_order' => $sortOrder, 'created_at' => $now, 'updated_at' => $now],
        );
    }
};
