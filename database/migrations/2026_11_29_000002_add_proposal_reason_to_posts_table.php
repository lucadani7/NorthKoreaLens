<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            // Why the Unspun service proposed no excerpt: text_not_found or propaganda_only.
            $table->string('proposal_reason', 30)->nullable()->after('proposal_status');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('proposal_reason');
        });
    }
};
