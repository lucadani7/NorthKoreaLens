<?php

namespace App\Contracts;

interface SpeechSynthesizer
{
    /**
     * With a $model (a Gemini-TTS model), $prompt tells the voice how to speak, e.g. to recite a verse.
     */
    public function synthesize(string $text, string $languageCode, string $voiceName, ?string $model = null, ?string $prompt = null): string;
}
