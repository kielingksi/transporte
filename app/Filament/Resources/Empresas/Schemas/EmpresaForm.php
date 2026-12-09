<?php

namespace App\Filament\Resources\Empresas\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EmpresaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nome')
                    ->label('Nome')
                    ->required()
                    ->maxLength(120),
                TextInput::make('documento')
                    ->label('Documento')
                    ->maxLength(20),
                TextInput::make('endereco')
                    ->label('Endereço')
                    ->helperText('Este endereço é o ponto de partida das rotas.')
                    ->required()
                    ->maxLength(180),
                Toggle::make('ativa')
                    ->label('Ativa')
                    ->default(true),
            ]);
    }
}
