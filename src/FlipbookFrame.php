<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use Odinns\LaravelWaybackMachine\CdxCapture;

final readonly class FlipbookFrame
{
    public function __construct(
        public int $index,
        public CdxCapture $capture,
        public string $replayUrl,
        public string $screenshotPath,
        public string $selectionReason,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'index' => $this->index,
            'timestamp' => $this->capture->timestamp,
            'original_url' => $this->capture->originalUrl,
            'replay_url' => $this->replayUrl,
            'screenshot_path' => $this->screenshotPath,
            'selection_reason' => $this->selectionReason,
            'status' => $this->capture->status,
            'mime' => $this->capture->mimeType,
            'digest' => $this->capture->digest,
            'length' => $this->capture->length,
        ];
    }
}
