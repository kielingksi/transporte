@extends('layouts.app')

@section('title', 'Criar Perfil')
@section('page-title', 'Criar Perfil de Acesso')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-user-shield me-2"></i>Criar Novo Perfil</h4>
            </div>
            <div class="card-body">
                <form action="{{ route('telecom-perfis.store') }}" method="POST">
                    @csrf
                    
                    <!-- Campos principais -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="perfil" class="form-label">Perfil (ID) *</label>
                            <input type="text" class="form-control @error('perfil') is-invalid @enderror" 
                                   id="perfil" name="perfil" value="{{ old('perfil') }}" required placeholder="master, parceiro, empresa, admin, user">
                            <div class="form-text">Identificador único: master, parceiro, empresa, admin, user</div>
                            @error('perfil')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="nome" class="form-label">Nome</label>
                            <input type="text" class="form-control @error('nome') is-invalid @enderror" 
                                   id="nome" name="nome" value="{{ old('nome') }}">
                            @error('nome')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="ordem" class="form-label">Ordem de Exibição</label>
                            <input type="number" class="form-control @error('ordem') is-invalid @enderror" 
                                   id="ordem" name="ordem" value="{{ old('ordem', 0) }}" min="0">
                            @error('ordem')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-check pt-4">
                                <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1" checked>
                                <label class="form-check-label" for="ativo">
                                    Perfil Ativo
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Descrição -->
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label for="descricao" class="form-label">Descrição</label>
                            <textarea class="form-control @error('descricao') is-invalid @enderror" 
                                      id="descricao" name="descricao" rows="3">{{ old('descricao') }}</textarea>
                            @error('descricao')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- PERMISSÕES DE MENUS -->
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="fas fa-list me-2"></i>Acesso aos Menus (todos marcados por padrão)</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="menu_cadastro" name="menu_cadastro" value="1" checked>
                                        <label class="form-check-label" for="menu_cadastro">Menu Cadastro</label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="menu_telecom" name="menu_telecom" value="1" checked>
                                        <label class="form-check-label" for="menu_telecom">Menu Telecom</label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="menu_logistica" name="menu_logistica" value="1" checked>
                                        <label class="form-check-label" for="menu_logistica">Menu Logística</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="menu_relatorios" name="menu_relatorios" value="1" checked>
                                        <label class="form-check-label" for="menu_relatorios">Menu Relatórios</label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="menu_configuracoes" name="menu_configuracoes" value="1" checked>
                                        <label class="form-check-label" for="menu_configuracoes">Menu Configurações</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PERMISSÕES DE ABAS DOS SUBFORMULÁRIOS -->
                    <div class="card mb-3">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0"><i class="fas fa-folder-open me-2"></i>Abas dos Subformulários (todas marcadas por padrão)</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_importar" name="aba_importar" value="1" checked>
                                        <label class="form-check-label" for="aba_importar">
                                            <i class="fas fa-upload me-1"></i>Importar
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_eventos" name="aba_eventos" value="1" checked>
                                        <label class="form-check-label" for="aba_eventos">
                                            <i class="fas fa-calendar-alt me-1"></i>Eventos
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_cadastro" name="aba_cadastro" value="1" checked>
                                        <label class="form-check-label" for="aba_cadastro">
                                            <i class="fas fa-user-plus me-1"></i>Cadastro
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_processar" name="aba_processar" value="1" checked>
                                        <label class="form-check-label" for="aba_processar">
                                            <i class="fas fa-cogs me-1"></i>Processar
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_analisar" name="aba_analisar" value="1" checked>
                                        <label class="form-check-label" for="aba_analisar">
                                            <i class="fas fa-chart-line me-1"></i>Analisar
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_historico" name="aba_historico" value="1" checked>
                                        <label class="form-check-label" for="aba_historico">
                                            <i class="fas fa-archive me-1"></i>Histórico
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_acessos" name="aba_acessos" value="1" checked>
                                        <label class="form-check-label" for="aba_acessos">
                                            <i class="fas fa-key me-1"></i>Acessos
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('telecom-perfis.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Voltar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Criar Perfil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Auto-hide alerts
$(document).ready(function() {
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
});
</script>
@endsection

