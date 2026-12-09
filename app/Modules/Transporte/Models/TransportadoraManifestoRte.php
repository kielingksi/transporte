<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraManifestoRte extends Model
{
    protected $table = 'transportadora_manifesto_rte';

    protected $fillable = [
        'data_chegada',
        'empresa',
        'numero_documento_tomador',
        'nr_ctrc',
        'nota',
        'tipo',
        'vol',
        'remetente',
        'coleta',
        'destinatario',
        'entrega',
        'peso',
        'valor_ctrc',
    ];

    protected $casts = [
        'data_chegada' => 'date',
        'peso' => 'decimal:2',
        'valor_ctrc' => 'decimal:2',
    ];
}
