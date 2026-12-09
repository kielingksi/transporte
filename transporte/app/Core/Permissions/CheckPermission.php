<?php

namespace App\Core\Permissions;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Core\Permissions\AccessLevel;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = auth()->user();
        
        if (!$user) {
            return redirect()->route('login');
        }

        if ($this->usuarioTemAcessoTotal($user)) {
            return $next($request);
        }

        $perfil = function_exists('perfilDoUsuario')
            ? perfilDoUsuario($user)
            : strtolower(trim((string) ($user->perfil ?? $user->access_level ?? '')));

        // Perfil admin: somente Home (consultas da própria empresa)
        if ($perfil === 'admin') {
            $routeName = $request->route() ? $request->route()->getName() : null;
            $rotasHomeAdmin = [
                'home',
                'home.telefonia',
                'home.historico-vencimento',
                'home.historico-telefone',
                'home.historico-evento',
                'home.historico-opcoes-filtro',
                'home.evolucao-grafica',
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
            if ($routeName && in_array($routeName, $rotasHomeAdmin, true)) {
                return $next($request);
            }
            return $this->negarAcesso($request, 'O perfil admin tem acesso somente à Home.');
        }

        // Perfil empresa: bloqueio de rotas não permitidas
        // Nota: Os controllers já filtram os registros pela empresa do colaborador (id_empresa)
        // O perfil empresa usa a rota gestao-parceiro mas com filtros apenas da sua empresa
        if ($perfil === 'empresa') {
            $routeName = $request->route() ? $request->route()->getName() : null;
            
            if ($routeName) {
                // Permitir gestao-parceiro (que funciona como Gestão Empresa com filtros) e home
                if (strpos($routeName, 'gestao-parceiro') !== false ||
                    strpos($routeName, 'gestao-empresa') !== false ||
                    $routeName === 'home') {
                    return $next($request);
                }
                
                // Bloquear acesso a tratar-telecom (Gestão Master)
                if (strpos($routeName, 'tratar-telecom') !== false) {
                    return $this->negarAcesso($request, 'Você não tem permissão para acessar esta funcionalidade.');
                }
                
                // Bloquear acesso a gestao-adm
                if (strpos($routeName, 'gestao-adm') !== false) {
                    return $this->negarAcesso($request, 'Você não tem permissão para acessar esta funcionalidade.');
                }
                
                // Bloquear outros menus (cadastro, logistica, configuracoes)
                if (strpos($routeName, 'users') !== false ||
                    strpos($routeName, 'tipo-eventos') !== false ||
                    strpos($routeName, 'centro-custos') !== false ||
                    strpos($routeName, 'forma-pagamentos') !== false ||
                    strpos($routeName, 'financeiro-movimentacao') !== false ||
                    strpos($routeName, 'configuracoes') !== false ||
                    strpos($routeName, 'access-levels') !== false ||
                    strpos($routeName, 'telecom-perfis') !== false) {
                    return $this->negarAcesso($request, 'Você não tem permissão para acessar esta funcionalidade.');
                }
            }
        }

        // Usar função hasPermission que já verifica perfis
        if (function_exists('hasPermission') && hasPermission($permission)) {
            return $next($request);
        }

        // Fallback para sistema antigo de AccessLevel (compatibilidade)
        $accessLevel = AccessLevel::where('name', $user->access_level)->first();
        
        if ($accessLevel && (
            (method_exists($accessLevel, 'ehAcessoTotal') && $accessLevel->ehAcessoTotal())
            || (method_exists($accessLevel, 'ehMaster') && $accessLevel->ehMaster())
        )) {
            return $next($request);
        }

        if (!$accessLevel || !$accessLevel->hasPermission($permission)) {
            return $this->negarAcesso($request, 'Você não tem permissão para acessar esta funcionalidade.');
        }

        return $next($request);
    }

    private function usuarioTemAcessoTotal($user): bool
    {
        if (function_exists('usuarioTemAcessoTotal') && usuarioTemAcessoTotal($user)) {
            return true;
        }

        if (function_exists('usuarioEhMaster') && usuarioEhMaster($user)) {
            return true;
        }

        if (method_exists($user, 'isMaster') && $user->isMaster()) {
            return true;
        }

        $valores = [];
        if (method_exists($user, 'getRawOriginal')) {
            $valores[] = $user->getRawOriginal('perfil');
        }
        $valores[] = $user->perfil ?? null;
        $valores[] = $user->access_level ?? null;

        foreach ($valores as $valor) {
            $perfil = function_exists('normalizarPerfil')
                ? normalizarPerfil($valor)
                : strtolower(trim((string) $valor));
            if (in_array($perfil, ['master', 'parceiro'], true)) {
                return true;
            }
        }

        return false;
    }

    private function negarAcesso(Request $request, string $mensagem): Response
    {
        if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $mensagem,
            ], 403);
        }

        abort(403, $mensagem);
    }
}