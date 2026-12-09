<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CentroCustoTel extends Model
{
    use HasFactory;

    protected $table = 'telecom_cc';

    protected $fillable = [
        'nome_cc',
        'id_categoria',
        'id_empresa',
        'status',
        'login_usuario',
    ];

    protected $casts = [
        'status' => 'boolean',
        'id_categoria' => 'integer',
        'id_empresa' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relacionamento com categoria
    public function categoria()
    {
        return $this->belongsTo(CategoriaCC::class, 'id_categoria');
    }

    // Relacionamento com empresa
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa');
    }

    // Relacionamento com usuário (opcional, baseado no login_usuario)
    public function usuario()
    {
        return $this->belongsTo(User::class, 'login_usuario', 'email');
    }

    public function telefonesCc1()
    {
        return $this->hasMany(Telefone::class, 'id_cc1');
    }

    public function telefonesCc2()
    {
        return $this->hasMany(Telefone::class, 'id_cc2');
    }

    public function telefonesCc3()
    {
        return $this->hasMany(Telefone::class, 'id_cc3');
    }

    // Método para obter centros de custo ativos para select
    public static function getAtivosParaSelectNome()
    {
        return self::where('status', true)
            ->with(['empresa', 'categoria'])
            ->orderBy('nome_cc')
            ->get()
            ->mapWithKeys(function ($cc) {
                return [$cc->id => $cc->empresa->nome_fantasia . ' - ' . $cc->categoria->nome_categoria . ' - ' . $cc->nome_cc];
            })
            ->toArray();
    }

    // Regras de validação para criação
    public static function rules()
    {
        return [
            'nome_cc' => 'required|string',
            'id_categoria' => 'required|exists:telecom_categoria_cc,id',
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'status' => 'boolean',
        ];
    }

    // Regras de validação para atualização
    public static function rulesUpdate($id)
    {
        return [
            'nome_cc' => 'required|string|unique:telecom_cc,nome_cc,' . $id . ',id,id_categoria,' . request('id_categoria') . ',id_empresa,' . request('id_empresa'),
            'id_categoria' => 'required|exists:telecom_categoria_cc,id',
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'status' => 'boolean',
        ];
    }

    // Mensagens de validação
    public static function messages()
    {
        return [
            'nome_cc.required' => 'O nome do centro de custo é obrigatório.',
            'nome_cc.unique' => 'Já existe um centro de custo com este nome para esta categoria e empresa.',
            'id_categoria.required' => 'A categoria é obrigatória.',
            'id_categoria.exists' => 'A categoria selecionada não existe.',
            'id_empresa.required' => 'A empresa é obrigatória.',
            'id_empresa.exists' => 'A empresa selecionada não existe.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
        ];
    }
}