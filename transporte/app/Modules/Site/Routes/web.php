<?php

use App\Modules\Site\Controllers\SiteAcessoController;
use App\Modules\Site\Controllers\SiteConteudoController;
use App\Modules\Site\Controllers\SiteEmailController;
use App\Modules\Site\Controllers\SiteManifestoController;
use App\Modules\Transporte\Controllers\TransportadoraController;
use App\Modules\Site\Controllers\TransportadoraCotacaoController;
use App\Modules\Transporte\Controllers\TransportadoraGpsController;
use App\Modules\Transporte\Controllers\TransportadoraPrevisaoCustoController;
use App\Modules\Transporte\Controllers\TransportadoraRhController;
use App\Modules\Transporte\Models\TransporteCc;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('home');
    }

    return view('site');
})->name('site');

Route::post('/cotacao', [TransportadoraCotacaoController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('cotacao.store');

Route::get('/cotacao/acompanhar', [TransportadoraCotacaoController::class, 'acompanhar'])
    ->middleware('throttle:30,1')
    ->name('cotacao.acompanhar');

Route::post('/site/acesso', [TransportadoraCotacaoController::class, 'entrar'])
    ->middleware('throttle:10,1')
    ->name('site.acesso');

Route::middleware('acesso.cotacao')->group(function () {
    Route::get('/site/inicio', [TransportadoraCotacaoController::class, 'inicio'])->name('site.inicio');
    Route::get('/site/atendimento', [TransportadoraCotacaoController::class, 'atendimento'])->name('site.atendimento');
    Route::get('/site/manifesto', [SiteManifestoController::class, 'painel'])->name('site.manifesto');
    Route::post('/site/manifesto', [SiteManifestoController::class, 'criar'])
        ->middleware('throttle:30,1')
        ->name('site.manifesto.criar');
    Route::post('/site/manifesto/motorista', [SiteManifestoController::class, 'criarMotorista'])
        ->middleware('throttle:30,1')
        ->name('site.manifesto.motorista');
    Route::post('/site/manifesto/concluir', [SiteManifestoController::class, 'concluirVarios'])
        ->middleware('throttle:30,1')
        ->name('site.manifesto.concluir-varios');
    Route::delete('/site/manifesto/numero/{numero}', [SiteManifestoController::class, 'excluir'])
        ->middleware('throttle:30,1')
        ->name('site.manifesto.excluir');
    Route::delete('/site/manifesto/cte/{id}', [SiteManifestoController::class, 'excluirCte'])
        ->middleware('throttle:30,1')
        ->name('site.manifesto.excluir-cte');
    Route::post('/site/manifesto/{id}/concluir', [SiteManifestoController::class, 'concluir'])
        ->middleware('throttle:30,1')
        ->name('site.manifesto.concluir');
    Route::post('/site/manifesto/{id}/editar', [SiteManifestoController::class, 'editar'])
        ->middleware('throttle:30,1')
        ->name('site.manifesto.editar');
    Route::get('/site/manifesto/{id}/foto/{slot}', [SiteManifestoController::class, 'foto'])
        ->where('slot', '[1-3]')
        ->name('site.manifesto.foto');
    Route::get('/site/cotacoes', function () {
        return redirect()->route('site.atendimento', array_merge(request()->query(), ['aba' => 'cotacao']));
    })->name('site.cotacoes');
    Route::get('/site/gps', function () {
        return view('site.gps');
    })->name('site.gps');
    Route::get('/site/modelos', function () {
        if (request()->query('aba') === 'recibo') {
            return redirect()->route('site.financeiro', ['aba' => 'recibo']);
        }

        return redirect()->route('site.gps', ['aba' => 'declaracao']);
    })->name('site.modelos');
    Route::get('/site/adm', [SiteConteudoController::class, 'painel'])->name('site.adm');
    Route::post('/site/adm', [SiteConteudoController::class, 'salvar'])
        ->middleware('throttle:30,1')
        ->name('site.adm.salvar');
    Route::get('/site/financeiro', function () {
        $centros = [];
        if (Schema::hasTable('transporte_cc')) {
            $centros = TransporteCc::query()
                ->where('status', true)
                ->orderBy('nome_cc')
                ->get(['id', 'nome_cc', 'nivel', 'id_pai'])
                ->map(fn ($item) => [
                    'id' => (int) $item->id,
                    'nome_cc' => $item->nome_cc,
                    'nivel' => (int) ($item->nivel ?? 1),
                    'id_pai' => $item->id_pai ? (int) $item->id_pai : null,
                ])
                ->values();
        }

        return view('site.financeiro', ['centros' => $centros]);
    })->name('site.financeiro');
    Route::get('/site/financeiro/mes', [TransportadoraPrevisaoCustoController::class, 'porMes'])
        ->middleware('throttle:60,1')
        ->name('site.financeiro.mes');
    Route::post('/site/financeiro', [TransportadoraPrevisaoCustoController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('site.financeiro.criar');
    Route::post('/site/financeiro/projetar', [TransportadoraPrevisaoCustoController::class, 'projetar'])
        ->middleware('throttle:20,1')
        ->name('site.financeiro.projetar');
    Route::get('/site/financeiro/centros-custo/buscar', [TransportadoraController::class, 'buscarCentroCustoTransportes'])
        ->middleware('throttle:60,1')
        ->name('site.financeiro.centros-custo.buscar');
    Route::post('/site/financeiro/centros-custo', [TransportadoraController::class, 'salvarCentroCustoTransportes'])
        ->middleware('throttle:30,1')
        ->name('site.financeiro.centros-custo.salvar');
    Route::put('/site/financeiro/{id}', [TransportadoraPrevisaoCustoController::class, 'update'])
        ->middleware('throttle:30,1')
        ->name('site.financeiro.atualizar');
    Route::delete('/site/financeiro/{id}', [TransportadoraPrevisaoCustoController::class, 'destroy'])
        ->middleware('throttle:30,1')
        ->name('site.financeiro.excluir');
    Route::get('/site/gps/pesquisar', [TransportadoraGpsController::class, 'pesquisar'])
        ->middleware('throttle:20,1')
        ->name('site.gps.pesquisar');
    Route::get('/site/cotacoes/cadastro-pj', [TransportadoraCotacaoController::class, 'cadastroPj'])->name('site.cotacoes.cadastro-pj');
    Route::put('/site/cotacoes/{cotacao}', [TransportadoraCotacaoController::class, 'atualizar'])->name('site.cotacoes.atualizar');
    Route::post('/site/acesso/sair', [TransportadoraCotacaoController::class, 'sair'])->name('site.acesso.sair');
    Route::post('/site/acesso/atividade', function () {
        return response()->noContent();
    })->name('site.acesso.atividade');
    Route::get('/site/rh', [SiteAcessoController::class, 'painel'])->name('site.rh');
    Route::get('/site/acessos', function () {
        return redirect()->route('site.rh', ['aba' => 'acessos']);
    })->name('site.acessos');
    Route::get('/site/acessos/usuarios', [SiteAcessoController::class, 'listar'])
        ->middleware('throttle:60,1')
        ->name('site.acessos.listar');
    Route::post('/site/acessos', [SiteAcessoController::class, 'criar'])
        ->middleware('throttle:30,1')
        ->name('site.acessos.criar');
    Route::get('/site/acessos/empresas/buscar', [SiteAcessoController::class, 'buscarEmpresa'])
        ->middleware('throttle:60,1')
        ->name('site.acessos.empresas.buscar');
    Route::post('/site/acessos/empresas', [SiteAcessoController::class, 'salvarEmpresa'])
        ->middleware('throttle:30,1')
        ->name('site.acessos.empresas.salvar');
    Route::get('/site/acessos/perfis/buscar', [SiteAcessoController::class, 'buscarPerfil'])
        ->middleware('throttle:60,1')
        ->name('site.acessos.perfis.buscar');
    Route::post('/site/acessos/perfis', [SiteAcessoController::class, 'salvarPerfil'])
        ->middleware('throttle:30,1')
        ->name('site.acessos.perfis.salvar');
    Route::get('/site/acessos/contratos', [TransportadoraRhController::class, 'listar'])
        ->middleware('throttle:60,1')
        ->name('site.acessos.contratos.listar');
    Route::post('/site/acessos/contratos', [TransportadoraRhController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('site.acessos.contratos.criar');
    Route::put('/site/acessos/contratos/{id}', [TransportadoraRhController::class, 'update'])
        ->middleware('throttle:30,1')
        ->name('site.acessos.contratos.atualizar');
    Route::delete('/site/acessos/contratos/{id}', [TransportadoraRhController::class, 'destroy'])
        ->middleware('throttle:30,1')
        ->name('site.acessos.contratos.excluir');
    Route::put('/site/acessos/{id}', [SiteAcessoController::class, 'atualizar'])
        ->middleware('throttle:30,1')
        ->name('site.acessos.atualizar');
    Route::get('/site/email', function () {
        $params = ['aba' => 'email'];
        $caixa = (string) request()->query('aba', '');
        if (in_array($caixa, ['entrada', 'saida'], true)) {
            $params['caixa'] = $caixa;
        }

        return redirect()->route('site.atendimento', $params);
    })->name('site.email');
    Route::post('/site/email/conta', [SiteEmailController::class, 'salvar'])
        ->middleware('throttle:20,1')
        ->name('site.email.salvar');
    Route::get('/site/email/entrada', [SiteEmailController::class, 'entrada'])
        ->middleware('throttle:20,1')
        ->name('site.email.entrada');
    Route::get('/site/email/saida', [SiteEmailController::class, 'saida'])
        ->middleware('throttle:20,1')
        ->name('site.email.saida');
    Route::get('/site/email/mensagem', [SiteEmailController::class, 'mensagem'])
        ->middleware('throttle:30,1')
        ->name('site.email.mensagem');
    Route::post('/site/email/enviar', [SiteEmailController::class, 'enviar'])
        ->middleware('throttle:20,1')
        ->name('site.email.enviar');
});

