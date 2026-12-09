<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ManterEmbed
{
    public function handle(Request $request, Closure $next): Response
    {
        $resposta = $next($request);

        $referer = (string) $request->headers->get('referer');
        $embutido = $request->boolean('embed') || str_contains($referer, 'embed=1');
        if ($embutido && $resposta instanceof RedirectResponse) {
            $destino = $resposta->getTargetUrl();
            if (! str_contains($destino, 'embed=1')) {
                $resposta->setTargetUrl($destino.(str_contains($destino, '?') ? '&' : '?').'embed=1');
            }
        }

        return $resposta;
    }
}
