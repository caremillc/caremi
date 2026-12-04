<?php

declare(strict_types=1);

use Careminate\Foundation\Application;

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
$application = require dirname(__DIR__) . '/bootstrap/app.php';

/*
|--------------------------------------------------------------------------
| Boot the application
|--------------------------------------------------------------------------
*/

$application->boot();

/*
|--------------------------------------------------------------------------
| Send the initial HTTP response
|--------------------------------------------------------------------------
|
| This temporary response will be replaced by the HTTP kernel when
| the framework's HTTP subsystem is implemented.
|
*/

http_response_code(200);

header('Content-Type: text/plain; charset=UTF-8');

echo 'Careminate Framework is running.';