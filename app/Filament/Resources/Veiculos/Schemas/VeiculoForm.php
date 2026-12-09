<?php

namespace App\Filament\Resources\Veiculos\Schemas;

use App\Models\TipoVeiculo;
use App\Support\Catalogo;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class VeiculoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tipo')
                    ->label('Tipo')
                    ->options(fn (): array => TipoVeiculo::opcoes())
                    ->searchable()
                    ->native(false)
                    ->required()
                    ->createOptionForm([
                        TextInput::make('nome')
                            ->label('Tipo')
                            ->required()
                            ->maxLength(60),
                    ])
                    ->createOptionUsing(fn (array $data): string => TipoVeiculo::incluir($data['nome']))
                    ->createOptionAction(fn (Action $action) => $action
                        ->label('Incluir tipo')
                        ->modalHeading('Incluir tipo de veículo')
                        ->modalSubmitActionLabel('Incluir')),
                TextInput::make('placa')
                    ->label('Placa')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set) => $set(
                        'placa',
                        strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $state))
                    ))
                    ->unique(
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('empresa_id', auth()->user()->empresa_id),
                        ignoreRecord: true,
                    )
                    ->rule(function () {
                        return function (string $attribute, $value, $fail) {
                            $placa = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $value));
                            if (! preg_match('/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/', $placa)) {
                                $fail('Placa inválida. Use o padrão antigo ou o Mercosul, sem hífen.');
                            }
                        };
                    }),
                Select::make('vinculo')
                    ->label('Vínculo')
                    ->options(Catalogo::vinculos())
                    ->required(),
                Toggle::make('ativo')
                    ->label('Ativo')
                    ->default(true)
                    ->live()
                    ->hiddenOn('create'),
                Textarea::make('motivo_inativo')
                    ->label('Motivo da desativação')
                    ->helperText('Oficina, manutenção ou outro problema que impeça o uso.')
                    ->required(fn (Get $get): bool => $get('ativo') === false)
                    ->visible(fn (Get $get): bool => $get('ativo') === false)
                    ->maxLength(200),
            ]);
    }
}
