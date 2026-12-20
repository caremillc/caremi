<?php

declare(strict_types=1);

use Careminate\Localization\Contract\LocaleResolverInterface;
use Careminate\Localization\Contract\TranslationLoaderInterface;
use Careminate\Localization\Contract\TranslatorInterface;
use Careminate\Localization\Http\LocaleMiddleware;
use Careminate\Localization\Loader\FileLoader;
use Careminate\Localization\LocaleResolver;
use Careminate\Localization\Translator;

$basePath = dirname(__DIR__, 2);

require $basePath . '/vendor/autoload.php';

$app = require $basePath . '/bootstrap/app.php';
$app->boot();

$container = $app->container();

$translator = $container->make(TranslatorInterface::class);

if (
    !$translator instanceof Translator
    || $translator !== $container->get('translator')
    || $translator !== $container->make(Translator::class)
) {
    throw new RuntimeException('Translator singleton or alias binding failed.');
}

if (
    !$container->make(
        TranslationLoaderInterface::class
    ) instanceof FileLoader
) {
    throw new RuntimeException('Translation loader binding failed.');
}

$resolver = $container->make(LocaleResolverInterface::class);

if (
    !$resolver instanceof LocaleResolver
    || $resolver !== $container->make(LocaleResolver::class)
    || $resolver->negotiate('ar-AE,en;q=0.5') !== 'ar'
) {
    throw new RuntimeException('Locale resolver binding or negotiation failed.');
}

if (!$container->make(LocaleMiddleware::class) instanceof LocaleMiddleware) {
    throw new RuntimeException('Locale middleware resolution failed.');
}

if (
    $translator->translate(
        'messages.welcome',
        ['name' => 'Careminate'],
        'en'
    ) !== 'Welcome to Careminate'
    || $translator->translate(
        'messages.welcome',
        ['name' => 'Careminate'],
        'ar'
    ) !== 'مرحبًا بك في Careminate'
) {
    throw new RuntimeException('Container-backed translations failed.');
}

echo "Localization container smoke test passed.\n";
