<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Validation;

use Closure;
use Dashworthy\ColumnMapping\Fields\FieldDefinition;
use Dashworthy\ColumnMapping\Steps\DateFormat;
use Dashworthy\ColumnMapping\Steps\MapStep;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Steps\Unmatched;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Validation\Rule;

/**
 * Laravel validation rules for a stored recipe's JSON, with limits from config/column-mapping.php.
 */
final readonly class RecipeRules
{
    private const array DEFAULT_LIMITS = [
        'max_fields'      => 200,
        'max_pieces'      => 10,
        'max_piece_steps' => 4,
        'max_field_steps' => 6,
        'max_map_pairs'   => 200,
        'max_text_length' => 255,
    ];

    public function __construct(private Repository $config) {}

    /**
     * @param list<FieldDefinition> $targets            the catalogue the recipe maps to
     * @param bool                  $requireAllRequired Active mappings: every required field mapped, no empty maps
     * @param ?list<StepType>       $allowedStepTypes   null allows every step type
     *
     * @return array<string, list<mixed>>
     */
    public function rules(array $targets, bool $requireAllRequired, ?array $allowedStepTypes = null): array
    {
        $text = $this->limit('max_text_length');

        return [
            'fields'                           => ['present', 'array', 'max:' . $this->limit('max_fields'), ...($requireAllRequired ? [$this->everyRequiredMapped($targets)] : [])],
            'fields.*'                         => ['array'],
            'fields.*.target_key'              => ['required', 'string', 'distinct', Rule::in(array_map(fn(FieldDefinition $target): string => $target->key, $targets))],
            'fields.*.label'                   => ['nullable', 'string', "max:{$text}"],
            'fields.*.drop_text_next_to_blank' => ['boolean'],
            'fields.*.pieces'                  => ['required', 'array', 'max:' . $this->limit('max_pieces')],
            'fields.*.pieces.*.type'           => ['required', Rule::in(['source', 'text'])],
            'fields.*.pieces.*.source_key'     => ['exclude_unless:fields.*.pieces.*.type,source', 'required', 'string', "max:{$text}"],
            'fields.*.pieces.*.text'           => ['exclude_unless:fields.*.pieces.*.type,text', new TextValue($text)],
            'fields.*.pieces.*.steps'          => ['exclude_unless:fields.*.pieces.*.type,source', 'array', 'max:' . $this->limit('max_piece_steps')],
            ...$this->steps('fields.*.pieces.*.steps', $requireAllRequired, $allowedStepTypes),
            'fields.*.steps'                  => ['array', 'max:' . $this->limit('max_field_steps')],
            ...$this->steps('fields.*.steps', $requireAllRequired, $allowedStepTypes),
        ];
    }

    /**
     * @param ?list<StepType> $allowedStepTypes
     *
     * @return array<string, list<mixed>>
     */
    private function steps(string $path, bool $requireAllRequired, ?array $allowedStepTypes): array
    {
        $text  = $this->limit('max_text_length');
        $types = Rule::enum(StepType::class);

        return [
            "{$path}.*.type"         => ['required', $allowedStepTypes === null ? $types : $types->only($allowedStepTypes)],
            "{$path}.*.source_key"   => ["exclude_unless:{$path}.*.type,if_blank_source", 'required', 'string', "max:{$text}"],
            "{$path}.*.text"         => ["exclude_unless:{$path}.*.type,if_blank_text", new TextValue($text)],
            "{$path}.*.date_format"  => ["exclude_unless:{$path}.*.type,parse_date,format_date", 'required', Rule::enum(DateFormat::class)],
            "{$path}.*.unmatched"    => ["exclude_unless:{$path}.*.type,map", 'required', Rule::enum(Unmatched::class)],
            "{$path}.*.pairs"        => ["exclude_unless:{$path}.*.type,map", $requireAllRequired ? 'required' : 'present', 'array', 'max:' . $this->limit('max_map_pairs'), $this->distinctFromValues()],
            "{$path}.*.pairs.*.from" => ['required', 'string', "max:{$text}"],
            "{$path}.*.pairs.*.to"   => ['required', 'string', "max:{$text}"],
        ];
    }

    /**
     * @param list<FieldDefinition> $targets
     */
    private function everyRequiredMapped(array $targets): Closure
    {
        return function(string $attribute, mixed $fields, Closure $fail) use ($targets): void {
            $mapped = collect(is_array($fields) ? $fields : [])->pluck('target_key');

            collect($targets)
                ->filter(fn(FieldDefinition $target): bool => $target->required && !$mapped->contains($target->key))
                ->each(fn(FieldDefinition $target) => $fail(sprintf('"%s" is required', $target->label)));
        };
    }

    /**
     * Compared the way the map step matches: ignoring case and surrounding whitespace, within this one map.
     */
    private function distinctFromValues(): Closure
    {
        return function(string $attribute, mixed $pairs, Closure $fail): void {
            $from = collect(is_array($pairs) ? $pairs : [])
                ->pluck('from')
                ->filter(fn(mixed $value): bool => is_string($value))
                ->map(fn(string $value): string => MapStep::normalise($value));

            if ($from->duplicates()->isNotEmpty()) {
                $fail('A map lists the same value more than once.');
            }
        };
    }

    private function limit(string $key): int
    {
        $value = $this->config->get("column-mapping.limits.{$key}");

        return is_numeric($value) ? (int)$value : self::DEFAULT_LIMITS[$key];
    }
}
