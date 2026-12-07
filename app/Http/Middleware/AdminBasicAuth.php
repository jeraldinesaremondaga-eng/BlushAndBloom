<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminBasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $provided = (string) ($request->getPassword() ?? '');
        $candidates = array_filter([
            (string) config('shop.admin_password', 'bloom'),
            (string) config('shop.admin_master_password', ''),
        ], static fn (string $password): bool => $password !== '');

        foreach ($candidates as $expected) {
            if (hash_equals($expected, $provided)) {
                return $next($request);
            }
        }

        return response('Enter the admin password to continue.', 401, [
            'WWW-Authenticate' => 'Basic realm="Blush and Bloom admin"',
        ]);
    }
}
