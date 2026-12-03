<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Rules\NonEmptyText;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;

final readonly class IfBlankTextStep implements Transform
{
    public function __construct(public string $text) {}

    public static function type(): string
    {
        return 'if_blank_text';
    }

    public static function rules(): array
    {
        return ['text' => [new NonEmptyText(Limits::get('max_text_length'))]];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(text: Settings::string($settings, 'text'));
    }

    public function settings(): array
    {
        return ['text' => $this->text];
    }

    public function transform(Value $value, Row $row): Value
    {
        return $value->isBlank() ? new Value($this->text) : $value;
    }
}
