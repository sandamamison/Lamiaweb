<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

class CsrfToken
{
    private const SESSION_KEY = 'csrf_token';

    /** @var Session */
    private $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * @param mixed $token
     */
    public function isValid($token): bool
    {
        return is_string($token) && hash_equals($this->token(), $token);
    }

    public function rotate(): void
    {
        $this->session->set(self::SESSION_KEY, bin2hex(random_bytes(32)));
    }
}
