<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Check;
use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Support\Settings;
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

/**
 * What a loom follows: its columns, in output order. It turns into stored JSON with toArray() and back with
 * fromArray(), looking steps up by type among the classes in config('loom.steps').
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
     * The step types config('loom.steps') allows.
     *
     *
     * @throws InvalidArgumentException when an entry isn't a Step, or two claim the same type
     *
     * @return list<string>
     */
    public static function stepTypes(): array
    {
        return array_keys(self::steps());
    }

    /**
     * @throws InvalidArgumentException when no step in config has this type
     *
     * @return class-string<Step>
     */
    public static function stepClass(string $type): string
    {
        return self::steps()[$type] ?? throw new InvalidArgumentException(sprintf('Unknown step type "%s"', $type));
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
            'steps'                   => array_map($this->stepJson(...), $column->steps),
            'drop_text_next_to_blank' => $column->dropTextNextToBlank,
        ], $this->fields)];
    }

    /**
     * @return array<string, class-string<Step>>
     */
    private static function steps(): array
    {
        $listed = Config::get('loom.steps', []);
        $steps  = [];

        foreach (is_array($listed) ? $listed : [] as $class) {
            if (!is_string($class) || !is_a($class, Step::class, true)) {
                throw new InvalidArgumentException(sprintf("%s in config('loom.steps') is not a %s", is_string($class) ? $class : get_debug_type($class), Step::class));
            }

            if (!is_a($class, Transform::class, true) && !is_a($class, Conversion::class, true) && !is_a($class, Check::class, true)) {
                throw new InvalidArgumentException(sprintf("%s in config('loom.steps') is not a %s, Conversion or Check", $class, Transform::class));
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
            steps: array_map(self::step(...), Settings::list($json, 'steps', [])),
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
                steps: array_map(self::step(...), Settings::list($json, 'steps', [])),
            ),
            'text'  => new TextPiece(text: Settings::string($json, 'text')),
            default => throw new InvalidArgumentException(sprintf('Unknown piece type "%s"', self::describe($json['type'] ?? null))),
        };
    }

    private static function step(mixed $json): Step
    {
        $json = Settings::object($json);
        $type = $json['type'] ?? null;

        if (!is_string($type)) {
            throw new InvalidArgumentException(sprintf('Unknown step type "%s"', self::describe($type)));
        }

        unset($json['type']);

        return self::stepClass($type)::fromSettings($json);
    }

    /**
     * @return array<string, mixed>
     */
    private function pieceJson(SourcePiece|TextPiece $piece): array
    {
        return $piece instanceof SourcePiece
            ? ['type' => 'source', 'source_key' => $piece->sourceKey, 'steps' => array_map($this->stepJson(...), $piece->steps)]
            : ['type' => 'text', 'text' => $piece->text];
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
