<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Telefone extends Model
{
    use HasFactory;

    protected $table = 'telecom_telefones';

    protected $fillable = [
        'id_empresa',
        'id_operadora',
        'id_conta',
        'numero_telefone',
        'chip',
        'id_plano',
        'id_cc1',
        'id_cc2',
        'id_cc3',
        'id_colaborador',
        'id_dependente',
        'id_tratamento',
        'status',
        'login_usuario',
        'contrato_oper',
    ];

    protected $casts = [
        'status' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relacionamentos
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa');
    }

    public function operadora()
    {
        return $this->belongsTo(Operadora::class, 'id_operadora');
    }

    public function conta()
    {
        return $this->belongsTo(Conta::class, 'id_conta');
    }

    public function plano()
    {
        return $this->belongsTo(Plano::class, 'id_plano');
    }

    public function centroCusto1()
    {
        return $this->belongsTo(CentroCustoTel::class, 'id_cc1');
    }

    public function centroCusto2()
    {
        return $this->belongsTo(CentroCustoTel::class, 'id_cc2');
    }

    public function centroCusto3()
    {
        return $this->belongsTo(CentroCustoTel::class, 'id_cc3');
    }

    public function colaborador()
    {
        return $this->belongsTo(Colaborador::class, 'id_colaborador');
    }

    // Regras de validação para criação
    public static function rules()
    {
        return [
            'id_empresa' => 'required',
            'id_operadora' => 'required',
            'id_conta' => 'required',
            'numero_telefone' => 'required',
            'status' => 'integer',
        ];
    }

    // Regras de validação para atualização
    public static function rulesUpdate($id)
    {
        return [
            'id_empresa' => 'required',
            'id_operadora' => 'required',
            'id_conta' => 'required',
            'numero_telefone' => 'required',
            'status' => 'integer',
        ];
    }

    // Mensagens de validação
    public static function messages()
    {
        return [
            'id_empresa.required' => 'A empresa é obrigatória.',
            'id_operadora.required' => 'A operadora é obrigatória.',
            'id_conta.required' => 'A conta é obrigatória.',
            'numero_telefone.required' => 'O número do telefone é obrigatório.',
            'status.integer' => 'O status deve ser um número inteiro.',
        ];
    }

    // Método para obter telefones ativos para select
    public static function getAtivosParaSelectNumero()
    {
        return self::where('status', true)
            ->orderBy('numero_telefone')
            ->get()
            ->mapWithKeys(function ($telefone) {
                return [$telefone->id => $telefone->numero_telefone];
            })
            ->toArray();
    }
}
