<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editorial_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->string('page_url', 2048)->nullable();
            $table->string('category', 40);
            $table->text('excerpt')->nullable();
            $table->text('description');
            $table->string('reporter_email')->nullable();
            $table->string('status')->default('pending');
            $table->text('admin_reason')->nullable();
            $table->text('admin_note')->nullable();
            $table->boolean('is_public')->default(true);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'is_public', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editorial_reports');
    }
};
