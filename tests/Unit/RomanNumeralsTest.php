<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Team posts write numbers in Arabic numerals ("the 19th century", "secolul al 19-lea"), never in
 * Roman ones: the voices that read the articles aloud do not say Roman numerals properly.
 * The editorial note is left out, because it quotes source titles as they are ("World War II").
 */
class RomanNumeralsTest extends TestCase
{
    /** Roman numerals of two letters or more, alone or with an ending: XIX, XIX-lea, XIXe. */
    private const ROMAN = '/(?<![\p{L}\p{N}])(?=[IVXLCDM]{2})M{0,3}(?:CM|CD|D?C{0,3})(?:XC|XL|L?X{0,3})(?:IX|IV|V?I{0,3})(?:-\p{L}+|e)?(?![\p{L}\p{N}])/u';

    /** Not numbers: the nerve agent VX. */
    private const NOT_NUMERALS = ['VX'];

    public function test_team_posts_write_numbers_in_arabic_numerals(): void
    {
        $root = dirname(__DIR__, 2);
        $found = [];

        foreach (glob($root.'/database/data/*/*.json') as $file) {
            foreach (json_decode((string) file_get_contents($file), true)['posts'] ?? [] as $post) {
                foreach ($post as $locale => $texts) {
                    if (! is_array($texts)) {
                        continue;
                    }

                    foreach (['title', 'excerpt', 'body'] as $field) {
                        preg_match_all(self::ROMAN, (string) ($texts[$field] ?? ''), $matches);

                        foreach (array_diff($matches[0], self::NOT_NUMERALS) as $numeral) {
                            $found[] = "{$post['key']} {$locale}.{$field}: {$numeral}";
                        }
                    }
                }
            }
        }

        $this->assertSame([], $found, 'Write these numbers in Arabic numerals.');
    }
}
