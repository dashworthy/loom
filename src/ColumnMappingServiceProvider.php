<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class ColumnMappingServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('column-mapping')
            ->hasConfigFile();
    }
}
