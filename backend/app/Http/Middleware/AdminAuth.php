<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege el panel con usuario y contraseña (HTTP Basic) definidos en backend/.env.
 * Si no están definidos, el panel queda bloqueado.
 */
class AdminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = (string) config('services.admin.user');
        $password = (string) config('services.admin.password');

        $valid = $user !== '' && $password !== ''
            && hash_equals($user, (string) $request->getUser())
            && hash_equals($password, (string) $request->getPassword());

        if (! $valid) {
            return response('Acceso restringido.', 401, [
                'WWW-Authenticate' => 'Basic realm="Matecosmos admin", charset="UTF-8"',
            ]);
        }

        return $next($request);
    }
}
