<?php

use App\Http\Controllers\CondutorController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\EntradaController;
use App\Http\Controllers\LancamentoController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\PendenciaController;
use App\Http\Controllers\ProtocoloController;
use App\Http\Controllers\RotaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VeiculoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/admin', '/painel');
Route::redirect('/admin/login', '/');

Route::middleware('guest')->group(function () {
    Route::get('/', [EntradaController::class, 'formulario'])->name('login');
    Route::post('/entrar', [EntradaController::class, 'entrar'])->name('entrar');
});

Route::middleware('auth')->group(function () {
    Route::post('/sair', [EntradaController::class, 'sair'])->name('sair');
    Route::get('/painel', [PainelController::class, 'index'])->name('painel');

    Route::middleware('perfil:plataforma')->group(function () {
        Route::get('/empresas', [EmpresaController::class, 'index'])->name('empresas.index');
        Route::post('/empresas', [EmpresaController::class, 'store'])->name('empresas.store');
        Route::post('/empresas/{empresa}', [EmpresaController::class, 'atualizar'])->name('empresas.update');
        Route::post('/empresas/{empresa}/situacao', [EmpresaController::class, 'situacao'])->name('empresas.situacao');
    });

    Route::middleware('perfil:administrador')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::post('/usuarios/{usuario}/situacao', [UsuarioController::class, 'situacao'])->name('usuarios.situacao');
        Route::post('/usuarios/motoristas/{usuario}', [UsuarioController::class, 'atualizarMotorista'])->name('usuarios.motoristas.update');
        Route::post('/usuarios/ajudantes/{ajudante}', [UsuarioController::class, 'atualizarAjudante'])->name('usuarios.ajudantes.update');
        Route::post('/usuarios/ajudantes/{ajudante}/situacao', [UsuarioController::class, 'situacaoAjudante'])->name('usuarios.ajudantes.situacao');
        Route::post('/usuarios/conferentes/{conferente}', [UsuarioController::class, 'atualizarConferente'])->name('usuarios.conferentes.update');
        Route::post('/usuarios/conferentes/{conferente}/situacao', [UsuarioController::class, 'situacaoConferente'])->name('usuarios.conferentes.situacao');
        Route::post('/usuarios/{usuario}', [UsuarioController::class, 'atualizar'])->name('usuarios.update')->whereNumber('usuario');

        Route::get('/veiculos', [VeiculoController::class, 'index'])->name('veiculos.index');
        Route::post('/veiculos', [VeiculoController::class, 'store'])->name('veiculos.store');
        Route::post('/veiculos/{veiculo}/situacao', [VeiculoController::class, 'situacao'])->name('veiculos.situacao');
        Route::post('/veiculos/{veiculo}', [VeiculoController::class, 'atualizar'])->name('veiculos.update')->whereNumber('veiculo');
    });

    Route::middleware('perfil:administrador,operacional')->group(function () {
        Route::get('/rotas', [RotaController::class, 'index'])->name('rotas.index');
        Route::get('/rotas/resumo', [RotaController::class, 'resumo'])->name('rotas.resumo');
        Route::get('/rotas/{rota}', [RotaController::class, 'show'])->name('rotas.show');
        Route::get('/rotas/{rota}/status', [RotaController::class, 'status'])->name('rotas.status');
        Route::get('/protocolos/{protocolo}', [ProtocoloController::class, 'show'])->name('protocolos.show');
    });

    Route::middleware('perfil:operacional')->group(function () {
        Route::post('/rotas', [RotaController::class, 'store'])->name('rotas.store');
        Route::post('/rotas/{rota}/equipe', [RotaController::class, 'equipe'])->name('rotas.equipe');
        Route::post('/rotas/{rota}/lancar', [RotaController::class, 'lancar'])->name('rotas.lancar')->whereNumber('rota');
        Route::post('/rotas/{rota}/excluir', [RotaController::class, 'excluir'])->name('rotas.excluir');

        Route::get('/pendencias', [PendenciaController::class, 'index'])->name('pendencias.index');
        Route::post('/pendencias/{pendencia}/resolver', [PendenciaController::class, 'resolver'])->name('pendencias.resolver');

        Route::get('/condutor', [CondutorController::class, 'index'])->name('condutor.index');
        Route::post('/condutor', [CondutorController::class, 'store'])->name('condutor.store');
        Route::post('/condutor/{pendencia}/resolver', [CondutorController::class, 'resolver'])->name('condutor.resolver');
    });

    Route::middleware('perfil:motorista')->group(function () {
        Route::get('/lancamentos', [LancamentoController::class, 'index'])->name('lancamentos.index');
        Route::post('/lancamentos', [LancamentoController::class, 'store'])->name('lancamentos.store');
        Route::get('/lancamentos/status', [LancamentoController::class, 'status'])->name('lancamentos.status');
        Route::get('/lancamentos/rotas/{rota}', [LancamentoController::class, 'rota'])->name('lancamentos.rota')->whereNumber('rota');
    });
});
