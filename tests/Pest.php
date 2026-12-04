<?php

use Dashworthy\Loom\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

require_once __DIR__ . '/Fixtures/ShoutStep.php';

/**
 * Runs the callback with PHP's and the app's timezone set to $timezone, restoring both after.
 */
function inTimezone(string $timezone, Closure $callback): mixed
{
    $php = date_default_timezone_get();
    $app = config('app.timezone');

    date_default_timezone_set($timezone);
    config()->set('app.timezone', $timezone);

    try {
        return $callback();
    } finally {
        date_default_timezone_set($php);
        config()->set('app.timezone', $app);
    }
}
