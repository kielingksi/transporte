<?php

namespace App\Modules\Administrativo\Controllers;

use App\Http\Controllers\Controller;

use App\Core\Permissions\AccessLevel;
use App\Shared\Models\Colaborador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = Colaborador::orderBy('nome_colaborador')->paginate(10);

        $totalUsers = Colaborador::count();
        $adminCount = Colaborador::whereIn('perfil', ['admin', 'master'])->count();
        $managerCount = Colaborador::where('perfil', 'manager')->count();
        $userCount = Colaborador::where('perfil', 'user')->count();

        return view('users.index', compact('users', 'totalUsers', 'adminCount', 'managerCount', 'userCount'));
    }

    public function create()
    {
        $accessLevels = AccessLevel::active()->ordered()->get();

        return view('users.create', compact('accessLevels'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|string|max:255',
            'cpf' => 'nullable|string|max:20',
            'password' => 'required|string|min:6|confirmed',
            'access_level' => [
                'required',
                Rule::exists('access_levels', 'name')->where(fn ($q) => $q->where('is_active', true)),
            ],
            'is_active' => 'nullable|boolean',
        ]);

        $cpf = Colaborador::removeCpfMask($request->cpf);

        if ($cpf !== '') {
            $existe = Colaborador::whereRaw(
                'REPLACE(REPLACE(REPLACE(cpf, ".", ""), "-", ""), "/", "") = ?',
                [$cpf]
            )->exists();

            if ($existe) {
                return back()->withErrors(['cpf' => 'Este CPF já está cadastrado.'])->withInput();
            }
        }

        Colaborador::create([
            'nome_colaborador' => $request->name,
            'email_contato' => $request->email,
            'cpf' => $cpf !== '' ? Colaborador::formatCpf($cpf) : null,
            'senha' => Hash::make($request->password),
            'perfil' => $request->access_level,
            'login' => $request->email ?: ($cpf !== '' ? $cpf : null),
            'status' => $request->boolean('is_active', true),
        ]);

        return redirect()->route($request->input('voltar') === 'cadastro' ? 'home.cadastro' : 'users.index', $request->input('voltar') === 'cadastro' ? ['painel' => 'usuarios'] : [])
            ->with('success', 'Usuário criado com sucesso!');
    }

    public function show(Colaborador $user)
    {
        return view('users.show', compact('user'));
    }

    public function edit(Colaborador $user)
    {
        $accessLevels = AccessLevel::active()->ordered()->get();

        return view('users.edit', compact('user', 'accessLevels'));
    }

    public function editConta()
    {
        $user = auth()->user();
        $accessLevels = AccessLevel::ordered()->get();

        return view('users.edit', [
            'user' => $user,
            'accessLevels' => $accessLevels,
            'modoTrocaSenha' => true,
        ]);
    }

    public function updateConta(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'email' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $user->email_contato = $request->input('email');

        if ($request->filled('password')) {
            $user->senha = Hash::make($request->password);
        }

        $user->save();

        return redirect()->route('conta.troca-senha')
            ->with('success', 'E-mail e senha atualizados com sucesso!');
    }

    public function update(Request $request, Colaborador $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|string|max:255',
            'cpf' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:6|confirmed',
            'access_level' => [
                'required',
                Rule::exists('access_levels', 'name')->where(fn ($q) => $q->where('is_active', true)),
            ],
            'is_active' => 'nullable|boolean',
        ]);

        $cpf = Colaborador::removeCpfMask($request->cpf);

        if ($cpf !== '') {
            $existe = Colaborador::whereRaw(
                'REPLACE(REPLACE(REPLACE(cpf, ".", ""), "-", ""), "/", "") = ?',
                [$cpf]
            )->where('id', '!=', $user->id)->exists();

            if ($existe) {
                return back()->withErrors(['cpf' => 'Este CPF já está cadastrado para outro usuário.'])->withInput();
            }

            $user->cpf = Colaborador::formatCpf($cpf);
        }

        $user->nome_colaborador = $request->name;
        $user->email_contato = $request->email;
        $user->perfil = $request->access_level;
        $user->status = $request->boolean('is_active');
        if ($request->email || $cpf !== '') {
            $user->login = $request->email ?: $cpf;
        }

        if ($request->filled('password')) {
            $user->senha = Hash::make($request->password);
        }

        $user->save();

        return redirect()->route($request->input('voltar') === 'cadastro' ? 'home.cadastro' : 'users.index', $request->input('voltar') === 'cadastro' ? ['painel' => 'usuarios'] : [])
            ->with('success', 'Usuário atualizado com sucesso!');
    }

    public function destroy(Colaborador $user)
    {
        if (auth()->id() === $user->id) {
            return redirect()->route(request()->input('voltar') === 'cadastro' ? 'home.cadastro' : 'users.index', request()->input('voltar') === 'cadastro' ? ['painel' => 'usuarios'] : [])
                ->with('error', 'Você não pode excluir o próprio usuário logado.');
        }

        $user->delete();

        return redirect()->route(request()->input('voltar') === 'cadastro' ? 'home.cadastro' : 'users.index', request()->input('voltar') === 'cadastro' ? ['painel' => 'usuarios'] : [])
            ->with('success', 'Usuário excluído com sucesso!');
    }

    public function export()
    {
        $users = Colaborador::orderBy('nome_colaborador')->get();
        $fileName = 'cadastro_de_usuarios_' . date('Y-m-d_H-i-s') . '.csv';

        $csvContent = chr(0xEF) . chr(0xBB) . chr(0xBF);
        $csvContent .= "Nome;Email;CPF;Nível de Acesso;Status;Data de Criação\n";

        foreach ($users as $user) {
            $csvContent .= sprintf(
                "%s;%s;%s;%s;%s;%s\n",
                $user->name,
                $user->email ?: 'Não informado',
                $user->formatted_cpf,
                $user->access_level_name,
                $user->status ? 'Ativo' : 'Inativo',
                optional($user->created_at)->format('d/m/Y H:i')
            );
        }

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }
}
