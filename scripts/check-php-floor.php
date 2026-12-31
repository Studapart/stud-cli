<?php

declare(strict_types=1);

$composerRaw = file_get_contents(__DIR__ . '/../composer.json');
$composer = is_string($composerRaw) ? json_decode($composerRaw, true) : null;
$constraint = is_array($composer) ? ($composer['require']['php'] ?? null) : null;
if (!is_string($constraint) || !preg_match('/^>=(\d+\.\d+\.\d+)$/', $constraint, $floorMatches)) {
    fwrite(STDERR, "Could not read minimum PHP version from composer.json.\n");
    exit(2);
}
$minimum = $floorMatches[1];

$version = $argv[1] ?? PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION;
if (!preg_match('/^(\d+\.\d+\.\d+)/', $version, $matches)) {
    fwrite(STDERR, "PHP version is not major.minor.patch: {$version}\n");
    exit(2);
}

if (version_compare($matches[1], $minimum, '>=')) {
    exit(0);
}

fwrite(STDERR, "PHP {$version} found. PHP {$minimum} or newer is required.\n");
exit(1);
