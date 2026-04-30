<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use Odinns\LaravelWaybackMachine\CdxCapture;

final readonly class SampledCapture
{
    public function __construct(
        public CdxCapture $capture,
        public string $reason,
    ) {}
}
