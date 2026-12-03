<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;

final readonly class IfBlankSourceStep implements Transform
{
    public function __construct(public string $sourceKey) {}

    public static function type(): string
    {
        return 'if_blank_source';
    }

    public static function rules(): array
    {
        return ['source_key' => ['required', 'string', 'max:' . Limits::get('max_text_length')]];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(sourceKey: Settings::string($settings, 'source_key'));
    }

    public function settings(): array
    {
        return ['source_key' => $this->sourceKey];
    }

    public function transform(Value $value, Row $row): Value
    {
        return $value->isBlank() ? new Value($row->get($this->sourceKey)) : $value;
    }
}
