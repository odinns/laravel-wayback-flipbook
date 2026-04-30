<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use DateTimeInterface;
use Odinns\LaravelWaybackFlipbook\Enums\FrameDirection;

final readonly class FrameManifest
{
    /**
     * @param  list<FlipbookFrame>  $frames
     */
    public function __construct(
        public string $pageUrl,
        public DateTimeInterface $generatedAt,
        public FrameDirection $direction,
        public ScreenshotSettings $settings,
        public array $frames,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'page_url' => $this->pageUrl,
            'generated_at' => $this->generatedAt->format(DateTimeInterface::ATOM),
            'direction' => $this->direction->value,
            'screenshot' => $this->settings->toArray(),
            'frames' => array_map(
                fn (FlipbookFrame $frame): array => $frame->toArray(),
                $this->frames,
            ),
        ];
    }
}
