<?php

namespace Tests\Unit;

use App\Support\KeepHyphenated;
use PHPUnit\Framework\TestCase;

class KeepHyphenatedTest extends TestCase
{
    public function test_hyphenated_words_stay_on_one_line(): void
    {
        $this->assertSame(
            '<p>Echipa <span class="whitespace-nowrap">NK-Lens</span> și <span class="whitespace-nowrap">nord-coreenii</span></p>',
            KeepHyphenated::html('<p>Echipa NK-Lens și nord-coreenii</p>'),
        );
    }

    public function test_tags_and_attributes_are_left_alone(): void
    {
        $html = '<a href="/editorial-policy" class="x-y">politica</a>';

        $this->assertSame($html, KeepHyphenated::html($html));
    }

    public function test_web_addresses_can_still_wrap(): void
    {
        $html = '<p>https://example.com/north-korea-missile-tests</p>';

        $this->assertSame($html, KeepHyphenated::html($html));
    }

    public function test_text_without_hyphens_is_unchanged(): void
    {
        $this->assertSame('<p>Kim Il Sung</p>', KeepHyphenated::html('<p>Kim Il Sung</p>'));
    }
}
