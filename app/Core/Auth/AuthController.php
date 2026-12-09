<?php

namespace App\Core\Auth;

use App\Http\Controllers\Controller;

use App\Core\Auth\AutenticacaoColaborador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Shared\Models\User;

class AuthController extends Controller
{
    /**
     * Mostra o formulário de login
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Processa o login usando CPF e Senha do colaborador
     */
    public function login(Request $request)
    {
        $request->validate([
            'cpf' => 'required|string',
            'password' => 'required',
        ]);

        $resultado = app(AutenticacaoColaborador::class)->autenticar((string) $request->cpf, (string) $request->password);
        if ($resultado['colaborador'] === null) {
            return back()->withErrors([
                $resultado['campo'] => $resultado['erro'],
            ])->withInput($request->except('password'));
        }

        $colaborador = $resultado['colaborador'];

        Auth::guard('web')->login($colaborador, $request->has('remember'));
        $request->session()->regenerate();
        $request->session()->put('acesso_em', now());
        
        return redirect()->intended(route('home'))
            ->with('success', 'Login realizado com sucesso!')
            ->with('reset_menu_lateral', true);
    }

    /**
     * Processa o logout
     */
    public function logout(Request $request)
    {
        try {
            // Fazer logout do usuário primeiro (enquanto a sessão ainda está válida)
            Auth::logout();
            
            // Invalidar a sessão
            $request->session()->invalidate();
            
            // Regenerar o token da sessão para evitar problemas de CSRF
            $request->session()->regenerateToken();
            
            return redirect()->route('site')
                ->with('success', 'Logout realizado com sucesso!');
        } catch (\Exception $e) {
            // Em caso de erro, fazer logout forçado e redirecionar
            try {
                Auth::logout();
            } catch (\Exception $e2) {
                // Ignorar se já não estiver logado
            }
            
            // Limpar sessão manualmente se necessário
            try {
                $request->session()->flush();
            } catch (\Exception $e3) {
                // Ignorar se não houver sessão
            }
            
            return redirect()->route('site')
                ->with('info', 'Sessão encerrada.');
        }
    }
}
