<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use Odinns\LaravelWaybackFlipbook\Contracts\VideoEncoder;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

final readonly class FfmpegVideoEncoder implements VideoEncoder
{
    public function __construct(
        private Filesystem $files,
        private ExecutableFinder $executables = new ExecutableFinder(),
    ) {}

    /**
     * @param  list<string>  $frames
     */
    public function encode(array $frames, string $outputPath, int $fps, bool $force): void
    {
        if ($frames === []) {
            throw new InvalidArgumentException('At least one frame is required to export an MP4 file.');
        }

        $ffmpeg = $this->executables->find('ffmpeg');

        if ($ffmpeg === null) {
            throw new RuntimeException('ffmpeg is not installed or is not available on PATH. Install ffmpeg to export MP4 files.');
        }

        $this->files->ensureDirectoryExists(dirname($outputPath));

        $concatPath = $this->temporaryConcatPath($outputPath);

        try {
            $this->files->put($concatPath, $this->concatInput($frames, $fps));

            $process = new Process([
                $ffmpeg,
                $force ? '-y' : '-n',
                '-f',
                'concat',
                '-safe',
                '0',
                '-i',
                $concatPath,
                '-vsync',
                'vfr',
                '-pix_fmt',
                'yuv420p',
                '-c:v',
                'libx264',
                $outputPath,
            ]);

            $process->setTimeout(null);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException(trim($process->getErrorOutput()) ?: 'ffmpeg failed to export the MP4 file.');
            }
        } finally {
            $this->files->delete($concatPath);
        }
    }

    private function temporaryConcatPath(string $outputPath): string
    {
        $directory = dirname($outputPath);

        return $directory.'/'.basename($outputPath).'.'.bin2hex(random_bytes(8)).'.concat.txt';
    }

    /**
     * @param  list<string>  $frames
     */
    private function concatInput(array $frames, int $fps): string
    {
        if ($fps < 1) {
            throw new InvalidArgumentException('FPS must be a positive integer.');
        }

        $duration = number_format(1 / $fps, 6, '.', '');
        $lines = [];

        foreach ($frames as $frame) {
            $lines[] = "file '".$this->escapeConcatPath($frame)."'";
            $lines[] = 'duration '.$duration;
        }

        $lines[] = "file '".$this->escapeConcatPath($frames[array_key_last($frames)])."'";

        return implode(PHP_EOL, $lines).PHP_EOL;
    }

    private function escapeConcatPath(string $path): string
    {
        return str_replace("'", "'\\''", $path);
    }
}
