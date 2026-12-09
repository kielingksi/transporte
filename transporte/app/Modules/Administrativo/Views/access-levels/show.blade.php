@extends('layouts.app')

@section('title', 'Detalhes do Nível de Acesso')

@section('content')
@include('partials.barra-retorno-cadastro', [
    'urlCadastro' => route('home.cadastro', ['painel' => 'niveis']),
    'tituloBarra' => 'Detalhes do Nível',
])
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="fas fa-shield-alt me-2"></i>Detalhes do Nível</h4>
                <div>
                    @if(hasPermission('edit_access_levels'))
                    <a href="{{ route('access-levels.edit', $accessLevel) }}" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit me-1"></i>Editar
                    </a>
                    @endif
                    <a href="{{ route('home.cadastro', ['painel' => 'niveis']) }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Retornar
                    </a>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <th width="30%">Nome</th>
                        <td>{{ $accessLevel->name }}</td>
                    </tr>
                    <tr>
                        <th>Descrição</th>
                        <td>{{ $accessLevel->description ?: 'Sem descrição' }}</td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>
                            @if($accessLevel->is_active)
                                <span class="badge badge-success">Ativo</span>
                            @else
                                <span class="badge badge-secondary">Inativo</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Ordem</th>
                        <td>{{ $accessLevel->sort_order }}</td>
                    </tr>
                    <tr>
                        <th>Usuários vinculados</th>
                        <td>{{ $accessLevel->users_count }}</td>
                    </tr>
                    <tr>
                        <th>Permissões</th>
                        <td>{{ $accessLevel->formatted_permissions }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
