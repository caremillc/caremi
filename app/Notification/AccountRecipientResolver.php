<?php

declare(strict_types=1);

namespace App\Notification;
use App\Models\Account;
use Careminate\Database\ORM\ModelManager;
use Careminate\Mail\Address;
use Careminate\Notification\Recipient;
use Careminate\Notification\Contract\RecipientResolverInterface;
final readonly class AccountRecipientResolver implements RecipientResolverInterface
{
    public function __construct(private ModelManager $models) {}
    public function resolve(string $id): ?Recipient
    {
        if (preg_match('/\Aaccount:([1-9][0-9]*)\z/', $id, $matches) !== 1) { return null; }
        $account = $this->models->query(Account::class)->find($matches[1]);
        if ($account === null || $account->getAttribute('active') !== true || 'account:'.(string)$account->key() !== $id) { return null; }
        $email = $account->getAttribute('email');
        return is_string($email) ? new Recipient($id, new Address($email)) : null;
    }
}
