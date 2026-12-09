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

@section('title', 'Visualizar Registro Telecom')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3><i class="fas fa-eye me-2"></i>Visualizar Registro Telecom</h3>
            <div class="d-flex gap-2">
                @if(hasPermission('edit_tratar_telecom'))
                <a href="{{ route('tratar-telecom.edit', $tratarTelecom) }}" class="btn btn-warning">
                    <i class="fas fa-edit me-1"></i>Editar
                </a>
                @endif
                <a href="{{ route('tratar-telecom.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-1"></i>Voltar
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-info-circle me-2"></i>Detalhes do Registro</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tbody>
                                <tr>
                                    <th width="30%">ID:</th>
                                    <td>{{ $tratarTelecom->id }}</td>
                                </tr>
                                <tr>
                                    <th>Telefone:</th>
                                    <td>{{ $tratarTelecom->tel ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Seção:</th>
                                    <td>{{ $tratarTelecom->secao ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Data:</th>
                                    <td>{{ $tratarTelecom->data ? $tratarTelecom->data->format('d/m/Y') : '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Horário:</th>
                                    <td>{{ $tratarTelecom->horario ? $tratarTelecom->horario->format('H:i') : '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Origem/Destino:</th>
                                    <td>{{ $tratarTelecom->origem_destino ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Quantidade:</th>
                                    <td>{{ $tratarTelecom->quantidade ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Tarifa:</th>
                                    <td>R$ {{ $tratarTelecom->tarifa ? number_format($tratarTelecom->tarifa, 2, ',', '.') : '0,00' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <table class="table table-bordered">
                            <tbody>
                                <tr>
                                    <th width="30%">Valor:</th>
                                    <td>R$ {{ $tratarTelecom->valor ? number_format($tratarTelecom->valor, 2, ',', '.') : '0,00' }}</td>
                                </tr>
                                <tr>
                                    <th>Valor Cobrado:</th>
                                    <td>R$ {{ $tratarTelecom->valor_cobrado ? number_format($tratarTelecom->valor_cobrado, 2, ',', '.') : '0,00' }}</td>
                                </tr>
                                <tr>
                                    <th>Nome:</th>
                                    <td>{{ $tratarTelecom->nome ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>CC:</th>
                                    <td>{{ $tratarTelecom->cc ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Matrícula:</th>
                                    <td>{{ $tratarTelecom->matricula ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Sub-seção:</th>
                                    <td>{{ $tratarTelecom->sub_secao ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Valor Empresa:</th>
                                    <td>R$ {{ $tratarTelecom->valor_empresa ? number_format($tratarTelecom->valor_empresa, 2, ',', '.') : '0,00' }}</td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        @if($tratarTelecom->libera)
                                            <span class="badge bg-success">Liberado</span>
                                        @else
                                            <span class="badge bg-warning">Pendente</span>
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <hr>

                <div class="row">
                    <div class="col-md-6">
                        <h6><i class="fas fa-user-plus me-2"></i>Informações de Criação</h6>
                        <table class="table table-sm">
                            <tbody>
                                <tr>
                                    <th width="40%">Criado por:</th>
                                    <td>{{ $tratarTelecom->created_by ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Criado em:</th>
                                    <td>{{ $tratarTelecom->created_at ? $tratarTelecom->created_at->format('d/m/Y H:i:s') : '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <h6><i class="fas fa-user-edit me-2"></i>Informações de Atualização</h6>
                        <table class="table table-sm">
                            <tbody>
                                <tr>
                                    <th width="40%">Atualizado por:</th>
                                    <td>{{ $tratarTelecom->updated_by ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <th>Atualizado em:</th>
                                    <td>{{ $tratarTelecom->updated_at ? $tratarTelecom->updated_at->format('d/m/Y H:i:s') : '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
