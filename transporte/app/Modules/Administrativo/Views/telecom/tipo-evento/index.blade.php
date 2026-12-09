@extends('layouts.app')

@section('title', 'Tipos de Evento Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-calendar-alt me-2"></i>Tipos de Evento Telecom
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
                            <li class="breadcrumb-item active">Tipos de Evento</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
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
                                            <span style="font-size: 12px; color: #000000;">{{ $totalTipoEventos }}</span>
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
                                                <!-- Botão atualizar removido conforme solicitado -->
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
                                @if($tipoEventos->count() > 0)
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Descrição</th>
                                            <th>Agrupar</th>
                                            <th>Empresa</th>
                                            <th>Operadora</th>
                                            <th>VE</th>
                                            <th>PF</th>
                                            <th>Status</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($tipoEventos as $tipoEvento)
                                        <tr>
                                            <td>{{ $tipoEvento->id }}</td>
                                            <td>{{ $tipoEvento->descricao_evento ?: '-' }}</td>
                                            <td style="max-width: 250px; white-space: normal; font-size: 11px;">
                                                {{ isset($descricoesAgrupadas[$tipoEvento->nome_evento]) ? $descricoesAgrupadas[$tipoEvento->nome_evento] : '-' }}
                                            </td>
                                            <td>{{ $tipoEvento->empresa ? $tipoEvento->empresa->nome_fantasia : '-' }}</td>
                                            <td>{{ $tipoEvento->operadora ? $tipoEvento->operadora->nome_operadora : '-' }}</td>
                                            <td>
                                                <span class="badge badge-{{ $tipoEvento->ve == 1 ? 'success' : 'secondary' }} ve-badge" 
                                                      data-id="{{ $tipoEvento->id }}" 
                                                      data-field="ve" 
                                                      data-value="{{ $tipoEvento->ve }}"
                                                      style="cursor: pointer; font-size: 12px; padding: 4px 8px;">
                                                    {{ $tipoEvento->ve == 1 ? 'Sim' : 'Não' }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($tipoEvento->posicaoFatura)
                                                    <span class="badge badge-info pf-badge" 
                                                          data-id="{{ $tipoEvento->id }}" 
                                                          data-field="pf" 
                                                          data-value="{{ $tipoEvento->pf }}"
                                                          style="cursor: pointer; font-size: 12px; padding: 4px 8px;">
                                                        {{ $tipoEvento->posicaoFatura->nome_agrupador }}
                                                    </span>
                                                @else
                                                    <span class="text-muted pf-badge" 
                                                          data-id="{{ $tipoEvento->id }}" 
                                                          data-field="pf" 
                                                          data-value=""
                                                          style="cursor: pointer; font-size: 12px; padding: 4px 8px;">
                                                        -
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-{{ $tipoEvento->status ? 'success' : 'danger' }}">
                                                    {{ $tipoEvento->status ? 'Ativo' : 'Inativo' }}
                                                </span>
                                            </td>
                                            <td>
                                                @if(hasPermission('view_telecom_tipo_evento'))
                                                <a href="{{ route('telecom-tipo-evento.show', $tipoEvento) }}" class="btn btn-sm btn-outline-info" title="Visualizar">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('edit_telecom_tipo_evento'))
                                                <a href="{{ route('telecom-tipo-evento.edit', $tipoEvento) }}" class="btn btn-sm btn-outline-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('delete_telecom_tipo_evento'))
                                                <form action="{{ route('telecom-tipo-evento.destroy', $tipoEvento) }}" method="POST" class="d-inline" 
                                                      onsubmit="return confirm('Tem certeza que deseja excluir este tipo de evento?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Excluir">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Paginação -->
                            <div class="d-flex justify-content-center">
                                {{ $tipoEventos->appends(request()->query())->links() }}
                            </div>
                            @else
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Nenhum tipo de evento encontrado</h5>
                                <p class="text-muted">Comece adicionando um novo tipo de evento.</p>
                                @if(hasPermission('create_telecom_tipo_evento'))
                                <a href="{{ route('telecom-tipo-evento.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Adicionar Tipo de Evento
                                </a>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<!-- Modal de Edição Inline -->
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

<script>
    $(document).ready(function() {
        // Edição inline dos campos VE e PF
        $('.ve-badge, .pf-badge').on('click', function() {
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
    });
    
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
</script>

@endsection
