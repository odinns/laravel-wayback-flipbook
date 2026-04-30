<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Odinns\LaravelWaybackFlipbook\Contracts\ScreenshotRenderer;
use Odinns\LaravelWaybackFlipbook\Enums\FrameDirection;
use Odinns\LaravelWaybackFlipbook\Enums\FrameSample;
use Odinns\LaravelWaybackFlipbook\FlipbookBuilder;
use Odinns\LaravelWaybackFlipbook\FlipbookRequest;
use Odinns\LaravelWaybackFlipbook\ScreenshotSettings;
use Odinns\LaravelWaybackFlipbook\Tests\Fakes\FakeScreenshotRenderer;

it('orders frames oldest first by default and records manifest details', function (): void {
    Http::fake([
        'web.archive.org/cdx/search/cdx*' => Http::response([
            ['timestamp', 'original', 'statuscode', 'mimetype', 'digest', 'length'],
            ['20210101000000', 'https://example.com/page', '200', 'text/html', 'B', '20'],
            ['20200101000000', 'https://example.com/page', '200', 'text/html', 'A', '10'],
        ]),
    ]);

    $manifest = app(FlipbookBuilder::class)->build(new FlipbookRequest(
        url: 'https://example.com/page',
        outputRoot: sys_get_temp_dir().'/flipbook-builder-oldest',
        settings: new ScreenshotSettings(timeout: 5),
        sample: FrameSample::All,
        dryRun: true,
        force: true,
    ));

    expect(array_column($manifest->toArray()['frames'], 'timestamp'))->toBe(['20200101000000', '20210101000000'])
        ->and($manifest->toArray()['direction'])->toBe('oldest-first')
        ->and($manifest->toArray()['frames'][0]['index'])->toBe(1)
        ->and($manifest->toArray()['frames'][0]['replay_url'])->toBe('https://web.archive.org/web/20200101000000id_/https://example.com/page')
        ->and($manifest->toArray()['frames'][0]['screenshot_path'])->toEndWith('/frames/0001-20200101000000.png');
});

it('orders frames newest first and indexes filenames in that order', function (): void {
    Http::fake([
        'web.archive.org/cdx/search/cdx*' => Http::response([
            ['timestamp', 'original', 'statuscode', 'mimetype', 'digest', 'length'],
            ['20200101000000', 'https://example.com/page', '200', 'text/html', 'A', '10'],
            ['20210101000000', 'https://example.com/page', '200', 'text/html', 'B', '20'],
        ]),
    ]);

    $manifest = app(FlipbookBuilder::class)->build(new FlipbookRequest(
        url: 'https://example.com/page',
        outputRoot: sys_get_temp_dir().'/flipbook-builder-newest',
        sample: FrameSample::All,
        direction: FrameDirection::NewestFirst,
        dryRun: true,
        force: true,
    ));

    expect(array_column($manifest->toArray()['frames'], 'timestamp'))->toBe(['20210101000000', '20200101000000'])
        ->and($manifest->toArray()['frames'][0]['screenshot_path'])->toEndWith('/frames/0001-20210101000000.png');
});

it('writes manifest and invokes renderer for selected frames', function (): void {
    $renderer = new FakeScreenshotRenderer();
    app()->instance(ScreenshotRenderer::class, $renderer);

    Http::fake([
        'web.archive.org/cdx/search/cdx*' => Http::response([
            ['timestamp', 'original', 'statuscode', 'mimetype', 'digest', 'length'],
            ['20200101000000', 'https://example.com/page', '200', 'text/html', 'A', '10'],
        ]),
    ]);

    $output = sys_get_temp_dir().'/flipbook-builder-write-'.bin2hex(random_bytes(4));
    $manifest = app(FlipbookBuilder::class)->build(new FlipbookRequest(
        url: 'https://example.com/page',
        outputRoot: $output,
        sample: FrameSample::All,
        force: true,
    ));

    expect($renderer->renders)->toHaveCount(1)
        ->and(file_exists($output.'/manifest.json'))->toBeTrue()
        ->and(file_exists($manifest->frames[0]->screenshotPath))->toBeTrue();
});
