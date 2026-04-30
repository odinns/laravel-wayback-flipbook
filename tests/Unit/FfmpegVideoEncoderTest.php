<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Odinns\LaravelWaybackFlipbook\FfmpegVideoEncoder;

it('passes no-overwrite and overwrite flags to ffmpeg', function (bool $force, string $expectedFlag): void {
    $root = ffmpegFixtureDirectory();
    $log = $root.'/ffmpeg-args.log';
    fakeFfmpeg($root, $log, 0);
    $frame = $root.'/frame.png';
    touch($frame);

    withPath($root, function () use ($force, $frame, $root): void {
        (new FfmpegVideoEncoder(new Filesystem()))->encode([$frame], $root.'/movie.mp4', 2, $force);
    });

    expect(file_get_contents($log))->toContain($expectedFlag);
})->with([
    'without force' => [false, '-n'],
    'with force' => [true, '-y'],
]);

it('removes the temporary concat file after ffmpeg fails', function (): void {
    $root = ffmpegFixtureDirectory();
    fakeFfmpeg($root, $root.'/ffmpeg-args.log', 1);
    $frame = $root.'/frame.png';
    touch($frame);

    expect(fn () => withPath($root, function () use ($frame, $root): void {
        (new FfmpegVideoEncoder(new Filesystem()))->encode([$frame], $root.'/movie.mp4', 2, false);
    }))->toThrow(RuntimeException::class);

    expect(glob($root.'/*.concat.txt'))->toBe([]);
});

it('fails clearly when no frames are provided', function (): void {
    $root = ffmpegFixtureDirectory();
    fakeFfmpeg($root, $root.'/ffmpeg-args.log', 0);

    expect(fn () => withPath($root, function () use ($root): void {
        (new FfmpegVideoEncoder(new Filesystem()))->encode([], $root.'/movie.mp4', 2, false);
    }))->toThrow(InvalidArgumentException::class, 'At least one frame is required');
});

it('writes frame durations and repeats the final frame in the concat input', function (): void {
    $root = ffmpegFixtureDirectory();
    $concatCopy = $root.'/concat-copy.txt';
    fakeFfmpeg($root, $root.'/ffmpeg-args.log', 0, $concatCopy);
    $first = $root.'/first.png';
    $second = $root.'/second.png';
    touch($first);
    touch($second);

    withPath($root, function () use ($first, $second, $root): void {
        (new FfmpegVideoEncoder(new Filesystem()))->encode([$first, $second], $root.'/movie.mp4', 2, false);
    });

    expect(file_get_contents($concatCopy))->toContain('duration 0.500000')
        ->and(substr_count((string) file_get_contents($concatCopy), "file '".$second."'"))->toBe(2);
});

it('writes a valid concat input for a single frame', function (): void {
    $root = ffmpegFixtureDirectory();
    $concatCopy = $root.'/concat-copy.txt';
    fakeFfmpeg($root, $root.'/ffmpeg-args.log', 0, $concatCopy);
    $frame = $root.'/only.png';
    touch($frame);

    withPath($root, function () use ($frame, $root): void {
        (new FfmpegVideoEncoder(new Filesystem()))->encode([$frame], $root.'/movie.mp4', 4, false);
    });

    $concat = (string) file_get_contents($concatCopy);

    expect($concat)->toBe("file '".$frame."'".PHP_EOL.'duration 0.250000'.PHP_EOL."file '".$frame."'".PHP_EOL);
});

function ffmpegFixtureDirectory(): string
{
    $root = sys_get_temp_dir().'/ffmpeg-encoder-'.bin2hex(random_bytes(4));
    mkdir($root, 0777, true);

    return $root;
}

function fakeFfmpeg(string $directory, string $log, int $exitCode, ?string $concatCopy = null): void
{
    $script = <<<'SH'
#!/bin/sh
printf '%s\n' "$@" > '__LOG__'
if [ -n '__CONCAT_COPY__' ]; then
    previous=''
    for arg in "$@"; do
        if [ "$previous" = '-i' ]; then
            cp "$arg" '__CONCAT_COPY__'
            break
        fi
        previous="$arg"
    done
fi
exit __EXIT_CODE__
SH;

    $script = str_replace(
        ['__LOG__', '__CONCAT_COPY__', '__EXIT_CODE__'],
        [$log, $concatCopy ?? '', (string) $exitCode],
        $script,
    );

    file_put_contents($directory.'/ffmpeg', $script);
    chmod($directory.'/ffmpeg', 0755);
}

function withPath(string $path, Closure $callback): void
{
    $previousPath = getenv('PATH');
    putenv('PATH='.$path.PATH_SEPARATOR.($previousPath === false ? '' : $previousPath));

    try {
        $callback();
    } finally {
        putenv('PATH='.($previousPath === false ? '' : $previousPath));
    }
}
