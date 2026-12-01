<?php

/*
|--------------------------------------------------------------------------
| Editorial rules for team posts
|--------------------------------------------------------------------------
|
| Checked by `php artisan posts:lint`, before every `posts:import` and in
| GitHub Actions. When a rule changes, change it here: the checker, the
| import and CI all follow. An "error" blocks the import; a "warning" is
| shown and lets it through; a "notice" is shown only with --notices, for
| rules with many legitimate exceptions, to review by eye.
|
| A post can be exempted from a rule on purpose with "lint_allow" in its
| JSON entry, e.g. "lint_allow": ["kim-hyphen"] for the article that
| explains the hyphenated spelling itself.
|
| Each pattern rule has a level, the locales it applies to ("*" for all),
| the fields it reads and either one "pattern" or one per locale
| ("patterns"). Matches listed under "except" are not violations.
|
*/

$text = ['title', 'excerpt', 'body'];
$all = ['title', 'excerpt', 'body', 'editorial_note'];

return [

    // Every post has these fields, filled in, in every supported language.
    'required_fields' => $all,

    'rules' => [

        // "Führer" and "Anschluss" and the words built on them (Führerin, Führerprinzip, Anführer,
        // Führerschein, Anschlussfrage). Ordinary verbs such as "führte" or "eingeführt" are fine.
        'de-forbidden' => [
            'level' => 'error',
            'locales' => ['de'],
            'fields' => $all,
            'pattern' => '/f(?:ü|ue)hrer|anschlu(?:ss|ß)|sippenhaft/iu',
            'message' => 'The German edition never uses "Führer", "Anschluss" or "Sippenhaft": write "Machthaber" or "Kollektivschuld".',
        ],

        // The voices that read articles aloud do not say Roman numerals properly.
        'roman-numerals' => [
            'level' => 'error',
            'locales' => '*',
            'fields' => $text,
            'pattern' => '/(?<![\p{L}\p{N}])(?=[IVXLCDM]{2})M{0,3}(?:CM|CD|D?C{0,3})(?:XC|XL|L?X{0,3})(?:IX|IV|V?I{0,3})(?:-\p{L}+|e)?(?![\p{L}\p{N}])/u',
            'except' => ['VX'],
            'message' => 'Write numbers in Arabic numerals ("the 13th", "al 13-lea").',
        ],

        'kim-hyphen' => [
            'level' => 'error',
            'locales' => '*',
            'fields' => $text,
            'pattern' => '/Kim (?:Il|İl|Jong|Yo)-(?:sung|il|İl|un|jong)|Ким (?:Ир|Чен)-(?:сен|ир|ын)|Кім (?:Ір|Чен)-(?:сен|ір|ин)/iu',
            'message' => 'Kim names have no hyphen: Kim Il Sung, Kim Jong Il, Kim Jong Un.',
        ],

        // No links to North Korean sites: they are withheld from visitors in South Korea.
        'kp-link' => [
            'level' => 'error',
            'locales' => '*',
            'fields' => $all,
            'pattern' => '/(?<![\p{L}\p{N}-])(?:[\p{L}\p{N}-]+\.)+kp(?![\p{L}\p{N}-])/iu',
            'message' => 'No links to .kp sites.',
        ],

        // French puts a no-break space before : ; ! ? » and after «.
        'fr-spacing' => [
            'level' => 'error',
            'locales' => ['fr'],
            'fields' => $text,
            'pattern' => '/ [:;!?»]|« /u',
            'message' => 'Use a no-break space (U+00A0) before : ; ! ? » and after « in French.',
        ],

        'straight-apostrophe' => [
            'level' => 'error',
            'locales' => ['fr', 'it', 'pt'],
            'fields' => $text,
            'pattern' => '/’/u',
            'message' => 'Use the straight apostrophe (\') in French, Italian and Portuguese.',
        ],

        'camarada' => [
            'level' => 'error',
            'locales' => ['es', 'pt'],
            'fields' => $text,
            'pattern' => '/(?<!\p{L})camarad[ao]s?(?!\p{L})/iu',
            'message' => 'Write "compañero" / "companheiro", never "camarada".',
        ],

        'ro-isus' => [
            'level' => 'error',
            'locales' => ['ro'],
            'fields' => $text,
            'pattern' => '/(?<!\p{L})(?:Hristos|Cristos)(?!\p{L})/u',
            'message' => 'Write "Isus", without "Hristos" or "Cristos".',
        ],

        'en-football' => [
            'level' => 'error',
            'locales' => ['en'],
            'fields' => $text,
            'pattern' => '/(?<!\p{L})soccer(?!\p{L})/iu',
            'message' => 'Write "football", not "soccer".',
        ],

        // "Korea" alone means the country before 1948; after that, North or South.
        // A notice: history before 1948 and proper names (guerre de Corée) are fine, so review by eye.
        'bare-korea' => [
            'level' => 'notice',
            'locales' => ['en', 'ro', 'de', 'fr', 'es', 'it', 'pt', 'tr', 'nb', 'ru', 'uk', 'hu'],
            'fields' => $text,
            'patterns' => [
                'en' => '/(?<!North )(?<!South )(?<!\p{L})Korea(?!\p{L})/u',
                'ro' => '/(?<!\p{L})Coreea(?!\p{L})(?! de (?:Nord|Sud))/u',
                'de' => '/(?<![\p{L}-])Korea(?!\p{L})/u',
                'fr' => '/(?<![\p{L}-])Corée(?!\p{L})(?! du (?:Nord|Sud))/u',
                'es' => '/(?<!\p{L})Corea(?!\p{L})(?! del (?:Norte|Sur))/u',
                'it' => '/(?<!\p{L})Corea(?!\p{L})(?! del (?:Nord|Sud))/u',
                'pt' => '/(?<!\p{L})Coreia(?!\p{L})(?! do (?:Norte|Sul))/u',
                'tr' => '/(?<!Kuzey )(?<!Güney )(?<!\p{L})Kore(?!\p{L})(?! (?:Yarımadası|Savaşı|Halk))/u',
                'nb' => '/(?<![\p{L}-])Korea(?![\p{L}-])/u',
                'ru' => '/(?<!Северная )(?<!Южная )(?<!Северной )(?<!Южной )(?<!Северную )(?<!Южную )(?<!\p{L})Коре(?:я|и|е|ю|ей)(?!\p{L})/u',
                'uk' => '/(?<!Північна )(?<!Південна )(?<!Північної )(?<!Південної )(?<!Північній )(?<!Південній )(?<!Північну )(?<!Південну )(?<!\p{L})Коре(?:я|ї|ю|єю)(?!\p{L})/u',
                'hu' => '/(?<![\p{L}-])Korea(?!\p{L})/u',
            ],
            'message' => 'Bare "Korea" means the country before 1948: write North or South Korea, or "Korean Peninsula".',
        ],

    ],

];
