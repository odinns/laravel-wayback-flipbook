<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook\Enums;

use InvalidArgumentException;

enum FrameSample: string
{
    case All = 'all';
    case FirstPerDay = 'first-per-day';
    case FirstPerMonth = 'first-per-month';
    case FirstPerYear = 'first-per-year';
    case UniqueDigest = 'unique-digest';
    case LatestPerUrl = 'latest-per-url';

    public static function fromString(string $value): self
    {
        return self::tryFrom($value) ?? throw new InvalidArgumentException('Sample must be all, first-per-day, first-per-month, first-per-year, unique-digest, or latest-per-url.');
    }
}
