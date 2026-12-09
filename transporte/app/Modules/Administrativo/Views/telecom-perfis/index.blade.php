@extends('layouts.app')

@section('title', 'Perfis de Acesso Telecom')
@section('page-title', 'Gestão de Perfis de Acesso')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3><i class="fas fa-user-shield me-2"></i>Lista de Perfis de Acesso</h3>
            <div>
                <a href="{{ route('telecom-perfis.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Cadastrar Perfil
                </a>
            </div>
        </div>

        <!-- Contadores -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0" style="border-collapse: collapse;">
                            <tbody>
                                <tr>
                                    <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                        <strong style="font-size: 12px; color: #000000;">Total de Perfis</strong><br>
                                        <span style="font-size: 12px; color: #000000;">{{ $totalPerfis }}</span>
                                    </td>
                                    <td class="text-center border-end" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                        <strong style="font-size: 12px; color: #000000;">Ativos</strong><br>
                                        <span style="font-size: 12px; color: #000000;">{{ $perfisAtivos }}</span>
                                    </td>
                                    <td class="text-center" style="padding: 8px 12px; border: 1px solid #d3d3d3;">
                                        <strong style="font-size: 12px; color: #000000;">Inativos</strong><br>
                                        <span style="font-size: 12px; color: #000000;">{{ $perfisInativos }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body pt-3">
                @if($perfis->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Perfil</th>
                                    <th>Nome</th>
                                    <th>Descrição</th>
                                    <th>Colaboradores</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($perfis as $perfil)
                                    <tr>
                                        <td>
                                            <strong class="badge badge-primary">{{ strtoupper($perfil->perfil) }}</strong>
                                        </td>
                                        <td>{{ $perfil->nome }}</td>
                                        <td>{{ Str::limit($perfil->descricao, 50) }}</td>
                                        <td>
                                            <span class="badge bg-primary">{{ $perfil->colaboradores_count ?? 0 }} colaborador(es)</span>
                                        </td>
                                        <td>
                                            @if($perfil->ativo)
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check me-1"></i>Ativo
                                                </span>
                                            @else
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-times me-1"></i>Inativo
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('telecom-perfis.edit', $perfil) }}" class="btn btn-sm btn-outline-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form action="{{ route('telecom-perfis.toggle-status', $perfil) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="btn btn-sm {{ $perfil->ativo ? 'btn-outline-danger' : 'btn-outline-success' }}" 
                                                            title="{{ $perfil->ativo ? 'Desativar' : 'Ativar' }}">
                                                        <i class="fas fa-{{ $perfil->ativo ? 'ban' : 'check' }}"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fas fa-user-shield fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">Nenhum perfil encontrado</h4>
                    </div>
                @endif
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

