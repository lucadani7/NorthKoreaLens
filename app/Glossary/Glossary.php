<?php

namespace App\Glossary;

/**
 * The glossary of names and terms: database/data/glossary/terms.json, one entry per term, with the
 * form NK Lens uses in every language, the forms it avoids, a short explanation and sources.
 * The site's glossary page, the editorial checker and RodongSinmunUnspun all read this one file.
 * "press" (optional, per language) is the spelling most of the press uses when ours differs, e.g.
 * the South Korean "Kim Young Sook" for the North Korean "Kim Yong Suk"; it is shown, not enforced.
 * "birth_name" (optional, per language) is the name a person was born with, when it differs.
 * "avoid" lists forms that are errors in posts (for every language under "*"); "allow_in" lists
 * proper names that contain such a form and stay as they are, like a newspaper's own name.
 *
 * {"terms": [{"key": "kim-il-sung", "type": "person", "korean": "김일성",
 *   "names": {"en": "Kim Il Sung", "ru": "Ким Ир Сен", …},
 *   "avoid": {"*": ["Kim Il-sung"], "ru": ["Ким Ир-сен"]}, "allow_in": ["The Pyongyang Times"],
 *   "descriptions": {"en": "…", …}, "sources": ["Britannica, “Kim Il-Sung”: https://…"]}]}
 */
class Glossary
{
    /** The groups of the glossary page, in the order it shows them. */
    public const TYPES = ['person', 'institution', 'publication', 'ideology', 'place', 'term'];

    /** @var list<array<string, mixed>>|null */
    private static ?array $terms = null;

    public static function path(): string
    {
        return database_path('data/glossary/terms.json');
    }

    /**
     * Every term as written in the file.
     *
     * @return list<array<string, mixed>>
     */
    public static function terms(): array
    {
        if (self::$terms !== null) {
            return self::$terms;
        }

        $data = is_file(self::path()) ? json_decode((string) file_get_contents(self::path()), true) : null;
        $terms = is_array($data) && is_array($data['terms'] ?? null) ? $data['terms'] : [];

        return self::$terms = array_values(array_filter($terms, 'is_array'));
    }

    /**
     * The terms whose name, in the given language, appears in a text, in the order of their first
     * appearance: the post page links that first mention to the glossary.
     *
     * @return list<array<string, mixed>>
     */
    public static function termsIn(string $text, string $locale): array
    {
        $found = [];

        foreach (self::terms() as $term) {
            $name = self::ownText($term, 'names', $locale);

            if ($name === null) {
                continue;
            }

            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($name, '/').'(?![\p{L}\p{N}])/iu';

            if (preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE) === 1) {
                $found[] = [$match[0][1], $term];
            }
        }

        usort($found, fn (array $a, array $b) => $a[0] <=> $b[0]);

        return array_map(fn (array $pair) => $pair[1], $found);
    }

    /** Forgets the loaded file, e.g. after a test writes a new one. */
    public static function flush(): void
    {
        self::$terms = null;
    }

    /**
     * Forms to avoid in a language: those for every language ("*") and those for this one.
     *
     * @param  array<string, mixed>  $term
     * @return list<string>
     */
    public static function avoidedForms(array $term, string $locale): array
    {
        $avoid = is_array($term['avoid'] ?? null) ? $term['avoid'] : [];
        $forms = [...(array) ($avoid['*'] ?? []), ...(array) ($avoid[$locale] ?? [])];

        return array_values(array_unique(array_filter($forms, fn ($form) => is_string($form) && $form !== '')));
    }

    /**
     * A text value in the given language, or in English when it has none.
     *
     * @param  array<string, mixed>  $term
     */
    public static function text(array $term, string $field, string $locale): string
    {
        return self::textOrNull($term, $field, $locale) ?? '';
    }

    /**
     * A text value in the given language only, without falling back to English.
     *
     * @param  array<string, mixed>  $term
     */
    public static function ownText(array $term, string $field, string $locale): ?string
    {
        $values = is_array($term[$field] ?? null) ? $term[$field] : [];

        return is_string($values[$locale] ?? null) && $values[$locale] !== '' ? $values[$locale] : null;
    }

    /**
     * @param  array<string, mixed>  $term
     */
    private static function textOrNull(array $term, string $field, string $locale): ?string
    {
        return self::ownText($term, $field, $locale) ?? self::ownText($term, $field, 'en');
    }
}
