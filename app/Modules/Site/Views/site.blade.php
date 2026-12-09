<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Modules\Site\Services\ConteudoSite::valor('home.titulo_pagina') }}</title>
    <meta name="description" content="{{ \App\Modules\Site\Services\ConteudoSite::valor('home.descricao') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --navy: #071a4a;
            --card: #10275f;
            --orange: #f26522;
            --orange-2: #ffb088;
            --text: #ffffff;
            --muted: #d5e2f7;
            --line: rgba(255, 255, 255, 0.16);
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        section { scroll-margin-top: 76px; }
        body {
            margin: 0;
            font-family: "Source Sans Pro", Arial, sans-serif;
            color: var(--text);
            background: var(--navy);
            line-height: 1.5;
            overflow-x: hidden;
        }
        a { color: inherit; }
        img { max-width: 100%; height: auto; display: block; }

        .banner-topo { width: 100%; background: #061433; line-height: 0; }
        .banner-topo img { width: 100%; height: auto; max-width: none; }

        .topo {
            position: sticky;
            top: 0;
            z-index: 20;
            background: #061433;
            border-bottom: 3px solid var(--orange);
        }
        .topo-interno {
            position: relative;
            max-width: 1120px;
            margin: 0 auto;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
        }
        .menu { display: flex; align-items: center; flex-wrap: wrap; gap: 14px 18px; }
        .menu a { text-decoration: none; font-weight: 700; color: #fff; }
        .menu a:hover, .menu a.ativo { color: var(--orange-2); }
        body.secao-unica section { display: none; }
        body.secao-unica section.visivel { display: block; }
        .btn-restrito {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--orange);
            color: #fff !important;
            text-decoration: none;
            font-weight: 700;
            border-radius: 999px;
            padding: 10px 16px;
        }
        .btn-restrito:hover { background: #d95416; }
        .menu-check { display: none; }
        .menu-botao {
            display: none;
            width: 44px;
            height: 44px;
            border: 2px solid var(--orange);
            border-radius: 10px;
            color: #fff;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .aviso { max-width: 1120px; margin: 16px auto 0; padding: 0 16px; }
        .aviso p {
            margin: 0;
            background: var(--card);
            color: #fff;
            border: 1px solid var(--orange);
            border-radius: 10px;
            padding: 12px 14px;
            font-weight: 700;
        }

        .bloco { max-width: 1120px; margin: 0 auto; padding: 36px 16px; }
        .faixa { background: #061433; }
        h1, h2 { margin: 0 0 8px; color: #fff; line-height: 1.15; }
        h1 { font-size: clamp(30px, 4vw, 46px); }
        h2 { font-size: clamp(26px, 3vw, 34px); }
        .olho { margin: 0 0 18px; color: var(--orange-2); font-size: 20px; font-weight: 700; }
        .texto { margin: 0; color: var(--muted); font-size: 18px; max-width: 720px; }
        .destaque-numero {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-top: 22px;
        }
        .destaque-numero strong {
            font-size: clamp(42px, 6vw, 72px);
            line-height: 0.9;
            color: var(--orange);
        }
        .destaque-numero span { font-size: 22px; font-weight: 700; }

        .grade-3, .grade-2, .grade-4 { display: grid; gap: 16px; }
        .grade-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .grade-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .grade-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .linha-parceiros {
            display: flex;
            flex-wrap: nowrap;
            align-items: stretch;
            justify-content: stretch;
            width: 100%;
            margin-top: 8px;
            padding: 8px 0 6px;
            background: transparent;
            border-radius: 12px;
        }
        .linha-parceiros figure {
            flex: 1 1 0;
            width: auto;
            max-width: none;
            min-width: 0;
            height: auto;
            aspect-ratio: 5 / 4;
            margin: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            gap: 4px;
            position: relative;
            padding: 8px 6px 6px;
        }
        .linha-parceiros figure + figure::before {
            content: "";
            position: absolute;
            left: 0;
            top: 14px;
            bottom: 14px;
            width: 2px;
            background: rgba(255, 255, 255, .35);
        }
        .linha-parceiros .marca {
            flex: 1 1 auto;
            width: 100%;
            height: 100%;
            min-height: 0;
            max-width: none;
            max-height: none;
            object-fit: contain;
            object-position: center bottom;
        }
        .linha-parceiros .veiculos-logo {
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 6px;
            flex: 0 0 18%;
            height: 18%;
            min-height: 16px;
        }
        .linha-parceiros .veiculos-logo img {
            height: 100%;
            max-height: none;
            width: auto;
            max-width: 28%;
            object-fit: contain;
        }
        .cartao {
            background: var(--card);
            border: 1px solid var(--line);
            border-top: 4px solid var(--orange);
            border-radius: 16px;
            padding: 20px;
            min-width: 0;
        }
        .cartao i {
            color: var(--orange);
            font-size: 22px;
            margin-bottom: 8px;
        }
        .cartao h3 { margin: 0 0 6px; font-size: 22px; }
        .cartao p, .cartao li { margin: 0; color: var(--muted); font-size: 17px; }
        .cartao ul { margin: 8px 0 0; padding-left: 18px; }
        .cartao .volume { color: #fff; font-weight: 700; font-size: 20px; }

        .tabela-box { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 860px; background: var(--card); border-radius: 12px; overflow: hidden; }
        th, td { padding: 12px 10px; text-align: center; border-bottom: 1px solid var(--line); }
        th { background: #061433; color: var(--orange-2); }
        td:first-child, th:first-child { text-align: left; font-weight: 700; }
        .hora {
            color: var(--orange);
            font-weight: 700;
            font-size: 14px;
            line-height: 1.25;
            white-space: nowrap;
        }
        .nao { color: rgba(255,255,255,0.35); }

        .chamada {
            background: var(--card);
            border: 1px solid var(--orange);
            border-radius: 16px;
            padding: 22px;
        }
        .chamada strong { color: var(--orange); font-size: 1.15em; }

        .contato { display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 16px; align-items: stretch; }
        .contato a { color: #fff; font-weight: 700; font-size: 22px; text-decoration: none; word-break: break-word; }
        .contato a:hover { color: var(--orange-2); }

        .rodape { background: #050f2c; border-top: 3px solid var(--orange); }
        .rodape-interno {
            max-width: 1120px;
            margin: 0 auto;
            padding: 22px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        @media (max-width: 980px) {
            .grade-3, .grade-4 { grid-template-columns: 1fr 1fr; }
            .contato { grid-template-columns: 1fr; }
        }
        @media (max-width: 760px) {
            .menu-botao { display: inline-flex; }
            .menu {
                display: none;
                position: absolute;
                left: 0;
                right: 0;
                top: 100%;
                background: #061433;
                border-bottom: 3px solid var(--orange);
                flex-direction: column;
                align-items: stretch;
                padding: 8px 16px 16px;
            }
            .menu-check:checked ~ .menu { display: flex; }
            .menu .btn-restrito { justify-content: center; }
            .grade-2, .grade-3, .grade-4 { grid-template-columns: 1fr; }
            .destaque-numero { align-items: flex-start; }
            .rodape-interno { align-items: stretch; }
            .rodape .btn-restrito { justify-content: center; }
        }
        .btn-cotacao {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 16px;
            width: 100%;
            border: 0;
            background: var(--orange);
            color: #fff;
            font: inherit;
            font-weight: 700;
            font-size: 18px;
            border-radius: 999px;
            padding: 12px 18px;
            cursor: pointer;
        }
        .btn-cotacao:hover { background: #d95416; }
        .botoes-cotacao {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 16px;
        }
        .botoes-cotacao .btn-cotacao { margin-top: 0; }
        .btn-acompanhar {
            background: transparent;
            border: 2px solid var(--orange);
            color: #fff;
        }
        .btn-acompanhar:hover { background: var(--orange); }
        .btn-fechar-popup {
            margin-top: 10px;
            background: transparent;
            border: 2px solid rgba(255, 255, 255, 0.45);
            color: #fff;
        }
        .btn-cotacao.btn-fechar-popup:hover { background: rgba(255, 255, 255, 0.12); }
        .lista-acompanhar { display: grid; gap: 12px; margin-top: 14px; }
        .resultado-cotacao {
            border: 1px solid var(--line);
            border-left: 4px solid var(--orange);
            border-radius: 12px;
            padding: 12px 14px;
        }
        .resultado-cotacao p { margin: 0 0 4px; color: var(--muted); }
        .resultado-cotacao strong { color: #fff; }
        .vazio-acompanhar { display: none; margin: 12px 0 0; color: var(--orange-2); font-weight: 700; }
        .modal-cotacao {
            position: fixed;
            inset: 0;
            z-index: 40;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(5, 15, 44, 0.78);
        }
        .modal-cotacao.aberto { display: flex; }
        .modal-painel {
            width: min(720px, 100%);
            max-height: min(92vh, 860px);
            overflow: auto;
            background: var(--card);
            color: #fff;
            border: 1px solid var(--orange);
            border-radius: 16px;
            padding: 22px;
        }
        .modal-topo {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .modal-topo h3 { margin: 0; font-size: 24px; }
        .modal-fechar {
            border: 0;
            background: transparent;
            color: #fff;
            font-size: 28px;
            line-height: 1;
            cursor: pointer;
        }
        .form-grade { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .campo { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
        .campo.largo { grid-column: 1 / -1; }
        .linha-medidas {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
        }
        .linha-medidas .campo label { font-size: 12px; line-height: 1.15; }
        .linha-medidas .campo input { font-size: 14px; padding: 8px 6px; }
        .linha-medidas input[readonly] {
            color: var(--orange);
            font-weight: 700;
        }
        .calculo-cubagem {
            grid-column: 1 / -1;
            margin: 0;
            color: var(--orange-2);
            font-size: 13px;
            font-weight: 700;
        }
        .campo label { font-weight: 700; font-size: 15px; }
        .rotulo-doc { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .campo .rotulo-doc select {
            width: auto;
            font-size: 13px;
            font-weight: 700;
            padding: 2px 8px;
        }
        .campo input, .campo select {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: #071a4a;
            color: #fff;
            font: inherit;
            font-size: 16px;
            padding: 10px 12px;
        }
        .campo .erro { color: #ffb4a2; font-size: 13px; min-height: 0; }
        .aviso-form {
            display: none;
            margin: 0 0 12px;
            color: #ffb4a2;
            font-weight: 700;
        }
        #modal-acesso .painel-acesso {
            position: relative;
            width: min(420px, 100%);
            padding: 32px 28px 24px;
        }
        #modal-acesso .modal-fechar {
            position: absolute;
            top: 10px;
            right: 12px;
        }
        #modal-acesso .acesso-marca {
            display: flex;
            justify-content: center;
            margin: 0 0 18px;
        }
        #modal-acesso .acesso-marca img {
            width: 176px;
            height: auto;
        }
        #modal-acesso h3 {
            margin: 0;
            text-align: center;
            font-size: 28px;
        }
        #modal-acesso .acesso-texto {
            margin: 8px 0 20px;
            text-align: center;
            color: var(--muted);
        }
        #modal-acesso .form-acesso {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        #modal-acesso .campo input {
            padding: 13px 14px;
            border-radius: 12px;
        }
        #modal-acesso .senha-mascara { position: relative; }
        #modal-acesso .senha-mascara input { padding-right: 46px; }
        #modal-acesso .ver-senha {
            position: absolute;
            top: 0;
            right: 0;
            width: 44px;
            height: 100%;
            border: 0;
            background: transparent;
            color: var(--muted);
            font-size: 16px;
            cursor: pointer;
        }
        #modal-acesso .ver-senha:hover,
        #modal-acesso .ver-senha[aria-pressed="true"] { color: #fff; }
        #modal-acesso .campo input:focus {
            outline: 2px solid var(--orange);
            border-color: var(--orange);
        }
        #modal-acesso .btn-cotacao { margin-top: 4px; }
        #modal-acesso .btn-fechar-popup { margin-top: 0; }
        .sucesso-cotacao { display: none; }
        .sucesso-cotacao h3 { margin: 0 0 8px; }
        .sucesso-cotacao p { margin: 0 0 8px; color: var(--muted); font-size: 18px; }
        .protocolo {
            margin: 12px 0;
            color: var(--orange);
            font-size: 28px;
            font-weight: 700;
        }
        @media (max-width: 760px) {
            .form-grade, .botoes-cotacao { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    @php
        $c = fn (string $chave) => \App\Modules\Site\Services\ConteudoSite::valor($chave);
        $linhas = fn (string $chave) => \App\Modules\Site\Services\ConteudoSite::linhas($chave);
        $img = fn (string $chave) => \App\Modules\Site\Services\ConteudoSite::imagem($chave);
        $celula = function (string $chave) use ($c) {
            $texto = $c($chave);
            $vazio = $texto === '' || $texto === '—' || $texto === '-';
            return '<td class="'.($vazio ? 'nao' : 'hora').'">'.e($texto).'</td>';
        };
    @endphp
    <div class="banner-topo">
        <img src="{{ $img('home.banner') }}" alt="{{ $c('home.banner_alt') }}">
    </div>

    <header class="topo">
        <div class="topo-interno">
            <input class="menu-check" id="abrir-menu" type="checkbox">
            <label class="menu-botao" for="abrir-menu" aria-label="Abrir menu"><i class="fas fa-bars"></i></label>
            <nav class="menu">
                <a href="#home" data-secao="todas">Home</a>
                <a href="#empresa" data-secao="empresa">A KSI</a>
                <a href="#cotacao" data-secao="cotacao">Cotação</a>
                <a href="#operacao" data-secao="operacao">Operação</a>
                <a href="#presenca" data-secao="presenca">Presença</a>
                <a href="#parceiros" data-secao="parceiros">Parceiros</a>
                <a href="#mercado" data-secao="mercado">Mercado</a>
                <a href="#diferenciais" data-secao="diferenciais">Diferenciais</a>
                <a href="#contato" data-secao="contato">Contato</a>
                <a class="btn-restrito js-abrir-acesso" href="#acesso"><i class="fas fa-lock"></i> Acesso restrito</a>
            </nav>
        </div>
    </header>

    @if(session('success'))
        <div class="aviso"><p>{{ session('success') }}</p></div>
    @endif

    <section id="empresa">
        <div class="bloco">
            <p class="olho">{{ $c('empresa.olho') }}</p>
            <h1>{{ $c('empresa.titulo') }}</h1>
            <p class="texto">{{ $c('empresa.texto') }}</p>
            <div class="destaque-numero">
                <strong>{{ $c('empresa.numero') }}</strong>
                <span>{{ $c('empresa.numero_legenda') }}</span>
            </div>
        </div>
    </section>

    <section id="cotacao">
        <div class="bloco">
            <h2>{{ $c('cotacao.titulo') }}</h2>
            <p class="olho">{{ $c('cotacao.olho') }}</p>
            <div class="grade-2">
                <article class="cartao">
                    <i class="fas fa-plane"></i>
                    <h3>{{ $c('cotacao.aereo_titulo') }}</h3>
                    <p>{{ $c('cotacao.aereo_texto') }}</p>
                </article>
                <article class="cartao">
                    <i class="fas fa-truck"></i>
                    <h3>{{ $c('cotacao.rodo_titulo') }}</h3>
                    <p>{{ $c('cotacao.rodo_texto') }}</p>
                </article>
            </div>
            <div class="grade-2" style="margin-top: 16px;">
                <article class="cartao">
                    <h3>{{ $c('cotacao.dados_titulo') }}</h3>
                    <ul>
                        @foreach($linhas('cotacao.dados_itens') as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                    <div class="botoes-cotacao">
                        <button class="btn-cotacao" type="button" id="abrir-cotacao">{{ $c('cotacao.botao_solicitar') }}</button>
                        <button class="btn-cotacao btn-acompanhar" type="button" id="abrir-acompanhar">{{ $c('cotacao.botao_acompanhar') }}</button>
                    </div>
                </article>
                <article class="cartao">
                    <i class="fas fa-calendar-check"></i>
                    <h3>{{ $c('cotacao.prazo_titulo') }}</h3>
                    <p class="volume">{{ $c('cotacao.prazo_volume') }}</p>
                    <p>{{ $c('cotacao.prazo_texto') }}</p>
                </article>
            </div>
        </div>
    </section>

    <section class="faixa" id="operacao">
        <div class="bloco">
            <h2>{{ $c('operacao.titulo') }}</h2>
            <p class="olho">{{ $c('operacao.olho') }}</p>
            <div class="grade-3">
                <article class="cartao">
                    <i class="fas fa-warehouse"></i>
                    <h3>{{ $c('operacao.galpao_titulo') }}</h3>
                    <p>{{ $c('operacao.galpao_texto') }}</p>
                    <ul>
                        @foreach($linhas('operacao.galpao_itens') as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </article>
                <article class="cartao">
                    <i class="fas fa-truck"></i>
                    <h3>{{ $c('operacao.frota_titulo') }}</h3>
                    <p>{{ $c('operacao.frota_texto') }}</p>
                    <ul>
                        @foreach($linhas('operacao.frota_itens') as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </article>
                <article class="cartao">
                    <i class="fas fa-users"></i>
                    <h3>{{ $c('operacao.equipe_titulo') }}</h3>
                    <p>{{ $c('operacao.equipe_texto') }}</p>
                    <ul>
                        @foreach($linhas('operacao.equipe_itens') as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </article>
            </div>
        </div>
    </section>

    <section id="presenca">
        <div class="bloco">
            <h2>{{ $c('presenca.titulo') }}</h2>
            <p class="olho">{{ $c('presenca.olho') }}</p>
            <div class="tabela-box">
                <table>
                    <thead>
                        <tr>
                            <th>{{ $c('presenca.matriz') }}</th>
                            <th>{{ $c('presenca.seg') }}</th>
                            <th>{{ $c('presenca.ter') }}</th>
                            <th>{{ $c('presenca.qua') }}</th>
                            <th>{{ $c('presenca.qui') }}</th>
                            <th>{{ $c('presenca.sex') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{ $c('presenca.alegrete') }}</td>
                            {!! $celula('presenca.alegrete_seg') !!}
                            {!! $celula('presenca.alegrete_ter') !!}
                            {!! $celula('presenca.alegrete_qua') !!}
                            {!! $celula('presenca.alegrete_qui') !!}
                            {!! $celula('presenca.alegrete_sex') !!}
                        </tr>
                        <tr>
                            <td>{{ $c('presenca.quarai') }}</td>
                            {!! $celula('presenca.quarai_seg') !!}
                            {!! $celula('presenca.quarai_ter') !!}
                            {!! $celula('presenca.quarai_qua') !!}
                            {!! $celula('presenca.quarai_qui') !!}
                            {!! $celula('presenca.quarai_sex') !!}
                        </tr>
                        <tr>
                            <td>{{ $c('presenca.manoel') }}</td>
                            {!! $celula('presenca.manoel_seg') !!}
                            {!! $celula('presenca.manoel_ter') !!}
                            {!! $celula('presenca.manoel_qua') !!}
                            {!! $celula('presenca.manoel_qui') !!}
                            {!! $celula('presenca.manoel_sex') !!}
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="grade-3" style="margin-top: 16px;">
                <article class="cartao">
                    <i class="fas fa-bullseye"></i>
                    <h3>{{ $c('presenca.expertise_titulo') }}</h3>
                    <p>{{ $c('presenca.expertise_texto') }}</p>
                </article>
                <article class="cartao">
                    <i class="fas fa-stopwatch"></i>
                    <h3>{{ $c('presenca.agil_titulo') }}</h3>
                    <p>{{ $c('presenca.agil_texto') }}</p>
                </article>
                <article class="cartao">
                    <i class="fas fa-handshake"></i>
                    <h3>{{ $c('presenca.premium_titulo') }}</h3>
                    <p>{{ $c('presenca.premium_texto') }}</p>
                </article>
            </div>
        </div>
    </section>

    <section id="parceiros">
        <div class="bloco">
            <h2>{{ $c('parceiros.titulo') }}</h2>
            <p class="olho">{{ $c('parceiros.olho') }}</p>
            @php $logosParceiros = \App\Modules\Site\Services\ConteudoSite::logosParceiros(); @endphp
            @if(count($logosParceiros))
                <div class="linha-parceiros">
                    @foreach($logosParceiros as $logo)
                        <figure>
                            <img class="marca" src="{{ $logo['url'] }}" alt="{{ $logo['alt'] }}">
                            <span class="veiculos-logo">
                                @foreach($logo['veiculos'] as $veiculo)
                                    <img src="{{ asset('img/veiculo-'.$veiculo.'.png') }}" alt="{{ \App\Modules\Site\Services\ConteudoSite::opcoesVeiculo()[$veiculo] }}">
                                @endforeach
                            </span>
                        </figure>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section id="mercado">
        <div class="bloco">
            <h2>{{ $c('mercado.titulo') }}</h2>
            <p class="texto">{{ $c('mercado.texto') }}</p>
            <div class="chamada" style="margin-top: 18px;">
                <p class="texto">{{ $c('mercado.chamada') }}</p>
            </div>
        </div>
    </section>

    <section class="faixa" id="diferenciais">
        <div class="bloco">
            <h2>{{ $c('diferenciais.titulo') }}</h2>
            <p class="olho">{{ $c('diferenciais.olho') }}</p>
            <div class="grade-2">
                <article class="cartao">
                    <i class="fas fa-shield-halved"></i>
                    <h3>{{ $c('diferenciais.experiencia_titulo') }}</h3>
                    <p>{{ $c('diferenciais.experiencia_texto') }}</p>
                </article>
                <article class="cartao">
                    <i class="fas fa-gears"></i>
                    <h3>{{ $c('diferenciais.capacidade_titulo') }}</h3>
                    <p>{{ $c('diferenciais.capacidade_texto') }}</p>
                </article>
                <article class="cartao">
                    <i class="fas fa-user-tie"></i>
                    <h3>{{ $c('diferenciais.atendimento_titulo') }}</h3>
                    <p>{{ $c('diferenciais.atendimento_texto') }}</p>
                </article>
                <article class="cartao">
                    <i class="fas fa-chart-line"></i>
                    <h3>{{ $c('diferenciais.crescimento_titulo') }}</h3>
                    <p>{{ $c('diferenciais.crescimento_texto') }}</p>
                </article>
            </div>
        </div>
    </section>

    <section id="contato">
        <div class="bloco">
            <h2>{{ $c('contato.titulo') }}</h2>
            <p class="olho">{{ $c('contato.olho') }}</p>
            <div class="contato">
                <article class="cartao">
                    <i class="fas fa-phone"></i>
                    <h3>{{ $c('contato.telefone_titulo') }}</h3>
                    <p><a href="https://wa.me/{{ \App\Modules\Site\Services\ConteudoSite::whatsapp() }}">{{ $c('contato.telefone') }}</a></p>
                    <p>{{ $c('contato.endereco') }}</p>
                </article>
                <article class="cartao">
                    <i class="fas fa-clock"></i>
                    <h3>{{ $c('contato.horario_titulo') }}</h3>
                    <p>{{ $c('contato.horario_semana') }}</p>
                </article>
            </div>
        </div>
    </section>

    <footer class="rodape">
        <div class="rodape-interno">
            <div>
                <strong>{{ $c('home.rodape_nome') }}</strong><br>
                {{ $c('home.rodape_frase') }}
            </div>
            <a class="btn-restrito js-abrir-acesso" href="#acesso"><i class="fas fa-lock"></i> Acesso restrito</a>
        </div>
    </footer>

    <div class="modal-cotacao" id="modal-cotacao" hidden>
        <div class="modal-painel" role="dialog" aria-modal="true" aria-labelledby="titulo-cotacao">
            <div id="formulario-cotacao">
                <div class="modal-topo">
                    <h3 id="titulo-cotacao">Solicite sua cotação</h3>
                    <button class="modal-fechar" type="button" id="fechar-cotacao" aria-label="Fechar">&times;</button>
                </div>
                <p class="aviso-form" id="aviso-cotacao"></p>
                <form id="form-cotacao" novalidate>
                    <div class="form-grade">
                        <div class="campo">
                            <label for="nome_contato">Nome de contato</label>
                            <input id="nome_contato" name="nome_contato" type="text" maxlength="120" required>
                            <span class="erro" data-erro="nome_contato"></span>
                        </div>
                        <div class="campo">
                            <label for="telefone_contato">Telefone de contato</label>
                            <input id="telefone_contato" name="telefone_contato" type="tel" inputmode="tel" maxlength="15" placeholder="(00) 00000-0000" required>
                            <span class="erro" data-erro="telefone_contato"></span>
                        </div>
                        <div class="campo">
                            <div class="rotulo-doc">
                                <label for="cnpj_remetente">Remetente</label>
                                <select id="tipo_pessoa_remetente" name="tipo_pessoa_remetente" aria-label="Tipo de documento do remetente">
                                    <option value="cnpj">CNPJ</option>
                                    <option value="cpf">CPF</option>
                                </select>
                            </div>
                            <input id="cnpj_remetente" name="cnpj_remetente" type="text" inputmode="numeric" maxlength="18" placeholder="00.000.000/0000-00" required>
                            <span class="erro" data-erro="cnpj_remetente"></span>
                        </div>
                        <div class="campo">
                            <div class="rotulo-doc">
                                <label for="cnpj_destinatario">Destinatário</label>
                                <select id="tipo_pessoa_destinatario" name="tipo_pessoa_destinatario" aria-label="Tipo de documento do destinatário">
                                    <option value="cnpj">CNPJ</option>
                                    <option value="cpf">CPF</option>
                                </select>
                            </div>
                            <input id="cnpj_destinatario" name="cnpj_destinatario" type="text" inputmode="numeric" maxlength="18" placeholder="00.000.000/0000-00" required>
                            <span class="erro" data-erro="cnpj_destinatario"></span>
                        </div>
                        <div class="campo">
                            <label for="cep_remetente">CEP do remetente</label>
                            <input id="cep_remetente" name="cep_remetente" type="text" inputmode="numeric" maxlength="9" placeholder="00000-000" required>
                            <span class="erro" data-erro="cep_remetente"></span>
                        </div>
                        <div class="campo">
                            <label for="cep_destinatario">CEP do destinatário</label>
                            <input id="cep_destinatario" name="cep_destinatario" type="text" inputmode="numeric" maxlength="9" placeholder="00000-000" required>
                            <span class="erro" data-erro="cep_destinatario"></span>
                        </div>
                        <div class="campo">
                            <label for="tipo_documento">Documento da carga</label>
                            <select id="tipo_documento" name="tipo_documento" required>
                                <option value="nfe">NFe de transferência</option>
                                <option value="declaracao">Declaração até R$ 2.500</option>
                            </select>
                            <span class="erro" data-erro="tipo_documento"></span>
                        </div>
                        <div class="campo" id="campo-numero-documento">
                            <label for="numero_documento">Número da NFe</label>
                            <input id="numero_documento" name="numero_documento" type="text" maxlength="60">
                            <span class="erro" data-erro="numero_documento"></span>
                        </div>
                        <div class="campo">
                            <label for="valor_nfe">Valor da NFe (R$)</label>
                            <input id="valor_nfe" name="valor_nfe" type="text" inputmode="decimal" maxlength="18" placeholder="0,00" required>
                            <span class="erro" data-erro="valor_nfe"></span>
                        </div>
                        <div class="campo">
                            <label for="volume">Volume</label>
                            <input id="volume" name="volume" type="number" inputmode="numeric" min="1" max="99999" step="1" placeholder="0" required>
                            <span class="erro" data-erro="volume"></span>
                        </div>
                        <div class="linha-medidas">
                            <div class="campo">
                                <label for="comprimento">Comprimento (cm)</label>
                                <input id="comprimento" name="comprimento" type="text" inputmode="decimal" maxlength="16" placeholder="0,00" required>
                                <span class="erro" data-erro="comprimento"></span>
                            </div>
                            <div class="campo">
                                <label for="largura">Largura (cm)</label>
                                <input id="largura" name="largura" type="text" inputmode="decimal" maxlength="16" placeholder="0,00" required>
                                <span class="erro" data-erro="largura"></span>
                            </div>
                            <div class="campo">
                                <label for="altura">Altura (cm)</label>
                                <input id="altura" name="altura" type="text" inputmode="decimal" maxlength="16" placeholder="0,00" required>
                                <span class="erro" data-erro="altura"></span>
                            </div>
                            <div class="campo">
                                <label for="peso">Peso (kg)</label>
                                <input id="peso" name="peso" type="text" inputmode="decimal" maxlength="16" placeholder="0,00" required>
                                <span class="erro" data-erro="peso"></span>
                            </div>
                            <div class="campo">
                                <label for="cubagem_calculada">Cubagem (m³)</label>
                                <input id="cubagem_calculada" type="text" readonly tabindex="-1" aria-live="polite">
                            </div>
                        </div>
                        <p class="calculo-cubagem" id="calculo-cubagem">Cubagem (m³) = comprimento × largura × altura ÷ 1.000.000</p>
                    </div>
                    <button class="btn-cotacao" type="submit" id="enviar-cotacao">Enviar solicitação</button>
                    <button class="btn-cotacao btn-fechar-popup" type="button" id="fechar-cotacao-rodape">Fechar</button>
                </form>
            </div>
            <div class="sucesso-cotacao" id="sucesso-cotacao">
                <div class="modal-topo">
                    <h3>Solicitação registrada</h3>
                    <button class="modal-fechar" type="button" data-fechar aria-label="Fechar">&times;</button>
                </div>
                <p id="mensagem-sucesso">Registro realizado com sucesso. Você receberá retorno em até 4 horas úteis.</p>
                <p>Número do protocolo</p>
                <p class="protocolo" id="protocolo-cotacao"></p>
                <button class="btn-cotacao" type="button" data-fechar>Fechar</button>
            </div>
        </div>
    </div>

    <div class="modal-cotacao" id="modal-acompanhar" hidden>
        <div class="modal-painel" role="dialog" aria-modal="true" aria-labelledby="titulo-acompanhar">
            <div class="modal-topo">
                <h3 id="titulo-acompanhar">Acompanhar cotação</h3>
                <button class="modal-fechar" type="button" id="fechar-acompanhar" aria-label="Fechar">&times;</button>
            </div>
            <p class="aviso-form" id="aviso-acompanhar"></p>
            <form id="form-acompanhar">
                <div class="form-grade">
                    <div class="campo">
                        <label for="protocolo_busca">Número do protocolo</label>
                        <input id="protocolo_busca" name="protocolo" type="text" inputmode="numeric" maxlength="12">
                    </div>
                    <div class="campo">
                        <label for="telefone_busca">Telefone de contato</label>
                            <input id="telefone_busca" name="telefone" type="tel" inputmode="tel" maxlength="15" placeholder="(00) 00000-0000">
                    </div>
                </div>
                <button class="btn-cotacao" type="submit" id="buscar-cotacao">Consultar</button>
            </form>
            <p class="vazio-acompanhar" id="vazio-acompanhar">Nenhuma cotação encontrada para os dados informados.</p>
            <div class="lista-acompanhar" id="lista-acompanhar"></div>
            <button class="btn-cotacao btn-fechar-popup" type="button" id="fechar-acompanhar-rodape">Fechar</button>
        </div>
    </div>
    <div class="modal-cotacao" id="modal-acesso" hidden>
        <div class="modal-painel painel-acesso" role="dialog" aria-modal="true" aria-labelledby="titulo-acesso">
            <button class="modal-fechar" type="button" id="fechar-acesso" aria-label="Fechar">&times;</button>
            <div class="acesso-marca">
                <img src="{{ asset('img/logo-ksi-transportes.png') }}" alt="KSI Transportes">
            </div>
            <h3 id="titulo-acesso">Acesso restrito</h3>
            <p class="acesso-texto">Informe o CPF ou o login e a senha do sistema.</p>
            <p class="aviso-form" id="aviso-acesso"></p>
            <form id="form-acesso" class="form-acesso">
                <div class="campo">
                    <label for="acesso_login">Login</label>
                    <input id="acesso_login" name="login" type="text" maxlength="60" placeholder="CPF ou login" autocomplete="username" required>
                    <span class="erro" data-erro="login"></span>
                </div>
                <div class="campo">
                    <label for="acesso_senha">Senha</label>
                    <div class="senha-mascara">
                        <input id="acesso_senha" name="senha" type="password" autocomplete="current-password" required>
                        <button class="ver-senha" type="button" id="ver-senha" aria-label="Mostrar senha" aria-pressed="false">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <span class="erro" data-erro="senha"></span>
                </div>
                <button class="btn-cotacao" type="submit" id="entrar-acesso">Entrar</button>
                <button class="btn-cotacao btn-fechar-popup" type="button" id="fechar-acesso-rodape">Fechar</button>
            </form>
        </div>
    </div>
    <script>
        (function () {
            var modalAcesso = document.getElementById('modal-acesso');
            var formAcesso = document.getElementById('form-acesso');
            var avisoAcesso = document.getElementById('aviso-acesso');
            var loginAcesso = document.getElementById('acesso_login');
            var senhaAcesso = document.getElementById('acesso_senha');
            var verSenha = document.getElementById('ver-senha');

            function mascaraSenha(visivel) {
                senhaAcesso.type = visivel ? 'text' : 'password';
                verSenha.setAttribute('aria-pressed', visivel ? 'true' : 'false');
                verSenha.setAttribute('aria-label', visivel ? 'Ocultar senha' : 'Mostrar senha');
                verSenha.querySelector('i').className = visivel ? 'fas fa-eye-slash' : 'fas fa-eye';
            }

            function mascaraCpfAcesso(valor) {
                var d = String(valor || '').replace(/\D/g, '').slice(0, 11);
                if (d.length <= 3) return d;
                if (d.length <= 6) return d.slice(0, 3) + '.' + d.slice(3);
                if (d.length <= 9) return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6);
                return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6, 9) + '-' + d.slice(9);
            }

            function abrirAcesso(evento) {
                if (evento) evento.preventDefault();
                modalAcesso.hidden = false;
                modalAcesso.classList.add('aberto');
                var menu = document.getElementById('abrir-menu');
                if (menu) menu.checked = false;
                loginAcesso.focus();
            }

            function fecharAcesso() {
                modalAcesso.classList.remove('aberto');
                modalAcesso.hidden = true;
                formAcesso.reset();
                mascaraSenha(false);
                avisoAcesso.style.display = 'none';
                formAcesso.querySelectorAll('[data-erro]').forEach(function (el) { el.textContent = ''; });
            }

            document.querySelectorAll('.js-abrir-acesso').forEach(function (botao) {
                botao.addEventListener('click', abrirAcesso);
            });
            document.getElementById('fechar-acesso').addEventListener('click', fecharAcesso);
            document.getElementById('fechar-acesso-rodape').addEventListener('click', fecharAcesso);
            modalAcesso.addEventListener('click', function (evento) {
                if (evento.target === modalAcesso) fecharAcesso();
            });
            verSenha.addEventListener('click', function () {
                mascaraSenha(senhaAcesso.type === 'password');
                senhaAcesso.focus();
            });
            loginAcesso.addEventListener('input', function () {
                if (/^[\d.\-\s]*$/.test(loginAcesso.value)) {
                    loginAcesso.value = mascaraCpfAcesso(loginAcesso.value);
                }
            });
            formAcesso.addEventListener('submit', function (evento) {
                evento.preventDefault();
                var botao = document.getElementById('entrar-acesso');
                botao.disabled = true;
                avisoAcesso.style.display = 'none';
                formAcesso.querySelectorAll('[data-erro]').forEach(function (el) { el.textContent = ''; });
                fetch(@json(route('site.acesso')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(formAcesso)
                }).then(function (resposta) {
                    return resposta.json().then(function (dados) {
                        return { ok: resposta.ok, dados: dados };
                    });
                }).then(function (resultado) {
                    if (!resultado.ok) {
                        var erros = (resultado.dados && resultado.dados.errors) || {};
                        Object.keys(erros).forEach(function (campo) {
                            var alvo = formAcesso.querySelector('[data-erro="' + campo + '"]');
                            if (alvo) alvo.textContent = erros[campo][0];
                        });
                        avisoAcesso.textContent = (resultado.dados && resultado.dados.message) || 'Não foi possível entrar.';
                        avisoAcesso.style.display = 'block';
                        return;
                    }
                    window.location.href = resultado.dados.url;
                }).catch(function () {
                    avisoAcesso.textContent = 'Não foi possível entrar. Tente novamente.';
                    avisoAcesso.style.display = 'block';
                }).finally(function () {
                    botao.disabled = false;
                });
            });
        })();
    </script>
    <script>
        (function () {
            var links = document.querySelectorAll('.menu a[data-secao]');

            function mostrar(id) {
                var todas = id === 'todas';
                document.body.classList.toggle('secao-unica', !todas);
                document.querySelectorAll('section[id]').forEach(function (secao) {
                    secao.classList.toggle('visivel', todas || secao.id === id);
                });
                links.forEach(function (link) {
                    link.classList.toggle('ativo', link.getAttribute('data-secao') === id);
                });
                var menu = document.getElementById('abrir-menu');
                if (menu) menu.checked = false;
                if (todas) {
                    history.replaceState(null, '', location.pathname + location.search);
                    window.scrollTo(0, 0);
                    return;
                }
                history.replaceState(null, '', '#' + id);
                var alvo = document.getElementById(id);
                if (alvo) alvo.scrollIntoView();
            }

            links.forEach(function (link) {
                link.addEventListener('click', function (evento) {
                    evento.preventDefault();
                    mostrar(link.getAttribute('data-secao'));
                });
            });

            var inicial = location.hash.replace('#', '');
            mostrar(inicial && document.getElementById(inicial) ? inicial : 'todas');
        })();
    </script>
    <script>
        (function () {
            var modal = document.getElementById('modal-cotacao');
            var form = document.getElementById('form-cotacao');
            var blocoForm = document.getElementById('formulario-cotacao');
            var blocoOk = document.getElementById('sucesso-cotacao');
            var aviso = document.getElementById('aviso-cotacao');
            var tipo = document.getElementById('tipo_documento');
            var campoNumero = document.getElementById('campo-numero-documento');
            var enviando = false;

            function abrir() {
                blocoForm.style.display = '';
                blocoOk.style.display = 'none';
                modal.hidden = false;
                modal.classList.add('aberto');
                document.getElementById('nome_contato').focus();
            }

            function fechar() {
                modal.classList.remove('aberto');
                modal.hidden = true;
                form.reset();
                atualizarDocumento('remetente');
                atualizarDocumento('destinatario');
                atualizarCubagem();
                ajustarDocumento();
                limparErros();
                aviso.style.display = 'none';
            }

            function limparErros() {
                aviso.textContent = '';
                form.querySelectorAll('[data-erro]').forEach(function (el) { el.textContent = ''; });
            }

            function ajustarDocumento() {
                var nfe = tipo.value === 'nfe';
                campoNumero.style.display = nfe ? '' : 'none';
                document.getElementById('numero_documento').required = nfe;
            }

            document.getElementById('abrir-cotacao').addEventListener('click', abrir);
            document.getElementById('fechar-cotacao').addEventListener('click', fechar);
            document.getElementById('fechar-cotacao-rodape').addEventListener('click', fechar);
            modal.querySelectorAll('[data-fechar]').forEach(function (botao) {
                botao.addEventListener('click', fechar);
            });
            modal.addEventListener('click', function (evento) {
                if (evento.target === modal) fechar();
            });
            document.addEventListener('keydown', function (evento) {
                if (evento.key === 'Escape' && modal.classList.contains('aberto')) fechar();
                if (evento.key === 'Escape' && modalAcompanhar.classList.contains('aberto')) fecharAcompanhar();
            });
            tipo.addEventListener('change', ajustarDocumento);
            ajustarDocumento();

            function digitos(valor, limite) {
                var numeros = String(valor || '').replace(/\D/g, '');
                return limite ? numeros.slice(0, limite) : numeros;
            }

            function mascaraTelefone(valor) {
                var d = digitos(valor, 11);
                if (!d) return '';
                if (d.length < 3) return '(' + d;
                if (d.length <= 6) return '(' + d.slice(0, 2) + ') ' + d.slice(2);
                if (d.length <= 10) return '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6);
                return '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7);
            }

            function mascaraCep(valor) {
                var d = digitos(valor, 8);
                if (d.length <= 5) return d;
                return d.slice(0, 5) + '-' + d.slice(5);
            }

            function mascaraCpf(valor) {
                var d = digitos(valor, 11);
                if (d.length <= 3) return d;
                if (d.length <= 6) return d.slice(0, 3) + '.' + d.slice(3);
                if (d.length <= 9) return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6);
                return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6, 9) + '-' + d.slice(9);
            }

            function mascaraCnpj(valor) {
                var d = digitos(valor, 14);
                if (d.length <= 2) return d;
                if (d.length <= 5) return d.slice(0, 2) + '.' + d.slice(2);
                if (d.length <= 8) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5);
                if (d.length <= 12) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8);
                return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8, 12) + '-' + d.slice(12);
            }

            function mascaraDecimal(valor) {
                var digitosValor = String(valor || '').replace(/\D/g, '').replace(/^0+/, '').slice(0, 11);
                if (!digitosValor) return '';
                while (digitosValor.length < 3) digitosValor = '0' + digitosValor;
                var inteiro = digitosValor.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                return inteiro + ',' + digitosValor.slice(-2);
            }

            function aplicarDecimal(input, aoMudar) {
                input.addEventListener('input', function () {
                    var cursor = input.selectionStart || 0;
                    var noFim = cursor >= input.value.length;
                    var digitosAntes = input.value.slice(0, cursor).replace(/\D/g, '').length;
                    var formatado = mascaraDecimal(input.value);
                    input.value = formatado;
                    var posicao = formatado.length;
                    if (!noFim) {
                        posicao = 0;
                        var vistos = 0;
                        while (posicao < formatado.length && vistos < digitosAntes) {
                            if (/\d/.test(formatado.charAt(posicao))) vistos++;
                            posicao++;
                        }
                    }
                    input.setSelectionRange(posicao, posicao);
                    if (aoMudar) aoMudar();
                });
            }

            function aplicarMascara(input, formatar) {
                input.addEventListener('input', function () {
                    var posicao = input.selectionStart || 0;
                    var digitosAntes = digitos(input.value.slice(0, posicao));
                    var formatado = formatar(input.value);
                    input.value = formatado;
                    var novaPosicao = 0;
                    var vistos = 0;
                    while (novaPosicao < formatado.length && vistos < digitosAntes.length) {
                        if (/\d/.test(formatado.charAt(novaPosicao))) vistos++;
                        novaPosicao++;
                    }
                    input.setSelectionRange(novaPosicao, novaPosicao);
                });
            }

            function mascaraDocumento(lado) {
                return document.getElementById('tipo_pessoa_' + lado).value === 'cpf' ? mascaraCpf : mascaraCnpj;
            }

            function atualizarDocumento(lado) {
                var input = document.getElementById(lado === 'remetente' ? 'cnpj_remetente' : 'cnpj_destinatario');
                var cpf = document.getElementById('tipo_pessoa_' + lado).value === 'cpf';
                input.placeholder = cpf ? '000.000.000-00' : '00.000.000/0000-00';
                input.value = (cpf ? mascaraCpf : mascaraCnpj)(input.value);
            }

            aplicarMascara(document.getElementById('telefone_contato'), mascaraTelefone);
            aplicarMascara(document.getElementById('telefone_busca'), mascaraTelefone);
            aplicarMascara(document.getElementById('cep_remetente'), mascaraCep);
            aplicarMascara(document.getElementById('cep_destinatario'), mascaraCep);
            aplicarDecimal(document.getElementById('valor_nfe'));
            ['comprimento', 'largura', 'altura', 'peso'].forEach(function (id) {
                aplicarDecimal(document.getElementById(id), id === 'peso' ? null : atualizarCubagem);
            });
            aplicarMascara(document.getElementById('cnpj_remetente'), function (valor) {
                return mascaraDocumento('remetente')(valor);
            });
            aplicarMascara(document.getElementById('cnpj_destinatario'), function (valor) {
                return mascaraDocumento('destinatario')(valor);
            });
            document.getElementById('tipo_pessoa_remetente').addEventListener('change', function () {
                atualizarDocumento('remetente');
            });
            document.getElementById('tipo_pessoa_destinatario').addEventListener('change', function () {
                atualizarDocumento('destinatario');
            });

            function numeroMedida(valor) {
                valor = String(valor || '').trim().replace(/\s/g, '');
                var virgula = valor.lastIndexOf(',');
                var ponto = valor.lastIndexOf('.');
                if (virgula >= 0 && virgula > ponto) valor = valor.replace(/\./g, '').replace(',', '.');
                else if (ponto >= 0 && virgula >= 0) valor = valor.replace(/,/g, '');
                else if (virgula >= 0) valor = valor.replace(/\./g, '').replace(',', '.');
                else if (/^\d{1,3}(\.\d{3})+$/.test(valor)) valor = valor.replace(/\./g, '');
                var numero = parseFloat(valor);
                return isFinite(numero) ? numero : 0;
            }

            function formatarNumero(valor, casas) {
                var fixo = Math.abs(valor).toFixed(casas).split('.');
                fixo[0] = fixo[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                return (valor < 0 ? '-' : '') + fixo[0] + ',' + fixo[1];
            }

            function formatarM3(valor) {
                return formatarNumero(valor, 3);
            }

            function atualizarCubagem() {
                var comprimento = numeroMedida(document.getElementById('comprimento').value);
                var largura = numeroMedida(document.getElementById('largura').value);
                var altura = numeroMedida(document.getElementById('altura').value);
                var resultado = document.getElementById('cubagem_calculada');
                var texto = document.getElementById('calculo-cubagem');
                if (comprimento > 0 && largura > 0 && altura > 0) {
                    var cubagem = (comprimento * largura * altura) / 1000000;
                    resultado.value = formatarM3(cubagem);
                    texto.textContent = formatarNumero(comprimento, 2) + ' × ' + formatarNumero(largura, 2) + ' × ' + formatarNumero(altura, 2) + ' ÷ 1.000.000 = ' + formatarM3(cubagem) + ' m³';
                    return;
                }
                resultado.value = '';
                texto.textContent = 'Cubagem (m³) = comprimento × largura × altura ÷ 1.000.000';
            }

            ['comprimento', 'largura', 'altura'].forEach(function (id) {
                document.getElementById(id).addEventListener('input', atualizarCubagem);
            });

            form.addEventListener('submit', function (evento) {
                evento.preventDefault();
                if (enviando) return;
                enviando = true;
                limparErros();
                var botao = document.getElementById('enviar-cotacao');
                botao.disabled = true;

                fetch(@json(route('cotacao.store')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(form)
                }).then(function (resposta) {
                    return resposta.json().then(function (dados) {
                        return { ok: resposta.ok, dados: dados };
                    });
                }).then(function (resultado) {
                    if (!resultado.ok) {
                        var erros = (resultado.dados && resultado.dados.errors) || {};
                        Object.keys(erros).forEach(function (campo) {
                            var alvo = document.querySelector('[data-erro="' + campo + '"]');
                            if (alvo) alvo.textContent = erros[campo][0];
                        });
                        aviso.textContent = (resultado.dados && resultado.dados.message) || 'Não foi possível registrar a solicitação.';
                        aviso.style.display = 'block';
                        return;
                    }
                    document.getElementById('protocolo-cotacao').textContent = resultado.dados.protocolo;
                    document.getElementById('mensagem-sucesso').textContent = resultado.dados.mensagem;
                    blocoForm.style.display = 'none';
                    blocoOk.style.display = 'block';
                }).catch(function () {
                    aviso.textContent = 'Não foi possível registrar a solicitação. Tente novamente.';
                    aviso.style.display = 'block';
                }).finally(function () {
                    enviando = false;
                    botao.disabled = false;
                });
            });

            var modalAcompanhar = document.getElementById('modal-acompanhar');
            var formAcompanhar = document.getElementById('form-acompanhar');
            var avisoAcompanhar = document.getElementById('aviso-acompanhar');
            var listaAcompanhar = document.getElementById('lista-acompanhar');
            var vazioAcompanhar = document.getElementById('vazio-acompanhar');
            var consultando = false;

            function abrirAcompanhar() {
                modalAcompanhar.hidden = false;
                modalAcompanhar.classList.add('aberto');
                document.getElementById('protocolo_busca').focus();
            }

            function fecharAcompanhar() {
                modalAcompanhar.classList.remove('aberto');
                modalAcompanhar.hidden = true;
                formAcompanhar.reset();
                avisoAcompanhar.style.display = 'none';
                vazioAcompanhar.style.display = 'none';
                listaAcompanhar.innerHTML = '';
            }

            function textoResultado(rotulo, valor) {
                var linha = document.createElement('p');
                linha.append(rotulo + ': ');
                var forte = document.createElement('strong');
                forte.textContent = valor || '';
                linha.append(forte);
                return linha;
            }

            document.getElementById('abrir-acompanhar').addEventListener('click', abrirAcompanhar);
            document.getElementById('fechar-acompanhar').addEventListener('click', fecharAcompanhar);
            document.getElementById('fechar-acompanhar-rodape').addEventListener('click', fecharAcompanhar);
            modalAcompanhar.addEventListener('click', function (evento) {
                if (evento.target === modalAcompanhar) fecharAcompanhar();
            });

            formAcompanhar.addEventListener('submit', function (evento) {
                evento.preventDefault();
                if (consultando) return;
                consultando = true;
                avisoAcompanhar.style.display = 'none';
                vazioAcompanhar.style.display = 'none';
                listaAcompanhar.innerHTML = '';
                var botao = document.getElementById('buscar-cotacao');
                botao.disabled = true;
                var params = new URLSearchParams(new FormData(formAcompanhar));

                fetch(@json(route('cotacao.acompanhar')) + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function (resposta) {
                    return resposta.json().then(function (dados) {
                        return { ok: resposta.ok, dados: dados };
                    });
                }).then(function (resultado) {
                    if (!resultado.ok) {
                        avisoAcompanhar.textContent = (resultado.dados && resultado.dados.message) || 'Não foi possível consultar a cotação.';
                        avisoAcompanhar.style.display = 'block';
                        return;
                    }
                    var cotacoes = resultado.dados.cotacoes || [];
                    if (!cotacoes.length) {
                        vazioAcompanhar.style.display = 'block';
                        return;
                    }
                    cotacoes.forEach(function (cotacao) {
                        var card = document.createElement('article');
                        card.className = 'resultado-cotacao';
                        card.append(
                            textoResultado('Protocolo', cotacao.protocolo),
                            textoResultado('Status', cotacao.status),
                            textoResultado('Nome', cotacao.nome_contato),
                            textoResultado('Telefone', cotacao.telefone_contato),
                            textoResultado(cotacao.rotulo_remetente || 'CNPJ remetente', cotacao.cnpj_remetente),
                            textoResultado(cotacao.rotulo_destinatario || 'CNPJ destinatário', cotacao.cnpj_destinatario),
                            textoResultado('Registrada em', cotacao.registrada_em)
                        );
                        listaAcompanhar.append(card);
                    });
                }).catch(function () {
                    avisoAcompanhar.textContent = 'Não foi possível consultar a cotação. Tente novamente.';
                    avisoAcompanhar.style.display = 'block';
                }).finally(function () {
                    consultando = false;
                    botao.disabled = false;
                });
            });
        })();
    </script>
</body>
</html>
