<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Support\Settings;
use Dashworthy\Loom\Support\StepRegistry;
use Dashworthy\Loom\Validation\PatternRules;
use InvalidArgumentException;

/**
 * Stored pattern JSON ↔ engine objects. Steps are looked up by type in the step registry, so a registered custom
 * step loads and saves like a built-in one. Validate the JSON with PatternRules first; this only refuses what it
 * can't build.
 */
final readonly class PatternJsonAdapter
{
    public function __construct(private StepRegistry $steps) {}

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

        return $this->steps->class($type)::fromSettings($json);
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
