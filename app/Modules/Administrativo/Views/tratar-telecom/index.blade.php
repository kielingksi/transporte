@php
// Definir funções helper se não existirem
if (!function_exists('hasPermission')) {
    function hasPermission($permission) {
        $user = auth()->user();
        
        if (!$user) {
            return false;
        }

        $accessLevel = \App\Core\Permissions\AccessLevel::where('name', $user->access_level)->first();
        
        if (!$accessLevel) {
            return false;
        }

        return $accessLevel->hasPermission($permission);
    }
}

if (!function_exists('canViewMenu')) {
    function canViewMenu($menu) {
        return hasPermission("view_{$menu}");
    }
}

if (!function_exists('canViewSubmenu')) {
    function canViewSubmenu($submenu) {
        return hasPermission("view_{$submenu}");
    }
}
@endphp

@extends('layouts.app')

@section('title', 'Tratar Telecom')

@section('content')
<style>
    .acoes-hist {
        display: inline-flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: center;
        gap: 2px;
        white-space: nowrap;
    }
    .acoes-hist .btn {
        font-size: 10px !important;
        padding: 0 4px !important;
        line-height: 1 !important;
        min-width: 20px !important;
        width: 20px !important;
        height: 20px !important;
        min-height: 20px !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
    }
    .acoes-hist .btn i {
        font-size: 10px;
        line-height: 1;
        margin: 0;
    }
    .acoes-hist.acoes-backup {
        gap: 4px;
    }
    .acoes-hist.acoes-backup .btn {
        width: auto !important;
        min-width: 0 !important;
        height: 22px !important;
        min-height: 22px !important;
        padding: 0 6px !important;
        font-size: 10px !important;
        font-weight: 600;
        gap: 3px;
    }
    .botoes-consulta-hist {
        display: flex;
        justify-content: center;
        align-items: stretch;
        gap: 8px;
        flex-wrap: wrap;
    }
    .botoes-consulta-hist .btn {
        flex: 0 0 190px;
        width: 190px;
        min-width: 190px;
        height: 36px !important;
        min-height: 36px !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        font-size: 12px;
        padding: 6px 10px !important;
        box-sizing: border-box;
    }
    .linha-alterada {
        background-color: #fff3cd !important;
        border-left: 3px solid #ffc107 !important;
    }
    
    .campo-alterado {
        border-color: #ffc107 !important;
        box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25) !important;
    }
    
    .btn-atualizar-eventos:disabled {
        opacity: 0.6;
    }

    @include('tratar-telecom.partials.cadastro-telefones-styles')

    .analisar-opcoes-grafico .opcao-grafico-analisar {
        font-size: 8px;
        font-weight: 700;
        padding: 4px 8px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: all 0.15s ease;
    }

    .analisar-opcoes-grafico .opcao-grafico-analisar i {
        font-size: 8px;
    }

    .analisar-opcoes-grafico {
        gap: 4px;
    }

    .analisar-opcoes-grafico .opcao-grafico-analisar.ativo {
        color: #fff !important;
        background-color: #17a2b8 !important;
        border-color: #117a8b !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
    }

    .analisar-grafico-card {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        padding: 6px;
        margin-bottom: 6px;
        min-height: 150px;
    }

    #painel-evolucao-analisar .barra-resultado-evolucao-analisar {
        background: rgba(23,162,184,0.12);
        border: 1px solid rgba(23,162,184,0.35);
        border-radius: 6px;
    }

    #painel-evolucao-analisar .evolucao-chart-wrap-analisar {
        position: relative;
        height: 420px;
        background: transparent;
    }

    #painel-evolucao-analisar #titulo-tipo-grafico-evolucao-analisar,
    #painel-evolucao-analisar #resumo-evolucao-analisar,
    #painel-evolucao-analisar #titulo-resultado-evolucao-analisar {
        color: #dbe7f3;
    }

    #painel-evolucao-analisar #resumo-evolucao-analisar {
        opacity: 0.85;
    }

    .analisar-grafico-card h6 {
        font-size: 9px;
        font-weight: 700;
        color: #495057;
        margin-bottom: 4px;
    }

    .analisar-grafico-card h6 i {
        font-size: 8px;
    }

    .analisar-grafico-card canvas {
        max-height: 130px;
    }

  #painel-grafico-unico .analisar-grafico-card canvas {
        max-height: 180px;
    }

    .analisar-grafico-card-telefones {
        min-height: 200px;
    }

    .analisar-grafico-card-telefones canvas {
        max-height: 170px;
    }

    #mensagem-graficos-analisar {
        font-size: 9px;
        color: #6c757d;
        text-align: center;
        padding: 16px 8px;
    }
    
    /* Página alinhada à esquerda como a Home, ocupando a largura útil */
    .pagina-tratar-telecom {
        margin-left: 0 !important;
        margin-right: 0 !important;
        width: 100%;
        max-width: 100%;
    }

    .pagina-tratar-telecom > .row {
        margin-left: 0;
        margin-right: 0;
    }

    /* Remove padding extra do container do layout nesta página */
    .content > .container-fluid:has(.pagina-tratar-telecom) {
        padding-left: 8px !important;
        padding-right: 8px !important;
    }

    .pagina-tratar-telecom .tab-content {
        height: 70vh;
        min-height: 520px;
        overflow-y: auto;
        width: 100%;
    }
    
    .pagina-tratar-telecom .tab-content .card-body {
        height: 100%;
        overflow-y: auto;
    }

    .titulo-aba-tratar-telecom {
        margin: 0 0 8px;
        padding: 2px 4px 8px;
        text-align: left;
        font-family: "Source Sans Pro", sans-serif;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        line-height: 1.3;
    }
    
    .pagina-tratar-telecom .tab-content .table-responsive {
        height: auto;
        max-height: 55vh;
        width: 100%;
    }
    
    .pagina-tratar-telecom .tab-content .table {
        table-layout: auto;
        width: 100%;
    }

    .pagina-tratar-telecom .tab-content .wrap-tabela-resultado-grafico,
    .pagina-tratar-telecom .tab-content .wrap-tabela-resultado-grafico {
        width: max-content !important;
        max-width: 100%;
        max-height: none;
        overflow-x: auto;
    }

    .pagina-tratar-telecom .tab-content .tabela-resultado-grafico,
    .pagina-tratar-telecom .tab-content .tabela-resultado-grafico,
    .tabela-resultado-grafico,
    .tabela-resultado-grafico {
        width: max-content !important;
        max-width: 100%;
        table-layout: auto !important;
    }

    .tabela-resultado-grafico th,
    .tabela-resultado-grafico td,
    .tabela-resultado-grafico th,
    .tabela-resultado-grafico td {
        width: 1%;
        white-space: nowrap;
        vertical-align: middle;
        padding: 6px 10px;
    }

    .tabela-resultado-grafico td[colspan],
    .tabela-resultado-grafico td[colspan] {
        width: auto;
        white-space: normal;
    }
</style>

<div class="pagina-tratar-telecom">
    <div class="row mb-2 align-items-center{{ request()->boolean('embedded') ? ' d-none' : '' }}">
        <div class="col-sm-auto pl-0">
            <a href="{{ route('home.telefonia') }}" class="btn btn-success btn-sm" id="btn-retorno-home-tratar-telecom" title="Voltar à consulta de entrada da home" style="font-size: 10px;">
                <i class="fas fa-arrow-left me-1"></i>Retornar
            </a>
        </div>
    </div>
    @php
        $tituloFormularioTratar = 'Importar Arquivos Telecom';
        if (!empty($isGestaoEmpresa)) {
            $tituloFormularioTratar = 'Relatórios Telecom';
        } elseif (!empty($isGestaoAdmin)) {
            $tituloFormularioTratar = 'Eventos Cobrança';
        }
    @endphp
    <h3 class="titulo-aba-tratar-telecom" id="titulo-aba-tratar-telecom">
        <i class="fas fa-phone-alt me-2"></i>Tratar Telecom / <span id="nome-formulario-tratar-telecom">{{ $tituloFormularioTratar }}</span>
    </h3>

            <!-- Botões de acesso rápido - Linha horizontal -->
            <div class="row mb-3">
                <div class="col-12 px-0">
                    <div class="card">
                        <div class="card-body p-2">
                            <div class="row">
                                <!-- Aba Importar - Ocultar para Gestão Admin -->
                                @if((!isset($isGestaoAdmin) || !$isGestaoAdmin) && !isset($isGestaoEmpresa))
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-primary btn-block btn-sm tab-button" data-tab="importar" data-titulo="Importar Arquivos Telecom">
                                        <i class="fas fa-upload me-1"></i>Importar
                                    </button>
                                </div>
                                @endif
                                
                                <!-- Aba Eventos -->
                                @if(!isset($isGestaoEmpresa))
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-info btn-block btn-sm tab-button" data-tab="eventos" data-titulo="Eventos Cobrança">
                                        <i class="fas fa-calendar-alt me-1"></i>Eventos
                                    </button>
                                </div>
                                @endif
                                
                                <!-- Aba Cadastro -->
                                @if(!isset($isGestaoEmpresa))
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-success btn-block btn-sm tab-button" data-tab="cadastro" data-titulo="Cadastro de Telefones">
                                        <i class="fas fa-user-plus me-1"></i>Cadastro
                                    </button>
                                </div>
                                @endif
                                
                                <!-- Aba Processar - Ocultar para Gestão Admin -->
                                @if((!isset($isGestaoAdmin) || !$isGestaoAdmin) && !isset($isGestaoEmpresa))
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-secondary btn-block btn-sm tab-button" data-tab="processar" data-titulo="Processar Dados">
                                        <i class="fas fa-cogs me-1"></i>Processar
                                    </button>
                                </div>
                                @endif
                                
                                <!-- Aba Analisar -->
                                @if(!isset($isGestaoEmpresa))
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-info btn-block btn-sm tab-button" data-tab="analisar" data-titulo="Análise Gráfica">
                                        <i class="fas fa-chart-line me-1"></i>Analisar
                                    </button>
                                </div>
                                @endif
                                
                                <!-- Aba Histórico - Ocultar para Gestão Admin -->
                                @if((!isset($isGestaoAdmin) || !$isGestaoAdmin) && !isset($isGestaoEmpresa))
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-dark btn-block btn-sm tab-button" data-tab="historico" data-titulo="Histórico de Importações">
                                        <i class="fas fa-archive me-1"></i>Histórico
                                    </button>
                                </div>
                                @endif
                                
                                @if(isset($isGestaoEmpresa) && $isGestaoEmpresa)
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-warning btn-block btn-sm tab-button" data-tab="relatorios" data-titulo="Relatórios Telecom" style="background-color: #f0ad4e; color: #1a1a1a;">
                                        <i class="fas fa-file-excel me-1"></i>Relatórios
                                    </button>
                                </div>
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-dark btn-block btn-sm tab-button" data-tab="historico-empresa" data-titulo="Histórico de Contas Tratadas">
                                        <i class="fas fa-archive me-1"></i>Histórico
                                    </button>
                                </div>
                                @endif
                                
                                <!-- Aba Acessos -->
                                @if(!isset($isGestaoEmpresa))
                                <div class="col-md-2 col-sm-6 mb-2" style="display: none;">
                                    <button class="btn btn-purple btn-block btn-sm tab-button" data-tab="acessos" data-titulo="Gerenciar Acessos de Colaboradores" style="background-color: #6f42c1; color: white;">
                                        <i class="fas fa-key me-1"></i>Acessos
                                    </button>
                                </div>
                                @endif
                                
                                @if(!isset($isGestaoEmpresa))
                                <!-- Aba Relatórios -->
                                <div class="col-md-2 col-sm-6 mb-2" style="display: none;">
                                    <button class="btn btn-warning btn-block btn-sm tab-button" data-tab="relatorios" data-titulo="Relatórios Telecom" style="background-color: #f0ad4e; color: #1a1a1a;">
                                        <i class="fas fa-file-excel me-1"></i>Relatórios
                                    </button>
                                </div>
                                @endif
                            </div>
                            @if(!isset($isGestaoEmpresa))
                            <div class="row mb-3" style="font-size: 11px; display: none;">
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-vencimento-inicio-processar" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-calendar-day me-1"></i>Vencimento Inicial
                                        </label>
                                        <input type="date" class="form-control form-control-sm" id="filtro-vencimento-inicio-processar" style="font-size: 10px;">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-vencimento-fim-processar" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-calendar-check me-1"></i>Vencimento Final
                                        </label>
                                        <input type="date" class="form-control form-control-sm" id="filtro-vencimento-fim-processar" style="font-size: 10px;">
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Conteúdo das abas -->
            <div class="row">
                <div class="col-12 px-0">
                    <!-- Aba Importar - Ocultar para Gestão Admin -->
                    @if((!isset($isGestaoAdmin) || !$isGestaoAdmin) && !isset($isGestaoEmpresa))
                    <div class="card tab-content {{ !isset($isGestaoAdmin) || !$isGestaoAdmin ? 'active' : '' }}" id="tab-importar">
                        <div class="card-body">
                            @include('tratar-telecom.partials.form-importacao')
                        </div>
                    </div>
                    @endif

                    @if(!isset($isGestaoEmpresa))
                    <!-- Aba Eventos -->
                    <div class="card tab-content {{ isset($isGestaoAdmin) && $isGestaoAdmin ? 'active' : '' }}" id="tab-eventos">
                        <div class="card-body">
                            <!-- Filtros -->
                            <div class="row mb-3" style="font-size: 11px;">
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-operadora-evento" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-broadcast-tower me-1"></i>Operadora
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-operadora-evento" style="font-size: 10px;">
                                            <option value="">Todas</option>
                                            @foreach($operadoras ?? [] as $operadora)
                                            <option value="{{ $operadora->id }}">{{ $operadora->nome_operadora }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-1">
                                        <label for="filtro-evento" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-search me-1"></i>Evento
                                        </label>
                                        <input type="text"
                                               class="form-control form-control-sm"
                                               id="filtro-evento"
                                               list="lista-eventos-cadastrados"
                                               placeholder="Nome do evento..."
                                               autocomplete="off"
                                               style="font-size: 10px;">
                                        <datalist id="lista-eventos-cadastrados"></datalist>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-1">
                                        <label for="filtro-descricao" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-align-left me-1"></i>Descrição
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-descricao" style="font-size: 10px;">
                                            <option value="">Todas</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-ve" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-eye me-1"></i>Visualização
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-ve" style="font-size: 10px;">
                                            <option value="">Todos</option>
                                            <option value="1">Sim</option>
                                            <option value="2">Não</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-posicao" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-list me-1"></i>Posição
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-posicao" style="font-size: 10px;">
                                            <option value="">Todas</option>
                                            @foreach($posicoesFatura ?? [] as $posicao)
                                            <option value="{{ $posicao->id }}">{{ $posicao->nome_agrupador }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Botões de Ação em linha separada -->
                            <div class="row mb-1" style="font-size: 11px;">
                                <div class="col-md-3">
                                    <button type="button" class="btn btn-success btn-sm" id="btn-atualizar-eventos" style="font-size: 10px;">
                                        <i class="fas fa-save"></i> Atualizar Eventos
                                    </button>
                                </div>
                                <div class="col-md-3">
                                    <button type="button" class="btn btn-warning btn-sm" id="btn-filtro-sem-pf" style="font-size: 10px;">
                                        <i class="fas fa-exclamation-triangle me-1"></i>Eventos sem Classificação
                                    </button>
                                </div>
                                <div class="col-md-3">
                                    <button type="button" class="btn btn-secondary btn-sm" id="btn-limpar-filtros-eventos" style="font-size: 10px;">
                                        <i class="fas fa-eraser me-1"></i>Limpar Filtros
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Contador de Registros -->
                            <div class="row mb-1">
                                <div class="col-md-12 text-center">
                                    <span id="contador-eventos" style="font-size: 11px; font-weight: bold; color: #000;">
                                        Total: 0 registros
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Lista de Eventos -->
                            <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                                <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                        <tr>
                                            <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                            <th style="font-size: 10px; padding: 4px;">Evento</th>
                                            <th style="font-size: 10px; padding: 4px;">Descrição</th>
                                            <th style="font-size: 10px; padding: 4px; width: 80px;">VE</th>
                                            <th style="font-size: 10px; padding: 4px; width: 120px;">PF</th>
                                            <th style="font-size: 10px; padding: 4px; width: 60px;">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-eventos">
                                        <!-- Lista será carregada após filtrar -->
                                        <tr>
                                            <td colspan="6" class="text-center text-muted" style="padding: 20px;">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Use os filtros acima para buscar eventos.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div id="mensagem-sem-eventos" class="text-center py-3" style="display: none;">
                                <small class="text-muted" style="font-size: 11px;">
                                    <i class="fas fa-info-circle me-1"></i>Nenhum evento encontrado com os filtros aplicados.
                                </small>
                            </div>
                            
                            @if(empty($tipoEventos) || $tipoEventos->count() == 0)
                            <div class="text-center py-3">
                                <small class="text-muted" style="font-size: 11px;">
                                    <i class="fas fa-info-circle me-1"></i>Nenhum evento encontrado.
                                </small>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Aba Cadastro -->
                    @if(!isset($isGestaoEmpresa))
                    <div class="card tab-content" id="tab-cadastro">
                        <div class="card-body">
                            @include('tratar-telecom.partials.cadastro-telefones-form', ['incluirBotoesCadastroRapido' => true])
                        </div>
                    </div>
                    @endif

                    <!-- Modal de Importação de Vínculos -->
                    @if(!isset($isGestaoEmpresa))
                    <div class="modal fade" id="modalVinculos" tabindex="-1" role="dialog" aria-labelledby="modalVinculosLabel" aria-hidden="true">
                        <div class="modal-dialog modal-md" role="document">
                            <div class="modal-content">
                                <div class="modal-header py-2">
                                    <h6 class="modal-title" id="modalVinculosLabel">
                                        <i class="fas fa-link me-2"></i>Importar Vínculos
                                    </h6>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <form id="formVinculos" enctype="multipart/form-data">
                                    @csrf
                                    <div class="modal-body py-2">
                                        <div class="form-group mb-2">
                                            <label for="id_empresa_vinculos" style="font-size: 0.85rem;">Empresa <span class="text-danger">*</span></label>
                                            <select class="form-control form-control-sm" id="id_empresa_vinculos" name="id_empresa" required>
                                                <option value="">Selecione a empresa</option>
                                                @foreach($empresas ?? [] as $empresa)
                                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group mb-2">
                                            <label for="arquivo_vinculos" style="font-size: 0.85rem;">Arquivo Excel <span class="text-danger">*</span></label>
                                            <div class="input-group input-group-sm">
                                                <input type="file" class="form-control form-control-sm" id="arquivo_vinculos" name="arquivo" accept=".xlsx,.xls" required>
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-baixar-modelo-vinculos" title="Baixar modelo">
                                                    <i class="fas fa-download"></i> Modelo
                                                </button>
                                            </div>
                                            <small class="form-text text-muted" style="font-size: 0.75rem;">
                                                <i class="fas fa-info-circle"></i> 
                                                Formato: Excel (.xlsx ou .xls). Clique em "Modelo" para baixar exemplo.
                                            </small>
                                        </div>
                                        <div class="form-group mb-2">
                                            <label style="font-size: 0.85rem;">Campos do arquivo:</label>
                                            <small class="form-text text-muted" style="font-size: 0.75rem;">
                                                Telefone, Colaborador, Plano, Valor, CC1, CC2, CC3
                                            </small>
                                        </div>
                                        <div id="progress-vinculos" class="progress" style="display: none; height: 20px;">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%">0%</div>
                                        </div>
                                    </div>
                                    <div class="modal-footer py-2">
                                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                                            <i class="fas fa-times"></i> Cancelar
                                        </button>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="fas fa-upload"></i> Importar
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif

                        <!-- Aba Histórico - Ocultar para Gestão Admin -->
                        @if((!isset($isGestaoAdmin) || !$isGestaoAdmin) && !isset($isGestaoEmpresa))
                        <div class="card tab-content" id="tab-historico">
                            <div class="card-body">
                                <!-- Botões de Alternância -->
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <div class="botoes-consulta-hist">
                                            <button type="button" class="btn btn-primary btn-sm" id="btn-registros-tratamento">
                                                <i class="fas fa-cogs me-1"></i>Contas p/Processar
                                            </button>
                                            <button type="button" class="btn btn-secondary btn-sm" id="btn-historico-tratamento">
                                                <i class="fas fa-history me-1"></i>Histórico On-line
                                            </button>
                                            <button type="button" class="btn btn-secondary btn-sm" id="btn-backup-historico">
                                                <i class="fas fa-database me-1"></i>Backup Histórico
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Filtros (visível apenas no Histórico de Tratamento) -->
                                <div class="row mb-2" id="filtros-historico" style="display: none;">
                                    <div class="col-md-4">
                                        <label for="filtro-empresa-historico" style="font-size: 11px;">
                                            <i class="fas fa-building me-1"></i>Empresa
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-empresa-historico" style="font-size: 11px;">
                                            <option value="">Todas</option>
                                            @foreach($empresas ?? [] as $empresa)
                                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="filtro-vencimento-historico" style="font-size: 11px;">
                                            <i class="fas fa-calendar me-1"></i>Vencimento (Mês/Ano)
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-vencimento-historico" style="font-size: 11px;">
                                            <option value="">Todos</option>
                                            <!-- Será preenchido dinamicamente -->
                                        </select>
                                    </div>
                                    <div class="col-md-4 d-flex align-items-end">
                                        <button type="button" class="btn btn-secondary btn-sm" id="btn-limpar-filtro-historico" style="font-size: 11px;">
                                            <i class="fas fa-eraser me-1"></i>Limpar
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Lista de Registros -->
                                <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                                    <table class="table table-sm table-hover mb-0" id="tabela-historico-importacao" style="font-size: 12px;">
                                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                            <tr>
                                                <th style="padding: 8px;">Empresa</th>
                                                <th style="padding: 8px;">Operadora</th>
                                                <th style="padding: 8px;">Vencimento</th>
                                                <th style="padding: 8px; text-align: center;">Qtd Contas</th>
                                                <th style="padding: 8px; text-align: center;">Qtd Tel</th>
                                                <th style="padding: 8px; text-align: right;">Valor Oper</th>
                                                <th style="padding: 8px; text-align: right;">Valor Empr</th>
                                                <th style="padding: 8px; text-align: right;">Receita</th>
                                                <th style="padding: 8px; text-align: center; min-width: 230px;">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-historico-importacao">
                                            <tr>
                                                <td colspan="9" class="text-center py-3 text-muted">
                                                    <i class="fas fa-info-circle me-1"></i>
                                                    Clique em um dos botões acima para carregar os registros.
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot id="tfoot-historico-importacao"></tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Aba Processar - Ocultar para Gestão Admin -->
                        @if((!isset($isGestaoAdmin) || !$isGestaoAdmin) && !isset($isGestaoEmpresa))
                        <div class="card tab-content" id="tab-processar">
                        <div class="card-body">
                            <!-- Filtros -->
                            <div class="row mb-3" style="font-size: 11px;">
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-telefone-processar" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-phone me-1"></i>Telefone
                                        </label>
                                        <input type="text" 
                                               class="form-control form-control-sm" 
                                               id="filtro-telefone-processar" 
                                               placeholder="Digite o número..."
                                               style="font-size: 10px;">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-colaborador-processar" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-user me-1"></i>Colaborador
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-colaborador-processar" style="font-size: 10px;">
                                            <option value="">Todos</option>
                                            @foreach($colaboradores ?? [] as $colaborador)
                                            <option value="{{ $colaborador->id }}">{{ $colaborador->nome_colaborador }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-conta-processar" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-file-invoice me-1"></i>Conta
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-conta-processar" style="font-size: 10px;">
                                            <option value="">Todas</option>
                                            @foreach($contasProcessar ?? [] as $conta)
                                            <option value="{{ $conta->id }}">{{ $conta->nome_conta }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-cc1-processar" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-building me-1"></i>Centro de Custo (CC1)
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-cc1-processar" style="font-size: 10px;">
                                            <option value="">Todos</option>
                                            @foreach($centrosCustoProcessar ?? [] as $cc)
                                            <option value="{{ $cc->id }}">{{ $cc->nome_cc }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-tipo-processamento" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-cogs me-1"></i>Tipo Processamento
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-tipo-processamento" style="font-size: 10px;">
                                            <option value="">Selecione</option>
                                            <option value="reais">Em Reais (R$)</option>
                                            <option value="percentual">Em Percentual (%)</option>
                                            <option value="revisar_conta">Revisar Conta</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label class="form-label" style="font-size: 10px;">&nbsp;</label>
                                        <div class="d-flex">
                                            <button type="button" class="btn btn-success btn-sm mr-1" id="btn-processar" style="font-size: 9px; flex: 1;">
                                                <i class="fas fa-play"></i> Processar
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" id="btn-remover-processamento" style="font-size: 9px; flex: 1;">
                                                <i class="fas fa-trash"></i> Remover
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mt-2 mb-3" style="gap: 12px;">
                                <h5 class="mb-0" style="font-size: 13px; font-weight: 700; white-space: nowrap;">
                                    <i class="fas fa-file-alt me-1"></i>Relatórios
                                </h5>
                                <hr class="flex-grow-1 m-0" style="border-top: 1px solid #7eb6ff; opacity: 0.7;">
                            </div>
                            
                        <!-- Botões de Ação em linha separada -->
                        <div class="row mb-2" style="font-size: 11px;">
                            <div class="col-md-3">
                                <div class="form-group mb-1">
                                    <label for="tipo-exportacao-processar" class="form-label" style="font-size: 10px;">
                                        <i class="fas fa-file-export me-1"></i>Tipo de Exportação
                                    </label>
                                    <select class="form-control form-control-sm" id="tipo-exportacao-processar" style="font-size: 10px;">
                                        <option value="">Selecione</option>
                                        <option value="relatorio_fechamento">Relatório de Fechamento</option>
                                        <option value="arquivo_integracao">Arquivo de Integração</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group mb-1">
                                    <label class="form-label" style="font-size: 10px;">&nbsp;</label>
                                    <button type="button" class="btn btn-success btn-sm btn-block" id="btn-gerar-exportacao" style="font-size: 10px;">
                                        <i class="fas fa-download"></i> Gerar
                                    </button>
                                </div>
                            </div>
                        </div>
                        <hr class="mt-1 mb-3" style="border-top: 1px solid #7eb6ff; opacity: 0.7;">

                        <div id="barra-voltar-consulta-processar" class="d-none mb-2 d-flex align-items-center" style="gap: 10px;">
                            <button type="button" class="btn btn-secondary btn-sm" id="btn-voltar-consulta-processar" style="font-size: 11px;">
                                <i class="fas fa-arrow-left me-1"></i> Voltar ao agrupamento por conta
                            </button>
                            <small id="titulo-consulta-telefone-processar" class="text-muted" style="font-size: 11px;"></small>
                        </div>

                        <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                            <table class="table table-sm table-hover mb-0" id="tabela-consulta-processar" style="font-size: 12px;">
                                <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                    <tr>
                                        <th style="padding: 8px;">Empresa</th>
                                        <th style="padding: 8px;">Operadora</th>
                                        <th style="padding: 8px;">Vencimento</th>
                                        <th style="padding: 8px; text-align: center;">Qtd Contas</th>
                                        <th style="padding: 8px; text-align: center;">Qtd Tel</th>
                                        <th style="padding: 8px; text-align: right;">Valor Oper</th>
                                        <th style="padding: 8px; text-align: right;">Valor Empr</th>
                                        <th style="padding: 8px; text-align: right;">Receita</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-processar">
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-3">
                                            <i class="fas fa-spinner fa-spin me-1"></i>
                                            Carregando consulta...
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot id="tfoot-processar"></tfoot>
                            </table>
                        </div>
                        </div>
                    </div>
                    @endif

                    @if(isset($isGestaoEmpresa) && $isGestaoEmpresa)
                    <div class="card tab-content" id="tab-historico-empresa">
                        <div class="card-body">
                            <div class="row mb-3 align-items-end">
                                <div class="col-md-3">
                                    <label for="filtro-conta-historico-empresa" style="font-size: 11px;">
                                        <i class="fas fa-file-invoice me-1"></i>Conta
                                    </label>
                                    <select class="form-control form-control-sm" id="filtro-conta-historico-empresa" style="font-size: 11px;">
                                        <option value="">Todas</option>
                                        @foreach($contas ?? [] as $conta)
                                            <option value="{{ $conta->id }}">{{ $conta->nome_conta }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="button" class="btn btn-primary btn-sm w-100" id="btn-filtrar-historico-empresa">
                                        <i class="fas fa-filter me-1"></i>Filtrar
                                    </button>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="button" class="btn btn-secondary btn-sm w-100" id="btn-limpar-historico-empresa">
                                        <i class="fas fa-eraser me-1"></i>Limpar
                                    </button>
                                </div>
                            </div>

                            <div class="row mb-3" style="font-size: 11px;">
                                <div class="col-md-3">
                                    <div class="form-group mb-1">
                                        <label for="filtro-vencimento-inicio-relatorio" class="form-label" style="font-size: 11px;">Vencimento Inicial</label>
                                        <input type="date" class="form-control form-control-sm" id="filtro-vencimento-inicio-relatorio" style="font-size: 11px;">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-1">
                                        <label for="filtro-vencimento-fim-relatorio" class="form-label" style="font-size: 11px;">Vencimento Final</label>
                                        <input type="date" class="form-control form-control-sm" id="filtro-vencimento-fim-relatorio" style="font-size: 11px;">
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-striped table-hover" id="tabela-historico-empresa" style="font-size: 11px;">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Empresa</th>
                                            <th>Conta</th>
                                            <th>Operadora</th>
                                            <th>Vencimento</th>
                                            <th>Qtde Telefones</th>
                                            <th>Valor Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">
                                                <i class="fas fa-spinner fa-spin me-1"></i> Carregando histórico...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    @endif

                        @if(!isset($isGestaoEmpresa))
                        <!-- Aba Acessos -->
                        <div class="card tab-content" id="tab-acessos">
                            <div class="card-body">
                                <!-- Filtros -->
                                <div class="row mb-3" style="font-size: 11px;">
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label for="filtro-empresa-acessos" class="form-label" style="font-size: 11px;">
                                                <i class="fas fa-building me-1"></i>Empresa
                                            </label>
                                            <select class="form-control form-control-sm" id="filtro-empresa-acessos" style="font-size: 11px;">
                                                <option value="">Todas</option>
                                                @foreach($empresas ?? [] as $empresa)
                                                    <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label for="filtro-colaborador-acessos" class="form-label" style="font-size: 11px;">
                                                <i class="fas fa-user me-1"></i>Colaborador
                                            </label>
                                            <input type="text" 
                                                   class="form-control form-control-sm" 
                                                   id="filtro-colaborador-acessos" 
                                                   placeholder="Digite o nome..."
                                                   style="font-size: 11px;">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-1">
                                            <label for="filtro-status-acessos" class="form-label" style="font-size: 11px;">
                                                <i class="fas fa-toggle-on me-1"></i>Status Login
                                            </label>
                                            <select class="form-control form-control-sm" id="filtro-status-acessos" style="font-size: 11px;">
                                                <option value="">Todos</option>
                                                <option value="ativo">Ativo</option>
                                                <option value="inativo">Inativo</option>
                                                <option value="sem_cpf">Sem CPF</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label class="form-label" style="font-size: 11px;">&nbsp;</label>
                                            <button type="button" class="btn btn-secondary btn-sm btn-block" id="btn-limpar-filtros-acessos" style="font-size: 11px;">
                                                <i class="fas fa-eraser"></i> Limpar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Botões de Ação em Lote -->
                                <div class="row mb-3" style="font-size: 11px;">
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-warning btn-sm btn-block" id="btn-ativar-lote-acessos" style="font-size: 11px;">
                                            <i class="fas fa-check-circle"></i> Ativar Lote
                                        </button>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-danger btn-sm btn-block" id="btn-desativar-lote-acessos" style="font-size: 11px;">
                                            <i class="fas fa-ban"></i> Desativar Lote
                                        </button>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-info btn-sm btn-block" id="btn-editar-perfil-acessos" style="font-size: 11px;">
                                            <i class="fas fa-user-shield"></i> Editar Perfil
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Lista de Colaboradores com Login -->
                                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                            <tr>
                                                <th style="font-size: 11px; padding: 6px;">Empresa</th>
                                                <th style="font-size: 11px; padding: 6px;">Colaborador</th>
                                                <th style="font-size: 11px; padding: 6px;">CPF</th>
                                                <th style="font-size: 11px; padding: 6px;">Perfil</th>
                                                <th style="font-size: 11px; padding: 6px;">Status Login</th>
                                                <th style="font-size: 11px; padding: 6px; width: 150px;">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-acessos">
                                            <tr>
                                                <td colspan="6" class="text-center text-muted" style="font-size: 11px;">
                                                    <i class="fas fa-spinner fa-spin me-1"></i>Carregando...
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        @endif

                        @if(!isset($isGestaoAdmin) || !$isGestaoAdmin)
                        <!-- Aba Relatórios -->
                        <div class="card tab-content" id="tab-relatorios">
                            <div class="card-body">
                                <div class="row mb-3" style="font-size: 11px;">
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label for="filtro-conta-relatorio" class="form-label" style="font-size: 11px;">Conta</label>
                                            <select class="form-control form-control-sm" id="filtro-conta-relatorio" style="font-size: 11px;">
                                                <option value="">Todas</option>
                                                @foreach($contasProcessar as $conta)
                                                    <option value="{{ $conta->id }}">{{ $conta->nome_conta }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label for="filtro-cc1-relatorio" class="form-label" style="font-size: 11px;">Centro de Custo (CC1)</label>
                                            <select class="form-control form-control-sm" id="filtro-cc1-relatorio" style="font-size: 11px;">
                                                <option value="">Todos</option>
                                                @foreach($centrosCustoProcessar as $cc1)
                                                    <option value="{{ $cc1->id }}">{{ $cc1->nome_cc }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label for="filtro-colaborador-relatorio" class="form-label" style="font-size: 11px;">Colaborador / Portador</label>
                                            <select class="form-control form-control-sm" id="filtro-colaborador-relatorio" style="font-size: 11px;">
                                                <option value="">Todos</option>
                                                @foreach($colaboradores as $colaborador)
                                                    <option value="{{ $colaborador->id }}">{{ $colaborador->nome_colaborador }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label for="filtro-telefone-relatorio" class="form-label" style="font-size: 11px;">Telefone</label>
                                            <input type="text" class="form-control form-control-sm" id="filtro-telefone-relatorio" placeholder="Digite o número..." style="font-size: 11px;">
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3" style="font-size: 11px;">
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label for="filtro-vencimento-inicio-relatorio" class="form-label" style="font-size: 11px;">Data Vencimento Inicial</label>
                                            <input type="date" class="form-control form-control-sm" id="filtro-vencimento-inicio-relatorio" style="font-size: 11px;">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label for="filtro-vencimento-fim-relatorio" class="form-label" style="font-size: 11px;">Data Vencimento Final</label>
                                            <input type="date" class="form-control form-control-sm" id="filtro-vencimento-fim-relatorio" style="font-size: 11px;">
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3" style="font-size: 11px;">
                                    <div class="col-md-4">
                                        <div class="form-group mb-1">
                                            <label class="form-label" style="font-size: 11px;">Exportação Disponível</label>
                                            <input type="text" class="form-control form-control-sm" value="Resumo Fechamento" style="font-size: 11px;" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-1">
                                            <label class="form-label" style="font-size: 11px;">&nbsp;</label>
                                            <button type="button" class="btn btn-success btn-sm btn-block" id="btn-gerar-exportacao-relatorio" style="font-size: 11px;">
                                                <i class="fas fa-download"></i> Gerar
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="alert alert-info mb-0" style="font-size: 11px;">
                                            <strong>Dica:</strong> Ajuste os filtros desejados e clique em <em>Gerar</em>.
                                            Esta aba disponibiliza exclusivamente o relatório <strong>Resumo Fechamento</strong>.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                    <!-- Aba Analisar -->
                    @if(!isset($isGestaoEmpresa))
                    <div class="card tab-content" id="tab-analisar">
                        <div class="card-body">
                            <div class="row mb-0" id="secao-graficos-analisar">
                                <div class="col-md-12">
                                    <div class="d-flex flex-wrap analisar-opcoes-grafico mb-2 d-none">
                                        <button type="button" class="btn btn-outline-info btn-sm opcao-grafico-analisar ativo" data-grafico="evolucao">
                                            <i class="fas fa-chart-line"></i> Evolução
                                        </button>
                                        <button type="button" class="btn btn-outline-info btn-sm opcao-grafico-analisar" data-grafico="visao-geral">
                                            <i class="fas fa-th-large"></i> Visão Geral
                                        </button>
                                        <button type="button" class="btn btn-outline-info btn-sm opcao-grafico-analisar" data-grafico="valores-reais">
                                            <i class="fas fa-money-bill-wave"></i> Valores R$
                                        </button>
                                        <button type="button" class="btn btn-outline-info btn-sm opcao-grafico-analisar" data-grafico="franquias-gb">
                                            <i class="fas fa-database"></i> Franquias GB
                                        </button>
                                        <button type="button" class="btn btn-outline-info btn-sm opcao-grafico-analisar" data-grafico="consumo-dados">
                                            <i class="fas fa-wifi"></i> Consumo Dados
                                        </button>
                                        <button type="button" class="btn btn-outline-info btn-sm opcao-grafico-analisar" data-grafico="por-conta">
                                            <i class="fas fa-file-invoice"></i> Por Conta
                                        </button>
                                        <button type="button" class="btn btn-outline-info btn-sm opcao-grafico-analisar" data-grafico="por-telefone">
                                            <i class="fas fa-mobile-alt"></i> Por Telefone
                                        </button>
                                    </div>

                                    <div id="painel-evolucao-analisar" class="mb-3">
                                        <div class="row mb-3" style="font-size: 11px;">
                                            <div class="col-md-2">
                                                <label for="filtro-empresa-evolucao-analisar" class="form-label" style="font-size: 10px;">Empresa</label>
                                                <select class="form-control form-control-sm" id="filtro-empresa-evolucao-analisar" style="font-size: 10px;">
                                                    <option value="">Todas</option>
                                                    @foreach($empresas ?? [] as $empresa)
                                                        <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label for="filtro-conta-evolucao-analisar" class="form-label" style="font-size: 10px;">Conta</label>
                                                <select class="form-control form-control-sm" id="filtro-conta-evolucao-analisar" style="font-size: 10px;">
                                                    <option value="">Todas</option>
                                                    @foreach($contas ?? [] as $conta)
                                                        <option value="{{ $conta->id }}" data-empresa="{{ $conta->id_empresa }}">{{ $conta->nome_conta }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label for="filtro-telefone-evolucao-analisar" class="form-label" style="font-size: 10px;">Telefone</label>
                                                <input type="text" class="form-control form-control-sm" id="filtro-telefone-evolucao-analisar" placeholder="Número..." style="font-size: 10px;">
                                            </div>
                                            <div class="col-md-2">
                                                <label for="filtro-vencimento-inicio-evolucao-analisar" class="form-label" style="font-size: 10px;">Venc. Inicial</label>
                                                <input type="date" class="form-control form-control-sm" id="filtro-vencimento-inicio-evolucao-analisar" style="font-size: 10px;">
                                            </div>
                                            <div class="col-md-2">
                                                <label for="filtro-vencimento-fim-evolucao-analisar" class="form-label" style="font-size: 10px;">Venc. Final</label>
                                                <input type="date" class="form-control form-control-sm" id="filtro-vencimento-fim-evolucao-analisar" style="font-size: 10px;">
                                            </div>
                                            <div class="col-md-1">
                                                <label for="filtro-metric-evolucao-analisar" class="form-label" style="font-size: 10px;">Resultado</label>
                                                <select class="form-control form-control-sm" id="filtro-metric-evolucao-analisar" style="font-size: 10px;">
                                                    <option value="valor_empresa">Valor Empresa</option>
                                                    <option value="valor">Valor</option>
                                                    <option value="receita">Receita</option>
                                                    <option value="uso_dados">Uso de Dados</option>
                                                    <option value="uso_voz">Uso de Voz</option>
                                                    <option value="voz_x_dados">Voz x Dados</option>
                                                    <option value="excedente">Excedente</option>
                                                </select>
                                            </div>
                                            <div class="col-md-1 d-flex align-items-end">
                                                <button type="button" class="btn btn-primary btn-sm btn-block" id="btn-buscar-evolucao-analisar" style="font-size: 10px;">
                                                    <i class="fas fa-search me-1"></i>Buscar
                                                </button>
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-md-12 d-flex justify-content-end">
                                                <button type="button" class="btn btn-danger btn-sm" id="btn-gerar-pdf-evolucao-analisar" style="font-size: 10px;">
                                                    <i class="fas fa-file-pdf me-1"></i>Gerar PDF
                                                </button>
                                            </div>
                                        </div>
                                        <div id="barra-resultado-evolucao-analisar" class="barra-resultado-evolucao-analisar d-flex align-items-center justify-content-between mb-3 px-3 py-2">
                                            <div>
                                                <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.4px; opacity: 0.8;">Resultado da pesquisa</div>
                                                <div id="titulo-resultado-evolucao-analisar" style="font-size: 13px; font-weight: 700;">Valor Empresa</div>
                                            </div>
                                            <div class="text-right">
                                                <div style="font-size: 10px; opacity: 0.8;">Total</div>
                                                <div id="total-resultado-evolucao-analisar" style="font-size: 18px; font-weight: 800; color: #17a2b8;">R$ 0,00</div>
                                            </div>
                                        </div>
                                        <div class="mb-2 text-center">
                                            <h5 id="titulo-tipo-grafico-evolucao-analisar" class="mb-1" style="font-size: 14px; font-weight: 700;">
                                                Gráfico de Barras Verticais com Linha de Evolução
                                            </h5>
                                            <small id="resumo-evolucao-analisar" style="font-size: 11px;"></small>
                                        </div>
                                        <div class="evolucao-chart-wrap-analisar">
                                            <canvas id="canvas-evolucao-analisar"></canvas>
                                        </div>
                                        <div class="table-responsive mt-3 wrap-tabela-resultado-grafico" id="wrap-tabela-resultado-evolucao-analisar">
                                            <table class="table table-sm table-bordered mb-0 tabela-resultado-grafico" id="tabela-resultado-evolucao-analisar" style="font-size: 11px;">
                                                <thead>
                                                    <tr>
                                                        <th>Período</th>
                                                        <th class="text-right">Valor</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td colspan="2" class="text-center text-muted py-3">Execute uma busca para ver o resultado.</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div id="mensagem-graficos-analisar" style="display: none;">
                                        <i class="fas fa-chart-bar me-1"></i>Carregando gráficos de consumo na conta...
                                    </div>

                                    <div id="painel-grafico-visao-geral" class="row" style="display: none;">
                                        <div class="col-lg-6">
                                            <div class="analisar-grafico-card">
                                                <h6><i class="fas fa-money-bill-wave me-1"></i>Valores em R$</h6>
                                                <canvas id="grafico-analisar-reais" height="110"></canvas>
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="analisar-grafico-card">
                                                <h6><i class="fas fa-database me-1"></i>Franquias em GB</h6>
                                                <canvas id="grafico-analisar-gb" height="110"></canvas>
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="analisar-grafico-card">
                                                <h6><i class="fas fa-file-invoice me-1"></i>Valor por Conta</h6>
                                                <canvas id="grafico-analisar-conta" height="110"></canvas>
                                            </div>
                                        </div>
                                        <div class="col-lg-6">
                                            <div class="analisar-grafico-card analisar-grafico-card-telefones">
                                                <h6><i class="fas fa-mobile-alt me-1"></i>Top Telefones (Valor)</h6>
                                                <canvas id="grafico-analisar-telefone" height="140"></canvas>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="painel-grafico-unico" style="display: none;">
                                        <div class="analisar-grafico-card">
                                            <h6 id="titulo-grafico-analisar-principal">Gráfico</h6>
                                            <canvas id="grafico-analisar-principal" height="90"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="modal-pdf-evolucao-analisar" tabindex="-1" role="dialog" aria-labelledby="modal-pdf-evolucao-analisar-titulo" aria-hidden="true">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="modal-pdf-evolucao-analisar-titulo">
                                        <i class="fas fa-file-pdf me-1 text-danger"></i>Gerar PDF do gráfico
                                    </h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="form-group mb-3">
                                        <label for="nome-arquivo-pdf-evolucao-analisar" style="font-size: 12px;">Nome do arquivo</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control" id="nome-arquivo-pdf-evolucao-analisar" maxlength="120" placeholder="analise-grafica">
                                            <div class="input-group-append">
                                                <span class="input-group-text">.pdf</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="alert alert-info mb-0" style="font-size: 12px;">
                                        <i class="fas fa-folder-open me-1"></i>
                                        Ao confirmar, o navegador abrirá a janela para você <strong>escolher a pasta</strong> e confirmar o endereço onde o arquivo será salvo.
                                    </div>
                                    <small id="destino-pdf-evolucao-analisar" class="d-block mt-2 text-muted" style="font-size: 11px;"></small>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                                    <button type="button" class="btn btn-danger btn-sm" id="btn-confirmar-pdf-evolucao-analisar">
                                        <i class="fas fa-check me-1"></i>Confirmar e salvar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
</div>

@include('tratar-telecom.partials.modais-cadastro-empresa-operadora-conta')

@include('tratar-telecom.partials.modais-cadastro-colaborador-plano-cc')


<!-- Modal Edição de Acesso do Colaborador -->
<div class="modal fade" id="modalEditarAcessoColaborador" tabindex="-1" style="z-index: 1060 !important;">
    <div class="modal-dialog modal-md" style="z-index: 1061 !important; position: relative;">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-editar-acesso">
                    <i class="fas fa-edit me-1"></i>Editar Acesso do Colaborador
                </h5>
                <button type="button" class="close" onclick="fecharModalEditarAcesso()">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-editar-acesso-colaborador">
                    <input type="hidden" name="colaborador_id_acesso" id="colaborador_id_acesso_editar">
                    
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <label style="font-size: 11px;">Nome do Colaborador <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="nome_colaborador_acesso_editar" readonly style="font-size: 11px; background-color: #e9ecef;">
                        </div>
                    </div>
                    
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">CPF <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="cpf" id="cpf_acesso_editar" required style="font-size: 11px;" placeholder="000.000.000-00">
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Perfil</label>
                            <select class="form-control form-control-sm" name="perfil" id="perfil_acesso_editar" style="font-size: 11px;">
                                <option value="">Selecione...</option>
                                <option value="master">Master</option>
                                <option value="parceiro">Parceiro</option>
                                <option value="empresa">Empresa</option>
                                <option value="admin">Admin</option>
                                <option value="user">User</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="login_ativo_editar" name="login_ativo" style="font-size: 11px;">
                                <label class="form-check-label" for="login_ativo_editar" style="font-size: 11px;">
                                    <strong>Login</strong> (marcado = ativo/1, desmarcado = inativo/0)
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <label style="font-size: 11px;">Senha</label>
                            <input type="password" class="form-control form-control-sm" name="senha" id="senha_acesso_editar" style="font-size: 11px;" placeholder="Deixe em branco para manter a senha atual">
                            <small class="form-text text-muted" style="font-size: 10px;">
                                <i class="fas fa-info-circle"></i> Deixe em branco para manter a senha atual. Para alterar, digite a nova senha.
                            </small>
                        </div>
                    </div>
                    
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="gerar_senha_cpf_editar" style="font-size: 11px;">
                                <label class="form-check-label" for="gerar_senha_cpf_editar" style="font-size: 11px;">
                                    Gerar senha automaticamente (6 primeiros dígitos do CPF)
                                </label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" onclick="fecharModalEditarAcesso()" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarEdicaoAcesso()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>


<!-- Modal Cadastro Plano ANTIGO - REMOVIDO (substituído pelo novo modal com lista) -->

@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js"></script>
<script>
    if (window.Chart && window.ChartDataLabels) {
        Chart.register(ChartDataLabels);
        Chart.defaults.set('plugins.datalabels', { display: false });
    }
    // Definir rotas baseadas no tipo de formulário (Gestão de Contas, Gestão ADM ou Gestão Admin)
    var isGestaoADM = @json(isset($isGestaoADM) && $isGestaoADM ? true : false);
    var isGestaoAdmin = @json(isset($isGestaoAdmin) && $isGestaoAdmin ? true : false);
    var isGestaoEmpresa = @json(isset($isGestaoEmpresa) && $isGestaoEmpresa ? true : false);
    
    // Rotas dinâmicas baseadas no tipo de formulário
    // Gestão Admin usa as mesmas rotas do Gestão Master (tratar-telecom)
    var routeListarTratamento = isGestaoADM 
        ? '{{ route("gestao-adm.listar-tratamento") }}' 
        : '{{ route("telecom.gestao-registros.listar-tratamento") }}';
    
    var routeFiltrarEventos = (isGestaoADM)
        ? '{{ route("gestao-adm.filtrar-eventos") }}' 
        : '{{ route("tratar-telecom.filtrar-eventos") }}';

    var descricoesTipoEvento = @json(
        collect($tipoEventos ?? [])->map(function ($evento) {
            return [
                'descricao' => trim((string) ($evento->descricao_evento ?? '')),
                'id_operadora' => $evento->id_operadora,
            ];
        })->filter(function ($item) {
            return $item['descricao'] !== '';
        })->unique(function ($item) {
            return $item['id_operadora'] . '|' . $item['descricao'];
        })->sortBy('descricao')->values()
    );
    
    var routeFiltrarDadosDetalhado = isGestaoADM 
        ? '{{ route("gestao-adm.filtrar-dados-processar-detalhado") }}' 
        : (isGestaoEmpresa ? '{{ route("gestao-adm.filtrar-dados-processar-detalhado") }}' : '{{ route("tratar-telecom.filtrar-dados-processar-detalhado") }}');
    
    var routeExportarExcelAnalisar = isGestaoADM 
        ? '{{ route("gestao-adm.exportar-excel-analisar") }}' 
        : '{{ route("tratar-telecom.exportar-excel-analisar") }}';
    
    console.log('Modo Gestão ADM:', isGestaoADM);
    console.log('Modo Gestão Admin:', isGestaoAdmin);
    console.log('Modo Gestão Empresa:', isGestaoEmpresa);
    console.log('Rotas configuradas:', {
        listarTratamento: routeListarTratamento,
        filtrarEventos: routeFiltrarEventos,
        filtrarDadosDetalhado: routeFiltrarDadosDetalhado,
        exportarExcelAnalisar: routeExportarExcelAnalisar
    });
</script>
<style>
/* Estilos para os botões das abas */
.tab-button {
    transition: all 0.3s ease;
    border-radius: 5px;
    font-weight: 500;
    background-color: #ff8c00 !important; /* Cor laranja */
    color: #000000 !important; /* Fonte preta */
    border-color: #ff8c00 !important;
}

.tab-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    background-color: #ff7f00 !important; /* Laranja mais escuro no hover */
    color: #000000 !important; /* Fonte preta mantida */
}

.tab-button.active {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    font-weight: 600;
    background-color: #ff6b00 !important; /* Laranja mais escuro quando ativo */
    color: #000000 !important; /* Fonte preta mantida */
}

/* Garantir que as abas funcionem corretamente */
.tab-content {
    display: none !important;
}

.tab-content.active {
    display: block !important;
}

/* Melhorar a transição das abas */
.tab-content {
    transition: all 0.3s ease;
}

/* Animação suave para o conteúdo das abas */
.tab-content {
    animation: fadeIn 0.3s ease-in;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Feedback visual para botões clicados */
.btn-pulse {
    animation: pulse 0.2s ease-in-out;
}

@keyframes pulse {
    0% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.05);
    }
    100% {
        transform: scale(1);
    }
}

/* Melhorar a aparência dos cards */
.card {
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-radius: 10px;
}

.card-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 10px 10px 0 0 !important;
    border: none;
}

.card-header h3 {
    margin: 0;
    font-size: 1.1rem;
}

/* Estilo para os info-boxes */
.info-box {
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: transform 0.2s ease;
}

.info-box:hover {
    transform: translateY(-2px);
}
</style>

<script>
$(document).ready(function() {
    $(document).off('click.exportProcessar', '#btn-gerar-exportacao').on('click.exportProcessar', '#btn-gerar-exportacao', function(e) {
        e.preventDefault();
        gerarExportacao();
    });

    // Controle das abas
    $('.tab-button').click(function(e) {
        e.preventDefault(); // Previne qualquer comportamento padrão
        e.stopPropagation(); // Evita propagação do evento
        
        var tabId = $(this).data('tab');
        $('#nome-formulario-tratar-telecom').text($(this).attr('data-titulo') || $.trim($(this).text()));
        console.log('Botão clicado:', tabId); // Debug
        
        // Remove a classe active de todos os botões
        $('.tab-button').removeClass('active');
        
        // Adiciona a classe active ao botão clicado
        $(this).addClass('active');
        
        // Remove a classe active de todas as abas
        $('.tab-content').removeClass('active');
        
        // Adiciona a classe active à aba selecionada
        var targetTab = '#tab-' + tabId;
        console.log('Mostrando aba:', targetTab); // Debug
        $(targetTab).addClass('active');
        
        // Scroll para o topo da página para melhor visualização
        $('html, body').animate({scrollTop: 0}, 300);
        
        // Carregar dados específicos da aba se necessário
        if (tabId === 'importar') {
            setTimeout(function() {
                carregarFormularioImportar();
                carregarListaImportacoesRealizadas(); // Atualizar lista sempre
                inicializarEventosImportar(); // Inicializar eventos da aba Importar
            }, 100);
        } else if (tabId === 'eventos') {
            setTimeout(function() {
                carregarListaEventos();
                inicializarEventosFiltros();
            }, 100);
        } else if (tabId === 'cadastro') {
            setTimeout(function() {
                carregarListaTelefones();
            }, 100);
        } else if (tabId === 'historico') {
            setTimeout(function() {
                carregarSubformularioHistorico();
            }, 100);
        } else if (tabId === 'historico-empresa') {
            setTimeout(function() {
                carregarHistoricoEmpresa();
            }, 100);
        } else if (tabId === 'processar') {
            setTimeout(function() {
                carregarListaProcessar();
            }, 100);
        } else if (tabId === 'analisar') {
            setTimeout(function() {
                carregarListaAnalisar();
            }, 100);
        } else if (tabId === 'acessos') {
            setTimeout(function() {
                carregarSubformularioAcessos();
            }, 100);
        } else if (tabId === 'relatorios') {
            setTimeout(function() {
                carregarSubformularioRelatorios();
            }, 100);
        }
        
        // Feedback visual
        $(this).addClass('btn-pulse');
        setTimeout(() => {
            $(this).removeClass('btn-pulse');
        }, 200);
    });
    
    // Define a aba padrão como ativa
    if (isGestaoAdmin) {
        // Para Gestão Admin, iniciar com aba "Eventos" (Importar, Processar e Histórico estão ocultos)
        $('.tab-button[data-tab="eventos"]').addClass('active');
        $('#tab-eventos').addClass('active').show();
        setTimeout(function() {
            carregarEventos(); // Carregar eventos automaticamente
        }, 100);
    } else if (isGestaoEmpresa) {
        // Para Gestão Empresa, iniciar com aba "Relatórios"
        $('.tab-button[data-tab="relatorios"]').addClass('active');
        $('#tab-relatorios').addClass('active').show();
        setTimeout(function() {
            carregarSubformularioRelatorios();
        }, 100);
    } else {
        // Para Gestão Master, iniciar com aba "Importar"
        $('.tab-button[data-tab="importar"]').addClass('active');
        setTimeout(function() {
            carregarFormularioImportar();
            carregarListaImportacoesRealizadas(); // Carregar lista na carga inicial
            // Inicializar eventos de exclusão na carga inicial
            inicializarEventosExclusaoImportacao();
            inicializarConsultaImportacaoCadastro();
        }, 500);
    }
    
        // Função para carregar formulário de importar
        function carregarFormularioImportar() {
            console.log('Formulário de importação já carregado');
            // O formulário já está presente no HTML, não precisa carregar dinamicamente
            
            // Inicializar eventos do formulário de importação
            inicializarEventosFormularioImportar();
        }
        
        // Função para inicializar eventos do formulário de importação
        function inicializarEventosFormularioImportar() {
            function filtrarContasImportacao() {
                if (typeof window.filtrarContasImportacaoTelecom === 'function') {
                    window.filtrarContasImportacaoTelecom();
                    return;
                }
            }

            function aplicarRegrasTipoImportacao() {
                var tipo = $('#tipo_importacao').val();
                var $descricao = $('#descricao-tipo');
                var $dataVencimento = $('#data_vencimento');
                var $operadora = $('#id_operadora');
                var $conta = $('#id_conta');
                var $dataVencimentoGroup = $dataVencimento.closest('.col-md-2');
                var $operadoraGroup = $operadora.closest('.col-md-2');
                var $contaGroup = $conta.closest('.col-md-2');
                var camposClaroVivo = (tipo === 'claro_txt' || tipo === 'vivo_tabulador' || tipo === 'vivo_txt');

                if (tipo === 'dados_cadastrais') {
                    $dataVencimentoGroup.hide();
                    $operadoraGroup.hide();
                    $contaGroup.hide();
                    $dataVencimento.prop('required', false).val('');
                    $operadora.prop('required', false).val('');
                    $conta.prop('required', false).val('');
                    $descricao.removeClass('alert-info alert-warning').addClass('alert-success');
                    $descricao.html(`
                        <small>
                            <i class="fas fa-file-excel mr-1"></i>
                            <strong>Dados Cadastrais:</strong> informe a empresa e o arquivo. Vencimento, operadora e conta não são obrigatórios neste tipo.
                        </small>
                    `);
                    return;
                }

                $dataVencimentoGroup.show();
                $operadoraGroup.show();
                $contaGroup.show();
                $dataVencimento.prop('required', camposClaroVivo);
                $operadora.prop('required', camposClaroVivo);
                $conta.prop('required', camposClaroVivo);
                $('#id_empresa').prop('required', true);
                $('#arquivo').prop('required', true);

                if (tipo === 'claro_txt') {
                    $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                    $descricao.html(`
                        <small>
                            <i class="fas fa-file-alt mr-1"></i>
                            <strong>Importar Claro TXT:</strong> preencha todos os campos. A conta lista apenas registros da empresa e operadora selecionadas.
                        </small>
                    `);
                } else if (tipo === 'vivo_tabulador') {
                    $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                    $descricao.html(`
                        <small>
                            <i class="fas fa-table mr-1"></i>
                            <strong>Importar Vivo Tabulador:</strong> preencha todos os campos. A conta lista apenas registros da empresa e operadora selecionadas.
                        </small>
                    `);
                } else if (tipo === 'vivo_txt') {
                    $('#arquivo').attr('accept', '.txt');
                    $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                    $descricao.html(`
                        <small>
                            <i class="fas fa-file-alt mr-1"></i>
                            <strong>Importar Vivo Arq TXT:</strong> selecione o TXT da conta eletrônica (VIVO_1_conta_MMAA.TXT). Os lançamentos vão para a tabela telecom_recebe_vivo_txt.
                        </small>
                    `);
                } else {
                    $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                    $descricao.html(`
                        <small>
                            <i class="fas fa-info-circle mr-1"></i>
                            <strong>Selecione o tipo de importação</strong> para ver as instruções específicas.
                        </small>
                    `);
                }

                filtrarContasImportacao();
            }

            window.validarCamposImportacao = function() {
                var tipo = $('#tipo_importacao').val();
                if (!tipo) {
                    alert('Selecione o tipo de importação.');
                    $('#tipo_importacao').focus();
                    return false;
                }

                if (!$('#arquivo').val()) {
                    alert('Selecione o arquivo para importação.');
                    $('#arquivo').focus();
                    return false;
                }

                if (!$('#id_empresa').val()) {
                    alert('Selecione a empresa.');
                    $('#id_empresa').focus();
                    return false;
                }

                if (tipo === 'claro_txt' || tipo === 'vivo_tabulador' || tipo === 'vivo_txt') {
                    var pendentes = [];
                    if (!$('#data_vencimento').val()) pendentes.push('Vencimento');
                    if (!$('#id_operadora').val()) pendentes.push('Operadora');
                    if (!$('#id_conta').val()) pendentes.push('Conta');
                    if (pendentes.length) {
                        alert('Para este tipo de importação, preencha todos os campos:\n- ' + pendentes.join('\n- '));
                        return false;
                    }
                }

                return true;
            };

            $('#tipo_importacao').off('change').on('change', aplicarRegrasTipoImportacao);
            $('#id_empresa, #id_operadora').off('change.filtroContaImportacao').on('change.filtroContaImportacao', filtrarContasImportacao);
            aplicarRegrasTipoImportacao();

            $('#arquivo').off('change').on('change', function() {
                var fileName = $(this).val().split('\\').pop();
                $(this).next('.custom-file-label').html(fileName || 'Selecione...');
            });

            function formatarDuracaoImportacao(segundos) {
                segundos = Math.max(0, Math.floor(segundos));
                var horas = Math.floor(segundos / 3600);
                var minutos = Math.floor((segundos % 3600) / 60);
                var segs = segundos % 60;
                if (horas > 0) {
                    return horas + 'h ' + String(minutos).padStart(2, '0') + 'min ' + String(segs).padStart(2, '0') + 's';
                }
                if (minutos > 0) {
                    return minutos + 'min ' + String(segs).padStart(2, '0') + 's';
                }
                return segs + 's';
            }

            function formatarTamanhoArquivoImportacao(bytes) {
                if (!bytes) {
                    return '0 KB';
                }
                if (bytes < 1024) {
                    return bytes + ' B';
                }
                if (bytes < 1024 * 1024) {
                    return (bytes / 1024).toFixed(1) + ' KB';
                }
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            }

            function estimarSegundosImportacao(arquivo, tipo) {
                var mb = arquivo && arquivo.size ? arquivo.size / (1024 * 1024) : 1;
                var segundosPorMb = 8;
                if (tipo === 'vivo_tabulador') {
                    segundosPorMb = 14;
                } else if (tipo === 'dados_cadastrais') {
                    segundosPorMb = 6;
                }
                return Math.max(12, Math.round((mb * segundosPorMb) + 6));
            }

            function atualizarModalProgressoImportacao(pct, decorrido, estimado, status) {
                pct = Math.max(0, Math.min(100, pct));
                var restantePct = Math.max(0, Math.round(100 - pct));
                var restanteSeg = Math.max(0, estimado - decorrido);
                $('#prog-imp-barra').css('width', pct.toFixed(1) + '%').text(Math.round(pct) + '%');
                $('#prog-imp-decorrido').text(formatarDuracaoImportacao(decorrido));
                $('#prog-imp-restante-pct').text(restantePct + '%');
                $('#prog-imp-restante-tempo').text(formatarDuracaoImportacao(restanteSeg));
                $('#prog-imp-status').text(status);
            }

            function iniciarMonitorImportacao(arquivo, tipo) {
                var estimado = estimarSegundosImportacao(arquivo, tipo);
                window._uploadPctImportacao = 0;
                window._inicioImportacao = Date.now();
                window._estimadoImportacao = estimado;
                $('#prog-imp-nome').text(arquivo ? arquivo.name : '-');
                $('#prog-imp-tamanho').text(formatarTamanhoArquivoImportacao(arquivo ? arquivo.size : 0));
                $('#prog-imp-estimado').text(formatarDuracaoImportacao(estimado));
                atualizarModalProgressoImportacao(0, 0, estimado, 'Enviando arquivo...');
                $('#modalProgressoImportacao').modal('show');

                if (window._timerImportacao) {
                    clearInterval(window._timerImportacao);
                }
                window._timerImportacao = setInterval(function() {
                    var decorrido = (Date.now() - window._inicioImportacao) / 1000;
                    var uploadParte = Math.min(18, (window._uploadPctImportacao || 0) * 0.18);
                    var processParte = Math.min(77, (decorrido / Math.max(1, window._estimadoImportacao)) * 77);
                    var pct = Math.min(95, uploadParte + processParte);
                    var status = 'Processando arquivo...';
                    if (pct < 18) {
                        status = 'Enviando arquivo...';
                    } else if (pct < 50) {
                        status = 'Lendo e gravando registros...';
                    } else if (pct < 80) {
                        status = 'Validando informações importadas...';
                    } else {
                        status = 'Finalizando importação...';
                    }
                    atualizarModalProgressoImportacao(pct, decorrido, window._estimadoImportacao, status);
                }, 250);
            }

            function encerrarMonitorImportacao(sucesso, mensagem) {
                if (window._timerImportacao) {
                    clearInterval(window._timerImportacao);
                    window._timerImportacao = null;
                }
                var decorrido = window._inicioImportacao ? (Date.now() - window._inicioImportacao) / 1000 : 0;
                var estimado = window._estimadoImportacao || decorrido;
                if (sucesso) {
                    atualizarModalProgressoImportacao(100, decorrido, estimado, 'Importação concluída.');
                    $('#prog-imp-barra').removeClass('bg-danger').addClass('bg-success');
                } else {
                    atualizarModalProgressoImportacao(Math.min(95, (decorrido / Math.max(1, estimado)) * 100), decorrido, estimado, mensagem || 'Falha na importação.');
                    $('#prog-imp-barra').removeClass('bg-success').addClass('bg-danger');
                }
            }
            
            // Controlar progresso do upload - APENAS para formulário de importação
            $('form:not(#form-logout)').off('submit').on('submit', function(e) {
                // Ignorar se for o formulário de logout
                if ($(this).attr('id') === 'form-logout' || $(this).attr('action') && $(this).attr('action').indexOf('/logout') !== -1) {
                    return true; // Permitir submit normal
                }
                
                var $btn = $('#btnImportar');
                var $progressContainer = $('#progressContainer');
                
                // Só processar se for formulário de importação
                if ($(this).attr('id') !== 'form-importar-telecom' && !$(this).find('#tipo_importacao').length) {
                    return true;
                }

                if (typeof window.validarCamposImportacao === 'function' && !window.validarCamposImportacao()) {
                    e.preventDefault();
                    return false;
                }

                e.preventDefault();

                var arquivoInput = document.getElementById('arquivo');
                var arquivo = arquivoInput && arquivoInput.files ? arquivoInput.files[0] : null;
                var tipo = $('#tipo_importacao').val();
                
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Importando...');
                $progressContainer.hide();
                $('#prog-imp-barra').removeClass('bg-danger bg-success').addClass('bg-info');
                iniciarMonitorImportacao(arquivo, tipo);
                
                var formData = new FormData(this);
                var formAction = $(this).attr('action') || '';
                
                $.ajax({
                    url: formAction,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    xhr: function() {
                        var xhr = $.ajaxSettings.xhr();
                        if (xhr.upload) {
                            xhr.upload.addEventListener('progress', function(evt) {
                                if (evt.lengthComputable && evt.total > 0) {
                                    window._uploadPctImportacao = Math.round((evt.loaded / evt.total) * 100);
                                }
                            }, false);
                        }
                        return xhr;
                    },
                    success: function(response) {
                        encerrarMonitorImportacao(true);
                        setTimeout(function() {
                            $('#modalProgressoImportacao').modal('hide');
                            var tipoImp = $('#tipo_importacao').val();
                            var mensagemOk = (response && response.message) ? response.message : '✓ Importação concluída com sucesso!';
                            alert(mensagemOk);
                            if (tipoImp === 'dados_cadastrais' || (response && response.tipo === 'dados_cadastrais')) {
                                mostrarConsultaDadosCadastrais();
                            } else if (tipoImp === 'vivo_txt' || (response && response.tipo === 'vivo_txt')) {
                                mostrarConsultaVivoTxt();
                            } else {
                                mostrarConsultaImportacaoTelefonia();
                                carregarListaImportacoesRealizadas();
                            }
                            $btn.prop('disabled', false).html('<i class="fas fa-upload"></i>');
                        }, 900);
                    },
                    error: function(xhr, status, error) {
                        var url = xhr.responseURL || formAction || '';
                        if (url.indexOf('/logout') !== -1 || status === 'abort') {
                            encerrarMonitorImportacao(false, 'Importação interrompida.');
                            $('#modalProgressoImportacao').modal('hide');
                            $btn.prop('disabled', false).html('<i class="fas fa-upload"></i>');
                            return;
                        }

                        var mensagem = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : '';
                        if (!mensagem && (xhr.status === 413 || /Content-Length|post size|PostTooLarge/i.test(xhr.responseText || ''))) {
                            mensagem = 'O arquivo passou do limite de envio do servidor. Reinicie o Apache do XAMPP e tente de novo.';
                        }
                        if (!mensagem) {
                            mensagem = 'Erro desconhecido' + (xhr.status ? ' (HTTP ' + xhr.status + ')' : '');
                        }
                        encerrarMonitorImportacao(false, 'Erro na importação.');
                        setTimeout(function() {
                            $('#modalProgressoImportacao').modal('hide');
                            if (xhr.status !== 419 && xhr.status !== 403) {
                                alert('Erro na importação: ' + mensagem);
                            }
                            $btn.prop('disabled', false).html('<i class="fas fa-upload"></i>');
                        }, 800);
                    }
                });
            });
            
            // Inicializar eventos de exclusão de importação
            inicializarEventosExclusaoImportacao();
        }
        
        // Função para inicializar eventos de exclusão de importação
        function inicializarEventosExclusaoImportacao() {
            console.log('Inicializando eventos de exclusão...');
            
            // Remover eventos anteriores para evitar duplicação
            $('.excluir-importacao').off('click');
            
            // Adicionar eventos aos botões de exclusão
            $('.excluir-importacao').on('click', function() {
                console.log('Botão de exclusão clicado');
                
                var $btn = $(this);
                var empresa = $btn.attr('data-id-empresa') || $btn.data('id-empresa') || $btn.data('empresa');
                var operadora = $btn.attr('data-id-operadora') || $btn.data('id-operadora') || $btn.data('operadora');
                var conta = $btn.attr('data-id-conta') || $btn.data('id-conta') || $btn.data('conta');
                var vencimento = $btn.attr('data-vencimento') || $btn.data('vencimento');
                
                console.log('Dados da exclusão:', {empresa, operadora, conta, vencimento});
                
                // Buscar informações para exibir na confirmação
                var empresaNome = $btn.closest('tr').find('td:eq(0)').text();
                var operadoraNome = $btn.closest('tr').find('td:eq(1)').text();
                var contaNome = $btn.closest('tr').find('td:eq(2)').text();
                var vencimentoFormatado = $btn.closest('tr').find('td:eq(3)').text();
                
                console.log('Dados para confirmação:', {
                    empresaNome, operadoraNome, contaNome, vencimentoFormatado,
                    empresa, operadora, conta, vencimento
                });
                
                // Confirmar exclusão - mostrar apenas conta e vencimento
                if (confirm('Deseja excluir a importação?\n\n' +
                           'Conta: ' + contaNome + '\n' +
                           'Vencimento: ' + vencimentoFormatado + '\n\n' +
                           'Esta ação não pode ser desfeita!')) {
                    excluirImportacao(empresa, operadora, conta, vencimento, contaNome, vencimentoFormatado, $btn);
                }
            });
            
            console.log('Eventos de exclusão inicializados. Botões encontrados:', $('.excluir-importacao').length);
        }
        
        // Função para excluir importação via AJAX
        function excluirImportacao(empresa, operadora, conta, vencimento, contaNome, vencimentoFormatado, $btn) {
            console.log('Iniciando exclusão de importação...', {empresa, operadora, conta, vencimento, contaNome, vencimentoFormatado});
            
            // Normalizar data de vencimento para formato Y-m-d
            var dataVencimentoNormalizada = vencimento;
            // Se a data estiver no formato dd/mm/yyyy, converter para yyyy-mm-dd
            if (vencimento && vencimento.match(/^\d{2}\/\d{2}\/\d{4}$/)) {
                var parts = vencimento.split('/');
                dataVencimentoNormalizada = parts[2] + '-' + parts[1] + '-' + parts[0];
            }
            // Se já estiver no formato yyyy-mm-dd, usar como está
            else if (vencimento && vencimento.match(/^\d{4}-\d{2}-\d{2}$/)) {
                dataVencimentoNormalizada = vencimento;
            }
            
            console.log('Dados para exclusão:', {
                id_empresa: empresa,
                id_operadora: operadora,
                id_conta: conta,
                data_vencimento: vencimento,
                data_vencimento_normalizada: dataVencimentoNormalizada
            });
            
            // Desabilitar botão e mostrar loading
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            
            $.ajax({
                url: '{{ route("telecom-importacao.destroy-all") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    _method: 'DELETE',
                    id_empresa: parseInt(empresa, 10),
                    id_operadora: parseInt(operadora, 10),
                    id_conta: parseInt(conta, 10),
                    data_vencimento: dataVencimentoNormalizada
                },
                beforeSend: function() {
                    console.log('Enviando requisição de exclusão...');
                },
                success: function(response) {
                    console.log('Resposta recebida:', response);
                    
                    if (response.success) {
                        // Mostrar apenas mensagem de sucesso simples
                        alert('Exclusão realizada com sucesso!');
                        
                        // Atualizar a lista via AJAX em vez de recarregar a página
                        atualizarListaImportacoes();
                    } else {
                        alert('Erro: ' + response.message);
                        // Reabilitar botão
                        $btn.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro na requisição:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText,
                        statusCode: xhr.status
                    });
                    
                    var errorMessage = 'Erro ao excluir.';
                    
                    if (xhr.status === 422) {
                        errorMessage = 'Dados inválidos para exclusão.';
                    } else if (xhr.status === 403) {
                        errorMessage = 'Você não tem permissão para excluir importações.';
                    } else if (xhr.status === 500) {
                        errorMessage = 'Erro interno do servidor. Tente novamente.';
                    }
                    
                    alert(errorMessage);
                    // Reabilitar botão
                    $btn.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                }
            });
        }
        
        // Função para atualizar a lista de importações via AJAX
        function atualizarListaImportacoes() {
            console.log('Atualizando lista de importações...');
            
            // Recarregar a lista de importações realizadas
            carregarListaImportacoesRealizadas();
        }
    
    // Função para inicializar eventos específicos da lista de importações
    function inicializarEventosImportar() {
        // Botão de atualizar importações REMOVIDO conforme solicitação do usuário
        // O código abaixo está comentado pois o botão foi removido do HTML
        /*
        $('#btn-atualizar-importacoes').off('click').on('click', function() {
            console.log('Botão Atualizar Importações clicado');
            
            var $btn = $(this);
            
            // Primeiro contar os registros
            $.ajax({
                url: '{{ route("tratar-telecom.contar-registros-importacao") }}',
                type: 'GET',
                success: function(response) {
                    console.log('Total de registros:', response.total_registros);
                    
                    // Mostrar alerta informando quantos registros serão excluídos
                    if (response.success && response.total_registros > 0) {
                        if (confirm('Esta ação irá excluir TODOS os registros da tabela telecom_tratar_importacao.\n\n' +
                                   'Total de registros que serão excluídos: ' + response.total_registros + '\n\n' +
                                   'Tem certeza que deseja continuar?\n\n' +
                                   'Esta ação não pode ser desfeita!')) {
                            
                            // Desabilitar botão
                            $btn.prop('disabled', true);
                            $btn.html('<i class="fas fa-spinner fa-spin"></i> Limpando...');
                            
                            // Executar limpeza
                            $.ajax({
                                url: '{{ route("tratar-telecom.limpar-tabela-importacao") }}',
                                type: 'POST',
                                data: {
                                    _token: '{{ csrf_token() }}'
                                },
                                success: function(response) {
                                    console.log('Resposta da limpeza:', response);
                                    
                                    if (response.success) {
                                        // Mostrar mensagem de sucesso
                                        alert(response.message);
                                        
                                        // Atualizar lista de importações
                                        carregarListaImportacoesRealizadas();
                                        
                                        // Reabilitar botão
                                        $btn.prop('disabled', false);
                                        $btn.html('<i class="fas fa-sync-alt"></i> Atualizar');
                                    } else {
                                        alert('Erro: ' + response.message);
                                        // Reabilitar botão
                                        $btn.prop('disabled', false);
                                        $btn.html('<i class="fas fa-sync-alt"></i> Atualizar');
                                    }
                                },
                                error: function(xhr, status, error) {
                                    console.error('Erro na limpeza:', error);
                                    alert('Erro ao limpar a tabela. Tente novamente.');
                                    // Reabilitar botão
                                    $btn.prop('disabled', false);
                                    $btn.html('<i class="fas fa-sync-alt"></i> Atualizar');
                                }
                            });
                        }
                    } else if (response.success && response.total_registros === 0) {
                        alert('A tabela já está vazia.');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao contar registros:', error);
                    alert('Erro ao contar registros. Tente novamente.');
                }
            });
        });
        */
        
        // Otimizar visibilidade da tabela para o espaço disponível
        $('.table th, .table td').css({
            'font-size': '11px',
            'padding': '4px 6px',
            'white-space': 'nowrap'
        });
        
        $('.table').css({
            'font-size': '11px',
            'margin-bottom': '0'
        });
        
        // Otimizar cards de totalizadores
        $('.card').css({
            'margin-bottom': '8px'
        });
        
        $('.card-body').css({
            'padding': '8px'
        });
        
        $('.card-header').css({
            'padding': '6px 10px'
        });
        
        // Otimizar badges
        $('.badge').css({
            'font-size': '10px',
            'padding': '3px 6px'
        });
        
        // Otimizar botões
        $('.btn').css({
            'font-size': '10px',
            'padding': '3px 8px'
        });
        
        // Otimizar formulários
        $('.form-control').css({
            'font-size': '11px',
            'padding': '4px 8px'
        });
        
        // Ajustar altura das linhas da tabela
        $('.table tbody tr').css({
            'height': '32px'
        });
        
        // Otimizar espaçamento geral
        $('.row').css({
            'margin-bottom': '8px'
        });
        
        // Inicializar funcionalidades específicas de importar se existirem
        if (typeof inicializarImportacao === 'function') {
            inicializarImportacao();
        }
    }
    
        function carregarListaEventos() {
            console.log('Carregando lista de eventos...');
            
            inicializarEventosFiltros();
            inicializarEventosEdicaoInline();
        }

        @include('tratar-telecom.partials.cadastro-telefones-scripts')

        function importarVinculos() {
            console.log('=== IMPORTANDO VÍNCULOS ===');
            
            var idEmpresa = $('#id_empresa_vinculos').val();
            var arquivo = $('#arquivo_vinculos')[0].files[0];
            
            console.log('ID Empresa:', idEmpresa);
            console.log('Arquivo:', arquivo);
            
            if (!idEmpresa) {
                alert('❌ Por favor, selecione uma empresa.');
                return;
            }
            
            if (!arquivo) {
                alert('❌ Por favor, selecione um arquivo.');
                return;
            }
            
            var formData = new FormData();
            formData.append('arquivo', arquivo);
            formData.append('id_empresa', idEmpresa);
            formData.append('_token', '{{ csrf_token() }}');
            
            console.log('FormData criado com sucesso');
            
            // Mostrar barra de progresso
            $('#progress-vinculos').show();
            var progressBar = $('#progress-vinculos .progress-bar');
            progressBar.css('width', '0%').text('0%');
            
            // Simular progresso
            var progress = 0;
            var progressInterval = setInterval(function() {
                progress += 10;
                if (progress <= 90) {
                    progressBar.css('width', progress + '%').text(progress + '%');
                }
            }, 200);
            
            $.ajax({
                url: '{{ route("tratar-telecom.importar-vinculos") }}',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    clearInterval(progressInterval);
                    progressBar.css('width', '100%').text('100%');
                    
                    console.log('=== RESPOSTA DA IMPORTAÇÃO ===');
                    console.log('Response:', response);
                    
                    setTimeout(function() {
                        if (response.success) {
                            var mensagem = '✓ Vínculos importados com sucesso!\n\n';
                            mensagem += 'Registros importados: ' + (response.quantidade || 0) + '\n';
                            mensagem += 'Colaboradores novos: ' + (response.colaboradores_inseridos || 0);
                            
                            alert(mensagem);
                            $('#modalVinculos').modal('hide');
                            $('#formVinculos')[0].reset();
                            $('#progress-vinculos').hide();
                        } else {
                            alert('❌ Erro ao importar vínculos: ' + (response.message || 'Erro desconhecido'));
                            $('#progress-vinculos').hide();
                        }
                    }, 500);
                },
                error: function(xhr, status, error) {
                    clearInterval(progressInterval);
                    console.error('=== ERRO NA IMPORTAÇÃO ===');
                    console.error('Status:', status);
                    console.error('Error:', error);
                    console.error('Response Text:', xhr.responseText);
                    console.error('Response JSON:', xhr.responseJSON);
                    
                    var errorMessage = '❌ Erro ao importar vínculos.\n\n';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage += 'Motivo: ' + xhr.responseJSON.message;
                    } else {
                        errorMessage += 'Tente novamente ou verifique o console (F12).';
                    }
                    
                    alert(errorMessage);
                    $('#progress-vinculos').hide();
                }
            });
        }

        // Função para inicializar eventos de filtros
        function inicializarEventosFiltros() {
            console.log('Inicializando eventos de filtros...');
            
            carregarEventosCadastrados();
            preencherListaDescricoesEvento();
            
            $('#btn-filtro-sem-pf').off('click').on('click', function() {
                console.log('Aplicando pré-filtro: Eventos sem Classificação');
                filtrarEventosSemPF();
            });

            $('#btn-limpar-filtros-eventos').off('click').on('click', function() {
                limparFiltrosEventos();
            });
            
            var timeoutBuscaEvento;
            var timeoutFiltroEventos;
            $('#filtro-evento').off('input').on('input', function() {
                var valor = $(this).val();
                clearTimeout(timeoutBuscaEvento);
                clearTimeout(timeoutFiltroEventos);

                if (valor.length >= 2) {
                    timeoutBuscaEvento = setTimeout(function() {
                        buscarEventosCadastradosAutocomplete(valor);
                    }, 300);
                } else {
                    $('#lista-eventos-cadastrados').empty();
                }

                timeoutFiltroEventos = setTimeout(function() {
                    filtrarEventos();
                }, 800);
            });

            $('#filtro-evento').off('keypress.filtroEventos').on('keypress.filtroEventos', function(e) {
                if (e.which === 13) {
                    clearTimeout(timeoutFiltroEventos);
                    filtrarEventos();
                }
            });

            $('#filtro-operadora-evento').off('change.filtroEventos').on('change.filtroEventos', function() {
                preencherListaDescricoesEvento(true);
                filtrarEventos();
            });

            $('#filtro-descricao, #filtro-ve, #filtro-posicao').off('change.filtroEventos').on('change.filtroEventos', function() {
                filtrarEventos();
            });
            
            console.log('Eventos de filtros inicializados');
        }

        function preencherListaDescricoesEvento(resetarSelecao) {
            var operadora = $('#filtro-operadora-evento').val();
            var selecionada = resetarSelecao ? '' : ($('#filtro-descricao').val() || '');
            var descricoes = (descricoesTipoEvento || []).filter(function(item) {
                if (!item || !item.descricao) {
                    return false;
                }
                if (!operadora) {
                    return true;
                }
                return String(item.id_operadora) === String(operadora);
            }).map(function(item) {
                return item.descricao;
            }).filter(function(descricao, indice, lista) {
                return lista.indexOf(descricao) === indice;
            }).sort(function(a, b) {
                return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' });
            });

            var $select = $('#filtro-descricao');
            $select.empty().append('<option value="">Todas</option>');
            descricoes.forEach(function(descricao) {
                $select.append($('<option></option>').attr('value', descricao).text(descricao));
            });
            if (selecionada && descricoes.indexOf(selecionada) !== -1) {
                $select.val(selecionada);
            } else {
                $select.val('');
            }
        }

        function limparFiltrosEventos() {
            $('#filtro-operadora-evento').val('');
            $('#filtro-evento').val('');
            $('#filtro-ve').val('');
            $('#filtro-posicao').val('');
            preencherListaDescricoesEvento(true);
            $('#tbody-eventos').html('<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-info-circle me-1"></i>Use os filtros acima para buscar eventos.</td></tr>');
            atualizarContadorEventos(0);
        }
        
        // Função para filtrar eventos sem Classificação
        function filtrarEventosSemPF() {
            console.log('Filtrando eventos SEM Classificação...');
            
            // Limpar outros filtros
            $('#filtro-operadora-evento').val('');
            $('#filtro-evento').val('');
            $('#filtro-descricao').val('');
            $('#filtro-ve').val('');
            $('#filtro-posicao').val('');
            
            // Desabilitar botão durante filtro
            $('#btn-filtro-sem-pf').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            
            $.ajax({
                url: routeFiltrarEventos,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    sem_pf: true // Filtro especial para eventos sem PF
                },
                success: function(response) {
                    console.log('Eventos sem PF encontrados:', response);
                    
                    if (response.success) {
                        atualizarTabelaEventos(response.eventos);
                        atualizarContadorEventos(response.total || response.eventos.length);
                        
                        if (response.eventos.length === 0) {
                            alert('✓ Nenhum evento sem Classificação encontrado!\nTodos os eventos já possuem PF cadastrado.');
                        } else {
                            alert('✓ Encontrados ' + response.eventos.length + ' eventos sem Classificação.\nEdite o campo PF conforme necessário.');
                        }
                    } else {
                        alert('Erro ao filtrar eventos: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao filtrar eventos sem PF:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    alert('Erro ao filtrar eventos. Tente novamente.');
                },
                complete: function() {
                    // Reabilitar botão
                    $('#btn-filtro-sem-pf').prop('disabled', false).html('<i class="fas fa-exclamation-triangle me-1"></i>Eventos sem Classificação');
                }
            });
        }
        
        function possuiFiltroConsultaEventos() {
            return ($('#filtro-operadora-evento').val() || '')
                || ($('#filtro-evento').val() || '').trim()
                || ($('#filtro-descricao').val() || '').trim()
                || ($('#filtro-ve').val() || '')
                || ($('#filtro-posicao').val() || '');
        }

        // Função para filtrar eventos
        function filtrarEventos() {
            console.log('Filtrando eventos...');

            var operadora = $('#filtro-operadora-evento').val();
            var evento = ($('#filtro-evento').val() || '').trim();
            var descricao = ($('#filtro-descricao').val() || '').trim();
            var ve = $('#filtro-ve').val();
            var posicao = $('#filtro-posicao').val();

            if (!possuiFiltroConsultaEventos()) {
                $('#tbody-eventos').html('<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-info-circle me-1"></i>Use os filtros acima para buscar eventos.</td></tr>');
                atualizarContadorEventos(0);
                return;
            }

            console.log('Parâmetros de filtro:', {operadora, evento, descricao, ve, posicao});

            $.ajax({
                url: routeFiltrarEventos,
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    operadora: operadora,
                    evento: evento,
                    descricao: descricao,
                    ve: ve,
                    posicao: posicao
                },
                success: function(response) {
                    console.log('Resposta do filtro:', response);
                    
                    if (response.success) {
                        atualizarTabelaEventos(response.eventos);
                        atualizarContadorEventos(response.total || response.eventos.length);
                    } else {
                        alert('Erro ao filtrar eventos: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro na requisição de filtro:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    alert('Erro ao filtrar eventos. Tente novamente.');
                }
            });
        }
        
        // Função para carregar eventos cadastrados
        function carregarEventosCadastrados() {
            $.ajax({
                url: '{{ route("tratar-telecom.buscar-eventos-autocomplete") }}',
                type: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success && response.eventos) {
                        var datalist = $('#lista-eventos-cadastrados');
                        datalist.empty();
                        response.eventos.forEach(function(evento) {
                            datalist.append('<option value="' + evento + '">');
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar eventos cadastrados para autocomplete:', error);
                }
            });
        }
        
        // Função para buscar eventos cadastrados por termo
        function buscarEventosCadastradosAutocomplete(termo) {
            $.ajax({
                url: '{{ route("tratar-telecom.buscar-eventos-autocomplete") }}',
                type: 'GET',
                data: {
                    termo: termo
                },
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success && response.eventos) {
                        var datalist = $('#lista-eventos-cadastrados');
                        datalist.empty();
                        response.eventos.forEach(function(evento) {
                            datalist.append('<option value="' + evento + '">');
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao buscar eventos cadastrados:', error);
                }
            });
        }
        
        // Função para atualizar contador de eventos
        function atualizarContadorEventos(total) {
            $('#contador-eventos').text('Total: ' + total + ' registro' + (total !== 1 ? 's' : ''));
        }
        
        // Função para atualizar tabela de eventos
        function atualizarTabelaEventos(eventos) {
            console.log('Atualizando tabela de eventos:', eventos);
            
            var $tbody = $('#tbody-eventos');
            var $mensagemSemEventos = $('#mensagem-sem-eventos');
            
            // Limpar tbody
            $tbody.empty();
            
            if (eventos && eventos.length > 0) {
                // Construir linhas da tabela
                eventos.forEach(function(evento) {
                    var linha = construirLinhaEvento(evento);
                    $tbody.append(linha);
                });
                
                // Ocultar mensagem de sem eventos
                $mensagemSemEventos.hide();
                
                // Re-inicializar eventos de edição inline
                inicializarEventosEdicaoInline();
                
                console.log('Tabela atualizada com ' + eventos.length + ' eventos');
            } else {
                // Mostrar mensagem de sem eventos na própria tabela
                $tbody.html('<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-info-circle me-1"></i>Nenhum evento encontrado com os filtros aplicados.</td></tr>');
                $mensagemSemEventos.hide();
                console.log('Nenhum evento encontrado');
            }
        }
        
        // Função para construir linha de evento
        function construirLinhaEvento(evento) {
            var linha = '<tr>' +
                '<td style="padding: 4px;">' + (evento.operadora || '-') + '</td>' +
                '<td style="padding: 4px;">' + (evento.nome_evento || '') + '</td>' +
                '<td style="padding: 4px;">' + (evento.descricao_evento || '-') + '</td>' +
                '<td style="padding: 4px; text-align: center;">' +
                    '<select class="form-control form-control-sm campo-ve" ' +
                           'data-id="' + evento.id + '" ' +
                           'style="font-size: 10px; width: 80px;">' +
                        '<option value="">Selecione</option>' +
                        '<option value="1"' + (evento.ve == true || evento.ve == 1 ? ' selected' : '') + '>Sim</option>' +
                        '<option value="2"' + (evento.ve == false || evento.ve == 0 ? ' selected' : '') + '>Não</option>' +
                    '</select>' +
                '</td>' +
                '<td style="padding: 4px;">' +
                    '<select class="form-control form-control-sm campo-pf" ' +
                            'data-id="' + evento.id + '" ' +
                            'style="font-size: 10px;">' +
                        '<option value="">Selecione</option>';
            
            // Adicionar opções de posição de fatura
            @if(isset($posicoesFatura))
            @foreach($posicoesFatura as $posicao)
            linha += '<option value="{{ $posicao->id }}" ' + 
                     (evento.pf == {{ $posicao->id }} ? 'selected' : '') + '>' +
                     '{{ $posicao->nome_agrupador }}' +
                     '</option>';
            @endforeach
            @endif
            
            linha += '</select></td>' +
                '<td style="padding: 4px; text-align: center;">' +
                    '<button class="btn btn-xs btn-primary btn-editar-evento" ' +
                           'data-id="' + evento.id + '" ' +
                           'data-nome="' + (evento.nome_evento || '') + '" ' +
                           'data-descricao="' + (evento.descricao_evento || '') + '" ' +
                           'data-tipo="' + (evento.tipo || '') + '" ' +
                           'data-gb="' + (evento.gb || '') + '" ' +
                           'data-ve="' + (evento.ve || '') + '" ' +
                           'data-pf="' + (evento.pf || '') + '" ' +
                           'data-status="' + (evento.status || 1) + '" ' +
                           'title="Editar evento">' +
                        '<i class="fas fa-edit"></i>' +
                    '</button>' +
                '</td>' +
                '</tr>';
            
            return linha;
        }
        
        // Função para inicializar eventos de edição múltipla
        function inicializarEventosEdicaoInline() {
            console.log('Inicializando eventos de edição múltipla...');
            
            // Remover eventos automáticos de change
            $('.campo-ve, .campo-pf').off('change');
            
            // Adicionar classe para indicar campos editados
            $('.campo-ve, .campo-pf').on('change', function() {
                $(this).addClass('campo-alterado');
                $(this).closest('tr').addClass('linha-alterada');
                console.log('Campo alterado:', $(this).attr('class'), $(this).data('id'));
            });
            
            // Evento do botão atualizar
            $('#btn-atualizar-eventos').off('click').on('click', function() {
                atualizarMultiplosEventos();
            });
            
            console.log('Eventos de edição múltipla inicializados');
        }
        
        // Função para atualizar múltiplos eventos
        function atualizarMultiplosEventos() {
            console.log('Iniciando atualização múltipla de eventos...');
            
            var eventosParaAtualizar = [];
            var linhasAlteradas = $('.linha-alterada');
            
            if (linhasAlteradas.length === 0) {
                alert('Nenhuma alteração foi feita nos eventos.');
                return;
            }
            
            linhasAlteradas.each(function() {
                var $linha = $(this);
                var id = $linha.find('.campo-ve').data('id') || $linha.find('.campo-pf').data('id');
                var ve = $linha.find('.campo-ve').val();
                var pf = $linha.find('.campo-pf').val();
                
                console.log('Coletando dados da linha:', {id, ve, pf});
                
                eventosParaAtualizar.push({
                    id: id,
                    ve: ve || '',
                    pf: pf || ''
                });
            });
            
            console.log('Eventos para atualizar:', eventosParaAtualizar);
            
            // Verificar se há eventos válidos
            var eventosValidos = eventosParaAtualizar.filter(function(evento) {
                return evento.id && evento.id !== '';
            });
            
            if (eventosValidos.length === 0) {
                alert('Nenhum evento válido encontrado para atualização.');
                return;
            }
            
            console.log('Eventos válidos para atualização:', eventosValidos);
            
            // Desabilitar botão durante atualização
            $('#btn-atualizar-eventos').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Salvando...');
            
            $.ajax({
                url: '{{ route("tratar-telecom.atualizar-multiplos-eventos") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    eventos: eventosValidos
                },
                success: function(response) {
                    console.log('Resposta da atualização múltipla:', response);
                    
                    if (response.success) {
                        // Mostrar mensagem de sucesso
                        alert(response.message);
                        
                        // Remover classes de alteração
                        $('.campo-alterado').removeClass('campo-alterado');
                        $('.linha-alterada').removeClass('linha-alterada');
                        
                        // Recarregar lista para mostrar valores atualizados
                        filtrarEventos();
                        
                        console.log('Atualização múltipla concluída com sucesso');
                    } else {
                        console.error('Erro na atualização múltipla:', response);
                        alert('Erro: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro na requisição de atualização múltipla:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    
                    var errorMessage = 'Erro ao atualizar eventos.';
                    
                    if (xhr.status === 422) {
                        errorMessage = 'Dados inválidos para atualização.';
                    } else if (xhr.status === 500) {
                        errorMessage = 'Erro interno do servidor. Tente novamente.';
                    }
                    
                    alert(errorMessage);
                },
                complete: function() {
                    // Reabilitar botão
                    $('#btn-atualizar-eventos').prop('disabled', false).html('<i class="fas fa-save"></i> Atualizar');
                }
            });
        }

        // Função para atualizar campo inline via AJAX
        function atualizarCampoInline(id, campo, valor, $elemento) {
            console.log('Atualizando campo inline:', {id, campo, valor});
            
            // Desabilitar elemento durante atualização
            $elemento.prop('disabled', true);
            
            $.ajax({
                url: '{{ route("tratar-telecom.update-inline") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    id: id,
                    field: campo,
                    value: valor
                },
                success: function(response) {
                    console.log('Resposta recebida:', response);
                    
                    if (response.success) {
                        // Mostrar feedback visual de sucesso
                        $elemento.addClass('border-success');
                        setTimeout(function() {
                            $elemento.removeClass('border-success');
                        }, 1000);
                        
                        // Se for campo PF e retornou o nome, atualizar o texto do select
                        if (campo === 'pf' && response.pf_nome) {
                            $elemento.find('option:selected').text(response.pf_nome);
                        }
                        
                        console.log('Campo atualizado com sucesso');
                    } else {
                        alert('Erro: ' + response.message);
                        console.error('Erro na atualização:', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro na requisição:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    
                    var errorMessage = 'Erro ao atualizar campo.';
                    
                    if (xhr.status === 422) {
                        errorMessage = 'Dados inválidos para atualização.';
                    } else if (xhr.status === 500) {
                        errorMessage = 'Erro interno do servidor. Tente novamente.';
                    }
                    
                    alert(errorMessage);
                },
                complete: function() {
                    // Reabilitar elemento
                    $elemento.prop('disabled', false);
                }
            });
        }
        
        // Função para carregar lista de telefones (REMOVIDA)
        function carregarListaCentrosCusto() {
            console.log('Função removida - botão Telefones não existe mais');
        }
        
        // Função para inicializar eventos JavaScript na aba de telefones (REMOVIDA)
        function inicializarEventosTelefones() {
            console.log('Função removida - botão Telefones não existe mais');
        }
        
        // Função para inicializar eventos JavaScript na aba de telefones (REMOVIDA)
        function inicializarEventosCentrosCusto() {
            console.log('Função removida - botão Telefones não existe mais');
        }
        
        // Função para inicializar eventos JavaScript na aba de eventos
        function inicializarEventosEventos() {
            // Edição inline dos campos VE e PF
            $('.ve-badge, .pf-badge').off('click').on('click', function() {
                var id = $(this).data('id');
                var field = $(this).data('field');
                var currentValue = $(this).data('value');
                
                $('#inline_id').val(id);
                $('#inline_field').val(field);
                
                var $select = $('#inline_value');
                $select.empty();
                
                if (field === 've') {
                    $('#inline_label').text('VE (Voz Empresarial)');
                    $select.append('<option value="1">Sim</option>');
                    $select.append('<option value="2">Não</option>');
                    $select.val(currentValue);
                } else if (field === 'pf') {
                    $('#inline_label').text('PF (Posição Fatura)');
                    $select.append('<option value="">-</option>');
                    // Carregar opções de posição fatura via AJAX
                    $.ajax({
                        url: '{{ route("telecom-posicao-fatura.ativos") }}',
                        type: 'GET',
                        success: function(response) {
                            // response é um objeto com id => nome
                            $.each(response, function(id, nome) {
                                $select.append('<option value="' + id + '">' + nome + '</option>');
                            });
                            $select.val(currentValue);
                        },
                        error: function() {
                            console.error('Erro ao carregar posições fatura');
                        }
                    });
                }
                
                $('#modalEditarInline').modal('show');
            });
            
            // Melhorar visibilidade dos campos
            $('.table th, .table td').css({
                'font-size': '12px',
                'padding': '6px 8px'
            });
            
            $('.badge').css({
                'font-size': '11px',
                'font-weight': 'bold'
            });
            
            $('.form-control').css({
                'font-size': '12px'
            });
        }
    
    // Validação de arquivo de importação
    const fileInput = document.getElementById('arquivo');
    const allowedExtensions = ['.txt', '.csv', '.pdf', '.xlsx', '.xls'];
    const allowedTypes = ['text/plain', 'text/csv', 'application/pdf', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'];
    
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const fileName = file.name.toLowerCase();
                const fileExtension = fileName.substring(fileName.lastIndexOf('.'));
                
                if (!allowedExtensions.includes(fileExtension)) {
                    alert('Por favor, selecione apenas arquivos TXT, CSV, PDF, XLSX ou XLS.');
                    this.value = '';
                    return;
                }
                
                // Verificar tipo MIME
                if (!allowedTypes.includes(file.type) && file.type !== '') {
                    alert('Tipo de arquivo não suportado. Selecione apenas TXT, CSV, PDF, XLSX ou XLS.');
                    this.value = '';
                    return;
                }
            }
        });
    }
    
    // Validação do formulário de importação
    const importForm = document.querySelector('#tab-importar form');
    if (importForm) {
        importForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const importType = document.getElementById('import_type').value;
            const importName = document.getElementById('import_name').value;
            const dueDate = document.getElementById('due_date').value;
            const file = document.getElementById('file').files[0];
            
            if (!importType || !importName || !dueDate || !file) {
                alert('Por favor, preencha todos os campos obrigatórios.');
                return;
            }
            
            // Aqui você pode adicionar a lógica de envio do arquivo
            alert('Formulário validado com sucesso! Funcionalidade de importação será implementada.');
        });
    }
    
    // Função para excluir eventos
    function excluirEventos() {
        if (confirm('Tem certeza que deseja excluir os eventos selecionados?')) {
            // Aqui você pode implementar a lógica de exclusão
            console.log('Excluindo eventos...');
            
            // Exemplo de implementação com AJAX usando rota de bulk delete
            $.ajax({
                url: '{{ route("telecom-tipo-evento.bulk-delete") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    ids: [1, 2, 3] // Substitua por IDs reais ou obtenha de uma seleção
                },
                success: function(response) {
                    console.log('Eventos excluídos com sucesso');
                    alert('Eventos excluídos com sucesso!');
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao excluir eventos:', error);
                    alert('Erro ao excluir eventos. Tente novamente.');
                }
            });
        }
    }
    
    // Função para excluir importação (para usar na lista carregada dinamicamente)
    window.excluirImportacao = function(idEmpresa, idOperadora, idConta, dataVencimento, contaNome, vencimentoFormatado) {
        console.log('=== FUNÇÃO EXCLUIR IMPORTAÇÃO CHAMADA ===');
        console.log('Parâmetros recebidos:', {idEmpresa, idOperadora, idConta, dataVencimento, contaNome, vencimentoFormatado});
        
        // Verificar se os parâmetros são válidos
        if (!idEmpresa || !idOperadora || !idConta || !dataVencimento) {
            alert('Erro: Parâmetros inválidos para exclusão');
            console.error('Parâmetros inválidos:', {idEmpresa, idOperadora, idConta, dataVencimento});
            return;
        }
        
        // Usar nome da conta se fornecido, senão usar ID
        var contaTexto = contaNome || 'Conta #' + idConta;
        var vencimentoTexto = vencimentoFormatado || dataVencimento;
        
        // Mostrar apenas conta e vencimento na confirmação
        if (confirm('Deseja excluir a importação?\n\n' +
                   'Conta: ' + contaTexto + '\n' +
                   'Vencimento: ' + vencimentoTexto + '\n\n' +
                   'Esta ação não pode ser desfeita!')) {
            
            console.log('Usuário confirmou a exclusão');
            
            // Normalizar data de vencimento para formato Y-m-d
            var dataVencimentoNormalizada = dataVencimento;
            if (dataVencimento && dataVencimento.match(/^\d{2}\/\d{2}\/\d{4}$/)) {
                var parts = dataVencimento.split('/');
                dataVencimentoNormalizada = parts[2] + '-' + parts[1] + '-' + parts[0];
            } else if (dataVencimento && dataVencimento.match(/^\d{4}-\d{2}-\d{2}/)) {
                dataVencimentoNormalizada = dataVencimento.substring(0, 10);
            }
            
            console.log('Dados para exclusão:', {
                id_empresa: idEmpresa,
                id_operadora: idOperadora,
                id_conta: idConta,
                data_vencimento: dataVencimento,
                data_vencimento_normalizada: dataVencimentoNormalizada
            });
            
            // Implementar exclusão via AJAX - excluir todos os registros da conta
            $.ajax({
                url: '{{ route("telecom-importacao.destroy-all") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    _method: 'DELETE',
                    id_empresa: parseInt(idEmpresa, 10),
                    id_operadora: parseInt(idOperadora, 10),
                    id_conta: parseInt(idConta, 10),
                    data_vencimento: dataVencimentoNormalizada
                },
                beforeSend: function() {
                    console.log('Enviando requisição AJAX para excluir conta...');
                },
                success: function(response) {
                    console.log('Conta importada excluída com sucesso');
                    console.log('Resposta do servidor:', response);
                    
                    if (response.success) {
                        // Mostrar apenas mensagem de sucesso simples
                        alert('Exclusão realizada com sucesso!');
                        
                        // Recarregar a lista de importações realizadas
                        carregarListaImportacoesRealizadas();
                    } else {
                        alert('Erro: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao excluir conta importada:', error);
                    console.error('Status:', xhr.status);
                    console.error('Response:', xhr.responseText);
                    
                    // Tentar parsear a resposta de erro
                    try {
                        var errorResponse = JSON.parse(xhr.responseText);
                        alert('Erro ao excluir: ' + errorResponse.message);
                    } catch (e) {
                        alert('Erro ao excluir. Tente novamente.');
                    }
                }
            });
        } else {
            console.log('Usuário cancelou a exclusão');
        }
    };
});
</script>

<!-- Modal de Edição Inline para Eventos -->
<div class="modal fade" id="modalEditarInline" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size: 14px;">Editar Campo</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formEditarInline">
                    <input type="hidden" id="inline_id" name="id">
                    <input type="hidden" id="inline_field" name="field">
                    
                    <div class="form-group">
                        <label id="inline_label" style="font-size: 12px; font-weight: bold;"></label>
                        <select class="form-control" id="inline_value" name="value" style="font-size: 12px;">
                            <!-- Opções serão carregadas via JavaScript -->
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarEdicaoInline()" style="font-size: 11px;">Salvar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Edição de Registros - Sub Processar -->
<div class="modal fade" id="modalEditarRegistros" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-edit me-2"></i>Editar Registros
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formEditarRegistros">
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 12px; font-weight: bold;">Conta:</label>
                            <input type="text" class="form-control form-control-sm" id="edit_conta" readonly style="font-size: 11px;">
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 12px; font-weight: bold;">Telefone:</label>
                            <input type="text" class="form-control form-control-sm" id="edit_telefone" readonly style="font-size: 11px;">
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <label style="font-size: 12px; font-weight: bold;">Colaborador:</label>
                            <input type="text" class="form-control form-control-sm" id="edit_colaborador" readonly style="font-size: 11px;">
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 12px; font-weight: bold;">Evento:</label>
                            <input type="text" class="form-control form-control-sm" id="edit_evento" readonly style="font-size: 11px;">
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 12px; font-weight: bold;">VE (Valor Empresa): <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" id="edit_ve" required style="font-size: 11px;">
                                <option value="1">Sim</option>
                                <option value="2">Não</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 12px; font-weight: bold;">Valor (Operadora): <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control form-control-sm" id="edit_valor_operadora" required style="font-size: 11px;">
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 12px; font-weight: bold;">Valor Empresa: <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control form-control-sm" id="edit_valor_empresa" required style="font-size: 11px;">
                        </div>
                    </div>
                    <input type="hidden" id="edit_nome_conta_original" name="nome_conta">
                    <input type="hidden" id="edit_telefone_original" name="telefone">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarEdicaoRegistros()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function salvarEdicaoInline() {
        var id = $('#inline_id').val();
        var field = $('#inline_field').val();
        var value = $('#inline_value').val();
        
        if (!id || !field) {
            toastr.error('Dados inválidos para edição');
            return;
        }
        
        $.ajax({
            url: '{{ route("telecom-tipo-evento.update-inline") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                id: id,
                field: field,
                value: value
            },
            success: function(response) {
                if (response.success) {
                    toastr.success('Campo atualizado com sucesso!');
                    $('#modalEditarInline').modal('hide');
                    
                    // Atualizar o badge na tabela
                    var $badge = $('[data-id="' + id + '"][data-field="' + field + '"]');
                    if (field === 've') {
                        var text = value == 1 ? 'Sim' : 'Não';
                        var classColor = value == 1 ? 'success' : 'secondary';
                        $badge.removeClass('badge-success badge-secondary')
                              .addClass('badge-' + classColor)
                              .text(text)
                              .data('value', value);
                    } else if (field === 'pf') {
                        if (value) {
                            $badge.removeClass('text-muted')
                                  .addClass('badge badge-info')
                                  .text(response.pf_nome || value)
                                  .data('value', value);
                        } else {
                            $badge.removeClass('badge badge-info')
                                  .addClass('text-muted')
                                  .text('-')
                                  .data('value', '');
                        }
                    }
                } else {
                    toastr.error(response.message || 'Erro ao atualizar campo');
                }
            },
            error: function(xhr) {
                console.error('Erro na requisição:', xhr);
                toastr.error('Erro ao atualizar campo. Tente novamente.');
            }
        });
    }

    // ===== FUNÇÕES DO SUBFORMULÁRIO PROCESSAR =====
    
    function carregarListaProcessar() {
        console.log('Carregando subformulário de processar...');
        inicializarProcessarFiltros();
        carregarConsultaProcessarHome();
    }

    function inicializarProcessarFiltros() {
        console.log('Inicializando eventos de filtros de processar...');
        $('#btn-processar').off('click').on('click', function() {
            executarProcessamento();
        });
        $('#btn-remover-processamento').off('click').on('click', function() {
            removerProcessamento();
        });
        $('#btn-limpar-filtros-processar').off('click').on('click', function() {
            limparFiltrosProcessar();
        });
        $('#btn-voltar-consulta-processar').off('click').on('click', function() {
            voltarConsultaProcessar();
        });
        console.log('Eventos de filtros de processar inicializados');
    }

    function filtrarDadosProcessar() {
        carregarConsultaProcessarHome();
    }

    var consultaProcessarContexto = { nivel: 'conta', telefoneFiltro: null };

    function voltarConsultaProcessar() {
        if (consultaProcessarContexto.nivel === 'evento' && consultaProcessarContexto.telefoneFiltro) {
            carregarConsultaProcessarTelefone(consultaProcessarContexto.telefoneFiltro);
            return;
        }
        carregarConsultaProcessarHome();
    }

    function carregarConsultaProcessarHome() {
        var $tbody = $('#tbody-processar');
        var $tfoot = $('#tfoot-processar');
        definirCabecalhoConsultaProcessar('conta');
        consultaProcessarContexto.nivel = 'conta';
        consultaProcessarContexto.telefoneFiltro = null;
        $('#btn-voltar-consulta-processar').html('<i class="fas fa-arrow-left me-1"></i> Voltar ao agrupamento por conta');
        $('#barra-voltar-consulta-processar').addClass('d-none');
        $('#titulo-consulta-telefone-processar').text('');
        $tbody.html('<tr><td colspan="8" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Carregando consulta...</td></tr>');
        $tfoot.empty();

        $.ajax({
            url: routeListarTratamento,
            type: 'GET',
            success: function(response) {
                if (response.success && response.dados) {
                    renderizarConsultaProcessarHome(response.dados);
                } else {
                    $tbody.html('<tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i>Nenhum registro encontrado.</td></tr>');
                }
            },
            error: function() {
                $tbody.html('<tr><td colspan="8" class="text-center text-danger py-4">Erro ao carregar a consulta.</td></tr>');
            }
        });
    }

    function renderizarConsultaProcessarHome(dados) {
        var $tbody = $('#tbody-processar');
        var $tfoot = $('#tfoot-processar');
        $tbody.empty();
        $tfoot.empty();

        if (!dados || dados.length === 0) {
            $tbody.html('<tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i>Nenhum registro encontrado.</td></tr>');
            return;
        }

        var grupos = {};
        var ordemEmpresas = [];
        var totalContas = 0;
        var totalTel = 0;
        var totalOper = 0;
        var totalEmpr = 0;
        var totalReceita = 0;

        dados.forEach(function(item) {
            var empresaId = item.id_empresa || 0;
            var chave = empresaId + '|' + (item.empresa || 'N/A');
            if (!grupos[chave]) {
                grupos[chave] = {
                    id_empresa: empresaId,
                    empresa: item.empresa || 'N/A',
                    qtd_contas: 0,
                    qtd_telefones: 0,
                    valor_total: 0,
                    valor_empresa_total: 0,
                    receita: 0,
                    detalhes: []
                };
                ordemEmpresas.push(chave);
            }
            grupos[chave].qtd_contas += parseInt(item.qtd_contas || 0, 10);
            grupos[chave].qtd_telefones += parseInt(item.qtd_telefones || 0, 10);
            grupos[chave].valor_total += parseFloat(item.valor_total || 0);
            grupos[chave].valor_empresa_total += parseFloat(item.valor_empresa_integracao || item.valor_empresa_total || 0);
            grupos[chave].receita += parseFloat(item.receita || 0);
            grupos[chave].detalhes.push(item);

            totalContas += parseInt(item.qtd_contas || 0, 10);
            totalTel += parseInt(item.qtd_telefones || 0, 10);
            totalOper += parseFloat(item.valor_total || 0);
            totalEmpr += parseFloat(item.valor_empresa_integracao || item.valor_empresa_total || 0);
            totalReceita += parseFloat(item.receita || 0);
        });

        ordemEmpresas.sort(function(a, b) {
            return grupos[a].empresa.localeCompare(grupos[b].empresa, 'pt-BR');
        });

        ordemEmpresas.forEach(function(chave) {
            var grupo = grupos[chave];
            $tbody.append(
                '<tr class="linha-empresa-resumo-proc" data-empresa-id="' + grupo.id_empresa + '" ' +
                    'style="cursor:pointer;font-weight:600;background:rgba(255,255,255,0.06);" ' +
                    'title="Clique para expandir ou recolher o detalhe por vencimento">' +
                    '<td style="padding:8px;" colspan="3">' +
                        '<i class="fas fa-chevron-right me-2 icone-expandir-proc"></i>' +
                        grupo.empresa +
                        ' <small class="text-muted ml-2">(subtotal)</small>' +
                    '</td>' +
                    '<td style="padding:8px;text-align:center;"><span class="badge badge-info">' + grupo.qtd_contas + '</span></td>' +
                    '<td style="padding:8px;text-align:center;">' + grupo.qtd_telefones + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(grupo.valor_total) + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(grupo.valor_empresa_total) + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(grupo.receita) + '</td>' +
                '</tr>'
            );

            grupo.detalhes.forEach(function(item) {
                var vencimentoIso = item.data_vencimento || '';
                $tbody.append(
                    '<tr class="linha-empresa-detalhe-proc d-none" data-empresa-id="' + grupo.id_empresa + '" style="background:rgba(255,255,255,0.02);">' +
                        '<td style="padding:6px 8px 6px 28px;color:#9fb3c8;">' + (item.empresa || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' + (item.operadora || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' +
                            '<a href="#" class="vencimento-consulta-proc" ' +
                                'data-id-empresa="' + (item.id_empresa || '') + '" ' +
                                'data-id-operadora="' + (item.id_operadora || '') + '" ' +
                                'data-vencimento="' + vencimentoIso + '" ' +
                                'data-empresa="' + String(item.empresa || '').replace(/"/g, '&quot;') + '" ' +
                                'data-operadora="' + String(item.operadora || '').replace(/"/g, '&quot;') + '" ' +
                                'style="color:#7eb6ff;text-decoration:underline;cursor:pointer;" ' +
                                'title="Ver agrupamento por telefone">' +
                                formatarDataHistorico(vencimentoIso) +
                            '</a>' +
                        '</td>' +
                        '<td style="padding:6px 8px;text-align:center;"><span class="badge badge-secondary">' + (item.qtd_contas || 0) + '</span></td>' +
                        '<td style="padding:6px 8px;text-align:center;">' + (item.qtd_telefones || 0) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(item.valor_total) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(item.valor_empresa_integracao || item.valor_empresa_total) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(item.receita) + '</td>' +
                    '</tr>'
                );
            });
        });

        $tfoot.html(
            '<tr style="font-weight:700;background:rgba(255,255,255,0.08);">' +
                '<td colspan="3" style="padding:8px;">Total Geral</td>' +
                '<td style="padding:8px;text-align:center;">' + totalContas + '</td>' +
                '<td style="padding:8px;text-align:center;">' + totalTel + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalOper) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalEmpr) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalReceita) + '</td>' +
            '</tr>'
        );

        $('#tabela-consulta-processar').off('click', '.linha-empresa-resumo-proc').on('click', '.linha-empresa-resumo-proc', function() {
            var empresaId = $(this).data('empresa-id');
            var $detalhes = $('#tabela-consulta-processar .linha-empresa-detalhe-proc[data-empresa-id="' + empresaId + '"]');
            var $icone = $(this).find('.icone-expandir-proc');
            var expandido = $(this).hasClass('expandido');

            if (expandido) {
                $detalhes.addClass('d-none');
                $(this).removeClass('expandido');
                $icone.removeClass('fa-chevron-down').addClass('fa-chevron-right');
            } else {
                $detalhes.removeClass('d-none');
                $(this).addClass('expandido');
                $icone.removeClass('fa-chevron-right').addClass('fa-chevron-down');
            }
        });

        $('#tabela-consulta-processar').off('click', '.vencimento-consulta-proc').on('click', '.vencimento-consulta-proc', function(e) {
            e.preventDefault();
            e.stopPropagation();
            carregarConsultaProcessarTelefone({
                id_empresa: $(this).attr('data-id-empresa'),
                id_operadora: $(this).attr('data-id-operadora'),
                data_vencimento: $(this).attr('data-vencimento'),
                empresa: $(this).attr('data-empresa'),
                operadora: $(this).attr('data-operadora')
            });
        });
    }

    function definirCabecalhoConsultaProcessar(modo) {
        var html;
        if (modo === 'evento') {
            html = '<tr>' +
                '<th style="padding: 8px;">Empresa</th>' +
                '<th style="padding: 8px;">Operadora</th>' +
                '<th style="padding: 8px;">Vencimento</th>' +
                '<th style="padding: 8px;">Evento</th>' +
                '<th style="padding: 8px; text-align: center;">Faturar</th>' +
                '<th style="padding: 8px; text-align: right;">Valor Oper</th>' +
                '<th style="padding: 8px; text-align: right;">Valor Empr</th>' +
                '<th style="padding: 8px; text-align: right;">Receita</th>' +
                '<th style="padding: 8px; text-align: center;">Ações</th>' +
            '</tr>';
        } else if (modo === 'telefone') {
            html = '<tr>' +
                '<th style="padding: 8px;">Empresa</th>' +
                '<th style="padding: 8px;">Operadora</th>' +
                '<th style="padding: 8px;">Vencimento</th>' +
                '<th style="padding: 8px;">Conta</th>' +
                '<th style="padding: 8px;">Telefone</th>' +
                '<th style="padding: 8px; text-align: right;">Valor Oper</th>' +
                '<th style="padding: 8px; text-align: right;">Valor Empr</th>' +
                '<th style="padding: 8px; text-align: right;">Receita</th>' +
            '</tr>';
        } else {
            html = '<tr>' +
                '<th style="padding: 8px;">Empresa</th>' +
                '<th style="padding: 8px;">Operadora</th>' +
                '<th style="padding: 8px;">Vencimento</th>' +
                '<th style="padding: 8px; text-align: center;">Qtd Contas</th>' +
                '<th style="padding: 8px; text-align: center;">Qtd Tel</th>' +
                '<th style="padding: 8px; text-align: right;">Valor Oper</th>' +
                '<th style="padding: 8px; text-align: right;">Valor Empr</th>' +
                '<th style="padding: 8px; text-align: right;">Receita</th>' +
            '</tr>';
        }
        $('#tabela-consulta-processar thead').html(html);
    }

    function carregarConsultaProcessarTelefone(filtro) {
        var $tbody = $('#tbody-processar');
        var $tfoot = $('#tfoot-processar');
        definirCabecalhoConsultaProcessar('telefone');
        consultaProcessarContexto.nivel = 'telefone';
        consultaProcessarContexto.telefoneFiltro = filtro;
        $('#btn-voltar-consulta-processar').html('<i class="fas fa-arrow-left me-1"></i> Voltar ao agrupamento por conta');
        $('#barra-voltar-consulta-processar').removeClass('d-none');
        $('#titulo-consulta-telefone-processar').text(
            (filtro.empresa || '') + ' · ' + (filtro.operadora || '') + ' · ' + formatarDataHistorico(filtro.data_vencimento)
        );
        $tbody.html('<tr><td colspan="8" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Carregando telefones...</td></tr>');
        $tfoot.empty();

        $.ajax({
            url: '{{ route("telecom.gestao-registros.listar-tratamento-telefone") }}',
            type: 'GET',
            data: {
                id_empresa: filtro.id_empresa || '',
                id_operadora: filtro.id_operadora || '',
                data_vencimento: filtro.data_vencimento || ''
            },
            success: function(response) {
                if (response.success && response.dados) {
                    renderizarConsultaProcessarTelefone(response.dados);
                } else {
                    $tbody.html('<tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i>Nenhum telefone encontrado.</td></tr>');
                }
            },
            error: function() {
                $tbody.html('<tr><td colspan="8" class="text-center text-danger py-4">Erro ao carregar o agrupamento por telefone.</td></tr>');
            }
        });
    }

    function renderizarConsultaProcessarTelefone(dados) {
        var $tbody = $('#tbody-processar');
        var $tfoot = $('#tfoot-processar');
        $tbody.empty();
        $tfoot.empty();

        if (!dados || dados.length === 0) {
            $tbody.html('<tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i>Nenhum telefone encontrado.</td></tr>');
            return;
        }

        var grupos = {};
        var ordemEmpresas = [];
        var totalOper = 0;
        var totalEmpr = 0;
        var totalReceita = 0;

        dados.forEach(function(item) {
            var empresaId = item.id_empresa || 0;
            var chave = empresaId + '|' + (item.empresa || 'N/A');
            if (!grupos[chave]) {
                grupos[chave] = {
                    id_empresa: empresaId,
                    empresa: item.empresa || 'N/A',
                    valor_total: 0,
                    valor_empresa_total: 0,
                    receita: 0,
                    detalhes: []
                };
                ordemEmpresas.push(chave);
            }
            grupos[chave].valor_total += parseFloat(item.valor_total || 0);
            grupos[chave].valor_empresa_total += parseFloat(item.valor_empresa_total || 0);
            grupos[chave].receita += parseFloat(item.receita || 0);
            grupos[chave].detalhes.push(item);

            totalOper += parseFloat(item.valor_total || 0);
            totalEmpr += parseFloat(item.valor_empresa_total || 0);
            totalReceita += parseFloat(item.receita || 0);
        });

        ordemEmpresas.sort(function(a, b) {
            return grupos[a].empresa.localeCompare(grupos[b].empresa, 'pt-BR');
        });

        ordemEmpresas.forEach(function(chave) {
            var grupo = grupos[chave];
            $tbody.append(
                '<tr class="linha-empresa-resumo-tel" data-empresa-id="' + grupo.id_empresa + '" ' +
                    'style="cursor:pointer;font-weight:600;background:rgba(255,255,255,0.06);" ' +
                    'title="Clique para expandir ou recolher os telefones">' +
                    '<td style="padding:8px;" colspan="5">' +
                        '<i class="fas fa-chevron-down me-2 icone-expandir-tel"></i>' +
                        grupo.empresa +
                        ' <small class="text-muted ml-2">(subtotal)</small>' +
                    '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(grupo.valor_total) + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(grupo.valor_empresa_total) + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(grupo.receita) + '</td>' +
                '</tr>'
            );

            grupo.detalhes.forEach(function(item) {
                var vencimentoIso = item.data_vencimento || '';
                $tbody.append(
                    '<tr class="linha-empresa-detalhe-tel" data-empresa-id="' + grupo.id_empresa + '" style="background:rgba(255,255,255,0.02);">' +
                        '<td style="padding:6px 8px 6px 28px;color:#9fb3c8;">' + (item.empresa || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' + (item.operadora || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' + formatarDataHistorico(vencimentoIso) + '</td>' +
                        '<td style="padding:6px 8px;">' + (item.conta || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' +
                            '<a href="#" class="telefone-consulta-proc" ' +
                                'data-id-empresa="' + (item.id_empresa || '') + '" ' +
                                'data-id-operadora="' + (item.id_operadora || '') + '" ' +
                                'data-id-conta="' + (item.id_conta || '') + '" ' +
                                'data-vencimento="' + vencimentoIso + '" ' +
                                'data-telefone="' + String(item.telefone || '').replace(/"/g, '&quot;') + '" ' +
                                'data-empresa="' + String(item.empresa || '').replace(/"/g, '&quot;') + '" ' +
                                'data-operadora="' + String(item.operadora || '').replace(/"/g, '&quot;') + '" ' +
                                'data-conta="' + String(item.conta || '').replace(/"/g, '&quot;') + '" ' +
                                'style="color:#7eb6ff;text-decoration:underline;cursor:pointer;" ' +
                                'title="Ver eventos do telefone">' +
                                (item.telefone || '-') +
                            '</a>' +
                        '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(item.valor_total) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(item.valor_empresa_total) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(item.receita) + '</td>' +
                    '</tr>'
                );
            });
        });

        $tfoot.html(
            '<tr style="font-weight:700;background:rgba(255,255,255,0.08);">' +
                '<td colspan="5" style="padding:8px;">Total Geral</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalOper) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalEmpr) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalReceita) + '</td>' +
            '</tr>'
        );

        $('#tabela-consulta-processar').off('click', '.linha-empresa-resumo-tel').on('click', '.linha-empresa-resumo-tel', function() {
            var empresaId = $(this).data('empresa-id');
            var $detalhes = $('#tabela-consulta-processar .linha-empresa-detalhe-tel[data-empresa-id="' + empresaId + '"]');
            var $icone = $(this).find('.icone-expandir-tel');
            var recolhido = $(this).hasClass('recolhido');

            if (recolhido) {
                $detalhes.removeClass('d-none');
                $(this).removeClass('recolhido');
                $icone.removeClass('fa-chevron-right').addClass('fa-chevron-down');
            } else {
                $detalhes.addClass('d-none');
                $(this).addClass('recolhido');
                $icone.removeClass('fa-chevron-down').addClass('fa-chevron-right');
            }
        });

        $('#tabela-consulta-processar').off('click', '.telefone-consulta-proc').on('click', '.telefone-consulta-proc', function(e) {
            e.preventDefault();
            e.stopPropagation();
            carregarConsultaProcessarEvento({
                id_empresa: $(this).attr('data-id-empresa'),
                id_operadora: $(this).attr('data-id-operadora'),
                id_conta: $(this).attr('data-id-conta'),
                data_vencimento: $(this).attr('data-vencimento'),
                telefone: $(this).attr('data-telefone'),
                empresa: $(this).attr('data-empresa'),
                operadora: $(this).attr('data-operadora'),
                conta: $(this).attr('data-conta')
            });
        });
    }

    function carregarConsultaProcessarEvento(filtro) {
        var $tbody = $('#tbody-processar');
        var $tfoot = $('#tfoot-processar');
        consultaProcessarContexto.nivel = 'evento';
        consultaProcessarContexto.eventoFiltro = filtro;
        definirCabecalhoConsultaProcessar('evento');
        $('#barra-voltar-consulta-processar').removeClass('d-none');
        $('#btn-voltar-consulta-processar').html('<i class="fas fa-arrow-left me-1"></i> Voltar ao agrupamento por telefone');
        $('#titulo-consulta-telefone-processar').text(
            (filtro.conta || '') + ' · ' + (filtro.telefone || '') + ' · ' + formatarDataHistorico(filtro.data_vencimento)
        );
        $tbody.html('<tr><td colspan="8" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Carregando eventos...</td></tr>');
        $tfoot.empty();

        $.ajax({
            url: '{{ route("telecom.gestao-registros.listar-tratamento-evento") }}',
            type: 'GET',
            data: {
                id_empresa: filtro.id_empresa || '',
                id_operadora: filtro.id_operadora || '',
                id_conta: filtro.id_conta || '',
                data_vencimento: filtro.data_vencimento || '',
                telefone: filtro.telefone || ''
            },
            success: function(response) {
                if (response.success && response.dados) {
                    renderizarConsultaProcessarEvento(response.dados, filtro);
                } else {
                    $tbody.html('<tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i>Nenhum evento encontrado.</td></tr>');
                }
            },
            error: function() {
                $tbody.html('<tr><td colspan="8" class="text-center text-danger py-4">Erro ao carregar os eventos.</td></tr>');
            }
        });
    }

    function renderizarConsultaProcessarEvento(dados, filtro) {
        var $tbody = $('#tbody-processar');
        var $tfoot = $('#tfoot-processar');
        $tbody.empty();
        $tfoot.empty();

        if (!dados || dados.length === 0) {
            $tbody.html('<tr><td colspan="8" class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i>Nenhum evento encontrado.</td></tr>');
            return;
        }

        var totalOper = 0;
        var totalEmpr = 0;
        var totalReceita = 0;

        dados.forEach(function(item) {
            var ve = String(item.ve) === '1' ? '1' : '2';
            var valorOper = parseFloat(item.valor_total || 0);
            var valorEmprOriginal = parseFloat(item.valor_empresa_bruto || item.valor_empresa_total || 0);
            var valorEmpr = ve === '1' ? valorEmprOriginal : 0;
            var receita = valorEmpr - valorOper;
            totalOper += valorOper;
            totalEmpr += valorEmpr;
            totalReceita += receita;

            $tbody.append(
                '<tr class="linha-evento-consulta-proc">' +
                    '<td style="padding:6px 8px;">' + (item.empresa || 'N/A') + '</td>' +
                    '<td style="padding:6px 8px;">' + (item.operadora || 'N/A') + '</td>' +
                    '<td style="padding:6px 8px;">' + formatarDataHistorico(item.data_vencimento) + '</td>' +
                    '<td style="padding:6px 8px;">' + (item.evento || 'N/A') + '</td>' +
                    '<td style="padding:6px 8px;text-align:center;">' +
                        '<select class="form-control form-control-sm select-ve-evento" style="font-size:11px;width:90px;display:inline-block;" ' +
                            'data-id-empresa="' + (item.id_empresa || '') + '" ' +
                            'data-id-operadora="' + (item.id_operadora || '') + '" ' +
                            'data-id-conta="' + (item.id_conta || '') + '" ' +
                            'data-vencimento="' + (item.data_vencimento || '') + '" ' +
                            'data-telefone="' + String(item.telefone || '').replace(/"/g, '&quot;') + '" ' +
                            'data-evento="' + String(item.evento || '').replace(/"/g, '&quot;') + '" ' +
                            'data-valor-oper="' + valorOper + '" ' +
                            'data-valor-empr-original="' + valorEmprOriginal + '" ' +
                            'data-ve="' + ve + '">' +
                            '<option value="1"' + (ve === '1' ? ' selected' : '') + '>Sim</option>' +
                            '<option value="2"' + (ve === '2' ? ' selected' : '') + '>Não</option>' +
                        '</select>' +
                    '</td>' +
                    '<td class="cel-valor-oper" style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(valorOper) + '</td>' +
                    '<td class="cel-valor-empr" style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(valorEmpr) + '</td>' +
                    '<td class="cel-receita" style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(receita) + '</td>' +
                    '<td style="padding:6px 8px;text-align:center;">' +
                        '<button type="button" class="btn btn-danger btn-xs btn-excluir-evento-proc" style="font-size:10px;padding:2px 6px;" ' +
                            'title="Excluir registro" ' +
                            'data-id-empresa="' + (item.id_empresa || '') + '" ' +
                            'data-id-operadora="' + (item.id_operadora || '') + '" ' +
                            'data-id-conta="' + (item.id_conta || '') + '" ' +
                            'data-vencimento="' + (item.data_vencimento || '') + '" ' +
                            'data-telefone="' + String(item.telefone || '').replace(/"/g, '&quot;') + '" ' +
                            'data-evento="' + String(item.evento || '').replace(/"/g, '&quot;') + '">' +
                            '<i class="fas fa-trash"></i> Excluir' +
                        '</button>' +
                    '</td>' +
                '</tr>'
            );
        });

        $tfoot.html(
            '<tr style="font-weight:700;background:rgba(255,255,255,0.08);">' +
                '<td colspan="5" style="padding:8px;">Total Geral</td>' +
                '<td class="total-valor-oper" style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalOper) + '</td>' +
                '<td class="total-valor-empr" style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalEmpr) + '</td>' +
                '<td class="total-receita" style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalReceita) + '</td>' +
                '<td></td>' +
            '</tr>'
        );

        $('#tabela-consulta-processar').off('change', '.select-ve-evento').on('change', '.select-ve-evento', function() {
            atualizarVeEventoConsulta($(this));
        });
        $('#tabela-consulta-processar').off('click', '.btn-excluir-evento-proc').on('click', '.btn-excluir-evento-proc', function() {
            excluirEventoConsulta($(this));
        });
    }

    function atualizarTotaisConsultaEvento() {
        var totalOper = 0;
        var totalEmpr = 0;
        var totalReceita = 0;
        $('#tabela-consulta-processar .linha-evento-consulta-proc').each(function() {
            var $sel = $(this).find('.select-ve-evento');
            var valorOper = parseFloat($sel.attr('data-valor-oper') || 0);
            var valorEmprOriginal = parseFloat($sel.attr('data-valor-empr-original') || 0);
            var ve = $sel.val();
            var valorEmpr = ve === '1' ? valorEmprOriginal : 0;
            var receita = valorEmpr - valorOper;
            totalOper += valorOper;
            totalEmpr += valorEmpr;
            totalReceita += receita;
            $(this).find('.cel-valor-empr').text(formatarMoedaHistorico(valorEmpr));
            $(this).find('.cel-receita').text(formatarMoedaHistorico(receita));
        });
        $('#tabela-consulta-processar .total-valor-oper').text(formatarMoedaHistorico(totalOper));
        $('#tabela-consulta-processar .total-valor-empr').text(formatarMoedaHistorico(totalEmpr));
        $('#tabela-consulta-processar .total-receita').text(formatarMoedaHistorico(totalReceita));
    }

    function atualizarVeEventoConsulta($select) {
        var veAnterior = $select.attr('data-ve') || '1';
        var veNovo = $select.val();
        $select.prop('disabled', true);

        $.ajax({
            url: '{{ route("telecom.gestao-registros.atualizar-ve-evento") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                ve: veNovo,
                telefone: $select.attr('data-telefone'),
                evento: $select.attr('data-evento'),
                data_vencimento: $select.attr('data-vencimento'),
                id_empresa: $select.attr('data-id-empresa'),
                id_operadora: $select.attr('data-id-operadora'),
                id_conta: $select.attr('data-id-conta')
            },
            success: function(response) {
                $select.prop('disabled', false);
                if (!response.success) {
                    $select.val(veAnterior);
                    alert(response.message || 'Não foi possível atualizar o faturamento.');
                    return;
                }
                $select.attr('data-ve', veNovo);
                atualizarTotaisConsultaEvento();
            },
            error: function() {
                $select.prop('disabled', false);
                $select.val(veAnterior);
                alert('Erro ao atualizar o faturamento.');
            }
        });
    }

    function excluirEventoConsulta($botao) {
        var evento = $botao.attr('data-evento') || '';
        var telefone = $botao.attr('data-telefone') || '';
        var vencimento = formatarDataHistorico($botao.attr('data-vencimento') || '');
        var mensagem = 'Deseja realmente excluir este registro?\n\n' +
            'Evento: ' + evento + '\n' +
            'Telefone: ' + telefone + '\n' +
            'Vencimento: ' + vencimento + '\n\n' +
            'Esta ação não poderá ser desfeita.';

        if (!confirm(mensagem)) {
            return;
        }

        $botao.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');

        $.ajax({
            url: '{{ route("telecom.gestao-registros.excluir-evento") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                telefone: telefone,
                evento: evento,
                data_vencimento: $botao.attr('data-vencimento'),
                id_empresa: $botao.attr('data-id-empresa'),
                id_operadora: $botao.attr('data-id-operadora'),
                id_conta: $botao.attr('data-id-conta')
            },
            success: function(response) {
                if (!response.success) {
                    $botao.prop('disabled', false).html('<i class="fas fa-trash"></i> Excluir');
                    alert(response.message || 'Não foi possível excluir o registro.');
                    return;
                }
                if (consultaProcessarContexto.eventoFiltro) {
                    carregarConsultaProcessarEvento(consultaProcessarContexto.eventoFiltro);
                } else {
                    $botao.closest('tr').remove();
                    atualizarTotaisConsultaEvento();
                }
            },
            error: function() {
                $botao.prop('disabled', false).html('<i class="fas fa-trash"></i> Excluir');
                alert('Erro ao excluir o registro.');
            }
        });
    }


    function obterFiltrosProcessar() {
        return {
            _token: '{{ csrf_token() }}',
            telefone: $('#filtro-telefone-processar').val() || '',
            colaborador: $('#filtro-colaborador-processar').val() || '',
            conta: $('#filtro-conta-processar').val() || '',
            cc1: $('#filtro-cc1-processar').val() || ''
        };
    }

    function descricaoFiltrosProcessar() {
        var partes = [];
        var telefone = $.trim($('#filtro-telefone-processar').val() || '');
        var colaborador = $('#filtro-colaborador-processar').val();
        var conta = $('#filtro-conta-processar').val();
        var cc1 = $('#filtro-cc1-processar').val();
        if (telefone) {
            partes.push('Telefone: ' + telefone);
        }
        if (colaborador) {
            partes.push('Colaborador: ' + $.trim($('#filtro-colaborador-processar option:selected').text() || colaborador));
        }
        if (conta) {
            partes.push('Conta: ' + $.trim($('#filtro-conta-processar option:selected').text() || conta));
        }
        if (cc1) {
            partes.push('CC1: ' + $.trim($('#filtro-cc1-processar option:selected').text() || cc1));
        }
        return partes.length ? partes.join(' | ') : 'Todos os registros da consulta';
    }

    function executarComProgresso(opcoesUi, ajaxOpcoes, aoConcluir, aoErro, aoFinalizar) {
        var exec = (window.ProgressoOperacao && typeof window.ProgressoOperacao.executar === 'function')
            ? window.ProgressoOperacao.executar($.extend({}, opcoesUi, { ajax: ajaxOpcoes }))
            : $.ajax(ajaxOpcoes);
        return exec
            .done(function(response) {
                if (typeof aoConcluir === 'function') {
                    aoConcluir(response);
                }
            })
            .fail(function(xhr) {
                if (typeof aoErro === 'function') {
                    aoErro(xhr);
                }
            })
            .always(function() {
                if (typeof aoFinalizar === 'function') {
                    aoFinalizar();
                }
            });
    }

    function executarProcessamento() {
        console.log('Executando processamento...');
        var tipoProcessamento = $('#filtro-tipo-processamento').val();
        
        if (!tipoProcessamento) {
            alert('⚠️ Por favor, selecione o Tipo de Processamento (Em Reais, Em % ou Revisar Conta).');
            return;
        }
        
        if (tipoProcessamento === 'reais') {
            processarPlanosContratados();
        } else if (tipoProcessamento === 'percentual') {
            processarPlanosPercentual();
        } else if (tipoProcessamento === 'revisar_conta') {
            processarRevisarConta();
        }
    }

    function processarPlanosContratados() {
        console.log('Iniciando processamento de planos contratados...');
        
        if (!confirm('Tem certeza que deseja processar os planos contratados?\n\nEsta ação remove e reinsere os registros de plano (tipo_processamento=1) no tratamento, aplicando o valor do plano em Valor Empresa.')) {
            return;
        }
        
        $('#btn-processar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Aplicando...');
        executarComProgresso({
            titulo: 'Processamento em andamento',
            icone: 'fas fa-cogs',
            headerClass: 'bg-success text-white',
            nomeLabel: 'Operação',
            nome: 'Processar conta (Em Reais)',
            infoLabel: 'Escopo',
            info: descricaoFiltrosProcessar(),
            estimado: 28,
            sucesso: 'Processamento da conta concluído.',
            status: [
                'Preparando processamento da conta...',
                'Removendo e reinserindo planos contratados...',
                'Atualizando Valor Empresa...',
                'Finalizando processamento...'
            ]
        }, {
            url: '{{ route("tratar-telecom.processar-planos-contratados") }}',
            type: 'POST',
            timeout: 0,
            data: obterFiltrosProcessar()
        }, function(response) {
            if (response.success) {
                alert('Processamento concluído com sucesso!\n' +
                      'Registros removidos: ' + (response.quantidade_removida || 0) + '\n' +
                      'Registros inseridos: ' + (response.quantidade_inserida || 0) + '\n' +
                      'VE atualizados: ' + (response.quantidade_ve_atualizada || 0) + '\n' +
                      'Valor empresa (ve=2) zerados: ' + (response.quantidade_valor_empresa_atualizada || 0));
                filtrarDadosProcessar();
            } else {
                alert('Erro no processamento: ' + (response.message || 'Falha desconhecida'));
            }
        }, function(xhr) {
            var msg = 'Erro ao processar planos contratados.';
            try {
                var json = JSON.parse(xhr.responseText);
                if (json && json.message) msg = json.message;
            } catch (e) {}
            alert(msg);
        }, function() {
            $('#btn-processar').prop('disabled', false).html('<i class="fas fa-play"></i> Processar');
        });
    }

    function processarPlanosPercentual() {
        console.log('Iniciando processamento de planos com percentual...');
        
        if (!confirm('Tem certeza que deseja aplicar 1% sobre o campo VALOR e salvar o resultado em VALOR_EMPRESA?\n\nFórmula: valor_empresa = valor + (valor * 1%)')) {
            return;
        }
        
        $('#btn-processar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Aplicando...');
        executarComProgresso({
            titulo: 'Processamento em andamento',
            icone: 'fas fa-cogs',
            headerClass: 'bg-success text-white',
            nomeLabel: 'Operação',
            nome: 'Processar conta (Em Percentual)',
            infoLabel: 'Escopo',
            info: descricaoFiltrosProcessar(),
            estimado: 22,
            sucesso: 'Processamento percentual concluído.',
            status: [
                'Preparando cálculo percentual...',
                'Aplicando 1% sobre o valor...',
                'Gravando Valor Empresa...',
                'Finalizando processamento...'
            ]
        }, {
            url: '{{ route("tratar-telecom.processar-planos-percentual") }}',
            type: 'POST',
            timeout: 0,
            data: obterFiltrosProcessar()
        }, function(response) {
            if (response.success) {
                alert(response.message);
                filtrarDadosProcessar();
            } else {
                alert('Erro no processamento: ' + (response.message || 'Falha desconhecida'));
            }
        }, function() {
            alert('Erro ao processar percentual. Tente novamente.');
        }, function() {
            $('#btn-processar').prop('disabled', false).html('<i class="fas fa-play"></i> Processar');
        });
    }

    function processarRevisarConta() {
        console.log('Iniciando revisão de conta...');
        
        if (!confirm('Tem certeza que deseja revisar as contas?\n\nEsta ação irá atualizar os campos seção, ve e pf na tabela de importação com base nos registros da tabela de tipo de evento.')) {
            return;
        }
        
        $('#btn-processar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Revisando...');
        executarComProgresso({
            titulo: 'Processamento em andamento',
            icone: 'fas fa-cogs',
            headerClass: 'bg-success text-white',
            nomeLabel: 'Operação',
            nome: 'Revisar conta',
            infoLabel: 'Escopo',
            info: descricaoFiltrosProcessar(),
            estimado: 20,
            sucesso: 'Revisão da conta concluída.',
            status: [
                'Preparando revisão da conta...',
                'Lendo tipos de evento...',
                'Atualizando seção, VE e PF...',
                'Finalizando revisão...'
            ]
        }, {
            url: '{{ route("tratar-telecom.processar-revisar-conta") }}',
            type: 'POST',
            timeout: 0,
            data: obterFiltrosProcessar()
        }, function(response) {
            if (response.success) {
                alert('Revisão concluída com sucesso!\n' +
                      'Registros atualizados: ' + (response.quantidade_atualizada || 0));
                filtrarDadosProcessar();
            } else {
                alert('Erro na revisão: ' + (response.message || 'Falha desconhecida'));
            }
        }, function() {
            alert('Erro ao revisar contas. Tente novamente.');
        }, function() {
            $('#btn-processar').prop('disabled', false).html('<i class="fas fa-play"></i> Processar');
        });
    }

    function limparFiltrosProcessar() {
        console.log('Limpando filtros de processar...');
        $('#filtro-telefone-processar').val('');
        $('#filtro-colaborador-processar').val('');
        $('#filtro-conta-processar').val('');
        $('#filtro-cc1-processar').val('');
        $('#filtro-tipo-processamento').val('');
        $('#filtro-vencimento-inicio-processar').val('');
        $('#filtro-vencimento-fim-processar').val('');
        filtrarDadosProcessar(); // Recarregar lista com filtros limpos
    }

    // Funções da aba Analisar
    var graficosAnalisarInstancias = {};
    var dadosAnalisarCache = [];
    var totaisAnalisarCache = {};
    var tipoGraficoAnalisarAtivo = 'evolucao';
    var graficoEvolucaoAnalisar = null;
    var ultimoResultadoEvolucaoAnalisar = null;
    var contasEvolucaoAnalisar = {!! json_encode(collect($contas ?? [])->map(function ($c) {
        return ['id' => $c->id, 'nome' => $c->nome_conta, 'id_empresa' => $c->id_empresa];
    })->values()) !!};
    var coresGraficosAnalisar = ['#17a2b8', '#ffc107', '#dc3545', '#6f42c1', '#28a745', '#fd7e14', '#007bff', '#20c997', '#e83e8c', '#6c757d'];
    var fonteLegendaGraficoAnalisar = 7;
    var fonteTickGraficoAnalisar = 7;
    var fonteDataLabelGraficoAnalisar = 7;
    var fonteDataLabelBarraGraficoAnalisar = 8;
    var fonteTooltipGraficoAnalisar = 8;

    function formatarNumeroAnalisar(valor, casas) {
        return (parseFloat(valor) || 0).toFixed(casas == null ? 2 : casas).replace('.', ',');
    }

    function valorNumericoGraficoAnalisar(context) {
        var parsed = context.parsed;
        if (parsed === undefined || parsed === null) {
            return parseFloat(context.raw) || 0;
        }
        if (typeof parsed === 'number' && !isNaN(parsed)) {
            return parsed;
        }
        if (parsed.y !== undefined && parsed.y !== null && !isNaN(parsed.y)) {
            return parseFloat(parsed.y);
        }
        if (parsed.x !== undefined && parsed.x !== null && !isNaN(parsed.x)) {
            return parseFloat(parsed.x);
        }
        return parseFloat(context.raw) || 0;
    }

    function formatarMoedaGraficoAnalisar(valor) {
        return 'R$ ' + formatarNumeroAnalisar(valor);
    }

    function formatarGbGraficoAnalisar(valor) {
        return formatarNumeroAnalisar(valor) + ' GB';
    }

    function formatarMbGraficoAnalisar(valor) {
        return formatarNumeroAnalisar(valor) + ' MB';
    }

    function opcoesDataLabelsAnalisar(formatador, extras) {
        var config = {
            display: function(context) {
                return valorNumericoGraficoAnalisar(context) > 0;
            },
            color: '#212529',
            font: { weight: 'bold', size: fonteDataLabelGraficoAnalisar },
            clamp: true,
            formatter: function(value, context) {
                return formatador(valorNumericoGraficoAnalisar(context));
            }
        };

        if (extras) {
            Object.keys(extras).forEach(function(chave) {
                config[chave] = extras[chave];
            });
        }

        return config;
    }

    function opcoesDataLabelsBarraIdentificadaAnalisar(identificadores, formatador) {
        return {
            display: function(context) {
                return valorNumericoGraficoAnalisar(context) > 0;
            },
            anchor: 'end',
            align: 'end',
            offset: 4,
            clamp: false,
            color: '#ffffff',
            backgroundColor: 'rgba(33, 37, 41, 0.88)',
            borderRadius: 4,
            padding: { top: 3, bottom: 3, left: 5, right: 5 },
            font: { weight: 'bold', size: fonteDataLabelBarraGraficoAnalisar },
            formatter: function(value, context) {
                var indice = context.dataIndex;
                var identificador = (identificadores && identificadores[indice]) ? String(identificadores[indice]) : '';
                var valorFormatado = formatador(valorNumericoGraficoAnalisar(context));
                return identificador ? (identificador + '  |  ' + valorFormatado) : valorFormatado;
            }
        };
    }

    function opcoesTooltipAnalisar(formatador) {
        return {
            titleFont: { size: fonteTooltipGraficoAnalisar },
            bodyFont: { size: fonteTooltipGraficoAnalisar },
            callbacks: {
                label: function(context) {
                    var textoBase = context.label || context.dataset.label || '';
                    if (textoBase.indexOf(' — ') !== -1) {
                        return textoBase;
                    }
                    var valorFormatado = formatador(valorNumericoGraficoAnalisar(context));
                    return textoBase ? (textoBase + ': ' + valorFormatado) : valorFormatado;
                }
            }
        };
    }

    function agruparTotaisPorContaAnalisar(dados) {
        var mapa = {};
        (dados || []).forEach(function(item) {
            var conta = item.nome_conta || 'Sem conta';
            if (!mapa[conta]) {
                mapa[conta] = { valor: 0, dados_mb: 0 };
            }
            mapa[conta].valor += parseFloat(item.valor_operadora || 0);
            mapa[conta].dados_mb += parseFloat(item.dados_mb || 0);
        });
        return mapa;
    }

    function agruparTotaisPorTelefoneAnalisar(dados, limite) {
        var mapa = {};
        (dados || []).forEach(function(item) {
            var telefone = item.telefone || 'Sem telefone';
            if (!mapa[telefone]) {
                mapa[telefone] = { valor: 0, dados_mb: 0 };
            }
            mapa[telefone].valor += parseFloat(item.valor_operadora || 0);
            mapa[telefone].dados_mb += parseFloat(item.dados_mb || 0);
        });

        return Object.keys(mapa).map(function(telefone) {
            return {
                telefone: telefone,
                valor: mapa[telefone].valor,
                dados_mb: mapa[telefone].dados_mb
            };
        }).sort(function(a, b) {
            return b.valor - a.valor;
        }).slice(0, limite || 10);
    }

    function destruirGraficoAnalisar(idCanvas) {
        if (graficosAnalisarInstancias[idCanvas]) {
            graficosAnalisarInstancias[idCanvas].destroy();
            delete graficosAnalisarInstancias[idCanvas];
        }
    }

    function destruirTodosGraficosAnalisar() {
        Object.keys(graficosAnalisarInstancias).forEach(function(idCanvas) {
            destruirGraficoAnalisar(idCanvas);
        });
    }

    function criarGraficoAnalisar(idCanvas, config) {
        var canvas = document.getElementById(idCanvas);
        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }

        destruirGraficoAnalisar(idCanvas);
        graficosAnalisarInstancias[idCanvas] = new Chart(canvas.getContext('2d'), config);
        return graficosAnalisarInstancias[idCanvas];
    }

    function obterTotaisAnalisarResposta(response) {
        response = response || {};
        return {
            total_contratado_reais: parseFloat(response.total_contratado_reais || 0),
            total_excedente_reais: parseFloat(response.total_excedente_reais || 0),
            total_gb_contratado: parseFloat(response.total_gb_contratado || 0),
            total_gb_bonus: parseFloat(response.total_gb_bonus || 0),
            total_gb_pct_int: parseFloat(response.total_gb_pct_int || 0),
            total_gb_consumo: parseFloat(response.total_gb_consumo || 0),
            total_gb_consumo_gb: parseFloat(response.total_gb_consumo_gb || 0),
            total_duracao: response.total_duracao || '00:00:00'
        };
    }

    function alternarPainelGraficoAnalisar(tipo) {
        if (tipo === 'evolucao') {
            $('#painel-evolucao-analisar').show();
            $('#painel-grafico-visao-geral').hide();
            $('#painel-grafico-unico').hide();
            $('#mensagem-graficos-analisar').hide();
        } else if (tipo === 'visao-geral') {
            $('#painel-evolucao-analisar').hide();
            $('#painel-grafico-visao-geral').show();
            $('#painel-grafico-unico').hide();
        } else {
            $('#painel-evolucao-analisar').hide();
            $('#painel-grafico-visao-geral').hide();
            $('#painel-grafico-unico').show();
        }
    }

    function renderizarGraficoValoresReaisAnalisar(idCanvas, totais, tipo) {
        var contratado = totais.total_contratado_reais || 0;
        var excedente = totais.total_excedente_reais || 0;
        var labelsBase = ['Contratado R$', 'Excedente R$'];
        var valores = [contratado, excedente];
        var labelsComValor = labelsBase.map(function(label, indice) {
            return label + ' — ' + formatarMoedaGraficoAnalisar(valores[indice]);
        });

        return criarGraficoAnalisar(idCanvas, {
            type: tipo || 'doughnut',
            data: {
                labels: labelsComValor,
                datasets: [{
                    data: valores,
                    backgroundColor: ['#ffc107', '#dc3545'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'bottom', labels: { font: { size: fonteLegendaGraficoAnalisar }, boxWidth: 10, padding: 6 } },
                    tooltip: opcoesTooltipAnalisar(formatarMoedaGraficoAnalisar),
                    datalabels: opcoesDataLabelsAnalisar(formatarMoedaGraficoAnalisar, {
                        color: '#fff',
                        anchor: 'center',
                        align: 'center'
                    })
                }
            }
        });
    }

    function renderizarGraficoFranquiasGbAnalisar(idCanvas, totais, tipo) {
        var valoresGb = [
            totais.total_gb_contratado || 0,
            totais.total_gb_bonus || 0,
            totais.total_gb_pct_int || 0
        ];
        var labelsGb = ['Contratado GB', 'Bônus GB', 'PCT INT GB'].map(function(label, indice) {
            return label + ' — ' + formatarGbGraficoAnalisar(valoresGb[indice]);
        });

        return criarGraficoAnalisar(idCanvas, {
            type: tipo || 'bar',
            data: {
                labels: labelsGb,
                datasets: [{
                    label: 'GB',
                    data: valoresGb,
                    backgroundColor: ['#17a2b8', '#28a745', '#6f42c1'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false },
                    tooltip: opcoesTooltipAnalisar(formatarGbGraficoAnalisar),
                    datalabels: opcoesDataLabelsAnalisar(formatarGbGraficoAnalisar, {
                        anchor: 'end',
                        align: 'end',
                        offset: 2
                    })
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { font: { size: fonteTickGraficoAnalisar } }
                    },
                    x: {
                        ticks: { font: { size: fonteTickGraficoAnalisar } }
                    }
                }
            }
        });
    }

    function renderizarGraficoConsumoDadosAnalisar(idCanvas, totais, tipo) {
        var valoresConsumo = [
            totais.total_gb_consumo || 0,
            totais.total_gb_consumo_gb || 0
        ];
        var labelsConsumo = ['Consumo MB', 'Consumo GB'].map(function(label, indice) {
            if (label.indexOf('MB') !== -1) {
                return label + ' — ' + formatarMbGraficoAnalisar(valoresConsumo[indice]);
            }
            return label + ' — ' + formatarGbGraficoAnalisar(valoresConsumo[indice]);
        });

        return criarGraficoAnalisar(idCanvas, {
            type: tipo || 'bar',
            data: {
                labels: labelsConsumo,
                datasets: [{
                    label: 'Consumo',
                    data: valoresConsumo,
                    backgroundColor: ['#007bff', '#20c997'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                var indice = context.dataIndex;
                                var formatador = indice === 0 ? formatarMbGraficoAnalisar : formatarGbGraficoAnalisar;
                                return (context.label || 'Consumo') + ': ' + formatador(valorNumericoGraficoAnalisar(context));
                            }
                        }
                    },
                    datalabels: {
                        display: function(context) {
                            return valorNumericoGraficoAnalisar(context) > 0;
                        },
                        color: '#212529',
                        font: { weight: 'bold', size: fonteDataLabelGraficoAnalisar },
                        anchor: 'end',
                        align: 'end',
                        offset: 2,
                        formatter: function(value, context) {
                            if (context.dataIndex === 0) {
                                return formatarMbGraficoAnalisar(valorNumericoGraficoAnalisar(context));
                            }
                            return formatarGbGraficoAnalisar(valorNumericoGraficoAnalisar(context));
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { font: { size: fonteTickGraficoAnalisar } }
                    },
                    x: {
                        ticks: { font: { size: fonteTickGraficoAnalisar } }
                    }
                }
            }
        });
    }

    function renderizarGraficoPorContaAnalisar(idCanvas, dados, metrica) {
        var mapa = agruparTotaisPorContaAnalisar(dados);
        var contas = Object.keys(mapa);
        var valores = contas.map(function(conta) {
            return metrica === 'dados_mb' ? mapa[conta].dados_mb : mapa[conta].valor;
        });
        var formatador = metrica === 'dados_mb' ? formatarMbGraficoAnalisar : formatarMoedaGraficoAnalisar;
        var eixoHorizontal = contas.length > 6;

        return criarGraficoAnalisar(idCanvas, {
            type: 'bar',
            data: {
                labels: contas,
                datasets: [{
                    label: metrica === 'dados_mb' ? 'Dados (MB)' : 'Valor (R$)',
                    data: valores,
                    backgroundColor: coresGraficosAnalisar.slice(0, contas.length),
                    borderWidth: 1,
                    barThickness: eixoHorizontal ? 14 : undefined,
                    maxBarThickness: 22
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                indexAxis: eixoHorizontal ? 'y' : 'x',
                layout: { padding: { right: 28 } },
                plugins: {
                    legend: { display: false },
                    tooltip: opcoesTooltipAnalisar(formatador),
                    datalabels: opcoesDataLabelsBarraIdentificadaAnalisar(contas, formatador)
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: { size: fonteTickGraficoAnalisar, weight: 'bold' },
                            autoSkip: false,
                            color: '#212529'
                        },
                        grid: { display: false }
                    },
                    x: {
                        beginAtZero: true,
                        ticks: { font: { size: fonteTickGraficoAnalisar } },
                        grid: { color: 'rgba(0,0,0,0.06)' }
                    }
                }
            }
        });
    }

    function renderizarGraficoPorTelefoneAnalisar(idCanvas, dados, metrica) {
        var lista = agruparTotaisPorTelefoneAnalisar(dados, 10);
        var telefones = lista.map(function(item) { return item.telefone; });
        var valores = lista.map(function(item) {
            return metrica === 'dados_mb' ? item.dados_mb : item.valor;
        });
        var formatador = metrica === 'dados_mb' ? formatarMbGraficoAnalisar : formatarMoedaGraficoAnalisar;

        return criarGraficoAnalisar(idCanvas, {
            type: 'bar',
            data: {
                labels: telefones,
                datasets: [{
                    label: metrica === 'dados_mb' ? 'Dados (MB)' : 'Valor (R$)',
                    data: valores,
                    backgroundColor: '#17a2b8',
                    borderWidth: 1,
                    barThickness: 14,
                    maxBarThickness: 18
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                indexAxis: 'y',
                layout: { padding: { right: 40 } },
                plugins: {
                    legend: { display: false },
                    tooltip: opcoesTooltipAnalisar(formatador),
                    datalabels: opcoesDataLabelsBarraIdentificadaAnalisar(telefones, formatador)
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { font: { size: fonteTickGraficoAnalisar } },
                        grid: { color: 'rgba(0,0,0,0.06)' }
                    },
                    y: {
                        ticks: {
                            font: { size: fonteDataLabelBarraGraficoAnalisar, weight: 'bold' },
                            autoSkip: false,
                            color: '#212529'
                        },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    function renderizarGraficosAnalisarAtivos() {
        if (tipoGraficoAnalisarAtivo === 'evolucao') {
            alternarPainelGraficoAnalisar('evolucao');
            return;
        }

        if (!dadosAnalisarCache.length && !((totaisAnalisarCache.total_contratado_reais || 0) + (totaisAnalisarCache.total_excedente_reais || 0))) {
            $('#mensagem-graficos-analisar').show();
            $('#painel-evolucao-analisar').hide();
            $('#painel-grafico-visao-geral').hide();
            $('#painel-grafico-unico').hide();
            destruirTodosGraficosAnalisar();
            return;
        }

        $('#mensagem-graficos-analisar').hide();
        alternarPainelGraficoAnalisar(tipoGraficoAnalisarAtivo);

        if (tipoGraficoAnalisarAtivo === 'visao-geral') {
            renderizarGraficoValoresReaisAnalisar('grafico-analisar-reais', totaisAnalisarCache, 'doughnut');
            renderizarGraficoFranquiasGbAnalisar('grafico-analisar-gb', totaisAnalisarCache, 'bar');
            renderizarGraficoPorContaAnalisar('grafico-analisar-conta', dadosAnalisarCache, 'valor');
            renderizarGraficoPorTelefoneAnalisar('grafico-analisar-telefone', dadosAnalisarCache, 'valor');
            return;
        }

        if (tipoGraficoAnalisarAtivo === 'valores-reais') {
            $('#titulo-grafico-analisar-principal').html('<i class="fas fa-money-bill-wave me-1"></i>Distribuição de Valores em R$');
            renderizarGraficoValoresReaisAnalisar('grafico-analisar-principal', totaisAnalisarCache, 'pie');
        } else if (tipoGraficoAnalisarAtivo === 'franquias-gb') {
            $('#titulo-grafico-analisar-principal').html('<i class="fas fa-database me-1"></i>Franquias em GB');
            renderizarGraficoFranquiasGbAnalisar('grafico-analisar-principal', totaisAnalisarCache, 'bar');
        } else if (tipoGraficoAnalisarAtivo === 'consumo-dados') {
            $('#titulo-grafico-analisar-principal').html('<i class="fas fa-wifi me-1"></i>Consumo de Dados');
            renderizarGraficoConsumoDadosAnalisar('grafico-analisar-principal', totaisAnalisarCache, 'bar');
        } else if (tipoGraficoAnalisarAtivo === 'por-conta') {
            $('#titulo-grafico-analisar-principal').html('<i class="fas fa-file-invoice me-1"></i>Consumo por Conta');
            renderizarGraficoPorContaAnalisar('grafico-analisar-principal', dadosAnalisarCache, 'valor');
        } else if (tipoGraficoAnalisarAtivo === 'por-telefone') {
            $('#titulo-grafico-analisar-principal').html('<i class="fas fa-mobile-alt me-1"></i>Top 10 Telefones por Valor');
            renderizarGraficoPorTelefoneAnalisar('grafico-analisar-principal', dadosAnalisarCache, 'valor');
        }
    }

    function atualizarGraficosAnalisar(dados, response) {
        dadosAnalisarCache = dados || [];
        totaisAnalisarCache = obterTotaisAnalisarResposta(response);
        if (tipoGraficoAnalisarAtivo !== 'evolucao') {
            renderizarGraficosAnalisarAtivos();
        }
    }

    function resetarTelaAnalisar() {
        dadosAnalisarCache = [];
        totaisAnalisarCache = {};
        destruirTodosGraficosAnalisar();
        $('#mensagem-graficos-analisar').hide();
        $('#painel-grafico-visao-geral').hide();
        $('#painel-grafico-unico').hide();
        if (tipoGraficoAnalisarAtivo === 'evolucao') {
            $('#painel-evolucao-analisar').show();
        }
    }

    function aplicarRespostaAnalisar(response) {
        if (!response || !response.success) {
            $('#mensagem-graficos-analisar').show().html('<i class="fas fa-exclamation-circle me-1"></i>' + ((response && response.message) ? response.message : 'Erro ao carregar os gráficos.'));
            atualizarGraficosAnalisar([], {});
            return;
        }

        if (!response.dados || !response.dados.length) {
            $('#mensagem-graficos-analisar').show().html('<i class="fas fa-info-circle me-1"></i>Nenhum dado encontrado para exibir nos gráficos.');
        }

        atualizarGraficosAnalisar(response.dados || [], response);
    }

    function carregarListaAnalisar() {
        console.log('Carregando aba de analisar...');
        resetarTelaAnalisar();
        inicializarGraficosAnalisar();
        if (tipoGraficoAnalisarAtivo === 'evolucao') {
            carregarEvolucaoGraficaAnalisar();
        } else {
            carregarDadosGraficosAnalisar();
        }
    }

    function inicializarGraficosAnalisar() {
        $('.opcao-grafico-analisar').off('click').on('click', function() {
            tipoGraficoAnalisarAtivo = $(this).data('grafico') || 'evolucao';
            $('.opcao-grafico-analisar').removeClass('ativo');
            $(this).addClass('ativo');
            if (tipoGraficoAnalisarAtivo === 'evolucao') {
                alternarPainelGraficoAnalisar('evolucao');
                filtrarContasEvolucaoAnalisar();
                carregarEvolucaoGraficaAnalisar();
                return;
            }
            if (!dadosAnalisarCache.length) {
                carregarDadosGraficosAnalisar();
            } else {
                renderizarGraficosAnalisarAtivos();
            }
        });

        $('#filtro-empresa-evolucao-analisar').off('change.evolucaoAnalisar').on('change.evolucaoAnalisar', function() {
            filtrarContasEvolucaoAnalisar();
        });

        $('#btn-buscar-evolucao-analisar, #filtro-metric-evolucao-analisar')
            .off('click.evolucaoAnalisar change.evolucaoAnalisar')
            .on('click.evolucaoAnalisar change.evolucaoAnalisar', function(e) {
                if (e.type === 'change' && this.id !== 'filtro-metric-evolucao-analisar') {
                    return;
                }
                if (tipoGraficoAnalisarAtivo !== 'evolucao' || !$('#painel-evolucao-analisar').is(':visible')) {
                    return;
                }
                carregarEvolucaoGraficaAnalisar();
            });

        filtrarContasEvolucaoAnalisar();

        $('#btn-gerar-pdf-evolucao-analisar').off('click.pdfAnalisar').on('click.pdfAnalisar', function() {
            abrirExportacaoPdfEvolucaoAnalisar();
        });
    }

    function nomeEmpresaEvolucaoAnalisar() {
        var $opt = $('#filtro-empresa-evolucao-analisar option:selected');
        var nome = $.trim($opt.text() || '');
        if (!$opt.val() || !nome || nome.toLowerCase() === 'todas') {
            return 'Todas as empresas';
        }
        return nome;
    }

    function labelMetricEvolucaoAnalisar(metric) {
        if (metric === 'valor') return 'Valor';
        if (metric === 'receita') return 'Receita';
        if (metric === 'uso_dados') return 'Uso de Dados';
        if (metric === 'uso_voz') return 'Uso de Voz';
        if (metric === 'voz_x_dados') return 'Voz x Dados';
        if (metric === 'excedente') return 'Excedente';
        return 'Valor Empresa';
    }

    function formatoPadraoMetricAnalisar(metric) {
        if (metric === 'uso_dados') return 'gb';
        if (metric === 'uso_voz') return 'hora';
        if (metric === 'voz_x_dados') return 'quantidade';
        return 'moeda';
    }

    function formatarHoraEvolucaoAnalisar(segundos) {
        var total = Math.max(0, Math.round(parseFloat(segundos || 0)));
        var h = Math.floor(total / 3600);
        var m = Math.floor((total % 3600) / 60);
        var s = total % 60;
        return String(h).padStart(2, '0') + ':' +
            String(m).padStart(2, '0') + ':' +
            String(s).padStart(2, '0');
    }

    function formatarValorEvolucaoAnalisar(valor, formato) {
        var num = parseFloat(valor || 0);
        if (formato === 'hora') {
            return formatarHoraEvolucaoAnalisar(num);
        }
        if (formato === 'quantidade') {
            return Math.round(num).toLocaleString('pt-BR');
        }
        if (formato === 'gb' || formato === 'numerico') {
            return num.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' GB';
        }
        return formatarMoedaGraficoAnalisar(num);
    }

    function tituloGraficoEvolucaoAnalisar(metricLabel, metric) {
        if (metric === 'voz_x_dados') {
            return 'Gráfico de Barras Comparativas — ' +
                nomeEmpresaEvolucaoAnalisar() + ' — ' + metricLabel;
        }
        return 'Gráfico de Barras Verticais com Linha de Evolução — ' +
            nomeEmpresaEvolucaoAnalisar() + ' — ' + metricLabel;
    }

    function sanitizarNomeArquivoPdfAnalisar(nome) {
        var limpo = String(nome || '')
            .replace(/\.pdf$/i, '')
            .replace(/[<>:"/\\|?*\x00-\x1F]/g, '')
            .replace(/\s+/g, ' ')
            .trim();
        return limpo || 'analise-grafica';
    }

    function nomeSugeridoPdfEvolucaoAnalisar() {
        var metric = $('#filtro-metric-evolucao-analisar').val() || 'valor_empresa';
        var hoje = new Date();
        var y = hoje.getFullYear();
        var m = String(hoje.getMonth() + 1).padStart(2, '0');
        var d = String(hoje.getDate()).padStart(2, '0');
        return 'analise-' + metric + '-' + y + m + d;
    }

    function montarLinhasTabelaEvolucaoAnalisar(dados) {
        if (!dados) {
            return { head: ['Período', 'Valor'], body: [], foot: null };
        }
        if (dados.comparativo) {
            var bodyComp = (dados.labels || []).map(function(label, i) {
                return [
                    label,
                    formatarValorEvolucaoAnalisar((dados.valores_voz || [])[i], 'quantidade'),
                    formatarValorEvolucaoAnalisar((dados.valores_dados || [])[i], 'quantidade')
                ];
            });
            return {
                head: ['Período', 'Voz', 'Dados'],
                body: bodyComp,
                foot: [
                    'Total',
                    formatarValorEvolucaoAnalisar(dados.total_voz, 'quantidade'),
                    formatarValorEvolucaoAnalisar(dados.total_dados, 'quantidade')
                ]
            };
        }
        var body = (dados.labels || []).map(function(label, i) {
            return [
                label,
                formatarValorEvolucaoAnalisar((dados.valores || [])[i], dados.formato)
            ];
        });
        return {
            head: ['Período', dados.metricLabel || 'Valor'],
            body: body,
            foot: [
                'Total / Média',
                formatarValorEvolucaoAnalisar(dados.total, dados.formato) +
                    ' / ' +
                    formatarValorEvolucaoAnalisar(dados.media, dados.formato)
            ]
        };
    }

    function renderizarTabelaResultadoEvolucaoAnalisar(dados) {
        var info = montarLinhasTabelaEvolucaoAnalisar(dados);
        var $thead = $('#tabela-resultado-evolucao-analisar thead');
        var $tbody = $('#tabela-resultado-evolucao-analisar tbody');
        if (!$thead.length || !$tbody.length) {
            return;
        }
        $thead.html('<tr>' + info.head.map(function(h, idx) {
            var align = idx === 0 ? '' : ' class="text-right"';
            return '<th' + align + '>' + h + '</th>';
        }).join('') + '</tr>');
        $tbody.empty();
        if (!info.body.length) {
            $tbody.html(
                '<tr><td colspan="' + info.head.length +
                '" class="text-center text-muted py-3">Nenhum resultado para os filtros informados.</td></tr>'
            );
            return;
        }
        info.body.forEach(function(row) {
            $tbody.append(
                '<tr>' + row.map(function(cel, idx) {
                    var align = idx === 0 ? '' : ' class="text-right"';
                    return '<td' + align + '>' + cel + '</td>';
                }).join('') + '</tr>'
            );
        });
        if (info.foot) {
            $tbody.append(
                '<tr style="font-weight:700;background:rgba(255,255,255,0.06);">' +
                info.foot.map(function(cel, idx) {
                    var align = idx === 0 ? '' : ' class="text-right"';
                    return '<td' + align + '>' + cel + '</td>';
                }).join('') + '</tr>'
            );
        }
    }

    function capturarFiltrosTextoEvolucaoAnalisar() {
        var empresa = $('#filtro-empresa-evolucao-analisar option:selected').text() || 'Todas';
        var conta = $('#filtro-conta-evolucao-analisar option:selected').text() || 'Todas';
        var telefone = $.trim($('#filtro-telefone-evolucao-analisar').val() || '') || 'Todos';
        var di = $('#filtro-vencimento-inicio-evolucao-analisar').val() || '-';
        var df = $('#filtro-vencimento-fim-evolucao-analisar').val() || '-';
        return 'Empresa: ' + $.trim(empresa) +
            ' | Conta: ' + $.trim(conta) +
            ' | Telefone: ' + telefone +
            ' | Venc.: ' + di + ' a ' + df;
    }

    function estilosColunasPdfGrafico(head) {
        var cols = {};
        (head || []).forEach(function(_, idx) {
            cols[idx] = { cellWidth: 'wrap', halign: idx === 0 ? 'left' : 'right' };
        });
        return cols;
    }

    function abrirPdfSalvoNovaAbaAnalisar(blob) {
        if (!blob) {
            return;
        }
        if (window.abrirPdfComLeitura) {
            window.abrirPdfComLeitura(blob);
            return;
        }
        var url = URL.createObjectURL(blob);
        var aba = window.open(url, '_blank');
        if (!aba) {
            URL.revokeObjectURL(url);
            alert('O PDF foi salvo, mas o navegador bloqueou a nova aba. Permita pop-ups deste site para abrir o arquivo.');
            return;
        }
        setTimeout(function() { URL.revokeObjectURL(url); }, 180000);
    }

    async function salvarBlobPdfEvolucaoAnalisar(blob, nomeArquivo) {
        var nome = sanitizarNomeArquivoPdfAnalisar(nomeArquivo) + '.pdf';
        if (window.showSaveFilePicker) {
            var handle = await window.showSaveFilePicker({
                suggestedName: nome,
                types: [{
                    description: 'Documento PDF',
                    accept: { 'application/pdf': ['.pdf'] }
                }]
            });
            var writable = await handle.createWritable();
            await writable.write(blob);
            await writable.close();
            abrirPdfSalvoNovaAbaAnalisar(blob);
            return { ok: true, nome: handle.name || nome, via: 'dialogo' };
        }
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = nome;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function() { URL.revokeObjectURL(url); }, 1500);
        abrirPdfSalvoNovaAbaAnalisar(blob);
        return { ok: true, nome: nome, via: 'download' };
    }

    async function gerarPdfEvolucaoAnalisar(nomeArquivo) {
        if (!graficoEvolucaoAnalisar || !ultimoResultadoEvolucaoAnalisar) {
            throw new Error('Execute uma busca no gráfico antes de gerar o PDF.');
        }
        if (!window.jspdf || !window.jspdf.jsPDF) {
            throw new Error('Biblioteca PDF não carregada. Recarregue a página.');
        }

        var JsPDF = window.jspdf.jsPDF;
        var doc = new JsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
        var margem = 14;
        var pageW = doc.internal.pageSize.getWidth();
        var pageH = doc.internal.pageSize.getHeight();
        var y = margem;

        var titulo = ultimoResultadoEvolucaoAnalisar.titulo || 'Análise Gráfica';
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(14);
        doc.text(titulo, margem, y);
        y += 7;

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(9);
        doc.setTextColor(80);
        var filtrosLinhas = doc.splitTextToSize(capturarFiltrosTextoEvolucaoAnalisar(), pageW - margem * 2);
        doc.text(filtrosLinhas, margem, y);
        y += (filtrosLinhas.length * 4) + 2;

        if (ultimoResultadoEvolucaoAnalisar.resumo) {
            doc.text(String(ultimoResultadoEvolucaoAnalisar.resumo), margem, y);
            y += 6;
        }
        doc.setTextColor(0);

        var canvasOrig = document.getElementById('canvas-evolucao-analisar');
        var tmpCanvas = document.createElement('canvas');
        tmpCanvas.width = canvasOrig.width;
        tmpCanvas.height = canvasOrig.height;
        var tmpCtx = tmpCanvas.getContext('2d');
        tmpCtx.fillStyle = '#152238';
        tmpCtx.fillRect(0, 0, tmpCanvas.width, tmpCanvas.height);
        tmpCtx.drawImage(canvasOrig, 0, 0);
        var imgData = tmpCanvas.toDataURL('image/png', 1.0);
        var imgW = pageW - margem * 2;
        var imgH = Math.min(95, pageH - y - 55);
        doc.addImage(imgData, 'PNG', margem, y, imgW, imgH);
        y += imgH + 6;

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(11);
        doc.text('Resultado da consulta', margem, y);
        y += 3;

        var tabela = montarLinhasTabelaEvolucaoAnalisar(ultimoResultadoEvolucaoAnalisar);
        var bodyPdf = tabela.body.slice();
        if (tabela.foot) {
            bodyPdf.push(tabela.foot);
        }

        doc.autoTable({
            startY: y,
            head: [tabela.head],
            body: bodyPdf,
            theme: 'grid',
            tableWidth: 'wrap',
            styles: { fontSize: 8, cellPadding: 1.5, cellWidth: 'wrap', overflow: 'linebreak' },
            headStyles: { fillColor: [23, 162, 184], textColor: 255 },
            columnStyles: estilosColunasPdfGrafico(tabela.head),
            margin: { left: margem, right: margem },
            didParseCell: function(data) {
                if (tabela.foot && data.section === 'body' && data.row.index === bodyPdf.length - 1) {
                    data.cell.styles.fontStyle = 'bold';
                    data.cell.styles.fillColor = [235, 245, 248];
                }
            }
        });

        var blob = doc.output('blob');
        return blob;
    }

    function abrirExportacaoPdfEvolucaoAnalisar() {
        if (!graficoEvolucaoAnalisar || !ultimoResultadoEvolucaoAnalisar) {
            if (window.toastr) {
                toastr.warning('Execute uma busca no gráfico antes de gerar o PDF.');
            } else {
                alert('Execute uma busca no gráfico antes de gerar o PDF.');
            }
            return;
        }
        var nome = sanitizarNomeArquivoPdfAnalisar(nomeSugeridoPdfEvolucaoAnalisar()) + '.pdf';
        ProgressoExportacao.executar({
            titulo: 'Gerar PDF do gráfico',
            arquivo: nome,
            tipo: 'pdf',
            estimado: 8,
            gerar: function() {
                return gerarPdfEvolucaoAnalisar(nome);
            }
        });
    }

    function filtrarContasEvolucaoAnalisar() {
        var empresaId = $('#filtro-empresa-evolucao-analisar').val();
        var $conta = $('#filtro-conta-evolucao-analisar');
        var valorAtual = $conta.val();
        $conta.find('option:not(:first)').remove();
        (contasEvolucaoAnalisar || []).forEach(function(conta) {
            if (!empresaId || String(conta.id_empresa) === String(empresaId)) {
                $conta.append('<option value="' + conta.id + '">' + $('<div>').text(conta.nome || '').html() + '</option>');
            }
        });
        if (valorAtual && $conta.find('option[value="' + valorAtual + '"]').length) {
            $conta.val(valorAtual);
        } else {
            $conta.val('');
        }
    }

    function opcoesEixosEvolucaoAnalisar(formato) {
        return {
            y: {
                beginAtZero: true,
                ticks: {
                    color: '#dbe7f3',
                    callback: function(value) {
                        return formatarValorEvolucaoAnalisar(value, formato);
                    }
                },
                grid: { color: 'rgba(219, 231, 243, 0.12)' }
            },
            x: {
                ticks: { color: '#dbe7f3' },
                grid: { color: 'rgba(219, 231, 243, 0.08)' }
            }
        };
    }

    function carregarEvolucaoGraficaAnalisar() {
        var metric = $('#filtro-metric-evolucao-analisar').val() || 'valor_empresa';
        var labelMetric = labelMetricEvolucaoAnalisar(metric);
        var isComparativo = metric === 'voz_x_dados';
        $('#titulo-resultado-evolucao-analisar').text(labelMetric);
        $('#total-resultado-evolucao-analisar').text('...');
        $('#titulo-tipo-grafico-evolucao-analisar').text(tituloGraficoEvolucaoAnalisar(labelMetric, metric));
        $('#resumo-evolucao-analisar').html('<i class="fas fa-spinner fa-spin me-1"></i>Carregando gráfico...');

        $.ajax({
            url: '{{ route("tratar-telecom.evolucao-grafica") }}',
            type: 'GET',
            data: {
                id_empresa: $('#filtro-empresa-evolucao-analisar').val() || '',
                id_conta: $('#filtro-conta-evolucao-analisar').val() || '',
                telefone: $('#filtro-telefone-evolucao-analisar').val() || '',
                data_inicio: $('#filtro-vencimento-inicio-evolucao-analisar').val() || '',
                data_fim: $('#filtro-vencimento-fim-evolucao-analisar').val() || '',
                metric: metric
            },
            success: function(response) {
                if (!response.success) {
                    $('#resumo-evolucao-analisar').text('Não foi possível carregar a evolução gráfica.');
                    $('#total-resultado-evolucao-analisar').text(formatarValorEvolucaoAnalisar(0, formatoPadraoMetricAnalisar(metric)));
                    ultimoResultadoEvolucaoAnalisar = null;
                    renderizarTabelaResultadoEvolucaoAnalisar(null);
                    return;
                }

                var labelsBase = response.labels || [];
                var metricLabel = response.metric_label || labelMetric;
                var formato = response.formato || formatoPadraoMetricAnalisar(metric);
                var qtdPeriodos = response.qtd_periodos != null ? response.qtd_periodos : labelsBase.length;
                var tipoGrafico = response.tipo_grafico || (isComparativo ? 'comparativo' : 'evolucao');
                var canvas = document.getElementById('canvas-evolucao-analisar');
                if (!canvas) {
                    return;
                }

                if (graficoEvolucaoAnalisar) {
                    graficoEvolucaoAnalisar.destroy();
                    graficoEvolucaoAnalisar = null;
                }

                if (tipoGrafico === 'comparativo' || isComparativo) {
                    var valoresVoz = (response.valores_voz || []).map(function(v) { return parseInt(v, 10) || 0; });
                    var valoresDados = (response.valores_dados || []).map(function(v) { return parseInt(v, 10) || 0; });
                    var totalVoz = response.total_voz != null ? parseInt(response.total_voz, 10) : valoresVoz.reduce(function(a, b) { return a + b; }, 0);
                    var totalDados = response.total_dados != null ? parseInt(response.total_dados, 10) : valoresDados.reduce(function(a, b) { return a + b; }, 0);
                    var totalVozFmt = formatarValorEvolucaoAnalisar(totalVoz, 'quantidade');
                    var totalDadosFmt = formatarValorEvolucaoAnalisar(totalDados, 'quantidade');

                    $('#titulo-resultado-evolucao-analisar').text(metricLabel);
                    $('#total-resultado-evolucao-analisar').html(
                        '<span style="font-size:12px;font-weight:600;">Voz ' + totalVozFmt +
                        ' · Dados ' + totalDadosFmt + '</span>'
                    );
                    $('#titulo-tipo-grafico-evolucao-analisar').text(tituloGraficoEvolucaoAnalisar(metricLabel, metric));
                    var resumoComp = metricLabel + ' por mês · ' +
                        qtdPeriodos + ' mês(es) · ' +
                        'Voz: ' + totalVozFmt + ' · Dados: ' + totalDadosFmt;
                    var tituloComp = tituloGraficoEvolucaoAnalisar(metricLabel, metric);
                    $('#resumo-evolucao-analisar').text(resumoComp);
                    ultimoResultadoEvolucaoAnalisar = {
                        comparativo: true,
                        titulo: tituloComp,
                        metricLabel: metricLabel,
                        formato: 'quantidade',
                        labels: labelsBase,
                        valores_voz: valoresVoz,
                        valores_dados: valoresDados,
                        total_voz: totalVoz,
                        total_dados: totalDados,
                        resumo: resumoComp
                    };
                    renderizarTabelaResultadoEvolucaoAnalisar(ultimoResultadoEvolucaoAnalisar);

                    graficoEvolucaoAnalisar = new Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: labelsBase,
                            datasets: [
                                {
                                    label: 'Voz',
                                    data: valoresVoz,
                                    backgroundColor: 'rgba(255, 193, 7, 0.65)',
                                    borderColor: 'rgba(255, 193, 7, 1)',
                                    borderWidth: 1,
                                    datalabels: {
                                        display: true,
                                        anchor: 'end',
                                        align: 'top',
                                        offset: 2,
                                        clamp: true,
                                        color: '#ffe066',
                                        font: { size: 9, weight: '700' },
                                        formatter: function(value) {
                                            return formatarValorEvolucaoAnalisar(value, 'quantidade');
                                        }
                                    }
                                },
                                {
                                    label: 'Dados',
                                    data: valoresDados,
                                    backgroundColor: 'rgba(23, 162, 184, 0.65)',
                                    borderColor: 'rgba(23, 162, 184, 1)',
                                    borderWidth: 1,
                                    datalabels: {
                                        display: true,
                                        anchor: 'end',
                                        align: 'top',
                                        offset: 2,
                                        clamp: true,
                                        color: '#cdeff5',
                                        font: { size: 9, weight: '700' },
                                        formatter: function(value) {
                                            return formatarValorEvolucaoAnalisar(value, 'quantidade');
                                        }
                                    }
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            layout: { padding: { top: 28, right: 16 } },
                            plugins: {
                                title: {
                                    display: true,
                                    text: 'Quantidade de registros por mês — Voz x Dados',
                                    color: '#dbe7f3',
                                    font: { size: 12, weight: '600' },
                                    padding: { bottom: 10 }
                                },
                                legend: {
                                    position: 'top',
                                    labels: { color: '#dbe7f3' }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(ctx) {
                                            var v = ctx.parsed.y != null ? ctx.parsed.y : ctx.parsed;
                                            return ctx.dataset.label + ': ' + formatarValorEvolucaoAnalisar(v, 'quantidade');
                                        }
                                    }
                                },
                                datalabels: { display: false }
                            },
                            scales: (function() {
                                var s = opcoesEixosEvolucaoAnalisar('quantidade');
                                s.y.ticks.precision = 0;
                                return s;
                            })()
                        }
                    });
                    return;
                }

                var valoresBase = (response.valores || []).map(function(v) { return parseFloat(v) || 0; });
                var total = response.total || 0;
                var totalFormatado = formatarValorEvolucaoAnalisar(total, formato);
                var media = typeof response.media === 'number'
                    ? response.media
                    : (valoresBase.length
                        ? (valoresBase.reduce(function(acc, v) { return acc + v; }, 0) / valoresBase.length)
                        : 0);
                var mediaArredondada = Math.round(media * 100) / 100;
                var mediaFormatada = formatarValorEvolucaoAnalisar(mediaArredondada, formato);

                var labels = labelsBase.slice();
                var valoresBarras = valoresBase.slice();
                var valoresLinha = valoresBase.slice();
                if (labelsBase.length) {
                    labels.push('Média');
                    valoresBarras.push(null);
                    valoresLinha.push(mediaArredondada);
                }

                $('#titulo-resultado-evolucao-analisar').text(metricLabel);
                $('#total-resultado-evolucao-analisar').text(totalFormatado);
                $('#titulo-tipo-grafico-evolucao-analisar').text(tituloGraficoEvolucaoAnalisar(metricLabel, metric));
                var resumoEvol = metricLabel + ' por vencimento · ' +
                    qtdPeriodos + ' período(s) · ' +
                    'Total: ' + totalFormatado + ' · ' +
                    'Média: ' + mediaFormatada;
                var tituloEvol = tituloGraficoEvolucaoAnalisar(metricLabel, metric);
                $('#resumo-evolucao-analisar').text(resumoEvol);
                ultimoResultadoEvolucaoAnalisar = {
                    comparativo: false,
                    titulo: tituloEvol,
                    metricLabel: metricLabel,
                    formato: formato,
                    labels: labelsBase,
                    valores: valoresBase,
                    total: total,
                    media: mediaArredondada,
                    resumo: resumoEvol
                };
                renderizarTabelaResultadoEvolucaoAnalisar(ultimoResultadoEvolucaoAnalisar);

                graficoEvolucaoAnalisar = new Chart(canvas.getContext('2d'), {
                    data: {
                        labels: labels,
                        datasets: [
                            {
                                type: 'bar',
                                label: metricLabel,
                                data: valoresBarras,
                                backgroundColor: 'rgba(23, 162, 184, 0.55)',
                                borderColor: 'rgba(23, 162, 184, 1)',
                                borderWidth: 1,
                                order: 2,
                                datalabels: {
                                    display: function(ctx) {
                                        return ctx.dataset.data[ctx.dataIndex] != null;
                                    },
                                    anchor: 'end',
                                    align: 'top',
                                    offset: 2,
                                    clamp: true,
                                    color: '#cdeff5',
                                    font: { size: 9, weight: '700' },
                                    formatter: function(value) {
                                        return value == null ? '' : formatarValorEvolucaoAnalisar(value, formato);
                                    }
                                }
                            },
                            {
                                type: 'line',
                                label: 'Evolução (média: ' + mediaFormatada + ')',
                                data: valoresLinha,
                                borderColor: 'rgba(255, 193, 7, 1)',
                                backgroundColor: 'rgba(255, 193, 7, 0.15)',
                                borderWidth: 2,
                                pointRadius: function(ctx) {
                                    return ctx.dataIndex === valoresLinha.length - 1 ? 5 : 3;
                                },
                                pointBackgroundColor: function(ctx) {
                                    return ctx.dataIndex === valoresLinha.length - 1
                                        ? 'rgba(255, 193, 7, 1)'
                                        : 'rgba(255, 193, 7, 0.9)';
                                },
                                tension: 0.25,
                                fill: false,
                                spanGaps: false,
                                order: 1,
                                datalabels: {
                                    display: function(ctx) {
                                        return ctx.dataIndex === valoresLinha.length - 1;
                                    },
                                    anchor: 'end',
                                    align: 'right',
                                    offset: 8,
                                    color: '#ffe066',
                                    backgroundColor: 'rgba(0,0,0,0.35)',
                                    borderRadius: 4,
                                    padding: 4,
                                    font: { size: 10, weight: '700' },
                                    formatter: function() {
                                        return 'Média\n' + mediaFormatada;
                                    }
                                }
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 28, right: 56 } },
                        plugins: {
                            title: {
                                display: true,
                                text: 'Barras: ' + metricLabel + ' por vencimento | Linha: evolução com média apurada',
                                color: '#dbe7f3',
                                font: { size: 12, weight: '600' },
                                padding: { bottom: 10 }
                            },
                            legend: {
                                position: 'top',
                                labels: { color: '#dbe7f3' }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(ctx) {
                                        var v = ctx.parsed.y != null ? ctx.parsed.y : ctx.parsed;
                                        if (v == null) {
                                            return ctx.dataset.label + ': -';
                                        }
                                        return ctx.dataset.label + ': ' + formatarValorEvolucaoAnalisar(v, formato);
                                    }
                                }
                            },
                            datalabels: {
                                display: false
                            }
                        },
                        scales: opcoesEixosEvolucaoAnalisar(formato)
                    }
                });
            },
            error: function() {
                $('#resumo-evolucao-analisar').text('Erro ao carregar a evolução gráfica.');
                $('#total-resultado-evolucao-analisar').text('R$ 0,00');
                ultimoResultadoEvolucaoAnalisar = null;
                renderizarTabelaResultadoEvolucaoAnalisar(null);
            }
        });
    }

    function carregarDadosGraficosAnalisar() {
        $.ajax({
            url: routeFiltrarDadosDetalhado,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                aplicarRespostaAnalisar(response);
            },
            error: function(xhr) {
                console.error('Erro ao carregar gráficos de analisar:', xhr.responseText);
                var errorMsg = 'Erro ao carregar os gráficos.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                $('#mensagem-graficos-analisar').show().html('<i class="fas fa-exclamation-circle me-1"></i>' + errorMsg);
                atualizarGraficosAnalisar([], {});
            }
        });
    }

    // Função para abrir modal de edição
    function abrirModalEdicao(item) {
        console.log('Abrindo modal de edição:', item);
        
        // Preencher campos somente leitura
        $('#edit_conta').val(item.nome_conta || '');
        $('#edit_telefone').val(item.telefone || '');
        $('#edit_colaborador').val(item.colaborador || 'N/A');
        $('#edit_evento').val(item.secoes || '');
        
        // Preencher campos editáveis com valores calculados
        // Para VE, extrair o primeiro valor ou definir padrão
        var veValue = item.ve || '';
        if (veValue.includes('Sim')) {
            $('#edit_ve').val('1');
        } else if (veValue.includes('Não')) {
            $('#edit_ve').val('2');
        } else {
            $('#edit_ve').val('1'); // Padrão
        }
        
        // Preencher valores financeiros
        $('#edit_valor_operadora').val(parseFloat(item.valor_operadora || 0).toFixed(2));
        $('#edit_valor_empresa').val(parseFloat(item.valor_empresa || 0).toFixed(2));
        
        // Guardar dados originais
        $('#edit_nome_conta_original').val(item.nome_conta);
        $('#edit_telefone_original').val(item.telefone);
        
        // Abrir modal
        $('#modalEditarRegistros').modal('show');
    }

    // Função para salvar edição de registros
    function salvarEdicaoRegistros() {
        console.log('Salvando edição de registros...');
        
        var nomeConta = $('#edit_nome_conta_original').val();
        var telefone = $('#edit_telefone_original').val();
        var ve = $('#edit_ve').val();
        var valorOperadora = $('#edit_valor_operadora').val();
        var valorEmpresa = $('#edit_valor_empresa').val();
        
        if (!valorOperadora || !valorEmpresa) {
            alert('⚠️ Por favor, preencha todos os campos obrigatórios.');
            return;
        }
        
        if (!confirm('Deseja salvar as alterações?\n\nConta: ' + nomeConta + '\nTelefone: ' + telefone + '\n\nValor Operadora: R$ ' + valorOperadora + '\nValor Empresa: R$ ' + valorEmpresa)) {
            return;
        }
        
        $.ajax({
            url: '{{ route("tratar-telecom.salvar-edicao-registros") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                nome_conta: nomeConta,
                telefone: telefone,
                ve: ve,
                valor_operadora: valorOperadora,
                valor_empresa: valorEmpresa
            },
            success: function(response) {
                console.log('Resposta do salvamento:', response);
                if (response.success) {
                    alert('✓ Registros atualizados com sucesso!\n\n' +
                          'Registros atualizados: ' + (response.quantidade_atualizada || 0));
                    $('#modalEditarRegistros').modal('hide');
                    filtrarDadosProcessar(); // Recarregar lista
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr) {
                console.error('Erro na requisição de salvamento:', xhr);
                alert('❌ Erro ao salvar registros.\n\n' + (xhr.responseText || 'Erro desconhecido'));
            }
        });
    }

    function gerarExportacao() {
        console.log('📥 Gerando exportação...');
        
        var tipoExportacao = ($('#tipo-exportacao-processar').val() || '').trim();
        
        if (!tipoExportacao) {
            alert('⚠️ Por favor, selecione o Tipo de Exportação (Relatório de Fechamento ou Arquivo de Integração).');
            return;
        }
        
        if (tipoExportacao === 'relatorio_fechamento') {
            exportarRelFech();
            return;
        } else if (tipoExportacao === 'arquivo_integracao') {
            exportarArquivoIntegracaoProcessar();
        } else if (tipoExportacao === 'relatorio_agrupado_telefone') {
            exportarRelatorioAgrupadoTelefone();
        }
    }
    
    function exportarRelatorioFechamento() {
        exportarRelFech();
    }

    function exportarRelFech() {
        console.log('📊 Exportando relatório RelFech (template)...');
        
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        var conta = $('#filtro-conta-processar').val();
        var cc1 = $('#filtro-cc1-processar').val();
        var operadora = $('#filtro-operadora-processar').val();
        var vencimentoInicio = $('#filtro-vencimento-inicio-processar').val();
        var vencimentoFim = $('#filtro-vencimento-fim-processar').val();
        
        // Obter vencimento tratado (vencimentoInicio ou vencimentoFim ou ambos)
        var vencimentoTratado = '';
        if (vencimentoInicio && vencimentoFim) {
            // Formatar datas - remover hífens para nome de arquivo
            var vencInicio = vencimentoInicio.replace(/-/g, '');
            var vencFim = vencimentoFim.replace(/-/g, '');
            if (vencInicio === vencFim) {
                vencimentoTratado = vencInicio; // Formato: YYYYMMDD
            } else {
                vencimentoTratado = vencInicio + '_a_' + vencFim; // Formato: YYYYMMDD_a_YYYYMMDD
            }
        } else if (vencimentoInicio) {
            vencimentoTratado = vencimentoInicio.replace(/-/g, ''); // Formato: YYYYMMDD
        } else if (vencimentoFim) {
            vencimentoTratado = vencimentoFim.replace(/-/g, ''); // Formato: YYYYMMDD
        }
        
        // Data de geração
        var dataHora = new Date();
        var dataGeracao = dataHora.getFullYear() + '-' + 
                         String(dataHora.getMonth() + 1).padStart(2, '0') + '-' + 
                         String(dataHora.getDate()).padStart(2, '0') + '_' +
                         String(dataHora.getHours()).padStart(2, '0') + '-' +
                         String(dataHora.getMinutes()).padStart(2, '0') + '-' +
                         String(dataHora.getSeconds()).padStart(2, '0');
        
        // Obter nome da empresa
        var nomeEmpresa = 'Empresa';
        
        // Se tiver conta selecionada, buscar nome da empresa via AJAX
        if (conta) {
            $.ajax({
                url: '{{ route("tratar-telecom.obter-nome-empresa-conta") }}',
                type: 'GET',
                async: false, // Síncrono para obter antes do prompt
                data: { conta_id: conta },
                success: function(response) {
                    if (response && response.nome_empresa) {
                        nomeEmpresa = response.nome_empresa.replace(/[^A-Za-z0-9_\-]/g, '_');
                    }
                },
                error: function() {
                    // Em caso de erro, tentar obter do filtro de empresa se existir
                    var empresaSelect = $('#filtro-empresa-processar');
                    if (empresaSelect.length && empresaSelect.val()) {
                        var nomeEmpresaTexto = empresaSelect.find('option:selected').text();
                        if (nomeEmpresaTexto && nomeEmpresaTexto.trim() !== '') {
                            nomeEmpresa = nomeEmpresaTexto.replace(/[^A-Za-z0-9_\-]/g, '_');
                        }
                    }
                }
            });
        } else {
            // Se não tiver conta, tentar obter do filtro de empresa se existir
            var empresaSelect = $('#filtro-empresa-processar');
            if (empresaSelect.length && empresaSelect.val()) {
                var nomeEmpresaTexto = empresaSelect.find('option:selected').text();
                if (nomeEmpresaTexto && nomeEmpresaTexto.trim() !== '') {
                    nomeEmpresa = nomeEmpresaTexto.replace(/[^A-Za-z0-9_\-]/g, '_');
                }
            }
        }
        
        // Montar nome do arquivo sugerido: Fech_nome da empresa_vencimento tratado_data de geração
        var nomeArquivoSugerido = 'Fech_' + nomeEmpresa;
        if (vencimentoTratado) {
            nomeArquivoSugerido += '_' + vencimentoTratado;
        }
        nomeArquivoSugerido += '_' + dataGeracao;
        
        var nomeArquivo = String(nomeArquivoSugerido || 'Fech').replace(/[<>:"/\\|?*]/g, '_') + '.xlsx';
        ProgressoExportacao.executar({
            titulo: 'Exportação RelFech',
            arquivo: nomeArquivo,
            tipo: 'excel',
            estimado: 18,
            url: '{{ route("tratar-telecom.exportar-relatorio-fechamento") }}',
            dados: {
                template: 'relfech',
                telefone: telefone || '',
                colaborador: colaborador || '',
                conta: conta || '',
                cc1: cc1 || '',
                operadora: operadora || '',
                vencimento_inicio: vencimentoInicio || '',
                vencimento_fim: vencimentoFim || '',
                nome_arquivo: nomeArquivo.replace(/\.xlsx$/i, '')
            }
        });
    }
    
    function exportarResumoFechamento() {
        console.log('📊 Exportando resumo de fechamento...');
        
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        var conta = $('#filtro-conta-processar').val();
        var cc1 = $('#filtro-cc1-processar').val();
        
        // Montar nome do arquivo sugerido
        var nomeArquivoSugerido = 'Resumo_Fechamento';
        
        // Adicionar conta se selecionada
        if (conta) {
            var nomeConta = $('#filtro-conta-processar option:selected').text();
            nomeArquivoSugerido += '_' + nomeConta.replace(/[^a-zA-Z0-9]/g, '_');
        }
        
        // Adicionar CC1 se informado
        if (cc1) {
            var nomeCc1 = $('#filtro-cc1-processar option:selected').text();
            nomeArquivoSugerido += '_CC1_' + nomeCc1.replace(/[^a-zA-Z0-9]/g, '_');
        }
        
        // Adicionar data de vencimento (será obtida do backend ou usar data atual)
        var dataHora = new Date();
        var dataFormatada = dataHora.getFullYear() + '-' + 
                           String(dataHora.getMonth() + 1).padStart(2, '0') + '-' + 
                           String(dataHora.getDate()).padStart(2, '0');
        nomeArquivoSugerido += '_' + dataFormatada;
        
        var vencimentoInicio = $('#filtro-vencimento-inicio-processar').val();
        var vencimentoFim = $('#filtro-vencimento-fim-processar').val();
        var nomeArquivo = String(nomeArquivoSugerido || 'Resumo_Fechamento').replace(/[<>:"/\\|?*]/g, '_') + '.xlsx';
        ProgressoExportacao.executar({
            titulo: 'Resumo de fechamento',
            arquivo: nomeArquivo,
            tipo: 'excel',
            estimado: 15,
            url: '{{ route("tratar-telecom.exportar-resumo-fechamento") }}',
            dados: {
                telefone: telefone || '',
                colaborador: colaborador || '',
                conta: conta || '',
                cc1: cc1 || '',
                vencimento_inicio: vencimentoInicio || '',
                vencimento_fim: vencimentoFim || '',
                nome_arquivo: nomeArquivo.replace(/\.xlsx$/i, '')
            }
        });
    }
    
    function exportarArquivoIntegracaoProcessar() {
        console.log('📄 Exportando arquivo de integração...');
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        var conta = $('#filtro-conta-processar').val();
        var cc1 = $('#filtro-cc1-processar').val();
        var vencimentoInicio = $('#filtro-vencimento-inicio-processar').val();
        var vencimentoFim = $('#filtro-vencimento-fim-processar').val();
        // Sugerir nome do arquivo com data/hora
        var dataHora = new Date();
        var dataFormatada = dataHora.getFullYear() + '-' + 
                           String(dataHora.getMonth() + 1).padStart(2, '0') + '-' + 
                           String(dataHora.getDate()).padStart(2, '0');
        var horaFormatada = String(dataHora.getHours()).padStart(2, '0') + '' + 
                           String(dataHora.getMinutes()).padStart(2, '0');
        
        var nomeArquivoSugerido = 'Arquivo_Integracao_' + dataFormatada + '_' + horaFormatada;
        
        var nomeArquivo = String(nomeArquivoSugerido || 'Arquivo_Integracao').replace(/[<>:"/\\|?*]/g, '_') + '.txt';
        ProgressoExportacao.executar({
            titulo: 'Arquivo de integração',
            arquivo: nomeArquivo,
            tipo: 'txt',
            estimado: 12,
            url: '{{ route("tratar-telecom.exportar-integracao") }}',
            dados: {
                nome_arquivo: nomeArquivo.replace(/\.txt$/i, ''),
                telefone: telefone || '',
                colaborador: colaborador || '',
                conta: conta || '',
                cc1: cc1 || '',
                vencimento_inicio: vencimentoInicio || '',
                vencimento_fim: vencimentoFim || ''
            }
        });
    }

    function exportarConsumo() {
        console.log('📊 Exportando relatório Consumo (Excel)...');
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        var conta = $('#filtro-conta-processar').val();
        var cc1 = $('#filtro-cc1-processar').val();
        var vencimentoInicio = $('#filtro-vencimento-inicio-processar').val();
        var vencimentoFim = $('#filtro-vencimento-fim-processar').val();
        var dataHora = new Date();
        var dataFormatada = dataHora.getFullYear() + '-' + String(dataHora.getMonth() + 1).padStart(2, '0') + '-' + String(dataHora.getDate()).padStart(2, '0');
        var horaFormatada = String(dataHora.getHours()).padStart(2, '0') + '' + String(dataHora.getMinutes()).padStart(2, '0');
        var nomeArquivoSugerido = 'Consumo_' + dataFormatada + '_' + horaFormatada;
        var nomeArquivo = String(nomeArquivoSugerido || 'Consumo').replace(/[<>:"/\\|?*]/g, '_') + '.xlsx';
        ProgressoExportacao.executar({
            titulo: 'Relatório de consumo',
            arquivo: nomeArquivo,
            tipo: 'excel',
            estimado: 12,
            url: '{{ route("tratar-telecom.exportar-consumo") }}',
            dados: {
                nome_arquivo: nomeArquivo.replace(/\.xlsx$/i, ''),
                telefone: telefone || '',
                colaborador: colaborador || '',
                conta: conta || '',
                cc1: cc1 || '',
                vencimento_inicio: vencimentoInicio || '',
                vencimento_fim: vencimentoFim || ''
            }
        });
    }
    
    function coletarFiltrosRelatorios() {
        return {
            telefone: $('#filtro-telefone-relatorio').val(),
            colaborador: $('#filtro-colaborador-relatorio').val(),
            conta: $('#filtro-conta-relatorio').val(),
            cc1: $('#filtro-cc1-relatorio').val(),
            vencimento_inicio: $('#filtro-vencimento-inicio-relatorio').val(),
            vencimento_fim: $('#filtro-vencimento-fim-relatorio').val(),
            textoColaborador: $('#filtro-colaborador-relatorio option:selected').text(),
            textoConta: $('#filtro-conta-relatorio option:selected').text(),
            textoCc1: $('#filtro-cc1-relatorio option:selected').text()
        };
    }

    function solicitarNomeArquivoRelatorio(nomeSugerido, mensagemBase) {
        alert(mensagemBase);
        var nomeArquivo = prompt('Digite o nome do arquivo (sem extensão):', nomeSugerido);
        if (nomeArquivo === null) {
            console.log('❌ Exportação cancelada pelo usuário (aba Relatórios)');
            return null;
        }
        nomeArquivo = nomeArquivo.trim();
        if (!nomeArquivo) {
            alert('❌ Nome do arquivo não pode estar vazio!');
            return null;
        }
        return nomeArquivo.replace(/[<>:"/\\|?*]/g, '_');
    }

    function setEstadoBotaoRelatorio(desabilitar) {
        $('#btn-gerar-exportacao-relatorio')
            .prop('disabled', desabilitar)
            .html(desabilitar ? '<i class="fas fa-spinner fa-spin"></i> Gerando...' : '<i class="fas fa-download"></i> Gerar');
    }

    function enviarFormularioExportacao(action, dados, nomeArquivo) {
        var form = $('<form>', {
            method: 'POST',
            action: action
        });

        form.append($('<input>', {type: 'hidden', name: '_token', value: '{{ csrf_token() }}'}));
        form.append($('<input>', {type: 'hidden', name: 'telefone', value: dados.telefone || ''}));
        form.append($('<input>', {type: 'hidden', name: 'colaborador', value: dados.colaborador || ''}));
        form.append($('<input>', {type: 'hidden', name: 'conta', value: dados.conta || ''}));
        form.append($('<input>', {type: 'hidden', name: 'cc1', value: dados.cc1 || ''}));
        form.append($('<input>', {type: 'hidden', name: 'vencimento_inicio', value: dados.vencimento_inicio || ''}));
        form.append($('<input>', {type: 'hidden', name: 'vencimento_fim', value: dados.vencimento_fim || ''}));
        form.append($('<input>', {type: 'hidden', name: 'nome_arquivo', value: nomeArquivo}));
        if (isGestaoEmpresa) {
            form.append($('<input>', {type: 'hidden', name: 'usar_historico', value: '1'}));
        }

        $('body').append(form);
        form.submit();
        form.remove();
    }

    function exportarResumoFechamentoRelatorios() {
        var filtros = coletarFiltrosRelatorios();
        var nomeSugerido = 'Resumo_Fechamento';
        if (filtros.conta) nomeSugerido += '_' + filtros.textoConta.replace(/[^a-zA-Z0-9]/g, '_');
        if (filtros.cc1) nomeSugerido += '_CC1_' + filtros.textoCc1.replace(/[^a-zA-Z0-9]/g, '_');
        var dataHora = new Date();
        nomeSugerido += '_' + dataHora.getFullYear() + '-' +
            String(dataHora.getMonth() + 1).padStart(2, '0') + '-' +
            String(dataHora.getDate()).padStart(2, '0');

        var nomeArquivo = String(nomeSugerido || 'Resumo_Fechamento').replace(/[<>:"/\\|?*]/g, '_') + '.xlsx';
        var dados = {
            telefone: filtros.telefone || '',
            colaborador: filtros.colaborador || '',
            conta: filtros.conta || '',
            cc1: filtros.cc1 || '',
            vencimento_inicio: filtros.vencimento_inicio || '',
            vencimento_fim: filtros.vencimento_fim || '',
            nome_arquivo: nomeArquivo.replace(/\.xlsx$/i, '')
        };
        if (typeof isGestaoEmpresa !== 'undefined' && isGestaoEmpresa) {
            dados.usar_historico = '1';
        }
        ProgressoExportacao.executar({
            titulo: 'Resumo de fechamento',
            arquivo: nomeArquivo,
            tipo: 'excel',
            estimado: 15,
            url: '{{ route("tratar-telecom.exportar-resumo-fechamento") }}',
            dados: dados
        });
    }

    function exportarRelatorioAgrupadoTelefone() {
        console.log('📊 Exportando relatório agrupado por telefone...');
        
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        
        // Sugerir nome do arquivo com data/hora
        var dataHora = new Date();
        var dataFormatada = dataHora.getFullYear() + '-' + 
                           String(dataHora.getMonth() + 1).padStart(2, '0') + '-' + 
                           String(dataHora.getDate()).padStart(2, '0');
        var horaFormatada = String(dataHora.getHours()).padStart(2, '0') + '' + 
                           String(dataHora.getMinutes()).padStart(2, '0');
        
        var nomeArquivoSugerido = 'Relatorio_Agrupado_Telefone_' + dataFormatada + '_' + horaFormatada;
        
        var nomeArquivo = String(nomeArquivoSugerido || 'Relatorio_Agrupado_Telefone').replace(/[<>:"/\\|?*]/g, '_') + '.xlsx';
        ProgressoExportacao.executar({
            titulo: 'Relatório agrupado por telefone',
            arquivo: nomeArquivo,
            tipo: 'excel',
            estimado: 15,
            url: '{{ route("tratar-telecom.exportar-relatorio-agrupado-telefone") }}',
            dados: {
                telefone: telefone || '',
                colaborador: colaborador || '',
                nome_arquivo: nomeArquivo.replace(/\.xlsx$/i, '')
            }
        });
    }

    function removerProcessamento() {
        console.log('🗑️ Iniciando remoção de processamento...');
        
        // Capturar valores dos filtros
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        
        // Montar mensagem de confirmação
        var mensagemConfirmacao = '⚠️ ATENÇÃO!\n\n';
        mensagemConfirmacao += 'Esta ação irá:\n';
        mensagemConfirmacao += '1. EXCLUIR todos os registros com tipo_processamento = 1\n';
        mensagemConfirmacao += '2. ATUALIZAR todos os registros restantes (valor_empresa = valor)\n\n';
        
        if (telefone || colaborador) {
            mensagemConfirmacao += '🔍 FILTROS ATIVOS:\n';
            if (telefone) {
                mensagemConfirmacao += '• Telefone: ' + telefone + '\n';
            }
            if (colaborador) {
                var nomeColaborador = $('#filtro-colaborador-processar option:selected').text();
                mensagemConfirmacao += '• Colaborador: ' + nomeColaborador + '\n';
            }
            mensagemConfirmacao += '\n⚠️ Apenas os registros que atendem aos filtros serão afetados!\n\n';
        } else {
            mensagemConfirmacao += '⚠️ Nenhum filtro ativo - TODOS os registros serão afetados!\n\n';
        }
        
        mensagemConfirmacao += 'Deseja continuar?';
        
        if (!confirm(mensagemConfirmacao)) {
            return;
        }
        
        $('#btn-remover-processamento').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Removendo...');
        executarComProgresso({
            titulo: 'Remoção em andamento',
            icone: 'fas fa-trash',
            headerClass: 'bg-danger text-white',
            nomeLabel: 'Operação',
            nome: 'Remover valores processados',
            infoLabel: 'Escopo',
            info: descricaoFiltrosProcessar(),
            estimado: 25,
            sucesso: 'Remoção dos valores processados concluída.',
            status: [
                'Preparando remoção do processamento...',
                'Excluindo registros de plano processado...',
                'Restaurando Valor Empresa...',
                'Finalizando remoção...'
            ]
        }, {
            url: '{{ route("tratar-telecom.remover-processamento") }}',
            type: 'POST',
            timeout: 0,
            data: {
                _token: '{{ csrf_token() }}',
                telefone: telefone,
                colaborador: colaborador
            }
        }, function(response) {
            if (response.success) {
                var mensagem = '✅ Processamento removido com sucesso!\n';
                if (response.detalhe_filtros) {
                    mensagem += response.detalhe_filtros;
                }
                mensagem += '\n\n📊 RESUMO DAS OPERAÇÕES:\n';
                mensagem += '• Registros excluídos (tipo 1): ' + response.quantidade_excluida + '\n';
                mensagem += '• Registros atualizados (valor_empresa = valor): ' + response.quantidade_atualizada + '\n';
                mensagem += '• Registros com tipo_processamento limpo: ' + response.quantidade_limpa + '\n';
                mensagem += '• Total de registros na tabela: ' + response.total_registros + '\n';
                mensagem += '• Confirmados (valor_empresa = valor): ' + response.registros_confirmados;
                alert(mensagem);
                filtrarDadosProcessar();
            } else {
                alert('❌ Erro: ' + response.message);
            }
        }, function(xhr) {
            var mensagemErro = '❌ Erro ao remover processamento.\n\n';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                mensagemErro += 'Detalhes: ' + xhr.responseJSON.message;
            } else {
                mensagemErro += 'Tente novamente ou consulte o log do servidor.';
            }
            alert(mensagemErro);
        }, function() {
            $('#btn-remover-processamento').prop('disabled', false).html('<i class="fas fa-trash"></i> Remover');
        });
    }

    // ===== FUNÇÃO PARA CARREGAR LISTA DE IMPORTAÇÕES REALIZADAS =====
    
    function carregarListaImportacoesRealizadas() {
        console.log('🔄 CARREGANDO LISTA DE IMPORTAÇÕES REALIZADAS...');
        console.log('URL:', '{{ route("telecom.gestao-registros.listar-tratamento") }}');
        
        // Mostrar loading
        $('#tbody-importacoes-realizadas').html('<tr><td colspan="7" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando importações...</td></tr>');
        
        $.ajax({
            url: routeListarTratamento,
            type: 'GET',
            success: function(response) {
                console.log('✅ RESPOSTA RECEBIDA:', response);
                console.log('Success:', response.success);
                console.log('Dados:', response.dados);
                console.log('Quantidade de registros:', response.dados ? response.dados.length : 0);
                
                if (response.success && response.dados && response.dados.length > 0) {
                    console.log('📊 Atualizando tabela com', response.dados.length, 'registros');
                    atualizarListaImportacoes(response.dados);
                } else {
                    console.warn('⚠️ Nenhum dado encontrado ou resposta inválida');
                    $('#tbody-importacoes-realizadas').html('<tr><td colspan="7" class="text-center text-muted">Nenhuma importação encontrada</td></tr>');
                    $('#thead-importacoes').empty();
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ ERRO ao carregar importações:');
                console.error('Status:', status);
                console.error('Error:', error);
                console.error('Response:', xhr.responseText);
                console.error('Status Code:', xhr.status);
                $('#tbody-importacoes-realizadas').html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar dados (Código: ' + xhr.status + ')</td></tr>');
            }
        });
    }
    
    function atualizarListaImportacoes(dados) {
        console.log('📝 ATUALIZANDO LISTA DE IMPORTAÇÕES');
        console.log('Dados recebidos:', dados);
        console.log('Tipo de dados:', typeof dados);
        console.log('É array?', Array.isArray(dados));
        console.log('Quantidade:', dados ? dados.length : 0);
        
        var tbody = $('#tbody-importacoes-realizadas');
        var thead = $('#thead-importacoes');
        
        console.log('Tbody encontrado?', tbody.length > 0);
        console.log('Thead encontrado?', thead.length > 0);
        
        tbody.empty();
        thead.empty();
        
        if (dados && dados.length > 0) {
            console.log('✅ Processando', dados.length, 'registros');
            
            // Adicionar totalizador se houver mais de 1 registro
            if (dados.length > 1) {
                var totalTelefones = dados.reduce(function(sum, item) { return sum + parseInt(item.qtd_telefones || 0); }, 0);
                var totalValor = dados.reduce(function(sum, item) { return sum + parseFloat(item.valor_total || 0); }, 0);
                
                console.log('Total telefones:', totalTelefones);
                console.log('Total valor:', totalValor);
                
                thead.html(
                    '<tr>' +
                        '<th colspan="7" style="font-size: 11px; padding: 6px; text-align: center; background-color: #343a40; color: white;">' +
                            '<i class="fas fa-calculator me-1"></i>' +
                            '<strong>TOTAL GERAL:</strong> ' + totalTelefones + ' telefones | ' +
                            'R$ ' + totalValor.toFixed(2).replace('.', ',') +
                        '</th>' +
                    '</tr>'
                );
            }
            
            // Adicionar linhas
            dados.forEach(function(item, index) {
                console.log('Processando item', index + 1, ':', item);
                
                var linha = '<tr>' +
                    '<td style="padding: 4px;">' + (item.empresa || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.operadora || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.conta || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.data_vencimento || 'N/A') + '</td>' +
                    '<td style="padding: 4px; text-align: center;">' + (item.qtd_telefones || 0) + '</td>' +
                    '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_total || 0).toFixed(2).replace('.', ',')) + '</td>' +
                    '<td style="padding: 4px; text-align: center;">' +
                        '<button class="btn btn-danger btn-xs excluir-importacao" ' +
                            'data-id-empresa="' + item.id_empresa + '" ' +
                            'data-id-operadora="' + item.id_operadora + '" ' +
                            'data-id-conta="' + item.id_conta + '" ' +
                            'data-vencimento="' + item.data_vencimento + '" ' +
                            'data-empresa-nome="' + item.empresa + '" ' +
                            'data-operadora-nome="' + item.operadora + '" ' +
                            'data-conta-nome="' + item.conta + '" ' +
                            'title="Excluir Importação" style="font-size: 10px; padding: 2px 6px;">' +
                            '<i class="fas fa-trash"></i>' +
                        '</button>' +
                    '</td>' +
                    '</tr>';
                tbody.append(linha);
            });
            
            console.log('✅ Tabela atualizada com sucesso!');
            console.log('Linhas na tabela:', tbody.find('tr').length);
            
            // Event handler para excluir
            $('.excluir-importacao').off('click').on('click', function() {
                console.log('Botão excluir clicado');
                
                var $btn = $(this);
                var idEmpresa = $btn.attr('data-id-empresa') || $btn.data('id-empresa');
                var idOperadora = $btn.attr('data-id-operadora') || $btn.data('id-operadora');
                var idConta = $btn.attr('data-id-conta') || $btn.data('id-conta');
                var vencimento = $btn.attr('data-vencimento') || $btn.data('vencimento');
                var empresaNome = $btn.data('empresa-nome');
                var operadoraNome = $btn.data('operadora-nome');
                var contaNome = $btn.data('conta-nome');
                
                console.log('Dados da exclusão:', {
                    idEmpresa, idOperadora, idConta, vencimento,
                    empresaNome, operadoraNome, contaNome
                });
                
                // Confirmar exclusão - mostrar apenas conta e vencimento
                if (confirm('Deseja excluir a importação?\n\n' +
                           'Conta: ' + contaNome + '\n' +
                           'Vencimento: ' + vencimento + '\n\n' +
                           'Esta ação não pode ser desfeita!')) {
                    excluirImportacao(idEmpresa, idOperadora, idConta, vencimento, contaNome, vencimento, $btn);
                }
            });
        } else {
            console.warn('⚠️ Nenhum dado para exibir');
            tbody.html('<tr><td colspan="7" class="text-center text-muted">Nenhuma importação encontrada</td></tr>');
        }
    }

    function mostrarConsultaImportacaoTelefonia() {
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-importacoes-vivo-txt').hide();
        $('#lista-detalhe-vivo-txt').hide();
        $('#lista-importacoes-realizadas').show();
        $('#btn-mostrar-importacao-telefonia').removeClass('btn-secondary').addClass('btn-info active');
        $('#btn-mostrar-dados-cadastrais, #btn-mostrar-vivo-txt, #btn-mostrar-detalhe-vivo-txt').removeClass('btn-info active').addClass('btn-secondary');
        carregarListaImportacoesRealizadas();
    }

    function mostrarConsultaDadosCadastrais() {
        $('#lista-importacoes-realizadas').hide();
        $('#lista-importacoes-vivo-txt').hide();
        $('#lista-detalhe-vivo-txt').hide();
        $('#lista-importacoes-cadastrais').show();
        $('#btn-mostrar-dados-cadastrais').removeClass('btn-secondary').addClass('btn-info active');
        $('#btn-mostrar-importacao-telefonia, #btn-mostrar-vivo-txt, #btn-mostrar-detalhe-vivo-txt').removeClass('btn-info active').addClass('btn-secondary');
        carregarListaDadosCadastrais();
    }

    function atualizarContadorDadosCadastrais(total) {
        var $num = $('#total-dados-cadastrais .qtd-cadastro-num');
        var $label = $('#total-dados-cadastrais .qtd-cadastro-label');
        if (!$num.length) {
            return;
        }
        if (total === null || total === undefined) {
            $num.text('...');
            $label.text('registros importados');
            return;
        }
        var n = parseInt(total, 10) || 0;
        $num.text(n.toLocaleString('pt-BR'));
        $label.text(n === 1 ? 'registro importado' : 'registros importados');
    }

    function escaparHtmlImportacao(valor) {
        return $('<div>').text(valor == null ? '' : String(valor)).html();
    }

    function carregarListaDadosCadastrais() {
        var $tbody = $('#tbody-importacoes-cadastrais');
        if (!$tbody.length) {
            return;
        }
        $tbody.html('<tr><td colspan="9" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando dados cadastrais...</td></tr>');
        atualizarContadorDadosCadastrais(null);
        $.ajax({
            url: '{{ route("telecom-importacao.dados-cadastrais.listar") }}',
            type: 'GET',
            success: function(response) {
                if (!response.success) {
                    $tbody.html('<tr><td colspan="9" class="text-center text-danger">Erro ao carregar dados cadastrais.</td></tr>');
                    return;
                }
                var dados = response.dados || [];
                atualizarContadorDadosCadastrais(dados.length);
                if (!dados.length) {
                    $tbody.html('<tr><td colspan="9" class="text-center text-muted">Nenhum registro cadastral importado.</td></tr>');
                    return;
                }
                var html = '';
                dados.forEach(function(item) {
                    html += '<tr>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.empresa || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.colaborador || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.telefone || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.plano || '-') + '</td>' +
                        '<td style="padding: 4px; text-align: right;">' + escaparHtmlImportacao(item.valor != null && item.valor !== '' ? item.valor : '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.contratados || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.cc1 || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.cc2 || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.cc3 || '-') + '</td>' +
                        '</tr>';
                });
                $tbody.html(html);
            },
            error: function() {
                $tbody.html('<tr><td colspan="9" class="text-center text-danger">Erro ao carregar dados cadastrais.</td></tr>');
            }
        });
    }

    function mostrarConsultaVivoTxt() {
        $('#lista-importacoes-realizadas').hide();
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-detalhe-vivo-txt').hide();
        $('#lista-importacoes-vivo-txt').show();
        $('#btn-mostrar-vivo-txt').removeClass('btn-secondary').addClass('btn-info active');
        $('#btn-mostrar-importacao-telefonia, #btn-mostrar-dados-cadastrais, #btn-mostrar-detalhe-vivo-txt').removeClass('btn-info active').addClass('btn-secondary');
        carregarListaVivoTxt();
    }

    function carregarListaVivoTxt() {
        var $tbody = $('#tbody-importacoes-vivo-txt');
        var $thead = $('#thead-vivo-txt');
        if (!$tbody.length) return;
        $thead.empty();
        $tbody.html('<tr><td colspan="7" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando arquivo Vivo TXT...</td></tr>');
        $.ajax({
            url: '{{ route("telecom-importacao.vivo-txt.listar") }}',
            type: 'GET',
            success: function(response) {
                if (!response.success) {
                    $tbody.html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar o arquivo Vivo TXT.</td></tr>');
                    return;
                }
                var dados = response.dados || [];
                if (!dados.length) {
                    $tbody.html('<tr><td colspan="7" class="text-center text-muted">Nenhuma importação encontrada</td></tr>');
                    return;
                }
                if (dados.length > 1) {
                    var totalTelefones = dados.reduce(function(sum, item) { return sum + parseInt(item.qtd_telefones || 0, 10); }, 0);
                    var totalValor = dados.reduce(function(sum, item) { return sum + parseFloat(item.valor_total || 0); }, 0);
                    $thead.html(
                        '<tr>' +
                            '<th colspan="7" style="font-size: 11px; padding: 6px; text-align: center; background-color: #343a40; color: white;">' +
                                '<i class="fas fa-calculator me-1"></i>' +
                                '<strong>TOTAL GERAL:</strong> ' + totalTelefones + ' telefones | ' +
                                'R$ ' + totalValor.toFixed(2).replace('.', ',') +
                            '</th>' +
                        '</tr>'
                    );
                }
                var html = '';
                dados.forEach(function(item) {
                    html += '<tr>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.empresa || 'N/A') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.operadora || 'N/A') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.conta || 'N/A') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.data_vencimento || 'N/A') + '</td>' +
                        '<td style="padding: 4px; text-align: center;">' + (item.qtd_telefones || 0) + '</td>' +
                        '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_total || 0).toFixed(2).replace('.', ',')) + '</td>' +
                        '<td style="padding: 4px; text-align: center; white-space: nowrap;">' +
                            '<button class="btn btn-success btn-xs transferir-vivo-txt" ' +
                                'data-id-empresa="' + item.id_empresa + '" ' +
                                'data-id-operadora="' + item.id_operadora + '" ' +
                                'data-id-conta="' + item.id_conta + '" ' +
                                'data-vencimento="' + escaparHtmlImportacao(item.data_vencimento || '') + '" ' +
                                'data-conta-nome="' + escaparHtmlImportacao(item.conta || '') + '" ' +
                                'title="Transferir para Vivo Tabulador" style="font-size: 10px; padding: 2px 6px; margin-right: 4px;">' +
                                '<i class="fas fa-share"></i>' +
                            '</button>' +
                            '<button class="btn btn-danger btn-xs excluir-vivo-txt" ' +
                                'data-id-empresa="' + item.id_empresa + '" ' +
                                'data-id-operadora="' + item.id_operadora + '" ' +
                                'data-id-conta="' + item.id_conta + '" ' +
                                'data-vencimento="' + escaparHtmlImportacao(item.data_vencimento || '') + '" ' +
                                'data-conta-nome="' + escaparHtmlImportacao(item.conta || '') + '" ' +
                                'title="Excluir Importação" style="font-size: 10px; padding: 2px 6px;">' +
                                '<i class="fas fa-trash"></i>' +
                            '</button>' +
                        '</td>' +
                        '</tr>';
                });
                $tbody.html(html);
                $('#tbody-importacoes-vivo-txt .transferir-vivo-txt').off('click').on('click', function() {
                    var $btn = $(this);
                    var contaNome = $btn.attr('data-conta-nome') || '';
                    var vencimento = $btn.attr('data-vencimento') || '';
                    if (!confirm('Transferir os registros considerados deste vencimento para a importação Vivo Tabulador?\n\nConta: ' + contaNome + '\nVencimento: ' + vencimento + '\n\nO telefone será gravado sem espaços e traços, e as regras do tabulador Vivo serão aplicadas em seguida.')) {
                        return;
                    }
                    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                    $.ajax({
                        url: '{{ route("telecom-importacao.vivo-txt.transferir") }}',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            id_empresa: $btn.attr('data-id-empresa'),
                            id_operadora: $btn.attr('data-id-operadora'),
                            id_conta: $btn.attr('data-id-conta'),
                            data_vencimento: vencimento
                        },
                        success: function(resp) {
                            alert(resp.message || 'Transferência concluída.');
                            $btn.prop('disabled', false).html('<i class="fas fa-share"></i>');
                        },
                        error: function(xhr) {
                            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao transferir os registros.';
                            alert(msg);
                            $btn.prop('disabled', false).html('<i class="fas fa-share"></i>');
                        }
                    });
                });
                $('#tbody-importacoes-vivo-txt .excluir-vivo-txt').off('click').on('click', function() {
                    var $btn = $(this);
                    var contaNome = $btn.attr('data-conta-nome') || '';
                    var vencimento = $btn.attr('data-vencimento') || '';
                    if (!confirm('Deseja excluir a importação?\n\nConta: ' + contaNome + '\nVencimento: ' + vencimento + '\n\nEsta ação não pode ser desfeita!')) {
                        return;
                    }
                    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                    $.ajax({
                        url: '{{ route("telecom-importacao.vivo-txt.excluir") }}',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            id_empresa: $btn.attr('data-id-empresa'),
                            id_operadora: $btn.attr('data-id-operadora'),
                            id_conta: $btn.attr('data-id-conta'),
                            data_vencimento: vencimento
                        },
                        success: function(resp) {
                            if (resp.success) {
                                alert(resp.message || 'Exclusão realizada com sucesso!');
                                carregarListaVivoTxt();
                            } else {
                                alert('Erro: ' + (resp.message || 'Erro desconhecido'));
                                $btn.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                            }
                        },
                        error: function(xhr) {
                            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir importação.';
                            alert(msg);
                            $btn.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                        }
                    });
                });
            },
            error: function() {
                $tbody.html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar o arquivo Vivo TXT.</td></tr>');
            }
        });
    }

    function limparDetalheVivoTxt() {
        $('#total-detalhe-vivo-txt').text('');
        $('#aviso-detalhe-vivo-txt').show().text('Selecione um telefone para ver os registros.');
        $('#tabela-detalhe-vivo-txt').hide();
        $('#tbody-detalhe-vivo-txt').empty();
    }

    function mostrarConsultaDetalheVivoTxt() {
        $('#lista-importacoes-realizadas').hide();
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-importacoes-vivo-txt').hide();
        $('#lista-detalhe-vivo-txt').show();
        $('#btn-mostrar-detalhe-vivo-txt').removeClass('btn-secondary').addClass('btn-info active');
        $('#btn-mostrar-importacao-telefonia, #btn-mostrar-dados-cadastrais, #btn-mostrar-vivo-txt').removeClass('btn-info active').addClass('btn-secondary');
        carregarTelefonesDetalheVivoTxt();
    }

    function carregarTelefonesDetalheVivoTxt() {
        var $select = $('#select-telefone-vivo-txt');
        limparDetalheVivoTxt();
        $select.html('<option value="">Carregando telefones...</option>');
        $.ajax({
            url: '{{ route("telecom-importacao.vivo-txt.telefones") }}',
            type: 'GET',
            success: function(response) {
                var html = '<option value="">Selecione o telefone</option>';
                if (response.success && response.telefones) {
                    response.telefones.forEach(function(telefone) {
                        html += '<option value="' + escaparHtmlImportacao(telefone) + '">' + escaparHtmlImportacao(telefone) + '</option>';
                    });
                }
                $select.html(html);
            },
            error: function() {
                $select.html('<option value="">Selecione o telefone</option>');
                $('#aviso-detalhe-vivo-txt').text('Erro ao carregar os telefones importados.');
            }
        });
    }

    function carregarDetalheVivoTxt() {
        var telefone = $('#select-telefone-vivo-txt').val();
        if (!telefone) {
            limparDetalheVivoTxt();
            return;
        }
        var somenteAcimaZero = $('#select-valor-vivo-txt').val() === 'acima_zero';
        var considerado = $('#select-considerado-vivo-txt').val() || '';
        var $tbody = $('#tbody-detalhe-vivo-txt');
        $('#aviso-detalhe-vivo-txt').hide();
        $('#tabela-detalhe-vivo-txt').show();
        $('#total-detalhe-vivo-txt').text('');
        $tbody.html('<tr><td colspan="17" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando registros do telefone...</td></tr>');
        $.ajax({
            url: '{{ route("telecom-importacao.vivo-txt.detalhe") }}',
            type: 'GET',
            data: {
                telefone: telefone,
                valor: somenteAcimaZero ? 'acima_zero' : '',
                considerado: considerado
            },
            success: function(response) {
                if (!response.success) {
                    $tbody.html('<tr><td colspan="17" class="text-center text-danger">Erro ao carregar o detalhe do telefone.</td></tr>');
                    return;
                }
                var dados = response.dados || [];
                var total = dados.length;
                $('#total-detalhe-vivo-txt').text(total.toLocaleString('pt-BR') + (total === 1 ? ' registro' : ' registros'));
                if (!total) {
                    var vazio = 'Nenhum registro para este telefone.';
                    if (considerado === 'considerados' && somenteAcimaZero) {
                        vazio = 'Nenhum registro considerado com valor acima de zero para este telefone.';
                    } else if (considerado === 'considerados') {
                        vazio = 'Nenhum registro considerado para este telefone.';
                    } else if (considerado === 'nao_considerados' && somenteAcimaZero) {
                        vazio = 'Nenhum registro não considerado com valor acima de zero para este telefone.';
                    } else if (considerado === 'nao_considerados') {
                        vazio = 'Nenhum registro não considerado para este telefone.';
                    } else if (somenteAcimaZero) {
                        vazio = 'Nenhum registro com valor acima de zero para este telefone.';
                    }
                    $tbody.html('<tr><td colspan="17" class="text-center text-muted">' + vazio + '</td></tr>');
                    return;
                }
                var html = '';
                dados.forEach(function(item) {
                    var quantidade = (item.quantidade === null || item.quantidade === undefined || item.quantidade === '')
                        ? '—'
                        : parseFloat(item.quantidade).toFixed(2).replace('.', ',');
                    html += '<tr>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.empresa || 'N/A') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.operadora || 'N/A') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.conta || 'N/A') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.data_vencimento || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.tipo_registro || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.grupo || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.telefone || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.data_evento || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.periodo_inicio || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.periodo_fim || '—') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacao(item.secao || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.destino || '—') + '</td>' +
                        '<td style="padding: 4px; text-align: right; white-space: nowrap;">' + quantidade + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.unidade || '—') + '</td>' +
                        '<td style="padding: 4px; text-align: right; white-space: nowrap;">R$ ' + parseFloat(item.valor || 0).toFixed(2).replace('.', ',') + '</td>' +
                        '<td style="padding: 4px; text-align: center; white-space: nowrap;">' + (item.duplicado ? 'Não' : 'Sim') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacao(item.nome_arquivo || '—') + '</td>' +
                        '</tr>';
                });
                $tbody.html(html);
            },
            error: function() {
                $tbody.html('<tr><td colspan="17" class="text-center text-danger">Erro ao carregar o detalhe do telefone.</td></tr>');
            }
        });
    }

    function inicializarConsultaImportacaoCadastro() {
        $('#btn-mostrar-importacao-telefonia').off('click.impCad').on('click.impCad', function() {
            mostrarConsultaImportacaoTelefonia();
        });
        $('#btn-mostrar-dados-cadastrais').off('click.impCad').on('click.impCad', function() {
            mostrarConsultaDadosCadastrais();
        });
        $('#btn-mostrar-vivo-txt').off('click.impCad').on('click.impCad', function() {
            mostrarConsultaVivoTxt();
        });
        $('#btn-mostrar-detalhe-vivo-txt').off('click.impCad').on('click.impCad', function() {
            mostrarConsultaDetalheVivoTxt();
        });
        $('#select-telefone-vivo-txt').off('change.impCad').on('change.impCad', function() {
            carregarDetalheVivoTxt();
        });
        $('#select-valor-vivo-txt, #select-considerado-vivo-txt').off('change.impCad').on('change.impCad', function() {
            if ($('#select-telefone-vivo-txt').val()) {
                carregarDetalheVivoTxt();
            }
        });
        $('#btn-excluir-dados-cadastrais').off('click.impCad').on('click.impCad', function() {
            if (!confirm('Excluir todos os registros da tabela de dados cadastrais?\n\nEsta ação limpa a importação cadastral e não pode ser desfeita.')) {
                return;
            }
            var $btn = $(this);
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Excluindo...');
            $.ajax({
                url: '{{ route("telecom-importacao.dados-cadastrais.excluir") }}',
                type: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    alert(response.message || 'Registros excluídos.');
                    carregarListaDadosCadastrais();
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir os registros.';
                    alert(msg);
                },
                complete: function() {
                    $btn.prop('disabled', false).html('<i class="fas fa-trash me-1"></i>Excluir todos registros');
                }
            });
        });
        $('#btn-concluir-dados-cadastrais').off('click.impCad').on('click.impCad', function() {
            if (!confirm('Concluir a regra de dados cadastrais?\n\nIsso atualiza telefones existentes, transfere telefones novos e limpa a tabela de importação cadastral.')) {
                return;
            }
            var $btn = $(this);
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Concluindo...');
            $.ajax({
                url: '{{ route("telecom-importacao.dados-cadastrais.concluir") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    id_empresa: $('#id_empresa').val() || ''
                },
                success: function(response) {
                    alert(response.message || 'Regra concluída.');
                    carregarListaDadosCadastrais();
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao concluir a regra.';
                    alert(msg);
                },
                complete: function() {
                    $btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i>Concluir');
                }
            });
        });
    }
    
    function transferirParaTratamento() {
        console.log('Iniciando transferência do histórico para tratamento...');
        
        if (!confirm('Deseja transferir todos os registros do histórico para a tabela de tratamento?\n\nEsta ação irá mover todos os registros do histórico.')) {
            return;
        }
        
        $('#btn-transferir-tratamento').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Transferindo...');
        
        $.ajax({
            url: '{{ route("tratar-telecom.transferir-tratamento") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                console.log('Resposta da transferência:', response);
                if (response.success) {
                    alert('Transferência concluída com sucesso!\n' +
                          'Registros transferidos: ' + response.quantidade_transferida + '\n' +
                          'Histórico limpo!');
                    location.reload(); // Recarregar página para atualizar lista
                } else {
                    alert('Erro na transferência: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro na transferência:', {status: status, error: error, responseText: xhr.responseText});
                alert('Erro ao transferir histórico para tratamento. Tente novamente.');
            },
            complete: function() {
                $('#btn-transferir-tratamento').prop('disabled', false).html('<i class="fas fa-undo"></i> Transferir Histórico para Tratamento');
            }
        });
    }
    
    function inicializarBotaoExportacao() {
        console.log('Inicializando botão de exportação...');
        $('#btn-exportar-integracao').off('click').on('click', function() {
            exportarArquivoIntegracao();
        });
        console.log('Botão de exportação inicializado');
    }

    function exportarArquivoIntegracao() {
        var dataHora = new Date();
        var nomeArquivo = 'Arquivo_Integracao_' +
            dataHora.getFullYear() + '-' +
            String(dataHora.getMonth() + 1).padStart(2, '0') + '-' +
            String(dataHora.getDate()).padStart(2, '0') + '.txt';
        ProgressoExportacao.executar({
            titulo: 'Arquivo de integração',
            arquivo: nomeArquivo,
            tipo: 'txt',
            estimado: 12,
            url: '{{ route("tratar-telecom.exportar-integracao") }}',
            dados: { nome_arquivo: nomeArquivo.replace(/\.txt$/i, '') }
        });
    }
    
    // Funções do subformulário Histórico
    var listaAtualHistorico = 'tratamento'; // controla qual lista está sendo exibida
    
    function carregarSubformularioAcessos() {
        console.log('Carregando subformulário de acessos...');
        
        // Mostrar mensagem inicial sem registros
        var tbody = $('#tbody-acessos');
        tbody.html('<tr><td colspan="6" style="text-align: center; padding: 20px; font-size: 12px; color: #666;">Use os filtros acima para buscar colaboradores.</td></tr>');
        
        // Limpar filtros
        $('#filtro-empresa-acessos').val('');
        $('#filtro-colaborador-acessos').val('');
        $('#filtro-status-acessos').val('');
        
        // Inicializar filtros com autofiltro (sem carregar lista automaticamente)
        inicializarFiltrosAcessos();
    }

    function carregarSubformularioRelatorios() {
        console.log('Carregando subformulário de relatórios...');
        
        $('#btn-gerar-exportacao-relatorio').off('click').on('click', function() {
            exportarResumoFechamentoRelatorios();
        });
    }
    
    function inicializarFiltrosAcessos() {
        // Usar event delegation para garantir que funciona mesmo se elementos forem recriados
        // Autofiltro para empresa
        $(document).off('change', '#filtro-empresa-acessos').on('change', '#filtro-empresa-acessos', function() {
            console.log('Filtro empresa alterado:', $(this).val());
            verificarEFiltrarAcessos();
        });
        
        // Autofiltro para colaborador (com debounce)
        var timeoutBuscaAcessos;
        $(document).off('keyup', '#filtro-colaborador-acessos').on('keyup', '#filtro-colaborador-acessos', function() {
            clearTimeout(timeoutBuscaAcessos);
            var termo = $(this).val();
            timeoutBuscaAcessos = setTimeout(function() {
                console.log('Filtro colaborador alterado:', termo);
                verificarEFiltrarAcessos();
            }, 500);
        });
        
        // Autofiltro ao pressionar Enter
        $(document).off('keypress', '#filtro-colaborador-acessos').on('keypress', '#filtro-colaborador-acessos', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                clearTimeout(timeoutBuscaAcessos);
                verificarEFiltrarAcessos();
            }
        });
        
        // Autofiltro para status
        $(document).off('change', '#filtro-status-acessos').on('change', '#filtro-status-acessos', function() {
            console.log('Filtro status alterado:', $(this).val());
            verificarEFiltrarAcessos();
        });
        
        // Botão limpar
        $(document).off('click', '#btn-limpar-filtros-acessos').on('click', '#btn-limpar-filtros-acessos', function() {
            $('#filtro-empresa-acessos').val('');
            $('#filtro-colaborador-acessos').val('');
            $('#filtro-status-acessos').val('');
            // Mostrar mensagem inicial
            var tbody = $('#tbody-acessos');
            tbody.html('<tr><td colspan="6" style="text-align: center; padding: 20px; font-size: 12px; color: #666;">Use os filtros acima para buscar colaboradores.</td></tr>');
        });
        
        // Botão Ativar Lote
        $(document).off('click', '#btn-ativar-lote-acessos').on('click', '#btn-ativar-lote-acessos', function() {
            ativarLoteAcessos();
        });
        
        // Botão Desativar Lote
        $(document).off('click', '#btn-desativar-lote-acessos').on('click', '#btn-desativar-lote-acessos', function() {
            desativarLoteAcessos();
        });
    }
    
    function ativarLoteAcessos() {
        var empresaId = $('#filtro-empresa-acessos').val() || '';
        var colaboradorNome = $('#filtro-colaborador-acessos').val() || '';
        var statusLogin = $('#filtro-status-acessos').val() || '';
        
        // Verificar se há filtros preenchidos
        var temFiltro = (empresaId && empresaId !== '') || (colaboradorNome && colaboradorNome.trim() !== '') || (statusLogin && statusLogin !== '' && statusLogin !== 'todos');
        
        if (!temFiltro) {
            alert('Por favor, aplique filtros antes de ativar em lote.');
            return;
        }
        
        if (!confirm('ATENÇÃO: Deseja ATIVAR o login para TODOS os colaboradores que aparecerem no filtro?\n\n' +
                    'A ação irá:\n' +
                    '- Gerar login para quem não tem\n' +
                    '- Definir senha com 5 primeiros dígitos do CPF para quem não tem senha\n' +
                    '- Definir perfil "user" para quem não tem perfil\n' +
                    '- IGNORAR colaboradores sem CPF\n\n' +
                    'Deseja continuar?')) {
            return;
        }
        
        $.ajax({
            url: '{{ url("/telecom-colaboradores/ativar-lote") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                empresa: empresaId,
                colaborador: colaboradorNome,
                status: statusLogin
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            beforeSend: function() {
                var btn = $('#btn-ativar-lote-acessos');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processando...');
            },
            success: function(response) {
                $('#btn-ativar-lote-acessos').prop('disabled', false).html('<i class="fas fa-check-circle"></i> Ativar Lote');
                
                if (response && response.success) {
                    var mensagem = '✓ Processamento concluído!\n\n';
                    mensagem += 'Total processados: ' + (response.total || 0) + '\n';
                    mensagem += 'Ativados: ' + (response.ativados || 0) + '\n';
                    mensagem += 'Ignorados (sem CPF): ' + (response.sem_cpf || 0) + '\n';
                    if (response.erros && response.erros > 0) {
                        mensagem += 'Erros: ' + response.erros;
                    }
                    alert(mensagem);
                    carregarListaAcessos();
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                $('#btn-ativar-lote-acessos').prop('disabled', false).html('<i class="fas fa-check-circle"></i> Ativar Lote');
                console.error('Erro ao ativar lote:', error);
                var errorMsg = 'Erro ao processar ativação em lote.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function desativarLoteAcessos() {
        var empresaId = $('#filtro-empresa-acessos').val() || '';
        var colaboradorNome = $('#filtro-colaborador-acessos').val() || '';
        var statusLogin = $('#filtro-status-acessos').val() || '';
        
        // Verificar se há filtros preenchidos
        var temFiltro = (empresaId && empresaId !== '') || (colaboradorNome && colaboradorNome.trim() !== '') || (statusLogin && statusLogin !== '' && statusLogin !== 'todos');
        
        if (!temFiltro) {
            alert('Por favor, aplique filtros antes de desativar em lote.');
            return;
        }
        
        if (!confirm('ATENÇÃO: Deseja DESATIVAR o login para TODOS os colaboradores que aparecerem no filtro?\n\n' +
                    'Esta ação irá remover o login e senha de todos os colaboradores selecionados.\n\n' +
                    'Deseja continuar?')) {
            return;
        }
        
        $.ajax({
            url: '{{ url("/telecom-colaboradores/desativar-lote") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                empresa: empresaId,
                colaborador: colaboradorNome,
                status: statusLogin
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            beforeSend: function() {
                var btn = $('#btn-desativar-lote-acessos');
                btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processando...');
            },
            success: function(response) {
                $('#btn-desativar-lote-acessos').prop('disabled', false).html('<i class="fas fa-ban"></i> Desativar Lote');
                
                if (response && response.success) {
                    var mensagem = '✓ Processamento concluído!\n\n';
                    mensagem += 'Total desativados: ' + (response.total || 0);
                    alert(mensagem);
                    carregarListaAcessos();
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                $('#btn-desativar-lote-acessos').prop('disabled', false).html('<i class="fas fa-ban"></i> Desativar Lote');
                console.error('Erro ao desativar lote:', error);
                var errorMsg = 'Erro ao processar desativação em lote.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function verificarEFiltrarAcessos() {
        var empresa = $('#filtro-empresa-acessos').val() || '';
        var colaborador = $('#filtro-colaborador-acessos').val() || '';
        var status = $('#filtro-status-acessos').val() || '';
        
        // Se há pelo menos um filtro preenchido, carregar lista
        if ((empresa && empresa !== '') || (colaborador && colaborador.trim() !== '') || (status && status !== '' && status !== 'todos')) {
            carregarListaAcessos();
        } else {
            // Se não há filtros, mostrar mensagem inicial
            var tbody = $('#tbody-acessos');
            tbody.html('<tr><td colspan="6" style="text-align: center; padding: 20px; font-size: 12px; color: #666;">Use os filtros acima para buscar colaboradores.</td></tr>');
        }
    }
    
    function carregarListaAcessos() {
        var empresaId = $('#filtro-empresa-acessos').val() || '';
        var colaboradorNome = $('#filtro-colaborador-acessos').val() || '';
        var statusLogin = $('#filtro-status-acessos').val() || '';
        
        // Verificar se há pelo menos um filtro preenchido
        var temFiltro = (empresaId && empresaId !== '') || (colaboradorNome && colaboradorNome.trim() !== '') || (statusLogin && statusLogin !== '' && statusLogin !== 'todos');
        
        if (!temFiltro) {
            var tbody = $('#tbody-acessos');
            tbody.html('<tr><td colspan="6" style="text-align: center; padding: 20px; font-size: 12px; color: #666;">Use os filtros acima para buscar colaboradores.</td></tr>');
            return;
        }
        
        console.log('Carregando lista de acessos com filtros:', {
            empresa: empresaId,
            colaborador: colaboradorNome,
            status: statusLogin
        });
        
        // Mostrar loading
        var tbody = $('#tbody-acessos');
        tbody.empty();
        tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-spinner fa-spin me-1"></i>Carregando...</td></tr>');
        
        // Preparar dados do filtro
        var dadosFiltro = {};
        if (empresaId && empresaId !== '') {
            dadosFiltro.empresa = empresaId;
        }
        if (colaboradorNome && colaboradorNome.trim() !== '') {
            dadosFiltro.search = colaboradorNome.trim();
        }
        if (statusLogin && statusLogin !== '' && statusLogin !== 'todos') {
            dadosFiltro.status_login = statusLogin;
        }
        
        console.log('Dados enviados:', dadosFiltro);
        
        // Usar URL direta para garantir que funcione
        var urlAcessos = '{{ url("/telecom-colaboradores/acessos") }}';
        console.log('URL da rota:', urlAcessos);
        
        $.ajax({
            url: urlAcessos,
            type: 'GET',
            data: dadosFiltro,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                console.log('Resposta recebida:', response);
                var tbody = $('#tbody-acessos');
                tbody.empty();
                
                // Verificar se response é válido
                if (!response) {
                    console.error('Resposta vazia ou inválida');
                    tbody.append('<tr><td colspan="6" class="text-center text-danger" style="font-size: 11px;">Erro: Resposta inválida do servidor.</td></tr>');
                    return;
                }
                
                // Verificar se há colaboradores
                var colaboradores = response.colaboradores || [];
                if (Array.isArray(colaboradores) && colaboradores.length > 0) {
                    colaboradores.forEach(function(colaborador) {
                        var statusLoginText = colaborador.login_ativo ? 'Ativo' : 'Inativo';
                        var statusLoginBadge = colaborador.login_ativo 
                            ? '<span class="badge badge-success" style="font-size: 10px;">Ativo</span>'
                            : '<span class="badge badge-secondary" style="font-size: 10px;">Inativo</span>';
                        
                        var perfilText = colaborador.perfil ? '<span class="badge badge-info" style="font-size: 10px;">' + colaborador.perfil.charAt(0).toUpperCase() + colaborador.perfil.slice(1) + '</span>' : '<span class="text-muted">-</span>';
                        
                        // Se não tem CPF, mostrar "Sem CPF" e desabilitar botão
                        var temCpf = colaborador.cpf && colaborador.cpf.trim() !== '';
                        var btnClass = colaborador.login_ativo ? 'btn-danger' : 'btn-success';
                        var btnTexto = colaborador.login_ativo ? 'Desativar' : 'Ativar';
                        var btnIcon = colaborador.login_ativo ? 'fa-ban' : 'fa-check';
                        
                        var acoesHtml = '';
                        // Botão Editar (sempre disponível)
                        acoesHtml += '<button type="button" class="btn btn-sm btn-info" onclick="editarAcessoColaborador(' + colaborador.id + ')" style="font-size: 10px; padding: 2px 8px; margin-right: 2px;" title="Editar Login/CPF/Senha">' +
                            '<i class="fas fa-edit"></i> Editar' +
                            '</button>';
                        // Botão Ativar/Desativar (somente se tiver CPF)
                        if (temCpf) {
                            acoesHtml += '<button type="button" class="btn btn-sm ' + btnClass + '" onclick="toggleLoginAcesso(' + colaborador.id + ', \'' + colaborador.nome_colaborador.replace(/'/g, "\\'") + '\', ' + (colaborador.login_ativo ? 'true' : 'false') + ')" style="font-size: 10px; padding: 2px 8px;" title="Ativar/Desativar Login">' +
                                '<i class="fas ' + btnIcon + '"></i> ' + btnTexto +
                                '</button>';
                        } else {
                            acoesHtml += '<span class="badge badge-warning" style="font-size: 10px;">Sem CPF</span>';
                        }
                        
                        var row = '<tr>' +
                            '<td style="font-size: 11px;">' + (colaborador.empresa || 'N/A') + '</td>' +
                            '<td style="font-size: 11px;">' + (colaborador.nome_colaborador || 'N/A') + '</td>' +
                            '<td style="font-size: 11px;">' + (colaborador.cpf || 'Sem CPF') + '</td>' +
                            '<td style="font-size: 11px;">' + perfilText + '</td>' +
                            '<td style="font-size: 11px;">' + statusLoginBadge + '</td>' +
                            '<td style="font-size: 11px;">' + acoesHtml + '</td>' +
                        '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 11px;">Nenhum colaborador encontrado com os filtros aplicados.</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar acessos:', {
                    status: status,
                    error: error,
                    responseText: xhr.responseText,
                    statusCode: xhr.status
                });
                var tbody = $('#tbody-acessos');
                tbody.empty();
                var errorMsg = 'Erro ao carregar colaboradores.';
                if (xhr.status === 403) {
                    errorMsg = 'Você não tem permissão para visualizar colaboradores.';
                } else if (xhr.status === 404) {
                    errorMsg = 'Rota não encontrada. Verifique se a rota está configurada.';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                tbody.append('<tr><td colspan="6" class="text-center text-danger" style="font-size: 11px;">' + errorMsg + '</td></tr>');
            }
        });
    }
    
    function toggleLoginAcesso(id, nomeColaborador, estaAtivo) {
        var acao = estaAtivo ? 'desativar' : 'ativar';
        
        if (!confirm('Tem certeza que deseja ' + acao + ' o login do colaborador "' + nomeColaborador + '"?\n\n' + 
                    (estaAtivo ? 'O login será desativado.' : 'O login será ativado e a senha será os primeiros 6 dígitos do CPF.'))) {
            return;
        }
        
        $.ajax({
            url: '{{ url("/telecom-colaboradores") }}/' + id + '/toggle-login',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success) {
                    alert('✓ ' + (response.message || 'Login atualizado com sucesso!'));
                    carregarListaAcessos();
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao ' + acao + ' login:', error);
                var errorMsg = 'Erro ao ' + acao + ' login.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function editarAcessoColaborador(id) {
        console.log('Editando acesso do colaborador ID:', id);
        
        $.ajax({
            url: '{{ url("/telecom-colaboradores") }}/' + id + '/edit',
            type: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success && response.colaborador) {
                    var col = response.colaborador;
                    
                    $('#colaborador_id_acesso_editar').val(col.id);
                    $('#nome_colaborador_acesso_editar').val(col.nome_colaborador || '');
                    $('#cpf_acesso_editar').val(col.cpf || '');
                    $('#perfil_acesso_editar').val(col.perfil || '');
                    // Se tem login, está ativo (1), senão está inativo (0)
                    var loginAtivo = col.login && col.login.trim() !== '';
                    $('#login_ativo_editar').prop('checked', loginAtivo);
                    $('#senha_acesso_editar').val('');
                    $('#gerar_senha_cpf_editar').prop('checked', false);
                    
                    // Ajustar z-index para ficar na frente se houver outros modais
                    $('#modalEditarAcessoColaborador').css('z-index', '1060');
                    $('#modalEditarAcessoColaborador .modal-dialog').css('z-index', '1061');
                    $('#modalEditarAcessoColaborador').modal('show');
                } else {
                    alert('Erro ao carregar dados do colaborador.');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar colaborador:', error);
                alert('Erro ao carregar dados do colaborador.');
            }
        });
    }
    
    function fecharModalEditarAcesso() {
        $('#modalEditarAcessoColaborador').modal('hide');
        setTimeout(function() {
            // Limpar campos
            $('#form-editar-acesso-colaborador')[0].reset();
            $('#colaborador_id_acesso_editar').val('');
            // Remover backdrops extras se necessário
            var backdrops = $('.modal-backdrop');
            if (backdrops.length > 1) {
                backdrops.slice(1).remove();
            }
            if ($('.modal.show').length === 0) {
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': ''});
                $('.modal-backdrop').remove();
            }
        }, 300);
    }
    
    function salvarEdicaoAcesso() {
        var colaboradorId = $('#colaborador_id_acesso_editar').val();
        var cpf = $('#cpf_acesso_editar').val();
        var perfil = $('#perfil_acesso_editar').val();
        var loginAtivo = $('#login_ativo_editar').is(':checked');
        var senha = $('#senha_acesso_editar').val();
        var gerarSenhaCpf = $('#gerar_senha_cpf_editar').is(':checked');
        
        if (!cpf || cpf.trim() === '') {
            alert('CPF é obrigatório!');
            $('#cpf_acesso_editar').focus();
            return;
        }
        
        // Se marcou para gerar senha do CPF, calcular
        if (gerarSenhaCpf && cpf) {
            var cpfLimpo = cpf.replace(/[^0-9]/g, '');
            senha = senha || ''; // Se não tiver senha digitada, usar CPF
            if (!senha || senha.trim() === '') {
                senha = cpfLimpo.substring(0, 6);
            }
        }
        
        // Se login está ativo e não tem login cadastrado, gerar baseado no nome
        var nomeColaborador = $('#nome_colaborador_acesso_editar').val();
        var login = null;
        if (loginAtivo) {
            // Se não tem login, será gerado no backend baseado no nome
            // Por enquanto, enviamos null e o backend gerará se necessário
            login = null;
        }
        
        var dados = {
            _token: '{{ csrf_token() }}',
            cpf: cpf,
            perfil: perfil || null,
            login_ativo: loginAtivo,
            senha: (senha && senha.trim() !== '') ? senha : null, // Se senha estiver vazia, não atualizar
            gerar_senha_cpf: gerarSenhaCpf
        };
        
        console.log('Salvando edição de acesso:', dados);
        
        $.ajax({
            url: '{{ url("/telecom-colaboradores") }}/' + colaboradorId + '/atualizar-acesso',
            type: 'POST',
            data: dados,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success) {
                    alert('✓ ' + (response.message || 'Acesso atualizado com sucesso!'));
                    fecharModalEditarAcesso();
                    carregarListaAcessos();
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao atualizar acesso:', error);
                var errorMsg = 'Erro ao atualizar acesso.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var errors = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    errorMsg = errors;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Checkbox para gerar senha do CPF
    $(document).on('change', '#gerar_senha_cpf_editar', function() {
        if ($(this).is(':checked')) {
            var cpf = $('#cpf_acesso_editar').val();
            if (cpf) {
                var cpfLimpo = cpf.replace(/[^0-9]/g, '');
                var senhaGerada = cpfLimpo.substring(0, 6);
                $('#senha_acesso_editar').val(senhaGerada);
                $('#senha_acesso_editar').prop('readonly', true).css('background-color', '#e9ecef');
            }
        } else {
            $('#senha_acesso_editar').val('');
            $('#senha_acesso_editar').prop('readonly', false).css('background-color', '');
        }
    });
    
    // Atualizar senha quando CPF mudar (se checkbox estiver marcado)
    $(document).on('input', '#cpf_acesso_editar', function() {
        if ($('#gerar_senha_cpf_editar').is(':checked')) {
            var cpf = $(this).val();
            var cpfLimpo = cpf.replace(/[^0-9]/g, '');
            var senhaGerada = cpfLimpo.substring(0, 6);
            $('#senha_acesso_editar').val(senhaGerada);
        }
    });
    
    // Disponibilizar funções globalmente
    window.toggleLoginAcesso = toggleLoginAcesso;
    window.carregarListaAcessos = carregarListaAcessos;
    
    // ============ GESTÃO DE PERFIS ============
    
    // Abrir modal de lista de perfis
    $(document).off('click', '#btn-editar-perfil-acessos').on('click', '#btn-editar-perfil-acessos', function() {
        $('#modalListaPerfis').modal('show');
        carregarListaPerfis();
    });
    
    // Carregar lista de perfis
    function carregarListaPerfis() {
        var tbody = $('#tbody-lista-perfis');
        tbody.html('<tr><td colspan="4" class="text-center"><i class="fas fa-spinner fa-spin"></i> Carregando...</td></tr>');
        
        var url = '{{ route("telecom-perfis.list") }}';
        console.log('Carregando perfis de:', url);
        
        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                console.log('Resposta recebida:', response);
                var html = '';
                
                // Verificar se há erro na resposta
                if (response.error) {
                    tbody.html('<tr><td colspan="4" class="text-center text-danger">' + (response.message || 'Erro ao carregar perfis') + '</td></tr>');
                    return;
                }
                
                if (response.perfis && response.perfis.length > 0) {
                    response.perfis.forEach(function(perfil) {
                        var statusBadge = (perfil.ativo === true || perfil.ativo === 1) 
                            ? '<span class="badge badge-success">Ativo</span>' 
                            : '<span class="badge badge-secondary">Inativo</span>';
                        
                        var perfilNome = perfil.perfil || '';
                        html += '<tr>';
                        html += '<td>' + (perfil.nome || '-') + '</td>';
                        html += '<td><span class="badge badge-primary">' + perfilNome.toUpperCase() + '</span></td>';
                        html += '<td>' + statusBadge + '</td>';
                        html += '<td>';
                        html += '<button class="btn btn-sm btn-warning" onclick="abrirEditarPerfil(' + perfil.id + ')" title="Editar">';
                        html += '<i class="fas fa-edit"></i>';
                        html += '</button> ';
                        html += '<button class="btn btn-sm btn-' + ((perfil.ativo === true || perfil.ativo === 1) ? 'danger' : 'success') + '" onclick="toggleStatusPerfil(' + perfil.id + ')" title="' + ((perfil.ativo === true || perfil.ativo === 1) ? 'Desativar' : 'Ativar') + '">';
                        html += '<i class="fas fa-' + ((perfil.ativo === true || perfil.ativo === 1) ? 'ban' : 'check') + '"></i>';
                        html += '</button>';
                        html += '</td>';
                        html += '</tr>';
                    });
                } else {
                    html = '<tr><td colspan="4" class="text-center text-muted">Nenhum perfil encontrado</td></tr>';
                }
                tbody.html(html);
            },
            error: function(xhr, status, error) {
                console.error('Erro AJAX completo:', {
                    status: xhr.status,
                    statusText: xhr.statusText,
                    responseText: xhr.responseText,
                    responseJSON: xhr.responseJSON,
                    error: error
                });
                
                var errorMsg = 'Erro ao carregar perfis';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    try {
                        var parsed = JSON.parse(xhr.responseText);
                        if (parsed.message) {
                            errorMsg = parsed.message;
                        }
                    } catch (e) {
                        // Se não for JSON, usar a mensagem padrão
                    }
                } else if (xhr.status === 404) {
                    errorMsg = 'Rota não encontrada. Verifique se a rota está configurada corretamente.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro no servidor (500). Verifique os logs do Laravel.';
                } else if (xhr.status === 0) {
                    errorMsg = 'Erro de conexão. Verifique se o servidor está respondendo.';
                }
                
                tbody.html('<tr><td colspan="4" class="text-center text-danger">' + errorMsg + '<br><small>Status: ' + xhr.status + '</small></td></tr>');
            }
        });
    }
    
    // Abrir modal de edição de perfil
    function abrirEditarPerfil(perfilId) {
        if (!perfilId) {
            alert('Erro: ID do perfil não encontrado');
            return;
        }
        
        $('#modalListaPerfis').modal('hide');
        
        // Carregar URL de edição no iframe do modal
        var urlEdicao = '{{ url("/telecom-perfis") }}/' + perfilId + '/edit';
        $('#iframe-editar-perfil').attr('src', urlEdicao);
        $('#modalEditarPerfil').modal('show');
    }
    
    // Toggle status do perfil
    function toggleStatusPerfil(perfilId) {
        if (!confirm('Deseja alterar o status deste perfil?')) {
            return;
        }
        
        $.ajax({
            url: '/telecom-perfis/' + perfilId + '/toggle-status',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}', _method: 'PUT' },
            success: function() {
                carregarListaPerfis();
            },
            error: function() {
                alert('Erro ao alterar status do perfil');
            }
        });
    }
    window.editarAcessoColaborador = editarAcessoColaborador;
    window.fecharModalEditarAcesso = fecharModalEditarAcesso;
    window.salvarEdicaoAcesso = salvarEdicaoAcesso;
    window.carregarListaPerfis = carregarListaPerfis;
    window.abrirEditarPerfil = abrirEditarPerfil;
    window.toggleStatusPerfil = toggleStatusPerfil;

    function carregarHistoricoEmpresa() {
        var $tbody = $('#tabela-historico-empresa tbody');
        var $filtroConta = $('#filtro-conta-historico-empresa');
        var $botaoFiltrar = $('#btn-filtrar-historico-empresa');
        var $botaoLimpar = $('#btn-limpar-historico-empresa');

        if (!$tbody.length) {
            return;
        }

        function formatarDataBrasil(dataString) {
            if (!dataString) {
                return '-';
            }

            var data = new Date(dataString);
            if (!isNaN(data.getTime())) {
                return data.toLocaleDateString('pt-BR');
            }

            return dataString;
        }

        function carregarTabelaHistoricoEmpresa() {
            $tbody.html('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Carregando histórico...</td></tr>');

            $.ajax({
                url: '{{ route("gestao-empresa.listar-historico") }}',
                type: 'GET',
                data: {
                    id_conta: $filtroConta.length ? $filtroConta.val() : null
                },
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success && response.dados && response.dados.length > 0) {
                        var linhas = '';
                        response.dados.forEach(function(item) {
                            var valorTotal = parseFloat(item.valor_total);
                            if (isNaN(valorTotal)) {
                                valorTotal = 0;
                            }
                            linhas += '<tr>' +
                                '<td>' + (item.empresa || '-') + '</td>' +
                                '<td>' + (item.conta || '-') + '</td>' +
                                '<td>' + (item.operadora || '-') + '</td>' +
                                '<td>' + formatarDataBrasil(item.data_vencimento) + '</td>' +
                                '<td>' + (item.qtd_telefones || 0) + '</td>' +
                                '<td>R$ ' + valorTotal.toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                                '</tr>';
                        });
                        $tbody.html(linhas);
                    } else {
                        $tbody.html('<tr><td colspan="6" class="text-center text-muted">Nenhum histórico encontrado.</td></tr>');
                    }
                },
                error: function(xhr) {
                    console.error('Erro ao carregar histórico (Gestão Empresa):', xhr);
                    $tbody.html('<tr><td colspan="6" class="text-center text-danger">Erro ao carregar histórico.</td></tr>');
                }
            });
        }

        carregarTabelaHistoricoEmpresa();
        
        if ($botaoFiltrar.length) {
            $botaoFiltrar.off('click').on('click', function() {
                carregarTabelaHistoricoEmpresa();
            });
        }
        
        if ($filtroConta.length) {
            $filtroConta.off('change').on('change', function() {
                carregarTabelaHistoricoEmpresa();
            });
        }

        if ($botaoLimpar.length) {
            $botaoLimpar.off('click').on('click', function() {
                if ($filtroConta.length) $filtroConta.val('');
                carregarTabelaHistoricoEmpresa();
            });
        }
    }
    window.carregarHistoricoEmpresa = carregarHistoricoEmpresa;
    
    function carregarSubformularioHistorico() {
        console.log('Carregando subformulário de histórico...');
        
        // Event handlers para os botões
        $('#btn-registros-tratamento').off('click').on('click', function() {
            destacarBotaoConsultaHistorico('#btn-registros-tratamento');
            listaAtualHistorico = 'tratamento';
            $('#filtros-historico').hide();
            carregarListaRegistrosTratamento();
        });
        
        $('#btn-historico-tratamento').off('click').on('click', function() {
            destacarBotaoConsultaHistorico('#btn-historico-tratamento');
            listaAtualHistorico = 'historico';
            $('#filtros-historico').show();
            carregarVencimentosDisponiveis('historico');
            carregarListaHistoricoTratamento();
        });

        $('#btn-backup-historico').off('click').on('click', function() {
            destacarBotaoConsultaHistorico('#btn-backup-historico');
            listaAtualHistorico = 'backup';
            $('#filtros-historico').show();
            carregarVencimentosDisponiveis('backup');
            carregarListaHistoricoBackup();
        });
        
        // Event handlers para os filtros - autofiltro
        $('#filtro-empresa-historico').off('change').on('change', function() {
            recarregarConsultaHistoricoAtual();
        });
        
        $('#filtro-vencimento-historico').off('change').on('change', function() {
            recarregarConsultaHistoricoAtual();
        });
        
        $('#btn-limpar-filtro-historico').off('click').on('click', function() {
            $('#filtro-empresa-historico').val('');
            $('#filtro-vencimento-historico').val('');
            recarregarConsultaHistoricoAtual();
        });
        
        function destacarBotaoConsultaHistorico(seletorAtivo) {
            $('#btn-registros-tratamento, #btn-historico-tratamento, #btn-backup-historico')
                .removeClass('btn-primary').addClass('btn-secondary');
            $(seletorAtivo).removeClass('btn-secondary').addClass('btn-primary');
        }

        function recarregarConsultaHistoricoAtual() {
            if (listaAtualHistorico === 'backup') {
                carregarListaHistoricoBackup();
                return;
            }
            carregarListaHistoricoTratamento();
        }

        function carregarVencimentosDisponiveis(origem) {
            console.log('=== CARREGANDO VENCIMENTOS DISPONÍVEIS ===');
            var url = '{{ route("tratar-telecom.buscar-vencimentos-disponiveis") }}';
            console.log('URL:', url);
            
            $.ajax({
                url: url,
                type: 'GET',
                data: {
                    origem: origem || 'historico'
                },
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    console.log('✓ Resposta recebida de vencimentos:', response);
                    console.log('Success:', response.success);
                    console.log('Quantidade de vencimentos:', response.vencimentos ? response.vencimentos.length : 0);
                    
                    if (response.success && response.vencimentos && response.vencimentos.length > 0) {
                        var $select = $('#filtro-vencimento-historico');
                        // Manter a opção "Todos"
                        var selectedValue = $select.val();
                        $select.find('option:not(:first)').remove();
                        
                        response.vencimentos.forEach(function(vencimento) {
                            console.log('Adicionando vencimento:', vencimento);
                            var option = $('<option>', {
                                value: vencimento.valor,
                                text: vencimento.descricao
                            });
                            $select.append(option);
                        });
                        
                        console.log('✓ Total de vencimentos carregados na listbox:', $select.find('option').length - 1);
                        
                        // Restaurar seleção se houver
                        if (selectedValue) {
                            $select.val(selectedValue);
                        }
                    } else {
                        console.warn('⚠ Nenhum vencimento encontrado ou resposta inválida');
                        console.warn('Resposta completa:', response);
                        var $select = $('#filtro-vencimento-historico');
                        $select.find('option:not(:first)').remove();
                        $select.append('<option value="">Nenhum vencimento disponível</option>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ Erro ao carregar vencimentos disponíveis');
                    console.error('Status:', status);
                    console.error('Error:', error);
                    console.error('Response:', xhr.responseText);
                    var $select = $('#filtro-vencimento-historico');
                    $select.find('option:not(:first)').remove();
                    $select.append('<option value="">Erro ao carregar vencimentos</option>');
                }
            });
        }
        
        // Carregar lista inicial (Registros para Tratamento) - apenas quando clicar no botão
        // Não carregar automaticamente
    }
    
    function carregarListaRegistrosTratamento() {
        console.log('=== CARREGANDO REGISTROS PARA TRATAMENTO ===');
        
        $('#tbody-historico-importacao').html('<tr><td colspan="9" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando registros para tratamento...</td></tr>');
        $('#tfoot-historico-importacao').empty();
        
        $.ajax({
            url: routeListarTratamento,
            type: 'GET',
            success: function(response) {
                if (response.success && response.dados) {
                    atualizarTabelaHistoricoImportacao(response.dados, 'tratamento');
                } else {
                    $('#tbody-historico-importacao').html('<tr><td colspan="9" class="text-center text-muted">Nenhum registro encontrado</td></tr>');
                }
            },
            error: function() {
                $('#tbody-historico-importacao').html('<tr><td colspan="9" class="text-center text-danger">Erro ao carregar registros para tratamento</td></tr>');
            }
        });
    }
    
    function carregarListaHistoricoTratamento() {
        console.log('=== CARREGANDO HISTÓRICO DE TRATAMENTO ===');
        
        var filtroEmpresa = $('#filtro-empresa-historico').val();
        var filtroVencimento = $('#filtro-vencimento-historico').val();
        
        $('#tbody-historico-importacao').html('<tr><td colspan="9" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando histórico de tratamento...</td></tr>');
        $('#tfoot-historico-importacao').empty();
        
        $.ajax({
            url: '{{ route("telecom.gestao-registros.listar-historico") }}',
            type: 'GET',
            data: {
                id_empresa: filtroEmpresa,
                data_vencimento: filtroVencimento
            },
            success: function(response) {
                if (response.success && response.dados) {
                    atualizarTabelaHistoricoImportacao(response.dados, 'historico');
                } else {
                    $('#tbody-historico-importacao').html('<tr><td colspan="9" class="text-center text-muted">Nenhum registro encontrado</td></tr>');
                }
            },
            error: function() {
                $('#tbody-historico-importacao').html('<tr><td colspan="9" class="text-center text-danger">Erro ao carregar histórico de tratamento</td></tr>');
            }
        });
    }

    function carregarListaHistoricoBackup() {
        var filtroEmpresa = $('#filtro-empresa-historico').val();
        var filtroVencimento = $('#filtro-vencimento-historico').val();

        $('#tbody-historico-importacao').html('<tr><td colspan="9" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando backup de contas...</td></tr>');
        $('#tfoot-historico-importacao').empty();

        $.ajax({
            url: '{{ route("telecom.gestao-registros.listar-historico-backup") }}',
            type: 'GET',
            data: {
                id_empresa: filtroEmpresa,
                data_vencimento: filtroVencimento
            },
            success: function(response) {
                if (response.success && response.dados) {
                    if (response.vencimentos) {
                        var $select = $('#filtro-vencimento-historico');
                        var selectedValue = $select.val();
                        $select.find('option:not(:first)').remove();
                        response.vencimentos.forEach(function(vencimento) {
                            $select.append($('<option>', {
                                value: vencimento.valor,
                                text: vencimento.descricao
                            }));
                        });
                        if (selectedValue) {
                            $select.val(selectedValue);
                        }
                    }
                    atualizarTabelaHistoricoImportacao(response.dados, 'backup');
                } else {
                    $('#tbody-historico-importacao').html('<tr><td colspan="9" class="text-center text-muted">Nenhum registro encontrado no backup</td></tr>');
                }
            },
            error: function() {
                $('#tbody-historico-importacao').html('<tr><td colspan="9" class="text-center text-danger">Erro ao carregar backup de contas</td></tr>');
            }
        });
    }

    function formatarMoedaHistorico(valor) {
        return 'R$ ' + parseFloat(valor || 0).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function formatarDataHistorico(data) {
        if (!data) return 'N/A';
        var partes = String(data).substring(0, 10).split('-');
        if (partes.length === 3) {
            return partes[2] + '/' + partes[1] + '/' + partes[0];
        }
        return data;
    }
    
    function atualizarTabelaHistoricoImportacao(dados, tipo) {
        var tbody = $('#tbody-historico-importacao');
        var tfoot = $('#tfoot-historico-importacao');
        tbody.empty();
        tfoot.empty();
        
        if (!dados || dados.length === 0) {
            tbody.html('<tr><td colspan="9" class="text-center text-muted">Nenhum registro encontrado</td></tr>');
            return;
        }

        var grupos = {};
        var ordemEmpresas = [];
        var totalContas = 0;
        var totalTel = 0;
        var totalOper = 0;
        var totalEmpr = 0;
        var totalReceita = 0;

        dados.forEach(function(item) {
            var empresaId = item.id_empresa || 0;
            var chave = empresaId + '|' + (item.empresa || 'N/A');
            if (!grupos[chave]) {
                grupos[chave] = {
                    id_empresa: empresaId,
                    empresa: item.empresa || 'N/A',
                    qtd_contas: 0,
                    qtd_telefones: 0,
                    valor_total: 0,
                    valor_empresa_total: 0,
                    receita: 0,
                    detalhes: []
                };
                ordemEmpresas.push(chave);
            }
            grupos[chave].qtd_contas += parseInt(item.qtd_contas || 0, 10);
            grupos[chave].qtd_telefones += parseInt(item.qtd_telefones || 0, 10);
            grupos[chave].valor_total += parseFloat(item.valor_total || 0);
            grupos[chave].valor_empresa_total += parseFloat(item.valor_empresa_integracao || item.valor_empresa_total || 0);
            grupos[chave].receita += parseFloat(item.receita || 0);
            grupos[chave].detalhes.push(item);

            totalContas += parseInt(item.qtd_contas || 0, 10);
            totalTel += parseInt(item.qtd_telefones || 0, 10);
            totalOper += parseFloat(item.valor_total || 0);
            totalEmpr += parseFloat(item.valor_empresa_integracao || item.valor_empresa_total || 0);
            totalReceita += parseFloat(item.receita || 0);
        });

        ordemEmpresas.sort(function(a, b) {
            return grupos[a].empresa.localeCompare(grupos[b].empresa, 'pt-BR');
        });

        var listaBackup = tipo === 'backup';

        ordemEmpresas.forEach(function(chave) {
            var grupo = grupos[chave];
            var linhaResumo = '<tr class="linha-empresa-resumo-hist' + (listaBackup ? ' expandido' : '') + '" data-empresa-id="' + grupo.id_empresa + '" ' +
                'style="cursor:pointer;font-weight:600;background:rgba(255,255,255,0.06);" ' +
                'title="Clique para expandir ou recolher o detalhe por vencimento">' +
                '<td style="padding:8px;" colspan="3">' +
                    '<i class="fas fa-chevron-' + (listaBackup ? 'down' : 'right') + ' me-2 icone-expandir-hist"></i>' +
                    grupo.empresa +
                    ' <small class="text-muted ml-2">(subtotal)</small>' +
                '</td>' +
                '<td style="padding:8px;text-align:center;"><span class="badge badge-info">' + grupo.qtd_contas + '</span></td>' +
                '<td style="padding:8px;text-align:center;">' + grupo.qtd_telefones + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(grupo.valor_total) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(grupo.valor_empresa_total) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(grupo.receita) + '</td>' +
                '<td style="padding:8px;text-align:center;">-</td>' +
            '</tr>';
            tbody.append(linhaResumo);

            grupo.detalhes.forEach(function(item) {
                var botaoAcao = '-';
                var attrsAcao = ' data-empresa="' + (item.empresa || '') + '"' +
                    ' data-operadora="' + (item.operadora || '') + '"' +
                    ' data-vencimento="' + (item.data_vencimento || '') + '"' +
                    ' data-id-empresa="' + (item.id_empresa || '') + '"' +
                    ' data-id-operadora="' + (item.id_operadora || '') + '"' +
                    ' data-qtd-contas="' + (item.qtd_contas || 0) + '"';
                if (tipo === 'tratamento') {
                    botaoAcao = '<div class="acoes-hist">' +
                        '<button type="button" class="btn btn-info btn-xs tratamento-para-historico-btn"' + attrsAcao +
                            ' title="Mover para histórico de contas">' +
                            '<i class="fas fa-history"></i></button>' +
                        '</div>';
                } else if (tipo === 'historico') {
                    botaoAcao = '<div class="acoes-hist">' +
                        '<button type="button" class="btn btn-success btn-xs retornar-linha-tratamento-btn"' + attrsAcao +
                            ' title="Retornar para tratamento">' +
                            '<i class="fas fa-cogs"></i></button>' +
                        '<button type="button" class="btn btn-secondary btn-xs historico-para-backup-btn"' + attrsAcao +
                            ' title="Mover para backup">' +
                            '<i class="fas fa-database"></i></button>' +
                        '</div>';
                } else if (tipo === 'backup') {
                    botaoAcao = '<div class="acoes-hist acoes-backup">' +
                        '<button type="button" class="btn btn-info btn-xs backup-para-historico-btn"' + attrsAcao +
                            ' title="Retornar para o Histórico On-line">' +
                            '<i class="fas fa-history"></i> Histórico</button>' +
                        '<button type="button" class="btn btn-success btn-xs backup-para-tratamento-btn"' + attrsAcao +
                            ' title="Retornar para Contas p/Processar">' +
                            '<i class="fas fa-cogs"></i> Processar</button>' +
                        '<button type="button" class="btn btn-danger btn-xs backup-excluir-btn"' + attrsAcao +
                            ' title="Excluir registros do backup">' +
                            '<i class="fas fa-trash"></i> Excluir</button>' +
                        '</div>';
                }

                var linhaDetalhe = '<tr class="linha-empresa-detalhe-hist' + (listaBackup ? '' : ' d-none') + '" data-empresa-id="' + grupo.id_empresa + '" style="background:rgba(255,255,255,0.02);">' +
                    '<td style="padding:6px 8px 6px 28px;color:#9fb3c8;">' + (item.empresa || 'N/A') + '</td>' +
                    '<td style="padding:6px 8px;">' + (item.operadora || 'N/A') + '</td>' +
                    '<td style="padding:6px 8px;">' + formatarDataHistorico(item.data_vencimento) + '</td>' +
                    '<td style="padding:6px 8px;text-align:center;"><span class="badge badge-secondary">' + (item.qtd_contas || 0) + '</span></td>' +
                    '<td style="padding:6px 8px;text-align:center;">' + (item.qtd_telefones || 0) + '</td>' +
                    '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(item.valor_total) + '</td>' +
                    '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(item.valor_empresa_integracao || item.valor_empresa_total) + '</td>' +
                    '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHistorico(item.receita) + '</td>' +
                    '<td style="padding:6px 8px;text-align:center;">' + botaoAcao + '</td>' +
                '</tr>';
                tbody.append(linhaDetalhe);
            });
        });

        tfoot.html(
            '<tr style="font-weight:700;background:rgba(255,255,255,0.08);">' +
                '<td colspan="3" style="padding:8px;">Total Geral</td>' +
                '<td style="padding:8px;text-align:center;">' + totalContas + '</td>' +
                '<td style="padding:8px;text-align:center;">' + totalTel + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalOper) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalEmpr) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHistorico(totalReceita) + '</td>' +
                '<td style="padding:8px;"></td>' +
            '</tr>'
        );

        $('#tabela-historico-importacao').off('click', '.linha-empresa-resumo-hist').on('click', '.linha-empresa-resumo-hist', function() {
            var empresaId = $(this).data('empresa-id');
            var $detalhes = $('.linha-empresa-detalhe-hist[data-empresa-id="' + empresaId + '"]');
            var $icone = $(this).find('.icone-expandir-hist');
            var expandido = $(this).hasClass('expandido');

            if (expandido) {
                $detalhes.addClass('d-none');
                $(this).removeClass('expandido');
                $icone.removeClass('fa-chevron-down').addClass('fa-chevron-right');
            } else {
                $detalhes.removeClass('d-none');
                $(this).addClass('expandido');
                $icone.removeClass('fa-chevron-right').addClass('fa-chevron-down');
            }
        });

        if (tipo === 'tratamento') {
            $('.tratamento-para-historico-btn').off('click').on('click', function(e) {
                e.stopPropagation();
                transferirLinhaParaHistorico(
                    ($(this).attr('data-qtd-contas') || 0) + ' conta(s)',
                    $(this).attr('data-vencimento'),
                    $(this).attr('data-empresa'),
                    $(this).attr('data-operadora'),
                    $(this).attr('data-id-empresa'),
                    $(this).attr('data-id-operadora'),
                    ''
                );
            });
        } else if (tipo === 'historico') {
            $('.retornar-linha-tratamento-btn').off('click').on('click', function(e) {
                e.stopPropagation();
                retornarLinhaParaTratamento(
                    ($(this).attr('data-qtd-contas') || 0) + ' conta(s)',
                    $(this).attr('data-vencimento'),
                    $(this).attr('data-empresa'),
                    $(this).attr('data-operadora'),
                    $(this).attr('data-id-empresa'),
                    $(this).attr('data-id-operadora'),
                    ''
                );
            });
            $('.historico-para-backup-btn').off('click').on('click', function(e) {
                e.stopPropagation();
                moverHistoricoParaBackup($(this));
            });
        } else if (tipo === 'backup') {
            $('.backup-para-historico-btn').off('click').on('click', function(e) {
                e.stopPropagation();
                executarAcaoBackup('historico', $(this));
            });
            $('.backup-para-tratamento-btn').off('click').on('click', function(e) {
                e.stopPropagation();
                executarAcaoBackup('tratamento', $(this));
            });
            $('.backup-excluir-btn').off('click').on('click', function(e) {
                e.stopPropagation();
                executarAcaoBackup('excluir', $(this));
            });
        }
    }

    function executarAcaoBackup(acao, $botao) {
        var empresa = $botao.attr('data-empresa') || 'N/A';
        var operadora = $botao.attr('data-operadora') || 'N/A';
        var vencimento = $botao.attr('data-vencimento') || '';
        var idEmpresa = $botao.attr('data-id-empresa');
        var idOperadora = $botao.attr('data-id-operadora');
        var qtdContas = $botao.attr('data-qtd-contas') || 0;
        var configs = {
            historico: {
                titulo: 'Retornar para o Histórico',
                confirmacao: 'Deseja retornar estes registros para telecom_historico_contas?\n\nEmpresa: ' + empresa + '\nOperadora: ' + operadora + '\nVencimento: ' + vencimento + '\nContas: ' + qtdContas + '\n\nOs registros sairão do backup.',
                url: '{{ route("tratar-telecom.backup-para-historico") }}',
                icone: 'fas fa-history',
                headerClass: 'bg-info',
                sucesso: 'Registros retornados para o histórico de contas.'
            },
            tratamento: {
                titulo: 'Retornar para Tratamento',
                confirmacao: 'Deseja retornar estes registros para telecom_tratar_importacao?\n\nEmpresa: ' + empresa + '\nOperadora: ' + operadora + '\nVencimento: ' + vencimento + '\nContas: ' + qtdContas + '\n\nOs registros sairão do backup.',
                url: '{{ route("tratar-telecom.backup-para-tratamento") }}',
                icone: 'fas fa-undo',
                headerClass: 'bg-success',
                sucesso: 'Registros retornados para tratamento.'
            },
            excluir: {
                titulo: 'Excluir registros do Backup',
                confirmacao: 'ATENÇÃO: esta exclusão é permanente e não pode ser desfeita.\n\nDeseja EXCLUIR estes registros de telecom_historico_contas_backup?\n\nEmpresa: ' + empresa + '\nOperadora: ' + operadora + '\nVencimento: ' + vencimento + '\nContas: ' + qtdContas,
                url: '{{ route("tratar-telecom.backup-excluir") }}',
                icone: 'fas fa-trash',
                headerClass: 'bg-danger',
                sucesso: 'Registros excluídos do backup.'
            }
        };
        var cfg = configs[acao];
        if (!cfg) {
            return;
        }
        if (!confirm(cfg.confirmacao)) {
            return;
        }
        if (acao === 'excluir' && !confirm('Confirma a exclusão definitiva destes registros do backup?')) {
            return;
        }

        executarComProgresso({
            titulo: cfg.titulo,
            icone: cfg.icone,
            headerClass: cfg.headerClass,
            nomeLabel: 'Operação',
            nome: cfg.titulo,
            infoLabel: 'Escopo',
            info: empresa + ' | ' + operadora + ' | ' + vencimento,
            estimado: 40,
            sucesso: cfg.sucesso,
            status: [
                'Preparando a operação...',
                'Processando registros do backup...',
                'Atualizando as tabelas...',
                'Finalizando...'
            ]
        }, {
            url: cfg.url,
            type: 'POST',
            timeout: 0,
            data: {
                _token: '{{ csrf_token() }}',
                data_vencimento: vencimento,
                id_empresa: idEmpresa,
                id_operadora: idOperadora
            }
        }, function(response) {
            if (response.success) {
                var qtd = acao === 'excluir'
                    ? (response.quantidade_removida || 0)
                    : (response.quantidade_transferida || 0);
                alert('✓ ' + (response.message || cfg.sucesso) + '\n\nRegistros: ' + qtd + '\nLotes: ' + (response.lotes || 0) + '\nTempo: ' + (response.tempo_segundos || 0) + 's');
                carregarListaHistoricoBackup();
            } else {
                alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
            }
        }, function(xhr) {
            alert('❌ Erro ao executar a ação no backup.\n\n' + (xhr.responseText || 'Erro desconhecido'));
        });
    }

    function moverHistoricoParaBackup($botao) {
        var empresa = $botao.attr('data-empresa') || 'N/A';
        var operadora = $botao.attr('data-operadora') || 'N/A';
        var vencimento = $botao.attr('data-vencimento') || '';
        var idEmpresa = $botao.attr('data-id-empresa');
        var idOperadora = $botao.attr('data-id-operadora');
        var qtdContas = $botao.attr('data-qtd-contas') || 0;
        var mensagem = 'Deseja mover estes registros para o backup?\n\n';
        mensagem += 'Empresa: ' + empresa + '\n';
        mensagem += 'Operadora: ' + operadora + '\n';
        mensagem += 'Vencimento: ' + vencimento + '\n';
        mensagem += 'Contas: ' + qtdContas + '\n\n';
        mensagem += 'Origem: telecom_historico_contas\n';
        mensagem += 'Destino: telecom_historico_contas_backup';

        if (!confirm(mensagem)) {
            return;
        }

        executarComProgresso({
            titulo: 'Mover para Backup',
            icone: 'fas fa-database',
            headerClass: 'bg-secondary',
            nomeLabel: 'Operação',
            nome: 'Mover registros para o Backup',
            infoLabel: 'Escopo',
            info: empresa + ' | ' + operadora + ' | ' + vencimento,
            estimado: 40,
            sucesso: 'Registros movidos para o backup.',
            status: [
                'Preparando a movimentação...',
                'Copiando registros para o backup...',
                'Removendo do histórico de contas...',
                'Finalizando...'
            ]
        }, {
            url: '{{ route("tratar-telecom.historico-para-backup") }}',
            type: 'POST',
            timeout: 0,
            data: {
                _token: '{{ csrf_token() }}',
                data_vencimento: vencimento,
                id_empresa: idEmpresa,
                id_operadora: idOperadora
            }
        }, function(response) {
            if (response.success) {
                alert('✓ ' + (response.message || 'Registros movidos para o backup.') + '\n\nRegistros: ' + (response.quantidade_transferida || 0) + '\nLotes: ' + (response.lotes || 0) + '\nTempo: ' + (response.tempo_segundos || 0) + 's');
                carregarListaHistoricoTratamento();
            } else {
                alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
            }
        }, function(xhr) {
            alert('❌ Erro ao mover registros para o backup.\n\n' + (xhr.responseText || 'Erro desconhecido'));
        });
    }
    
    function transferirTodosParaHistorico() {
        console.log('=== TRANSFERIR PARA HISTÓRICO ===');
        console.log('Origem: telecom_tratar_importacao');
        console.log('Destino: telecom_historico_contas');
        
        if (!confirm('Deseja transferir todos os registros para o histórico?\n\nOrigem: telecom_tratar_importacao\nDestino: telecom_historico_contas\n\nEsta ação irá mover todos os registros e limpar a tabela de origem.')) {
            return;
        }
        
        executarComProgresso({
            titulo: 'Transferência em andamento',
            icone: 'fas fa-archive',
            headerClass: 'bg-warning text-dark',
            nomeLabel: 'Operação',
            nome: 'Transferir registros para o Histórico',
            infoLabel: 'Arquivo / destino',
            info: 'telecom_tratar_importacao → telecom_historico_contas',
            estimado: 90,
            sucesso: 'Transferência para o histórico concluída.',
            status: [
                'Preparando transferência dos registros...',
                'Movendo contas para o histórico...',
                'Limpando a tabela de origem...',
                'Finalizando transferência...'
            ]
        }, {
            url: '{{ route("tratar-telecom.transferir-historico") }}',
            type: 'POST',
            timeout: 0,
            data: {
                _token: '{{ csrf_token() }}'
            }
        }, function(response) {
            if (response.success) {
                var mensagem = '✓ Transferência concluída com sucesso!\n\n';
                mensagem += 'De: telecom_tratar_importacao\n';
                mensagem += 'Para: telecom_historico_contas\n\n';
                mensagem += 'Registros transferidos: ' + (response.quantidade_transferida || 0) + '\n';
                mensagem += 'Registros removidos da origem: ' + (response.quantidade_removida || 0) + '\n\n';
                mensagem += '⏱️ Tempo: ' + (response.tempo_segundos || 0) + ' segundos\n';
                mensagem += '🚀 Velocidade: ' + (response.velocidade || 0) + ' registros/segundo';
                alert(mensagem);
                carregarListaRegistrosTratamento();
            } else {
                alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
            }
        }, function(xhr) {
            var erroDetalhado = '❌ ERRO NA TRANSFERÊNCIA\n\n';
            erroDetalhado += 'Status: ' + (xhr.status || '') + '\n';
            erroDetalhado += 'Mensagem: ' + (xhr.statusText || 'Erro desconhecido') + '\n\n';
            erroDetalhado += 'Detalhes:\n' + (xhr.responseText || 'Nenhum detalhe disponível');
            alert(erroDetalhado);
        });
    }
    
    function retornarTodosParaTratamento() {
        console.log('=== RETORNAR PARA TRATAMENTO ===');
        console.log('Origem: telecom_historico_contas');
        console.log('Destino: telecom_tratar_importacao');
        
        var filtroEmpresa = $('#filtro-empresa-historico').val();
        var filtroVencimento = $('#filtro-vencimento-historico').val();
        
        var mensagemConfirm = 'Deseja retornar os registros do histórico para tratamento?\n\n';
        mensagemConfirm += 'Origem: telecom_historico_contas\n';
        mensagemConfirm += 'Destino: telecom_tratar_importacao\n\n';
        
        if (filtroEmpresa || filtroVencimento) {
            mensagemConfirm += 'FILTROS APLICADOS:\n';
            if (filtroEmpresa) mensagemConfirm += '- Empresa: ' + $('#filtro-empresa-historico option:selected').text() + '\n';
            if (filtroVencimento) mensagemConfirm += '- Vencimento: ' + filtroVencimento + '\n';
            mensagemConfirm += '\nApenas os registros filtrados serão retornados.';
        } else {
            mensagemConfirm += 'TODOS os registros serão retornados e o histórico será limpo.';
        }
        
        if (!confirm(mensagemConfirm)) {
            return;
        }
        
        $.ajax({
            url: '{{ route("tratar-telecom.transferir-tratamento") }}',
            type: 'POST',
            timeout: 0,
            data: {
                _token: '{{ csrf_token() }}',
                id_empresa: filtroEmpresa,
                data_vencimento: filtroVencimento
            },
            beforeSend: function() {
                alert('Retorno iniciado. Para volumes grandes isso pode levar vários minutos. Aguarde a confirmação.');
            },
            success: function(response) {
                console.log('✓ Resposta do retorno:', response);
                if (response.success) {
                    var mensagem = '✓ Retorno concluído com sucesso!\n\n';
                    mensagem += 'De: telecom_historico_contas\n';
                    mensagem += 'Para: telecom_tratar_importacao\n\n';
                    mensagem += 'Registros retornados: ' + (response.quantidade_transferida || 0) + '\n';
                    mensagem += 'Registros removidos do histórico: ' + (response.quantidade_removida || 0) + '\n\n';
                    mensagem += '⏱️ Tempo: ' + (response.tempo_segundos || 0) + ' segundos\n';
                    mensagem += '🚀 Velocidade: ' + (response.velocidade || 0) + ' registros/segundo';
                    alert(mensagem);
                    carregarListaHistoricoTratamento();
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr) {
                console.error('❌ Erro no retorno:', xhr);
                console.error('Status:', xhr.status);
                console.error('Response:', xhr.responseText);
                
                var erroDetalhado = '❌ ERRO NO RETORNO\n\n';
                erroDetalhado += 'Status: ' + xhr.status + '\n';
                erroDetalhado += 'Mensagem: ' + (xhr.statusText || 'Erro desconhecido') + '\n\n';
                erroDetalhado += 'Detalhes:\n' + (xhr.responseText || 'Nenhum detalhe disponível');
                
                // Mostrar erro em alert
                alert(erroDetalhado);
                
                // Copiar erro para clipboard
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(erroDetalhado).then(function() {
                        console.log('✓ Erro copiado para a área de transferência');
                    }).catch(function(err) {
                        console.error('Erro ao copiar:', err);
                    });
                }
            }
        });
    }
    
    // Transferir LINHA INDIVIDUAL para histórico
    function transferirLinhaParaHistorico(conta, vencimento, empresa, operadora, idEmpresa, idOperadora, idConta) {
        console.log('=== TRANSFERIR LINHA INDIVIDUAL PARA HISTÓRICO ===');
        console.log('Conta:', conta);
        console.log('Vencimento:', vencimento);
        console.log('Empresa:', empresa);
        console.log('Operadora:', operadora);
        console.log('ID Empresa:', idEmpresa);
        console.log('ID Operadora:', idOperadora);
        console.log('ID Conta:', idConta);
        
        var mensagem = 'Deseja transferir para o histórico?\n\n';
        mensagem += 'Empresa: ' + empresa + '\n';
        mensagem += 'Operadora: ' + operadora + '\n';
        mensagem += 'Vencimento: ' + vencimento + '\n';
        mensagem += 'Escopo: ' + conta + '\n';
        mensagem += '(todas as contas deste vencimento)';
        
        if (!confirm(mensagem)) {
            return;
        }
        
        executarComProgresso({
            titulo: 'Transferência em andamento',
            icone: 'fas fa-archive',
            headerClass: 'bg-warning text-dark',
            nomeLabel: 'Operação',
            nome: 'Transferir vencimento para o Histórico',
            infoLabel: 'Arquivo / escopo',
            info: empresa + ' | ' + operadora + ' | ' + vencimento + ' | ' + conta,
            estimado: 40,
            sucesso: 'Transferência da conta concluída.',
            status: [
                'Preparando transferência da conta...',
                'Movendo registros para o histórico...',
                'Processando lotes da conta...',
                'Finalizando transferência...'
            ]
        }, {
            url: '{{ route("tratar-telecom.transferir-linha-historico") }}',
            type: 'POST',
            timeout: 0,
            data: {
                _token: '{{ csrf_token() }}',
                data_vencimento: vencimento,
                empresa: empresa,
                operadora: operadora,
                id_empresa: idEmpresa,
                id_operadora: idOperadora,
                id_conta: (idConta && idConta !== 'NaN') ? idConta : ''
            }
        }, function(response) {
            if (response.success) {
                alert('✓ Transferência concluída com sucesso!\n\n' +
                      'Registros transferidos: ' + (response.quantidade_transferida || 0) + '\n' +
                      'Lotes processados: ' + (response.lotes || 0) + '\n' +
                      '⏱️ Tempo: ' + (response.tempo_segundos || 0) + ' segundos');
                carregarListaRegistrosTratamento();
            } else {
                alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
            }
        }, function(xhr) {
            alert('❌ Erro ao transferir linha.\n\n' + (xhr.responseText || 'Erro desconhecido'));
        });
    }
    
    // Retornar LINHA INDIVIDUAL para tratamento
    function retornarLinhaParaTratamento(conta, vencimento, empresa, operadora, idEmpresa, idOperadora, idConta) {
        console.log('=== RETORNAR LINHA INDIVIDUAL PARA TRATAMENTO ===');
        console.log('Conta:', conta);
        console.log('Vencimento:', vencimento);
        console.log('Empresa:', empresa);
        console.log('Operadora:', operadora);
        console.log('ID Empresa:', idEmpresa);
        console.log('ID Operadora:', idOperadora);
        console.log('ID Conta:', idConta);
        
        var mensagem = 'Deseja retornar para tratamento?\n\n';
        mensagem += 'Empresa: ' + empresa + '\n';
        mensagem += 'Operadora: ' + operadora + '\n';
        mensagem += 'Vencimento: ' + vencimento + '\n';
        mensagem += 'Escopo: ' + conta + '\n';
        mensagem += '(todas as contas deste vencimento)';
        
        if (!confirm(mensagem)) {
            return;
        }
        
        $.ajax({
            url: '{{ route("tratar-telecom.transferir-linha-tratamento") }}',
            type: 'POST',
            timeout: 0,
            data: {
                _token: '{{ csrf_token() }}',
                data_vencimento: vencimento,
                empresa: empresa,
                operadora: operadora,
                id_empresa: idEmpresa,
                id_operadora: idOperadora,
                id_conta: (idConta && idConta !== 'NaN') ? idConta : ''
            },
            beforeSend: function() {
                console.log('Retorno em lotes iniciado...');
            },
            success: function(response) {
                console.log('✓ Resposta do retorno:', response);
                if (response.success) {
                    alert('✓ Retorno concluído com sucesso!\n\n' +
                          'Registros retornados: ' + (response.quantidade_transferida || 0) + '\n' +
                          '⏱️ Tempo: ' + (response.tempo_segundos || 0) + ' segundos');
                    carregarListaHistoricoTratamento();
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr) {
                console.error('❌ Erro no retorno:', xhr);
                alert('❌ Erro ao retornar linha.\n\n' + (xhr.responseText || 'Erro desconhecido'));
            }
        });
    }
    
    // ===== FUNÇÕES DOS POPUPS DE CADASTRO RÁPIDO =====
    
    // Event handlers para abrir modais
    $('#btn-cadastro-empresa-popup').on('click', function() {
        carregarListaEmpresas();
        $('#modalListaEmpresas').modal('show');
    });
    
    function carregarListaEmpresas() {
        $.ajax({
            url: '{{ route("telecom-empresas.index") }}',
            type: 'GET',
            data: { format: 'json' },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                var tbody = $('#tbody-lista-empresas');
                tbody.empty();
                
                function formatarCNPJ(cnpj) {
                    if (!cnpj) return '-';
                    var cnpjLimpo = cnpj.replace(/\D/g, '');
                    if (cnpjLimpo.length === 14) {
                        return cnpjLimpo.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5');
                    }
                    return cnpj;
                }
                
                if (response && response.empresas && response.empresas.length > 0) {
                    response.empresas.forEach(function(empresa) {
                        var cnpjFormatado = formatarCNPJ(empresa.cnpj);
                        var row = '<tr>' +
                            '<td>' + (empresa.nome_fantasia || empresa.razao_social || '-') + '</td>' +
                            '<td>' + cnpjFormatado + '</td>' +
                            '<td>' +
                            '<button type="button" class="btn btn-sm btn-warning mr-1" onclick="editarEmpresa(' + empresa.id + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-edit"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm btn-danger" onclick="excluirEmpresa(' + empresa.id + ', \'' + (empresa.nome_fantasia || empresa.razao_social || 'Empresa') + '\')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-trash"></i> Excluir' +
                            '</button>' +
                            '</td>' +
                            '</tr>';
                        tbody.append(row);
                    });
                } else if (response && response.data && response.data.length > 0) {
                    response.data.forEach(function(empresa) {
                        var cnpjFormatado = formatarCNPJ(empresa.cnpj);
                        var row = '<tr>' +
                            '<td>' + (empresa.nome_fantasia || empresa.razao_social || '-') + '</td>' +
                            '<td>' + cnpjFormatado + '</td>' +
                            '<td>' +
                            '<button type="button" class="btn btn-sm btn-warning mr-1" onclick="editarEmpresa(' + empresa.id + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-edit"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm btn-danger" onclick="excluirEmpresa(' + empresa.id + ', \'' + (empresa.nome_fantasia || empresa.razao_social || 'Empresa') + '\')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-trash"></i> Excluir' +
                            '</button>' +
                            '</td>' +
                            '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="3" class="text-center text-muted">Nenhuma empresa cadastrada</td></tr>');
                }
            },
            error: function(xhr) {
                // Tentar buscar diretamente via API
                $.ajax({
                    url: '/telecom-empresas/get-ativos',
                    type: 'GET',
                    dataType: 'json',
                    success: function(empresas) {
                        var tbody = $('#tbody-lista-empresas');
                        tbody.empty();
                        
                        function formatarCNPJ(cnpj) {
                            if (!cnpj) return '-';
                            var cnpjLimpo = cnpj.replace(/\D/g, '');
                            if (cnpjLimpo.length === 14) {
                                return cnpjLimpo.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5');
                            }
                            return cnpj;
                        }
                        
                        if (empresas && empresas.length > 0) {
                            empresas.forEach(function(empresa) {
                                var cnpjFormatado = formatarCNPJ(empresa.cnpj);
                                var nomeEmpresa = empresa.nome_fantasia || empresa.razao_social || 'Empresa';
                                var nomeEmpresaEscapado = nomeEmpresa.replace(/'/g, "\\'");
                                var row = '<tr>' +
                                    '<td>' + nomeEmpresa + '</td>' +
                                    '<td>' + cnpjFormatado + '</td>' +
                                    '<td>' +
                                    '<button type="button" class="btn btn-sm btn-warning mr-1" onclick="editarEmpresa(' + empresa.id + ')" style="font-size: 10px; padding: 2px 8px;">' +
                                    '<i class="fas fa-edit"></i> Editar' +
                                    '</button>' +
                                    '<button type="button" class="btn btn-sm btn-danger" onclick="excluirEmpresa(' + empresa.id + ', \'' + nomeEmpresaEscapado + '\')" style="font-size: 10px; padding: 2px 8px;">' +
                                    '<i class="fas fa-trash"></i> Excluir' +
                                    '</button>' +
                                    '</td>' +
                                    '</tr>';
                                tbody.append(row);
                            });
                        } else {
                            tbody.append('<tr><td colspan="3" class="text-center text-muted">Nenhuma empresa cadastrada</td></tr>');
                        }
                    },
                    error: function() {
                        var tbody = $('#tbody-lista-empresas');
                        tbody.html('<tr><td colspan="3" class="text-center text-danger">Erro ao carregar empresas</td></tr>');
                    }
                });
            }
        });
    }
    
    function abrirCadastroEmpresa() {
        $('#modalListaEmpresas').modal('hide');
        $('#form-empresa-popup')[0].reset();
        $('#empresa_id_popup').val('');
        $('#titulo-modal-empresa').html('<i class="fas fa-building me-1"></i>Cadastrar Empresa');
        $('#modalCadastroEmpresa').modal('show');
    }
    
    function editarEmpresa(id) {
        console.log('Editando empresa ID:', id);
        $('#modalListaEmpresas').modal('hide');
        
        // Abrir modal e resetar formulário primeiro
        $('#form-empresa-popup')[0].reset();
        $('#empresa_id_popup').val('');
        $('#titulo-modal-empresa').html('<i class="fas fa-building me-1"></i>Carregando...');
        $('#modalCadastroEmpresa').modal('show');
        
        $.ajax({
            url: '/telecom-empresas/' + id + '/edit',
            type: 'GET',
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                console.log('Resposta recebida:', response);
                
                if (response && response.empresa) {
                    var empresa = response.empresa;
                    console.log('Dados da empresa:', empresa);
                    
                    // Preencher todos os campos do formulário
                    $('#empresa_id_popup').val(empresa.id || '');
                    $('#form-empresa-popup input[name="nome_fantasia"]').val(empresa.nome_fantasia || '');
                    $('#form-empresa-popup input[name="razao_social"]').val(empresa.razao_social || '');
                    $('#form-empresa-popup input[name="cnpj"]').val(empresa.cnpj || '');
                    $('#form-empresa-popup input[name="nome_contato"]').val(empresa.nome_contato || '');
                    $('#form-empresa-popup input[name="telefone_contato"]').val(empresa.telefone_contato || '');
                    $('#form-empresa-popup input[name="email_contato"]').val(empresa.email_contato || '');
                    $('#form-empresa-popup input[name="endereco"]').val(empresa.endereco || '');
                    $('#form-empresa-popup input[name="bairro"]').val(empresa.bairro || '');
                    $('#form-empresa-popup input[name="cep"]').val(empresa.cep || '');
                    $('#form-empresa-popup input[name="cidade"]').val(empresa.cidade || '');
                    $('#form-empresa-popup input[name="uf"]').val(empresa.uf || '');
                    
                    // Percentual faturamento - garantir que é número formatado
                    var percentual = empresa.percentual_faturamento || '';
                    if (percentual !== '' && percentual !== null && percentual !== undefined) {
                        if (typeof percentual === 'number') {
                            percentual = percentual.toFixed(2);
                        } else {
                            percentual = parseFloat(percentual).toFixed(2);
                        }
                    }
                    $('#form-empresa-popup input[name="percentual_faturamento"]').val(percentual);
                    
                    // Status - verificar diferentes formatos
                    var status = empresa.status;
                    if (status === 1 || status === '1' || status === true || status === 'true' || status === 1.0) {
                        $('#form-empresa-popup input[name="status"]').prop('checked', true);
                    } else {
                        $('#form-empresa-popup input[name="status"]').prop('checked', false);
                    }
                    
                    // Atualizar título
                    $('#titulo-modal-empresa').html('<i class="fas fa-building me-1"></i>Editar Empresa');
                    
                    console.log('Campos preenchidos com sucesso');
                } else {
                    console.error('Resposta inválida:', response);
                    alert('Erro: Dados da empresa não foram encontrados na resposta.');
                    $('#modalCadastroEmpresa').modal('hide');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar empresa:', {xhr: xhr, status: status, error: error, responseText: xhr.responseText});
                
                // Tentar buscar empresa diretamente via API alternativa
                $.ajax({
                    url: '{{ route("telecom-empresas.index") }}',
                    type: 'GET',
                    data: { format: 'json' },
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    success: function(responseList) {
                        var empresaEncontrada = null;
                        if (responseList && responseList.empresas) {
                            empresaEncontrada = responseList.empresas.find(function(e) { return e.id == id; });
                        } else if (responseList && responseList.data) {
                            empresaEncontrada = responseList.data.find(function(e) { return e.id == id; });
                        }
                        
                        if (empresaEncontrada) {
                            var empresa = empresaEncontrada;
                            $('#empresa_id_popup').val(empresa.id || '');
                            $('#form-empresa-popup input[name="nome_fantasia"]').val(empresa.nome_fantasia || '');
                            $('#form-empresa-popup input[name="razao_social"]').val(empresa.razao_social || '');
                            $('#form-empresa-popup input[name="cnpj"]').val(empresa.cnpj || '');
                            $('#form-empresa-popup input[name="nome_contato"]').val(empresa.nome_contato || '');
                            $('#form-empresa-popup input[name="telefone_contato"]').val(empresa.telefone_contato || '');
                            $('#form-empresa-popup input[name="email_contato"]').val(empresa.email_contato || '');
                            $('#form-empresa-popup input[name="endereco"]').val(empresa.endereco || '');
                            $('#form-empresa-popup input[name="bairro"]').val(empresa.bairro || '');
                            $('#form-empresa-popup input[name="cep"]').val(empresa.cep || '');
                            $('#form-empresa-popup input[name="cidade"]').val(empresa.cidade || '');
                            $('#form-empresa-popup input[name="uf"]').val(empresa.uf || '');
                            
                            var percentual = empresa.percentual_faturamento || '';
                            if (percentual !== '' && percentual !== null && percentual !== undefined) {
                                if (typeof percentual === 'number') {
                                    percentual = percentual.toFixed(2);
                                } else {
                                    percentual = parseFloat(percentual).toFixed(2);
                                }
                            }
                            $('#form-empresa-popup input[name="percentual_faturamento"]').val(percentual);
                            
                            var status = empresa.status;
                            if (status === 1 || status === '1' || status === true || status === 'true' || status === 1.0) {
                                $('#form-empresa-popup input[name="status"]').prop('checked', true);
                            } else {
                                $('#form-empresa-popup input[name="status"]').prop('checked', false);
                            }
                            
                            $('#titulo-modal-empresa').html('<i class="fas fa-building me-1"></i>Editar Empresa');
                        } else {
                            alert('Erro ao carregar dados da empresa. Tente novamente.');
                            $('#modalCadastroEmpresa').modal('hide');
                        }
                    },
                    error: function() {
                        alert('Erro ao carregar empresa. Tente recarregar a página.');
                        $('#modalCadastroEmpresa').modal('hide');
                    }
                });
            }
        });
    }
    
    function excluirEmpresa(id, nomeEmpresa) {
        // Montar mensagem de confirmação conforme especificado
        var mensagem = '⚠️ ATENÇÃO!\n\n';
        mensagem += 'Ao confirmar esta solicitação, serão excluídos os registros existentes em:\n\n';
        mensagem += '• Categoria de Centro de Custos\n';
        mensagem += '• Centro de Custos\n';
        mensagem += '• Contas\n';
        mensagem += '• Telefones\n';
        mensagem += '• Histórico de Contas\n';
        mensagem += '• Contas em Tratamento\n\n';
        mensagem += 'Empresa: "' + nomeEmpresa + '"\n\n';
        mensagem += '⚠️ Esta ação não pode ser desfeita!\n\n';
        mensagem += 'Deseja continuar?';
        
        // Mostrar alerta de confirmação
        if (!confirm(mensagem)) {
            // Usuário cancelou
            return;
        }
        
        // Usuário confirmou - executar exclusão
        executarExclusaoEmpresa(id);
    }
    
    function executarExclusaoEmpresa(id) {
        console.log('=== INICIANDO EXCLUSÃO ===', {empresa_id: id, versao: '2.0'});
        
        // Mostrar indicador de carregamento
        var btnExcluir = $('button[onclick*="excluirEmpresa(' + id + ')"]');
        var textoOriginal = btnExcluir.html();
        btnExcluir.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Excluindo...');
        
        // IMPORTANTE: Usar a rota POST /telecom-empresas/{id}/delete
        // Esta é a rota correta registrada no Laravel
        var urlExclusao = '{{ url("/telecom-empresas") }}/' + id + '/delete';
        console.log('✅ URL de exclusão (NOVA ROTA POST):', urlExclusao);
        console.log('✅ Método: POST');
        console.log('✅ ID:', id);
        
        $.ajax({
            url: urlExclusao,
            type: 'POST',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            dataType: 'json',
            timeout: 30000,
            success: function(response) {
                console.log('=== RESPOSTA RECEBIDA ===', response);
                
                // Restaurar botão
                btnExcluir.prop('disabled', false).html(textoOriginal);
                
                if (response && response.success) {
                    // Montar mensagem de sucesso com resumo detalhado
                    var mensagemSucesso = '✅ ' + (response.message || 'Empresa excluída com sucesso!');
                    
                    // Se tiver resumo, adicionar detalhes
                    if (response.resumo) {
                        var resumoDetalhes = '\n\nDetalhamento por tabela:';
                        if (response.resumo.categoria_cc > 0) {
                            resumoDetalhes += '\n• Categoria de Centro de Custos: ' + response.resumo.categoria_cc + ' registro(s)';
                        }
                        if (response.resumo.centro_custo > 0) {
                            resumoDetalhes += '\n• Centro de Custos: ' + response.resumo.centro_custo + ' registro(s)';
                        }
                        if (response.resumo.contas > 0) {
                            resumoDetalhes += '\n• Contas: ' + response.resumo.contas + ' registro(s)';
                        }
                        if (response.resumo.colaboradores > 0) {
                            resumoDetalhes += '\n• Colaboradores: ' + response.resumo.colaboradores + ' registro(s)';
                        }
                        if (response.resumo.telefones > 0) {
                            resumoDetalhes += '\n• Telefones: ' + response.resumo.telefones + ' registro(s)';
                        }
                        if (response.resumo.planos > 0) {
                            resumoDetalhes += '\n• Planos: ' + response.resumo.planos + ' registro(s)';
                        }
                        if (response.resumo.historico > 0) {
                            resumoDetalhes += '\n• Histórico de Contas: ' + response.resumo.historico + ' registro(s)';
                        }
                        if (response.resumo.tratar_importacao > 0) {
                            resumoDetalhes += '\n• Contas em Tratamento: ' + response.resumo.tratar_importacao + ' registro(s)';
                        }
                        if (response.resumo.tratar_importacao_cadastro > 0) {
                            resumoDetalhes += '\n• Tratar Importação Cadastro: ' + response.resumo.tratar_importacao_cadastro + ' registro(s)';
                        }
                        mensagemSucesso += resumoDetalhes;
                    }
                    
                    alert(mensagemSucesso);
                    // Recarregar lista de empresas
                    setTimeout(function() {
                        carregarListaEmpresas();
                    }, 500);
                } else {
                    // Erro na resposta
                    var erroCompleto = '❌ Erro: ' + (response.message || 'Não foi possível excluir a empresa.');
                    var erroDetalhadoCompleto = 'Status: 200 (mas success=false)\n' +
                        'Mensagem: ' + (response.message || 'Resposta inválida') + '\n' +
                        'Resposta completa:\n' + JSON.stringify(response, null, 2);
                    
                    // Criar modal para copiar
                    var modalHTML = '<div class="modal fade" id="modalErroExclusao" tabindex="-1" role="dialog">' +
                        '<div class="modal-dialog modal-lg" role="document">' +
                        '<div class="modal-content">' +
                        '<div class="modal-header bg-danger text-white">' +
                        '<h5 class="modal-title">❌ Erro ao Excluir Empresa</h5>' +
                        '<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">' +
                        '<span aria-hidden="true">&times;</span>' +
                        '</button>' +
                        '</div>' +
                        '<div class="modal-body">' +
                        '<p class="font-weight-bold">' + erroCompleto + '</p>' +
                        '<hr>' +
                        '<label for="erroDetalhado"><strong>Detalhes (selecione e copie):</strong></label>' +
                        '<textarea id="erroDetalhado" class="form-control" rows="10" readonly style="font-family: monospace; font-size: 12px;">' + erroDetalhadoCompleto + '</textarea>' +
                        '<button type="button" class="btn btn-secondary btn-sm mt-2" onclick="copiarErro()">' +
                        '<i class="fas fa-copy"></i> Copiar Erro Completo' +
                        '</button>' +
                        '</div>' +
                        '<div class="modal-footer">' +
                        '<button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>' +
                        '</div>' +
                        '</div>' +
                        '</div>' +
                        '</div>';
                    
                    $('#modalErroExclusao').remove();
                    $('body').append(modalHTML);
                    $('#modalErroExclusao').modal('show');
                    
                    window.copiarErro = function() {
                        var textarea = document.getElementById('erroDetalhado');
                        textarea.select();
                        textarea.setSelectionRange(0, 99999);
                        try {
                            document.execCommand('copy');
                            alert('✅ Erro copiado para a área de transferência!');
                        } catch (err) {
                            alert('❌ Erro ao copiar. Selecione o texto manualmente e pressione Ctrl+C');
                        }
                    };
                }
            },
            error: function(xhr, status, error) {
                console.error('=== ERRO NA EXCLUSÃO ===', {
                    status: xhr.status,
                    statusText: status,
                    error: error,
                    responseText: xhr.responseText,
                    responseJSON: xhr.responseJSON,
                    readyState: xhr.readyState
                });
                
                // Restaurar botão
                btnExcluir.prop('disabled', false).html(textoOriginal);
                
                var errorMsg = 'Erro ao excluir empresa.';
                var erroDetalhado = '';
                
                // Tentar extrair mensagem de erro da resposta
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    if (xhr.responseJSON.erro_detalhado) {
                        erroDetalhado = '\n\nDetalhes técnicos: ' + xhr.responseJSON.erro_detalhado;
                    }
                } else if (xhr.responseText) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.message) {
                            errorMsg = response.message;
                        }
                        if (response.erro_detalhado) {
                            erroDetalhado = '\n\nDetalhes: ' + response.erro_detalhado;
                        }
                    } catch(e) {
                        console.error('Erro ao parsear resposta JSON', e);
                        // Se não conseguir parsear, usar mensagem padrão baseada no status
                        if (xhr.status === 404) {
                            errorMsg = 'Empresa não encontrada.';
                        } else if (xhr.status === 422) {
                            errorMsg = 'Não é possível excluir esta empresa pois existem registros vinculados.';
                        } else if (xhr.status === 403) {
                            errorMsg = 'Você não tem permissão para realizar esta ação.';
                        } else if (xhr.status === 405) {
                            errorMsg = 'Método HTTP não permitido (405). A rota pode não aceitar DELETE diretamente.';
                            erroDetalhado = '\n\nSolução: Tentar usar POST com _method=DELETE.\nStatus: 405 Method Not Allowed';
                        } else if (xhr.status === 500) {
                            errorMsg = 'Erro interno no servidor. Verifique os logs do sistema.';
                        } else if (status === 'timeout') {
                            errorMsg = 'Tempo de espera esgotado. A exclusão pode estar em andamento. Verifique mais tarde.';
                        } else {
                            errorMsg = 'Erro desconhecido. Status: ' + xhr.status + ' | Erro: ' + status;
                            erroDetalhado = '\n\nResposta do servidor: ' + xhr.responseText.substring(0, 200);
                        }
                    }
                } else {
                    // Nenhuma resposta recebida
                    if (status === 'timeout') {
                        errorMsg = 'Tempo de espera esgotado. A exclusão pode estar em andamento. Verifique mais tarde.';
                    } else if (status === 'error') {
                        errorMsg = 'Erro na comunicação com o servidor. Verifique sua conexão.';
                    } else {
                        errorMsg = 'Erro desconhecido: ' + status;
                    }
                }
                
                // Criar modal customizado para permitir copiar o erro
                var erroCompleto = '❌ ' + errorMsg + erroDetalhado;
                var erroDetalhadoCompleto = 'Status: ' + xhr.status + '\n' +
                    'Método: POST\n' +
                    'URL: ' + urlExclusao + '\n' +
                    'Erro: ' + status + '\n' +
                    'Mensagem: ' + errorMsg + erroDetalhado;
                
                // Criar elemento textarea para permitir cópia
                var modalHTML = '<div class="modal fade" id="modalErroExclusao" tabindex="-1" role="dialog">' +
                    '<div class="modal-dialog modal-lg" role="document">' +
                    '<div class="modal-content">' +
                    '<div class="modal-header bg-danger text-white">' +
                    '<h5 class="modal-title">❌ Erro ao Excluir Empresa</h5>' +
                    '<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">' +
                    '<span aria-hidden="true">&times;</span>' +
                    '</button>' +
                    '</div>' +
                    '<div class="modal-body">' +
                    '<p class="font-weight-bold">' + errorMsg + '</p>' +
                    '<hr>' +
                    '<label for="erroDetalhado"><strong>Detalhes do Erro (selecione e copie):</strong></label>' +
                    '<textarea id="erroDetalhado" class="form-control" rows="10" readonly style="font-family: monospace; font-size: 12px;">' + erroDetalhadoCompleto + '\n\n' +
                    'Resposta do servidor:\n' + (xhr.responseText || 'Nenhuma resposta') +
                    '</textarea>' +
                    '<button type="button" class="btn btn-secondary btn-sm mt-2" onclick="copiarErro()">' +
                    '<i class="fas fa-copy"></i> Copiar Erro Completo' +
                    '</button>' +
                    '</div>' +
                    '<div class="modal-footer">' +
                    '<button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>' +
                    '</div>' +
                    '</div>' +
                    '</div>' +
                    '</div>';
                
                // Remover modal anterior se existir
                $('#modalErroExclusao').remove();
                
                // Adicionar modal ao body
                $('body').append(modalHTML);
                
                // Mostrar modal
                $('#modalErroExclusao').modal('show');
                
                // Função para copiar erro
                window.copiarErro = function() {
                    var textarea = document.getElementById('erroDetalhado');
                    textarea.select();
                    textarea.setSelectionRange(0, 99999); // Para mobile
                    try {
                        document.execCommand('copy');
                        alert('✅ Erro copiado para a área de transferência!');
                    } catch (err) {
                        alert('❌ Erro ao copiar. Selecione o texto manualmente e pressione Ctrl+C');
                    }
                };
                
                // Em caso de timeout, verificar se a exclusão aconteceu
                if (status === 'timeout') {
                    setTimeout(function() {
                        carregarListaEmpresas();
                    }, 1000);
                }
            }
        });
    }
    
    // Tornar funções acessíveis globalmente
    window.editarEmpresa = editarEmpresa;
    window.abrirCadastroEmpresa = abrirCadastroEmpresa;
    window.carregarListaEmpresas = carregarListaEmpresas;
    window.excluirEmpresa = excluirEmpresa;
    
    // Tornar funções de conta acessíveis globalmente
    window.editarConta = editarConta;
    window.abrirCadastroConta = abrirCadastroConta;
    window.carregarListaContas = carregarListaContas;
    window.excluirConta = excluirConta;
    window.executarExclusaoConta = executarExclusaoConta;
    window.salvarContaPopup = salvarContaPopup;
    
    // Botão Conta - abre lista de contas
    $('#btn-cadastro-conta-popup').on('click', function() {
        carregarListaContas();
        $('#modalListaContas').modal('show');
    });
    
    function carregarListaContas() {
        // Obter filtro de empresa selecionado
        var empresaId = $('#filtro-empresa-contas').val();
        
        var dadosFiltro = { format: 'json' };
        if (empresaId && empresaId !== '') {
            dadosFiltro.empresa = empresaId;
        }
        
        $.ajax({
            url: '{{ route("telecom-contas.index") }}',
            type: 'GET',
            data: dadosFiltro,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                var tbody = $('#tbody-lista-contas');
                tbody.empty();
                
                if (response && response.contas && response.contas.length > 0) {
                    response.contas.forEach(function(conta) {
                        var row = '<tr>' +
                            '<td>' + (conta.empresa || '-') + '</td>' +
                            '<td>' + (conta.operadora || '-') + '</td>' +
                            '<td>' + (conta.nome_conta || '-') + '</td>' +
                            '<td>' +
                            '<button type="button" class="btn btn-sm btn-warning mr-1" onclick="editarConta(' + conta.id + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-edit"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm btn-danger" onclick="excluirConta(' + conta.id + ', \'' + (conta.nome_conta || 'Conta').replace(/'/g, "\\'") + '\')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-trash"></i> Excluir' +
                            '</button>' +
                            '</td>' +
                            '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="4" class="text-center text-muted">Nenhuma conta encontrada' + (empresaId ? ' para a empresa selecionada' : '') + '.</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar lista de contas:', error);
                var tbody = $('#tbody-lista-contas');
                tbody.empty();
                tbody.append('<tr><td colspan="4" class="text-center text-danger">Erro ao carregar contas.</td></tr>');
            }
        });
    }
    
    function abrirCadastroConta() {
        $('#modalListaContas').modal('hide');
        $('#form-conta-popup')[0].reset();
        $('#conta_id_popup').val('');
        $('#titulo-modal-conta').html('<i class="fas fa-credit-card me-1"></i>Cadastrar Conta');
        $('#modalCadastroConta').modal('show');
    }
    
    function editarConta(id) {
        $('#modalListaContas').modal('hide');
        
        // Fechar modal de cadastro se estiver aberto
        $('#modalCadastroConta').modal('hide');
        
        // Aguardar um pouco para garantir que o modal foi fechado
        setTimeout(function() {
            // Resetar formulário
            $('#form-conta-popup')[0].reset();
            $('#conta_id_popup').val(id);
            $('#titulo-modal-conta').html('<i class="fas fa-credit-card me-1"></i>Editar Conta');
            
            // Carregar dados da conta
            $.ajax({
                url: '{{ url("/telecom-contas") }}/' + id + '/edit',
                type: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success && response.conta) {
                        var conta = response.conta;
                        
                        // Preencher campos
                        $('#conta_id_popup').val(conta.id || '');
                        $('#id_empresa_popup').val(conta.id_empresa || '');
                        $('#id_operadora_popup').val(conta.id_operadora || '');
                        $('#nome_conta_popup').val(conta.nome_conta || '');
                        $('#agrupador_conta_popup').val(conta.agrupador_conta || '');
                        
                        // Status
                        var statusChecked = conta.status === true || conta.status === 1 || conta.status === '1' || conta.status === 'true';
                        $('#status_conta_popup').prop('checked', statusChecked);
                        
                        // Mostrar modal
                        $('#modalCadastroConta').modal('show');
                    } else {
                        alert('Erro ao carregar dados da conta.');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar conta:', {xhr: xhr, status: status, error: error});
                    
                    // Tentar fallback: usar a view HTML
                    if (xhr.status === 200 && xhr.responseText) {
                        // Se retornou HTML, pode ser que não seja AJAX
                        alert('Erro ao carregar dados da conta. Verifique a conexão.');
                    } else {
                        alert('Erro ao carregar dados da conta. Status: ' + xhr.status);
                    }
                }
            });
        }, 300);
    }
    
    function excluirConta(id, nomeConta) {
        // Montar mensagem de confirmação
        var mensagem = '⚠️ ATENÇÃO!\n\n';
        mensagem += 'Ao confirmar esta solicitação, serão excluídos os registros existentes em:\n\n';
        mensagem += '• Telefones\n';
        mensagem += '• Histórico de Contas\n';
        mensagem += '• Contas em Tratamento\n\n';
        mensagem += 'Conta: "' + nomeConta + '"\n\n';
        mensagem += '⚠️ Esta ação não pode ser desfeita!\n\n';
        mensagem += 'Deseja continuar?';
        
        // Mostrar alerta de confirmação
        if (!confirm(mensagem)) {
            // Usuário cancelou
            return;
        }
        
        // Usuário confirmou - executar exclusão
        executarExclusaoConta(id);
    }
    
    function executarExclusaoConta(id) {
        console.log('=== INICIANDO EXCLUSÃO CONTA ===', {conta_id: id, versao: '1.0'});
        
        // Mostrar indicador de carregamento
        var btnExcluir = $('button[onclick*="excluirConta(' + id + ')"]');
        var textoOriginal = btnExcluir.html();
        btnExcluir.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Excluindo...');
        
        // IMPORTANTE: Usar a rota POST /telecom-contas/{id}/delete
        var urlExclusao = '{{ url("/telecom-contas") }}/' + id + '/delete';
        console.log('✅ URL de exclusão (NOVA ROTA POST):', urlExclusao);
        console.log('✅ Método: POST');
        console.log('✅ ID:', id);
        
        $.ajax({
            url: urlExclusao,
            type: 'POST',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            dataType: 'json',
            timeout: 30000,
            success: function(response) {
                console.log('=== RESPOSTA RECEBIDA ===', response);
                
                // Restaurar botão
                btnExcluir.prop('disabled', false).html(textoOriginal);
                
                if (response && response.success) {
                    // Montar mensagem de sucesso com resumo detalhado
                    var mensagemSucesso = '✅ ' + (response.message || 'Conta excluída com sucesso!');
                    
                    // Se tiver resumo, adicionar detalhes
                    if (response.resumo) {
                        var resumoDetalhes = '\n\nDetalhamento por tabela:';
                        if (response.resumo.telefones > 0) {
                            resumoDetalhes += '\n• Telefones: ' + response.resumo.telefones + ' registro(s)';
                        }
                        if (response.resumo.tratar_importacao > 0) {
                            resumoDetalhes += '\n• Contas em Tratamento: ' + response.resumo.tratar_importacao + ' registro(s)';
                        }
                        if (response.resumo.historico > 0) {
                            resumoDetalhes += '\n• Histórico de Contas: ' + response.resumo.historico + ' registro(s)';
                        }
                        mensagemSucesso += resumoDetalhes;
                    }
                    
                    alert(mensagemSucesso);
                    // Recarregar lista de contas
                    setTimeout(function() {
                        carregarListaContas();
                    }, 500);
                } else {
                    // Erro na resposta
                    var erroCompleto = '❌ Erro: ' + (response.message || 'Não foi possível excluir a conta.');
                    var erroDetalhadoCompleto = 'Status: 200 (mas success=false)\n' +
                        'Mensagem: ' + (response.message || 'Resposta inválida') + '\n' +
                        'Resposta completa:\n' + JSON.stringify(response, null, 2);
                    
                    // Criar modal para copiar
                    var modalHTML = '<div class="modal fade" id="modalErroExclusaoConta" tabindex="-1" role="dialog">' +
                        '<div class="modal-dialog modal-lg" role="document">' +
                        '<div class="modal-content">' +
                        '<div class="modal-header bg-danger text-white">' +
                        '<h5 class="modal-title">❌ Erro ao Excluir Conta</h5>' +
                        '<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">' +
                        '<span aria-hidden="true">&times;</span>' +
                        '</button>' +
                        '</div>' +
                        '<div class="modal-body">' +
                        '<p class="font-weight-bold">' + erroCompleto + '</p>' +
                        '<hr>' +
                        '<label for="erroDetalhadoConta"><strong>Detalhes (selecione e copie):</strong></label>' +
                        '<textarea id="erroDetalhadoConta" class="form-control" rows="10" readonly style="font-family: monospace; font-size: 12px;">' + erroDetalhadoCompleto + '</textarea>' +
                        '<button type="button" class="btn btn-secondary btn-sm mt-2" onclick="copiarErroConta()">' +
                        '<i class="fas fa-copy"></i> Copiar Erro Completo' +
                        '</button>' +
                        '</div>' +
                        '<div class="modal-footer">' +
                        '<button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>' +
                        '</div>' +
                        '</div>' +
                        '</div>' +
                        '</div>';
                    
                    $('#modalErroExclusaoConta').remove();
                    $('body').append(modalHTML);
                    $('#modalErroExclusaoConta').modal('show');
                    
                    window.copiarErroConta = function() {
                        var textarea = document.getElementById('erroDetalhadoConta');
                        textarea.select();
                        textarea.setSelectionRange(0, 99999);
                        try {
                            document.execCommand('copy');
                            alert('✅ Erro copiado para a área de transferência!');
                        } catch (err) {
                            alert('❌ Erro ao copiar. Selecione o texto manualmente e pressione Ctrl+C');
                        }
                    };
                }
            },
            error: function(xhr, status, error) {
                console.error('=== ERRO NA EXCLUSÃO CONTA ===', {
                    status: xhr.status,
                    statusText: status,
                    error: error,
                    responseText: xhr.responseText,
                    responseJSON: xhr.responseJSON,
                    readyState: xhr.readyState
                });
                
                // Restaurar botão
                btnExcluir.prop('disabled', false).html(textoOriginal);
                
                var errorMsg = 'Erro ao excluir conta.';
                var erroDetalhado = '';
                
                // Tentar extrair mensagem de erro da resposta
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    if (xhr.responseJSON.erro_detalhado) {
                        erroDetalhado = '\n\nDetalhes técnicos: ' + xhr.responseJSON.erro_detalhado;
                    }
                } else if (xhr.responseText) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.message) {
                            errorMsg = response.message;
                        }
                        if (response.erro_detalhado) {
                            erroDetalhado = '\n\nDetalhes: ' + response.erro_detalhado;
                        }
                    } catch(e) {
                        console.error('Erro ao parsear resposta JSON', e);
                        if (xhr.status === 404) {
                            errorMsg = 'Conta não encontrada.';
                        } else if (xhr.status === 405) {
                            errorMsg = 'Método HTTP não permitido (405).';
                            erroDetalhado = '\n\nSolução: Tentar usar POST com _method=DELETE.\nStatus: 405 Method Not Allowed';
                        } else if (xhr.status === 500) {
                            errorMsg = 'Erro interno no servidor. Verifique os logs do sistema.';
                        } else {
                            errorMsg = 'Erro desconhecido. Status: ' + xhr.status + ' | Erro: ' + status;
                            erroDetalhado = '\n\nResposta do servidor: ' + xhr.responseText.substring(0, 200);
                        }
                    }
                }
                
                // Criar modal customizado para permitir copiar o erro
                var erroCompleto = '❌ ' + errorMsg + erroDetalhado;
                var erroDetalhadoCompleto = 'Status: ' + xhr.status + '\n' +
                    'Método: POST\n' +
                    'URL: ' + urlExclusao + '\n' +
                    'Erro: ' + status + '\n' +
                    'Mensagem: ' + errorMsg + erroDetalhado;
                
                var modalHTML = '<div class="modal fade" id="modalErroExclusaoConta" tabindex="-1" role="dialog">' +
                    '<div class="modal-dialog modal-lg" role="document">' +
                    '<div class="modal-content">' +
                    '<div class="modal-header bg-danger text-white">' +
                    '<h5 class="modal-title">❌ Erro ao Excluir Conta</h5>' +
                    '<button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">' +
                    '<span aria-hidden="true">&times;</span>' +
                    '</button>' +
                    '</div>' +
                    '<div class="modal-body">' +
                    '<p class="font-weight-bold">' + errorMsg + '</p>' +
                    '<hr>' +
                    '<label for="erroDetalhadoConta"><strong>Detalhes do Erro (selecione e copie):</strong></label>' +
                    '<textarea id="erroDetalhadoConta" class="form-control" rows="10" readonly style="font-family: monospace; font-size: 12px;">' + erroDetalhadoCompleto + '\n\n' +
                    'Resposta do servidor:\n' + (xhr.responseText || 'Nenhuma resposta') +
                    '</textarea>' +
                    '<button type="button" class="btn btn-secondary btn-sm mt-2" onclick="copiarErroConta()">' +
                    '<i class="fas fa-copy"></i> Copiar Erro Completo' +
                    '</button>' +
                    '</div>' +
                    '<div class="modal-footer">' +
                    '<button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>' +
                    '</div>' +
                    '</div>' +
                    '</div>' +
                    '</div>';
                
                $('#modalErroExclusaoConta').remove();
                $('body').append(modalHTML);
                $('#modalErroExclusaoConta').modal('show');
                
                window.copiarErroConta = function() {
                    var textarea = document.getElementById('erroDetalhadoConta');
                    textarea.select();
                    textarea.setSelectionRange(0, 99999);
                    try {
                        document.execCommand('copy');
                        alert('✅ Erro copiado para a área de transferência!');
                    } catch (err) {
                        alert('❌ Erro ao copiar. Selecione o texto manualmente e pressione Ctrl+C');
                    }
                };
            }
        });
    }
    
    @include('tratar-telecom.partials.modais-cadastro-colaborador-plano-cc-scripts')
    @include('tratar-telecom.partials.modais-cadastro-empresa-operadora-conta-scripts')

    // Disponibilizar funções globalmente
    window.salvarEmpresaPopup = salvarEmpresaPopup;
    window.salvarOperadoraPopup = salvarOperadoraPopup;
    window.salvarContaPopup = salvarContaPopup;
    window.salvarColaboradorPopup = salvarColaboradorPopup;
    window.salvarCentroCustoPopup = salvarCentroCustoPopup;
    window.salvarPlanoPopup = salvarPlanoPopup;
    
    // === FUNCIONALIDADE DE EDIÇÃO DE EVENTOS ===
    
    // Abrir modal de edição
    $(document).on('click', '.btn-editar-evento', function() {
        var id = $(this).data('id');
        var nome = $(this).data('nome');
        var descricao = $(this).data('descricao');
            var tipo = $(this).data('tipo');
        var gb = $(this).data('gb');
        var ve = $(this).data('ve');
        var pf = $(this).data('pf');
        var status = $(this).data('status');
        
        // Preencher formulário modal
        $('#modal-editar-evento #evento_id').val(id);
        $('#modal-editar-evento #evento_nome').val(nome);
        $('#modal-editar-evento #evento_descricao').val(descricao);
            $('#modal-editar-evento #evento_tipo').val(tipo);
        $('#modal-editar-evento #evento_gb').val(gb);
        $('#modal-editar-evento #evento_ve').val(ve);
        $('#modal-editar-evento #evento_pf').val(pf);
        $('#modal-editar-evento #evento_status').val(status);
        
        // Abrir modal
        $('#modal-editar-evento').modal('show');
    });
    
    // Salvar edição
    function salvarEdicaoEvento() {
        // Garantir que status sempre tenha um valor válido (0 ou 1)
        var status = $('#evento_status').val();
        if (status === '' || status === null || status === undefined) {
            status = 1; // Valor padrão: ativo
        }
        
        // Garantir que ve e pf sejam números ou null
        var ve = $('#evento_ve').val();
        var pf = $('#evento_pf').val();
        ve = ve !== '' && ve !== null && ve !== undefined ? parseInt(ve) : null;
        pf = pf !== '' && pf !== null && pf !== undefined ? parseInt(pf) : null;
        
        var dados = {
            id: $('#evento_id').val(),
            nome_evento: $('#evento_nome').val(),
            descricao_evento: $('#evento_descricao').val(),
            tipo: $('#evento_tipo').val(),
            gb: $('#evento_gb').val(),
            ve: ve,
            pf: pf,
            status: status,
            _token: '{{ csrf_token() }}'
        };
        
        console.log('Dados de edição do evento:', dados);
        
        $.ajax({
            url: '{{ route("tratar-telecom.editar-evento") }}',
            type: 'POST',
            data: dados,
            dataType: 'json',
            success: function(response) {
                console.log('Resposta recebida:', response);
                if (response.success) {
                    alert('✅ Evento editado com sucesso!');
                    $('#modal-editar-evento').modal('hide');
                    location.reload();
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.log('Erro AJAX:', xhr, status, error);
                
                var errorMsg = 'Erro ao editar evento.';
                
                if (xhr.responseJSON?.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 422) {
                    errorMsg = 'Erro de validação. Verifique os dados informados.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor. Tente novamente.';
                }
                
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Disponibilizar função globalmente
    window.salvarEdicaoEvento = salvarEdicaoEvento;
</script>

<!-- Modal de Edição de Evento -->
<div class="modal fade" id="modal-editar-evento" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fas fa-edit me-2"></i>Editar Evento
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="form-editar-evento">
                    <input type="hidden" id="evento_id" name="id">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="evento_nome">Nome do Evento *</label>
                                <input type="text" class="form-control" id="evento_nome" name="nome_evento" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="evento_gb">GB</label>
                                <input type="text" class="form-control" id="evento_gb" name="gb">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="evento_tipo">Tipo</label>
                                <select class="form-control" id="evento_tipo" name="tipo">
                                    <option value="">Selecione</option>
                                    @foreach(($tiposEvento ?? []) as $t)
                                    <option value="{{ $t }}">{{ $t }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="evento_descricao">Descrição do Evento</label>
                                <textarea class="form-control" id="evento_descricao" name="descricao_evento" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="evento_ve">VE</label>
                                <select class="form-control" id="evento_ve" name="ve">
                                    <option value="">Selecione</option>
                                    <option value="1">Sim</option>
                                    <option value="2">Não</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="evento_pf">Posição de Fatura</label>
                                <select class="form-control" id="evento_pf" name="pf">
                                    <option value="">Selecione</option>
                                    @foreach($posicoesFatura ?? [] as $posicao)
                                    <option value="{{ $posicao->id }}">{{ $posicao->nome_agrupador }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="evento_status">Status</label>
                                <select class="form-control" id="evento_status" name="status">
                                    <option value="1">Ativo</option>
                                    <option value="0">Inativo</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Cancelar
                </button>
                <button type="button" class="btn btn-primary" onclick="salvarEdicaoEvento()">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lista de Perfis -->
<div class="modal fade" id="modalListaPerfis" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-user-shield me-1"></i>Gerenciar Perfis de Acesso
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px;">Nome</th>
                                <th style="font-size: 11px;">Perfil</th>
                                <th style="font-size: 11px;">Status</th>
                                <th style="font-size: 11px; width: 150px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-perfis">
                            <tr>
                                <td colspan="4" class="text-center">
                                    <i class="fas fa-spinner fa-spin"></i> Carregando perfis...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Fechar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edição de Perfil -->
<div class="modal fade" id="modalEditarPerfil" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document" style="max-width: 95%; width: 95%;">
        <div class="modal-content" style="height: 90vh;">
            <div class="modal-header py-2" style="background-color: #343a40; color: white;">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-user-shield me-1"></i>Editar Perfil de Acesso
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Fechar" style="opacity: 1;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0" style="height: calc(90vh - 120px); overflow: hidden;">
                <iframe id="iframe-editar-perfil" 
                        src="" 
                        frameborder="0" 
                        style="width: 100%; height: 100%; border: none;"
                        onload="this.style.opacity=1;">
                </iframe>
            </div>
            <div class="modal-footer py-2" style="background-color: #f8f9fa;">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">
                    <i class="fas fa-times me-1"></i>Fechar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Quando o modal for fechado, limpar o iframe para não manter o estado anterior
    $('#modalEditarPerfil').on('hidden.bs.modal', function () {
        $('#iframe-editar-perfil').attr('src', 'about:blank');
    });
    
    // Interceptar submit do formulário dentro do iframe para fechar o modal após salvar
    $(document).ready(function() {
        // Ouvir mensagens do iframe
        window.addEventListener('message', function(event) {
            if (event.data === 'perfil-salvo') {
                $('#modalEditarPerfil').modal('hide');
                $('#modalListaPerfis').modal('show');
                carregarListaPerfis();
            }
        });
    });
</script>

@endsection

