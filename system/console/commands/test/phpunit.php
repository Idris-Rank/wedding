<?php

// Activate output buffering
ob_start();

// Start timer, for benchmarking
define('RAKIT_START', microtime(true));

// Useful constants
define('DS', DIRECTORY_SEPARATOR);
define('CRLF', "\r\n");
define('TAB', "\t");
define('CR', "\r");
define('LF', "\n");

// Testing environment
define('RAKIT_PHPUNIT_RUNNING', true);

if (class_exists('PHPUnit\\Framework\\Assert') && !class_exists('PHPUnit_Framework_Assert')) {
    class_alias('PHPUnit\\Framework\\Assert', 'PHPUnit_Framework_Assert');
}

error_reporting(error_reporting() & ~E_DEPRECATED & ~E_USER_DEPRECATED);

// Path constants
require 'paths.php';

// Boot the core
require path('system') . 'core.php';

// Boot the default package
\System\Package::boot(DEFAULT_PACKAGE);
