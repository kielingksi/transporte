<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\Perfil;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable(),
                TextColumn::make('perfil')
                    ->label('Perfil')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state instanceof Perfil ? $state->rotulo() : (string) $state),
                TextColumn::make('telefone')
                    ->label('Telefone'),
                TextColumn::make('cnh_validade')
                    ->label('CNH')
                    ->date('d/m/Y'),
                IconColumn::make('ativo')
                    ->label('Ativo')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
