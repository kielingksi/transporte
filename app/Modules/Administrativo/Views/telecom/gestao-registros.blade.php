@extends('layouts.app')

@section('title', 'Gestão de Registros')

@section('content')
<style>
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
    <!-- Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-database me-2"></i>Gestão de Registros
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item active">Gestão de Registros</li>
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
                                <!-- Botão Tratar Importação -->
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <button class="btn btn-primary btn-block btn-sm tab-button" data-tab="tratar">
                                        <i class="fas fa-cogs me-1"></i>Tratar Importação
                                    </button>
                                </div>
                                
                                <!-- Botão Histórico de Tratamento -->
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <button class="btn btn-info btn-block btn-sm tab-button" data-tab="historico">
                                        <i class="fas fa-history me-1"></i>Histórico de Tratamento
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
                    <!-- Aba Tratar Importação -->
                    <div class="card tab-content active" id="tab-tratar">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-cogs me-2"></i>Tratar Importação
                            </h3>
                        </div>
                        <div class="card-body">
                            <!-- Botão de Transferência -->
                            <div class="row mb-3">
                                <div class="col-md-12 text-center">
                                    <button type="button" class="btn btn-warning btn-sm" id="btn-transferir-para-historico">
                                        <i class="fas fa-archive"></i> Transferir para Histórico
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Lista de Registros em Tratamento -->
                            <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                                <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                        <tr>
                                            <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                            <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                            <th style="font-size: 10px; padding: 4px;">Conta</th>
                                            <th style="font-size: 10px; padding: 4px;">Vencimento</th>
                                            <th style="font-size: 10px; padding: 4px;">Qtd Tel</th>
                                            <th style="font-size: 10px; padding: 4px;">Valor Total</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-tratamento">
                                        <tr>
                                            <td colspan="6" class="text-center py-3">
                                                <i class="fas fa-spinner fa-spin"></i> Carregando...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Aba Histórico de Tratamento -->
                    <div class="card tab-content" id="tab-historico">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-history me-2"></i>Histórico de Tratamento
                            </h3>
                        </div>
                        <div class="card-body">
                            <!-- Botão de Retorno -->
                            <div class="row mb-3">
                                <div class="col-md-12 text-center">
                                    <button type="button" class="btn btn-success btn-sm" id="btn-retornar-para-tratamento">
                                        <i class="fas fa-undo"></i> Retornar para Tratamento
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Lista de Registros no Histórico -->
                            <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                                <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                        <tr>
                                            <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                            <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                            <th style="font-size: 10px; padding: 4px;">Conta</th>
                                            <th style="font-size: 10px; padding: 4px;">Vencimento</th>
                                            <th style="font-size: 10px; padding: 4px;">Qtd Tel</th>
                                            <th style="font-size: 10px; padding: 4px;">Valor Total</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-historico">
                                        <tr>
                                            <td colspan="6" class="text-center py-3">
                                                <i class="fas fa-spinner fa-spin"></i> Carregando...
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
    </section>
</div>

<script>
$(document).ready(function() {
    // Controle de abas (mesmo estilo de Tratar Importação)
    $('.tab-button').on('click', function(e) {
        e.preventDefault();
        
        var tabName = $(this).data('tab');
        
        // Remove active de todos os botões e conteúdos
        $('.tab-button').removeClass('btn-primary btn-info').addClass('btn-secondary');
        $('.tab-content').removeClass('active');
        
        // Adiciona active no botão clicado
        if (tabName === 'tratar') {
            $(this).removeClass('btn-secondary').addClass('btn-primary');
            carregarListaTratamento();
        } else if (tabName === 'historico') {
            $(this).removeClass('btn-secondary').addClass('btn-info');
            carregarListaHistorico();
        }
        
        // Mostra o conteúdo da aba
        $('#tab-' + tabName).addClass('active');
    });
    
    // Botões de transferência
    $('#btn-transferir-para-historico').click(function() {
        transferirParaHistorico();
    });
    
    $('#btn-retornar-para-tratamento').click(function() {
        retornarParaTratamento();
    });
    
    // Carregar lista inicial
    carregarListaTratamento();
    
    // Função para carregar lista de tratamento
    function carregarListaTratamento() {
        console.log('Carregando lista de tratamento...');
        console.log('URL:', '{{ route("telecom.gestao-registros.listar-tratamento") }}');
        
        $.ajax({
            url: '{{ route("telecom.gestao-registros.listar-tratamento") }}',
            type: 'GET',
            success: function(response) {
                console.log('Resposta recebida:', response);
                console.log('Success:', response.success);
                console.log('Dados:', response.dados);
                console.log('Quantidade de dados:', response.dados ? response.dados.length : 0);
                
                if (response.success) {
                    atualizarTabelaTratamento(response.dados);
                } else {
                    console.error('Response.success = false');
                    $('#tbody-tratamento').html('<tr><td colspan="6" class="text-center text-muted">Nenhum registro encontrado</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro AJAX:', error);
                console.error('Status:', status);
                console.error('XHR:', xhr);
                console.error('Response Text:', xhr.responseText);
                $('#tbody-tratamento').html('<tr><td colspan="6" class="text-center text-danger">Erro ao carregar dados: ' + error + '</td></tr>');
            }
        });
    }
    
    // Função para carregar lista de histórico
    function carregarListaHistorico() {
        console.log('Carregando lista de histórico...');
        
        $.ajax({
            url: '{{ route("telecom.gestao-registros.listar-historico") }}',
            type: 'GET',
            success: function(response) {
                console.log('Resposta:', response);
                if (response.success) {
                    atualizarTabelaHistorico(response.dados);
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar lista:', error);
                $('#tbody-historico').html('<tr><td colspan="6" class="text-center text-danger">Erro ao carregar dados</td></tr>');
            }
        });
    }
    
    // Função para atualizar tabela de tratamento
    function atualizarTabelaTratamento(dados) {
        console.log('Atualizando tabela de tratamento...');
        console.log('Dados recebidos:', dados);
        
        var tbody = $('#tbody-tratamento');
        tbody.empty();
        
        if (dados && dados.length > 0) {
            console.log('Processando ' + dados.length + ' registros...');
            dados.forEach(function(item, index) {
                console.log('Registro ' + index + ':', item);
                var linha = '<tr>' +
                    '<td style="padding: 4px;">' + (item.empresa || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.operadora || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.conta || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.data_vencimento || 'N/A') + '</td>' +
                    '<td style="padding: 4px; text-align: center;">' + (item.qtd_telefones || 0) + '</td>' +
                    '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_total || 0).toFixed(2).replace('.', ',')) + '</td>' +
                    '</tr>';
                tbody.append(linha);
            });
            console.log('Tabela atualizada com sucesso!');
        } else {
            console.log('Nenhum dado para exibir');
            tbody.html('<tr><td colspan="6" class="text-center text-muted">Nenhum registro encontrado</td></tr>');
        }
    }
    
    // Função para atualizar tabela de histórico
    function atualizarTabelaHistorico(dados) {
        var tbody = $('#tbody-historico');
        tbody.empty();
        
        if (dados && dados.length > 0) {
            dados.forEach(function(item) {
                var linha = '<tr>' +
                    '<td style="padding: 4px;">' + (item.empresa || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.operadora || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.conta || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.data_vencimento || 'N/A') + '</td>' +
                    '<td style="padding: 4px; text-align: center;">' + (item.qtd_telefones || 0) + '</td>' +
                    '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_total || 0).toFixed(2).replace('.', ',')) + '</td>' +
                    '</tr>';
                tbody.append(linha);
            });
        } else {
            tbody.html('<tr><td colspan="6" class="text-center text-muted">Nenhum registro encontrado</td></tr>');
        }
    }
    
    // Função para transferir para histórico
    function transferirParaHistorico() {
        if (!confirm('Deseja transferir todos os registros para o histórico?\n\nEsta ação irá mover todos os registros e limpar a tabela de tratamento.')) {
            return;
        }
        
        $('#btn-transferir-para-historico').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Transferindo...');
        
        $.ajax({
            url: '{{ route("tratar-telecom.transferir-historico") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('Transferência concluída com sucesso!\n' +
                          'Registros transferidos: ' + response.quantidade_transferida + '\n' +
                          'Tabela de tratamento limpa!');
                    carregarListaTratamento();
                    carregarListaHistorico();
                } else {
                    alert('Erro: ' + response.message);
                }
            },
            error: function(xhr) {
                alert('Erro ao transferir registros.');
            },
            complete: function() {
                $('#btn-transferir-para-historico').prop('disabled', false).html('<i class="fas fa-archive"></i> Transferir para Histórico');
            }
        });
    }
    
    // Função para retornar para tratamento
    function retornarParaTratamento() {
        if (!confirm('Deseja retornar todos os registros do histórico para tratamento?\n\nEsta ação irá mover todos os registros e limpar o histórico.')) {
            return;
        }
        
        $('#btn-retornar-para-tratamento').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Retornando...');
        
        $.ajax({
            url: '{{ route("tratar-telecom.transferir-tratamento") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('Retorno concluído com sucesso!\n' +
                          'Registros retornados: ' + response.quantidade_transferida + '\n' +
                          'Histórico limpo!');
                    carregarListaTratamento();
                    carregarListaHistorico();
                } else {
                    alert('Erro: ' + response.message);
                }
            },
            error: function(xhr) {
                alert('Erro ao retornar registros.');
            },
            complete: function() {
                $('#btn-retornar-para-tratamento').prop('disabled', false).html('<i class="fas fa-undo"></i> Retornar para Tratamento');
            }
        });
    }
});
</script>

@endsection
