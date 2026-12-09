<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraManifesto extends Model
{
    protected $table = 'transportadora_manifestos';

    protected $fillable = [
        'data',
        'data_chegada',
        'empresa',
        'numero_documento_tomador',
        'conhec',
        'orig',
        'remetente',
        'destinatario',
        'destino',
        'cubag',
        'frete',
        'vlr',
        'comissao',
        'servico',
        'vol',
        'vlr_2',
        'nota',
        'nota_2',
        'cf',
    ];

    protected $casts = [
        'data' => 'date',
        'data_chegada' => 'date',
        'vlr' => 'decimal:2',
        'comissao' => 'decimal:2',
        'vlr_2' => 'decimal:2',
    ];
}
