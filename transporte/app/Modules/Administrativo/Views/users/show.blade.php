@extends('layouts.app')

@section('title', 'Detalhes do Usuário')

@section('content')
@include('partials.barra-retorno-cadastro', [
    'urlCadastro' => route('home.cadastro', ['painel' => 'usuarios']),
    'tituloBarra' => 'Detalhes do Usuário',
])
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><i class="fas fa-user me-2"></i>Detalhes do Usuário</h4>
                <div>
                    @if(hasPermission('edit_users'))
                    <a href="{{ route('users.edit', $user) }}" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit me-1"></i>Editar
                    </a>
                    @endif
                    <a href="{{ route('home.cadastro', ['painel' => 'usuarios']) }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Retornar
                    </a>
                </div>
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <th width="30%">Nome</th>
                        <td>{{ $user->name }}</td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td>{{ $user->email ?: 'Não informado' }}</td>
                    </tr>
                    <tr>
                        <th>CPF</th>
                        <td>{{ $user->formatted_cpf }}</td>
                    </tr>
                    <tr>
                        <th>Nível de Acesso</th>
                        <td><span class="badge badge-primary">{{ $user->access_level_name }}</span></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>
                            @if($user->status)
                                <span class="badge badge-success">Ativo</span>
                            @else
                                <span class="badge badge-secondary">Inativo</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Criado em</th>
                        <td>{{ optional($user->created_at)->format('d/m/Y H:i') }}</td>
                    </tr>
                    <tr>
                        <th>Atualizado em</th>
                        <td>{{ optional($user->updated_at)->format('d/m/Y H:i') }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
