<?php

namespace Tests\Unit;

use App\Editorial\PostLinter;
use App\Editorial\Violation;
use App\Glossary\Glossary;
use Tests\TestCase;

class PostLinterTest extends TestCase
{
    /**
     * A post that follows every rule, in every language.
     *
     * @return array<string, mixed>
     */
    private function samplePost(): array
    {
        $post = ['key' => 'sample', 'category' => 'society-culture'];

        foreach (array_keys(config('locales.supported')) as $locale) {
            $post[$locale] = [
                'title' => 'Title',
                'excerpt' => 'Excerpt.',
                'body' => "## Section\n\nText about the peninsula.\n\n| A | B |\n|---|---|\n| 1 | 2 |",
                'editorial_note' => "Sources:\n- One: https://example.org/one\n- Two: https://example.org/two",
            ];
        }

        return $post;
    }

    /**
     * @param  array<string, mixed>  $post
     * @return list<string>
     */
    private function rules(array $post, string $level = Violation::ERROR): array
    {
        $violations = array_filter((new PostLinter)->lint($post), fn (Violation $v) => $v->level === $level);

        return array_values(array_unique(array_map(fn (Violation $v) => $v->rule, $violations)));
    }

    public function test_a_post_that_follows_the_rules_passes(): void
    {
        $this->assertSame([], (new PostLinter)->lint($this->samplePost()));
    }

    public function test_every_language_must_be_there_and_complete(): void
    {
        $post = $this->samplePost();
        unset($post['hu']);
        $post['ko']['excerpt'] = ' ';

        $violations = (new PostLinter)->lint($post);

        $this->assertSame(['all-languages'], $this->rules($post));
        $this->assertEqualsCanonicalizing(['hu', 'ko'], array_values(array_unique(array_map(fn (Violation $v) => $v->locale, $violations))));
    }

    public function test_every_language_has_the_same_sections_tables_and_sources(): void
    {
        $post = $this->samplePost();
        $post['de']['body'] .= "\n\n## Extra\n\nMore text.";
        $post['fr']['body'] .= "\n| 3 | 4 |";
        $post['ro']['editorial_note'] .= "\n- Three: https://example.org/three";

        $this->assertEqualsCanonicalizing(['same-sections', 'same-tables', 'same-sources'], $this->rules($post));
    }

    public function test_the_german_edition_avoids_the_forbidden_words(): void
    {
        $post = $this->samplePost();
        $post['de']['body'] = str_replace('Text', 'Der Führer und der Anschluss', $post['de']['body']);

        $this->assertSame(['de-forbidden'], $this->rules($post));
    }

    public function test_words_built_on_fuhrer_are_forbidden_but_ordinary_verbs_are_fine(): void
    {
        $post = $this->samplePost();
        $post['de']['body'] = str_replace('Text', 'Er führte das Land, das Kino zeigte eine Vorführung', $post['de']['body']);

        $this->assertSame([], (new PostLinter)->lint($post));

        $post['de']['title'] = 'Der Anführer und sein Führerschein';
        $this->assertSame(['de-forbidden'], $this->rules($post));
    }

    public function test_decomposed_umlauts_are_caught_too(): void
    {
        $post = $this->samplePost();
        $post['de']['title'] = "Der Fu\u{0308}hrer";

        $this->assertSame(['de-forbidden'], $this->rules($post));
    }

    public function test_numbers_are_written_in_arabic_numerals(): void
    {
        $post = $this->samplePost();
        $post['ro']['body'] = str_replace('Text', 'În secolul al XIX-lea, gazul VX', $post['ro']['body']);

        $violations = array_values(array_filter((new PostLinter)->lint($post), fn (Violation $v) => $v->rule === 'roman-numerals'));

        $this->assertCount(1, $violations);
        $this->assertStringContainsString('XIX-lea', (string) $violations[0]->match);
    }

    public function test_kim_names_have_no_hyphen(): void
    {
        $post = $this->samplePost();
        $post['en']['body'] = str_replace('Text', 'Kim Il-sung and Kim Jong-un', $post['en']['body']);
        $post['ru']['excerpt'] = 'Ким Чен-ын.';

        $this->assertContains('kim-hyphen', $this->rules($post));
    }

    public function test_no_links_to_north_korean_sites_anywhere(): void
    {
        $post = $this->samplePost();
        $post['it']['editorial_note'] = "Fonti:\n- Rodong: http://www.rodong.rep.kp/en/\n- Two: https://example.org/two";
        $post['image'] = ['src' => 'https://kcna.kp/photo.jpg', 'credit' => 'KCNA'];

        $fields = array_map(fn (Violation $v) => $v->field, (new PostLinter)->lint($post));

        $this->assertSame(['kp-link'], $this->rules($post));
        $this->assertEqualsCanonicalizing(['editorial_note', 'image'], $fields);
    }

    public function test_french_typography(): void
    {
        $post = $this->samplePost();
        $post['fr']['body'] = str_replace('Text', 'Il a dit : « non » !', $post['fr']['body']);
        $post['it']['title'] = 'L’Italia';

        $this->assertEqualsCanonicalizing(['fr-spacing', 'straight-apostrophe'], $this->rules($post));

        $post['fr']['body'] = str_replace(['Il a dit : « non » !'], ["Il a dit\u{00A0}: «\u{00A0}non\u{00A0}»\u{00A0}!"], $post['fr']['body']);
        $post['it']['title'] = "L'Italia";

        $this->assertSame([], $this->rules($post));
    }

    public function test_house_words_in_each_language(): void
    {
        $post = $this->samplePost();
        $post['es']['title'] = 'Camarada general';
        $post['ro']['title'] = 'Isus Hristos';
        $post['en']['title'] = 'A soccer match';

        $this->assertEqualsCanonicalizing(['camarada', 'ro-isus', 'en-football'], $this->rules($post));
    }

    public function test_bare_korea_is_only_a_notice(): void
    {
        $post = $this->samplePost();
        $post['ro']['body'] = str_replace('Text', 'Coreea de Nord, Coreea de Sud și Peninsula Coreeană. Coreea de odinioară', $post['ro']['body']);

        $warnings = array_filter((new PostLinter)->lint($post), fn (Violation $v) => $v->rule === 'bare-korea');

        $this->assertCount(1, $warnings);
        $this->assertSame([], $this->rules($post));
        $this->assertSame([], $this->rules($post, Violation::WARNING));
    }

    public function test_a_post_can_be_exempted_from_a_rule_on_purpose(): void
    {
        $post = $this->samplePost();
        $post['en']['title'] = 'Why we write Kim Il Sung, not Kim Il-sung';
        $post['lint_allow'] = ['kim-hyphen', 'glossary'];

        $this->assertSame([], (new PostLinter)->lint($post));
    }

    public function test_forms_the_glossary_avoids_are_errors(): void
    {
        $post = $this->samplePost();
        $post['ru']['body'] = str_replace('Text', 'Ким Чжон Ын', $post['ru']['body']);
        $post['ro']['title'] = 'Plimbare prin Pyongyang';

        $this->assertEqualsCanonicalizing(['glossary:kim-jong-un', 'glossary:pyongyang'], $this->rules($post));
    }

    public function test_proper_names_listed_in_the_glossary_are_allowed(): void
    {
        $post = $this->samplePost();
        $post['de']['body'] = str_replace('Text', 'Laut der Zeitung The Pyongyang Times', $post['de']['body']);

        $this->assertSame([], (new PostLinter)->lint($post));
    }

    public function test_a_post_can_be_exempted_from_one_glossary_term(): void
    {
        $post = $this->samplePost();
        $post['ro']['title'] = 'De ce scriem Phenian, nu Pyongyang';
        $post['lint_allow'] = ['glossary:pyongyang'];

        $this->assertSame([], (new PostLinter)->lint($post));
    }

    public function test_every_glossary_term_is_complete_in_every_language(): void
    {
        $violations = [];

        foreach (Glossary::terms() as $term) {
            foreach ((new PostLinter)->lintTerm($term) as $violation) {
                if (! $violation->isNotice()) {
                    $violations[] = "{$term['key']} {$violation->describe()}";
                }
            }
        }

        $this->assertNotEmpty(Glossary::terms());
        $this->assertSame([], $violations);
    }

    public function test_every_language_gives_the_same_years_scores_and_numbers(): void
    {
        $post = $this->samplePost();
        $post['en']['body'] = str_replace('Text', 'In 1966 they lost 1-2, in front of 63,644 people and 65 million viewers.', $post['en']['body']);
        $post['ro']['body'] = str_replace('Text', 'În 1966 au pierdut cu 2-1, în fața a 63.644 de oameni și 65 de milioane de telespectatori.', $post['ro']['body']);
        $post['fr']['body'] = str_replace('Text', 'En 1966, ils ont perdu 1-2 devant 63'."\u{00A0}".'644 personnes et 65 millions de téléspectateurs.', $post['fr']['body']);
        $post['ko']['body'] = str_replace('Text', '1966년 6만 3644명 앞에서 1-2로 졌다.', $post['ko']['body']);
        $post['de']['body'] = str_replace('Text', 'Im Jahr 1967 verloren sie 1:2 vor 63.644 Menschen und 65 Millionen Zuschauern.', $post['de']['body']);

        $warnings = array_values(array_filter((new PostLinter)->lint($post), fn (Violation $v) => $v->rule === 'same-numbers'));

        // Only German, with 1967 for 1966; the languages missing the sentence entirely are reported too.
        $this->assertContains('de', array_map(fn (Violation $v) => $v->locale, $warnings));
        $this->assertNotContains('ro', array_map(fn (Violation $v) => $v->locale, $warnings));
        $this->assertNotContains('fr', array_map(fn (Violation $v) => $v->locale, $warnings));
        $this->assertNotContains('ko', array_map(fn (Violation $v) => $v->locale, $warnings));
        $this->assertSame(Violation::WARNING, $warnings[0]->level);
    }

    public function test_decades_and_clock_times_are_not_compared(): void
    {
        $post = $this->samplePost();
        $post['en']['body'] = str_replace('Text', 'In the 1990s, at 3 p.m.', $post['en']['body']);
        $post['ro']['body'] = str_replace('Text', 'În anii \'90, la ora 15:00.', $post['ro']['body']);

        $this->assertSame([], (new PostLinter)->lint($post));
    }

    public function test_an_epigraph_needs_a_supported_language(): void
    {
        $post = $this->samplePost();
        $post['epigraph'] = 'Heróis do golo';

        $this->assertSame(['epigraph-language'], $this->rules($post));

        $post['epigraph_language'] = 'pt';
        $this->assertSame([], $this->rules($post));
    }
}
