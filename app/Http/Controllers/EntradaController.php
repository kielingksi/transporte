<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EntradaController extends Controller
{
    public function formulario(): View
    {
        return view('entrada');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'password.required' => 'Informe a senha.',
        ]);

        if (! Auth::attempt(['email' => $dados['email'], 'password' => $dados['password']], $request->boolean('lembrar'))) {
            return back()->withErrors(['email' => 'E-mail ou senha não conferem.'])->onlyInput('email');
        }

        $usuario = $request->user();
        $usuario->load('empresa');

        if (! $usuario->ativo || ($usuario->empresa && ! $usuario->empresa->ativa)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Este acesso está desativado.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->route('painel');
    }

    public function sair(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
