<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rodong_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('previous_id')->nullable()->constrained('rodong_revisions')->nullOnDelete();
            $table->text('source_url');
            $table->string('status');
            $table->timestamp('checked_at');
            $table->timestamp('last_confirmed_at')->nullable();
            $table->timestamp('previous_checked_at')->nullable();
            $table->text('title')->nullable();
            $table->json('paragraphs')->nullable();
            $table->json('differences')->nullable();
            $table->text('error')->nullable();
            $table->text('explanation')->nullable();
            $table->index(['post_id', 'status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rodong_revisions');
    }
};
