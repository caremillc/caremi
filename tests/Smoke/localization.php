<?php

declare(strict_types=1);

use Careminate\Localization\Loader\FileLoader;
use Careminate\Localization\LocaleResolver;
use Careminate\Localization\TranslationRepository;
use Careminate\Localization\Translator;

$basePath = dirname(__DIR__, 2);

require $basePath . '/vendor/autoload.php';

if (!class_exists(MessageFormatter::class)) {
    throw new RuntimeException(
        'Localization smoke test requires MessageFormatter (PHP intl extension).'
    );
}

$translator = new Translator(
    new TranslationRepository(
        new FileLoader($basePath . '/resources/lang')
    )
);

if (
    $translator->translate(
        'messages.welcome',
        ['name' => 'Careminate'],
        'ar'
    ) !== 'مرحبًا بك في Careminate'
) {
    throw new RuntimeException('Arabic welcome translation failed.');
}

if (
    $translator->translate(
        'messages.notifications',
        ['count' => 2],
        'en'
    ) !== '2 notifications'
) {
    throw new RuntimeException('English notification pluralization failed.');
}

$resolver = new LocaleResolver(['en', 'ar']);

if ($resolver->negotiate('ar-AE,en;q=0.5') !== 'ar') {
    throw new RuntimeException('Arabic locale negotiation failed.');
}

echo "Localization smoke test passed.\n";
