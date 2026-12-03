<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Validation;

use Dashworthy\ColumnMapping\Fields\FieldDefinition;
use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Steps\IfBlankSourceStep;
use Dashworthy\ColumnMapping\Steps\IfBlankTextStep;
use Dashworthy\ColumnMapping\Steps\MapStep;
use Dashworthy\ColumnMapping\Steps\Step;
use Dashworthy\ColumnMapping\Steps\StepType;

/**
 * @internal one validation run
 */
final class RecipeValidation
{
    /**
     * @var list<RecipeViolation>
     */
    private array $violations = [];

    /**
     * @var array<string, FieldDefinition>
     */
    private readonly array $targets;

    /**
     * @param list<FieldDefinition> $targets
     * @param ?list<StepType>       $allowedStepTypes
     */
    public function __construct(
        private readonly Limits $limits,
        array $targets,
        private readonly bool $requireAllRequired,
        private readonly ?array $allowedStepTypes,
    ) {
        $byKey = [];

        foreach ($targets as $target) {
            $byKey[$target->key] = $target;
        }

        $this->targets = $byKey;
    }

    /**
     * @return list<RecipeViolation>
     */
    public function of(Recipe $recipe): array
    {
        if (count($recipe->fields) > $this->limits->maxFields) {
            $this->add('fields', RecipeViolationCode::TooMany, sprintf('A mapping can have at most %d fields', $this->limits->maxFields));
        }

        $seen = [];

        foreach ($recipe->fields as $index => $field) {
            $this->field("fields.{$index}", $field, isset($seen[$field->targetKey]));
            $seen[$field->targetKey] = true;
        }

        if ($this->requireAllRequired) {
            foreach ($this->targets as $target) {
                if ($target->required && !isset($seen[$target->key])) {
                    $this->add('fields', RecipeViolationCode::MissingRequired, sprintf('"%s" is required', $target->label));
                }
            }
        }

        return $this->violations;
    }

    private function field(string $path, FieldRecipe $field, bool $duplicate): void
    {
        if (!isset($this->targets[$field->targetKey])) {
            $this->add("{$path}.target_key", RecipeViolationCode::UnknownTarget, sprintf('"%s" isn\'t a field you can map to', $field->targetKey));
        } elseif ($duplicate) {
            $this->add("{$path}.target_key", RecipeViolationCode::DuplicateTarget, sprintf('"%s" is mapped more than once', $field->targetKey));
        }

        if ($field->label !== null) {
            $this->text("{$path}.label", $field->label, allowEmpty: true);
        }

        if ($field->pieces === []) {
            $this->add("{$path}.pieces", RecipeViolationCode::NoPieces, 'A field needs at least one column or text');
        } elseif (count($field->pieces) > $this->limits->maxPieces) {
            $this->add("{$path}.pieces", RecipeViolationCode::TooMany, sprintf('A field can join at most %d pieces', $this->limits->maxPieces));
        }

        foreach ($field->pieces as $index => $piece) {
            if ($piece instanceof SourcePiece) {
                $this->text("{$path}.pieces.{$index}.source_key", $piece->sourceKey);
                $this->steps("{$path}.pieces.{$index}.steps", $piece->steps, $this->limits->maxPieceSteps);
            } else {
                $this->text("{$path}.pieces.{$index}.text", $piece->text);
            }
        }

        $this->steps("{$path}.steps", $field->steps, $this->limits->maxFieldSteps);
    }

    /**
     * @param list<Step> $steps
     */
    private function steps(string $path, array $steps, int $max): void
    {
        if (count($steps) > $max) {
            $this->add($path, RecipeViolationCode::TooMany, sprintf('At most %d clean-up steps here', $max));
        }

        foreach ($steps as $index => $step) {
            $this->step("{$path}.{$index}", $step);
        }
    }

    private function step(string $path, Step $step): void
    {
        if ($this->allowedStepTypes !== null && !in_array($step->type(), $this->allowedStepTypes, true)) {
            $this->add($path, RecipeViolationCode::InvalidStep, sprintf('The %s step can\'t be used here', $step->type()->value));

            return;
        }

        match (true) {
            $step instanceof IfBlankSourceStep => $this->text("{$path}.source_key", $step->sourceKey),
            $step instanceof IfBlankTextStep   => $this->text("{$path}.text", $step->text),
            $step instanceof MapStep           => $this->map($path, $step),
            default                            => null,
        };
    }

    private function map(string $path, MapStep $step): void
    {
        if (count($step->pairs) > $this->limits->maxMapPairs) {
            $this->add("{$path}.pairs", RecipeViolationCode::TooMany, sprintf('A map can have at most %d pairs', $this->limits->maxMapPairs));
        }

        if ($this->requireAllRequired && $step->pairs === []) {
            $this->add($path, RecipeViolationCode::InvalidStep, 'A map needs at least one pair');
        }

        $from = [];

        foreach ($step->pairs as $index => $pair) {
            $this->text("{$path}.pairs.{$index}.from", $pair->from);
            $this->text("{$path}.pairs.{$index}.to", $pair->to);
            $from[] = MapStep::normalise($pair->from);
        }

        if (count($from) !== count(array_unique($from))) {
            $this->add($path, RecipeViolationCode::InvalidStep, 'A map lists the same value more than once');
        }
    }

    private function text(string $path, string $text, bool $allowEmpty = false): void
    {
        if (!$allowEmpty && $text === '') {
            $this->add($path, RecipeViolationCode::InvalidText, 'This can\'t be empty');
        } elseif (mb_strlen($text) > $this->limits->maxTextLength) {
            $this->add($path, RecipeViolationCode::InvalidText, sprintf('At most %d characters', $this->limits->maxTextLength));
        }
    }

    private function add(string $path, RecipeViolationCode $code, string $message): void
    {
        $this->violations[] = new RecipeViolation($path, $code, $message);
    }
}
