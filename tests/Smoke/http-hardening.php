<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Careminate\Http\Middleware\RequestSizePolicy;

$policy = new RequestSizePolicy(10);
foreach ([[['10'],10,false,null], [['99999999999999999999999'],null,false,413], [['0'],0,true,400], [['0','0'],0,false,400], [['1'],2,false,400], [[],null,false,411], [[],11,false,413], [['1, 1'],1,false,400]] as [$headers,$size,$transfer,$expected]) {
    if ($policy->rejection($headers,$size,$transfer) !== $expected) {
        throw new RuntimeException('Request size policy regression.');
    }
}
echo "HTTP hardening smoke test passed.\n";
