@extends('layouts.app')

@section('title', 'Editar Empresa')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-edit me-2"></i>Editar Empresa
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
                            <li class="breadcrumb-item"><a href="{{ route('telecom-empresas.index') }}">Empresas</a></li>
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
                            <h3 class="card-title">Dados da Empresa</h3>
                        </div>
                        <form action="{{ route('telecom-empresas.update', $empresa) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="razao_social">Razão Social <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('razao_social') is-invalid @enderror" 
                                                   id="razao_social" name="razao_social" value="{{ old('razao_social', $empresa->razao_social) }}" 
                                                   placeholder="Digite a razão social" required>
                                            @error('razao_social')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="nome_fantasia">Nome Fantasia</label>
                                            <input type="text" class="form-control @error('nome_fantasia') is-invalid @enderror" 
                                                   id="nome_fantasia" name="nome_fantasia" value="{{ old('nome_fantasia', $empresa->nome_fantasia) }}" 
                                                   placeholder="Digite o nome fantasia">
                                            @error('nome_fantasia')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="cnpj">CNPJ <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('cnpj') is-invalid @enderror" 
                                                   id="cnpj" name="cnpj" value="{{ old('cnpj', $empresa->cnpj_formatado) }}" 
                                                   placeholder="00.000.000/0000-00" required>
                                            @error('cnpj')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="status">Status</label>
                                            <select class="form-control @error('status') is-invalid @enderror" id="status" name="status">
                                                <option value="1" {{ old('status', $empresa->status) == '1' ? 'selected' : '' }}>Ativo</option>
                                                <option value="0" {{ old('status', $empresa->status) == '0' ? 'selected' : '' }}>Inativo</option>
                                            </select>
                                            @error('status')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Atualizar
                                </button>
                                <a href="{{ route('telecom-empresas.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancelar
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
// Máscara para CNPJ
document.getElementById('cnpj').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    value = value.replace(/^(\d{2})(\d)/, '$1.$2');
    value = value.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
    value = value.replace(/\.(\d{3})(\d)/, '.$1/$2');
    value = value.replace(/(\d{4})(\d)/, '$1-$2');
    e.target.value = value;
});
</script>
@endsection
