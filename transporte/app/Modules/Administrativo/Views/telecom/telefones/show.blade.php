@extends('layouts.app')

@section('title', 'Visualizar Telefone')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-phone me-2"></i>Telefone #{{ $telefone->id }}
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
                            <li class="breadcrumb-item"><a href="{{ route('telecom-telefones.index') }}">Telefones</a></li>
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
                <div class="col-md-8 mx-auto">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Detalhes do Telefone</h3>
                            <div class="card-tools">
                                @if(hasPermission('edit_telecom_telefones'))
                                <a href="{{ route('telecom-telefones.edit', $telefone) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Editar
                                </a>
                                @endif
                                @if(hasPermission('delete_telecom_telefones'))
                                <form action="{{ route('telecom-telefones.destroy', $telefone) }}" method="POST" class="d-inline" 
                                      onsubmit="return confirm('Tem certeza que deseja excluir este telefone?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Excluir
                                    </button>
                                </form>
                                @endif
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <th style="width: 40%;">ID:</th>
                                            <td><span class="badge badge-primary">{{ $telefone->id }}</span></td>
                                        </tr>
                                        <tr>
                                            <th>Número:</th>
                                            <td><strong>{{ $telefone->numero_telefone }}</strong></td>
                                        </tr>
                                        <tr>
                                            <th>Empresa:</th>
                                            <td>
                                                @if($telefone->empresa)
                                                    <span class="badge badge-primary">{{ $telefone->empresa->nome_fantasia }}</span>
                                                @else
                                                    <span class="text-muted">Não informado</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Operadora:</th>
                                            <td>
                                                @if($telefone->operadora)
                                                    <span class="badge badge-info">{{ $telefone->operadora->nome_operadora }}</span>
                                                @else
                                                    <span class="text-muted">Não informado</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Conta:</th>
                                            <td>
                                                @if($telefone->conta)
                                                    <span class="badge badge-success">{{ $telefone->conta->nome_conta }}</span>
                                                @else
                                                    <span class="text-muted">Não informado</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Chip:</th>
                                            <td>{{ $telefone->chip ?: 'Não informado' }}</td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <th style="width: 40%;">Status:</th>
                                            <td>
                                                <span class="badge badge-{{ $telefone->status ? 'success' : 'danger' }}">
                                                    {{ $telefone->status ? 'Ativo' : 'Inativo' }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Plano:</th>
                                            <td>
                                                @if($telefone->plano)
                                                    <span class="badge badge-warning">{{ $telefone->plano->nome_plano }}</span>
                                                @else
                                                    <span class="text-muted">Não informado</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Centro de Custo 1:</th>
                                            <td>
                                                @if($telefone->centroCusto1)
                                                    <span class="badge badge-secondary">{{ $telefone->centroCusto1->nome_cc }}</span>
                                                @else
                                                    <span class="text-muted">Não informado</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Centro de Custo 2:</th>
                                            <td>
                                                @if($telefone->centroCusto2)
                                                    <span class="badge badge-secondary">{{ $telefone->centroCusto2->nome_cc }}</span>
                                                @else
                                                    <span class="text-muted">Não informado</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Login de Criação:</th>
                                            <td>{{ $telefone->login_usuario ?: 'Não informado' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Data de Criação:</th>
                                            <td>{{ $telefone->created_at->format('d/m/Y H:i:s') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Última Alteração:</th>
                                            <td>{{ $telefone->updated_at->format('d/m/Y H:i:s') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="row mt-3">
                                <div class="col-12">
                                    <h5>Informações Adicionais</h5>
                                    <p class="text-muted">
                                        Telefone vinculado à empresa 
                                        <strong>{{ $telefone->empresa ? $telefone->empresa->nome_fantasia : 'Não informado' }}</strong> 
                                        através da operadora 
                                        <strong>{{ $telefone->operadora ? $telefone->operadora->nome_operadora : 'Não informado' }}</strong> 
                                        na conta 
                                        <strong>{{ $telefone->conta ? $telefone->conta->nome_conta : 'Não informado' }}</strong>.
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="row">
                                <div class="col-12 text-right">
                                    <a href="{{ route('telecom-telefones.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left"></i> Voltar à Lista
                                    </a>
                                    @if(hasPermission('edit_telecom_telefones'))
                                    <a href="{{ route('telecom-telefones.edit', $telefone) }}" class="btn btn-warning">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
