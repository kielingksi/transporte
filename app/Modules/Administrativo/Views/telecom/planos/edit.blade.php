@extends('layouts.app')

@section('title', 'Editar Plano')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-edit me-2"></i>Editar Plano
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
                            <li class="breadcrumb-item"><a href="{{ route('telecom-planos.index') }}">Planos</a></li>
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
                            <h3 class="card-title">Dados do Plano</h3>
                        </div>
                        <form action="{{ route('telecom-planos.update', $plano) }}" method="POST">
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
                                                <option value="{{ $empresa->id }}" {{ old('id_empresa', $plano->id_empresa) == $empresa->id ? 'selected' : '' }}>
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
                                            <label for="nome_plano">Nome do Plano <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('nome_plano') is-invalid @enderror" 
                                                   id="nome_plano" name="nome_plano" 
                                                   value="{{ old('nome_plano', $plano->nome_plano) }}" 
                                                   placeholder="Digite o nome do plano" required>
                                            @error('nome_plano')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="valor">Valor (R$)</label>
                                            <input type="number" class="form-control @error('valor') is-invalid @enderror" 
                                                   id="valor" name="valor" 
                                                   value="{{ old('valor', $plano->valor) }}" 
                                                   placeholder="Digite o valor do plano" 
                                                   step="0.01" min="0">
                                            @error('valor')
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
                                                       {{ old('status', $plano->status) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="status">
                                                    Plano Ativo
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Seção de Telefones -->
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="numeros_telefone">Números de Telefone (Opcional)</label>
                                            <textarea class="form-control @error('numeros_telefone') is-invalid @enderror" 
                                                      id="numeros_telefone" name="numeros_telefone" 
                                                      rows="4" 
                                                      placeholder="Digite ou cole os números de telefone (um por linha):&#10;11999999999&#10;11888888888&#10;11777777777">{{ old('numeros_telefone') }}</textarea>
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle"></i> 
                                                Cole os números de telefone que devem ser associados a este plano. 
                                                Cada número em uma linha separada. Os telefones serão associados ao campo id_plano.
                                            </small>
                                            @error('numeros_telefone')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Lista de Telefones Vinculados -->
                                @if($telefones && count($telefones) > 0)
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="card-title mb-0">
                                                    <i class="fas fa-phone"></i> Telefones Vinculados
                                                </h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-bordered">
                                                        <thead>
                                                            <tr>
                                                                <th>Telefone</th>
                                                                <th>Colaborador</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($telefones as $telefone)
                                                            <tr>
                                                                <td>{{ $telefone->numero_telefone }}</td>
                                                                <td>
                                                                    @php
                                                                        $colaborador = \DB::table('telecom_colaboradores')->where('id', $telefone->id_colaborador)->first();
                                                                    @endphp
                                                                    {{ $colaborador ? $colaborador->nome_colaborador : '-' }}
                                                                </td>
                                                                <td>
                                                                    <span class="badge badge-{{ $telefone->status ? 'success' : 'danger' }}">
                                                                        {{ $telefone->status ? 'Ativo' : 'Inativo' }}
                                                                    </span>
                                                                </td>
                                                            </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </div>
                            <div class="card-footer">
                                <div class="row">
                                    <div class="col-12 text-right">
                                        <a href="{{ route('telecom-planos.index') }}" class="btn btn-secondary">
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
