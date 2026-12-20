<?php

declare(strict_types=1);

use Careminate\Localization\Contract\LocaleResolverInterface;
use Careminate\Localization\Contract\TranslationLoaderInterface;
use Careminate\Localization\Contract\TranslatorInterface;
use Careminate\Localization\Exception\LocalizationException;
use Careminate\Localization\Http\LocaleMiddleware;
use Careminate\Localization\Loader\ArrayLoader;
use Careminate\Localization\Loader\FileLoader;
use Careminate\Localization\Locale;
use Careminate\Localization\LocaleResolver;
use Careminate\Localization\LocalizationServiceProvider;
use Careminate\Localization\TranslationKey;
use Careminate\Localization\TranslationRepository;
use Careminate\Localization\Translator;

$basePath = dirname(__DIR__, 2);

$required = [
    'framework/src/Localization/Contract/LocaleResolverInterface.php',
    'framework/src/Localization/Contract/TranslationLoaderInterface.php',
    'framework/src/Localization/Contract/TranslatorInterface.php',
    'framework/src/Localization/Exception/LocalizationException.php',
    'framework/src/Localization/Http/LocaleMiddleware.php',
    'framework/src/Localization/Loader/ArrayLoader.php',
    'framework/src/Localization/Loader/FileLoader.php',
    'framework/src/Localization/Locale.php',
    'framework/src/Localization/LocaleResolver.php',
    'framework/src/Localization/LocalizationServiceProvider.php',
    'framework/src/Localization/TranslationKey.php',
    'framework/src/Localization/TranslationRepository.php',
    'framework/src/Localization/Translator.php',
    'framework/tests/Unit/Localization/TranslatorTest.php',
    'config/localization.php',
    'resources/lang/en/messages.php',
    'resources/lang/en/validation.php',
    'resources/lang/ar/messages.php',
    'resources/lang/ar/validation.php',
    'tests/Smoke/localization.php',
    'tests/Smoke/localization-installation.php',
    'tests/Smoke/localization-container.php',
];

$missing = [];

foreach ($required as $file) {
    if (!is_file($basePath . '/' . $file)) {
        $missing[] = $file;
    }
}

if ($missing !== []) {
    fwrite(STDERR, "Missing milestone files:\n");

    foreach ($missing as $file) {
        fwrite(STDERR, " - {$file}\n");
    }

    exit(1);
}

$autoload = $basePath . '/vendor/autoload.php';

if (!is_file($autoload)) {
    fwrite(STDERR, "Application Composer autoloader is missing.\n");
    exit(1);
}

require $autoload;

$classes = [
    LocalizationException::class,
    LocaleMiddleware::class,
    ArrayLoader::class,
    FileLoader::class,
    Locale::class,
    LocaleResolver::class,
    LocalizationServiceProvider::class,
    TranslationKey::class,
    TranslationRepository::class,
    Translator::class,
];

$interfaces = [
    LocaleResolverInterface::class,
    TranslationLoaderInterface::class,
    TranslatorInterface::class,
];

$unresolved = [];

foreach ($classes as $class) {
    if (!class_exists($class)) {
        $unresolved[] = $class;
    }
}

foreach ($interfaces as $interface) {
    if (!interface_exists($interface)) {
        $unresolved[] = $interface;
    }
}

if ($unresolved !== []) {
    fwrite(STDERR, "Unresolved localization types:\n");

    foreach ($unresolved as $type) {
        fwrite(STDERR, " - {$type}\n");
    }

    exit(1);
}

if (!class_exists(MessageFormatter::class)) {
    fwrite(STDERR, "MessageFormatter is unavailable. Enable PHP intl.\n");
    exit(1);
}

echo 'Localization installation verified: '
    . count($required)
    . " required files, 13 framework types, and MessageFormatter.\n";
