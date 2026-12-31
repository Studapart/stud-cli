<?php

declare(strict_types=1);

$config = require __DIR__ . '/app.php';

define('APP_REPO_SLUG', $config['repo_slug']);
define('APP_NAME', $config['description']);
define('APP_VERSION', $config['version']);
define('APP_PHP_MINIMUM', $config['php_minimum']);
define('APP_LOGO_PATH', __DIR__ . '/../repack/logo.php');
