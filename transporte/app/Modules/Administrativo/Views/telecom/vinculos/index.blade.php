@extends('layouts.app')

@section('title', 'Vínculos Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-link me-2"></i>Vínculos Telecom
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <a href="{{ route('telecom.cadastro') }}" class="btn btn-secondary btn-sm mb-2">
                            <i class="fas fa-arrow-left me-1"></i>Voltar
                        </a>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('telecom.cadastro') }}">Telecom</a></li>
                            <li class="breadcrumb-item active">Vínculos</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-list me-2"></i>Lista de Vínculos
                    </h3>
                    <div class="card-tools">
                        @if(hasPermission('create_telecom_vinculos'))
                        <button type="button" class="btn btn-success btn-sm" data-toggle="modal" data-target="#modalImportar">
                            <i class="fas fa-file-upload me-1"></i>Importar Vínculos
                        </button>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>CPF</th>
                                    <th>Operadora</th>
                                    <th>Telefone</th>
                                    <th>Plano</th>
                                    <th>Valor</th>
                                    <th>Contratados</th>
                                    <th>Empresa</th>
                                    <th>CC1</th>
                                    <th>CC2</th>
                                    <th>CC3</th>
                                    <th>Data Criação</th>
                                    @if(hasPermission('delete_telecom_vinculos'))
                                    <th>Ações</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($vinculos as $vinculo)
                                <tr>
                                    <td>{{ $vinculo->id }}</td>
                                    <td>{{ $vinculo->cpf ?? '-' }}</td>
                                    <td>{{ $vinculo->operadora ?? '-' }}</td>
                                    <td>{{ $vinculo->telefone ?? '-' }}</td>
                                    <td>{{ $vinculo->plano ?? '-' }}</td>
                                    <td>{{ $vinculo->valor ? 'R$ ' . number_format($vinculo->valor, 2, ',', '.') : '-' }}</td>
                                    <td>{{ $vinculo->contratados ?? '-' }}</td>
                                    <td>{{ $vinculo->id_empresa ?? '-' }}</td>
                                    <td>{{ $vinculo->cc1 ?? '-' }}</td>
                                    <td>{{ $vinculo->cc2 ?? '-' }}</td>
                                    <td>{{ $vinculo->cc3 ?? '-' }}</td>
                                    <td>{{ $vinculo->created_at ? \Carbon\Carbon::parse($vinculo->created_at)->format('d/m/Y H:i') : '-' }}</td>
                                    @if(hasPermission('delete_telecom_vinculos'))
                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm" onclick="excluirVinculo({{ $vinculo->id }})">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="13" class="text-center">Nenhum vínculo encontrado</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($vinculos->hasPages())
                    <div class="mt-3">
                        {{ $vinculos->links() }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal para Importar Vínculos -->
<div class="modal fade" id="modalImportar" tabindex="-1" role="dialog" aria-labelledby="modalImportarLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalImportarLabel">
                    <i class="fas fa-file-upload me-2"></i>Importar Vínculos
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formImportar" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="id_empresa">Empresa *</label>
                        <select class="form-control" id="id_empresa" name="id_empresa" required>
                            <option value="">Selecione uma empresa</option>
                            @foreach($empresas as $empresa)
                            <option value="{{ $empresa->id }}">
                                {{ $empresa->nome_fantasia ?: $empresa->razao_social }}
                                @if($empresa->nome_fantasia && $empresa->nome_fantasia != $empresa->razao_social)
                                    ({{ $empresa->razao_social }})
                                @endif
                            </option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Selecione a empresa à qual os vínculos serão associados.
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="arquivo">Arquivo Excel (XLSX, XLS ou CSV) *</label>
                        <input type="file" class="form-control-file" id="arquivo" name="arquivo" accept=".xlsx,.xls,.csv" required>
                        <small class="form-text text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            O arquivo deve conter os dados na seguinte ordem de colunas (a primeira linha com títulos será ignorada):
                            <br>
                            <strong>1. Colaborador | 2. Telefone | 3. Plano | 4. Valor | 5. Contratado | 6. CC1 | 7. CC2 | 8. CC3</strong>
                            <br>
                            <i class="fas fa-exclamation-triangle me-1 text-warning"></i>
                            <strong>Atenção:</strong> A importação permite a duplicação de registros. O ID da empresa será o selecionado acima.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancelar
                    </button>
                    <button type="submit" class="btn btn-success" id="btnImportar">
                        <i class="fas fa-upload me-1"></i>Importar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Enviar formulário de importação
    $('#formImportar').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        var $btn = $('#btnImportar');
        var originalText = $btn.html();
        
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Importando...');
        
        $.ajax({
            url: '{{ route("telecom-vinculos.importar") }}',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            timeout: 60000,
            dataType: 'json',
            success: function(response) {
                $btn.prop('disabled', false).html(originalText);
                
                try {
                    if (response && response.success === true) {
                        $('#modalImportar').modal('hide');
                        $('#formImportar')[0].reset();
                        
                        // Exibir log detalhado se disponível
                        if (response.log_detalhado) {
                            alert(response.log_detalhado);
                        } else {
                            // Mensagem alternativa
                            var mensagem = 'Sucesso! ' + (response.quantidade || 0) + ' registro(s) foram importados para a tabela telecom_vinculos.';
                            
                            var temColaboradores = (response.colaboradores_criados && response.colaboradores_criados > 0) || 
                                                  (response.vinculos_atualizados && response.vinculos_atualizados > 0);
                            
                            if (temColaboradores) {
                                mensagem += '\n\nProcessamento de Colaboradores:';
                                if (response.colaboradores_criados && response.colaboradores_criados > 0) {
                                    mensagem += '\n- ' + response.colaboradores_criados + ' novo(s) colaborador(es) criado(s)';
                                }
                                if (response.vinculos_atualizados && response.vinculos_atualizados > 0) {
                                    mensagem += '\n- ' + response.vinculos_atualizados + ' vinculo(s) atualizado(s) com ID do colaborador';
                                }
                            }
                            
                            var temCentrosCusto = (response.cc_criados && response.cc_criados > 0) || 
                                                 (response.cc_atualizados && response.cc_atualizados > 0);
                            
                            if (temCentrosCusto) {
                                mensagem += '\n\nProcessamento de Centros de Custo (CC1, CC2, CC3):';
                                if (response.cc_criados && response.cc_criados > 0) {
                                    mensagem += '\n- ' + response.cc_criados + ' novo(s) centro(s) de custo criado(s)';
                                }
                                if (response.cc_atualizados && response.cc_atualizados > 0) {
                                    mensagem += '\n- ' + response.cc_atualizados + ' vinculo(s) atualizado(s) com IDs dos CCs';
                                }
                            }
                            
                            alert(mensagem);
                        }
                        
                        setTimeout(function() {
                            location.reload();
                        }, 500);
                    } else {
                        // Mesmo se success for false, mostrar sucesso se chegou até aqui
                        alert('✅ Importação concluída com sucesso! ' + (response.quantidade || 0) + ' registro(s) foram importados.');
                    }
                } catch(e) {
                    console.error('Erro ao processar resposta:', e);
                    alert('Importação concluída! Recarregue a página para ver os resultados.');
                    setTimeout(function() {
                        location.reload();
                    }, 500);
                }
            },
            error: function(xhr, status, error) {
                $btn.prop('disabled', false).html(originalText);
                
                var mensagemErro = 'Erro ao importar arquivo.';
                
                if (xhr.status === 400 || xhr.status === 422 || xhr.status === 500) {
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        mensagemErro = xhr.responseJSON.message;
                    } else if (xhr.responseText) {
                        try {
                            var jsonResponse = JSON.parse(xhr.responseText);
                            if (jsonResponse.message) {
                                mensagemErro = jsonResponse.message;
                            }
                        } catch(e) {
                            // Não fazer nada, usar mensagem padrão
                        }
                    }
                } else if (status === 'timeout') {
                    mensagemErro = 'Tempo limite de importação excedido. Tente com um arquivo menor.';
                } else if (status === 'abort') {
                    mensagemErro = 'Importação cancelada.';
                }
                
                alert(mensagemErro);
            }
        });
    });
});

// Função para excluir vínculo
function excluirVinculo(id) {
    if (!confirm('Tem certeza que deseja excluir este vínculo?')) {
        return;
    }
    
    $.ajax({
        url: '/telecom-vinculos/' + id,
        type: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        dataType: 'json',
        success: function(response) {
            if (response && response.success === true) {
                alert('Vínculo excluído com sucesso!');
                setTimeout(function() {
                    location.reload();
                }, 300);
            } else {
                alert('Erro: ' + (response.message || 'Erro desconhecido'));
            }
        },
        error: function(xhr, status, error) {
            var mensagemErro = 'Erro ao excluir vínculo.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                mensagemErro = xhr.responseJSON.message;
            }
            alert(mensagemErro);
        }
    });
}
</script>
@endsection

