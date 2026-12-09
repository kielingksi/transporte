@extends('layout')

@section('titulo', 'Minhas entregas · Logística')

@section('conteudo')
    <div class="minhas">
    <h1>Minhas entregas</h1>
    <p class="lead">{{ ucfirst($resumo['mes']) }}: quantidade, resultado e tempo médio. O lançamento de hoje fica separado do histórico das rotas.</p>
    @if (session('ok'))<div class="aviso" id="aviso">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="erro">{{ $errors->first() }}</div>@endif
    @if ($alertas !== [] || $pendencias->isNotEmpty())
        <div class="erro">Há pendência de CNH ou de outra situação no seu cadastro. A operação acompanha isso em CNH e multas. O lançamento continua disponível.</div>
    @endif

    <div class="resumo">
        <div class="stat"><span>No mês</span><strong>{{ $resumo['total'] }}</strong></div>
        <div class="stat"><span>Entregues</span><strong>{{ $resumo['entregues'] }}</strong>@if ($resumo['avarias'] > 0)<small>{{ $resumo['avarias'] }} com avaria</small>@endif</div>
        <div class="stat"><span>Não entregues</span><strong>{{ $resumo['nao_entregues'] }}</strong></div>
        <div class="stat"><span>Pendentes</span><strong>{{ $resumo['pendentes'] }}</strong></div>
        <div class="stat"><span>Tempo médio</span><strong class="tempo">{{ $resumo['tempo_medio'] }}</strong></div>
    </div>
    <p class="nota">O tempo médio é o intervalo entre o registro da entrega e a parada anterior. Na primeira parada da rota, a conta começa quando a rota foi criada.</p>

    <section class="bloco">
        <h2>Para lançar hoje</h2>
        <p class="nota">Somente as paradas de hoje que ainda não foram lançadas.</p>
    <section id="entregas">
        @forelse ($entregas as $entrega)
            <article class="cartao" data-id="{{ $entrega->id }}">
                <div>
                    <strong>Rota {{ $entrega->rota_id }} · parada {{ $entrega->ordem }} · {{ $entrega->cliente }}</strong>
                    <span class="status {{ $entrega->classe() }}" data-status>{{ $entrega->situacao() }}</span>
                </div>
                <p>{{ $entrega->codigo }} · {{ $entrega->endereco }} @if ($entrega->rota?->veiculo) · {{ $entrega->rota->veiculo->descricao() }} @endif</p>
                @include('lancamentos.formulario', [
                    'acao' => route('lancamentos.store'),
                    'protocolo' => $entrega->id,
                    'ocorrencias' => $ocorrencias,
                ])
            </article>
        @empty
            <p class="vazio" data-vazio>Nenhuma entrega atribuída a você para hoje.</p>
        @endforelse
    </section>
    </section>

    @if ($atrasadas->isNotEmpty())
        <section class="bloco">
            <h2>Ainda sem lançamento</h2>
            <p class="nota">Paradas de outros dias que continuam pendentes. O resultado é seu. A operação também pode registrar se você não conseguir.</p>
            @foreach ($atrasadas as $entrega)
                <article class="cartao">
                    <div>
                        <strong>{{ $entrega->rota?->nome ?: 'Rota '.$entrega->rota_id }} · parada {{ $entrega->ordem }} · {{ $entrega->cliente }}</strong>
                        <span class="status pendente">Pendente</span>
                    </div>
                    <p>{{ $entrega->codigo }} · {{ $entrega->endereco }} · {{ $entrega->rota?->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                    @include('lancamentos.formulario', [
                        'acao' => route('lancamentos.store'),
                        'protocolo' => $entrega->id,
                        'ocorrencias' => $ocorrencias,
                    ])
                </article>
            @endforeach
        </section>
    @endif

    <section class="bloco">
        <h2>Histórico de {{ $resumo['mes'] }}</h2>
        <p class="nota">Cada linha é uma rota. Abra para ver as paradas e o tempo de cada uma.</p>
        @if ($resumo['rotas'] === [])
            <p class="vazio">Nenhuma rota neste mês.</p>
        @else
            <div class="rotas">
                @foreach ($resumo['rotas'] as $item)
                    <a class="rota" href="{{ route('lancamentos.rota', $item['id']) }}">
                        <span class="dados">
                            <strong>{{ $item['nome'] }}</strong>
                            <span>{{ $item['quando'] }} · {{ $item['veiculo'] }}</span>
                            <span>{{ $item['paradas'] }} {{ $item['paradas'] === 1 ? 'parada' : 'paradas' }} · {{ $item['entregues'] }} {{ $item['entregues'] === 1 ? 'entregue' : 'entregues' }} · {{ $item['nao_entregues'] }} {{ $item['nao_entregues'] === 1 ? 'não entregue' : 'não entregues' }} · {{ $item['pendentes'] }} {{ $item['pendentes'] === 1 ? 'pendente' : 'pendentes' }}</span>
                            <span>Tempo médio {{ $item['tempo'] }}</span>
                        </span>
                        <em>{{ $item['pendentes'] > 0 ? 'Registrar' : 'Ver detalhes' }}</em>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
    </div>
@endsection

@push('estilos')
<style>
    .minhas h2 { margin: 0 0 6px; font-size: 16px; font-weight: 600; }
    .minhas .bloco { margin-top: 18px; background: #fff; border: 1px solid #e4e7ec; border-radius: 16px; padding: 18px 18px 8px; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
    .minhas .bloco .cartao { box-shadow: none; }
    .minhas .vazio { margin: 8px 0 14px; padding: 14px 16px; border-radius: 12px; background: #f9fafb; color: #475467; }
    .minhas .resumo { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 8px; }
    .minhas a.rota { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 10px; padding: 14px 16px; border: 1px solid #e4e7ec; border-radius: 12px; color: inherit; text-decoration: none; background: #fff; }
    .minhas a.rota:hover { border-color: #9a3412; }
    .minhas a.rota .dados { display: grid; gap: 2px; }
    .minhas a.rota strong { font-size: 15px; }
    .minhas a.rota .dados span { color: #667085; font-size: 13px; }
    .minhas a.rota em { flex: none; font-style: normal; font-size: 13px; font-weight: 600; color: #9a3412; }
    .minhas .stat { background: #fff; border: 1px solid #e4e7ec; border-radius: 16px; padding: 14px 18px; min-width: 140px; flex: 1; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
    .minhas .stat span { display: block; font-size: 13px; font-weight: 500; color: #667085; }
    .minhas .stat strong { display: block; margin-top: 4px; font-size: 22px; line-height: 1.2; }
    .minhas .stat strong.tempo { font-size: 18px; }
    .minhas .stat small, .minhas .nota, .minhas .codigo { color: #667085; font-size: 13px; }
    .minhas .stat small { display: block; margin-top: 4px; }
    .minhas .nota { margin: 0 0 4px; }
    .minhas .rolagem { overflow-x: auto; margin-bottom: 8px; }
    .conteudo .minhas .rolagem table { min-width: 640px; }
    .dark .minhas .bloco, .dark .minhas a.rota { background: #101828; border-color: #1d2939; }
    .dark .minhas .vazio { background: #1d2939; color: #d0d5dd; }
    .dark .minhas .stat { background: #101828; border-color: #1d2939; }
    .dark .minhas .stat span, .dark .minhas .stat small, .dark .minhas .nota, .dark .minhas .codigo, .dark .minhas a.rota .dados span { color: #98a2b3; }
</style>
@endpush

@push('scripts')
<script>
const lista = document.getElementById('entregas');
const opcoes = @json(collect($ocorrencias)->map(fn ($regra, $chave) => ['valor' => $chave, 'rotulo' => $regra['rotulo']])->values());
const token = @json(csrf_token());
const destino = @json(route('lancamentos.store'));

function escapar(valor) {
    return String(valor).replace(/[&<>"']/g, (caractere) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[caractere]);
}

function desenhar(item) {
    const artigo = document.createElement('article');
    artigo.className = 'cartao';
    artigo.dataset.id = item.id;
    const opcoesHtml = opcoes.map((opcao) => '<option value="' + escapar(opcao.valor) + '">' + escapar(opcao.rotulo) + '</option>').join('');
    const veiculo = item.veiculo ? ' · ' + escapar(item.veiculo) : '';
    artigo.innerHTML = '<div><strong>Rota ' + item.rota_id + ' · parada ' + item.ordem + ' · ' + escapar(item.cliente) + '</strong> '
        + '<span class="status ' + escapar(item.classe) + '" data-status>' + escapar(item.situacao) + '</span></div>'
        + '<p>' + escapar(item.protocolo) + ' · ' + escapar(item.endereco) + veiculo + '</p>'
        + '<form method="post" action="' + destino + '">'
        + '<input type="hidden" name="_token" value="' + token + '">'
        + '<input type="hidden" name="protocolo_id" value="' + item.id + '">'
        + '<div class="grade"><div><label>Resultado</label><select name="ocorrencia" required>' + opcoesHtml + '</select></div>'
        + '<div><label>Quem recebeu</label><input name="recebido_por" maxlength="120"></div>'
        + '<div><label>Observação</label><textarea name="observacao" maxlength="255"></textarea></div></div>'
        + '<p><button type="submit">Registrar</button></p></form>';
    return artigo;
}

async function atualizar() {
    const resposta = await fetch(@json(route('lancamentos.status')), { headers: { 'Accept': 'application/json' } });
    if (!resposta.ok) return;
    const corpo = await resposta.json();
    const ids = new Set((corpo.itens || []).map((item) => String(item.id)));
    lista.querySelectorAll('[data-id]').forEach((artigo) => {
        if (!ids.has(artigo.dataset.id)) artigo.remove();
    });
    (corpo.itens || []).forEach((item) => {
        const existente = lista.querySelector('[data-id="' + item.id + '"]');
        if (existente) {
            const status = existente.querySelector('[data-status]');
            if (status) {
                status.textContent = item.situacao;
                status.className = 'status ' + item.classe;
            }
            return;
        }
        lista.appendChild(desenhar(item));
    });
    const vazio = lista.querySelector('[data-vazio]');
    if (lista.querySelector('[data-id]')) {
        vazio?.remove();
    } else if (!vazio) {
        const aviso = document.createElement('p');
        aviso.dataset.vazio = '';
        aviso.className = 'vazio';
        aviso.textContent = 'Nenhuma entrega atribuída a você para hoje.';
        lista.appendChild(aviso);
    }
}
setInterval(atualizar, 4000);
</script>
@endpush
