<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Validation;

use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Rules\KnownTarget;
use Dashworthy\Loom\Rules\NonEmptyText;
use Dashworthy\Loom\Rules\RequiredTargets;
use Dashworthy\Loom\Support\Limits;
use Illuminate\Contracts\Validation\ParameterizedRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationRuleParser;

final readonly class PatternRules
{
    private const array SIBLING_RULES = ['required_with', 'required_with_all', 'required_without', 'required_without_all', 'prohibits'];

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

    public static function for(mixed $pattern): self
    {
        return new self($pattern);
    }

    public function at(string $prefix): self
    {
        return new self($this->pattern, $prefix, $this->targets, $this->required, $this->steps);
    }

    /**
     * @param list<string> $keys
     */
    public function targets(array $keys): self
    {
        return new self($this->pattern, $this->prefix, $keys, $this->required, $this->steps);
    }

    /**
     * @param list<string> $keys
     */
    public function require(array $keys): self
    {
        return new self($this->pattern, $this->prefix, $this->targets, $keys, $this->steps);
    }

    /**
     * @param list<string> $types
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
        $rules = [
            "{$at}fields"                           => ['present', 'array', 'list', 'max:' . Limits::get('max_fields'), ...$this->requiredTargets()],
            "{$at}fields.*"                         => ['array'],
            "{$at}fields.*.target_key"              => ['required', 'string', 'distinct', ...$this->knownTarget()],
            "{$at}fields.*.label"                   => ['nullable', 'string', "max:{$text}"],
            "{$at}fields.*.drop_text_next_to_blank" => ['boolean'],
            "{$at}fields.*.pieces"                  => ['required', 'array', 'list', 'max:' . Limits::get('max_pieces')],
            "{$at}fields.*.pieces.*.type"           => ['required', Rule::in(['source', 'text'])],
            "{$at}fields.*.pieces.*.source_key"     => ["exclude_unless:{$at}fields.*.pieces.*.type,source", 'required', 'string', "max:{$text}"],
            "{$at}fields.*.pieces.*.text"           => ["exclude_unless:{$at}fields.*.pieces.*.type,text", new NonEmptyText($text)],
        ];

        $steps = ['required', 'string', Rule::in($this->allowed())];

        $rules["{$at}fields.*.pieces.*.flow"]        = ["exclude_unless:{$at}fields.*.pieces.*.type,source", 'array', 'list', 'max:' . Limits::get('max_piece_steps')];
        $rules["{$at}fields.*.pieces.*.flow.*.step"] = $steps;
        $rules["{$at}fields.*.flow"]                 = ['array', 'list', 'max:' . Limits::get('max_field_steps')];
        $rules["{$at}fields.*.flow.*.step"]          = $steps;

        if ($this->prefix !== null) {
            $rules = [$this->prefix => ['required', 'array'], ...$rules];
        }

        foreach ($this->stepsInPattern() as $path => $type) {
            foreach (Pattern::stepClass($type)::rules() as $setting => $settingRules) {
                $rules["{$at}{$path}.{$setting}"] = $this->besideStep($settingRules, "{$at}{$path}");
            }
        }

        return $rules;
    }

    private function besideStep(mixed $settingRules, string $step): mixed
    {
        $rules = is_string($settingRules) ? explode('|', $settingRules) : $settingRules;

        if (!is_array($rules)) {
            return $settingRules;
        }

        return array_map(function(mixed $rule) use ($step): mixed {
            if (!is_string($rule) && !$rule instanceof ParameterizedRule) {
                return $rule;
            }

            [$name, $parameters] = ValidationRuleParser::parse($rule instanceof ParameterizedRule ? $rule->toArray() : $rule);

            if (!is_string($name) || !is_array($parameters) || !in_array(Str::snake($name), self::SIBLING_RULES, true)) {
                return $rule;
            }

            return Str::snake($name) . ':' . implode(',', array_map(fn(mixed $setting): string => $step . '.' . (is_scalar($setting) ? (string)$setting : ''), $parameters));
        }, $rules);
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
     * @return list<string>
     */
    private function allowed(): array
    {
        $types = Pattern::stepTypes();

        return $this->steps === null ? $types : array_values(array_intersect($types, $this->steps));
    }

    /**
     * @return array<string, string>
     */
    private function stepsInPattern(): array
    {
        $allowed = $this->allowed();
        $found   = [];

        foreach ($this->arrayAt($this->pattern, 'fields') as $f => $column) {
            $holders = ["fields.{$f}" => $column];

            foreach ($this->arrayAt($column, 'pieces') as $p => $piece) {
                if (is_array($piece) && ($piece['type'] ?? null) === 'source') {
                    $holders["fields.{$f}.pieces.{$p}"] = $piece;
                }
            }

            foreach ($holders as $path => $holder) {
                foreach ($this->arrayAt($holder, 'flow') as $s => $entry) {
                    $type = is_array($entry) ? ($entry['step'] ?? null) : null;

                    if (is_string($type) && in_array($type, $allowed, true)) {
                        $found["{$path}.flow.{$s}"] = $type;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * @return array<int, mixed>
     */
    private function arrayAt(mixed $data, string $key): array
    {
        $value = is_array($data) ? ($data[$key] ?? null) : null;

        return is_array($value) ? array_filter($value, is_int(...), ARRAY_FILTER_USE_KEY) : [];
    }
}
