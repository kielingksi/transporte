@extends('layout')

@section('titulo', $rota['nome'].' · Minhas entregas')

@section('conteudo')
    <div class="minhas">
        <a class="voltar" href="{{ route('lancamentos.index') }}">Voltar para Minhas entregas</a>
        @if (session('ok'))<div class="aviso">{{ session('ok') }}</div>@endif
        @if ($errors->any())<div class="erro">{{ $errors->first() }}</div>@endif
        <h1>{{ $rota['nome'] }}</h1>
        <p class="lead">{{ $rota['quando'] }} · {{ $rota['partida'] }}</p>
        <p class="nota">{{ $rota['equipe'] }} · {{ $rota['veiculo'] }} · {{ $rota['trajeto'] }}</p>
        <p class="nota">Carga: {{ $rota['carga'] }}</p>

        <div class="resumo">
            <div class="stat"><span>Paradas</span><strong>{{ $rota['total'] }}</strong></div>
            <div class="stat"><span>Entregues</span><strong>{{ $rota['entregues'] }}</strong></div>
            <div class="stat"><span>Não entregues</span><strong>{{ $rota['nao_entregues'] }}</strong></div>
            <div class="stat"><span>Pendentes</span><strong>{{ $rota['pendentes'] }}</strong></div>
            <div class="stat"><span>Tempo médio</span><strong class="tempo">{{ $rota['tempo_medio'] }}</strong></div>
        </div>

        <section class="bloco">
            <h2>Paradas desta rota</h2>
            @foreach ($rota['paradas'] as $parada)
                <article class="parada">
                    <header>
                        <strong>Parada {{ $parada['ordem'] }} · {{ $parada['cliente'] }}</strong>
                        <span class="status {{ $parada['classe'] }}">{{ $parada['resultado'] }}</span>
                    </header>
                    <p>{{ $parada['codigo'] }} · {{ $parada['endereco'] }}</p>
                    <p class="nota">
                        {{ $parada['quando'] }} · tempo {{ $parada['tempo'] }}
                        @if ($parada['volume']) · {{ $parada['volume'] }} @endif
                        @if ($parada['valor']) · {{ $parada['valor'] }} @endif
                    </p>
                    @if ($parada['recebido_por'])
                        <p class="nota">Recebido por {{ $parada['recebido_por'] }}</p>
                    @endif
                    @if ($parada['observacao'])
                        <p class="nota">{{ $parada['observacao'] }}</p>
                    @endif
                    @if ($parada['pendente'])
                        <p class="nota">Registre o resultado desta parada. A operação também pode lançar se você não conseguir.</p>
                        @include('lancamentos.formulario', [
                            'acao' => route('lancamentos.store'),
                            'protocolo' => $parada['id'],
                            'ocorrencias' => $ocorrencias,
                        ])
                    @endif
                    <ol class="linha">
                        @foreach ($parada['linha'] as $passo)
                            <li class="passo {{ $passo['estado'] }}">
                                <span class="marca"></span>
                                <strong>{{ $passo['titulo'] }}</strong>
                                <span class="quando">{{ $passo['data'] }} <span class="hora">{{ $passo['hora'] }}</span></span>
                            </li>
                        @endforeach
                    </ol>
                </article>
            @endforeach
        </section>
    </div>
@endsection

@push('estilos')
<style>
    .minhas h2 { margin: 0 0 12px; font-size: 16px; font-weight: 600; }
    .minhas .resumo { display: flex; gap: 12px; flex-wrap: wrap; margin: 16px 0; }
    .minhas .stat { background: #fff; border: 1px solid #e4e7ec; border-radius: 16px; padding: 14px 18px; min-width: 140px; flex: 1; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
    .minhas .stat span { display: block; font-size: 13px; font-weight: 500; color: #667085; }
    .minhas .stat strong { display: block; margin-top: 4px; font-size: 22px; line-height: 1.2; }
    .minhas .stat strong.tempo { font-size: 18px; }
    .minhas .nota { margin: 0 0 4px; color: #667085; font-size: 13px; }
    .minhas .bloco { background: #fff; border: 1px solid #e4e7ec; border-radius: 16px; padding: 18px; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
    .minhas .parada { border-top: 1px solid #e4e7ec; padding: 16px 0; }
    .minhas .parada:first-of-type { border-top: 0; }
    .minhas .parada header { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
    .minhas .parada p { margin: 6px 0 0; }
    .minhas .linha { list-style: none; margin: 14px 0 0; padding: 0; }
    .minhas .passo { position: relative; padding: 0 0 16px 28px; }
    .minhas .passo:last-child { padding-bottom: 0; }
    .minhas .passo::before { content: ""; position: absolute; left: 5px; top: 14px; bottom: -6px; width: 2px; background: #e4e7ec; }
    .minhas .passo:last-child::before { display: none; }
    .minhas .marca { position: absolute; left: 0; top: 4px; width: 12px; height: 12px; border-radius: 50%; border: 2px solid #1f6b45; background: #fff; }
    .minhas .passo.feito .marca, .minhas .passo.atual .marca { background: #1f6b45; }
    .minhas .passo.atual .marca { box-shadow: 0 0 0 4px #d5f0e1; }
    .minhas .passo.futuro .marca { border-color: #b7c4bc; background: #fff; }
    .minhas .passo.problema .marca { background: #8a2b2b; border-color: #8a2b2b; }
    .minhas .passo strong { display: block; }
    .minhas .quando { color: #667085; font-size: 13px; }
    .minhas .hora { font-weight: 700; }
    .dark .minhas .stat, .dark .minhas .bloco { background: #101828; border-color: #1d2939; }
    .dark .minhas .stat span, .dark .minhas .nota, .dark .minhas .quando { color: #98a2b3; }
    .dark .minhas .parada { border-color: #1d2939; }
    .dark .minhas .marca { background: #101828; }
    .dark .minhas .passo.feito .marca, .dark .minhas .passo.atual .marca, .dark .minhas .passo.problema .marca { background: #1f6b45; }
    .dark .minhas .passo.problema .marca { background: #8a2b2b; }
</style>
@endpush
