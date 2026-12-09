@extends('layouts.app')

@section('title', 'Centros de Custo Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-calculator me-2"></i>Centros de Custo Telecom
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
                            <li class="breadcrumb-item active">Centros de Custo</li>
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
                                        @if(hasPermission('create_telecom_centro_custo'))
                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <a href="{{ route('telecom-centro-custo.create') }}" class="btn btn-primary btn-sm" title="Adicionar Centro de Custo">
                                                <i class="bi bi-plus-circle"></i>
                                            </a>
                                        </td>
                                        @endif
                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <button class="btn btn-success btn-sm" title="Upload de Centros de Custo">
                                                <i class="bi bi-upload"></i>
                                            </button>
                                        </td>
                                        @if(hasPermission('export_telecom_centro_custo'))
                                        <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <button type="button" class="btn btn-info btn-sm js-exportar-arquivo" title="Download de Centros de Custo" data-url="{{ route('telecom-centro-custo.export') }}" data-titulo="Exportar centros de custo" data-arquivo="centros_custo_telecom.csv" data-tipo="csv" data-method="GET" data-estimado="6">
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
                                            <strong style="font-size: 12px; color: #000000;">Total de Centros</strong><br>
                                            <span style="font-size: 12px; color: #000000;">{{ $totalCentrosCusto }}</span>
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
                            <form method="GET" action="{{ route('telecom-centro-custo.index') }}">
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label for="search">Buscar</label>
                                            <input type="text" class="form-control" id="search" name="search" 
                                                   value="{{ request('search') }}" placeholder="Nome, empresa ou categoria">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label for="empresa">Empresa</label>
                                            <select class="form-control" id="empresa" name="empresa">
                                                <option value="">Todas</option>
                                                @foreach($empresas as $empresa)
                                                <option value="{{ $empresa->id }}" {{ request('empresa') == $empresa->id ? 'selected' : '' }}>
                                                    {{ $empresa->nome_fantasia }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label for="categoria">Categoria</label>
                                            <select class="form-control" id="categoria" name="categoria">
                                                <option value="">Todas</option>
                                                @foreach($categorias as $categoria)
                                                <option value="{{ $categoria->id }}" {{ request('categoria') == $categoria->id ? 'selected' : '' }}>
                                                    {{ $categoria->nome_categoria }}
                                                </option>
                                                @endforeach
                                            </select>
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
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <div class="d-flex gap-2">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-search"></i> Filtrar
                                                </button>
                                                <a href="{{ route('telecom-centro-custo.index') }}" class="btn btn-secondary btn-sm">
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

            <!-- Tabela de Centros de Custo -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Lista de Centros de Custo</h3>
                        </div>
                        <div class="card-body">
                            @if($centrosCusto->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Empresa</th>
                                            <th>Categoria</th>
                                            <th>Nome CC</th>
                                            <th class="text-center">Telefones</th>
                                            <th>Status</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($centrosCusto as $cc)
                                        <tr>
                                            <td>{{ $cc->id }}</td>
                                            <td>{{ $cc->empresa->nome_fantasia }}</td>
                                            <td>{{ $cc->categoria->nome_categoria }}</td>
                                            <td>{{ $cc->nome_cc }}</td>
                                            @php
                                                $qtdTelefonesCc = (int) (($cc->telefones_cc1_count ?? 0) + ($cc->telefones_cc2_count ?? 0) + ($cc->telefones_cc3_count ?? 0));
                                            @endphp
                                            <td class="text-center">
                                                @if($qtdTelefonesCc > 0)
                                                    <span class="badge badge-info" title="{{ $qtdTelefonesCc }} telefone(s) vinculado(s) — centro de custo em uso">{{ $qtdTelefonesCc }}</span>
                                                @else
                                                    <span class="badge badge-secondary" title="Nenhum telefone vinculado — centro de custo não usado">0</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-{{ $cc->status ? 'success' : 'danger' }}">
                                                    {{ $cc->status ? 'Ativo' : 'Inativo' }}
                                                </span>
                                            </td>
                                            <td>
                                                @if(hasPermission('view_telecom_centro_custo'))
                                                <a href="{{ route('telecom-centro-custo.show', $cc) }}" class="btn btn-sm btn-outline-info" title="Visualizar">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('edit_telecom_centro_custo'))
                                                <a href="{{ route('telecom-centro-custo.edit', $cc) }}" class="btn btn-sm btn-outline-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('delete_telecom_centro_custo'))
                                                <form action="{{ route('telecom-centro-custo.destroy', $cc) }}" method="POST" class="d-inline" 
                                                      onsubmit="return confirm('Tem certeza que deseja excluir este centro de custo?')">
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
                                {{ $centrosCusto->appends(request()->query())->links() }}
                            </div>
                            @else
                            <div class="text-center py-4">
                                <i class="fas fa-calculator fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Nenhum centro de custo encontrado</h5>
                                <p class="text-muted">Comece adicionando um novo centro de custo.</p>
                                @if(hasPermission('create_telecom_centro_custo'))
                                <a href="{{ route('telecom-centro-custo.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Adicionar Centro de Custo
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
