<?php

namespace App\Filament\Resources\Conferentes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ConferenteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('empresa_id')
                    ->required()
                    ->numeric(),
                TextInput::make('nome')
                    ->required(),
                TextInput::make('telefone')
                    ->tel(),
                Toggle::make('ativo')
                    ->required(),
            ]);
    }
}
