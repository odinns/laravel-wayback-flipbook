<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook\Tests\Fakes;

use Illuminate\Filesystem\Filesystem;
use Odinns\LaravelWaybackFlipbook\Contracts\ScreenshotRenderer;
use Odinns\LaravelWaybackFlipbook\ScreenshotSettings;

final class FakeScreenshotRenderer implements ScreenshotRenderer
{
    /**
     * @var list<array{url: string, output: string, settings: ScreenshotSettings}>
     */
    public array $renders = [];

    public function render(string $url, string $outputPath, ScreenshotSettings $settings): void
    {
        $this->renders[] = [
            'url' => $url,
            'output' => $outputPath,
            'settings' => $settings,
        ];

        $files = new Filesystem();
        $files->ensureDirectoryExists(dirname($outputPath));
        $files->put($outputPath, 'png');
    }
}
