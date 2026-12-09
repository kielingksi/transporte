<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Conta extends Model
{
    use HasFactory;

    protected $table = 'telecom_contas';

    protected $fillable = [
        'id_empresa',
        'id_operadora',
        'nome_conta',
        'agrupador_conta',
        'status',
        'login_usuario',
    ];

    protected $casts = [
        'status' => 'boolean',
        'id_empresa' => 'integer',
        'id_operadora' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relacionamento com empresa
    public function empresa()
    {
        return $this->belongsTo(Empresa::class, 'id_empresa');
    }

    // Relacionamento com operadora
    public function operadora()
    {
        return $this->belongsTo(Operadora::class, 'id_operadora');
    }

    public function telefones()
    {
        return $this->hasMany(Telefone::class, 'id_conta');
    }

    // Relacionamento com usuário (opcional, baseado no login_usuario)
    public function usuario()
    {
        return $this->belongsTo(User::class, 'login_usuario', 'email');
    }

    // Método para obter contas ativas para select
    public static function getAtivosParaSelectNome()
    {
        return self::where('status', true)
            ->with(['empresa', 'operadora'])
            ->orderBy('nome_conta')
            ->get()
            ->mapWithKeys(function ($conta) {
                return [$conta->id => $conta->empresa->nome_fantasia . ' - ' . $conta->operadora->nome_operadora . ' - ' . $conta->nome_conta];
            })
            ->toArray();
    }

    public static function regraNomeContaUnico(?int $ignorarId = null): array
    {
        $unico = Rule::unique('telecom_contas', 'nome_conta')
            ->where('id_empresa', request('id_empresa'))
            ->where('id_operadora', request('id_operadora'));

        if ($ignorarId) {
            $unico->ignore($ignorarId);
        }

        return [
            'required',
            'string',
            'max:255',
            $unico,
        ];
    }

    // Regras de validação para criação
    public static function rules()
    {
        return [
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'id_operadora' => 'required|exists:telecom_operadoras,id',
            'nome_conta' => self::regraNomeContaUnico(),
            'agrupador_conta' => 'nullable|string|max:255',
            'status' => 'boolean',
        ];
    }

    // Regras de validação para atualização
    public static function rulesUpdate($id)
    {
        return [
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'id_operadora' => 'required|exists:telecom_operadoras,id',
            'nome_conta' => self::regraNomeContaUnico((int) $id),
            'agrupador_conta' => 'nullable|string|max:255',
            'status' => 'boolean',
        ];
    }

    // Mensagens de validação
    public static function messages()
    {
        return [
            'id_empresa.required' => 'A empresa é obrigatória.',
            'id_empresa.exists' => 'A empresa selecionada não existe.',
            'id_operadora.required' => 'A operadora é obrigatória.',
            'id_operadora.exists' => 'A operadora selecionada não existe.',
            'nome_conta.required' => 'O nome da conta é obrigatório.',
            'nome_conta.max' => 'O nome da conta não pode ter mais de 255 caracteres.',
            'nome_conta.unique' => 'Já existe uma conta com este nome para esta empresa e operadora.',
            'status.boolean' => 'O status deve ser verdadeiro ou falso.',
        ];
    }
}