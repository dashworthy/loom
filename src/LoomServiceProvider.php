<?php

declare(strict_types=1);

namespace Dashworthy\Loom;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class LoomServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('loom')
            ->hasConfigFile()
            ->hasTranslations();
    }
}
