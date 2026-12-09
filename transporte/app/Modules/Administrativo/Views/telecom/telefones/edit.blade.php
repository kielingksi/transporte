@extends('layouts.app')

@section('title', 'Editar Telefone')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-plus-circle me-2"></i>Editar Telefone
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
                            <h3 class="card-title">Dados do Telefone</h3>
                        </div>
                        <form action="{{ route('telecom-telefones.update', $telefone) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="id_empresa">Empresa <span class="text-danger">*</span></label>
                                            <select class="form-control @error('id_empresa') is-invalid @enderror" 
                                                    id="id_empresa" name="id_empresa" required>
                                                <option value="">Selecione uma empresa</option>
                                                @foreach($empresas as $empresa)
                                                <option value="{{ $empresa->id }}" {{ old('id_empresa', $telefone->id_empresa) == $empresa->id ? 'selected' : '' }}>
                                                    {{ $empresa->nome_fantasia }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_empresa')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="id_operadora">Operadora <span class="text-danger">*</span></label>
                                            <select class="form-control @error('id_operadora') is-invalid @enderror" 
                                                    id="id_operadora" name="id_operadora" required>
                                                <option value="">Selecione uma operadora</option>
                                                @foreach($operadoras as $operadora)
                                                <option value="{{ $operadora->id }}" {{ old('id_operadora', $telefone->id_operadora) == $operadora->id ? 'selected' : '' }}>
                                                    {{ $operadora->nome_operadora }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_operadora')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="id_conta">Conta <span class="text-danger">*</span></label>
                                            <select class="form-control @error('id_conta') is-invalid @enderror" 
                                                    id="id_conta" name="id_conta" required>
                                                <option value="">Selecione uma conta</option>
                                                @foreach($contas as $conta)
                                                <option value="{{ $conta->id }}" {{ old('id_conta', $telefone->id_conta) == $conta->id ? 'selected' : '' }}>
                                                    {{ $conta->nome_conta }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_conta')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="numero_telefone">Número do Telefone <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('numero_telefone') is-invalid @enderror" 
                                                   id="numero_telefone" name="numero_telefone" 
                                                   value="{{ old('numero_telefone', $telefone->numero_telefone) }}" 
                                                   placeholder="Digite o número do telefone" required>
                                            @error('numero_telefone')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="chip">Chip</label>
                                            <input type="text" class="form-control @error('chip') is-invalid @enderror" 
                                                   id="chip" name="chip" 
                                                   value="{{ old('chip', $telefone->chip) }}" 
                                                   placeholder="Número do chip">
                                            @error('chip')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="id_plano">Plano</label>
                                            <select class="form-control @error('id_plano') is-invalid @enderror" 
                                                    id="id_plano" name="id_plano">
                                                <option value="">Selecione um plano</option>
                                                @foreach($planos as $plano)
                                                <option value="{{ $plano->id }}" {{ old('id_plano', $telefone->id_plano) == $plano->id ? 'selected' : '' }}>
                                                    {{ $plano->nome_plano }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_plano')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="id_cc1">Centro de Custo 1</label>
                                            <select class="form-control @error('id_cc1') is-invalid @enderror" 
                                                    id="id_cc1" name="id_cc1">
                                                <option value="">Selecione um centro de custo</option>
                                                @foreach($centrosCusto as $centroCusto)
                                                <option value="{{ $centroCusto->id }}" {{ old('id_cc1', $telefone->id_cc1) == $centroCusto->id ? 'selected' : '' }}>
                                                    {{ $centroCusto->nome_cc }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_cc1')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="id_cc2">Centro de Custo 2</label>
                                            <select class="form-control @error('id_cc2') is-invalid @enderror" 
                                                    id="id_cc2" name="id_cc2">
                                                <option value="">Selecione um centro de custo</option>
                                                @foreach($centrosCusto as $centroCusto)
                                                <option value="{{ $centroCusto->id }}" {{ old('id_cc2', $telefone->id_cc2) == $centroCusto->id ? 'selected' : '' }}>
                                                    {{ $centroCusto->nome_cc }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_cc2')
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
                                                       {{ old('status', $telefone->status) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="status">
                                                    Telefone Ativo
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="login_usuario">Login de Criação</label>
                                            <input type="text" class="form-control" 
                                                   id="login_usuario" 
                                                   value="{{ $telefone->login_usuario ?: 'Não informado' }}" 
                                                   readonly>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="created_at">Data de Criação</label>
                                            <input type="text" class="form-control" 
                                                   id="created_at" 
                                                   value="{{ $telefone->created_at->format('d/m/Y H:i:s') }}" 
                                                   readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="updated_at">Última Alteração</label>
                                            <input type="text" class="form-control" 
                                                   id="updated_at" 
                                                   value="{{ $telefone->updated_at->format('d/m/Y H:i:s') }}" 
                                                   readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="row">
                                    <div class="col-12 text-right">
                                        <a href="{{ route('telecom-telefones.index') }}" class="btn btn-secondary">
                                            <i class="fas fa-times"></i> Cancelar
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Salvar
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
