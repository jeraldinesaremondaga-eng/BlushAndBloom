<?php

declare(strict_types=1);

namespace App;

final class AdminGuard
{
    public function __construct(private string $password)
    {
    }

    public function authorize(): void
    {
        if (hash_equals($this->password, (string) ($_SERVER['PHP_AUTH_PW'] ?? ''))) {
            return;
        }
        header('WWW-Authenticate: Basic realm="Blush and Bloom admin"');
        http_response_code(401);
        exit('Enter the admin password to continue.');
    }
}
