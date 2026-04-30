<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Odinns\LaravelWaybackFlipbook\Contracts\VideoEncoder;
use Odinns\LaravelWaybackFlipbook\Tests\Fakes\FakeVideoEncoder;

it('exports frames in manifest order instead of filesystem order', function (): void {
    $encoder = fakeVideoEncoder();
    $root = flipbookExportFixture([
        'frames/0002-later.png',
        'frames/0001-earlier.png',
    ]);

    $exitCode = Artisan::call('wayback:flipbook:export', [
        'manifest' => $root.'/manifest.json',
    ]);

    expect($exitCode)->toBe(0)
        ->and($encoder->exports[0]['frames'])->toBe([
            $root.'/frames/0002-later.png',
            $root.'/frames/0001-earlier.png',
        ]);
});

it('resolves relative screenshot paths from the manifest directory', function (): void {
    $encoder = fakeVideoEncoder();
    $root = flipbookExportFixture(['frames/0001.png']);

    Artisan::call('wayback:flipbook:export', [
        'manifest' => $root.'/manifest.json',
    ]);

    expect($encoder->exports[0]['frames'])->toBe([$root.'/frames/0001.png']);
});

it('accepts absolute screenshot paths unchanged', function (): void {
    $encoder = fakeVideoEncoder();
    $root = exportTempDirectory();
    $frame = $root.'/outside-frame.png';
    touch($frame);
    writeManifest($root.'/manifest.json', [$frame]);

    Artisan::call('wayback:flipbook:export', [
        'manifest' => $root.'/manifest.json',
    ]);

    expect($encoder->exports[0]['frames'])->toBe([$frame]);
});

it('defaults output to flipbook mp4 beside the manifest', function (): void {
    $encoder = fakeVideoEncoder();
    $root = flipbookExportFixture(['frames/0001.png']);

    Artisan::call('wayback:flipbook:export', [
        'manifest' => $root.'/manifest.json',
    ]);

    $consoleOutput = Artisan::output();

    expect($encoder->exports[0]['outputPath'])->toBe($root.'/flipbook.mp4')
        ->and($consoleOutput)->toContain('Reading manifest')
        ->and($consoleOutput)->toContain('Encoding 1 frame at 2 fps');
});

it('passes custom output through', function (): void {
    $encoder = fakeVideoEncoder();
    $root = flipbookExportFixture(['frames/0001.png']);
    $output = $root.'/custom/movie.mp4';

    Artisan::call('wayback:flipbook:export', [
        'manifest' => $root.'/manifest.json',
        '--output' => $output,
    ]);

    expect($encoder->exports[0]['outputPath'])->toBe($output);
});

it('passes fps through to the exporter', function (): void {
    $encoder = fakeVideoEncoder();
    $root = flipbookExportFixture(['frames/0001.png']);

    Artisan::call('wayback:flipbook:export', [
        'manifest' => $root.'/manifest.json',
        '--fps' => '12',
    ]);

    expect($encoder->exports[0]['fps'])->toBe(12);
});

it('fails when output exists without force', function (): void {
    $encoder = fakeVideoEncoder();
    $root = flipbookExportFixture(['frames/0001.png']);
    touch($root.'/flipbook.mp4');

    $exitCode = Artisan::call('wayback:flipbook:export', [
        'manifest' => $root.'/manifest.json',
    ]);

    expect($exitCode)->toBe(1)
        ->and($encoder->exports)->toBe([])
        ->and(Artisan::output())->toContain('Use --force to overwrite it');
});

it('allows existing output with force', function (): void {
    $encoder = fakeVideoEncoder();
    $root = flipbookExportFixture(['frames/0001.png']);
    touch($root.'/flipbook.mp4');

    $exitCode = Artisan::call('wayback:flipbook:export', [
        'manifest' => $root.'/manifest.json',
        '--force' => true,
    ]);

    expect($exitCode)->toBe(0)
        ->and($encoder->exports[0]['force'])->toBeTrue();
});

it('fails with the first missing frame in manifest order', function (): void {
    $encoder = fakeVideoEncoder();
    $root = exportTempDirectory();
    mkdir($root.'/frames', 0777, true);
    touch($root.'/frames/present.png');
    writeManifest($root.'/manifest.json', [
        'frames/missing-first.png',
        'frames/present.png',
        'frames/missing-second.png',
    ]);

    $exitCode = Artisan::call('wayback:flipbook:export', [
        'manifest' => $root.'/manifest.json',
    ]);

    expect($exitCode)->toBe(1)
        ->and($encoder->exports)->toBe([])
        ->and(Artisan::output())->toContain($root.'/frames/missing-first.png')
        ->and(Artisan::output())->not->toContain($root.'/frames/missing-second.png');
});

it('fails clearly for invalid fps values', function (string $fps): void {
    fakeVideoEncoder();
    $root = flipbookExportFixture(['frames/0001.png']);

    $exitCode = Artisan::call('wayback:flipbook:export', [
        'manifest' => $root.'/manifest.json',
        '--fps' => $fps,
    ]);

    expect($exitCode)->toBe(1)
        ->and(Artisan::output())->toContain('FPS must be a positive integer');
})->with(['0', '-1', '2.5', 'fast']);

it('keeps the exporter fps guard when called outside the command', function (): void {
    fakeVideoEncoder();
    $root = flipbookExportFixture(['frames/0001.png']);

    expect(fn () => app(\Odinns\LaravelWaybackFlipbook\FlipbookVideoExporter::class)->export(
        $root.'/manifest.json',
        $root.'/flipbook.mp4',
        0,
        false,
    ))->toThrow(InvalidArgumentException::class, 'FPS must be a positive integer.');
});

it('fails clearly when ffmpeg is missing', function (): void {
    $root = flipbookExportFixture(['frames/0001.png']);
    $previousPath = getenv('PATH');
    putenv('PATH=');

    try {
        $exitCode = Artisan::call('wayback:flipbook:export', [
            'manifest' => $root.'/manifest.json',
        ]);
    } finally {
        putenv('PATH='.($previousPath === false ? '' : $previousPath));
    }

    expect($exitCode)->toBe(1)
        ->and(Artisan::output())->toContain('ffmpeg is not installed');
});

function fakeVideoEncoder(): FakeVideoEncoder
{
    $encoder = new FakeVideoEncoder();
    app()->instance(VideoEncoder::class, $encoder);

    return $encoder;
}

/**
 * @param  list<string>  $frames
 */
function flipbookExportFixture(array $frames): string
{
    $root = exportTempDirectory();

    foreach ($frames as $frame) {
        $path = $root.'/'.$frame;
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        touch($path);
    }

    writeManifest($root.'/manifest.json', $frames);

    return $root;
}

function exportTempDirectory(): string
{
    $root = sys_get_temp_dir().'/flipbook-export-'.bin2hex(random_bytes(4));
    mkdir($root, 0777, true);

    return $root;
}

/**
 * @param  list<string>  $frames
 */
function writeManifest(string $path, array $frames): void
{
    file_put_contents($path, json_encode([
        'frames' => array_map(
            fn (string $frame): array => ['screenshot_path' => $frame],
            $frames,
        ),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}
