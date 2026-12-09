<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraNomePrestador extends Model
{
    protected $table = 'transportadora_nome_prestador';

    protected $fillable = [
        'numero_documento_prestador',
        'nome_prestador',
    ];
}
