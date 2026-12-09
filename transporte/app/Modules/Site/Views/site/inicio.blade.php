<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Home — KSI Transporte</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700&display=swap">
    <style>
        :root { --navy: #071a4a; --card: #10275f; --orange: #f26522; --orange-2: #ffb088; --muted: #d5e2f7; --line: rgba(255,255,255,.16); }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Source Sans Pro", Arial, sans-serif; background: var(--navy); color: #fff; }
        a { color: inherit; }
        .casca { display: flex; min-height: 100vh; align-items: stretch; }
        .miolo { flex: 1; min-width: 0; }
        .menu-lateral { width: 210px; flex: 0 0 210px; background: #061433; border-right: 3px solid var(--orange); padding: 18px 12px; display: flex; flex-direction: column; gap: 10px; }
        .menu-lateral a { display: block; border-radius: 12px; padding: 12px 14px; text-decoration: none; font-weight: 700; background: transparent; border: 2px solid rgba(255,255,255,.35); }
        .menu-lateral a.ativo { background: var(--orange); border-color: var(--orange); }
        .topo { background: #061433; border-bottom: 3px solid var(--orange); }
        .topo-interno, .bloco { max-width: 980px; margin: 0 auto; padding: 16px; }
        .topo-interno { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        h1 { margin: 0; font-size: 34px; }
        .perfil { margin: 8px 0 0; color: var(--muted); font-size: 18px; }
        .btn { border: 0; border-radius: 999px; background: var(--orange); color: #fff; font: inherit; font-weight: 700; padding: 10px 16px; cursor: pointer; }
        .molduras { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 28px; }
        .moldura { display: block; text-decoration: none; background: var(--card); border: 2px solid var(--orange); border-radius: 18px; padding: 22px 24px; }
        .moldura:hover { border-color: var(--orange-2); }
        .moldura span { display: block; font-weight: 700; color: var(--orange-2); font-size: 18px; }
        .moldura strong { display: block; margin-top: 8px; font-size: 48px; line-height: 1; }
        .moldura small { display: block; margin-top: 6px; color: var(--muted); font-size: 15px; }
        .painel-totais { margin-top: 8px; background: var(--card); border: 2px solid var(--orange); border-radius: 18px; padding: 18px 20px 16px; }
        .painel-totais .cabeca { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .painel-totais h2 { margin: 0; font-size: 22px; }
        .seletor-mes { display: flex; align-items: center; gap: 8px; margin: 0; }
        .seletor-mes a, .seletor-mes input { height: 40px; border-radius: 12px; border: 2px solid rgba(255,255,255,.35); background: #071a4a; color: #fff; font: inherit; font-weight: 700; }
        .seletor-mes a { display: inline-flex; align-items: center; justify-content: center; min-width: 40px; padding: 0 12px; text-decoration: none; }
        .seletor-mes a:hover, .seletor-mes input:hover { border-color: var(--orange); }
        .seletor-mes input { padding: 0 10px; color-scheme: dark; }
        .seletor-mes .mes-atual { background: var(--orange); border-color: var(--orange); }
        .valores-totais { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 16px; }
        .valor-total { display: block; text-decoration: none; border: 2px solid rgba(255,255,255,.22); border-radius: 14px; padding: 14px 16px; background: #071a4a; }
        .valor-total:hover { border-color: var(--orange); }
        .valor-total span { display: block; font-weight: 700; color: var(--orange-2); font-size: 16px; }
        .valor-total strong { display: block; margin-top: 6px; font-size: 32px; line-height: 1.1; letter-spacing: -0.02em; }
        .valor-total small { display: block; margin-top: 6px; color: var(--muted); font-size: 14px; }
        .valor-total.pago span, .valor-total.pago strong { color: #3dd68c; }
        .valor-total.pago:hover { border-color: #3dd68c; }
        @media (max-width: 760px) {
            .casca { flex-direction: column; }
            .menu-lateral { width: auto; flex-basis: auto; flex-direction: row; flex-wrap: wrap; border-right: 0; border-bottom: 3px solid var(--orange); }
            .molduras, .valores-totais { grid-template-columns: 1fr; }
            h1 { font-size: 28px; }
        }
    </style>
</head>
<body>
    <div class="casca">
        @include('site.menu')
        <div class="miolo">
            <header class="topo">
                <div class="topo-interno">
                    <div>
                        <h1>{{ $saudacao }}, {{ $nome }}</h1>
                        <p class="perfil">Perfil: {{ $perfil }}</p>
                    </div>
                    <form method="post" action="{{ route('site.acesso.sair') }}">
                        @csrf
                        <button class="btn" type="submit">Sair</button>
                    </form>
                </div>
            </header>
            <main class="bloco">
                <section class="painel-totais">
                    <div class="cabeca">
                        <h2>Previsão de custo — {{ $mesRotulo }}</h2>
                        <form method="get" action="{{ route('site.inicio') }}" class="seletor-mes">
                            <a href="{{ $urlMesAnterior }}" title="Mês anterior" aria-label="Mês anterior">‹</a>
                            <input type="month" name="mes" value="{{ $mesValor }}" aria-label="Alterar mês" onchange="this.form.submit()">
                            <a href="{{ $urlMesSeguinte }}" title="Próximo mês" aria-label="Próximo mês">›</a>
                            @unless($mesEhAtual)
                                <a class="mes-atual" href="{{ $urlMesAtual }}">Mês atual</a>
                            @endunless
                        </form>
                    </div>
                    <div class="valores-totais">
                        <a class="valor-total" href="{{ $urlPrevisto }}">
                            <span>Total previsto</span>
                            <strong>R$ {{ number_format($totaisMes['previsto'], 2, ',', '.') }}</strong>
                            <small>Abrir na consulta do financeiro</small>
                        </a>
                        <a class="valor-total pago" href="{{ $urlPago }}">
                            <span>Total pago</span>
                            <strong>R$ {{ number_format($totaisMes['pago'], 2, ',', '.') }}</strong>
                            <small>Abrir na consulta do financeiro</small>
                        </a>
                    </div>
                </section>
                @if(in_array('atendimento', $menusSite ?? ['atendimento'], true))
                <div class="molduras">
                    <a class="moldura" href="{{ route('site.atendimento', ['aba' => 'cotacao', 'status' => 'pendente']) }}">
                        <span>Cotação pendente</span>
                        <strong>{{ $pendentes }}</strong>
                        <small>{{ $pendentes === 1 ? 'registro' : 'registros' }}</small>
                    </a>
                    <a class="moldura" href="{{ route('site.atendimento', ['aba' => 'cotacao', 'status' => 'confirmada']) }}">
                        <span>Cotação confirmada</span>
                        <strong>{{ $confirmadas }}</strong>
                        <small>{{ $confirmadas === 1 ? 'registro' : 'registros' }}</small>
                    </a>
                </div>
                @endif
            </main>
        </div>
    </div>
</body>
</html>
