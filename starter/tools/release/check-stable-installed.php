<?php

declare(strict_types=1);

use Careminate\Foundation\Application;
use Composer\InstalledVersions;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(2);
}

$root = dirname(__DIR__, 2);
$mode = $argv[1] ?? '';
$commit = $argv[2] ?? '';
if (!($mode === '--local' && count($argv) === 2)
    && !($mode === '--stable' && count($argv) === 3 && preg_match('/\A[0-9a-f]{40}\z/', $commit) === 1)) {
    fwrite(STDERR, "Usage: php tools/release/check-stable-installed.php --local | --stable <reviewed-commit-sha>\n");
    exit(2);
}
try {
    require $root.'/vendor/autoload.php';
    $name = 'caremillc/framework';
    if (!InstalledVersions::isInstalled($name)) {
        throw new RuntimeException('Framework package not installed.');
    }
    $installed = InstalledVersions::getInstallPath($name);
    $file = (new ReflectionClass(Application::class))->getFileName();
    if ($installed === null || $file === false) {
        throw new RuntimeException('Cannot locate installed framework source.');
    }
    $source = realpath($installed.'/src');
    $loaded = realpath($file);
    if ($source === false || $loaded === false) {
        throw new RuntimeException('Framework source unavailable.');
    }
    if (PHP_OS_FAMILY === 'Windows') {
        $source = strtolower($source);
        $loaded = strtolower($loaded);
    }
    if (!str_starts_with($loaded, $source.DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('Application loaded a different framework source.');
    }
    $version = InstalledVersions::getPrettyVersion($name);
    if ($version === null) {
        throw new RuntimeException('Missing installed version.');
    }
    if ($mode === '--stable') {
        if (strtolower(ltrim($version, 'vV')) !== '0.1.0' || InstalledVersions::getReference($name) !== $commit) {
            throw new RuntimeException('Installed framework version/reference does not match 0.1.0.');
        }
        $lock = json_decode((string) file_get_contents($root.'/composer.lock'), true, 64, JSON_THROW_ON_ERROR);
        $match = null;
        foreach ($lock['packages'] ?? [] as $package) {
            if (($package['name'] ?? null) === $name) {
                $match = $package;
                break;
            }
        }
        // Local path repositories may simulate version values, so disallow them in stable verification.
        if (!is_array($match) || ($match['dist']['type'] ?? null) === 'path'
            || strtolower(ltrim((string) ($match['version'] ?? ''), 'vV')) !== '0.1.0'
            || (($match['source']['reference'] ?? $match['dist']['reference'] ?? null) !== $commit)) {
            throw new RuntimeException('Application lock does not match the VCS stable release.');
        }
    }

    echo 'Framework installed version: ', $version, PHP_EOL;
    echo 'Application framework source binding verified.', PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Installed-package check failed: '.$exception->getMessage()."\n");
    exit(1);
}
