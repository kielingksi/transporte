<?php

namespace App\Filament\Pages;

use App\Enums\Perfil;
use App\Filament\Acesso;
use App\Filament\PaginaEmbutida;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class Colaboradores extends PaginaEmbutida
{
    protected static ?string $navigationLabel = 'Colaboradores';

    protected static ?string $title = 'Colaboradores';

    protected static ?string $slug = 'colaboradores';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Cadastros';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return Acesso::permite(Perfil::Administrador);
    }

    protected function rotaEmbutida(): string
    {
        return 'usuarios.index';
    }
}
