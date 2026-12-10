<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_places', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('place');
            $table->string('status');
            $table->text('snippet')->nullable();
            $table->unique(['post_id', 'place']);
            $table->index(['place', 'status', 'post_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_places');
    }
};
