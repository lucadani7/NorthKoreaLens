<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news_events', function (Blueprint $table) {
            $table->boolean('is_automatic')->default(false);
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->boolean('news_event_manual_override')->default(false);
            $table->index(['category_id', 'source_published_at']);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['category_id', 'source_published_at']);
            $table->dropColumn('news_event_manual_override');
        });

        Schema::table('news_events', function (Blueprint $table) {
            $table->dropColumn('is_automatic');
        });
    }
};
