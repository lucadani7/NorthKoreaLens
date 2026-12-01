<?php

namespace App\Console\Commands;

use App\Editorial\PostLinter;
use App\Editorial\Violation;
use Illuminate\Console\Command;

/**
 * Checks team post files against the editorial rules (config/editorial.php). Errors make it fail,
 * so CI blocks them; warnings are only shown. With no file it checks every file in database/data.
 */
class LintTeamPosts extends Command
{
    protected $signature = 'posts:lint
        {files?* : JSON files to check; every team post file when left out}
        {--strict : Fail on warnings too}
        {--notices : Also show notices, for rules to review by eye}';

    protected $description = 'Check team posts against the editorial rules';

    public function handle(PostLinter $linter): int
    {
        /** @var list<string> $files */
        $files = $this->argument('files') ?: (glob(database_path('data/*/*.json')) ?: []);
        $errors = 0;
        $warnings = 0;
        $notices = 0;

        foreach ($files as $file) {
            $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

            if (! is_array($data)) {
                $this->error("{$file}: not a readable JSON file.");
                $errors++;

                continue;
            }

            foreach ((array) ($data['posts'] ?? []) as $post) {
                if (! is_array($post)) {
                    continue;
                }

                $violations = $linter->lint($post);
                self::report($this, $this->relative($file).' '.($post['key'] ?? '?'), $violations, (bool) $this->option('notices'));

                foreach ($violations as $violation) {
                    match (true) {
                        $violation->isError() => $errors++,
                        $violation->isNotice() => $notices++,
                        default => $warnings++,
                    };
                }
            }
        }

        $failed = $errors > 0 || ($this->option('strict') && $warnings > 0);
        $summary = "{$errors} error(s), {$warnings} warning(s), {$notices} notice(s) in ".count($files).' file(s).';
        $failed ? $this->error($summary) : $this->info($summary);

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Prints a post's violations: errors in red, warnings in yellow, notices only on request.
     *
     * @param  list<Violation>  $violations
     */
    public static function report(Command $command, string $label, array $violations, bool $notices = false): void
    {
        foreach ($violations as $violation) {
            if ($violation->isNotice() && ! $notices) {
                continue;
            }

            $line = "{$label} {$violation->describe()}";
            $violation->isError() ? $command->error($line) : ($violation->isNotice() ? $command->line($line) : $command->warn($line));
        }
    }

    private function relative(string $file): string
    {
        $base = database_path('data').DIRECTORY_SEPARATOR;

        return str_starts_with($file, $base) ? substr($file, strlen($base)) : $file;
    }
}
