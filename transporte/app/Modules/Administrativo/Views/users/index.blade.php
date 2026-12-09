@extends('layouts.app')

@section('title', 'Usuários')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3><i class="fas fa-users me-2"></i>Lista de Usuários</h3>
            <div>
                @if(hasPermission('create_users'))
                <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm" title="Adicionar Usuário">
                    <i class="fas fa-user-plus me-1"></i>Novo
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
                <div class="card"><div class="card-body text-center">
                    <strong>Total</strong><br><span>{{ $totalUsers }}</span>
                </div></div>
            </div>
            <div class="col-md-3">
                <div class="card"><div class="card-body text-center">
                    <strong>Administradores</strong><br><span>{{ $adminCount }}</span>
                </div></div>
            </div>
            <div class="col-md-3">
                <div class="card"><div class="card-body text-center">
                    <strong>Gerentes</strong><br><span>{{ $managerCount }}</span>
                </div></div>
            </div>
            <div class="col-md-3">
                <div class="card"><div class="card-body text-center">
                    <strong>Usuários</strong><br><span>{{ $userCount }}</span>
                </div></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                @if($users->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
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
                                        <td>
                                            <span class="badge badge-primary">{{ $user->access_level_name }}</span>
                                        </td>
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
                                                <a href="{{ route('users.show', $user) }}" class="btn btn-sm btn-outline-info" title="Visualizar">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('edit_users'))
                                                <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('delete_users'))
                                                <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Tem certeza que deseja excluir este usuário?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Excluir">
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
                    <div class="d-flex justify-content-center">{{ $users->links() }}</div>
                @else
                    <div class="text-center py-5">
                        <h4>Nenhum usuário encontrado</h4>
                        @if(hasPermission('create_users'))
                        <a href="{{ route('users.create') }}" class="btn btn-primary mt-2">
                            <i class="fas fa-user-plus me-1"></i>Criar primeiro usuário
                        </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
