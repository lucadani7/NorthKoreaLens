<?php

namespace App\Filament\Resources\LaunchEvents\Schemas;

use App\Models\LaunchEvent;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LaunchEventForm
{
    /** What each type means, in plain words. */
    public const TYPES = [
        'ballistic' => 'Ballistic missile (range class not stated)',
        'crbm' => 'Close-range ballistic missile (under 300 km)',
        'srbm' => 'Short-range ballistic missile',
        'mrbm' => 'Medium-range ballistic missile',
        'irbm' => 'Intermediate-range ballistic missile',
        'icbm' => 'Intercontinental ballistic missile',
        'cruise' => 'Cruise missile',
        'air-defense' => 'Air-defense missile',
        'rocket' => 'Rocket (not a missile)',
        'satellite' => 'Satellite launch',
        'nuclear-test' => 'Nuclear test',
        'unidentified' => 'Unidentified projectile or missile',
    ];

    public const STATUSES = [
        LaunchEvent::REPORTED => 'Reported (one source, not checked)',
        LaunchEvent::CONFIRMED => 'Confirmed (official source or two outlets)',
        LaunchEvent::CLAIMED => 'Claimed by North Korean state media only',
        LaunchEvent::RETRACTED => 'Retracted',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('key')
                ->label('Key')
                ->helperText('Lowercase words joined by hyphens, e.g. 2026-12-01 or 2026-12-01-evening. It cannot be changed later.')
                ->required()
                ->alphaDash()
                ->unique(ignoreRecord: true)
                ->disabledOn('edit'),
            DatePicker::make('launched_on')
                ->label('Date in Korea (UTC+9)')
                ->required(),
            DateTimePicker::make('launched_at')
                ->label('Exact time (UTC)')
                ->helperText('Leave empty if the sources give no time. 9:00 a.m. in Korea is 00:00 UTC.')
                ->seconds(false),
            Select::make('type')
                ->options(self::TYPES)
                ->required(),
            Select::make('status')
                ->options(self::STATUSES)
                ->default(LaunchEvent::REPORTED)
                ->required(),
            TextInput::make('launch_site')
                ->label('Launch site')
                ->maxLength(120),
            Select::make('landing_area')
                ->label('Landing area')
                ->options(['east-sea' => 'East Sea (Sea of Japan)', 'yellow-sea' => 'Yellow Sea'])
                ->placeholder('Not stated'),
            TextInput::make('missile_count')
                ->label('Number of missiles')
                ->numeric()
                ->minValue(1),
            TextInput::make('distance_km')
                ->label('Distance (km)')
                ->helperText('The South Korean or Japanese figure, not the North Korean claim. If the sources say "more than 700", write 700 and say so in the notes.')
                ->numeric()
                ->minValue(1),
            TextInput::make('altitude_km')
                ->label('Highest point (km)')
                ->numeric()
                ->minValue(1),
            Toggle::make('excluded_from_counter')
                ->label('Do not count it (failed launch, not a ballistic missile…)')
                ->columnSpanFull(),
            Textarea::make('notes')
                ->label('Notes (public: in plain words, with who said what)')
                ->rows(3)
                ->columnSpanFull(),
            Repeater::make('sources')
                ->label('Sources')
                ->helperText('Official: the JCS or the Japanese government. Media: a news outlet. Claim: North Korean state media, reported by someone else. Never a .kp link.')
                ->schema([
                    TextInput::make('name')->required(),
                    TextInput::make('url')->label('Link')->url()->required(),
                    Select::make('role')
                        ->options(['official' => 'Official', 'media' => 'Media', 'claim' => 'Claim'])
                        ->required(),
                ])
                ->columns(3)
                ->minItems(1)
                ->defaultItems(1)
                ->columnSpanFull(),
        ]);
    }
}
