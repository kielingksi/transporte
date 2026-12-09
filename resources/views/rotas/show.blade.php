@extends('layout')

@section('titulo', $rota->nome.' · Logística')

@push('estilos')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        .leaflet-div-icon.pin {
            background: #9a3412;
            color: #fff;
            border-radius: 50%;
            border: 2px solid #fff;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .35);
        }
        .leaflet-div-icon.pin.partida { background: #1e3a8a; }
        .legenda { margin: 8px 0 16px; color: #3d5248; }
        .rastreios { display: grid; gap: 16px; }
        .rastreio { background: #fff; border: 1px solid var(--linha); border-radius: 16px; padding: 20px 22px; }
        .rastreio header { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
        .rastreio .rotulo { margin: 0; font-size: 12px; letter-spacing: .06em; text-transform: uppercase; color: #5c6b63; }
        .rastreio .codigo { display: block; margin-top: 2px; font-size: 22px; letter-spacing: .01em; }
        .rastreio .selo { align-self: center; background: #eef5f1; color: var(--verde-escuro); border-radius: 999px; padding: 4px 10px; font-size: 13px; font-weight: 700; white-space: nowrap; }
        .rastreio .selo.problema { background: #f6d0d0; color: var(--alerta); }
        .rastreio .selo.entregue { background: #d5f0e1; }
        .rastreio .destino { margin: 12px 0 0; }
        .rastreio .destino strong { display: block; }
        .rastreio .miudo { margin: 4px 0 0; color: #5c6b63; font-size: 14px; }
        .linha { list-style: none; margin: 18px 0 0; padding: 0; }
        .passo { position: relative; padding: 0 0 20px 28px; }
        .passo:last-child { padding-bottom: 0; }
        .passo::before { content: ""; position: absolute; left: 5px; top: 14px; bottom: -6px; width: 2px; background: #d7e2db; }
        .passo:last-child::before { display: none; }
        .marca { position: absolute; left: 0; top: 4px; width: 12px; height: 12px; border-radius: 50%; border: 2px solid #1f6b45; background: #fff; }
        .passo.feito .marca, .passo.atual .marca { background: #1f6b45; }
        .passo.atual .marca { box-shadow: 0 0 0 4px #d5f0e1; }
        .passo.futuro .marca { border-color: #b7c4bc; }
        .passo.futuro strong, .passo.futuro .hora { color: #8aa094; }
        .passo.problema .marca { background: #8a2b2b; border-color: #8a2b2b; }
        .passo strong { display: block; }
        .quando { color: #5c6b63; font-size: 14px; }
        .hora { font-weight: 700; font-variant-numeric: tabular-nums; }
    </style>
@endpush

@section('conteudo')
    <a class="voltar" href="{{ route('rotas.index') }}">Voltar às rotas</a>
    <h1>{{ $rota->nome }}</h1>
    <p class="lead">{{ $rota->partida_endereco }} · {{ $rota->trajeto() }} · {{ $rota->created_at->format('d/m/Y H:i') }}</p>
    @if (session('ok'))<div class="aviso">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="erro">{{ $errors->first() }}</div>@endif
    <p>{{ $rota->equipe() }} · {{ $rota->veiculoTexto() }}</p>
    @if ($podeOperar)
        <form class="linha" method="post" action="{{ route('rotas.equipe', $rota) }}">
            @csrf
            <div class="grade">
                <div>
                    <label for="motorista_id">Motorista</label>
                    <select id="motorista_id" name="motorista_id" required>
                        @foreach ($motoristas as $motorista)
                            <option value="{{ $motorista->id }}" @selected($rota->motorista_id === $motorista->id)>{{ $motorista->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ajudante_id">Ajudante</label>
                    <select id="ajudante_id" name="ajudante_id">
                        <option value="">Sem ajudante</option>
                        @foreach ($ajudantes as $ajudante)
                            <option value="{{ $ajudante->id }}" @selected($rota->ajudante_id === $ajudante->id)>{{ $ajudante->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="conferente_id">Conferente</label>
                    <select id="conferente_id" name="conferente_id">
                        <option value="">Sem conferente</option>
                        @foreach ($conferentes as $conferente)
                            <option value="{{ $conferente->id }}" @selected($rota->conferente_id === $conferente->id)>{{ $conferente->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="veiculo_id">Veículo</label>
                    <select id="veiculo_id" name="veiculo_id" required>
                        @foreach ($veiculos as $veiculo)
                            <option value="{{ $veiculo->id }}" @selected($rota->veiculo_id === $veiculo->id)>{{ $veiculo->descricao() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p><button type="submit">Atualizar equipe e veículo</button></p>
        </form>
    @endif
    <div id="mapa"></div>
    <p class="legenda">O pino azul é a partida. Os pinos numerados são as paradas, na ordem da entrega. A linha é o trajeto.</p>
    <p class="lead">{{ $podeOperar ? 'O motorista lança o resultado. Se a parada continuar pendente, a operação registra o resultado nesta rota.' : 'O rastreio de cada entrega atualiza sozinho.' }}</p>
    <p><strong>Carga:</strong> {{ $rota->textoCarga() }}</p>
    @unless ($podeOperar)
        <div class="rastreios">
            @foreach ($rota->protocolos as $protocolo)
                <article class="rastreio" data-rastreio="{{ $protocolo->id }}">
                    <header>
                        <div>
                            <p class="rotulo">ID de rastreamento</p>
                            <strong class="codigo">#{{ $protocolo->codigo }}</strong>
                        </div>
                        <span class="selo {{ $protocolo->classe() }}" data-selo>{{ $protocolo->etapaAtual() }}</span>
                    </header>
                    <p class="destino">
                        <strong>{{ $protocolo->cliente }}</strong>
                        {{ $protocolo->endereco }}
                    </p>
                    <p class="miudo">Parada {{ $protocolo->ordem }}@if ($protocolo->volume !== null) · {{ \App\Support\Catalogo::textoVolume($protocolo->volume) }} {{ \App\Support\Catalogo::rotuloVolume($protocolo->volume) }}@endif @if ($protocolo->valor_estimado !== null) · {{ \App\Support\Catalogo::textoValor($protocolo->valor_estimado) }}@endif</p>
                    <ol class="linha" data-linha>
                        @foreach ($protocolo->linhaDoTempo() as $passo)
                            <li class="passo {{ $passo['estado'] }}">
                                <span class="marca"></span>
                                <div>
                                    <strong>{{ $passo['titulo'] }}</strong>
                                    @if ($passo['data'] !== '')
                                        <div class="quando">{{ $passo['data'] }}</div>
                                    @endif
                                    <div class="hora">{{ $passo['hora'] }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </article>
            @endforeach
        </div>
    @else
    <table>
        <thead><tr><th>Ordem</th><th>Protocolo</th><th>Cliente</th><th>Volume</th><th>Valor estimado</th><th>Situação</th><th>Pendência</th></tr></thead>
        <tbody>
            @foreach ($rota->protocolos as $protocolo)
                <tr>
                    <td>{{ $protocolo->ordem }}</td>
                    <td><a href="{{ route('protocolos.show', $protocolo) }}">{{ $protocolo->codigo }}</a><div>{{ $protocolo->endereco }}</div></td>
                    <td>{{ $protocolo->cliente }}</td>
                    <td>{{ \App\Support\Catalogo::textoVolume($protocolo->volume) }}</td>
                    <td>{{ \App\Support\Catalogo::textoValor($protocolo->valor_estimado) }}</td>
                    <td><span class="status {{ $protocolo->classe() }}" data-status data-id="{{ $protocolo->id }}">{{ $protocolo->situacao() }}</span></td>
                    <td>
                        @if ($protocolo->pendencia)
                            {{ $protocolo->pendencia->resumo() }}
                        @elseif ($protocolo->origem)
                            Reentrega de {{ $protocolo->origem->codigo }}
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">Total da carga</th>
                <th>{{ \App\Support\Catalogo::textoVolume($rota->protocolos->contains(fn ($protocolo) => $protocolo->volume !== null) ? $rota->protocolos->sum(fn ($protocolo) => (float) ($protocolo->volume ?? 0)) : null) }}</th>
                <th>{{ \App\Support\Catalogo::textoValor($rota->protocolos->contains(fn ($protocolo) => $protocolo->valor_estimado !== null) ? $rota->protocolos->sum(fn ($protocolo) => (float) ($protocolo->valor_estimado ?? 0)) : null) }}</th>
                <th colspan="2"></th>
            </tr>
        </tfoot>
    </table>
    @endunless
    @if ($podeOperar && $rota->protocolos->contains(fn ($protocolo) => $protocolo->status === 'pendente'))
        <h2>Lançar paradas pendentes</h2>
        <p class="lead">Estas paradas ainda não têm resultado. O motorista registra, e a operação também pode registrar aqui.</p>
        @foreach ($rota->protocolos as $protocolo)
            @if ($protocolo->status === 'pendente')
                <article class="cartao">
                    <div>
                        <strong>Parada {{ $protocolo->ordem }} · {{ $protocolo->cliente }}</strong>
                        <span class="status pendente">Pendente</span>
                    </div>
                    <p>{{ $protocolo->codigo }} · {{ $protocolo->endereco }}</p>
                    @include('lancamentos.formulario', [
                        'acao' => route('rotas.lancar', $rota),
                        'protocolo' => $protocolo->id,
                        'ocorrencias' => $ocorrencias,
                    ])
                </article>
            @endif
        @endforeach
    @endif
    @if ($podeOperar)
        <form class="no-print" method="post" action="{{ route('rotas.excluir', $rota) }}" onsubmit="return confirm('Excluir esta rota e os protocolos?')">
            @csrf
            <p><button class="perigo" type="submit">Excluir rota</button></p>
        </form>
    @endif
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const dados = @json($mapa);
const centro = dados.partida && dados.partida.lat !== null
    ? [dados.partida.lat, dados.partida.lon]
    : [dados.centro.lat, dados.centro.lon];
const mapa = L.map('mapa').setView(centro, 13);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap'
}).addTo(mapa);

function escapar(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (caractere) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[caractere]);
}

function marcador(lat, lon, texto, classe) {
    return L.marker([lat, lon], {
        icon: L.divIcon({
            className: 'leaflet-div-icon pin ' + classe,
            html: texto,
            iconSize: [28, 28],
            iconAnchor: [14, 14]
        })
    });
}

const grupo = L.featureGroup();
if (dados.partida && dados.partida.lat !== null) {
    marcador(dados.partida.lat, dados.partida.lon, 'P', 'partida')
        .bindPopup('<strong>Partida</strong><br>' + escapar(dados.partida.nome) + '<br>' + escapar(dados.partida.endereco))
        .addTo(grupo);
}
(dados.paradas || []).forEach((parada) => {
    marcador(parada.lat, parada.lon, String(parada.ordem), 'parada')
        .bindPopup('<strong>Parada ' + escapar(parada.ordem) + '</strong><br>' + escapar(parada.protocolo) + '<br>' + escapar(parada.cliente) + '<br>' + escapar(parada.endereco))
        .addTo(grupo);
});
grupo.addTo(mapa);

if (dados.geometry) {
    const linha = L.geoJSON(dados.geometry, { style: { color: '#9a3412', weight: 5 } }).addTo(mapa);
    mapa.fitBounds(linha.getBounds(), { padding: [24, 24] });
} else if (grupo.getLayers().length) {
    mapa.fitBounds(grupo.getBounds().pad(0.25));
}

async function acompanhar() {
    const resposta = await fetch(@json(route('rotas.status', $rota)), { headers: { 'Accept': 'application/json' } });
    if (!resposta.ok) return;
    const corpo = await resposta.json();
    (corpo.itens || []).forEach((item) => {
        const alvo = document.querySelector('[data-status][data-id="' + item.id + '"]');
        if (alvo) {
            alvo.textContent = item.situacao;
            alvo.className = 'status ' + item.classe;
        }
        const cartao = document.querySelector('[data-rastreio="' + item.id + '"]');
        if (!cartao || !item.linha) return;
        const selo = cartao.querySelector('[data-selo]');
        if (selo) {
            selo.textContent = item.etapa || '';
            selo.className = 'selo ' + item.classe;
        }
        const linha = cartao.querySelector('[data-linha]');
        if (!linha) return;
        linha.innerHTML = item.linha.map((passo) => {
            const data = passo.data ? '<div class="quando">' + escapar(passo.data) + '</div>' : '';
            return '<li class="passo ' + escapar(passo.estado) + '"><span class="marca"></span><div><strong>'
                + escapar(passo.titulo) + '</strong>' + data + '<div class="hora">' + escapar(passo.hora) + '</div></div></li>';
        }).join('');
    });
}
setInterval(acompanhar, 4000);
</script>
@endpush
