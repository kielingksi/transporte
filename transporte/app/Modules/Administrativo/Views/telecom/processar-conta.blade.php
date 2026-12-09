@extends('layouts.app')

@section('title', 'Processar Conta')

@section('content')
<div class="content-wrapper">
    <!-- Header com informações do usuário -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-cogs me-2"></i>Processar Conta
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('telecom.cadastro') }}">Telecom</a></li>
                            <li class="breadcrumb-item active">Processar Conta</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <!-- Botões de Acesso Rápido -->
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-tools me-2"></i>Acesso Rápido
                            </h3>
                        </div>
                        <div class="card-body p-2">
                            <div class="mb-2">
                                <button class="btn btn-success btn-block btn-sm quick-access-btn" data-form="importar">
                                    <i class="fas fa-upload me-2"></i>Importar
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-info btn-block btn-sm quick-access-btn" data-form="eventos">
                                    <i class="fas fa-calendar-alt me-2"></i>Eventos
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-primary btn-block btn-sm quick-access-btn" data-form="planos">
                                    <i class="fas fa-mobile-alt me-2"></i>Planos
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-warning btn-block btn-sm quick-access-btn" data-form="cadastro">
                                    <i class="fas fa-users me-2"></i>Cadastro
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-secondary btn-block btn-sm quick-access-btn active" data-form="processar">
                                    <i class="fas fa-cogs me-2"></i>Processar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Conteúdo Principal -->
                <div class="col-md-9">
                    <!-- Subformulário Processar -->
                    <div id="form-processar" class="subform-content">
                <div class="card">
                    <div class="card-header py-1">
                        <h6 class="card-title mb-0" style="font-size: 0.9rem;">
                            <i class="fas fa-sync-alt mr-1"></i>Processar Planos Contratados
                        </h6>
                    </div>
                    <div class="card-body py-1">
                        <!-- Primeira linha: Filtros e Botões -->
                        <div class="row">
                            <!-- Filtros -->
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-4">
                                        <label class="form-label" style="font-size: 0.75rem;">Empresa:</label>
                                        <select class="form-control form-control-sm" name="id_empresa" id="id_empresa">
                                            <option value="">Todas as empresas</option>
                                            @if(isset($empresas))
                                                @foreach($empresas as $empresa)
                                                    <option value="{{ $empresa->id }}">{{ $empresa->razao_social }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" style="font-size: 0.75rem;">Operadora:</label>
                                        <select class="form-control form-control-sm" name="id_operadora" id="id_operadora">
                                            <option value="">Todas as operadoras</option>
                                            @if(isset($operadoras))
                                                @foreach($operadoras as $operadora)
                                                    <option value="{{ $operadora->id }}">{{ $operadora->nome_operadora }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" style="font-size: 0.75rem;">Conta:</label>
                                        <select class="form-control form-control-sm" name="id_conta" id="id_conta">
                                            <option value="">Todas as contas</option>
                                            @if(isset($contas))
                                                @foreach($contas as $conta)
                                                    <option value="{{ $conta->id }}">{{ $conta->nome_conta }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Botões -->
                            <div class="col-md-4">
                                <div class="row">
                                    <div class="col-12">
                                        <label class="form-label" style="font-size: 0.75rem;">Ações:</label>
                                        <div class="btn-group-vertical btn-group-sm w-100" role="group">
                                            <button type="button" class="btn btn-success btn-sm" id="btnProcessar" onclick="processarPlanosContratados('remover')">
                                                <i class="fas fa-sync-alt mr-1"></i>Processar Planos
                                            </button>
                                            <button type="button" class="btn btn-danger btn-sm" id="btnRemover" onclick="removerProcessamento()">
                                                <i class="fas fa-trash mr-1"></i>Remover Processamento
                                            </button>
                                            <button type="button" class="btn btn-info btn-sm" id="btnExportar" onclick="exportarRegistros()">
                                                <i class="fas fa-download mr-1"></i>Exportar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Linha separadora -->
                        <hr class="my-2" style="border-color: #dee2e6;">
                        
                        <!-- Segunda linha: Tabela de Resumo -->
                        <div class="row">
                            <div class="col-12">
                                <!-- Tabela Resumo por Conta -->
                                <div class="table-responsive">
                                    <table class="table table-sm table-striped table-hover">
                                        <thead class="thead-light">
                                            <tr>
                                                <th style="font-size: 0.7rem; padding: 2px 4px;">Conta</th>
                                                <th style="font-size: 0.7rem; padding: 2px 4px;">Valor</th>
                                                <th style="font-size: 0.7rem; padding: 2px 4px;">Valor Empresa</th>
                                                <th style="font-size: 0.7rem; padding: 2px 4px;">Qd Telefones</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyResumoConta">
                                            <!-- Conteúdo carregado via AJAX -->
                                        </tbody>
                                    </table>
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

<style>
/* Estilo dos botões de acesso rápido igual à home */
.quick-access-btn.active {
    opacity: 0.8;
    transform: scale(0.98);
}

.quick-access-btn:hover {
    opacity: 0.9;
    transform: scale(1.02);
    transition: all 0.2s ease;
}

/* Espaçamento específico para subformulário Processar */
#form-processar .card-header {
    padding: 5px 10px !important;
}

#form-processar .card-body {
    padding: 8px !important;
}
</style>

<script>
$(document).ready(function() {
    // Controle dos botões de acesso rápido - apenas visual
    $('.quick-access-btn').click(function() {
        // Remove active de todos os botões
        $('.quick-access-btn').removeClass('active');
        
        // Adiciona active ao botão clicado
        $(this).addClass('active');
        
        // Apenas o subformulário Processar está visível
        // Os outros botões são apenas decorativos
    });

    // Mostrar o formulário processar por padrão
    $('#form-processar').show();

    // Função para carregar resumo por conta
    function carregarResumoConta() {
        $.ajax({
            url: '{{ route("telecom.processar-conta.resumo-conta") }}',
            method: 'GET',
            data: {
                id_empresa: $('#id_empresa').val(),
                id_operadora: $('#id_operadora').val(),
                id_conta: $('#id_conta').val()
            },
            success: function(response) {
                console.log('Dados do resumo por conta:', response);
                var tbody = $('#tbodyResumoConta');
                tbody.empty();
                
                if (response.data && response.data.length > 0) {
                    response.data.forEach(function(item) {
                        var linha = '<tr>' +
                            '<td style="font-size: 0.7rem; padding: 2px 4px;">' + (item.nome_conta || '-') + '</td>' +
                            '<td style="font-size: 0.7rem; padding: 2px 4px;">R$ ' + parseFloat(item.valor || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                            '<td style="font-size: 0.7rem; padding: 2px 4px;">R$ ' + parseFloat(item.valor_empresa || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '</td>' +
                            '<td style="font-size: 0.7rem; padding: 2px 4px;">' + (item.qtd_telefones || 0) + '</td>' +
                            '</tr>';
                        tbody.append(linha);
                    });
                } else {
                    tbody.append('<tr><td colspan="4" class="text-center" style="font-size: 0.7rem; padding: 8px;">Nenhum registro encontrado</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar resumo por conta:', error);
                $('#tbodyResumoConta').html('<tr><td colspan="4" class="text-center text-danger" style="font-size: 0.7rem; padding: 8px;">Erro ao carregar dados</td></tr>');
            }
        });
    }

    // Carregar resumo por conta automaticamente
    carregarResumoConta();

    // Recarregar dados quando os filtros mudarem
    $('#id_empresa, #id_operadora, #id_conta').change(function() {
        carregarResumoConta();
    });

    // Função para exportar registros
    window.exportarRegistros = function() {
        ProgressoExportacao.executar({
            titulo: 'Exportar registros da conta',
            arquivo: 'processar-conta.xlsx',
            tipo: 'excel',
            estimado: 12,
            url: '{{ route("telecom.processar-conta.exportar") }}',
            dados: {
                id_empresa: $('#id_empresa').val() || '',
                id_operadora: $('#id_operadora').val() || '',
                id_conta: $('#id_conta').val() || ''
            }
        });
    };

    // Função para processar planos contratados
    window.processarPlanosContratados = function(acao) {
        $.ajax({
            url: '{{ route("telecom.processar-conta.processar-planos") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                acao: acao
            },
            success: function(response) {
                alert(response.message || 'Operação realizada com sucesso!');
                carregarResumoConta();
            },
            error: function(xhr) {
                alert('Erro: ' + (xhr.responseJSON?.message || 'Erro desconhecido'));
            }
        });
    };

    // Função para remover processamento
    window.removerProcessamento = function() {
        $.ajax({
            url: '{{ route("telecom.processar-conta.remover-processamento") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                alert(response.message || 'Processamento removido com sucesso!');
                carregarResumoConta();
            },
            error: function(xhr) {
                alert('Erro: ' + (xhr.responseJSON?.message || 'Erro desconhecido'));
            }
        });
    };

});
</script>
@endsection
