<?php

// --------------------------------------------------------------
// Activate output buffering
// --------------------------------------------------------------
ob_start();

// --------------------------------------------------------------
// Record the start timer (for benchmark)
// --------------------------------------------------------------
define('RAKIT_START', microtime(true));

// --------------------------------------------------------------
// Define some useful constants
// --------------------------------------------------------------
define('DS', DIRECTORY_SEPARATOR);
define('CRLF', "\r\n");
define('TAB', "\t");
define('CR', "\r");
define('LF', "\n");

// --------------------------------------------------------------
// Include the framework's path definitions
// --------------------------------------------------------------
require __DIR__ . DS . 'paths.php';

// Load local environment values before framework configuration is read.
$env_file = __DIR__ . DS . '.env';
if (is_file($env_file) && is_readable($env_file)) {
    foreach (file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $env_line) {
        $env_line = trim($env_line);
        if ($env_line === '' || strpos($env_line, '#') === 0 || strpos($env_line, '=') === false) {
            continue;
        }

        list($env_name, $env_value) = explode('=', $env_line, 2);
        $env_name = trim($env_name);
        $env_value = trim($env_value);

        if (!preg_match('/^[A-Z_][A-Z0-9_]*$/i', $env_name) || getenv($env_name) !== false) {
            continue;
        }

        if (strlen($env_value) >= 2 && (($env_value[0] === '"' && substr($env_value, -1) === '"') || ($env_value[0] === "'" && substr($env_value, -1) === "'"))) {
            $env_value = substr($env_value, 1, -1);
        }

        putenv($env_name . '=' . $env_value);
        $_ENV[$env_name] = $env_value;
    }
}
unset($env_file, $env_line, $env_name, $env_value);

// --------------------------------------------------------------
// Detect Worker Mode (FrankenPHP / RoadRunner)
// --------------------------------------------------------------
// Swoole leaves no trace to detect, so its server script defines
// RAKIT_WORKER_MODE as 'swoole' before requiring this file.
if (! defined('RAKIT_WORKER_MODE')) {
    if (
        function_exists('frankenphp_handle_request')
        && ! empty($_SERVER['FRANKENPHP_WORKER'])
    ) {
        define('RAKIT_WORKER_MODE', 'frankenphp');
    } elseif (
        function_exists('getenv')
        && 'http' === getenv('RR_MODE')
    ) {
        define('RAKIT_WORKER_MODE', 'roadrunner');
    }
}

// --------------------------------------------------------------
// Run the framework
// --------------------------------------------------------------
require path('system') . 'boot.php';

// --------------------------------------------------------------
// Worker Loop
// --------------------------------------------------------------
// Swoole runs its own event loop, started by the server script.
if (
    defined('RAKIT_WORKER_MODE')
    && 'swoole' !== RAKIT_WORKER_MODE
) {
    \System\Worker\Worker::create(RAKIT_WORKER_MODE)->run();
}
