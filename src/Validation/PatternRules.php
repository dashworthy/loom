<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Validation;

use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Rules\KnownTarget;
use Dashworthy\Loom\Rules\NonEmptyText;
use Dashworthy\Loom\Rules\RequiredTargets;
use Dashworthy\Loom\Support\Limits;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Laravel validation rules for a stored pattern. The package checks the pattern's shape, its limits and each step's
 * settings; the app adds its own policy as values, and the builder turns them into rules:
 *
 *     PatternRules::for($this->input('pattern'))
 *         ->at('pattern')
 *         ->targets(['name', 'email'])
 *         ->require(['name'])
 *         ->toArray();
 */
final readonly class PatternRules
{
    /**
     * @param ?list<string> $targets
     * @param list<string>  $required
     * @param ?list<string> $steps
     */
    private function __construct(
        private mixed $pattern,
        private ?string $prefix = null,
        private ?array $targets = null,
        private array $required = [],
        private ?array $steps = null,
    ) {}

    /**
     * @param mixed $pattern the pattern being validated, so each step is checked by its own type's rules
     */
    public static function for(mixed $pattern): self
    {
        return new self($pattern);
    }

    /**
     * Where the pattern sits in the data being validated, e.g. 'pattern' for {"pattern": {"fields": [...]}}.
     */
    public function at(string $prefix): self
    {
        return new self($this->pattern, $prefix, $this->targets, $this->required, $this->steps);
    }

    /**
     * The only target keys a column may use.
     *
     * @param list<string> $keys
     */
    public function targets(array $keys): self
    {
        return new self($this->pattern, $this->prefix, $keys, $this->required, $this->steps);
    }

    /**
     * Target keys that must each have a column.
     *
     * @param list<string> $keys
     */
    public function require(array $keys): self
    {
        return new self($this->pattern, $this->prefix, $this->targets, $keys, $this->steps);
    }

    /**
     * The step types this pattern may use, from those in config('loom.steps').
     *
     * @param list<string> $types
     *
     * @throws InvalidArgumentException when a type isn't in config('loom.steps')
     */
    public function steps(array $types): self
    {
        foreach ($types as $type) {
            Pattern::stepClass($type);
        }

        return new self($this->pattern, $this->prefix, $this->targets, $this->required, $types);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $at    = $this->prefix === null ? '' : "{$this->prefix}.";
        $text  = Limits::get('max_text_length');
        $types = ['required', 'string', Rule::in($this->steps ?? Pattern::stepTypes())];

        $rules = [
            "{$at}fields"                           => ['present', 'array', 'max:' . Limits::get('max_fields'), ...$this->requiredTargets()],
            "{$at}fields.*"                         => ['array'],
            "{$at}fields.*.target_key"              => ['required', 'string', 'distinct', ...$this->knownTarget()],
            "{$at}fields.*.label"                   => ['nullable', 'string', "max:{$text}"],
            "{$at}fields.*.drop_text_next_to_blank" => ['boolean'],
            "{$at}fields.*.pieces"                  => ['required', 'array', 'max:' . Limits::get('max_pieces')],
            "{$at}fields.*.pieces.*.type"           => ['required', Rule::in(['source', 'text'])],
            "{$at}fields.*.pieces.*.source_key"     => ["exclude_unless:{$at}fields.*.pieces.*.type,source", 'required', 'string', "max:{$text}"],
            "{$at}fields.*.pieces.*.text"           => ["exclude_unless:{$at}fields.*.pieces.*.type,text", new NonEmptyText($text)],
            "{$at}fields.*.pieces.*.steps"          => ["exclude_unless:{$at}fields.*.pieces.*.type,source", 'array', 'max:' . Limits::get('max_piece_steps')],
            "{$at}fields.*.pieces.*.steps.*.type"   => $types,
            "{$at}fields.*.steps"                   => ['array', 'max:' . Limits::get('max_field_steps')],
            "{$at}fields.*.steps.*.type"            => $types,
        ];

        if ($this->prefix !== null) {
            $rules = [$this->prefix => ['required', 'array'], ...$rules];
        }

        foreach ($this->stepsInPattern() as $path => $type) {
            foreach (Pattern::stepClass($type)::rules() as $setting => $settingRules) {
                $rules["{$at}{$path}.{$setting}"] = $settingRules;
            }
        }

        return $rules;
    }

    /**
     * @return list<KnownTarget>
     */
    private function knownTarget(): array
    {
        return $this->targets === null ? [] : [new KnownTarget($this->targets)];
    }

    /**
     * @return list<RequiredTargets>
     */
    private function requiredTargets(): array
    {
        return $this->required === [] ? [] : [new RequiredTargets($this->required)];
    }

    /**
     * Every step in the pattern whose type may be used here, by its dotted path within the pattern.
     *
     * @return array<string, string>
     */
    private function stepsInPattern(): array
    {
        $allowed = $this->steps ?? Pattern::stepTypes();
        $found   = [];

        foreach ($this->arrayAt($this->pattern, 'fields') as $f => $column) {
            $lists = ["fields.{$f}.steps" => $this->arrayAt($column, 'steps')];

            foreach ($this->arrayAt($column, 'pieces') as $p => $piece) {
                if (is_array($piece) && ($piece['type'] ?? null) === 'source') {
                    $lists["fields.{$f}.pieces.{$p}.steps"] = $this->arrayAt($piece, 'steps');
                }
            }

            foreach ($lists as $path => $steps) {
                foreach ($steps as $s => $step) {
                    $type = is_array($step) ? ($step['type'] ?? null) : null;

                    if (is_string($type) && in_array($type, $allowed, true)) {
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
