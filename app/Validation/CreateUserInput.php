<?php

declare(strict_types=1);

namespace App\Validation;

use Careminate\Validation\Contract\ValidatorInterface;
use Careminate\Validation\DatabaseRules;
use Careminate\Validation\Rules;

final readonly class CreateUserInput
{
    public function __construct(private ValidatorInterface $validator, private DatabaseRules $databaseRules) {}

    /**
     * @param array<array-key, mixed> $input
     * @return array<string, mixed>
     */
    public function validate(array $input): array
    {
        // Match the application's email normalization policy before uniqueness checking.
        if (is_string($input['email'] ?? null)) {
            $input['email'] = strtolower(trim($input['email']));
        }
        if (is_string($input['name'] ?? null)) {
            $input['name'] = trim($input['name']);
        }
        return $this->validator->validateOrFail($input, [
            'name' => [Rules::required(), Rules::string(), Rules::maxLength(150)],
            'email' => [Rules::required(), Rules::string(), Rules::maxLength(254), Rules::email(), $this->databaseRules->unique('users', 'email')],
        ]);
    }
}
