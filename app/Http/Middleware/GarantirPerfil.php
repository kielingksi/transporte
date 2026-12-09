<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GarantirPerfil
{
    public function handle(Request $request, Closure $next, string ...$perfis): Response
    {
        $usuario = $request->user();

        if ($usuario === null || ! in_array($usuario->perfil->value, $perfis, true)) {
            abort(403, 'Seu perfil não acessa esta área.');
        }

        return $next($request);
    }
}
