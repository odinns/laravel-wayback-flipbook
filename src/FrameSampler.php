<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use Odinns\LaravelWaybackFlipbook\Enums\FrameSample;
use Odinns\LaravelWaybackMachine\CdxCapture;

final class FrameSampler
{
    /**
     * @param  list<CdxCapture>  $captures
     * @return list<SampledCapture>
     */
    public function sample(array $captures, FrameSample $sample): array
    {
        $captures = $this->sortOldestFirst($captures);

        return match ($sample) {
            FrameSample::All => $this->all($captures),
            FrameSample::FirstPerDay => $this->firstPerPeriod($captures, 8, 'first-per-day'),
            FrameSample::FirstPerMonth => $this->firstPerPeriod($captures, 6, 'first-per-month'),
            FrameSample::FirstPerYear => $this->firstPerPeriod($captures, 4, 'first-per-year'),
            FrameSample::UniqueDigest => $this->uniqueDigest($captures),
            FrameSample::LatestPerUrl => $this->latestPerUrl($captures),
        };
    }

    /**
     * @param  list<CdxCapture>  $captures
     * @return list<CdxCapture>
     */
    private function sortOldestFirst(array $captures): array
    {
        usort($captures, fn (CdxCapture $left, CdxCapture $right): int => strcmp((string) $left->timestamp, (string) $right->timestamp));

        return $captures;
    }

    /**
     * @param  list<CdxCapture>  $captures
     * @return list<SampledCapture>
     */
    private function all(array $captures): array
    {
        return array_map(
            fn (CdxCapture $capture): SampledCapture => new SampledCapture($capture, 'all'),
            $captures,
        );
    }

    /**
     * @param  list<CdxCapture>  $captures
     * @return list<SampledCapture>
     */
    private function firstPerPeriod(array $captures, int $length, string $reason): array
    {
        $seen = [];
        $sampled = [];

        foreach ($captures as $capture) {
            $period = substr((string) $capture->timestamp, 0, $length);

            if ($period === '' || isset($seen[$period])) {
                continue;
            }

            $seen[$period] = true;
            $sampled[] = new SampledCapture($capture, $reason.':'.$period);
        }

        return $sampled;
    }

    /**
     * @param  list<CdxCapture>  $captures
     * @return list<SampledCapture>
     */
    private function uniqueDigest(array $captures): array
    {
        $seen = [];
        $sampled = [];

        foreach ($captures as $capture) {
            $digest = $capture->digest ?? 'missing:'.($capture->timestamp ?? spl_object_id($capture));

            if (isset($seen[$digest])) {
                continue;
            }

            $seen[$digest] = true;
            $sampled[] = new SampledCapture($capture, 'unique-digest:'.$digest);
        }

        return $sampled;
    }

    /**
     * @param  list<CdxCapture>  $captures
     * @return list<SampledCapture>
     */
    private function latestPerUrl(array $captures): array
    {
        $latest = [];

        foreach ($captures as $capture) {
            $url = (string) $capture->originalUrl;

            if ($url === '') {
                continue;
            }

            $latest[$url] = $capture;
        }

        return array_map(
            fn (CdxCapture $capture): SampledCapture => new SampledCapture($capture, 'latest-per-url:'.$capture->originalUrl),
            $this->sortOldestFirst(array_values($latest)),
        );
    }
}
