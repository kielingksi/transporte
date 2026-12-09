<?php

namespace App\Filament\Pages;

use App\Enums\Perfil;
use App\Filament\Acesso;
use App\Filament\PaginaEmbutida;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class Rotas extends PaginaEmbutida
{
    protected static ?string $navigationLabel = 'Rotas';

    protected static ?string $title = 'Rotas';

    protected static ?string $slug = 'operacao/rotas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|\UnitEnum|null $navigationGroup = 'Operação';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return Acesso::permite(Perfil::Administrador, Perfil::Operacional);
    }

    protected function rotaEmbutida(): string
    {
        return 'rotas.index';
    }
}
