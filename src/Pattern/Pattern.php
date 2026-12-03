<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Check;
use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Enums\StepKind;
use Dashworthy\Loom\Support\Settings;
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

/**
 * What a loom follows: its columns, in output order. It turns into stored JSON with toArray() and back with
 * fromArray(), looking each step up by type among its kind's classes in config/loom.php.
 *
 * @implements Arrayable<string, list<array<string, mixed>>>
 */
final readonly class Pattern implements Arrayable
{
    /**
     * @param list<ColumnPattern> $fields in output order
     */
    public function __construct(public array $fields) {}

    /**
     * Builds a pattern from its stored JSON. Validate the JSON with PatternRules first; this only refuses what it
     * can't build.
     *
     * @param array<array-key, mixed> $json
     *
     * @throws InvalidArgumentException when a piece or step type is unknown, or a setting is missing or invalid
     */
    public static function fromArray(array $json): self
    {
        return new self(fields: array_map(self::column(...), Settings::list($json, 'fields')));
    }

    /**
     * The step types config/loom.php allows for one kind.
     *
     *
     * @throws InvalidArgumentException when an entry isn't a step of that kind, or two claim the same type
     *
     * @return list<string>
     */
    public static function stepTypes(StepKind $kind): array
    {
        return array_keys(self::steps($kind));
    }

    /**
     * @throws InvalidArgumentException when no step of that kind in config has this type
     *
     * @return class-string<Step>
     */
    public static function stepClass(StepKind $kind, string $type): string
    {
        return self::steps($kind)[$type]
            ?? throw new InvalidArgumentException(sprintf('Unknown %s type "%s"', rtrim($kind->value, 's'), $type));
    }

    /**
     * @return array{fields: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return ['fields' => array_map(fn(ColumnPattern $column): array => [
            'target_key'              => $column->targetKey,
            'label'                   => $column->label,
            'pieces'                  => array_map($this->pieceJson(...), $column->pieces),
            ...$this->stepsJson($column->transforms, $column->conversions, $column->checks),
            'drop_text_next_to_blank' => $column->dropTextNextToBlank,
        ], $this->fields)];
    }

    /**
     * @return array<string, class-string<Step>>
     */
    private static function steps(StepKind $kind): array
    {
        $listed = Config::get("loom.{$kind->value}", []);
        $steps  = [];

        foreach (is_array($listed) ? $listed : [] as $class) {
            if (!is_string($class) || !is_a($class, $kind->contract(), true)) {
                throw new InvalidArgumentException(sprintf("%s in config('loom.%s') is not a %s", is_string($class) ? $class : get_debug_type($class), $kind->value, $kind->contract()));
            }

            $type     = $class::type();
            $existing = $steps[$type] ?? $class;

            if ($existing !== $class) {
                throw new InvalidArgumentException(sprintf('Step type "%s" is claimed by both %s and %s', $type, $existing, $class));
            }

            $steps[$type] = $class;
        }

        return $steps;
    }

    private static function column(mixed $json): ColumnPattern
    {
        $json  = Settings::object($json);
        $label = $json['label'] ?? null;

        return new ColumnPattern(
            targetKey: Settings::string($json, 'target_key'),
            pieces: array_map(self::piece(...), Settings::list($json, 'pieces')),
            transforms: self::transforms($json),
            conversions: self::conversions($json),
            checks: self::checks($json),
            dropTextNextToBlank: (bool)($json['drop_text_next_to_blank'] ?? false),
            label: is_string($label) ? $label : null,
        );
    }

    private static function piece(mixed $json): SourcePiece|TextPiece
    {
        $json = Settings::object($json);

        return match ($json['type'] ?? null) {
            'source' => new SourcePiece(
                sourceKey: Settings::string($json, 'source_key'),
                transforms: self::transforms($json),
                conversions: self::conversions($json),
                checks: self::checks($json),
            ),
            'text'  => new TextPiece(text: Settings::string($json, 'text')),
            default => throw new InvalidArgumentException(sprintf('Unknown piece type "%s"', self::describe($json['type'] ?? null))),
        };
    }

    /**
     * @param array<array-key, mixed> $json
     *
     * @return list<Transform>
     */
    private static function transforms(array $json): array
    {
        return array_map(function(mixed $step): Transform {
            $built = self::step(StepKind::Transform, $step);

            return $built instanceof Transform ? $built : throw new InvalidArgumentException(sprintf('%s is not a %s', $built::class, Transform::class));
        }, Settings::list($json, StepKind::Transform->value, []));
    }

    /**
     * @param array<array-key, mixed> $json
     *
     * @return list<Conversion>
     */
    private static function conversions(array $json): array
    {
        return array_map(function(mixed $step): Conversion {
            $built = self::step(StepKind::Conversion, $step);

            return $built instanceof Conversion ? $built : throw new InvalidArgumentException(sprintf('%s is not a %s', $built::class, Conversion::class));
        }, Settings::list($json, StepKind::Conversion->value, []));
    }

    /**
     * @param array<array-key, mixed> $json
     *
     * @return list<Check>
     */
    private static function checks(array $json): array
    {
        return array_map(function(mixed $step): Check {
            $built = self::step(StepKind::Check, $step);

            return $built instanceof Check ? $built : throw new InvalidArgumentException(sprintf('%s is not a %s', $built::class, Check::class));
        }, Settings::list($json, StepKind::Check->value, []));
    }

    private static function step(StepKind $kind, mixed $json): Step
    {
        $json = Settings::object($json);
        $type = $json['type'] ?? null;

        if (!is_string($type)) {
            throw new InvalidArgumentException(sprintf('Unknown %s type "%s"', rtrim($kind->value, 's'), self::describe($type)));
        }

        unset($json['type']);

        return self::stepClass($kind, $type)::fromSettings($json);
    }

    /**
     * @return array<string, mixed>
     */
    private function pieceJson(SourcePiece|TextPiece $piece): array
    {
        return $piece instanceof SourcePiece
            ? ['type' => 'source', 'source_key' => $piece->sourceKey, ...$this->stepsJson($piece->transforms, $piece->conversions, $piece->checks)]
            : ['type' => 'text', 'text' => $piece->text];
    }

    /**
     * @param list<Transform>  $transforms
     * @param list<Conversion> $conversions
     * @param list<Check>      $checks
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function stepsJson(array $transforms, array $conversions, array $checks): array
    {
        return [
            StepKind::Transform->value  => array_map($this->stepJson(...), $transforms),
            StepKind::Conversion->value => array_map($this->stepJson(...), $conversions),
            StepKind::Check->value      => array_map($this->stepJson(...), $checks),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stepJson(Step $step): array
    {
        return ['type' => $step::type(), ...$step->settings()];
    }

    private static function describe(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : get_debug_type($value);
    }
}
