@extends('layouts.app')

@section('title', 'Visualizar Importações')

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-eye mr-2"></i>Visualizar Importações</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('telecom-importacao.index') }}">Importações</a></li>
                        <li class="breadcrumb-item active">Visualizar</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Filtros -->
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0"><i class="fas fa-filter mr-1"></i>Filtros</h6>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('telecom-importacao.visualizar') }}">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="id_empresa">Empresa:</label>
                                    <select name="id_empresa" id="id_empresa" class="form-control form-control-sm">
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
                                    <label for="id_operadora">Operadora:</label>
                                    <select name="id_operadora" id="id_operadora" class="form-control form-control-sm">
                                        <option value="">Todas</option>
                                        @foreach($operadoras as $operadora)
                                            <option value="{{ $operadora->id }}" {{ request('id_operadora') == $operadora->id ? 'selected' : '' }}>
                                                {{ $operadora->nome_operadora }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="id_conta">Conta:</label>
                                    <select name="id_conta" id="id_conta" class="form-control form-control-sm">
                                        <option value="">Todas</option>
                                        @foreach($contas as $conta)
                                            <option value="{{ $conta->id }}" {{ request('id_conta') == $conta->id ? 'selected' : '' }}>
                                                {{ $conta->nome_conta }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="tel">Telefone:</label>
                                    <input type="text" name="tel" id="tel" class="form-control form-control-sm" value="{{ request('tel') }}" placeholder="Buscar telefone">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="data_inicio">Data Início:</label>
                                    <input type="date" name="data_inicio" id="data_inicio" class="form-control form-control-sm" value="{{ request('data_inicio') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="data_fim">Data Fim:</label>
                                    <input type="date" name="data_fim" id="data_fim" class="form-control form-control-sm" value="{{ request('data_fim') }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <div>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="fas fa-search mr-1"></i>Filtrar
                                        </button>
                                        <a href="{{ route('telecom-importacao.visualizar') }}" class="btn btn-secondary btn-sm">
                                            <i class="fas fa-times mr-1"></i>Limpar
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabela de Dados -->
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-table mr-1"></i>Registros Importados
                        <span class="badge badge-info ml-2">{{ $registros->total() }} registros</span>
                    </h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-striped mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">ID</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Telefone</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Seção</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Período</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Data</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Hora</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Número</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Valor</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Valor Empresa</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Nome</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">CC</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">CC 2</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">CC 3</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Empresa</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Operadora</th>
                                    <th class="py-1 px-2" style="font-size: 0.8rem;">Conta</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($registros as $registro)
                                <tr>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">{{ $registro->id }}</td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                        <strong class="text-primary">{{ $registro->tel }}</strong>
                                    </td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">{{ $registro->secao }}</td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">{{ $registro->periodo }}</td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">{{ $registro->data }}</td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">{{ $registro->hora }}</td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">{{ $registro->numero }}</td>
                                    <td class="py-1 px-2 text-right" style="font-size: 0.75rem;">
                                        <strong class="text-success">R$ {{ number_format((float)$registro->valor, 2, ',', '.') }}</strong>
                                    </td>
                                    <td class="py-1 px-2 text-right" style="font-size: 0.75rem;">
                                        <strong class="text-info">R$ {{ number_format((float)$registro->valor_empresa, 2, ',', '.') }}</strong>
                                    </td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">{{ $registro->nome }}</td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                        <span class="badge badge-primary badge-sm">{{ $registro->cc }}</span>
                                    </td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                        <span class="badge badge-info badge-sm">{{ $registro->centro_custo2 }}</span>
                                    </td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                        <span class="badge badge-warning badge-sm">{{ $registro->centro_custo3 }}</span>
                                    </td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                        <span class="badge badge-secondary badge-sm">{{ $registro->empresa ? $registro->empresa->nome_fantasia : 'N/A' }}</span>
                                    </td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                        <span class="badge badge-dark badge-sm">{{ $registro->operadora ? $registro->operadora->nome_operadora : 'N/A' }}</span>
                                    </td>
                                    <td class="py-1 px-2" style="font-size: 0.75rem;">
                                        <span class="badge badge-success badge-sm">{{ $registro->conta ? $registro->conta->nome_conta : 'N/A' }}</span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="16" class="text-center py-3">
                                        <i class="fas fa-inbox fa-2x mb-2 text-muted"></i>
                                        <p class="mb-0 text-muted">Nenhum registro encontrado</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer">
                    {{ $registros->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
