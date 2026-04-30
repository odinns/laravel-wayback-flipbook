<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Odinns\LaravelWaybackFlipbook\FlipbookVideoExporter;
use Throwable;

final class ExportFlipbookVideoCommand extends Command
{
    protected $signature = 'wayback:flipbook:export
        {manifest : Path to an existing flipbook manifest.json}
        {--output= : Output MP4 path}
        {--fps=2 : Frames per second}
        {--force : Allow overwriting the output file}';

    protected $description = 'Export an MP4 from an existing Wayback flipbook manifest and PNG frames.';

    public function handle(FlipbookVideoExporter $exporter): int
    {
        try {
            $manifestPath = (string) $this->argument('manifest');
            $fps = $this->fps();
            $outputPath = (string) ($this->option('output') ?: $exporter->defaultOutputPath($manifestPath));

            $exporter->export(
                $manifestPath,
                $outputPath,
                $fps,
                (bool) $this->option('force'),
                fn (string $message): null => $this->progress($message),
            );
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Wrote '.$outputPath);

        return self::SUCCESS;
    }

    private function fps(): int
    {
        $fps = $this->option('fps');

        if (! is_string($fps) || preg_match('/^[1-9][0-9]*$/', $fps) !== 1) {
            throw new InvalidArgumentException('FPS must be a positive integer.');
        }

        return (int) $fps;
    }

    private function progress(string $message): null
    {
        $this->line($message);

        return null;
    }
}
