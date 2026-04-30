<?php

declare(strict_types=1);

use Odinns\LaravelWaybackFlipbook\Enums\FrameSample;
use Odinns\LaravelWaybackFlipbook\FrameSampler;
use Odinns\LaravelWaybackMachine\CdxCapture;

function capture(string $timestamp, string $url = 'https://example.com/page', string $digest = 'D'): CdxCapture
{
    return new CdxCapture($timestamp, $url, 200, 'text/html', $digest, 10);
}

it('selects first capture in each period before direction is applied elsewhere', function (): void {
    $sampled = (new FrameSampler())->sample([
        capture('20220202000000', digest: 'B'),
        capture('20210101000000', digest: 'A'),
        capture('20211231000000', digest: 'C'),
    ], FrameSample::FirstPerYear);

    expect(array_map(fn ($sample): ?string => $sample->capture->timestamp, $sampled))
        ->toBe(['20210101000000', '20220202000000']);
});

it('selects first capture per day month and year', function (FrameSample $sample, array $expected): void {
    $sampled = (new FrameSampler())->sample([
        capture('20200101030000', digest: 'A'),
        capture('20200101010000', digest: 'B'),
        capture('20200102000000', digest: 'C'),
        capture('20200201000000', digest: 'D'),
        capture('20210101000000', digest: 'E'),
    ], $sample);

    expect(array_map(fn ($sample): ?string => $sample->capture->timestamp, $sampled))->toBe($expected);
})->with([
    'day' => [FrameSample::FirstPerDay, ['20200101010000', '20200102000000', '20200201000000', '20210101000000']],
    'month' => [FrameSample::FirstPerMonth, ['20200101010000', '20200201000000', '20210101000000']],
    'year' => [FrameSample::FirstPerYear, ['20200101010000', '20210101000000']],
]);

it('drops repeated digests', function (): void {
    $sampled = (new FrameSampler())->sample([
        capture('20200101000000', digest: 'A'),
        capture('20200201000000', digest: 'A'),
        capture('20200301000000', digest: 'B'),
    ], FrameSample::UniqueDigest);

    expect(array_map(fn ($sample): ?string => $sample->capture->timestamp, $sampled))
        ->toBe(['20200101000000', '20200301000000']);
});

it('keeps the latest capture per url', function (): void {
    $sampled = (new FrameSampler())->sample([
        capture('20200101000000', 'https://example.com/page', 'A'),
        capture('20210101000000', 'https://example.com/page', 'B'),
        capture('20200101000000', 'https://example.com/other', 'C'),
    ], FrameSample::LatestPerUrl);

    expect(array_map(fn ($sample): ?string => $sample->capture->timestamp, $sampled))
        ->toBe(['20200101000000', '20210101000000']);
});
