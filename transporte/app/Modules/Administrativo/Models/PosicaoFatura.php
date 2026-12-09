<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PosicaoFatura extends Model
{
    use HasFactory;

    protected $table = 'telecom_posicao_fatura';

    protected $fillable = [
        'nome_posicao_fatura',
        'nome_agrupador',
        'posicao',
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

    // Método para obter posições de fatura ativas para select
    public static function getAtivosParaSelectNome()
    {
        return self::where('status', true)
            ->orderBy('nome_agrupador')
            ->get()
            ->mapWithKeys(function ($posicaoFatura) {
                return [$posicaoFatura->id => $posicaoFatura->nome_agrupador . ' - ' . $posicaoFatura->posicao];
            })
            ->toArray();
    }

    // Regras de validação para criação
    public static function rules()
    {
        return [
            'nome_posicao_fatura' => 'required|string|max:255|unique:telecom_posicao_fatura,nome_posicao_fatura',
            'nome_agrupador' => 'required|string|max:255|unique:telecom_posicao_fatura,nome_agrupador',
            'posicao' => 'required|string|max:255',
            'status' => 'boolean',
        ];
    }

    // Regras de validação para atualização
    public static function rulesUpdate($id)
    {
        return [
            'nome_posicao_fatura' => 'required|string|max:255|unique:telecom_posicao_fatura,nome_posicao_fatura,' . $id,
            'nome_agrupador' => 'required|string|max:255|unique:telecom_posicao_fatura,nome_agrupador,' . $id,
            'posicao' => 'required|string|max:255',
            'status' => 'boolean',
        ];
    }

    // Mensagens de validação
    public static function messages()
    {
        return [
            'nome_posicao_fatura.required' => 'O nome da posição fatura é obrigatório.',
            'nome_posicao_fatura.max' => 'O nome da posição fatura não pode ter mais de 255 caracteres.',
            'nome_posicao_fatura.unique' => 'Já existe uma posição fatura com este nome.',
            'nome_agrupador.required' => 'O nome do agrupador é obrigatório.',
            'nome_agrupador.max' => 'O nome do agrupador não pode ter mais de 255 caracteres.',
            'nome_agrupador.unique' => 'Já existe um agrupador com este nome.',
            'posicao.required' => 'A posição é obrigatória.',
            'posicao.max' => 'A posição não pode ter mais de 255 caracteres.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
        ];
    }
}