<?php

namespace App\Data;

use App\Glossary\Glossary;
use Spatie\LaravelData\Data;

/** A term of the glossary, in the visitor's language. */
class GlossaryTermData extends Data
{
    public function __construct(
        /** Also the anchor on the page: /glossary#kim-il-sung. */
        public string $key,
        /** person, institution, publication, ideology, place or term. */
        public string $type,
        /** The form NK Lens uses in this language. */
        public string $name,
        /** The name in Korean script, shown beside it in the other languages. */
        public ?string $korean,
        /** The spelling most of the press uses, when it differs from ours. */
        public ?string $press,
        /** The name the person was born with, when it differs (Kim Il Sung was born Kim Song Ju). */
        public ?string $birthName,
        /** @var list<string> Forms NK Lens does not use in this language. */
        public array $avoid,
        public string $description,
        /** @var list<string> "Title: https://…" lines. */
        public array $sources,
    ) {}

    /**
     * @param  array<string, mixed>  $term
     */
    public static function fromTerm(array $term, string $locale): self
    {
        return new self(
            key: (string) ($term['key'] ?? ''),
            type: (string) ($term['type'] ?? 'term'),
            name: Glossary::text($term, 'names', $locale),
            korean: $locale === 'ko' || ! is_string($term['korean'] ?? null) ? null : $term['korean'],
            press: Glossary::ownText($term, 'press', $locale),
            birthName: Glossary::ownText($term, 'birth_name', $locale) ?? Glossary::ownText($term, 'birth_name', 'en'),
            avoid: Glossary::avoidedForms($term, $locale),
            description: Glossary::text($term, 'descriptions', $locale),
            sources: array_values(array_filter((array) ($term['sources'] ?? []), 'is_string')),
        );
    }
}
