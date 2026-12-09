@extends('layout')

@section('titulo', $protocolo->codigo.' · Logística')

@section('conteudo')
    <div class="no-print">
        <a class="voltar" href="{{ route('rotas.show', $protocolo->rota) }}">Voltar para a rota</a>
        <p><button type="button" onclick="window.print()">Imprimir</button></p>
    </div>
    <article class="cartao">
        <p class="lead">Logística · {{ $protocolo->rota->nome }}</p>
        <h1>Protocolo de entrega</h1>
        <p><strong>{{ $protocolo->codigo }}</strong></p>
        <table>
            <tbody>
                <tr><th>Cliente</th><td>{{ $protocolo->cliente }}</td></tr>
                <tr><th>Volume</th><td>{{ \App\Support\Catalogo::textoVolume($protocolo->volume) }}</td></tr>
                <tr><th>Valor estimado</th><td>{{ \App\Support\Catalogo::textoValor($protocolo->valor_estimado) }}</td></tr>
                <tr><th>Endereço</th><td>{{ $protocolo->endereco }}</td></tr>
                <tr><th>Coordenadas</th><td>{{ number_format($protocolo->latitude, 6, '.', '') }}, {{ number_format($protocolo->longitude, 6, '.', '') }}</td></tr>
                <tr><th>Ordem na rota</th><td>Parada {{ $protocolo->ordem }}</td></tr>
                <tr><th>Partida</th><td>{{ $protocolo->rota->nome }} — {{ $protocolo->rota->partida_endereco }}</td></tr>
                <tr><th>Trajeto</th><td>{{ $protocolo->rota->trajeto() }}</td></tr>
                <tr><th>Emitido em</th><td>{{ $protocolo->created_at->format('d/m/Y H:i') }}</td></tr>
                <tr><th>Equipe</th><td>{{ $protocolo->rota->equipe() }}</td></tr>
                <tr><th>Veículo</th><td>{{ $protocolo->rota->veiculoTexto() }}</td></tr>
                <tr><th>Situação</th><td>{{ $protocolo->situacao(false) }}</td></tr>
                @if ($protocolo->status !== 'pendente')
                    <tr><th>Registrado em</th><td>{{ $protocolo->entregue_em?->format('d/m/Y H:i') }}</td></tr>
                @endif
                @if (trim((string) $protocolo->observacao) !== '')
                    <tr><th>Observação</th><td>{{ $protocolo->observacao }}</td></tr>
                @endif
                @if ($protocolo->origem)
                    <tr><th>Reentrega de</th><td><a href="{{ route('protocolos.show', $protocolo->origem) }}">{{ $protocolo->origem->codigo }}</a></td></tr>
                @endif
                @if ($protocolo->pendencia)
                    <tr>
                        <th>Pendência</th>
                        <td>
                            {{ $protocolo->pendencia->resumo() }}
                            @if ($protocolo->pendencia->resolvido_em)
                                em {{ $protocolo->pendencia->resolvido_em->format('d/m/Y H:i') }}
                            @endif
                            @if ($protocolo->pendencia->observacao)
                                — {{ $protocolo->pendencia->observacao }}
                            @endif
                            @if ($protocolo->pendencia->retirada() !== '')
                                <br>{{ $protocolo->pendencia->retirada() }}
                            @endif
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
        <section>
            <p>Declaro que recebi a entrega descrita neste protocolo.</p>
            <p>Recebido por</p>
            <p>Documento</p>
            <p>Assinatura</p>
            <p>Data e hora do recebimento</p>
            <p>Observação</p>
        </section>
    </article>
    @if ($irmas->count() > 1)
        <nav class="no-print">
            <strong>Protocolos desta rota</strong>
            <ul>
                @foreach ($irmas as $irma)
                    <li><a href="{{ route('protocolos.show', $irma) }}">{{ $irma->codigo }}</a> — parada {{ $irma->ordem }}, {{ $irma->cliente }}</li>
                @endforeach
            </ul>
        </nav>
    @endif
@endsection
