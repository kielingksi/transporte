<?php

namespace App\Filament\Resources\Conferentes;

use App\Filament\Resources\Conferentes\Pages\CreateConferente;
use App\Filament\Resources\Conferentes\Pages\EditConferente;
use App\Filament\Resources\Conferentes\Pages\ListConferentes;
use App\Filament\Resources\Conferentes\Schemas\ConferenteForm;
use App\Filament\Resources\Conferentes\Tables\ConferentesTable;
use App\Models\Conferente;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ConferenteResource extends Resource
{
    protected static ?string $model = Conferente::class;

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
        return ConferenteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConferentesTable::configure($table);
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
            'index' => ListConferentes::route('/'),
            'create' => CreateConferente::route('/create'),
            'edit' => EditConferente::route('/{record}/edit'),
        ];
    }
}
