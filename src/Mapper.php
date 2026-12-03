<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping;

use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\Steps\Step;
use Dashworthy\ColumnMapping\Steps\StepFailed;
use Dashworthy\ColumnMapping\Support\SourceCheck;

final readonly class Mapper
{
    public function __construct(private Recipe $recipe, private ?StepObserver $observer = null) {}

    /**
     * The first failing step stops that field; the other fields still run.
     */
    public function map(Row $row): MappedRow
    {
        $values = [];
        $errors = [];

        foreach ($this->recipe->fields as $field) {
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
     * Run before work is queued. Reports every source the recipe uses that isn't available and has no fallback, for
     * optional fields too; every required key with no field; and every required key that can produce no value.
     *
     * @param list<string> $availableSourceKeys file headers or grid column keys
     * @param list<string> $requiredKeys        target keys that must get a value
     *
     * @return list<SourceProblem>
     */
    public function checkSources(array $availableSourceKeys, array $requiredKeys): array
    {
        return new SourceCheck($this->recipe, $availableSourceKeys)->problems($requiredKeys);
    }

    private function evaluate(FieldRecipe $field, Row $row): Value|FieldError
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
                $out = $step->apply($value, $row);
            } catch (StepFailed $failure) {
                $this->observer?->observed($targetKey, $step, $value, null, $failure);

                return new FieldError($targetKey, $step->type(), $failure->getMessage(), $failure->input);
            }

            $this->observer?->observed($targetKey, $step, $value, $out, null);
            $value = $out;
        }

        return $value;
    }

    /**
     * @param list<Value> $pieces
     */
    private function join(FieldRecipe $field, array $pieces): Value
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
    private function touchesBlankSource(FieldRecipe $field, array $pieces, int $index): bool
    {
        return array_any([$index - 1, $index + 1], fn(int $neighbour): bool => ($field->pieces[$neighbour] ?? null) instanceof SourcePiece && $pieces[$neighbour]->isBlank());
    }
}
