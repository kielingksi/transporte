@extends('layouts.app')

@section('title', 'Operadoras Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-satellite-dish me-2"></i>Operadoras Telecom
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
                            <li class="breadcrumb-item active">Operadoras</li>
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
                                        @if(hasPermission('create_telecom_operadoras'))
                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <a href="{{ route('telecom-operadoras.create') }}" class="btn btn-primary btn-sm" title="Adicionar Operadora">
                                                <i class="bi bi-plus-circle"></i>
                                            </a>
                                        </td>
                                        @endif
                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <button class="btn btn-success btn-sm" title="Upload de Operadoras">
                                                <i class="bi bi-upload"></i>
                                            </button>
                                        </td>
                                        @if(hasPermission('export_telecom_operadoras'))
                                        <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <button type="button" class="btn btn-info btn-sm js-exportar-arquivo" title="Download de Operadoras" data-url="{{ route('telecom-operadoras.export') }}" data-titulo="Exportar operadoras" data-arquivo="operadoras_telecom.csv" data-tipo="csv" data-method="GET" data-estimado="6">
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
                                            <strong style="font-size: 12px; color: #000000;">Total de Operadoras</strong><br>
                                            <span style="font-size: 12px; color: #000000;">{{ $totalOperadoras }}</span>
                                        </td>
                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <strong style="font-size: 12px; color: #000000;">Ativas</strong><br>
                                            <span style="font-size: 12px; color: #000000;">{{ $ativasCount }}</span>
                                        </td>
                                        <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <strong style="font-size: 12px; color: #000000;">Inativas</strong><br>
                                            <span style="font-size: 12px; color: #000000;">{{ $inativasCount }}</span>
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
                            <form method="GET" action="{{ route('telecom-operadoras.index') }}">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="search">Buscar</label>
                                            <input type="text" class="form-control" id="search" name="search" 
                                                   value="{{ request('search') }}" placeholder="Nome da operadora">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label for="status">Status</label>
                                            <select class="form-control" id="status" name="status">
                                                <option value="">Todos</option>
                                                <option value="ativo" {{ request('status') === 'ativo' ? 'selected' : '' }}>Ativo</option>
                                                <option value="inativo" {{ request('status') === 'inativo' ? 'selected' : '' }}>Inativo</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <div class="d-flex gap-2">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-search"></i> Filtrar
                                                </button>
                                                <a href="{{ route('telecom-operadoras.index') }}" class="btn btn-secondary btn-sm">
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

            <!-- Tabela de Operadoras -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Lista de Operadoras</h3>
                        </div>
                        <div class="card-body">
                            @if($operadoras->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nome da Operadora</th>
                                            <th>Status</th>
                                            <th>Login Usuário</th>
                                            <th>Data Criação</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($operadoras as $operadora)
                                        <tr>
                                            <td>{{ $operadora->id }}</td>
                                            <td>{{ $operadora->nome_operadora }}</td>
                                            <td>
                                                <span class="badge badge-{{ $operadora->status ? 'success' : 'danger' }}">
                                                    {{ $operadora->status ? 'Ativo' : 'Inativo' }}
                                                </span>
                                            </td>
                                            <td>{{ $operadora->login_usuario }}</td>
                                            <td>{{ $operadora->created_at->format('d/m/Y H:i') }}</td>
                                            <td>
                                                @if(hasPermission('view_telecom_operadoras'))
                                                <a href="{{ route('telecom-operadoras.show', $operadora) }}" class="btn btn-sm btn-outline-info" title="Visualizar">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('edit_telecom_operadoras'))
                                                <a href="{{ route('telecom-operadoras.edit', $operadora) }}" class="btn btn-sm btn-outline-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('delete_telecom_operadoras'))
                                                <form action="{{ route('telecom-operadoras.destroy', $operadora) }}" method="POST" class="d-inline" 
                                                      onsubmit="return confirm('Tem certeza que deseja excluir esta operadora?')">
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
                                {{ $operadoras->appends(request()->query())->links() }}
                            </div>
                            @else
                            <div class="text-center py-4">
                                <i class="fas fa-satellite-dish fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Nenhuma operadora encontrada</h5>
                                <p class="text-muted">Comece adicionando uma nova operadora.</p>
                                @if(hasPermission('create_telecom_operadoras'))
                                <a href="{{ route('telecom-operadoras.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Adicionar Operadora
                                </a>
                                @endif
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
