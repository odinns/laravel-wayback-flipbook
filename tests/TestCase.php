<?php

declare(strict_types=1);

namespace Odinns\LaravelWaybackFlipbook\Tests;

use Odinns\LaravelWaybackFlipbook\WaybackFlipbookServiceProvider;
use Odinns\LaravelWaybackMachine\WaybackMachineServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            WaybackMachineServiceProvider::class,
            WaybackFlipbookServiceProvider::class,
        ];
    }
}
