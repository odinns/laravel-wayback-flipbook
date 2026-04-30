<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook\Tests\Fakes;

use Odinns\LaravelWaybackFlipbook\Contracts\VideoEncoder;

final class FakeVideoEncoder implements VideoEncoder
{
    /**
     * @var list<array{frames: list<string>, outputPath: string, fps: int, force: bool}>
     */
    public array $exports = [];

    /**
     * @param  list<string>  $frames
     */
    public function encode(array $frames, string $outputPath, int $fps, bool $force): void
    {
        $this->exports[] = [
            'frames' => $frames,
            'outputPath' => $outputPath,
            'fps' => $fps,
            'force' => $force,
        ];
    }
}
