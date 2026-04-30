<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use Illuminate\Filesystem\Filesystem;
use Odinns\LaravelWaybackFlipbook\Contracts\ScreenshotRenderer;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

final readonly class PlaywrightScreenshotRenderer implements ScreenshotRenderer
{
    public function __construct(
        private Filesystem $files,
    ) {}

    public function render(string $url, string $outputPath, ScreenshotSettings $settings): void
    {
        $script = __DIR__.'/../bin/render-screenshot.mjs';

        if (! $this->files->exists($script)) {
            throw new RuntimeException('Playwright renderer script is missing.');
        }

        $this->files->ensureDirectoryExists(dirname($outputPath));

        $process = new Process([
            'node',
            $script,
            '--url', $url,
            '--output', $outputPath,
            '--viewport', $settings->viewportWidth.'x'.$settings->viewportHeight,
            '--timeout', (string) $settings->timeout,
            '--wait-until', $settings->waitUntil,
            $settings->fullPage ? '--full-page' : '--no-full-page',
        ], dirname(__DIR__));

        $process->setTimeout($settings->timeout + 10);
        $process->run();

        if (! $process->isSuccessful()) {
            $message = trim($process->getErrorOutput()) ?: trim($process->getOutput());

            if (str_contains($message, 'Cannot find package') || str_contains($message, 'playwright')) {
                throw new RuntimeException('Playwright is not installed. Run npm install and npx playwright install chromium before rendering screenshots.', 0, new ProcessFailedException($process));
            }

            throw new RuntimeException($message !== '' ? $message : 'Screenshot rendering failed.', 0, new ProcessFailedException($process));
        }
    }
}
