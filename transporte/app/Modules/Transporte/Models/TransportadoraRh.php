<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class TransportadoraRh extends Model
{
    protected $table = 'transportadora_rh';

    protected $fillable = [
        'nome_completo',
        'endereco',
        'telefone_contato',
        'cpf',
        'id_empresa',
        'rg',
        'tipo_pessoa',
        'cnpj',
        'banco',
        'agencia',
        'conta',
        'pix',
        'funcao',
        'veiculo',
        'perfil',
        'senha',
        'valor_diaria',
        'data_contratacao',
        'obrigacoes',
    ];

    protected $hidden = [
        'senha',
    ];

    protected $casts = [
        'valor_diaria' => 'float',
        'data_contratacao' => 'date',
    ];
}
