<?php

namespace App\Modules\Transporte\Models;

use Illuminate\Database\Eloquent\Model;

class CadastroCnpjNacional extends Model
{
    protected $table = 'cadastro_cnpj_nacional';

    protected $primaryKey = 'cnpj';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'cnpj',
        'razao_social',
        'nome_fantasia',
        'situacao',
        'endereco',
        'bairro',
        'cep',
        'municipio',
        'uf',
        'telefone',
        'telefone_2',
        'email',
        'ibge',
    ];
};
