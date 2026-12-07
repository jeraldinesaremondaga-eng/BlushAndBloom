<?php

declare(strict_types=1);

namespace App;

final class Csrf
{
    public function token(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function verify(mixed $token): bool
    {
        return is_string($token) && hash_equals($this->token(), $token);
    }
}
