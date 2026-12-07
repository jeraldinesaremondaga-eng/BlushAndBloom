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
        $expected = (string) config('shop.admin_password', 'bloom');
        $provided = (string) ($request->getPassword() ?? '');

        if ($expected !== '' && hash_equals($expected, $provided)) {
            return $next($request);
        }

        return response('Enter the admin password to continue.', 401, [
            'WWW-Authenticate' => 'Basic realm="Blush and Bloom admin"',
        ]);
    }
}
