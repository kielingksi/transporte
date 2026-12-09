@extends('layouts.app')

@php
    $modoTrocaSenha = !empty($modoTrocaSenha);
    $urlRetorno = $modoTrocaSenha ? route('home') : route('home.cadastro', ['painel' => 'usuarios']);
    $tituloPagina = $modoTrocaSenha ? 'Troca senha' : 'Editar Usuário';
    $nivelAtual = old('access_level', $user->perfil);
@endphp

@section('title', $tituloPagina)

@section('content')
@include('partials.barra-retorno-cadastro', [
    'urlCadastro' => $urlRetorno,
    'tituloBarra' => $tituloPagina,
])

@if($modoTrocaSenha)
<style>
    .formulario-popup-conta {
        max-width: 520px;
        margin: 0 auto;
    }
    .formulario-popup-conta .popup-conta-content {
        background-color: #fff8e8 !important;
        color: #1a2b3c !important;
        border: 2px solid #1e5aa8 !important;
        border-radius: 0.3rem;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.45);
        overflow: hidden;
    }
    .formulario-popup-conta .popup-conta-header {
        background-color: #1e5aa8 !important;
        color: #ffffff !important;
        border-bottom: 1px solid #164781 !important;
        padding: 0.45rem 0.85rem;
    }
    .formulario-popup-conta .popup-conta-header h5 {
        margin: 0;
        font-size: 1rem;
        color: #ffffff !important;
        font-weight: 600;
    }
    .formulario-popup-conta .popup-conta-body {
        background-color: #fff8e8 !important;
        color: #1a2b3c !important;
        padding: 0.65rem 0.85rem 0.35rem;
    }
    .formulario-popup-conta .popup-conta-footer {
        background-color: #fff8e8 !important;
        border-top: 1px solid #d7c9a3;
        padding: 0.45rem 0.85rem 0.65rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .formulario-popup-conta .form-group {
        margin-bottom: 0.45rem !important;
    }
    .formulario-popup-conta label,
    .formulario-popup-conta .form-label,
    .formulario-popup-conta .form-check-label {
        color: #1a2b3c !important;
        font-size: 12px !important;
        margin-bottom: 0.12rem;
        line-height: 1.2;
        font-weight: 600;
    }
    .formulario-popup-conta .text-muted,
    .formulario-popup-conta .form-text {
        color: #5c6b7a !important;
        font-size: 11px !important;
    }
    .formulario-popup-conta .form-control,
    .formulario-popup-conta .form-control:focus,
    .formulario-popup-conta select.form-control {
        background-color: #ffffff !important;
        color: #1a2b3c !important;
        border: 1px solid #8aa4c5 !important;
        box-shadow: none !important;
        outline: none !important;
        font-size: 12px !important;
        min-height: 31px;
        height: 31px;
        padding: 0.2rem 0.5rem;
    }
    .formulario-popup-conta .form-control.campo-bloqueado,
    .formulario-popup-conta .form-control.campo-bloqueado:focus,
    .formulario-popup-conta .form-control[readonly],
    .formulario-popup-conta .form-control:disabled {
        background-color: #e9ecef !important;
        color: #495057 !important;
        border-color: #c5c9ce !important;
        cursor: not-allowed;
        pointer-events: none;
    }
    .formulario-popup-conta .form-check-input:disabled {
        cursor: not-allowed;
        opacity: 0.7;
    }
    .formulario-popup-conta .form-check {
        min-height: 31px;
        display: flex;
        align-items: center;
        padding-top: 1.1rem;
    }
    .formulario-popup-conta .btn {
        min-height: 31px !important;
        height: 31px;
        padding: 0 12px !important;
        font-size: 12px !important;
        line-height: 1.2;
        font-weight: 700;
    }
</style>
<div class="formulario-popup-conta">
    <div class="popup-conta-content">
        <div class="popup-conta-header">
            <h5><i class="fas fa-key me-1"></i>Troca senha</h5>
        </div>
        <form action="{{ route('conta.troca-senha.atualizar') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="popup-conta-body">
                <p class="text-muted mb-2">
                    Os dados do cadastro estão bloqueados. Altere somente o e-mail e a senha.
                </p>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <div class="form-check mt-0 pt-0">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                       {{ old('is_active', $user->status) ? 'checked' : '' }} disabled>
                                <label class="form-check-label" for="is_active">Usuário Ativo</label>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="access_level" class="form-label">Nível de Acesso *</label>
                            <select class="form-control form-control-sm campo-bloqueado @error('access_level') is-invalid @enderror"
                                    id="access_level" name="access_level" disabled>
                                @foreach($accessLevels as $level)
                                    <option value="{{ $level->name }}" {{ $nivelAtual == $level->name ? 'selected' : '' }}>
                                        {{ $level->name }}
                                    </option>
                                @endforeach
                                @if($nivelAtual && !$accessLevels->contains('name', $nivelAtual))
                                    <option value="{{ $nivelAtual }}" selected>{{ $nivelAtual }}</option>
                                @endif
                            </select>
                            @error('access_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="name" class="form-label">Nome Completo *</label>
                            <input type="text" class="form-control form-control-sm campo-bloqueado @error('name') is-invalid @enderror"
                                   id="name" name="name" value="{{ old('name', $user->name) }}" readonly>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="email" class="form-label">Email</label>
                            <input type="text" class="form-control form-control-sm @error('email') is-invalid @enderror"
                                   id="email" name="email" value="{{ old('email', $user->email) }}">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="cpf" class="form-label">CPF</label>
                            <input type="text" class="form-control form-control-sm campo-bloqueado @error('cpf') is-invalid @enderror"
                                   id="cpf" name="cpf" value="{{ old('cpf', $user->formatted_cpf) }}" maxlength="20" readonly>
                            @error('cpf')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="password" class="form-label">Nova senha</label>
                            <input type="password" class="form-control form-control-sm @error('password') is-invalid @enderror"
                                   id="password" name="password" minlength="6" autocomplete="new-password">
                            <small class="form-text">Deixe em branco para manter a senha atual.</small>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="password_confirmation" class="form-label">Confirmar Nova Senha</label>
                            <input type="password" class="form-control form-control-sm"
                                   id="password_confirmation" name="password_confirmation" minlength="6" autocomplete="new-password">
                        </div>
                    </div>
                </div>
            </div>
            <div class="popup-conta-footer">
                <a href="{{ $urlRetorno }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>Retornar
                </a>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-save me-1"></i>Salvar e-mail e senha
                </button>
            </div>
        </form>
    </div>
</div>
@else
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4>
                    <i class="fas fa-user-edit me-2"></i>{{ $tituloPagina }}
                </h4>
            </div>
            <div class="card-body">
                <form action="{{ route('users.update', $user) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="voltar" value="cadastro">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                       {{ old('is_active', $user->status) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">Usuário Ativo</label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="access_level" class="form-label">Nível de Acesso *</label>
                            <select class="form-control @error('access_level') is-invalid @enderror"
                                    id="access_level" name="access_level" required>
                                @foreach($accessLevels as $level)
                                    <option value="{{ $level->name }}" {{ $nivelAtual == $level->name ? 'selected' : '' }}>
                                        {{ $level->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('access_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Nome Completo *</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="name" name="name" value="{{ old('name', $user->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="text" class="form-control @error('email') is-invalid @enderror"
                                   id="email" name="email" value="{{ old('email', $user->email) }}">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="cpf" class="form-label">CPF</label>
                            <input type="text" class="form-control @error('cpf') is-invalid @enderror"
                                   id="cpf" name="cpf" value="{{ old('cpf', $user->formatted_cpf) }}" maxlength="20">
                            @error('cpf')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Nova Senha</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror"
                                   id="password" name="password" minlength="6" autocomplete="new-password">
                            <small class="form-text text-muted">Deixe em branco para manter a senha atual.</small>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password_confirmation" class="form-label">Confirmar Nova Senha</label>
                            <input type="password" class="form-control"
                                   id="password_confirmation" name="password_confirmation" minlength="6" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ $urlRetorno }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Retornar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Salvar Alterações
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    @unless($modoTrocaSenha)
    $('#cpf').on('input', function() {
        let value = $(this).val().replace(/\D/g, '');
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        $(this).val(value);
    });
    @endunless
});
</script>
@endsection
