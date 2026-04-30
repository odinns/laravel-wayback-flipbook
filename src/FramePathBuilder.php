<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use Odinns\LaravelWaybackMachine\CdxCapture;

final class FramePathBuilder
{
    public function defaultOutputRoot(string $pageUrl): string
    {
        return storage_path('app/wayback-flipbook/'.$this->safePageName($pageUrl).'/'.gmdate('Ymd-His'));
    }

    public function manifestPath(string $outputRoot): string
    {
        return rtrim($outputRoot, '/').'/manifest.json';
    }

    public function framePath(string $outputRoot, int $index, CdxCapture $capture): string
    {
        $timestamp = $capture->timestamp ?? 'unknown';

        return rtrim($outputRoot, '/').'/frames/'.str_pad((string) $index, 4, '0', STR_PAD_LEFT).'-'.$timestamp.'.png';
    }

    public function safePageName(string $pageUrl): string
    {
        $scheme = parse_url($pageUrl, PHP_URL_SCHEME);
        $host = parse_url($pageUrl, PHP_URL_HOST);
        $path = parse_url($pageUrl, PHP_URL_PATH);

        $value = implode('-', array_filter([
            is_string($scheme) ? $scheme : null,
            is_string($host) ? $host : null,
            is_string($path) && $path !== '' ? trim($path, '/') : 'root',
        ]));

        return trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $value), '-') ?: 'page';
    }
}
