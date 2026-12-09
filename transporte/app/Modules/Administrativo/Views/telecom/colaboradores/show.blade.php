@extends('layouts.app')

@section('title', 'Visualizar Colaborador')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-user me-2"></i>Visualizar Colaborador
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <a href="{{ route('telecom-colaboradores.index') }}" class="btn btn-secondary btn-sm mb-2">
                            <i class="fas fa-arrow-left me-1"></i>Voltar à Lista
                        </a>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('telecom.cadastro') }}">Telecom</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('telecom-colaboradores.index') }}">Colaboradores</a></li>
                            <li class="breadcrumb-item active">Visualizar</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-user me-2"></i>Dados do Colaborador
                            </h3>
                            <div class="card-tools">
                                @if(hasPermission('edit_telecom_colaboradores'))
                                <a href="{{ route('telecom-colaboradores.edit', $colaborador) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit me-1"></i>Editar
                                </a>
                                @endif
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <th width="40%">ID:</th>
                                            <td>{{ $colaborador->id }}</td>
                                        </tr>
                                        <tr>
                                            <th>Nome:</th>
                                            <td>{{ $colaborador->nome_colaborador }}</td>
                                        </tr>
                                        <tr>
                                            <th>CPF:</th>
                                            <td>{{ $colaborador->cpf }}</td>
                                        </tr>
                                        <tr>
                                            <th>Status:</th>
                                            <td>
                                                @if($colaborador->status)
                                                    <span class="badge badge-success">Ativo</span>
                                                @else
                                                    <span class="badge badge-secondary">Inativo</span>
                                                @endif
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <th width="40%">Empresa:</th>
                                            <td>
                                                @if($colaborador->empresa)
                                                    <span class="badge badge-primary">{{ $colaborador->empresa->nome_fantasia }}</span>
                                                @else
                                                    <span class="text-muted">Não informado</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Centro de Custo:</th>
                                            <td>
                                                @if($colaborador->centroCusto)
                                                    <span class="badge badge-info">{{ $colaborador->centroCusto->nome_cc }}</span>
                                                @else
                                                    <span class="text-muted">Não informado</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Login Usuário:</th>
                                            <td>{{ $colaborador->login_usuario ?: 'Não informado' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Data Criação:</th>
                                            <td>{{ $colaborador->created_at->format('d/m/Y H:i:s') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Última Atualização:</th>
                                            <td>{{ $colaborador->updated_at->format('d/m/Y H:i:s') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="row">
                                <div class="col-md-6">
                                    @if(hasPermission('edit_telecom_colaboradores'))
                                    <a href="{{ route('telecom-colaboradores.edit', $colaborador) }}" class="btn btn-primary">
                                        <i class="fas fa-edit me-1"></i>Editar Colaborador
                                    </a>
                                    @endif
                                    <a href="{{ route('telecom-colaboradores.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-list me-1"></i>Voltar à Lista
                                    </a>
                                </div>
                                <div class="col-md-6 text-right">
                                    @if(hasPermission('delete_telecom_colaboradores'))
                                    <form action="{{ route('telecom-colaboradores.destroy', $colaborador) }}" method="POST" class="d-inline" 
                                          onsubmit="return confirm('Tem certeza que deseja excluir este colaborador? Esta ação não pode ser desfeita.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger">
                                            <i class="fas fa-trash me-1"></i>Excluir Colaborador
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-chart-pie me-2"></i>Estatísticas
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-6">
                                    <div class="border-right">
                                        <div class="description-block">
                                            <h5 class="description-header">{{ $colaborador->created_at->format('d/m/Y') }}</h5>
                                            <span class="description-text">Data de Criação</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="description-block">
                                        <h5 class="description-header">{{ $colaborador->updated_at->diffForHumans() }}</h5>
                                        <span class="description-text">Última Atualização</span>
                                    </div>
                                </div>
                            </div>
                            <hr>
                            <div class="text-center">
                                <h6>Informações Adicionais</h6>
                                <p class="text-muted">
                                    @if($colaborador->empresa && $colaborador->centroCusto)
                                        Colaborador vinculado à empresa <strong>{{ $colaborador->empresa->nome_fantasia }}</strong> 
                                        no centro de custo <strong>{{ $colaborador->centroCusto->nome_cc }}</strong>.
                                    @elseif($colaborador->empresa)
                                        Colaborador vinculado à empresa <strong>{{ $colaborador->empresa->nome_fantasia }}</strong>.
                                    @else
                                        Colaborador sem vínculos específicos configurados.
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-history me-2"></i>Histórico
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="timeline">
                                <div class="time-label">
                                    <span class="bg-blue">{{ $colaborador->created_at->format('d M. Y') }}</span>
                                </div>
                                <div>
                                    <i class="fas fa-user-plus bg-blue"></i>
                                    <div class="timeline-item">
                                        <span class="time"><i class="fas fa-clock"></i> {{ $colaborador->created_at->format('H:i') }}</span>
                                        <h3 class="timeline-header">Colaborador criado</h3>
                                        <div class="timeline-body">
                                            Colaborador <strong>{{ $colaborador->nome_colaborador }}</strong> foi criado no sistema.
                                        </div>
                                    </div>
                                </div>
                                @if($colaborador->updated_at->gt($colaborador->created_at))
                                <div>
                                    <i class="fas fa-edit bg-orange"></i>
                                    <div class="timeline-item">
                                        <span class="time"><i class="fas fa-clock"></i> {{ $colaborador->updated_at->format('H:i') }}</span>
                                        <h3 class="timeline-header">Última atualização</h3>
                                        <div class="timeline-body">
                                            Dados do colaborador foram atualizados.
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
