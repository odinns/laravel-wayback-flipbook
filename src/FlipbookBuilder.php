<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use DateTimeImmutable;
use Illuminate\Filesystem\Filesystem;
use Odinns\LaravelWaybackFlipbook\Contracts\ScreenshotRenderer;
use Odinns\LaravelWaybackFlipbook\Enums\FrameDirection;
use Odinns\LaravelWaybackFlipbook\Enums\FrameSample;
use Odinns\LaravelWaybackMachine\CaptureScope;
use Odinns\LaravelWaybackMachine\CdxQuery;
use Odinns\LaravelWaybackMachine\ReplayUrlBuilder;
use Odinns\LaravelWaybackMachine\WaybackClient;
use Odinns\LaravelWaybackMachine\WaybackOptions;

final readonly class FlipbookBuilder
{
    public function __construct(
        private WaybackClient $client,
        private ReplayUrlBuilder $urls,
        private FrameSampler $sampler,
        private FramePathBuilder $paths,
        private ScreenshotRenderer $renderer,
        private Filesystem $files,
    ) {}

    public function build(FlipbookRequest $request): FrameManifest
    {
        $this->progress($request, 'Fetching archived captures for '.$request->url.'...');

        $captures = $this->client->captures(
            CaptureScope::from($request->url, 'exact'),
            new CdxQuery(
                from: $request->from,
                to: $request->to,
                statuses: $request->status === null ? [] : [$request->status],
                mimeTypes: $request->mime === null ? [] : [$request->mime],
                limit: $request->limit,
                pageLimit: $request->limit === null ? null : 1,
            ),
            new WaybackOptions(
                timeout: $request->settings->timeout,
                delayMs: $request->delayMs,
                userAgent: (string) config('wayback-machine.user_agent'),
                force: $request->force,
                dryRun: $request->dryRun,
                selection: 'all',
            ),
        );

        $frames = $this->buildFrames(
            sampled: $this->sampler->sample($captures, $request->sample),
            direction: $request->direction,
            outputRoot: $request->outputRoot,
        );

        $this->progress($request, 'Selected '.count($frames).' frame'.(count($frames) === 1 ? '' : 's').' for '.$request->direction->value.' output.');

        $manifest = new FrameManifest(
            pageUrl: $request->url,
            generatedAt: new DateTimeImmutable(),
            direction: $request->direction,
            settings: $request->settings,
            frames: $frames,
        );

        if (! $request->dryRun) {
            $this->render($manifest, $request);
            $this->writeManifest($request->outputRoot, $manifest);
            $this->progress($request, 'Wrote manifest to '.$this->paths->manifestPath($request->outputRoot).'.');
        }

        return $manifest;
    }

    /**
     * @param  list<SampledCapture>  $sampled
     * @return list<FlipbookFrame>
     */
    private function buildFrames(array $sampled, FrameDirection $direction, string $outputRoot): array
    {
        if ($direction === FrameDirection::NewestFirst) {
            $sampled = array_reverse($sampled);
        }

        return array_map(
            fn (SampledCapture $sampledCapture, int $offset): FlipbookFrame => new FlipbookFrame(
                index: $offset + 1,
                capture: $sampledCapture->capture,
                replayUrl: $this->urls->raw($sampledCapture->capture),
                screenshotPath: $this->paths->framePath($outputRoot, $offset + 1, $sampledCapture->capture),
                selectionReason: $sampledCapture->reason,
            ),
            $sampled,
            array_keys($sampled),
        );
    }

    private function render(FrameManifest $manifest, FlipbookRequest $request): void
    {
        $total = count($manifest->frames);

        foreach ($manifest->frames as $frame) {
            $this->progress($request, 'Rendering frame '.$frame->index.'/'.$total.' '.$frame->capture->timestamp.'...');
            $this->renderer->render($frame->replayUrl, $frame->screenshotPath, $request->settings);
        }
    }

    private function writeManifest(string $outputRoot, FrameManifest $manifest): void
    {
        $path = $this->paths->manifestPath($outputRoot);
        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, json_encode($manifest->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
    }

    private function progress(FlipbookRequest $request, string $message): void
    {
        if ($request->onProgress === null) {
            return;
        }

        ($request->onProgress)($message);
    }
}
