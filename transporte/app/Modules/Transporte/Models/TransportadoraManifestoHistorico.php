<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraManifestoHistorico extends Model
{
    protected $table = 'transportadora_manifesto_historico';

    protected $fillable = [
        'data_chegada',
        'empresa',
        'remetente',
        'destinatario',
        'destino',
        'nota_fiscal',
        'numero_ctrc',
        'peso',
        'volume',
        'valor_frete',
    ];

    protected $casts = [
        'data_chegada' => 'date',
        'peso' => 'decimal:2',
        'valor_frete' => 'decimal:2',
    ];
}
