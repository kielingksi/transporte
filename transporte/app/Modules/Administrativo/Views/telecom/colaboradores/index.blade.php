@extends('layouts.app')

@section('title', 'Colaboradores Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-users me-2"></i>Colaboradores Telecom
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
                            <li class="breadcrumb-item active">Colaboradores</li>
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
                                        @if(hasPermission('create_telecom_colaboradores'))
                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <a href="{{ route('telecom-colaboradores.create') }}" class="btn btn-primary btn-sm" title="Adicionar Colaborador">
                                                <i class="bi bi-plus-circle"></i>
                                            </a>
                                        </td>
                                        @endif
                                        @if(hasPermission('export_telecom_colaboradores'))
                                        <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <button type="button" class="btn btn-info btn-sm js-exportar-arquivo" title="Download de Colaboradores" data-url="{{ route('telecom-colaboradores.export') }}" data-titulo="Exportar colaboradores" data-arquivo="colaboradores_telecom.csv" data-tipo="csv" data-method="GET" data-estimado="6">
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
                                            <strong style="font-size: 12px; color: #000000;">Total de Colaboradores</strong><br>
                                            <span style="font-size: 12px; color: #000000;">{{ $totalColaboradores }}</span>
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
                            <form method="GET" action="{{ route('telecom-colaboradores.index') }}">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label for="search">Buscar</label>
                                            <input type="text" class="form-control" id="search" name="search" 
                                                   value="{{ request('search') }}" placeholder="Nome, CPF, Empresa ou Centro de Custo">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label for="id_empresa">Empresa</label>
                                            <select class="form-control" id="id_empresa" name="id_empresa">
                                                <option value="">Todas</option>
                                                @foreach($empresas as $empresa)
                                                <option value="{{ $empresa->id }}" {{ request('id_empresa') == $empresa->id ? 'selected' : '' }}>
                                                    {{ $empresa->nome_fantasia }}
                                                </option>
                                                @endforeach
                                            </select>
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
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <div class="d-flex gap-2">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-search"></i> Filtrar
                                                </button>
                                                <a href="{{ route('telecom-colaboradores.index') }}" class="btn btn-secondary btn-sm">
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

            <!-- Tabela de Colaboradores -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Lista de Colaboradores</h3>
                        </div>
                        <div class="card-body">
                            @if($colaboradores->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nome Colaborador</th>
                                            <th>CPF</th>
                                            <th>Empresa</th>
                                            <th>Centro de Custo</th>
                                            <th>Perfil</th>
                                            <th>Status</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($colaboradores as $colaborador)
                                        <tr>
                                            <td>{{ $colaborador->id }}</td>
                                            <td>{{ $colaborador->nome_colaborador }}</td>
                                            <td>{{ $colaborador->cpf }}</td>
                                            <td>{{ $colaborador->empresa ? $colaborador->empresa->nome_fantasia : '-' }}</td>
                                            <td>{{ $colaborador->centroCusto ? $colaborador->centroCusto->nome_cc : '-' }}</td>
                                            <td>
                                                @if($colaborador->perfil)
                                                    <span class="badge badge-info">{{ ucfirst($colaborador->perfil) }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-{{ $colaborador->status ? 'success' : 'danger' }}">
                                                    {{ $colaborador->status ? 'Ativo' : 'Inativo' }}
                                                </span>
                                            </td>
                                            <td>
                                                @if(hasPermission('view_telecom_colaboradores'))
                                                <a href="{{ route('telecom-colaboradores.show', $colaborador) }}" class="btn btn-sm btn-outline-info" title="Visualizar">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('edit_telecom_colaboradores'))
                                                <a href="{{ route('telecom-colaboradores.edit', $colaborador) }}" class="btn btn-sm btn-outline-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('delete_telecom_colaboradores'))
                                                <form action="{{ route('telecom-colaboradores.destroy', $colaborador) }}" method="POST" class="d-inline" 
                                                      onsubmit="return confirm('Tem certeza que deseja excluir este colaborador?')">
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
                                {{ $colaboradores->appends(request()->query())->links() }}
                            </div>
                            @else
                            <div class="text-center py-4">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Nenhum colaborador encontrado</h5>
                                <p class="text-muted">Comece adicionando um novo colaborador.</p>
                                @if(hasPermission('create_telecom_colaboradores'))
                                <a href="{{ route('telecom-colaboradores.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Adicionar Colaborador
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
