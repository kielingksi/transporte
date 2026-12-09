@extends('layouts.app')

@section('title', 'Editar Tipo de Evento')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-edit me-2"></i>Editar Tipo de Evento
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
                            <li class="breadcrumb-item"><a href="{{ route('telecom-tipo-evento.index') }}">Tipos de Evento</a></li>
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
                            <h3 class="card-title">Dados do Tipo de Evento</h3>
                        </div>
                        <form action="{{ route('telecom-tipo-evento.update', $tipoEventoTel) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="descricao_evento">Descrição do Evento <span class="text-danger">*</span></label>
                                            <textarea class="form-control @error('descricao_evento') is-invalid @enderror" 
                                                      id="descricao_evento" name="descricao_evento" 
                                                      rows="3" placeholder="Digite a descrição do evento" required>{{ old('descricao_evento', $tipoEventoTel->descricao_evento) }}</textarea>
                                            @error('descricao_evento')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <!-- Campo oculto para nome_evento -->
                                            <input type="hidden" id="nome_evento" name="nome_evento" value="{{ old('nome_evento', $tipoEventoTel->nome_evento) }}">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="id_empresa">Empresa</label>
                                            <select class="form-control @error('id_empresa') is-invalid @enderror" id="id_empresa" name="id_empresa">
                                                <option value="">Selecione uma empresa</option>
                                                @foreach($empresas as $empresa)
                                                    <option value="{{ $empresa->id }}" {{ old('id_empresa', $tipoEventoTel->id_empresa) == $empresa->id ? 'selected' : '' }}>
                                                        {{ $empresa->nome_fantasia }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('id_empresa')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="id_operadora">Operadora</label>
                                            <select class="form-control @error('id_operadora') is-invalid @enderror" id="id_operadora" name="id_operadora">
                                                <option value="">Selecione uma operadora</option>
                                                @foreach($operadoras as $operadora)
                                                    <option value="{{ $operadora->id }}" {{ old('id_operadora', $tipoEventoTel->id_operadora) == $operadora->id ? 'selected' : '' }}>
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
                                            <label for="pf">Posição de Fatura</label>
                                            <select class="form-control @error('pf') is-invalid @enderror" id="pf" name="pf">
                                                <option value="">Selecione uma posição de fatura</option>
                                                @foreach($posicoesFatura as $posicaoFatura)
                                                    <option value="{{ $posicaoFatura->id }}" {{ old('pf', $tipoEventoTel->pf) == $posicaoFatura->id ? 'selected' : '' }}>
                                                        {{ $posicaoFatura->nome_agrupador }} - {{ $posicaoFatura->posicao }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('pf')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" id="ve" name="ve" value="1" 
                                                       {{ old('ve', $tipoEventoTel->ve == 1) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="ve">
                                                    VE
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" id="status" name="status" value="1" 
                                                       {{ old('status', $tipoEventoTel->status) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="status">
                                                    Ativo
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Login Usuário:</label>
                                            <p class="form-control-plaintext bg-light">{{ $tipoEventoTel->login_usuario }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Data Criação:</label>
                                            <p class="form-control-plaintext bg-light">{{ $tipoEventoTel->created_at->format('d/m/Y H:i:s') }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Última Atualização:</label>
                                            <p class="form-control-plaintext bg-light">{{ $tipoEventoTel->updated_at->format('d/m/Y H:i:s') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <div class="row">
                                    <div class="col-12 text-right">
                                        <a href="{{ route('telecom-tipo-evento.index') }}" class="btn btn-secondary">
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
    // Sincronizar campo nome_evento com descricao_evento
    $('#descricao_evento').on('input', function() {
        $('#nome_evento').val($(this).val());
    });
    
    // Inicializar com valor atual
    $('#nome_evento').val($('#descricao_evento').val());
});
</script>
@endsection
