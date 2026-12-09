@extends('layouts.app')

@section('title', 'Telefones Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-phone me-2"></i>Telefones Telecom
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
                            <li class="breadcrumb-item active">Telefones</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid" style="padding-left: 10px; padding-right: 10px;">
            <!-- Botões de Ação -->
            <div class="row mb-3">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0" style="border-collapse: collapse;">
                                <tbody>
                                    <tr>
                                        @if(hasPermission('create_telecom_telefones'))
                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <a href="{{ route('telecom-telefones.create') }}" class="btn btn-primary btn-sm" title="Adicionar Telefone">
                                                <i class="bi bi-plus-circle"></i>
                                            </a>
                                        </td>
                                        @endif
                                        @if(hasPermission('export_telecom_telefones'))
                                        <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <button id="btnExportarTelefones" class="btn btn-info btn-sm" title="Baixar Modelo de Importação">
                                                <i class="bi bi-download"></i>
                                            </button>
                                        </td>
                                        @endif
                                        @if(hasPermission('edit_telecom_telefones'))
                                        <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <button id="btnUploadVinculacao" class="btn btn-success btn-sm" title="Upload de Vinculação">
                                                <i class="fas fa-upload"></i>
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
                                            <strong style="font-size: 12px; color: #000000;">Total de Telefones</strong><br>
                                            <span style="font-size: 12px; color: #000000;">{{ $totalTelefones }}</span>
                                        </td>
                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <strong style="font-size: 12px; color: #000000;">Ativos</strong><br>
                                            <span style="font-size: 12px; color: #000000;">{{ $ativosCount }}</span>
                                        </td>
                                        <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <strong style="font-size: 12px; color: #000000;">Inativos</strong><br>
                                            <span style="font-size: 12px; color: #000000;">{{ $inativosCount }}</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista de Telefones com Funcionalidades da Aba Cadastro Telefones -->
            <div class="row">
                <div class="col-12">
                    <div class="card" style="margin: 0;">
                        <div class="card-header">
                            <h3 class="card-title">Lista de Telefones</h3>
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
                                    <label for="filtroPlanoTelefone" class="form-label">Nome do Plano:</label>
                                    <input type="text" id="filtroPlanoTelefone" class="form-control form-control-sm" placeholder="Digite parte do nome...">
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
                                <table class="table table-sm tabela-consulta-telefones" style="width: 100%;">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th width="40px">
                                                <input type="checkbox" id="checkboxTodosTelefones" style="display: none;">
                                            </th>
                                            <th>Telefone / Colaborador / Plano</th>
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
    </section>
</div>

<!-- Modal para Vincular Telefones -->
<div class="modal fade" id="modalVincularTelefones" tabindex="-1" role="dialog" aria-labelledby="modalVincularTelefonesLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalVincularTelefonesLabel">
                    <i class="fas fa-upload"></i> Importar Dados para Vinculação
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="formVincularTelefones" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="arquivoVinculacao" class="form-label">
                            <strong>Arquivo para Importação</strong>
                        </label>
                        <input type="file" class="form-control @error('arquivo_vinculacao') is-invalid @enderror" 
                               id="arquivoVinculacao" name="arquivo_vinculacao" 
                               accept=".txt,.xlsx" required>
                        <small class="form-text text-muted">
                            <i class="fas fa-info-circle"></i> 
                            Selecione um arquivo TXT ou Excel para importar os dados que serão processados posteriormente.
                            <br><strong>Dica:</strong> Use o botão "Download" acima para baixar um modelo Excel com a estrutura correta.
                            <br><strong>Formato TXT:</strong> Cada linha deve conter: Empresa;CC1;CC2;CC3;Operadora;Telefone;Nome;Plano;Valor
                            <br><strong>Formato Excel:</strong> Colunas "empresa", "cc1", "cc2", "cc3", "operadora", "telefone", "nome", "plano", "valor" (primeira linha será ignorada)
                            <br><strong>Exemplo de conteúdo TXT:</strong>
                            <br>Empresa A;CC Administrativo;CC Vendas;CC TI;Claro;11987654321;João Silva;Plano Básico;50.00
                            <br>Empresa A;CC Administrativo;CC Vendas;CC TI;Vivo;11987654322;Maria Santos;Plano Premium;80.00
                            <br>Empresa B;CC Diretoria;CC Operações;CC Suporte;Tim;11987654323;Pedro Oliveira;Plano Executivo;120.00
                            <br><br><strong>Nota:</strong> Os dados serão importados para processamento posterior.
                        </small>
                        <div id="info-arquivo" class="form-text text-info font-weight-bold" style="display: none;">
                            Arquivo selecionado: <span id="nome-arquivo"></span>
                        </div>
                        <div id="error-arquivo_vinculacao" class="invalid-feedback" style="display: none;"></div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" id="btnProcessarVinculacao" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Importar
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>
    .tabela-consulta-telefones {
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }

    .tabela-consulta-telefones thead th {
        background-color: #343a40;
        color: white;
        border-color: #454d55;
        font-weight: 600;
        font-size: 0.75rem;
        text-align: left;
        padding: 0.4rem 0.5rem;
        vertical-align: middle;
    }

    .tabela-consulta-telefones tbody tr.linha-telefone td {
        font-size: 0.7rem;
        vertical-align: top;
        white-space: normal;
        border-top: none;
        border-bottom: 2px solid #6c757d;
        padding: 0.55rem 0.4rem !important;
        background-color: #fff;
    }

    .tabela-consulta-telefones tbody tr.linha-telefone:nth-child(even) td {
        background-color: #f8f9fa;
    }

    .linha-telefone-info {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 6px;
        flex-wrap: wrap;
    }

    .numero-telefone {
        font-weight: 700;
        min-width: 110px;
        font-size: 0.78rem;
        color: #212529;
    }

    .linha-cc {
        display: flex;
        align-items: flex-end;
        gap: 8px;
        flex-wrap: wrap;
    }

    .campo-cc {
        flex: 1;
        min-width: 140px;
    }

    .rotulo-cc {
        display: block;
        font-size: 0.62rem;
        font-weight: 600;
        color: #6c757d;
        margin-bottom: 2px;
        letter-spacing: 0.3px;
    }

    .cc-hidden .linha-cc {
        display: none !important;
    }

    .tabela-consulta-telefones select {
        font-size: 0.65rem !important;
        padding: 0.2rem 0.3rem !important;
        height: auto !important;
        min-height: 28px;
        width: 100%;
        min-width: 120px;
    }

    .linha-telefone-info select[name="id_colaborador"],
    .linha-telefone-info select[name="id_plano"] {
        flex: 1;
        min-width: 160px;
    }

    .btn-group .btn {
        margin-right: 2px;
    }

    .form-control-sm {
        font-size: 0.75rem;
    }

    .table-responsive {
        border: none;
        box-shadow: none;
        max-width: 100%;
        overflow-x: auto;
    }

    .dataTables_info {
        font-size: 0.875rem;
        color: #6c757d;
    }

    .pagination {
        margin: 0;
    }

    .content-wrapper {
        margin-left: 0;
    }

    .main-sidebar {
        display: none;
    }

    .content-wrapper .content {
        margin-left: 0;
        padding-left: 0;
    }

    .card {
        border: none;
        box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
    }
</style>
@endsection

@section('scripts')
<script>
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
            url: '{{ route("telecom-telefones.table-data") }}',
            type: 'GET',
            data: {
                page: page,
                per_page: paginacaoAtual.per_page,
                filtro_nome: filtros.nome || '',
                filtro_telefone: filtros.telefone || '',
                filtro_plano: filtros.plano || ''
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
                    $('#tbodyTelefones').html('<tr><td colspan="2" class="text-center text-warning">Nenhum registro encontrado</td></tr>');
                }
                
                // Atualizar informações de paginação
                paginacaoAtual = response.pagination;
                atualizarControlesPaginacao();
                
                // Garantir que o botão CC esteja no estado correto
                $('#btnToggleCC').html('<i class="fas fa-eye-slash"></i> Ocultar CC');
                $('#btnToggleCC').removeClass('btn-outline-success').addClass('btn-outline-warning');
                $('.table-responsive').removeClass('cc-hidden');
                $('.linha-cc').show();
                
                // Armazenar dados originais para filtros
                setTimeout(function() {
                    telefonesOriginais = $('#tbodyTelefones tr').map(function() {
                        var row = $(this);
                        var id = row.find('input[type="checkbox"]').val();
                        var nome = row.find('select[name="id_colaborador"] option:selected').text();
                        var telefone = row.find('.numero-telefone').text().trim();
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
                
                var errorMessage = 'Erro ao carregar telefones';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    errorMessage = xhr.responseText;
                }
                
                $('#tbodyTelefones').html('<tr><td colspan="2" class="text-center text-danger">' + errorMessage + '</td></tr>');
                toastr.error('Erro ao carregar telefones: ' + error);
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
            var telefone = row.find('.numero-telefone').text().toLowerCase().trim();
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
        var filtroPlano = $('#filtroPlanoTelefone').val().trim();
        
        console.log('Filtros coletados:', {
            nome: filtroNome,
            telefone: filtroTelefone,
            plano: filtroPlano
        });
        
        // Se não há filtros, carregar todos os registros (como o botão Mostrar Todos fazia)
        if (!filtroNome && !filtroTelefone && !filtroPlano) {
            console.log('Nenhum filtro preenchido - carregando todos os registros');
            carregarTelefones(1); // Sem parâmetros de filtro
        } else {
            console.log('Filtros preenchidos - aplicando filtros');
            carregarTelefones(1, {
                nome: filtroNome,
                telefone: filtroTelefone,
                plano: filtroPlano
            });
        }
        
        console.log('Consulta executada no servidor');
    });

    // Event listeners para filtros de texto (removidos - agora usa consulta no servidor)
    // $('#filtroNomeTelefone, #filtroNumeroTelefone, #filtroPlanoTelefone').on('input', function() {
    //     aplicarFiltrosDOM();
    // });
    
    // Event listener para Enter nos campos de filtro
    $('#filtroNomeTelefone, #filtroNumeroTelefone, #filtroPlanoTelefone').on('keypress', function(e) {
        if (e.which === 13) { // Enter
            $('#btnFiltrarTelefones').click();
        }
    });

    // Botão limpar filtros
    $('#btnLimparFiltrosTelefones').on('click', function() {
        console.log('Limpando todos os filtros...');
        
        // Limpar campos de filtro
        $('#filtroNomeTelefone, #filtroNumeroTelefone, #filtroPlanoTelefone').val('');
        
        // Recarregar telefones sem filtros
        carregarTelefones(1, {});
        
        // Desmarcar todos os checkboxes
        $('.checkbox-telefone').prop('checked', false);
        $('#checkboxTodosTelefones').prop('checked', false);
        
        console.log('Filtros limpos e dados recarregados');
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
        
        if ($table.hasClass('cc-hidden')) {
            $table.removeClass('cc-hidden');
            $btn.html('<i class="fas fa-eye-slash"></i> Ocultar CC');
            $btn.removeClass('btn-outline-success').addClass('btn-outline-warning');
        } else {
            $table.addClass('cc-hidden');
            $btn.html('<i class="fas fa-eye"></i> Mostrar CC');
            $btn.removeClass('btn-outline-warning').addClass('btn-outline-success');
        }
    });
    
    
    
    // Função para ativar modo de edição
    $('#btnEditarTelefones').on('click', function() {
        console.log('Ativando modo de edição de telefones...');
        
        $('#btnEditarTelefones').hide();
        $('#btnSalvarTelefones, #btnCancelarEdicaoTelefones').show();
        
        // Mostrar checkbox "Selecionar Todos"
        $('#checkboxTodosTelefones').show();
        
        // Aguardar um pouco para garantir que os elementos estejam prontos
        setTimeout(function() {
            // Mostrar checkboxes
            $('.checkbox-telefone').show();
            console.log('Checkboxes de telefones mostrados:', $('.checkbox-telefone').length);
            
            // Tornar campos editáveis
            $('#tbodyTelefones select[name="id_colaborador"], #tbodyTelefones select[name="id_plano"], #tbodyTelefones select[name="id_cc1"], #tbodyTelefones select[name="id_cc2"], #tbodyTelefones select[name="id_cc3"], #tbodyTelefones select[name="status"]').prop('disabled', false);
            console.log('Campos de telefones habilitados para edição');
            
        }, 100);
    });
    
    // Função para cancelar edição
    $('#btnCancelarEdicaoTelefones').on('click', function() {
        console.log('Cancelando edição de telefones...');
        
        $('#btnEditarTelefones').show();
        $('#btnSalvarTelefones, #btnCancelarEdicaoTelefones').hide();
        
        // Esconder checkbox "Selecionar Todos"
        $('#checkboxTodosTelefones').hide();
        
        // Esconder checkboxes
        $('.checkbox-telefone').hide();
        $('.checkbox-telefone').prop('checked', false);
        $('#checkboxTodosTelefones').prop('checked', false);
        
        // Desabilitar campos
        $('#tbodyTelefones select[name="id_colaborador"], #tbodyTelefones select[name="id_plano"], #tbodyTelefones select[name="id_cc1"], #tbodyTelefones select[name="id_cc2"], #tbodyTelefones select[name="id_cc3"], #tbodyTelefones select[name="status"]').prop('disabled', true);
        
        console.log('Edição de telefones cancelada');
    });
    
    // Função para salvar alterações
    $('#btnSalvarTelefones').on('click', function() {
        console.log('Salvando alterações de telefones...');
        
        var telefonesParaSalvar = [];
        var telefonesSelecionados = $('.checkbox-telefone:checked');
        
        if (telefonesSelecionados.length === 0) {
            toastr.warning('Selecione pelo menos um telefone para salvar.');
            return;
        }
        
        // Mostrar loading no botão
        var $btn = $(this);
        var originalText = $btn.html();
        $btn.html('<i class="fas fa-spinner fa-spin"></i> Salvando...');
        $btn.prop('disabled', true);
        
        telefonesSelecionados.each(function() {
            var $row = $(this).closest('tr');
            var telefoneId = $(this).val();
            
            var dados = {
                id: telefoneId,
                id_colaborador: $row.find('select[name="id_colaborador"]').val(),
                id_plano: $row.find('select[name="id_plano"]').val(),
                id_cc1: $row.find('select[name="id_cc1"]').val(),
                id_cc2: $row.find('select[name="id_cc2"]').val(),
                id_cc3: $row.find('select[name="id_cc3"]').val(),
                status: $row.find('select[name="status"]').val()
            };
            
            telefonesParaSalvar.push(dados);
        });
        
        console.log('Telefones para salvar:', telefonesParaSalvar);
        
        $.ajax({
            url: '{{ route("telecom-telefones.update-batch") }}',
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: {
                telefones: telefonesParaSalvar
            },
            success: function(response) {
                console.log('Resposta do servidor:', response);
                
                if (response.success) {
                    toastr.success(response.message);
                    
                    if (response.warnings && response.warnings.length > 0) {
                        response.warnings.forEach(function(warning) {
                            toastr.warning(warning);
                        });
                    }
                } else {
                    toastr.error(response.message || 'Erro ao salvar telefones');
                }
                
                // Voltar para o estado inicial (botão Editar Telefones visível)
                setTimeout(function() {
                    // Resetar interface para estado inicial
                    $('#btnEditarTelefones').show();
                    $('#btnSalvarTelefones, #btnCancelarEdicaoTelefones').hide();
                    
                    // Esconder checkbox "Selecionar Todos"
                    $('#checkboxTodosTelefones').hide();
                    
                    $('.checkbox-telefone').hide();
                    $('.checkbox-telefone').prop('checked', false);
                    $('#checkboxTodosTelefones').prop('checked', false);
                    
                    // Desabilitar campos
                    $('#tbodyTelefones select[name="id_colaborador"], #tbodyTelefones select[name="id_plano"], #tbodyTelefones select[name="id_cc1"], #tbodyTelefones select[name="id_cc2"], #tbodyTelefones select[name="id_cc3"], #tbodyTelefones select[name="status"]').prop('disabled', true);
                    
                    console.log('Interface resetada para estado inicial');
                }, 1000);
                
            },
            error: function(xhr, status, error) {
                console.error('Erro ao salvar telefones:', xhr.responseText);
                toastr.error('Erro ao salvar telefones: ' + error);
            },
            complete: function() {
                // Restaurar botão
                $btn.html(originalText);
                $btn.prop('disabled', false);
            }
        });
    });
    
    // Botão recarregar
    $('#btnRecarregarTelefones').on('click', function() {
        console.log('Recarregando telefones...');
        
        // Se estiver em modo de edição, cancelar primeiro
        if ($('#btnSalvarTelefones').is(':visible')) {
            console.log('Cancelando edição antes de recarregar...');
            $('#btnCancelarEdicaoTelefones').click();
            
            // Aguardar um pouco e depois recarregar
            setTimeout(function() {
                carregarTelefones(paginacaoAtual.current_page);
            }, 200);
        } else {
            carregarTelefones(paginacaoAtual.current_page);
        }
    });
    
    // Checkbox "Selecionar Todos" - Plano
    $('#checkboxTodosTelefones').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('.checkbox-telefone').prop('checked', isChecked);
        console.log('Checkbox "Selecionar Todos" (Plano) alterado:', isChecked);
    });
    

    $(document).ready(function() {
        console.log('Página carregada, iniciando...');
        
        // Carregar telefones automaticamente na página inicial
        carregarTelefones(1);
        console.log('Telefones carregados automaticamente');
    });

    // Função para exportar modelo de importação
    $('#btnExportarTelefones').on('click', function() {
        ProgressoExportacao.executar({
            titulo: 'Modelo de importação de telefones',
            arquivo: 'modelo-telefones.xlsx',
            tipo: 'excel',
            method: 'GET',
            estimado: 6,
            url: '{{ route("telecom-telefones.export") }}'
        });
    });

    // ========== FUNCIONALIDADE DE VINCULAR TELEFONES ==========
    
    // Abrir modal de vincular telefones via botão Upload
    $('#btnUploadVinculacao').on('click', function() {
        console.log('Abrindo modal de vinculação de telefones...');
        $('#modalVincularTelefones').modal('show');
        $('#arquivoVinculacao').focus();
    });
    
    // Mostrar nome do arquivo selecionado
    $('#arquivoVinculacao').on('change', function() {
        var arquivo = this.files[0];
        if (arquivo) {
            $('#nome-arquivo').text(arquivo.name);
            $('#info-arquivo').show();
        } else {
            $('#info-arquivo').hide();
        }
    });
    
    // Processar vinculação
    $('#btnProcessarVinculacao').on('click', function() {
        console.log('Processando importação e vinculação de telefones...');
        
        var arquivo = $('#arquivoVinculacao')[0].files[0];
        if (!arquivo) {
            toastr.warning('Por favor, selecione um arquivo para importação.');
            $('#arquivoVinculacao').focus();
            return;
        }
        
        // Verificar se é arquivo TXT ou Excel
        var extensao = arquivo.name.toLowerCase();
        if (!extensao.endsWith('.txt') && !extensao.endsWith('.xlsx')) {
            toastr.error('Por favor, selecione apenas arquivos TXT ou Excel (.xlsx).');
            return;
        }
        
        // Mostrar loading no botão
        var $btn = $(this);
        var originalText = $btn.html();
        $btn.html('<i class="fas fa-spinner fa-spin"></i> Importando...');
        $btn.prop('disabled', true);
        
        // Criar FormData para upload
        var formData = new FormData();
        formData.append('arquivo_vinculacao', arquivo);
        formData.append('_token', $('meta[name="csrf-token"]').attr('content'));
        
        // Enviar arquivo para o servidor
        $.ajax({
            url: '{{ route("telecom-telefones.vincular-colaboradores") }}',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                console.log('Resposta do servidor:', response);
                
                // Restaurar botão imediatamente
                $btn.html(originalText);
                $btn.prop('disabled', false);
                
                if (response.success) {
                    // Mostrar mensagem principal
                    toastr.success(response.message);
                    
                    // Mostrar detalhes do processamento
                    if (response.detalhes_processamento && response.detalhes_processamento.length > 0) {
                        response.detalhes_processamento.forEach(function(detalhe) {
                            if (detalhe.tipo === 'success') {
                                console.log('✅ ' + detalhe.mensagem);
                            } else if (detalhe.tipo === 'warning') {
                                console.log('⚠️ ' + detalhe.mensagem);
                                toastr.warning(detalhe.mensagem);
                            } else if (detalhe.tipo === 'error') {
                                console.log('❌ ' + detalhe.mensagem);
                                toastr.error(detalhe.mensagem);
                            }
                        });
                    }
                    
                    // Mostrar resumo no console
                    console.log('📊 RESUMO DO PROCESSAMENTO:');
                    console.log('   • Registros importados: ' + response.importados);
                    console.log('   • Colaboradores encontrados: ' + response.colaboradores_encontrados);
                    console.log('   • Colaboradores inseridos: ' + response.colaboradores_inseridos);
                    console.log('   • Telefones vinculados: ' + response.telefones_atualizados);
                    console.log('   • Telefones não encontrados: ' + response.telefones_nao_encontrados);
                    console.log('   • Registros processados (com ID): ' + response.registros_processados);
                    console.log('   • Registros com nomes: ' + response.registros_com_nomes);
                    
                    // Mostrar detalhes se houver erros
                    if (response.erros > 0) {
                        toastr.warning(response.erros + ' erro(s) ocorreram durante o processamento.');
                        
                        // Mostrar alguns erros no console para debug
                        if (response.detalhes_erros && response.detalhes_erros.length > 0) {
                            console.log('Erros encontrados:', response.detalhes_erros);
                        }
                    }
                    
                    // Fechar modal e limpar formulário imediatamente
                    $('#modalVincularTelefones').modal('hide');
                    $('#arquivoVinculacao').val('');
                    $('#info-arquivo').hide();
                    
                } else {
                    toastr.error(response.message || 'Erro ao processar importação');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao processar importação:', xhr.responseText);
                
                // Restaurar botão em caso de erro
                $btn.html(originalText);
                $btn.prop('disabled', false);
                
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    toastr.error('Erro: ' + xhr.responseJSON.message);
                } else {
                    toastr.error('Erro ao processar importação: ' + error);
                }
            }
        });
    });
    
    // Limpar formulário quando modal for fechado
    $('#modalVincularTelefones').on('hidden.bs.modal', function() {
        $('#arquivoVinculacao').val('');
        $('#info-arquivo').hide();
        $('#error-arquivo_vinculacao').hide();
        $('#arquivoVinculacao').removeClass('is-invalid');
    });
</script>
@endsection
