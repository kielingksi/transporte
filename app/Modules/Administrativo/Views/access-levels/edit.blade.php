@extends('layouts.app')

@section('title', 'Editar Nível de Acesso')

@section('content')
@include('partials.barra-retorno-cadastro', [
    'urlCadastro' => route('home.cadastro', ['painel' => 'niveis']),
    'tituloBarra' => 'Editar Nível de Acesso',
])
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-shield-alt me-2"></i>Editar Nível de Acesso</h4>
            </div>
            <div class="card-body">
                <form action="{{ route('access-levels.update', $accessLevel) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="voltar" value="cadastro">
                    @include('access-levels._form', ['accessLevel' => $accessLevel])
                    <div class="d-flex justify-content-between">
                        <a href="{{ route('home.cadastro', ['painel' => 'niveis']) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Retornar
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Salvar Alterações
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
