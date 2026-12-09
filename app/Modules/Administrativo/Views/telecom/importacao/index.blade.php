@extends('layouts.app')

@section('title', 'Importar Arquivos Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-upload me-2"></i>Importar Arquivos Telecom
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <a href="{{ route('telecom.cadastro') }}" class="btn btn-secondary btn-sm mb-2">
                            <i class="fas fa-arrow-left me-1"></i>Voltar ao Cadastro
                        </a>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('telecom.cadastro') }}">Telecom</a></li>
                            <li class="breadcrumb-item active">Importar Arquivos</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <!-- Caixa de Links para Abas - Lado esquerdo -->
                <div class="col-md-2">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-link me-2"></i>Navegação
                            </h3>
                        </div>
                        <div class="card-body p-2">
                            <div class="mb-2">
                                <a href="#importar" class="btn btn-primary btn-block btn-sm tab-link active" data-tab="importar">
                                    <i class="fas fa-upload me-2"></i>Importar
                                </a>
                            </div>
                            <div class="mb-2">
                                <a href="#eventos" class="btn btn-info btn-block btn-sm tab-link" data-tab="eventos">
                                    <i class="fas fa-list me-2"></i>Eventos Cobrados
                                </a>
                            </div>
                            <div class="mb-2">
                                <a href="#telefones" class="btn btn-success btn-block btn-sm tab-link" data-tab="telefones">
                                    <i class="fas fa-phone me-2"></i>Cadastro
                                </a>
                            </div>
                            <div class="mb-2">
                                <a href="#tratar" class="btn btn-warning btn-block btn-sm tab-link" data-tab="tratar">
                                    <i class="fas fa-cogs me-2"></i>Processar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Abas - Lado direito -->
                <div class="col-md-10">
                    <div class="card">
                        <div class="card-header">
                            <ul class="nav nav-tabs nav-fill" id="custom-tabs-two-tab" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active" id="importar-tab" data-toggle="pill" href="#importar" role="tab" aria-controls="importar" aria-selected="true">
                                        <i class="fas fa-upload mr-1"></i>Importar
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="eventos-tab" data-toggle="pill" href="#eventos" role="tab" aria-controls="eventos" aria-selected="false">
                                        <i class="fas fa-list mr-1"></i>Eventos Cobrados
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="telefones-tab" data-toggle="pill" href="#telefones" role="tab" aria-controls="telefones" aria-selected="false">
                                        <i class="fas fa-phone mr-1"></i>Cadastro
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" id="tratar-tab" data-toggle="pill" href="#tratar" role="tab" aria-controls="tratar" aria-selected="false">
                                        <i class="fas fa-cogs mr-1"></i>Processar
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="tab-content" id="custom-tabs-two-tabContent">
                                <!-- Aba Importar -->
                                <div class="tab-pane fade show active" id="importar" role="tabpanel" aria-labelledby="importar-tab">
                                    <!-- Formulário de Importação Compacto -->
                                    <form action="{{ route('telecom.importar-arquivo.store') }}" method="POST" enctype="multipart/form-data">
                                        @csrf
                                        
                                        <!-- Seleção do Tipo de Importação -->
                                        <div class="row mb-3">
                                            <div class="col-md-12">
                                                <div class="form-group mb-0">
                                                    <label for="tipo_importacao" class="form-label small">Tipo de Importação <span class="text-danger">*</span></label>
                                                    <select class="form-control form-control-sm" id="tipo_importacao" name="tipo_importacao" required>
                                                        <option value="claro_txt" selected>Importar Claro TXT</option>
                                                        <option value="vivo_tabulador">Importar Vivo Tabulador</option>
                                                        <option value="vivo_txt">Importar Vivo Arq TXT</option>
                                                        <option value="dados_cadastrais">Dados Cadastrais</option>
                                                    </select>
                                                </div>
                                                <div id="info_tipo_importacao" class="alert alert-info py-2 mt-2 mb-0">
                                                    <small>
                                                        <i class="fas fa-info-circle mr-1"></i>
                                                        <strong>Formato: Claro TXT</strong><br>
                                                        O arquivo deve conter o cabeçalho: Tel;Seção;Data;Hora;Origem(UF)-Destino;Número;Duração/Quantidade;Tarifa;Valor;Valor Cobrado;Nome;CC;Matrícula;Sub-Seção
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="form-group mb-2">
                                                    <label for="arquivo" class="form-label small">Arquivo <span class="text-danger">*</span></label>
                                                    <div class="custom-file">
                                                        <input type="file" class="custom-file-input" 
                                                               id="arquivo" name="arquivo" accept=".txt,.csv,.xlsx,.xls" required>
                                                        <label class="custom-file-label" for="arquivo">Selecione...</label>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group mb-2">
                                                    <label for="data_vencimento" class="form-label small">Vencimento <span class="text-danger">*</span></label>
                                                    <input type="date" class="form-control form-control-sm" 
                                                           id="data_vencimento" name="data_vencimento" 
                                                           value="{{ old('data_vencimento') }}" required>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group mb-2">
                                                    <label for="id_empresa" class="form-label small">Empresa <span class="text-danger">*</span></label>
                                                    <select class="form-control form-control-sm" 
                                                            id="id_empresa" name="id_empresa" required>
                                                        <option value="">Selecione</option>
                                                        @foreach($empresas as $empresa)
                                                        <option value="{{ $empresa->id }}" {{ old('id_empresa') == $empresa->id ? 'selected' : '' }}>
                                                            {{ $empresa->nome_fantasia }}
                                                        </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group mb-2">
                                                    <label for="id_operadora" class="form-label small">Operadora <span class="text-danger">*</span></label>
                                                    <select class="form-control form-control-sm" 
                                                            id="id_operadora" name="id_operadora" required>
                                                        <option value="">Selecione</option>
                                                        @foreach($operadoras as $operadora)
                                                        <option value="{{ $operadora->id }}" {{ old('id_operadora') == $operadora->id ? 'selected' : '' }}>
                                                            {{ $operadora->nome_operadora }}
                                                        </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group mb-2">
                                                    <label for="id_conta" class="form-label small">Conta <span class="text-danger">*</span></label>
                                                    <select class="form-control form-control-sm" 
                                                            id="id_conta" name="id_conta" required>
                                                        <option value="">Selecione</option>
                                                        @foreach($contas as $conta)
                                                        <option value="{{ $conta->id }}"
                                                            data-id-empresa="{{ $conta->id_empresa }}"
                                                            data-id-operadora="{{ $conta->id_operadora }}"
                                                            {{ old('id_conta') == $conta->id ? 'selected' : '' }}>
                                                            {{ $conta->nome_conta }}
                                                        </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-1">
                                                <div class="form-group mb-2">
                                                    <label class="form-label small">&nbsp;</label>
                                                    <button type="submit" class="btn btn-primary btn-sm btn-block" id="btnImportar">
                                                        <i class="fas fa-upload"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Indicador de progresso compacto -->
                                        <div id="progressContainer" class="mt-2" style="display: none;">
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                                     role="progressbar" style="width: 0%" id="progressBar">
                                                    <small id="progressText">0%</small>
                                                </div>
                                            </div>
                                            <small class="text-muted" id="progressStatus">Preparando...</small>
                                        </div>
                                    </form>

                                    <!-- Dashboard de Totais Gerais -->
                                    @if($totaisGerais && $totaisGerais->total_registros_geral > 0)
                                    <div class="row mt-3">
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="card bg-primary text-white">
                                                <div class="card-body p-2">
                                                    <div class="d-flex align-items-center">
                                                        <div class="mr-2">
                                                            <i class="fas fa-database fa-2x"></i>
                                                        </div>
                                                        <div>
                                                            <h4 class="mb-0">{{ number_format($totaisGerais->total_registros_geral, 0, ',', '.') }}</h4>
                                                            <small>Total de Registros</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="card bg-success text-white">
                                                <div class="card-body p-2">
                                                    <div class="d-flex align-items-center">
                                                        <div class="mr-2">
                                                            <i class="fas fa-money-bill-wave fa-2x"></i>
                                                        </div>
                                                        <div>
                                                            <h4 class="mb-0">R$ {{ number_format($totaisGerais->valor_total_geral ?? 0, 2, ',', '.') }}</h4>
                                                            <small>Valor Total</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="card bg-info text-white">
                                                <div class="card-body p-2">
                                                    <div class="d-flex align-items-center">
                                                        <div class="mr-2">
                                                            <i class="fas fa-building fa-2x"></i>
                                                        </div>
                                                        <div>
                                                            <h4 class="mb-0">R$ {{ number_format($totaisGerais->valor_empresa_total_geral ?? 0, 2, ',', '.') }}</h4>
                                                            <small>Valor Empresa</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="card bg-warning text-dark">
                                                <div class="card-body p-2">
                                                    <div class="d-flex align-items-center">
                                                        <div class="mr-2">
                                                            <i class="fas fa-network-wired fa-2x"></i>
                                                        </div>
                                                        <div>
                                                            <h4 class="mb-0">{{ $totaisGerais->total_contas }}</h4>
                                                            <small>Contas Distintas</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    <!-- Lista de Importações Realizadas -->
                                    <div class="row mt-3">
                                        <div class="col-12">
                                            <div class="card">
                                                <div class="card-header py-2">
                                                    <h6 class="card-title mb-0">
                                                        <i class="fas fa-list mr-1"></i>Importações Realizadas (Agrupadas por Conta)
                                                    </h6>
                                                </div>
                                                <div class="card-body p-2">
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered table-striped mb-0">
                                                            <thead class="thead-light">
                                                                <tr>
                                                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Empresa</th>
                                                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Operadora</th>
                                                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Conta</th>
                                                                    <th class="py-1 px-2 text-center" style="font-size: 0.8rem;">Total Registros</th>
                                                                    <th class="py-1 px-2 text-right" style="font-size: 0.8rem;">Valor Total</th>
                                                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Primeira Importação</th>
                                                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Última Importação</th>
                                                                    <th class="py-1 px-2 text-center" style="font-size: 0.8rem;">Ações</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($resumos as $resumo)
                                                                <tr>
                                                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                                                        <span class="badge badge-primary badge-sm">{{ $resumo->empresa_nome ?: 'N/A' }}</span>
                                                                    </td>
                                                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                                                        <span class="badge badge-info badge-sm">{{ $resumo->operadora_nome ?: 'N/A' }}</span>
                                                                    </td>
                                                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                                                        <span class="badge badge-success badge-sm">{{ $resumo->conta_nome ?: 'N/A' }}</span>
                                                                    </td>
                                                                    <td class="py-1 px-2 text-center" style="font-size: 0.75rem;">
                                                                        <span class="badge badge-warning badge-sm">{{ $resumo->total_registros ?: 0 }}</span>
                                                                    </td>
                                                                    <td class="py-1 px-2 text-right" style="font-size: 0.75rem;">
                                                                        @if($resumo->valor_total && $resumo->valor_total > 0)
                                                                            <strong class="text-success">R$ {{ number_format($resumo->valor_total, 2, ',', '.') }}</strong>
                                                                        @else
                                                                            <span class="text-muted">R$ 0,00</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                                                        @if($resumo->primeira_importacao)
                                                                            {{ \Carbon\Carbon::parse($resumo->primeira_importacao)->format('d/m/Y H:i') }}
                                                                        @else
                                                                            <span class="text-muted">N/A</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                                                        @if($resumo->ultima_importacao)
                                                                            {{ \Carbon\Carbon::parse($resumo->ultima_importacao)->format('d/m/Y H:i') }}
                                                                        @else
                                                                            <span class="text-muted">N/A</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="py-1 px-2 text-center">
                                                                        <button class="btn btn-info btn-xs mr-1" 
                                                                                onclick="visualizarFatura({{ $resumo->id_empresa }}, {{ $resumo->id_operadora }}, {{ $resumo->id_conta }})"
                                                                                title="Visualizar Fatura">
                                                                            <i class="fas fa-eye" style="font-size: 0.7rem;"></i>
                                                                        </button>
                                                                        <button class="btn btn-danger btn-xs" 
                                                                                onclick="confirmarExclusao({{ $resumo->id_empresa }}, {{ $resumo->id_operadora }}, {{ $resumo->id_conta }})"
                                                                                title="Excluir">
                                                                            <i class="fas fa-trash" style="font-size: 0.7rem;"></i>
                                                                        </button>
                                                                    </td>
                                                                </tr>
                                                                @endforeach
                                                                @if($resumos->count() == 0)
                                                                <tr>
                                                                    <td colspan="8" class="text-center text-muted py-3">
                                                                        <i class="fas fa-info-circle mr-2"></i>Nenhum registro encontrado
                                                                    </td>
                                                                </tr>
                                                                @endif
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    <!-- Paginação -->
                                                    @if($resumos->hasPages())
                                                    <div class="card-footer py-2">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <small class="text-muted">
                                                                Mostrando {{ $resumos->firstItem() }} a {{ $resumos->lastItem() }} de {{ $resumos->total() }} grupos
                                                            </small>
                                                            {{ $resumos->links() }}
                                                        </div>
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Lista Arquivos Importados -->
                                    <div class="row mt-3">
                                        <div class="col-12">
                                            <div class="card">
                                                <div class="card-header py-2">
                                                    <h6 class="card-title mb-0">
                                                        <i class="fas fa-file-alt mr-1"></i>Lista Arquivos Importados
                                                    </h6>
                                                </div>
                                                <div class="card-body p-2">
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered table-striped mb-0">
                                                            <thead class="thead-light">
                                                                <tr>
                                                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Empresa</th>
                                                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Operadora</th>
                                                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Conta</th>
                                                                    <th class="py-1 px-2 text-right" style="font-size: 0.8rem;">Soma Valor</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($resumos as $resumo)
                                                                <tr>
                                                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                                                        <span class="badge badge-primary badge-sm">{{ $resumo->empresa_nome ?: 'N/A' }}</span>
                                                                    </td>
                                                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                                                        <span class="badge badge-info badge-sm">{{ $resumo->operadora_nome ?: 'N/A' }}</span>
                                                                    </td>
                                                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                                                        <span class="badge badge-success badge-sm">{{ $resumo->conta_nome ?: 'N/A' }}</span>
                                                                    </td>
                                                                    <td class="py-1 px-2 text-right" style="font-size: 0.75rem;">
                                                                        @if($resumo->valor_total && $resumo->valor_total > 0)
                                                                            <strong class="text-success">R$ {{ number_format($resumo->valor_total, 2, ',', '.') }}</strong>
                                                                        @else
                                                                            <span class="text-muted">R$ 0,00</span>
                                                                        @endif
                                                                    </td>
                                                                </tr>
                                                                @endforeach
                                                                @if($resumos->count() == 0)
                                                                <tr>
                                                                    <td colspan="4" class="text-center text-muted py-3">
                                                                        <i class="fas fa-info-circle mr-2"></i>Nenhum arquivo importado encontrado
                                                                    </td>
                                                                </tr>
                                                                @endif
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Debug da Consulta SQL -->
                                    <div class="row mt-3">
                                        <div class="col-12">
                                            <div class="card">
                                                <div class="card-header py-2">
                                                    <h6 class="card-title mb-0">
                                                        <i class="fas fa-code mr-1"></i>Debug - Consulta SQL Executada
                                                    </h6>
                                                </div>
                                                <div class="card-body p-2">
                                                    <div class="alert alert-info">
                                                        <h6><strong>Consulta SQL:</strong></h6>
                                                        <pre style="font-size: 0.8rem; margin: 0;">SELECT tti.id_empresa, tti.id_operadora, tti.id_conta,
       te.razao_social as empresa_nome,
       top.nome_operadora as operadora_nome, 
       tc.nome_conta as conta_nome,
       COUNT(tti.id) as total_registros,
       SUM(CASE WHEN CAST(tti.ve AS CHAR) = '1' THEN CAST(tti.valor_empresa AS DECIMAL(10,2)) ELSE 0 END) as valor_total,
       MIN(tti.created_at) as primeira_importacao,
       MAX(tti.created_at) as ultima_importacao
FROM telecom_tratar_importacao tti
INNER JOIN telecom_empresas te ON tti.id_empresa = te.id
INNER JOIN telecom_operadoras top ON tti.id_operadora = top.id
INNER JOIN telecom_contas tc ON tti.id_conta = tc.id
GROUP BY tti.id_empresa, tti.id_operadora, tti.id_conta, 
         te.razao_social, top.nome_operadora, tc.nome_conta
ORDER BY te.razao_social, top.nome_operadora, tc.nome_conta</pre>
                                                    </div>
                                                    
                                                    <div class="alert alert-success">
                                                        <h6><strong>Resultados da Consulta:</strong></h6>
                                                        <p><strong>Total de grupos encontrados:</strong> {{ $resumos->total() }}</p>
                                                        <p><strong>Registros na página atual:</strong> {{ $resumos->count() }}</p>
                                                        <p><strong>Página atual:</strong> {{ $resumos->currentPage() }} de {{ $resumos->lastPage() }}</p>
                                                        
                                                        @if($resumos->count() > 0)
                                                        <h6 class="mt-3"><strong>Dados Retornados:</strong></h6>
                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-bordered">
                                                                <thead>
                                                                    <tr>
                                                                        <th>Empresa</th>
                                                                        <th>Operadora</th>
                                                                        <th>Conta</th>
                                                                        <th>Total Registros</th>
                                                                        <th>Valor Total</th>
                                                                        <th>Valor Empresa</th>
                                                                        <th>Primeira Importação</th>
                                                                        <th>Última Importação</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @foreach($resumos as $resumo)
                                                                    <tr>
                                                                        <td>{{ $resumo->empresa_nome ?: 'N/A' }}</td>
                                                                        <td>{{ $resumo->operadora_nome ?: 'N/A' }}</td>
                                                                        <td>{{ $resumo->conta_nome ?: 'N/A' }}</td>
                                                                        <td class="text-center">{{ $resumo->total_registros ?: 0 }}</td>
                                                                        <td class="text-right">R$ {{ number_format($resumo->valor_total ?? 0, 2, ',', '.') }}</td>
                                                                        <td class="text-right">R$ {{ number_format($resumo->valor_empresa_total ?? 0, 2, ',', '.') }}</td>
                                                                        <td>{{ $resumo->primeira_importacao ? \Carbon\Carbon::parse($resumo->primeira_importacao)->format('d/m/Y H:i') : 'N/A' }}</td>
                                                                        <td>{{ $resumo->ultima_importacao ? \Carbon\Carbon::parse($resumo->ultima_importacao)->format('d/m/Y H:i') : 'N/A' }}</td>
                                                                    </tr>
                                                                    @endforeach
                                                                </tbody>
                                                                @if($totaisGerais && $totaisGerais->total_registros_geral > 0)
                                                                <tfoot style="background-color: #f8f9fa; border-top: 3px solid #007bff;">
                                                                    <tr>
                                                                        <td colspan="3" class="text-right" style="padding: 12px; font-weight: bold; font-size: 0.95rem;">
                                                                            <i class="fas fa-calculator mr-2"></i>TOTAIS GERAIS:
                                                                        </td>
                                                                        <td class="text-center" style="padding: 12px; font-weight: bold; font-size: 0.95rem;">
                                                                            <span class="badge badge-primary" style="font-size: 0.9rem; padding: 6px 12px;">
                                                                                {{ number_format($totaisGerais->total_registros_geral, 0, ',', '.') }} registros
                                                                            </span>
                                                                        </td>
                                                                        <td class="text-right" style="padding: 12px; font-weight: bold; font-size: 0.95rem; color: #28a745;">
                                                                            R$ {{ number_format($totaisGerais->valor_total_geral ?? 0, 2, ',', '.') }}
                                                                        </td>
                                                                        <td class="text-right" style="padding: 12px; font-weight: bold; font-size: 0.95rem; color: #007bff;">
                                                                            R$ {{ number_format($totaisGerais->valor_empresa_total_geral ?? 0, 2, ',', '.') }}
                                                                        </td>
                                                                        <td colspan="2" class="text-center" style="padding: 12px; font-weight: bold; font-size: 0.95rem;">
                                                                            <span class="badge badge-info" style="font-size: 0.9rem; padding: 6px 12px;">
                                                                                {{ $totaisGerais->total_contas }} contas
                                                                            </span>
                                                                        </td>
                                                                    </tr>
                                                                </tfoot>
                                                                @endif
                                                            </table>
                                                        </div>
                                                        @else
                                                        <div class="alert alert-warning">
                                                            <i class="fas fa-exclamation-triangle mr-2"></i>Nenhum registro encontrado na consulta.
                                                        </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>

                                <!-- Aba Eventos Cobrados -->
                                <div class="tab-pane fade" id="eventos" role="tabpanel" aria-labelledby="eventos-tab">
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
                                                                    <span style="font-size: 12px; color: #000000;" id="totalEventos">-</span>
                                                                </td>
                                                                <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                                                    <strong style="font-size: 12px; color: #000000;">Ativos</strong><br>
                                                                    <span style="font-size: 12px; color: #000000;" id="ativosEventos">-</span>
                                                                </td>
                                                                <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                                                    <strong style="font-size: 12px; color: #000000;">Inativos</strong><br>
                                                                    <span style="font-size: 12px; color: #000000;" id="inativosEventos">-</span>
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
                                                    <form method="GET" action="{{ route('telecom-tipo-evento.index') }}">
                                                        <div class="row">
                                                            <div class="col-md-2">
                                                                <div class="form-group">
                                                                    <label for="search">Buscar</label>
                                                                    <input type="text" class="form-control" id="search" name="search" 
                                                                           value="{{ request('search') }}" placeholder="Nome ou descrição">
                                                                </div>
                                                            </div>
                                                            <div class="col-md-2">
                                                                <div class="form-group">
                                                                    <label for="status">Status</label>
                                                                    <select class="form-control" id="status" name="status">
                                                                        <option value="">Todos</option>
                                                                        <option value="ativo" {{ request('status') === 'ativo' ? 'selected' : '' }}>Ativo</option>
                                                                        <option value="inativo" {{ request('status') === 'inativo' ? 'selected' : '' }}>Inativo</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-2">
                                                                <div class="form-group">
                                                                    <label for="ve">VE</label>
                                                                    <select class="form-control" id="ve" name="ve">
                                                                        <option value="">Todos</option>
                                                                        <option value="sim" {{ request('ve') === 'sim' ? 'selected' : '' }}>Sim</option>
                                                                        <option value="nao" {{ request('ve') === 'nao' ? 'selected' : '' }}>Não</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-2">
                                                                <div class="form-group">
                                                                    <label for="pf">PF</label>
                                                                    <select class="form-control" id="pf" name="pf">
                                                                        <option value="">Todos</option>
                                                                        <option value="sim" {{ request('pf') === 'sim' ? 'selected' : '' }}>Sim</option>
                                                                        <option value="nao" {{ request('pf') === 'nao' ? 'selected' : '' }}>Não</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-4">
                                                                <div class="form-group">
                                                                    <label>&nbsp;</label>
                                                                    <div class="d-flex gap-2">
                                                                        <button type="submit" class="btn btn-primary btn-sm">
                                                                            <i class="fas fa-search"></i> Filtrar
                                                                        </button>
                                                                        <a href="{{ route('telecom-tipo-evento.index') }}" class="btn btn-secondary btn-sm">
                                                                            <i class="fas fa-times"></i> Limpar
                                                                        </a>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </form>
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
                                                    <div id="eventosContent">
                                                        <!-- Conteúdo carregado via AJAX -->
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Aba Cadastro -->
                                <div class="tab-pane fade" id="telefones" role="tabpanel" aria-labelledby="telefones-tab">
                                    <div class="row">
                                        <div class="col-12">
                                            <div class="card" style="margin: 0;">
                                                <div class="card-header">
                                                    <h3 class="card-title">Registros Importados (telecom_tratar_importacao)</h3>
                                                </div>
                                                <div class="card-body" style="padding: 10px;">
                                                    <!-- Filtros de Busca -->
                                                    <div class="row mb-3">
                                                        <div class="col-md-3">
                                                            <label for="filtroNomeTelefone" class="form-label">Nome do Colaborador:</label>
                                                            <input type="text" id="filtroNomeTelefone" class="form-control form-control-sm" placeholder="Digite parte do nome...">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label for="filtroNumeroTelefone" class="form-label">Número do Telefone:</label>
                                                            <input type="text" id="filtroNumeroTelefone" class="form-control form-control-sm" placeholder="Digite o número...">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label for="filtroSecaoTelefone" class="form-label">Seção:</label>
                                                            <input type="text" id="filtroSecaoTelefone" class="form-control form-control-sm" placeholder="Digite a seção...">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label">&nbsp;</label>
                                                            <div>
                                                                <button type="button" id="btnFiltrarTelefones" class="btn btn-success btn-sm me-2">
                                                                    <i class="fas fa-search"></i> Filtrar
                                                                </button>
                                                                <button type="button" id="btnLimparFiltrosTelefones" class="btn btn-outline-secondary btn-sm">
                                                                    Limpar
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Controles -->
                                                    <div class="row mb-3">
                                                        <div class="col-12">
                                                            <div class="btn-group" role="group">
                                                                <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#modalImportarCadastro">
                                                                    <i class="fas fa-file-upload"></i> Importar Cadastro
                                                                </button>
                                                                <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modalImportarCadastro">
                                                                    <i class="fas fa-link"></i> Vínculos
                                                                </button>
                                                                <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#modalImportarCadastro">
                                                                    <i class="fas fa-upload"></i> Upload
                                                                </button>
                                                                <button type="button" id="btnEditarTelefones" class="btn btn-primary btn-sm">
                                                                    <i class="fas fa-edit"></i> Editar Telefones
                                                                </button>
                                                                <button type="button" id="btnSalvarTelefones" class="btn btn-success btn-sm" style="display: none;">
                                                                    <i class="fas fa-save"></i> Salvar Selecionados
                                                                </button>
                                                                <button type="button" id="btnCancelarEdicaoTelefones" class="btn btn-secondary btn-sm" style="display: none;">
                                                                    <i class="fas fa-times"></i> Cancelar
                                                                </button>
                                                                <button type="button" id="btnRecarregarTelefones" class="btn btn-info btn-sm">
                                                                    <i class="fas fa-sync-alt"></i> Recarregar
                                                                </button>
                                                                <button type="button" id="btnToggleCC" class="btn btn-outline-warning btn-sm">
                                                                    <i class="fas fa-eye-slash"></i> Ocultar CC
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- Tabela de Telefones -->
                                                    <div class="table-responsive" style="width: 100%; overflow-x: auto;">
                                                        <!-- Barra de rolagem superior -->
                                                        <div class="scrollbar-top" style="height: 20px; overflow-x: auto; overflow-y: hidden; margin-bottom: 0; border-bottom: 1px solid #dee2e6;">
                                                            <div style="height: 1px; width: 1000px;"></div>
                                                        </div>
                                                        <table class="table table-bordered table-striped table-hover table-sm" style="width: 100%; min-width: 1000px;">
                                                            <thead class="thead-dark">
                                                                <tr>
                                                                    <th width="50px">ID</th>
                                                                    <th width="120px">Telefone</th>
                                                                    <th width="150px">Colaborador</th>
                                                                    <th width="150px">Empresa</th>
                                                                    <th width="120px">Operadora</th>
                                                                    <th width="120px">Conta</th>
                                                                    <th width="120px">Seção</th>
                                                                    <th width="100px">Valor</th>
                                                                    <th width="100px">Vencimento</th>
                                                                    <th width="120px">Data Importação</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody id="tbodyTelefones">
                                                                <!-- Dados carregados via AJAX -->
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    
                                                    <!-- Loading -->
                                                    <div id="loadingTelefones" class="text-center" style="display: none;">
                                                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                                                        <p>Carregando telefones...</p>
                                                    </div>
                                                    
                                                    <!-- Controles de Paginação -->
                                                    <div id="controlesPaginacao" class="row mt-3" style="display: none;">
                                                        <div class="col-md-6">
                                                            <div class="dataTables_info">
                                                                Mostrando <span id="inicioRegistros">0</span> a <span id="fimRegistros">0</span> 
                                                                de <span id="totalRegistros">0</span> registros
                                                                <small class="text-muted">(50 por página)</small>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <div class="dataTables_paginate paging_simple_numbers">
                                                                <ul class="pagination pagination-sm justify-content-end">
                                                                    <li class="paginate_button page-item previous" id="btnAnterior">
                                                                        <a href="#" class="page-link">Anterior</a>
                                                                    </li>
                                                                    <li class="paginate_button page-item next" id="btnProximo">
                                                                        <a href="#" class="page-link">Próximo</a>
                                                                    </li>
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Aba Processar -->
                                <div class="tab-pane fade" id="tratar" role="tabpanel" aria-labelledby="tratar-tab">
                                    <div id="tratar-content">
                                        <!-- Conteúdo será carregado via AJAX -->
                                        <div class="text-center py-4">
                                            <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                                            <p>Carregando dados...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
                </div>
            </div>

        </div>
    </section>
</div>

<!-- Modal de Edição de Evento -->
<div class="modal fade" id="modalEditarEvento" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar Evento</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formEditarEvento">
                    <input type="hidden" id="evento_id" name="evento_id">
                    
                    <div class="form-group">
                        <label for="evento_ve">VE (Voz Empresarial)</label>
                        <select class="form-control" id="evento_ve" name="evento_ve">
                            <option value="1">Sim</option>
                            <option value="2">Não</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="evento_pf">PF (Posição Fatura)</label>
                        <select class="form-control" id="evento_pf" name="evento_pf">
                            <option value="">Selecione...</option>
                            <!-- Opções serão carregadas via JavaScript -->
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="salvarEvento()">Salvar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Confirmação de Exclusão -->
<div class="modal fade" id="modalExclusao" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Exclusão</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Tem certeza que deseja excluir todos os registros desta importação?</p>
                <p class="text-danger"><strong>Esta ação não pode ser desfeita!</strong></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <form id="formExclusao" method="POST" action="{{ route('telecom.importar-arquivo.destroy') }}" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" id="id_empresa_excluir" name="id_empresa">
                    <input type="hidden" id="id_operadora_excluir" name="id_operadora">
                    <input type="hidden" id="id_conta_excluir" name="id_conta">
                    <button type="submit" class="btn btn-danger">Excluir</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    /* Container principal ocupando toda a tela */
    .container-fluid {
        padding-left: 0;
        padding-right: 0;
        margin-left: -15px;
        margin-right: -15px;
    }
    
    /* Estilos das abas */
    .nav-tabs {
        width: 100%;
        display: flex;
        margin: 0;
        border-bottom: none;
    }
    
    .nav-tabs .nav-item {
        flex: 1;
        margin: 0;
    }
    
    .nav-tabs .nav-link {
        width: 100%;
        text-align: center;
        padding: 15px 25px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 16px;
        font-weight: bold;
        border: none;
        border-radius: 0;
        margin: 0;
    }
    
    .nav-tabs .nav-link.active {
        background-color: #FFE4B5 !important;
        color: #333 !important;
        border: none !important;
        font-weight: bold;
    }
    
    .nav-tabs .nav-link:not(.active) {
        background-color: #FFE4B5 !important;
        color: #333 !important;
        border: none !important;
        font-weight: bold;
        opacity: 0.8;
    }
    
    /* Estilos para a tabela de telefones */
    .table th, .table td {
        font-size: 0.7rem !important;
        padding: 0.25rem 0.3rem !important;
        line-height: 1.2;
    }
    
    .table th {
        font-weight: 600;
        font-size: 0.75rem !important;
    }
    
    /* Estilo para selects dentro da tabela */
    .table select {
        font-size: 0.65rem !important;
        padding: 0.2rem 0.3rem !important;
        height: auto !important;
        min-height: 28px;
    }
    
    /* Controle de visibilidade das colunas CC */
    .col-cc {
        display: table-cell;
    }
    
    .col-cc.hidden {
        display: none;
    }
    
    .btn-group .btn {
        margin-right: 2px;
    }
    
    .form-control-sm {
        font-size: 0.75rem;
    }
    
    .badge-sm {
        font-size: 0.65rem;
    }
    
    /* Responsividade para telas menores */
    @media (max-width: 768px) {
        .table th, .table td {
            font-size: 0.7rem;
            padding: 0.2rem 0.3rem;
        }
    }
    
    .nav-tabs .nav-link:hover:not(.active) {
        background-color: #FFE4B5 !important;
        color: #333 !important;
        border: none !important;
        opacity: 1;
    }
    
    .card {
        border: 2px solid #0066cc !important;
        margin: 0;
        width: 100%;
        border-radius: 0;
    }
    
    .card-header {
        background-color: #003366 !important;
        border-bottom: 2px solid #0066cc !important;
        padding: 0;
        border-radius: 0;
    }
    
    /* Garantir que o conteúdo das abas também ocupe toda a largura */
    .tab-content {
        padding: 20px;
    }
    
    /* Ajustar o row para ocupar toda a largura */
    .row {
        margin-left: 0;
        margin-right: 0;
    }
    
    .col-12 {
        padding-left: 0;
        padding-right: 0;
    }
</style>
@endsection

@section('scripts')
<style>
/* Estilos para botões de acesso rápido */
/* Estilos para os links de navegação das abas */
.tab-link {
    transition: all 0.3s ease;
    border-radius: 5px;
    font-weight: 500;
    text-decoration: none !important;
    border: 1px solid transparent;
}

.tab-link:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    text-decoration: none !important;
}

.tab-link.active {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    font-weight: 600;
}

/* Cores específicas para cada tipo de link */
.tab-link.btn-primary {
    background-color: #007bff !important;
    border-color: #007bff !important;
    color: #ffffff !important;
}

.tab-link.btn-primary:hover {
    background-color: #0056b3 !important;
    border-color: #0056b3 !important;
    color: #ffffff !important;
}

.tab-link.btn-info {
    background-color: #17a2b8 !important;
    border-color: #17a2b8 !important;
    color: #ffffff !important;
}

.tab-link.btn-info:hover {
    background-color: #117a8b !important;
    border-color: #117a8b !important;
    color: #ffffff !important;
}

.tab-link.btn-success {
    background-color: #28a745 !important;
    border-color: #28a745 !important;
    color: #ffffff !important;
}

.tab-link.btn-success:hover {
    background-color: #1e7e34 !important;
    border-color: #1e7e34 !important;
    color: #ffffff !important;
}

.tab-link.btn-warning {
    background-color: #ffc107 !important;
    border-color: #ffc107 !important;
    color: #212529 !important;
}

.tab-link.btn-warning:hover {
    background-color: #e0a800 !important;
    border-color: #e0a800 !important;
    color: #212529 !important;
}

/* Estilos para filtros */
.form-label.small {
    font-size: 0.75rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
    color: #6c757d;
}

.form-label.small i {
    color: #007bff;
}

.form-control-sm {
    font-size: 0.875rem;
    padding: 0.375rem 0.5rem;
}

/* Melhorar espaçamento dos botões */
.btn-sm {
    margin-right: 0.5rem;
    margin-bottom: 0.25rem;
}

.btn-sm:last-child {
    margin-right: 0;
}
</style>

<script>
$(document).ready(function() {
    console.log('Página carregada, inicializando...');
    
    // Sistema de links de navegação
    console.log('=== SISTEMA DE LINKS DE NAVEGAÇÃO INICIALIZADO ===');
    
    // Sistema de links de navegação das abas
    $('.tab-link').click(function(e) {
        e.preventDefault(); // Previne o comportamento padrão do link
        
        var $link = $(this);
        var tabId = $link.data('tab');
        
        console.log('=== LINK DE NAVEGAÇÃO CLICADO ===');
        console.log('Tab ID:', tabId);
        console.log('Link:', $link);
        
        // Remove active de todos os links de navegação
        $('.tab-link').removeClass('active');
        
        // Adiciona active ao link clicado
        $link.addClass('active');
        
        // Remove active de todas as abas
        $('.nav-link').removeClass('active');
        
        // Adiciona active à aba correspondente
        var $tabLink = $('#' + tabId + '-tab');
        if ($tabLink.length > 0) {
            $tabLink.addClass('active');
            console.log('Aba ativada:', tabId);
        } else {
            console.error('Aba não encontrada:', tabId);
        }
        
        // Esconde todos os conteúdos de aba
        $('.tab-pane').removeClass('show active');
        
        // Mostra o conteúdo da aba correspondente
        var $conteudo = $('#' + tabId);
        if ($conteudo.length > 0) {
            $conteudo.addClass('show active');
            console.log('Conteúdo da aba exibido:', tabId);
        } else {
            console.error('Conteúdo da aba não encontrado:', tabId);
        }
        
        // Scroll suave para o topo da página
        $('html, body').animate({scrollTop: 0}, 300);
    });

    // Função global para testar links de navegação (disponível no console)
    window.testarLinkNavegacao = function(tabId) {
        console.log('Testando link de navegação:', tabId);
        var $link = $('.tab-link[data-tab="' + tabId + '"]');
        if ($link.length > 0) {
            $link.click();
        } else {
            console.error('Link de navegação não encontrado:', tabId);
        }
    };

    // Função para listar todos os links de navegação disponíveis
    window.listarLinksNavegacao = function() {
        console.log('=== LINKS DE NAVEGAÇÃO DISPONÍVEIS ===');
        $('.tab-link').each(function() {
            var $link = $(this);
            var tabId = $link.data('tab');
            var texto = $link.text().trim();
            console.log('ID:', tabId, '| Texto:', texto);
        });
    };

    console.log('Use testarLinkNavegacao("tabId") para testar um link específico');
    console.log('Use listarLinksNavegacao() para ver todos os links disponíveis');
    
    // Controlar descrição do tipo de importação
    $('#tipo_importacao').on('change', function() {
        var tipo = $(this).val();
        var infoHtml = '';
        
        if (tipo === 'claro_txt') {
            infoHtml = '<small><i class="fas fa-info-circle mr-1"></i><strong>Formato: Claro TXT</strong><br>' +
                      'O arquivo deve conter o cabeçalho: Tel;Seção;Data;Hora;Origem(UF)-Destino;Número;Duração/Quantidade;Tarifa;Valor;Valor Cobrado;Nome;CC;Matrícula;Sub-Seção</small>';
            // Tornar operadora, conta e data obrigatórios
            $('#id_operadora').prop('required', true).closest('.col-md-2').show();
            $('#id_conta').prop('required', true).closest('.col-md-2').show();
            $('#data_vencimento').prop('required', true).closest('.col-md-2').show();
        } else if (tipo === 'vivo_txt') {
            infoHtml = '<small><i class="fas fa-info-circle mr-1"></i><strong>Formato: Vivo Arq TXT</strong><br>' +
                      'Arquivo da conta eletrônica extraído do site da Vivo, no padrão VIVO_1_conta_MMAA.TXT. Os lançamentos são gravados em telecom_recebe_vivo_txt.</small>';
            $('#id_operadora').prop('required', true).closest('.col-md-2').show();
            $('#id_conta').prop('required', true).closest('.col-md-2').show();
            $('#data_vencimento').prop('required', true).closest('.col-md-2').show();
            $('#arquivo').attr('accept', '.txt');
        } else if (tipo === 'vivo_tabulador') {
            infoHtml = '<small><i class="fas fa-info-circle mr-1"></i><strong>Formato: Vivo Tabulador</strong><br>' +
                      'O arquivo deve conter colunas: Telefone, Data, Hora, Duração, Destino, Localidade, Valor (separados por TAB ou ponto-e-vírgula)</small>';
            // Tornar operadora, conta e data obrigatórios
            $('#id_operadora').prop('required', true).closest('.col-md-2').show();
            $('#id_conta').prop('required', true).closest('.col-md-2').show();
            $('#data_vencimento').prop('required', true).closest('.col-md-2').show();
        } else if (tipo === 'dados_cadastrais') {
            infoHtml = '<small><i class="fas fa-info-circle mr-1"></i><strong>Formato: Dados Cadastrais</strong><br>' +
                      'O arquivo Excel deve conter as colunas: Colaborador, Telefone, Plano, Valor, Contratado, CC1, CC2, CC3</small>';
            // Tornar operadora, conta e data não obrigatórios e ocultar
            $('#id_operadora').prop('required', false).closest('.col-md-2').hide();
            $('#id_conta').prop('required', false).closest('.col-md-2').hide();
            $('#data_vencimento').prop('required', false).closest('.col-md-2').hide();
        }
        
        $('#info_tipo_importacao').html(infoHtml);
    });

    function filtrarContasPaginaImportacao() {
        var idEmpresa = String($('#id_empresa').val() || '');
        var idOperadora = String($('#id_operadora').val() || '');
        var $conta = $('#id_conta');
        var selecionada = String($conta.val() || '');
        var opcoes = [];
        $conta.find('option').each(function() {
            var valor = String($(this).attr('value') || '');
            if (!valor) {
                return;
            }
            opcoes.push({
                id: valor,
                texto: $.trim($(this).text()),
                idEmpresa: String($(this).attr('data-id-empresa') || ''),
                idOperadora: String($(this).attr('data-id-operadora') || '')
            });
        });
        if (!window.contasImportacaoPagina || !window.contasImportacaoPagina.length) {
            window.contasImportacaoPagina = opcoes;
        }
        var lista = (window.contasImportacaoPagina || []).filter(function(conta) {
            return conta.idEmpresa === idEmpresa && conta.idOperadora === idOperadora;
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

    $('#id_empresa, #id_operadora').on('change', filtrarContasPaginaImportacao);
    filtrarContasPaginaImportacao();
    
    // Atualizar label do arquivo selecionado
    $('#arquivo').on('change', function() {
        var fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').html(fileName || 'Selecione o arquivo...');
    });
    
    // Controlar progresso do upload
    $('form').on('submit', function() {
        var $btn = $('#btnImportar');
        var $progressContainer = $('#progressContainer');
        var $progressBar = $('#progressBar');
        var $progressText = $('#progressText');
        var $progressStatus = $('#progressStatus');
        
        // Desabilitar botão e mostrar progresso
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Importando...');
        $progressContainer.show();
        
        // Simular progresso durante o upload (otimizado para arquivos grandes)
        var progress = 0;
        var interval = setInterval(function() {
            progress += Math.random() * 5; // Progresso mais lento para arquivos grandes
            if (progress > 95) progress = 95; // Deixar espaço para finalização
            
            $progressBar.css('width', progress + '%');
            $progressText.text(Math.round(progress) + '%');
            
            if (progress < 20) {
                $progressStatus.text('Carregando arquivo...');
            } else if (progress < 40) {
                $progressStatus.text('Processando dados...');
            } else if (progress < 60) {
                $progressStatus.text('Salvando registros...');
            } else if (progress < 80) {
                $progressStatus.text('Processando eventos...');
            } else if (progress < 95) {
                $progressStatus.text('Processando telefones...');
            } else {
                $progressStatus.text('Finalizando importação...');
            }
        }, 500); // Intervalo maior para arquivos grandes
        
        // Limpar interval quando a página recarregar (sucesso)
        $(window).on('beforeunload', function() {
            clearInterval(interval);
        });
    });
    
    // Controlar mudança de abas
    $('#importar-tab, #eventos-tab, #tratar-tab').on('click', function(e) {
        e.preventDefault();
        
        var targetTab = $(this).attr('href');
        var targetContent = $(targetTab);
        
        // Remover active de todas as abas e conteúdos
        $('#importar-tab, #eventos-tab, #tratar-tab').removeClass('active');
        $('#importar, #eventos, #tratar').removeClass('show active');
        
        // Adicionar active na aba clicada
        $(this).addClass('active');
        targetContent.addClass('show active');
        
        // Carregar conteúdo da aba "Tratar Arquivo" se necessário
        if (targetTab === '#tratar' && $('#tratar-content').find('.table').length === 0) {
            carregarTratarArquivo();
        }
    });
});

function carregarTratarArquivo() {
    $.ajax({
        url: '{{ route("telecom-importacao.tratar") }}',
        method: 'GET',
        beforeSend: function() {
            $('#tratar-content').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><p>Carregando dados...</p></div>');
        },
        success: function(data) {
            $('#tratar-content').html(data);
        },
        error: function(xhr, status, error) {
            console.error('Erro ao carregar dados da aba Processar:', {
                status: status,
                error: error,
                responseText: xhr.responseText,
                statusCode: xhr.status
            });
            
            var errorMessage = 'Erro ao carregar dados';
            
            if (xhr.status === 404) {
                errorMessage = 'Página não encontrada (404)';
            } else if (xhr.status === 500) {
                errorMessage = 'Erro interno do servidor (500)';
            } else if (xhr.status === 0) {
                errorMessage = 'Erro de conexão - verifique sua internet';
            } else if (xhr.responseText) {
                try {
                    var jsonResponse = JSON.parse(xhr.responseText);
                    if (jsonResponse.message) {
                        errorMessage = jsonResponse.message;
                    }
                } catch(e) {
                    // Se não conseguir fazer parse, usar mensagem padrão
                }
            }
            
            $('#tratar-content').html('<div class="alert alert-danger text-center py-4"><i class="fas fa-exclamation-triangle fa-2x mb-2"></i><p>' + errorMessage + '</p><small>Código: ' + xhr.status + '</small></div>');
        }
    });
}

function confirmarExclusao(idEmpresa, idOperadora, idConta) {
    $('#id_empresa_excluir').val(idEmpresa);
    $('#id_operadora_excluir').val(idOperadora);
    $('#id_conta_excluir').val(idConta);
    $('#modalExclusao').modal('show');
}

function visualizarFatura(idEmpresa, idOperadora, idConta, dataVencimento) {
    // Construir URL para visualizar fatura
    var url = '{{ route("telecom-importacao.visualizar") }}?' + 
              'id_empresa=' + idEmpresa + 
              '&id_operadora=' + idOperadora + 
              '&id_conta=' + idConta;
    
    if (dataVencimento) {
        url += '&data_vencimento=' + dataVencimento;
    }
    
    // Abrir em nova aba
    window.open(url, '_blank');
}

function editarEvento(id, ve, pf) {
    // Preencher modal com dados do evento
    $('#evento_id').val(id);
    $('#evento_ve').val(ve);
    $('#evento_pf').val(pf || '');
    
    // Abrir modal
    $('#modalEditarEvento').modal('show');
}

function salvarEvento() {
    var id = $('#evento_id').val();
    var ve = $('#evento_ve').val();
    var pf = $('#evento_pf').val();
    
    if (!id) {
        toastr.error('ID do evento não encontrado');
        return;
    }
    
    $.ajax({
        url: '{{ route("telecom-importacao.salvar-eventos") }}',
        type: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            eventos: [{
                id: parseInt(id),
                ve: ve ? parseInt(ve) : null,
                pf: pf ? parseInt(pf) : null
            }]
        },
        success: function(response) {
            if (response.success) {
                toastr.success('Evento atualizado com sucesso!');
                $('#modalEditarEvento').modal('hide');
                carregarEventos(); // Recarregar lista
            } else {
                toastr.error(response.message || 'Erro ao atualizar evento');
            }
        },
        error: function(xhr, status, error) {
            console.error('Erro ao salvar evento:', error);
            toastr.error('Erro ao atualizar evento');
        }
    });
}

function carregarPosicoesFatura() {
    $.ajax({
        url: '{{ route("telecom-importacao.eventos") }}',
        type: 'GET',
        data: { _token: '{{ csrf_token() }}' },
        success: function(response) {
            if (response && response.posicoes_fatura) {
                var $select = $('#evento_pf');
                $select.empty().append('<option value="">Selecione...</option>');
                
                response.posicoes_fatura.forEach(function(pf) {
                    $select.append('<option value="' + pf.id + '">' + pf.nome_agrupador + '</option>');
                });
            }
        },
        error: function(xhr, status, error) {
            console.error('Erro ao carregar posições de fatura:', error);
        }
    });
}

// Mostrar mensagens de sucesso/erro
@if(session('success'))
    toastr.success('{{ session('success') }}');
@endif

@if(session('error'))
    toastr.error('{{ session('error') }}');
@endif

@if(session('warning'))
    toastr.warning('{{ session('warning') }}');
@endif

@if(session('erros') && count(session('erros')) > 0)
    toastr.warning('{{ count(session('erros')) }} linhas com erro foram ignoradas.');
@endif

    // Carregar eventos quando a aba for clicada
    $('#eventos-tab').on('click', function() {
        console.log('Aba Eventos Cobrados clicada');
        // Carregar todos os eventos automaticamente
        carregarEventos();
        carregarPosicoesFatura(); // Carregar posições de fatura para o modal
    });
    
    // Função para carregar eventos
    function carregarEventos() {
        console.log('Carregando eventos da página telecom-tipo-evento...');
        
        $.ajax({
            url: '{{ route("telecom-tipo-evento.index") }}',
            type: 'GET',
            success: function(response) {
                console.log('Eventos carregados com sucesso');
                
                // Extrair o conteúdo da tabela da resposta
                var $response = $(response);
                var $tableContent = $response.find('.card:last .card-body');
                
                if ($tableContent.length > 0) {
                    $('#eventosContent').html($tableContent.html());
                    
                    // Atualizar contadores
                    var totalTipos = $response.find('tbody tr').length;
                    var ativos = $response.find('tbody tr .badge-success').length;
                    var inativos = $response.find('tbody tr .badge-danger').length;
                    
                    $('#totalEventos').text(totalTipos);
                    $('#ativosEventos').text(ativos);
                    $('#inativosEventos').text(inativos);
                } else {
                    $('#eventosContent').html('<div class="text-center py-4"><i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i><h5 class="text-muted">Nenhum tipo de evento encontrado</h5></div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar eventos:', error);
                $('#eventosContent').html('<div class="text-center py-4"><div class="alert alert-danger">Erro ao carregar eventos. Tente novamente.</div></div>');
            }
        });
    }
    
    // Função para ativar modo de edição
    $('#btnEditarEventos').on('click', function() {
        console.log('Ativando modo de edição...');
        
        // Garantir que o botão Salvar esteja habilitado
        $('#btnSalvarEventos').prop('disabled', false);
        
        $('#btnEditarEventos').hide();
        $('#btnSalvarEventos, #btnCancelarEdicao, #btnSelecionarTodos, #btnDesmarcarTodos').show();
        $('#checkboxTodos').show();
        
        // Aguardar um pouco para garantir que os elementos estejam prontos
        setTimeout(function() {
            // Mostrar checkboxes
            $('.checkbox-evento').show();
            console.log('Checkboxes mostrados:', $('.checkbox-evento').length);
            
            // Tornar campos VE e PF editáveis
            $('#tbodyEventos select').prop('disabled', false);
            $('#tbodyEventos select').addClass('form-control-sm');
            console.log('Selects habilitados:', $('#tbodyEventos select').length);
        }, 150);
    });
    
    // Função para cancelar edição
    $('#btnCancelarEdicao').on('click', function() {
        console.log('Cancelando edição...');
        
        $('#btnEditarEventos').show();
        $('#btnSalvarEventos, #btnCancelarEdicao, #btnSelecionarTodos, #btnDesmarcarTodos').hide();
        $('#checkboxTodos').hide();
        
        // Esconder checkboxes
        $('.checkbox-evento').hide();
        
        // Desabilitar campos VE e PF
        $('#tbodyEventos select').prop('disabled', true);
        $('#tbodyEventos select').removeClass('form-control-sm');
        
        // Desmarcar todos os checkboxes
        $('.checkbox-evento').prop('checked', false);
        $('#checkboxTodos').prop('checked', false);
        
        // Recarregar dados originais
        carregarEventos();
    });
    
    // Função para salvar alterações
    $('#btnSalvarEventos').on('click', function() {
        var $btn = $(this);
        
        // Desabilitar botão simples
        $btn.prop('disabled', true);
        
        // Verificar se há eventos selecionados
        var eventosSelecionados = $('.checkbox-evento:checked').length;
        if (eventosSelecionados === 0) {
            toastr.warning('Por favor, selecione pelo menos um evento para atualizar');
            $btn.prop('disabled', false);
            return;
        }
        
        // Coletar apenas eventos selecionados
        var dados = [];
        console.log('Coletando dados dos eventos selecionados...');
        
        $('#tbodyEventos tr[data-id]').each(function() {
            var $row = $(this);
            var id = $row.data('id');
            var $checkbox = $row.find('.checkbox-evento');
            var isSelected = $checkbox.is(':checked');
            
            console.log('Evento ID:', id, 'Selecionado:', isSelected);
            
            if (id && isSelected) {
                var ve = $row.find('select[name="ve"]').val();
                var pf = $row.find('select[name="pf"]').val();
                
                console.log('Evento ID:', id, 'VE:', ve, 'PF:', pf);
                
                // Sempre incluir eventos selecionados (remover verificação de mudança para simplificar)
                dados.push({
                    id: parseInt(id),
                    ve: ve ? parseInt(ve) : null,
                    pf: pf ? parseInt(pf) : null
                });
            }
        });
        
        console.log('Dados coletados:', dados);
        
        if (dados.length === 0) {
            toastr.warning('Nenhum evento selecionado');
            $btn.prop('disabled', false);
            return;
        }
        
        console.log('Enviando ' + dados.length + ' eventos para atualização:', dados);
        
        $.ajax({
            url: '{{ route("telecom-importacao.salvar-eventos") }}',
            type: 'POST',
            timeout: 10000, // Timeout de 10 segundos
            data: {
                _token: '{{ csrf_token() }}',
                eventos: dados
            },
            success: function(response) {
                console.log('Resposta do servidor:', response);
                
                if (response.success) {
                    toastr.success(response.message || 'Eventos atualizados com sucesso!');
                    
                    // Reabilitar o botão antes de escondê-lo
                    $btn.prop('disabled', false);
                    
                    // Voltar para o estado inicial (botão Editar Eventos visível)
                    setTimeout(function() {
                        // Resetar interface para estado inicial
                        $('#btnEditarEventos').show();
                        $('#btnSalvarEventos, #btnCancelarEdicao').hide();
                        $('.checkbox-evento').hide();
                        $('#checkboxTodos').hide();
                        $('.checkbox-evento').prop('checked', false);
                        $('#checkboxTodos').prop('checked', false);
                        $('#tbodyEventos select').prop('disabled', true).removeClass('form-control-sm');
                        
                        // Recarregar dados para mostrar as alterações
                        carregarEventos();
                    }, 1000);
                } else {
                    toastr.error(response.message || 'Erro ao atualizar eventos');
                    // Reabilitar o botão em caso de erro
                    $btn.prop('disabled', false);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro na requisição:', xhr.responseText);
                if (status === 'timeout') {
                    toastr.error('Timeout: Operação demorou muito para ser concluída');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    toastr.error('Erro: ' + xhr.responseJSON.message);
                } else {
                    toastr.error('Erro ao atualizar eventos: ' + error);
                }
            },
            complete: function() {
                // Reabilitar o botão apenas em caso de erro
                $btn.prop('disabled', false);
            }
        });
    });
    
    // Botão recarregar eventos
    $('#btnRecarregarEventos').on('click', function() {
        console.log('Recarregando eventos manualmente...');
        carregarEventos();
    });
    
    // Funcionalidades dos filtros
    $('#btnFiltrarEventos').on('click', function() {
        carregarEventos();
    });
    
    $('#btnLimparFiltros').on('click', function() {
        $('#filtroDescricao').val('');
        $('#filtroVe').val('');
        $('#filtroStatus').val('');
        carregarEventos();
    });
    
    
    // Filtro em tempo real para descrição (com delay para evitar muitas requisições)
    var timeoutDescricao;
    $('#filtroDescricao').on('input', function() {
        var $input = $(this);
        clearTimeout(timeoutDescricao);
        
        // Indicador visual de que está filtrando
        $input.addClass('border-info');
        
        timeoutDescricao = setTimeout(function() {
            $input.removeClass('border-info');
            carregarEventos();
        }, 500); // Aguarda 500ms após parar de digitar
    });
    
    // Funcionalidades dos checkboxes
    $('#checkboxTodos').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('.checkbox-evento').prop('checked', isChecked);
        
        // Garantir que o botão Salvar esteja habilitado quando há seleções
        if (isChecked) {
            $('#btnSalvarEventos').prop('disabled', false);
        }
    });
    
    // Event listener para checkboxes individuais
    $(document).on('change', '.checkbox-evento', function() {
        // Garantir que o botão Salvar esteja habilitado quando há seleções
        var temSelecionados = $('.checkbox-evento:checked').length > 0;
        $('#btnSalvarEventos').prop('disabled', !temSelecionados);
        
        // Atualizar checkbox "Selecionar Todos"
        var totalCheckboxes = $('.checkbox-evento').length;
        var checkboxesMarcados = $('.checkbox-evento:checked').length;
        $('#checkboxTodos').prop('checked', totalCheckboxes === checkboxesMarcados);
    });
    
    // Selecionar todos
    $('#btnSelecionarTodos').on('click', function() {
        $('.checkbox-evento').prop('checked', true);
        $('#checkboxTodos').prop('checked', true);
        
        // Habilitar botão Salvar quando há seleções
        $('#btnSalvarEventos').prop('disabled', false);
    });
    
    // Desmarcar todos
    $('#btnDesmarcarTodos').on('click', function() {
        $('.checkbox-evento').prop('checked', false);
        $('#checkboxTodos').prop('checked', false);
        
        // Desabilitar botão Salvar quando não há seleções
        $('#btnSalvarEventos').prop('disabled', true);
    });
    
    // Atualizar checkbox "todos" quando checkboxes individuais mudarem
    $(document).on('change', '.checkbox-evento', function() {
        var totalCheckboxes = $('.checkbox-evento').length;
        var checkedCheckboxes = $('.checkbox-evento:checked').length;
        
        $('#checkboxTodos').prop('checked', totalCheckboxes === checkedCheckboxes);
    });
    
    
    // Função para atualizar indicador de filtros ativos
    function atualizarIndicadorFiltros() {
        var filtrosAtivos = [];
        
        if ($('#filtroDescricao').val()) {
            filtrosAtivos.push('Descrição: "' + $('#filtroDescricao').val() + '"');
        }
        
        if ($('#filtroVe').val()) {
            var veTexto = $('#filtroVe option:selected').text();
            filtrosAtivos.push('VE: ' + veTexto);
        }
        
        if ($('#filtroStatus').val()) {
            var statusTexto = $('#filtroStatus option:selected').text();
            filtrosAtivos.push('Status: ' + statusTexto);
        }
        
        // Atualizar texto do botão de filtrar
        var $btnFiltrar = $('#btnFiltrarEventos');
        if (filtrosAtivos.length > 0) {
            $btnFiltrar.html('<i class="fas fa-filter mr-1"></i>Filtrar (' + filtrosAtivos.length + ')');
            $btnFiltrar.removeClass('btn-info').addClass('btn-warning');
        } else {
            $btnFiltrar.html('<i class="fas fa-filter mr-1"></i>Filtrar Eventos');
            $btnFiltrar.removeClass('btn-warning').addClass('btn-info');
        }
        
        console.log('Filtros ativos:', filtrosAtivos);
    }
    
    // Funcionalidades de edição e exclusão
    $('#btnEditarEventos').on('click', function() {
        console.log('Modo de edição ativado');
        // Habilitar edição inline dos campos
        $('#tbodyEventos select[name="ve"], #tbodyEventos select[name="pf"]').prop('disabled', false);
        $('#btnEditarEventos').hide();
        $('#btnSalvarEventos').show();
        $('#btnCancelarEdicao').show();
    });
    
    $('#btnSalvarEventos').on('click', function() {
        console.log('Salvando alterações...');
        var alteracoes = [];
        
        $('#tbodyEventos tr[data-id]').each(function() {
            var $row = $(this);
            var id = $row.data('id');
            var ve = $row.find('select[name="ve"]').val();
            var pf = $row.find('select[name="pf"]').val();
            var veOriginal = $row.data('ve-original');
            var pfOriginal = $row.data('pf-original');
            
            if (ve !== veOriginal || pf !== pfOriginal) {
                alteracoes.push({
                    id: id,
                    ve: ve,
                    pf: pf
                });
            }
        });
        
        if (alteracoes.length > 0) {
            $.ajax({
                url: '{{ route("telecom.tipo-eventos.bulk-update") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    alteracoes: alteracoes
                },
                success: function(response) {
                    console.log('Alterações salvas:', response);
                    toastr.success('Alterações salvas com sucesso!');
                    carregarEventos(); // Recarregar lista
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao salvar:', error);
                    toastr.error('Erro ao salvar alterações');
                }
            });
        } else {
            toastr.info('Nenhuma alteração para salvar');
        }
    });
    
    $('#btnCancelarEdicao').on('click', function() {
        console.log('Cancelando edição');
        carregarEventos(); // Recarregar lista para restaurar valores originais
    });
    
    $('#btnExcluirEventos').on('click', function() {
        var selecionados = [];
        $('.checkbox-evento:checked').each(function() {
            selecionados.push($(this).val());
        });
        
        if (selecionados.length === 0) {
            toastr.warning('Selecione pelo menos um evento para excluir');
            return;
        }
        
        if (confirm('Tem certeza que deseja excluir ' + selecionados.length + ' evento(s)?')) {
            // Excluir cada evento individualmente
            var promises = [];
            selecionados.forEach(function(id) {
                var promise = $.ajax({
                    url: '{{ route("telecom-tipo-evento.destroy", ":id") }}'.replace(':id', id),
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    }
                });
                promises.push(promise);
            });
            
            // Aguardar todas as exclusões
            Promise.all(promises).then(function() {
                console.log('Eventos excluídos com sucesso');
                toastr.success('Eventos excluídos com sucesso!');
                carregarEventos(); // Recarregar lista
            }).catch(function(error) {
                console.error('Erro ao excluir:', error);
                toastr.error('Erro ao excluir alguns eventos');
                carregarEventos(); // Recarregar lista mesmo com erro
            });
        }
    });
    
    // Carregar eventos automaticamente quando a página carregar
    // ===== FUNCIONALIDADES DA ABA TELEFONES =====
    
    // Variáveis para armazenar dados originais e filtrados
    var telefonesOriginais = [];
    var telefonesFiltrados = [];
    var paginacaoAtual = {
        current_page: 1,
        per_page: 50,
        total: 0,
        total_pages: 0
    };

    // Função para carregar telefones com filtros
    function carregarTelefones(page = 1, filtros = {}) {
        console.log('Carregando telefones - Página:', page, 'Filtros:', filtros);
        $('#loadingTelefones').show();
        $('#tbodyTelefones').empty();

        $.ajax({
            url: '{{ route("telecom-tratar-importacao.table-data") }}',
            type: 'GET',
            data: {
                page: page,
                per_page: paginacaoAtual.per_page,
                filtro_nome: filtros.nome || '',
                filtro_telefone: filtros.telefone || '',
                filtro_secao: filtros.secao || ''
            },
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                console.log('Resposta recebida:', response);
                console.log('HTML recebido:', response.html);
                console.log('Paginação:', response.pagination);
                console.log('Tamanho do HTML:', response.html ? response.html.length : 'HTML vazio');
                
                $('#tbodyTelefones').html(response.html);
                $('#loadingTelefones').hide();
                
                // Verificar se há dados
                var rowsCount = $('#tbodyTelefones tr').length;
                console.log('Número de linhas carregadas:', rowsCount);
                
                if (rowsCount === 0) {
                    console.warn('Nenhuma linha foi carregada!');
                    $('#tbodyTelefones').html('<tr><td colspan="10" class="text-center text-warning">Nenhum registro encontrado</td></tr>');
                }
                
                // Atualizar informações de paginação
                paginacaoAtual = response.pagination;
                atualizarControlesPaginacao();
                
                // Sincronizar barras de rolagem
                sincronizarBarrasRolagem();
                
                // Modo padrão aplicado automaticamente
                
                // Garantir que o botão CC esteja no estado correto
                $('#btnToggleCC').html('<i class="fas fa-eye-slash"></i> Ocultar CC');
                $('#btnToggleCC').removeClass('btn-outline-success').addClass('btn-outline-warning');
                
                // Garantir que as colunas CC estejam visíveis por padrão
                $('.table-responsive').removeClass('cc-hidden');
                $('th:nth-child(4), th:nth-child(5), th:nth-child(6)').show();
                $('td:nth-child(4), td:nth-child(5), td:nth-child(6)').show();
                $('.scrollbar-top div').css('width', '800px');
                
                console.log('Estado inicial: Colunas CC visíveis, largura 800px');
                
                // Armazenar dados originais para filtros
                setTimeout(function() {
                    telefonesOriginais = $('#tbodyTelefones tr').map(function() {
                        var row = $(this);
                        var id = row.find('input[type="checkbox"]').val();
                        var nome = row.find('select[name="id_colaborador"] option:selected').text();
                        var telefone = row.find('td:eq(1)').text().trim(); // Telefone agora está na posição 1
                        var plano = row.find('select[name="id_plano"] option:selected').text();
                        
                        return {
                            id: id,
                            nome: nome,
                            telefone: telefone,
                            plano: plano,
                            element: row
                        };
                    }).get();
                    
                    telefonesFiltrados = telefonesOriginais.slice();
                    console.log('Telefones originais armazenados:', telefonesOriginais.length);
                    
                    // Mostrar todos os telefones quando carregados
                    $('#tbodyTelefones tr').show();
                }, 100);
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar telefones:', xhr.responseText);
                console.error('Status:', status);
                console.error('Error:', error);
                $('#loadingTelefones').hide();
                
                var errorMessage = 'Erro ao filtrar telefones. Tente novamente.';
                
                // Tentar obter mensagem de erro do JSON de resposta
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseJSON.html) {
                        // Se tem HTML de erro, usar ele
                        $('#tbodyTelefones').html(xhr.responseJSON.html);
                        toastr.error('Erro ao filtrar telefones. Verifique os dados e tente novamente.');
                        return;
                    }
                } else if (xhr.responseText) {
                    try {
                        var jsonResponse = JSON.parse(xhr.responseText);
                        if (jsonResponse.message) {
                            errorMessage = jsonResponse.message;
                        }
                    } catch(e) {
                        // Se não conseguir fazer parse, usar mensagem padrão
                        errorMessage = 'Erro ao filtrar telefones. Tente novamente.';
                    }
                }
                
                $('#tbodyTelefones').html('<tr><td colspan="10" class="text-center text-danger">' + errorMessage + '</td></tr>');
                toastr.error(errorMessage);
            }
        });
    }
    
    // Função para aplicar filtros (text inputs)
    function aplicarFiltrosTelefones() {
        var filtroNome = $('#filtroNomeTelefone').val().toLowerCase().trim();
        var filtroTelefone = $('#filtroNumeroTelefone').val().toLowerCase().trim();
        var filtroPlano = $('#filtroPlanoTelefone').val().toLowerCase().trim();
        
        console.log('Aplicando filtros:', {
            nome: filtroNome,
            telefone: filtroTelefone,
            plano: filtroPlano,
            totalOriginais: telefonesOriginais.length
        });
        
        // Verificar se temos dados originais
        if (!telefonesOriginais || telefonesOriginais.length === 0) {
            console.warn('Nenhum telefone original carregado!');
            return;
        }
        
        // Se não há filtros, mostrar todos
        if (!filtroNome && !filtroTelefone && !filtroPlano) {
            $('#tbodyTelefones tr').show();
            telefonesFiltrados = telefonesOriginais.slice();
            console.log('Nenhum filtro aplicado - mostrando todos os telefones:', telefonesFiltrados.length);
            return;
        }
        
        // Aplicar filtros
        telefonesFiltrados = telefonesOriginais.filter(function(telefone) {
            var nomeMatch = !filtroNome || (telefone.nome && telefone.nome.toLowerCase().includes(filtroNome));
            var telefoneMatch = !filtroTelefone || (telefone.telefone && telefone.telefone.toLowerCase().includes(filtroTelefone));
            var planoMatch = !filtroPlano || (telefone.plano && telefone.plano.toLowerCase().includes(filtroPlano));
            
            return nomeMatch && telefoneMatch && planoMatch;
        });
        
        // Esconder todas as linhas primeiro
        $('#tbodyTelefones tr').hide();
        
        // Mostrar apenas os filtrados
        telefonesFiltrados.forEach(function(telefone) {
            if (telefone.element) {
                telefone.element.show();
            }
        });
        
        console.log('Filtros aplicados. Telefones visíveis:', telefonesFiltrados.length);
    }

    // Função alternativa de filtro usando DOM diretamente
    function aplicarFiltrosDOM() {
        var filtroNome = $('#filtroNomeTelefone').val().toLowerCase().trim();
        var filtroTelefone = $('#filtroNumeroTelefone').val().toLowerCase().trim();
        var filtroPlano = $('#filtroPlanoTelefone').val().toLowerCase().trim();
        
        console.log('Aplicando filtros DOM:', {
            nome: filtroNome,
            telefone: filtroTelefone,
            plano: filtroPlano
        });
        
        var linhasVisiveis = 0;
        
        $('#tbodyTelefones tr').each(function() {
            var row = $(this);
            var nome = row.find('select[name="id_colaborador"] option:selected').text().toLowerCase();
            var telefone = row.find('td:eq(1)').text().toLowerCase().trim();
            var plano = row.find('select[name="id_plano"] option:selected').text().toLowerCase();
            
            var nomeMatch = !filtroNome || nome.includes(filtroNome);
            var telefoneMatch = !filtroTelefone || telefone.includes(filtroTelefone);
            var planoMatch = !filtroPlano || plano.includes(filtroPlano);
            
            if (nomeMatch && telefoneMatch && planoMatch) {
                row.show();
                linhasVisiveis++;
            } else {
                row.hide();
            }
        });
        
        console.log('Filtros DOM aplicados. Linhas visíveis:', linhasVisiveis);
    }

    // Botão filtrar telefones
    $('#btnFiltrarTelefones').on('click', function() {
        console.log('Botão Filtrar clicado - executando consulta no servidor...');
        
        // Coletar filtros dos campos
        var filtroNome = $('#filtroNomeTelefone').val().trim();
        var filtroTelefone = $('#filtroNumeroTelefone').val().trim();
        var filtroSecao = $('#filtroSecaoTelefone').val().trim();
        
        console.log('Filtros coletados:', {
            nome: filtroNome,
            telefone: filtroTelefone,
            secao: filtroSecao
        });
        
        // Se não há filtros, carregar todos os registros (como o botão Mostrar Todos fazia)
        if (!filtroNome && !filtroTelefone && !filtroSecao) {
            console.log('Nenhum filtro preenchido - carregando todos os registros');
            carregarTelefones(1); // Sem parâmetros de filtro
        } else {
            console.log('Filtros preenchidos - aplicando filtros');
            carregarTelefones(1, {
                nome: filtroNome,
                telefone: filtroTelefone,
                secao: filtroSecao
            });
        }
        
        console.log('Consulta executada no servidor');
    });

    // Event listeners para filtros de texto (removidos - agora usa consulta no servidor)
    // $('#filtroNomeTelefone, #filtroNumeroTelefone, #filtroPlanoTelefone').on('input', function() {
    //     aplicarFiltrosDOM();
    // });
    
    // Event listener para Enter nos campos de filtro
    $('#filtroNomeTelefone, #filtroNumeroTelefone, #filtroSecaoTelefone').on('keypress', function(e) {
        if (e.which === 13) { // Enter
            $('#btnFiltrarTelefones').click();
        }
    });

    // Botão limpar filtros
    $('#btnLimparFiltrosTelefones').on('click', function() {
        console.log('Limpando todos os filtros...');
        
        // Limpar campos de filtro
        $('#filtroNomeTelefone, #filtroNumeroTelefone, #filtroSecaoTelefone').val('');
        
        // Recarregar telefones sem filtros
        carregarTelefones(1, {});
        
        // Desmarcar todos os checkboxes
        $('.checkbox-telefone').prop('checked', false);
        $('#checkboxTodosTelefones').prop('checked', false);
        
        console.log('Filtros limpos e dados recarregados');
    });
    
    
    // Função para ativar modo de edição
    $('#btnEditarTelefones').on('click', function() {
        console.log('Ativando modo de edição de telefones...');
        
        $('#btnEditarTelefones').hide();
        $('#btnSalvarTelefones, #btnCancelarEdicaoTelefones').show();
        $('#checkboxTodosTelefones').show();
        
        // Aguardar um pouco para garantir que os elementos estejam prontos
        setTimeout(function() {
            // Mostrar checkboxes
            $('.checkbox-telefone').show();
            console.log('Checkboxes de telefones mostrados:', $('.checkbox-telefone').length);
            
            // Tornar campos editáveis - corrigido para funcionar como eventos cobrados
            $('#tbodyTelefones select').prop('disabled', false);
            $('#tbodyTelefones select').addClass('form-control-sm');
            console.log('Selects de telefones habilitados:', $('#tbodyTelefones select').length);
            
            // Forçar atualização visual
            $('#tbodyTelefones select').trigger('change');
        }, 150);
    });
    
    // Função para cancelar edição
    $('#btnCancelarEdicaoTelefones').on('click', function() {
        console.log('Cancelando edição de telefones...');
        
        $('#btnEditarTelefones').show();
        $('#btnSalvarTelefones, #btnCancelarEdicaoTelefones').hide();
        $('#checkboxTodosTelefones').hide();
        
        // Esconder checkboxes
        $('.checkbox-telefone').hide();
        $('.checkbox-telefone').prop('checked', false);
        $('#checkboxTodosTelefones').prop('checked', false);
        
        // Desabilitar campos - corrigido para funcionar como eventos cobrados
        $('#tbodyTelefones select').prop('disabled', true);
        $('#tbodyTelefones select').removeClass('form-control-sm');
        
        // Recarregar dados originais
        carregarTelefones();
    });
    
    // Função para salvar alterações
    $('#btnSalvarTelefones').on('click', function() {
        var $btn = $(this);
        
        // Desabilitar botão simples
        $btn.prop('disabled', true);
        
        // Verificar se há telefones selecionados
        var telefonesSelecionados = $('.checkbox-telefone:checked');
        if (telefonesSelecionados.length === 0) {
            toastr.warning('Selecione pelo menos um telefone para editar.');
            $btn.prop('disabled', false);
            return;
        }
        
        // Coletar dados dos telefones selecionados
        var dados = [];
        telefonesSelecionados.each(function() {
            var telefoneId = $(this).val();
            var row = $(this).closest('tr');
            
            var idColaborador = row.find('select[name="id_colaborador"]').val();
            var idPlano = row.find('select[name="id_plano"]').val();
            var status = row.find('select[name="status"]').val();
            
            // Converter valores vazios para null (devido às foreign keys)
            if (!idColaborador || idColaborador === '') {
                idColaborador = null;
            }
            if (!idPlano || idPlano === '') {
                idPlano = null;
            }
            
            console.log('Coletando dados do telefone ID:', telefoneId);
            console.log('  - id_colaborador:', idColaborador, '(convertido de:', row.find('select[name="id_colaborador"]').val(), ')');
            console.log('  - id_plano:', idPlano, '(convertido de:', row.find('select[name="id_plano"]').val(), ')');
            console.log('  - status:', status);
            
            dados.push({
                id: telefoneId,
                id_colaborador: idColaborador,
                id_plano: idPlano,
                status: status
            });
        });
        
        console.log('Dados para salvar:', dados);
        
        // Enviar dados via AJAX
        $.ajax({
            url: '{{ route("telecom-telefones.update-batch") }}',
            method: 'POST',
            data: JSON.stringify({ telefones: dados }),
            contentType: 'application/json',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            timeout: 30000,
            success: function(response) {
                console.log('Resposta do servidor:', response);
                
                if (response.success) {
                    toastr.success(response.message || 'Telefones atualizados com sucesso!');
                    
                    // Voltar para o estado inicial (botão Editar Telefones visível)
                    setTimeout(function() {
                        // Resetar interface para estado inicial
                        $('#btnEditarTelefones').show();
                        $('#btnSalvarTelefones, #btnCancelarEdicaoTelefones').hide();
                        $('#checkboxTodosTelefones').hide();
                        $('.checkbox-telefone').hide();
                        $('.checkbox-telefone').prop('checked', false);
                        $('#checkboxTodosTelefones').prop('checked', false);
                        $('#tbodyTelefones select').prop('disabled', true);
                        $('#tbodyTelefones select').removeClass('form-control-sm');
                        
                        // Recarregar dados para mostrar as alterações
                        carregarTelefones();
                    }, 1000);
                } else {
                    toastr.error(response.message || 'Erro ao atualizar telefones');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro na requisição:', xhr.responseText);
                if (status === 'timeout') {
                    toastr.error('Timeout: Operação demorou muito para ser concluída');
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    toastr.error(xhr.responseJSON.message);
                } else {
                    toastr.error('Erro ao salvar telefones');
                }
            },
            complete: function() {
                // Reabilitar botão
                $btn.prop('disabled', false);
            }
        });
    });
    
    // Botão recarregar telefones
    $('#btnRecarregarTelefones').on('click', function() {
        console.log('Recarregando telefones manualmente...');
        carregarTelefones();
    });
    
    // Funcionalidades dos checkboxes de telefones
    $('#checkboxTodosTelefones').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('.checkbox-telefone').prop('checked', isChecked);
    });
    
    // Função para atualizar controles de paginação
    function atualizarControlesPaginacao() {
        if (paginacaoAtual.total_pages > 1) {
            $('#controlesPaginacao').show();
            
            // Atualizar informações de registros
            var inicio = ((paginacaoAtual.current_page - 1) * paginacaoAtual.per_page) + 1;
            var fim = Math.min(paginacaoAtual.current_page * paginacaoAtual.per_page, paginacaoAtual.total);
            
            $('#inicioRegistros').text(inicio);
            $('#fimRegistros').text(fim);
            $('#totalRegistros').text(paginacaoAtual.total);
            
            // Atualizar botões
            $('#btnAnterior').toggleClass('disabled', !paginacaoAtual.has_prev);
            $('#btnProximo').toggleClass('disabled', !paginacaoAtual.has_next);
        } else {
            $('#controlesPaginacao').hide();
        }
    }
    
    // Sincronizar barras de rolagem superior e inferior
    function sincronizarBarrasRolagem() {
        var $scrollbarTop = $('.scrollbar-top');
        var $scrollbarBottom = $('.table-responsive');
        
        // Remover eventos anteriores para evitar duplicação
        $scrollbarTop.off('scroll.sync');
        $scrollbarBottom.off('scroll.sync');
        
        // Sincronizar rolagem da barra superior com a inferior
        $scrollbarTop.on('scroll.sync', function() {
            $scrollbarBottom.off('scroll.sync');
            $scrollbarBottom.scrollLeft($scrollbarTop.scrollLeft());
            $scrollbarBottom.on('scroll.sync', syncBottomToTop);
        });
        
        // Sincronizar rolagem da barra inferior com a superior
        $scrollbarBottom.on('scroll.sync', syncBottomToTop);
        
        function syncBottomToTop() {
            $scrollbarTop.off('scroll.sync');
            $scrollbarTop.scrollLeft($scrollbarBottom.scrollLeft());
            $scrollbarTop.on('scroll.sync', function() {
                $scrollbarBottom.off('scroll.sync');
                $scrollbarBottom.scrollLeft($scrollbarTop.scrollLeft());
                $scrollbarBottom.on('scroll.sync', syncBottomToTop);
            });
        }
    }
    
    // Eventos de paginação
    $('#btnAnterior').on('click', function(e) {
        e.preventDefault();
        if (paginacaoAtual.has_prev) {
            carregarTelefones(paginacaoAtual.current_page - 1);
        }
    });
    
    $('#btnProximo').on('click', function(e) {
        e.preventDefault();
        if (paginacaoAtual.has_next) {
            carregarTelefones(paginacaoAtual.current_page + 1);
        }
    });
    
    // Evento delegado para garantir que o botão funcione sempre
    $(document).on('click', '#btnToggleCC', function() {
        var $btn = $(this);
        var $table = $('.table-responsive');
        var $scrollbar = $('.scrollbar-top div');
        
        console.log('Botão Toggle CC clicado (evento delegado)');
        
        if ($table.hasClass('cc-hidden')) {
            // Mostrar colunas CC
            $table.removeClass('cc-hidden');
            $scrollbar.css('width', '800px');
            $btn.html('<i class="fas fa-eye-slash"></i> Ocultar CC');
            $btn.removeClass('btn-outline-success').addClass('btn-outline-warning');
            
            // Mostrar colunas CC diretamente
            $('th:nth-child(4), th:nth-child(5), th:nth-child(6)').show();
            $('td:nth-child(4), td:nth-child(5), td:nth-child(6)').show();
            
            console.log('Colunas CC mostradas');
        } else {
            // Ocultar colunas CC
            $table.addClass('cc-hidden');
            $scrollbar.css('width', '500px');
            $btn.html('<i class="fas fa-eye"></i> Mostrar CC');
            $btn.removeClass('btn-outline-warning').addClass('btn-outline-success');
            
            // Ocultar colunas CC diretamente
            $('th:nth-child(4), th:nth-child(5), th:nth-child(6)').hide();
            $('td:nth-child(4), td:nth-child(5), td:nth-child(6)').hide();
            
            console.log('Colunas CC ocultadas');
        }
        
        // Forçar re-renderização
        $table.trigger('resize');
    });
    
    // Carregar telefones automaticamente quando a aba for clicada
    $('#telefones-tab').on('click', function() {
        console.log('Aba Cadastro clicada - carregando telefones automaticamente');
        carregarTelefones(1);
    });
    
    // ===== FIM FUNCIONALIDADES DA ABA TELEFONES =====

    // ===== FUNCIONALIDADES DE IMPORTAR CADASTRO =====
    function importarCadastro() {
        var formData = new FormData();
        var arquivo = $('#arquivoCadastro')[0].files[0];
        var idEmpresa = $('#id_empresa_cadastro').val();
        
        if (!arquivo) {
            alert('Por favor, selecione um arquivo para importar.');
            return;
        }
        
        if (!idEmpresa) {
            alert('Por favor, selecione uma empresa.');
            return;
        }
        
        // Confirmação antes de limpar e importar
        if (!confirm('ATENÇÃO: Esta ação irá LIMPAR TODOS os registros da tabela telecom_vinculos e importar os novos dados.\n\nDeseja continuar?')) {
            return;
        }
        
        formData.append('arquivo', arquivo);
        formData.append('id_empresa', idEmpresa);
        
        var $btn = $('#btnConfirmarImportacao');
        var originalText = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Importando...');
        
        $.ajax({
            url: '{{ route("telecom-vinculos.importar-cadastro") }}',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            timeout: 600000, // 10 minutos (600 segundos)
            success: function(response) {
                $btn.prop('disabled', false).html(originalText);
                
                if (response && response.success === true) {
                    $('#modalImportarCadastro').modal('hide');
                    $('#formImportarCadastro')[0].reset();
                    
                    // Exibir log detalhado se disponível
                    if (response.log_detalhado) {
                        alert(response.log_detalhado);
                    } else {
                        // Mensagem alternativa
                        var mensagem = '✅ IMPORTAÇÃO CONCLUÍDA COM SUCESSO!\n\n';
                        mensagem += '📊 Registros importados: ' + (response.quantidade || 0);
                        
                        if (response.total_na_tabela !== undefined) {
                            mensagem += '\n📋 Total na tabela: ' + response.total_na_tabela;
                        }
                        
                        var temColaboradores = (response.colaboradores_criados && response.colaboradores_criados > 0) || 
                                              (response.colaboradores_atualizados && response.colaboradores_atualizados > 0);
                        
                        if (temColaboradores) {
                            mensagem += '\n\n👥 Processamento de Colaboradores:';
                            if (response.colaboradores_criados && response.colaboradores_criados > 0) {
                                mensagem += '\n   ✓ ' + response.colaboradores_criados + ' novo(s) colaborador(es) criado(s)';
                            }
                            if (response.colaboradores_atualizados && response.colaboradores_atualizados > 0) {
                                mensagem += '\n   ✓ ' + response.colaboradores_atualizados + ' vinculo(s) atualizado(s)';
                            }
                        }
                        
                        var temCentrosCusto = (response.cc_criados && response.cc_criados > 0) || 
                                             (response.cc_atualizados && response.cc_atualizados > 0);
                        
                        if (temCentrosCusto) {
                            mensagem += '\n\n📁 Processamento de Centros de Custo:';
                            if (response.cc_criados && response.cc_criados > 0) {
                                mensagem += '\n   ✓ ' + response.cc_criados + ' novo(s) CC criado(s)';
                            }
                            if (response.cc_atualizados && response.cc_atualizados > 0) {
                                mensagem += '\n   ✓ ' + response.cc_atualizados + ' vinculo(s) atualizado(s)';
                            }
                        }
                        
                        if (response.linhas_ignoradas && response.linhas_ignoradas > 0) {
                            mensagem += '\n\n⚠️ Linhas vazias ignoradas: ' + response.linhas_ignoradas;
                        }
                        
                        alert(mensagem);
                    }
                    
                    setTimeout(function() {
                        location.reload();
                    }, 500);
                } else {
                    alert('Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                $btn.prop('disabled', false).html(originalText);
                
                var mensagemErro = 'Erro ao importar arquivo.';
                
                if (xhr.status === 400 || xhr.status === 422 || xhr.status === 500) {
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        mensagemErro = xhr.responseJSON.message;
                    }
                } else if (status === 'timeout') {
                    mensagemErro = 'Tempo limite de importação excedido. Tente com um arquivo menor.';
                }
                
                alert(mensagemErro);
            }
        });
    }
    // ===== FIM FUNCIONALIDADES DE IMPORTAR CADASTRO =====

    $(document).ready(function() {
        console.log('Página carregada, carregando eventos...');
        
        // Aguardar um pouco para garantir que todos os elementos estejam prontos
        setTimeout(function() {
            carregarEventos();
        }, 500);
    });
</script>

<!-- Modal Importar Cadastro -->
<div class="modal fade" id="modalImportarCadastro" tabindex="-1" role="dialog" aria-labelledby="modalImportarCadastroLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalImportarCadastroLabel">
                    <i class="fas fa-file-upload me-2"></i>Importar Cadastro de Vínculos
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formImportarCadastro" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="id_empresa_cadastro">Empresa *</label>
                        <select class="form-control" id="id_empresa_cadastro" name="id_empresa" required>
                            <option value="">Selecione uma empresa</option>
                            @foreach($empresas as $empresa)
                            <option value="{{ $empresa->id }}">{{ $empresa->razao_social }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Selecione a empresa à qual os vínculos serão associados.
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="arquivoCadastro">Arquivo Excel (XLSX, XLS ou CSV) *</label>
                        <input type="file" class="form-control-file" id="arquivoCadastro" name="arquivo" accept=".xlsx,.xls,.csv" required>
                        <small class="form-text text-muted">
                            <div class="alert alert-info p-2 mb-2 mt-2">
                                <strong><i class="fas fa-info-circle"></i> ESTRUTURA DO ARQUIVO EXCEL:</strong>
                                <br>
                                <strong>Tabela Destino:</strong> <code>telecom_vinculos</code>
                                <br><br>
                                <strong>Ordem das Colunas (a primeira linha com títulos será ignorada):</strong>
                                <table class="table table-sm table-bordered mt-2 mb-2">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Coluna</th>
                                            <th>Campo na Tabela</th>
                                            <th>Tipo</th>
                                            <th>Obrigatório</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><strong>A (1)</strong></td>
                                            <td><code>colaborador</code></td>
                                            <td>Texto</td>
                                            <td>Não</td>
                                        </tr>
                                        <tr>
                                            <td><strong>B (2)</strong></td>
                                            <td><code>telefone</code></td>
                                            <td>Texto</td>
                                            <td>Não</td>
                                        </tr>
                                        <tr>
                                            <td><strong>C (3)</strong></td>
                                            <td><code>plano</code></td>
                                            <td>Texto</td>
                                            <td>Não</td>
                                        </tr>
                                        <tr>
                                            <td><strong>D (4)</strong></td>
                                            <td><code>valor</code></td>
                                            <td>Número</td>
                                            <td>Não</td>
                                        </tr>
                                        <tr>
                                            <td><strong>E (5)</strong></td>
                                            <td><code>contratados</code></td>
                                            <td>Texto</td>
                                            <td>Não</td>
                                        </tr>
                                        <tr>
                                            <td><strong>F (6)</strong></td>
                                            <td><code>cc1</code></td>
                                            <td>Texto</td>
                                            <td>Não</td>
                                        </tr>
                                        <tr>
                                            <td><strong>G (7)</strong></td>
                                            <td><code>cc2</code></td>
                                            <td>Texto</td>
                                            <td>Não</td>
                                        </tr>
                                        <tr>
                                            <td><strong>H (8)</strong></td>
                                            <td><code>cc3</code></td>
                                            <td>Texto</td>
                                            <td>Não</td>
                                        </tr>
                                    </tbody>
                                </table>
                                
                                <strong><i class="fas fa-cogs"></i> PROCESSAMENTO AUTOMÁTICO:</strong><br>
                                • Colaboradores inexistentes serão criados em <code>telecom_colaboradores</code><br>
                                • Centros de Custo inexistentes serão criados em <code>telecom_cc</code><br>
                                • Campos CC1, CC2 e CC3 serão substituídos pelos IDs correspondentes<br>
                                • Tempo máximo de processamento: 10 minutos (600 segundos)
                            </div>
                            
                            <div class="alert alert-danger p-2 mb-0">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>ATENÇÃO:</strong> Esta importação irá <strong>LIMPAR TODOS os registros</strong> da tabela <code>telecom_vinculos</code> antes de importar os novos dados!
                            </div>
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="btnConfirmarImportacao" onclick="importarCadastro()">
                        <i class="fas fa-upload me-1"></i>Importar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
