<?php

// Optional PHPUnit bootstrap. Only migrate a new temporary SQLite database.
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';

$database = tempnam(sys_get_temp_dir(), 'firstoffice-');
if ($database === false) {
    throw new RuntimeException('Tidak bisa membuat database pengujian terpisah.');
}

$environment = [
    'APP_CONFIG_CACHE' => $database.'.config.php',
    'APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'DB_URL' => '',
    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
    'API_KEY_REQUIRED' => 'false', 'WHATSAPP_PROVIDER' => 'disabled',
    'FONNTE_TOKEN' => '', 'TWILIO_AUTH_TOKEN' => '',
];

foreach ($environment as $key => $value) {
    $_SERVER[$key] = $_ENV[$key] = $value;
    putenv("$key=$value");
}

$migrate = new Process([PHP_BINARY, 'artisan', 'migrate', '--no-interaction'], dirname(__DIR__), $environment);
$migrate->mustRun();

// Keep Laravel's per-test transactions without rebuilding the pre-migrated schema.
RefreshDatabaseState::$migrated = true;
