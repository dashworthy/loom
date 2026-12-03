<?php

namespace Dashworthy\Loom\Tests;

use Dashworthy\Loom\LoomServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            LoomServiceProvider::class,
        ];
    }
}
