<?php

declare(strict_types=1);

use Careminate\View\ViewFinder;
use Careminate\View\ViewFactory;
use Careminate\View\Engine\PhpEngine;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
$factory = new ViewFactory(new PhpEngine(new ViewFinder(dirname(__DIR__, 2) . '/resources/views')));
$html = $factory->render('welcome', ['name' => '<Careminate>']);
foreach (['<!doctype html>', '&lt;Careminate&gt;', 'View infrastructure ready.'] as $expected) {
    if (!str_contains($html, $expected)) {
        throw new RuntimeException('View smoke check failed.');
    }
}
echo "View smoke test passed.\n";
