@extends('layouts.app')

@section('title', 'Visualizar Centro de Custo')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-eye me-2"></i>Visualizar Centro de Custo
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
                            <li class="breadcrumb-item"><a href="{{ route('telecom-centro-custo.index') }}">Centros de Custo</a></li>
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
                            <h3 class="card-title">Dados do Centro de Custo</h3>
                            <div class="card-tools">
                                @if(hasPermission('edit_telecom_centro_custo'))
                                <a href="{{ route('telecom-centro-custo.edit', $centroCustoTel) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Editar
                                </a>
                                @endif
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>ID:</label>
                                        <p class="form-control-plaintext">{{ $centroCustoTel->id }}</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Status:</label>
                                        <p class="form-control-plaintext">
                                            <span class="badge badge-{{ $centroCustoTel->status ? 'success' : 'danger' }}">
                                                {{ $centroCustoTel->status ? 'Ativo' : 'Inativo' }}
                                            </span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Empresa:</label>
                                        <p class="form-control-plaintext">{{ $centroCustoTel->empresa->nome_fantasia }}</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Categoria:</label>
                                        <p class="form-control-plaintext">{{ $centroCustoTel->categoria->nome_categoria }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label>Nome do Centro de Custo:</label>
                                        <p class="form-control-plaintext">{{ $centroCustoTel->nome_cc }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Login Usuário:</label>
                                        <p class="form-control-plaintext">{{ $centroCustoTel->login_usuario }}</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Data Criação:</label>
                                        <p class="form-control-plaintext">{{ $centroCustoTel->created_at->format('d/m/Y H:i:s') }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Última Atualização:</label>
                                        <p class="form-control-plaintext">{{ $centroCustoTel->updated_at->format('d/m/Y H:i:s') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="row">
                                <div class="col-12 text-right">
                                    <a href="{{ route('telecom-centro-custo.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left"></i> Voltar
                                    </a>
                                    @if(hasPermission('edit_telecom_centro_custo'))
                                    <a href="{{ route('telecom-centro-custo.edit', $centroCustoTel) }}" class="btn btn-primary">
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
