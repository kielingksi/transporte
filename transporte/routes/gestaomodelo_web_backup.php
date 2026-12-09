<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Modules\Administrativo\Controllers\UserController;
use App\Core\Auth\AuthController;
use App\Modules\Administrativo\Controllers\AccessLevelController;
use App\Modules\Administrativo\Controllers\TratarTelecomController;
use App\Http\Controllers\FinanceiroMovimentacaoController;
use App\Http\Controllers\TipoEventoController;
use App\Http\Controllers\CentroCustoController;
use App\Http\Controllers\FormaPagamentoController;
use App\Modules\Administrativo\Controllers\TelecomController;
use App\Modules\Administrativo\Controllers\EmpresaController;
use App\Modules\Administrativo\Controllers\OperadoraController;
use App\Modules\Administrativo\Controllers\ContaController;
use App\Modules\Administrativo\Controllers\CategoriaCCController;
use App\Modules\Administrativo\Controllers\CentroCustoTelController;
use App\Modules\Administrativo\Controllers\ColaboradorController;
use App\Modules\Administrativo\Controllers\TelefoneController;
use App\Modules\Administrativo\Controllers\PlanoController;
use App\Modules\Administrativo\Controllers\TipoEventoTelController;
use App\Modules\Administrativo\Controllers\PosicaoFaturaController;
use App\Modules\Administrativo\Controllers\HomeController;
use App\Http\Controllers\MemorandoController;
use App\Modules\Administrativo\Controllers\ImportacaoController;
use App\Http\Controllers\ConfiguracoesController;
use App\Modules\Administrativo\Controllers\VinculoController;
use App\Modules\Administrativo\Controllers\TelecomPerfilController;
use App\Http\Controllers\ComissaoTerceirosController;

// Rotas de autenticação
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


// Rotas protegidas
Route::middleware(['auth', 'define.helpers'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('home');
    });
    
    
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    
    // Rota temporária para debug de importação
    Route::get('/debug-importacao', function () {
        $total = \DB::table('telecom_tratar_importacao')->count();
        $ultimos = \DB::table('telecom_tratar_importacao')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        
        $porEmpresa = \DB::table('telecom_tratar_importacao as tti')
            ->leftJoin('telecom_empresas as e', 'tti.id_empresa', '=', 'e.id')
            ->selectRaw('e.razao_social, COUNT(*) as total, MAX(tti.created_at) as ultima_importacao')
            ->groupBy('e.razao_social')
            ->get();
        
        return response()->json([
            'total_registros' => $total,
            'por_empresa' => $porEmpresa,
            'ultimos_10' => $ultimos
        ]);
    })->name('debug.importacao');
    
        Route::get('/import', function () {
            return view('import');
        })->name('import')->middleware('permission:view_import');
        
        // Rotas de tratar telecom com controle de permissão
        Route::get('/tratar-telecom', [TratarTelecomController::class, 'index'])->name('tratar-telecom.index')->middleware('permission:view_tratar_telecom');
        
        // Rotas de Gestão Parceiro - cópia exata de Gestão de Contas, mas independente
        Route::get('/gestao-parceiro', [TratarTelecomController::class, 'indexParceiro'])->name('gestao-parceiro.index')->middleware('permission:view_gestao_parceiro');
        
        // Rotas de Gestão Empresa - mesma base da Gestão Master, mas com abas específicas
        Route::get('/gestao-empresa', [TratarTelecomController::class, 'indexEmpresa'])->name('gestao-empresa.index')->middleware('permission:view_tratar_telecom');
        Route::get('/gestao-empresa/listar-historico', [TratarTelecomController::class, 'listarHistoricoEmpresa'])->name('gestao-empresa.listar-historico')->middleware('permission:view_tratar_telecom');
        
        // Rotas de Gestão ADM - mesma funcionalidade de Gestão de Contas (usa telecom_historico_contas)
        Route::get('/gestao-adm', [TratarTelecomController::class, 'indexADM'])->name('gestao-adm.index')->middleware('permission:view_tratar_telecom');
        
        // Rotas de Gestão Admin - mesma funcionalidade de Gestão Master, mas sem Processar, Histórico e Importar
        Route::get('/gestao-admin', [TratarTelecomController::class, 'indexAdmin'])->name('gestao-admin.index')->middleware('permission:view_tratar_telecom');

        // Rotas AJAX para Gestão ADM
        Route::get('/gestao-adm/listar-tratamento', [TratarTelecomController::class, 'listarTratamentoADM'])->name('gestao-adm.listar-tratamento');
        Route::post('/gestao-adm/filtrar-eventos', [TratarTelecomController::class, 'filtrarEventosADM'])->name('gestao-adm.filtrar-eventos');
        Route::post('/gestao-adm/filtrar-dados-processar-detalhado', [TratarTelecomController::class, 'filtrarDadosProcessarDetalhadoADM'])->name('gestao-adm.filtrar-dados-processar-detalhado');
        Route::post('/gestao-adm/exportar-excel-analisar', [TratarTelecomController::class, 'exportarExcelAnalisarADM'])->name('gestao-adm.exportar-excel-analisar');
        Route::get('/tratar-telecom/create', [TratarTelecomController::class, 'create'])->name('tratar-telecom.create')->middleware('permission:create_tratar_telecom');
        Route::post('/tratar-telecom', [TratarTelecomController::class, 'store'])->name('tratar-telecom.store')->middleware('permission:create_tratar_telecom');
        Route::get('/tratar-telecom/{tratarTelecom}', [TratarTelecomController::class, 'show'])->name('tratar-telecom.show')->middleware('permission:view_tratar_telecom');
        Route::get('/tratar-telecom/{tratarTelecom}/edit', [TratarTelecomController::class, 'edit'])->name('tratar-telecom.edit')->middleware('permission:edit_tratar_telecom');
        Route::put('/tratar-telecom/{tratarTelecom}', [TratarTelecomController::class, 'update'])->name('tratar-telecom.update')->middleware('permission:edit_tratar_telecom');
        Route::delete('/tratar-telecom/{tratarTelecom}', [TratarTelecomController::class, 'destroy'])->name('tratar-telecom.destroy')->middleware('permission:delete_tratar_telecom');
        Route::post('/tratar-telecom/excluir-importacao', [TratarTelecomController::class, 'excluirImportacao'])->name('tratar-telecom.excluir-importacao');
        Route::get('/tratar-telecom/contar-registros-importacao', [TratarTelecomController::class, 'contarRegistrosImportacao'])->name('tratar-telecom.contar-registros-importacao');
        Route::get('/tratar-telecom/obter-nome-empresa-conta', [TratarTelecomController::class, 'obterNomeEmpresaConta'])->name('tratar-telecom.obter-nome-empresa-conta');
        Route::post('/tratar-telecom/limpar-tabela-importacao', [TratarTelecomController::class, 'limparTabelaImportacao'])->name('tratar-telecom.limpar-tabela-importacao');
        Route::post('/tratar-telecom/update-inline', [TratarTelecomController::class, 'updateInline'])->name('tratar-telecom.update-inline');
        Route::get('/tratar-telecom/listar-cobranca', [TratarTelecomController::class, 'listarCobranca'])->name('tratar-telecom.listar-cobranca');
        Route::post('/tratar-telecom/salvar-cobranca', [TratarTelecomController::class, 'salvarCobranca'])->name('tratar-telecom.salvar-cobranca');
        Route::post('/tratar-telecom/excluir-cobranca', [TratarTelecomController::class, 'excluirCobranca'])->name('tratar-telecom.excluir-cobranca');
Route::post('/tratar-telecom/filtrar-eventos', [TratarTelecomController::class, 'filtrarEventos'])->name('tratar-telecom.filtrar-eventos');
Route::post('/tratar-telecom/atualizar-multiplos-eventos', [TratarTelecomController::class, 'atualizarMultiplosEventos'])->name('tratar-telecom.atualizar-multiplos-eventos');
Route::post('/tratar-telecom/filtrar-telefones', [TratarTelecomController::class, 'filtrarTelefones'])->name('tratar-telecom.filtrar-telefones');
Route::post('/tratar-telecom/telefones-sem-campo', [TratarTelecomController::class, 'telefonesSemCampo'])->name('tratar-telecom.telefones-sem-campo');
Route::post('/tratar-telecom/atualizar-multiplos-telefones', [TratarTelecomController::class, 'atualizarMultiplosTelefones'])->name('tratar-telecom.atualizar-multiplos-telefones');
Route::post('/tratar-telecom/filtrar-dados-processar', [TratarTelecomController::class, 'filtrarDadosProcessar'])->name('tratar-telecom.filtrar-dados-processar');
Route::post('/tratar-telecom/filtrar-dados-processar-detalhado', [TratarTelecomController::class, 'filtrarDadosProcessarDetalhado'])->name('tratar-telecom.filtrar-dados-processar-detalhado');
Route::get('/tratar-telecom/buscar-eventos-autocomplete', [TratarTelecomController::class, 'buscarEventosAutocomplete'])->name('tratar-telecom.buscar-eventos-autocomplete');
Route::get('/tratar-telecom/buscar-vencimentos-disponiveis', [TratarTelecomController::class, 'buscarVencimentosDisponiveis'])->name('tratar-telecom.buscar-vencimentos-disponiveis');
Route::post('/tratar-telecom/exportar-excel-analisar', [TratarTelecomController::class, 'exportarExcelAnalisar'])->name('tratar-telecom.exportar-excel-analisar');
Route::post('/tratar-telecom/salvar-edicao-registros', [TratarTelecomController::class, 'salvarEdicaoRegistros'])->name('tratar-telecom.salvar-edicao-registros');
Route::post('/tratar-telecom/processar-planos-contratados', [TratarTelecomController::class, 'processarPlanosContratados'])->name('tratar-telecom.processar-planos-contratados');
Route::post('/tratar-telecom/processar-planos-percentual', [TratarTelecomController::class, 'processarPlanosPercentual'])->name('tratar-telecom.processar-planos-percentual');
Route::post('/tratar-telecom/processar-revisar-conta', [TratarTelecomController::class, 'processarRevisarConta'])->name('tratar-telecom.processar-revisar-conta');
Route::post('/tratar-telecom/remover-processamento', [TratarTelecomController::class, 'removerProcessamento'])->name('tratar-telecom.remover-processamento');
Route::post('/tratar-telecom/exportar-relatorio-fechamento', [TratarTelecomController::class, 'exportarRelatorioFechamento'])->name('tratar-telecom.exportar-relatorio-fechamento');
Route::post('/tratar-telecom/exportar-resumo-fechamento', [TratarTelecomController::class, 'exportarResumoFechamento'])->name('tratar-telecom.exportar-resumo-fechamento');
Route::post('/tratar-telecom/template-relfech', [TratarTelecomController::class, 'templateRelatorioFechamento'])->name('tratar-telecom.template-relfech');
Route::post('/tratar-telecom/exportar-relatorio-agrupado-telefone', [TratarTelecomController::class, 'exportarRelatorioAgrupadoTelefone'])->name('tratar-telecom.exportar-relatorio-agrupado-telefone');
Route::post('/tratar-telecom/exportar-consumo', [TratarTelecomController::class, 'exportarConsumo'])->name('tratar-telecom.exportar-consumo');
Route::post('/tratar-telecom/filtrar-planos-inseridos', [TratarTelecomController::class, 'filtrarPlanosInseridos'])->name('tratar-telecom.filtrar-planos-inseridos');
Route::post('/tratar-telecom/filtrar-conta-resumida', [TratarTelecomController::class, 'filtrarContaResumida'])->name('tratar-telecom.filtrar-conta-resumida');
Route::post('/tratar-telecom/exportar-integracao', [TratarTelecomController::class, 'exportarIntegracao'])->name('tratar-telecom.exportar-integracao');
Route::post('/tratar-telecom/importar-vinculos', [TratarTelecomController::class, 'importarVinculos'])->name('tratar-telecom.importar-vinculos');
Route::get('/tratar-telecom/baixar-modelo-vinculos', [TratarTelecomController::class, 'baixarModeloVinculos'])->name('tratar-telecom.baixar-modelo-vinculos');
Route::get('/tratar-telecom/exportar-modelo-importacao', [TratarTelecomController::class, 'exportarModeloImportacao'])->name('tratar-telecom.exportar-modelo-importacao');
Route::post('/tratar-telecom/salvar-colaboradores', [TratarTelecomController::class, 'salvarColaboradores'])->name('tratar-telecom.salvar-colaboradores');
Route::post('/tratar-telecom/salvar-colaboradores-multiplos', [TratarTelecomController::class, 'salvarColaboradoresMultiplos'])->name('tratar-telecom.salvar-colaboradores-multiplos');
Route::post('/tratar-telecom/transferir-historico', [TratarTelecomController::class, 'transferirHistorico'])->name('tratar-telecom.transferir-historico');
Route::post('/tratar-telecom/transferir-tratamento', [TratarTelecomController::class, 'transferirTratamento'])->name('tratar-telecom.transferir-tratamento');
Route::post('/tratar-telecom/transferir-linha-historico', [TratarTelecomController::class, 'transferirLinhaHistorico'])->name('tratar-telecom.transferir-linha-historico');
Route::post('/tratar-telecom/transferir-linha-tratamento', [TratarTelecomController::class, 'transferirLinhaTratamento'])->name('tratar-telecom.transferir-linha-tratamento');
Route::post('/tratar-telecom/editar-evento', [TratarTelecomController::class, 'editarEvento'])->name('tratar-telecom.editar-evento');

// ===== ROTAS GESTÃO PARCEIRO - Cópia exata de Gestão de Contas, mas independente =====
Route::post('/gestao-parceiro/filtrar-eventos', [TratarTelecomController::class, 'filtrarEventosParceiro'])->name('gestao-parceiro.filtrar-eventos');
Route::post('/gestao-parceiro/atualizar-multiplos-eventos', [TratarTelecomController::class, 'atualizarMultiplosEventosParceiro'])->name('gestao-parceiro.atualizar-multiplos-eventos');
Route::post('/gestao-parceiro/filtrar-telefones', [TratarTelecomController::class, 'filtrarTelefonesParceiro'])->name('gestao-parceiro.filtrar-telefones');
Route::post('/gestao-parceiro/telefones-sem-campo', [TratarTelecomController::class, 'telefonesSemCampoParceiro'])->name('gestao-parceiro.telefones-sem-campo');
Route::post('/gestao-parceiro/atualizar-multiplos-telefones', [TratarTelecomController::class, 'atualizarMultiplosTelefonesParceiro'])->name('gestao-parceiro.atualizar-multiplos-telefones');
Route::post('/gestao-parceiro/filtrar-dados-processar', [TratarTelecomController::class, 'filtrarDadosProcessarParceiro'])->name('gestao-parceiro.filtrar-dados-processar');
Route::post('/gestao-parceiro/filtrar-dados-processar-detalhado', [TratarTelecomController::class, 'filtrarDadosProcessarDetalhadoParceiro'])->name('gestao-parceiro.filtrar-dados-processar-detalhado');
Route::get('/gestao-parceiro/buscar-eventos-autocomplete', [TratarTelecomController::class, 'buscarEventosAutocompleteParceiro'])->name('gestao-parceiro.buscar-eventos-autocomplete');
Route::get('/gestao-parceiro/buscar-vencimentos-disponiveis', [TratarTelecomController::class, 'buscarVencimentosDisponiveisParceiro'])->name('gestao-parceiro.buscar-vencimentos-disponiveis');
Route::post('/gestao-parceiro/exportar-excel-analisar', [TratarTelecomController::class, 'exportarExcelAnalisarParceiro'])->name('gestao-parceiro.exportar-excel-analisar');
Route::post('/gestao-parceiro/salvar-edicao-registros', [TratarTelecomController::class, 'salvarEdicaoRegistrosParceiro'])->name('gestao-parceiro.salvar-edicao-registros');
Route::post('/gestao-parceiro/processar-planos-contratados', [TratarTelecomController::class, 'processarPlanosContratadosParceiro'])->name('gestao-parceiro.processar-planos-contratados');
Route::post('/gestao-parceiro/processar-planos-percentual', [TratarTelecomController::class, 'processarPlanosPercentualParceiro'])->name('gestao-parceiro.processar-planos-percentual');
Route::post('/gestao-parceiro/processar-revisar-conta', [TratarTelecomController::class, 'processarRevisarContaParceiro'])->name('gestao-parceiro.processar-revisar-conta');
Route::post('/gestao-parceiro/remover-processamento', [TratarTelecomController::class, 'removerProcessamentoParceiro'])->name('gestao-parceiro.remover-processamento');
Route::post('/gestao-parceiro/exportar-relatorio-fechamento', [TratarTelecomController::class, 'exportarRelatorioFechamentoParceiro'])->name('gestao-parceiro.exportar-relatorio-fechamento');
Route::post('/gestao-parceiro/template-relfech', [TratarTelecomController::class, 'templateRelatorioFechamentoParceiro'])->name('gestao-parceiro.template-relfech');
Route::post('/gestao-parceiro/exportar-relatorio-agrupado-telefone', [TratarTelecomController::class, 'exportarRelatorioAgrupadoTelefoneParceiro'])->name('gestao-parceiro.exportar-relatorio-agrupado-telefone');
Route::post('/gestao-parceiro/filtrar-planos-inseridos', [TratarTelecomController::class, 'filtrarPlanosInseridosParceiro'])->name('gestao-parceiro.filtrar-planos-inseridos');
Route::post('/gestao-parceiro/filtrar-conta-resumida', [TratarTelecomController::class, 'filtrarContaResumidaParceiro'])->name('gestao-parceiro.filtrar-conta-resumida');
Route::post('/gestao-parceiro/exportar-integracao', [TratarTelecomController::class, 'exportarIntegracaoParceiro'])->name('gestao-parceiro.exportar-integracao');
Route::post('/gestao-parceiro/importar-vinculos', [TratarTelecomController::class, 'importarVinculosParceiro'])->name('gestao-parceiro.importar-vinculos');
Route::get('/gestao-parceiro/baixar-modelo-vinculos', [TratarTelecomController::class, 'baixarModeloVinculosParceiro'])->name('gestao-parceiro.baixar-modelo-vinculos');
Route::get('/gestao-parceiro/exportar-modelo-importacao', [TratarTelecomController::class, 'exportarModeloImportacaoParceiro'])->name('gestao-parceiro.exportar-modelo-importacao');
Route::post('/gestao-parceiro/salvar-colaboradores', [TratarTelecomController::class, 'salvarColaboradoresParceiro'])->name('gestao-parceiro.salvar-colaboradores');
Route::post('/gestao-parceiro/salvar-colaboradores-multiplos', [TratarTelecomController::class, 'salvarColaboradoresMultiplosParceiro'])->name('gestao-parceiro.salvar-colaboradores-multiplos');
Route::post('/gestao-parceiro/transferir-historico', [TratarTelecomController::class, 'transferirHistoricoParceiro'])->name('gestao-parceiro.transferir-historico');
Route::post('/gestao-parceiro/transferir-tratamento', [TratarTelecomController::class, 'transferirTratamentoParceiro'])->name('gestao-parceiro.transferir-tratamento');
Route::post('/gestao-parceiro/transferir-linha-historico', [TratarTelecomController::class, 'transferirLinhaHistoricoParceiro'])->name('gestao-parceiro.transferir-linha-historico');
Route::post('/gestao-parceiro/transferir-linha-tratamento', [TratarTelecomController::class, 'transferirLinhaTratamentoParceiro'])->name('gestao-parceiro.transferir-linha-tratamento');
Route::post('/gestao-parceiro/editar-evento', [TratarTelecomController::class, 'editarEventoParceiro'])->name('gestao-parceiro.editar-evento');
Route::get('/gestao-parceiro/listar-tratamento', [TratarTelecomController::class, 'listarTratamentoParceiro'])->name('gestao-parceiro.listar-tratamento');
Route::get('/gestao-parceiro/listar-historico', [TratarTelecomController::class, 'listarHistoricoParceiro'])->name('gestao-parceiro.listar-historico');
Route::post('/gestao-parceiro/excluir-importacao', [TratarTelecomController::class, 'excluirImportacaoParceiro'])->name('gestao-parceiro.excluir-importacao');
Route::get('/gestao-parceiro/contar-registros-importacao', [TratarTelecomController::class, 'contarRegistrosImportacaoParceiro'])->name('gestao-parceiro.contar-registros-importacao');
Route::post('/gestao-parceiro/limpar-tabela-importacao', [TratarTelecomController::class, 'limparTabelaImportacaoParceiro'])->name('gestao-parceiro.limpar-tabela-importacao');
Route::post('/gestao-parceiro/update-inline', [TratarTelecomController::class, 'updateInlineParceiro'])->name('gestao-parceiro.update-inline');
Route::get('/gestao-parceiro/listar-cobranca', [TratarTelecomController::class, 'listarCobrancaParceiro'])->name('gestao-parceiro.listar-cobranca');
Route::post('/gestao-parceiro/salvar-cobranca', [TratarTelecomController::class, 'salvarCobrancaParceiro'])->name('gestao-parceiro.salvar-cobranca');
Route::post('/gestao-parceiro/excluir-cobranca', [TratarTelecomController::class, 'excluirCobrancaParceiro'])->name('gestao-parceiro.excluir-cobranca');
// ===== FIM ROTAS GESTÃO PARCEIRO =====

// Gestão de Registros
Route::get('/telecom/gestao-registros', function () {
    return view('telecom.gestao-registros');
})->name('telecom.gestao-registros')->middleware('permission:view_telecom');

Route::get('/telecom/gestao-registros/listar-tratamento', [TratarTelecomController::class, 'listarTratamento'])->name('telecom.gestao-registros.listar-tratamento');
Route::get('/telecom/gestao-registros/listar-historico', [TratarTelecomController::class, 'listarHistorico'])->name('telecom.gestao-registros.listar-historico');
        
// Rota para processar conta
Route::get('/telecom/processar-conta', function () {
    // Buscar registros da tabela telecom_tratar_importacao com tipo_processamento=1
    $registros = \DB::table('telecom_tratar_importacao')
        ->where('tipo_processamento', '1')
        ->orderBy('created_at', 'desc')
        ->paginate(50);

    // Buscar dados para os filtros
    $empresas = \DB::table('telecom_empresas')->orderBy('razao_social')->get();
    $operadoras = \DB::table('telecom_operadoras')->orderBy('nome_operadora')->get();
    $contas = \DB::table('telecom_contas')->orderBy('nome_conta')->get();
    
    // Buscar telefones únicos que existem na tabela telecom_tratar_importacao
    $telefones = \DB::table('telecom_tratar_importacao')
        ->select('tel')
        ->distinct()
        ->orderBy('tel')
        ->get();
    
    // Buscar resumo das importações agrupadas (para aba Importar)
    $importacoes = \DB::table('telecom_tratar_importacao')
        ->selectRaw('
            id_empresa,
            id_operadora,
            id_conta,
            data_vencimento,
            COUNT(*) as total_registros,
            SUM(CAST(valor_empresa AS DECIMAL(10,2))) as soma_valores,
            COUNT(DISTINCT tel) as qtd_telefones_unicos,
            MIN(created_at) as created_at
        ')
        ->groupBy('id_empresa', 'id_operadora', 'id_conta', 'data_vencimento')
        ->orderBy('id_empresa')
        ->orderBy('id_operadora')
        ->orderBy('id_conta')
        ->paginate(10);
    
    return view('telecom.processar-conta', compact('registros', 'empresas', 'operadoras', 'contas', 'telefones', 'importacoes'));
})->name('telecom.processar-conta')->middleware('permission:view_telecom');

// Rotas para funcionalidades de processamento
Route::post('/telecom/processar-conta/processar-planos', [ImportacaoController::class, 'processarPlanosContratados'])->name('telecom.processar-conta.processar-planos')->middleware('permission:create_telecom_importacao');
Route::post('/telecom/processar-conta/remover-processamento', [ImportacaoController::class, 'removerProcessamento'])->name('telecom.processar-conta.remover-processamento')->middleware('permission:delete_telecom_importacao');
Route::get('/telecom/processar-conta/outros-resultados', function () {
    // Buscar dados agrupados por conta com somas e total de telefones únicos
    // SEM FILTROS - soma todos os registros da tabela telecom_tratar_importacao
    // Valor Operadora: soma do campo valor de todos os registros
    // Valor Empresa: soma do campo valor_empresa de todos os registros
    $resultados = \DB::table('telecom_tratar_importacao')
        ->selectRaw('
            id_conta,
            COUNT(DISTINCT tel) as total_telefones,
            SUM(CAST(valor AS DECIMAL(10,2))) as valor_operadora,
            SUM(CAST(valor_empresa AS DECIMAL(10,2))) as valor_empresa
        ')
        ->groupBy('id_conta')
        ->orderBy('id_conta')
        ->get();

    // Buscar nomes das contas
    $contas = \DB::table('telecom_contas')->pluck('nome_conta', 'id');
    
    // Adicionar nome da conta aos resultados
    $resultados->transform(function ($item) use ($contas) {
        $item->conta = $contas[$item->id_conta] ?? 'N/A';
        return $item;
    });

    return response()->json([
        'success' => true,
        'data' => $resultados
    ]);
        })->name('telecom.processar-conta.outros-resultados')->middleware('permission:view_telecom');

// Rota para carregar resumo por conta
Route::get('/telecom/processar-conta/resumo-conta', function (Request $request) {
    try {
        // Verificar se o usuário está autenticado
        if (!auth()->check()) {
            return response()->json(['error' => 'Usuário não autenticado'], 401);
        }
        
        // Buscar registros agrupados por conta
        $query = \DB::table('telecom_tratar_importacao')
            ->join('contas', 'telecom_tratar_importacao.id_conta', '=', 'contas.id')
            ->selectRaw('
                contas.nome_conta,
                SUM(telecom_tratar_importacao.valor) as valor,
                SUM(telecom_tratar_importacao.valor_empresa) as valor_empresa,
                COUNT(DISTINCT telecom_tratar_importacao.tel) as qtd_telefones
            ')
            ->groupBy('telecom_tratar_importacao.id_conta', 'contas.nome_conta')
            ->orderBy('contas.nome_conta');
        
        // Aplicar filtros se fornecidos
        if ($request->filled('id_empresa')) {
            $query->where('telecom_tratar_importacao.id_empresa', $request->input('id_empresa'));
        }
        
        if ($request->filled('id_operadora')) {
            $query->where('telecom_tratar_importacao.id_operadora', $request->input('id_operadora'));
        }
        
        if ($request->filled('id_conta')) {
            $query->where('telecom_tratar_importacao.id_conta', $request->input('id_conta'));
        }
        
        $registros = $query->get();
        
        return response()->json([
            'success' => true,
            'data' => $registros
        ]);
        
    } catch (\Exception $e) {
        \Log::error('Erro ao carregar resumo por conta: ' . $e->getMessage());
        return response()->json(['error' => 'Erro ao carregar dados'], 500);
    }
})->name('telecom.processar-conta.resumo-conta')->middleware('permission:view_telecom');

// Rota para exportar registros do processar conta
Route::post('/telecom/processar-conta/exportar', function (Request $request) {
    try {
        // Verificar se o usuário está autenticado
        if (!auth()->check()) {
            return response()->json(['error' => 'Usuário não autenticado'], 401);
        }
        
        // Buscar registros da tabela telecom_tratar_importacao com ve=1
        $query = \DB::table('telecom_tratar_importacao')
            ->where('ve', '1')
            ->orderBy('created_at', 'desc');
        
        // Aplicar filtros se fornecidos
        if ($request->filled('id_empresa')) {
            $query->where('id_empresa', $request->input('id_empresa'));
        }
        
        if ($request->filled('id_operadora')) {
            $query->where('id_operadora', $request->input('id_operadora'));
        }
        
        if ($request->filled('id_conta')) {
            $query->where('id_conta', $request->input('id_conta'));
        }
        
        if ($request->filled('telefone')) {
            $query->where('tel', 'like', '%' . $request->input('telefone') . '%');
        }
        
        $registros = $query->get();
        
        // Criar CSV
        $filename = 'registros_telecom_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0'
        ];
        
        $callback = function() use ($registros) {
            $file = fopen('php://output', 'w');
            
            // Adicionar BOM para UTF-8
            fwrite($file, "\xEF\xBB\xBF");
            
            // Calcular valor total do campo valor_empresa
            $valorTotal = 0;
            foreach ($registros as $registro) {
                if ($registro->valor_empresa) {
                    $valorTotal += floatval($registro->valor_empresa);
                }
            }
            $valorTotalFormatado = str_replace('.', ',', number_format($valorTotal, 2, '.', ''));
            
            // Adicionar informações fixas nas primeiras 12 linhas
            fputcsv($file, ['ASSOCIACAO ATLETICA BANCO DO BRASIL'], ';');
            fputcsv($file, ['R. PAUL A. HARRYS, 350 - CINQUENTENARIO'], ';');
            fputcsv($file, ['95012-430 RS CAXIAS DO SUL'], ';');
            fputcsv($file, ['N° Cliente: 210555185'], ';');
            fputcsv($file, ['Período de Referência:'], ';');
            fputcsv($file, ['Data de Vencimento: 17/09/2025'], ';');
            fputcsv($file, ['Valor: ' . $valorTotalFormatado], ';'); // Valor total formatado
            fputcsv($file, ['Identificação para débito automático: 892128411'], ';');
            fputcsv($file, [''], ';'); // Linha vazia
            fputcsv($file, [''], ';'); // Linha vazia
            fputcsv($file, [''], ';'); // Linha vazia
            fputcsv($file, [''], ';'); // Linha vazia
            
            // Cabeçalho do CSV
            fputcsv($file, [
                'Tel',
                'Secao',
                'Data',
                'Hora',
                'Origem(UF)-Destino',
                'Numero',
                'Duracao/Quantidade',
                'Tarifa',
                'Valor',
                'Valor Cobrado',
                'Nome',
                'CC',
                'Matrícula',
                'Sub-Secao'
            ], ';');
            
            // Função auxiliar para formatar telefone no formato xx xxxxx-xxxx
            $formatarTelefone = function($telefone) {
                if (empty($telefone)) {
                    return '';
                }

                // Remove todos os caracteres não numéricos
                $telefoneLimpo = preg_replace('/[^0-9]/', '', $telefone);

                // Verifica se tem pelo menos 10 dígitos (DDD + 9 dígitos) ou 11 dígitos (DDD + 10 dígitos)
                if (strlen($telefoneLimpo) >= 10) {
                    // Formato: xx xxxxx-xxxx (DDD + 9 dígitos)
                    if (strlen($telefoneLimpo) == 10) {
                        return substr($telefoneLimpo, 0, 2) . ' ' . substr($telefoneLimpo, 2, 5) . '-' . substr($telefoneLimpo, 7, 4);
                    }
                    // Formato: xx xxxxx-xxxx (DDD + 10 dígitos, ignora o primeiro dígito se for 9)
                    if (strlen($telefoneLimpo) == 11 && substr($telefoneLimpo, 2, 1) == '9') {
                        return substr($telefoneLimpo, 0, 2) . ' ' . substr($telefoneLimpo, 2, 5) . '-' . substr($telefoneLimpo, 7, 4);
                    }
                    // Se tiver 11 dígitos mas não começar com 9 no terceiro dígito, formata como 10 dígitos
                    if (strlen($telefoneLimpo) == 11) {
                        return substr($telefoneLimpo, 0, 2) . ' ' . substr($telefoneLimpo, 2, 5) . '-' . substr($telefoneLimpo, 7, 4);
                    }
                }

                // Se não tiver formato válido, retorna o telefone original
                return $telefone;
            };

            // Dados
            foreach ($registros as $registro) {
                // Formatar valor_empresa com vírgula como separador decimal
                $valorEmpresa = '';
                if ($registro->valor_empresa) {
                    $valorEmpresa = str_replace('.', ',', $registro->valor_empresa);
                }
                
                fputcsv($file, [
                    $formatarTelefone($registro->tel ?? ''),
                    $registro->secao ?? '',
                    $registro->data ?? '',
                    $registro->hora ?? '',
                    $registro->origem_destino ?? '',
                    $registro->numero ?? '',
                    $registro->duracao_quantidade ?? '',
                    $registro->tarifa ?? '',
                    $valorEmpresa, // valor_empresa formatado com vírgula
                    $registro->valor_cobrado ?? '',
                    $registro->nome ?? '',
                    $registro->cc ?? '',
                    $registro->matricula ?? '',
                    $registro->sub_secao ?? ''
                ], ';');
            }
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
        
    } catch (\Exception $e) {
        \Log::error('Erro ao exportar registros: ' . $e->getMessage());
        return response()->json(['error' => 'Erro ao exportar arquivo'], 500);
    }
})->name('telecom.processar-conta.exportar')->middleware('permission:view_telecom');

// Rota para Inserir Dados Telecom
Route::get('/telecom/inserir-dados', function () {
    $empresas = \App\Shared\Models\Empresa::where('status', true)->orderBy('nome_fantasia')->get();
    $operadoras = \App\Modules\Administrativo\Models\Operadora::where('status', true)->orderBy('nome_operadora')->get();
    $contas = \App\Modules\Administrativo\Models\Conta::where('status', true)->orderBy('nome_conta')->get();
    
    return view('telecom.inserir-dados', compact('empresas', 'operadoras', 'contas'));
})->name('telecom.inserir-dados')->middleware('permission:view_telecom_inserir_dados');

// Rota para faturamento
Route::get('/telecom/faturamento', function () {
    $empresas = \App\Shared\Models\Empresa::where('status', true)->orderBy('nome_fantasia')->get();
    $operadoras = \App\Modules\Administrativo\Models\Operadora::where('status', true)->orderBy('nome_operadora')->get();
    $contas = \App\Modules\Administrativo\Models\Conta::where('status', true)->orderBy('nome_conta')->get();
    
    // Buscar resumo das importações agrupadas
    $resumos = \App\Modules\Administrativo\Models\Importacao::selectRaw('
        id_empresa,
        id_operadora,
        id_conta,
        data_vencimento,
        COUNT(*) as total_registros,
        SUM(CAST(valor_empresa AS DECIMAL(10,2))) as soma_valores,
        COUNT(DISTINCT tel) as qtd_telefones_unicos
    ')
    ->groupBy('id_empresa', 'id_operadora', 'id_conta', 'data_vencimento')
    ->with(['empresa', 'operadora', 'conta'])
    ->orderBy('id_empresa')
    ->orderBy('id_operadora')
    ->orderBy('id_conta')
    ->get();

    return view('telecom.faturamento', compact('empresas', 'operadoras', 'contas', 'resumos'));
        })->name('telecom.faturamento');
        
        // Rotas para tipos de eventos de telecom
        Route::resource('telecom/tipo-eventos', TipoEventoTelController::class)->names([
            'index' => 'telecom.tipo-eventos.index',
            'create' => 'telecom.tipo-eventos.create',
            'store' => 'telecom.tipo-eventos.store',
            'show' => 'telecom.tipo-eventos.show',
            'edit' => 'telecom.tipo-eventos.edit',
            'update' => 'telecom.tipo-eventos.update',
            'destroy' => 'telecom.tipo-eventos.destroy',
        ])->middleware('permission:view_telecom');
        
        // Rota API para dados de tipos de eventos
        Route::get('/telecom/tipo-eventos-data', [TipoEventoTelController::class, 'getData'])->name('telecom.tipo-eventos.data')->middleware('permission:view_telecom');
        
        // Rota para atualização em massa de tipos de eventos
        Route::post('/telecom/tipo-eventos/bulk-update', [TipoEventoTelController::class, 'bulkUpdate'])->name('telecom.tipo-eventos.bulk-update')->middleware('permission:edit_telecom');
        
        // Rota para buscar eventos cobrados via AJAX
        Route::get('/telecom/eventos-cobrados', function (Request $request) {
            try {
                // Verificar se o usuário está autenticado
                if (!auth()->check()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Usuário não autenticado'
                    ], 401);
                }
                
                $query = \App\Modules\Administrativo\Models\Importacao::with(['empresa', 'operadora', 'conta']);
                
                // Filtros (removendo condições restritivas)
                if ($request->input('empresa') && $request->input('empresa') != '') {
                    $query->where('id_empresa', $request->input('empresa'));
                }
                
                if ($request->input('operadora') && $request->input('operadora') != '') {
                    $query->where('id_operadora', $request->input('operadora'));
                }
                
                if ($request->input('descricao') && $request->input('descricao') != '') {
                    $query->where('descricao', 'like', '%' . $request->input('descricao') . '%');
                }
                
                if ($request->input('ve') && $request->input('ve') != '') {
                    $query->where('ve', $request->input('ve'));
                }
                
                // Filtro para eventos sem classificação (PF)
                if ($request->input('sem_classificacao')) {
                    $query->whereNull('id_posicao_fatura');
                }
                
                $eventos = $query->orderBy('created_at', 'desc')->limit(50)->get();
                
                // Gerar HTML da tabela
                $html = '';
                if ($eventos->count() > 0) {
                    foreach ($eventos as $evento) {
                        $html .= '<tr data-id="' . $evento->id . '">';
                        $html .= '<td><input type="checkbox" class="checkbox-evento" value="' . $evento->id . '"></td>';
                        $html .= '<td>' . ($evento->descricao ?: 'Sem descrição') . '</td>';
                        $html .= '<td>';
                        $html .= '<select name="ve" class="form-control form-control-sm" disabled>';
                        $html .= '<option value="1"' . ($evento->ve == 1 ? ' selected' : '') . '>Sim</option>';
                        $html .= '<option value="2"' . ($evento->ve == 2 ? ' selected' : '') . '>Não</option>';
                        $html .= '</select>';
                        $html .= '</td>';
                        $html .= '<td>';
                        $html .= '<select name="pf" class="form-control form-control-sm" disabled>';
                        $html .= '<option value="1"' . ($evento->pf == 1 ? ' selected' : '') . '>Sim</option>';
                        $html .= '<option value="2"' . ($evento->pf == 2 ? ' selected' : '') . '>Não</option>';
                        $html .= '</select>';
                        $html .= '</td>';
                        $html .= '<td>';
                        $html .= '<button class="btn btn-sm btn-outline-info" onclick="visualizarEvento(' . $evento->id . ')">';
                        $html .= '<i class="fas fa-eye"></i>';
                        $html .= '</button>';
                        $html .= '</td>';
                        $html .= '</tr>';
                    }
                } else {
                    $html = '<tr><td colspan="5" class="text-center text-muted">Nenhum evento encontrado</td></tr>';
                }
                
                return $html;
            } catch (\Exception $e) {
                \Log::error('Erro ao carregar eventos cobrados: ' . $e->getMessage());
                return '<tr><td colspan="5" class="text-center text-danger">Erro ao carregar eventos: ' . $e->getMessage() . '</td></tr>';
            }
        })->name('telecom.eventos-cobrados')->middleware('permission:view_telecom');
        
    
        // Rotas de usuários com controle de permissão
        Route::get('/users', [UserController::class, 'index'])->name('users.index')->middleware('permission:view_users');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create')->middleware('permission:create_users');
        Route::post('/users', [UserController::class, 'store'])->name('users.store')->middleware('permission:create_users');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show')->middleware('permission:view_users');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit')->middleware('permission:edit_users');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update')->middleware('permission:edit_users');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy')->middleware('permission:delete_users');
        Route::get('/users/export', [UserController::class, 'export'])->name('users.export')->middleware('permission:export_users');
        
        // Rotas de níveis de acesso com controle de permissão
        Route::get('/access-levels', [AccessLevelController::class, 'index'])->name('access-levels.index')->middleware('permission:view_access_levels');
        Route::get('/access-levels/create', [AccessLevelController::class, 'create'])->name('access-levels.create')->middleware('permission:create_access_levels');
        Route::post('/access-levels', [AccessLevelController::class, 'store'])->name('access-levels.store')->middleware('permission:create_access_levels');
        Route::get('/access-levels/{accessLevel}', [AccessLevelController::class, 'show'])->name('access-levels.show')->middleware('permission:view_access_levels');
        Route::get('/access-levels/{accessLevel}/edit', [AccessLevelController::class, 'edit'])->name('access-levels.edit')->middleware('permission:edit_access_levels');
        Route::put('/access-levels/{accessLevel}', [AccessLevelController::class, 'update'])->name('access-levels.update')->middleware('permission:edit_access_levels');
        Route::delete('/access-levels/{accessLevel}', [AccessLevelController::class, 'destroy'])->name('access-levels.destroy')->middleware('permission:delete_access_levels');
        Route::get('/access-levels/export', [AccessLevelController::class, 'export'])->name('access-levels.export')->middleware('permission:export_access_levels');
        
        // Rotas de perfis de acesso telecom
        // IMPORTANTE: Rotas fixas devem vir ANTES das rotas com parâmetros dinâmicos
        Route::get('/telecom-perfis', [TelecomPerfilController::class, 'index'])->name('telecom-perfis.index');
        Route::get('/telecom-perfis/create', [TelecomPerfilController::class, 'create'])->name('telecom-perfis.create');
        Route::get('/telecom-perfis/list', [TelecomPerfilController::class, 'list'])->name('telecom-perfis.list');
        Route::post('/telecom-perfis', [TelecomPerfilController::class, 'store'])->name('telecom-perfis.store');
        // Rotas com parâmetros dinâmicos vêm depois das rotas fixas
        Route::get('/telecom-perfis/{id}/edit-form', [TelecomPerfilController::class, 'editForm'])->name('telecom-perfis.edit-form')->where('id', '[0-9]+');
        Route::get('/telecom-perfis/{telecomPerfil}/edit', [TelecomPerfilController::class, 'edit'])->name('telecom-perfis.edit');
        Route::put('/telecom-perfis/{telecomPerfil}/toggle-status', [TelecomPerfilController::class, 'toggleStatus'])->name('telecom-perfis.toggle-status');
        Route::put('/telecom-perfis/{telecomPerfil}', [TelecomPerfilController::class, 'update'])->name('telecom-perfis.update');
        Route::get('/telecom-perfis/{telecomPerfil}', [TelecomPerfilController::class, 'show'])->name('telecom-perfis.show');
        Route::delete('/telecom-perfis/{telecomPerfil}', [TelecomPerfilController::class, 'destroy'])->name('telecom-perfis.destroy');
        
        // Rotas de tipos de evento com controle de permissão
        Route::get('/tipo-eventos', [TipoEventoController::class, 'index'])->name('tipo-eventos.index')->middleware('permission:view_tipo_eventos');
        Route::get('/tipo-eventos/create', [TipoEventoController::class, 'create'])->name('tipo-eventos.create')->middleware('permission:create_tipo_eventos');
        Route::post('/tipo-eventos', [TipoEventoController::class, 'store'])->name('tipo-eventos.store')->middleware('permission:create_tipo_eventos');
        Route::get('/tipo-eventos/{tipoEvento}', [TipoEventoController::class, 'show'])->name('tipo-eventos.show')->middleware('permission:view_tipo_eventos');
        Route::get('/tipo-eventos/{tipoEvento}/edit', [TipoEventoController::class, 'edit'])->name('tipo-eventos.edit')->middleware('permission:edit_tipo_eventos');
        Route::put('/tipo-eventos/{tipoEvento}', [TipoEventoController::class, 'update'])->name('tipo-eventos.update')->middleware('permission:edit_tipo_eventos');
        Route::delete('/tipo-eventos/{tipoEvento}', [TipoEventoController::class, 'destroy'])->name('tipo-eventos.destroy')->middleware('permission:delete_tipo_eventos');
        Route::get('/tipo-eventos/export', [TipoEventoController::class, 'export'])->name('tipo-eventos.export')->middleware('permission:export_tipo_eventos');
        Route::get('/api/tipo-eventos/ativos', [TipoEventoController::class, 'getAtivos'])->name('tipo-eventos.ativos');
        
        // Rotas de centros de custo com controle de permissão
        Route::get('/centro-custos', [CentroCustoController::class, 'index'])->name('centro-custos.index')->middleware('permission:view_centro_custos');
        Route::get('/centro-custos/create', [CentroCustoController::class, 'create'])->name('centro-custos.create')->middleware('permission:create_centro_custos');
        Route::post('/centro-custos', [CentroCustoController::class, 'store'])->name('centro-custos.store')->middleware('permission:create_centro_custos');
        Route::get('/centro-custos/{centroCusto}', [CentroCustoController::class, 'show'])->name('centro-custos.show')->middleware('permission:view_centro_custos');
        Route::get('/centro-custos/{centroCusto}/edit', [CentroCustoController::class, 'edit'])->name('centro-custos.edit')->middleware('permission:edit_centro_custos');
        Route::put('/centro-custos/{centroCusto}', [CentroCustoController::class, 'update'])->name('centro-custos.update')->middleware('permission:edit_centro_custos');
        Route::delete('/centro-custos/{centroCusto}', [CentroCustoController::class, 'destroy'])->name('centro-custos.destroy')->middleware('permission:delete_centro_custos');
        Route::get('/centro-custos/export', [CentroCustoController::class, 'export'])->name('centro-custos.export')->middleware('permission:export_centro_custos');
        Route::get('/api/centro-custos/ativos', [CentroCustoController::class, 'getAtivos'])->name('centro-custos.ativos');
        
        // Rotas de formas de pagamento com controle de permissão
        Route::get('/forma-pagamentos', [FormaPagamentoController::class, 'index'])->name('forma-pagamentos.index')->middleware('permission:view_forma_pagamentos');
        Route::get('/forma-pagamentos/create', [FormaPagamentoController::class, 'create'])->name('forma-pagamentos.create')->middleware('permission:create_forma_pagamentos');
        Route::post('/forma-pagamentos', [FormaPagamentoController::class, 'store'])->name('forma-pagamentos.store')->middleware('permission:create_forma_pagamentos');
        Route::get('/forma-pagamentos/{formaPagamento}', [FormaPagamentoController::class, 'show'])->name('forma-pagamentos.show')->middleware('permission:view_forma_pagamentos');
        Route::get('/forma-pagamentos/{formaPagamento}/edit', [FormaPagamentoController::class, 'edit'])->name('forma-pagamentos.edit')->middleware('permission:edit_forma_pagamentos');
        Route::put('/forma-pagamentos/{formaPagamento}', [FormaPagamentoController::class, 'update'])->name('forma-pagamentos.update')->middleware('permission:edit_forma_pagamentos');
        Route::delete('/forma-pagamentos/{formaPagamento}', [FormaPagamentoController::class, 'destroy'])->name('forma-pagamentos.destroy')->middleware('permission:delete_forma_pagamentos');
        Route::get('/forma-pagamentos/export', [FormaPagamentoController::class, 'export'])->name('forma-pagamentos.export')->middleware('permission:export_forma_pagamentos');
        Route::get('/api/forma-pagamentos/ativos', [FormaPagamentoController::class, 'getAtivos'])->name('forma-pagamentos.ativos');
        
        // Rotas de telecom cadastro
        Route::get('/telecom/cadastro', [TelecomController::class, 'cadastro'])->name('telecom.cadastro')->middleware('permission:view_telecom_cadastro');
        
        // Rotas de empresas telecom com controle de permissão
        Route::get('/telecom-empresas', [EmpresaController::class, 'index'])->name('telecom-empresas.index')->middleware('permission:view_telecom_empresas');
        Route::get('/telecom-empresas/create', [EmpresaController::class, 'create'])->name('telecom-empresas.create')->middleware('permission:create_telecom_empresas');
        Route::post('/telecom-empresas', [EmpresaController::class, 'store'])->name('telecom-empresas.store')->middleware('permission:create_telecom_empresas');
        Route::get('/telecom-empresas/{empresa}', [EmpresaController::class, 'show'])->name('telecom-empresas.show')->middleware('permission:view_telecom_empresas');
        Route::get('/telecom-empresas/{empresa}/edit', [EmpresaController::class, 'edit'])->name('telecom-empresas.edit')->middleware('permission:edit_telecom_empresas');
        Route::put('/telecom-empresas/{empresa}', [EmpresaController::class, 'update'])->name('telecom-empresas.update')->middleware('permission:edit_telecom_empresas');
        Route::get('/telecom-empresas/{id}/verificar-registros', [EmpresaController::class, 'verificarRegistrosRelacionados'])->name('telecom-empresas.verificar-registros')->middleware('permission:delete_telecom_empresas');
        Route::delete('/telecom-empresas/{id}', [EmpresaController::class, 'destroy'])->name('telecom-empresas.destroy')->middleware('permission:delete_telecom_empresas');
        // Rota alternativa POST com _method=DELETE para compatibilidade com AJAX
        Route::post('/telecom-empresas/{id}/delete', [EmpresaController::class, 'destroy'])->name('telecom-empresas.destroy.post')->middleware('permission:delete_telecom_empresas');
        Route::get('/telecom-empresas/export', [EmpresaController::class, 'export'])->name('telecom-empresas.export')->middleware('permission:export_telecom_empresas');
        Route::get('/api/telecom-empresas/ativos', [EmpresaController::class, 'getAtivos'])->name('telecom-empresas.ativos');
        
        // Rotas de operadoras telecom com controle de permissão
        Route::get('/telecom-operadoras', [OperadoraController::class, 'index'])->name('telecom-operadoras.index')->middleware('permission:view_telecom_operadoras');
        Route::get('/telecom-operadoras/create', [OperadoraController::class, 'create'])->name('telecom-operadoras.create')->middleware('permission:create_telecom_operadoras');
        Route::post('/telecom-operadoras', [OperadoraController::class, 'store'])->name('telecom-operadoras.store')->middleware('permission:create_telecom_operadoras');
        Route::get('/telecom-operadoras/{operadora}', [OperadoraController::class, 'show'])->name('telecom-operadoras.show')->middleware('permission:view_telecom_operadoras');
        Route::get('/telecom-operadoras/{operadora}/edit', [OperadoraController::class, 'edit'])->name('telecom-operadoras.edit')->middleware('permission:edit_telecom_operadoras');
        Route::put('/telecom-operadoras/{operadora}', [OperadoraController::class, 'update'])->name('telecom-operadoras.update')->middleware('permission:edit_telecom_operadoras');
        Route::delete('/telecom-operadoras/{operadora}', [OperadoraController::class, 'destroy'])->name('telecom-operadoras.destroy')->middleware('permission:delete_telecom_operadoras');
        Route::get('/telecom-operadoras/export', [OperadoraController::class, 'export'])->name('telecom-operadoras.export')->middleware('permission:export_telecom_operadoras');
        Route::get('/api/telecom-operadoras/ativos', [OperadoraController::class, 'getAtivos'])->name('telecom-operadoras.ativos');
        
        // Rotas de contas telecom com controle de permissão
        Route::get('/telecom-contas/filtrar', [ContaController::class, 'filtrar'])->name('telecom-contas.filtrar')->middleware('permission:view_telecom_contas');
        Route::get('/telecom-contas', [ContaController::class, 'index'])->name('telecom-contas.index')->middleware('permission:view_telecom_contas');
        Route::get('/telecom-contas/create', [ContaController::class, 'create'])->name('telecom-contas.create')->middleware('permission:create_telecom_contas');
        Route::post('/telecom-contas', [ContaController::class, 'store'])->name('telecom-contas.store')->middleware('permission:create_telecom_contas');
        Route::get('/telecom-contas/{conta}', [ContaController::class, 'show'])->name('telecom-contas.show')->middleware('permission:view_telecom_contas');
        Route::get('/telecom-contas/{conta}/edit', [ContaController::class, 'edit'])->name('telecom-contas.edit')->middleware('permission:edit_telecom_contas');
        Route::put('/telecom-contas/{id}', [ContaController::class, 'update'])->name('telecom-contas.update')->middleware('permission:edit_telecom_contas');
        Route::delete('/telecom-contas/{conta}', [ContaController::class, 'destroy'])->name('telecom-contas.destroy')->middleware('permission:delete_telecom_contas');
        // Rota alternativa POST para exclusão de contas (compatibilidade AJAX)
        Route::post('/telecom-contas/{id}/delete', [ContaController::class, 'destroy'])->name('telecom-contas.destroy.post')->middleware('permission:delete_telecom_contas');
        Route::get('/telecom-contas/export', [ContaController::class, 'export'])->name('telecom-contas.export')->middleware('permission:export_telecom_contas');
        Route::get('/api/telecom-contas/ativos', [ContaController::class, 'getAtivos'])->name('telecom-contas.ativos');
        
        // Rotas de categorias CC telecom com controle de permissão
        Route::get('/telecom-categoria-cc', [CategoriaCCController::class, 'index'])->name('telecom-categoria-cc.index')->middleware('permission:view_telecom_categoria_cc');
        Route::get('/telecom-categoria-cc/create', [CategoriaCCController::class, 'create'])->name('telecom-categoria-cc.create')->middleware('permission:create_telecom_categoria_cc');
        Route::get('/telecom-categoria-cc/export', [CategoriaCCController::class, 'export'])->name('telecom-categoria-cc.export')->middleware('permission:export_telecom_categoria_cc');
        Route::get('/telecom-categoria-cc/filtrar', [CategoriaCCController::class, 'filtrar'])->name('telecom-categoria-cc.filtrar')->middleware('permission:view_telecom_categoria_cc');
        Route::post('/telecom-categoria-cc', [CategoriaCCController::class, 'store'])->name('telecom-categoria-cc.store')->middleware('permission:create_telecom_categoria_cc');
        Route::get('/telecom-categoria-cc/{categoriaCC}', [CategoriaCCController::class, 'show'])->name('telecom-categoria-cc.show')->middleware('permission:view_telecom_categoria_cc');
        Route::get('/telecom-categoria-cc/{id}/edit', [CategoriaCCController::class, 'edit'])->name('telecom-categoria-cc.edit')->middleware('permission:edit_telecom_categoria_cc');
        Route::put('/telecom-categoria-cc/{id}', [CategoriaCCController::class, 'update'])->name('telecom-categoria-cc.update')->middleware('permission:edit_telecom_categoria_cc');
        Route::delete('/telecom-categoria-cc/{id}', [CategoriaCCController::class, 'destroy'])->name('telecom-categoria-cc.destroy')->middleware('permission:delete_telecom_categoria_cc');
        // Rota alternativa POST para exclusão de categorias (compatibilidade AJAX)
        Route::post('/telecom-categoria-cc/{id}/delete', [CategoriaCCController::class, 'destroy'])->name('telecom-categoria-cc.destroy.post')->middleware('permission:delete_telecom_categoria_cc');
        Route::get('/api/telecom-categoria-cc/ativos', [CategoriaCCController::class, 'getAtivos'])->name('telecom-categoria-cc.ativos');
        
        // Rotas de centros de custo telecom com controle de permissão
        Route::get('/telecom-centro-custo', [CentroCustoTelController::class, 'index'])->name('telecom-centro-custo.index')->middleware('permission:view_telecom_centro_custo');
        Route::get('/telecom-centro-custo/create', [CentroCustoTelController::class, 'create'])->name('telecom-centro-custo.create')->middleware('permission:create_telecom_centro_custo');
        Route::post('/telecom-centro-custo', [CentroCustoTelController::class, 'store'])->name('telecom-centro-custo.store')->middleware('permission:create_telecom_centro_custo');
        Route::get('/telecom-centro-custo/{centroCustoTel}', [CentroCustoTelController::class, 'show'])->name('telecom-centro-custo.show')->middleware('permission:view_telecom_centro_custo');
        Route::get('/telecom-centro-custo/{id}/edit', [CentroCustoTelController::class, 'edit'])->name('telecom-centro-custo.edit')->middleware('permission:edit_telecom_centro_custo');
        Route::put('/telecom-centro-custo/{id}', [CentroCustoTelController::class, 'update'])->name('telecom-centro-custo.update')->middleware('permission:edit_telecom_centro_custo');
        Route::post('/telecom-centro-custo/{id}/delete', [CentroCustoTelController::class, 'destroy'])->name('telecom-centro-custo.destroy.post')->middleware('permission:delete_telecom_centro_custo');
        Route::delete('/telecom-centro-custo/{centroCustoTel}', [CentroCustoTelController::class, 'destroy'])->name('telecom-centro-custo.destroy')->middleware('permission:delete_telecom_centro_custo');
        Route::get('/telecom-centro-custo/export', [CentroCustoTelController::class, 'export'])->name('telecom-centro-custo.export')->middleware('permission:export_telecom_centro_custo');
        Route::post('/telecom-centro-custo/store-multiple', [CentroCustoTelController::class, 'storeMultiple'])->name('telecom-centro-custo.store-multiple')->middleware('permission:create_telecom_centro_custo');
        Route::get('/api/telecom-centro-custo/ativos', [CentroCustoTelController::class, 'getAtivos'])->name('telecom-centro-custo.ativos');
        Route::get('/api/telecom-centro-custo/categorias-por-empresa', [CentroCustoTelController::class, 'getCategoriasPorEmpresa'])->name('telecom-centro-custo.categorias-por-empresa');
        
        // Rotas de planos telecom com controle de permissão
        Route::get('/telecom-planos', [PlanoController::class, 'index'])->name('telecom-planos.index')->middleware('permission:view_telecom_planos');
        Route::get('/telecom-planos/create', [PlanoController::class, 'create'])->name('telecom-planos.create')->middleware('permission:create_telecom_planos');
        Route::post('/telecom-planos', [PlanoController::class, 'store'])->name('telecom-planos.store')->middleware('permission:create_telecom_planos');
        Route::get('/telecom-planos/{plano}', [PlanoController::class, 'show'])->name('telecom-planos.show')->middleware('permission:view_telecom_planos');
        Route::get('/telecom-planos/{id}/edit', [PlanoController::class, 'edit'])->name('telecom-planos.edit')->middleware('permission:edit_telecom_planos');
        Route::put('/telecom-planos/{id}', [PlanoController::class, 'update'])->name('telecom-planos.update')->middleware('permission:edit_telecom_planos');
        Route::post('/telecom-planos/{id}/delete', [PlanoController::class, 'destroy'])->name('telecom-planos.destroy.post')->middleware('permission:delete_telecom_planos');
        Route::delete('/telecom-planos/{plano}', [PlanoController::class, 'destroy'])->name('telecom-planos.destroy')->middleware('permission:delete_telecom_planos');
        Route::get('/telecom-planos/export', [PlanoController::class, 'export'])->name('telecom-planos.export')->middleware('permission:export_telecom_planos');
        Route::get('/api/telecom-planos/ativos', [PlanoController::class, 'getAtivos'])->name('telecom-planos.ativos');
        
        // Rotas de tipos de evento telecom com controle de permissão
        Route::get('/telecom-tipo-evento', [TipoEventoTelController::class, 'index'])->name('telecom-tipo-evento.index')->middleware('permission:view_telecom_tipo_evento');
        Route::get('/telecom-tipo-evento/create', [TipoEventoTelController::class, 'create'])->name('telecom-tipo-evento.create')->middleware('permission:create_telecom_tipo_evento');
        Route::post('/telecom-tipo-evento', [TipoEventoTelController::class, 'store'])->name('telecom-tipo-evento.store')->middleware('permission:create_telecom_tipo_evento');
        Route::get('/telecom-tipo-evento/{tipoEventoTel}', [TipoEventoTelController::class, 'show'])->name('telecom-tipo-evento.show')->middleware('permission:view_telecom_tipo_evento');
        Route::get('/telecom-tipo-evento/{tipoEventoTel}/edit', [TipoEventoTelController::class, 'edit'])->name('telecom-tipo-evento.edit')->middleware('permission:edit_telecom_tipo_evento');
        Route::post('/telecom-tipo-evento/update-inline', [TipoEventoTelController::class, 'updateInline'])->name('telecom-tipo-evento.update-inline')->middleware('permission:edit_telecom_tipo_evento');
        Route::delete('/telecom-tipo-evento/{tipoEventoTel}', [TipoEventoTelController::class, 'destroy'])->name('telecom-tipo-evento.destroy')->middleware('permission:delete_telecom_tipo_evento');
        Route::post('/telecom-tipo-evento/bulk-delete', [TipoEventoTelController::class, 'bulkDelete'])->name('telecom-tipo-evento.bulk-delete')->middleware('permission:delete_telecom_tipo_evento');
        Route::get('/telecom-tipo-evento/export', [TipoEventoTelController::class, 'export'])->name('telecom-tipo-evento.export')->middleware('permission:export_telecom_tipo_evento');
        Route::get('/api/telecom-tipo-evento/ativos', [TipoEventoTelController::class, 'getAtivos'])->name('telecom-tipo-evento.ativos');
        
        // Rotas de posições de fatura telecom com controle de permissão
        Route::get('/telecom-posicao-fatura', [PosicaoFaturaController::class, 'index'])->name('telecom-posicao-fatura.index')->middleware('permission:view_telecom_posicao_fatura');
        Route::get('/telecom-posicao-fatura/create', [PosicaoFaturaController::class, 'create'])->name('telecom-posicao-fatura.create')->middleware('permission:create_telecom_posicao_fatura');
        Route::post('/telecom-posicao-fatura', [PosicaoFaturaController::class, 'store'])->name('telecom-posicao-fatura.store')->middleware('permission:create_telecom_posicao_fatura');
        Route::get('/telecom-posicao-fatura/{posicaoFatura}', [PosicaoFaturaController::class, 'show'])->name('telecom-posicao-fatura.show')->middleware('permission:view_telecom_posicao_fatura');
        Route::get('/telecom-posicao-fatura/{posicaoFatura}/edit', [PosicaoFaturaController::class, 'edit'])->name('telecom-posicao-fatura.edit')->middleware('permission:edit_telecom_posicao_fatura');
        Route::put('/telecom-posicao-fatura/{posicaoFatura}', [PosicaoFaturaController::class, 'update'])->name('telecom-posicao-fatura.update')->middleware('permission:edit_telecom_posicao_fatura');
        Route::delete('/telecom-posicao-fatura/{posicaoFatura}', [PosicaoFaturaController::class, 'destroy'])->name('telecom-posicao-fatura.destroy')->middleware('permission:delete_telecom_posicao_fatura');
        Route::get('/telecom-posicao-fatura/export', [PosicaoFaturaController::class, 'export'])->name('telecom-posicao-fatura.export')->middleware('permission:export_telecom_posicao_fatura');
        Route::get('/api/telecom-posicao-fatura/ativos', [PosicaoFaturaController::class, 'getAtivos'])->name('telecom-posicao-fatura.ativos');
        
        // Rotas de colaboradores telecom com controle de permissão
        Route::get('/telecom-colaboradores', [ColaboradorController::class, 'index'])->name('telecom-colaboradores.index')->middleware('permission:view_telecom_colaboradores');
        Route::get('/telecom-colaboradores/create', [ColaboradorController::class, 'create'])->name('telecom-colaboradores.create')->middleware('permission:create_telecom_colaboradores');
        Route::get('/telecom-colaboradores/export', [ColaboradorController::class, 'export'])->name('telecom-colaboradores.export')->middleware('permission:export_telecom_colaboradores');
        Route::post('/telecom-colaboradores/store-multiple', [ColaboradorController::class, 'storeMultiple'])->name('telecom-colaboradores.store-multiple')->middleware('permission:create_telecom_colaboradores');
        Route::post('/telecom-colaboradores', [ColaboradorController::class, 'store'])->name('telecom-colaboradores.store')->middleware('permission:create_telecom_colaboradores');
        // IMPORTANTE: Rotas específicas antes das rotas com parâmetros dinâmicos
        Route::get('/telecom-colaboradores/acessos', [ColaboradorController::class, 'acessos'])->name('telecom-colaboradores.acessos')->middleware('permission:view_telecom_colaboradores');
        Route::get('/api/telecom-colaboradores/ativos', [ColaboradorController::class, 'getAtivos'])->name('telecom-colaboradores.ativos');
        Route::post('/telecom-colaboradores/{id}/toggle-login', [ColaboradorController::class, 'toggleLogin'])->name('telecom-colaboradores.toggle-login')->middleware('permission:edit_telecom_colaboradores');
        Route::post('/telecom-colaboradores/{id}/atualizar-acesso', [ColaboradorController::class, 'atualizarAcesso'])->name('telecom-colaboradores.atualizar-acesso')->middleware('permission:edit_telecom_colaboradores');
        Route::post('/telecom-colaboradores/{id}/delete', [ColaboradorController::class, 'destroy'])->name('telecom-colaboradores.destroy.post')->middleware('permission:delete_telecom_colaboradores');
        Route::post('/telecom-colaboradores/ativar-lote', [ColaboradorController::class, 'ativarLote'])->name('telecom-colaboradores.ativar-lote')->middleware('permission:edit_telecom_colaboradores');
        Route::post('/telecom-colaboradores/desativar-lote', [ColaboradorController::class, 'desativarLote'])->name('telecom-colaboradores.desativar-lote')->middleware('permission:edit_telecom_colaboradores');
        // Rotas com parâmetros dinâmicos por último
        Route::get('/telecom-colaboradores/{colaborador}', [ColaboradorController::class, 'show'])->name('telecom-colaboradores.show')->middleware('permission:view_telecom_colaboradores');
        Route::get('/telecom-colaboradores/{colaborador}/edit', [ColaboradorController::class, 'edit'])->name('telecom-colaboradores.edit')->middleware('permission:edit_telecom_colaboradores');
        Route::put('/telecom-colaboradores/{id}', [ColaboradorController::class, 'update'])->name('telecom-colaboradores.update')->middleware('permission:edit_telecom_colaboradores');
        Route::delete('/telecom-colaboradores/{colaborador}', [ColaboradorController::class, 'destroy'])->name('telecom-colaboradores.destroy')->middleware('permission:delete_telecom_colaboradores');
        
        // Rotas de telefones com controle de permissão
        Route::get('/telecom-telefones', [TelefoneController::class, 'index'])->name('telecom-telefones.index')->middleware('permission:view_telecom_telefones');
        Route::get('/telecom-telefones/create', [TelefoneController::class, 'create'])->name('telecom-telefones.create')->middleware('permission:create_telecom_telefones');
        Route::get('/telecom-telefones/export', [TelefoneController::class, 'export'])->name('telecom-telefones.export')->middleware('permission:export_telecom_telefones');
        Route::post('/telecom-telefones', [TelefoneController::class, 'store'])->name('telecom-telefones.store')->middleware('permission:create_telecom_telefones');
        Route::post('/telecom-telefones/update-batch', [TelefoneController::class, 'updateBatch'])->name('telecom-telefones.update-batch')->middleware('permission:edit_telecom_telefones');
        Route::post('/telecom-telefones/vincular-colaboradores', [TelefoneController::class, 'vincularColaboradores'])->name('telecom-telefones.vincular-colaboradores')->middleware('permission:edit_telecom_telefones');
Route::get('/telecom-telefones/table-data', [TelefoneController::class, 'getTableData'])->name('telecom-telefones.table-data')->middleware('permission:view_telecom_telefones');
Route::get('/telecom-tratar-importacao/table-data', [ImportacaoController::class, 'getTratarImportacaoTableData'])->name('telecom-tratar-importacao.table-data')->middleware('permission:view_telecom_importacao');
        Route::get('/telecom-telefones/{telefone}', [TelefoneController::class, 'show'])->name('telecom-telefones.show')->middleware('permission:view_telecom_telefones');
        Route::get('/telecom-telefones/{telefone}/edit', [TelefoneController::class, 'edit'])->name('telecom-telefones.edit')->middleware('permission:edit_telecom_telefones');
        Route::put('/telecom-telefones/{telefone}', [TelefoneController::class, 'update'])->name('telecom-telefones.update')->middleware('permission:edit_telecom_telefones');
        Route::post('/telecom-telefones/{id}/desvincular-colaborador', [TelefoneController::class, 'desvincularColaborador'])->name('telecom-telefones.desvincular-colaborador')->middleware('permission:edit_telecom_telefones');
        Route::post('/telecom-telefones/{id}/desvincular-plano', [TelefoneController::class, 'desvincularPlano'])->name('telecom-telefones.desvincular-plano')->middleware('permission:edit_telecom_telefones');
        Route::post('/telecom-telefones/{id}/desvincular-centro-custo', [TelefoneController::class, 'desvincularCentroCusto'])->name('telecom-telefones.desvincular-centro-custo')->middleware('permission:edit_telecom_telefones');
        Route::delete('/telecom-telefones/{telefone}', [TelefoneController::class, 'destroy'])->name('telecom-telefones.destroy')->middleware('permission:delete_telecom_telefones');
        Route::get('/api/telecom-telefones/ativos', [TelefoneController::class, 'getAtivos'])->name('telecom-telefones.ativos');
        
        // Rotas API para filtros
        Route::get('/api/empresas', function () {
            $empresas = \App\Shared\Models\Empresa::select('id', 'nome_fantasia')->orderBy('nome_fantasia')->get();
            return response()->json($empresas);
        })->name('api.empresas');
        
        Route::get('/api/operadoras', function () {
            $operadoras = \App\Modules\Administrativo\Models\Operadora::select('id', 'nome_operadora')->orderBy('nome_operadora')->get();
            return response()->json($operadoras);
        })->name('api.operadoras');
        
        // Rotas de memorandos com controle de permissão
        Route::get('/memorandos', [MemorandoController::class, 'index'])->name('memorandos.index')->middleware('permission:view_memorandos');
        Route::get('/memorandos/create', [MemorandoController::class, 'create'])->name('memorandos.create')->middleware('permission:create_memorandos');
        Route::post('/memorandos', [MemorandoController::class, 'store'])->name('memorandos.store')->middleware('permission:create_memorandos');
        Route::get('/memorandos/{memorando}', [MemorandoController::class, 'show'])->name('memorandos.show')->middleware('permission:view_memorandos');
        Route::get('/memorandos/{memorando}/edit', [MemorandoController::class, 'edit'])->name('memorandos.edit')->middleware('permission:edit_memorandos');
        Route::put('/memorandos/{memorando}', [MemorandoController::class, 'update'])->name('memorandos.update')->middleware('permission:edit_memorandos');
        Route::delete('/memorandos/{memorando}', [MemorandoController::class, 'destroy'])->name('memorandos.destroy')->middleware('permission:delete_memorandos');
        
        // Rotas de importação telecom com controle de permissão
        Route::get('/telecom-importacao', [ImportacaoController::class, 'index'])->name('telecom-importacao.index')->middleware('permission:view_telecom_importacao');
        Route::post('/telecom-importacao', [ImportacaoController::class, 'store'])->name('telecom-importacao.store');
        Route::delete('/telecom-importacao/{importacao}', [ImportacaoController::class, 'destroy'])->name('telecom-importacao.destroy')->middleware('permission:delete_telecom_importacao');
        Route::delete('/telecom-importacao', [ImportacaoController::class, 'destroyAll'])->name('telecom-importacao.destroy-all');
        
        // Rotas para submenu Importar Arquivo
        Route::get('/telecom/importar-arquivo', [ImportacaoController::class, 'index'])->name('telecom.importar-arquivo')->middleware('permission:view_telecom_importacao');
        Route::post('/telecom/importar-arquivo', [ImportacaoController::class, 'store'])->name('telecom.importar-arquivo.store');
        Route::delete('/telecom/importar-arquivo/{importacao}', [ImportacaoController::class, 'destroy'])->name('telecom.importar-arquivo.destroy')->middleware('permission:delete_telecom_importacao');
        Route::post('/telecom/importar-arquivo/excluir-selecionados', [ImportacaoController::class, 'excluirSelecionados'])->name('telecom.importar-arquivo.excluir-selecionados')->middleware('permission:delete_telecom_importacao');
        
        // Rotas para submenu Importar Dados
        Route::get('/telecom/importar-dados', [ImportacaoController::class, 'importarDados'])->name('telecom.importar-dados')->middleware('permission:view_telecom_importacao');
        Route::post('/telecom/importar-dados', [ImportacaoController::class, 'processarImportarDados'])->name('telecom.importar-dados.store');
        
        // Rota de teste para debug
        Route::post('/telecom-importacao/test-delete', function(Request $request) {
            \Log::info('=== ROTA DE TESTE CHAMADA ===');
            \Log::info('Dados recebidos:', $request->all());
            
            return response()->json([
                'success' => true,
                'message' => 'Rota de teste funcionando',
                'data' => $request->all()
            ]);
        })->name('telecom-importacao.test-delete');
        Route::get('/telecom-importacao/export', [ImportacaoController::class, 'export'])->name('telecom-importacao.export')->middleware('permission:export_telecom_importacao');
    Route::get('/telecom-importacao/tratar', [ImportacaoController::class, 'tratar'])->name('telecom-importacao.tratar');
    Route::get('/telecom-importacao/visualizar', [ImportacaoController::class, 'visualizar'])->name('telecom-importacao.visualizar')->middleware('permission:view_telecom_importacao');
    Route::get('/telecom-importacao/eventos', [ImportacaoController::class, 'eventos'])->name('telecom-importacao.eventos');
    Route::post('/telecom-importacao/salvar-eventos', [ImportacaoController::class, 'salvarEventos'])->name('telecom-importacao.salvar-eventos')->middleware('permission:edit_telecom_importacao');
    Route::post('/telecom-importacao/processar-planos', [ImportacaoController::class, 'processarPlanosContratados'])->name('telecom-importacao.processar-planos')->middleware('permission:create_telecom_importacao');
    Route::post('/telecom-importacao/remover-processamento', [ImportacaoController::class, 'removerProcessamento'])->name('telecom-importacao.remover-processamento')->middleware('permission:delete_telecom_importacao');
    Route::post('/telecom-importacao/relatorio-fechamento', [ImportacaoController::class, 'relatorioFechamento'])->name('telecom-importacao.relatorio-fechamento')->middleware('permission:export_telecom_importacao');
    Route::post('/telecom-importacao/atualizar-dados', [ImportacaoController::class, 'atualizarDadosImportacao'])->name('telecom-importacao.atualizar-dados')->middleware('permission:edit_telecom_importacao');
    Route::post('/telecom-importacao/atualizar-ve-todos', [ImportacaoController::class, 'atualizarVeTodosRegistros'])->name('telecom-importacao.atualizar-ve-todos')->middleware('permission:edit_telecom_importacao');
    
    // Rotas de vínculos telecom
    Route::get('/telecom-vinculos', [VinculoController::class, 'index'])->name('telecom-vinculos.index')->middleware('permission:view_telecom_vinculos');
    Route::get('/telecom-vinculos/importar-cadastro', [VinculoController::class, 'showImportarCadastro'])->name('telecom-vinculos.show-importar-cadastro')->middleware('permission:view_telecom');
    Route::get('/telecom-vinculos/baixar-script-sql', [VinculoController::class, 'baixarScriptSQL'])->name('telecom-vinculos.baixar-script-sql')->middleware('permission:view_telecom');
    Route::post('/telecom-vinculos/importar', [VinculoController::class, 'importar'])->name('telecom-vinculos.importar')->middleware('permission:create_telecom_vinculos');
    Route::post('/telecom-vinculos/importar-cadastro', [VinculoController::class, 'importarCadastro'])->name('telecom-vinculos.importar-cadastro')->middleware('permission:view_telecom');
    Route::post('/telecom-vinculos/importar-cadastro-simples', [VinculoController::class, 'importarCadastroSimples'])->name('telecom-vinculos.importar-cadastro-simples')->middleware('permission:view_telecom');
    Route::delete('/telecom-vinculos/{id}', [VinculoController::class, 'destroy'])->name('telecom-vinculos.destroy')->middleware('permission:delete_telecom_vinculos');
        
        // Rotas de movimentações (submenu Logística)
        Route::get('/movimentacao', [FinanceiroMovimentacaoController::class, 'index'])->name('movimentacao.index')->middleware('permission:view_financeiro_movimentacao');

        // Rotas Comissão Terceiros (submenu Movimentação)
        Route::get('/comissao-terceiros', [ComissaoTerceirosController::class, 'index'])->name('comissao-terceiros.index')->middleware('permission:view_financeiro_movimentacao');
        Route::get('/comissao-terceiros/create', [ComissaoTerceirosController::class, 'create'])->name('comissao-terceiros.create')->middleware('permission:view_financeiro_movimentacao');
        Route::post('/comissao-terceiros', [ComissaoTerceirosController::class, 'store'])->name('comissao-terceiros.store')->middleware('permission:view_financeiro_movimentacao');

        // Rotas de movimentações financeiras com controle de permissão
        Route::get('/financeiro-movimentacao', [FinanceiroMovimentacaoController::class, 'index'])->name('financeiro-movimentacao.index')->middleware('permission:view_financeiro_movimentacao');
        Route::get('/financeiro-movimentacao/create', [FinanceiroMovimentacaoController::class, 'create'])->name('financeiro-movimentacao.create')->middleware('permission:create_financeiro_movimentacao');
        Route::post('/financeiro-movimentacao', [FinanceiroMovimentacaoController::class, 'store'])->name('financeiro-movimentacao.store')->middleware('permission:create_financeiro_movimentacao');
        Route::get('/financeiro-movimentacao/{financeiroMovimentacao}', [FinanceiroMovimentacaoController::class, 'show'])->name('financeiro-movimentacao.show')->middleware('permission:view_financeiro_movimentacao');
        Route::get('/financeiro-movimentacao/{financeiroMovimentacao}/edit', [FinanceiroMovimentacaoController::class, 'edit'])->name('financeiro-movimentacao.edit')->middleware('permission:edit_financeiro_movimentacao');
        Route::put('/financeiro-movimentacao/{financeiroMovimentacao}', [FinanceiroMovimentacaoController::class, 'update'])->name('financeiro-movimentacao.update')->middleware('permission:edit_financeiro_movimentacao');
        Route::delete('/financeiro-movimentacao/{financeiroMovimentacao}', [FinanceiroMovimentacaoController::class, 'destroy'])->name('financeiro-movimentacao.destroy')->middleware('permission:delete_financeiro_movimentacao');
        Route::get('/financeiro-movimentacao/export', [FinanceiroMovimentacaoController::class, 'export'])->name('financeiro-movimentacao.export')->middleware('permission:export_financeiro_movimentacao');

        // Rotas de configurações com controle de permissão
        Route::get('/configuracoes', [ConfiguracoesController::class, 'index'])->name('configuracoes.index')->middleware('permission:view_configuracoes');
        Route::get('/configuracoes/restaurar-sistema', [ConfiguracoesController::class, 'restaurarSistema'])->name('configuracoes.restaurar-sistema')->middleware('permission:restore_sistema');
        Route::post('/configuracoes/executar-restauracao', [ConfiguracoesController::class, 'executarRestauracao'])->name('configuracoes.executar-restauracao')->middleware('permission:restore_sistema');
        Route::get('/configuracoes/verificar-tabelas', [ConfiguracoesController::class, 'verificarTabelas'])->name('configuracoes.verificar-tabelas')->middleware('permission:view_configuracoes');
        Route::get('/configuracoes/gerar-backup', [ConfiguracoesController::class, 'gerarBackup'])->name('configuracoes.gerar-backup')->middleware('permission:restore_sistema');
});
