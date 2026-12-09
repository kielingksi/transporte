<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraNomeTomador extends Model
{
    protected $table = 'transportadora_nome_tomador';

    protected $fillable = [
        'numero_documento_tomador',
        'nome_tomador',
        'sigla',
        'grupo_economico',
    ];
}
