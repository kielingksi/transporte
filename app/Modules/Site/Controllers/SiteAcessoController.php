<?php

namespace App\Modules\Site\Controllers;

use App\Http\Controllers\Controller;

use App\Shared\Models\Colaborador;
use App\Shared\Models\Empresa;
use App\Shared\Models\TelecomPerfil;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SiteAcessoController extends Controller
{
    private const CARGOS = [
        'Proprietario' => 'Proprietário',
        'Gerente' => 'Gerente',
        'Supervisor' => 'Supervisor',
        'Analista' => 'Analista',
        'Funcionario' => 'Funcionário',
        'Associado' => 'Associado',
        'Gestor Unidade' => 'Gestor Unidade',
        'Administrativo' => 'Administrativo',
    ];

    public function painel(Request $request): View
    {
        $perfis = $this->perfis();
        $editor = $this->editorAtual($request);

        return view('site.acessos', [
            'secao' => $request->routeIs('site.rh') ? 'rh' : 'acessos',
            'perfis' => $perfis,
            'acessosPerfil' => $this->acessosPorPerfil($perfis),
            'menus' => Colaborador::MENUS_SITE,
            'empresas' => $this->empresasDoEditor($editor),
            'cargos' => self::CARGOS,
            'acessoTotal' => $this->veTodosColaboradores($editor),
        ]);
    }

    public function listar(Request $request): JsonResponse
    {
        $nome = trim((string) $request->input('nome', ''));
        $login = trim((string) $request->input('login', ''));
        $loginDigitos = preg_replace('/\D/', '', $login) ?? '';
        $perfil = trim((string) $request->input('perfil', ''));
        $empresa = trim((string) $request->input('empresa', ''));
        $status = $request->input('status');
        $acesso = $request->input('acesso');
        $nomes = $this->nomesPerfil();

        $consulta = Colaborador::query()
            ->leftJoin('telecom_empresas', 'telecom_empresas.id', '=', 'telecom_colaboradores.id_empresa')
            ->select([
                'telecom_colaboradores.id',
                'telecom_colaboradores.nome_colaborador',
                'telecom_colaboradores.cpf',
                'telecom_colaboradores.login',
                'telecom_colaboradores.status',
                'telecom_colaboradores.perfil',
                'telecom_colaboradores.senha',
                'telecom_colaboradores.menus_site',
                'telecom_colaboradores.id_empresa',
                'telecom_colaboradores.id_centro_custo',
                'telecom_colaboradores.cargo',
                'telecom_colaboradores.email_contato',
                'telecom_colaboradores.cep',
                'telecom_colaboradores.endereco',
                'telecom_colaboradores.bairro',
                'telecom_colaboradores.cidade',
                'telecom_colaboradores.uf',
                'telecom_colaboradores.login_usuario',
                'telecom_colaboradores.created_at',
                'telecom_colaboradores.updated_at',
            ])
            ->selectRaw("COALESCE(NULLIF(TRIM(telecom_empresas.nome_fantasia), ''), NULLIF(TRIM(telecom_empresas.razao_social), '')) as empresa_nome")
            ->orderBy('telecom_colaboradores.nome_colaborador');
        if ($status === '1' || $status === '0') {
            $consulta->where('telecom_colaboradores.status', $status === '1');
        }
        if ($request->boolean('padrao_acesso')) {
            $this->restringirComPerfilESenha($consulta);
        } elseif ($acesso === 'com') {
            $this->restringirComAcesso($consulta);
        } elseif ($acesso === 'sem') {
            $this->restringirSemAcesso($consulta);
        }
        if ($nome !== '') {
            $consulta->where('telecom_colaboradores.nome_colaborador', 'like', '%' . $nome . '%');
        }
        if ($login !== '') {
            $consulta->where(function ($filtro) use ($login, $loginDigitos) {
                $filtro->where('telecom_colaboradores.login', 'like', '%' . $login . '%');
                if ($loginDigitos !== '') {
                    $filtro->orWhereRaw(
                        'REPLACE(REPLACE(REPLACE(telecom_colaboradores.cpf, ".", ""), "-", ""), "/", "") like ?',
                        ['%' . $loginDigitos . '%']
                    );
                }
            });
        }
        $editor = $this->editorAtual($request);
        if (! $this->veTodosColaboradores($editor)) {
            $empresaEditor = (int) ($editor->id_empresa ?? 0);
            if ($empresaEditor > 0) {
                $consulta->where('telecom_colaboradores.id_empresa', $empresaEditor);
            } else {
                $consulta->whereRaw('1 = 0');
            }
        } elseif ($empresa === '__vazio') {
            $consulta->whereNull('telecom_colaboradores.id_empresa');
        } elseif ($empresa !== '' && ctype_digit($empresa)) {
            $consulta->where('telecom_colaboradores.id_empresa', (int) $empresa);
        }
        if ($perfil === '__vazio') {
            $consulta->where(function ($filtro) {
                $filtro->whereNull('telecom_colaboradores.perfil')->orWhere('telecom_colaboradores.perfil', '');
            });
        } elseif ($perfil !== '') {
            $consulta->where('telecom_colaboradores.perfil', $perfil);
        }

        $usuarios = $consulta->get()
            ->map(function (Colaborador $usuario) use ($nomes) {
                $perfil = trim((string) ($usuario->perfil ?? ''));

                return [
                    'id' => $usuario->id,
                    'nome' => $usuario->nome_colaborador,
                    'cpf' => ($cpf = Colaborador::formatCpf($usuario->cpf ?? '')) !== '' ? $cpf : '—',
                    'login' => $usuario->loginExibicao(),
                    'status' => (bool) $usuario->status,
                    'perfil' => $perfil,
                    'perfil_nome' => $perfil === '' ? 'Usuário' : ($nomes[$perfil] ?? ucfirst($perfil)),
                    'senha' => $this->senhaVisivel($usuario->senha),
                    'tem_senha' => trim((string) ($usuario->senha ?? '')) !== '',
                    'empresa' => trim((string) ($usuario->empresa_nome ?? '')) ?: '—',
                    'empresa_id' => $usuario->id_empresa ? (int) $usuario->id_empresa : '',
                    'centro_custo' => $usuario->id_centro_custo ? (int) $usuario->id_centro_custo : '',
                    'cargo' => trim((string) ($usuario->cargo ?? '')),
                    'email' => trim((string) ($usuario->email_contato ?? '')),
                    'cep' => trim((string) ($usuario->cep ?? '')),
                    'endereco' => trim((string) ($usuario->endereco ?? '')),
                    'bairro' => trim((string) ($usuario->bairro ?? '')),
                    'cidade' => trim((string) ($usuario->cidade ?? '')),
                    'uf' => strtoupper(trim((string) ($usuario->uf ?? ''))),
                    'login_criacao' => trim((string) ($usuario->login_usuario ?? '')),
                    'criado_em' => $usuario->created_at ? $usuario->created_at->format('d/m/Y H:i') : '',
                    'alterado_em' => $usuario->updated_at ? $usuario->updated_at->format('d/m/Y H:i') : '',
                    'menus' => $usuario->menusSiteLiberados(),
                ];
            })
            ->values();

        return response()->json([
            'usuarios' => $usuarios,
            'total' => $usuarios->count(),
        ]);
    }

    public function atualizar(Request $request, int $id): JsonResponse
    {
        $usuario = Colaborador::query()->find($id);
        if (! $usuario) {
            return response()->json(['message' => 'Usuário não encontrado.'], 404);
        }
        if ($resposta = $this->negarForaDaEmpresa($request, $usuario)) {
            return $resposta;
        }

        $cadastroCompleto = $request->boolean('cadastro_completo');
        $dados = $request->validate(array_merge([
            'nome' => ['required', 'string', 'max:255'],
            'login' => ['required', 'string', 'max:255'],
            'perfil' => ['nullable', 'string', 'max:255'],
            'empresa' => ['nullable', 'integer'],
            'status' => ['required', 'boolean'],
            'senha' => ['nullable', 'string', 'max:255'],
            'cadastro_completo' => ['nullable', 'boolean'],
        ], $this->regrasComplementares()), [
            'nome.required' => 'Informe o nome.',
            'login.required' => 'Informe o CPF.',
        ]);
        $cpfLogin = $this->cpfDoLogin((string) $dados['login'], (int) $usuario->id);
        if ($cpfLogin instanceof JsonResponse) {
            return $cpfLogin;
        }

        $perfil = trim((string) ($dados['perfil'] ?? ''));
        $permitidos = array_keys($this->perfis());
        if ($perfil !== '' && ! in_array($perfil, $permitidos, true) && $perfil !== trim((string) $usuario->perfil)) {
            return response()->json(['message' => 'Selecione um perfil cadastrado.'], 422);
        }
        $empresaId = ! empty($dados['empresa']) ? (int) $dados['empresa'] : null;
        if ($cadastroCompleto && $empresaId !== null && ! Empresa::query()->whereKey($empresaId)->exists()) {
            return response()->json(['message' => 'Selecione uma empresa cadastrada.'], 422);
        }
        if ($cadastroCompleto && ($resposta = $this->negarEmpresaDiferente($request, $empresaId))) {
            return $resposta;
        }
        if ($cadastroCompleto && ($resposta = $this->validarComplemento($dados))) {
            return $resposta;
        }

        $editor = $request->attributes->get('cotacao_editor');
        if ($editor instanceof Colaborador && (int) $editor->id === (int) $usuario->id) {
            if (! $dados['status']) {
                return response()->json(['message' => 'Você não pode inativar o próprio acesso.'], 422);
            }
            if (! in_array('rh', Colaborador::menusLiberadosDoPerfil($perfil), true)) {
                return response()->json(['message' => 'Mantenha o seu acesso à opção RH.'], 422);
            }
        }

        $usuario->login = $cpfLogin['formatado'];
        $usuario->cpf = $cpfLogin['digitos'];
        $usuario->perfil = $perfil !== '' ? $perfil : null;
        $usuario->status = (bool) $dados['status'];
        $usuario->nome_colaborador = trim((string) $dados['nome']);
        if ($cadastroCompleto) {
            $usuario->id_empresa = $empresaId;
            $this->preencherCadastro($usuario, $dados);
        }
        $senha = $this->senhaVisivel($dados['senha'] ?? null);
        if ($senha !== '') {
            $usuario->senha = $senha;
        }
        $usuario->save();

        return response()->json(['message' => 'Acesso atualizado.']);
    }

    public function criar(Request $request): JsonResponse
    {
        $cadastroCompleto = $request->boolean('cadastro_completo');
        $dados = $request->validate(array_merge([
            'nome' => ['required', 'string', 'max:255'],
            'login' => ['required', 'string', 'max:255'],
            'senha' => ['nullable', 'string', 'max:255'],
            'perfil' => ['nullable', 'string', 'max:255'],
            'empresa' => ['nullable', 'integer'],
            'status' => ['required', 'boolean'],
            'cadastro_completo' => ['nullable', 'boolean'],
        ], $this->regrasComplementares()), [
            'nome.required' => 'Informe o nome.',
            'login.required' => 'Informe o CPF.',
        ]);

        $cpfLogin = $this->cpfDoLogin((string) $dados['login']);
        if ($cpfLogin instanceof JsonResponse) {
            return $cpfLogin;
        }
        $login = $cpfLogin['formatado'];
        $digitos = $cpfLogin['digitos'];

        $perfil = trim((string) ($dados['perfil'] ?? ''));
        if ($perfil !== '' && ! array_key_exists($perfil, $this->perfis())) {
            return response()->json(['message' => 'Selecione um perfil cadastrado.'], 422);
        }

        $editorEmpresa = $this->editorAtual($request);
        $empresaId = ! empty($dados['empresa']) ? (int) $dados['empresa'] : null;
        if (! $cadastroCompleto && ! $this->veTodosColaboradores($editorEmpresa)) {
            $empresaId = (int) ($editorEmpresa->id_empresa ?? 0) ?: null;
        }
        if ($cadastroCompleto && $empresaId !== null && ! Empresa::query()->whereKey($empresaId)->exists()) {
            return response()->json(['message' => 'Selecione uma empresa cadastrada.'], 422);
        }
        if (($cadastroCompleto || ! $this->veTodosColaboradores($editorEmpresa)) && ($resposta = $this->negarEmpresaDiferente($request, $empresaId))) {
            return $resposta;
        }
        if ($cadastroCompleto && ($resposta = $this->validarComplemento($dados))) {
            return $resposta;
        }

        $usuario = new Colaborador();
        $usuario->nome_colaborador = trim($dados['nome']);
        $usuario->login = $login;
        $usuario->cpf = $digitos;
        $senhaNova = $this->senhaVisivel($dados['senha'] ?? null);
        if ($senhaNova !== '') {
            $usuario->senha = $senhaNova;
        }
        $usuario->perfil = $perfil !== '' ? $perfil : null;
        $usuario->status = (bool) $dados['status'];
        if ($cadastroCompleto || $empresaId) {
            $usuario->id_empresa = $empresaId;
        }
        if ($cadastroCompleto) {
            $this->preencherCadastro($usuario, $dados);
        }
        $editor = $request->attributes->get('cotacao_editor');
        $usuario->login_usuario = $editor instanceof Colaborador
            ? (trim((string) ($editor->login ?: $editor->nome_colaborador)) ?: 'site')
            : 'site';
        $usuario->save();

        return response()->json(['message' => 'Usuário adicionado.']);
    }

    public function buscarEmpresa(Request $request): JsonResponse
    {
        $nome = trim((string) $request->input('nome', ''));
        if ($nome === '') {
            return response()->json(['lista' => [], 'dados' => null]);
        }

        $editor = $this->editorAtual($request);
        $lista = Empresa::query()
            ->when(! $this->veTodosColaboradores($editor), function ($consulta) use ($editor) {
                $consulta->whereKey((int) ($editor->id_empresa ?? 0));
            })
            ->where(function ($consulta) use ($nome) {
                $consulta->where('nome_fantasia', 'like', '%' . $nome . '%')
                    ->orWhere('razao_social', 'like', '%' . $nome . '%');
            })
            ->orderByRaw("COALESCE(NULLIF(TRIM(nome_fantasia), ''), razao_social)")
            ->limit(8)
            ->get(['id', 'nome_fantasia', 'razao_social']);

        $exata = Empresa::query()
            ->when(! $this->veTodosColaboradores($editor), function ($consulta) use ($editor) {
                $consulta->whereKey((int) ($editor->id_empresa ?? 0));
            })
            ->where(function ($consulta) use ($nome) {
                $consulta->whereRaw('LOWER(TRIM(nome_fantasia)) = ?', [mb_strtolower($nome)])
                    ->orWhereRaw('LOWER(TRIM(razao_social)) = ?', [mb_strtolower($nome)]);
            })
            ->first(['id', 'nome_fantasia', 'razao_social']);

        return response()->json([
            'lista' => $lista->map(fn (Empresa $empresa) => [
                'id' => (int) $empresa->id,
                'nome' => $this->nomeEmpresa($empresa),
            ])->values(),
            'dados' => $exata ? ['id' => (int) $exata->id, 'nome' => $this->nomeEmpresa($exata)] : null,
        ]);
    }

    public function salvarEmpresa(Request $request): JsonResponse
    {
        if (! $this->veTodosColaboradores($this->editorAtual($request))) {
            return response()->json(['message' => 'Seu perfil só visualiza a empresa em que está cadastrado.'], 403);
        }

        $existente = (int) $request->input('id');
        if ($existente > 0) {
            $empresa = Empresa::query()->find($existente);
            if (! $empresa) {
                return response()->json(['message' => 'Empresa não encontrada.'], 404);
            }

            return response()->json(['dados' => ['id' => (int) $empresa->id, 'nome' => $this->nomeEmpresa($empresa)]]);
        }

        $nome = trim((string) $request->input('nome', ''));
        $cnpj = preg_replace('/\D/', '', (string) $request->input('cnpj', '')) ?? '';
        if ($nome === '') {
            return response()->json(['message' => 'Informe o nome da empresa.'], 422);
        }
        if (strlen($cnpj) !== 14) {
            return response()->json(['message' => 'Informe o CNPJ com 14 números.'], 422);
        }
        if (Empresa::query()->where('cnpj', $cnpj)->exists()) {
            return response()->json(['message' => 'Este CNPJ já está cadastrado.'], 422);
        }

        $editor = $request->attributes->get('cotacao_editor');
        $login = $editor instanceof Colaborador ? trim((string) ($editor->login ?: $editor->nome_colaborador)) : '';
        $empresa = Empresa::query()->create([
            'razao_social' => $nome,
            'nome_fantasia' => $nome,
            'cnpj' => $cnpj,
            'status' => true,
            'login_usuario' => $login !== '' ? $login : 'sistema@gestaoempresa.com',
        ]);

        return response()->json(['dados' => ['id' => (int) $empresa->id, 'nome' => $nome]]);
    }

    public function buscarPerfil(Request $request): JsonResponse
    {
        $nome = trim((string) $request->input('nome', ''));
        if ($nome === '' || ! Schema::hasTable('telecom_perfis')) {
            return response()->json(['lista' => [], 'dados' => null]);
        }

        $lista = TelecomPerfil::query()
            ->where(function ($consulta) use ($nome) {
                $consulta->where('nome', 'like', '%' . $nome . '%')
                    ->orWhere('perfil', 'like', '%' . $nome . '%');
            })
            ->orderBy('nome')
            ->limit(8)
            ->get(['perfil', 'nome']);

        $exato = TelecomPerfil::query()
            ->where(function ($consulta) use ($nome) {
                $consulta->whereRaw('LOWER(TRIM(nome)) = ?', [mb_strtolower($nome)])
                    ->orWhereRaw('LOWER(TRIM(perfil)) = ?', [mb_strtolower($nome)]);
            })
            ->first(['perfil', 'nome']);

        return response()->json([
            'lista' => $lista->map(fn (TelecomPerfil $perfil) => [
                'id' => $perfil->perfil,
                'nome' => $this->nomePerfil($perfil),
            ])->values(),
            'dados' => $exato ? ['id' => $exato->perfil, 'nome' => $this->nomePerfil($exato)] : null,
        ]);
    }

    public function salvarPerfil(Request $request): JsonResponse
    {
        $chaves = array_keys(Colaborador::MENUS_SITE);
        $dados = $request->validate([
            'id' => ['nullable', 'string', 'max:255'],
            'nome' => ['required', 'string', 'max:255'],
            'menus' => ['required', 'array', 'min:1'],
            'menus.*' => ['string', 'in:' . implode(',', $chaves)],
        ], [
            'nome.required' => 'Informe o nome do perfil.',
            'menus.required' => 'Marque ao menos um acesso do menu.',
            'menus.min' => 'Marque ao menos um acesso do menu.',
        ]);

        $nome = trim($dados['nome']);
        $menus = array_values(array_unique($dados['menus']));
        $chave = trim((string) ($dados['id'] ?? ''));

        if ($chave !== '') {
            $perfil = TelecomPerfil::query()->where('perfil', $chave)->first();
            if (! $perfil) {
                return response()->json(['message' => 'Perfil não encontrado.'], 404);
            }
            if ($this->editorPerdeAcessos($request, $perfil->perfil, $menus)) {
                return response()->json(['message' => 'Mantenha o seu acesso à opção RH.'], 422);
            }
            if (! isset($this->rotulosOficiais()[$perfil->perfil])) {
                $perfil->nome = $nome;
            }
            $perfil->menus_site = $menus;
            $perfil->save();

            return response()->json(['dados' => $this->dadosPerfil($perfil, $menus)]);
        }

        $exato = TelecomPerfil::query()
            ->whereRaw('LOWER(TRIM(nome)) = ?', [mb_strtolower($nome)])
            ->orWhereRaw('LOWER(TRIM(perfil)) = ?', [mb_strtolower($nome)])
            ->first();
        if ($exato) {
            return response()->json(['message' => 'Este perfil já existe. Edite o perfil na lista.'], 422);
        }

        $base = Str::of(Str::ascii($nome))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->toString();
        if ($base === '') {
            $base = 'perfil';
        }
        $slug = $base;
        $sufixo = 2;
        while (TelecomPerfil::query()->where('perfil', $slug)->exists()) {
            $slug = $base . '_' . $sufixo;
            $sufixo++;
        }

        $perfil = TelecomPerfil::query()->create([
            'perfil' => $slug,
            'nome' => $nome,
            'menus_site' => $menus,
            'ativo' => true,
        ]);

        return response()->json(['dados' => $this->dadosPerfil($perfil, $menus)]);
    }

    private function acessosPorPerfil(array $perfis): array
    {
        $mapa = [];
        foreach (array_keys($perfis) as $chave) {
            $mapa[$chave] = Colaborador::menusLiberadosDoPerfil($chave);
        }

        return $mapa;
    }

    private function dadosPerfil(TelecomPerfil $perfil, array $menus): array
    {
        return [
            'id' => $perfil->perfil,
            'nome' => $this->nomePerfil($perfil),
            'menus' => array_values($menus),
        ];
    }

    private function editorPerdeAcessos(Request $request, string $slug, array $menus): bool
    {
        $editor = $request->attributes->get('cotacao_editor');

        return $editor instanceof Colaborador
            && trim((string) $editor->perfil) === $slug
            && ! in_array('rh', $menus, true);
    }

    private function rotulosOficiais(): array
    {
        return [
            'master' => 'Master',
            'parceiro' => 'Parceiro',
            'empresa' => 'Empresa',
            'admin' => 'Administrador',
            'user' => 'Usuário',
        ];
    }

    private function perfis(): array
    {
        $lista = [];
        if (Schema::hasTable('telecom_perfis')) {
            TelecomPerfil::query()
                ->where('ativo', true)
                ->orderBy('ordem')
                ->orderBy('nome')
                ->get(['perfil', 'nome'])
                ->each(function (TelecomPerfil $perfil) use (&$lista) {
                    $chave = trim((string) $perfil->perfil);
                    if ($chave !== '') {
                        $lista[$chave] = trim((string) ($perfil->nome ?: ucfirst($chave)));
                    }
                });
        }

        $oficiais = $this->rotulosOficiais();
        foreach ($oficiais as $chave => $rotulo) {
            if (! isset($lista[$chave]) || $lista[$chave] === '' || ! preg_match('/^[\p{L}\p{N} ._-]+$/u', $lista[$chave])) {
                $lista[$chave] = $rotulo;
            }
        }

        return $lista;
    }

    private function nomesPerfil(): array
    {
        return $this->perfis();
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

    /**
     * @return array{digitos: string, formatado: string}|JsonResponse
     */
    private function cpfDoLogin(string $login, ?int $ignorarId = null): array|JsonResponse
    {
        $digitos = preg_replace('/\D/', '', $login) ?? '';
        if (strlen($digitos) !== 11) {
            return response()->json(['message' => 'Informe o CPF/Login com 11 números.'], 422);
        }

        $formatado = $this->formatarCpf($digitos);
        $duplicado = Colaborador::query()
            ->when($ignorarId, function ($consulta) use ($ignorarId) {
                $consulta->whereKeyNot($ignorarId);
            })
            ->where(function ($consulta) use ($formatado, $digitos) {
                $consulta->whereRaw('LOWER(TRIM(login)) = ?', [mb_strtolower($formatado)])
                    ->orWhere('cpf', $digitos)
                    ->orWhere('cpf', $formatado)
                    ->orWhereRaw('REPLACE(REPLACE(REPLACE(COALESCE(cpf, ""), ".", ""), "-", ""), "/", "") = ?', [$digitos])
                    ->orWhereRaw('REPLACE(REPLACE(REPLACE(COALESCE(login, ""), ".", ""), "-", ""), "/", "") = ?', [$digitos]);
            })
            ->exists();
        if ($duplicado) {
            return response()->json(['message' => 'Este CPF/Login já está cadastrado.'], 422);
        }

        return [
            'digitos' => $digitos,
            'formatado' => $formatado,
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function regrasComplementares(): array
    {
        return [
            'centro_custo' => ['nullable', 'integer'],
            'cargo' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:255'],
            'cep' => ['nullable', 'string', 'max:9'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'bairro' => ['nullable', 'string', 'max:255'],
            'cidade' => ['nullable', 'string', 'max:255'],
            'uf' => ['nullable', 'string', 'max:2'],
        ];
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function preencherCadastro(Colaborador $usuario, array $dados): void
    {
        $usuario->nome_colaborador = trim((string) ($dados['nome'] ?? $usuario->nome_colaborador));
        $usuario->id_centro_custo = ! empty($dados['centro_custo']) ? (int) $dados['centro_custo'] : null;
        $usuario->cargo = $this->textoOuNulo($dados['cargo'] ?? null);
        $email = $this->textoOuNulo($dados['email'] ?? null);
        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $email = null;
        }
        $usuario->email_contato = $email;
        $usuario->cep = $this->formatarCep((string) ($dados['cep'] ?? ''));
        $usuario->endereco = $this->textoOuNulo($dados['endereco'] ?? null);
        $usuario->bairro = $this->textoOuNulo($dados['bairro'] ?? null);
        $usuario->cidade = $this->textoOuNulo($dados['cidade'] ?? null);
        $usuario->uf = $this->ufOuNulo($dados['uf'] ?? null);
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function validarComplemento(array $dados): ?JsonResponse
    {
        $email = trim((string) ($dados['email'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return response()->json(['message' => 'Informe um e-mail válido.'], 422);
        }
        $uf = trim((string) ($dados['uf'] ?? ''));
        if ($uf !== '' && ! preg_match('/^[A-Za-z]{2}$/', $uf)) {
            return response()->json(['message' => 'Informe a UF com 2 letras.'], 422);
        }
        $cep = preg_replace('/\D/', '', (string) ($dados['cep'] ?? '')) ?? '';
        if ($cep !== '' && strlen($cep) !== 8) {
            return response()->json(['message' => 'Informe o CEP com 8 números.'], 422);
        }

        return null;
    }

    private function textoOuNulo(mixed $valor): ?string
    {
        $texto = trim((string) $valor);

        return $texto !== '' ? $texto : null;
    }

    private function ufOuNulo(mixed $valor): ?string
    {
        $uf = strtoupper(trim((string) $valor));

        return preg_match('/^[A-Z]{2}$/', $uf) ? $uf : null;
    }

    private function formatarCep(string $valor): ?string
    {
        $digitos = preg_replace('/\D/', '', $valor) ?? '';
        if (strlen($digitos) !== 8) {
            return null;
        }

        return substr($digitos, 0, 5) . '-' . substr($digitos, 5, 3);
    }

    private function formatarCpf(string $digitos): string
    {
        return substr($digitos, 0, 3) . '.' . substr($digitos, 3, 3) . '.' . substr($digitos, 6, 3) . '-' . substr($digitos, 9, 2);
    }

    private function nomeEmpresa(Empresa $empresa): string
    {
        $fantasia = trim((string) ($empresa->nome_fantasia ?? ''));

        return $fantasia !== '' ? $fantasia : (trim((string) ($empresa->razao_social ?? '')) ?: 'Empresa ' . $empresa->id);
    }

    private function nomePerfil(TelecomPerfil $perfil): string
    {
        $oficiais = $this->rotulosOficiais();
        $chave = trim((string) $perfil->perfil);
        if (isset($oficiais[$chave])) {
            return $oficiais[$chave];
        }
        $nome = trim((string) ($perfil->nome ?? ''));

        return $nome !== '' ? $nome : ucfirst($chave);
    }

    private function empresas(): array
    {
        if (! Schema::hasTable('telecom_empresas')) {
            return [];
        }

        return Empresa::query()
            ->orderByRaw("COALESCE(NULLIF(TRIM(nome_fantasia), ''), razao_social)")
            ->get(['id', 'nome_fantasia', 'razao_social'])
            ->mapWithKeys(function (Empresa $empresa) {
                $fantasia = trim((string) ($empresa->nome_fantasia ?? ''));
                $nome = $fantasia !== '' ? $fantasia : trim((string) ($empresa->razao_social ?? ''));

                return [(int) $empresa->id => $nome !== '' ? $nome : 'Empresa ' . $empresa->id];
            })
            ->all();
    }

    private function empresasDoEditor(?Colaborador $editor): array
    {
        $empresas = $this->empresas();
        if ($this->veTodosColaboradores($editor)) {
            return $empresas;
        }

        $empresaId = (int) ($editor->id_empresa ?? 0);

        return $empresaId > 0 && isset($empresas[$empresaId]) ? [$empresaId => $empresas[$empresaId]] : [];
    }

    private function editorAtual(Request $request): ?Colaborador
    {
        $editor = $request->attributes->get('cotacao_editor');

        return $editor instanceof Colaborador ? $editor : null;
    }

    private function veTodosColaboradores(?Colaborador $editor): bool
    {
        return $editor !== null && $editor->isMaster();
    }

    private function negarForaDaEmpresa(Request $request, Colaborador $usuario): ?JsonResponse
    {
        $editor = $this->editorAtual($request);
        if ($this->veTodosColaboradores($editor)) {
            return null;
        }

        $empresaEditor = (int) ($editor->id_empresa ?? 0);
        if ($empresaEditor > 0 && (int) $usuario->id_empresa === $empresaEditor) {
            return null;
        }

        return response()->json(['message' => 'Seu perfil só visualiza colaboradores da própria empresa.'], 403);
    }

    private function negarEmpresaDiferente(Request $request, ?int $empresaId): ?JsonResponse
    {
        $editor = $this->editorAtual($request);
        if ($this->veTodosColaboradores($editor)) {
            return null;
        }

        $empresaEditor = (int) ($editor->id_empresa ?? 0);
        if ($empresaEditor > 0 && $empresaId === $empresaEditor) {
            return null;
        }

        return response()->json(['message' => 'Seu perfil só visualiza colaboradores da própria empresa.'], 403);
    }

    private function restringirComPerfilESenha($consulta): void
    {
        $consulta->whereNotNull('telecom_colaboradores.perfil')
            ->whereRaw("TRIM(telecom_colaboradores.perfil) <> ''")
            ->whereNotNull('telecom_colaboradores.senha')
            ->whereRaw("TRIM(telecom_colaboradores.senha) <> ''");
    }

    private function restringirComAcesso($consulta): void
    {
        $consulta->whereNotNull('telecom_colaboradores.senha')
            ->whereRaw("TRIM(telecom_colaboradores.senha) <> ''")
            ->whereNotNull('telecom_colaboradores.cpf')
            ->whereRaw("TRIM(telecom_colaboradores.cpf) <> ''");
    }

    private function restringirSemAcesso($consulta): void
    {
        $consulta->where(function ($filtro) {
            $filtro->whereNull('telecom_colaboradores.senha')
                ->orWhereRaw("TRIM(telecom_colaboradores.senha) = ''");
        });
    }
}
