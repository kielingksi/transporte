@extends('layout')

@section('titulo', 'Painel · Logística')

@section('conteudo')
    <h1>Painel</h1>
    <p class="lead">O que este perfil pode abrir agora.</p>
    @if ($modulos === [])
        <div class="aviso">Sua conta de motorista entra no sistema. O lançamento das entregas do dia entra no próximo passo, já separado por empresa.</div>
    @endif
    <div class="modulos">
        @foreach ($modulos as $modulo)
            <a href="{{ route($modulo['rota']) }}">
                <strong>{{ $modulo['titulo'] }}</strong>
                <span>{{ $modulo['texto'] }}</span>
            </a>
        @endforeach
    </div>
@endsection
