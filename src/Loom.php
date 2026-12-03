<?php

declare(strict_types=1);

namespace Dashworthy\Loom;

use Dashworthy\Loom\Contracts\Check;
use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\FieldError;
use Dashworthy\Loom\Data\MappedRow;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\SourceProblem;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Support\SourceCheck;
use InvalidArgumentException;

final readonly class Loom
{
    public function __construct(private Pattern $pattern) {}

    /**
     * The first failing step stops that field; the other fields still run.
     */
    public function map(Row $row): MappedRow
    {
        $values = [];
        $errors = [];

        foreach ($this->pattern->fields as $field) {
            $result = $this->evaluate($field, $row);

            if ($result instanceof FieldError) {
                $values[$field->targetKey] = $result->failedInput;
                $errors[$field->targetKey] = $result;
            } else {
                $values[$field->targetKey] = $result->cell;
            }
        }

        return new MappedRow($values, $errors);
    }

    /**
     * Run before work is queued. Reports every source the pattern uses that isn't available and has no fallback, for
     * optional fields too; every required key with no field; and every required key that can produce no value.
     *
     * @param list<string> $availableSourceKeys file headers or grid column keys
     * @param list<string> $requiredKeys        target keys that must get a value
     *
     * @return list<SourceProblem>
     */
    public function checkSources(array $availableSourceKeys, array $requiredKeys): array
    {
        return new SourceCheck($this->pattern, $availableSourceKeys)->problems($requiredKeys);
    }

    private function evaluate(ColumnPattern $field, Row $row): Value|FieldError
    {
        $pieces = [];

        foreach ($field->pieces as $piece) {
            $value = $piece instanceof TextPiece
                ? new Value($piece->text)
                : $this->clean($field->targetKey, $piece->steps, new Value($row->get($piece->sourceKey)), $row);

            if ($value instanceof FieldError) {
                return $value;
            }

            $pieces[] = $value;
        }

        return $this->clean($field->targetKey, $field->steps, $this->join($field, $pieces), $row);
    }

    /**
     * @param list<Step> $steps
     */
    private function clean(string $targetKey, array $steps, Value $value, Row $row): Value|FieldError
    {
        foreach ($steps as $step) {
            try {
                $value = match (true) {
                    $step instanceof Transform  => $step->transform($value, $row),
                    $step instanceof Conversion => $step->convert($value, $row),
                    $step instanceof Check      => $this->checked($step, $value, $row),
                    default                     => throw new InvalidArgumentException(sprintf('%s is not a Transform, Conversion or Check', $step::class)),
                };
            } catch (StepFailed $failure) {
                return new FieldError($targetKey, $step::type(), $failure->messageKey, $failure->parameters, $failure->input);
            }
        }

        return $value;
    }

    /**
     * A check never changes the value: it passes it, or throws.
     */
    private function checked(Check $check, Value $value, Row $row): Value
    {
        $check->check($value, $row);

        return $value;
    }

    /**
     * @param list<Value> $pieces
     */
    private function join(ColumnPattern $field, array $pieces): Value
    {
        if (count($field->pieces) === 1 && $field->pieces[0] instanceof SourcePiece) {
            return $pieces[0];
        }

        $texts = [];

        foreach ($pieces as $index => $piece) {
            if ($field->dropTextNextToBlank && $field->pieces[$index] instanceof TextPiece && $this->touchesBlankSource($field, $pieces, $index)) {
                continue;
            }

            $texts[] = $piece->asText();
        }

        $joined = implode('', $texts);

        return new Value($joined === '' ? null : $joined);
    }

    /**
     * @param list<Value> $pieces
     */
    private function touchesBlankSource(ColumnPattern $field, array $pieces, int $index): bool
    {
        return array_any([$index - 1, $index + 1], fn(int $neighbour): bool => ($field->pieces[$neighbour] ?? null) instanceof SourcePiece && $pieces[$neighbour]->isBlank());
    }
}
