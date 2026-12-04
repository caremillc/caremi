<?php

declare(strict_types=1);

use Careminate\Foundation\Application;

/*
|--------------------------------------------------------------------------
| Create the application
|--------------------------------------------------------------------------
|
| Construct the Careminate application using the normalized project
| root as its base path.
|
*/

$application = new Application(
    dirname(__DIR__)
);

/*
|--------------------------------------------------------------------------
| Register service providers
|--------------------------------------------------------------------------
|
| Framework and application service providers will be registered here
| before the application boot lifecycle begins.
|
*/

// $application->register(ExampleServiceProvider::class);

/*
|--------------------------------------------------------------------------
| Return the application
|--------------------------------------------------------------------------
*/

return $application;
