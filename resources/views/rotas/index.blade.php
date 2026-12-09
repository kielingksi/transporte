@extends('layout')

@section('titulo', 'Rotas · Logística')

@section('conteudo')
    <h1>Rotas</h1>
    @if ($podeMontar)
        <p class="lead">Monte a equipe, escolha o veículo e gere a rota. A lista e o mapa acompanham cada entrega.</p>
    @else
        <p class="lead">A lista e o mapa acompanham as rotas em tempo real. Quem monta a equipe e define a rota é a operação.</p>
    @endif
    @if (session('ok'))<div class="aviso">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="erro">{{ $errors->first() }}</div>@endif

    @if ($podeMontar && ($motoristas->isEmpty() || $veiculos->isEmpty()))
        <div class="erro">Para montar uma rota é preciso um motorista ativo e um veículo ativo, cadastrados pelo administrador.</div>
    @elseif ($podeMontar && trim((string) $empresa?->endereco) === '')
        <div class="erro">Cadastre o endereço da empresa. A partida da rota usa esse endereço.</div>
    @elseif ($podeMontar)
        <form class="linha" method="post" action="{{ route('rotas.store') }}">
            @csrf
            <div class="grade">
                <div>
                    <label for="partida_nome">Nome da rota</label>
                    <input id="partida_nome" name="partida_nome" value="{{ old('partida_nome') }}" required>
                </div>
                <div>
                    <label>Partida</label>
                    <div>{{ $empresa->nome }} — {{ $empresa->endereco }}</div>
                </div>
                <div>
                    <label for="motorista_id">Motorista</label>
                    <select id="motorista_id" name="motorista_id" required>
                        @foreach ($motoristas as $motorista)
                            <option value="{{ $motorista->id }}" @selected((string) old('motorista_id') === (string) $motorista->id)>{{ $motorista->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ajudante_id">Ajudante</label>
                    <select id="ajudante_id" name="ajudante_id">
                        <option value="">Sem ajudante</option>
                        @foreach ($ajudantes as $ajudante)
                            <option value="{{ $ajudante->id }}" @selected((string) old('ajudante_id') === (string) $ajudante->id)>{{ $ajudante->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="conferente_id">Conferente</label>
                    <select id="conferente_id" name="conferente_id">
                        <option value="">Sem conferente</option>
                        @foreach ($conferentes as $conferente)
                            <option value="{{ $conferente->id }}" @selected((string) old('conferente_id') === (string) $conferente->id)>{{ $conferente->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="veiculo_id">Veículo</label>
                    <select id="veiculo_id" name="veiculo_id" required>
                        @foreach ($veiculos as $veiculo)
                            <option value="{{ $veiculo->id }}" @selected((string) old('veiculo_id') === (string) $veiculo->id)>{{ $veiculo->descricao() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <h2>Paradas</h2>
            <div id="paradas">
                @php
                    $clientes = old('parada_cliente', ['', '']);
                    $enderecos = old('parada_endereco', ['', '']);
                    $volumes = old('parada_volume', ['', '']);
                    $valores = old('parada_valor', ['', '']);
                    $linhas = max(count($clientes), count($enderecos), count($volumes), count($valores), 1);
                @endphp
                @for ($i = 0; $i < $linhas; $i++)
                    <div class="parada-form">
                        <div>
                            <label>Cliente</label>
                            <input name="parada_cliente[]" value="{{ $clientes[$i] ?? '' }}">
                        </div>
                        <div>
                            <label>Endereço ou coordenadas</label>
                            <input name="parada_endereco[]" value="{{ $enderecos[$i] ?? '' }}">
                        </div>
                        <div>
                            <label>Volume</label>
                            <input name="parada_volume[]" inputmode="decimal" value="{{ $volumes[$i] ?? '' }}">
                        </div>
                        <div>
                            <label>Valor estimado</label>
                            <input name="parada_valor[]" inputmode="decimal" value="{{ $valores[$i] ?? '' }}" placeholder="R$">
                        </div>
                        <button class="secundario" type="button" data-remover>Remover</button>
                    </div>
                @endfor
            </div>
            <p id="carga-previa">Carga: informe o volume e o valor de cada cliente.</p>
            <p>
                <button class="secundario" type="button" id="adicionar-parada">Adicionar parada</button>
                <button type="submit">Gerar rota</button>
            </p>
        </form>
    @endif

    <h2>Acompanhamento</h2>
    <table>
        <thead><tr><th>Rota</th><th>Equipe</th><th>Veículo</th><th>Carga</th><th>Entregas</th><th></th></tr></thead>
        <tbody>
            @forelse ($rotas as $rota)
                <tr data-rota="{{ $rota->id }}">
                    <td>
                        <a href="{{ route('rotas.show', $rota) }}">{{ $rota->nome }}</a>
                        <div>{{ $rota->created_at->format('d/m/Y H:i') }}</div>
                    </td>
                    <td>{{ $rota->equipe() }}</td>
                    <td>{{ $rota->veiculoTexto() }}</td>
                    <td>{{ $rota->textoCarga() }}</td>
                    <td data-contagem>{{ $rota->entregues_count }} entregues · {{ $rota->problemas_count }} com problema · {{ $rota->pendentes_count }} pendentes · {{ $rota->protocolos_count }} paradas</td>
                    <td><a href="{{ route('rotas.show', $rota) }}">Abrir</a></td>
                </tr>
            @empty
                <tr><td colspan="6">Nenhuma rota gerada.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection

@push('scripts')
<script>
const caixa = document.getElementById('paradas');
document.getElementById('adicionar-parada')?.addEventListener('click', () => {
    if (!caixa || caixa.querySelectorAll('.parada-form').length >= 12) return;
    const linha = caixa.querySelector('.parada-form').cloneNode(true);
    linha.querySelectorAll('input').forEach((campo) => { campo.value = ''; });
    caixa.appendChild(linha);
});
caixa?.addEventListener('click', (evento) => {
    if (!evento.target.matches('[data-remover]')) return;
    const linhas = caixa.querySelectorAll('.parada-form');
    if (linhas.length === 1) {
        linhas[0].querySelectorAll('input').forEach((campo) => { campo.value = ''; });
        atualizarCarga();
        return;
    }
    evento.target.closest('.parada-form').remove();
    atualizarCarga();
});
caixa?.addEventListener('input', atualizarCarga);

function numeroCampo(texto) {
    const limpo = String(texto || '').trim().replace(/\s/g, '');
    if (limpo === '') return null;
    const normal = limpo.includes(',') ? limpo.replace(/\./g, '').replace(',', '.') : limpo;
    const valor = Number(normal);
    return Number.isFinite(valor) ? valor : null;
}
function textoVolume(valor) {
    return valor.toLocaleString('pt-BR', { maximumFractionDigits: 3 });
}
function atualizarCarga() {
    const alvo = document.getElementById('carga-previa');
    if (!alvo || !caixa) return;
    let volume = 0;
    let valor = 0;
    let algum = false;
    caixa.querySelectorAll('.parada-form').forEach((linha) => {
        const parteVolume = numeroCampo(linha.querySelector('[name="parada_volume[]"]')?.value);
        const parteValor = numeroCampo(linha.querySelector('[name="parada_valor[]"]')?.value);
        if (parteVolume !== null) { volume += parteVolume; algum = true; }
        if (parteValor !== null) { valor += parteValor; algum = true; }
    });
    if (!algum) {
        alvo.textContent = 'Carga: informe o volume e o valor de cada cliente.';
        return;
    }
    const rotulo = Math.abs(volume - 1) < 0.0005 ? 'volume' : 'volumes';
    alvo.textContent = 'Carga: ' + textoVolume(volume) + ' ' + rotulo + ' · ' + valor.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}
atualizarCarga();

async function atualizarLista() {
    const resposta = await fetch(@json(route('rotas.resumo')), { headers: { 'Accept': 'application/json' } });
    if (!resposta.ok) return;
    const corpo = await resposta.json();
    (corpo.itens || []).forEach((item) => {
        const celula = document.querySelector('[data-rota="' + item.id + '"] [data-contagem]');
        if (!celula) return;
        celula.textContent = item.entregues + ' entregues · ' + item.problemas + ' com problema · ' + item.pendentes + ' pendentes · ' + item.paradas + ' paradas';
    });
}
setInterval(atualizarLista, 4000);
</script>
@endpush
