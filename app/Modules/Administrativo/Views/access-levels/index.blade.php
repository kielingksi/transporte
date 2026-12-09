@extends('layouts.app')

@section('title', 'Níveis de Acesso')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3><i class="fas fa-shield-alt me-2"></i>Níveis de Acesso</h3>
            <div>
                @if(hasPermission('create_access_levels'))
                <a href="{{ route('access-levels.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i>Novo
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
                <div class="card"><div class="card-body text-center">
                    <strong>Total</strong><br><span>{{ $totalLevels }}</span>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card"><div class="card-body text-center">
                    <strong>Ativos</strong><br><span>{{ $activeLevels }}</span>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card"><div class="card-body text-center">
                    <strong>Inativos</strong><br><span>{{ $inactiveLevels }}</span>
                </div></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                @if($accessLevels->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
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
                                        <td>
                                            <span class="badge badge-info">
                                                {{ count($accessLevel->permissions ?? []) }} permissões
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-primary">{{ $accessLevel->users_count }}</span>
                                        </td>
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
                                                <a href="{{ route('access-levels.show', $accessLevel) }}" class="btn btn-sm btn-outline-info" title="Visualizar">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('edit_access_levels'))
                                                <a href="{{ route('access-levels.edit', $accessLevel) }}" class="btn btn-sm btn-outline-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @endif
                                                @if(hasPermission('delete_access_levels'))
                                                <form action="{{ route('access-levels.destroy', $accessLevel) }}" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Tem certeza que deseja excluir este nível de acesso?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Excluir"
                                                            {{ !$accessLevel->canBeDeleted() ? 'disabled' : '' }}>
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
                    <div class="text-center py-5">
                        <h4>Nenhum nível de acesso encontrado</h4>
                        @if(hasPermission('create_access_levels'))
                        <a href="{{ route('access-levels.create') }}" class="btn btn-primary mt-2">
                            <i class="fas fa-plus me-1"></i>Criar primeiro nível
                        </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
