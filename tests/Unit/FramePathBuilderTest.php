<?php

declare(strict_types=1);

use Odinns\LaravelWaybackFlipbook\FramePathBuilder;
use Odinns\LaravelWaybackMachine\CdxCapture;

it('builds stable frame paths with padded indexes and timestamps', function (): void {
    $path = (new FramePathBuilder())->framePath(
        '/tmp/out',
        12,
        new CdxCapture('20200101000000', 'https://example.com/page', 200, 'text/html', 'A', 10),
    );

    expect($path)->toBe('/tmp/out/frames/0012-20200101000000.png');
});

it('builds safe page names from urls', function (): void {
    expect((new FramePathBuilder())->safePageName('https://example.com/some/page?x=1'))
        ->toBe('https-example.com-some-page');
});
