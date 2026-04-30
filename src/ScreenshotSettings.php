<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use InvalidArgumentException;

final readonly class ScreenshotSettings
{
    public function __construct(
        public int $viewportWidth = 1280,
        public int $viewportHeight = 900,
        public int $timeout = 60,
        public string $waitUntil = 'networkidle',
        public bool $fullPage = false,
    ) {
        if ($this->viewportWidth < 1 || $this->viewportHeight < 1) {
            throw new InvalidArgumentException('Viewport must be WIDTHxHEIGHT using positive integers.');
        }

        if ($this->timeout < 1) {
            throw new InvalidArgumentException('Timeout must be at least 1 second.');
        }
    }

    public static function fromViewport(string $viewport, int $timeout = 60, bool $fullPage = false): self
    {
        if (! preg_match('/^(?<width>\d+)x(?<height>\d+)$/', trim($viewport), $matches)) {
            throw new InvalidArgumentException('Viewport must use WIDTHxHEIGHT, for example 1280x900.');
        }

        return new self(
            viewportWidth: (int) $matches['width'],
            viewportHeight: (int) $matches['height'],
            timeout: $timeout,
            fullPage: $fullPage,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'viewport' => $this->viewportWidth.'x'.$this->viewportHeight,
            'timeout' => $this->timeout,
            'wait_until' => $this->waitUntil,
            'full_page' => $this->fullPage,
        ];
    }
}
