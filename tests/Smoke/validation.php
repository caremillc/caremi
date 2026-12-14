<?php

declare(strict_types=1);

use Careminate\Validation\Exception\ValidationException;
use Careminate\Validation\Rules;
use Careminate\Validation\ValidatorFactory;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$validator = new ValidatorFactory();
$rules = ['name' => [Rules::required(), Rules::string(), Rules::maxLength(150)], 'email' => [Rules::required(), Rules::email()]];
$data = $validator->validateOrFail(['name' => 'Example', 'email' => 'example@example.com', 'admin' => true], $rules);
if ($data !== ['name' => 'Example', 'email' => 'example@example.com']) {
    throw new RuntimeException('Validated field filtering failed.');
}
echo "PASS: Validated field filtering\n";
try {
    $validator->validateOrFail(['email' => 'invalid'], $rules);
    throw new RuntimeException('Invalid data accepted.');
} catch (ValidationException $exception) {
    if (!$exception->errors->has('name') || !$exception->errors->has('email')) {
        throw new RuntimeException('Expected validation errors missing.');
    }
}
echo "PASS: Structured validation errors\nValidation smoke test completed successfully.\n";
