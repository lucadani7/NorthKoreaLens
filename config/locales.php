<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Interface languages
    |--------------------------------------------------------------------------
    |
    | Code => name written in that language, in the order the language picker
    | shows them. The interface strings live in lang/{code}.json and
    | lang/{code}/*.php; English is the source language and needs no JSON file.
    |
    */

    'supported' => [
        'en' => 'English',
        'ro' => 'Română',
        'ko' => '한국어',
        'de' => 'Deutsch',
        'fr' => 'Français',
        'es' => 'Español',
        'it' => 'Italiano',
        'pt' => 'Português (Brasil)',
        'tr' => 'Türkçe',
        'nb' => 'Norsk bokmål',
        'ru' => 'Русский',
        'uk' => 'Українська',
        'hu' => 'Magyar',
    ],

    /** Language codes search engines expect in hreflang links, where they differ from ours. */
    'hreflang' => [
        'pt' => 'pt-BR',
    ],

    /** The same languages named in English, for instructions to tools such as text-to-speech. */
    'names_in_english' => [
        'en' => 'English',
        'ro' => 'Romanian',
        'ko' => 'Korean',
        'de' => 'German',
        'fr' => 'French',
        'es' => 'Spanish',
        'it' => 'Italian',
        'pt' => 'Brazilian Portuguese',
        'tr' => 'Turkish',
        'nb' => 'Norwegian Bokmål',
        'ru' => 'Russian',
        'uk' => 'Ukrainian',
        'hu' => 'Hungarian',
    ],

    /** "Choose your language" in each language, for the screen new visitors see first. */
    'prompts' => [
        'en' => 'Choose your language',
        'ro' => 'Alege limba',
        'ko' => '언어를 선택하세요',
        'de' => 'Wähle deine Sprache',
        'fr' => 'Choisissez votre langue',
        'es' => 'Elige tu idioma',
        'it' => 'Scegli la tua lingua',
        'pt' => 'Escolha seu idioma',
        'tr' => 'Dilini seç',
        'nb' => 'Velg språk',
        'ru' => 'Выберите язык',
        'uk' => 'Оберіть мову',
        'hu' => 'Válassz nyelvet',
    ],

    /** Name of the cookie that remembers the visitor's choice. */
    'cookie' => 'locale',

];
