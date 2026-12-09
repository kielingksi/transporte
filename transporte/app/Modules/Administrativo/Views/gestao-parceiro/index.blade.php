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
        
        .linha-alterada-telefone {
            background-color: #fff3cd !important;
            border-left: 3px solid #ffc107 !important;
        }
        
        .campo-alterado-telefone {
            border-color: #ffc107 !important;
            box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25) !important;
        }
        
        .btn-atualizar-telefones:disabled {
            opacity: 0.6;
        }

        .modal-cadastro-rapido { z-index: 4000 !important; }
        body.modal-cadastro-rapido-aberto .modal-backdrop { z-index: 3990 !important; background-color: rgba(8, 14, 28, 0.75) !important; }
        .modal-cadastro-rapido .modal-content {
            background-color: #fff8e8 !important;
            color: #1a2b3c !important;
            border: 2px solid #1e5aa8 !important;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.5);
        }
        .modal-cadastro-rapido .modal-header {
            background-color: #1e5aa8 !important;
            color: #ffffff !important;
            border-bottom: 1px solid #164781 !important;
        }
        .modal-cadastro-rapido .modal-title,
        .modal-cadastro-rapido .modal-header .close,
        .modal-cadastro-rapido .modal-header i { color: #ffffff !important; opacity: 1; }
        .modal-cadastro-rapido .modal-body,
        .modal-cadastro-rapido .modal-footer,
        .modal-cadastro-rapido label {
            background-color: #fff8e8 !important;
            color: #1a2b3c !important;
            border-color: #d7c9a3 !important;
        }
        .modal-cadastro-rapido .text-muted { color: #5c6b7a !important; }
        .modal-cadastro-rapido .form-control,
        .modal-cadastro-rapido .form-control:focus {
            background-color: #ffffff !important;
            color: #1a2b3c !important;
            border: 1px solid #8aa4c5 !important;
        }
        .modal-cadastro-rapido .table,
        .modal-cadastro-rapido .table td,
        .modal-cadastro-rapido .table th { color: #1a2b3c !important; border-color: #d3deea !important; }
        .modal-cadastro-rapido .table thead th {
            background-color: #d9e8fb !important;
            color: #0b1220 !important;
            font-size: 12px !important;
        }
        .modal-cadastro-rapido .table tbody tr:nth-child(even) { background-color: #fffdf6 !important; color: #1a2b3c !important; }
        .modal-cadastro-rapido .table tbody tr:nth-child(odd) { background-color: #f4efe0 !important; color: #1a2b3c !important; }

        @include('tratar-telecom.partials.cadastro-telefones-styles')
        
        /* Tamanho fixo para todos os subformulários */
        .tab-content {
            height: 600px;
            overflow-y: auto;
        }
        
        .tab-content .card-body {
            height: calc(100% - 60px);
            overflow-y: auto;
        }
        
        /* Largura fixa para tabelas */
        .tab-content .table-responsive {
            height: 350px;
        }
        
        .tab-content .table {
            table-layout: fixed;
            width: 100%;
        }
</style>
<div class="content-wrapper">
    <!-- Header com informações do usuário -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-phone me-2"></i>Tratar Importação Telecom
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item active">Tratar Telecom</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Botões de acesso rápido - Linha horizontal -->
            <div class="row mb-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-tools me-2"></i>Ferramentas
                            </h3>
                        </div>
                        <div class="card-body p-2">
                            <div class="row">
                                <!-- Aba Importar -->
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-primary btn-block btn-sm tab-button" data-tab="importar">
                                        <i class="fas fa-upload me-1"></i>Importar
                                    </button>
                                </div>
                                
                                <!-- Aba Eventos -->
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-info btn-block btn-sm tab-button" data-tab="eventos">
                                        <i class="fas fa-calendar-alt me-1"></i>Eventos
                                    </button>
                                </div>
                                
                                <!-- Aba Cadastro -->
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-success btn-block btn-sm tab-button" data-tab="cadastro">
                                        <i class="fas fa-user-plus me-1"></i>Cadastro
                                    </button>
                                </div>
                                
                                <!-- Aba Processar -->
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-secondary btn-block btn-sm tab-button" data-tab="processar">
                                        <i class="fas fa-cogs me-1"></i>Processar
                                    </button>
                                </div>
                                
                                <!-- Aba Analisar -->
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-info btn-block btn-sm tab-button" data-tab="analisar">
                                        <i class="fas fa-chart-line me-1"></i>Analisar
                                    </button>
                                </div>
                                
                                <!-- Aba Histórico -->
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-dark btn-block btn-sm tab-button" data-tab="historico">
                                        <i class="fas fa-archive me-1"></i>Histórico
                                    </button>
                                </div>
                                
                                <!-- Aba Acessos -->
                                <div class="col-md-2 col-sm-6 mb-2">
                                    <button class="btn btn-purple btn-block btn-sm tab-button" data-tab="acessos" style="background-color: #6f42c1; color: white;">
                                        <i class="fas fa-key me-1"></i>Acessos
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Conteúdo das abas -->
            <div class="row">
                <div class="col-12">
                    <!-- Aba Importar -->
                    <div class="card tab-content active" id="tab-importar">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-upload me-2"></i>Importar Arquivos Telecom
                            </h3>
                        </div>
                        <div class="card-body">
                            <!-- Formulário de Importação Compacto -->
                            <form id="form-importar-telecom" action="{{ route('telecom-importacao.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                
                                <!-- Seleção do Tipo de Importação -->
                                <div class="row mb-2">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="tipo_importacao" class="form-label" style="font-size: 12px;">
                                                <i class="fas fa-cogs mr-1"></i>Tipo de Importação <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-control form-control-sm @error('tipo_importacao') is-invalid @enderror" 
                                                    id="tipo_importacao" name="tipo_importacao" required style="font-size: 11px;">
                                                <option value="">Selecione o tipo</option>
                                                <option value="claro_txt" {{ old('tipo_importacao') == 'claro_txt' ? 'selected' : '' }}>
                                                    📄 Importar Claro TXT
                                                </option>
                                                <option value="vivo_tabulador" {{ old('tipo_importacao') == 'vivo_tabulador' ? 'selected' : '' }}>
                                                    📊 Importar Vivo Tabulador
                                                </option>
                                                <option value="dados_cadastrais" {{ old('tipo_importacao') == 'dados_cadastrais' ? 'selected' : '' }}>
                                                    📋 Dados Cadastrais
                                                </option>
                                            </select>
                                            @error('tipo_importacao')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div id="descricao-tipo" class="alert alert-info py-1 mb-0" style="font-size: 11px;">
                                            <small>
                                                <i class="fas fa-info-circle mr-1"></i>
                                                <strong>Selecione o tipo de importação</strong> para ver as instruções específicas.
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label for="arquivo" class="form-label" style="font-size: 12px;">Arquivo <span class="text-danger">*</span></label>
                                            <div class="custom-file">
                                                <input type="file" class="custom-file-input @error('arquivo') is-invalid @enderror" 
                                                       id="arquivo" name="arquivo" accept=".txt,.csv,.xlsx,.xls" required style="font-size: 11px;">
                                                <label class="custom-file-label" for="arquivo" style="font-size: 11px;">Selecione...</label>
                                            </div>
                                            @error('arquivo')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-1">
                                            <label for="data_vencimento" class="form-label" style="font-size: 12px;">Vencimento <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control form-control-sm @error('data_vencimento') is-invalid @enderror" 
                                                   id="data_vencimento" name="data_vencimento" 
                                                   value="{{ old('data_vencimento') }}" style="font-size: 11px;">
                                            @error('data_vencimento')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-1">
                                            <label for="id_empresa" class="form-label" style="font-size: 12px;">Empresa <span class="text-danger">*</span></label>
                                            <select class="form-control form-control-sm @error('id_empresa') is-invalid @enderror" 
                                                    id="id_empresa" name="id_empresa" required style="font-size: 11px;">
                                                <option value="">Selecione</option>
                                                @foreach($empresas ?? [] as $empresa)
                                                <option value="{{ $empresa->id }}" {{ old('id_empresa') == $empresa->id ? 'selected' : '' }}>
                                                    {{ $empresa->nome_fantasia }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_empresa')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-1">
                                            <label for="id_operadora" class="form-label" style="font-size: 12px;">Operadora <span class="text-danger">*</span></label>
                                            <select class="form-control form-control-sm @error('id_operadora') is-invalid @enderror" 
                                                    id="id_operadora" name="id_operadora" style="font-size: 11px;">
                                                <option value="">Selecione</option>
                                                @foreach($operadoras ?? [] as $operadora)
                                                <option value="{{ $operadora->id }}" {{ old('id_operadora') == $operadora->id ? 'selected' : '' }}>
                                                    {{ $operadora->nome_operadora }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_operadora')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-1">
                                            <label for="id_conta" class="form-label" style="font-size: 12px;">Conta <span class="text-danger">*</span></label>
                                            <select class="form-control form-control-sm @error('id_conta') is-invalid @enderror" 
                                                    id="id_conta" name="id_conta" style="font-size: 11px;">
                                                <option value="">Selecione empresa e operadora</option>
                                                @foreach($contas ?? [] as $conta)
                                                <option value="{{ $conta->id }}"
                                                    data-id-empresa="{{ $conta->id_empresa }}"
                                                    data-id-operadora="{{ $conta->id_operadora }}"
                                                    {{ old('id_conta') == $conta->id ? 'selected' : '' }}>
                                                    {{ $conta->nome_conta }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_conta')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-1">
                                        <div class="form-group mb-1">
                                            <label class="form-label" style="font-size: 12px;">&nbsp;</label>
                                            <button type="submit" class="btn btn-primary btn-sm btn-block" id="btnImportar" style="font-size: 11px;">
                                                <i class="fas fa-upload"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Indicador de progresso compacto -->
                                <div id="progressContainer" class="mt-1" style="display: none;">
                                    <div class="progress" style="height: 15px;">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                             role="progressbar" style="width: 0%" id="progressBar">
                                            <small id="progressText" style="font-size: 10px;">0%</small>
                                        </div>
                                    </div>
                                    <small class="text-muted" id="progressStatus" style="font-size: 10px;">Preparando...</small>
                                </div>
                            </form>

                            <div class="modal fade" id="modalProgressoImportacao" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header py-2 bg-primary text-white">
                                            <h5 class="modal-title mb-0" style="font-size: 14px;">
                                                <i class="fas fa-file-import mr-1"></i> Importação em andamento
                                            </h5>
                                        </div>
                                        <div class="modal-body" style="font-size: 12px;">
                                            <p class="mb-1"><strong>Arquivo:</strong> <span id="prog-imp-nome">-</span></p>
                                            <p class="mb-2"><strong>Tamanho:</strong> <span id="prog-imp-tamanho">-</span></p>
                                            <div class="progress mb-3" style="height: 22px;">
                                                <div id="prog-imp-barra" class="progress-bar progress-bar-striped progress-bar-animated bg-info" role="progressbar" style="width: 0%;">0%</div>
                                            </div>
                                            <div class="row text-center mb-2">
                                                <div class="col-4">
                                                    <small class="text-muted d-block">Tempo estimado</small>
                                                    <strong id="prog-imp-estimado">--</strong>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted d-block">Tempo decorrido</small>
                                                    <strong id="prog-imp-decorrido">0s</strong>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted d-block">Percentual restante</small>
                                                    <strong id="prog-imp-restante-pct">100%</strong>
                                                </div>
                                            </div>
                                            <p class="text-center text-muted mb-1" id="prog-imp-status">Calculando tempo estimado...</p>
                                            <p class="text-center mb-0"><small>Tempo restante: <strong id="prog-imp-restante-tempo">--</strong></small></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Botões de Cadastro Rápido -->
                            <div class="mt-3 mb-2">
                                <div class="row">
                                    <div class="col-md-12 text-center">
                                        <button type="button" class="btn btn-primary btn-sm me-1" id="btn-cadastro-empresa-popup" style="font-size: 11px;">
                                            <i class="fas fa-building me-1"></i>Empresa
                                        </button>
                                        <button type="button" class="btn btn-dark btn-sm me-1" id="btn-cadastro-operadora-popup" style="font-size: 11px;">
                                            <i class="fas fa-broadcast-tower me-1"></i>Operadora
                                        </button>
                                        <button type="button" class="btn btn-success btn-sm me-1" id="btn-cadastro-conta-popup" style="font-size: 11px;">
                                            <i class="fas fa-credit-card me-1"></i>Conta
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-2 mb-2 text-left" id="botoes-consulta-importacao">
                                <button type="button" class="btn btn-info btn-sm me-1 active" id="btn-mostrar-importacao-telefonia" style="font-size: 11px;">
                                    <i class="fas fa-phone-alt me-1"></i>Mostrar importação telefonia
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm" id="btn-mostrar-dados-cadastrais" style="font-size: 11px;">
                                    <i class="fas fa-address-card me-1"></i>Mostrar dados cadastrais
                                </button>
                            </div>
                            
                            <!-- Lista de Arquivos Importados -->
                            <div class="mt-2" id="lista-importacoes-realizadas">
                                <div class="mb-2">
                                    <h6 class="text-muted mb-0" style="font-size: 12px;">
                                        <i class="fas fa-list me-1"></i>Importações Realizadas
                                    </h6>
                                </div>
                                
                                <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                        <thead id="thead-importacoes">
                                            <!-- Cabeçalho será preenchido dinamicamente -->
                                        </thead>
                                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                            <tr>
                                                <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                                <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                                <th style="font-size: 10px; padding: 4px;">Conta</th>
                                                <th style="font-size: 10px; padding: 4px;">Vencimento</th>
                                                <th style="font-size: 10px; padding: 4px;">Qtd Tel</th>
                                                <th style="font-size: 10px; padding: 4px;">Valor Total</th>
                                                <th style="font-size: 10px; padding: 4px;">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-importacoes-realizadas">
                                            <tr>
                                                <td colspan="7" class="text-center py-3">
                                                    <i class="fas fa-spinner fa-spin"></i> Carregando...
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="mt-2" id="lista-importacoes-cadastrais" style="display: none;">
                                <div class="mb-2" id="barra-dados-cadastrais" style="display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 8px; min-height: 38px; padding-right: 4px;">
                                    <h6 class="text-muted mb-0" style="font-size: 12px; justify-self: start; white-space: nowrap;">
                                        <i class="fas fa-address-card me-1"></i>Dados Cadastrais Importados
                                    </h6>
                                    <div id="total-dados-cadastrais" style="justify-self: center; text-align: center; background: rgba(255,193,7,0.12); border: 1px solid rgba(255,193,7,0.35); border-radius: 8px; padding: 4px 22px; line-height: 1.15;">
                                        <span class="qtd-cadastro-num" style="font-size: 26px; font-weight: 800; letter-spacing: 0.5px; color: #ffc107;">0</span>
                                        <span class="qtd-cadastro-label" style="font-size: 12px; font-weight: 800; margin-left: 8px; text-transform: uppercase; color: #fff; letter-spacing: 0.6px;">registros importados</span>
                                    </div>
                                    <div style="justify-self: end; display: flex; flex-direction: row-reverse; gap: 6px; align-items: center; white-space: nowrap;">
                                        <button type="button" class="btn btn-success btn-sm" id="btn-concluir-dados-cadastrais" style="font-size: 11px; flex-shrink: 0;">
                                            <i class="fas fa-check me-1"></i>Concluir
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm" id="btn-excluir-dados-cadastrais" style="font-size: 11px; flex-shrink: 0;">
                                            <i class="fas fa-trash me-1"></i>Excluir todos registros
                                        </button>
                                    </div>
                                </div>
                                <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                            <tr>
                                                <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                                <th style="font-size: 10px; padding: 4px;">Colaborador</th>
                                                <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                                <th style="font-size: 10px; padding: 4px;">Plano</th>
                                                <th style="font-size: 10px; padding: 4px;">Valor</th>
                                                <th style="font-size: 10px; padding: 4px;">Contratados</th>
                                                <th style="font-size: 10px; padding: 4px;">CC1</th>
                                                <th style="font-size: 10px; padding: 4px;">CC2</th>
                                                <th style="font-size: 10px; padding: 4px;">CC3</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-importacoes-cadastrais">
                                            <tr>
                                                <td colspan="9" class="text-center text-muted py-3">Nenhum registro cadastral importado.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Aba Eventos -->
                    <div class="card tab-content" id="tab-eventos">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-calendar-alt me-2"></i>Eventos Cobrança
                            </h3>
                        </div>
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

                    <!-- Aba Cadastro -->
                    <div class="card tab-content" id="tab-cadastro">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-user-plus me-2"></i>Cadastro de Telefones
                            </h3>
                        </div>
                        <div class="card-body">
                            @include('tratar-telecom.partials.cadastro-telefones-form', ['incluirBotoesCadastroRapido' => true])
                        </div>
                    </div>

                    <!-- Modal de Importação de Vínculos -->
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

                        <!-- Aba Histórico -->
                        <div class="card tab-content" id="tab-historico">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-archive me-2"></i>Histórico de Importações
                                </h3>
                            </div>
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
                                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                            <tr>
                                                <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                                <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                                <th style="font-size: 10px; padding: 4px;">Conta</th>
                                                <th style="font-size: 10px; padding: 4px;">Vencimento</th>
                                                <th style="font-size: 10px; padding: 4px;">Qtd Tel</th>
                                                <th style="font-size: 10px; padding: 4px;">Valor Total</th>
                                                <th style="font-size: 10px; padding: 4px; text-align: center; min-width: 230px;">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-historico-importacao">
                                            <tr>
                                                <td colspan="7" class="text-center py-3 text-muted">
                                                    <i class="fas fa-info-circle me-1"></i>
                                                    Use os filtros acima para buscar registros.
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Aba Processar -->
                        <div class="card tab-content" id="tab-processar">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-cogs me-2"></i>Processar Dados
                            </h3>
                        </div>
                        <div class="card-body">
                            <!-- Filtros -->
                            <div class="row mb-3" style="font-size: 11px;">
                                <div class="col-md-3">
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
                                <div class="col-md-3">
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
                                <div class="col-md-1">
                                    <div class="form-group mb-1">
                                        <label class="form-label" style="font-size: 10px;">&nbsp;</label>
                                        <button type="button" class="btn btn-secondary btn-sm btn-block" id="btn-limpar-filtros-processar" style="font-size: 9px;">
                                            <i class="fas fa-eraser"></i> Limpar
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <div class="form-group mb-1">
                                        <label class="form-label" style="font-size: 10px;">&nbsp;</label>
                                        <button type="button" class="btn btn-success btn-sm btn-block" id="btn-processar" style="font-size: 8px;">
                                            <i class="fas fa-play"></i> Processar
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <div class="form-group mb-1">
                                        <label class="form-label" style="font-size: 10px;">&nbsp;</label>
                                        <button type="button" class="btn btn-danger btn-sm btn-block" id="btn-remover-processamento" style="font-size: 8px;">
                                            <i class="fas fa-trash"></i> Remover
                                        </button>
                                    </div>
                                </div>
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
                        
                        <!-- Botões Resumo / Detalhamento -->
                        <div class="row mb-2" style="font-size: 11px;">
                            <div class="col-md-12 text-center">
                                <button type="button" class="btn btn-outline-primary btn-sm active" id="btn-modo-resumo" style="font-size: 10px;">
                                    <i class="fas fa-list"></i> Resumo
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btn-modo-detalhamento" style="font-size: 10px;">
                                    <i class="fas fa-th-list"></i> Detalhamento
                                </button>
                            </div>
                        </div>
                        
                        <!-- Lista de Dados Processados -->
                            <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                                <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;" id="thead-processar">
                                        <tr>
                                            <th style="font-size: 10px; padding: 4px;">Conta</th>
                                            <th style="font-size: 10px; padding: 4px; width: 80px;">Qtd Tel</th>
                                            <th style="font-size: 10px; padding: 4px; width: 100px;">Valor Oper</th>
                                            <th style="font-size: 10px; padding: 4px; width: 100px;">Valor Empr</th>
                                            <th style="font-size: 10px; padding: 4px; width: 100px;">Receita</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-processar">
                                        <!-- Lista será carregada após filtrar -->
                                        <tr>
                                            <td colspan="5" class="text-center text-muted" style="padding: 20px;">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Use os filtros acima para buscar dados.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div id="mensagem-sem-dados-processar" class="text-center py-3" style="display: none;">
                                <small class="text-muted" style="font-size: 11px;">
                                    <i class="fas fa-info-circle me-1"></i>Nenhum dado encontrado com os filtros aplicados.
                                </small>
                            </div>
                            
                            <div id="mensagem-inicial-processar" class="text-center py-4">
                                <i class="fas fa-search fa-2x text-muted mb-3"></i>
                                <h5 class="text-muted">Buscar Dados para Processamento</h5>
                                <p class="text-muted">Use os filtros acima para buscar dados da tabela telecom_tratar_importacao.</p>
                            </div>
                        </div>
                    </div>

                        <!-- Aba Acessos -->
                        <div class="card tab-content" id="tab-acessos">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-key me-2"></i>Gerenciar Acessos de Colaboradores
                                </h3>
                            </div>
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

                        <!-- Aba Analisar -->
                        <div class="card tab-content" id="tab-analisar">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-chart-line me-2"></i>Analisar Dados
                            </h3>
                        </div>
                        <div class="card-body">
                            <!-- Filtros -->
                            <div class="row mb-3" style="font-size: 11px;">
                                <div class="col-md-3">
                                    <div class="form-group mb-1">
                                        <label for="filtro-telefone-analisar" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-phone me-1"></i>Telefone
                                        </label>
                                        <input type="text" 
                                               class="form-control form-control-sm" 
                                               id="filtro-telefone-analisar" 
                                               placeholder="Digite o número..."
                                               style="font-size: 10px;">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-pre-analisar" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-filter me-1"></i>Pré-Filtro
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-pre-analisar" style="font-size: 10px;">
                                            <option value="">Todos</option>
                                            <option value="contratado">Contratado R$</option>
                                            <option value="excedente">Excedente R$</option>
                                            <option value="contratado-gb">Contratado GB</option>
                                            <option value="bonus-gb">Bônus GB</option>
                                            <option value="pctint-gb">PCT INT GB</option>
                                            <option value="consumo-gb">Consumo GB</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-1">
                                        <label for="filtro-colaborador-analisar" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-user me-1"></i>Colaborador
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-colaborador-analisar" style="font-size: 10px;">
                                            <option value="">Todos</option>
                                            @foreach($colaboradoresAnalisar ?? [] as $colaborador)
                                            <option value="{{ $colaborador->id }}">{{ $colaborador->nome_colaborador }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-conta-analisar" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-file-invoice me-1"></i>Conta
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-conta-analisar" style="font-size: 10px;">
                                            <option value="">Todas</option>
                                            @foreach($contasAnalisar ?? [] as $conta)
                                            <option value="{{ $conta->id }}">{{ $conta->nome_conta }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <div class="form-group mb-1">
                                        <label class="form-label" style="font-size: 10px;">&nbsp;</label>
                                        <button type="button" class="btn btn-secondary btn-sm btn-block" id="btn-limpar-filtros-analisar" style="font-size: 9px;">
                                            <i class="fas fa-eraser"></i> Limpar
                                        </button>
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <div class="form-group mb-1">
                                        <label class="form-label" style="font-size: 10px;">&nbsp;</label>
                                        <button type="button" class="btn btn-success btn-sm btn-block" id="btn-exportar-excel-analisar" style="font-size: 10px;">
                                            <i class="fas fa-file-excel"></i> Excel
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            
                            
                            <!-- Totalizadores -->
                            <div class="row mb-2">
                                <div class="col-md-12">
                                    <table class="table table-bordered" style="background-color: #f8f9fa; margin-bottom: 0;">
                                        <thead style="background-color: #6c757d; color: white;">
                                            <tr>
                                                <th class="text-center" colspan="2" style="font-weight: bold; padding: 8px;">Valores em R$</th>
                                                <th class="text-center" style="font-weight: bold; padding: 8px;">Valores Min</th>
                                                <th class="text-center" colspan="4" style="font-weight: bold; padding: 8px;">Valores em GB</th>
                                            </tr>
                                            <tr>
                                                <th class="text-center" style="font-weight: bold; padding: 8px;">Contratado R$</th>
                                                <th class="text-center" style="font-weight: bold; padding: 8px;">Excedente R$</th>
                                                <th class="text-center" style="font-weight: bold; padding: 8px;">Duração</th>
                                                <th class="text-center" style="font-weight: bold; padding: 8px;">Contratado GB</th>
                                                <th class="text-center" style="font-weight: bold; padding: 8px;">Bônus GB</th>
                                                <th class="text-center" style="font-weight: bold; padding: 8px;">PCT INT GB</th>
                                                <th class="text-center" style="font-weight: bold; padding: 8px;">Consumo MB</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="text-center" id="total-contratado-reais-analisar" style="font-weight: bold; color: #000; background-color: #fffacd; padding: 8px;">R$ 0,00</td>
                                                <td class="text-center" id="total-excedente-reais-analisar" style="font-weight: bold; color: #000; background-color: #fffacd; padding: 8px;">R$ 0,00</td>
                                                <td class="text-center" id="total-quantidade-analisar" style="font-weight: bold; color: #000; background-color: #fffacd; padding: 8px;">00:00:00</td>
                                                <td class="text-center" id="total-contratado-gb-analisar" style="font-weight: bold; color: #000; background-color: #fffacd; padding: 8px;">0 GB</td>
                                                <td class="text-center" id="total-gb-bonus-analisar" style="font-weight: bold; color: #000; background-color: #fffacd; padding: 8px;">0 GB</td>
                                                <td class="text-center" id="total-gb-pctint-analisar" style="font-weight: bold; color: #000; background-color: #fffacd; padding: 8px;">0 GB</td>
                                                <td class="text-center" id="total-gb-consumo-analisar" style="font-weight: bold; color: #000; background-color: #fffacd; padding: 8px;">0 MB</td>
                                            </tr>
                                            <tr>
                                                <td class="text-center" colspan="2" id="total-soma-reais-analisar" style="font-weight: bold; color: #000; background-color: #e2e3e5; padding: 8px;">R$ 0,00</td>
                                                <td class="text-center" colspan="1" id="total-soma-min-analisar" style="font-weight: bold; color: #000; background-color: #e2e3e5; padding: 8px;">0</td>
                                                <td class="text-center" colspan="4" id="total-soma-gb-analisar" style="font-weight: bold; color: #000; background-color: #e2e3e5; padding: 8px;">0 GB</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>                            
                            <!-- Lista de Dados Detalhados -->
                            <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                                <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;" id="thead-analisar">
                                        <tr>
                                            <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                            <th style="font-size: 10px; padding: 4px;">Colaborador</th>
                                            <th style="font-size: 10px; padding: 4px;">Posição</th>
                                            <th style="font-size: 10px; padding: 4px;">Evento</th>
                                            <th style="font-size: 10px; padding: 4px;">VE</th>
                                            <th style="font-size: 10px; padding: 4px; width: 100px;" id="th-quantidade-duracao">Qtd/Duração</th>
                                            <th style="font-size: 10px; padding: 4px; width: 100px;">Valor</th>
                                            <th style="font-size: 10px; padding: 4px; width: 80px;">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-analisar">
                                        <!-- Lista será carregada após filtrar -->
                                    </tbody>
                                </table>
                            </div>
                            
                            <div id="mensagem-sem-dados-analisar" class="text-center py-3" style="display: none;">
                                <small class="text-muted" style="font-size: 11px;">
                                    <i class="fas fa-info-circle me-1"></i>Nenhum dado encontrado com os filtros aplicados.
                                </small>
                            </div>
                            
                            <div id="mensagem-inicial-analisar" class="text-center py-4">
                                <i class="fas fa-search fa-2x text-muted mb-3"></i>
                                <h5 class="text-muted">Buscar Dados para Análise</h5>
                                <p class="text-muted">Use os filtros acima para buscar dados detalhados da tabela telecom_tratar_importacao.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Lista de Empresas -->
<div class="modal fade modal-cadastro-rapido" id="modalListaEmpresas" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-building me-1"></i>Gerenciar Empresas
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <div class="row mb-2">
                    <div class="col-md-4">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-empresas" placeholder="Nome ou CNPJ..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Status:</label>
                        <select class="form-control form-control-sm" id="filtro-status-empresas" style="font-size: 11px;">
                            <option value="">Todos</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-5 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroEmpresa()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Nova Empresa
                        </button>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px;">Empresa</th>
                                <th style="font-size: 11px;">CNPJ</th>
                                <th style="font-size: 11px; text-align: center; width: 90px;">Vínculos</th>
                                <th style="font-size: 11px;">Status</th>
                                <th style="font-size: 11px; width: 220px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-empresas">
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar empresas.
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

<!-- Modal Cadastro/Edição de Empresa -->
<div class="modal fade modal-cadastro-rapido" id="modalCadastroEmpresa" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-empresa">
                    <i class="fas fa-building me-1"></i>Cadastrar Empresa
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-empresa-popup">
                    <input type="hidden" name="empresa_id" id="empresa_id_popup">
                    <!-- Primeira linha: Nome Fantasia, Razão Social, CNPJ -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Nome Fantasia <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" name="nome_fantasia" required style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Razão Social <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" name="razao_social" required style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">CNPJ <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" name="cnpj" required style="font-size: 11px;">
                            </div>
                        </div>
                    </div>
                    <!-- Segunda linha: Nome Contato, Telefone Contato, Email Contato -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Nome Contato</label>
                                <input type="text" class="form-control form-control-sm" name="nome_contato" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Telefone Contato</label>
                                <input type="text" class="form-control form-control-sm" name="telefone_contato" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Email Contato</label>
                                <input type="email" class="form-control form-control-sm" name="email_contato" style="font-size: 11px;">
                            </div>
                        </div>
                    </div>
                    <!-- Terceira linha: Endereço (ocupando toda a linha) -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Endereço</label>
                                <input type="text" class="form-control form-control-sm" name="endereco" style="font-size: 11px;">
                            </div>
                        </div>
                    </div>
                    <!-- Quarta linha: Bairro, CEP, Cidade -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Bairro</label>
                                <input type="text" class="form-control form-control-sm" name="bairro" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">CEP</label>
                                <input type="text" class="form-control form-control-sm" name="cep" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Cidade</label>
                                <input type="text" class="form-control form-control-sm" name="cidade" style="font-size: 11px;">
                            </div>
                        </div>
                    </div>
                    <!-- Quinta linha: UF, Percentual para Faturamento, Status -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">UF</label>
                                <input type="text" class="form-control form-control-sm" name="uf" maxlength="2" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Percentual para Faturamento</label>
                                <input type="number" step="0.01" class="form-control form-control-sm" name="percentual_faturamento" placeholder="Ex: 1% = 0.01" style="font-size: 11px;">
                                <small class="form-text text-muted" style="font-size: 9px;">
                                    <i class="fas fa-info-circle"></i> Exemplo: 1% = 0.01
                                </small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">&nbsp;</label>
                                <div class="form-check mt-2">
                                    <input type="checkbox" class="form-check-input" name="status" value="1" checked id="status_empresa">
                                    <label class="form-check-label" for="status_empresa" style="font-size: 11px;">Empresa Ativa</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarEmpresaPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cadastro de Operadora -->
<div class="modal fade modal-cadastro-rapido" id="modalCadastroOperadora" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-operadora">
                    <i class="fas fa-broadcast-tower me-1"></i>Cadastrar Operadora
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-operadora-popup">
                    <input type="hidden" name="operadora_id" id="operadora_id_popup">
                    <div class="form-group mb-2">
                        <label style="font-size: 11px;">Nome da Operadora <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" name="nome_operadora" required style="font-size: 11px;">
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" class="form-check-input" name="status" value="1" checked id="status_operadora_popup">
                        <label class="form-check-label" for="status_operadora_popup" style="font-size: 11px;">Operadora Ativa</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarOperadoraPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lista de Operadoras -->
<div class="modal fade modal-cadastro-rapido" id="modalListaOperadoras" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-broadcast-tower me-1"></i>Gerenciar Operadoras
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <div class="row mb-2">
                    <div class="col-md-4">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Operadora:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-operadoras" placeholder="Nome da operadora..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Status:</label>
                        <select class="form-control form-control-sm" id="filtro-status-operadoras" style="font-size: 11px;">
                            <option value="">Todos</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-5 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroOperadora()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Nova Operadora
                        </button>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px;">Operadora</th>
                                <th style="font-size: 11px; text-align: center; width: 90px;">Contas</th>
                                <th style="font-size: 11px;">Status</th>
                                <th style="font-size: 11px; width: 220px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-operadoras">
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar operadoras.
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

<!-- Modal Lista de Contas -->
<div class="modal fade modal-cadastro-rapido" id="modalListaContas" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-credit-card me-1"></i>Gerenciar Contas
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <div class="row mb-2">
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-contas" style="font-size: 11px;">
                            <option value="">Todas as Empresas</option>
                            @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Conta:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-contas" placeholder="Nome da conta..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Status:</label>
                        <select class="form-control form-control-sm" id="filtro-status-contas" style="font-size: 11px;">
                            <option value="">Todos</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-3 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroConta()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Nova Conta
                        </button>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px;">Empresa</th>
                                <th style="font-size: 11px;">Operadora</th>
                                <th style="font-size: 11px;">Conta</th>
                                <th style="font-size: 11px; text-align: center; width: 90px;">Telefones</th>
                                <th style="font-size: 11px;">Status</th>
                                <th style="font-size: 11px; width: 220px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-contas">
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar contas.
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

<!-- Modal Cadastro/Edição de Conta -->
<div class="modal fade modal-cadastro-rapido" id="modalCadastroConta" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-conta">
                    <i class="fas fa-credit-card me-1"></i>Cadastrar Conta
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-conta-popup">
                    <input type="hidden" name="conta_id" id="conta_id_popup">
                    <div class="form-group mb-2">
                        <label style="font-size: 11px;">Empresa <span class="text-danger">*</span></label>
                        <select class="form-control form-control-sm" name="id_empresa" id="id_empresa_popup" required style="font-size: 11px;">
                            <option value="">Selecione</option>
                            @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-2">
                        <label style="font-size: 11px;">Operadora <span class="text-danger">*</span></label>
                        <select class="form-control form-control-sm" name="id_operadora" id="id_operadora_popup" required style="font-size: 11px;">
                            <option value="">Selecione</option>
                            @foreach($operadoras as $operadora)
                                <option value="{{ $operadora->id }}">{{ $operadora->nome_operadora }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-2">
                        <label style="font-size: 11px;">Nome da Conta <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" name="nome_conta" id="nome_conta_popup" required style="font-size: 11px;">
                    </div>
                    <div class="form-group mb-2">
                        <label style="font-size: 11px;">Agrupador de Conta</label>
                        <input type="text" class="form-control form-control-sm" name="agrupador_conta" id="agrupador_conta_popup" style="font-size: 11px;">
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" class="form-check-input" name="status" value="1" id="status_conta_popup" checked>
                        <label class="form-check-label" for="status_conta_popup" style="font-size: 11px;">Conta Ativa</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarContaPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lista de Colaboradores -->
<div class="modal fade" id="modalListaColaboradores" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-users me-1"></i>Gerenciar Colaboradores
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <!-- Filtros -->
                <div class="row mb-2">
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-colaboradores" style="font-size: 11px;">
                            <option value="">Todas as Empresas</option>
                            @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Colaborador:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-colaboradores" placeholder="Nome do colaborador..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Status:</label>
                        <select class="form-control form-control-sm" id="filtro-status-colaboradores" style="font-size: 11px;">
                            <option value="">Todos</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-3 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroColaborador()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Novo Colaborador
                        </button>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px;">Empresa</th>
                                <th style="font-size: 11px;">Colaborador</th>
                                <th style="font-size: 11px;">CPF</th>
                                <th style="font-size: 11px; text-align: center; width: 90px;">Telefones</th>
                                <th style="font-size: 11px;">Status</th>
                                <th style="font-size: 11px; width: 220px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-colaboradores">
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar colaboradores.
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

<!-- Modal Lista de Planos -->
<div class="modal fade" id="modalListaPlanos" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-mobile-alt me-1"></i>Gerenciar Planos
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <!-- Filtros -->
                <div class="row mb-2">
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-planos" style="font-size: 11px;">
                            <option value="">Todas as Empresas</option>
                            @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Plano:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-planos" placeholder="Nome do plano..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Status:</label>
                        <select class="form-control form-control-sm" id="filtro-status-planos" style="font-size: 11px;">
                            <option value="">Todos</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-3 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroPlano()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Novo Plano
                        </button>
                    </div>
                </div>
                <!-- Lista de Planos -->
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px; padding: 6px;">Empresa</th>
                                <th style="font-size: 11px; padding: 6px;">Plano</th>
                                <th style="font-size: 11px; padding: 6px;">Valor</th>
                                <th style="font-size: 11px; padding: 6px; text-align: center; width: 90px;">Telefones</th>
                                <th style="font-size: 11px; padding: 6px; width: 150px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-planos">
                            <tr>
                                <td colspan="5" class="text-center text-muted" style="font-size: 11px;">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar planos.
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

<!-- Modal Cadastro/Edição de Plano -->
<div class="modal fade" id="modalCadastroPlano" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-plano">
                    <i class="fas fa-mobile-alt me-1"></i>Cadastrar Plano
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-plano-popup">
                    <input type="hidden" name="plano_id" id="plano_id_popup">
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Empresa <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="id_empresa" id="id_empresa_plano_popup" required style="font-size: 11px;">
                                <option value="">Selecione</option>
                                @foreach($empresas as $empresa)
                                    <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Nome do Plano <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="nome_plano" id="nome_plano_popup" required style="font-size: 11px;">
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Valor</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" name="valor" id="valor_plano_popup" style="font-size: 11px;" placeholder="0.00">
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Status</label>
                            <select class="form-control form-control-sm" name="status" id="status_plano_popup" style="font-size: 11px;">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>
                    <!-- Campo de Telefones para Vinculação (na edição) -->
                    <div class="form-group mb-2" id="div-telefones-vinculacao-edicao-plano" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones para Vincular ao Plano:</label>
                        <textarea class="form-control form-control-sm" name="telefones_vinculacao_edicao" id="telefones_vinculacao_edicao_plano_popup" rows="4" style="font-size: 11px;" placeholder="Digite ou cole os números de telefone (um por linha)"></textarea>
                        <small class="form-text text-muted" style="font-size: 10px;">
                            <i class="fas fa-info-circle"></i> Digite um telefone por linha. Apenas telefones existentes na tabela telecom_telefones serão vinculados.
                        </small>
                    </div>
                    <!-- Lista de Telefones Vinculados (apenas na edição) -->
                    <div id="div-telefones-vinculados-plano" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones Vinculados ao Plano:</label>
                        <div class="table-responsive" style="max-height: 250px; overflow-y: auto; margin-top: 5px;">
                            <table class="table table-sm table-striped table-hover" style="font-size: 10px; margin-bottom: 0;">
                                <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                    <tr>
                                        <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                        <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                        <th style="font-size: 10px; padding: 4px;">Conta</th>
                                        <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                        <th style="font-size: 10px; padding: 4px;">Colaborador</th>
                                        <th style="font-size: 10px; padding: 4px; width: 80px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-telefones-vinculados-plano">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted" style="font-size: 10px;">
                                            <i class="fas fa-spinner fa-spin"></i> Carregando telefones...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- Campo de Telefones para Vinculação (apenas no cadastro) -->
                    <div class="form-group mb-2" id="div-telefones-vinculacao-cadastro-plano" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones para Vincular:</label>
                        <textarea class="form-control form-control-sm" name="telefones_vinculacao" id="telefones_vinculacao_plano_popup" rows="4" style="font-size: 11px;" placeholder="Digite ou cole os números de telefone (um por linha)"></textarea>
                        <small class="form-text text-muted" style="font-size: 10px;">
                            <i class="fas fa-info-circle"></i> Digite um telefone por linha. Apenas telefones existentes na tabela telecom_telefones serão vinculados.
                        </small>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarPlanoPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cadastro/Edição de Colaborador -->
<div class="modal fade" id="modalCadastroColaborador" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-colaborador">
                    <i class="fas fa-users me-1"></i>Cadastrar Colaborador(es)
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-colaborador-popup">
                    <input type="hidden" name="colaborador_id" id="colaborador_id_popup">
                    <!-- Primeira linha: Empresa, Nome, CPF -->
                    <div class="row mb-2">
                        <div class="col-md-4">
                            <label style="font-size: 11px;">Empresa <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="id_empresa" id="id_empresa_colaborador_popup" required style="font-size: 11px;">
                                <option value="">Selecione</option>
                                @foreach($empresas as $empresa)
                                    <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4" id="div-nome-simples-colaborador" style="display: none;">
                            <label style="font-size: 11px;">Nome do Colaborador <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="nome_colaborador" id="nome_colaborador_popup" required style="font-size: 11px;">
                        </div>
                        <div class="col-md-4" id="div-nome-simples-colaborador-cpf" style="display: none;">
                            <label for="cpf_colaborador_popup" style="font-size: 11px; display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                <span>Documento <small class="text-muted">(Opcional)</small></span>
                                <select id="tipo_documento_colaborador_popup" aria-label="Tipo de documento" style="font-size: 11px; width: auto; height: 22px; padding: 0 4px;">
                                    <option value="cpf">CPF</option>
                                    <option value="cnpj">CNPJ</option>
                                </select>
                            </label>
                            <input type="text" class="form-control form-control-sm" name="cpf" id="cpf_colaborador_popup" style="font-size: 11px;" inputmode="numeric" maxlength="14" placeholder="000.000.000-00">
                        </div>
                    </div>
                    <!-- Segunda linha: Ativar Login (Checkbox), Senha, Perfil -->
                    <div class="row mb-2" id="div-campos-login-perfil" style="display: none;">
                        <div class="col-md-4">
                            <div class="form-check mt-3">
                                <input type="checkbox" class="form-check-input" name="ativar_login" id="ativar_login_colaborador_popup" style="font-size: 11px;">
                                <label class="form-check-label" for="ativar_login_colaborador_popup" style="font-size: 11px;">
                                    Ativar Login
                                </label>
                            </div>
                            <input type="hidden" name="login" id="login_colaborador_popup" value="">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;" for="senha_colaborador_popup">Senha</label>
                            <input type="password" class="form-control form-control-sm" name="senha" id="senha_colaborador_popup" style="font-size: 11px;" placeholder="Informe a senha" autocomplete="new-password">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;" for="perfil_colaborador_popup">Perfil</label>
                            <select class="form-control form-control-sm" name="perfil" id="perfil_colaborador_popup" style="font-size: 11px;">
                                <option value="">Selecione</option>
                                <option value="master">Master</option>
                                <option value="parceiro">Parceiro</option>
                                <option value="empresa">Empresa</option>
                                <option value="admin">Admin</option>
                                <option value="user">User</option>
                            </select>
                        </div>
                    </div>
                    <!-- Terceira linha: Cidade, UF, CEP -->
                    <div class="row mb-2" id="div-campos-endereco-1" style="display: none;">
                        <div class="col-md-4">
                            <label style="font-size: 11px;">Cidade</label>
                            <input type="text" class="form-control form-control-sm" name="cidade" id="cidade_colaborador_popup" style="font-size: 11px;">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;">UF</label>
                            <input type="text" class="form-control form-control-sm" name="uf" id="uf_colaborador_popup" maxlength="2" style="font-size: 11px;">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;">CEP</label>
                            <input type="text" class="form-control form-control-sm" name="cep" id="cep_colaborador_popup" style="font-size: 11px;">
                        </div>
                    </div>
                    <!-- Quarta linha: Endereço, Bairro, Cargo -->
                    <div class="row mb-2" id="div-campos-endereco-2" style="display: none;">
                        <div class="col-md-4">
                            <label style="font-size: 11px;">Endereço</label>
                            <input type="text" class="form-control form-control-sm" name="endereco" id="endereco_colaborador_popup" style="font-size: 11px;">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;">Bairro</label>
                            <input type="text" class="form-control form-control-sm" name="bairro" id="bairro_colaborador_popup" style="font-size: 11px;">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;">Cargo</label>
                            <select class="form-control form-control-sm" name="cargo" id="cargo_colaborador_popup" style="font-size: 11px;">
                                <option value="">Selecione</option>
                                <option value="Proprietario">Proprietário</option>
                                <option value="Gerente">Gerente</option>
                                <option value="Supervisor">Supervisor</option>
                                <option value="Analista">Analista</option>
                                <option value="Funcionario">Funcionário</option>
                                <option value="Associado">Associado</option>
                                <option value="Gestor Unidade">Gestor Unidade</option>
                                <option value="Administrativo">Administrativo</option>
                            </select>
                        </div>
                    </div>
                    <!-- Quinta linha: Email de Contato -->
                    <div class="row mb-2" id="div-campos-email" style="display: none;">
                        <div class="col-md-12">
                            <label style="font-size: 11px;">Email de Contato</label>
                            <input type="email" class="form-control form-control-sm" name="email_contato" id="email_contato_colaborador_popup" style="font-size: 11px;">
                        </div>
                    </div>
                    <!-- Lista de Telefones Vinculados (apenas na edição) -->
                    <div id="div-telefones-vinculados-colaborador" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones Vinculados ao Colaborador:</label>
                        <div class="table-responsive" style="max-height: 250px; overflow-y: auto; margin-top: 5px;">
                            <table class="table table-sm table-striped table-hover" style="font-size: 10px; margin-bottom: 0;">
                                <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                    <tr>
                                        <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                        <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                        <th style="font-size: 10px; padding: 4px;">Conta</th>
                                        <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                        <th style="font-size: 10px; padding: 4px;">Plano</th>
                                        <th style="font-size: 10px; padding: 4px; width: 80px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-telefones-vinculados-colaborador">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted" style="font-size: 10px;">
                                            <i class="fas fa-spinner fa-spin"></i> Carregando telefones...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- Campo de Telefones para Vinculação (apenas no cadastro) -->
                    <div class="form-group mb-2" id="div-telefones-vinculacao-cadastro" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones para Vincular:</label>
                        <textarea class="form-control form-control-sm" name="telefones_vinculacao" id="telefones_vinculacao_popup" rows="4" style="font-size: 11px;" placeholder="Digite ou cole os números de telefone (um por linha)"></textarea>
                        <small class="form-text text-muted" style="font-size: 10px;">
                            <i class="fas fa-info-circle"></i> Digite um telefone por linha. Apenas telefones existentes na tabela telecom_telefones serão vinculados.
                        </small>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarColaboradorPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cadastro/Edição de Categoria CC -->
<div class="modal fade" id="modalCadastroCategoriaCC" tabindex="-1" style="z-index: 1060 !important;">
    <div class="modal-dialog modal-md" style="z-index: 1061 !important; position: relative;">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-categoria-cc">
                    <i class="fas fa-tags me-1"></i>Cadastrar Categoria
                </h5>
                <button type="button" class="close" onclick="fecharModalCategoriaCC()">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-categoria-cc-popup">
                    <input type="hidden" name="categoria_id" id="categoria_id_popup">
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Empresa <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="id_empresa" id="id_empresa_categoria_popup" required style="font-size: 11px;">
                                <option value="">Selecione</option>
                                @foreach($empresas as $empresa)
                                    <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Nível CC <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="nivel_cc" id="nivel_cc_popup" required style="font-size: 11px;">
                                <option value="">Selecione</option>
                                <option value="1">C1</option>
                                <option value="2">C2</option>
                                <option value="3">C3</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <label style="font-size: 11px;">Nome da Categoria <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="nome_categoria" id="nome_categoria_popup" required style="font-size: 11px;">
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <label style="font-size: 11px;">Status</label>
                            <select class="form-control form-control-sm" name="status" id="status_categoria_popup" style="font-size: 11px;">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" onclick="fecharModalCategoriaCC()" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarCategoriaCCPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lista de Centros de Custo -->
<div class="modal fade" id="modalListaCentrosCusto" tabindex="-1" style="z-index: 1050;">
    <div class="modal-dialog modal-lg" style="z-index: 1051;">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-sitemap me-1"></i>Gerenciar Centros de Custo
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <!-- Botões para alternar entre Categoria e Centro de Custo -->
                <div class="row mb-2" style="justify-content: center;">
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btn-mostrar-categorias-cc" style="font-size: 11px;">
                            <i class="fas fa-tags me-1"></i>Categoria
                        </button>
                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-primary btn-sm" id="btn-mostrar-centros-custo" style="font-size: 11px;">
                            <i class="fas fa-sitemap me-1"></i>Centro de Custo
                        </button>
                    </div>
                </div>
                
                <hr style="margin: 10px 0; border-color: #ddd;">
                
                <!-- Filtros - Categorias (mostrar quando botão Categoria estiver ativo) -->
                <div class="row mb-2" id="filtros-categorias-cc" style="display: none;">
                    <div class="col-md-4">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-categorias-cc" style="font-size: 11px;">
                            <option value="">Todas as Empresas</option>
                            @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Categoria:</label>
                        <select class="form-control form-control-sm" id="filtro-categoria-categorias-cc" style="font-size: 11px;">
                            <option value="">Todas as Categorias</option>
                        </select>
                    </div>
                    <div class="col-md-4 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroCategoriaCC()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Nova Categoria
                        </button>
                    </div>
                </div>
                
                <!-- Filtros - Centros de Custo (mostrar quando botão Centro de Custo estiver ativo) -->
                <div class="row mb-2" id="filtros-centros-custo">
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-cc" style="font-size: 11px;">
                            <option value="">Todas as Empresas</option>
                            @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Categoria:</label>
                        <select class="form-control form-control-sm" id="filtro-categoria-cc" style="font-size: 11px;">
                            <option value="">Todas as Categorias</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Centro de Custo:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-cc" placeholder="Nome do centro de custo..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroCentroCusto()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Novo Centro de Custo
                        </button>
                    </div>
                </div>
                
                <hr style="margin: 10px 0; border-color: #ddd;">
                
                <!-- Lista de Categorias (oculta inicialmente) -->
                <div class="table-responsive" id="div-lista-categorias-cc" style="max-height: 400px; overflow-y: auto; display: none;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px; padding: 6px;">Empresa</th>
                                <th style="font-size: 11px; padding: 6px;">Nome Categoria</th>
                                <th style="font-size: 11px; padding: 6px;">Nível CC</th>
                                <th style="font-size: 11px; padding: 6px; width: 150px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-categorias-cc-modal">
                            <tr>
                                <td colspan="4" class="text-center text-muted" style="font-size: 11px;">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar categorias.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Lista de Centros de Custo -->
                <div class="table-responsive" id="div-lista-centros-custo" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px; padding: 6px;">Empresa</th>
                                <th style="font-size: 11px; padding: 6px;">Categoria (Nível)</th>
                                <th style="font-size: 11px; padding: 6px;">Centro de Custo</th>
                                <th style="font-size: 11px; padding: 6px; text-align: center; width: 90px;">Telefones</th>
                                <th style="font-size: 11px; padding: 6px; width: 230px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-cc">
                            <tr>
                                <td colspan="5" class="text-center text-muted" style="font-size: 11px;">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar centros de custo.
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

<!-- Modal Cadastro/Edição de Centro de Custo -->
<div class="modal fade" id="modalCadastroCentroCusto" tabindex="-1" style="z-index: 1060 !important;">
    <div class="modal-dialog modal-md" style="z-index: 1061 !important; position: relative;">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-cc">
                    <i class="fas fa-sitemap me-1"></i>Cadastrar Centro de Custo
                </h5>
                <button type="button" class="close" onclick="fecharModalCentroCusto()">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-cc-popup">
                    <input type="hidden" name="cc_id" id="cc_id_popup">
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Empresa <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="id_empresa" id="id_empresa_cc_popup" required style="font-size: 11px;">
                                <option value="">Selecione</option>
                                @foreach($empresas as $empresa)
                                    <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Categoria <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="id_categoria" id="id_categoria_cc_popup" required style="font-size: 11px;">
                                <option value="">Selecione primeiro a Empresa</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Nome do Centro de Custo <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="nome_cc" id="nome_cc_popup" required style="font-size: 11px;">
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Status</label>
                            <select class="form-control form-control-sm" name="status" id="status_cc_popup" style="font-size: 11px;">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>
                    <!-- Campo de Telefones para Vinculação (na edição) -->
                    <div class="form-group mb-2" id="div-telefones-vinculacao-edicao-cc" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones para Vincular ao Centro de Custo:</label>
                        <textarea class="form-control form-control-sm" name="telefones_vinculacao_edicao" id="telefones_vinculacao_edicao_cc_popup" rows="4" style="font-size: 11px;" placeholder="Digite ou cole os números de telefone (um por linha)"></textarea>
                        <small class="form-text text-muted" style="font-size: 10px;">
                            <i class="fas fa-info-circle"></i> Digite um telefone por linha. Apenas telefones existentes na tabela telecom_telefones serão vinculados.
                            <br><span id="info-nivel-cc" style="font-weight: bold; color: #007bff;"></span>
                        </small>
                    </div>
                    <!-- Lista de Telefones Vinculados (apenas na edição) -->
                    <div id="div-telefones-vinculados-cc" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones Vinculados ao Centro de Custo:</label>
                        <div class="table-responsive" style="max-height: 250px; overflow-y: auto; margin-top: 5px;">
                            <table class="table table-sm table-striped table-hover" style="font-size: 10px; margin-bottom: 0;">
                                <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                    <tr>
                                        <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                        <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                        <th style="font-size: 10px; padding: 4px;">Conta</th>
                                        <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                        <th style="font-size: 10px; padding: 4px;">Colaborador</th>
                                        <th style="font-size: 10px; padding: 4px; width: 80px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-telefones-vinculados-cc">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted" style="font-size: 10px;">
                                            <i class="fas fa-spinner fa-spin"></i> Carregando telefones...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- Campo de Telefones para Vinculação (apenas no cadastro) -->
                    <div class="form-group mb-2" id="div-telefones-vinculacao-cadastro-cc" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones para Vincular:</label>
                        <textarea class="form-control form-control-sm" name="telefones_vinculacao" id="telefones_vinculacao_cc_popup" rows="4" style="font-size: 11px;" placeholder="Digite ou cole os números de telefone (um por linha)"></textarea>
                        <small class="form-text text-muted" style="font-size: 10px;">
                            <i class="fas fa-info-circle"></i> Digite um telefone por linha. Apenas telefones existentes na tabela telecom_telefones serão vinculados.
                            <br><span id="info-nivel-cc-cadastro" style="font-weight: bold; color: #007bff;"></span>
                        </small>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" onclick="fecharModalCentroCusto()" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarCentroCustoPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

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
<script>
    // Definir rotas baseadas no tipo de formulário (Gestão de Contas ou Gestão ADM)
    var isGestaoADM = @json(isset($isGestaoADM) && $isGestaoADM ? true : false);
    
    // Rotas dinâmicas baseadas no tipo de formulário
    var routeListarTratamento = isGestaoADM 
        ? '{{ route("gestao-adm.listar-tratamento") }}' 
        : '{{ route("telecom.gestao-registros.listar-tratamento") }}';
    
    var routeFiltrarEventos = isGestaoADM 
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
        : '{{ route("tratar-telecom.filtrar-dados-processar-detalhado") }}';
    
    var routeExportarExcelAnalisar = isGestaoADM 
        ? '{{ route("gestao-adm.exportar-excel-analisar") }}' 
        : '{{ route("tratar-telecom.exportar-excel-analisar") }}';
    
    console.log('Modo Gestão ADM:', isGestaoADM);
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
    // Controle das abas
    $('.tab-button').click(function(e) {
        e.preventDefault(); // Previne qualquer comportamento padrão
        e.stopPropagation(); // Evita propagação do evento
        
        var tabId = $(this).data('tab');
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
        }
        
        // Feedback visual
        $(this).addClass('btn-pulse');
        setTimeout(() => {
            $(this).removeClass('btn-pulse');
        }, 200);
    });
    
    // Define a aba "Importar" como ativa por padrão
    $('.tab-button[data-tab="importar"]').addClass('active');
    
    // Carregar formulário de importar automaticamente
    setTimeout(function() {
        carregarFormularioImportar();
        carregarListaImportacoesRealizadas(); // Carregar lista na carga inicial
        // Inicializar eventos de exclusão na carga inicial
        inicializarEventosExclusaoImportacao();
        inicializarConsultaImportacaoCadastro();
    }, 500);
    
        // Função para carregar formulário de importar
        function carregarFormularioImportar() {
            console.log('Formulário de importação já carregado');
            // O formulário já está presente no HTML, não precisa carregar dinamicamente
            
            // Inicializar eventos do formulário de importação
            inicializarEventosFormularioImportar();
        }
        
        // Função para inicializar eventos do formulário de importação
        function inicializarEventosFormularioImportar() {
            var contasImportacaoOpcoes = window.contasImportacaoTodas || [];
            if (!contasImportacaoOpcoes.length) {
                $('#id_conta option').each(function() {
                    var valor = $(this).attr('value');
                    if (!valor) {
                        return;
                    }
                    contasImportacaoOpcoes.push({
                        id: String(valor),
                        texto: $.trim($(this).text()),
                        idEmpresa: String($(this).attr('data-id-empresa') || ''),
                        idOperadora: String($(this).attr('data-id-operadora') || '')
                    });
                });
                window.contasImportacaoTodas = contasImportacaoOpcoes;
            }

            function filtrarContasImportacao() {
                if (typeof window.filtrarContasImportacaoTelecom === 'function') {
                    window.filtrarContasImportacaoTelecom();
                    return;
                }
                var idEmpresa = String($('#id_empresa').val() || '');
                var idOperadora = String($('#id_operadora').val() || '');
                var selecionada = String($('#id_conta').val() || '');
                var $conta = $('#id_conta');
                var lista = (window.contasImportacaoTodas || []).filter(function(conta) {
                    return String(conta.idEmpresa) === idEmpresa && String(conta.idOperadora) === idOperadora;
                });
                $conta.empty();
                if (!idEmpresa || !idOperadora) {
                    $conta.append($('<option>', { value: '', text: 'Selecione empresa e operadora' }));
                    return;
                }
                if (!lista.length) {
                    $conta.append($('<option>', { value: '', text: 'Nenhuma conta para esta empresa/operadora' }));
                    return;
                }
                $conta.append($('<option>', { value: '', text: 'Selecione' }));
                lista.forEach(function(conta) {
                    $conta.append($('<option>', { value: conta.id, text: conta.texto }));
                });
                if (selecionada && $conta.find('option[value="' + selecionada + '"]').length) {
                    $conta.val(selecionada);
                } else if (lista.length === 1) {
                    $conta.val(lista[0].id);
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
                var camposClaroVivo = (tipo === 'claro_txt' || tipo === 'vivo_tabulador');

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

                if (tipo === 'claro_txt' || tipo === 'vivo_tabulador') {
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
                $(this).next('.custom-file-label').html(fileName || 'Selecione o arquivo...');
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
                if ($(this).attr('id') === 'form-logout' || $(this).attr('action') && $(this).attr('action').indexOf('/logout') !== -1) {
                    return true;
                }
                
                var $btn = $('#btnImportar');
                var $progressContainer = $('#progressContainer');
                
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

                        var mensagem = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro desconhecido';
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
                
                // Confirmar exclusão
                if (confirm(`Tem certeza que deseja excluir a importação?\n\nEmpresa: ${empresaNome}\nOperadora: ${operadoraNome}\nConta: ${contaNome}\nVencimento: ${vencimentoFormatado}\n\nEsta ação não pode ser desfeita!`)) {
                    excluirImportacao(empresa, operadora, conta, vencimento, $btn);
                }
            });
            
            console.log('Eventos de exclusão inicializados. Botões encontrados:', $('.excluir-importacao').length);
        }
        
        // Função para excluir importação via AJAX
        function excluirImportacao(empresa, operadora, conta, vencimento, $btn) {
            console.log('Iniciando exclusão de importação...', {empresa, operadora, conta, vencimento});
            
            // Desabilitar botão e mostrar loading
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            
            $.ajax({
                url: '{{ route("tratar-telecom.excluir-importacao") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    id_empresa: empresa,
                    id_operadora: operadora,
                    id_conta: conta,
                    data_vencimento: vencimento
                },
                beforeSend: function() {
                    console.log('Enviando requisição de exclusão...');
                },
                success: function(response) {
                    console.log('Resposta recebida:', response);
                    
                    if (response.success) {
                        // Mostrar mensagem de sucesso
                        alert(response.message);
                        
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
                    
                    var errorMessage = 'Erro ao excluir importação.';
                    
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
    
        // Função para carregar lista de telefones (substituída pelo partial cadastro-telefones-scripts)
        function carregarListaTelefones() {
            console.log('Subformulário Cadastro - aguardando scripts do cadastro');
        }
        
        // Função para carregar lista de eventos
        function carregarListaEventos() {
            console.log('Carregando lista de eventos...');
            
            // Inicializar eventos de filtros e edição inline
            inicializarEventosFiltros();
            inicializarEventosEdicaoInline();
        }

        function carregarListaTelefones() {
            console.log('Carregando subformulário de telefones...');
            
            // Esconder mensagem inicial e mostrar loading
            $('#mensagem-inicial-cadastro').hide();
            $('#mensagem-sem-telefones').hide();
            $('#tbody-telefones').html('<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-spinner fa-spin me-1"></i>Carregando telefones...</td></tr>');
            
            // Inicializar eventos de filtros e edição inline
            inicializarTelefonesFiltros();
            inicializarTelefonesEdicaoInline();
            
            // Carregar automaticamente todos os telefones ao abrir o sub cadastro
            // (telefones que existem em ambas as tabelas: telecom_telefones E telecom_tratar_importacao)
            filtrarTelefones();
        }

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

        // ========== FUNÇÕES PARA SUBFORMULÁRIO DE TELEFONES ==========
        
        // Função para inicializar eventos de filtros de telefones
        function inicializarTelefonesFiltros() {
            console.log('Inicializando eventos de filtros de telefones...');
            
            $('#btn-limpar-filtros').off('click').on('click', function() {
                limparFiltrosTelefones();
            });
            
            // Filtro de pré-filtro (Sem Campo) - executa automaticamente ao selecionar
            $('#filtro-sem-campo').off('change').on('change', function() {
                var campo = $(this).val();
                if (campo) {
                    var descricao = '';
                    switch(campo) {
                        case 'id_colaborador':
                            descricao = 'Sem Colaborador';
                            break;
                        case 'id_plano':
                            descricao = 'Sem Plano';
                            break;
                        case 'id_cc1':
                            descricao = 'Sem CC1';
                            break;
                        case 'id_cc2':
                            descricao = 'Sem CC2';
                            break;
                        case 'id_cc3':
                            descricao = 'Sem CC3';
                            break;
                    }
                    filtrarTelefonesSemCampo(campo, descricao);
                } else {
                    // Se selecionar "Todos", filtrar normalmente
                    filtrarTelefones();
                }
            });
            
            // Filtro de telefone - executa automaticamente enquanto digita
            var timeoutFiltroTelefone;
            $('#filtro-telefone').off('input').on('input', function() {
                var valor = $(this).val();
                clearTimeout(timeoutFiltroTelefone);
                
                // Executar filtro automaticamente após 800ms sem digitação
                timeoutFiltroTelefone = setTimeout(function() {
                    filtrarTelefones();
                }, 800);
            });
            
            // Evento de Enter no campo de telefone (filtro imediato)
            $('#filtro-telefone').off('keypress').on('keypress', function(e) {
                if (e.which === 13) {
                    clearTimeout(timeoutFiltroTelefone);
                    filtrarTelefones();
                }
            });
            
            // Filtrar ao mudar seleção de colaborador (executa automaticamente)
            $('#filtro-colaborador').off('change').on('change', function() {
                filtrarTelefones();
            });
            
            console.log('Eventos de filtros de telefones inicializados');
        }
        
        // Função para filtrar telefones
        function filtrarTelefones() {
            console.log('Filtrando telefones...');
            
            var telefone = $('#filtro-telefone').val();
            var colaborador = $('#filtro-colaborador').val();
            
            console.log('Parâmetros de filtro:', {telefone, colaborador});
            
            $.ajax({
                url: '{{ route("tratar-telecom.filtrar-telefones") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    telefone: telefone,
                    colaborador: colaborador
                },
                success: function(response) {
                    console.log('Resposta do filtro de telefones:', response);
                    
                    if (response.success) {
                        atualizarTabelaTelefones(response.telefones);
                        atualizarContadorTelefones(response.total || response.telefones.length);
                    } else {
                        alert('Erro ao filtrar telefones: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro na requisição de filtro de telefones:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    alert('Erro ao filtrar telefones. Tente novamente.');
                }
            });
        }
        
        // Função para limpar filtros de telefones
        function limparFiltrosTelefones() {
            console.log('Limpando filtros de telefones...');
            
            // Limpar campos de filtro
            $('#filtro-telefone').val('');
            $('#filtro-colaborador').val('');
            $('#filtro-sem-campo').val('');
            
            // Limpar lista e mostrar mensagem inicial
            $('#tbody-telefones').html('<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-info-circle me-1"></i>Use os filtros acima para buscar telefones.</td></tr>');
            atualizarContadorTelefones(0);
            $('#mensagem-sem-telefones').hide();
            $('#mensagem-inicial-cadastro').show();
            
            console.log('Filtros limpos com sucesso');
        }
        
        // Função genérica para filtrar telefones sem campo específico
        function filtrarTelefonesSemCampo(campo, descricao) {
            console.log('Filtrando telefones sem ' + campo + '...');
            
            // Desabilitar select durante filtro
            $('#filtro-sem-campo').prop('disabled', true);
            
            $.ajax({
                url: '{{ route("tratar-telecom.telefones-sem-campo") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    campo: campo
                },
                success: function(response) {
                    console.log('Resposta de telefones sem ' + campo + ':', response);
                    
                    if (response.success) {
                        atualizarTabelaTelefones(response.telefones);
                        atualizarContadorTelefones(response.telefones.length);
                        
                        // Não mostrar alerta para não interromper o fluxo
                        // A lista será atualizada automaticamente
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao buscar telefones sem ' + campo + ':', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    alert('Erro ao buscar telefones ' + descricao.toLowerCase() + '. Tente novamente.');
                },
                complete: function() {
                    // Reabilitar select
                    $('#filtro-sem-campo').prop('disabled', false);
                }
            });
        }
        
        // Função para atualizar contador de telefones
        function atualizarContadorTelefones(total) {
            $('#contador-telefones').text('Total: ' + total + ' registro' + (total !== 1 ? 's' : ''));
        }
        
        // Função para atualizar tabela de telefones
        function atualizarTabelaTelefones(telefones) {
            console.log('Atualizando tabela de telefones:', telefones);
            
            var $tbody = $('#tbody-telefones');
            var $mensagemSemTelefones = $('#mensagem-sem-telefones');
            var $mensagemInicial = $('#mensagem-inicial-cadastro');
            
            // Limpar tbody
            $tbody.empty();
            
            // Esconder mensagem inicial
            $mensagemInicial.hide();
            
            if (telefones && telefones.length > 0) {
                telefones.forEach(function(telefone) {
                    var linha = construirLinhaTelefone(telefone);
                    $tbody.append(linha);
                });
                
                $mensagemSemTelefones.hide();
                
                // Re-inicializar eventos de edição
                inicializarTelefonesEdicaoInline();
                
                console.log('Tabela atualizada com ' + telefones.length + ' telefones');
            } else {
                // Mostrar mensagem de sem telefones na própria tabela
                $tbody.html('<tr><td colspan="6" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-info-circle me-1"></i>Nenhum telefone encontrado com os filtros aplicados.</td></tr>');
                $mensagemSemTelefones.hide();
                console.log('Nenhum telefone encontrado');
            }
        }
        
        // Função para construir linha de telefone
        function construirLinhaTelefone(telefone) {
            var linha = '<tr>' +
                '<td style="padding: 4px;">' + telefone.numero_telefone + '</td>' +
                '<td style="padding: 4px;">' +
                    '<select class="form-control form-control-sm campo-colaborador" ' +
                            'data-id="' + telefone.id + '" ' +
                            'data-empresa="' + (telefone.id_empresa || '') + '" ' +
                            'style="font-size: 10px; width: 130px;">' +
                        '<option value="">Selecione</option>';
            
            // Adicionar opções de colaboradores APENAS DA MESMA EMPRESA do telefone
            @if(isset($colaboradores))
            @foreach($colaboradores as $colaborador)
            // Só adiciona colaborador se for da mesma empresa que o telefone
            linha += (telefone.id_empresa == {{ $colaborador->id_empresa ?? 0 }}) ?
                     '<option value="{{ $colaborador->id }}" ' + 
                     (telefone.id_colaborador == {{ $colaborador->id }} ? 'selected' : '') + '>' +
                     '{{ $colaborador->nome_colaborador }}' +
                     '</option>' : '';
            @endforeach
            @endif
            
            linha += '</select></td>' +
                '<td style="padding: 4px;">' +
                    '<select class="form-control form-control-sm campo-plano" ' +
                            'data-id="' + telefone.id + '" ' +
                            'style="font-size: 10px; width: 110px;">' +
                        '<option value="">Selecione</option>';
            
            // Adicionar opções de planos
            @if(isset($planos))
            @foreach($planos as $plano)
            @php
                $valorPlanoLabel = $plano->valor ? 'R$ ' . number_format((float) $plano->valor, 2, ',', '.') : 'R$ 0,00';
                $labelPlanoComValor = $plano->nome_plano . '=' . $valorPlanoLabel;
            @endphp
            linha += '<option value="{{ $plano->id }}" ' + 
                     (telefone.id_plano == {{ $plano->id }} ? 'selected' : '') + '>' +
                     {!! json_encode($labelPlanoComValor) !!} +
                     '</option>';
            @endforeach
            @endif
            
            linha += '</select></td>' +
                '<td style="padding: 4px;">' +
                    '<select class="form-control form-control-sm campo-cc1" ' +
                            'data-id="' + telefone.id + '" ' +
                            'style="font-size: 10px; width: 90px;">' +
                        '<option value="">Selecione</option>';
            
            // Adicionar opções de CC1
            @if(isset($centrosCusto))
            @foreach($centrosCusto as $cc)
            linha += '<option value="{{ $cc->id }}" ' + 
                     (telefone.id_cc1 == {{ $cc->id }} ? 'selected' : '') + '>' +
                     '{{ $cc->nome_cc }}' +
                     '</option>';
            @endforeach
            @endif
            
            linha += '</select></td>' +
                '<td style="padding: 4px;">' +
                    '<select class="form-control form-control-sm campo-cc2" ' +
                            'data-id="' + telefone.id + '" ' +
                            'style="font-size: 10px; width: 90px;">' +
                        '<option value="">Selecione</option>';
            
            // Adicionar opções de CC2
            @if(isset($centrosCusto))
            @foreach($centrosCusto as $cc)
            linha += '<option value="{{ $cc->id }}" ' + 
                     (telefone.id_cc2 == {{ $cc->id }} ? 'selected' : '') + '>' +
                     '{{ $cc->nome_cc }}' +
                     '</option>';
            @endforeach
            @endif
            
            linha += '</select></td>' +
                '<td style="padding: 4px;">' +
                    '<select class="form-control form-control-sm campo-cc3" ' +
                            'data-id="' + telefone.id + '" ' +
                            'style="font-size: 10px; width: 90px;">' +
                        '<option value="">Selecione</option>';
            
            // Adicionar opções de CC3
            @if(isset($centrosCusto))
            @foreach($centrosCusto as $cc)
            linha += '<option value="{{ $cc->id }}" ' + 
                     (telefone.id_cc3 == {{ $cc->id }} ? 'selected' : '') + '>' +
                     '{{ $cc->nome_cc }}' +
                     '</option>';
            @endforeach
            @endif
            
            linha += '</select></td></tr>';
            
            return linha;
        }
        
        // Função para inicializar eventos de edição múltipla de telefones
        function inicializarTelefonesEdicaoInline() {
            console.log('Inicializando eventos de edição múltipla de telefones...');
            
            // Remover eventos automáticos de change
            $('.campo-colaborador, .campo-plano, .campo-cc1, .campo-cc2, .campo-cc3').off('change');
            
            // Adicionar classe para indicar campos editados
            $('.campo-colaborador, .campo-plano, .campo-cc1, .campo-cc2, .campo-cc3').on('change', function() {
                $(this).addClass('campo-alterado-telefone');
                $(this).closest('tr').addClass('linha-alterada-telefone');
                console.log('Campo de telefone alterado:', $(this).attr('class'), $(this).data('id'));
            });
            
            // Evento do botão atualizar
            $('#btn-atualizar-telefones').off('click').on('click', function() {
                atualizarMultiplosTelefones();
            });
            
            console.log('Eventos de edição múltipla de telefones inicializados');
        }
        
        // Função para atualizar múltiplos telefones
        function atualizarMultiplosTelefones() {
            console.log('Iniciando atualização múltipla de telefones...');
            
            var telefonesParaAtualizar = [];
            var linhasAlteradas = $('.linha-alterada-telefone');
            
            if (linhasAlteradas.length === 0) {
                alert('Nenhuma alteração foi feita nos telefones.');
                return;
            }
            
            // Coletar dados das linhas alteradas
            linhasAlteradas.each(function() {
                var $linha = $(this);
                var id = $linha.find('.campo-colaborador').data('id') || 
                         $linha.find('.campo-plano').data('id') ||
                         $linha.find('.campo-cc1').data('id');
                var colaborador = $linha.find('.campo-colaborador').val();
                var plano = $linha.find('.campo-plano').val();
                var cc1 = $linha.find('.campo-cc1').val();
                var cc2 = $linha.find('.campo-cc2').val();
                var cc3 = $linha.find('.campo-cc3').val();
                
                console.log('Coletando dados da linha de telefone:', {id, colaborador, plano, cc1, cc2, cc3});
                
                telefonesParaAtualizar.push({
                    id: id,
                    colaborador: colaborador || '',
                    plano: plano || '',
                    cc1: cc1 || '',
                    cc2: cc2 || '',
                    cc3: cc3 || ''
                });
            });
            
            console.log('Telefones para atualizar:', telefonesParaAtualizar);
            
            // Filtrar apenas telefones válidos
            var telefonesValidos = telefonesParaAtualizar.filter(function(telefone) {
                return telefone.id && telefone.id !== '';
            });
            
            if (telefonesValidos.length === 0) {
                alert('Nenhum telefone válido encontrado para atualização.');
                return;
            }
            
            console.log('Telefones válidos para atualização:', telefonesValidos);
            
            // Desabilitar botão durante atualização
            $('#btn-atualizar-telefones').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Salvando...');
            
            $.ajax({
                url: '{{ route("tratar-telecom.atualizar-multiplos-telefones") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    telefones: telefonesValidos
                },
                success: function(response) {
                    console.log('Resposta da atualização múltipla de telefones:', response);
                    
                    if (response.success) {
                        alert(response.message);
                        
                        // Remover classes de alteração
                        $('.campo-alterado-telefone').removeClass('campo-alterado-telefone');
                        $('.linha-alterada-telefone').removeClass('linha-alterada-telefone');
                        
                        // Recarregar lista para mostrar valores atualizados
                        filtrarTelefones();
                        
                        console.log('Atualização múltipla de telefones concluída com sucesso');
                    } else {
                        console.error('Erro na atualização múltipla de telefones:', response);
                        alert('Erro: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro na requisição de atualização múltipla de telefones:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    
                    var errorMessage = 'Erro ao atualizar telefones.';
                    
                    if (xhr.status === 422) {
                        errorMessage = 'Dados inválidos para atualização.';
                    } else if (xhr.status === 500) {
                        errorMessage = 'Erro interno do servidor. Tente novamente.';
                    }
                    
                    alert(errorMessage);
                },
                complete: function() {
                    // Reabilitar botão
                    $('#btn-atualizar-telefones').prop('disabled', false).html('<i class="fas fa-save"></i> Atualizar Telefones');
                }
            });
        }

        @include('tratar-telecom.partials.cadastro-telefones-scripts')
        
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
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    _method: 'DELETE',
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
                    
                    // Recarregar o conteúdo da aba importar
                    carregarFormularioImportar();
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
        // Não carregar lista automaticamente - esperar filtros serem aplicados
    }

    function inicializarProcessarFiltros() {
        console.log('Inicializando eventos de filtros de processar...');
        
        // Filtro de telefone - executa automaticamente enquanto digita
        var timeoutFiltroTelefoneProcessar;
        $('#filtro-telefone-processar').off('input').on('input', function() {
            var valor = $(this).val();
            clearTimeout(timeoutFiltroTelefoneProcessar);
            
            // Executar filtro automaticamente após 800ms sem digitação
            timeoutFiltroTelefoneProcessar = setTimeout(function() {
                filtrarDadosProcessar();
            }, 800);
        });
        
        // Evento de Enter no campo de telefone (filtro imediato)
        $('#filtro-telefone-processar').off('keypress').on('keypress', function(e) {
            if (e.which === 13) {
                clearTimeout(timeoutFiltroTelefoneProcessar);
                filtrarDadosProcessar();
            }
        });
        
        // Filtrar ao mudar seleção de colaborador (executa automaticamente)
        $('#filtro-colaborador-processar').off('change').on('change', function() {
            filtrarDadosProcessar();
        });
        $('#btn-processar').off('click').on('click', function() {
            executarProcessamento();
        });
        $('#btn-remover-processamento').off('click').on('click', function() {
            removerProcessamento();
        });
        $('#btn-limpar-filtros-processar').off('click').on('click', function() {
            limparFiltrosProcessar();
        });
        $('#btn-modo-resumo').off('click').on('click', function() {
            alternarModoResumo();
        });
        $('#btn-modo-detalhamento').off('click').on('click', function() {
            alternarModoDetalhamento();
        });
        $('#btn-gerar-exportacao').off('click').on('click', function() {
            gerarExportacao();
        });
        console.log('Eventos de filtros de processar inicializados');
    }

    var modoVisualizacao = 'resumo'; // 'resumo' ou 'detalhamento'

    function filtrarDadosProcessar() {
        console.log('Filtrando dados para processamento...');
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        var conta = $('#filtro-conta-processar').val();
        console.log('Parâmetros de filtro:', {telefone, colaborador, conta});
        
        $('#btn-filtrar-processar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        
        var url = modoVisualizacao === 'resumo' 
            ? '{{ route("tratar-telecom.filtrar-dados-processar") }}'
            : routeFiltrarDadosDetalhado;
        
        $.ajax({
            url: url,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                telefone: telefone,
                colaborador: colaborador,
                conta: conta
            },
            success: function(response) {
                console.log('Resposta do filtro de processar:', response);
                if (response.success) {
                    atualizarTabelaProcessar(response.dados);
                } else {
                    alert('Erro ao filtrar dados: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro na requisição de filtro de processar:', {status: status, error: error, responseText: xhr.responseText});
                alert('Erro ao filtrar dados. Tente novamente.');
            }
        });
    }

    function alternarModoResumo() {
        modoVisualizacao = 'resumo';
        $('#btn-modo-resumo').addClass('active');
        $('#btn-modo-detalhamento').removeClass('active');
        
        // Atualizar cabeçalho da tabela para modo resumo
        $('#thead-processar').html(
            '<tr>' +
            '<th style="font-size: 10px; padding: 4px;">Conta</th>' +
            '<th style="font-size: 10px; padding: 4px; width: 80px;">Qtd Tel</th>' +
            '<th style="font-size: 10px; padding: 4px; width: 100px;">Valor Oper</th>' +
            '<th style="font-size: 10px; padding: 4px; width: 100px;">Valor Empr</th>' +
            '<th style="font-size: 10px; padding: 4px; width: 100px;">Receita</th>' +
            '</tr>'
        );
        
        filtrarDadosProcessar();
    }

    function alternarModoDetalhamento() {
        modoVisualizacao = 'detalhamento';
        $('#btn-modo-resumo').removeClass('active');
        $('#btn-modo-detalhamento').addClass('active');
        
        // Atualizar cabeçalho da tabela para modo detalhamento
        $('#thead-processar').html(
            '<tr>' +
            '<th style="font-size: 10px; padding: 4px;">Telefone</th>' +
            '<th style="font-size: 10px; padding: 4px;">Colaborador</th>' +
            '<th style="font-size: 10px; padding: 4px;">Evento</th>' +
            '<th style="font-size: 10px; padding: 4px;">VE</th>' +
            '<th style="font-size: 10px; padding: 4px; width: 100px;">Valor Oper</th>' +
            '<th style="font-size: 10px; padding: 4px; width: 100px;">Valor Empr</th>' +
            '<th style="font-size: 10px; padding: 4px; width: 80px;">Ações</th>' +
            '</tr>'
        );
        
        filtrarDadosProcessar();
    }

    function atualizarTabelaProcessar(dados) {
        console.log('Atualizando tabela de processar:', dados);
        var $tbody = $('#tbody-processar');
        var $mensagemSemDados = $('#mensagem-sem-dados-processar');
        var $mensagemInicial = $('#mensagem-inicial-processar');
        
        $tbody.empty();
        $mensagemInicial.hide(); // Esconder mensagem inicial
        
        if (dados && dados.length > 0) {
            // Calcular totalizadores
            var totalTelefones = 0;
            var totalValorOperadora = 0;
            var totalValorEmpresa = 0;
            var totalReceita = 0;
            
            dados.forEach(function(item) {
                totalTelefones += parseInt(item.qtd_telefones || 0);
                totalValorOperadora += parseFloat(item.valor_operadora || 0);
                totalValorEmpresa += parseFloat(item.valor_empresa || 0);
                totalReceita += parseFloat(item.receita || 0);
                
                var linha = construirLinhaProcessar(item);
                $tbody.append(linha);
            });
            
            // Adicionar linha de totalização
            var linhaTotalizador = '';
            
            if (modoVisualizacao === 'resumo') {
                // Totalizador para modo resumo (5 colunas: Conta, Qtd Tel, Valor Oper, Valor Empr, Receita)
                linhaTotalizador = '<tr style="background-color: #343a40; color: white; font-weight: bold;">' +
                    '<td style="padding: 6px; text-align: right;">' +
                        '<i class="fas fa-calculator me-1"></i>TOTAL EMPRESA' +
                    '</td>' +
                    '<td style="padding: 6px; text-align: center;">' + totalTelefones.toLocaleString() + '</td>' +
                    '<td style="padding: 6px; text-align: right;">R$ ' + totalValorOperadora.toFixed(2).replace('.', ',') + '</td>' +
                    '<td style="padding: 6px; text-align: right;">R$ ' + totalValorEmpresa.toFixed(2).replace('.', ',') + '</td>' +
                    '<td style="padding: 6px; text-align: right;">R$ ' + totalReceita.toFixed(2).replace('.', ',') + '</td>' +
                    '</tr>';
            } else {
                // Totalizador para modo detalhamento (7 colunas: Telefone, Colaborador, Evento, VE, Valor Oper, Valor Empr, Ações)
                linhaTotalizador = '<tr style="background-color: #343a40; color: white; font-weight: bold;">' +
                    '<td colspan="4" style="padding: 6px; text-align: center;">' +
                        '<i class="fas fa-calculator me-1"></i>TOTAL EMPRESA' +
                    '</td>' +
                    '<td style="padding: 6px; text-align: right;">R$ ' + totalValorOperadora.toFixed(2).replace('.', ',') + '</td>' +
                    '<td style="padding: 6px; text-align: right;">R$ ' + totalValorEmpresa.toFixed(2).replace('.', ',') + '</td>' +
                    '<td></td>' +
                    '</tr>';
            }
            
            // Inserir totalizador no início da lista (primeira linha)
            $tbody.prepend(linhaTotalizador);
            
            // Adicionar event handler para botão de edição
            $('.btn-editar-registro').off('click').on('click', function() {
                var itemData = $(this).data('item');
                abrirModalEdicao(itemData);
            });
            
            $mensagemSemDados.hide();
            console.log('Tabela atualizada com ' + dados.length + ' registros + totalizador');
        } else {
            // Mostrar mensagem de sem dados na própria tabela
            $tbody.html('<tr><td colspan="5" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-info-circle me-1"></i>Nenhum dado encontrado com os filtros aplicados.</td></tr>');
            $mensagemSemDados.hide();
            console.log('Nenhum dado encontrado');
        }
    }

    function construirLinhaProcessar(item) {
        var linha = '';
        
        if (modoVisualizacao === 'resumo') {
            // Modo Resumo: Conta, Qtd Tel, Valor Oper, Valor Empr, Receita
            linha = '<tr>' +
                '<td style="padding: 4px;">' + (item.nome_conta || '-') + '</td>' +
                '<td style="padding: 4px; text-align: center;">' + (item.qtd_telefones || 0) + '</td>' +
                '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_operadora || 0).toFixed(2).replace('.', ',')) + '</td>' +
                '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_empresa || 0).toFixed(2).replace('.', ',')) + '</td>' +
                '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.receita || 0).toFixed(2).replace('.', ',')) + '</td>' +
                '</tr>';
        } else {
            // Modo Detalhamento: Telefone, Colaborador, Evento, VE, Valor Oper, Valor Empr, Ações
            linha = '<tr>' +
                '<td style="padding: 4px;">' + (item.telefone || '-') + '</td>' +
                '<td style="padding: 4px;">' + (item.colaborador || 'N/A') + '</td>' +
                '<td style="padding: 4px; font-size: 9px; max-width: 150px;">' + (item.secoes || '-') + '</td>' +
                '<td style="padding: 4px; font-size: 9px; max-width: 100px;">' + (item.ve || '-') + '</td>' +
                '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_operadora || 0).toFixed(2).replace('.', ',')) + '</td>' +
                '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_empresa || 0).toFixed(2).replace('.', ',')) + '</td>' +
                '<td style="padding: 2px; text-align: center;">' +
                    '<button class="btn btn-xs btn-primary btn-editar-registro" ' +
                    'data-item=\'' + JSON.stringify(item) + '\' ' +
                    'title="Editar registros" style="padding: 2px 6px; font-size: 10px;">' +
                    '<i class="fas fa-edit"></i>' +
                    '</button>' +
                '</td>' +
                '</tr>';
        }
        
        return linha;
    }

    function descricaoFiltrosProcessar() {
        var partes = [];
        var telefone = $.trim($('#filtro-telefone-processar').val() || '');
        var colaborador = $('#filtro-colaborador-processar').val();
        if (telefone) {
            partes.push('Telefone: ' + telefone);
        }
        if (colaborador) {
            partes.push('Colaborador: ' + $.trim($('#filtro-colaborador-processar option:selected').text() || colaborador));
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
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        
        if (!confirm('Tem certeza que deseja processar os planos contratados? Esta ação irá remover e reinserir os registros.')) {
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
            data: {
                _token: '{{ csrf_token() }}',
                telefone: telefone,
                colaborador: colaborador,
                id_empresa: 1
            }
        }, function(response) {
            if (response.success) {
                alert('Processamento concluído com sucesso!\n' +
                      'Registros removidos: ' + response.quantidade_removida + '\n' +
                      'Registros inseridos: ' + response.quantidade_inserida + '\n' +
                      'VE atualizados: ' + response.quantidade_ve_atualizada + '\n' +
                      'Valor empresa atualizados: ' + response.quantidade_valor_empresa_atualizada);
                filtrarDadosProcessar();
            } else {
                alert('Erro no processamento: ' + response.message);
            }
        }, function() {
            alert('Erro ao processar planos contratados. Tente novamente.');
        }, function() {
            $('#btn-processar').prop('disabled', false).html('<i class="fas fa-play"></i> Processar');
        });
    }

    function processarPlanosPercentual() {
        console.log('Iniciando processamento de planos com percentual...');
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        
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
            data: {
                _token: '{{ csrf_token() }}',
                telefone: telefone,
                colaborador: colaborador
            }
        }, function(response) {
            if (response.success) {
                alert(response.message);
                filtrarDadosProcessar();
            } else {
                alert('Erro no processamento: ' + response.message);
            }
        }, function() {
            alert('Erro ao processar percentual. Tente novamente.');
        }, function() {
            $('#btn-processar').prop('disabled', false).html('<i class="fas fa-play"></i> Processar');
        });
    }

    function processarRevisarConta() {
        console.log('Iniciando revisão de conta...');
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        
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
            data: {
                _token: '{{ csrf_token() }}',
                telefone: telefone,
                colaborador: colaborador
            }
        }, function(response) {
            if (response.success) {
                alert('Revisão concluída com sucesso!\n' +
                      'Registros atualizados: ' + response.quantidade_atualizada);
                filtrarDadosProcessar();
            } else {
                alert('Erro na revisão: ' + response.message);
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
        $('#filtro-tipo-processamento').val('');
        filtrarDadosProcessar(); // Recarregar lista com filtros limpos
    }

    // Funções da aba Analisar
    function carregarListaAnalisar() {
        console.log('Carregando aba de analisar...');
        $('#mensagem-inicial-analisar').hide();
        $('#mensagem-sem-dados-analisar').hide();
        
        // Resetar labels dos totalizadores
        $('#label-quantidade-analisar').text('Total Quantidade/Duração: ');
        $('#label-valor-analisar').text('Total Valor: ');
        $('#label-gb-contratado-analisar').text('Total Contratado GB: ');
        
        $('#total-quantidade-analisar').text('00:00:00');
        $('#total-valor-analisar').text('R$ 0,00');
        $('#total-contratado-gb-analisar').text('0 GB');
        $('#total-gb-bonus-analisar').text('0 GB');
        inicializarAnalisarFiltros();
    }

    function inicializarAnalisarFiltros() {
        console.log('Inicializando eventos de filtros de analisar...');
        $('#btn-exportar-excel-analisar').off('click').on('click', function() {
            exportarExcelAnalisar();
        });
        
        // Filtro de telefone - executa automaticamente enquanto digita
        var timeoutFiltroTelefoneAnalisar;
        $('#filtro-telefone-analisar').off('input').on('input', function() {
            var valor = $(this).val();
            clearTimeout(timeoutFiltroTelefoneAnalisar);
            
            // Executar filtro automaticamente após 800ms sem digitação
            timeoutFiltroTelefoneAnalisar = setTimeout(function() {
                filtrarDadosAnalisar();
            }, 800);
        });
        
        // Evento de Enter no campo de telefone (filtro imediato)
        $('#filtro-telefone-analisar').off('keypress').on('keypress', function(e) {
            if (e.which === 13) {
                clearTimeout(timeoutFiltroTelefoneAnalisar);
                filtrarDadosAnalisar();
            }
        });
        
        // Filtro de pré-filtro (Totalizador) - executa automaticamente ao selecionar
        $('#filtro-pre-analisar').off('change').on('change', function() {
            var tipoTotalizador = $(this).val();
            if (tipoTotalizador) {
                filtrarDadosPorTotalizador(tipoTotalizador);
            } else {
                // Se selecionar "Todos", filtrar normalmente
                filtrarDadosAnalisar();
            }
        });
        
        // Filtro de colaborador - executa automaticamente ao selecionar
        $('#filtro-colaborador-analisar').off('change').on('change', function() {
            filtrarDadosAnalisar();
        });
        
        // Filtro de conta - executa automaticamente ao selecionar
        $('#filtro-conta-analisar').off('change').on('change', function() {
            filtrarDadosAnalisar();
        });
        
        $('#btn-limpar-filtros-analisar').off('click').on('click', function() {
            limparFiltrosAnalisar();
        });
        
        console.log('Eventos de filtros de analisar inicializados');
    }

    function filtrarDadosAnalisar() {
        console.log('Filtrando dados para análise...');
        var telefone = $('#filtro-telefone-analisar').val();
        var colaborador = $('#filtro-colaborador-analisar').val();
        var conta = $('#filtro-conta-analisar').val();
        
        $.ajax({
            url: routeFiltrarDadosDetalhado,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                telefone: telefone,
                colaborador: colaborador,
                conta: conta
            },
            success: function(response) {
                console.log('Resposta do filtro de analisar:', response);
                if (response.success) {
                    atualizarTabelaAnalisar(response.dados);
                    // Atualizar total de GB contratado
                    var totalGB = response.total_gb_contratado || 0;
                    $('#total-contratado-gb-analisar').text(totalGB.toFixed(2).replace('.', ',') + ' GB');
                    // Atualizar total de GB bônus
                    var totalGBBonus = response.total_gb_bonus || 0;
                    $('#total-gb-bonus-analisar').text(totalGBBonus.toFixed(2).replace('.', ',') + ' GB');
                    // Atualizar total de GB PCT INT
                    var totalGBPctInt = response.total_gb_pct_int || 0;
                    $('#total-gb-pctint-analisar').text(totalGBPctInt.toFixed(2).replace('.', ',') + ' GB');
                    // Atualizar total de Consumo MB (com conversão para GB - quebra de linha)
                    var totalGBConsumo = response.total_gb_consumo || 0;
                    var totalGBConsumoGB = response.total_gb_consumo_gb || 0;
                    var textoConsumo = totalGBConsumo.toFixed(2).replace('.', ',') + ' MB';
                    if (totalGBConsumoGB > 0) {
                        textoConsumo += '<br>' + totalGBConsumoGB.toFixed(2).replace('.', ',') + ' GB';
                    }
                    $('#total-gb-consumo-analisar').html(textoConsumo);
                    // Atualizar totais em R$
                    var totalContratadoReais = response.total_contratado_reais || 0;
                    var totalExcedenteReais = response.total_excedente_reais || 0;
                    $('#total-contratado-reais-analisar').text('R$ ' + (totalContratadoReais).toFixed(2).replace('.', ','));
                    $('#total-excedente-reais-analisar').text('R$ ' + (totalExcedenteReais).toFixed(2).replace('.', ','));
                    // Atualizar total de Duração (formato hora:minuto:segundo)
                    var totalDuracao = response.total_duracao || '00:00:00';
                    $('#total-quantidade-analisar').text(totalDuracao);
                    // Totais por grupo (linha de soma)
                    var somaReais = (totalContratadoReais + totalExcedenteReais);
                    var somaGb = totalGB + totalGBBonus + totalGBPctInt; // Consumo é em MB e não entra no grupo GB
                    $('#total-soma-reais-analisar').text('R$ ' + somaReais.toFixed(2).replace('.', ','));
                    $('#total-soma-min-analisar').text(totalDuracao);
                    $('#total-soma-gb-analisar').text(somaGb.toFixed(2).replace('.', ',') + ' GB');
                    $('#mensagem-inicial-analisar').hide();
                } else {
                    $('#tbody-analisar').html('<tr><td colspan="8" class="text-center">' + (response.message || 'Erro ao buscar dados') + '</td></tr>');
                    $('#mensagem-sem-dados-analisar').show();
                    $('#mensagem-inicial-analisar').hide();
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro na requisição de filtro de analisar:', {status: status, error: error, responseText: xhr.responseText});
                var errorMsg = 'Erro ao filtrar dados.\n\n';
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMsg += xhr.responseJSON.message + '\n\n';
                    }
                    if (xhr.responseJSON.detalhes) {
                        errorMsg += 'Detalhes: ' + xhr.responseJSON.detalhes + '\n';
                    }
                    if (xhr.responseJSON.linha) {
                        errorMsg += 'Linha: ' + xhr.responseJSON.linha + '\n';
                    }
                    if (xhr.responseJSON.arquivo) {
                        errorMsg += 'Arquivo: ' + xhr.responseJSON.arquivo;
                    }
                } else {
                    errorMsg += 'Resposta do servidor: ' + xhr.responseText;
                }
                alert(errorMsg);
            }
        });
    }

    // Funções auxiliares para conversão
    function converterSegundosParaTempo(segundos) {
        var totalSegundos = Math.floor(segundos);
        var horas = Math.floor(totalSegundos / 3600);
        var minutos = Math.floor((totalSegundos % 3600) / 60);
        var segs = totalSegundos % 60;
        return String(horas).padStart(2, '0') + ':' + 
               String(minutos).padStart(2, '0') + ':' + 
               String(segs).padStart(2, '0');
    }

    function converterMBparaGB(mb) {
        return (mb / 1024).toFixed(2);
    }
    
    function exportarExcelAnalisar() {
        var dataHora = new Date();
        var nomeArquivo = 'Analise_' +
            dataHora.getFullYear() + '-' +
            String(dataHora.getMonth() + 1).padStart(2, '0') + '-' +
            String(dataHora.getDate()).padStart(2, '0') + '.xlsx';
        var dados = {};
        var telefone = $('#filtro-telefone-analisar').val();
        var colaborador = $('#filtro-colaborador-analisar').val();
        var conta = $('#filtro-conta-analisar').val();
        var preFiltro = $('#filtro-pre-analisar').val();
        if (telefone) dados.telefone = telefone;
        if (colaborador) dados.colaborador = colaborador;
        if (conta) dados.conta = conta;
        if (preFiltro) dados.tipo_totalizador = preFiltro;
        dados.nome_arquivo = nomeArquivo.replace(/\.xlsx$/i, '');
        ProgressoExportacao.executar({
            titulo: 'Exportar análise Excel',
            arquivo: nomeArquivo,
            tipo: 'excel',
            estimado: 12,
            url: routeExportarExcelAnalisar,
            dados: dados
        });
    }

    function atualizarTabelaAnalisar(dados) {
        console.log('Atualizando tabela de análise:', dados);
        var $tbody = $('#tbody-analisar');
        $tbody.empty();
        
        if (!dados || dados.length === 0) {
            $('#mensagem-sem-dados-analisar').show();
            $('#mensagem-inicial-analisar').hide();
            $('#total-quantidade-analisar').text('00:00:00');
            $('#total-valor-analisar').text('R$ 0,00');
            $('#total-contratado-gb-analisar').text('0 GB');
            $('#total-gb-bonus-analisar').text('0 GB');
            return;
        }
        
        $('#mensagem-sem-dados-analisar').hide();
        $('#mensagem-inicial-analisar').hide();
        
        var totalValorOperadora = 0;
        var totalQuantidade = 0;
        var modoFiltro = $('#th-quantidade-duracao').text(); // 'Quantidade', 'Duração' ou 'Qtd/Duração'
        
        $.each(dados, function(index, item) {
            var valorOperadora = parseFloat(item.valor_operadora || 0);
            var quantidade = parseFloat(item.quantidade || 0);
            
            totalValorOperadora += valorOperadora;
            totalQuantidade += quantidade;
            
            // Formatar quantidade conforme o modo
            var quantidadeFormatada = quantidade.toFixed(2).replace('.', ',');
            if (modoFiltro === 'Duração') {
                // Converter segundos para formato HH:MM:SS
                quantidadeFormatada = converterSegundosParaTempo(quantidade);
            } else if (modoFiltro === 'Quantidade') {
                // Mostrar em MB sem converter para GB
                quantidadeFormatada = quantidade.toFixed(2).replace('.', ',') + ' MB';
            }
            
            var linha = '<tr>' +
                '<td style="padding: 4px;">' + (item.telefone || '-') + '</td>' +
                '<td style="padding: 4px;">' + (item.colaborador || 'N/A') + '</td>' +
                '<td style="padding: 4px;">' + (item.nome_agrupador || '-') + '</td>' +
                '<td style="padding: 4px; font-size: 9px; max-width: 150px;">' + (item.secao || '-') + '</td>' +
                '<td style="padding: 4px; font-size: 9px; max-width: 100px;">' + (item.ve || '-') + '</td>' +
                '<td style="padding: 4px; text-align: right;">' + quantidadeFormatada + '</td>' +
                '<td style="padding: 4px; text-align: right;">R$ ' + valorOperadora.toFixed(2).replace('.', ',') + '</td>' +
                '<td style="padding: 2px; text-align: center;">' +
                    '<button class="btn btn-xs btn-primary btn-editar-registro-analisar" ' +
                    'data-item=\'' + JSON.stringify(item) + '\' ' +
                    'title="Editar registros" style="padding: 2px 6px; font-size: 10px;">' +
                    '<i class="fas fa-edit"></i>' +
                    '</button>' +
                '</td>' +
                '</tr>';
            $tbody.append(linha);
        });
        
        // Formatando o totalizador conforme o modo
        var totalQuantidadeFormatada = totalQuantidade.toFixed(2).replace('.', ',');
        if (modoFiltro === 'Duração') {
            totalQuantidadeFormatada = converterSegundosParaTempo(totalQuantidade);
        } else if (modoFiltro === 'Quantidade') {
            // Mostrar em MB sem converter para GB
            totalQuantidadeFormatada = totalQuantidade.toFixed(2).replace('.', ',') + ' MB';
        }
        
        // Atualizar totalizadores acima da tabela
        $('#total-quantidade-analisar').text(totalQuantidadeFormatada);
        $('#total-valor-analisar').text('R$ ' + totalValorOperadora.toFixed(2).replace('.', ','));
        
        // Adicionar linha totalizadora (primeira linha da lista)
        var linhaTotalizador = '<tr style="background-color: #343a40; color: white; font-weight: bold;">' +
            '<td colspan="3" style="padding: 6px; text-align: center;">' +
                '<i class="fas fa-calculator me-1"></i>TOTAL GERAL' +
            '</td>' +
            '<td style="padding: 6px;">-</td>' +
            '<td style="padding: 6px;">-</td>' +
            '<td style="padding: 6px; text-align: right;">' + totalQuantidadeFormatada + '</td>' +
            '<td style="padding: 6px; text-align: right;">R$ ' + totalValorOperadora.toFixed(2).replace('.', ',') + '</td>' +
            '<td></td>' +
            '</tr>';
        // Inserir totalizador no início da lista (primeira linha)
        $tbody.prepend(linhaTotalizador);
        
        // Adicionar event handler para botão de edição
        $('.btn-editar-registro-analisar').off('click').on('click', function() {
            var itemData = $(this).data('item');
            abrirModalEdicao(itemData);
        });
    }

    function filtrarDadosPorTotalizador(tipoTotalizador) {
        console.log('Filtrando por totalizador:', tipoTotalizador);
        var telefone = $('#filtro-telefone-analisar').val();
        var colaborador = $('#filtro-colaborador-analisar').val();
        var conta = $('#filtro-conta-analisar').val();
        
        // Desabilitar todos os botões de filtro
        $('#btn-filtrar-contratado, #btn-filtrar-excedente, #btn-filtrar-contratado-gb, #btn-filtrar-bonus-gb, #btn-filtrar-consumo-gb, #btn-filtrar-pctint-gb').prop('disabled', true);
        
        $.ajax({
            url: routeFiltrarDadosDetalhado,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                telefone: telefone,
                colaborador: colaborador,
                conta: conta,
                tipo_totalizador: tipoTotalizador
            },
            success: function(response) {
                console.log('Resposta do filtro por totalizador:', response);
                if (response.success) {
                    atualizarTabelaAnalisar(response.dados);
                    // Atualizar total de GB contratado
                    var totalGB = response.total_gb_contratado || 0;
                    $('#total-contratado-gb-analisar').text(totalGB.toFixed(2).replace('.', ',') + ' GB');
                    // Atualizar total de GB bônus
                    var totalGBBonus = response.total_gb_bonus || 0;
                    $('#total-gb-bonus-analisar').text(totalGBBonus.toFixed(2).replace('.', ',') + ' GB');
                    // Atualizar total de GB PCT INT
                    var totalGBPctInt = response.total_gb_pct_int || 0;
                    $('#total-gb-pctint-analisar').text(totalGBPctInt.toFixed(2).replace('.', ',') + ' GB');
                    // Atualizar total de Consumo MB (com conversão para GB - quebra de linha)
                    var totalGBConsumo = response.total_gb_consumo || 0;
                    var totalGBConsumoGB = response.total_gb_consumo_gb || 0;
                    var textoConsumo = totalGBConsumo.toFixed(2).replace('.', ',') + ' MB';
                    if (totalGBConsumoGB > 0) {
                        textoConsumo += '<br>' + totalGBConsumoGB.toFixed(2).replace('.', ',') + ' GB';
                    }
                    $('#total-gb-consumo-analisar').html(textoConsumo);
                    // Atualizar totais em R$
                    var totalContratadoReais = response.total_contratado_reais || 0;
                    var totalExcedenteReais = response.total_excedente_reais || 0;
                    $('#total-contratado-reais-analisar').text('R$ ' + (totalContratadoReais).toFixed(2).replace('.', ','));
                    $('#total-excedente-reais-analisar').text('R$ ' + (totalExcedenteReais).toFixed(2).replace('.', ','));
                    // Atualizar total de Duração (formato hora:minuto:segundo)
                    var totalDuracao = response.total_duracao || '00:00:00';
                    $('#total-quantidade-analisar').text(totalDuracao);
                    // Totais por grupo (linha de soma)
                    var somaReais = (totalContratadoReais + totalExcedenteReais);
                    var somaGb = totalGB + totalGBBonus + totalGBPctInt; // Consumo é em MB e não entra no grupo GB
                    $('#total-soma-reais-analisar').text('R$ ' + somaReais.toFixed(2).replace('.', ','));
                    $('#total-soma-min-analisar').text(totalDuracao);
                    $('#total-soma-gb-analisar').text(somaGb.toFixed(2).replace('.', ',') + ' GB');
                    $('#mensagem-inicial-analisar').hide();
                } else {
                    $('#tbody-analisar').html('<tr><td colspan="8" class="text-center">' + (response.message || 'Erro ao buscar dados') + '</td></tr>');
                    $('#mensagem-sem-dados-analisar').show();
                    $('#mensagem-inicial-analisar').hide();
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro na requisição de filtro por totalizador:', {status: status, error: error, responseText: xhr.responseText});
                var errorMsg = 'Erro ao filtrar dados.\n\n';
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMsg += xhr.responseJSON.message + '\n\n';
                    }
                    if (xhr.responseJSON.detalhes) {
                        errorMsg += 'Detalhes: ' + xhr.responseJSON.detalhes + '\n';
                    }
                } else {
                    errorMsg += 'Resposta do servidor: ' + xhr.responseText;
                }
                alert(errorMsg);
            }
        });
    }

    function filtrarDadosPorAgrupador(nomeAgrupador) {
        console.log('Filtrando por agrupador:', nomeAgrupador);
        var telefone = $('#filtro-telefone-analisar').val();
        var colaborador = $('#filtro-colaborador-analisar').val();
        var conta = $('#filtro-conta-analisar').val();
        
        // Atualizar título da coluna
        if (nomeAgrupador === 'dados') {
            $('#th-quantidade-duracao').text('Quantidade');
            
            // Alterar labels dos totalizadores
            $('#label-quantidade-analisar').text('Quant Consumida: ');
            $('#label-valor-analisar').text('Valor Consumido: ');
            $('#label-gb-contratado-analisar').text('GB Contratado: ');
        } else if (nomeAgrupador === 'voz') {
            $('#th-quantidade-duracao').text('Duração');
            
            // Resetar labels dos totalizadores
            $('#label-quantidade-analisar').text('Total Quantidade/Duração: ');
            $('#label-valor-analisar').text('Total Valor: ');
            $('#label-gb-contratado-analisar').text('Total Contratado GB: ');
        } else {
            $('#th-quantidade-duracao').text('Qtd/Duração');
            
            // Resetar labels dos totalizadores
            $('#label-quantidade-analisar').text('Total Quantidade/Duração: ');
            $('#label-valor-analisar').text('Total Valor: ');
            $('#label-gb-contratado-analisar').text('Total Contratado GB: ');
        }
        
        // Desabilitar todos os botões de filtro
        $('#btn-filtrar-contratado, #btn-filtrar-excedente, #btn-filtrar-contratado-gb, #btn-filtrar-bonus-gb, #btn-filtrar-consumo-gb, #btn-filtrar-pctint-gb').prop('disabled', true);
        
        $.ajax({
            url: routeFiltrarDadosDetalhado,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                telefone: telefone,
                colaborador: colaborador,
                conta: conta,
                nome_agrupador: nomeAgrupador
            },
            success: function(response) {
                console.log('Resposta do filtro por agrupador:', response);
                if (response.success) {
                    atualizarTabelaAnalisar(response.dados);
                    // Atualizar total de GB contratado
                    var totalGB = response.total_gb_contratado || 0;
                    $('#total-contratado-gb-analisar').text(totalGB.toFixed(2).replace('.', ',') + ' GB');
                    // Atualizar total de GB bônus
                    var totalGBBonus = response.total_gb_bonus || 0;
                    $('#total-gb-bonus-analisar').text(totalGBBonus.toFixed(2).replace('.', ',') + ' GB');
                    // Atualizar total de GB PCT INT
                    var totalGBPctInt = response.total_gb_pct_int || 0;
                    $('#total-gb-pctint-analisar').text(totalGBPctInt.toFixed(2).replace('.', ',') + ' GB');
                    // Atualizar total de Consumo MB (com conversão para GB - quebra de linha)
                    var totalGBConsumo = response.total_gb_consumo || 0;
                    var totalGBConsumoGB = response.total_gb_consumo_gb || 0;
                    var textoConsumo = totalGBConsumo.toFixed(2).replace('.', ',') + ' MB';
                    if (totalGBConsumoGB > 0) {
                        textoConsumo += '<br>' + totalGBConsumoGB.toFixed(2).replace('.', ',') + ' GB';
                    }
                    $('#total-gb-consumo-analisar').html(textoConsumo);
                    // Atualizar totais em R$
                    var totalContratadoReais = response.total_contratado_reais || 0;
                    var totalExcedenteReais = response.total_excedente_reais || 0;
                    $('#total-contratado-reais-analisar').text('R$ ' + (totalContratadoReais).toFixed(2).replace('.', ','));
                    $('#total-excedente-reais-analisar').text('R$ ' + (totalExcedenteReais).toFixed(2).replace('.', ','));
                    // Atualizar total de Duração (formato hora:minuto:segundo)
                    var totalDuracao = response.total_duracao || '00:00:00';
                    $('#total-quantidade-analisar').text(totalDuracao);
                    // Totais por grupo (linha de soma)
                    var somaReais = (totalContratadoReais + totalExcedenteReais);
                    var somaGb = totalGB + totalGBBonus + totalGBPctInt; // Consumo é em MB e não entra no grupo GB
                    $('#total-soma-reais-analisar').text('R$ ' + somaReais.toFixed(2).replace('.', ','));
                    $('#total-soma-min-analisar').text(totalDuracao);
                    $('#total-soma-gb-analisar').text(somaGb.toFixed(2).replace('.', ',') + ' GB');
                    $('#mensagem-inicial-analisar').hide();
                } else {
                    $('#tbody-analisar').html('<tr><td colspan="8" class="text-center">' + (response.message || 'Erro ao buscar dados') + '</td></tr>');
                    $('#mensagem-sem-dados-analisar').show();
                    $('#mensagem-inicial-analisar').hide();
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro na requisição de filtro por agrupador:', {status: status, error: error, responseText: xhr.responseText});
                var errorMsg = 'Erro ao filtrar dados.\n\n';
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMsg += xhr.responseJSON.message + '\n\n';
                    }
                    if (xhr.responseJSON.detalhes) {
                        errorMsg += 'Detalhes: ' + xhr.responseJSON.detalhes + '\n';
                    }
                    if (xhr.responseJSON.linha) {
                        errorMsg += 'Linha: ' + xhr.responseJSON.linha + '\n';
                    }
                    if (xhr.responseJSON.arquivo) {
                        errorMsg += 'Arquivo: ' + xhr.responseJSON.arquivo;
                    }
                } else {
                    errorMsg += 'Resposta do servidor: ' + xhr.responseText;
                }
                alert(errorMsg);
            }
        });
    }

    function limparFiltrosAnalisar() {
        console.log('Limpando filtros de analisar...');
        $('#filtro-telefone-analisar').val('');
        $('#filtro-pre-analisar').val('');
        $('#filtro-colaborador-analisar').val('');
        $('#filtro-conta-analisar').val('');
        $('#th-quantidade-duracao').text('Qtd/Duração'); // Resetar título
        
        // Resetar labels dos totalizadores
        $('#label-quantidade-analisar').text('Total Quantidade/Duração: ');
        $('#label-valor-analisar').text('Total Valor: ');
        $('#label-gb-contratado-analisar').text('Total Contratado GB: ');
        
        $('#total-quantidade-analisar').text('00:00:00');
        $('#total-valor-analisar').text('R$ 0,00');
        $('#total-contratado-gb-analisar').text('0 GB');
        $('#total-gb-bonus-analisar').text('0 GB');
        filtrarDadosAnalisar(); // Recarregar lista com filtros limpos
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
        
        var tipoExportacao = $('#tipo-exportacao-processar').val();
        
        if (!tipoExportacao) {
            alert('⚠️ Por favor, selecione o Tipo de Exportação (Relatório de Fechamento ou Arquivo de Integração).');
            return;
        }
        
        if (tipoExportacao === 'relatorio_fechamento') {
            exportarRelatorioFechamento();
        } else if (tipoExportacao === 'arquivo_integracao') {
            exportarArquivoIntegracaoProcessar();
        } else if (tipoExportacao === 'relatorio_agrupado_telefone') {
            exportarRelatorioAgrupadoTelefone();
        }
    }
    
    function exportarRelatorioFechamento() {
        console.log('📊 Exportando relatório de fechamento...');
        
        var telefone = $('#filtro-telefone-processar').val();
        var colaborador = $('#filtro-colaborador-processar').val();
        
        // Sugerir nome do arquivo com data/hora
        var dataHora = new Date();
        var dataFormatada = dataHora.getFullYear() + '-' + 
                           String(dataHora.getMonth() + 1).padStart(2, '0') + '-' + 
                           String(dataHora.getDate()).padStart(2, '0');
        var horaFormatada = String(dataHora.getHours()).padStart(2, '0') + '' + 
                           String(dataHora.getMinutes()).padStart(2, '0');
        
        var nomeArquivoSugerido = 'Relatorio_Fechamento_' + dataFormatada + '_' + horaFormatada;
        
        var nomeArquivo = String(nomeArquivoSugerido || 'Relatorio_Fechamento').replace(/[<>:"/\\|?*]/g, '_') + '.xlsx';
        ProgressoExportacao.executar({
            titulo: 'Relatório de fechamento',
            arquivo: nomeArquivo,
            tipo: 'excel',
            estimado: 18,
            url: '{{ route("tratar-telecom.exportar-relatorio-fechamento") }}',
            dados: {
                telefone: telefone || '',
                colaborador: colaborador || '',
                nome_arquivo: nomeArquivo.replace(/\.xlsx$/i, '')
            }
        });
    }
    
    function exportarArquivoIntegracaoProcessar() {
        console.log('📄 Exportando arquivo de integração...');
        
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
            dados: { nome_arquivo: nomeArquivo.replace(/\.txt$/i, '') }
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
                
                // Confirmar exclusão
                if (confirm('Tem certeza que deseja excluir esta importação?\n\n' +
                           'Empresa: ' + empresaNome + '\n' +
                           'Operadora: ' + operadoraNome + '\n' +
                           'Conta: ' + contaNome + '\n' +
                           'Vencimento: ' + vencimento + '\n\n' +
                           'Esta ação não pode ser desfeita!')) {
                    excluirImportacao(idEmpresa, idOperadora, idConta, vencimento, $btn);
                }
            });
        } else {
            console.warn('⚠️ Nenhum dado para exibir');
            tbody.html('<tr><td colspan="7" class="text-center text-muted">Nenhuma importação encontrada</td></tr>');
        }
    }

    function mostrarConsultaImportacaoTelefonia() {
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-importacoes-realizadas').show();
        $('#btn-mostrar-importacao-telefonia').removeClass('btn-secondary').addClass('btn-info active');
        $('#btn-mostrar-dados-cadastrais').removeClass('btn-info active').addClass('btn-secondary');
        carregarListaImportacoesRealizadas();
    }

    function mostrarConsultaDadosCadastrais() {
        $('#lista-importacoes-realizadas').hide();
        $('#lista-importacoes-cadastrais').show();
        $('#btn-mostrar-dados-cadastrais').removeClass('btn-secondary').addClass('btn-info active');
        $('#btn-mostrar-importacao-telefonia').removeClass('btn-info active').addClass('btn-secondary');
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

    function inicializarConsultaImportacaoCadastro() {
        $('#btn-mostrar-importacao-telefonia').off('click.impCad').on('click.impCad', function() {
            mostrarConsultaImportacaoTelefonia();
        });
        $('#btn-mostrar-dados-cadastrais').off('click.impCad').on('click.impCad', function() {
            mostrarConsultaDadosCadastrais();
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
        console.log('Tabela: telecom_tratar_importacao');
        console.log('URL:', '{{ route("telecom.gestao-registros.listar-tratamento") }}');
        
        $('#tbody-historico-importacao').html('<tr><td colspan="7" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando registros para tratamento...</td></tr>');
        
        $.ajax({
            url: routeListarTratamento,
            type: 'GET',
            success: function(response) {
                console.log('✓ Resposta recebida:', response);
                console.log('Quantidade de registros:', response.dados ? response.dados.length : 0);
                if (response.success && response.dados) {
                    atualizarTabelaHistoricoImportacao(response.dados, 'tratamento');
                } else {
                    $('#tbody-historico-importacao').html('<tr><td colspan="7" class="text-center text-muted">Nenhum registro encontrado em telecom_tratar_importacao</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Erro ao carregar lista tratamento:', error);
                $('#tbody-historico-importacao').html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar dados de telecom_tratar_importacao</td></tr>');
            }
        });
    }
    
    function carregarListaHistoricoTratamento() {
        console.log('=== CARREGANDO HISTÓRICO DE TRATAMENTO ===');
        console.log('Tabela: telecom_historico_contas');
        
        var filtroEmpresa = $('#filtro-empresa-historico').val();
        var filtroVencimento = $('#filtro-vencimento-historico').val();
        
        console.log('Filtro Empresa:', filtroEmpresa);
        console.log('Filtro Vencimento:', filtroVencimento);
        console.log('URL:', '{{ route("telecom.gestao-registros.listar-historico") }}');
        
        $('#tbody-historico-importacao').html('<tr><td colspan="7" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando histórico de tratamento...</td></tr>');
        
        $.ajax({
            url: '{{ route("telecom.gestao-registros.listar-historico") }}',
            type: 'GET',
            data: {
                id_empresa: filtroEmpresa,
                data_vencimento: filtroVencimento
            },
            success: function(response) {
                console.log('✓ Resposta recebida:', response);
                console.log('Quantidade de registros:', response.dados ? response.dados.length : 0);
                if (response.success && response.dados) {
                    atualizarTabelaHistoricoImportacao(response.dados, 'historico');
                } else {
                    $('#tbody-historico-importacao').html('<tr><td colspan="7" class="text-center text-muted">Nenhum registro encontrado em telecom_historico_contas</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('❌ Erro ao carregar histórico:', error);
                $('#tbody-historico-importacao').html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar dados de telecom_historico_contas</td></tr>');
            }
        });
    }

    function carregarListaHistoricoBackup() {
        var filtroEmpresa = $('#filtro-empresa-historico').val();
        var filtroVencimento = $('#filtro-vencimento-historico').val();

        $('#tbody-historico-importacao').html('<tr><td colspan="7" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando backup de contas...</td></tr>');

        $.ajax({
            url: '{{ route("telecom.gestao-registros.listar-historico-backup") }}',
            type: 'GET',
            data: {
                id_empresa: filtroEmpresa,
                data_vencimento: filtroVencimento
            },
            success: function(response) {
                if (response.success && response.dados) {
                    atualizarTabelaHistoricoImportacao(response.dados, 'backup');
                } else {
                    $('#tbody-historico-importacao').html('<tr><td colspan="7" class="text-center text-muted">Nenhum registro encontrado em telecom_historico_contas_backup</td></tr>');
                }
            },
            error: function() {
                $('#tbody-historico-importacao').html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar dados de telecom_historico_contas_backup</td></tr>');
            }
        });
    }
    
    function atualizarTabelaHistoricoImportacao(dados, tipo) {
        console.log('=== ATUALIZANDO TABELA ===');
        console.log('Tipo de lista:', tipo);
        console.log('Quantidade de registros:', dados.length);
        
        var tbody = $('#tbody-historico-importacao');
        tbody.empty();
        
        if (dados && dados.length > 0) {
            dados.forEach(function(item) {
                var botaoAcao = '-';
                var attrsAcao = ' data-empresa="' + (item.empresa || '') + '"' +
                                ' data-operadora="' + (item.operadora || '') + '"' +
                                ' data-conta="' + (item.conta || '') + '"' +
                                ' data-vencimento="' + (item.data_vencimento || '') + '"' +
                                ' data-id-empresa="' + (item.id_empresa || '') + '"' +
                                ' data-id-operadora="' + (item.id_operadora || '') + '"' +
                                ' data-id-conta="' + (item.id_conta || '') + '"';
                
                if (tipo === 'tratamento') {
                    botaoAcao = '<div class="acoes-hist">' +
                        '<button type="button" class="btn btn-info btn-xs tratamento-para-historico-btn"' + attrsAcao +
                            ' title="Mover para histórico de contas"><i class="fas fa-history"></i></button>' +
                        '</div>';
                } else if (tipo === 'historico') {
                    botaoAcao = '<div class="acoes-hist">' +
                        '<button type="button" class="btn btn-success btn-xs retornar-linha-tratamento-btn"' + attrsAcao +
                            ' title="Retornar para tratamento"><i class="fas fa-cogs"></i></button>' +
                        '<button type="button" class="btn btn-secondary btn-xs historico-para-backup-btn"' + attrsAcao +
                            ' title="Mover para backup"><i class="fas fa-database"></i></button>' +
                        '</div>';
                } else if (tipo === 'backup') {
                    botaoAcao = '<div class="acoes-hist acoes-backup">' +
                        '<button type="button" class="btn btn-info btn-xs backup-para-historico-btn"' + attrsAcao +
                            ' title="Retornar para o Histórico On-line"><i class="fas fa-history"></i> Histórico</button>' +
                        '<button type="button" class="btn btn-success btn-xs backup-para-tratamento-btn"' + attrsAcao +
                            ' title="Retornar para Contas p/Processar"><i class="fas fa-cogs"></i> Processar</button>' +
                        '<button type="button" class="btn btn-danger btn-xs backup-excluir-btn"' + attrsAcao +
                            ' title="Excluir registros do backup"><i class="fas fa-trash"></i> Excluir</button>' +
                        '</div>';
                }
                
                var linha = '<tr>' +
                    '<td style="padding: 4px;">' + (item.empresa || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.operadora || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.conta || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.data_vencimento || 'N/A') + '</td>' +
                    '<td style="padding: 4px; text-align: center;">' + (item.qtd_telefones || 0) + '</td>' +
                    '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_total || 0).toFixed(2).replace('.', ',')) + '</td>' +
                    '<td style="padding: 4px; text-align: center;">' + botaoAcao + '</td>' +
                    '</tr>';
                tbody.append(linha);
            });
            
            // Adicionar event handlers - UM BOTÃO PARA CADA LINHA
            if (tipo === 'tratamento') {
                $('.tratamento-para-historico-btn').off('click').on('click', function() {
                    var conta = $(this).attr('data-conta');
                    var vencimento = $(this).attr('data-vencimento');
                    var empresa = $(this).attr('data-empresa');
                    var operadora = $(this).attr('data-operadora');
                    var idEmpresa = $(this).attr('data-id-empresa');
                    var idOperadora = $(this).attr('data-id-operadora');
                    var idConta = $(this).attr('data-id-conta');
                    transferirLinhaParaHistorico(conta, vencimento, empresa, operadora, idEmpresa, idOperadora, idConta);
                });
            } else if (tipo === 'historico') {
                $('.retornar-linha-tratamento-btn').off('click').on('click', function() {
                    var conta = $(this).attr('data-conta');
                    var vencimento = $(this).attr('data-vencimento');
                    var empresa = $(this).attr('data-empresa');
                    var operadora = $(this).attr('data-operadora');
                    var idEmpresa = $(this).attr('data-id-empresa');
                    var idOperadora = $(this).attr('data-id-operadora');
                    var idConta = $(this).attr('data-id-conta');
                    retornarLinhaParaTratamento(conta, vencimento, empresa, operadora, idEmpresa, idOperadora, idConta);
                });
                $('.historico-para-backup-btn').off('click').on('click', function() {
                    executarAcaoBackupParceiro('historico_para_backup', $(this));
                });
            } else if (tipo === 'backup') {
                $('.backup-para-historico-btn').off('click').on('click', function() {
                    executarAcaoBackupParceiro('historico', $(this));
                });
                $('.backup-para-tratamento-btn').off('click').on('click', function() {
                    executarAcaoBackupParceiro('tratamento', $(this));
                });
                $('.backup-excluir-btn').off('click').on('click', function() {
                    executarAcaoBackupParceiro('excluir', $(this));
                });
            }
        } else {
            tbody.html('<tr><td colspan="7" class="text-center text-muted">Nenhum registro encontrado</td></tr>');
        }
    }
    
    function executarAcaoBackupParceiro(acao, $botao) {
        var empresa = $botao.attr('data-empresa') || 'N/A';
        var operadora = $botao.attr('data-operadora') || 'N/A';
        var vencimento = $botao.attr('data-vencimento') || '';
        var idEmpresa = $botao.attr('data-id-empresa');
        var idOperadora = $botao.attr('data-id-operadora');
        var idConta = $botao.attr('data-id-conta') || '';
        var configs = {
            historico: {
                titulo: 'Retornar para o Histórico',
                confirmacao: 'Deseja retornar estes registros para telecom_historico_contas?\n\nEmpresa: ' + empresa + '\nOperadora: ' + operadora + '\nVencimento: ' + vencimento + '\n\nOs registros sairão do backup.',
                url: '{{ route("tratar-telecom.backup-para-historico") }}',
                icone: 'fas fa-history',
                headerClass: 'bg-info',
                sucesso: 'Registros retornados para o histórico de contas.'
            },
            tratamento: {
                titulo: 'Retornar para Tratamento',
                confirmacao: 'Deseja retornar estes registros para telecom_tratar_importacao?\n\nEmpresa: ' + empresa + '\nOperadora: ' + operadora + '\nVencimento: ' + vencimento + '\n\nOs registros sairão do backup.',
                url: '{{ route("tratar-telecom.backup-para-tratamento") }}',
                icone: 'fas fa-undo',
                headerClass: 'bg-success',
                sucesso: 'Registros retornados para tratamento.'
            },
            excluir: {
                titulo: 'Excluir registros do Backup',
                confirmacao: 'ATENÇÃO: esta exclusão é permanente e não pode ser desfeita.\n\nDeseja EXCLUIR estes registros de telecom_historico_contas_backup?\n\nEmpresa: ' + empresa + '\nOperadora: ' + operadora + '\nVencimento: ' + vencimento,
                url: '{{ route("tratar-telecom.backup-excluir") }}',
                icone: 'fas fa-trash',
                headerClass: 'bg-danger',
                sucesso: 'Registros excluídos do backup.'
            },
            historico_para_backup: {
                titulo: 'Mover para Backup',
                confirmacao: 'Deseja mover estes registros para o backup?\n\nEmpresa: ' + empresa + '\nOperadora: ' + operadora + '\nVencimento: ' + vencimento + '\n\nOrigem: telecom_historico_contas\nDestino: telecom_historico_contas_backup',
                url: '{{ route("tratar-telecom.historico-para-backup") }}',
                icone: 'fas fa-database',
                headerClass: 'bg-secondary',
                sucesso: 'Registros movidos para o backup.'
            }
        };
        var cfg = configs[acao];
        if (!cfg || !confirm(cfg.confirmacao)) {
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
                id_operadora: idOperadora,
                id_conta: idConta
            }
        }, function(response) {
            if (response.success) {
                var qtd = acao === 'excluir' ? (response.quantidade_removida || 0) : (response.quantidade_transferida || 0);
                alert('✓ ' + (response.message || cfg.sucesso) + '\n\nRegistros: ' + qtd);
                if (acao === 'historico_para_backup') {
                    carregarListaHistoricoTratamento();
                } else {
                    carregarListaHistoricoBackup();
                }
            } else {
                alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
            }
        }, function(xhr) {
            alert('❌ Erro ao executar a ação no backup.\n\n' + (xhr.responseText || 'Erro desconhecido'));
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
            data: {
                _token: '{{ csrf_token() }}',
                id_empresa: filtroEmpresa,
                data_vencimento: filtroVencimento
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
        mensagem += 'Conta: ' + conta + '\n';
        mensagem += 'Vencimento: ' + vencimento + '\n';
        mensagem += 'Empresa: ' + empresa + '\n';
        mensagem += 'Operadora: ' + operadora;
        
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
                conta: conta,
                data_vencimento: vencimento,
                empresa: empresa,
                operadora: operadora,
                id_empresa: idEmpresa,
                id_operadora: idOperadora,
                id_conta: idConta
            }
        }, function(response) {
            if (response.success) {
                alert('✓ Transferência concluída com sucesso!\n\n' +
                      'Registros transferidos: ' + (response.quantidade_transferida || 0) + '\n' +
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
        mensagem += 'Conta: ' + conta + '\n';
        mensagem += 'Vencimento: ' + vencimento + '\n';
        mensagem += 'Empresa: ' + empresa + '\n';
        mensagem += 'Operadora: ' + operadora;
        
        if (!confirm(mensagem)) {
            return;
        }
        
        $.ajax({
            url: '{{ route("tratar-telecom.transferir-linha-tratamento") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                conta: conta,
                data_vencimento: vencimento,
                empresa: empresa,
                operadora: operadora,
                id_empresa: idEmpresa,
                id_operadora: idOperadora,
                id_conta: idConta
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
    
    // Botão Colaborador - abre lista de colaboradores
    $(document).off('click.cadastroRapidoColab', '#btn-cadastro-colaborador-popup').on('click.cadastroRapidoColab', '#btn-cadastro-colaborador-popup', function() {
        // Limpar filtros ao abrir
        $('#filtro-empresa-colaboradores').val('');
        $('#filtro-nome-colaboradores').val('');
        $('#filtro-status-colaboradores').val('');
        
        // Não carregar automaticamente - esperar filtro
        var tbody = $('#tbody-lista-colaboradores');
        tbody.empty();
        tbody.append('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar colaboradores.</td></tr>');
        $('#modalListaColaboradores').modal('show');
    });
    
    // Event delegation para filtros de colaborador (funciona mesmo se o modal for carregado depois)
    $(document).on('change', '#filtro-empresa-colaboradores', function() {
        carregarListaColaboradores();
    });
    
    $(document).on('change', '#filtro-status-colaboradores', function() {
        carregarListaColaboradores();
    });
    
    // Debounce para o campo de busca por nome (evitar muitas requisições enquanto digita)
    var timeoutBuscaColaborador;
    $(document).on('keyup', '#filtro-nome-colaboradores', function() {
        clearTimeout(timeoutBuscaColaborador);
        timeoutBuscaColaborador = setTimeout(function() {
            carregarListaColaboradores();
        }, 500); // Aguardar 500ms após o usuário parar de digitar
    });
    
    function carregarListaColaboradores() {
        // Obter filtros
        var empresaId = $('#filtro-empresa-colaboradores').val();
        var nomeColaborador = $('#filtro-nome-colaboradores').val();
        var statusFiltro = $('#filtro-status-colaboradores').val();
        
        // Verificar se pelo menos um filtro foi aplicado
        var temFiltro = (empresaId && empresaId !== '') || 
                        (nomeColaborador && nomeColaborador.trim() !== '') || 
                        (statusFiltro && statusFiltro !== '');
        
        // Se não tiver filtro, mostrar mensagem e NÃO fazer requisição
        if (!temFiltro) {
            var tbody = $('#tbody-lista-colaboradores');
            tbody.empty();
            tbody.append('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar colaboradores.</td></tr>');
            return;
        }
        
        var dadosFiltro = { format: 'json' };
        if (empresaId && empresaId !== '') {
            dadosFiltro.empresa = empresaId;
        }
        if (nomeColaborador && nomeColaborador.trim() !== '') {
            dadosFiltro.search = nomeColaborador.trim();
        }
        if (statusFiltro && statusFiltro !== '') {
            dadosFiltro.status = statusFiltro;
        }
        
        $.ajax({
            url: '{{ route("telecom-colaboradores.index") }}',
            type: 'GET',
            data: dadosFiltro,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                var tbody = $('#tbody-lista-colaboradores');
                tbody.empty();
                
                if (response && response.colaboradores && response.colaboradores.length > 0) {
                    response.colaboradores.forEach(function(colaborador) {
                        var cpfDisplay = colaborador.cpf || '-';
                        // Se for CPF temporário, mostrar apenas parte dele ou tratar diferente
                        if (cpfDisplay.startsWith('TEMP-')) {
                            cpfDisplay = 'Não informado';
                        }
                        
                        var statusBadge = colaborador.status 
                            ? '<span class="badge badge-success" style="font-size: 9px;">Ativo</span>'
                            : '<span class="badge badge-secondary" style="font-size: 9px;">Inativo</span>';
                        
                        var btnExcluirTexto = colaborador.status ? 'Desativar' : 'Ativar';
                        var btnExcluirIcon = colaborador.status ? 'fa-ban' : 'fa-check';
                        var btnExcluirClass = colaborador.status ? 'btn-danger' : 'btn-success';
                        var qtdTelefones = parseInt(colaborador.qtd_telefones != null ? colaborador.qtd_telefones : 0, 10) || 0;
                        var qtdBadge = qtdTelefones > 0
                            ? '<span class="badge badge-info" title="' + qtdTelefones + ' telefone(s) vinculado(s) ao nome">' + qtdTelefones + '</span>'
                            : '<span class="badge badge-secondary" title="Nenhum telefone vinculado a este colaborador">0</span>';
                        var nomeEscapado = (colaborador.nome_colaborador || 'Colaborador').replace(/'/g, "\\'");
                        
                        var row = '<tr>' +
                            '<td>' + (colaborador.empresa || '-') + '</td>' +
                            '<td>' + (colaborador.nome_colaborador || '-') + '</td>' +
                            '<td>' + cpfDisplay + '</td>' +
                            '<td style="text-align:center;">' + qtdBadge + '</td>' +
                            '<td>' + statusBadge + '</td>' +
                            '<td>' +
                            '<button type="button" class="btn btn-sm btn-warning mr-1" onclick="editarColaborador(' + colaborador.id + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-edit"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm ' + btnExcluirClass + ' mr-1" onclick="excluirColaborador(' + colaborador.id + ', \'' + nomeEscapado + '\', ' + (colaborador.status ? 'true' : 'false') + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas ' + btnExcluirIcon + '"></i> ' + btnExcluirTexto +
                            '</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-danger" onclick="removerColaborador(' + colaborador.id + ', \'' + nomeEscapado + '\', ' + qtdTelefones + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-trash"></i> Excluir' +
                            '</button>' +
                            '</td>' +
                            '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="6" class="text-center text-muted">Nenhum colaborador encontrado com os filtros aplicados.</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar lista de colaboradores:', error);
                var tbody = $('#tbody-lista-colaboradores');
                tbody.empty();
                tbody.append('<tr><td colspan="6" class="text-center text-danger">Erro ao carregar colaboradores.</td></tr>');
            }
        });
    }
    
    function mascaraCpfColaborador(valor) {
        var d = String(valor || '').replace(/\D/g, '').slice(0, 11);
        if (d.length <= 3) return d;
        if (d.length <= 6) return d.slice(0, 3) + '.' + d.slice(3);
        if (d.length <= 9) return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6);
        return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6, 9) + '-' + d.slice(9);
    }

    function mascaraCnpjColaborador(valor) {
        var d = String(valor || '').replace(/\D/g, '').slice(0, 14);
        if (d.length <= 2) return d;
        if (d.length <= 5) return d.slice(0, 2) + '.' + d.slice(2);
        if (d.length <= 8) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5);
        if (d.length <= 12) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8);
        return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8, 12) + '-' + d.slice(12);
    }

    function atualizarDocumentoColaborador() {
        var input = document.getElementById('cpf_colaborador_popup');
        var tipo = document.getElementById('tipo_documento_colaborador_popup');
        if (!input || !tipo) return;
        var cpf = tipo.value === 'cpf';
        input.placeholder = cpf ? '000.000.000-00' : '00.000.000/0000-00';
        input.maxLength = cpf ? 14 : 18;
        input.value = (cpf ? mascaraCpfColaborador : mascaraCnpjColaborador)(input.value);
    }

    function definirDocumentoColaborador(valor) {
        var tipo = document.getElementById('tipo_documento_colaborador_popup');
        var input = document.getElementById('cpf_colaborador_popup');
        if (!tipo || !input) return;
        var digitos = String(valor || '').replace(/\D/g, '');
        tipo.value = digitos.length > 11 ? 'cnpj' : 'cpf';
        input.value = valor || '';
        atualizarDocumentoColaborador();
    }

    function selecionarCargoColaborador(valor) {
        var select = document.getElementById('cargo_colaborador_popup');
        if (!select) return;
        valor = valor || '';
        if (valor && !select.querySelector('option[value="' + valor.replace(/"/g, '\\"') + '"]')) {
            var opcao = document.createElement('option');
            opcao.value = valor;
            opcao.textContent = valor;
            select.appendChild(opcao);
        }
        select.value = valor;
    }

    $(document).on('input', '#cpf_colaborador_popup', atualizarDocumentoColaborador);
    $(document).on('change', '#tipo_documento_colaborador_popup', atualizarDocumentoColaborador);

    function abrirCadastroColaborador() {
        $('#modalListaColaboradores').modal('hide');
        $('#form-colaborador-popup')[0].reset();
        $('#colaborador_id_popup').val('');
        $('#titulo-modal-colaborador').html('<i class="fas fa-users me-1"></i>Cadastrar Colaborador');
        // Mostrar campos simples para cadastro
        $('#div-nome-simples-colaborador').show();
        $('#div-nome-simples-colaborador-cpf').show();
        $('#div-nomes-multiplos-colaborador').hide();
        $('#div-telefones-vinculados-colaborador').hide();
        $('#div-telefones-vinculacao-cadastro').show();
        // Mostrar todos os campos novos
        $('#div-campos-login-perfil').show();
        $('#div-campos-endereco-1').show();
        $('#div-campos-endereco-2').show();
        $('#div-campos-email').show();
        
        $('#ativar_login_colaborador_popup').prop('checked', false);
        $('#senha_colaborador_popup').prop('disabled', false).val('').attr('placeholder', 'Informe a senha');
        $('#perfil_colaborador_popup').prop('disabled', false).val('');
        $('#login_colaborador_popup').val('');
        
        $('#ativar_login_colaborador_popup').off('change').on('change', function() {
            if ($(this).is(':checked') && !$('#login_colaborador_popup').val()) {
                var nomeLogin = $('#nome_colaborador_popup').val().trim().toLowerCase().replace(/\s+/g, '.');
                $('#login_colaborador_popup').val(nomeLogin);
            }
            if (!$(this).is(':checked')) {
                $('#login_colaborador_popup').val('');
            }
        });
        
        $('#modalCadastroColaborador').modal('show');
    }
    
    function editarColaborador(id) {
        $('#modalListaColaboradores').modal('hide');
        
        // Fechar modal de cadastro se estiver aberto
        $('#modalCadastroColaborador').modal('hide');
        
        // Aguardar um pouco para garantir que o modal foi fechado
        setTimeout(function() {
            // Resetar formulário
            $('#form-colaborador-popup')[0].reset();
            $('#colaborador_id_popup').val(id);
            $('#titulo-modal-colaborador').html('<i class="fas fa-users me-1"></i>Editar Colaborador');
            
            // Mostrar campos simples, esconder textarea múltiplos
            $('#div-nomes-multiplos-colaborador').hide();
            $('#div-nome-simples-colaborador').show();
            $('#div-nome-simples-colaborador-cpf').show();
            $('#div-telefones-vinculados-colaborador').show();
            $('#div-telefones-vinculacao-cadastro').hide();
            // Mostrar todos os campos novos
            $('#div-campos-login-perfil').show();
            $('#div-campos-endereco-1').show();
            $('#div-campos-endereco-2').show();
            $('#div-campos-email').show();
            
            // Carregar dados do colaborador
            $.ajax({
                url: '{{ url("/telecom-colaboradores") }}/' + id + '/edit',
                type: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success && response.colaborador) {
                        var colaborador = response.colaborador;
                        
                        // Preencher campos
                        $('#colaborador_id_popup').val(colaborador.id || '');
                        $('#id_empresa_colaborador_popup').val(colaborador.id_empresa || '');
                        $('#nome_colaborador_popup').val(colaborador.nome_colaborador || '');
                        
                        // CPF
                        var cpfValue = colaborador.cpf || '';
                        if (cpfValue.startsWith('TEMP-')) {
                            cpfValue = ''; // Limpar CPF temporário
                        }
                        definirDocumentoColaborador(cpfValue);
                        
                        // Novos campos - Login agora é checkbox
                        var temLogin = colaborador.login && colaborador.login.trim() !== '';
                        $('#ativar_login_colaborador_popup').prop('checked', temLogin);
                        $('#login_colaborador_popup').val(colaborador.login || '');
                        $('#senha_colaborador_popup').prop('disabled', false).val('').attr('placeholder', 'Deixe em branco para manter a senha atual');
                        $('#perfil_colaborador_popup').prop('disabled', false).val(colaborador.perfil || '');
                        $('#cidade_colaborador_popup').val(colaborador.cidade || '');
                        $('#uf_colaborador_popup').val(colaborador.uf || '');
                        $('#cep_colaborador_popup').val(colaborador.cep || '');
                        $('#endereco_colaborador_popup').val(colaborador.endereco || '');
                        $('#bairro_colaborador_popup').val(colaborador.bairro || '');
                        selecionarCargoColaborador(colaborador.cargo || '');
                        $('#email_contato_colaborador_popup').val(colaborador.email_contato || '');
                        
                        // Carregar telefones vinculados
                        if (response.telefones && response.telefones.length > 0) {
                            var tbody = $('#tbody-telefones-vinculados-colaborador');
                            tbody.empty();
                            
                            response.telefones.forEach(function(tel) {
                                var row = '<tr>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.plano || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' +
                                    '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefoneColaborador(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                    '<i class="fas fa-unlink"></i> Remover' +
                                    '</button>' +
                                    '</td>' +
                                    '</tr>';
                                tbody.append(row);
                            });
                        } else {
                            var tbody = $('#tbody-telefones-vinculados-colaborador');
                            tbody.empty();
                            tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este colaborador.</td></tr>');
                        }
                        
                        // Mostrar modal
                        $('#modalCadastroColaborador').modal('show');
                        
                        // Adicionar listener para checkbox de ativar login (se ainda não foi adicionado)
                        $('#ativar_login_colaborador_popup').off('change').on('change', function() {
                            if ($(this).is(':checked') && !$('#login_colaborador_popup').val()) {
                                var nomeLogin = $('#nome_colaborador_popup').val().trim().toLowerCase().replace(/\s+/g, '.');
                                $('#login_colaborador_popup').val(nomeLogin);
                            }
                            if (!$(this).is(':checked')) {
                                $('#login_colaborador_popup').val('');
                            }
                        });
                    } else {
                        alert('Erro ao carregar dados do colaborador.');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar colaborador:', {xhr: xhr, status: status, error: error});
                    alert('Erro ao carregar dados do colaborador. Status: ' + xhr.status);
                }
            });
        }, 300);
    }
    
    // Função para desvincular telefone do colaborador
    function desvincularTelefoneColaborador(telefoneId, numeroTelefone) {
        if (!confirm('Deseja realmente desvincular o telefone ' + numeroTelefone + ' deste colaborador?')) {
            return;
        }
        
        $.ajax({
            url: '{{ url("/telecom-telefones") }}/' + telefoneId + '/desvincular-colaborador',
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('✅ ' + (response.message || 'Telefone desvinculado com sucesso!'));
                    
                    // Recarregar a lista completa de telefones vinculados
                    var colaboradorId = $('#colaborador_id_popup').val();
                    if (colaboradorId) {
                        // Recarregar dados do colaborador (que inclui telefones)
                        $.ajax({
                            url: '{{ url("/telecom-colaboradores") }}/' + colaboradorId + '/edit',
                            type: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            success: function(response) {
                                if (response.success && response.telefones) {
                                    var tbody = $('#tbody-telefones-vinculados-colaborador');
                                    tbody.empty();
                                    
                                    if (response.telefones.length > 0) {
                                        response.telefones.forEach(function(tel) {
                                            var row = '<tr>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.plano || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' +
                                                '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefoneColaborador(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                                '<i class="fas fa-unlink"></i> Remover' +
                                                '</button>' +
                                                '</td>' +
                                                '</tr>';
                                            tbody.append(row);
                                        });
                                    } else {
                                        tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este colaborador.</td></tr>');
                                    }
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error('Erro ao recarregar telefones:', error);
                            }
                        });
                    }
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao desvincular telefone:', {xhr: xhr, status: status, error: error});
                var errorMsg = 'Erro ao desvincular telefone.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg = 'Telefone não encontrado.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor.';
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Tornar função globalmente acessível
    window.desvincularTelefoneColaborador = desvincularTelefoneColaborador;
    
    function excluirColaborador(id, nomeColaborador, isAtivo) {
        // Determinar ação baseada no status atual
        var acao = isAtivo ? 'desativar' : 'ativar';
        var novoStatus = isAtivo ? 'inativo' : 'ativo';
        
        // Montar mensagem de confirmação
        var mensagem = '⚠️ ATENÇÃO!\n\n';
        mensagem += 'Ao confirmar esta solicitação, o colaborador será marcado como ' + novoStatus + '.\n\n';
        mensagem += 'Colaborador: "' + nomeColaborador + '"\n';
        mensagem += 'Ação: ' + (isAtivo ? 'Desativar' : 'Ativar') + '\n\n';
        mensagem += 'O registro NÃO será excluído, apenas o status será alterado.\n\n';
        mensagem += 'Deseja continuar?';
        
        // Mostrar alerta de confirmação
        if (!confirm(mensagem)) {
            // Usuário cancelou
            return;
        }
        
        // Usuário confirmou - executar desativação/ativação
        executarExclusaoColaborador(id, !isAtivo);
    }

    function removerColaborador(id, nomeColaborador, qtdTelefones) {
        qtdTelefones = parseInt(qtdTelefones, 10) || 0;
        if (qtdTelefones > 0) {
            alert('Não é possível excluir o colaborador "' + nomeColaborador + '".\n\nExistem ' + qtdTelefones + ' telefone(s) vinculado(s) a este nome.\nDesvincule os telefones antes de excluir.');
            return;
        }
        if (!confirm('Excluir definitivamente o colaborador "' + nomeColaborador + '"?\n\nSó é permitido porque não há telefones vinculados.\nEsta ação não pode ser desfeita.')) {
            return;
        }

        $.ajax({
            url: '{{ url("/telecom-colaboradores") }}/' + id + '/excluir',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            dataType: 'json',
            success: function(response) {
                if (response && response.success) {
                    alert('✅ ' + (response.message || 'Colaborador excluído com sucesso!'));
                    carregarListaColaboradores();
                } else {
                    alert('❌ ' + (response.message || 'Não foi possível excluir o colaborador.'));
                }
            },
            error: function(xhr) {
                var errorMsg = 'Erro ao excluir colaborador.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function executarExclusaoColaborador(id, ativar) {
        var acao = ativar ? 'ativando' : 'desativando';
        console.log('=== INICIANDO ALTERAÇÃO STATUS COLABORADOR ===', {colaborador_id: id, acao: acao, versao: '2.0'});
        
        // Mostrar indicador de carregamento
        var btnExcluir = $('button[onclick*="excluirColaborador(' + id + ')"]');
        var textoOriginal = btnExcluir.html();
        btnExcluir.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> ' + (ativar ? 'Ativando...' : 'Desativando...'));
        
        // IMPORTANTE: Usar a rota POST /telecom-colaboradores/{id}/delete (que agora apenas desativa)
        var urlExclusao = '{{ url("/telecom-colaboradores") }}/' + id + '/delete';
        console.log('✅ URL de alteração de status (POST):', urlExclusao);
        console.log('✅ Método: POST');
        console.log('✅ ID:', id);
        console.log('✅ Ação:', ativar ? 'ATIVAR' : 'DESATIVAR');
        
        $.ajax({
            url: urlExclusao,
            type: 'POST',
            method: 'POST',
            data: {
                status: ativar ? 1 : 0,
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
                    // Montar mensagem de sucesso
                    var mensagemSucesso = '✅ ' + (response.message || 'Status do colaborador alterado com sucesso!');
                    
                    alert(mensagemSucesso);
                    // Recarregar lista de colaboradores
                    setTimeout(function() {
                        carregarListaColaboradores();
                    }, 500);
                } else {
                    // Erro na resposta
                    var erroCompleto = '❌ Erro: ' + (response.message || 'Não foi possível alterar o status do colaborador.');
                    alert(erroCompleto);
                }
            },
            error: function(xhr, status, error) {
                console.error('=== ERRO NA ALTERAÇÃO DE STATUS ===', {
                    status: xhr.status,
                    statusText: status,
                    error: error,
                    responseText: xhr.responseText,
                    responseJSON: xhr.responseJSON
                });
                
                // Restaurar botão
                btnExcluir.prop('disabled', false).html(textoOriginal);
                
                var errorMsg = 'Erro ao alterar status do colaborador.';
                
                // Tentar extrair mensagem de erro da resposta
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Handler antigo removido - agora o botão abre a lista de centros de custo (ver função abaixo linha ~8304)
    
    // Prévia dos nomes de centro de custo no popup
    $('#nome_cc_popup').on('input', function() {
        var texto = $(this).val();
        var linhas = texto.split('\n');
        var nomesValidos = [];
        
        $.each(linhas, function(index, linha) {
            var nome = linha.trim();
            if (nome !== '') {
                nomesValidos.push(nome);
            }
        });
        
        // Remover duplicatas
        nomesValidos = [...new Set(nomesValidos)];
        
        // Atualizar contador
        var contador = $('#contador-nomes-popup');
        
        if (nomesValidos.length > 1) {
            contador.html('<i class="fas fa-info-circle"></i> <strong>' + nomesValidos.length + ' centros de custo</strong> serão criados com a mesma empresa e nível selecionados.');
            contador.removeClass('text-info').addClass('text-success');
        } else if (nomesValidos.length === 1) {
            contador.html('<i class="fas fa-info-circle"></i> <strong>1 centro de custo</strong> será criado.');
            contador.removeClass('text-success').addClass('text-info');
        } else {
            contador.html('');
        }
    });
    
    // Função para salvar empresa
    function salvarEmpresaPopup() {
        var empresaId = $('#empresa_id_popup').val();
        var formData = {
            nome_fantasia: $('#form-empresa-popup input[name="nome_fantasia"]').val(),
            razao_social: $('#form-empresa-popup input[name="razao_social"]').val(),
            cnpj: $('#form-empresa-popup input[name="cnpj"]').val(),
            nome_contato: $('#form-empresa-popup input[name="nome_contato"]').val(),
            telefone_contato: $('#form-empresa-popup input[name="telefone_contato"]').val(),
            email_contato: $('#form-empresa-popup input[name="email_contato"]').val(),
            endereco: $('#form-empresa-popup input[name="endereco"]').val(),
            bairro: $('#form-empresa-popup input[name="bairro"]').val(),
            cep: $('#form-empresa-popup input[name="cep"]').val(),
            cidade: $('#form-empresa-popup input[name="cidade"]').val(),
            uf: $('#form-empresa-popup input[name="uf"]').val(),
            percentual_faturamento: $('#form-empresa-popup input[name="percentual_faturamento"]').val(),
            status: $('#form-empresa-popup input[name="status"]').is(':checked') ? 1 : 0,
            _token: '{{ csrf_token() }}'
        };
        
        if (!formData.nome_fantasia || !formData.razao_social || !formData.cnpj) {
            alert('Por favor, preencha todos os campos obrigatórios.');
            return;
        }
        
        var url, metodo;
        
        // Se tem ID, é edição
        if (empresaId && empresaId !== '') {
            // Usar rota nomeada com o ID
            url = '{{ url("/telecom-empresas") }}/' + empresaId;
            metodo = 'POST'; // Laravel usa POST com _method para PUT
            formData._method = 'PUT';
        } else {
            url = '{{ route("telecom-empresas.store") }}';
            metodo = 'POST';
        }
        
        console.log('Salvando empresa:', {
            url: url, 
            metodo: metodo, 
            empresaId: empresaId, 
            formDataKeys: Object.keys(formData),
            temEmpresaId: !!empresaId
        });
        
        $.ajax({
            url: url,
            type: metodo,
            data: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            dataType: 'json',
            success: function(response) {
                console.log('Resposta recebida:', response);
                if (response.success) {
                    alert(empresaId ? '✅ Empresa atualizada com sucesso!' : '✅ Empresa cadastrada com sucesso!');
                    $('#modalCadastroEmpresa').modal('hide');
                    $('#form-empresa-popup')[0].reset();
                    $('#empresa_id_popup').val('');
                    
                    // Recarregar a página para atualizar os selects
                    location.reload();
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.log('Erro AJAX:', {xhr: xhr, status: status, error: error});
                console.log('Status HTTP:', xhr.status);
                console.log('Response Text:', xhr.responseText);
                console.log('Response JSON:', xhr.responseJSON);
                
                // Se o status for 200 mas caiu no error, pode ser problema de parsing
                if (xhr.status === 200 || xhr.status === 201) {
                    alert(empresaId ? '✅ Empresa atualizada com sucesso!' : '✅ Empresa cadastrada com sucesso!');
                    $('#modalCadastroEmpresa').modal('hide');
                    $('#form-empresa-popup')[0].reset();
                    $('#empresa_id_popup').val('');
                    location.reload();
                    return;
                }
                
                var errorMsg = empresaId ? 'Erro ao atualizar empresa.' : 'Erro ao cadastrar empresa.';
                var errorsDetalhes = '';
                
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    if (xhr.responseJSON.errors) {
                        errorsDetalhes = '\n\nDetalhes:\n';
                        $.each(xhr.responseJSON.errors, function(key, value) {
                            errorsDetalhes += key + ': ' + value[0] + '\n';
                        });
                    }
                } else if (xhr.status === 404) {
                    errorMsg = 'Empresa não encontrada.';
                } else if (xhr.status === 422) {
                    errorMsg = 'Erro de validação. Verifique os dados informados.';
                    if (xhr.responseText) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response.errors) {
                                errorsDetalhes = '\n\nDetalhes:\n';
                                $.each(response.errors, function(key, value) {
                                    errorsDetalhes += key + ': ' + value[0] + '\n';
                                });
                            }
                        } catch(e) {}
                    }
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor. Tente novamente.';
                } else if (xhr.status === 403) {
                    errorMsg = 'Você não tem permissão para realizar esta ação.';
                } else if (xhr.status === 419) {
                    errorMsg = 'Sessão expirada. Por favor, recarregue a página e tente novamente.';
                }
                
                alert('❌ ' + errorMsg + errorsDetalhes);
            }
        });
    }
    
    // Função para salvar operadora
    function salvarOperadoraPopup() {
        var formData = {
            nome_operadora: $('#form-operadora-popup input[name="nome_operadora"]').val(),
            status: $('#form-operadora-popup input[name="status"]').is(':checked') ? 1 : 0,
            _token: '{{ csrf_token() }}'
        };
        
        if (!formData.nome_operadora) {
            alert('Por favor, preencha o nome da operadora.');
            return;
        }
        
        $.ajax({
            url: '{{ route("telecom-operadoras.store") }}',
            type: 'POST',
            data: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response.success) {
                    alert('✓ Operadora cadastrada com sucesso!');
                    $('#modalCadastroOperadora').modal('hide');
                    location.reload(); // Recarregar para atualizar selects
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr) {
                var errorMsg = 'Erro ao cadastrar operadora.';
                
                if (xhr.responseJSON?.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 422) {
                    errorMsg = 'Já existe uma operadora com este nome.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor. Tente novamente.';
                }
                
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Função para salvar conta
    function salvarContaPopup() {
        var contaId = $('#conta_id_popup').val();
        var formData = {
            id_empresa: $('#id_empresa_popup').val(),
            id_operadora: $('#id_operadora_popup').val(),
            nome_conta: $('#nome_conta_popup').val(),
            agrupador_conta: $('#agrupador_conta_popup').val(),
            status: $('#status_conta_popup').is(':checked') ? 1 : 0,
            _token: '{{ csrf_token() }}'
        };
        
        if (!formData.id_empresa || !formData.id_operadora || !formData.nome_conta) {
            alert('Por favor, preencha todos os campos obrigatórios.');
            return;
        }
        
        var url = contaId ? '{{ url("/telecom-contas") }}/' + contaId : '{{ route("telecom-contas.store") }}';
        var method = contaId ? 'PUT' : 'POST';
        
        if (contaId) {
            formData._method = 'PUT';
        }
        
        $.ajax({
            url: url,
            type: method === 'PUT' ? 'POST' : 'POST',
            data: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            dataType: 'json',
            success: function(response) {
                console.log('Resposta recebida (Conta):', response);
                if (response.success) {
                    alert('✅ Conta ' + (contaId ? 'atualizada' : 'cadastrada') + ' com sucesso!');
                    $('#modalCadastroConta').modal('hide');
                    $('#form-conta-popup')[0].reset();
                    $('#conta_id_popup').val('');
                    // Recarregar lista de contas
                    setTimeout(function() {
                        carregarListaContas();
                    }, 300);
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.log('Erro AJAX (Conta):', xhr, status, error);
                console.log('Status:', xhr.status);
                console.log('Response:', xhr.responseText);
                
                var errorMsg = 'Erro ao ' + (contaId ? 'atualizar' : 'cadastrar') + ' conta.';
                
                if (xhr.responseJSON?.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 422) {
                    errorMsg = 'Já existe uma conta com este nome para esta operadora.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor. Tente novamente.';
                }
                
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Função para salvar colaborador(es)
    function salvarColaboradorPopup() {
        var colaboradorId = $('#colaborador_id_popup').val();
        var idEmpresa = $('#id_empresa_colaborador_popup').val();
        
        if (!idEmpresa) {
            alert('Por favor, selecione uma empresa.');
            return;
        }
        
        // Verificar se é edição ou cadastro
        if (colaboradorId && colaboradorId !== '') {
            // EDIÇÃO: usar campos simples (nome_colaborador e cpf)
            var nomeColaborador = $('#nome_colaborador_popup').val();
            
            if (!nomeColaborador || nomeColaborador.trim() === '') {
                alert('Por favor, informe o nome do colaborador.');
                return;
            }
            
            // Verificar se login está ativado
            var ativarLogin = $('#ativar_login_colaborador_popup').is(':checked');
            var loginValue = ativarLogin ? $('#login_colaborador_popup').val() || null : null;
            
            var formData = {
                nome_colaborador: nomeColaborador,
                cpf: $('#cpf_colaborador_popup').val() || null,
                id_empresa: idEmpresa,
                login: loginValue,
                senha: ($('#senha_colaborador_popup').val() || '').trim() || null,
                perfil: $('#perfil_colaborador_popup').val() || null,
                cidade: $('#cidade_colaborador_popup').val() || null,
                uf: $('#uf_colaborador_popup').val() || null,
                cep: $('#cep_colaborador_popup').val() || null,
                endereco: $('#endereco_colaborador_popup').val() || null,
                bairro: $('#bairro_colaborador_popup').val() || null,
                cargo: $('#cargo_colaborador_popup').val() || null,
                email_contato: $('#email_contato_colaborador_popup').val() || null,
                _method: 'PUT',
                _token: '{{ csrf_token() }}'
            };
            
            var url = '{{ url("/telecom-colaboradores") }}/' + colaboradorId;
            
            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('✅ Colaborador atualizado com sucesso!');
                        $('#modalCadastroColaborador').modal('hide');
                        $('#form-colaborador-popup')[0].reset();
                        $('#colaborador_id_popup').val('');
                        // Recarregar lista de colaboradores
                        setTimeout(function() {
                            carregarListaColaboradores();
                        }, 300);
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao atualizar colaborador.';
                    if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    alert('❌ ' + errorMsg);
                }
            });
        } else {
            // CADASTRO: usar campos simples para um único colaborador
            var nomeColaborador = $('#nome_colaborador_popup').val();
            
            if (!nomeColaborador || nomeColaborador.trim() === '') {
                alert('Por favor, informe o nome do colaborador.');
                return;
            }
            
            // Verificar se login está ativado
            var ativarLogin = $('#ativar_login_colaborador_popup').is(':checked');
            var loginValue = ativarLogin ? $('#login_colaborador_popup').val() || null : null;
            
            var formData = {
                nome_colaborador: nomeColaborador,
                cpf: $('#cpf_colaborador_popup').val() || null,
                id_empresa: idEmpresa,
                login: loginValue,
                senha: ($('#senha_colaborador_popup').val() || '').trim() || null,
                perfil: $('#perfil_colaborador_popup').val() || null,
                cidade: $('#cidade_colaborador_popup').val() || null,
                uf: $('#uf_colaborador_popup').val() || null,
                cep: $('#cep_colaborador_popup').val() || null,
                endereco: $('#endereco_colaborador_popup').val() || null,
                bairro: $('#bairro_colaborador_popup').val() || null,
                cargo: $('#cargo_colaborador_popup').val() || null,
                email_contato: $('#email_contato_colaborador_popup').val() || null,
                telefones_vinculacao: $('#telefones_vinculacao_popup').val() || null,
                _token: '{{ csrf_token() }}'
            };
            
            $.ajax({
                url: '{{ route("telecom-colaboradores.store") }}',
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('✅ ' + (response.message || 'Colaborador cadastrado com sucesso!'));
                        $('#modalCadastroColaborador').modal('hide');
                        $('#form-colaborador-popup')[0].reset();
                        // Recarregar lista de colaboradores
                        setTimeout(function() {
                            carregarListaColaboradores();
                        }, 300);
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao cadastrar colaborador.';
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
    }
    
    // Tornar funções de colaborador acessíveis globalmente
    window.carregarListaColaboradores = carregarListaColaboradores;
    window.editarColaborador = editarColaborador;
    window.abrirCadastroColaborador = abrirCadastroColaborador;
    window.excluirColaborador = excluirColaborador;
    window.removerColaborador = removerColaborador;
    window.executarExclusaoColaborador = executarExclusaoColaborador;
    window.salvarColaboradorPopup = salvarColaboradorPopup;
    
    // ==================== FUNÇÕES PARA PLANOS ====================
    
    // Botão Planos - abre lista de planos
    $(document).off('click.cadastroRapidoPlano', '#btn-cadastro-plano-popup').on('click.cadastroRapidoPlano', '#btn-cadastro-plano-popup', function() {
        // Limpar filtros ao abrir
        $('#filtro-empresa-planos').val('');
        $('#filtro-nome-planos').val('');
        $('#filtro-status-planos').val('');
        
        // Não carregar automaticamente - esperar filtro
        var tbody = $('#tbody-lista-planos');
        tbody.empty();
        tbody.append('<tr><td colspan="5" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar planos.</td></tr>');
        $('#modalListaPlanos').modal('show');
    });
    
    // Event delegation para filtros de planos
    $(document).on('change', '#filtro-empresa-planos', function() {
        carregarListaPlanos();
    });
    
    $(document).on('change', '#filtro-status-planos', function() {
        carregarListaPlanos();
    });
    
    // Debounce para o campo de busca por nome
    var timeoutBuscaPlano;
    $(document).on('keyup', '#filtro-nome-planos', function() {
        clearTimeout(timeoutBuscaPlano);
        timeoutBuscaPlano = setTimeout(function() {
            carregarListaPlanos();
        }, 500);
    });
    
    function carregarListaPlanos() {
        // Obter filtros
        var empresaId = $('#filtro-empresa-planos').val();
        var nomePlano = $('#filtro-nome-planos').val();
        var statusFiltro = $('#filtro-status-planos').val();
        
        // Verificar se pelo menos um filtro foi aplicado
        var temFiltro = (empresaId && empresaId !== '') || 
                        (nomePlano && nomePlano.trim() !== '') || 
                        (statusFiltro && statusFiltro !== '');
        
        // Se não tiver filtro, mostrar mensagem
        if (!temFiltro) {
            var tbody = $('#tbody-lista-planos');
            tbody.empty();
            tbody.append('<tr><td colspan="5" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar planos.</td></tr>');
            return;
        }
        
        var dadosFiltro = { format: 'json' };
        if (empresaId && empresaId !== '') {
            dadosFiltro.empresa = empresaId;
        }
        if (nomePlano && nomePlano.trim() !== '') {
            dadosFiltro.search = nomePlano.trim();
        }
        if (statusFiltro && statusFiltro !== '') {
            dadosFiltro.status = statusFiltro;
        }
        
        $.ajax({
            url: '{{ route("telecom-planos.index") }}',
            type: 'GET',
            data: dadosFiltro,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                console.log('Resposta do servidor (Planos):', response);
                var tbody = $('#tbody-lista-planos');
                tbody.empty();
                
                if (response && response.planos && response.planos.length > 0) {
                    console.log('Encontrados ' + response.planos.length + ' planos');
                    response.planos.forEach(function(plano) {
                        var valorDisplay = plano.valor ? 'R$ ' + parseFloat(plano.valor).toFixed(2).replace('.', ',') : '-';
                        var qtdTelefones = parseInt(plano.qtd_telefones != null ? plano.qtd_telefones : (plano.telefones_count || 0), 10) || 0;
                        var qtdBadge = qtdTelefones > 0
                            ? '<span class="badge badge-info" title="' + qtdTelefones + ' telefone(s) vinculado(s) — plano em uso">' + qtdTelefones + '</span>'
                            : '<span class="badge badge-secondary" title="Nenhum telefone vinculado — plano não usado">0</span>';
                        
                        var row = '<tr>' +
                            '<td>' + (plano.empresa || '-') + '</td>' +
                            '<td>' + (plano.nome_plano || '-') + '</td>' +
                            '<td>' + valorDisplay + '</td>' +
                            '<td style="text-align:center;">' + qtdBadge + '</td>' +
                            '<td>' +
                            '<button type="button" class="btn btn-sm btn-warning mr-1" onclick="editarPlano(' + plano.id + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-edit"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm btn-danger" onclick="excluirPlano(' + plano.id + ', \'' + (plano.nome_plano || 'Plano').replace(/'/g, "\\'") + '\', ' + qtdTelefones + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-trash"></i> Excluir' +
                            '</button>' +
                            '</td>' +
                            '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="5" class="text-center text-muted">Nenhum plano encontrado com os filtros aplicados.</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar lista de planos:', {xhr: xhr, status: status, error: error});
                console.error('Response Text:', xhr.responseText);
                console.error('Status Code:', xhr.status);
                var tbody = $('#tbody-lista-planos');
                tbody.empty();
                var errorMsg = 'Erro ao carregar planos.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                tbody.append('<tr><td colspan="5" class="text-center text-danger">' + errorMsg + '</td></tr>');
            }
        });
    }
    
    function abrirCadastroPlano() {
        $('#modalListaPlanos').modal('hide');
        $('#form-plano-popup')[0].reset();
        $('#plano_id_popup').val('');
        $('#titulo-modal-plano').html('<i class="fas fa-mobile-alt me-1"></i>Cadastrar Plano');
        // Mostrar campos de cadastro
        $('#div-telefones-vinculados-plano').hide();
        $('#div-telefones-vinculacao-cadastro-plano').show();
        $('#div-telefones-vinculacao-edicao-plano').hide();
        $('#modalCadastroPlano').modal('show');
    }
    
    function editarPlano(id) {
        $('#modalListaPlanos').modal('hide');
        
        // Fechar modal de cadastro se estiver aberto
        $('#modalCadastroPlano').modal('hide');
        
        // Aguardar um pouco para garantir que o modal foi fechado
        setTimeout(function() {
            // Resetar formulário
            $('#form-plano-popup')[0].reset();
            $('#plano_id_popup').val(id);
            $('#titulo-modal-plano').html('<i class="fas fa-mobile-alt me-1"></i>Editar Plano');
            
            // Mostrar campos de edição
            $('#div-telefones-vinculados-plano').show();
            $('#div-telefones-vinculacao-cadastro-plano').hide();
            $('#div-telefones-vinculacao-edicao-plano').show();
            
            // Carregar dados do plano
            $.ajax({
                url: '{{ url("/telecom-planos") }}/' + id + '/edit',
                type: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success && response.plano) {
                        var plano = response.plano;
                        
                        // Preencher campos
                        $('#plano_id_popup').val(plano.id || '');
                        $('#id_empresa_plano_popup').val(plano.id_empresa || '');
                        $('#nome_plano_popup').val(plano.nome_plano || '');
                        $('#valor_plano_popup').val(plano.valor || '');
                        $('#status_plano_popup').val(plano.status ? '1' : '0');
                        
                        // Carregar telefones vinculados
                        if (response.telefones && response.telefones.length > 0) {
                            var tbody = $('#tbody-telefones-vinculados-plano');
                            tbody.empty();
                            
                            response.telefones.forEach(function(tel) {
                                var row = '<tr>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.colaborador || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' +
                                    '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefonePlano(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                    '<i class="fas fa-unlink"></i> Remover' +
                                    '</button>' +
                                    '</td>' +
                                    '</tr>';
                                tbody.append(row);
                            });
                        } else {
                            var tbody = $('#tbody-telefones-vinculados-plano');
                            tbody.empty();
                            tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este plano.</td></tr>');
                        }
                        
                        // Limpar campo de telefones de vinculação na edição
                        $('#telefones_vinculacao_edicao_plano_popup').val('');
                        
                        // Mostrar modal
                        $('#modalCadastroPlano').modal('show');
                    } else {
                        alert('Erro ao carregar dados do plano.');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar plano:', {xhr: xhr, status: status, error: error});
                    alert('Erro ao carregar dados do plano. Status: ' + xhr.status);
                }
            });
        }, 300);
    }
    
    function excluirPlano(id, nomePlano, qtdTelefones) {
        qtdTelefones = parseInt(qtdTelefones, 10) || 0;
        if (qtdTelefones > 0) {
            alert('Não é possível excluir o plano "' + nomePlano + '".\n\nExistem ' + qtdTelefones + ' telefone(s) vinculado(s).\nDesvincule os telefones antes de excluir.');
            return;
        }
        if (!confirm('Excluir definitivamente o plano "' + nomePlano + '"?\n\nSó é permitido porque não há telefones vinculados.\nEsta ação não pode ser desfeita.')) {
            return;
        }
        
        executarExclusaoPlano(id);
    }
    
    function executarExclusaoPlano(id) {
        $.ajax({
            url: '{{ url("/telecom-planos") }}/' + id + '/delete',
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('✅ ' + (response.message || 'Plano excluído com sucesso!'));
                    // Recarregar lista de planos
                    setTimeout(function() {
                        carregarListaPlanos();
                    }, 300);
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao excluir plano:', {xhr: xhr, status: status, error: error});
                var errorMsg = 'Erro ao excluir plano.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg = 'Plano não encontrado.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor.';
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function salvarPlanoPopup() {
        var planoId = $('#plano_id_popup').val();
        var idEmpresa = $('#id_empresa_plano_popup').val();
        
        if (!idEmpresa) {
            alert('Por favor, selecione uma empresa.');
            return;
        }
        
        var nomePlano = $('#nome_plano_popup').val();
        if (!nomePlano || nomePlano.trim() === '') {
            alert('Por favor, informe o nome do plano.');
            return;
        }
        
        if (planoId && planoId !== '') {
            // EDIÇÃO
            var formData = {
                nome_plano: nomePlano,
                id_empresa: idEmpresa,
                valor: $('#valor_plano_popup').val() || null,
                status: $('#status_plano_popup').val() || '1',
                telefones_vinculacao_edicao: $('#telefones_vinculacao_edicao_plano_popup').val() || null,
                _method: 'PUT',
                _token: '{{ csrf_token() }}'
            };
            
            var url = '{{ url("/telecom-planos") }}/' + planoId;
            
            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        var mensagem = '✅ Plano atualizado com sucesso!';
                        if (response.telefones_associados !== undefined && response.telefones_associados > 0) {
                            mensagem += ' ' + response.telefones_associados + ' telefone(s) vinculado(s).';
                        }
                        alert(mensagem);
                        
                        // Se foram vinculados telefones, manter modal aberto e recarregar a lista de telefones vinculados
                        if (response.telefones_associados !== undefined && response.telefones_associados > 0) {
                            var planoId = $('#plano_id_popup').val();
                            if (planoId) {
                                // Recarregar telefones vinculados
                                $.ajax({
                                    url: '{{ url("/telecom-planos") }}/' + planoId + '/edit',
                                    type: 'GET',
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Accept': 'application/json'
                                    },
                                    success: function(responseEdit) {
                                        if (responseEdit.success && responseEdit.telefones) {
                                            var tbody = $('#tbody-telefones-vinculados-plano');
                                            tbody.empty();
                                            
                                            if (responseEdit.telefones.length > 0) {
                                                responseEdit.telefones.forEach(function(tel) {
                                                    var row = '<tr>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.colaborador || '-') + '</td>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' +
                                                        '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefonePlano(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                                        '<i class="fas fa-unlink"></i> Remover' +
                                                        '</button>' +
                                                        '</td>' +
                                                        '</tr>';
                                                    tbody.append(row);
                                                });
                                            } else {
                                                tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este plano.</td></tr>');
                                            }
                                            
                                            // Limpar campo de telefones de vinculação
                                            $('#telefones_vinculacao_edicao_plano_popup').val('');
                                        }
                                    },
                                    error: function(xhr, status, error) {
                                        console.error('Erro ao recarregar telefones:', error);
                                    }
                                });
                            }
                        } else {
                            // Limpar campo de telefones de vinculação e fechar modal
                            $('#telefones_vinculacao_edicao_plano_popup').val('');
                            $('#modalCadastroPlano').modal('hide');
                            $('#form-plano-popup')[0].reset();
                            $('#plano_id_popup').val('');
                            
                            // Recarregar lista de planos
                            setTimeout(function() {
                                carregarListaPlanos();
                            }, 300);
                        }
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao atualizar plano.';
                    if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    alert('❌ ' + errorMsg);
                }
            });
        } else {
            // CADASTRO
            var formData = {
                nome_plano: nomePlano,
                id_empresa: idEmpresa,
                valor: $('#valor_plano_popup').val() || null,
                status: $('#status_plano_popup').val() || '1',
                telefones_vinculacao: $('#telefones_vinculacao_plano_popup').val() || null,
                _token: '{{ csrf_token() }}'
            };
            
            $.ajax({
                url: '{{ route("telecom-planos.store") }}',
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('✅ ' + (response.message || 'Plano cadastrado com sucesso!'));
                        $('#modalCadastroPlano').modal('hide');
                        $('#form-plano-popup')[0].reset();
                        // Recarregar lista de planos
                        setTimeout(function() {
                            carregarListaPlanos();
                        }, 300);
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao cadastrar plano.';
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
    }
    
    // Função para desvincular telefone do plano
    function desvincularTelefonePlano(telefoneId, numeroTelefone) {
        if (!confirm('Deseja realmente desvincular o telefone ' + numeroTelefone + ' deste plano?')) {
            return;
        }
        
        $.ajax({
            url: '{{ url("/telecom-telefones") }}/' + telefoneId + '/desvincular-plano',
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('✅ ' + (response.message || 'Telefone desvinculado com sucesso!'));
                    
                    // Recarregar a lista completa de telefones vinculados
                    var planoId = $('#plano_id_popup').val();
                    if (planoId) {
                        $.ajax({
                            url: '{{ url("/telecom-planos") }}/' + planoId + '/edit',
                            type: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            success: function(response) {
                                if (response.success && response.telefones) {
                                    var tbody = $('#tbody-telefones-vinculados-plano');
                                    tbody.empty();
                                    
                                    if (response.telefones.length > 0) {
                                        response.telefones.forEach(function(tel) {
                                            var row = '<tr>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.colaborador || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' +
                                                '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefonePlano(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                                '<i class="fas fa-unlink"></i> Remover' +
                                                '</button>' +
                                                '</td>' +
                                                '</tr>';
                                            tbody.append(row);
                                        });
                                    } else {
                                        tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este plano.</td></tr>');
                                    }
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error('Erro ao recarregar telefones:', error);
                            }
                        });
                    }
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao desvincular telefone:', {xhr: xhr, status: status, error: error});
                var errorMsg = 'Erro ao desvincular telefone.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg = 'Telefone não encontrado.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor.';
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Tornar funções de plano acessíveis globalmente
    window.carregarListaPlanos = carregarListaPlanos;
    window.editarPlano = editarPlano;
    window.abrirCadastroPlano = abrirCadastroPlano;
    window.excluirPlano = excluirPlano;
    window.executarExclusaoPlano = executarExclusaoPlano;
    window.salvarPlanoPopup = salvarPlanoPopup;
    window.desvincularTelefonePlano = desvincularTelefonePlano;
    
    // ==================== FUNÇÕES PARA CENTROS DE CUSTO ====================
    
    // Botão Centro de Custo - abre lista de centros de custo
    $(document).off('click.cadastroRapidoCc', '#btn-cadastro-cc-popup').on('click.cadastroRapidoCc', '#btn-cadastro-cc-popup', function() {
        // Limpar filtros ao abrir
        $('#filtro-empresa-cc').val('');
        $('#filtro-nome-cc').val('');
        $('#filtro-status-cc').val('');
        
        // Não carregar automaticamente - esperar filtro
        var tbody = $('#tbody-lista-cc');
        tbody.empty();
        tbody.append('<tr><td colspan="5" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar centros de custo.</td></tr>');
        $('#modalListaCentrosCusto').modal('show');
    });
    
    // Event delegation para filtros de centros de custo - autofiltro
    $(document).on('change', '#filtro-empresa-cc', function() {
        // Carregar categorias dinamicamente e aplicar filtro automaticamente
        carregarCategoriasParaFiltroCC();
        // Limpar categoria selecionada quando empresa mudar
        $('#filtro-categoria-cc').val('');
        // Aplicar filtro automaticamente se houver outros filtros preenchidos
        setTimeout(function() {
            carregarListaCentrosCusto();
        }, 300);
    });
    
    $(document).on('change', '#filtro-categoria-cc', function() {
        // Aplicar filtro automaticamente quando categoria mudar
        carregarListaCentrosCusto();
    });
    
    $(document).on('change', '#filtro-status-cc', function() {
        // Aplicar filtro automaticamente quando status mudar
        carregarListaCentrosCusto();
    });
    
    // Carregar categorias dinamicamente baseado na empresa selecionada
    // Mesma funcionalidade da listbox de centro de custo na lista de categorias
    function carregarCategoriasParaFiltroCC() {
        var empresaId = $('#filtro-empresa-cc').val();
        var $selectCategoria = $('#filtro-categoria-cc');
        
        $selectCategoria.empty();
        $selectCategoria.append('<option value="">Todas as Categorias</option>');
        
        if (!empresaId || empresaId === '') {
            return;
        }
        
        $.ajax({
            url: '{{ route("telecom-categoria-cc.filtrar") }}',
            type: 'GET',
            data: { id_empresa: empresaId },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success && response.categorias) {
                    response.categorias.forEach(function(categoria) {
                        // Mostrar apenas o nome_categoria da tabela telecom_categoria_cc
                        var option = $('<option>', {
                            value: categoria.id,
                            text: categoria.nome_categoria || 'Categoria #' + categoria.id
                        });
                        $selectCategoria.append(option);
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar categorias:', error);
                console.error('Response:', xhr.responseText);
            }
        });
    }
    
    // Debounce para o campo de busca por nome - autofiltro
    var timeoutBuscaCC;
    $(document).on('keyup', '#filtro-nome-cc', function() {
        clearTimeout(timeoutBuscaCC);
        timeoutBuscaCC = setTimeout(function() {
            carregarListaCentrosCusto();
        }, 500);
    });
    
    // Autofiltro ao pressionar Enter no campo de busca
    $(document).on('keypress', '#filtro-nome-cc', function(e) {
        if (e.which === 13) { // Enter
            clearTimeout(timeoutBuscaCC);
            carregarListaCentrosCusto();
        }
    });
    
    function carregarListaCentrosCusto() {
        // Obter filtros
        var empresaId = $('#filtro-empresa-cc').val();
        var nomeCC = $('#filtro-nome-cc').val();
        var statusFiltro = $('#filtro-status-cc').val();
        
        var categoriaId = $('#filtro-categoria-cc').val();
        
        // Verificar se pelo menos um filtro foi aplicado
        var temFiltro = (empresaId && empresaId !== '') || 
                        (categoriaId && categoriaId !== '') ||
                        (nomeCC && nomeCC.trim() !== '') || 
                        (statusFiltro && statusFiltro !== '');
        
        // Se não tiver filtro, mostrar mensagem
        if (!temFiltro) {
            var tbody = $('#tbody-lista-cc');
            tbody.empty();
            tbody.append('<tr><td colspan="5" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar centros de custo.</td></tr>');
            return;
        }
        
        var categoriaId = $('#filtro-categoria-cc').val();
        
        var dadosFiltro = { format: 'json' };
        if (empresaId && empresaId !== '') {
            dadosFiltro.empresa = empresaId;
        }
        if (categoriaId && categoriaId !== '') {
            dadosFiltro.categoria = categoriaId;
        }
        if (nomeCC && nomeCC.trim() !== '') {
            dadosFiltro.search = nomeCC.trim();
        }
        if (statusFiltro && statusFiltro !== '') {
            dadosFiltro.status = statusFiltro;
        }
        
        $.ajax({
            url: '{{ route("telecom-centro-custo.index") }}',
            type: 'GET',
            data: dadosFiltro,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                console.log('Resposta do servidor (Centros de Custo):', response);
                var tbody = $('#tbody-lista-cc');
                tbody.empty();
                
                if (response && response.centros_custo && response.centros_custo.length > 0) {
                    console.log('Encontrados ' + response.centros_custo.length + ' centros de custo');
                    response.centros_custo.forEach(function(cc) {
                        var statusBadge = cc.status 
                            ? '<span class="badge badge-success" style="font-size: 9px;">Ativo</span>'
                            : '<span class="badge badge-secondary" style="font-size: 9px;">Inativo</span>';
                        
                        var btnDesativarTexto = cc.status ? 'Desativar' : 'Ativar';
                        var btnDesativarIcon = cc.status ? 'fa-ban' : 'fa-check';
                        var btnDesativarClass = cc.status ? 'btn-danger' : 'btn-success';
                        
                        var nivelText = cc.nivel_cc === 1 ? 'C1' : (cc.nivel_cc === 2 ? 'C2' : (cc.nivel_cc === 3 ? 'C3' : ''));
                        var categoriaComNivel = (cc.categoria || '-') + (nivelText ? ' (' + nivelText + ')' : '');
                        var qtdTelefones = parseInt(cc.qtd_telefones != null ? cc.qtd_telefones : 0, 10) || 0;
                        var qtdBadge = qtdTelefones > 0
                            ? '<span class="badge badge-info" title="' + qtdTelefones + ' telefone(s) vinculado(s) — centro de custo em uso">' + qtdTelefones + '</span>'
                            : '<span class="badge badge-secondary" title="Nenhum telefone vinculado — centro de custo não usado">0</span>';
                        
                        var row = '<tr>' +
                            '<td style="font-size: 11px;">' + (cc.empresa || '-') + '</td>' +
                            '<td style="font-size: 11px;">' + categoriaComNivel + '</td>' +
                            '<td style="font-size: 11px;">' + (cc.nome_cc || '-') + '</td>' +
                            '<td style="font-size: 11px; text-align:center;">' + qtdBadge + '</td>' +
                            '<td style="font-size: 11px; width: 230px;">' +
                            '<button type="button" class="btn btn-sm btn-info mr-1" onclick="editarCentroCusto(' + cc.id + ')" style="font-size: 9px; padding: 2px 8px; margin-right: 2px; white-space: nowrap;">' +
                            '<i class="fas fa-edit"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm ' + btnDesativarClass + ' mr-1" onclick="desativarCentroCusto(' + cc.id + ', \'' + (cc.nome_cc || 'Centro de Custo').replace(/'/g, "\\'") + '\', ' + (cc.status ? 'true' : 'false') + ')" style="font-size: 9px; padding: 2px 8px; white-space: nowrap;">' +
                            '<i class="fas ' + btnDesativarIcon + '"></i> ' + btnDesativarTexto +
                            '</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-danger" onclick="removerCentroCusto(' + cc.id + ', \'' + (cc.nome_cc || 'Centro de Custo').replace(/'/g, "\\'") + '\', ' + qtdTelefones + ')" style="font-size: 9px; padding: 2px 8px; white-space: nowrap;">' +
                            '<i class="fas fa-trash"></i> Excluir' +
                            '</button>' +
                            '</td>' +
                            '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="5" class="text-center text-muted">Nenhum centro de custo encontrado com os filtros aplicados.</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar lista de centros de custo:', {xhr: xhr, status: status, error: error});
                var tbody = $('#tbody-lista-cc');
                tbody.empty();
                var errorMsg = 'Erro ao carregar centros de custo.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                tbody.append('<tr><td colspan="5" class="text-center text-danger">' + errorMsg + '</td></tr>');
            }
        });
    }
    
    function abrirCadastroCentroCusto() {
        // Não fechar o modal da lista, apenas ajustar z-index
        $('#form-cc-popup')[0].reset();
        $('#cc_id_popup').val('');
        $('#titulo-modal-cc').html('<i class="fas fa-sitemap me-1"></i>Cadastrar Centro de Custo');
        // Limpar categorias
        $('#id_categoria_cc_popup').empty().append('<option value="">Selecione primeiro a Empresa</option>');
        // Ajustar z-index para ficar na frente do modal da lista
        if ($('#modalListaCentrosCusto').hasClass('show')) {
            // Se o modal da lista estiver aberto, ajustar z-index e abrir sem backdrop
            $('#modalCadastroCentroCusto').css('z-index', '1060');
            $('.modal-backdrop').last().css('z-index', '1055');
            $('#modalCadastroCentroCusto').modal({backdrop: false, show: true});
        } else {
            $('#modalCadastroCentroCusto').css('z-index', '1050');
            $('#modalCadastroCentroCusto').modal('show');
        }
        // Mostrar campos de cadastro
        $('#div-telefones-vinculados-cc').hide();
        $('#div-telefones-vinculacao-cadastro-cc').show();
        $('#div-telefones-vinculacao-edicao-cc').hide();
        $('#info-nivel-cc-cadastro').text('');
    }
    
    // Carregar categorias quando empresa for selecionada
    $(document).on('change', '#id_empresa_cc_popup', function() {
        var empresaId = $(this).val();
        var categoriaSelect = $('#id_categoria_cc_popup');
        
        categoriaSelect.empty().append('<option value="">Carregando...</option>');
        
        if (empresaId) {
            $.ajax({
                url: '{{ route("telecom-centro-custo.categorias-por-empresa") }}',
                type: 'GET',
                data: { empresa_id: empresaId },
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    categoriaSelect.empty();
                    categoriaSelect.append('<option value="">Selecione</option>');
                    
                    if (response.categorias && response.categorias.length > 0) {
                        response.categorias.forEach(function(cat) {
                            categoriaSelect.append('<option value="' + cat.id + '" data-nivel="' + (cat.nivel_cc || 1) + '">' + cat.nome_categoria + '</option>');
                        });
                    }
                },
                error: function() {
                    categoriaSelect.empty().append('<option value="">Erro ao carregar categorias</option>');
                }
            });
        } else {
            categoriaSelect.empty().append('<option value="">Selecione primeiro a Empresa</option>');
        }
    });
    
    // Atualizar informação do nível CC quando categoria for selecionada
    $(document).on('change', '#id_categoria_cc_popup', function() {
        var selectedOption = $(this).find('option:selected');
        var nivelCC = selectedOption.data('nivel') || 1;
        var campoCC = nivelCC == 1 ? 'id_cc1' : (nivelCC == 2 ? 'id_cc2' : 'id_cc3');
        var texto = 'Os telefones serão vinculados ao campo ' + campoCC + ' (Categoria ' + nivelCC + ')';
        
        $('#info-nivel-cc').text(texto);
        $('#info-nivel-cc-cadastro').text(texto);
    });
    
    function editarCentroCusto(id) {
        // Não fechar o modal da lista, apenas ajustar z-index
        // Resetar formulário
        $('#form-cc-popup')[0].reset();
        $('#cc_id_popup').val(id);
        $('#titulo-modal-cc').html('<i class="fas fa-sitemap me-1"></i>Editar Centro de Custo');
        
        // Mostrar campos de edição
        $('#div-telefones-vinculados-cc').show();
        $('#div-telefones-vinculacao-cadastro-cc').hide();
        $('#div-telefones-vinculacao-edicao-cc').show();
        
        // Carregar dados do centro de custo
        $.ajax({
            url: '{{ url("/telecom-centro-custo") }}/' + id + '/edit',
                type: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success && response.centro_custo) {
                        var cc = response.centro_custo;
                        
                        // Preencher campos
                        $('#cc_id_popup').val(cc.id || '');
                        $('#id_empresa_cc_popup').val(cc.id_empresa || '').trigger('change');
                        
                        // Aguardar categorias carregarem
                        setTimeout(function() {
                            $('#id_categoria_cc_popup').val(cc.id_categoria || '');
                            $('#nome_cc_popup').val(cc.nome_cc || '');
                            $('#status_cc_popup').val(cc.status ? '1' : '0');
                            
                            // Atualizar informação do nível CC
                            if (cc.campo_cc) {
                                var texto = 'Os telefones serão vinculados ao campo ' + cc.campo_cc + ' (Categoria ' + (cc.nivel_cc || 1) + ')';
                                $('#info-nivel-cc').text(texto);
                            }
                            
                            // Carregar telefones vinculados
                            if (response.telefones && response.telefones.length > 0) {
                                var tbody = $('#tbody-telefones-vinculados-cc');
                                tbody.empty();
                                
                                response.telefones.forEach(function(tel) {
                                    var row = '<tr>' +
                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.colaborador || '-') + '</td>' +
                                        '<td style="font-size: 10px; padding: 4px;">' +
                                        '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefoneCentroCusto(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\', \'' + (tel.campo_cc || 'id_cc1') + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                        '<i class="fas fa-unlink"></i> Remover' +
                                        '</button>' +
                                        '</td>' +
                                        '</tr>';
                                    tbody.append(row);
                                });
                            } else {
                                var tbody = $('#tbody-telefones-vinculados-cc');
                                tbody.empty();
                                tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este centro de custo.</td></tr>');
                            }
                            
                            // Limpar campo de telefones de vinculação na edição
                            $('#telefones_vinculacao_edicao_cc_popup').val('');
                            
                            // Ajustar z-index para ficar na frente do modal da lista
                            if ($('#modalListaCentrosCusto').hasClass('show')) {
                                // Se o modal da lista estiver aberto, ajustar z-index e abrir sem backdrop
                                $('#modalCadastroCentroCusto').css('z-index', '1060');
                                $('.modal-backdrop').last().css('z-index', '1055');
                                $('#modalCadastroCentroCusto').modal({backdrop: false, show: true});
                            } else {
                                $('#modalCadastroCentroCusto').css('z-index', '1050');
                                $('#modalCadastroCentroCusto').modal('show');
                            }
                        }, 500);
                    } else {
                        alert('Erro ao carregar dados do centro de custo.');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar centro de custo:', {xhr: xhr, status: status, error: error});
                    alert('Erro ao carregar dados do centro de custo. Status: ' + xhr.status);
                }
            });
    }
    
    function desativarCentroCusto(id, nomeCC, estaAtivo) {
        var acao = estaAtivo ? 'desativar' : 'ativar';
        var mensagem = estaAtivo 
            ? 'Deseja realmente desativar o centro de custo "' + nomeCC + '"?\n\nEsta ação irá:\n- Desvincular todos os telefones deste centro de custo (campo id_cc será atualizado para null)\n- Tornar o centro de custo inativo'
            : 'Deseja realmente ativar o centro de custo "' + nomeCC + '"?';
        
        if (!confirm(mensagem)) {
            return;
        }
        
        executarDesativacaoCentroCusto(id, estaAtivo);
    }

    function removerCentroCusto(id, nomeCC, qtdTelefones) {
        qtdTelefones = parseInt(qtdTelefones, 10) || 0;
        if (qtdTelefones > 0) {
            alert('Não é possível excluir o centro de custo "' + nomeCC + '".\n\nExistem ' + qtdTelefones + ' telefone(s) vinculado(s).\nDesvincule os telefones antes de excluir.');
            return;
        }
        if (!confirm('Excluir definitivamente o centro de custo "' + nomeCC + '"?\n\nSó é permitido porque não há telefones vinculados.\nEsta ação não pode ser desfeita.')) {
            return;
        }

        $.ajax({
            url: '{{ url("/telecom-centro-custo") }}/' + id + '/excluir',
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('✅ ' + (response.message || 'Centro de custo excluído com sucesso!'));
                    carregarListaCentrosCusto();
                } else {
                    alert('❌ ' + (response.message || 'Não foi possível excluir o centro de custo.'));
                }
            },
            error: function(xhr) {
                var errorMsg = 'Erro ao excluir centro de custo.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function executarDesativacaoCentroCusto(id, estaAtivo) {
        $.ajax({
            url: '{{ url("/telecom-centro-custo") }}/' + id + '/delete',
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('✅ ' + (response.message || 'Centro de custo ' + (estaAtivo ? 'desativado' : 'ativado') + ' com sucesso!'));
                    // Recarregar lista de centros de custo
                    setTimeout(function() {
                        carregarListaCentrosCusto();
                    }, 300);
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao desativar centro de custo:', {xhr: xhr, status: status, error: error});
                var errorMsg = 'Erro ao desativar centro de custo.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg = 'Centro de custo não encontrado.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor.';
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Função para salvar centro de custo
    function salvarCentroCustoPopup() {
        var ccId = $('#cc_id_popup').val();
        var idEmpresa = $('#id_empresa_cc_popup').val();
        var idCategoria = $('#id_categoria_cc_popup').val();
        var nomeCC = $('#nome_cc_popup').val();
        
        if (!idEmpresa) {
            alert('Por favor, selecione uma empresa.');
            return;
        }
        
        if (!idCategoria) {
            alert('Por favor, selecione uma categoria.');
            return;
        }
        
        if (!nomeCC || nomeCC.trim() === '') {
            alert('Por favor, informe o nome do centro de custo.');
            return;
        }
        
        if (ccId && ccId !== '') {
            // EDIÇÃO
            var formData = {
                nome_cc: nomeCC,
                id_empresa: idEmpresa,
                id_categoria: idCategoria,
                status: $('#status_cc_popup').val() || '1',
                telefones_vinculacao_edicao: $('#telefones_vinculacao_edicao_cc_popup').val() || null,
                _method: 'PUT',
                _token: '{{ csrf_token() }}'
            };
            
            var url = '{{ url("/telecom-centro-custo") }}/' + ccId;
            
            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        var mensagem = '✅ Centro de Custo atualizado com sucesso!';
                        if (response.telefones_associados !== undefined && response.telefones_associados > 0) {
                            mensagem += ' ' + response.telefones_associados + ' telefone(s) vinculado(s).';
                        }
                        alert(mensagem);
                        
                        // Se foram vinculados telefones, manter modal aberto e recarregar a lista de telefones vinculados
                        if (response.telefones_associados !== undefined && response.telefones_associados > 0) {
                            var ccId = $('#cc_id_popup').val();
                            if (ccId) {
                                // Recarregar telefones vinculados
                                editarCentroCusto(ccId);
                                return;
                            }
                        } else {
                            // Limpar campo de telefones de vinculação e fechar modal
                            $('#telefones_vinculacao_edicao_cc_popup').val('');
                            fecharModalCentroCusto();
                            $('#form-cc-popup')[0].reset();
                            $('#cc_id_popup').val('');
                            
                            // Recarregar lista de centros de custo
                            setTimeout(function() {
                                carregarListaCentrosCusto();
                            }, 300);
                        }
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao atualizar centro de custo.';
                    if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    alert('❌ ' + errorMsg);
                }
            });
        } else {
            // CADASTRO
            var formData = {
                nome_cc: nomeCC,
                id_empresa: idEmpresa,
                id_categoria: idCategoria,
                status: $('#status_cc_popup').val() || '1',
                telefones_vinculacao: $('#telefones_vinculacao_cc_popup').val() || null,
                _token: '{{ csrf_token() }}'
            };
            
            $.ajax({
                url: '{{ route("telecom-centro-custo.store") }}',
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        var mensagem = '✅ Centro de Custo criado com sucesso!';
                        if (response.telefones_associados !== undefined && response.telefones_associados > 0) {
                            mensagem += ' ' + response.telefones_associados + ' telefone(s) vinculado(s).';
                        }
                        alert(mensagem);
                        fecharModalCentroCusto();
                        $('#form-cc-popup')[0].reset();
                        $('#cc_id_popup').val('');
                        // Recarregar lista de centros de custo
                        setTimeout(function() {
                            carregarListaCentrosCusto();
                        }, 300);
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao criar centro de custo.';
                    if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    alert('❌ ' + errorMsg);
                }
            });
        }
    }
    
    function desvincularTelefoneCentroCusto(telefoneId, numeroTelefone, campoCC) {
        if (!confirm('Deseja realmente desvincular o telefone ' + numeroTelefone + ' deste centro de custo?')) {
            return;
        }
        
        // Construir URL corretamente
        var url = '{{ url("/telecom-telefones") }}/' + telefoneId + '/desvincular-centro-custo';
        
        $.ajax({
            url: url,
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                campo_cc: campoCC,
                _token: '{{ csrf_token() }}'
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('✅ Telefone desvinculado com sucesso!');
                    // Recarregar dados do centro de custo
                    var ccId = $('#cc_id_popup').val();
                    if (ccId) {
                        editarCentroCusto(ccId);
                    }
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro ao desvincular telefone'));
                }
            },
            error: function(xhr, status, error) {
                var errorMsg = 'Erro ao desvincular telefone.';
                if (xhr.responseJSON?.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Tornar funções de centro de custo acessíveis globalmente
    window.carregarListaCentrosCusto = carregarListaCentrosCusto;
    
    // ========== FUNÇÕES PARA GERENCIAR CATEGORIAS CC ==========
    
    // Alternar entre Categoria e Centro de Custo
    $(document).on('click', '#btn-mostrar-categorias-cc', function() {
        $('#btn-mostrar-categorias-cc').removeClass('btn-outline-primary').addClass('btn-primary');
        $('#btn-mostrar-centros-custo').removeClass('btn-primary').addClass('btn-outline-primary');
        $('#filtros-categorias-cc').show();
        $('#filtros-centros-custo').hide();
        $('#div-lista-categorias-cc').show();
        $('#div-lista-centros-custo').hide();
        // Limpar e resetar filtros de categorias
        $('#filtro-empresa-categorias-cc').val('');
        $('#filtro-categoria-categorias-cc').empty().append('<option value="">Todas as Categorias</option>');
        // Limpar lista
        var tbody = $('#tbody-lista-categorias-cc-modal');
        tbody.empty();
        tbody.append('<tr><td colspan="4" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar categorias.</td></tr>');
    });
    
    $(document).on('click', '#btn-mostrar-centros-custo', function() {
        $('#btn-mostrar-centros-custo').removeClass('btn-outline-primary').addClass('btn-primary');
        $('#btn-mostrar-categorias-cc').removeClass('btn-primary').addClass('btn-outline-primary');
        $('#filtros-centros-custo').show();
        $('#filtros-categorias-cc').hide();
        $('#div-lista-centros-custo').show();
        $('#div-lista-categorias-cc').hide();
    });
    
    // Event delegation para filtros de categorias - autofiltro
    $(document).on('change', '#filtro-empresa-categorias-cc', function() {
        // Carregar categorias da empresa selecionada
        carregarCategoriasParaFiltroCategoriaModal();
        // Limpar categoria selecionada quando empresa mudar
        $('#filtro-categoria-categorias-cc').val('');
        // Aplicar filtro automaticamente
        setTimeout(function() {
            carregarListaCategoriasCC();
        }, 300);
    });
    
    $(document).on('change', '#filtro-categoria-categorias-cc', function() {
        // Aplicar filtro automaticamente quando categoria mudar
        carregarListaCategoriasCC();
    });
    
    // Carregar categorias da empresa selecionada (para filtro na lista de categorias)
    function carregarCategoriasParaFiltroCategoriaModal() {
        var empresaId = $('#filtro-empresa-categorias-cc').val();
        var $selectCategoria = $('#filtro-categoria-categorias-cc');
        
        $selectCategoria.empty();
        $selectCategoria.append('<option value="">Todas as Categorias</option>');
        
        if (!empresaId || empresaId === '') {
            return;
        }
        
        $.ajax({
            url: '{{ route("telecom-categoria-cc.filtrar") }}',
            type: 'GET',
            data: { id_empresa: empresaId },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success && response.categorias) {
                    response.categorias.forEach(function(categoria) {
                        var option = $('<option>', {
                            value: categoria.id,
                            text: categoria.nome_categoria || 'Categoria #' + categoria.id
                        });
                        $selectCategoria.append(option);
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar categorias:', error);
            }
        });
    }
    
    
    
    function carregarListaCategoriasCC() {
        var empresaId = $('#filtro-empresa-categorias-cc').val();
        var categoriaId = $('#filtro-categoria-categorias-cc').val();
        
        var temFiltro = (empresaId && empresaId !== '') || 
                        (categoriaId && categoriaId !== '');
        
        if (!temFiltro) {
            var tbody = $('#tbody-lista-categorias-cc-modal');
            tbody.empty();
            tbody.append('<tr><td colspan="4" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar categorias.</td></tr>');
            return;
        }
        
        var dadosFiltro = { format: 'json' };
        if (empresaId && empresaId !== '') {
            dadosFiltro.empresa = empresaId;
        }
        // Se uma categoria específica foi selecionada, não precisamos filtrar adicionalmente
        // pois a lista já mostrará apenas as categorias da empresa selecionada
        
        $.ajax({
            url: '{{ route("telecom-categoria-cc.index") }}',
            type: 'GET',
            data: dadosFiltro,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                console.log('Resposta do servidor (Categorias):', response);
                var tbody = $('#tbody-lista-categorias-cc-modal');
                tbody.empty();
                
                if (response && response.success && response.categorias && response.categorias.length > 0) {
                    console.log('Encontradas ' + response.categorias.length + ' categorias');
                    response.categorias.forEach(function(categoria) {
                        var btnDesativarTexto = categoria.status ? 'Desativar' : 'Ativar';
                        var btnDesativarIcon = categoria.status ? 'fa-ban' : 'fa-check';
                        var btnDesativarClass = categoria.status ? 'btn-danger' : 'btn-success';
                        
                        var row = '<tr>' +
                            '<td style="font-size: 11px;">' + (categoria.empresa || 'N/A') + '</td>' +
                            '<td style="font-size: 11px;">' + categoria.nome_categoria + '</td>' +
                            '<td style="font-size: 11px;">' + categoria.nivel_cc_nome + '</td>' +
                            '<td style="font-size: 11px; width: 150px;">' +
                                '<button type="button" class="btn btn-sm btn-info" onclick="editarCategoriaCC(' + categoria.id + ')" style="font-size: 9px; padding: 2px 8px; margin-right: 2px; white-space: nowrap;">' +
                                    '<i class="fas fa-edit"></i> Editar' +
                                '</button>' +
                                '<button type="button" class="btn btn-sm ' + btnDesativarClass + '" onclick="desativarCategoriaCC(' + categoria.id + ', \'' + categoria.nome_categoria.replace(/'/g, "\\'") + '\', ' + (categoria.status ? 'true' : 'false') + ')" style="font-size: 9px; padding: 2px 8px; white-space: nowrap;">' +
                                    '<i class="fas ' + btnDesativarIcon + '"></i> ' + btnDesativarTexto +
                                '</button>' +
                            '</td>' +
                        '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="4" class="text-center text-muted" style="font-size: 11px;">Nenhuma categoria encontrada com os filtros aplicados.</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar categorias:', error);
                var tbody = $('#tbody-lista-categorias-cc-modal');
                tbody.empty();
                tbody.append('<tr><td colspan="4" class="text-center text-danger" style="font-size: 11px;">Erro ao carregar categorias.</td></tr>');
            }
        });
    }
    
    function abrirCadastroCategoriaCC() {
        $('#form-categoria-cc-popup')[0].reset();
        $('#categoria_id_popup').val('');
        $('#titulo-modal-categoria-cc').html('<i class="fas fa-tags me-1"></i>Cadastrar Categoria');
        // Ajustar z-index para ficar na frente do modal da lista
        if ($('#modalListaCentrosCusto').hasClass('show')) {
            // Se o modal da lista estiver aberto, ajustar z-index e abrir sem backdrop
            $('#modalCadastroCategoriaCC').css('z-index', '1060');
            $('.modal-backdrop').last().css('z-index', '1055');
            $('#modalCadastroCategoriaCC').modal({backdrop: false, show: true});
        } else {
            $('#modalCadastroCategoriaCC').css('z-index', '1050');
            $('#modalCadastroCategoriaCC').modal('show');
        }
    }
    
    function editarCategoriaCC(id) {
        $.ajax({
            url: '{{ url("/telecom-categoria-cc") }}/' + id + '/edit',
            type: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success && response.categoria) {
                    var cat = response.categoria;
                    $('#categoria_id_popup').val(cat.id);
                    $('#id_empresa_categoria_popup').val(cat.id_empresa);
                    $('#nome_categoria_popup').val(cat.nome_categoria);
                    $('#nivel_cc_popup').val(cat.nivel_cc);
                    $('#status_categoria_popup').val(cat.status ? '1' : '0');
                    $('#titulo-modal-categoria-cc').html('<i class="fas fa-tags me-1"></i>Editar Categoria');
                    // Ajustar z-index para ficar na frente do modal da lista
                    if ($('#modalListaCentrosCusto').hasClass('show')) {
                        // Se o modal da lista estiver aberto, ajustar z-index e abrir sem backdrop
                        $('#modalCadastroCategoriaCC').css('z-index', '1060');
                        $('.modal-backdrop').last().css('z-index', '1055');
                        $('#modalCadastroCategoriaCC').modal({backdrop: false, show: true});
                    } else {
                        $('#modalCadastroCategoriaCC').css('z-index', '1050');
                        $('#modalCadastroCategoriaCC').modal('show');
                    }
                } else {
                    alert('Erro ao carregar dados da categoria.');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar categoria:', error);
                alert('Erro ao carregar dados da categoria.');
            }
        });
    }
    
    function desativarCategoriaCC(id, nomeCategoria, estaAtivo) {
        var acao = estaAtivo ? 'desativar' : 'ativar';
        var acaoTexto = estaAtivo ? 'Desativar' : 'Ativar';
        
        if (!confirm('Tem certeza que deseja ' + acao + ' a categoria "' + nomeCategoria + '"?')) {
            return;
        }
        
        // Similar ao centro de custo, apenas desativar/ativar
        executarDesativacaoCategoriaCC(id, estaAtivo);
    }
    
    function executarDesativacaoCategoriaCC(id, estaAtivo) {
        var url = '{{ url("/telecom-categoria-cc") }}/' + id;
        var novoStatus = estaAtivo ? false : true;
        
        $.ajax({
            url: url,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                status: novoStatus ? 1 : 0,
                _method: 'PUT'
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success) {
                    alert('✓ ' + (response.message || 'Categoria atualizada com sucesso!'));
                    setTimeout(function() {
                        carregarListaCategoriasCC();
                    }, 300);
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao desativar/ativar categoria:', error);
                var errorMsg = 'Erro ao atualizar categoria.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function fecharModalCategoriaCC() {
        // Fechar o modal de cadastro
        $('#modalCadastroCategoriaCC').modal('hide');
        
        // Remover backdrops extras e limpar estilos
        setTimeout(function() {
            // Remover backdrops extras (manter apenas o do modal da lista se existir)
            var backdrops = $('.modal-backdrop');
            if (backdrops.length > 1) {
                // Remove todos os backdrops exceto o primeiro (da lista)
                backdrops.slice(1).remove();
            }
            
            // Ajustar z-index do backdrop restante se houver
            if ($('#modalListaCentrosCusto').hasClass('show')) {
                $('.modal-backdrop').css('z-index', '1040');
                // Garantir que o modal da lista esteja visível
                $('#modalListaCentrosCusto').css('z-index', '1050');
            } else {
                // Se não há modal da lista aberto, remover todos os backdrops
                $('.modal-backdrop').remove();
                // Remover classes do body
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': ''});
            }
            
            // Garantir que o body não fique com overflow hidden se não houver modais
            if ($('.modal.show').length === 0) {
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': ''});
                $('.modal-backdrop').remove();
            }
        }, 300);
    }
    
    function fecharModalCentroCusto() {
        // Fechar o modal de cadastro
        $('#modalCadastroCentroCusto').modal('hide');
        
        // Remover backdrops extras e limpar estilos
        setTimeout(function() {
            // Remover backdrops extras (manter apenas o do modal da lista se existir)
            var backdrops = $('.modal-backdrop');
            if (backdrops.length > 1) {
                // Remove todos os backdrops exceto o primeiro (da lista)
                backdrops.slice(1).remove();
            }
            
            // Ajustar z-index do backdrop restante se houver
            if ($('#modalListaCentrosCusto').hasClass('show')) {
                $('.modal-backdrop').css('z-index', '1040');
                // Garantir que o modal da lista esteja visível
                $('#modalListaCentrosCusto').css('z-index', '1050');
            } else {
                // Se não há modal da lista aberto, remover todos os backdrops
                $('.modal-backdrop').remove();
                // Remover classes do body
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': ''});
            }
            
            // Garantir que o body não fique com overflow hidden se não houver modais
            if ($('.modal.show').length === 0) {
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': ''});
                $('.modal-backdrop').remove();
            }
        }, 300);
    }
    
    function salvarCategoriaCCPopup() {
        var categoriaId = $('#categoria_id_popup').val();
        var idEmpresa = $('#id_empresa_categoria_popup').val();
        var nomeCategoria = $('#nome_categoria_popup').val();
        var nivelCC = $('#nivel_cc_popup').val();
        
        if (!idEmpresa) {
            alert('Por favor, selecione uma empresa.');
            return;
        }
        
        if (!nivelCC) {
            alert('Por favor, selecione um nível CC.');
            return;
        }
        
        if (!nomeCategoria || nomeCategoria.trim() === '') {
            alert('Por favor, informe o nome da categoria.');
            return;
        }
        
        var formData = {
            id_empresa: idEmpresa,
            nome_categoria: nomeCategoria,
            nivel_cc: nivelCC,
            status: $('#status_categoria_popup').val() || '1',
            _token: '{{ csrf_token() }}'
        };
        
        var url, method;
        if (categoriaId && categoriaId !== '') {
            // EDIÇÃO
            url = '{{ url("/telecom-categoria-cc") }}/' + categoriaId;
            method = 'PUT';
            formData._method = 'PUT';
        } else {
            // CADASTRO
            url = '{{ route("telecom-categoria-cc.store") }}';
            method = 'POST';
        }
        
        $.ajax({
            url: url,
            type: method === 'PUT' ? 'POST' : 'POST',
            data: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success) {
                    alert('✓ ' + (response.message || 'Categoria salva com sucesso!'));
                    fecharModalCategoriaCC();
                    setTimeout(function() {
                        carregarListaCategoriasCC();
                    }, 300);
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao salvar categoria:', error);
                var errorMsg = 'Erro ao salvar categoria.';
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
    window.editarCentroCusto = editarCentroCusto;
    window.abrirCadastroCentroCusto = abrirCadastroCentroCusto;
    window.desativarCentroCusto = desativarCentroCusto;
    window.removerCentroCusto = removerCentroCusto;
    window.executarDesativacaoCentroCusto = executarDesativacaoCentroCusto;
    window.salvarCentroCustoPopup = salvarCentroCustoPopup;
    window.abrirCadastroCategoriaCC = abrirCadastroCategoriaCC;
    window.editarCategoriaCC = editarCategoriaCC;
    window.desativarCategoriaCC = desativarCategoriaCC;
    window.executarDesativacaoCategoriaCC = executarDesativacaoCategoriaCC;
    window.salvarCategoriaCCPopup = salvarCategoriaCCPopup;
    window.carregarListaCategoriasCC = carregarListaCategoriasCC;
    window.fecharModalCategoriaCC = fecharModalCategoriaCC;
    window.fecharModalCentroCusto = fecharModalCentroCusto;
    window.desvincularTelefoneCentroCusto = desvincularTelefoneCentroCusto;
    
    // ==================== FIM FUNÇÕES PARA CENTROS DE CUSTO ====================
    
    // Disponibilizar funções globalmente
    window.salvarEmpresaPopup = salvarEmpresaPopup;
    window.salvarOperadoraPopup = salvarOperadoraPopup;
    window.salvarContaPopup = salvarContaPopup;
    window.salvarColaboradorPopup = salvarColaboradorPopup;
    window.salvarCentroCustoPopup = salvarCentroCustoPopup;
    window.salvarPlanoPopup = salvarPlanoPopup;

    @include('tratar-telecom.partials.modais-cadastro-empresa-operadora-conta-scripts')
    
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

