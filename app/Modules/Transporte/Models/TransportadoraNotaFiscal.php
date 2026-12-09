<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraNotaFiscal extends Model
{
    protected $table = 'transportadora_nota_fiscal';

    protected $fillable = [
        'numero_documento',
        'nome_prestador',
        'nome_tomador',
        'numero_documento_tomador',
        'grupo_economico',
        'numero_nfse',
        'data_emissao',
        'valor_total_nfse',
        'descricao',
    ];
}
