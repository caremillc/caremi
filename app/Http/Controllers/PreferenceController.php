<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Careminate\Http\Cookie\Contract\CookieJarInterface;
use Careminate\Http\Cookie\CookieFactory;
use Careminate\Http\ResponseFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class PreferenceController
{
    public function __construct(
        private CookieJarInterface $cookies,
        private CookieFactory $factory,
        private ResponseFactory $responses
    ) {}

    public function show(
        ServerRequestInterface $request
    ): ResponseInterface {
        $locale = $this->cookies->get(
            $request,
            'locale',
            'en'
        );

        if (!in_array($locale, ['en', 'ar'], true)) {
            $locale = 'en';
        }

        return $this->responses->json([
            'locale' => $locale,
        ])->withHeader(
            'Cache-Control',
            'no-store'
        );
    }

    public function store(
        ServerRequestInterface $request
    ): ResponseInterface {
        $body = $request->getParsedBody();

        $locale = is_array($body)
            ? ($body['locale'] ?? null)
            : null;

        if (!in_array($locale, ['en', 'ar'], true)) {
            return $this->responses->json([
                'message' => 'Invalid locale.',
            ], 422);
        }

        return $this->cookies->attach(
            $this->responses->json([
                'locale' => $locale,
            ])->withHeader(
                'Cache-Control',
                'no-store'
            ),

            $this->factory->create(
                'locale',
                $locale,
                2592000
            )
        );
    }

    public function destroy(): ResponseInterface
    {
        return $this->cookies->attach(
            $this->responses->noContent()
                ->withHeader(
                    'Cache-Control',
                    'no-store'
                ),

            $this->factory->expire('locale')
        );
    }
}
