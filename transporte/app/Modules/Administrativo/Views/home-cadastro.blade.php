@extends('layouts.app')

@section('title', 'Home de Cadastro')

@section('content')
@php
    $painel = $painel ?? 'usuarios';
@endphp
<style>
    .home-acesso-rapido .btn {
        margin-bottom: 8px;
    }

    #btn-home-inicial-cadastro {
        background: #2471a3 !important;
        color: #ffffff !important;
        min-height: 34px;
        font-size: 13px;
        font-weight: 700;
    }

    #btn-home-inicial-cadastro:hover,
    #btn-home-inicial-cadastro.ativo {
        background: #1a5276 !important;
    }

    .linha-cabecalho-consulta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
    }

    #titulo-destaque-cadastro-home {
        float: none !important;
        display: block;
        width: auto;
        flex: 1 1 auto;
        min-width: 0;
        margin: 0;
        text-align: left !important;
        font-family: "Source Sans Pro", sans-serif !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        line-height: 1.3;
        padding: 0;
        border: 0;
    }

    html:not(.tema-azul) .card > .card-header.cabecalho-consulta-transportes {
        border-bottom: 1px solid #e4d4ff !important;
    }

    html.tema-azul .card > .card-header.cabecalho-consulta-transportes {
        border-bottom: 1px solid #e9edf7 !important;
    }

    #titulo-destaque-cadastro-home i {
        margin-right: 8px;
    }

    #btn-cadastro-usuarios-home.ativo,
    #btn-cadastro-niveis-home.ativo {
        box-shadow: 0 0 0 2px #ffffff, 0 4px 10px rgba(0, 0, 0, 0.4);
    }

    .painel-cadastro-home {
        padding: 16px;
        font-size: 13px;
    }

    .painel-cadastro-home .table {
        font-size: 12px;
    }
</style>

<div class="row mb-2 align-items-center">
    <div class="col-sm pl-2">
        <h1 class="m-0" style="font-size: 1.5rem;">
            <i class="fas fa-clipboard-list me-2"></i>Home de Cadastro
        </h1>
    </div>
</div>

<div class="row">
    <div class="col-md-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-bolt me-2"></i>Acesso Rápido
                </h3>
            </div>
            <div class="card-body home-acesso-rapido">
                <button type="button" class="btn btn-success btn-sm btn-block {{ $painel === 'usuarios' ? 'ativo' : '' }}" id="btn-cadastro-usuarios-home" title="Consulta de usuários">
                    <i class="fas fa-users me-1"></i>Usuários
                </button>
                <button type="button" class="btn btn-info btn-sm btn-block {{ $painel === 'niveis' ? 'ativo' : '' }}" id="btn-cadastro-niveis-home" title="Consulta de níveis de acesso">
                    <i class="fas fa-shield-alt me-1"></i>Nível de Acesso
                </button>
            </div>
        </div>
    </div>

    <div class="col-md-10">
        <div class="card" id="painel-cadastro-home">
            <div class="card-header cabecalho-consulta-transportes">
                <div class="linha-cabecalho-consulta">
                    <div id="titulo-destaque-cadastro-home">
                        @if($painel === 'niveis')
                            <i class="fas fa-shield-alt"></i>Níveis de Acesso
                        @else
                            <i class="fas fa-users"></i>Cadastro de Usuários
                        @endif
                    </div>
                    <a href="{{ route('home') }}" class="btn btn-sm ativo" id="btn-home-inicial-cadastro" title="Voltar à home inicial">
                        <i class="fas fa-home me-1"></i>Home Inicial
                    </a>
                </div>
            </div>
            <div class="card-body p-0">

                <div id="painel-consulta-usuarios-home" class="painel-cadastro-home {{ $painel === 'niveis' ? 'd-none' : '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-search me-2"></i>Consulta de Usuários</h5>
                        <div>
                            @if(hasPermission('create_users'))
                                <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm" title="Adicionar novo usuário">
                                    <i class="fas fa-user-plus me-1"></i>Novo usuário
                                </a>
                            @endif
                            @if(hasPermission('export_users'))
                                <a href="{{ route('users.export') }}" class="btn btn-info btn-sm js-exportar-arquivo" title="Exportar Usuários" data-titulo="Exportar usuários" data-arquivo="cadastro_de_usuarios.csv" data-tipo="csv" data-method="GET">
                                    <i class="fas fa-download me-1"></i>Exportar
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-3">
                            <div class="card"><div class="card-body text-center py-2">
                                <strong>Total</strong><br><span>{{ $totalUsers }}</span>
                            </div></div>
                        </div>
                        <div class="col-md-3">
                            <div class="card"><div class="card-body text-center py-2">
                                <strong>Administradores</strong><br><span>{{ $adminCount }}</span>
                            </div></div>
                        </div>
                        <div class="col-md-3">
                            <div class="card"><div class="card-body text-center py-2">
                                <strong>Gerentes</strong><br><span>{{ $managerCount }}</span>
                            </div></div>
                        </div>
                        <div class="col-md-3">
                            <div class="card"><div class="card-body text-center py-2">
                                <strong>Usuários</strong><br><span>{{ $userCount }}</span>
                            </div></div>
                        </div>
                    </div>

                    @if($users->count() > 0)
                        <div class="table-responsive mb-4">
                            <table class="table table-hover table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>Email</th>
                                        <th>CPF</th>
                                        <th>Nível de Acesso</th>
                                        <th>Status</th>
                                        <th>Criado em</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($users as $user)
                                        <tr>
                                            <td>{{ $user->name }}</td>
                                            <td>{{ $user->email ?: 'Não informado' }}</td>
                                            <td>{{ $user->formatted_cpf }}</td>
                                            <td><span class="badge badge-primary">{{ $user->access_level_name }}</span></td>
                                            <td>
                                                @if($user->status)
                                                    <span class="badge badge-success">Ativo</span>
                                                @else
                                                    <span class="badge badge-secondary">Inativo</span>
                                                @endif
                                            </td>
                                            <td>{{ optional($user->created_at)->format('d/m/Y H:i') }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    @if(hasPermission('view_users'))
                                                        <a href="{{ route('users.show', $user) }}" class="btn btn-sm btn-outline-info" title="Visualizar"><i class="fas fa-eye"></i></a>
                                                    @endif
                                                    @if(hasPermission('edit_users'))
                                                        <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-warning" title="Editar"><i class="fas fa-edit"></i></a>
                                                    @endif
                                                    @if(hasPermission('delete_users'))
                                                        <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Tem certeza que deseja excluir este usuário?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <input type="hidden" name="voltar" value="cadastro">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Excluir"><i class="fas fa-trash"></i></button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-center">{{ $users->links() }}</div>
                    @else
                        <div class="text-center py-4">
                            <h5>Nenhum usuário encontrado</h5>
                        </div>
                    @endif
                </div>

                <div id="painel-consulta-niveis-home" class="painel-cadastro-home {{ $painel === 'niveis' ? '' : 'd-none' }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0"><i class="fas fa-search me-2"></i>Consulta de Níveis de Acesso</h5>
                        <div>
                            @if(hasPermission('create_access_levels'))
                                <a href="{{ route('access-levels.create') }}" class="btn btn-primary btn-sm" title="Adicionar novo nível">
                                    <i class="fas fa-plus me-1"></i>Novo nível
                                </a>
                            @endif
                            @if(hasPermission('export_access_levels'))
                                <a href="{{ route('access-levels.export') }}" class="btn btn-info btn-sm js-exportar-arquivo" data-titulo="Exportar níveis de acesso" data-arquivo="niveis_de_acesso.csv" data-tipo="csv" data-method="GET">
                                    <i class="fas fa-download me-1"></i>Exportar
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="card"><div class="card-body text-center py-2">
                                <strong>Total</strong><br><span>{{ $totalLevels }}</span>
                            </div></div>
                        </div>
                        <div class="col-md-4">
                            <div class="card"><div class="card-body text-center py-2">
                                <strong>Ativos</strong><br><span>{{ $activeLevels }}</span>
                            </div></div>
                        </div>
                        <div class="col-md-4">
                            <div class="card"><div class="card-body text-center py-2">
                                <strong>Inativos</strong><br><span>{{ $inactiveLevels }}</span>
                            </div></div>
                        </div>
                    </div>

                    @if($accessLevels->count() > 0)
                        <div class="table-responsive mb-4">
                            <table class="table table-hover table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Nome</th>
                                        <th>Descrição</th>
                                        <th>Permissões</th>
                                        <th>Usuários</th>
                                        <th>Status</th>
                                        <th>Ordem</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($accessLevels as $accessLevel)
                                        <tr>
                                            <td><strong>{{ $accessLevel->name }}</strong></td>
                                            <td>{{ \Illuminate\Support\Str::limit($accessLevel->description ?: 'Sem descrição', 50) }}</td>
                                            <td><span class="badge badge-info">{{ count($accessLevel->permissions ?? []) }} permissões</span></td>
                                            <td><span class="badge badge-primary">{{ $accessLevel->users_count }}</span></td>
                                            <td>
                                                @if($accessLevel->is_active)
                                                    <span class="badge badge-success">Ativo</span>
                                                @else
                                                    <span class="badge badge-secondary">Inativo</span>
                                                @endif
                                            </td>
                                            <td>{{ $accessLevel->sort_order }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    @if(hasPermission('view_access_levels'))
                                                        <a href="{{ route('access-levels.show', $accessLevel) }}" class="btn btn-sm btn-outline-info" title="Visualizar"><i class="fas fa-eye"></i></a>
                                                    @endif
                                                    @if(hasPermission('edit_access_levels'))
                                                        <a href="{{ route('access-levels.edit', $accessLevel) }}" class="btn btn-sm btn-outline-warning" title="Editar"><i class="fas fa-edit"></i></a>
                                                    @endif
                                                    @if(hasPermission('delete_access_levels'))
                                                        <form action="{{ route('access-levels.destroy', $accessLevel) }}" method="POST" class="d-inline" onsubmit="return confirm('Tem certeza que deseja excluir este nível de acesso?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <input type="hidden" name="voltar" value="cadastro">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Excluir" {{ !$accessLevel->canBeDeleted() ? 'disabled' : '' }}>
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-center">{{ $accessLevels->links() }}</div>
                    @else
                        <div class="text-center py-4">
                            <h5>Nenhum nível de acesso encontrado</h5>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    function atualizarUrlPainelCadastro(painel) {
        var url = new URL(window.location.href);
        url.searchParams.set('painel', painel);
        window.history.replaceState({}, '', url);
    }

    function mostrarPainelCadastro(painel) {
        var isNiveis = painel === 'niveis';
        $('#painel-consulta-usuarios-home').toggleClass('d-none', isNiveis);
        $('#painel-consulta-niveis-home').toggleClass('d-none', !isNiveis);
        $('#btn-cadastro-usuarios-home').toggleClass('ativo', !isNiveis);
        $('#btn-cadastro-niveis-home').toggleClass('ativo', isNiveis);
        if (isNiveis) {
            $('#titulo-destaque-cadastro-home').html('<i class="fas fa-shield-alt"></i>Níveis de Acesso');
        } else {
            $('#titulo-destaque-cadastro-home').html('<i class="fas fa-users"></i>Cadastro de Usuários');
        }
        atualizarUrlPainelCadastro(painel);
    }

    $('#btn-cadastro-usuarios-home').on('click', function() {
        mostrarPainelCadastro('usuarios');
    });

    $('#btn-cadastro-niveis-home').on('click', function() {
        mostrarPainelCadastro('niveis');
    });
});
</script>
@endsection
