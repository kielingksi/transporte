<?php

namespace App\Modules\Transporte\Controllers;

use App\Http\Controllers\Controller;

use App\Modules\Transporte\Models\TransportadoraRh;
use App\Modules\Transporte\Models\TransportadoraRhArquivo;
use App\Shared\Models\Colaborador;
use App\Shared\Models\Empresa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TransportadoraRhController extends Controller
{
    private const TIPO_PF = 'pf';
    private const TIPO_MEI = 'mei';

    private const FUNCOES = [
        'auxiliar_carga' => 'Auxiliar de carga',
        'conferente' => 'Conferente',
        'motorista' => 'Motorista',
        'gestor_unidade' => 'Gestor Unidade',
        'administrativo' => 'Administrativo',
    ];

    public function listar(): JsonResponse
    {
        if (!$this->tabelaExiste()) {
            return response()->json(['success' => true, 'dados' => []]);
        }

        $dados = TransportadoraRh::query()
            ->orderBy('nome_completo')
            ->get()
            ->map(fn (TransportadoraRh $item) => $this->serializar($item))
            ->values();

        return response()->json([
            'success' => true,
            'dados' => $dados,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (!$this->tabelaExiste()) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de RH ainda não existe. Execute as migrations.',
            ], 422);
        }

        $validado = $this->validar($request);
        if ($validado instanceof JsonResponse) {
            return $validado;
        }

        $item = new TransportadoraRh();
        $this->preencher($item, $validado);
        $item->save();
        $this->sincronizarAcesso($item);

        return response()->json([
            'success' => true,
            'message' => 'Colaborador cadastrado com sucesso.',
            'dados' => $this->serializar($item->fresh() ?: $item),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = $this->localizar($id);
        if ($item === null) {
            return response()->json([
                'success' => false,
                'message' => 'Colaborador não encontrado.',
            ], 404);
        }

        $validado = $this->validar($request);
        if ($validado instanceof JsonResponse) {
            return $validado;
        }

        $this->preencher($item, $validado);
        $item->save();
        $this->sincronizarAcesso($item);

        return response()->json([
            'success' => true,
            'message' => 'Colaborador atualizado com sucesso.',
            'dados' => $this->serializar($item->fresh() ?: $item),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $item = $this->localizar($id);
        if ($item === null) {
            return response()->json([
                'success' => false,
                'message' => 'Colaborador não encontrado.',
            ], 404);
        }

        $this->apagarArquivosDisco($item);
        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Colaborador excluído com sucesso.',
        ]);
    }

    public function arquivos(int $id): JsonResponse
    {
        $item = $this->localizar($id);
        if ($item === null) {
            return response()->json([
                'success' => false,
                'message' => 'Colaborador não encontrado.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'dados' => $this->serializarArquivos($item),
        ]);
    }

    public function vincularArquivo(Request $request, int $id): JsonResponse
    {
        $item = $this->localizar($id);
        if ($item === null) {
            return response()->json([
                'success' => false,
                'message' => 'Colaborador não encontrado.',
            ], 404);
        }
        if (!Schema::hasTable('transportadora_rh_arquivos')) {
            return response()->json([
                'success' => false,
                'message' => 'A tabela de arquivos do RH ainda não existe. Execute as migrations.',
            ], 422);
        }

        $request->validate([
            'arquivo' => 'required|file|max:15360',
        ]);

        $arquivo = $request->file('arquivo');
        if ($arquivo === null || !$arquivo->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'Não foi possível ler o arquivo enviado.',
            ], 422);
        }

        $extensao = strtolower((string) $arquivo->getClientOriginalExtension());
        $mime = strtolower((string) $arquivo->getMimeType());
        $permitidos = [
            'pdf' => ['application/pdf'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'bmp' => ['image/bmp', 'image/x-ms-bmp'],
        ];
        if (!isset($permitidos[$extensao]) || !in_array($mime, $permitidos[$extensao], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Vincule apenas PDF ou imagem (JPG, PNG, GIF, WEBP ou BMP).',
            ], 422);
        }

        $nomeOriginal = trim((string) $arquivo->getClientOriginalName());
        $nomeOriginal = $nomeOriginal !== '' ? $nomeOriginal : ('arquivo.' . $extensao);
        $nomeOriginal = mb_substr($nomeOriginal, 0, 255);
        $nomeSalvo = Str::uuid()->toString() . '.' . $extensao;
        $caminho = $arquivo->storeAs('rh-colaboradores/' . $item->id, $nomeSalvo, 'local');
        if ($caminho === false) {
            return response()->json([
                'success' => false,
                'message' => 'Não foi possível guardar o arquivo.',
            ], 500);
        }

        TransportadoraRhArquivo::query()->create([
            'transportadora_rh_id' => $item->id,
            'nome_original' => $nomeOriginal,
            'caminho' => $caminho,
            'mime' => $mime,
            'tamanho' => (int) $arquivo->getSize(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Arquivo vinculado.',
            'dados' => $this->serializarArquivos($item),
        ]);
    }

    public function verArquivo(int $id, int $arquivo): BinaryFileResponse|JsonResponse
    {
        $registro = $this->localizarArquivo($id, $arquivo);
        if ($registro === null || !Storage::disk('local')->exists($registro->caminho)) {
            return response()->json([
                'success' => false,
                'message' => 'Arquivo não encontrado.',
            ], 404);
        }

        $nome = str_replace(['"', "\r", "\n"], '', (string) $registro->nome_original);

        return response()->file(Storage::disk('local')->path($registro->caminho), [
            'Content-Type' => $registro->mime,
            'Content-Disposition' => 'inline; filename="' . $nome . '"',
        ]);
    }

    public function excluirArquivo(int $id, int $arquivo): JsonResponse
    {
        $item = $this->localizar($id);
        $registro = $this->localizarArquivo($id, $arquivo);
        if ($item === null || $registro === null) {
            return response()->json([
                'success' => false,
                'message' => 'Arquivo não encontrado.',
            ], 404);
        }

        if (Storage::disk('local')->exists($registro->caminho)) {
            Storage::disk('local')->delete($registro->caminho);
        }
        $registro->delete();

        return response()->json([
            'success' => true,
            'message' => 'Arquivo removido.',
            'dados' => $this->serializarArquivos($item),
        ]);
    }

    private function tabelaExiste(): bool
    {
        return Schema::hasTable('transportadora_rh');
    }

    private function localizar(int $id): ?TransportadoraRh
    {
        if (!$this->tabelaExiste()) {
            return null;
        }

        return TransportadoraRh::query()->find($id);
    }

    /**
     * @return array<string, mixed>|JsonResponse
     */
    private function validar(Request $request)
    {
        $validado = $request->validate([
            'nome_completo' => 'required|string|max:255',
            'endereco' => 'nullable|string|max:255',
            'telefone_contato' => 'nullable|string|max:20',
            'cpf' => 'required|string|max:20',
            'rg' => 'nullable|string|max:30',
            'tipo_pessoa' => 'required|string|in:pf,mei',
            'cnpj' => 'nullable|string|max:20',
            'banco' => 'nullable|string|max:255',
            'agencia' => 'nullable|string|max:20',
            'conta' => 'nullable|string|max:30',
            'pix' => 'nullable|string|max:255',
            'funcao' => 'required|string|in:' . implode(',', array_keys(self::FUNCOES)),
            'perfil' => 'nullable|string|in:master,parceiro,empresa,admin,user',
            'senha' => 'nullable|string|max:255',
            'id_empresa' => 'nullable|integer',
            'valor_diaria' => 'required|string|max:255',
            'data_contratacao' => 'required|date',
            'obrigacoes' => 'nullable|string|max:4000',
        ]);

        $cpf = $this->somenteDigitos((string) $validado['cpf']);
        if (strlen($cpf) !== 11) {
            return response()->json([
                'success' => false,
                'message' => 'Informe um CPF válido com 11 dígitos.',
            ], 422);
        }

        $tipo = strtolower(trim((string) $validado['tipo_pessoa'])) === self::TIPO_MEI
            ? self::TIPO_MEI
            : self::TIPO_PF;
        $cnpj = $this->somenteDigitos((string) ($validado['cnpj'] ?? ''));
        if ($tipo === self::TIPO_MEI && strlen($cnpj) !== 14) {
            return response()->json([
                'success' => false,
                'message' => 'Para MEI informe um CNPJ válido com 14 dígitos.',
            ], 422);
        }
        if ($tipo === self::TIPO_PF) {
            $cnpj = '';
        }

        $empresaId = ! empty($validado['id_empresa']) ? (int) $validado['id_empresa'] : null;
        if ($empresaId !== null && ! Empresa::query()->whereKey($empresaId)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Selecione uma empresa cadastrada.',
            ], 422);
        }

        $valor = $this->converterValor($validado['valor_diaria']);
        if ($valor === null || $valor <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Informe o valor da diária.',
            ], 422);
        }

        $dados = [
            'nome_completo' => trim((string) $validado['nome_completo']),
            'endereco' => trim((string) ($validado['endereco'] ?? '')) ?: null,
            'telefone_contato' => trim((string) ($validado['telefone_contato'] ?? '')) ?: null,
            'cpf' => $cpf,
            'id_empresa' => $empresaId,
            'rg' => trim((string) ($validado['rg'] ?? '')) ?: null,
            'tipo_pessoa' => $tipo,
            'cnpj' => $cnpj !== '' ? $cnpj : null,
            'banco' => trim((string) ($validado['banco'] ?? '')) ?: null,
            'agencia' => trim((string) ($validado['agencia'] ?? '')) ?: null,
            'conta' => trim((string) ($validado['conta'] ?? '')) ?: null,
            'pix' => trim((string) ($validado['pix'] ?? '')) ?: null,
            'funcao' => (string) $validado['funcao'],
            'perfil' => trim((string) ($validado['perfil'] ?? '')) ?: null,
            'valor_diaria' => $valor,
            'data_contratacao' => $validado['data_contratacao'],
            'obrigacoes' => trim((string) ($validado['obrigacoes'] ?? '')) ?: null,
        ];

        $senha = $this->senhaVisivel($validado['senha'] ?? null);
        if ($senha !== '') {
            $dados['senha'] = $senha;
        }

        return $dados;
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function preencher(TransportadoraRh $item, array $dados): void
    {
        foreach ($dados as $campo => $valor) {
            $item->{$campo} = $valor;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(TransportadoraRh $item): array
    {
        $tipo = strtolower((string) $item->tipo_pessoa) === self::TIPO_MEI ? self::TIPO_MEI : self::TIPO_PF;
        $funcao = (string) ($item->funcao ?? '');
        $acesso = $this->acessoDoColaborador((string) $item->cpf);
        $perfil = trim((string) ($item->perfil ?? ''));
        if ($perfil === '' && $acesso) {
            $perfil = trim((string) ($acesso->perfil ?? ''));
        }
        $senha = $this->senhaVisivel($item->senha);
        if ($senha === '' && $acesso) {
            $senha = $this->senhaVisivel($acesso->senha);
        }
        $temSenha = $senha !== ''
            || trim((string) ($item->senha ?? '')) !== ''
            || ($acesso && trim((string) ($acesso->senha ?? '')) !== '');

        return [
            'id' => $item->id,
            'nome_completo' => $item->nome_completo,
            'endereco' => $item->endereco,
            'telefone_contato' => $item->telefone_contato,
            'cpf' => $this->formatarCpf((string) $item->cpf),
            'cpf_digitos' => $this->somenteDigitos((string) $item->cpf),
            'empresa_id' => $item->id_empresa ? (int) $item->id_empresa : '',
            'criado_em' => $item->created_at ? $item->created_at->format('d/m/Y H:i') : '',
            'alterado_em' => $item->updated_at ? $item->updated_at->format('d/m/Y H:i') : '',
            'rg' => $item->rg,
            'tipo_pessoa' => $tipo,
            'tipo_pessoa_nome' => $tipo === self::TIPO_MEI ? 'MEI' : 'Pessoa física',
            'cnpj' => $this->formatarCnpj((string) $item->cnpj),
            'cnpj_digitos' => $this->somenteDigitos((string) $item->cnpj),
            'banco' => $item->banco,
            'agencia' => $item->agencia,
            'conta' => $item->conta,
            'pix' => $item->pix,
            'funcao' => $funcao,
            'funcao_nome' => self::FUNCOES[$funcao] ?? $funcao,
            'perfil' => $perfil !== '' ? $perfil : null,
            'senha' => $senha,
            'tem_senha' => $temSenha,
            'valor_diaria' => $item->valor_diaria !== null ? round((float) $item->valor_diaria, 2) : null,
            'data_contratacao' => $item->data_contratacao ? $item->data_contratacao->format('Y-m-d') : null,
            'obrigacoes' => $item->obrigacoes,
        ];
    }

    private function acessoDoColaborador(string $cpf): ?Colaborador
    {
        $digitos = $this->somenteDigitos($cpf);
        if ($digitos === '') {
            return null;
        }

        return Colaborador::query()
            ->where(function ($consulta) use ($digitos) {
                $consulta->whereRaw('REPLACE(REPLACE(REPLACE(COALESCE(cpf, ""), ".", ""), "-", ""), "/", "") = ?', [$digitos])
                    ->orWhereRaw('REPLACE(REPLACE(REPLACE(COALESCE(login, ""), ".", ""), "-", ""), "/", "") = ?', [$digitos]);
            })
            ->orderByRaw('CASE WHEN senha IS NULL OR TRIM(senha) = "" THEN 1 ELSE 0 END')
            ->orderByDesc('id')
            ->first();
    }

    private function senhaVisivel(mixed $senha): string
    {
        $senha = trim((string) $senha);
        if ($senha === '' || preg_match('/^\$2[ayb]\$/', $senha)) {
            return '';
        }
        if ((strlen($senha) === 32 || strlen($senha) === 40) && ctype_xdigit($senha)) {
            return '';
        }

        return $senha;
    }

    private function sincronizarAcesso(TransportadoraRh $item): void
    {
        $acesso = $this->acessoDoColaborador((string) $item->cpf);
        if (! $acesso) {
            return;
        }

        $digitos = $this->somenteDigitos((string) $item->cpf);
        if (strlen($digitos) === 11) {
            $acesso->cpf = $digitos;
            $loginAtual = $this->somenteDigitos((string) $acesso->login);
            if (trim((string) $acesso->login) === '' || $loginAtual === $digitos) {
                $acesso->login = $this->formatarCpf($digitos);
            }
        }

        $perfil = trim((string) ($item->perfil ?? ''));
        if ($perfil !== '') {
            $acesso->perfil = $perfil;
        }

        $senha = $this->senhaVisivel($item->senha);
        if ($senha !== '') {
            $acesso->senha = $senha;
        }

        $acesso->save();
    }

    private function somenteDigitos(string $valor): string
    {
        return preg_replace('/\D+/', '', $valor) ?? '';
    }

    private function formatarCpf(string $valor): string
    {
        $digitos = $this->somenteDigitos($valor);
        if (strlen($digitos) !== 11) {
            return trim($valor);
        }

        return substr($digitos, 0, 3) . '.' . substr($digitos, 3, 3) . '.' . substr($digitos, 6, 3) . '-' . substr($digitos, 9, 2);
    }

    private function formatarCnpj(string $valor): string
    {
        $digitos = $this->somenteDigitos($valor);
        if (strlen($digitos) !== 14) {
            return trim($valor);
        }

        return substr($digitos, 0, 2) . '.' . substr($digitos, 2, 3) . '.' . substr($digitos, 5, 3)
            . '/' . substr($digitos, 8, 4) . '-' . substr($digitos, 12, 2);
    }

    private function converterValor(mixed $valor): ?float
    {
        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }
        $texto = str_replace(['R$', 'r$', ' '], '', $texto);
        if (str_contains($texto, ',')) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }
        if (!is_numeric($texto)) {
            return null;
        }

        return round((float) $texto, 2);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function serializarArquivos(TransportadoraRh $item): array
    {
        if (!Schema::hasTable('transportadora_rh_arquivos')) {
            return [];
        }

        return TransportadoraRhArquivo::query()
            ->where('transportadora_rh_id', $item->id)
            ->orderBy('nome_original')
            ->orderBy('id')
            ->get()
            ->map(function (TransportadoraRhArquivo $arquivo) use ($item) {
                $mime = strtolower((string) $arquivo->mime);

                return [
                    'id' => $arquivo->id,
                    'nome' => $arquivo->nome_original,
                    'mime' => $mime,
                    'tipo' => $mime === 'application/pdf' ? 'PDF' : 'Imagem',
                    'tamanho' => (int) $arquivo->tamanho,
                    'url' => route('transportadora.rh.arquivos.ver', [
                        'id' => $item->id,
                        'arquivo' => $arquivo->id,
                    ]),
                ];
            })
            ->values()
            ->all();
    }

    private function localizarArquivo(int $colaboradorId, int $arquivoId): ?TransportadoraRhArquivo
    {
        if (!Schema::hasTable('transportadora_rh_arquivos')) {
            return null;
        }

        return TransportadoraRhArquivo::query()
            ->where('transportadora_rh_id', $colaboradorId)
            ->where('id', $arquivoId)
            ->first();
    }

    private function apagarArquivosDisco(TransportadoraRh $item): void
    {
        if (!Schema::hasTable('transportadora_rh_arquivos')) {
            return;
        }

        $arquivos = TransportadoraRhArquivo::query()
            ->where('transportadora_rh_id', $item->id)
            ->get();
        foreach ($arquivos as $arquivo) {
            if (Storage::disk('local')->exists($arquivo->caminho)) {
                Storage::disk('local')->delete($arquivo->caminho);
            }
        }
    }
}
