<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook\Contracts;

use Odinns\LaravelWaybackFlipbook\ScreenshotSettings;

interface ScreenshotRenderer
{
    public function render(string $url, string $outputPath, ScreenshotSettings $settings): void;
}
