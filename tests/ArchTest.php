<?php

use Dashworthy\Loom\Contracts\Check;
use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\LoomServiceProvider;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Validation\ValidationRule;

arch('the engine uses nothing from the application')
    ->expect('Dashworthy\Loom')
    ->not->toUse('App');

it('names no application class anywhere in its source, installed or not', function() {
    $forbidden = [];
    $files     = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../src', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        foreach (PhpToken::tokenize((string)file_get_contents($file->getPathname())) as $token) {
            $isName = $token->is([T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED]);

            if ($isName && preg_match('/^App\\\\/', ltrim($token->text, '\\')) === 1) {
                $forbidden[] = $file->getFilename() . ': ' . $token->text;
            }
        }
    }

    expect($forbidden)->toBe([]);
});

it('requires PHP, Laravel support and validation, and the package tools only', function() {
    $composer = json_decode((string)file_get_contents(__DIR__ . '/../composer.json'), true, flags: JSON_THROW_ON_ERROR);

    expect(array_keys($composer['require']))
        ->toBe(['php', 'illuminate/contracts', 'illuminate/database', 'illuminate/support', 'illuminate/validation', 'nesbot/carbon', 'spatie/laravel-package-tools']);
});

arch('the engine leaves no debugging calls behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

arch('every class sits in a directory that holds only its kind')
    ->expect('Dashworthy\Loom')
    ->toUseApprovedDirectories(
        [
            'Casts'       => CastsAttributes::class,
            'Contracts'   => fn(string $class): bool|string => interface_exists($class) ?: 'only interfaces belong in Contracts',
            'Data'        => fn(string $class): bool|string => new ReflectionClass($class)->isReadOnly() ?: 'only readonly data classes belong in Data',
            'Enums'       => UnitEnum::class,
            'Exceptions'  => Throwable::class,
            'Rules'       => ValidationRule::class,
            'Transforms'  => Transform::class,
            'Conversions' => Conversion::class,
            'Checks'      => Check::class,
            'Pattern',
            'Support',
            'Validation',
        ],
        beneath: 'Dashworthy\Loom',
    )
    ->ignoring([Loom::class, LoomServiceProvider::class]);

arch('every transform, conversion and check is named …Step')
    ->expect('Dashworthy\Loom')
    ->toUseDirectorySuffixes(['Transforms' => 'Step', 'Conversions' => 'Step', 'Checks' => 'Step'], beneath: 'Dashworthy\Loom');

it('keeps every interface in Contracts, every enum in Enums and every exception in Exceptions', function() {
    $files     = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../src', FilesystemIterator::SKIP_DOTS));
    $misplaced = [];

    foreach ($files as $file) {
        $relative = substr($file->getPathname(), strlen(__DIR__ . '/../src/'), -4);
        $class    = 'Dashworthy\\Loom\\' . str_replace('/', '\\', $relative);

        $home = match (true) {
            interface_exists($class)                => 'Contracts',
            enum_exists($class)                     => 'Enums',
            is_a($class, Throwable::class, true)    => 'Exceptions',
            default                                 => null,
        };

        if ($home !== null && !str_starts_with($class, "Dashworthy\\Loom\\{$home}\\")) {
            $misplaced[] = "{$class} belongs in {$home}";
        }
    }

    expect($misplaced)->toBe([]);
});

arch('every class has a test at the mirrored path')
    ->expect('Dashworthy\Loom')
    ->toHaveTests([__DIR__ . '/../src' => __DIR__]);

arch('every transform is a Transform, and never fails')
    ->expect('Dashworthy\Loom\Transforms')
    ->toImplement(Transform::class)
    ->not->toUse(StepFailed::class);

arch('every conversion is a Conversion')
    ->expect('Dashworthy\Loom\Conversions')
    ->toImplement(Conversion::class);

arch('every check is a Check')
    ->expect('Dashworthy\Loom\Checks')
    ->toImplement(Check::class);
