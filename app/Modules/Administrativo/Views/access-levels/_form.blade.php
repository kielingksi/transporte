@php
    $selected = old('permissions', $accessLevel->permissions ?? []);
    $idp = $idPrefix ?? '';
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="{{ $idp }}name" class="form-label">Nome do Nível *</label>
        <input type="text" class="form-control @error('name') is-invalid @enderror"
               id="{{ $idp }}name" name="name" value="{{ old('name', $accessLevel->name ?? '') }}" required>
        <small class="form-text text-muted">Use um identificador simples, ex: admin, manager, user</small>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $idp }}sort_order" class="form-label">Ordem de Exibição</label>
        <input type="number" class="form-control @error('sort_order') is-invalid @enderror"
               id="{{ $idp }}sort_order" name="sort_order" value="{{ old('sort_order', $accessLevel->sort_order ?? 0) }}" min="0">
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3">
    <label for="{{ $idp }}description" class="form-label">Descrição</label>
    <textarea class="form-control @error('description') is-invalid @enderror"
              id="{{ $idp }}description" name="description" rows="3">{{ old('description', $accessLevel->description ?? '') }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" id="{{ $idp }}is_active" name="is_active" value="1"
               {{ old('is_active', $accessLevel->is_active ?? true) ? 'checked' : '' }}>
        <label class="form-check-label" for="{{ $idp }}is_active">Nível Ativo</label>
    </div>
</div>

<div class="mb-3">
    <label class="form-label">Permissões do Menu Cadastro</label>
    <div class="card">
        <div class="card-body">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="{{ $idp }}view_cadastro" name="permissions[]" value="view_cadastro"
                       {{ in_array('view_cadastro', $selected) ? 'checked' : '' }}>
                <label class="form-check-label font-weight-bold" for="{{ $idp }}view_cadastro">Visualizar Menu Cadastro</label>
            </div>
            <hr>
            <h6>Usuários</h6>
            <div class="row">
                @foreach([
                    'view_users' => 'Visualizar',
                    'create_users' => 'Criar',
                    'edit_users' => 'Editar',
                    'delete_users' => 'Excluir',
                    'export_users' => 'Exportar',
                ] as $perm => $label)
                <div class="col-md-6">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="{{ $idp }}{{ $perm }}" name="permissions[]" value="{{ $perm }}"
                               {{ in_array($perm, $selected) ? 'checked' : '' }}>
                        <label class="form-check-label" for="{{ $idp }}{{ $perm }}">{{ $label }} Usuários</label>
                    </div>
                </div>
                @endforeach
            </div>
            <hr>
            <h6>Níveis de Acesso</h6>
            <div class="row">
                @foreach([
                    'view_access_levels' => 'Visualizar',
                    'create_access_levels' => 'Criar',
                    'edit_access_levels' => 'Editar',
                    'delete_access_levels' => 'Excluir',
                    'export_access_levels' => 'Exportar',
                ] as $perm => $label)
                <div class="col-md-6">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="{{ $idp }}{{ $perm }}" name="permissions[]" value="{{ $perm }}"
                               {{ in_array($perm, $selected) ? 'checked' : '' }}>
                        <label class="form-check-label" for="{{ $idp }}{{ $perm }}">{{ $label }} Níveis</label>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
