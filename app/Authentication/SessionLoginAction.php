<?php

declare(strict_types=1);

namespace App\Authentication;

use Careminate\Authentication\AuthenticationManager;
use Careminate\Http\ResponseFactory;
use Careminate\RateLimiting\AuthenticationThrottle;
use Careminate\RateLimiting\Exception\RateLimitExceededException;
use Careminate\RateLimiting\Http\ClientIdentifier;
use Careminate\Security\Csrf\Contract\CsrfTokenManagerInterface;
use Careminate\Session\Contract\SessionInterface;
use Careminate\Session\SessionAuthentication;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/** Optional JSON login endpoint. Register explicitly; no existing routes are replaced. */
final readonly class SessionLoginAction
{
    public function __construct(
        private AuthenticationManager $auth,
        private SessionAuthentication $sessions,
        private AuthenticationThrottle $throttle,
        private ClientIdentifier $clients,
        private CsrfTokenManagerInterface $tokens,
        private ResponseFactory $responses,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() !== 'POST') {
            return $this->reply('Method not allowed.', 405)->withHeader('Allow', 'POST');
        }
        if (strtolower($request->getUri()->getScheme()) !== 'https') {
            return $this->reply('HTTPS required.', 400);
        }

        $session = $request->getAttribute(SessionInterface::class);
        $headers = $request->getHeader('X-CSRF-Token');
        if (!$session instanceof SessionInterface
            || count($headers) !== 1
            || !$this->tokens->verify($session, $headers[0])) {
            return $this->reply('Invalid CSRF token.', 403);
        }

        $body = $request->getParsedBody();
        if (!is_array($body)) {
            return $this->reply('Invalid credentials.', 400);
        }
        $login = $body['email'] ?? null;
        $password = $body['password'] ?? null;
        if (!is_string($login) || !is_string($password)) {
            return $this->reply('Invalid credentials.', 400);
        }

        try {
            $success = $this->sessions->loginThrottled(
                $session,
                $this->auth->guard(),
                $this->throttle,
                $this->clients->resolve($request),
                $login,
                $password,
            );
        } catch (RateLimitExceededException $exception) {
            return $this->reply('Too many requests.', 429)
                ->withHeader('Retry-After', (string) $exception->result->retryAfter);
        }

        if (!$success) {
            return $this->reply('Invalid credentials.', 401);
        }

        return $this->responses->json([
            'message' => 'Authenticated.',
            'csrf_token' => $this->tokens->token($session),
        ])->withHeader('Cache-Control', 'no-store');
    }

    private function reply(string $message, int $status): ResponseInterface
    {
        return $this->responses->json(['message' => $message], $status)
            ->withHeader('Cache-Control', 'no-store');
    }
}
