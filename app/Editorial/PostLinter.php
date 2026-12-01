<?php

namespace App\Editorial;

use App\Calendar\IntercoreanCalendar;
use App\Glossary\Glossary;

/**
 * Checks a team post (one entry of a database/data JSON file) against the editorial rules
 * in config/editorial.php, and that every language tells the same article: the same
 * sections, the same table rows and the same number of sources.
 */
class PostLinter
{
    /** Characters of context shown around a match. */
    private const CONTEXT = 20;

    /**
     * @param  array<string, mixed>  $post
     * @return list<Violation>
     */
    public function lint(array $post): array
    {
        $allowed = array_values(array_filter((array) ($post['lint_allow'] ?? []), 'is_string'));
        $violations = [
            ...$this->checkLanguages($post),
            ...$this->checkStructure($post),
            ...$this->checkPatterns($post),
            ...$this->checkGlossary($post),
            ...$this->checkNumbers($post),
            ...$this->checkLanguageFields($post),
        ];

        // "glossary" exempts a post from every glossary term, "glossary:pyongyang" from one.
        return array_values(array_filter($violations, fn (Violation $v) => ! in_array($v->rule, $allowed, true)
            && ! (str_starts_with($v->rule, 'glossary:') && in_array('glossary', $allowed, true))));
    }

    /**
     * @param  list<Violation>  $violations
     */
    public static function hasErrors(array $violations): bool
    {
        foreach ($violations as $violation) {
            if ($violation->isError()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function locales(): array
    {
        $supported = config('locales.supported', []);

        return is_array($supported) ? array_map('strval', array_keys($supported)) : [];
    }

    /**
     * Every post is published in every language, with every field filled in.
     *
     * @param  array<string, mixed>  $post
     * @return list<Violation>
     */
    private function checkLanguages(array $post): array
    {
        $required = config('editorial.required_fields', []);
        $violations = [];

        foreach ($this->locales() as $locale) {
            $texts = $post[$locale] ?? null;

            if (! is_array($texts)) {
                $violations[] = new Violation('all-languages', Violation::ERROR, 'This language is missing: every post is published in all languages.', $locale);

                continue;
            }

            foreach (is_array($required) ? $required : [] as $field) {
                if (! is_string($texts[$field] ?? null) || trim($texts[$field]) === '') {
                    $violations[] = new Violation('all-languages', Violation::ERROR, 'This field is empty.', $locale, (string) $field);
                }
            }
        }

        return $violations;
    }

    /**
     * Each language has the same number of section headings, table rows and sources as English.
     *
     * @param  array<string, mixed>  $post
     * @return list<Violation>
     */
    private function checkStructure(array $post): array
    {
        $checks = [
            'same-sections' => ['body', '/^## /m', 'section headings'],
            'same-tables' => ['body', '/^\|/m', 'table rows'],
            'same-sources' => ['editorial_note', '/^- /m', 'sources'],
        ];
        $reference = is_array($post['en'] ?? null) ? $post['en'] : null;

        if ($reference === null) {
            return [];
        }

        $violations = [];

        foreach ($checks as $rule => [$field, $pattern, $what]) {
            $expected = preg_match_all($pattern, (string) ($reference[$field] ?? ''));

            foreach ($this->locales() as $locale) {
                $texts = $post[$locale] ?? null;

                if ($locale === 'en' || ! is_array($texts) || ! is_string($texts[$field] ?? null)) {
                    continue;
                }

                $count = preg_match_all($pattern, $texts[$field]);

                if ($count !== $expected) {
                    $violations[] = new Violation($rule, Violation::ERROR, "Has {$count} {$what}; English has {$expected}.", $locale, $field);
                }
            }
        }

        return $violations;
    }

    /**
     * @param  array<string, mixed>  $post
     * @return list<Violation>
     */
    private function checkPatterns(array $post): array
    {
        $rules = config('editorial.rules', []);
        $violations = [];

        foreach (is_array($rules) ? $rules : [] as $name => $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $level = in_array($rule['level'] ?? null, [Violation::WARNING, Violation::NOTICE], true) ? (string) $rule['level'] : Violation::ERROR;
            $locales = ($rule['locales'] ?? '*') === '*' ? $this->locales() : (array) $rule['locales'];
            $fields = (array) ($rule['fields'] ?? []);
            $except = (array) ($rule['except'] ?? []);
            $message = (string) ($rule['message'] ?? '');

            foreach ($locales as $locale) {
                $pattern = $rule['patterns'][$locale] ?? $rule['pattern'] ?? null;
                $texts = $post[$locale] ?? null;

                if (! is_string($pattern) || ! is_array($texts)) {
                    continue;
                }

                foreach ($fields as $field) {
                    $value = $texts[$field] ?? null;

                    if (! is_string($value)) {
                        continue;
                    }

                    // Text typed on a Mac can arrive decomposed (u + ¨): compare it composed.
                    $value = class_exists(\Normalizer::class) ? (\Normalizer::normalize($value) ?: $value) : $value;
                    preg_match_all($pattern, $value, $matches, PREG_OFFSET_CAPTURE);

                    foreach ($matches[0] as [$match, $offset]) {
                        if (in_array($match, $except, true)) {
                            continue;
                        }

                        $violations[] = new Violation((string) $name, $level, $message, (string) $locale, (string) $field, $this->context($value, $offset, strlen($match)));
                    }
                }
            }

            // The image and the original link are addresses too.
            if ($name === 'kp-link' && is_string($rule['pattern'] ?? null)) {
                $addresses = [
                    'image' => is_array($post['image'] ?? null) ? ($post['image']['src'] ?? null) : null,
                    'original_url' => $post['original_url'] ?? null,
                ];

                foreach ($addresses as $field => $address) {
                    if (is_string($address) && preg_match($rule['pattern'], $address) === 1) {
                        $violations[] = new Violation('kp-link', $level, $message, null, $field, $address);
                    }
                }
            }
        }

        return $violations;
    }

    /**
     * Checks a glossary term: a known type, a name and a description in every language, sources,
     * and the same pattern rules as posts (no Roman numerals, French spacing and so on).
     *
     * @param  array<string, mixed>  $term
     * @return list<Violation>
     */
    public function lintTerm(array $term): array
    {
        $violations = [];

        if (! in_array($term['type'] ?? null, Glossary::TYPES, true)) {
            $violations[] = new Violation('glossary-term', Violation::ERROR, 'Unknown type: use one of '.implode(', ', Glossary::TYPES).'.', null, 'type');
        }

        if (array_filter((array) ($term['sources'] ?? []), 'is_string') === []) {
            $violations[] = new Violation('glossary-term', Violation::ERROR, 'Every term needs at least one source.', null, 'sources');
        }

        // Each language as a small post: the name as the title, the description as the body.
        $texts = [];

        foreach ($this->locales() as $locale) {
            foreach (['names', 'descriptions'] as $field) {
                $value = is_array($term[$field] ?? null) ? ($term[$field][$locale] ?? null) : null;

                if (! is_string($value) || trim($value) === '') {
                    $violations[] = new Violation('glossary-term', Violation::ERROR, 'This language is missing.', $locale, $field);
                }
            }

            $texts[$locale] = [
                'title' => Glossary::text($term, 'names', $locale),
                'body' => Glossary::text($term, 'descriptions', $locale),
            ];
        }

        foreach ($this->checkPatterns($texts) as $violation) {
            $violations[] = new Violation($violation->rule, $violation->level, $violation->message, $violation->locale,
                $violation->field === 'title' ? 'names' : 'descriptions', $violation->match);
        }

        return $violations;
    }

    /**
     * Checks an entry of the Intercorean Calendar: a known kind, side and rule (or a date, for an
     * event), a name and a description in every language, sources, and the same rules as posts:
     * pattern rules, the glossary's avoided forms and the same numbers in every language.
     *
     * @param  array<string, mixed>  $entry
     * @return list<Violation>
     */
    public function lintCalendarEntry(array $entry): array
    {
        $violations = [];
        $error = fn (string $message, ?string $field) => new Violation('calendar-entry', Violation::ERROR, $message, null, $field);
        $kind = $entry['kind'] ?? null;

        if (! in_array($kind, IntercoreanCalendar::KINDS, true)) {
            $violations[] = $error('Unknown kind: use one of '.implode(', ', IntercoreanCalendar::KINDS).'.', 'kind');
        }

        if (! in_array($entry['side'] ?? null, IntercoreanCalendar::SIDES, true)) {
            $violations[] = $error('Unknown side: use one of '.implode(', ', IntercoreanCalendar::SIDES).'.', 'side');
        }

        if ($kind === 'event') {
            $date = (string) ($entry['date'] ?? '');
            $parts = explode('-', $date);

            if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) !== 1 || ! checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
                $violations[] = $error('An event needs a date as YYYY-MM-DD.', 'date');
            }
        } elseif (! in_array(is_array($entry['rule'] ?? null) ? ($entry['rule']['type'] ?? null) : null, IntercoreanCalendar::RULES, true)) {
            $violations[] = $error('A holiday needs a rule: '.implode(', ', IntercoreanCalendar::RULES).'.', 'rule');
        }

        if (array_filter((array) ($entry['sources'] ?? []), 'is_string') === []) {
            $violations[] = $error('Every entry needs at least one source.', 'sources');
        }

        // Each language as a small post: the name as the title, the description as the body.
        $texts = [];

        foreach ($this->locales() as $locale) {
            foreach (['names', 'descriptions'] as $field) {
                $value = is_array($entry[$field] ?? null) ? ($entry[$field][$locale] ?? null) : null;

                if (! is_string($value) || trim($value) === '') {
                    $violations[] = new Violation('calendar-entry', Violation::ERROR, 'This language is missing.', $locale, $field);
                }
            }

            $texts[$locale] = [
                'title' => (string) ($entry['names'][$locale] ?? ''),
                'body' => (string) ($entry['descriptions'][$locale] ?? ''),
            ];
        }

        foreach ([...$this->checkPatterns($texts), ...$this->checkGlossary($texts), ...$this->checkNumbers($texts)] as $violation) {
            $violations[] = new Violation($violation->rule, $violation->level, $violation->message, $violation->locale,
                $violation->field === 'title' ? 'names' : 'descriptions', $violation->match);
        }

        return $violations;
    }

    /**
     * The forms the glossary avoids (Kim Il-sung, Ким Чжон Ын, Pyongyang in Romanian) are errors in posts.
     *
     * @param  array<string, mixed>  $post
     * @return list<Violation>
     */
    private function checkGlossary(array $post): array
    {
        $violations = [];

        foreach (Glossary::terms() as $term) {
            foreach ($this->locales() as $locale) {
                $texts = $post[$locale] ?? null;
                $forms = Glossary::avoidedForms($term, $locale);

                if (! is_array($texts) || $forms === []) {
                    continue;
                }

                $pattern = '/(?<![\p{L}\p{N}])(?:'.implode('|', array_map(fn (string $form) => preg_quote($form, '/'), $forms)).')(?![\p{L}\p{N}])/u';
                $name = Glossary::text($term, 'names', $locale);
                $key = (string) ($term['key'] ?? '');
                $allowedIn = array_values(array_filter((array) ($term['allow_in'] ?? []), fn ($phrase) => is_string($phrase) && $phrase !== ''));

                foreach (['title', 'excerpt', 'body'] as $field) {
                    if (! is_string($texts[$field] ?? null)) {
                        continue;
                    }

                    $value = class_exists(\Normalizer::class) ? (\Normalizer::normalize($texts[$field]) ?: $texts[$field]) : $texts[$field];
                    // Proper names that contain an avoided form ("The Pyongyang Times") are blanked out first.
                    $searched = $value;

                    foreach ($allowedIn as $phrase) {
                        $searched = str_replace($phrase, str_repeat(' ', strlen($phrase)), $searched);
                    }

                    preg_match_all($pattern, $searched, $matches, PREG_OFFSET_CAPTURE);

                    foreach ($matches[0] as [$match, $offset]) {
                        $violations[] = new Violation("glossary:{$key}", Violation::ERROR,
                            "Write \"{$name}\", not \"{$match}\" (glossary: {$key}).",
                            $locale, $field, $this->context($value, $offset, strlen($match)));
                    }
                }
            }
        }

        return $violations;
    }

    /**
     * The same years, scores and numbers of 100 or more in every language as in English. A wrong
     * score ("2-1" for "1-2" is fine: languages put the winner or the subject first) or a year that
     * a translation lost shows up here.
     *
     * @param  array<string, mixed>  $post
     * @return list<Violation>
     */
    private function checkNumbers(array $post): array
    {
        $settings = config('editorial.numbers');

        if (! is_array($settings) || ! is_array($post['en'] ?? null)) {
            return [];
        }

        $level = in_array($settings['level'] ?? null, [Violation::ERROR, Violation::NOTICE], true) ? (string) $settings['level'] : Violation::WARNING;
        $english = $this->numbersIn($post['en'], 'en', $settings);
        $violations = [];

        foreach ($this->locales() as $locale) {
            $texts = $post[$locale] ?? null;

            if ($locale === 'en' || ! is_array($texts)) {
                continue;
            }

            $expected = $english;

            // Korean counts in units of ten thousand (6만 3000) and writes small numbers its own way:
            // only years and scores are compared.
            if ($locale === 'ko') {
                $expected = array_values(array_filter($expected, fn (string $number) => ! str_starts_with($number, 'number ')));
            }

            $found = $this->numbersIn($texts, $locale, $settings);

            if ($locale === 'ko') {
                $found = array_values(array_filter($found, fn (string $number) => ! str_starts_with($number, 'number ')));
            }
            $missing = array_values(array_diff($expected, $found));
            $extra = array_values(array_diff($found, $expected));

            if ($missing !== [] || $extra !== []) {
                $parts = array_filter([
                    $missing !== [] ? 'missing '.implode(', ', $missing) : null,
                    $extra !== [] ? 'not in English '.implode(', ', $extra) : null,
                ]);
                $violations[] = new Violation('same-numbers', $level, 'Numbers differ from English: '.implode('; ', $parts).'.', $locale, 'body');
            }
        }

        return $violations;
    }

    /**
     * The distinct years ("year 1950"), scores ("score 7-0", larger first) and other numbers of 100
     * or more ("number 63644") in a language's title, excerpt and body.
     *
     * @param  array<string, mixed>  $texts
     * @param  array<string, mixed>  $settings
     * @return list<string>
     */
    private function numbersIn(array $texts, string $locale, array $settings): array
    {
        $text = implode("\n", array_map(fn (string $field) => is_string($texts[$field] ?? null) ? $texts[$field] : '', ['title', 'excerpt', 'body']));
        $text = str_replace(["\u{00A0}", "\u{202F}"], ' ', $text);

        foreach ((array) ($settings['decades'] ?? []) as $pattern) {
            $text = is_string($pattern) ? (string) preg_replace($pattern, ' ', $text) : $text;
        }

        if ($locale === 'ko') {
            // 6만 3000 → 63000.
            $text = (string) preg_replace_callback('/(\d+)만\s*(\d{1,4})?/u', fn (array $m) => (string) ((int) $m[1] * 10000 + (int) ($m[2] ?? 0)), $text);
        }

        // Thousands separators (63,644 / 63.644 / 63 644) go, decimal commas become points.
        $text = (string) preg_replace('/(?<=\d)[., ](?=\d{3}(?!\d))/u', '', $text);
        $text = (string) preg_replace('/(?<=\d),(?=\d)/u', '.', $text);

        // Clock times (15:14, 15.00, 15h00) are written differently from language to language.
        $text = (string) preg_replace('/(?<![\d.])(?:[01]?\d|2[0-4])[:.h][0-5]\d(?!\d)/u', ' ', $text);

        // "Million" may take an ending (milyonu, millióan); "thousand" may not ("mil" is also a prefix).
        foreach (['billion' => [1_000_000_000, '\p{L}*'], 'million' => [1_000_000, '\p{L}*'], 'thousand' => [1_000, '(?!\p{L})']] as $word => [$factor, $after]) {
            if (is_string($settings[$word] ?? null)) {
                $text = (string) preg_replace_callback('/(\d+(?:\.\d+)?)\s?(?:de\s)?'.$settings[$word].$after.'/u',
                    fn (array $m) => (string) round((float) $m[1] * $factor), $text);
            }
        }

        $found = [];
        $scores = is_array($settings['scores'] ?? null) ? $settings['scores'] : [];

        foreach (array_filter([$scores['*'] ?? null, $scores[$locale] ?? null], 'is_string') as $score) {
            preg_match_all($score, $text, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $found[] = 'score '.max((int) $match[1], (int) $match[2]).'-'.min((int) $match[1], (int) $match[2]);
            }

            $text = (string) preg_replace($score, ' ', $text);
        }

        preg_match_all('/(?<![\d.])(\d+(?:\.\d+)?)(?!\d|\.\d)/u', $text, $matches);

        foreach ($matches[1] as $number) {
            if (preg_match('/\A(?:1\d{3}|20\d{2})\z/', $number) === 1) {
                $found[] = "year {$number}";
            } elseif ((float) $number >= 100 || str_contains($number, '.')) {
                $found[] = "number {$number}";
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * The epigraph and a title kept in one language name a supported language, so the audio has a voice.
     *
     * @param  array<string, mixed>  $post
     * @return list<Violation>
     */
    private function checkLanguageFields(array $post): array
    {
        $violations = [];

        if (filled($post['epigraph'] ?? null) && ! in_array($post['epigraph_language'] ?? null, $this->locales(), true)) {
            $violations[] = new Violation('epigraph-language', Violation::ERROR, 'An epigraph needs "epigraph_language", one of the supported languages.', null, 'epigraph_language');
        }

        if (($post['title_language'] ?? null) !== null && ! in_array($post['title_language'], $this->locales(), true)) {
            $violations[] = new Violation('title-language', Violation::ERROR, '"title_language" must be one of the supported languages.', null, 'title_language');
        }

        return $violations;
    }

    /** The match with a little text around it, on one line. */
    private function context(string $text, int $offset, int $length): string
    {
        $start = max(0, $offset - self::CONTEXT);
        $before = mb_strcut($text, $start, $offset - $start);
        $match = substr($text, $offset, $length);
        $after = mb_strcut($text, $offset + $length, self::CONTEXT);

        $end = $offset + $length + strlen($after) < strlen($text) ? '…' : '';

        return (string) preg_replace('/\s+/u', ' ', ($start > 0 ? '…' : '').$before.$match.$after.$end);
    }
}
