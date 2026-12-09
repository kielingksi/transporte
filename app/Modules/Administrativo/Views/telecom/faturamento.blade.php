@extends('layouts.app')

@section('title', 'Faturamento Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-file-invoice-dollar me-2"></i>Faturamento Telecom
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('telecom.cadastro') }}">Telecom</a></li>
                            <li class="breadcrumb-item active">Faturamento</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <!-- Painel de Controle - Lado esquerdo -->
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-cogs me-2"></i>Painel de Controle
                            </h3>
                        </div>
                        <div class="card-body p-2">
                            <div class="mb-2">
                                <button class="btn btn-success btn-block btn-sm tab-btn active" data-tab="importar">
                                    <i class="fas fa-upload me-2"></i>Importar
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-info btn-block btn-sm tab-btn" data-tab="classificar">
                                    <i class="fas fa-tags me-2"></i>Classificar
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-primary btn-block btn-sm tab-btn" data-tab="planos">
                                    <i class="fas fa-mobile-alt me-2"></i>Planos
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-warning btn-block btn-sm tab-btn" data-tab="colaboradores">
                                    <i class="fas fa-users me-2"></i>Colaboradores
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-secondary btn-block btn-sm tab-btn" data-tab="telefones">
                                    <i class="fas fa-phone me-2"></i>Telefones
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-danger btn-block btn-sm tab-btn" data-tab="processar">
                                    <i class="fas fa-cogs me-2"></i>Processar
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-dark btn-block btn-sm tab-btn" data-tab="relatorios">
                                    <i class="fas fa-chart-bar me-2"></i>Relatórios
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Conteúdo das Abas - Lado direito -->
                <div class="col-md-9">
                    <!-- Aba Importar -->
                    <div class="card tab-content" id="tab-importar" style="display: block;">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-upload me-2"></i>Importar Arquivos
                            </h3>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('telecom-importacao.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="import_type" class="form-label">
                                                <strong>Tipo de Importação:</strong>
                                            </label>
                                            <select class="form-control" id="import_type" name="import_type" required>
                                                <option value="">Selecione o tipo de importação</option>
                                                <option value="claro_txt">Claro TXT</option>
                                                <option value="vivo_txt_claro_pdf">Vivo TXT de Claro PDF</option>
                                                <option value="vivo_pdf">Vivo PDF</option>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="import_name" class="form-label">
                                                <strong>Nome da Importação:</strong>
                                            </label>
                                            <input type="text" class="form-control" id="import_name" name="import_name" 
                                                   placeholder="Digite o nome da importação" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="due_date" class="form-label">
                                                <strong>Data de Vencimento:</strong>
                                            </label>
                                            <input type="date" class="form-control" id="due_date" name="due_date" required>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="file" class="form-label">
                                                <strong>Arquivo para Importação:</strong>
                                            </label>
                                            <input type="file" class="form-control" id="file" name="file" 
                                                   accept=".txt,.csv,.pdf" required>
                                            <small class="form-text text-muted">
                                                Formatos aceitos: TXT, CSV, PDF
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mt-3">
                                    <div class="col-12 text-center">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-upload me-2"></i>Importar Arquivo
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <!-- Lista de Importações -->
                            @if(isset($resumos) && $resumos->count() > 0)
                            <hr>
                            <h5 class="mt-2 mb-2">
                                <i class="fas fa-check-circle me-2"></i>Importações Realizadas
                            </h5>
                            
                            <!-- Cards de Totalizadores -->
                            <div class="row mb-2">
                                <div class="col-md-4">
                                    <div class="card bg-primary text-white">
                                        <div class="card-body p-2">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h6 class="card-title mb-0">Total de Contas</h6>
                                                    <h4 class="mb-0">{{ $resumos->count() }}</h4>
                                                </div>
                                                <div class="align-self-center">
                                                    <i class="fas fa-building fa-2x"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-success text-white">
                                        <div class="card-body p-2">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h6 class="card-title mb-0">Valor Total</h6>
                                                    <h4 class="mb-0">R$ {{ number_format($resumos->sum('soma_valores'), 2, ',', '.') }}</h4>
                                                </div>
                                                <div class="align-self-center">
                                                    <i class="fas fa-dollar-sign fa-2x"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-info text-white">
                                        <div class="card-body p-2">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h6 class="card-title mb-0">Total Registros</h6>
                                                    <h4 class="mb-0">{{ number_format($resumos->sum('total_registros'), 0, ',', '.') }}</h4>
                                                </div>
                                                <div class="align-self-center">
                                                    <i class="fas fa-list fa-2x"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-sm">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Empresa</th>
                                            <th>Operadora</th>
                                            <th>Conta</th>
                                            <th>Vencimento</th>
                                            <th>Registros</th>
                                            <th>Telefones</th>
                                            <th>Valor Total</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($resumos as $resumo)
                                        <tr>
                                            <td>{{ $resumo->empresa ? $resumo->empresa->nome_fantasia : '-' }}</td>
                                            <td>{{ $resumo->operadora ? $resumo->operadora->nome_operadora : '-' }}</td>
                                            <td>{{ $resumo->conta ? $resumo->conta->nome_conta : '-' }}</td>
                                            <td>{{ $resumo->data_vencimento ? \Carbon\Carbon::parse($resumo->data_vencimento)->format('d/m/Y') : '-' }}</td>
                                            <td class="text-center">{{ $resumo->total_registros }}</td>
                                            <td class="text-center">{{ $resumo->qtd_telefones_unicos }}</td>
                                            <td class="text-right">R$ {{ number_format($resumo->soma_valores, 2, ',', '.') }}</td>
                                            <td class="text-center">
                                                <button class="btn btn-sm btn-outline-info me-1" onclick="visualizarFatura({{ $resumo->id_empresa }}, {{ $resumo->id_operadora }}, {{ $resumo->id_conta }}, '{{ $resumo->data_vencimento }}')" title="Visualizar">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger" onclick="excluirImportacao({{ $resumo->id_empresa ?? 0 }}, {{ $resumo->id_operadora ?? 0 }}, {{ $resumo->id_conta ?? 0 }}, '{{ $resumo->data_vencimento ?? '' }}')" title="Excluir">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        @endforeach
                                        
                                        <!-- Linha de Totalizadores -->
                                        <tr class="table-success font-weight-bold" style="background-color: #d4edda !important;">
                                            <td colspan="6" class="text-right">
                                                <strong>
                                                    <i class="fas fa-calculator me-2"></i>TOTAL GERAL:
                                                </strong>
                                            </td>
                                            <td class="text-right">
                                                <strong class="text-success">
                                                    R$ {{ number_format($resumos->sum('soma_valores'), 2, ',', '.') }}
                                                </strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-success badge-lg">
                                                    <i class="fas fa-building me-1"></i>{{ $resumos->count() }} Contas
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Aba Classificar -->
                    <div class="card tab-content" id="tab-classificar" style="display: none;">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-tags me-2"></i>Classificar Eventos
                            </h3>
                        </div>
                        <div class="card-body">
                            <!-- Botões de Ação -->
                            <div class="row mb-3">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-body p-0">
                                            <table class="table table-sm mb-0" style="border-collapse: collapse;">
                                                <tbody>
                                                    <tr>
                                                        @if(hasPermission('create_telecom_tipo_evento'))
                                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                                            <a href="{{ route('telecom-tipo-evento.create') }}" class="btn btn-primary btn-sm" title="Adicionar Tipo de Evento">
                                                                <i class="bi bi-plus-circle"></i>
                                                            </a>
                                                        </td>
                                                        @endif
                                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                                            <button class="btn btn-success btn-sm" title="Upload de Tipos de Evento">
                                                                <i class="bi bi-upload"></i>
                                                            </button>
                                                        </td>
                                                        @if(hasPermission('export_telecom_tipo_evento'))
                                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                                            <button type="button" class="btn btn-info btn-sm js-exportar-arquivo" title="Download de Tipos de Evento" data-url="{{ route('telecom-tipo-evento.export') }}" data-titulo="Exportar tipos de evento" data-arquivo="tipo_eventos_telecom.csv" data-tipo="csv" data-method="GET" data-estimado="6">
                                                                <i class="bi bi-download"></i>
                                                            </button>
                                                        </td>
                                                        @endif
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Contadores -->
                            <div class="row mb-3">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-body p-0">
                                            <table class="table table-sm mb-0" style="border-collapse: collapse;">
                                                <tbody>
                                                    <tr>
                                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                                            <strong style="font-size: 12px; color: #000000;">Total de Tipos</strong><br>
                                                            <span style="font-size: 12px; color: #000000;" id="totalEventosClassificar">0</span>
                                                        </td>
                                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                                            <strong style="font-size: 12px; color: #000000;">Ativos</strong><br>
                                                            <span style="font-size: 12px; color: #000000;" id="ativosEventosClassificar">0</span>
                                                        </td>
                                                        <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                                            <strong style="font-size: 12px; color: #000000;">Inativos</strong><br>
                                                            <span style="font-size: 12px; color: #000000;" id="inativosEventosClassificar">0</span>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Filtros -->
                            <div class="row mb-3">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h3 class="card-title">Filtros</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label for="searchClassificar">Buscar</label>
                                                        <input type="text" class="form-control" id="searchClassificar" 
                                                               placeholder="Nome ou descrição">
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label for="statusClassificar">Status</label>
                                                        <select class="form-control" id="statusClassificar">
                                                            <option value="">Todos</option>
                                                            <option value="ativo">Ativo</option>
                                                            <option value="inativo">Inativo</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label for="veClassificar">VE</label>
                                                        <select class="form-control" id="veClassificar">
                                                            <option value="">Todos</option>
                                                            <option value="sim">Sim</option>
                                                            <option value="nao">Não</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group">
                                                        <label for="pfClassificar">PF</label>
                                                        <select class="form-control" id="pfClassificar">
                                                            <option value="">Todos</option>
                                                            <option value="sim">Sim</option>
                                                            <option value="nao">Não</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>&nbsp;</label>
                                                        <div class="d-flex gap-2">
                                                            <button type="button" class="btn btn-primary btn-sm" onclick="filtrarEventosClassificar()">
                                                                <i class="fas fa-search"></i> Filtrar
                                                            </button>
                                                            <button type="button" class="btn btn-secondary btn-sm" onclick="limparFiltrosClassificar()">
                                                                <i class="fas fa-times"></i> Limpar
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tabela de Tipos de Evento -->
                            <div class="row">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h3 class="card-title">Lista de Tipos de Evento</h3>
                                        </div>
                                        <div class="card-body">
                                            <div class="table-responsive">
                                                <table class="table table-bordered table-striped">
                                                    <thead>
                                                        <tr>
                                                            <th>ID</th>
                                                            <th>Descrição</th>
                                                            <th>Empresa</th>
                                                            <th>Operadora</th>
                                                            <th>VE</th>
                                                            <th>PF</th>
                                                            <th>Status</th>
                                                            <th>Ações</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="tbodyEventosClassificar">
                                                        <tr>
                                                            <td colspan="8" class="text-center py-4">
                                                                <i class="fas fa-spinner fa-spin fa-2x text-muted mb-2"></i>
                                                                <p class="text-muted">Carregando tipos de evento...</p>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Aba Planos -->
                    <div class="card tab-content" id="tab-planos" style="display: none;">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list me-2"></i>Gerenciar Planos
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="text-center py-4">
                                <i class="fas fa-list fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Funcionalidade de Planos</h5>
                                <p class="text-muted">Aqui você pode gerenciar os planos de telecom.</p>
                                <a href="{{ route('telecom-planos.index') }}" class="btn btn-primary">
                                    <i class="fas fa-list me-2"></i>Ver Planos
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Aba Colaboradores -->
                    <div class="card tab-content" id="tab-colaboradores" style="display: none;">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-users me-2"></i>Gerenciar Colaboradores
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="text-center py-4">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Funcionalidade de Colaboradores</h5>
                                <p class="text-muted">Aqui você pode gerenciar os colaboradores de telecom.</p>
                                <div class="mt-3 d-grid gap-2">
                                    <a href="{{ route('telecom-colaboradores.index') }}" class="btn btn-primary">
                                        <i class="fas fa-list me-2"></i>Ver Colaboradores
                                    </a>
                                    <a href="{{ route('telecom-colaboradores.create') }}" class="btn btn-success">
                                        <i class="fas fa-plus me-2"></i>Novo Colaborador
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Aba Telefones -->
                    <div class="card tab-content" id="tab-telefones" style="display: none;">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-phone me-2"></i>Cadastros Telecom
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="text-center py-4">
                                <i class="fas fa-phone fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Funcionalidade de Telefones</h5>
                                <p class="text-muted">Aqui você pode gerenciar os telefones de telecom.</p>
                                <a href="{{ route('telecom.cadastro') }}" class="btn btn-warning">
                                    <i class="fas fa-broadcast-tower me-2"></i>Ir para Cadastros Telecom
                                </a>
                            </div>
                        </div>
                    <!-- Aba Processar -->
                    <div class="card tab-content" id="tab-processar" style="display: none;">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-cogs me-2"></i>Processar Dados
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="text-center py-4">
                                <i class="fas fa-cogs fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Funcionalidade de Processamento</h5>
                                <p class="text-muted">Aqui você pode processar os dados de telecom.</p>
                                <div class="mt-3 d-grid gap-2">
                                    <a href="{{ route('tratar-telecom.index') }}" class="btn btn-primary">
                                        <i class="fas fa-tools me-2"></i>Tratar Importação
                                    </a>
                                    <a href="{{ route('telecom.processar-conta') }}" class="btn btn-success">
                                        <i class="fas fa-calculator me-2"></i>Processar Conta
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Aba Relatórios -->
                    <div class="card tab-content" id="tab-relatorios" style="display: none;">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-chart-bar me-2"></i>Relatórios
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="text-center py-4">
                                <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Funcionalidade de Relatórios</h5>
                                <p class="text-muted">Aqui você pode gerar relatórios de telecom.</p>
                                <div class="mt-3 d-grid gap-2">
                                    <button class="btn btn-primary" onclick="gerarRelatorio('consumo')">
                                        <i class="fas fa-file-alt me-2"></i>Relatório de Consumo
                                    </button>
                                    <button class="btn btn-success" onclick="gerarRelatorio('custo')">
                                        <i class="fas fa-dollar-sign me-2"></i>Relatório de Custos
                                    </button>
                                    <button class="btn btn-info" onclick="gerarRelatorio('comparativo')">
                                        <i class="fas fa-chart-line me-2"></i>Relatório Comparativo
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
/* Estilo para botões de navegação das abas */
.tab-btn {
    transition: all 0.2s ease;
}

.tab-btn.active {
    opacity: 0.8;
    transform: scale(0.98);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.tab-btn:hover {
    opacity: 0.9;
    transform: scale(1.02);
    transition: all 0.2s ease;
}

/* Estilo para conteúdo das abas */
.tab-content {
    transition: all 0.3s ease;
}
</style>

<script>
$(document).ready(function() {
    // Sistema de abas do faturamento
    console.log('=== SISTEMA DE ABAS FATURAMENTO INICIALIZADO ===');
    console.log('jQuery carregado:', typeof $ !== 'undefined');
    console.log('Botões de aba encontrados:', $('.tab-btn').length);
    console.log('Conteúdos de aba encontrados:', $('.tab-content').length);
    
    // Verificar se os elementos existem
    $('.tab-btn').each(function(index) {
        var $btn = $(this);
        var tabId = $btn.data('tab');
        console.log('Botão ' + index + ':', tabId, $btn.text().trim());
    });
    
    $('.tab-content').each(function(index) {
        var $content = $(this);
        var contentId = $content.attr('id');
        console.log('Conteúdo ' + index + ':', contentId);
    });
    
    // Controle das abas
    $('.tab-btn').click(function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var $btn = $(this);
        var tabId = $btn.data('tab');
        
        console.log('=== ABA CLICADA ===');
        console.log('Tab ID:', tabId);
        console.log('Botão:', $btn);
        console.log('Evento:', e);
        
        // Remove active de todos os botões de aba
        $('.tab-btn').removeClass('active');
        
        // Adiciona active ao botão clicado
        $btn.addClass('active');
        
        // Esconde todos os conteúdos de aba
        $('.tab-content').hide();
        
        // Mostra o conteúdo da aba correspondente
        var $conteudo = $('#tab-' + tabId);
        console.log('Conteúdo da aba encontrado:', $conteudo.length);
        console.log('ID procurado:', '#tab-' + tabId);
        
        if ($conteudo.length > 0) {
            $conteudo.show();
            console.log('Conteúdo da aba exibido:', tabId);
            
            // Carregar dados específicos da aba se necessário
            if (tabId === 'importar') {
                setTimeout(function() {
                    carregarFormularioImportar();
                }, 100);
            } else if (tabId === 'classificar') {
                setTimeout(function() {
                    carregarFormularioClassificar();
                }, 100);
            } else if (tabId === 'planos') {
                setTimeout(function() {
                    carregarFormularioPlanos();
                }, 100);
            } else if (tabId === 'colaboradores') {
                setTimeout(function() {
                    carregarFormularioColaboradores();
                }, 100);
            } else if (tabId === 'telefones') {
                setTimeout(function() {
                    carregarFormularioTelefones();
                }, 100);
            } else if (tabId === 'processar') {
                setTimeout(function() {
                    carregarFormularioProcessar();
                }, 100);
            } else if (tabId === 'relatorios') {
                setTimeout(function() {
                    carregarFormularioRelatorios();
                }, 100);
            }
        } else {
            console.error('Conteúdo da aba não encontrado:', '#tab-' + tabId);
            console.log('Todos os IDs de conteúdo disponíveis:');
            $('.tab-content').each(function() {
                console.log('- ' + $(this).attr('id'));
            });
        }
    });

    // Função global para testar abas (disponível no console)
    window.testarAba = function(tabId) {
        console.log('Testando aba:', tabId);
        var $btn = $('.tab-btn[data-tab="' + tabId + '"]');
        if ($btn.length > 0) {
            $btn.click();
        } else {
            console.error('Aba não encontrada:', tabId);
        }
    };

    // Função para listar todas as abas disponíveis
    window.listarAbas = function() {
        console.log('=== ABAS DISPONÍVEIS ===');
        $('.tab-btn').each(function() {
            var $btn = $(this);
            var tabId = $btn.data('tab');
            var texto = $btn.text().trim();
            console.log('ID:', tabId, '| Texto:', texto);
        });
    };

    // Função para visualizar fatura
    window.visualizarFatura = function(idEmpresa, idOperadora, idConta, dataVencimento) {
        // Implementar visualização da fatura
        alert('Visualizar fatura: Empresa ' + idEmpresa + ', Operadora ' + idOperadora + ', Conta ' + idConta + ', Vencimento ' + dataVencimento);
    };

    // Função para excluir importação
    window.excluirImportacao = function(idEmpresa, idOperadora, idConta, dataVencimento) {
        console.log('=== FUNÇÃO EXCLUIR IMPORTAÇÃO CHAMADA ===');
        console.log('Parâmetros recebidos:', {idEmpresa, idOperadora, idConta, dataVencimento});
        
        // Verificar se os parâmetros são válidos
        if (!idEmpresa || !idOperadora || !idConta || !dataVencimento) {
            alert('Erro: Parâmetros inválidos para exclusão');
            console.error('Parâmetros inválidos:', {idEmpresa, idOperadora, idConta, dataVencimento});
            return;
        }
        
        if (confirm('Tem certeza que deseja excluir TODOS os registros desta importação?\n\n' +
                   'Empresa: ' + idEmpresa + '\n' +
                   'Operadora: ' + idOperadora + '\n' +
                   'Conta: ' + idConta + '\n' +
                   'Data de Vencimento: ' + dataVencimento + '\n\n' +
                   'ATENÇÃO: Esta ação excluirá TODOS os registros desta conta importada!')) {
            
            console.log('Usuário confirmou a exclusão');
            console.log('Excluindo TODOS os registros da conta importada...');
            
            // Mostrar loading
            alert('Processando exclusão...');
            
            // Implementar exclusão via AJAX - excluir todos os registros da conta
            $.ajax({
                url: '{{ route("telecom-importacao.destroy-all") }}',
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}',
                    id_empresa: idEmpresa,
                    id_operadora: idOperadora,
                    id_conta: idConta,
                    data_vencimento: dataVencimento
                },
                beforeSend: function() {
                    console.log('Enviando requisição AJAX para excluir conta...');
                    console.log('URL:', '{{ route("telecom-importacao.destroy-all") }}');
                    console.log('Data:', {
                        _token: '{{ csrf_token() }}',
                        id_empresa: idEmpresa,
                        id_operadora: idOperadora,
                        id_conta: idConta,
                        data_vencimento: dataVencimento
                    });
                },
                success: function(response) {
                    console.log('Conta importada excluída com sucesso');
                    console.log('Resposta do servidor:', response);
                    
                    if (response.success) {
                        alert('Conta importada excluída com sucesso!\n\n' + response.message);
                    } else {
                        alert('Erro: ' + response.message);
                    }
                    
                    // Recarregar a página para atualizar a lista
                    location.reload();
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao excluir conta importada:', error);
                    console.error('Status:', xhr.status);
                    console.error('Response:', xhr.responseText);
                    console.error('Status Text:', xhr.statusText);
                    
                    // Tentar parsear a resposta de erro
                    try {
                        var errorResponse = JSON.parse(xhr.responseText);
                        alert('Erro ao excluir conta importada: ' + errorResponse.message);
                    } catch (e) {
                        alert('Erro ao excluir conta importada. Status: ' + xhr.status);
                    }
                }
            });
        } else {
            console.log('Usuário cancelou a exclusão');
        }
    };

    // Log inicial
    console.log('=== SISTEMA DE ABAS INICIALIZADO ===');
    // Função para gerar relatórios
    window.gerarRelatorio = function(tipo) {
        console.log('Gerando relatório:', tipo);
        
        switch(tipo) {
            case 'consumo':
                alert('Relatório de Consumo será gerado em breve!');
                break;
            case 'custo':
                alert('Relatório de Custos será gerado em breve!');
                break;
            case 'comparativo':
                alert('Relatório Comparativo será gerado em breve!');
                break;
            default:
                alert('Tipo de relatório não reconhecido!');
        }
    };

    // Função para carregar formulário de importar
    function carregarFormularioImportar() {
        console.log('Carregando formulário de importar...');
        
        $.ajax({
            url: '{{ route("telecom.faturamento") }}',
            type: 'GET',
            success: function(response) {
                console.log('Formulário de importar carregado com sucesso');
                
                // Extrair o conteúdo da aba importar da resposta
                var $response = $(response);
                var $importarContent = $response.find('#tab-importar .card-body');
                
                if ($importarContent.length > 0) {
                    $('#tab-importar .card-body').html($importarContent.html());
                } else {
                    console.error('Conteúdo do formulário de importar não encontrado');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar formulário de importar:', error);
            }
        });
    }

    // Função para carregar formulário de classificar (tipos de evento)
    function carregarFormularioClassificar() {
        console.log('Carregando formulário de classificar...');
        
        $.ajax({
            url: '{{ route("telecom-tipo-evento.index") }}',
            type: 'GET',
            success: function(response) {
                console.log('Formulário de classificar carregado com sucesso');
                
                // Extrair o conteúdo da página de tipos de evento
                var $response = $(response);
                var $mainContent = $response.find('.content-wrapper .content');
                
                if ($mainContent.length > 0) {
                    $('#tab-classificar .card-body').html($mainContent.html());
                } else {
                    console.error('Conteúdo do formulário de classificar não encontrado');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar formulário de classificar:', error);
            }
        });
    }

    // Função para carregar formulário de planos
    function carregarFormularioPlanos() {
        console.log('Carregando formulário de planos...');
        
        $.ajax({
            url: '{{ route("telecom-planos.index") }}',
            type: 'GET',
            success: function(response) {
                console.log('Formulário de planos carregado com sucesso');
                
                var $response = $(response);
                var $mainContent = $response.find('.content-wrapper .content');
                
                if ($mainContent.length > 0) {
                    $('#tab-planos .card-body').html($mainContent.html());
                } else {
                    console.error('Conteúdo do formulário de planos não encontrado');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar formulário de planos:', error);
            }
        });
    }

    // Função para carregar formulário de colaboradores
    function carregarFormularioColaboradores() {
        console.log('Carregando formulário de colaboradores...');
        
        $.ajax({
            url: '{{ route("telecom-colaboradores.index") }}',
            type: 'GET',
            success: function(response) {
                console.log('Formulário de colaboradores carregado com sucesso');
                
                var $response = $(response);
                var $mainContent = $response.find('.content-wrapper .content');
                
                if ($mainContent.length > 0) {
                    $('#tab-colaboradores .card-body').html($mainContent.html());
                } else {
                    console.error('Conteúdo do formulário de colaboradores não encontrado');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar formulário de colaboradores:', error);
            }
        });
    }

    // Função para carregar formulário de telefones
    function carregarFormularioTelefones() {
        console.log('Carregando formulário de telefones...');
        
        $.ajax({
            url: '{{ route("telecom-telefones.index") }}',
            type: 'GET',
            success: function(response) {
                console.log('Formulário de telefones carregado com sucesso');
                
                var $response = $(response);
                var $mainContent = $response.find('.content-wrapper .content');
                
                if ($mainContent.length > 0) {
                    $('#tab-telefones .card-body').html($mainContent.html());
                } else {
                    console.error('Conteúdo do formulário de telefones não encontrado');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar formulário de telefones:', error);
            }
        });
    }

    // Função para carregar formulário de processar
    function carregarFormularioProcessar() {
        console.log('Carregando formulário de processar...');
        
        $.ajax({
            url: '{{ route("telecom.processar-conta") }}',
            type: 'GET',
            success: function(response) {
                console.log('Formulário de processar carregado com sucesso');
                
                var $response = $(response);
                var $mainContent = $response.find('.content-wrapper .content');
                
                if ($mainContent.length > 0) {
                    $('#tab-processar .card-body').html($mainContent.html());
                } else {
                    console.error('Conteúdo do formulário de processar não encontrado');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar formulário de processar:', error);
            }
        });
    }

    // Função para carregar formulário de relatórios
    function carregarFormularioRelatorios() {
        console.log('Carregando formulário de relatórios...');
        
        // Para relatórios, manteremos o conteúdo atual pois é específico desta página
        console.log('Formulário de relatórios já está carregado');
    }

    console.log('Use carregarFormularioImportar() para carregar formulário de importar');
    console.log('Use carregarFormularioClassificar() para carregar formulário de classificar');
    console.log('Use carregarFormularioPlanos() para carregar formulário de planos');
    console.log('Use carregarFormularioColaboradores() para carregar formulário de colaboradores');
    console.log('Use carregarFormularioTelefones() para carregar formulário de telefones');
    console.log('Use carregarFormularioProcessar() para carregar formulário de processar');
    console.log('Use carregarFormularioRelatorios() para carregar formulário de relatórios');
    
    // Teste automático após 2 segundos
    setTimeout(function() {
        console.log('=== TESTE AUTOMÁTICO ===');
        console.log('Testando clique na aba classificar...');
        var $btnClassificar = $('.tab-btn[data-tab="classificar"]');
        if ($btnClassificar.length > 0) {
            console.log('Botão classificar encontrado, simulando clique...');
            $btnClassificar.trigger('click');
        } else {
            console.error('Botão classificar não encontrado!');
        }
    }, 2000);
});
</script>
@endsection