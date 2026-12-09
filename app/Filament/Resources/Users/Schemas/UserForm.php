<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Perfil;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nome')
                    ->required()
                    ->maxLength(120),
                TextInput::make('email')
                    ->label('E-mail')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('password')
                    ->label('Senha')
                    ->password()
                    ->revealable()
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->minLength(6),
                Select::make('perfil')
                    ->label('Perfil')
                    ->options([
                        Perfil::Administrador->value => Perfil::Administrador->rotulo(),
                        Perfil::Operacional->value => Perfil::Operacional->rotulo(),
                        Perfil::Motorista->value => Perfil::Motorista->rotulo(),
                    ])
                    ->required()
                    ->live(),
                TextInput::make('telefone')
                    ->label('Telefone')
                    ->tel()
                    ->maxLength(20),
                DatePicker::make('cnh_validade')
                    ->label('Validade da CNH')
                    ->required(fn (Get $get): bool => $get('perfil') === Perfil::Motorista->value)
                    ->visible(fn (Get $get): bool => $get('perfil') === Perfil::Motorista->value),
                Toggle::make('ativo')
                    ->label('Ativo')
                    ->default(true),
            ]);
    }
}
