@extends('layout')

@section('titulo', 'CNH e multas · Logística')

@section('conteudo')
    <h1>CNH e multas</h1>
    <p class="lead">CNH vencida ou sem data entra aqui automaticamente. Multa, exame, pontuação e curso são registrados pela operação e só saem quando houver o relato da resolução.</p>
    @if (session('ok'))<div class="aviso">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="erro">{{ $errors->first() }}</div>@endif

    <h2>CNH</h2>
    <table>
        <thead><tr><th>Motorista</th><th>Situação</th><th></th></tr></thead>
        <tbody>
            @forelse ($alertas as $alerta)
                <tr>
                    <td>{{ $alerta['motorista']->name }}</td>
                    <td><span class="status problema">{{ $alerta['texto'] }}</span></td>
                    <td>O administrador atualiza a data em Colaboradores.</td>
                </tr>
            @empty
                <tr><td colspan="3">Nenhuma CNH vencida ou sem data.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if ($motoristas->isNotEmpty())
        <h2>Registrar situação</h2>
        <form class="linha" method="post" action="{{ route('condutor.store') }}">
            @csrf
            <div class="grade">
                <div>
                    <label for="motorista_id">Motorista</label>
                    <select id="motorista_id" name="motorista_id" required>
                        @foreach ($motoristas as $motorista)
                            <option value="{{ $motorista->id }}" @selected((string) old('motorista_id') === (string) $motorista->id)>{{ $motorista->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tipo">Tipo</label>
                    <select id="tipo" name="tipo" required>
                        @foreach (\App\Support\Catalogo::tiposPendenciaMotorista() as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ocorre_em">Data</label>
                    <input id="ocorre_em" name="ocorre_em" type="date" value="{{ old('ocorre_em') }}">
                </div>
                <div>
                    <label for="descricao">Descrição</label>
                    <input id="descricao" name="descricao" value="{{ old('descricao') }}" required maxlength="255">
                </div>
            </div>
            <p><button type="submit">Registrar</button></p>
        </form>
    @endif

    <h2>Abertas</h2>
    @forelse ($abertas as $pendencia)
        <article class="cartao">
            <strong>{{ $pendencia->motorista->name }}</strong>
            · {{ \App\Support\Catalogo::tiposPendenciaMotorista()[$pendencia->tipo] ?? $pendencia->tipo }}
            <p>{{ $pendencia->descricao }} @if ($pendencia->ocorre_em) · {{ $pendencia->ocorre_em->format('d/m/Y') }} @endif</p>
            <form method="post" action="{{ route('condutor.resolver', $pendencia) }}">
                @csrf
                <label>Como foi resolvida</label>
                <input name="resolucao" required maxlength="255">
                <p><button type="submit">Resolver</button></p>
            </form>
        </article>
    @empty
        <p>Nenhuma pendência aberta de motorista.</p>
    @endforelse

    <h2>Resolvidas</h2>
    <table>
        <thead><tr><th>Motorista</th><th>Tipo</th><th>Resolução</th><th>Quando</th></tr></thead>
        <tbody>
            @forelse ($resolvidas as $pendencia)
                <tr>
                    <td>{{ $pendencia->motorista->name }}</td>
                    <td>{{ \App\Support\Catalogo::tiposPendenciaMotorista()[$pendencia->tipo] ?? $pendencia->tipo }}<div>{{ $pendencia->descricao }}</div></td>
                    <td>{{ $pendencia->resolucao }}</td>
                    <td>{{ $pendencia->resolvido_em?->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Nenhuma pendência resolvida.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
