<?php

use App\Core\Permissions\AccessLevel;
use Illuminate\Support\Facades\Cache;

if (!function_exists('normalizarPerfil')) {
    function normalizarPerfil($raw): ?string
    {
        if (is_object($raw) && isset($raw->value)) {
            $raw = $raw->value;
        }

        $raw = (string) $raw;
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $raw = preg_replace('/[\x{00A0}\x{2000}-\x{200B}\x{202F}\x{205F}\x{3000}]/u', ' ', $raw) ?? $raw;
        $raw = strtolower(trim($raw));

        return $raw !== '' ? $raw : null;
    }
}

if (!function_exists('perfilDoUsuario')) {
    function perfilDoUsuario($user = null): ?string
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return null;
        }

        $candidatos = [];
        if (method_exists($user, 'getRawOriginal')) {
            $candidatos[] = $user->getRawOriginal('perfil');
        }
        $attrs = method_exists($user, 'getAttributes') ? $user->getAttributes() : [];
        $candidatos[] = $attrs['perfil'] ?? null;
        $candidatos[] = $user->getAttribute('perfil') ?? null;
        $candidatos[] = $user->perfil ?? null;
        $candidatos[] = $attrs['access_level'] ?? null;
        $candidatos[] = $user->access_level ?? null;

        foreach ($candidatos as $candidato) {
            $perfil = normalizarPerfil($candidato);
            if ($perfil) {
                return $perfil;
            }
        }

        return null;
    }
}

if (!function_exists('usuarioEhMaster')) {
    function usuarioEhMaster($user = null): bool
    {
        return perfilDoUsuario($user) === 'master';
    }
}

if (!function_exists('usuarioTemAcessoTotal')) {
    function usuarioTemAcessoTotal($user = null): bool
    {
        $perfil = perfilDoUsuario($user);

        return $perfil !== null && in_array($perfil, AccessLevel::nomesComAcessoTotal(), true);
    }
}

if (!function_exists('hasPermission')) {
    function hasPermission($permission)
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        if (usuarioTemAcessoTotal($user)) {
            return true;
        }

        $perfil = perfilDoUsuario($user);

        if ($perfil === 'admin') {
            return in_array($permission, ['view_home'], true);
        }

        if (!$perfil) {
            return false;
        }

        $accessLevel = Cache::remember("access_level_{$perfil}", 3600, function () use ($perfil) {
            return AccessLevel::where('name', $perfil)
                ->where('is_active', true)
                ->first();
        });

        if (!$accessLevel) {
            return false;
        }

        return $accessLevel->hasPermission($permission);
    }
}

if (!function_exists('empresaIdDoPerfilLogado')) {
    /**
     * Empresa usada para filtrar registros do usuário logado.
     * Master: null, sem restrição. Demais perfis: a própria empresa, ou -1 se não houver.
     */
    function empresaIdDoPerfilLogado(): ?int
    {
        $user = auth()->user();
        if (!$user instanceof \App\Shared\Models\Colaborador) {
            return null;
        }

        if (usuarioEhMaster($user)) {
            return null;
        }

        return $user->id_empresa ? (int) $user->id_empresa : -1;
    }
}

if (!function_exists('canViewMenu')) {
    function canViewMenu($menu)
    {
        return hasPermission("view_{$menu}");
    }
}

if (!function_exists('canViewSubmenu')) {
    function canViewSubmenu($submenu)
    {
        return hasPermission("view_{$submenu}");
    }
}
