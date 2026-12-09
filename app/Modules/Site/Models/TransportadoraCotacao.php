<?php

namespace App\Modules\Site\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraCotacao extends Model
{
    protected $table = 'transportadora_cotacao';

    protected $fillable = [
        'cnpj_remetente',
        'cnpj_destinatario',
        'cep_remetente',
        'cep_destinatario',
        'tipo_documento',
        'numero_documento',
        'valor_nfe',
        'volume',
        'comprimento',
        'largura',
        'altura',
        'peso',
        'cubagem',
        'nome_contato',
        'telefone_contato',
        'status',
        'transportadora',
        'detalhes',
        'data_coleta',
        'data_envio',
        'alterado_em',
        'alterado_login',
        'alterado_nome',
        'alterado_por',
    ];

    protected $casts = [
        'data_coleta' => 'date',
        'data_envio' => 'date',
        'alterado_em' => 'datetime',
    ];
}
