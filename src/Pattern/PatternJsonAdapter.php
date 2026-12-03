<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Pattern;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\StepType;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Steps\FormatDateStep;
use Dashworthy\Loom\Steps\IfBlankSourceStep;
use Dashworthy\Loom\Steps\IfBlankTextStep;
use Dashworthy\Loom\Steps\LowerStep;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\TrimStep;
use Dashworthy\Loom\Steps\UpperStep;
use Dashworthy\Loom\Validation\PatternRules;
use InvalidArgumentException;

/**
 * Stored pattern JSON ↔ engine objects. Validate the JSON with PatternRules first; this only refuses what it can't build.
 */
final class PatternJsonAdapter
{
    /**
     * @param array<array-key, mixed> $json
     *
     * @throws InvalidArgumentException when a piece type, step type, date format or unmatched behaviour is unknown, or a required key is missing
     */
    public function toPattern(array $json): Pattern
    {
        return new Pattern(fields: array_map($this->field(...), $this->list($json, 'fields')));
    }

    /**
     * @return array{fields: list<array<string, mixed>>}
     */
    public function toJson(Pattern $pattern): array
    {
        return ['fields' => array_map(fn(ColumnPattern $field): array => [
            'target_key'              => $field->targetKey,
            'label'                   => $field->label,
            'pieces'                  => array_map($this->pieceJson(...), $field->pieces),
            'steps'                   => array_map($this->stepJson(...), $field->steps),
            'drop_text_next_to_blank' => $field->dropTextNextToBlank,
        ], $pattern->fields)];
    }

    private function field(mixed $json): ColumnPattern
    {
        $json  = $this->object($json);
        $label = $json['label'] ?? null;

        return new ColumnPattern(
            targetKey: $this->string($json, 'target_key'),
            pieces: array_map($this->piece(...), $this->list($json, 'pieces')),
            steps: array_map($this->step(...), $this->list($json, 'steps', [])),
            dropTextNextToBlank: (bool)($json['drop_text_next_to_blank'] ?? false),
            label: is_string($label) ? $label : null,
        );
    }

    private function piece(mixed $json): SourcePiece|TextPiece
    {
        $json = $this->object($json);

        return match ($json['type'] ?? null) {
            'source' => new SourcePiece(
                sourceKey: $this->string($json, 'source_key'),
                steps: array_map($this->step(...), $this->list($json, 'steps', [])),
            ),
            'text'  => new TextPiece(text: $this->string($json, 'text')),
            default => throw new InvalidArgumentException(sprintf('Unknown piece type "%s"', $this->describe($json['type'] ?? null))),
        };
    }

    private function step(mixed $json): Step
    {
        $json = $this->object($json);
        $type = is_string($json['type'] ?? null) ? StepType::tryFrom($json['type']) : null;

        return match ($type) {
            StepType::IfBlankSource => new IfBlankSourceStep(sourceKey: $this->string($json, 'source_key')),
            StepType::IfBlankText   => new IfBlankTextStep(text: $this->string($json, 'text')),
            StepType::Trim          => new TrimStep,
            StepType::Upper         => new UpperStep,
            StepType::Lower         => new LowerStep,
            StepType::ParseDate     => new ParseDateStep(format: $this->dateFormat($json)),
            StepType::FormatDate    => new FormatDateStep(format: $this->dateFormat($json)),
            StepType::Map           => new MapStep(
                pairs: $this->pairs($this->list($json, 'pairs')),
                unmatched: $this->unmatched($json),
            ),
            null => throw new InvalidArgumentException(sprintf('Unknown step type "%s"', $this->describe($json['type'] ?? null))),
        };
    }

    /**
     * @param array<array-key, mixed> $json
     */
    private function dateFormat(array $json): DateFormat
    {
        $value = $this->string($json, 'date_format');

        return DateFormat::tryFrom($value) ?? throw new InvalidArgumentException(sprintf('Unknown date format "%s"', $value));
    }

    /**
     * @param array<array-key, mixed> $json
     */
    private function unmatched(array $json): Unmatched
    {
        $value = $this->string($json, 'unmatched');

        return Unmatched::tryFrom($value) ?? throw new InvalidArgumentException(sprintf('Unknown unmatched behaviour "%s"', $value));
    }

    /**
     * @param list<mixed> $json [{from, to}, …]; the first pair wins for a repeated from-value
     *
     * @return array<array-key, string>
     */
    private function pairs(array $json): array
    {
        $pairs = [];

        foreach ($json as $pair) {
            $pair                                  = $this->object($pair);
            $pairs[$this->string($pair, 'from')] ??= $this->string($pair, 'to');
        }

        return $pairs;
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
        return ['type' => $step->type()->value] + match (true) {
            $step instanceof IfBlankSourceStep => ['source_key' => $step->sourceKey],
            $step instanceof IfBlankTextStep   => ['text' => $step->text],
            $step instanceof ParseDateStep,
            $step instanceof FormatDateStep    => ['date_format' => $step->format->value],
            $step instanceof MapStep           => [
                'unmatched' => $step->unmatched->value,
                'pairs'     => collect($step->pairs)->map(fn(string $to, int|string $from): array => ['from' => (string)$from, 'to' => $to])->values()->all(),
            ],
            default => [],
        };
    }

    /**
     * @return array<array-key, mixed>
     */
    private function object(mixed $json): array
    {
        if (!is_array($json)) {
            throw new InvalidArgumentException(sprintf('Expected an object, got %s', get_debug_type($json)));
        }

        return $json;
    }

    /**
     * @param array<array-key, mixed> $json
     * @param ?list<mixed>            $default
     *
     * @return list<mixed>
     */
    private function list(array $json, string $key, ?array $default = null): array
    {
        $value = $json[$key] ?? $default;

        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be a list', $key));
        }

        return array_values($value);
    }

    /**
     * @param array<array-key, mixed> $json
     */
    private function string(array $json, string $key): string
    {
        $value = $json[$key] ?? null;

        if (!is_string($value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be text', $key));
        }

        return $value;
    }

    private function describe(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : get_debug_type($value);
    }
}
