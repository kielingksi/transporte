@extends('layouts.app')

@section('title', 'Criar Centro de Custo')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-plus-circle me-2"></i>Criar Centro de Custo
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
                            <li class="breadcrumb-item active">Criar</li>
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
                        </div>
                        <form action="{{ route('telecom-centro-custo.store') }}" method="POST">
                            @csrf
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="id_empresa">Empresa <span class="text-danger">*</span></label>
                                            <select class="form-control @error('id_empresa') is-invalid @enderror" 
                                                    id="id_empresa" name="id_empresa" required>
                                                <option value="">Selecione uma empresa</option>
                                                @foreach($empresas as $empresa)
                                                <option value="{{ $empresa->id }}" {{ old('id_empresa') == $empresa->id ? 'selected' : '' }}>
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
                                            <label for="nivel_cc">Nível CC <span class="text-danger">*</span></label>
                                            <select class="form-control @error('nivel_cc') is-invalid @enderror" 
                                                    id="nivel_cc" name="nivel_cc" required>
                                                <option value="">Selecione um nível</option>
                                                <option value="1" {{ old('nivel_cc') == '1' ? 'selected' : '' }}>Nível 1</option>
                                                <option value="2" {{ old('nivel_cc') == '2' ? 'selected' : '' }}>Nível 2</option>
                                                <option value="3" {{ old('nivel_cc') == '3' ? 'selected' : '' }}>Nível 3</option>
                                            </select>
                                            @error('nivel_cc')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="nome_cc">Nome do Centro de Custo <span class="text-danger">*</span></label>
                                            <textarea class="form-control @error('nome_cc') is-invalid @enderror" 
                                                      id="nome_cc" name="nome_cc" 
                                                      rows="5" 
                                                      placeholder="Digite o nome do centro de custo ou cole múltiplos nomes (um por linha):&#10;Centro de Custo 1&#10;Centro de Custo 2&#10;Centro de Custo 3" required>{{ old('nome_cc') }}</textarea>
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle"></i> 
                                                Você pode colar múltiplos nomes, cada um em uma linha separada. 
                                                Cada linha será criada como um centro de custo independente.
                                            </small>
                                            @error('nome_cc')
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
                                                       {{ old('status', true) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="status">
                                                    Centro de Custo Ativo
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="row">
                                    <div class="col-12 text-right">
                                        <a href="{{ route('telecom-centro-custo.index') }}" class="btn btn-secondary">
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

@section('scripts')
<script>
$(document).ready(function() {
    // Prévia dos nomes de centro de custo
    $('#nome_cc').on('input', function() {
        var texto = $(this).val();
        var linhas = texto.split('\n');
        var nomesValidos = [];
        
        $.each(linhas, function(index, linha) {
            var nome = linha.trim();
            if (nome !== '') {
                nomesValidos.push(nome);
            }
        });
        
        // Remover duplicatas
        nomesValidos = [...new Set(nomesValidos)];
        
        // Atualizar contador
        var contador = $('#contador-nomes');
        if (contador.length === 0) {
            contador = $('<small id="contador-nomes" class="form-text text-info mt-1"></small>');
            $('#nome_cc').after(contador);
        }
        
        if (nomesValidos.length > 1) {
            contador.html('<i class="fas fa-info-circle"></i> <strong>' + nomesValidos.length + ' centros de custo</strong> serão criados com a mesma empresa e categoria selecionadas.');
            contador.removeClass('text-info').addClass('text-success');
        } else if (nomesValidos.length === 1) {
            contador.html('<i class="fas fa-info-circle"></i> <strong>1 centro de custo</strong> será criado.');
            contador.removeClass('text-success').addClass('text-info');
        } else {
            contador.html('');
        }
    });
});
</script>
@endsection