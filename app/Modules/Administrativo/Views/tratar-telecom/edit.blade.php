@php
// Definir funções helper se não existirem
if (!function_exists('hasPermission')) {
    function hasPermission($permission) {
        $user = auth()->user();
        
        if (!$user) {
            return false;
        }

        $accessLevel = \App\Core\Permissions\AccessLevel::where('name', $user->access_level)->first();
        
        if (!$accessLevel) {
            return false;
        }

        return $accessLevel->hasPermission($permission);
    }
}

if (!function_exists('canViewMenu')) {
    function canViewMenu($menu) {
        return hasPermission("view_{$menu}");
    }
}

if (!function_exists('canViewSubmenu')) {
    function canViewSubmenu($submenu) {
        return hasPermission("view_{$submenu}");
    }
}
@endphp

@extends('layouts.app')

@section('title', 'Editar Registro Telecom')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3><i class="fas fa-edit me-2"></i>Editar Registro Telecom</h3>
            <a href="{{ route('tratar-telecom.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Voltar
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('tratar-telecom.update', $tratarTelecom) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tel" class="form-label">Telefone</label>
                                <input type="text" class="form-control @error('tel') is-invalid @enderror" 
                                       id="tel" name="tel" value="{{ old('tel', $tratarTelecom->tel) }}" placeholder="Ex: (11) 99999-9999">
                                @error('tel')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="secao" class="form-label">Seção</label>
                                <input type="text" class="form-control @error('secao') is-invalid @enderror" 
                                       id="secao" name="secao" value="{{ old('secao', $tratarTelecom->secao) }}" placeholder="Ex: Vendas">
                                @error('secao')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="data" class="form-label">Data</label>
                                <input type="date" class="form-control @error('data') is-invalid @enderror" 
                                       id="data" name="data" value="{{ old('data', $tratarTelecom->data?->format('Y-m-d')) }}">
                                @error('data')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="horario" class="form-label">Horário</label>
                                <input type="time" class="form-control @error('horario') is-invalid @enderror" 
                                       id="horario" name="horario" value="{{ old('horario', $tratarTelecom->horario?->format('H:i')) }}">
                                @error('horario')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="origem_destino" class="form-label">Origem/Destino</label>
                                <input type="text" class="form-control @error('origem_destino') is-invalid @enderror" 
                                       id="origem_destino" name="origem_destino" value="{{ old('origem_destino', $tratarTelecom->origem_destino) }}" placeholder="Ex: São Paulo - Rio de Janeiro">
                                @error('origem_destino')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="quantidade" class="form-label">Quantidade</label>
                                <input type="number" class="form-control @error('quantidade') is-invalid @enderror" 
                                       id="quantidade" name="quantidade" value="{{ old('quantidade', $tratarTelecom->quantidade) }}" min="0" placeholder="0">
                                @error('quantidade')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="tarifa" class="form-label">Tarifa</label>
                                <input type="number" class="form-control @error('tarifa') is-invalid @enderror" 
                                       id="tarifa" name="tarifa" value="{{ old('tarifa', $tratarTelecom->tarifa) }}" step="0.01" min="0" placeholder="0.00">
                                @error('tarifa')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="valor" class="form-label">Valor</label>
                                <input type="number" class="form-control @error('valor') is-invalid @enderror" 
                                       id="valor" name="valor" value="{{ old('valor', $tratarTelecom->valor) }}" step="0.01" min="0" placeholder="0.00">
                                @error('valor')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="valor_cobrado" class="form-label">Valor Cobrado</label>
                                <input type="number" class="form-control @error('valor_cobrado') is-invalid @enderror" 
                                       id="valor_cobrado" name="valor_cobrado" value="{{ old('valor_cobrado', $tratarTelecom->valor_cobrado) }}" step="0.01" min="0" placeholder="0.00">
                                @error('valor_cobrado')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="nome" class="form-label">Nome</label>
                                <input type="text" class="form-control @error('nome') is-invalid @enderror" 
                                       id="nome" name="nome" value="{{ old('nome', $tratarTelecom->nome) }}" placeholder="Nome do usuário">
                                @error('nome')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="cc" class="form-label">CC</label>
                                <input type="text" class="form-control @error('cc') is-invalid @enderror" 
                                       id="cc" name="cc" value="{{ old('cc', $tratarTelecom->cc) }}" placeholder="Centro de Custo">
                                @error('cc')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="matricula" class="form-label">Matrícula</label>
                                <input type="text" class="form-control @error('matricula') is-invalid @enderror" 
                                       id="matricula" name="matricula" value="{{ old('matricula', $tratarTelecom->matricula) }}" placeholder="Número da matrícula">
                                @error('matricula')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="sub_secao" class="form-label">Sub-seção</label>
                                <input type="text" class="form-control @error('sub_secao') is-invalid @enderror" 
                                       id="sub_secao" name="sub_secao" value="{{ old('sub_secao', $tratarTelecom->sub_secao) }}" placeholder="Ex: Vendas Internas">
                                @error('sub_secao')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="valor_empresa" class="form-label">Valor Empresa</label>
                                <input type="number" class="form-control @error('valor_empresa') is-invalid @enderror" 
                                       id="valor_empresa" name="valor_empresa" value="{{ old('valor_empresa', $tratarTelecom->valor_empresa) }}" step="0.01" min="0" placeholder="0.00">
                                @error('valor_empresa')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="libera" name="libera" value="1" {{ old('libera', $tratarTelecom->libera) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="libera">
                                        Liberar registro
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i>Atualizar
                                </button>
                                <a href="{{ route('tratar-telecom.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-times me-1"></i>Cancelar
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
