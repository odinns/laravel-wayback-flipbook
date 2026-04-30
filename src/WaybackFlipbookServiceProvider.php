<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook;

use Illuminate\Support\ServiceProvider;
use Odinns\LaravelWaybackFlipbook\Commands\FlipbookWaybackCommand;
use Odinns\LaravelWaybackFlipbook\Contracts\ScreenshotRenderer;

final class WaybackFlipbookServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/wayback-flipbook.php', 'wayback-flipbook');

        $this->app->singleton(FrameSampler::class);
        $this->app->singleton(FramePathBuilder::class);
        $this->app->singleton(ScreenshotRenderer::class, PlaywrightScreenshotRenderer::class);
        $this->app->singleton(FlipbookBuilder::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/wayback-flipbook.php' => config_path('wayback-flipbook.php'),
        ], 'wayback-flipbook-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                FlipbookWaybackCommand::class,
            ]);
        }
    }
}
