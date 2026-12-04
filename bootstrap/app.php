<?php

declare(strict_types=1);

use Careminate\Foundation\Application;

# This file is part of the Careminate framework.
require dirname(__DIR__) . '/vendor/autoload.php';

# Create the application instance.
return new Application(dirname(__DIR__));
