<?php

use App\Modules\Administrativo\Controllers\AccessLevelController;
use App\Modules\Administrativo\Controllers\HomeController;
use App\Modules\Administrativo\Controllers\TelecomSistemaApoioController;
use App\Modules\Administrativo\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Modules\Administrativo\Controllers\TratarTelecomController;
use App\Modules\Administrativo\Controllers\ImportacaoController;
use App\Modules\Administrativo\Controllers\EmpresaController;
use App\Modules\Administrativo\Controllers\OperadoraController;
use App\Modules\Administrativo\Controllers\ContaController;
use App\Modules\Administrativo\Controllers\ColaboradorController;
use App\Modules\Administrativo\Controllers\PlanoController;
use App\Modules\Administrativo\Controllers\CentroCustoTelController;
use App\Modules\Administrativo\Controllers\CategoriaCCController;
use App\Modules\Administrativo\Controllers\TipoEventoTelController;
use App\Modules\Administrativo\Controllers\PosicaoFaturaController;
use App\Modules\Administrativo\Controllers\TelefoneController;
use App\Modules\Administrativo\Controllers\TelecomController;
use App\Modules\Administrativo\Controllers\TelecomPerfilController;
use Illuminate\Http\Request;

Route::get('/home', [HomeController::class, 'entrada'])->name('home');
    Route::get('/home/telefonia', [HomeController::class, 'index'])->name('home.telefonia');
    Route::get('/home/cadastro', [HomeController::class, 'cadastro'])->name('home.cadastro');
    Route::get('/home/historico-vencimento', [HomeController::class, 'listarPorVencimento'])->name('home.historico-vencimento');
    Route::get('/home/historico-telefone', [HomeController::class, 'listarPorTelefone'])->name('home.historico-telefone');
    Route::get('/home/historico-evento', [HomeController::class, 'listarPorEvento'])->name('home.historico-evento');
    Route::get('/home/historico-opcoes-filtro', [HomeController::class, 'opcoesFiltroHistorico'])->name('home.historico-opcoes-filtro');
    Route::get('/home/evolucao-grafica', [HomeController::class, 'evolucaoGrafica'])->name('home.evolucao-grafica');
    Route::get('/home/sistemas-apoio', [TelecomSistemaApoioController::class, 'index'])->name('home.sistemas-apoio.index');
    Route::post('/home/sistemas-apoio', [TelecomSistemaApoioController::class, 'store'])->name('home.sistemas-apoio.store');
    Route::put('/home/sistemas-apoio/{sistema}', [TelecomSistemaApoioController::class, 'update'])->name('home.sistemas-apoio.update');
    Route::delete('/home/sistemas-apoio/{sistema}', [TelecomSistemaApoioController::class, 'destroy'])->name('home.sistemas-apoio.destroy');
    Route::get('/users/export', [UserController::class, 'export'])->name('users.export');
    Route::get('/conta/troca-senha', [UserController::class, 'editConta'])->name('conta.troca-senha');
    Route::put('/conta/troca-senha', [UserController::class, 'updateConta'])->name('conta.troca-senha.atualizar');
    Route::resource('users', UserController::class);
    Route::get('/access-levels/export', [AccessLevelController::class, 'export'])->name('access-levels.export');
    Route::resource('access-levels', AccessLevelController::class);

        Route::get('/tratar-telecom', [TratarTelecomController::class, 'index'])->name('tratar-telecom.index')->middleware('permission:view_tratar_telecom');
        Route::get('/gestao-parceiro', [TratarTelecomController::class, 'indexParceiro'])->name('gestao-parceiro.index')->middleware('permission:view_gestao_parceiro');
        
        // Rotas de GestÃ£o Empresa - mesma base da GestÃ£o Master, mas com abas especÃ­ficas
        Route::get('/gestao-empresa', [TratarTelecomController::class, 'indexEmpresa'])->name('gestao-empresa.index')->middleware('permission:view_tratar_telecom');
        Route::get('/gestao-empresa/listar-historico', [TratarTelecomController::class, 'listarHistoricoEmpresa'])->name('gestao-empresa.listar-historico')->middleware('permission:view_tratar_telecom');
        
        // Rotas de GestÃ£o ADM - mesma funcionalidade de GestÃ£o de Contas (usa telecom_historico_contas)
        Route::get('/gestao-adm', [TratarTelecomController::class, 'indexADM'])->name('gestao-adm.index')->middleware('permission:view_tratar_telecom');
        
        // Rotas de GestÃ£o Admin - mesma funcionalidade de GestÃ£o Master, mas sem Processar, HistÃ³rico e Importar
        Route::get('/gestao-admin', [TratarTelecomController::class, 'indexAdmin'])->name('gestao-admin.index')->middleware('permission:view_tratar_telecom');

        // Rotas AJAX para GestÃ£o ADM
        Route::get('/gestao-adm/listar-tratamento', [TratarTelecomController::class, 'listarTratamentoADM'])->name('gestao-adm.listar-tratamento');
        Route::post('/gestao-adm/filtrar-eventos', [TratarTelecomController::class, 'filtrarEventosADM'])->name('gestao-adm.filtrar-eventos');
        Route::post('/gestao-adm/filtrar-dados-processar-detalhado', [TratarTelecomController::class, 'filtrarDadosProcessarDetalhadoADM'])->name('gestao-adm.filtrar-dados-processar-detalhado');
        Route::post('/gestao-adm/exportar-excel-analisar', [TratarTelecomController::class, 'exportarExcelAnalisarADM'])->name('gestao-adm.exportar-excel-analisar');
        Route::get('/tratar-telecom/create', [TratarTelecomController::class, 'create'])->name('tratar-telecom.create')->middleware('permission:create_tratar_telecom');
        Route::get('/tratar-telecom/evolucao-grafica', [TratarTelecomController::class, 'evolucaoGrafica'])->name('tratar-telecom.evolucao-grafica');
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
Route::post('/tratar-telecom/resumo-telefones-cadastro', [TratarTelecomController::class, 'resumoTelefonesCadastro'])->name('tratar-telecom.resumo-telefones-cadastro');
Route::post('/tratar-telecom/telefones-sem-importacao', [TratarTelecomController::class, 'telefonesSemImportacao'])->name('tratar-telecom.telefones-sem-importacao');
Route::post('/tratar-telecom/filtrar-telefones', [TratarTelecomController::class, 'filtrarTelefones'])->name('tratar-telecom.filtrar-telefones');
Route::post('/tratar-telecom/telefones-sem-campo', [TratarTelecomController::class, 'telefonesSemCampo'])->name('tratar-telecom.telefones-sem-campo');
Route::post('/tratar-telecom/atualizar-multiplos-telefones', [TratarTelecomController::class, 'atualizarMultiplosTelefones'])->name('tratar-telecom.atualizar-multiplos-telefones');
Route::post('/tratar-telecom/pesquisar-colaborador-cadastro', [TratarTelecomController::class, 'pesquisarColaboradorCadastro'])->name('tratar-telecom.pesquisar-colaborador-cadastro');
Route::post('/tratar-telecom/incluir-colaborador-cadastro', [TratarTelecomController::class, 'incluirColaboradorCadastro'])->name('tratar-telecom.incluir-colaborador-cadastro');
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
Route::post('/tratar-telecom/backup-para-historico', [TratarTelecomController::class, 'retornarBackupParaHistorico'])->name('tratar-telecom.backup-para-historico');
Route::post('/tratar-telecom/backup-para-tratamento', [TratarTelecomController::class, 'retornarBackupParaTratamento'])->name('tratar-telecom.backup-para-tratamento');
Route::post('/tratar-telecom/backup-excluir', [TratarTelecomController::class, 'excluirBackup'])->name('tratar-telecom.backup-excluir');
Route::post('/tratar-telecom/historico-para-backup', [TratarTelecomController::class, 'moverHistoricoParaBackup'])->name('tratar-telecom.historico-para-backup');
Route::post('/tratar-telecom/editar-evento', [TratarTelecomController::class, 'editarEvento'])->name('tratar-telecom.editar-evento');
Route::get('/telecom/gestao-registros', function () {
    return view('telecom.gestao-registros');
})->name('telecom.gestao-registros')->middleware('permission:view_telecom');

Route::get('/telecom/gestao-registros/listar-tratamento', [TratarTelecomController::class, 'listarTratamento'])->name('telecom.gestao-registros.listar-tratamento');
Route::get('/telecom/gestao-registros/listar-tratamento-telefone', [TratarTelecomController::class, 'listarTratamentoPorTelefone'])->name('telecom.gestao-registros.listar-tratamento-telefone');
Route::get('/telecom/gestao-registros/listar-tratamento-evento', [TratarTelecomController::class, 'listarTratamentoPorEvento'])->name('telecom.gestao-registros.listar-tratamento-evento');
Route::post('/telecom/gestao-registros/atualizar-ve-evento', [TratarTelecomController::class, 'atualizarVeEvento'])->name('telecom.gestao-registros.atualizar-ve-evento');
Route::post('/telecom/gestao-registros/excluir-evento', [TratarTelecomController::class, 'excluirEventoTratamento'])->name('telecom.gestao-registros.excluir-evento');
Route::get('/telecom/gestao-registros/listar-historico', [TratarTelecomController::class, 'listarHistorico'])->name('telecom.gestao-registros.listar-historico');
Route::get('/telecom/gestao-registros/listar-historico-backup', [TratarTelecomController::class, 'listarHistoricoBackup'])->name('telecom.gestao-registros.listar-historico-backup');
        // Rotas de telecom cadastro
        Route::get('/telecom/cadastro', [TelecomController::class, 'cadastro'])->name('telecom.cadastro')->middleware('permission:view_telecom_cadastro');
        
        // Rotas de empresas telecom com controle de permissÃ£o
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
        Route::post('/telecom-empresas/{id}/status', [EmpresaController::class, 'alterarStatus'])->name('telecom-empresas.status')->middleware('permission:edit_telecom_empresas');
        Route::get('/telecom-empresas/export', [EmpresaController::class, 'export'])->name('telecom-empresas.export')->middleware('permission:export_telecom_empresas');
        Route::get('/api/telecom-empresas/ativos', [EmpresaController::class, 'getAtivos'])->name('telecom-empresas.ativos');
        
        // Rotas de operadoras telecom com controle de permissÃ£o
        Route::get('/telecom-operadoras', [OperadoraController::class, 'index'])->name('telecom-operadoras.index')->middleware('permission:view_telecom_operadoras');
        Route::get('/telecom-operadoras/create', [OperadoraController::class, 'create'])->name('telecom-operadoras.create')->middleware('permission:create_telecom_operadoras');
        Route::post('/telecom-operadoras', [OperadoraController::class, 'store'])->name('telecom-operadoras.store')->middleware('permission:create_telecom_operadoras');
        Route::get('/telecom-operadoras/{operadora}', [OperadoraController::class, 'show'])->name('telecom-operadoras.show')->middleware('permission:view_telecom_operadoras');
        Route::get('/telecom-operadoras/{operadora}/edit', [OperadoraController::class, 'edit'])->name('telecom-operadoras.edit')->middleware('permission:edit_telecom_operadoras');
        Route::put('/telecom-operadoras/{operadora}', [OperadoraController::class, 'update'])->name('telecom-operadoras.update')->middleware('permission:edit_telecom_operadoras');
        Route::delete('/telecom-operadoras/{operadora}', [OperadoraController::class, 'destroy'])->name('telecom-operadoras.destroy')->middleware('permission:delete_telecom_operadoras');
        Route::post('/telecom-operadoras/{operadora}/delete', [OperadoraController::class, 'destroy'])->name('telecom-operadoras.destroy.post')->middleware('permission:delete_telecom_operadoras');
        Route::post('/telecom-operadoras/{id}/status', [OperadoraController::class, 'alterarStatus'])->name('telecom-operadoras.status')->middleware('permission:edit_telecom_operadoras');
        Route::get('/telecom-operadoras/export', [OperadoraController::class, 'export'])->name('telecom-operadoras.export')->middleware('permission:export_telecom_operadoras');
        Route::get('/api/telecom-operadoras/ativos', [OperadoraController::class, 'getAtivos'])->name('telecom-operadoras.ativos');
        
        // Rotas de contas telecom com controle de permissÃ£o
        Route::get('/telecom-contas/filtrar', [ContaController::class, 'filtrar'])->name('telecom-contas.filtrar')->middleware('permission:view_telecom_contas');
        Route::get('/telecom-contas', [ContaController::class, 'index'])->name('telecom-contas.index')->middleware('permission:view_telecom_contas');
        Route::get('/telecom-contas/create', [ContaController::class, 'create'])->name('telecom-contas.create')->middleware('permission:create_telecom_contas');
        Route::post('/telecom-contas', [ContaController::class, 'store'])->name('telecom-contas.store')->middleware('permission:create_telecom_contas');
        Route::get('/telecom-contas/{conta}', [ContaController::class, 'show'])->name('telecom-contas.show')->middleware('permission:view_telecom_contas');
        Route::get('/telecom-contas/{conta}/edit', [ContaController::class, 'edit'])->name('telecom-contas.edit')->middleware('permission:edit_telecom_contas');
        Route::put('/telecom-contas/{id}', [ContaController::class, 'update'])->name('telecom-contas.update')->middleware('permission:edit_telecom_contas');
        Route::delete('/telecom-contas/{conta}', [ContaController::class, 'destroy'])->name('telecom-contas.destroy')->middleware('permission:delete_telecom_contas');
        // Rota alternativa POST para exclusÃ£o de contas (compatibilidade AJAX)
        Route::post('/telecom-contas/{id}/delete', [ContaController::class, 'destroy'])->name('telecom-contas.destroy.post')->middleware('permission:delete_telecom_contas');
        Route::post('/telecom-contas/{id}/status', [ContaController::class, 'alterarStatus'])->name('telecom-contas.status')->middleware('permission:edit_telecom_contas');
        Route::get('/telecom-contas/export', [ContaController::class, 'export'])->name('telecom-contas.export')->middleware('permission:export_telecom_contas');
        Route::get('/api/telecom-contas/ativos', [ContaController::class, 'getAtivos'])->name('telecom-contas.ativos');
        
        // Rotas de categorias CC telecom com controle de permissÃ£o
        Route::get('/telecom-categoria-cc', [CategoriaCCController::class, 'index'])->name('telecom-categoria-cc.index')->middleware('permission:view_telecom_categoria_cc');
        Route::get('/telecom-categoria-cc/create', [CategoriaCCController::class, 'create'])->name('telecom-categoria-cc.create')->middleware('permission:create_telecom_categoria_cc');
        Route::get('/telecom-categoria-cc/export', [CategoriaCCController::class, 'export'])->name('telecom-categoria-cc.export')->middleware('permission:export_telecom_categoria_cc');
        Route::get('/telecom-categoria-cc/filtrar', [CategoriaCCController::class, 'filtrar'])->name('telecom-categoria-cc.filtrar')->middleware('permission:view_telecom_categoria_cc');
        Route::post('/telecom-categoria-cc', [CategoriaCCController::class, 'store'])->name('telecom-categoria-cc.store')->middleware('permission:create_telecom_categoria_cc');
        Route::get('/telecom-categoria-cc/{categoriaCC}', [CategoriaCCController::class, 'show'])->name('telecom-categoria-cc.show')->middleware('permission:view_telecom_categoria_cc');
        Route::get('/telecom-categoria-cc/{id}/edit', [CategoriaCCController::class, 'edit'])->name('telecom-categoria-cc.edit')->middleware('permission:edit_telecom_categoria_cc');
        Route::put('/telecom-categoria-cc/{id}', [CategoriaCCController::class, 'update'])->name('telecom-categoria-cc.update')->middleware('permission:edit_telecom_categoria_cc');
        Route::delete('/telecom-categoria-cc/{id}', [CategoriaCCController::class, 'destroy'])->name('telecom-categoria-cc.destroy')->middleware('permission:delete_telecom_categoria_cc');
        // Rota alternativa POST para exclusÃ£o de categorias (compatibilidade AJAX)
        Route::post('/telecom-categoria-cc/{id}/delete', [CategoriaCCController::class, 'destroy'])->name('telecom-categoria-cc.destroy.post')->middleware('permission:delete_telecom_categoria_cc');
        Route::get('/api/telecom-categoria-cc/ativos', [CategoriaCCController::class, 'getAtivos'])->name('telecom-categoria-cc.ativos');
        
        // Rotas de centros de custo telecom com controle de permissÃ£o
        Route::get('/telecom-centro-custo', [CentroCustoTelController::class, 'index'])->name('telecom-centro-custo.index')->middleware('permission:view_telecom_centro_custo');
        Route::get('/telecom-centro-custo/create', [CentroCustoTelController::class, 'create'])->name('telecom-centro-custo.create')->middleware('permission:create_telecom_centro_custo');
        Route::post('/telecom-centro-custo', [CentroCustoTelController::class, 'store'])->name('telecom-centro-custo.store')->middleware('permission:create_telecom_centro_custo');
        Route::get('/telecom-centro-custo/{centroCustoTel}', [CentroCustoTelController::class, 'show'])->name('telecom-centro-custo.show')->middleware('permission:view_telecom_centro_custo');
        Route::get('/telecom-centro-custo/{id}/edit', [CentroCustoTelController::class, 'edit'])->name('telecom-centro-custo.edit')->middleware('permission:edit_telecom_centro_custo');
        Route::put('/telecom-centro-custo/{id}', [CentroCustoTelController::class, 'update'])->name('telecom-centro-custo.update')->middleware('permission:edit_telecom_centro_custo');
        Route::post('/telecom-centro-custo/{id}/delete', [CentroCustoTelController::class, 'destroy'])->name('telecom-centro-custo.destroy.post')->middleware('permission:delete_telecom_centro_custo');
        Route::post('/telecom-centro-custo/{id}/excluir', [CentroCustoTelController::class, 'excluirPermanente'])->name('telecom-centro-custo.excluir')->middleware('permission:delete_telecom_centro_custo');
        Route::delete('/telecom-centro-custo/{centroCustoTel}', [CentroCustoTelController::class, 'destroy'])->name('telecom-centro-custo.destroy')->middleware('permission:delete_telecom_centro_custo');
        Route::get('/telecom-centro-custo/export', [CentroCustoTelController::class, 'export'])->name('telecom-centro-custo.export')->middleware('permission:export_telecom_centro_custo');
        Route::post('/telecom-centro-custo/store-multiple', [CentroCustoTelController::class, 'storeMultiple'])->name('telecom-centro-custo.store-multiple')->middleware('permission:create_telecom_centro_custo');
        Route::get('/api/telecom-centro-custo/ativos', [CentroCustoTelController::class, 'getAtivos'])->name('telecom-centro-custo.ativos');
        Route::get('/api/telecom-centro-custo/categorias-por-empresa', [CentroCustoTelController::class, 'getCategoriasPorEmpresa'])->name('telecom-centro-custo.categorias-por-empresa');
        
        // Rotas de planos telecom com controle de permissÃ£o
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
        
        // Rotas de tipos de evento telecom com controle de permissÃ£o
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
        
        // Rotas de posiÃ§Ãµes de fatura telecom com controle de permissÃ£o
        Route::get('/telecom-posicao-fatura', [PosicaoFaturaController::class, 'index'])->name('telecom-posicao-fatura.index')->middleware('permission:view_telecom_posicao_fatura');
        Route::get('/telecom-posicao-fatura/create', [PosicaoFaturaController::class, 'create'])->name('telecom-posicao-fatura.create')->middleware('permission:create_telecom_posicao_fatura');
        Route::post('/telecom-posicao-fatura', [PosicaoFaturaController::class, 'store'])->name('telecom-posicao-fatura.store')->middleware('permission:create_telecom_posicao_fatura');
        Route::get('/telecom-posicao-fatura/{posicaoFatura}', [PosicaoFaturaController::class, 'show'])->name('telecom-posicao-fatura.show')->middleware('permission:view_telecom_posicao_fatura');
        Route::get('/telecom-posicao-fatura/{posicaoFatura}/edit', [PosicaoFaturaController::class, 'edit'])->name('telecom-posicao-fatura.edit')->middleware('permission:edit_telecom_posicao_fatura');
        Route::put('/telecom-posicao-fatura/{posicaoFatura}', [PosicaoFaturaController::class, 'update'])->name('telecom-posicao-fatura.update')->middleware('permission:edit_telecom_posicao_fatura');
        Route::delete('/telecom-posicao-fatura/{posicaoFatura}', [PosicaoFaturaController::class, 'destroy'])->name('telecom-posicao-fatura.destroy')->middleware('permission:delete_telecom_posicao_fatura');
        Route::get('/telecom-posicao-fatura/export', [PosicaoFaturaController::class, 'export'])->name('telecom-posicao-fatura.export')->middleware('permission:export_telecom_posicao_fatura');
        Route::get('/api/telecom-posicao-fatura/ativos', [PosicaoFaturaController::class, 'getAtivos'])->name('telecom-posicao-fatura.ativos');
        
        // Rotas de colaboradores telecom com controle de permissÃ£o
        Route::get('/telecom-colaboradores', [ColaboradorController::class, 'index'])->name('telecom-colaboradores.index')->middleware('permission:view_telecom_colaboradores');
        Route::get('/telecom-colaboradores/create', [ColaboradorController::class, 'create'])->name('telecom-colaboradores.create')->middleware('permission:create_telecom_colaboradores');
        Route::get('/telecom-colaboradores/export', [ColaboradorController::class, 'export'])->name('telecom-colaboradores.export')->middleware('permission:export_telecom_colaboradores');
        Route::post('/telecom-colaboradores/store-multiple', [ColaboradorController::class, 'storeMultiple'])->name('telecom-colaboradores.store-multiple')->middleware('permission:create_telecom_colaboradores');
        Route::post('/telecom-colaboradores', [ColaboradorController::class, 'store'])->name('telecom-colaboradores.store')->middleware('permission:create_telecom_colaboradores');
        // IMPORTANTE: Rotas especÃ­ficas antes das rotas com parÃ¢metros dinÃ¢micos
        Route::get('/telecom-colaboradores/acessos', [ColaboradorController::class, 'acessos'])->name('telecom-colaboradores.acessos')->middleware('permission:view_telecom_colaboradores');
        Route::get('/api/telecom-colaboradores/ativos', [ColaboradorController::class, 'getAtivos'])->name('telecom-colaboradores.ativos');
        Route::post('/telecom-colaboradores/{id}/toggle-login', [ColaboradorController::class, 'toggleLogin'])->name('telecom-colaboradores.toggle-login')->middleware('permission:edit_telecom_colaboradores');
        Route::post('/telecom-colaboradores/{id}/atualizar-acesso', [ColaboradorController::class, 'atualizarAcesso'])->name('telecom-colaboradores.atualizar-acesso')->middleware('permission:edit_telecom_colaboradores');
        Route::post('/telecom-colaboradores/{id}/delete', [ColaboradorController::class, 'destroy'])->name('telecom-colaboradores.destroy.post')->middleware('permission:delete_telecom_colaboradores');
        Route::post('/telecom-colaboradores/{id}/excluir', [ColaboradorController::class, 'excluirPermanente'])->name('telecom-colaboradores.excluir')->middleware('permission:delete_telecom_colaboradores');
        Route::post('/telecom-colaboradores/ativar-lote', [ColaboradorController::class, 'ativarLote'])->name('telecom-colaboradores.ativar-lote')->middleware('permission:edit_telecom_colaboradores');
        Route::post('/telecom-colaboradores/desativar-lote', [ColaboradorController::class, 'desativarLote'])->name('telecom-colaboradores.desativar-lote')->middleware('permission:edit_telecom_colaboradores');
        // Rotas com parÃ¢metros dinÃ¢micos por Ãºltimo
        Route::get('/telecom-colaboradores/{colaborador}', [ColaboradorController::class, 'show'])->name('telecom-colaboradores.show')->middleware('permission:view_telecom_colaboradores');
        Route::get('/telecom-colaboradores/{colaborador}/edit', [ColaboradorController::class, 'edit'])->name('telecom-colaboradores.edit')->middleware('permission:edit_telecom_colaboradores');
        Route::put('/telecom-colaboradores/{id}', [ColaboradorController::class, 'update'])->name('telecom-colaboradores.update')->middleware('permission:edit_telecom_colaboradores');
        Route::delete('/telecom-colaboradores/{colaborador}', [ColaboradorController::class, 'destroy'])->name('telecom-colaboradores.destroy')->middleware('permission:delete_telecom_colaboradores');
        
        // Rotas de telefones com controle de permissÃ£o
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
        // Rotas de importaÃ§Ã£o telecom com controle de permissÃ£o
        Route::get('/telecom-importacao', [ImportacaoController::class, 'index'])->name('telecom-importacao.index')->middleware('permission:view_telecom_importacao');
        Route::post('/telecom-importacao', [ImportacaoController::class, 'store'])->name('telecom-importacao.store');
        Route::get('/telecom-importacao/dados-cadastrais', [ImportacaoController::class, 'listarDadosCadastrais'])->name('telecom-importacao.dados-cadastrais.listar');
        Route::get('/telecom-importacao/vivo-txt', [ImportacaoController::class, 'listarRecebeVivoTxt'])->name('telecom-importacao.vivo-txt.listar');
        Route::get('/telecom-importacao/vivo-txt/telefones', [ImportacaoController::class, 'listarTelefonesRecebeVivoTxt'])->name('telecom-importacao.vivo-txt.telefones');
        Route::get('/telecom-importacao/vivo-txt/detalhe', [ImportacaoController::class, 'detalharRecebeVivoTxt'])->name('telecom-importacao.vivo-txt.detalhe');
        Route::post('/telecom-importacao/vivo-txt/excluir', [ImportacaoController::class, 'excluirRecebeVivoTxt'])->name('telecom-importacao.vivo-txt.excluir');
        Route::post('/telecom-importacao/vivo-txt/transferir', [ImportacaoController::class, 'transferirRecebeVivoTxt'])->name('telecom-importacao.vivo-txt.transferir');
        Route::post('/telecom-importacao/dados-cadastrais/excluir', [ImportacaoController::class, 'excluirDadosCadastrais'])->name('telecom-importacao.dados-cadastrais.excluir');
        Route::post('/telecom-importacao/dados-cadastrais/concluir', [ImportacaoController::class, 'concluirDadosCadastrais'])->name('telecom-importacao.dados-cadastrais.concluir');
        Route::match(['delete', 'post'], '/telecom-importacao/excluir-lote', [ImportacaoController::class, 'destroyAll'])->name('telecom-importacao.destroy-all');
        Route::delete('/telecom-importacao/{importacao}', [ImportacaoController::class, 'destroy'])->name('telecom-importacao.destroy')->middleware('permission:delete_telecom_importacao');
        Route::delete('/telecom-importacao', [ImportacaoController::class, 'destroyAll']);
        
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
        Route::get('/telecom-perfis', [TelecomPerfilController::class, 'index'])->name('telecom-perfis.index');
        Route::get('/telecom-perfis/create', [TelecomPerfilController::class, 'create'])->name('telecom-perfis.create');
        Route::get('/telecom-perfis/list', [TelecomPerfilController::class, 'list'])->name('telecom-perfis.list');
        Route::post('/telecom-perfis', [TelecomPerfilController::class, 'store'])->name('telecom-perfis.store');
        Route::get('/telecom-perfis/{id}/edit-form', [TelecomPerfilController::class, 'editForm'])->name('telecom-perfis.edit-form')->where('id', '[0-9]+');
        Route::get('/telecom-perfis/{telecomPerfil}/edit', [TelecomPerfilController::class, 'edit'])->name('telecom-perfis.edit');
        Route::put('/telecom-perfis/{telecomPerfil}/toggle-status', [TelecomPerfilController::class, 'toggleStatus'])->name('telecom-perfis.toggle-status');
        Route::put('/telecom-perfis/{telecomPerfil}', [TelecomPerfilController::class, 'update'])->name('telecom-perfis.update');
        Route::get('/telecom-perfis/{telecomPerfil}', [TelecomPerfilController::class, 'show'])->name('telecom-perfis.show');
        Route::delete('/telecom-perfis/{telecomPerfil}', [TelecomPerfilController::class, 'destroy'])->name('telecom-perfis.destroy');


