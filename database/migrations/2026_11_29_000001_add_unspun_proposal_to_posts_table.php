<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            // What the Rodong Sinmun Unspun service suggests for state-media posts. Nothing here is
            // shown on the site until an editor applies it in the admin panel.
            $table->text('proposed_excerpt')->nullable()->after('editorial_note');
            $table->text('proposed_editorial_note')->nullable()->after('proposed_excerpt');
            $table->json('proposal_techniques')->nullable()->after('proposed_editorial_note');
            $table->string('proposal_status', 20)->nullable()->after('proposal_techniques');
            $table->timestamp('proposal_analyzed_at')->nullable()->after('proposal_status');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn([
                'proposed_excerpt',
                'proposed_editorial_note',
                'proposal_techniques',
                'proposal_status',
                'proposal_analyzed_at',
            ]);
        });
    }
};
