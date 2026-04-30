<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use Closure;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use Odinns\LaravelWaybackFlipbook\Contracts\VideoEncoder;
use RuntimeException;

final readonly class FlipbookVideoExporter
{
    public function __construct(
        private Filesystem $files,
        private VideoEncoder $encoder,
    ) {}

    public function defaultOutputPath(string $manifestPath): string
    {
        return dirname($manifestPath).'/flipbook.mp4';
    }

    public function export(string $manifestPath, string $outputPath, int $fps, bool $force, ?Closure $onProgress = null): void
    {
        if ($fps < 1) {
            throw new InvalidArgumentException('FPS must be a positive integer.');
        }

        if (! $this->files->exists($manifestPath)) {
            throw new RuntimeException('Manifest does not exist: '.$manifestPath);
        }

        if ($this->files->exists($outputPath) && ! $force) {
            throw new RuntimeException('Output already exists: '.$outputPath.'. Use --force to overwrite it.');
        }

        $this->progress($onProgress, 'Reading manifest '.$manifestPath.'...');

        $frames = $this->orderedFramePaths($manifestPath);

        foreach ($frames as $frame) {
            if (! $this->files->exists($frame)) {
                throw new RuntimeException('Frame file does not exist: '.$frame);
            }
        }

        $this->progress($onProgress, 'Encoding '.count($frames).' frame'.(count($frames) === 1 ? '' : 's').' at '.$fps.' fps to '.$outputPath.'...');

        $this->encoder->encode($frames, $outputPath, $fps, $force);
    }

    /**
     * @return list<string>
     */
    private function orderedFramePaths(string $manifestPath): array
    {
        $manifest = json_decode((string) $this->files->get($manifestPath), true);

        if (! is_array($manifest)) {
            throw new RuntimeException('Manifest contains invalid JSON: '.$manifestPath);
        }

        $frames = $manifest['frames'] ?? null;

        if (! is_array($frames) || $frames === []) {
            throw new RuntimeException('Manifest must contain at least one frame.');
        }

        $manifestDirectory = dirname($manifestPath);
        $paths = [];

        foreach ($frames as $offset => $frame) {
            if (! is_array($frame) || ! is_string($frame['screenshot_path'] ?? null) || trim($frame['screenshot_path']) === '') {
                throw new RuntimeException('Frame '.($offset + 1).' is missing screenshot_path.');
            }

            $paths[] = $this->resolvePath($frame['screenshot_path'], $manifestDirectory);
        }

        return $paths;
    }

    private function resolvePath(string $path, string $manifestDirectory): string
    {
        if ($this->isAbsolutePath($path)) {
            return $path;
        }

        return $manifestDirectory.'/'.$path;
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1;
    }

    private function progress(?Closure $onProgress, string $message): void
    {
        if ($onProgress === null) {
            return;
        }

        $onProgress($message);
    }
}
