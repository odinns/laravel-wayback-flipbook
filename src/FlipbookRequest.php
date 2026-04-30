<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use Closure;
use Odinns\LaravelWaybackFlipbook\Enums\FrameDirection;
use Odinns\LaravelWaybackFlipbook\Enums\FrameSample;

final readonly class FlipbookRequest
{
    public function __construct(
        public string $url,
        public string $outputRoot,
        public ScreenshotSettings $settings = new ScreenshotSettings(),
        public FrameSample $sample = FrameSample::FirstPerYear,
        public FrameDirection $direction = FrameDirection::OldestFirst,
        public ?string $from = null,
        public ?string $to = null,
        public ?int $status = 200,
        public ?string $mime = 'text/html',
        public ?int $limit = null,
        public int $delayMs = 2000,
        public bool $dryRun = false,
        public bool $force = false,
        public ?Closure $onProgress = null,
    ) {}
}
