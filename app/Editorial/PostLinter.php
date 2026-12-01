<?php

namespace App\Editorial;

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
