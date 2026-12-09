<?php

namespace App\Filament\Pages;

use App\Enums\Perfil;
use App\Filament\Acesso;
use App\Filament\PaginaEmbutida;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class Condutor extends PaginaEmbutida
{
    protected static ?string $navigationLabel = 'CNH e multas';

    protected static ?string $title = 'CNH e multas';

    protected static ?string $slug = 'operacao/condutor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|\UnitEnum|null $navigationGroup = 'Operação';

    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        return Acesso::permite(Perfil::Operacional);
    }

    protected function rotaEmbutida(): string
    {
        return 'condutor.index';
    }
}
