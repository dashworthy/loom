<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

final class Limits
{
    public const array DEFAULTS = [
        'max_fields'      => 200,
        'max_pieces'      => 10,
        'max_piece_steps' => 4,
        'max_field_steps' => 6,
        'max_map_pairs'   => 200,
        'max_text_length' => 255,
    ];

    public static function get(string $key): int
    {
        $default = self::DEFAULTS[$key] ?? throw new InvalidArgumentException(sprintf('Unknown limit "%s"', $key));
        $value   = Config::get("loom.limits.{$key}");

        return is_numeric($value) ? (int)$value : $default;
    }
}
