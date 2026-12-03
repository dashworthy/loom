<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Casts;

use Dashworthy\Loom\Pattern\Pattern;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Stores a Pattern as its JSON in a json column, and loads it back. Custom steps in config('loom.steps') are stored
 * and loaded too.
 *
 * @implements CastsAttributes<?Pattern, mixed>
 */
final class AsPattern implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Pattern
    {
        if ($value === null) {
            return null;
        }

        $json = json_decode(is_string($value) ? $value : '', true, flags: JSON_THROW_ON_ERROR);

        return Pattern::fromArray(is_array($json) ? $json : []);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!$value instanceof Pattern) {
            throw new InvalidArgumentException(sprintf('The %s attribute must be a %s', $key, Pattern::class));
        }

        return json_encode($value->toArray(), JSON_THROW_ON_ERROR);
    }
}
