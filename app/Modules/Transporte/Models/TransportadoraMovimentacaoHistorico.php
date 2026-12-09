<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraMovimentacaoHistorico extends Model
{
    protected $table = 'transportadora_movimentacao_historico';

    /**
     * Origem lógica da consulta (historico|movimentacao). Não é coluna no banco.
     */
    public ?string $origem_consulta = null;

    protected $fillable = [
        'data',
        'descricao',
        'tipo_evento',
        'banco',
        'valor',
        'cc1',
        'cc2',
        'cc3',
    ];

    protected $casts = [
        'valor' => 'float',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if (array_key_exists('origem_consulta', $model->getAttributes())) {
                $model->offsetUnset('origem_consulta');
            }
        });
    }
}
