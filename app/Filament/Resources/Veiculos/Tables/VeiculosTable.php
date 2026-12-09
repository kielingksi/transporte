<?php

namespace App\Filament\Resources\Veiculos\Tables;

use App\Models\Veiculo;
use App\Support\Catalogo;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VeiculosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->formatStateUsing(fn (string $state, Veiculo $record) => $record->rotuloTipo())
                    ->searchable(),
                TextColumn::make('placa')
                    ->label('Placa')
                    ->searchable(),
                TextColumn::make('vinculo')
                    ->label('Vínculo')
                    ->formatStateUsing(fn (string $state) => Catalogo::vinculos()[$state] ?? $state),
                TextColumn::make('ativo')
                    ->label('Situação')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Ativo' : 'Desativado')
                    ->color(fn (bool $state): string => $state ? 'success' : 'danger')
                    ->description(fn (Veiculo $record): ?string => $record->ativo ? null : $record->motivo_inativo),
            ])
            ->recordActions([
                Action::make('desativar')
                    ->label('Desativar')
                    ->color('danger')
                    ->visible(fn (Veiculo $record): bool => $record->ativo)
                    ->modalHeading('Desativar veículo')
                    ->modalDescription('Informe o motivo. O veículo pode estar na oficina ou com outro problema que impeça o uso.')
                    ->modalSubmitActionLabel('Desativar')
                    ->schema([
                        Textarea::make('motivo')
                            ->label('Motivo')
                            ->required()
                            ->maxLength(200),
                    ])
                    ->action(function (Veiculo $record, array $data): void {
                        $record->update([
                            'ativo' => false,
                            'motivo_inativo' => $data['motivo'],
                        ]);
                    })
                    ->successNotificationTitle('Veículo desativado.'),
                Action::make('ativar')
                    ->label('Ativar')
                    ->color('success')
                    ->visible(fn (Veiculo $record): bool => ! $record->ativo)
                    ->requiresConfirmation()
                    ->modalHeading('Ativar veículo')
                    ->modalDescription('O veículo volta a poder ser escolhido nas rotas.')
                    ->modalSubmitActionLabel('Ativar')
                    ->action(function (Veiculo $record): void {
                        $record->update([
                            'ativo' => true,
                            'motivo_inativo' => null,
                        ]);
                    })
                    ->successNotificationTitle('Veículo ativado.'),
                EditAction::make(),
            ]);
    }
}
