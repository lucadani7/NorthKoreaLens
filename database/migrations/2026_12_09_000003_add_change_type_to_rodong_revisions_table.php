<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rodong_revisions', function (Blueprint $table): void {
            $table->string('change_type')->nullable();
            $table->index(['status', 'change_type']);
        });
    }

    public function down(): void
    {
        Schema::table('rodong_revisions', function (Blueprint $table): void {
            $table->dropIndex(['status', 'change_type']);
            $table->dropColumn('change_type');
        });
    }
};
