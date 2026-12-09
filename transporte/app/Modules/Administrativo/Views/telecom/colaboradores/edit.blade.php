@extends('layouts.app')

@section('title', 'Editar Colaborador')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-plus-circle me-2"></i>Editar Colaborador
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
                            <div class="row align-items-center">
                                <div class="col-md-6">
                                    <h3 class="card-title mb-0">Dados do Colaborador</h3>
                                </div>
                                <div class="col-md-6 text-right">
                                    <a href="{{ route('telecom-colaboradores.index') }}" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-times"></i> Cancelar
                                    </a>
                                    <button type="submit" form="form-colaborador-edit" class="btn btn-primary btn-sm">
                                        <i class="fas fa-save"></i> Salvar
                                    </button>
                                </div>
                            </div>
                        </div>
                        <form id="form-colaborador-edit" action="{{ route('telecom-colaboradores.update', $colaborador) }}" method="POST">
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
                                                <option value="{{ $empresa->id }}" {{ old('id_empresa', $colaborador->id_empresa) == $empresa->id ? 'selected' : '' }}>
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
                                                <option value="{{ $centroCusto->id }}" {{ old('id_centro_custo', $colaborador->id_centro_custo) == $centroCusto->id ? 'selected' : '' }}>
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
                                            <label for="nome_colaborador">Nome do Colaborador <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control @error('nome_colaborador') is-invalid @enderror" 
                                                   id="nome_colaborador" name="nome_colaborador" 
                                                   value="{{ old('nome_colaborador', $colaborador->nome_colaborador) }}" 
                                                   placeholder="Digite o nome completo do colaborador" required>
                                            @error('nome_colaborador')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                @php
                                    $documentoColaborador = preg_replace('/\D/', '', (string) old('cpf', $colaborador->cpf));
                                    $tipoDocumentoColaborador = strlen($documentoColaborador) > 11 ? 'cnpj' : 'cpf';
                                    $cargosColaborador = ['Proprietario' => 'Proprietário', 'Gerente' => 'Gerente', 'Supervisor' => 'Supervisor', 'Analista' => 'Analista', 'Funcionario' => 'Funcionário', 'Associado' => 'Associado', 'Gestor Unidade' => 'Gestor Unidade', 'Administrativo' => 'Administrativo'];
                                    $cargoAtual = (string) old('cargo', $colaborador->cargo);
                                @endphp
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="cpf" style="display: flex; justify-content: space-between; align-items: center;">
                                                <span>Documento <span class="text-danger">*</span></span>
                                                <select id="tipo_documento_colaborador" aria-label="Tipo de documento" style="width: auto;">
                                                    <option value="cpf" {{ $tipoDocumentoColaborador === 'cpf' ? 'selected' : '' }}>CPF</option>
                                                    <option value="cnpj" {{ $tipoDocumentoColaborador === 'cnpj' ? 'selected' : '' }}>CNPJ</option>
                                                </select>
                                            </label>
                                            <input type="text" class="form-control @error('cpf') is-invalid @enderror" 
                                                   id="cpf" name="cpf" inputmode="numeric"
                                                   value="{{ old('cpf', $colaborador->cpf) }}" 
                                                   placeholder="{{ $tipoDocumentoColaborador === 'cnpj' ? '00.000.000/0000-00' : '000.000.000-00' }}"
                                                   maxlength="{{ $tipoDocumentoColaborador === 'cnpj' ? 18 : 14 }}" required>
                                            @error('cpf')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="cargo">Cargo</label>
                                            <select class="form-control" id="cargo" name="cargo">
                                                <option value="">Selecione</option>
                                                @foreach($cargosColaborador as $valorCargo => $nomeCargo)
                                                    <option value="{{ $valorCargo }}" {{ $cargoAtual === $valorCargo ? 'selected' : '' }}>{{ $nomeCargo }}</option>
                                                @endforeach
                                                @if($cargoAtual !== '' && !array_key_exists($cargoAtual, $cargosColaborador))
                                                    <option value="{{ $cargoAtual }}" selected>{{ $cargoAtual }}</option>
                                                @endif
                                            </select>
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
                                                    <option value="{{ $valorPerfil }}" {{ old('perfil', $colaborador->perfil) === $valorPerfil ? 'selected' : '' }}>{{ $nomePerfil }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="senha">Senha</label>
                                            <input type="password" class="form-control" id="senha" name="senha" autocomplete="new-password" placeholder="Deixe em branco para manter a senha atual">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" id="status" name="status" value="1" 
                                                       {{ old('status', $colaborador->status) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="status">
                                                    Colaborador Ativo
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
                                                Cole os números de telefone que devem ser associados a este colaborador. 
                                                Cada número em uma linha separada. Os telefones serão associados ao campo id_colaborador.
                                            </small>
                                            @error('numeros_telefone')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Lista de Telefones Vinculados -->
                                @if($telefones && $telefones->count() > 0)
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
                                                                <th>Número</th>
                                                                <th>Plano</th>
                                                                <th>Valor do Plano</th>
                                                                <th>Empresa</th>
                                                                <th>Operadora</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($telefones as $telefone)
                                                            <tr>
                                                                <td>{{ $telefone->numero_telefone }}</td>
                                                                <td>
                                                                    @if($telefone->plano)
                                                                        <span class="badge badge-info">{{ $telefone->plano->nome_plano }}</span>
                                                                    @else
                                                                        <span class="text-muted">Sem plano</span>
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    @if($telefone->plano && $telefone->plano->valor)
                                                                        <span class="badge badge-success">R$ {{ number_format($telefone->plano->valor, 2, ',', '.') }}</span>
                                                                    @else
                                                                        <span class="text-muted">-</span>
                                                                    @endif
                                                                </td>
                                                                <td>{{ $telefone->empresa ? $telefone->empresa->nome_fantasia : '-' }}</td>
                                                                <td>{{ $telefone->operadora ? $telefone->operadora->nome_operadora : '-' }}</td>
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
                                
                                <!-- Informações de Auditoria -->
                                <div class="row">
                                    <div class="col-md-12">
                                        <hr>
                                        <h6 class="text-muted">
                                            <i class="fas fa-info-circle"></i> Informações de Auditoria
                                        </h6>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="login_usuario">Login de Criação</label>
                                            <input type="text" class="form-control" 
                                                   id="login_usuario" 
                                                   value="{{ $colaborador->login_usuario ?: 'Não informado' }}" 
                                                   readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="created_at">Data de Criação</label>
                                            <input type="text" class="form-control" 
                                                   id="created_at" 
                                                   value="{{ $colaborador->created_at->format('d/m/Y H:i:s') }}" 
                                                   readonly>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="updated_at">Última Alteração</label>
                                            <input type="text" class="form-control" 
                                                   id="updated_at" 
                                                   value="{{ $colaborador->updated_at->format('d/m/Y H:i:s') }}" 
                                                   readonly>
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
    function mascaraCpf(valor) {
        var d = String(valor || '').replace(/\D/g, '').slice(0, 11);
        if (d.length <= 3) return d;
        if (d.length <= 6) return d.slice(0, 3) + '.' + d.slice(3);
        if (d.length <= 9) return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6);
        return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6, 9) + '-' + d.slice(9);
    }
    function mascaraCnpj(valor) {
        var d = String(valor || '').replace(/\D/g, '').slice(0, 14);
        if (d.length <= 2) return d;
        if (d.length <= 5) return d.slice(0, 2) + '.' + d.slice(2);
        if (d.length <= 8) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5);
        if (d.length <= 12) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8);
        return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8, 12) + '-' + d.slice(12);
    }
    function atualizarDocumento() {
        var input = document.getElementById('cpf');
        var cpf = document.getElementById('tipo_documento_colaborador').value === 'cpf';
        input.placeholder = cpf ? '000.000.000-00' : '00.000.000/0000-00';
        input.maxLength = cpf ? 14 : 18;
        input.value = (cpf ? mascaraCpf : mascaraCnpj)(input.value);
    }
    $('#cpf').on('input', atualizarDocumento);
    $('#tipo_documento_colaborador').on('change', atualizarDocumento);
    atualizarDocumento();
});
</script>
@endsection

