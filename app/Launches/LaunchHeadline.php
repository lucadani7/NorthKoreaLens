<?php

namespace App\Launches;

/**
 * Tells launch reports from other news by the headline. Only reports that South Korea or Japan make about
 * a launch count: what North Korean state media say, defense drills and missile defense are left out.
 */
class LaunchHeadline
{
    private const ENGLISH_PLACE = '/(?:\bN\.\s?Korea\b|\bN\.K\.|\bNK\b|\bNorth Korea\b|\bPyongyang\b)/i';

    private const ENGLISH_ACT = '/\b(?:fires?|fired|launch(?:es|ed)?|test-fires?|test-fired|shoots?)\b/i';

    private const ENGLISH_WEAPON = '/\b(?:ballistic missiles?|cruise missiles?|missiles?|projectiles?|rockets?)\b/i';

    private const ENGLISH_OTHER = '/(?:missile defen[cs]e|intercept|THAAD|Hyunmoo|KAMD|sanction|condemn|drill|exercise|satellite|hypothetical|KCNA|state media|oversees|inspects|unveils|touts|boasts|(?:N\.\s?Korea|North Korea)\s+(?:says|claims))/i';

    /** Words that start the background of a story ("ahead of drills", "after sanctions"), not what happened. */
    private const ENGLISH_CONTEXT = '/\b(?:ahead of|amid|during|despite|after|before|following|over)\b/i';

    private const JAPANESE_OTHER = '/(?:迎撃|ミサイル防衛|日米韓|訓練|準備|予告|制裁|非難|朝鮮中央通信|視察|主張|金正恩|北朝鮮(?:が|は)[^、。]*発表)/u';

    /**
     * The type of launch the headline reports (ballistic, cruise, rocket or unidentified), or null when it is
     * not a launch report.
     */
    public static function type(string $title): ?string
    {
        $title = trim($title);

        if (preg_match('/[\x{3040}-\x{30ff}\x{4e00}-\x{9fff}]/u', $title) === 1) {
            return self::japanese($title);
        }

        return self::english($title);
    }

    /** Whether the headline is about North Korea at all, for the report on what the scanner sees. */
    public static function aboutNorthKorea(string $title): bool
    {
        return preg_match(self::ENGLISH_PLACE, $title) === 1 || str_contains($title, '北朝鮮') || str_contains($title, '朝鮮');
    }

    /**
     * A headline that mentions North Korea and a weapon (or a launch) but was not taken for a launch report:
     * the ones to read when the rules might be too strict.
     */
    public static function nearMiss(string $title): bool
    {
        if (self::type($title) !== null || ! self::aboutNorthKorea($title)) {
            return false;
        }

        return preg_match(self::ENGLISH_WEAPON, $title) === 1
            || preg_match('/ミサイル|飛しょう体|ロケット|発射/u', $title) === 1;
    }

    private static function english(string $title): ?string
    {
        if (preg_match(self::ENGLISH_PLACE, $title) !== 1
            || preg_match(self::ENGLISH_ACT, $title) !== 1
            || preg_match(self::ENGLISH_WEAPON, $title) !== 1
            || preg_match(self::ENGLISH_OTHER, self::mainClause($title)) === 1) {
            return null;
        }

        return match (true) {
            preg_match('/ballistic/i', $title) === 1 => 'ballistic',
            preg_match('/cruise/i', $title) === 1 => 'cruise',
            preg_match('/\brockets?\b/i', $title) === 1 && preg_match('/missile/i', $title) !== 1 => 'rocket',
            default => 'unidentified',
        };
    }

    /**
     * The headline up to where the background starts: "N. Korea fires missile ahead of drills" is a launch,
     * "S. Korea holds drill after N. Korea fires missile" is not.
     */
    private static function mainClause(string $title): string
    {
        $parts = preg_split(self::ENGLISH_CONTEXT, $title, 2);

        return $parts === false ? $title : $parts[0];
    }

    private static function japanese(string $title): ?string
    {
        if (! str_contains($title, '北朝鮮')
            || ! str_contains($title, '発射')
            || preg_match('/ミサイル|飛しょう体|ロケット/u', $title) !== 1
            || preg_match(self::JAPANESE_OTHER, $title) === 1) {
            return null;
        }

        return match (true) {
            str_contains($title, '弾道') => 'ballistic',
            str_contains($title, '巡航') => 'cruise',
            default => 'unidentified',
        };
    }
}
