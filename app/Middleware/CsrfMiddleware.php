<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\CsrfToken;
use flight\Engine;

class CsrfMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @var CsrfToken */
    private $csrfToken;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, CsrfToken $csrfToken)
    {
        $this->app = $app;
        $this->csrfToken = $csrfToken;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): void
    {
        $request = $this->app->request();
        if ($request->method !== 'POST') {
            return;
        }

        if (!$this->csrfToken->isValid($request->data->csrf_token ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide');
            return;
        }
    }
}
