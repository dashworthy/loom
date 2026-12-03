<?php

namespace Dashworthy\ColumnMapping\Tests;

use Dashworthy\ColumnMapping\ColumnMappingServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            ColumnMappingServiceProvider::class,
        ];
    }
}
