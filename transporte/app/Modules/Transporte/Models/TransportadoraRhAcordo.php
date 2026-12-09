<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraRhAcordo extends Model
{
    protected $table = 'transportadora_rh_acordos';

    protected $fillable = [
        'reclamante_nome',
        'reclamante_cpf',
        'numero_processo',
        'dia_vencimento',
        'dia_prorrogacao',
        'dia',
        'mes',
        'ano',
    ];
}
