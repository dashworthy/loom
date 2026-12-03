<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Support\Settings;
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Contracts\Config\Repository;
use InvalidArgumentException;

/**
 * Stored pattern JSON ↔ engine objects. Steps are looked up by type among the classes in config('loom.steps'), so a
 * custom step listed there loads and saves like a built-in one. Validate the JSON with PatternRules first; this only
 * refuses what it can't build.
 */
final readonly class PatternJsonAdapter
{
    /**
     * @var array<string, class-string<Step>>
     */
    private array $steps;

    /**
     * @throws InvalidArgumentException when a config('loom.steps') entry isn't a Step, or two claim the same type
     */
    public function __construct(Repository $config)
    {
        $listed = $config->get('loom.steps', []);
        $steps  = [];

        foreach (is_array($listed) ? $listed : [] as $class) {
            if (!is_string($class) || !is_a($class, Step::class, true)) {
                throw new InvalidArgumentException(sprintf("%s in config('loom.steps') is not a %s", is_string($class) ? $class : get_debug_type($class), Step::class));
            }

            $type     = $class::type();
            $existing = $steps[$type] ?? $class;

            if ($existing !== $class) {
                throw new InvalidArgumentException(sprintf('Step type "%s" is claimed by both %s and %s', $type, $existing, $class));
            }

            $steps[$type] = $class;
        }

        $this->steps = $steps;
    }

    /**
     * @return list<string>
     */
    public function stepTypes(): array
    {
        return array_keys($this->steps);
    }

    /**
     * @throws InvalidArgumentException when no step in config has this type
     *
     * @return class-string<Step>
     */
    public function stepClass(string $type): string
    {
        return $this->steps[$type] ?? throw new InvalidArgumentException(sprintf('Unknown step type "%s"', $type));
    }

    /**
     * @param array<array-key, mixed> $json
     *
     * @throws InvalidArgumentException when a piece or step type is unknown, or a setting is missing or invalid
     */
    public function toPattern(array $json): Pattern
    {
        return new Pattern(fields: array_map($this->column(...), Settings::list($json, 'fields')));
    }

    /**
     * @return array{fields: list<array<string, mixed>>}
     */
    public function toJson(Pattern $pattern): array
    {
        return ['fields' => array_map(fn(ColumnPattern $column): array => [
            'target_key'              => $column->targetKey,
            'label'                   => $column->label,
            'pieces'                  => array_map($this->pieceJson(...), $column->pieces),
            'steps'                   => array_map($this->stepJson(...), $column->steps),
            'drop_text_next_to_blank' => $column->dropTextNextToBlank,
        ], $pattern->fields)];
    }

    private function column(mixed $json): ColumnPattern
    {
        $json  = Settings::object($json);
        $label = $json['label'] ?? null;

        return new ColumnPattern(
            targetKey: Settings::string($json, 'target_key'),
            pieces: array_map($this->piece(...), Settings::list($json, 'pieces')),
            steps: array_map($this->step(...), Settings::list($json, 'steps', [])),
            dropTextNextToBlank: (bool)($json['drop_text_next_to_blank'] ?? false),
            label: is_string($label) ? $label : null,
        );
    }

    private function piece(mixed $json): SourcePiece|TextPiece
    {
        $json = Settings::object($json);

        return match ($json['type'] ?? null) {
            'source' => new SourcePiece(
                sourceKey: Settings::string($json, 'source_key'),
                steps: array_map($this->step(...), Settings::list($json, 'steps', [])),
            ),
            'text'  => new TextPiece(text: Settings::string($json, 'text')),
            default => throw new InvalidArgumentException(sprintf('Unknown piece type "%s"', $this->describe($json['type'] ?? null))),
        };
    }

    private function step(mixed $json): Step
    {
        $json = Settings::object($json);
        $type = $json['type'] ?? null;

        if (!is_string($type)) {
            throw new InvalidArgumentException(sprintf('Unknown step type "%s"', $this->describe($type)));
        }

        unset($json['type']);

        return $this->stepClass($type)::fromSettings($json);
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

    private function describe(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : get_debug_type($value);
    }
}
