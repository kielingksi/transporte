<?php

namespace App\Http\Middleware;

use App\Shared\Models\Colaborador;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AcessoCotacao
{
    private const INATIVIDADE_SEGUNDOS = 600;

    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->session()->get('cotacao_editor_id');
        $colaborador = $id
            ? Colaborador::where('id', $id)->where('status', true)->first()
            : null;
        $ultimoUso = (int) $request->session()->get('cotacao_editor_ativo_em', 0);
        $sessaoExpirada = $colaborador && $ultimoUso > 0 && (time() - $ultimoUso) >= self::INATIVIDADE_SEGUNDOS;

        if (! $colaborador || $sessaoExpirada) {
            $request->session()->forget(['cotacao_editor_id', 'cotacao_editor_ativo_em']);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $sessaoExpirada
                        ? 'Sessão encerrada por inatividade.'
                        : 'Acesso não autorizado.',
                ], 401);
            }

            return redirect()->route('site');
        }

        $request->session()->put('cotacao_editor_ativo_em', time());

        $request->attributes->set('cotacao_editor', $colaborador);
        view()->share('menusSite', $colaborador->menusSiteLiberados());

        $rota = $request->route()?->getName();
        $menu = Colaborador::menuDaRotaSite($rota);
        $liberado = $menu === null
            || $colaborador->podeMenuSite($menu)
            || ($this->consultaDeColaboradores($rota) && $colaborador->podeMenuSite('rh'));
        if (! $liberado) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Seu perfil não tem acesso a esta opção.'], 403);
            }

            return redirect()->route($colaborador->primeiraRotaSite());
        }

        return $next($request);
    }

    private function consultaDeColaboradores(?string $rota): bool
    {
        return is_string($rota)
            && str_starts_with($rota, 'site.acessos.')
            && ! str_starts_with($rota, 'site.acessos.contratos');
    }
}
