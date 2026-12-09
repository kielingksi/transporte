<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

abstract class SistemaApoioBaseController extends Controller
{
    abstract protected function classeModelo(): string;

    abstract protected function pastaLogo(): string;

    public function index()
    {
        $classe = $this->classeModelo();
        $sistemas = $this->consultaBase()
            ->with('empresa:id,nome_fantasia,razao_social')
            ->orderBy('nome_sistema')
            ->get()
            ->map(fn (Model $sistema) => $this->formatar($sistema));

        return response()->json([
            'success' => true,
            'sistemas' => $sistemas,
        ]);
    }

    public function store(Request $request)
    {
        $dados = $this->dadosValidados($request);
        if ($dados instanceof \Illuminate\Http\JsonResponse) {
            return $dados;
        }

        $logo = $this->salvarLogo($request);
        if ($logo instanceof \Illuminate\Http\JsonResponse) {
            return $logo;
        }
        if ($logo) {
            $dados['logo_sistema'] = $logo;
        }

        $classe = $this->classeModelo();
        $sistema = $classe::create($dados);

        return response()->json([
            'success' => true,
            'message' => 'Sistema de apoio cadastrado com sucesso.',
            'sistema' => $this->formatar($sistema->load('empresa:id,nome_fantasia,razao_social')),
        ]);
    }

    public function update(Request $request, int $sistema)
    {
        $registro = $this->encontrar($sistema);
        if ($registro instanceof \Illuminate\Http\JsonResponse) {
            return $registro;
        }

        $dados = $this->dadosValidados($request);
        if ($dados instanceof \Illuminate\Http\JsonResponse) {
            return $dados;
        }

        $logo = $this->salvarLogo($request);
        if ($logo instanceof \Illuminate\Http\JsonResponse) {
            return $logo;
        }
        if ($logo) {
            $this->excluirLogo($registro->logo_sistema);
            $dados['logo_sistema'] = $logo;
        }

        $registro->update($dados);

        return response()->json([
            'success' => true,
            'message' => 'Sistema de apoio atualizado com sucesso.',
            'sistema' => $this->formatar($registro->fresh()->load('empresa:id,nome_fantasia,razao_social')),
        ]);
    }

    public function destroy(int $sistema)
    {
        $registro = $this->encontrar($sistema);
        if ($registro instanceof \Illuminate\Http\JsonResponse) {
            return $registro;
        }

        $this->excluirLogo($registro->logo_sistema);
        $registro->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sistema de apoio excluído com sucesso.',
        ]);
    }

    private function encontrar(int $id)
    {
        $classe = $this->classeModelo();
        $sistema = $classe::find($id);
        if (!$sistema || !$this->podeAcessar($sistema)) {
            return response()->json([
                'success' => false,
                'message' => 'Sistema de apoio não encontrado.',
            ], 404);
        }

        return $sistema;
    }

    private function dadosValidados(Request $request)
    {
        $payload = $request->only([
            'id_empresa',
            'nome_sistema',
            'link_sistema',
            'login',
            'senha',
            'descricao_sistema',
        ]);

        $empresaRestrita = $this->empresaIdDoUsuario();
        if ($empresaRestrita !== null) {
            $payload['id_empresa'] = $empresaRestrita > 0 ? $empresaRestrita : 0;
        }

        $payload['link_sistema'] = $this->normalizarLink((string) ($payload['link_sistema'] ?? ''));
        $payload['login'] = trim((string) ($payload['login'] ?? ''));
        $payload['senha'] = (string) ($payload['senha'] ?? '');
        $payload['descricao_sistema'] = trim((string) ($payload['descricao_sistema'] ?? ''));

        $classe = $this->classeModelo();
        $regras = $classe::rules();
        unset($regras['logo_sistema']);

        $validator = Validator::make($payload, $regras, $classe::messages());
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $dados = $validator->validated();
        $dados['login_usuario'] = Auth::user()->email ?? Auth::user()->login ?? '';

        return $dados;
    }

    private function salvarLogo(Request $request)
    {
        if (!$request->hasFile('logo_sistema')) {
            return null;
        }

        $classe = $this->classeModelo();
        $validator = Validator::make($request->all(), [
            'logo_sistema' => $classe::rules()['logo_sistema'],
        ], $classe::messages());

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $arquivo = $request->file('logo_sistema');
        $pasta = public_path($this->pastaLogo());
        if (!is_dir($pasta)) {
            mkdir($pasta, 0755, true);
        }

        $extensao = strtolower($arquivo->getClientOriginalExtension() ?: $arquivo->extension() ?: 'png');
        $nome = Str::uuid()->toString() . '.' . $extensao;
        $arquivo->move($pasta, $nome);

        return $this->pastaLogo() . '/' . $nome;
    }

    private function excluirLogo(?string $caminho): void
    {
        $caminho = str_replace('\\', '/', (string) $caminho);
        $prefixo = $this->pastaLogo() . '/';
        if ($caminho === '' || !str_starts_with($caminho, $prefixo)) {
            return;
        }

        $completo = public_path($caminho);
        if (is_file($completo)) {
            @unlink($completo);
        }
    }

    private function consultaBase()
    {
        $classe = $this->classeModelo();
        $query = $classe::query();
        $empresaId = $this->empresaIdDoUsuario();
        if ($empresaId !== null) {
            $query->where('id_empresa', $empresaId);
        }

        return $query;
    }

    private function podeAcessar(Model $sistema): bool
    {
        $empresaId = $this->empresaIdDoUsuario();
        if ($empresaId === null) {
            return true;
        }

        return (int) $sistema->id_empresa === (int) $empresaId;
    }

    private function empresaIdDoUsuario(): ?int
    {
        if (function_exists('empresaIdDoPerfilLogado')) {
            return empresaIdDoPerfilLogado();
        }

        return null;
    }

    private function normalizarLink(string $link): string
    {
        $link = trim($link);
        if ($link === '') {
            return $link;
        }

        if (!preg_match('#^https?://#i', $link)) {
            return 'https://' . ltrim($link, '/');
        }

        return $link;
    }

    private function formatar(Model $sistema): array
    {
        $empresa = $sistema->empresa;

        return [
            'id' => $sistema->id,
            'id_empresa' => (int) $sistema->id_empresa,
            'empresa' => $empresa
                ? trim((string) ($empresa->nome_fantasia ?: $empresa->razao_social))
                : '',
            'logo_sistema' => $sistema->logo_sistema,
            'logo_url' => $sistema->logo_sistema ? asset($sistema->logo_sistema) : '',
            'nome_sistema' => $sistema->nome_sistema,
            'link_sistema' => $sistema->link_sistema,
            'login' => $sistema->login,
            'senha' => $sistema->senha,
            'descricao_sistema' => $sistema->descricao_sistema,
        ];
    }
}
