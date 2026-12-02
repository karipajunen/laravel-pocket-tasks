<?php

use Dotenv\Dotenv;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Encryption\Encrypter;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Symfony\Component\Console\Output\ConsoleOutput;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';

$lock = fopen($root.'/storage/framework/cache/workshop-setup.lock', 'c');
if ($lock === false || ! flock($lock, LOCK_EX)) {
    throw new RuntimeException('Could not lock workshop setup.');
}

try {
    $files = new Filesystem;
    $envPath = $root.'/.env';
    $hasEnv = $files->exists($envPath);
    $env = $files->get($hasEnv ? $envPath : $root.'/.env.example');
    $needsKey = (Dotenv::parse($env)['APP_KEY'] ?? '') === '';

    if ($needsKey) {
        $keyLine = 'APP_KEY=base64:'.base64_encode(Encrypter::generateKey('AES-256-CBC'));
        $env = preg_replace('/^[\t ]*(?:export[\t ]+)?APP_KEY[\t ]*=[^\r\n]*/m', $keyLine, $env, -1, $replacements);

        if ($replacements === 0) {
            $env = rtrim($env, "\r\n")."\n".$keyLine."\n";
        }
    }

    if (! $hasEnv || $needsKey) {
        $files->replace($envPath, $env, 0600);
    }

    $databasePath = $root.'/database/database.sqlite';
    if (is_link(dirname($databasePath)) || is_link($databasePath)) {
        throw new RuntimeException('Workshop setup requires a SQLite file inside this checkout.');
    }

    if (! is_file($databasePath) && ! touch($databasePath)) {
        throw new RuntimeException('Could not create the workshop SQLite database.');
    }

    $app = require $root.'/bootstrap/app.php';

    // Override the connection before providers boot, even with cached config or DB variables set.
    $app->afterBootstrapping(LoadConfiguration::class, function ($app) use ($databasePath) {
        $app['config']->set([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => $databasePath,
        ]);
    });

    $status = $app->make(Kernel::class)->call('migrate', ['--database' => 'sqlite', '--force' => true], new ConsoleOutput);
} finally {
    fclose($lock);
}

exit($status);
