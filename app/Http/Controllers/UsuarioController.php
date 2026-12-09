<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Models\Ajudante;
use App\Models\Conferente;
use App\Models\User;
use App\Servicos\CondutorServico;
use App\Support\Catalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function index(): View
    {
        $empresaId = auth()->user()->empresa_id;
        $colaboradores = collect();

        foreach (User::query()->where('empresa_id', $empresaId)->orderBy('name')->get() as $usuario) {
            $colaboradores->push($this->linhaUsuario($usuario));
        }

        foreach (Ajudante::query()->orderBy('nome')->get() as $ajudante) {
            $colaboradores->push($this->linhaEquipe('ajudante', $ajudante->id, $ajudante->nome, $ajudante->telefone, $ajudante->ativo, route('usuarios.ajudantes.update', $ajudante), route('usuarios.ajudantes.situacao', $ajudante)));
        }

        foreach (Conferente::query()->orderBy('nome')->get() as $conferente) {
            $colaboradores->push($this->linhaEquipe('conferente', $conferente->id, $conferente->nome, $conferente->telefone, $conferente->ativo, route('usuarios.conferentes.update', $conferente), route('usuarios.conferentes.situacao', $conferente)));
        }

        $colaboradores = $colaboradores->sortBy('nome', SORT_NATURAL | SORT_FLAG_CASE)->values();
        $painel = null;
        $ficha = null;

        if (old('painel') === 'editar') {
            $base = $colaboradores->firstWhere('chave', (string) old('alvo'));
            if ($base) {
                $painel = 'editar';
                $ficha = $base;
                $ficha['nome'] = old('name', old('nome', $base['nome']));
                $ficha['email'] = old('email', $base['email']);
                $ficha['telefone'] = old('telefone', $base['telefone']);
                $ficha['cnh'] = old('cnh_validade', $base['cnh']);
            }
        } elseif (old('painel') === 'incluir' && session()->has('errors')) {
            $painel = 'incluir';
        }

        return view('usuarios', [
            'colaboradores' => $colaboradores,
            'ativos' => $colaboradores->where('ativo', true)->count(),
            'inativos' => $colaboradores->where('ativo', false)->count(),
            'perfis' => [
                ['valor' => Perfil::Administrador->value, 'rotulo' => Perfil::Administrador->rotulo()],
                ['valor' => Perfil::Operacional->value, 'rotulo' => Perfil::Operacional->rotulo()],
                ['valor' => Perfil::Motorista->value, 'rotulo' => Perfil::Motorista->rotulo()],
                ['valor' => 'ajudante', 'rotulo' => 'Ajudante'],
                ['valor' => 'conferente', 'rotulo' => 'Conferente'],
            ],
            'estado' => [
                'painel' => $painel,
                'ficha' => $ficha,
                'perfilNovo' => old('perfil', Perfil::Administrador->value),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $perfil = $request->string('perfil')->toString();

        if (in_array($perfil, ['ajudante', 'conferente'], true)) {
            $dados = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'telefone' => ['nullable', 'string', 'max:20'],
                'perfil' => ['required', Rule::in(['ajudante', 'conferente'])],
            ], [
                'name.required' => 'Informe o nome.',
                'perfil.required' => 'Escolha o perfil.',
            ]);

            $registro = ['nome' => $dados['name'], 'telefone' => $dados['telefone'] ?? null];
            if ($perfil === 'ajudante') {
                Ajudante::query()->create($registro);
            } else {
                Conferente::query()->create($registro);
            }

            return redirect()->route('usuarios.index')->with('ok', 'Colaborador cadastrado.');
        }

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'perfil' => ['required', Rule::in([Perfil::Administrador->value, Perfil::Operacional->value, Perfil::Motorista->value])],
            'telefone' => ['nullable', 'string', 'max:20'],
            'cnh_validade' => [Rule::requiredIf($perfil === Perfil::Motorista->value), 'nullable', 'date'],
        ], [
            'name.required' => 'Informe o nome.',
            'email.required' => 'Informe o e-mail.',
            'email.unique' => 'Este e-mail já está em uso.',
            'password.required' => 'Informe uma senha.',
            'password.min' => 'A senha precisa ter pelo menos 6 caracteres.',
            'perfil.required' => 'Escolha o perfil.',
            'cnh_validade.required' => 'Informe a validade da CNH do motorista.',
        ]);

        if ($perfil !== Perfil::Motorista->value) {
            $dados['cnh_validade'] = null;
        }

        User::query()->create([
            ...$dados,
            'empresa_id' => auth()->user()->empresa_id,
        ]);

        return redirect()->route('usuarios.index')->with('ok', 'Colaborador cadastrado.');
    }

    public function atualizar(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->empresa_id !== auth()->user()->empresa_id) {
            abort(404);
        }

        if (! in_array($usuario->perfil, [Perfil::Administrador, Perfil::Operacional, Perfil::Motorista], true)) {
            abort(404);
        }

        $motorista = $usuario->perfil === Perfil::Motorista;
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($usuario->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'cnh_validade' => [Rule::requiredIf($motorista), 'nullable', 'date'],
        ], [
            'name.required' => 'Informe o nome.',
            'email.required' => 'Informe o e-mail.',
            'email.unique' => 'Este e-mail já está em uso.',
            'password.min' => 'A senha precisa ter pelo menos 6 caracteres.',
            'cnh_validade.required' => 'Informe a validade da CNH do motorista.',
        ]);

        $atualizar = [
            'name' => $dados['name'],
            'email' => $dados['email'],
            'telefone' => $dados['telefone'] ?? null,
        ];

        if ($motorista) {
            $atualizar['cnh_validade'] = $dados['cnh_validade'];
        }

        if (! empty($dados['password'])) {
            $atualizar['password'] = $dados['password'];
        }

        $usuario->update($atualizar);

        return redirect()->route('usuarios.index')->with('ok', 'Colaborador atualizado.');
    }

    public function situacao(User $usuario): RedirectResponse
    {
        if ($usuario->empresa_id !== auth()->user()->empresa_id) {
            abort(404);
        }

        if ($usuario->id === auth()->id()) {
            return redirect()->route('usuarios.index')->withErrors(['usuario' => 'Você não pode desativar a própria conta.']);
        }

        $usuario->update(['ativo' => ! $usuario->ativo]);

        return redirect()->route('usuarios.index')->with('ok', $usuario->ativo ? 'Colaborador ativado.' : 'Colaborador desativado.');
    }

    public function atualizarMotorista(Request $request, User $usuario): RedirectResponse
    {
        $motorista = app(CondutorServico::class)->motoristas()->firstWhere('id', $usuario->id);
        if (! $motorista) {
            abort(404);
        }

        $dados = $request->validate([
            'telefone' => ['nullable', 'string', 'max:20'],
            'cnh_validade' => ['required', 'date'],
        ], [
            'cnh_validade.required' => 'Informe a data de vencimento da CNH.',
            'cnh_validade.date' => 'Informe a data de vencimento da CNH.',
        ]);
        $motorista->update($dados);

        return redirect()->route('usuarios.index')->with('ok', 'Cadastro do motorista atualizado.');
    }

    public function atualizarAjudante(Request $request, Ajudante $ajudante): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:20'],
        ], [
            'nome.required' => 'Informe o nome.',
        ]);
        $ajudante->update($dados);

        return redirect()->route('usuarios.index')->with('ok', 'Colaborador atualizado.');
    }

    public function situacaoAjudante(Ajudante $ajudante): RedirectResponse
    {
        $ajudante->update(['ativo' => ! $ajudante->ativo]);

        return redirect()->route('usuarios.index')->with('ok', $ajudante->ativo ? 'Colaborador ativado.' : 'Colaborador desativado.');
    }

    public function atualizarConferente(Request $request, Conferente $conferente): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:20'],
        ], [
            'nome.required' => 'Informe o nome.',
        ]);
        $conferente->update($dados);

        return redirect()->route('usuarios.index')->with('ok', 'Colaborador atualizado.');
    }

    public function situacaoConferente(Conferente $conferente): RedirectResponse
    {
        $conferente->update(['ativo' => ! $conferente->ativo]);

        return redirect()->route('usuarios.index')->with('ok', $conferente->ativo ? 'Colaborador ativado.' : 'Colaborador desativado.');
    }

    private function linhaUsuario(User $usuario): array
    {
        return [
            'chave' => 'usuario-'.$usuario->id,
            'tipo' => 'usuario',
            'id' => $usuario->id,
            'nome' => $usuario->name,
            'iniciais' => $this->iniciais($usuario->name),
            'email' => $usuario->email,
            'telefone' => $usuario->telefone ?? '',
            'perfil' => $usuario->perfil->value,
            'rotulo' => $usuario->perfil->rotulo(),
            'acesso' => true,
            'cnh' => $usuario->cnh_validade?->format('Y-m-d') ?? '',
            'cnh_texto' => $usuario->perfil === Perfil::Motorista ? Catalogo::situacaoCnh($usuario->cnh_validade) : null,
            'ativo' => (bool) $usuario->ativo,
            'proprio' => $usuario->id === auth()->id(),
            'acao' => route('usuarios.update', $usuario),
            'acao_situacao' => route('usuarios.situacao', $usuario),
        ];
    }

    private function linhaEquipe(string $tipo, int $id, string $nome, ?string $telefone, bool $ativo, string $acao, string $acaoSituacao): array
    {
        return [
            'chave' => $tipo.'-'.$id,
            'tipo' => $tipo,
            'id' => $id,
            'nome' => $nome,
            'iniciais' => $this->iniciais($nome),
            'email' => '',
            'telefone' => $telefone ?? '',
            'perfil' => $tipo,
            'rotulo' => $tipo === 'ajudante' ? 'Ajudante' : 'Conferente',
            'acesso' => false,
            'cnh' => '',
            'cnh_texto' => null,
            'ativo' => $ativo,
            'proprio' => false,
            'acao' => $acao,
            'acao_situacao' => $acaoSituacao,
        ];
    }

    private function iniciais(string $nome): string
    {
        $letras = collect(preg_split('/\s+/', trim($nome)))->filter()->take(2)
            ->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))
            ->implode('');

        return $letras !== '' ? $letras : '?';
    }
}
