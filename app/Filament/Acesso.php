<?php

namespace App\Filament;

use App\Enums\Perfil;

class Acesso
{
    public static function permite(Perfil ...$perfis): bool
    {
        $usuario = auth()->user();

        return $usuario !== null && $usuario->permite(...$perfis);
    }
}
