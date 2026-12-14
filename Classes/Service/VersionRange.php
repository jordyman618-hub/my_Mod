<?php

declare(strict_types=1);

namespace Vendor\MyMod\Service;

final class VersionRange
{
    public static function contains(string $range, string $version): bool
    {
        $range = trim($range);
        if ($range === '') {
            return false;
        }
        $parts = explode('-', $range, 2);
        $low = trim($parts[0]);
        $high = trim($parts[1] ?? '');

        if ($low !== '' && $low !== '0.0.0' && version_compare($version, $low, '<')) {
            return false;
        }
        if ($high !== '' && $high !== '0.0.0' && version_compare($version, $high, '>')) {
            return false;
        }
        return true;
    }
}