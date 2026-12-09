@extends('layouts.app')

@section('title', 'Editar Perfil')
@section('page-title', 'Editar Perfil de Acesso')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-user-shield me-2"></i>Editar Perfil: {{ strtoupper($telecomPerfil->perfil) }}</h4>
            </div>
            <div class="card-body">
                <form action="{{ route('telecom-perfis.update', $telecomPerfil) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <input type="hidden" name="perfil" value="{{ $telecomPerfil->perfil }}"> <!-- Campo não editável -->
                    
                    <!-- Campos principais -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nome" class="form-label">Nome</label>
                            <input type="text" class="form-control @error('nome') is-invalid @enderror" 
                                   id="nome" name="nome" value="{{ old('nome', $telecomPerfil->nome) }}">
                            @error('nome')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="ordem" class="form-label">Ordem de Exibição</label>
                            <input type="number" class="form-control @error('ordem') is-invalid @enderror" 
                                   id="ordem" name="ordem" value="{{ old('ordem', $telecomPerfil->ordem) }}" min="0">
                            @error('ordem')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Descrição -->
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label for="descricao" class="form-label">Descrição</label>
                            <textarea class="form-control @error('descricao') is-invalid @enderror" 
                                      id="descricao" name="descricao" rows="3">{{ old('descricao', $telecomPerfil->descricao) }}</textarea>
                            @error('descricao')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1"
                                       {{ old('ativo', $telecomPerfil->ativo) ? 'checked' : '' }}>
                                <label class="form-check-label" for="ativo">
                                    Perfil Ativo
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- PERMISSÕES DE MENUS -->
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white" style="cursor: pointer;" onclick="toggleSection('menus')">
                            <h6 class="mb-0">
                                <i class="fas fa-list me-2"></i>Acesso aos Menus
                                <i class="fas fa-chevron-down float-end" id="menus-icon"></i>
                            </h6>
                        </div>
                        <div class="card-body" id="menus-section">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="menu_cadastro" name="menu_cadastro" value="1"
                                               {{ old('menu_cadastro', $telecomPerfil->menu_cadastro) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="menu_cadastro">Menu Cadastro</label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="menu_telecom" name="menu_telecom" value="1"
                                               {{ old('menu_telecom', $telecomPerfil->menu_telecom) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="menu_telecom">Menu Telecom</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="menu_logistica" name="menu_logistica" value="1"
                                               {{ old('menu_logistica', $telecomPerfil->menu_logistica) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="menu_logistica">Menu Logística</label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="menu_relatorios" name="menu_relatorios" value="1"
                                               {{ old('menu_relatorios', $telecomPerfil->menu_relatorios) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="menu_relatorios">Menu Relatórios</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="menu_configuracoes" name="menu_configuracoes" value="1"
                                               {{ old('menu_configuracoes', $telecomPerfil->menu_configuracoes) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="menu_configuracoes">Menu Configurações</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PERMISSÕES DE SUBMENUS -->
                    <div class="card mb-3">
                        <div class="card-header bg-success text-white" style="cursor: pointer;" onclick="toggleSection('submenus')">
                            <h6 class="mb-0">
                                <i class="fas fa-sitemap me-2"></i>Acesso aos Submenus
                                <i class="fas fa-chevron-down float-end" id="submenus-icon"></i>
                            </h6>
                        </div>
                        <div class="card-body" id="submenus-section">
                            <!-- Submenus Cadastro -->
                            <h6 class="text-muted mb-2"><i class="fas fa-clipboard-list me-1"></i>Cadastro</h6>
                            <div class="row mb-3">
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_usuarios" name="submenu_usuarios" value="1"
                                               {{ old('submenu_usuarios', $telecomPerfil->submenu_usuarios) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_usuarios">Usuários</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_tipo_eventos" name="submenu_tipo_eventos" value="1"
                                               {{ old('submenu_tipo_eventos', $telecomPerfil->submenu_tipo_eventos) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_tipo_eventos">Tipo de Eventos</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_centro_custos" name="submenu_centro_custos" value="1"
                                               {{ old('submenu_centro_custos', $telecomPerfil->submenu_centro_custos) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_centro_custos">Centro de Custos</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_forma_pagamentos" name="submenu_forma_pagamentos" value="1"
                                               {{ old('submenu_forma_pagamentos', $telecomPerfil->submenu_forma_pagamentos) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_forma_pagamentos">Forma de Pagamentos</label>
                                    </div>
                                </div>
                            </div>
                            <hr>
                            <!-- Submenus Telecom -->
                            <h6 class="text-muted mb-2"><i class="fas fa-broadcast-tower me-1"></i>Telecom</h6>
                            <div class="row mb-3">
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_inserir_dados" name="submenu_inserir_dados" value="1"
                                               {{ old('submenu_inserir_dados', $telecomPerfil->submenu_inserir_dados) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_inserir_dados">Inserir Dados</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_telecom_cadastro" name="submenu_telecom_cadastro" value="1"
                                               {{ old('submenu_telecom_cadastro', $telecomPerfil->submenu_telecom_cadastro) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_telecom_cadastro">Cadastro</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_gestao_contas" name="submenu_gestao_contas" value="1"
                                               {{ old('submenu_gestao_contas', $telecomPerfil->submenu_gestao_contas) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_gestao_contas">Gestão de Contas</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_gestao_adm" name="submenu_gestao_adm" value="1"
                                               {{ old('submenu_gestao_adm', $telecomPerfil->submenu_gestao_adm) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_gestao_adm">Gestão ADM</label>
                                    </div>
                                </div>
                            </div>
                            <hr>
                            <!-- Submenus Logística -->
                            <h6 class="text-muted mb-2"><i class="fas fa-truck me-1"></i>Logística</h6>
                            <div class="row mb-3">
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_financeiro" name="submenu_financeiro" value="1"
                                               {{ old('submenu_financeiro', $telecomPerfil->submenu_financeiro) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_financeiro">Financeiro</label>
                                    </div>
                                </div>
                            </div>
                            <hr>
                            <!-- Submenus Configurações -->
                            <h6 class="text-muted mb-2"><i class="fas fa-cog me-1"></i>Configurações</h6>
                            <div class="row mb-3">
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_nivel_acesso" name="submenu_nivel_acesso" value="1"
                                               {{ old('submenu_nivel_acesso', $telecomPerfil->submenu_nivel_acesso) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_nivel_acesso">Nível de Acesso</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_perfis_acesso" name="submenu_perfis_acesso" value="1"
                                               {{ old('submenu_perfis_acesso', $telecomPerfil->submenu_perfis_acesso) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_perfis_acesso">Perfis de Acesso</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="submenu_restaurar_sistema" name="submenu_restaurar_sistema" value="1"
                                               {{ old('submenu_restaurar_sistema', $telecomPerfil->submenu_restaurar_sistema) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="submenu_restaurar_sistema">Restaurar Sistema</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PERMISSÕES DE AÇÕES (BOTÕES) -->
                    <div class="card mb-3">
                        <div class="card-header bg-warning text-dark" style="cursor: pointer;" onclick="toggleSection('acoes')">
                            <h6 class="mb-0">
                                <i class="fas fa-mouse-pointer me-2"></i>Ações / Botões de Subformulários
                                <i class="fas fa-chevron-down float-end" id="acoes-icon"></i>
                            </h6>
                        </div>
                        <div class="card-body" id="acoes-section">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="acao_view" name="acao_view" value="1"
                                               {{ old('acao_view', $telecomPerfil->acao_view) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="acao_view">
                                            <i class="fas fa-eye me-1"></i>Visualizar
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="acao_create" name="acao_create" value="1"
                                               {{ old('acao_create', $telecomPerfil->acao_create) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="acao_create">
                                            <i class="fas fa-plus me-1"></i>Criar
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="acao_edit" name="acao_edit" value="1"
                                               {{ old('acao_edit', $telecomPerfil->acao_edit) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="acao_edit">
                                            <i class="fas fa-edit me-1"></i>Editar
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="acao_delete" name="acao_delete" value="1"
                                               {{ old('acao_delete', $telecomPerfil->acao_delete) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="acao_delete">
                                            <i class="fas fa-trash me-1"></i>Excluir
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="acao_export" name="acao_export" value="1"
                                               {{ old('acao_export', $telecomPerfil->acao_export) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="acao_export">
                                            <i class="fas fa-download me-1"></i>Exportar
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PERMISSÕES DE ABAS DOS SUBFORMULÁRIOS -->
                    <div class="card mb-3">
                        <div class="card-header bg-info text-white" style="cursor: pointer;" onclick="toggleSection('abas')">
                            <h6 class="mb-0">
                                <i class="fas fa-folder-open me-2"></i>Abas dos Subformulários
                                <i class="fas fa-chevron-down float-end" id="abas-icon"></i>
                            </h6>
                        </div>
                        <div class="card-body" id="abas-section">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_importar" name="aba_importar" value="1"
                                               {{ old('aba_importar', $telecomPerfil->aba_importar ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="aba_importar">
                                            <i class="fas fa-upload me-1"></i>Importar
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_eventos" name="aba_eventos" value="1"
                                               {{ old('aba_eventos', $telecomPerfil->aba_eventos ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="aba_eventos">
                                            <i class="fas fa-calendar-alt me-1"></i>Eventos
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_cadastro" name="aba_cadastro" value="1"
                                               {{ old('aba_cadastro', $telecomPerfil->aba_cadastro ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="aba_cadastro">
                                            <i class="fas fa-user-plus me-1"></i>Cadastro
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_processar" name="aba_processar" value="1"
                                               {{ old('aba_processar', $telecomPerfil->aba_processar ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="aba_processar">
                                            <i class="fas fa-cogs me-1"></i>Processar
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_analisar" name="aba_analisar" value="1"
                                               {{ old('aba_analisar', $telecomPerfil->aba_analisar ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="aba_analisar">
                                            <i class="fas fa-chart-line me-1"></i>Analisar
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_historico" name="aba_historico" value="1"
                                               {{ old('aba_historico', $telecomPerfil->aba_historico ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="aba_historico">
                                            <i class="fas fa-archive me-1"></i>Histórico
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" id="aba_acessos" name="aba_acessos" value="1"
                                               {{ old('aba_acessos', $telecomPerfil->aba_acessos ?? true) ? 'checked' : '' }}>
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
                            <i class="fas fa-save me-1"></i>Salvar Alterações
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
function toggleSection(sectionName) {
    const icon = document.getElementById(`${sectionName}-icon`);
    const section = document.getElementById(`${sectionName}-section`);
    
    if (section && icon) {
        if (section.style.display === 'none') {
            section.style.display = 'block';
            icon.className = 'fas fa-chevron-down float-end';
        } else {
            section.style.display = 'none';
            icon.className = 'fas fa-chevron-right float-end';
        }
    }
}

// Auto-hide alerts e notificar parent se estiver em iframe
$(document).ready(function() {
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Verificar se estamos dentro de um iframe
    if (window.self !== window.top) {
        // Se estamos em um iframe, verificar se houve sucesso no salvamento
        @if(session('success'))
            // Notificar o parent que o perfil foi salvo
            window.parent.postMessage('perfil-salvo', '*');
        @endif
        
        // Ocultar botão "Voltar" se estiver em iframe
        $('a[href="{{ route('telecom-perfis.index') }}"]').hide();
        
        // Modificar formulário para enviar mensagem após salvar
        $('form').on('submit', function() {
            // Interceptar o submit e fazer AJAX
            var form = $(this);
            var formData = form.serialize();
            var formAction = form.attr('action');
            var formMethod = form.find('input[name="_method"]').val() || 'POST';
            
            $.ajax({
                url: formAction,
                type: formMethod === 'PUT' ? 'POST' : formMethod,
                data: formData + '&_method=' + formMethod,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(response) {
                    // Notificar parent que salvou
                    window.parent.postMessage('perfil-salvo', '*');
                    
                    // Mostrar mensagem de sucesso
                    alert('Perfil atualizado com sucesso!');
                },
                error: function(xhr) {
                    // Se houver erro, deixar o formulário ser enviado normalmente
                    form.off('submit');
                    form.submit();
                }
            });
            
            return false; // Prevenir submit normal
        });
    }
});
</script>
@endsection

