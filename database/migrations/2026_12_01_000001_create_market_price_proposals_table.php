<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Black market prices found in market reports, waiting for a person to accept or reject them.
        Schema::create('market_price_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_name');
            $table->string('source_title');
            $table->string('source_url', 2048);
            $table->date('date');
            $table->string('place');
            $table->string('item');
            $table->unsignedInteger('price');
            // The last known value for the same place and item, to compare with.
            $table->unsignedInteger('previous_price')->nullable();
            $table->text('sentence');
            $table->json('flags');
            $table->string('status')->default('pending')->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['source_url', 'date', 'place', 'item']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_price_proposals');
    }
};
