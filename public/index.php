<?php

declare(strict_types=1);

use Careminate\Foundation\Application;
use Careminate\Http\Contract\KernelInterface;

/*
|--------------------------------------------------------------------------
| Register the Composer autoloader
|--------------------------------------------------------------------------
*/

require dirname(__DIR__) . '/vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Bootstrap the application
|--------------------------------------------------------------------------
*/

/** @var Application $application */
$application = require dirname(__DIR__)
    . '/bootstrap/app.php';

/*
|--------------------------------------------------------------------------
| Run the HTTP kernel
|--------------------------------------------------------------------------
*/

$application->container()
    ->make(KernelInterface::class)
    ->run();
