<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook\Contracts;

interface VideoEncoder
{
    /**
     * @param  list<string>  $frames
     */
    public function encode(array $frames, string $outputPath, int $fps, bool $force): void;
}
