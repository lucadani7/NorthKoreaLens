<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What the weekly link check found at each external address the site points to.
        Schema::create('link_checks', function (Blueprint $table) {
            $table->id();
            // md5 of the address, to find a row fast without indexing a long text.
            $table->string('url_hash', 32)->unique();
            $table->text('url');
            // ok, moved, dead, blocked (the site refuses robots) or unreachable
            $table->string('status')->index();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('final_url')->nullable();
            $table->string('error')->nullable();
            // Runs in a row in which the link was dead or unreachable.
            $table->unsignedSmallInteger('failures')->default(0);
            $table->timestamp('failing_since')->nullable();
            // The owner has been told about it; cleared when it works again.
            $table->timestamp('alerted_at')->nullable();
            // Where the site uses it, e.g. "database/data/analysis/batch-1.json" or "post #12".
            $table->json('used_in')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('last_ok_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_checks');
    }
};
