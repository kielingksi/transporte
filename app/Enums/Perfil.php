<?php

namespace App\Enums;

enum Perfil: string
{
    case Plataforma = 'plataforma';
    case Administrador = 'administrador';
    case Operacional = 'operacional';
    case Motorista = 'motorista';

    public function rotulo(): string
    {
        return match ($this) {
            self::Plataforma => 'Plataforma',
            self::Administrador => 'Administrador',
            self::Operacional => 'Operacional',
            self::Motorista => 'Motorista',
        };
    }
}
