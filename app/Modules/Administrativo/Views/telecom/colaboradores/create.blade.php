@extends('layouts.app')

@section('title', 'Criar Colaborador')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-plus-circle me-2"></i>Criar Colaborador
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
                            <li class="breadcrumb-item"><a href="{{ route('telecom-colaboradores.index') }}">Colaboradores</a></li>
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
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <h3 class="card-title mb-0">Dados do Colaborador</h3>
                                </div>
                                <div class="col-md-6 text-right">
                                    <a href="{{ route('telecom-colaboradores.index') }}" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-times"></i> Cancelar
                                    </a>
                                    <button type="submit" form="form-colaborador" class="btn btn-primary btn-sm">
                                        <i class="fas fa-save"></i> Salvar
                                    </button>
                                </div>
                            </div>
                        </div>
                        <form id="form-colaborador" action="{{ route('telecom-colaboradores.store') }}" method="POST">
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
                                            <label for="id_centro_custo">Centro de Custo <span class="text-danger">*</span></label>
                                            <select class="form-control @error('id_centro_custo') is-invalid @enderror" 
                                                    id="id_centro_custo" name="id_centro_custo" required>
                                                <option value="">Selecione um centro de custo</option>
                                                @foreach($centrosCusto as $centroCusto)
                                                <option value="{{ $centroCusto->id }}" {{ old('id_centro_custo') == $centroCusto->id ? 'selected' : '' }}>
                                                    {{ $centroCusto->nome_cc }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_centro_custo')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="nome_colaborador">Nomes dos Colaboradores <span class="text-danger">*</span></label>
                                            <textarea class="form-control @error('nome_colaborador') is-invalid @enderror" 
                                                      id="nome_colaborador" name="nome_colaborador" 
                                                      rows="5" 
                                                      placeholder="Digite ou cole os nomes dos colaboradores (um por linha):&#10;João Silva&#10;Maria Santos;123.456.789-00&#10;Pedro Oliveira&#10;Helder G S Fioravanti;62596004020" required>{{ old('nome_colaborador') }}</textarea>
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle"></i> 
                                                Cole os nomes dos colaboradores que devem ser criados. 
                                                Cada colaborador em uma linha separada. Para associar CPF, use o formato: Nome;CPF
                                                <br><strong>Exemplo:</strong>
                                                <br>João Silva
                                                <br>Maria Santos;123.456.789-00
                                                <br>Pedro Oliveira
                                                <br>Helder G S Fioravanti;62596004020
                                            </small>
                                            <div id="contador-colaboradores" class="form-text text-info font-weight-bold">
                                                0 colaborador(es) serão criado(s)
                                            </div>
                                            @error('nome_colaborador')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="perfil">Perfil</label>
                                            <select class="form-control" id="perfil" name="perfil">
                                                <option value="">Selecione</option>
                                                @foreach(['master' => 'Master', 'parceiro' => 'Parceiro', 'empresa' => 'Empresa', 'admin' => 'Admin', 'user' => 'User'] as $valorPerfil => $nomePerfil)
                                                    <option value="{{ $valorPerfil }}" {{ old('perfil') === $valorPerfil ? 'selected' : '' }}>{{ $nomePerfil }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="senha">Senha</label>
                                            <input type="password" class="form-control" id="senha" name="senha" value="{{ old('senha') }}" autocomplete="new-password" placeholder="Informe a senha">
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
                                                    Colaborador Ativo
                                                </label>
                                            </div>
                                        </div>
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
    // Contador de colaboradores que serão criados
    function atualizarContador() {
        var texto = $('#nome_colaborador').val();
        if (!texto.trim()) {
            $('#contador-colaboradores').text('0 colaborador(es) serão criado(s)');
            return;
        }
        
        var linhas = texto.split('\n');
        var colaboradores = [];
        
        for (var i = 0; i < linhas.length; i++) {
            var linha = linhas[i].trim();
            
            if (linha) {
                // Verificar se tem ponto e vírgula na linha (nome;cpf)
                if (linha.indexOf(';') !== -1) {
                    var partes = linha.split(';');
                    var nome = partes[0].trim();
                    var cpf = partes.length > 1 ? partes[1].trim() : null;
                    
                    if (nome) {
                        colaboradores.push({nome: nome, cpf: cpf});
                    }
                } else {
                    // Linha sem ponto e vírgula - apenas nome
                    colaboradores.push({nome: linha, cpf: null});
                }
            }
        }
        
        // Remover duplicatas
        var colaboradoresUnicos = [];
        var chaves = [];
        
        for (var i = 0; i < colaboradores.length; i++) {
            var chave = colaboradores[i].nome + '|' + colaboradores[i].cpf;
            if (chaves.indexOf(chave) === -1) {
                chaves.push(chave);
                colaboradoresUnicos.push(colaboradores[i]);
            }
        }
        
        var count = colaboradoresUnicos.length;
        var textoContador = count + ' colaborador(es) serão criado(s)';
        
        if (count > 0) {
            textoContador += ': ';
            var nomes = colaboradoresUnicos.map(function(c) {
                return c.nome + (c.cpf ? ' (CPF: ' + c.cpf + ')' : '');
            });
            textoContador += nomes.join(', ');
        }
        
        $('#contador-colaboradores').text(textoContador);
    }
    
    // Atualizar contador quando o usuário digitar
    $('#nome_colaborador').on('input', atualizarContador);
    
    // Atualizar contador inicial
    atualizarContador();
});
</script>
@endsection
