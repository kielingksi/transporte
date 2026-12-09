<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Operadora extends Model
{
    use HasFactory;

    protected $table = 'telecom_operadoras';

    protected $fillable = [
        'nome_operadora',
        'status',
        'login_usuario',
    ];

    protected $casts = [
        'status' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relacionamento com usuário (opcional, baseado no login_usuario)
    public function usuario()
    {
        return $this->belongsTo(User::class, 'login_usuario', 'email');
    }

    public function contas()
    {
        return $this->hasMany(Conta::class, 'id_operadora');
    }

    // Método para obter operadoras ativas para select
    public static function getAtivosParaSelectNome()
    {
        return self::where('status', true)
            ->orderBy('nome_operadora')
            ->pluck('nome_operadora', 'id')
            ->toArray();
    }

    // Regras de validação para criação
    public static function rules()
    {
        return [
            'nome_operadora' => 'required|string|max:255|unique:telecom_operadoras,nome_operadora',
            'status' => 'boolean',
        ];
    }

    // Regras de validação para atualização
    public static function rulesUpdate($id)
    {
        return [
            'nome_operadora' => 'required|string|max:255|unique:telecom_operadoras,nome_operadora,' . $id,
            'status' => 'boolean',
        ];
    }

    // Mensagens de validação
    public static function messages()
    {
        return [
            'nome_operadora.required' => 'O nome da operadora é obrigatório.',
            'nome_operadora.max' => 'O nome da operadora não pode ter mais de 255 caracteres.',
            'nome_operadora.unique' => 'Esta operadora já está cadastrada.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
        ];
    }
}