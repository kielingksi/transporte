<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Memorando extends Model
{
    use HasFactory;

    protected $fillable = [
        'titulo',
        'conteudo',
        'id_empresa',
        'login_usuario',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relacionamento com empresa
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa');
    }

    // Regras de validação para criação
    public static function rules()
    {
        return [
            'titulo' => 'required|string|max:255',
            'conteudo' => 'required|string',
            'id_empresa' => 'nullable|exists:telecom_empresas,id',
            'status' => 'boolean',
        ];
    }

    // Regras de validação para atualização
    public static function rulesUpdate($id)
    {
        return [
            'titulo' => 'required|string|max:255',
            'conteudo' => 'required|string',
            'id_empresa' => 'nullable|exists:telecom_empresas,id',
            'status' => 'boolean',
        ];
    }

    // Mensagens de validação
    public static function messages()
    {
        return [
            'titulo.required' => 'O título é obrigatório.',
            'titulo.max' => 'O título deve ter no máximo 255 caracteres.',
            'conteudo.required' => 'O conteúdo é obrigatório.',
            'id_empresa.exists' => 'A empresa selecionada não existe.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
        ];
    }

    // Scope para memorandos ativos
    public function scopeAtivos($query)
    {
        return $query->where('status', true);
    }

    // Scope para memorandos por empresa
    public function scopePorEmpresa($query, $empresaId)
    {
        if ($empresaId) {
            return $query->where('id_empresa', $empresaId);
        }
        return $query;
    }
}
