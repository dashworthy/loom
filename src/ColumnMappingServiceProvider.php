<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping;

use Dashworthy\ColumnMapping\Validation\Limits;
use Illuminate\Contracts\Config\Repository;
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

    public function packageRegistered(): void
    {
        $this->app->bind(Limits::class, fn(): Limits => $this->limits($this->app->make(Repository::class)));
    }

    private function limits(Repository $config): Limits
    {
        $defaults = new Limits;
        $limit    = function(string $key, int $default) use ($config): int {
            $value = $config->get("column-mapping.limits.{$key}");

            return is_numeric($value) ? (int)$value : $default;
        };

        return new Limits(
            maxFields: $limit('max_fields', $defaults->maxFields),
            maxPieces: $limit('max_pieces', $defaults->maxPieces),
            maxPieceSteps: $limit('max_piece_steps', $defaults->maxPieceSteps),
            maxFieldSteps: $limit('max_field_steps', $defaults->maxFieldSteps),
            maxMapPairs: $limit('max_map_pairs', $defaults->maxMapPairs),
            maxTextLength: $limit('max_text_length', $defaults->maxTextLength),
        );
    }
}
