<?php

namespace App\Filament\Pages;

use App\Enums\Perfil;
use App\Filament\Acesso;
use App\Filament\PaginaEmbutida;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class Entregas extends PaginaEmbutida
{
    protected static ?string $navigationLabel = 'Minhas entregas';

    protected static ?string $title = 'Minhas entregas';

    protected static ?string $slug = 'operacao/entregas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static string|\UnitEnum|null $navigationGroup = 'Operação';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return Acesso::permite(Perfil::Motorista);
    }

    protected function rotaEmbutida(): string
    {
        return 'lancamentos.index';
    }
}
