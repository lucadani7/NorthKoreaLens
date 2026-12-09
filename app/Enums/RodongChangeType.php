<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum RodongChangeType: string implements HasLabel
{
    case Correction = 'correction';
    case Rewording = 'rewording';
    case Substantive = 'substantive';

    public function getLabel(): string
    {
        return match ($this) {
            self::Correction => __('Correction'),
            self::Rewording => __('Rewording'),
            self::Substantive => __('Substantive change'),
        };
    }
}
