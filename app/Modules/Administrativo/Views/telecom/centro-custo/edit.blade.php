@extends('layouts.app')

@section('title', 'Editar Centro de Custo')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-edit me-2"></i>Editar Centro de Custo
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
                            <h3 class="card-title">Dados do Centro de Custo</h3>
                        </div>
                        <form action="{{ route('telecom-centro-custo.update', $centroCustoTel) }}" method="POST">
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
                                                <option value="{{ $empresa->id }}" {{ old('id_empresa', $centroCustoTel->id_empresa) == $empresa->id ? 'selected' : '' }}>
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
                                            <label for="id_categoria">Categoria <span class="text-danger">*</span></label>
                                            <select class="form-control @error('id_categoria') is-invalid @enderror" 
                                                    id="id_categoria" name="id_categoria" required>
                                                <option value="">Selecione uma categoria</option>
                                                @foreach($categorias as $categoria)
                                                <option value="{{ $categoria->id }}" {{ old('id_categoria', $centroCustoTel->id_categoria) == $categoria->id ? 'selected' : '' }}>
                                                    {{ $categoria->nome_categoria }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_categoria')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="nome_cc">Nome do Centro de Custo <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('nome_cc') is-invalid @enderror" 
                                                   id="nome_cc" name="nome_cc" 
                                                   value="{{ old('nome_cc', $centroCustoTel->nome_cc) }}" 
                                                   placeholder="Digite o nome do centro de custo" required>
                                            @error('nome_cc')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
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
                                                Cole os números de telefone que devem ser associados a este centro de custo. 
                                                Cada número em uma linha separada. Os telefones serão associados conforme o nível da categoria:
                                                <br><strong>C1</strong> → id_cc1 | <strong>C2</strong> → id_cc2 | <strong>C3</strong> → id_cc3
                                            </small>
                                            @error('numeros_telefone')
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
                                                       {{ old('status', $centroCustoTel->status) ? 'checked' : '' }}>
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

@section('scripts')
<script>
$(document).ready(function() {
    // Filtro dinâmico de categorias por empresa
    $('#id_empresa').on('change', function() {
        var empresaId = $(this).val();
        var categoriaSelect = $('#id_categoria');
        var categoriaAtual = '{{ old("id_categoria", $centroCustoTel->id_categoria) }}';
        
        // Limpar categoria selecionada se mudou de empresa
        if (empresaId != '{{ old("id_empresa", $centroCustoTel->id_empresa) }}') {
            categoriaSelect.val('');
        }
        
        if (empresaId) {
            // Desabilitar select de categoria e mostrar loading
            categoriaSelect.prop('disabled', true);
            categoriaSelect.html('<option value="">Carregando categorias...</option>');
            
            // Fazer requisição AJAX
            $.ajax({
                url: '{{ route("telecom-categoria-cc.filtrar") }}',
                type: 'GET',
                data: {
                    id_empresa: empresaId
                },
                success: function(response) {
                    categoriaSelect.html('<option value="">Selecione uma categoria</option>');
                    
                    if (response.success && response.categorias && response.categorias.length > 0) {
                        $.each(response.categorias, function(index, categoria) {
                            var selected = (categoria.id == categoriaAtual) ? 'selected' : '';
                            categoriaSelect.append('<option value="' + categoria.id + '" ' + selected + '>' + categoria.nome_categoria + '</option>');
                        });
                    } else {
                        categoriaSelect.append('<option value="">Nenhuma categoria encontrada para esta empresa</option>');
                    }
                    
                    categoriaSelect.prop('disabled', false);
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar categorias:', error);
                    categoriaSelect.html('<option value="">Erro ao carregar categorias</option>');
                    categoriaSelect.prop('disabled', false);
                }
            });
        } else {
            // Se nenhuma empresa selecionada, limpar categorias
            categoriaSelect.html('<option value="">Selecione uma categoria</option>');
            categoriaSelect.prop('disabled', false);
        }
    });
    
    // Carregar categorias da empresa atual ao inicializar
    var empresaAtual = $('#id_empresa').val();
    if (empresaAtual) {
        $('#id_empresa').trigger('change');
    }
});
</script>
@endsection