<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Odinns\LaravelWaybackFlipbook\Enums\FrameDirection;
use Odinns\LaravelWaybackFlipbook\Enums\FrameSample;
use Odinns\LaravelWaybackFlipbook\FlipbookBuilder;
use Odinns\LaravelWaybackFlipbook\FlipbookFrame;
use Odinns\LaravelWaybackFlipbook\FlipbookRequest;
use Odinns\LaravelWaybackFlipbook\FramePathBuilder;
use Odinns\LaravelWaybackFlipbook\ScreenshotSettings;
use Throwable;

final class FlipbookWaybackCommand extends Command
{
    protected $signature = 'wayback:flipbook
        {url : Exact page URL to render through archived captures}
        {--from= : Start timestamp or year}
        {--to= : End timestamp or year}
        {--status=200 : CDX status code filter}
        {--mime=text/html : CDX MIME type filter}
        {--sample=first-per-year : all, first-per-day, first-per-month, first-per-year, unique-digest, latest-per-url}
        {--direction=oldest-first : oldest-first or newest-first}
        {--limit= : Maximum CDX captures to fetch}
        {--delay-ms= : Delay between Wayback requests in milliseconds}
        {--output= : Output directory}
        {--viewport= : Screenshot viewport}
        {--full-page : Capture full-page screenshots}
        {--timeout= : CDX and screenshot timeout in seconds}
        {--dry-run : Print planned frames without screenshots}
        {--json : Print manifest JSON}
        {--force : Allow unbounded all-frame runs}';

    protected $description = 'Build a PNG flipbook for one archived page URL.';

    public function handle(FlipbookBuilder $builder, FramePathBuilder $paths): int
    {
        try {
            $request = $this->request($paths);
            $this->guardBoundedRun($request);
            $manifest = $builder->build($request);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($this->option('json')) {
            $this->line(json_encode($manifest->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');

            return self::SUCCESS;
        }

        $this->components->info(($request->dryRun ? 'Planned' : 'Wrote').' '.$manifest->pageUrl);
        $this->line('Frames: '.count($manifest->frames));
        $this->line('Direction: '.$manifest->direction->value);
        $this->line('Output: '.$request->outputRoot);

        foreach ($manifest->frames as $frame) {
            $this->line($this->frameLine($frame));
        }

        return self::SUCCESS;
    }

    private function request(FramePathBuilder $paths): FlipbookRequest
    {
        $url = (string) $this->argument('url');

        if (! str_contains($url, '://')) {
            throw new InvalidArgumentException('Flipbook URL must include http:// or https://.');
        }

        $timeout = $this->intOption('timeout', 'wayback-flipbook.timeout');
        $settings = ScreenshotSettings::fromViewport(
            $this->stringOption('viewport', 'wayback-flipbook.viewport'),
            $timeout,
            (bool) $this->option('full-page'),
        );

        return new FlipbookRequest(
            url: $url,
            outputRoot: (string) ($this->option('output') ?: $paths->defaultOutputRoot($url)),
            settings: $settings,
            sample: FrameSample::fromString((string) $this->option('sample')),
            direction: FrameDirection::fromString((string) $this->option('direction')),
            from: $this->nullableString($this->option('from')),
            to: $this->nullableString($this->option('to')),
            status: $this->nullableInt($this->option('status')),
            mime: $this->nullableString($this->option('mime')),
            limit: $this->nullableInt($this->option('limit')),
            delayMs: $this->intOption('delay-ms', 'wayback-flipbook.delay_ms'),
            dryRun: (bool) $this->option('dry-run'),
            force: (bool) $this->option('force'),
            onProgress: (bool) $this->option('json') ? null : $this->progress(...),
        );
    }

    private function progress(string $message): null
    {
        $this->line($message);

        return null;
    }

    private function guardBoundedRun(FlipbookRequest $request): void
    {
        if ($request->sample !== FrameSample::All || $request->force) {
            return;
        }

        if ($request->limit !== null || $request->from !== null || $request->to !== null) {
            return;
        }

        throw new InvalidArgumentException('Refusing an unbounded all-frame flipbook. Use --limit, --from/--to, or --force.');
    }

    private function frameLine(FlipbookFrame $frame): string
    {
        return str_pad((string) $frame->index, 4, ' ', STR_PAD_LEFT).' '.$frame->capture->timestamp.' '.$frame->screenshotPath;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }

    private function nullableInt(mixed $value): ?int
    {
        $value = is_string($value) ? trim($value) : $value;

        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function stringOption(string $option, string $configKey): string
    {
        $value = $this->option($option);
        $value = is_string($value) ? trim($value) : '';

        if ($value !== '') {
            return $value;
        }

        $configured = config($configKey);

        return is_string($configured) ? $configured : '';
    }

    private function intOption(string $option, string $configKey): int
    {
        $value = $this->option($option);
        $value = is_string($value) ? trim($value) : $value;

        if ($value !== null && $value !== '') {
            return (int) $value;
        }

        return (int) config($configKey);
    }
}
