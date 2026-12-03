<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Validation;

use Dashworthy\Loom\Pattern\PatternJsonAdapter;
use Dashworthy\Loom\Rules\NonEmptyText;
use Dashworthy\Loom\Support\Limits;
use Illuminate\Validation\Rule;

/**
 * Laravel validation rules for a stored pattern's JSON: its shape, the limits in config/loom.php, and each step's
 * settings as that step's own rules() describe them. Which target keys exist, and whether every required one is
 * mapped, is the consumer's to add.
 */
final readonly class PatternRules
{
    public function __construct(private PatternJsonAdapter $adapter) {}

    /**
     * @param array<array-key, mixed> $data the input being validated, so each step is checked by its own type's rules
     *
     * @return array<string, mixed>
     */
    public function rules(array $data): array
    {
        $text  = Limits::get('max_text_length');
        $types = ['required', 'string', Rule::in($this->adapter->stepTypes())];

        $rules = [
            'fields'                           => ['present', 'array', 'max:' . Limits::get('max_fields')],
            'fields.*'                         => ['array'],
            'fields.*.target_key'              => ['required', 'string', 'distinct'],
            'fields.*.label'                   => ['nullable', 'string', "max:{$text}"],
            'fields.*.drop_text_next_to_blank' => ['boolean'],
            'fields.*.pieces'                  => ['required', 'array', 'max:' . Limits::get('max_pieces')],
            'fields.*.pieces.*.type'           => ['required', Rule::in(['source', 'text'])],
            'fields.*.pieces.*.source_key'     => ['exclude_unless:fields.*.pieces.*.type,source', 'required', 'string', "max:{$text}"],
            'fields.*.pieces.*.text'           => ['exclude_unless:fields.*.pieces.*.type,text', new NonEmptyText($text)],
            'fields.*.pieces.*.steps'          => ['exclude_unless:fields.*.pieces.*.type,source', 'array', 'max:' . Limits::get('max_piece_steps')],
            'fields.*.pieces.*.steps.*.type'   => $types,
            'fields.*.steps'                   => ['array', 'max:' . Limits::get('max_field_steps')],
            'fields.*.steps.*.type'            => $types,
        ];

        foreach ($this->stepsIn($data) as $path => $type) {
            foreach ($this->adapter->stepClass($type)::rules() as $setting => $settingRules) {
                $rules["{$path}.{$setting}"] = $settingRules;
            }
        }

        return $rules;
    }

    /**
     * Every registered step in the data, by its dotted path.
     *
     * @param array<array-key, mixed> $data
     *
     * @return array<string, string>
     */
    private function stepsIn(array $data): array
    {
        $found = [];

        foreach ($this->arrayAt($data, 'fields') as $f => $column) {
            $lists = ["fields.{$f}.steps" => $this->arrayAt($column, 'steps')];

            foreach ($this->arrayAt($column, 'pieces') as $p => $piece) {
                if (is_array($piece) && ($piece['type'] ?? null) === 'source') {
                    $lists["fields.{$f}.pieces.{$p}.steps"] = $this->arrayAt($piece, 'steps');
                }
            }

            foreach ($lists as $path => $steps) {
                foreach ($steps as $s => $step) {
                    $type = is_array($step) ? ($step['type'] ?? null) : null;

                    if (is_string($type) && in_array($type, $this->adapter->stepTypes(), true)) {
                        $found["{$path}.{$s}"] = $type;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function arrayAt(mixed $data, string $key): array
    {
        $value = is_array($data) ? ($data[$key] ?? null) : null;

        return is_array($value) ? $value : [];
    }
}
