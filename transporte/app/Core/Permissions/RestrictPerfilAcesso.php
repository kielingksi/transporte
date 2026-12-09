<?php

namespace App\Core\Permissions;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictPerfilAcesso
{
    private const ROTAS_ADMIN_PERMITIDAS = [
        'home',
        'conta.troca-senha',
        'conta.troca-senha.atualizar',
        'home.telefonia',
        'home.historico-vencimento',
        'home.historico-telefone',
        'home.historico-evento',
        'home.historico-opcoes-filtro',
        'home.evolucao-grafica',
        'logout',
        'tratar-telecom.resumo-telefones-cadastro',
        'tratar-telecom.filtrar-telefones',
        'tratar-telecom.telefones-sem-campo',
        'tratar-telecom.telefones-sem-importacao',
        'tratar-telecom.atualizar-multiplos-telefones',
        'tratar-telecom.pesquisar-colaborador-cadastro',
        'tratar-telecom.incluir-colaborador-cadastro',
        'telecom-colaboradores.index',
        'telecom-colaboradores.store',
        'telecom-colaboradores.edit',
        'telecom-colaboradores.update',
        'telecom-colaboradores.destroy.post',
        'telecom-planos.index',
        'telecom-planos.store',
        'telecom-planos.edit',
        'telecom-planos.update',
        'telecom-planos.destroy.post',
        'telecom-centro-custo.index',
        'telecom-centro-custo.store',
        'telecom-centro-custo.edit',
        'telecom-centro-custo.update',
        'telecom-centro-custo.destroy.post',
        'telecom-centro-custo.categorias-por-empresa',
        'telecom-categoria-cc.filtrar',
        'telecom-categoria-cc.index',
        'telecom-categoria-cc.store',
        'telecom-categoria-cc.edit',
        'telecom-categoria-cc.update',
        'telecom-categoria-cc.destroy',
        'telecom-categoria-cc.destroy.post',
        'telecom-telefones.desvincular-colaborador',
        'telecom-telefones.desvincular-plano',
        'telecom-telefones.desvincular-centro-custo',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        $perfil = function_exists('perfilDoUsuario') ? perfilDoUsuario($user) : strtolower(trim((string) ($user->perfil ?? $user->access_level ?? '')));

        if (in_array($perfil, ['master', 'parceiro'], true)
            || (function_exists('usuarioTemAcessoTotal') && usuarioTemAcessoTotal($user))
            || (function_exists('usuarioEhMaster') && usuarioEhMaster($user))) {
            return $next($request);
        }

        if ($perfil === 'admin') {
            $routeName = $request->route()?->getName();
            if ($routeName && in_array($routeName, self::ROTAS_ADMIN_PERMITIDAS, true)) {
                return $next($request);
            }
            if (!$routeName && ($request->is('/') || $request->path() === '/')) {
                return $next($request);
            }

            $mensagem = 'O perfil admin tem acesso somente à Home.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $mensagem], 403);
            }

            return redirect()->route('home')->with('error', $mensagem);
        }

        return $next($request);
    }
}
