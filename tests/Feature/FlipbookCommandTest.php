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

    expect(Artisan::output())->toContain('page_url')->toContain('frames');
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

    expect($exitCode)->toBe(0)
        ->and($renderer->renders)->toHaveCount(1)
        ->and(file_exists($output.'/manifest.json'))->toBeTrue()
        ->and(file_get_contents($output.'/manifest.json'))->toContain('"page_url": "https://example.com/page"');
});

it('refuses unbounded all-frame runs without force', function (): void {
    $exitCode = Artisan::call('wayback:flipbook', [
        'url' => 'https://example.com/page',
        '--sample' => 'all',
    ]);

    expect($exitCode)->toBe(1)
        ->and(Artisan::output())->toContain('Refusing an unbounded all-frame flipbook');
});
