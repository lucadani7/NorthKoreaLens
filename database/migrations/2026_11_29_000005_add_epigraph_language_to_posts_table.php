<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            // The language the epigraph is written in, so the audio reads it with a voice for that language.
            $table->string('epigraph_language', 8)->nullable()->after('epigraph');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('epigraph_language');
        });
    }
};
