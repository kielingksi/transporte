<?php

namespace App\Modules\Administrativo\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Importacao extends Model
{
    use HasFactory;

    protected $table = 'telecom_tratar_importacao';

    protected $fillable = [
        // Campos do arquivo
        'tel',
        'secao',
        'periodo',
        'data',
        'hora',
        'origem_uf_destino',
        'numero',
        'duracao_quantidade',
        'tarifa',
        'valor',
        'valor_empresa',
        'valor_cobrado',
        'nome',
        'cc',
        'centro_custo2',
        'centro_custo3',
        'matricula',
        'sub_secao',
        'tipo_imposto',
        'descricao',
        'tipo_importacao',
        'tipo_processamento',
        'cargo',
        'nome_local_origem',
        'nome_local_destino',
        'codigo_local_origem',
        'codigo_local_destino',
        
        // Campos de relacionamento
        'id_empresa',
        'id_operadora',
        'id_conta',
        'data_vencimento',
        
        // Campos de auditoria
        'login_usuario',
        'login_alteracao',
    ];

    protected $casts = [
        'data_vencimento' => 'date',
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

    public function tipoEvento()
    {
        return $this->belongsTo(TipoEventoTel::class, 'secao', 'nome_evento');
    }

    // Regras de validação
    public static function rules()
    {
        return [
            'id_empresa' => 'required|exists:telecom_empresas,id',
            'id_operadora' => 'required|exists:telecom_operadoras,id',
            'id_conta' => 'required|exists:telecom_contas,id',
            'data_vencimento' => 'required|date',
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
            'id_conta.required' => 'A conta é obrigatória.',
            'id_conta.exists' => 'A conta selecionada não existe.',
            'data_vencimento.required' => 'A data de vencimento é obrigatória.',
            'data_vencimento.date' => 'A data de vencimento deve ser uma data válida.',
        ];
    }

    // Scope para agrupamentos
    public function scopeGroupByEmpresaOperadoraConta($query)
    {
        return $query->selectRaw('
            id_empresa,
            id_operadora,
            id_conta,
            data_vencimento,
            COUNT(*) as total_registros,
            SUM(CAST(valor AS DECIMAL(10,2))) as soma_valores
        ')
        ->groupBy('id_empresa', 'id_operadora', 'id_conta', 'data_vencimento')
        ->with(['empresa', 'operadora', 'conta'])
        ->orderBy('id_empresa')
        ->orderBy('id_operadora')
        ->orderBy('id_conta');
    }

    // Método para processar linha do arquivo - aceita qualquer formato
    public static function processarLinha($linha, $id_empresa, $id_operadora, $id_conta, $data_vencimento)
    {
        // Dividir por ponto e vírgula
        $campos = explode(';', $linha);
        
        // Processar campo secao para extrair periodo
        $secaoOriginal = isset($campos[1]) ? trim($campos[1]) : null;
        $secaoProcessada = $secaoOriginal;
        $periodo = null;
        
        if ($secaoOriginal && strpos($secaoOriginal, ':') !== false) {
            $partes = explode(':', $secaoOriginal, 2);
            $secaoProcessada = trim($partes[0]);
            $possivelPeriodo = trim($partes[1]);
            
            // Verificar se a parte após ":" é uma data
            if (self::isValidDate($possivelPeriodo)) {
                $periodo = $possivelPeriodo;
            }
        }
        
        // Obter nome da conta para preencher campo tel se necessário
        $conta = \App\Modules\Administrativo\Models\Conta::find($id_conta);
        $nomeConta = $conta ? $conta->nome_conta : 'CONTA';
        
        // Processar campo tel - se estiver vazio ou nulo, usar "C-" + nome da conta
        $telOriginal = isset($campos[0]) ? trim($campos[0]) : null;
        $telProcessado = $telOriginal;
        
        // Limpar campo tel: remover espaços, traços e caracteres não numéricos
        if (!empty($telProcessado)) {
            $telProcessado = preg_replace('/[^0-9]/', '', $telProcessado);
        }
        
        if (empty($telProcessado) || $telProcessado === '' || $telProcessado === null) {
            $telProcessado = 'C-' . $nomeConta;
        }
        
        // Processar campos nome e centros de custo - preencher com "1" se vazios
        $nomeProcessado = isset($campos[10]) ? trim($campos[10]) : null;
        if (empty($nomeProcessado) || $nomeProcessado === '' || $nomeProcessado === null) {
            $nomeProcessado = '1';
        }
        
        $ccProcessado = isset($campos[11]) ? trim($campos[11]) : null;
        if (empty($ccProcessado) || $ccProcessado === '' || $ccProcessado === null) {
            $ccProcessado = '1';
        }
        
        $centroCusto2Processado = isset($campos[12]) ? trim($campos[12]) : null;
        if (empty($centroCusto2Processado) || $centroCusto2Processado === '' || $centroCusto2Processado === null) {
            $centroCusto2Processado = '1';
        }
        
        $centroCusto3Processado = isset($campos[13]) ? trim($campos[13]) : null;
        if (empty($centroCusto3Processado) || $centroCusto3Processado === '' || $centroCusto3Processado === null) {
            $centroCusto3Processado = '1';
        }
        
        // Mapear campos - aceita qualquer número de campos
        $dados = [
            'tel' => $telProcessado,
            'secao' => $secaoProcessada,
            'periodo' => $periodo,
            'data' => isset($campos[2]) ? trim($campos[2]) : null,
            'hora' => isset($campos[3]) ? trim($campos[3]) : null,
            'origem_uf_destino' => isset($campos[4]) ? trim($campos[4]) : null,
            'numero' => isset($campos[5]) ? trim($campos[5]) : null,
            'duracao_quantidade' => isset($campos[6]) ? trim($campos[6]) : null,
            'tarifa' => isset($campos[7]) ? trim($campos[7]) : null,
            'valor' => isset($campos[8]) ? trim($campos[8]) : null,
            'valor_empresa' => isset($campos[8]) ? trim($campos[8]) : null, // Mesmo valor do campo valor
            'valor_cobrado' => isset($campos[9]) ? trim($campos[9]) : null,
            'nome' => $nomeProcessado,
            'cc' => $ccProcessado,
            'centro_custo2' => $centroCusto2Processado,
            'centro_custo3' => $centroCusto3Processado,
            'matricula' => isset($campos[14]) ? trim($campos[14]) : null,
            'sub_secao' => isset($campos[15]) ? trim($campos[15]) : null,
            'tipo_imposto' => isset($campos[16]) ? trim($campos[16]) : null,
            'descricao' => isset($campos[17]) ? trim($campos[17]) : null,
            'cargo' => isset($campos[18]) ? trim($campos[18]) : null,
            'nome_local_origem' => isset($campos[19]) ? trim($campos[19]) : null,
            'nome_local_destino' => isset($campos[20]) ? trim($campos[20]) : null,
            'codigo_local_origem' => isset($campos[21]) ? trim($campos[21]) : null,
            'codigo_local_destino' => isset($campos[22]) ? trim($campos[22]) : null,
            
            // Campos obrigatórios do sistema
            'id_empresa' => $id_empresa,
            'id_operadora' => $id_operadora,
            'id_conta' => $id_conta,
            'data_vencimento' => $data_vencimento,
            'login_usuario' => Auth::user()->email,
            'login_alteracao' => Auth::user()->email,
        ];

        return $dados;
    }

    /**
     * Processa uma linha do arquivo Vivo Tabulador
     * Formato: Tel;Tipo;Data;Hora;Origem(UF)-Destino;Numero;Duração/Quantidade;Tarifa;Valor;Valor Cobrado;Nome;CC;Matrícula;Descrição;inicio_servico;fim_servico
     */
    public static function processarLinhaVivo($linha, $id_empresa, $id_operadora, $id_conta, $data_vencimento)
    {
        // Dividir por ponto e vírgula
        $campos = explode(';', $linha);
        
        // Obter nome da conta para preencher campo tel se necessário
        $conta = \App\Modules\Administrativo\Models\Conta::find($id_conta);
        $nomeConta = $conta ? $conta->nome_conta : 'CONTA';
        
        // Processar campo tel - se estiver vazio ou nulo, usar "C-" + nome da conta
        $telOriginal = isset($campos[0]) ? trim($campos[0]) : null;
        $telProcessado = $telOriginal;
        
        // Limpar campo tel: remover espaços, traços e caracteres não numéricos
        if (!empty($telProcessado)) {
            $telProcessado = preg_replace('/[^0-9]/', '', $telProcessado);
        }
        
        if (empty($telProcessado) || $telProcessado === '' || $telProcessado === null) {
            $telProcessado = 'C-' . $nomeConta;
        }
        
        // Processar campos nome e centros de custo - preencher com "1" se vazios
        $nomeProcessado = isset($campos[10]) ? trim($campos[10]) : null;
        if (empty($nomeProcessado) || $nomeProcessado === '' || $nomeProcessado === null) {
            $nomeProcessado = '1';
        }
        
        $ccProcessado = isset($campos[11]) ? trim($campos[11]) : null;
        if (empty($ccProcessado) || $ccProcessado === '' || $ccProcessado === null) {
            $ccProcessado = '1';
        }
        
        // Concatenar inicio_servico e fim_servico para o campo periodo
        $inicioServico = isset($campos[14]) ? trim($campos[14]) : '';
        $fimServico = isset($campos[15]) ? trim($campos[15]) : '';
        $periodo = '';
        
        if (!empty($inicioServico) && !empty($fimServico)) {
            $periodo = $inicioServico . ' - ' . $fimServico;
        } elseif (!empty($inicioServico)) {
            $periodo = $inicioServico;
        } elseif (!empty($fimServico)) {
            $periodo = $fimServico;
        }
        
        // Mapear campos conforme especificado
        $dados = [
            'tel' => $telProcessado,
            'secao' => isset($campos[1]) ? trim($campos[1]) : null, // Tipo
            'periodo' => $periodo, // inicio_servico + fim_servico concatenados
            'data' => isset($campos[2]) ? trim($campos[2]) : null,
            'hora' => isset($campos[3]) ? trim($campos[3]) : null,
            'origem_uf_destino' => isset($campos[4]) ? trim($campos[4]) : null,
            'numero' => isset($campos[5]) ? trim($campos[5]) : null,
            'duracao_quantidade' => isset($campos[6]) ? trim($campos[6]) : null,
            'tarifa' => isset($campos[7]) ? trim($campos[7]) : null,
            'valor' => isset($campos[8]) ? trim($campos[8]) : null,
            'valor_empresa' => isset($campos[8]) ? trim($campos[8]) : null, // Mesmo valor do campo valor
            'valor_cobrado' => isset($campos[9]) ? trim($campos[9]) : null,
            'nome' => $nomeProcessado,
            'cc' => $ccProcessado,
            'centro_custo2' => '1', // Preencher com "1" conforme regra
            'centro_custo3' => '1', // Preencher com "1" conforme regra
            'matricula' => isset($campos[12]) ? trim($campos[12]) : null,
            'descricao' => isset($campos[13]) ? trim($campos[13]) : null,
            
            // Campos de relacionamento
            'id_empresa' => $id_empresa,
            'id_operadora' => $id_operadora,
            'id_conta' => $id_conta,
            'data_vencimento' => $data_vencimento,
            
            // Campos de auditoria
            'login_usuario' => Auth::user() ? Auth::user()->name : 'Sistema',
            'login_alteracao' => Auth::user() ? Auth::user()->name : 'Sistema',
        ];

        return $dados;
    }

    // Método para verificar se a linha é o cabeçalho - aceita qualquer linha com ponto e vírgula
    public static function isHeaderLine($linha)
    {
        // Aceita qualquer linha que contenha ponto e vírgula
        return strpos($linha, ';') !== false;
    }

    // Método para verificar se uma string é uma data válida
    private static function isValidDate($value)
    {
        if (empty($value)) {
            return false;
        }
        
        // Formatos de data comuns
        $formats = [
            'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y', 'd-m-y', 'd.m.y',
            'Y-m-d', 'Y/m/d', 'Y.m.d', 'y-m-d', 'y/m/d', 'y.m.d',
            'm/d/Y', 'm-d-Y', 'm.d.Y', 'm/d/y', 'm-d-y', 'm.d.y'
        ];
        
        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date !== false && $date->format($format) === $value) {
                return true;
            }
        }
        
        return false;
    }

    // Boot method para preencher login_alteracao automaticamente
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->login_usuario = Auth::user()->email;
            $model->login_alteracao = Auth::user()->email;
        });
        
        static::updating(function ($model) {
            $model->login_alteracao = Auth::user()->email;
        });
    }

}
