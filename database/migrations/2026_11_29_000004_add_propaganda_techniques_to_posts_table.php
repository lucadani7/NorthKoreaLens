<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            // Codes of the propaganda techniques shown to readers, e.g. ["personality_cult"].
            $table->json('propaganda_techniques')->nullable()->after('editorial_note');
        });

        // Proposals applied before this column existed: show their techniques too.
        $codes = [
            'Personality cult & infallible leadership framing' => 'personality_cult',
            'Ideological and economic mobilization slogans' => 'mobilisation_slogans',
            'Hostile framing & anti-Western / external adversary rhetoric' => 'enemy_image',
            'Ideological triumphalism & claimed invincibility' => 'triumphalism',
            'Formulaic state-media framing' => 'formulaic_language',
        ];

        DB::table('posts')
            ->where('proposal_status', 'applied')
            ->whereNotNull('proposal_techniques')
            ->orderBy('id')
            ->each(function (object $post) use ($codes) {
                $found = array_values(array_unique(array_filter(array_map(
                    fn ($label) => is_string($label) ? ($codes[$label] ?? null) : null,
                    (array) json_decode((string) $post->proposal_techniques, true),
                ))));

                if ($found !== []) {
                    DB::table('posts')->where('id', $post->id)->update(['propaganda_techniques' => json_encode($found)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('propaganda_techniques');
        });
    }
};
