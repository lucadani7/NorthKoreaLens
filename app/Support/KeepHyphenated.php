<?php

namespace App\Support;

/**
 * Keeps hyphenated words ("Jang-mi", "nord-coreean") on one line in HTML we render ourselves,
 * like the KeepHyphenated React component does for post text: the browser may only break at
 * the spaces, never after a hyphen. Web addresses are left alone, so a long one can still wrap.
 */
class KeepHyphenated
{
    private const WORD = '/[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)+/u';

    private const URL = '~(https?://\S+)~u';

    public static function html(string $html): string
    {
        $parts = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];

        foreach ($parts as $index => $part) {
            if ($part !== '' && ! str_starts_with($part, '<')) {
                $parts[$index] = self::text($part);
            }
        }

        return implode('', $parts);
    }

    private static function text(string $text): string
    {
        $pieces = preg_split(self::URL, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];

        foreach ($pieces as $index => $piece) {
            if ($index % 2 === 0) {
                $pieces[$index] = (string) preg_replace(self::WORD, '<span class="whitespace-nowrap">$0</span>', $piece);
            }
        }

        return implode('', $pieces);
    }
}
