
@if(isset($erro))
<div class="alert alert-danger">
    <i class="fas fa-exclamation-triangle me-2"></i>{{ $erro }}
</div>
@endif

<!-- Filtros e Botão de Processamento -->
<div class="row mb-3">
    <div class="col-12">
<div class="card">
    <div class="card-header py-2">
        <h6 class="card-title mb-0">
                    <i class="fas fa-filter mr-1"></i>Filtros de Processamento
                </h6>
            </div>
            <div class="card-body py-2">
                <form id="formProcessamento">
                    <div class="row">
                        <div class="col-md-3">
                            <label class="form-label" style="font-size: 0.8rem;">Empresa:</label>
                            <select class="form-control form-control-sm" name="id_empresa" id="id_empresa">
                                <option value="">Todas as empresas</option>
                                @if(isset($empresas))
                                    @foreach($empresas as $empresa)
                                        <option value="{{ $empresa->id }}">{{ $empresa->razao_social }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size: 0.8rem;">Operadora:</label>
                            <select class="form-control form-control-sm" name="id_operadora" id="id_operadora">
                                <option value="">Todas as operadoras</option>
                                @if(isset($operadoras))
                                    @foreach($operadoras as $operadora)
                                        <option value="{{ $operadora->id }}">{{ $operadora->nome_operadora }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size: 0.8rem;">Conta:</label>
                            <select class="form-control form-control-sm" name="id_conta" id="id_conta">
                                <option value="">Todas as contas</option>
                                @if(isset($contas))
                                    @foreach($contas as $conta)
                                        <option value="{{ $conta->id }}">{{ $conta->nome_conta }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" style="font-size: 0.8rem;">Telefone:</label>
                            <input type="text" class="form-control form-control-sm" name="telefone" id="telefone" placeholder="Digite o telefone">
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-12 d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-success btn-sm" id="btnProcessar" onclick="processarPlanosContratados('remover')">
                                <i class="fas fa-sync-alt mr-1"></i>Processar Planos Contratados
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" id="btnRemover" onclick="removerProcessamento()">
                                <i class="fas fa-trash mr-1"></i>Remover Processamento
                            </button>
                            <button type="button" class="btn btn-sm" id="btnRelatorioFechamento" onclick="gerarRelatorioFechamento()" 
                                    style="background-color: #1e4620; color: white; width: 38px; height: 38px; padding: 0; border-radius: 4px;" 
                                    title="Relatório de Fechamento (Excel)">
                                <i class="fas fa-file-excel" style="font-size: 1.2rem;"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Lista de Registros Processados -->
<div class="row mb-3">
    <div class="col-12">
        <div class="card">
            <div class="card-header py-2">
                <h6 class="card-title mb-0">
                    <i class="fas fa-list mr-1"></i>Registros Processados (Tipo Processamento = 1)
                    <span class="badge badge-info ml-2">{{ isset($registros) ? $registros->total() : 0 }} registros</span>
        </h6>
    </div>
    <div class="card-body p-2">
                @if(isset($registros) && $registros->count() > 0)
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-striped mb-0">
                <thead class="thead-light">
                    <tr>
                                        <th class="py-1 px-2" style="font-size: 0.8rem;">ID</th>
                        <th class="py-1 px-2" style="font-size: 0.8rem;">Telefone</th>
                                        <th class="py-1 px-2" style="font-size: 0.8rem;">Seção</th>
                                        <th class="py-1 px-2" style="font-size: 0.8rem;">Valor Empresa</th>
                                        <th class="py-1 px-2" style="font-size: 0.8rem;">Sub Seção</th>
                                        <th class="py-1 px-2" style="font-size: 0.8rem;">Tipo Processamento</th>
                                        <th class="py-1 px-2" style="font-size: 0.8rem;">Tipo Importação</th>
                                        <th class="py-1 px-2" style="font-size: 0.8rem;">Descrição</th>
                                        <th class="py-1 px-2" style="font-size: 0.8rem;">Data Criação</th>
                    </tr>
                </thead>
                <tbody>
                            @foreach($registros as $registro)
                    <tr>
                        <td class="py-1 px-2" style="font-size: 0.75rem;">
                                    <span class="badge badge-secondary badge-sm">{{ $registro->id }}</span>
                                </td>
                                <td class="py-1 px-2" style="font-size: 0.75rem;">
                                    <strong class="text-primary">{{ $registro->tel }}</strong>
                                </td>
                                <td class="py-1 px-2" style="font-size: 0.75rem;">
                                    <span class="badge badge-info badge-sm">{{ $registro->secao }}</span>
                                </td>
                                <td class="py-1 px-2" style="font-size: 0.75rem;">
                                    <strong class="text-success">R$ {{ number_format($registro->valor_empresa, 2, ',', '.') }}</strong>
                        </td>
                        <td class="py-1 px-2" style="font-size: 0.75rem;">
                                    <span class="badge badge-primary badge-sm">{{ $registro->sub_secao ?? 'N/A' }}</span>
                        </td>
                        <td class="py-1 px-2" style="font-size: 0.75rem;">
                                    <span class="badge badge-dark badge-sm">{{ $registro->tipo_processamento ?? 'N/A' }}</span>
                        </td>
                        <td class="py-1 px-2" style="font-size: 0.75rem;">
                                    <span class="badge badge-warning badge-sm">{{ $registro->tipo_importacao }}</span>
                        </td>
                                <td class="py-1 px-2" style="font-size: 0.75rem;">
                                    <small class="text-muted">{{ $registro->descricao }}</small>
                        </td>
                                <td class="py-1 px-2" style="font-size: 0.75rem;">
                                    {{ \Carbon\Carbon::parse($registro->created_at)->format('d/m/Y H:i') }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
</div>

                <!-- Paginação -->
<div class="row mt-3">
                    <div class="col-md-6">
                        <div class="dataTables_info">
                            Mostrando {{ $registros->firstItem() }} a {{ $registros->lastItem() }} 
                            de {{ $registros->total() }} registros
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="dataTables_paginate paging_simple_numbers">
                            {{ $registros->links() }}
    </div>
                    </div>
                </div>
                @else
                <div class="text-center py-4">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Nenhum registro encontrado</h5>
                    <p class="text-muted">Clique no botão "Planos Contratados em Reais" para processar os planos.</p>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>

function processarPlanosContratados(etapa) {
    // Confirmação única
    if (!confirm('Tem certeza que deseja processar os planos contratados? Isso irá remover registros existentes e inserir novos registros automaticamente.')) {
        return;
    }
    
    // Coletar dados dos filtros
    var formData = {
        etapa: etapa,
        id_empresa: $('#id_empresa').val(),
        id_operadora: $('#id_operadora').val(),
        id_conta: $('#id_conta').val(),
        telefone: $('#telefone').val()
    };
    
    var $btn = $('#btnProcessar');
    var originalText = $btn.html();
    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Processando...');
    
    // Fazer requisição para processar registros
    $.ajax({
        url: '{{ route("telecom-importacao.processar-planos") }}',
        type: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        data: formData,
        timeout: 30000,
        success: function(response) {
            console.log('Resposta recebida:', response);
            
            // Sempre restaurar botão primeiro
            $btn.prop('disabled', false).html(originalText);
            
            if (response.success) {
                if (response.etapa === 'completa') {
                    alert('Processamento concluído!\n' + 
                          'Registros removidos: ' + response.quantidade_removida + '\n' + 
                          'Registros inseridos: ' + response.quantidade_inserida + '\n' + 
                          'Registros com VE atualizado: ' + (response.quantidade_ve_atualizada || 0));
                    // Recarregar apenas o conteúdo da aba Processar
                    recarregarAbaProcessar();
                }
            } else {
                alert('Erro: ' + response.message);
            }
        },
        error: function(xhr, status, error) {
            console.error('Erro na requisição:', xhr.responseText);
            alert('Erro ao processar: ' + error);
            // Restaurar botão em caso de erro
            $btn.prop('disabled', false).html(originalText);
        }
    });
}

function removerProcessamento() {
    // Confirmação
    if (!confirm('Tem certeza que deseja remover os registros processados (tipo_processamento = 1 ou 2) conforme os filtros selecionados?')) {
        return;
    }
    
    // Coletar dados dos filtros
    var formData = {
        id_empresa: $('#id_empresa').val(),
        id_operadora: $('#id_operadora').val(),
        id_conta: $('#id_conta').val(),
        telefone: $('#telefone').val()
    };
    
    var $btn = $('#btnRemover');
    var originalText = $btn.html();
    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Removendo...');
    
    // Fazer requisição para remover processamento
    $.ajax({
        url: '{{ route("telecom-importacao.remover-processamento") }}',
        type: 'POST',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        data: formData,
        timeout: 30000,
        success: function(response) {
            console.log('Resposta recebida:', response);
            
            // Sempre restaurar botão primeiro
            $btn.prop('disabled', false).html(originalText);
            
            if (response.success) {
                alert('Sucesso: ' + response.message + ' ' + response.quantidade + ' registros removidos.');
                // Recarregar apenas o conteúdo da aba Processar
                recarregarAbaProcessar();
            } else {
                alert('Erro: ' + response.message);
            }
        },
        error: function(xhr, status, error) {
            console.error('Erro na requisição:', xhr.responseText);
            alert('Erro ao remover processamento: ' + error);
            // Restaurar botão em caso de erro
            $btn.prop('disabled', false).html(originalText);
        }
    });
}



function recarregarAbaProcessar() {
    // Recarregar apenas o conteúdo da aba Processar via AJAX
    $.ajax({
        url: '{{ route("telecom-importacao.tratar") }}',
        type: 'GET',
        success: function(data) {
            // Substituir o conteúdo da aba Processar
            $('#tratar-content').html(data);
        },
        error: function(xhr, status, error) {
            console.error('Erro ao recarregar aba Processar:', error);
            // Em caso de erro, recarregar a página inteira como fallback
            location.reload();
        }
    });
}

function gerarRelatorioFechamento() {
    if (!window.ProgressoExportacao) {
        alert('Componente de exportação não disponível.');
        return;
    }
    ProgressoExportacao.executar({
        titulo: 'Relatório de Fechamento',
        arquivo: 'relatorio_fechamento.xlsx',
        tipo: 'excel',
        method: 'POST',
        estimado: 15,
        url: '{{ route("telecom-importacao.relatorio-fechamento") }}',
        dados: {
            id_empresa: $('#id_empresa').val() || '',
            id_operadora: $('#id_operadora').val() || '',
            id_conta: $('#id_conta').val() || '',
            telefone: $('#telefone').val() || ''
        }
    });
}
</script>
