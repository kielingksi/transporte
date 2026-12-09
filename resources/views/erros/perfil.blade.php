@extends('layout')

@section('titulo', ($titulo ?? 'Acesso negado').' · Logística')

@section('conteudo')
    <h1>{{ $titulo ?? 'Acesso negado' }}</h1>
    <p class="lead">{{ $mensagem }}</p>
    <a class="botao" href="{{ route('painel') }}">Voltar ao painel</a>
@endsection
