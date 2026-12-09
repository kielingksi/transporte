@extends('layouts.app')

@section('title', 'Visualizar Perfil')
@section('page-title', 'Visualizar Perfil de Acesso')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-user-shield me-2"></i>{{ $telecomPerfil->nome }} ({{ strtoupper($telecomPerfil->perfil) }})</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5>Informações Básicas</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Perfil:</strong></td>
                                <td><span class="badge badge-primary">{{ strtoupper($telecomPerfil->perfil) }}</span></td>
                            </tr>
                            <tr>
                                <td><strong>Nome:</strong></td>
                                <td>{{ $telecomPerfil->nome }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    @if($telecomPerfil->ativo)
                                        <span class="badge bg-success">
                                            <i class="fas fa-check me-1"></i>Ativo
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            <i class="fas fa-times me-1"></i>Inativo
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Colaboradores:</strong></td>
                                <td><span class="badge bg-primary">{{ $telecomPerfil->colaboradores_count ?? 0 }} colaborador(es)</span></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h5>Datas</h5>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Criado em:</strong></td>
                                <td>{{ $telecomPerfil->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Atualizado em:</strong></td>
                                <td>{{ $telecomPerfil->updated_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if($telecomPerfil->descricao)
                    <div class="row">
                        <div class="col-12">
                            <h5>Descrição</h5>
                            <div class="alert alert-info">
                                {{ $telecomPerfil->descricao }}
                            </div>
                        </div>
                    </div>
                @endif

                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('telecom-perfis.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Voltar
                    </a>
                    <div>
                        <a href="{{ route('telecom-perfis.edit', $telecomPerfil) }}" class="btn btn-warning">
                            <i class="fas fa-edit me-1"></i>Editar
                        </a>
                        <form action="{{ route('telecom-perfis.destroy', $telecomPerfil) }}" method="POST" class="d-inline" 
                              onsubmit="return confirm('Tem certeza que deseja excluir este perfil?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">
                                <i class="fas fa-trash me-1"></i>Excluir
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

