<?php

declare(strict_types=1);

use Careminate\Console\CommandRegistry;
use Careminate\Console\ConsoleApplication;
use Careminate\Console\ConsoleServiceProvider;
use Careminate\Console\Input\Input;
use Careminate\Console\Output\StreamOutput;
use Careminate\Database\Migration\Command\MakeMigrationCommand;
use Careminate\Development\GeneratorKind;
use Careminate\Development\GeneratorServiceProvider;
use Careminate\Foundation\Application;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$root = sys_get_temp_dir().'/careminate-057-'.bin2hex(random_bytes(8));
if (!mkdir($root)) {
    throw new RuntimeException('Cannot create smoke-test workspace.');
}

try {
    $app = new Application($root);
    $app->register(ConsoleServiceProvider::class);
    $app->register(GeneratorServiceProvider::class);
    $registry = $app->container()->make(CommandRegistry::class);
    $registry->register(MakeMigrationCommand::class);
    $app->boot();
    foreach (GeneratorKind::cases() as $kind) {
        if (!$registry->has('make:'.$kind->value)) {
            throw new RuntimeException('Missing generator: '.$kind->value);
        }
    }

    $console = $app->container()->make(ConsoleApplication::class);
    $output = new StreamOutput();
    $name = 'Smoke/ExampleController';
    if ($console->run(new Input('make:controller', [$name], ['dry-run' => true]), $output) !== 0
        || is_dir($root.'/app')) {
        throw new RuntimeException('Dry-run modified the workspace.');
    }
    if ($console->run(new Input('make:controller', [$name]), $output) !== 0
        || !is_file($root.'/app/Http/Controllers/Smoke/ExampleController.php')) {
        throw new RuntimeException('Controller generation failed.');
    }
    if ($console->run(new Input('make:controller', [$name]), $output) !== 1
        || $registry->definition('make:migration') !== MakeMigrationCommand::class) {
        throw new RuntimeException('Overwrite protection or migration compatibility failed.');
    }
    echo "Generator smoke test passed.\n";
} finally {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($iterator as $file) {
        if ($file->isLink() || !$file->isDir()) {
            unlink($file->getPathname());
        } else {
            rmdir($file->getPathname());
        }
    }
    rmdir($root);
}
