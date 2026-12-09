<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategoriaCC extends Model
{
    use HasFactory;

    protected $table = 'telecom_categoria_cc';

    protected $fillable = [
        'nivel_cc',
        'nome_categoria',
        'id_empresa',
        'status',
        'login_usuario',
    ];

    protected $casts = [
        'nivel_cc' => 'integer',
        'status' => 'boolean',
        'id_empresa' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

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

    // Relacionamento com centros de custo
    public function centrosCusto()
    {
        return $this->hasMany(\App\Modules\Administrativo\Models\CentroCustoTel::class, 'id_categoria');
    }

    // Método para obter categorias ativas para select
    public static function getAtivosParaSelectNome()
    {
        return self::where('status', true)
            ->with('empresa')
            ->orderBy('nome_categoria')
            ->get()
            ->mapWithKeys(function ($categoria) {
                return [$categoria->id => $categoria->empresa->nome_fantasia . ' - ' . $categoria->nome_categoria];
            })
            ->toArray();
    }

    // Método para obter opções de nível CC
    public static function getNiveisCC()
    {
        return [
            1 => 'C1',
            2 => 'C2',
            3 => 'C3'
        ];
    }

    // Método para obter o nome do nível CC
    public function getNivelCCNomeAttribute()
    {
        $niveis = self::getNiveisCC();
        return $niveis[$this->nivel_cc] ?? 'N/A';
    }

    // Regras de validação para criação
    public static function rules()
    {
        return [
            'nivel_cc' => 'required|integer|in:1,2,3',
            'nome_categoria' => 'required|string|max:255',
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'status' => 'boolean',
        ];
    }

    // Regras de validação para atualização
    public static function rulesUpdate($id)
    {
        return [
            'nivel_cc' => 'required|integer|in:1,2,3',
            'nome_categoria' => 'required|string|max:255|unique:telecom_categoria_cc,nome_categoria,' . $id . ',id,id_empresa,' . request('id_empresa'),
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'status' => 'boolean',
        ];
    }

    // Mensagens de validação
    public static function messages()
    {
        return [
            'nivel_cc.required' => 'O nível CC é obrigatório.',
            'nivel_cc.integer' => 'O nível CC deve ser um número inteiro.',
            'nivel_cc.in' => 'O nível CC deve ser 1 (C1), 2 (C2) ou 3 (C3).',
            'nome_categoria.required' => 'O nome da categoria é obrigatório.',
            'nome_categoria.max' => 'O nome da categoria não pode ter mais de 255 caracteres.',
            'nome_categoria.unique' => 'Já existe uma categoria com este nome para esta empresa.',
            'id_empresa.required' => 'A empresa é obrigatória.',
            'id_empresa.exists' => 'A empresa selecionada não existe.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
        ];
    }
}