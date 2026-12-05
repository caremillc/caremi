<?php

declare(strict_types=1);

use Careminate\Foundation\Application;
use Careminate\Http\Contract\KernelInterface;

require dirname(__DIR__) . '/vendor/autoload.php';

/** @var Application $application */
$application = require dirname(__DIR__)
    . '/bootstrap/app.php';

$application->container()
    ->make(KernelInterface::class)
    ->run();