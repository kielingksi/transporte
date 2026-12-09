@extends('layouts.app')

@section('title', 'Editar Posição de Fatura')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-edit me-2"></i>Editar Posição de Fatura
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
                            <li class="breadcrumb-item"><a href="{{ route('telecom-posicao-fatura.index') }}">Posições de Fatura</a></li>
                            <li class="breadcrumb-item active">Editar</li>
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
                            <h3 class="card-title">Dados da Posição de Fatura</h3>
                        </div>
                        <form action="{{ route('telecom-posicao-fatura.update', $posicaoFatura) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="nome_posicao_fatura">Nome Posição Fatura <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('nome_posicao_fatura') is-invalid @enderror" 
                                                   id="nome_posicao_fatura" name="nome_posicao_fatura" 
                                                   value="{{ old('nome_posicao_fatura', $posicaoFatura->nome_posicao_fatura) }}" 
                                                   placeholder="Digite o nome da posição fatura" required>
                                            @error('nome_posicao_fatura')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="nome_agrupador">Nome do Agrupador <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('nome_agrupador') is-invalid @enderror" 
                                                   id="nome_agrupador" name="nome_agrupador" 
                                                   value="{{ old('nome_agrupador', $posicaoFatura->nome_agrupador) }}" 
                                                   placeholder="Digite o nome do agrupador" required>
                                            @error('nome_agrupador')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="posicao">Posição <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('posicao') is-invalid @enderror" 
                                                   id="posicao" name="posicao" 
                                                   value="{{ old('posicao', $posicaoFatura->posicao) }}" 
                                                   placeholder="Digite a posição" required>
                                            @error('posicao')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" id="status" name="status" value="1" 
                                                       {{ old('status', $posicaoFatura->status) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="status">
                                                    Posição de Fatura Ativa
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Login Usuário:</label>
                                            <p class="form-control-plaintext bg-light">{{ $posicaoFatura->login_usuario }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Data Criação:</label>
                                            <p class="form-control-plaintext bg-light">{{ $posicaoFatura->created_at->format('d/m/Y H:i:s') }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Última Atualização:</label>
                                            <p class="form-control-plaintext bg-light">{{ $posicaoFatura->updated_at->format('d/m/Y H:i:s') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="row">
                                    <div class="col-12 text-right">
                                        <a href="{{ route('telecom-posicao-fatura.index') }}" class="btn btn-secondary">
                                            <i class="fas fa-times"></i> Cancelar
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Atualizar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
