<?php

declare(strict_types=1);

namespace Vendor\MyMod\Service;

final class VersionRange
{
    /** Liegt die Version im Bereich "min-max"? */
    public static function contains(string $range, string $version): bool
    {
        $bounds = self::bounds($range);
        if ($bounds === null) {
            return false;
        }
        [$low, $high] = $bounds;
        if ($low !== null && version_compare($version, $low, '<')) {
            return false;
        }
        if ($high !== null && version_compare($version, $high, '>')) {
            return false;
        }
        return true;
    }

    /** Deckt der Bereich mindestens einen Teil der Serie ab (z. B. "12.4")? */
    public static function overlapsSeries(string $range, string $series): bool
    {
        $bounds = self::bounds($range);
        if ($bounds === null) {
            return false;
        }
        [$low, $high] = $bounds;
        if ($low !== null && version_compare($low, $series . '.99', '>')) {
            return false;
        }
        if ($high !== null && version_compare($high, $series . '.0', '<')) {
            return false;
        }
        return true;
    }

    /** Obere Grenze, null = unbegrenzt (oder ungültiger Bereich) */
    public static function upperBound(string $range): ?string
    {
        $bounds = self::bounds($range);
        return $bounds === null ? null : $bounds[1];
    }

    private static function bounds(string $range): ?array
    {
        $range = trim($range);
        if ($range === '') {
            return null;
        }
        $parts = explode('-', $range, 2);
        $low = trim($parts[0]);
        $high = trim($parts[1] ?? '');
        return [
            ($low === '' || $low === '0.0.0') ? null : $low,
            ($high === '' || $high === '0.0.0') ? null : $high,
        ];
    }
}