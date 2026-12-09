@extends('layouts.app')

@section('title', 'Contas Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-credit-card me-2"></i>Contas Telecom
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
                            <li class="breadcrumb-item active">Contas</li>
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
                                        @if(hasPermission('create_telecom_contas'))
                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <a href="{{ route('telecom-contas.create') }}" class="btn btn-primary btn-sm" title="Adicionar Conta">
                                                <i class="bi bi-plus-circle"></i>
                                            </a>
                                        </td>
                                        @endif
                                        <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <button class="btn btn-success btn-sm" title="Upload de Contas">
                                                <i class="bi bi-upload"></i>
                                            </button>
                                        </td>
                                        @if(hasPermission('export_telecom_contas'))
                                        <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                            <button type="button" class="btn btn-info btn-sm js-exportar-arquivo" title="Download de Contas" data-url="{{ route('telecom-contas.export') }}" data-titulo="Exportar contas" data-arquivo="contas_telecom.csv" data-tipo="csv" data-method="GET" data-estimado="6">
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
                                            <strong style="font-size: 12px; color: #000000;">Total de Contas</strong><br>
                                            <span style="font-size: 12px; color: #000000;">{{ $totalContas }}</span>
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
                            <form method="GET" action="{{ route('telecom-contas.index') }}">
                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label for="search">Buscar</label>
                                            <input type="text" class="form-control" id="search" name="search" 
                                                   value="{{ request('search') }}" placeholder="Nome da conta, empresa ou operadora">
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
                                            <label for="operadora">Operadora</label>
                                            <select class="form-control" id="operadora" name="operadora">
                                                <option value="">Todas</option>
                                                @foreach($operadoras as $operadora)
                                                <option value="{{ $operadora->id }}" {{ request('operadora') == $operadora->id ? 'selected' : '' }}>
                                                    {{ $operadora->nome_operadora }}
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
                                                <a href="{{ route('telecom-contas.index') }}" class="btn btn-secondary btn-sm">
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

            <!-- Tabela de Contas -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Lista de Contas</h3>
                        </div>
                        <div class="card-body">
                            @if($contas->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Empresa</th>
                                            <th>Operadora</th>
                                            <th>Nome da Conta</th>
                                            <th>Agrupador de Conta</th>
                                            <th>Status</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($contas as $conta)
                                        <tr>
                                            <td>{{ $conta->id }}</td>
                                            <td>{{ $conta->empresa->nome_fantasia }}</td>
                                            <td>{{ $conta->operadora->nome_operadora }}</td>
                                            <td>{{ $conta->nome_conta }}</td>
                                            <td>{{ $conta->agrupador_conta ?? '-' }}</td>
                                            <td>
                                                <span class="badge badge-{{ $conta->status ? 'success' : 'danger' }}">
                                                    {{ $conta->status ? 'Ativo' : 'Inativo' }}
                                                </span>
                                            </td>
                                            <td>
                                                @if(hasPermission('view_telecom_contas'))
                                                <a href="{{ route('telecom-contas.show', $conta) }}" class="btn btn-sm btn-outline-info" title="Visualizar">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('edit_telecom_contas'))
                                                <a href="{{ route('telecom-contas.edit', $conta) }}" class="btn btn-sm btn-outline-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('delete_telecom_contas'))
                                                <form action="{{ route('telecom-contas.destroy', $conta) }}" method="POST" class="d-inline" 
                                                      onsubmit="return confirm('Tem certeza que deseja excluir esta conta?')">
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
                                {{ $contas->appends(request()->query())->links() }}
                            </div>
                            @else
                            <div class="text-center py-4">
                                <i class="fas fa-credit-card fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Nenhuma conta encontrada</h5>
                                <p class="text-muted">Comece adicionando uma nova conta.</p>
                                @if(hasPermission('create_telecom_contas'))
                                <a href="{{ route('telecom-contas.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Adicionar Conta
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
