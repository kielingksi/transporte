<?php

namespace App\Filament\Pages;

use App\Enums\Perfil;
use App\Filament\Acesso;
use App\Filament\PaginaEmbutida;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class Pendencias extends PaginaEmbutida
{
    protected static ?string $navigationLabel = 'Pendências';

    protected static ?string $title = 'Pendências';

    protected static ?string $slug = 'operacao/pendencias';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'Operação';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return Acesso::permite(Perfil::Operacional);
    }

    protected function rotaEmbutida(): string
    {
        return 'pendencias.index';
    }
}
