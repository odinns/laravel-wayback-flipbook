<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Artisan;
use Odinns\LaravelWaybackFlipbook\Contracts\ScreenshotRenderer;
use Odinns\LaravelWaybackFlipbook\Tests\Fakes\FakeScreenshotRenderer;

it('prints planned frames as json during a dry run', function (): void {
    Http::fake([
        'web.archive.org/cdx/search/cdx*' => Http::response([
            ['timestamp', 'original', 'statuscode', 'mimetype', 'digest', 'length'],
            ['20200101000000', 'https://example.com/page', '200', 'text/html', 'A', '10'],
        ]),
    ]);

    Artisan::call('wayback:flipbook', [
        'url' => 'https://example.com/page',
        '--dry-run' => true,
        '--json' => true,
        '--delay-ms' => 0,
    ]);

    expect(Artisan::output())->toContain('page_url')->toContain('frames')
        ->and(Artisan::output())->not->toContain('Fetching archived captures');
});

it('queries the exact page target', function (): void {
    Http::fake([
        'web.archive.org/cdx/search/cdx*' => Http::response([
            ['timestamp', 'original', 'statuscode', 'mimetype', 'digest', 'length'],
            ['20200101000000', 'https://example.com/page', '200', 'text/html', 'A', '10'],
        ]),
    ]);

    $exitCode = Artisan::call('wayback:flipbook', [
        'url' => 'https://example.com/page',
        '--dry-run' => true,
        '--delay-ms' => 0,
    ]);

    expect($exitCode)->toBe(0);

    Http::assertSent(function ($request): bool {
        parse_str((string) parse_url((string) $request->url(), PHP_URL_QUERY), $query);

        return ($query['url'] ?? null) === 'https://example.com/page'
            && ($query['matchType'] ?? null) === 'exact';
    });
});

it('keeps limited runs to one CDX page', function (): void {
    Http::fake([
        'web.archive.org/cdx/search/cdx*' => Http::response([
            ['timestamp', 'original', 'statuscode', 'mimetype', 'digest', 'length'],
            ['20200101000000', 'https://example.com/page', '200', 'text/html', 'A', '10'],
            [],
            ['resume-key'],
        ]),
    ]);

    $exitCode = Artisan::call('wayback:flipbook', [
        'url' => 'https://example.com/page',
        '--sample' => 'all',
        '--limit' => 1,
        '--dry-run' => true,
        '--delay-ms' => 0,
    ]);

    expect($exitCode)->toBe(0);
    Http::assertSentCount(1);
});

it('reverses frame order when newest-first is requested', function (): void {
    Http::fake([
        'web.archive.org/cdx/search/cdx*' => Http::response([
            ['timestamp', 'original', 'statuscode', 'mimetype', 'digest', 'length'],
            ['20200101000000', 'https://example.com/page', '200', 'text/html', 'A', '10'],
            ['20210101000000', 'https://example.com/page', '200', 'text/html', 'B', '20'],
        ]),
    ]);

    Artisan::call('wayback:flipbook', [
        'url' => 'https://example.com/page',
        '--sample' => 'all',
        '--direction' => 'newest-first',
        '--dry-run' => true,
        '--json' => true,
        '--force' => true,
        '--delay-ms' => 0,
    ]);

    expect(Artisan::output())->toContain('newest-first')->toContain('screenshot_path');
});

it('writes manifest and invokes the renderer', function (): void {
    $renderer = new FakeScreenshotRenderer();
    app()->instance(ScreenshotRenderer::class, $renderer);

    Http::fake([
        'web.archive.org/cdx/search/cdx*' => Http::response([
            ['timestamp', 'original', 'statuscode', 'mimetype', 'digest', 'length'],
            ['20200101000000', 'https://example.com/page', '200', 'text/html', 'A', '10'],
        ]),
    ]);

    $output = sys_get_temp_dir().'/flipbook-command-'.bin2hex(random_bytes(4));

    $exitCode = Artisan::call('wayback:flipbook', [
        'url' => 'https://example.com/page',
        '--sample' => 'all',
        '--force' => true,
        '--output' => $output,
        '--delay-ms' => 0,
    ]);

    $consoleOutput = Artisan::output();

    expect($exitCode)->toBe(0)
        ->and($renderer->renders)->toHaveCount(1)
        ->and(file_exists($output.'/manifest.json'))->toBeTrue()
        ->and(file_get_contents($output.'/manifest.json'))->toContain('"page_url": "https://example.com/page"')
        ->and($consoleOutput)->toContain('Fetching archived captures')
        ->and($consoleOutput)->toContain('Rendering frame 1/1')
        ->and($consoleOutput)->toContain('Wrote manifest');
});

it('uses screenshot defaults from config', function (): void {
    $renderer = new FakeScreenshotRenderer();
    app()->instance(ScreenshotRenderer::class, $renderer);
    config()->set('wayback-flipbook.viewport', '1024x768');
    config()->set('wayback-flipbook.timeout', 12);
    config()->set('wayback-flipbook.delay_ms', 0);

    Http::fake([
        'web.archive.org/cdx/search/cdx*' => Http::response([
            ['timestamp', 'original', 'statuscode', 'mimetype', 'digest', 'length'],
            ['20200101000000', 'https://example.com/page', '200', 'text/html', 'A', '10'],
        ]),
    ]);

    $exitCode = Artisan::call('wayback:flipbook', [
        'url' => 'https://example.com/page',
        '--sample' => 'all',
        '--force' => true,
        '--output' => sys_get_temp_dir().'/flipbook-command-config-'.bin2hex(random_bytes(4)),
    ]);

    expect($exitCode)->toBe(0)
        ->and($renderer->renders[0]['settings']->viewportWidth)->toBe(1024)
        ->and($renderer->renders[0]['settings']->viewportHeight)->toBe(768)
        ->and($renderer->renders[0]['settings']->timeout)->toBe(12);
});

it('lets command options override screenshot config', function (): void {
    $renderer = new FakeScreenshotRenderer();
    app()->instance(ScreenshotRenderer::class, $renderer);
    config()->set('wayback-flipbook.viewport', '1024x768');
    config()->set('wayback-flipbook.timeout', 12);
    config()->set('wayback-flipbook.delay_ms', 0);

    Http::fake([
        'web.archive.org/cdx/search/cdx*' => Http::response([
            ['timestamp', 'original', 'statuscode', 'mimetype', 'digest', 'length'],
            ['20200101000000', 'https://example.com/page', '200', 'text/html', 'A', '10'],
        ]),
    ]);

    $exitCode = Artisan::call('wayback:flipbook', [
        'url' => 'https://example.com/page',
        '--sample' => 'all',
        '--force' => true,
        '--output' => sys_get_temp_dir().'/flipbook-command-override-'.bin2hex(random_bytes(4)),
        '--viewport' => '1440x900',
        '--timeout' => '20',
        '--delay-ms' => '0',
    ]);

    expect($exitCode)->toBe(0)
        ->and($renderer->renders[0]['settings']->viewportWidth)->toBe(1440)
        ->and($renderer->renders[0]['settings']->viewportHeight)->toBe(900)
        ->and($renderer->renders[0]['settings']->timeout)->toBe(20);
});

it('refuses unbounded all-frame runs without force', function (): void {
    $exitCode = Artisan::call('wayback:flipbook', [
        'url' => 'https://example.com/page',
        '--sample' => 'all',
    ]);

    expect($exitCode)->toBe(1)
        ->and(Artisan::output())->toContain('Refusing an unbounded all-frame flipbook');
});
