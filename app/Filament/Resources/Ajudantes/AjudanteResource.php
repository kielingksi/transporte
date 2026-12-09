<?php

namespace App\Filament\Resources\Ajudantes;

use App\Filament\Resources\Ajudantes\Pages\CreateAjudante;
use App\Filament\Resources\Ajudantes\Pages\EditAjudante;
use App\Filament\Resources\Ajudantes\Pages\ListAjudantes;
use App\Filament\Resources\Ajudantes\Schemas\AjudanteForm;
use App\Filament\Resources\Ajudantes\Tables\AjudantesTable;
use App\Models\Ajudante;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AjudanteResource extends Resource
{
    protected static ?string $model = Ajudante::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function canAccess(): bool
    {
        return false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return AjudanteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AjudantesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAjudantes::route('/'),
            'create' => CreateAjudante::route('/create'),
            'edit' => EditAjudante::route('/{record}/edit'),
        ];
    }
}
