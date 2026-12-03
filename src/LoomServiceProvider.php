<?php

declare(strict_types=1);

namespace Dashworthy\Loom;

use Dashworthy\Loom\Support\StepRegistry;
use Illuminate\Contracts\Config\Repository;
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

    public function packageRegistered(): void
    {
        $this->app->bind(StepRegistry::class, function(): StepRegistry {
            $steps = $this->app->make(Repository::class)->get('loom.steps', StepRegistry::BUILT_IN);

            return new StepRegistry(is_array($steps) ? array_values($steps) : StepRegistry::BUILT_IN);
        });
    }
}
