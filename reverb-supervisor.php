#!/usr/bin/php8.4
<?php

use Illuminate\Foundation\Application;
use Symfony\Component\Console\Input\ArrayInput;

/*
| Cloudways Supervisor can only start queue workers. Point the job's Artisan
| Path at this file. The queue flags it appends are ignored, and Reverb is
| started on PHP 8.4 because the server's default `php` command stays on 8.2.
*/

$php = '/usr/bin/php8.4';

if (PHP_VERSION_ID < 80400 && is_executable($php)) {
    if (! function_exists('pcntl_exec')) {
        fwrite(STDERR, 'pcntl is required to switch from '.PHP_BINARY." to {$php}.".PHP_EOL);
        exit(1);
    }

    pcntl_exec($php, [__FILE__]);
    fwrite(STDERR, "Could not switch to {$php}.".PHP_EOL);
    exit(1);
}

if (PHP_VERSION_ID < 80300) {
    fwrite(STDERR, 'Reverb needs PHP 8.3 or newer. Current binary: '.PHP_BINARY.PHP_EOL);
    exit(1);
}

define('LARAVEL_START', microtime(true));

require __DIR__.'/vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/bootstrap/app.php';

$status = $app->handleCommand(new ArrayInput([
    'command' => 'reverb:start',
    '--host' => '127.0.0.1',
    '--port' => '8091',
]));

exit($status);
