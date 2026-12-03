<?php

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\TrimStep;
use Dashworthy\Loom\Support\StepRegistry;

it('finds a step class by its type', function() {
    $registry = new StepRegistry([TrimStep::class, MapStep::class]);

    expect($registry->class('map'))->toBe(MapStep::class)
        ->and($registry->has('trim'))->toBeTrue()
        ->and($registry->has('shout'))->toBeFalse()
        ->and($registry->types())->toBe(['trim', 'map']);
});

it('accepts the same class listed twice', function() {
    expect(new StepRegistry([TrimStep::class, TrimStep::class])->types())->toBe(['trim']);
});

it('refuses a type nobody registered', function() {
    new StepRegistry([TrimStep::class])->class('shout');
})->throws(InvalidArgumentException::class, 'Unknown step type "shout"');

it('refuses an entry that is not a step', function() {
    new StepRegistry([stdClass::class]);
})->throws(InvalidArgumentException::class, 'stdClass is not a Dashworthy\Loom\Contracts\Step');

it('refuses two classes that claim the same type', function() {
    $impostor = new class implements Step
    {
        public static function type(): string
        {
            return 'trim';
        }

        public static function rules(): array
        {
            return [];
        }

        public static function fromSettings(array $settings): static
        {
            return new self;
        }

        public function settings(): array
        {
            return [];
        }

        public function apply(Value $value, Row $row): Value
        {
            return $value;
        }
    };

    new StepRegistry([TrimStep::class, $impostor::class]);
})->throws(InvalidArgumentException::class, 'Step type "trim" is claimed by both');
