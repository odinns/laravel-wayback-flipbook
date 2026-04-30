<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook\Enums;

use InvalidArgumentException;

enum FrameDirection: string
{
    case OldestFirst = 'oldest-first';
    case NewestFirst = 'newest-first';

    public static function fromString(string $value): self
    {
        return self::tryFrom($value) ?? throw new InvalidArgumentException('Direction must be oldest-first or newest-first.');
    }
}
