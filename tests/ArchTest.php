<?php

arch('the engine uses nothing from the application')
    ->expect('Dashworthy\ColumnMapping')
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
        ->toBe(['php', 'illuminate/contracts', 'illuminate/support', 'illuminate/validation', 'spatie/laravel-package-tools']);
});

arch('the engine leaves no debugging calls behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
