<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plano extends Model
{
    use HasFactory;

    protected $table = 'telecom_planos';

    protected $fillable = [
        'nome_plano',
        'id_empresa',
        'status',
        'valor',
        'login_usuario',
        'numeros_telefone', // Adicionar campo para números de telefone
    ];

    protected $casts = [
        'status' => 'boolean',
        'id_empresa' => 'integer',
        'valor' => 'decimal:2',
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

    // Relacionamento com tipo de evento
    public function tipoEvento()
    {
        return $this->hasOne(TipoEventoTel::class, 'id_plano');
    }

    public function telefones()
    {
        return $this->hasMany(Telefone::class, 'id_plano');
    }

    // Método para obter planos ativos para select
    public static function getAtivosParaSelectNome()
    {
        return self::where('status', true)
            ->with(['empresa'])
            ->orderBy('nome_plano')
            ->get()
            ->mapWithKeys(function ($plano) {
                return [$plano->id => $plano->empresa->nome_fantasia . ' - ' . $plano->nome_plano];
            })
            ->toArray();
    }

    // Regras de validação para criação
    public static function rules()
    {
        return [
            'nome_plano' => 'required|string|max:255',
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'status' => 'boolean',
            'valor' => 'nullable|numeric|min:0',
            'numeros_telefone' => 'nullable|string', // Adicionar validação para números de telefone
        ];
    }

    // Regras de validação para atualização
    public static function rulesUpdate($id)
    {
        return [
            'nome_plano' => 'required|string|max:255|unique:telecom_planos,nome_plano,' . $id . ',id,id_empresa,' . request('id_empresa'),
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'status' => 'boolean',
            'valor' => 'nullable|numeric|min:0',
            'numeros_telefone' => 'nullable|string', // Adicionar validação para números de telefone
        ];
    }

    // Mensagens de validação
    public static function messages()
    {
        return [
            'nome_plano.required' => 'O nome do plano é obrigatório.',
            'nome_plano.max' => 'O nome do plano não pode ter mais de 255 caracteres.',
            'nome_plano.unique' => 'Já existe um plano com este nome para esta empresa.',
            'id_empresa.required' => 'A empresa é obrigatória.',
            'id_empresa.exists' => 'A empresa selecionada não existe.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
            'valor.numeric' => 'O valor deve ser um número.',
            'valor.min' => 'O valor não pode ser negativo.',
            'numeros_telefone.string' => 'Os números de telefone devem ser texto.',
        ];
    }
}