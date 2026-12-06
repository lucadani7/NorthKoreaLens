<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every North Korean missile launch or weapons test the site knows about, with the sources it rests on.
        Schema::create('launch_events', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            // The date in Korea (UTC+9), always known; the exact moment (UTC) is not always.
            $table->date('launched_on')->index();
            $table->timestamp('launched_at')->nullable();
            $table->string('type')->index();
            $table->string('status')->default('reported')->index();
            $table->string('launch_site')->nullable();
            $table->string('landing_area')->nullable();
            $table->unsignedSmallInteger('missile_count')->nullable();
            $table->unsignedSmallInteger('distance_km')->nullable();
            $table->unsignedSmallInteger('altitude_km')->nullable();
            // A launch that failed or is not counted as a ballistic launch by the sources.
            $table->boolean('excluded_from_counter')->default(false);
            $table->text('notes')->nullable();
            // [{"name": "…", "url": "https://…", "role": "official|media|claim"}]
            $table->json('sources');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('retracted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('launch_events');
    }
};
