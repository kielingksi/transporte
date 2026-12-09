@extends('layout')

@section('titulo', 'Empresas · Logística')

@section('conteudo')
    <a class="voltar" href="{{ route('painel') }}">Voltar ao painel</a>
    <h1>Empresas</h1>
    <p class="lead">Cada empresa é um cliente da plataforma. Os dados operacionais ficam isolados pelo cadastro.</p>
    @if (session('ok'))<div class="aviso">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="erro">{{ $errors->first() }}</div>@endif
    <form class="linha" method="post" action="{{ route('empresas.store') }}">
        @csrf
        <div class="grade">
            <div>
                <label for="nome">Nome</label>
                <input id="nome" name="nome" value="{{ old('nome') }}" required>
            </div>
            <div>
                <label for="documento">Documento</label>
                <input id="documento" name="documento" value="{{ old('documento') }}">
            </div>
            <div>
                <label for="endereco">Endereço</label>
                <input id="endereco" name="endereco" value="{{ old('endereco') }}" required placeholder="Rua, número, cidade/UF">
            </div>
        </div>
        <p><button type="submit">Cadastrar empresa</button></p>
    </form>
    <table>
        <thead><tr><th>Nome</th><th>Documento</th><th>Endereço</th><th>Situação</th><th></th></tr></thead>
        <tbody>
            @forelse ($empresas as $empresa)
                <tr>
                    <td>{{ $empresa->nome }}</td>
                    <td>{{ $empresa->documento ?: '—' }}</td>
                    <td>
                        <form id="empresa-{{ $empresa->id }}" method="post" action="{{ route('empresas.update', $empresa) }}">
                            @csrf
                            <input name="endereco" value="{{ $empresa->endereco }}" required>
                        </form>
                    </td>
                    <td>{{ $empresa->ativa ? 'Ativa' : 'Desativada' }}</td>
                    <td>
                        <button type="submit" form="empresa-{{ $empresa->id }}">Salvar</button>
                        <form method="post" action="{{ route('empresas.situacao', $empresa) }}">
                            @csrf
                            <button class="secundario" type="submit">{{ $empresa->ativa ? 'Desativar' : 'Ativar' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Nenhuma empresa cadastrada.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
