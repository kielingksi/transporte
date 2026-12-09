@extends('layouts.app')

@section('title', 'Home RH')

@section('content')
<style>
    .miniatura-carreta-topo {
        display: flex;
        justify-content: center;
        margin: 0 0 4px;
    }

    .miniatura-carreta-topo img {
        display: block;
        width: 360px;
        height: 78px;
        object-fit: cover;
        object-position: center 52%;
        border-radius: 6px;
        pointer-events: none;
    }

    .home-acesso-rapido .btn {
        margin-bottom: 8px;
    }

    .ilustracao-acesso-rapido-nfe {
        margin-top: 12px;
        border: 1px solid #e4d4ff;
        border-radius: 12px;
        overflow: hidden;
        background: #0b0f19;
    }

    html.tema-azul .ilustracao-acesso-rapido-nfe {
        border-color: #e9edf7;
    }

    .ilustracao-acesso-rapido-nfe img {
        display: block;
        width: 100%;
        height: auto;
    }

    .cabecalho-consulta-transportes {
        padding: 4px 8px !important;
    }

    html:not(.tema-azul) .card > .card-header.cabecalho-consulta-transportes {
        border-bottom: 1px solid #e4d4ff !important;
    }

    html.tema-azul .card > .card-header.cabecalho-consulta-transportes {
        border-bottom: 1px solid #e9edf7 !important;
    }

    .linha-cabecalho-consulta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
    }

    .linha-historico-telefonia {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
    }

    .linha-historico-telefonia .titulo-linha-consulta {
        grid-column: 1;
        justify-self: start;
    }

    .linha-historico-telefonia .botoes-linha-consulta {
        grid-column: 2;
        justify-self: center;
        justify-content: center;
        width: auto;
        flex: none;
    }

    .botoes-linha-consulta {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 6px;
        flex: 0 0 auto;
    }

    .titulo-linha-consulta {
        float: none !important;
        display: block;
        width: auto;
        flex: 1 1 auto;
        min-width: 0;
        margin: 0;
        padding: 0;
        border: 0;
        text-align: left !important;
        font-family: "Source Sans Pro", sans-serif !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        line-height: 1.3;
    }

    .titulo-linha-consulta i {
        margin-right: 8px;
    }

    .btn-menu-inicial-transportes {
        background: #1a5276 !important;
        color: #ffffff !important;
    }

    .btn-menu-inicial-transportes:hover {
        background: #154360 !important;
        color: #ffffff !important;
    }

    .btn-apresentacao-rh {
        background: #b9770e !important;
        color: #ffffff !important;
    }

    .btn-apresentacao-rh:hover {
        background: #9a640c !important;
        color: #ffffff !important;
    }

    .barra-apresentacao {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }

    .grupo-modo-apresentacao .btn {
        min-width: 96px;
    }

    #painel-apresentacao-rh .grupo-modo-apresentacao .btn.ativo {
        background: #148f77 !important;
        border-color: #148f77 !important;
        color: #ffffff !important;
    }

    #painel-apresentacao-rh.modo-slides .grupo-modo-apresentacao .btn.ativo {
        background: #1a5276 !important;
        border-color: #1a5276 !important;
        color: #ffffff !important;
    }

    .palco-apresentacao {
        position: relative;
        min-height: 480px;
        border-radius: 12px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        perspective: 2400px;
        background: radial-gradient(ellipse at center, #1c2b4a 0%, #0b0f19 72%);
    }

    .status-apresentacao {
        position: absolute;
        z-index: 4;
        color: #dbe7f3;
        font-size: 14px;
        text-align: center;
        padding: 12px 16px;
    }

    .livro-apresentacao {
        display: flex;
        align-items: stretch;
        justify-content: center;
        position: relative;
        transform-style: preserve-3d;
        z-index: 1;
    }

    .livro-apresentacao::before {
        content: "";
        position: absolute;
        left: 50%;
        top: 0;
        bottom: 0;
        width: 28px;
        transform: translateX(-50%);
        background: linear-gradient(90deg, rgba(0, 0, 0, 0), rgba(0, 0, 0, 0.38), rgba(0, 0, 0, 0));
        pointer-events: none;
        z-index: 3;
    }

    .livro-apresentacao.capa::before,
    .modo-slides .livro-apresentacao::before {
        display: none;
    }

    .livro-apresentacao.capa .folha-esq,
    .modo-slides .folha-esq {
        display: none;
    }

    .folha-apresentacao {
        position: relative;
        background: #f7f4ee;
        box-shadow: 0 14px 34px rgba(0, 0, 0, 0.38);
        transform-style: preserve-3d;
        transition: transform 0.55s cubic-bezier(0.4, 0.05, 0.2, 1), opacity 0.28s ease;
    }

    .folha-dir {
        transform-origin: left center;
    }

    .folha-esq {
        transform-origin: right center;
    }

    .folha-apresentacao img {
        display: block;
        width: auto;
        height: auto;
        max-height: min(68vh, 620px);
        max-width: min(38vw, 520px);
        background: #ffffff;
        backface-visibility: hidden;
        user-select: none;
        -webkit-user-drag: none;
    }

    #painel-apresentacao-rh .btn-outline-light {
        color: #dbe7f3 !important;
        border-color: #7eb6ff !important;
        background: transparent;
    }

    .folha-apresentacao::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, #f3ecdf, #d9d0c1);
        transform: rotateY(180deg);
        backface-visibility: hidden;
    }

    .folha-vazia {
        background: transparent;
        box-shadow: none;
    }

    .folha-vazia img,
    .folha-vazia::after {
        visibility: hidden;
    }

    .modo-revista .folha-dir.vira-dir {
        transform: rotateY(-180deg);
        z-index: 4;
    }

    .modo-revista .folha-esq.vira-esq {
        transform: rotateY(180deg);
        z-index: 4;
    }

    .modo-slides .folha-dir img {
        max-height: min(72vh, 740px);
        max-width: min(78vw, 1080px);
    }

    .modo-slides .folha-dir.sai-esq {
        transform: translateX(-42px);
        opacity: 0;
    }

    .modo-slides .folha-dir.sai-dir {
        transform: translateX(42px);
        opacity: 0;
    }

    .folha-apresentacao.sem-transicao {
        transition: none !important;
    }

    .zona-pagina {
        position: absolute;
        top: 50%;
        width: 42px;
        height: 42px;
        margin-top: -21px;
        border-radius: 50%;
        border: 1px solid rgba(255, 255, 255, 0.45);
        background: rgba(11, 15, 25, 0.88);
        color: #ffffff;
        z-index: 5;
        font-size: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .zona-pagina:hover {
        background: #1a5276;
        color: #ffffff;
    }

    .zona-anterior {
        left: 12px;
    }

    .zona-proxima {
        right: 12px;
    }

    .zona-pagina:disabled {
        opacity: 0.25;
        cursor: default;
    }

    .rodape-apresentacao {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 10px;
        color: #dbe7f3;
        font-size: 13px;
    }

    .rodape-apresentacao span:last-child {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    #painel-apresentacao-rh.tela-cheia:not(.d-none) {
        position: fixed;
        inset: 0;
        z-index: 3000;
        margin: 0;
        border-radius: 0;
        display: flex !important;
        flex-direction: column;
        background: #0b0f19;
    }

    #painel-apresentacao-rh.tela-cheia .card-body {
        flex: 1;
        min-height: 0;
        display: flex;
        flex-direction: column;
    }

    #painel-apresentacao-rh.tela-cheia .palco-apresentacao {
        flex: 1;
        min-height: 0;
        border-radius: 0;
    }

    #painel-apresentacao-rh.tela-cheia .livro-apresentacao,
    #painel-apresentacao-rh.tela-cheia .folha-apresentacao {
        max-height: 100%;
    }

    #painel-apresentacao-rh.tela-cheia .folha-apresentacao img {
        max-height: calc(100vh - 210px);
        max-width: calc(50vw - 90px);
    }

    #painel-apresentacao-rh.tela-cheia.modo-slides .folha-dir img {
        max-height: calc(100vh - 210px);
        max-width: calc(100vw - 120px);
    }

    .btn-contratos-rh {
        background: #922b21 !important;
        color: #ffffff !important;
    }

    .btn-contratos-rh:hover,
    .btn-contratos-rh.ativo {
        background: #7b241c !important;
        color: #ffffff !important;
    }

    #painel-contratos-rh .corpo-contrato-acordo {
        padding: 8px 12px 24px;
    }

    #carta-contrato-acordo-rh {
        width: min(210mm, 100%);
        background: #ffffff;
        color: #111111;
        font-family: "Times New Roman", Times, serif;
        padding: 14mm 16mm 16mm;
        border: 1px solid #d9d9d9;
    }

    #carta-contrato-acordo-rh .titulo-contrato,
    #carta-contrato-acordo-rh .subtitulo-contrato,
    #carta-contrato-acordo-rh p,
    #carta-contrato-acordo-rh strong {
        margin: 0;
        color: #111111 !important;
    }

    #carta-contrato-acordo-rh .titulo-contrato {
        display: block;
        font-size: 18px;
        font-weight: 700;
        line-height: 1.3;
        text-align: center;
    }

    #carta-contrato-acordo-rh .subtitulo-contrato {
        display: block;
        margin-top: 2px;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.3;
        text-align: center;
    }

    #carta-contrato-acordo-rh p {
        margin-top: 10px;
        font-size: 13px;
        line-height: 1.35;
        text-align: justify;
    }

    #carta-contrato-acordo-rh table {
        width: 100%;
        margin-top: 12px;
        border-collapse: collapse;
    }

    #carta-contrato-acordo-rh th,
    #carta-contrato-acordo-rh td {
        border: 1px solid #222222;
        padding: 4px 6px;
        vertical-align: middle;
        font-size: 13px;
        color: #111111;
    }

    #carta-contrato-acordo-rh th {
        width: 1%;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    #carta-contrato-acordo-rh .dia-vencimento input {
        width: 48px;
        border-bottom: 1px solid #222222;
        text-align: center;
    }

    #carta-contrato-acordo-rh input {
        width: 100%;
        border: 0;
        border-bottom: 1px solid transparent;
        background: transparent;
        color: #111111;
        font-family: "Times New Roman", Times, serif;
        font-size: 13px;
        padding: 1px 2px;
    }

    #carta-contrato-acordo-rh input:focus {
        outline: none;
        border-bottom-color: #922b21;
        background: #fff8f7;
    }

    #carta-contrato-acordo-rh .data-contrato {
        margin-top: 4em;
        text-align: left;
    }

    #carta-contrato-acordo-rh .data-contrato input {
        width: 88px;
        border-bottom: 1px solid #222222;
        text-align: center;
    }

    #carta-contrato-acordo-rh .assinaturas-contrato {
        display: flex;
        justify-content: space-between;
        gap: 32px;
        margin-top: 4.1em;
    }

    #carta-contrato-acordo-rh .assinatura-contrato {
        width: 240px;
        border-top: 1px solid #222222;
        padding-top: 4px;
        font-size: 12px;
        font-weight: 700;
        color: #111111;
    }

    #painel-contratos-rh .lista-contratos-acordo {
        width: min(210mm, 100%);
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 12px;
    }

    #painel-contratos-rh .lista-contratos-acordo .vazio-contratos-acordo {
        font-size: 12px;
        color: #d5d8dc;
    }

    #painel-contratos-rh .item-contrato-acordo {
        border: 1px solid #922b21;
        background: transparent;
        color: #f5e6e4;
        border-radius: 6px;
        padding: 4px 10px;
        font-size: 12px;
    }

    #painel-contratos-rh .item-contrato-acordo.ativo {
        background: #922b21;
        color: #ffffff;
    }

    #painel-contratos-rh .acoes-contrato {
        width: min(210mm, 100%);
        margin-top: 14px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    #btn-salvar-contrato-acordo-rh {
        background: #196f3d !important;
        border-color: #196f3d !important;
        color: #ffffff !important;
    }

    #btn-novo-contrato-acordo-rh {
        background: #922b21 !important;
        border-color: #922b21 !important;
        color: #ffffff !important;
    }

    #btn-imprimir-contrato-acordo-rh {
        background: #1a5276 !important;
        border-color: #1a5276 !important;
        color: #ffffff !important;
    }

    #aviso-contrato-acordo-rh {
        font-size: 12px;
        color: #d5d8dc;
    }

    @media print {
        @page {
            size: A4;
            margin: 12mm;
        }

        .main-header,
        .main-sidebar,
        .main-footer,
        .miniatura-carreta-topo,
        .col-md-2,
        #painel-historico-home,
        #painel-rh-home,
        #painel-apresentacao-rh,
        #painel-contratos-rh .card-header,
        #painel-contratos-rh .lista-contratos-acordo,
        #painel-contratos-rh .acoes-contrato,
        .modal {
            display: none !important;
        }

        html,
        body,
        .wrapper,
        .content-wrapper,
        .content,
        .container-fluid,
        .row,
        .col-md-10,
        #painel-contratos-rh,
        #painel-contratos-rh .card,
        #painel-contratos-rh .card-body,
        #painel-contratos-rh .corpo-contrato-acordo {
            display: block !important;
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            min-height: 0 !important;
            height: auto !important;
            border: 0 !important;
            box-shadow: none !important;
            overflow: visible !important;
        }

        #carta-contrato-acordo-rh {
            position: static;
            width: 100%;
            border: 0;
            padding: 0;
        }

        #carta-contrato-acordo-rh,
        #carta-contrato-acordo-rh * {
            color: #000000 !important;
        }

        #carta-contrato-acordo-rh input {
            border-bottom-color: transparent;
            background: transparent !important;
            color: #000000 !important;
        }

        #carta-contrato-acordo-rh .data-contrato input,
        #carta-contrato-acordo-rh .dia-vencimento input {
            border-bottom-color: #222222;
        }
    }
</style>

<div class="miniatura-carreta-topo">
    <img src="{{ asset('img/entrada/miniatura-carreta.jpg') }}?v=2" alt="Carreta">
</div>

<div class="row">
    <div class="col-md-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-bolt me-2"></i>Acesso Rápido
                </h3>
            </div>
            <div class="card-body home-acesso-rapido">
                <button type="button" class="btn btn-primary btn-sm btn-block" id="btn-rh-home" title="Abrir o cadastro de colaboradores">
                    <i class="fas fa-id-badge me-1"></i>Colaborador
                </button>
                <button type="button" class="btn btn-sm btn-block btn-apresentacao-rh" id="btn-apresentacao-rh-home" title="Abrir a apresentação">
                    <i class="fas fa-book-open me-1"></i>Apresentação
                </button>
                <button type="button" class="btn btn-sm btn-block btn-contratos-rh" id="btn-contratos-rh-home" title="Abrir o acordo de pagamento das parcelas do acordo trabalhista">
                    <i class="fas fa-file-signature me-1"></i>Contratos
                </button>
                <button type="button" class="btn btn-secondary btn-sm btn-block d-none" id="btn-voltar-historico-home" title="Voltar à home de RH">
                    <i class="fas fa-history me-1"></i>Home RH
                </button>
            </div>
        </div>
        <div class="ilustracao-acesso-rapido-nfe" id="ilustracao-acesso-rapido-nfe">
            <img id="ilustracao-rh-colaborador" src="{{ asset('img/acesso-nfe/rh.jpg') }}" alt="RH">
            <img id="ilustracao-rh-apresentacao" class="d-none" src="{{ asset('img/acesso-nfe/apresentacao.jpg') }}" alt="Apresentação de slides">
        </div>
    </div>

    <div class="col-md-10">
        <div class="card" id="painel-historico-home">
            <div class="card-header cabecalho-consulta-transportes">
                <div class="linha-cabecalho-consulta linha-historico-telefonia">
                    <h3 class="card-title mb-0 titulo-linha-consulta">
                        <i class="fas fa-id-badge me-2"></i>Home RH
                    </h3>
                    <div class="botoes-linha-consulta">
                        <a href="{{ route('home.transportadora') }}" class="btn btn-sm btn-menu-inicial-transportes" title="Abrir a home de transportes">
                            <i class="fas fa-home me-1"></i>Home Transportes
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <p class="text-muted mb-0">Use o Acesso Rápido para abrir o cadastro de colaboradores, a apresentação ou os contratos.</p>
            </div>
        </div>

        @include('home.partials.rh')

        <div class="card d-none" id="painel-apresentacao-rh">
            <div class="card-header cabecalho-consulta-transportes">
                <div class="linha-cabecalho-consulta">
                    <h3 class="card-title mb-0 titulo-linha-consulta">
                        <i class="fas fa-book-open me-2"></i>Apresentação
                    </h3>
                </div>
            </div>
            <div class="card-body">
                <div class="barra-apresentacao">
                    <div class="btn-group btn-group-sm grupo-modo-apresentacao" role="group" aria-label="Modo de visualização">
                        <button type="button" class="btn btn-outline-light ativo" id="btn-modo-revista-rh" title="Ver como revista eletrônica">
                            <i class="fas fa-book-open me-1"></i>Revista
                        </button>
                        <button type="button" class="btn btn-outline-light" id="btn-modo-slides-rh" title="Ver como slides">
                            <i class="fas fa-desktop me-1"></i>Slides
                        </button>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-light" id="btn-tela-cheia-apresentacao-rh" title="Ampliar a apresentação">
                        <i class="fas fa-expand me-1"></i>Tela cheia
                    </button>
                </div>
                <div class="palco-apresentacao" id="palco-apresentacao-rh">
                    <div class="status-apresentacao" id="status-apresentacao-rh">Abrindo a apresentação...</div>
                    <button type="button" class="zona-pagina zona-anterior" id="btn-anterior-apresentacao-rh" title="Página anterior" aria-label="Página anterior">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <div class="livro-apresentacao capa" id="livro-apresentacao-rh">
                        <div class="folha-apresentacao folha-esq" id="folha-esq-apresentacao"></div>
                        <div class="folha-apresentacao folha-dir" id="folha-dir-apresentacao"></div>
                    </div>
                    <button type="button" class="zona-pagina zona-proxima" id="btn-proxima-apresentacao-rh" title="Próxima página" aria-label="Próxima página">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                <div class="rodape-apresentacao">
                    <span id="indicador-apresentacao-rh">Página 1</span>
                    <span>Kieling Strategic Logistics Partnership</span>
                </div>
            </div>
        </div>

        <div class="card d-none" id="painel-contratos-rh">
            <div class="card-header cabecalho-consulta-transportes">
                <div class="linha-cabecalho-consulta">
                    <h3 class="card-title mb-0 titulo-linha-consulta">
                        <i class="fas fa-file-signature me-2"></i>Acordo de pagamento sem multa
                    </h3>
                </div>
            </div>
            <div class="card-body corpo-contrato-acordo">
                <div class="lista-contratos-acordo" id="lista-contratos-acordo">
                    <span class="vazio-contratos-acordo">Nenhum contrato salvo.</span>
                </div>
                <article id="carta-contrato-acordo-rh">
                    <div class="titulo-contrato">Acordo de pagamento de parcelas sem multa</div>
                    <div class="subtitulo-contrato">(REFERENTE AO ACORDO TRABALHISTA)</div>
                    <p>Pelo presente instrumento particular, o RECLAMANTE e a EMPRESA firmam entre si o presente acordo para o pagamento, sem multa, das parcelas do acordo trabalhista informado neste documento.</p>

                    <table>
                        <tbody>
                            <tr>
                                <th>RECLAMANTE</th>
                                <td colspan="3"><input type="text" id="aco-reclamante-nome" maxlength="120" autocomplete="name" aria-label="Nome do reclamante"></td>
                            </tr>
                            <tr>
                                <th>CPF</th>
                                <td><input type="text" id="aco-reclamante-cpf" maxlength="14" aria-label="CPF do reclamante"></td>
                            </tr>
                            <tr>
                                <th>NÚMERO DO PROCESSO</th>
                                <td><input type="text" id="aco-processo" maxlength="40" aria-label="Número do processo"></td>
                            </tr>
                        </tbody>
                    </table>

                    <p><strong>EMPRESA:</strong> Kieling Soluções Integradas, inscrita no CNPJ sob o n. 55.123.349/0001-02, com endereço na Rua Nilo Milano, n. 122, Bairro Lara, Alegrete/RS, neste ato denominada EMPRESA.</p>
                    <p><strong>Cláusula 1 — Do objeto.</strong> As partes firmam o presente acordo para o pagamento das parcelas do acordo trabalhista informado neste instrumento, relativo ao processo acima identificado.</p>

                    <table>
                        <tbody>
                            <tr>
                                <th>VENCIMENTO NO MÊS</th>
                                <td class="dia-vencimento">todo dia <input type="text" id="aco-dia-vencimento" maxlength="2" aria-label="Dia do vencimento no mês"> de cada mês</td>
                            </tr>
                            <tr>
                                <th>DATA DE PRORROGAÇÃO SEM MULTA</th>
                                <td class="dia-vencimento">todo dia <input type="text" id="aco-dia-prorrogacao" maxlength="2" aria-label="Dia da prorrogação sem multa"> de cada mês</td>
                            </tr>
                        </tbody>
                    </table>

                    <p><strong>Cláusula 2 — Do vencimento e da prorrogação sem multa.</strong> As parcelas do acordo trabalhista vencem no dia do mês informado neste instrumento. O RECLAMANTE concede à EMPRESA a prorrogação do pagamento até o dia do mês informado na data de prorrogação sem multa. O pagamento efetuado até esse dia de cada mês ocorre sem multa, sem juros e sem penalidade, e o RECLAMANTE isenta a EMPRESA do pagamento de multa, juros ou penalidade sobre essas parcelas.</p>
                    <p><strong>Cláusula 3 — Da abrangência.</strong> O presente instrumento não altera os demais termos do acordo trabalhista informado, salvo o vencimento no dia do mês ajustado e a isenção de multa, juros e penalidade no pagamento realizado até o dia de prorrogação de cada mês.</p>
                    <p>E, por estarem justas e acordadas, as partes assinam o presente instrumento em duas vias de igual teor.</p>
                    <p class="data-contrato">Alegrete, <input type="text" id="aco-dia" maxlength="2" aria-label="Dia"> de <input type="text" id="aco-mes" maxlength="12" aria-label="Mês"> de <input type="text" id="aco-ano" maxlength="4" aria-label="Ano">.</p>
                    <div class="assinaturas-contrato">
                        <div class="assinatura-contrato">RECLAMANTE</div>
                        <div class="assinatura-contrato">EMPRESA</div>
                    </div>
                </article>
                <div class="acoes-contrato">
                    <button type="button" class="btn btn-sm" id="btn-salvar-contrato-acordo-rh" title="Salvar este contrato">
                        <i class="fas fa-save me-1"></i>Salvar
                    </button>
                    <button type="button" class="btn btn-sm" id="btn-novo-contrato-acordo-rh" title="Abrir um contrato em branco">
                        <i class="fas fa-plus me-1"></i>Novo contrato
                    </button>
                    <button type="button" class="btn btn-sm" id="btn-imprimir-contrato-acordo-rh" title="Imprimir o acordo preenchido">
                        <i class="fas fa-print me-1"></i>Imprimir
                    </button>
                    <span id="aviso-contrato-acordo-rh"></span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
$(function () {
    var csrfTokenHome = @json(csrf_token());

    function formatarMoedaHome(valor) {
        return 'R$ ' + parseFloat(valor || 0).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function formatarMascaraMoedaNfse(valor) {
        var digitos = String(valor || '').replace(/\D/g, '');
        if (digitos === '') {
            return '';
        }
        digitos = digitos.replace(/^0+(?=\d)/, '');
        while (digitos.length < 3) {
            digitos = '0' + digitos;
        }
        var centavos = digitos.slice(-2);
        var inteiro = digitos.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return inteiro + ',' + centavos;
    }

    function valorParaMascaraMoedaNfse(valor) {
        var texto = String(valor || '').trim();
        if (texto === '') {
            return '';
        }
        var limpo = texto.replace(/[^\d,.\-]/g, '');
        var numero;
        if (limpo.indexOf(',') !== -1) {
            if (limpo.indexOf('.') !== -1) {
                limpo = limpo.replace(/\./g, '').replace(',', '.');
            } else {
                limpo = limpo.replace(',', '.');
            }
            numero = parseFloat(limpo);
        } else {
            numero = parseFloat(limpo);
        }
        if (isNaN(numero)) {
            return formatarMascaraMoedaNfse(texto);
        }
        return formatarMascaraMoedaNfse(String(Math.round(Math.abs(numero) * 100)));
    }

    function rotuloVoltarConsultaAtualHome() {
        $('#btn-voltar-historico-home')
            .html('<i class="fas fa-history me-1"></i>Home RH')
            .attr('title', 'Voltar à home de RH');
    }

    function ilustracaoAcessoRapidoNfe(painel) {
        var apresentacao = painel === 'apresentacao';
        $('#ilustracao-rh-apresentacao').toggleClass('d-none', !apresentacao);
        $('#ilustracao-rh-colaborador').toggleClass('d-none', apresentacao);
    }

    function mostrarPainelHistoricoHome() {
        $('#painel-rh-home, #painel-apresentacao-rh, #painel-contratos-rh').addClass('d-none');
        $('#painel-apresentacao-rh').removeClass('tela-cheia');
        $('#painel-historico-home').removeClass('d-none');
        $('#btn-rh-home, #btn-apresentacao-rh-home, #btn-contratos-rh-home').removeClass('d-none');
        $('#btn-voltar-historico-home').addClass('d-none');
        ilustracaoAcessoRapidoNfe('rh');
    }

    $('#btn-voltar-historico-home').on('click', function () {
        mostrarPainelHistoricoHome();
    });

    @include('home.partials.rh-scripts')

    var abrirPainelRhOriginal = mostrarPainelRhHome;
    mostrarPainelRhHome = function () {
        abrirPainelRhOriginal();
        $('#painel-apresentacao-rh, #painel-contratos-rh').addClass('d-none');
        $('#painel-apresentacao-rh').removeClass('tela-cheia');
        $('#btn-apresentacao-rh-home, #btn-contratos-rh-home').addClass('d-none');
    };

    var urlApresentacaoRh = @json(asset('apresentacoes/kieling-parceria-logistica.pdf'));
    var paginasApresentacao = [];
    var apresentacaoPdfPronta = false;
    var apresentacaoCarregando = false;
    var modoApresentacao = 'revista';
    var spreadApresentacao = 0;
    var slideApresentacao = 0;
    var virandoApresentacao = false;

    function totalSpreadsApresentacao() {
        var total = paginasApresentacao.length;
        if (total <= 1) {
            return 1;
        }
        return 1 + Math.ceil((total - 1) / 2);
    }

    function paginasDoSpreadApresentacao(spread) {
        if (spread <= 0) {
            return { esquerda: -1, direita: 0, capa: true };
        }
        var esquerda = (spread - 1) * 2 + 1;
        var direita = esquerda + 1;
        return {
            esquerda: esquerda < paginasApresentacao.length ? esquerda : -1,
            direita: direita < paginasApresentacao.length ? direita : -1,
            capa: false
        };
    }

    function indiceAtualApresentacao() {
        return modoApresentacao === 'slides' ? slideApresentacao : spreadApresentacao;
    }

    function limiteAtualApresentacao() {
        if (!paginasApresentacao.length) {
            return 0;
        }
        if (modoApresentacao === 'slides') {
            return paginasApresentacao.length - 1;
        }
        return totalSpreadsApresentacao() - 1;
    }

    function preencherFolhaApresentacao(id, indice) {
        var folha = document.getElementById(id);
        if (!folha) {
            return;
        }
        var img = folha.querySelector('img');
        if (!img) {
            img = document.createElement('img');
            img.alt = '';
            folha.appendChild(img);
        }
        if (indice < 0 || indice >= paginasApresentacao.length) {
            folha.classList.add('folha-vazia');
            img.removeAttribute('src');
            img.alt = '';
            return;
        }
        folha.classList.remove('folha-vazia');
        img.src = paginasApresentacao[indice];
        img.alt = 'Página ' + (indice + 1);
    }

    function textoIndicadorApresentacao() {
        var total = paginasApresentacao.length;
        if (!total) {
            return 'Apresentação';
        }
        if (modoApresentacao === 'slides') {
            return 'Slide ' + (slideApresentacao + 1) + ' de ' + total;
        }
        if (spreadApresentacao <= 0) {
            return 'Capa · 1 de ' + total;
        }
        var folhas = paginasDoSpreadApresentacao(spreadApresentacao);
        var inicio = folhas.esquerda + 1;
        var fim = folhas.direita >= 0 ? folhas.direita + 1 : inicio;
        if (fim === inicio) {
            return 'Página ' + inicio + ' de ' + total;
        }
        return 'Páginas ' + inicio + '–' + fim + ' de ' + total;
    }

    function atualizarControlesApresentacao() {
        var noInicio = indiceAtualApresentacao() <= 0;
        var noFim = indiceAtualApresentacao() >= limiteAtualApresentacao();
        $('#btn-anterior-apresentacao-rh').prop('disabled', !apresentacaoPdfPronta || noInicio || virandoApresentacao);
        $('#btn-proxima-apresentacao-rh').prop('disabled', !apresentacaoPdfPronta || noFim || virandoApresentacao);
        $('#indicador-apresentacao-rh').text(textoIndicadorApresentacao());
        $('#btn-modo-revista-rh').toggleClass('ativo', modoApresentacao === 'revista');
        $('#btn-modo-slides-rh').toggleClass('ativo', modoApresentacao === 'slides');
        var cheia = $('#painel-apresentacao-rh').hasClass('tela-cheia');
        $('#btn-tela-cheia-apresentacao-rh').html(
            cheia
                ? '<i class="fas fa-compress me-1"></i>Sair da tela cheia'
                : '<i class="fas fa-expand me-1"></i>Tela cheia'
        );
    }

    function desenharApresentacao() {
        var livro = document.getElementById('livro-apresentacao-rh');
        $('#painel-apresentacao-rh')
            .toggleClass('modo-revista', modoApresentacao === 'revista')
            .toggleClass('modo-slides', modoApresentacao === 'slides');
        if (modoApresentacao === 'slides') {
            livro.classList.remove('capa');
            preencherFolhaApresentacao('folha-dir-apresentacao', slideApresentacao);
            preencherFolhaApresentacao('folha-esq-apresentacao', -1);
        } else {
            var folhas = paginasDoSpreadApresentacao(spreadApresentacao);
            livro.classList.toggle('capa', !!folhas.capa);
            preencherFolhaApresentacao('folha-esq-apresentacao', folhas.esquerda);
            preencherFolhaApresentacao('folha-dir-apresentacao', folhas.direita);
        }
        atualizarControlesApresentacao();
    }

    function definirModoApresentacao(modo) {
        if (modo === modoApresentacao) {
            return;
        }
        modoApresentacao = modo;
        if (!paginasApresentacao.length) {
            atualizarControlesApresentacao();
            return;
        }
        if (modo === 'slides') {
            slideApresentacao = spreadApresentacao <= 0
                ? 0
                : Math.min(paginasApresentacao.length - 1, (spreadApresentacao - 1) * 2 + 1);
        } else if (slideApresentacao <= 0) {
            spreadApresentacao = 0;
        } else {
            spreadApresentacao = 1 + Math.floor((slideApresentacao - 1) / 2);
        }
        desenharApresentacao();
    }

    function virarFolhaApresentacao(direcao, depois) {
        virandoApresentacao = true;
        atualizarControlesApresentacao();
        var folha = modoApresentacao === 'slides' || direcao > 0
            ? document.getElementById('folha-dir-apresentacao')
            : document.getElementById('folha-esq-apresentacao');
        var classe = modoApresentacao === 'slides'
            ? (direcao > 0 ? 'sai-esq' : 'sai-dir')
            : (direcao > 0 ? 'vira-dir' : 'vira-esq');
        folha.classList.add(classe);
        window.setTimeout(function () {
            folha.classList.add('sem-transicao');
            folha.classList.remove(classe);
            depois();
            window.requestAnimationFrame(function () {
                folha.classList.remove('sem-transicao');
                virandoApresentacao = false;
                atualizarControlesApresentacao();
            });
        }, modoApresentacao === 'slides' ? 280 : 540);
    }

    function navegarApresentacao(direcao) {
        if (!apresentacaoPdfPronta || virandoApresentacao) {
            return;
        }
        var atual = indiceAtualApresentacao();
        var proximo = atual + direcao;
        if (proximo < 0 || proximo > limiteAtualApresentacao()) {
            return;
        }
        virarFolhaApresentacao(direcao, function () {
            if (modoApresentacao === 'slides') {
                slideApresentacao = proximo;
            } else {
                spreadApresentacao = proximo;
            }
            desenharApresentacao();
        });
    }

    function renderizarPaginaApresentacao(pdf, numero) {
        return pdf.getPage(numero).then(function (page) {
            var viewport = page.getViewport({ scale: 1.7 });
            var canvas = document.createElement('canvas');
            var ctx = canvas.getContext('2d', { alpha: false });
            canvas.width = viewport.width;
            canvas.height = viewport.height;
            return page.render({ canvasContext: ctx, viewport: viewport }).promise.then(function () {
                return new Promise(function (resolve, reject) {
                    canvas.toBlob(function (blob) {
                        if (!blob) {
                            reject(new Error('Não foi possível montar a página ' + numero + '.'));
                            return;
                        }
                        resolve(URL.createObjectURL(blob));
                    }, 'image/jpeg', 0.9);
                });
            });
        });
    }

    function renderizarPaginasApresentacao(pdf, numero, acumulado) {
        if (numero > pdf.numPages) {
            return Promise.resolve(acumulado);
        }
        $('#status-apresentacao-rh').text('Abrindo a apresentação... ' + numero + ' de ' + pdf.numPages);
        return renderizarPaginaApresentacao(pdf, numero).then(function (url) {
            acumulado.push(url);
            return renderizarPaginasApresentacao(pdf, numero + 1, acumulado);
        });
    }

    function carregarApresentacaoRh() {
        if (apresentacaoPdfPronta) {
            desenharApresentacao();
            return;
        }
        if (apresentacaoCarregando) {
            return;
        }
        if (!window.pdfjsLib) {
            $('#status-apresentacao-rh').text('Não foi possível abrir o leitor da apresentação.');
            return;
        }
        apresentacaoCarregando = true;
        $('#status-apresentacao-rh').removeClass('d-none').text('Abrindo a apresentação...');
        window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        window.pdfjsLib.getDocument({ url: urlApresentacaoRh }).promise
            .then(function (pdf) {
                return renderizarPaginasApresentacao(pdf, 1, []);
            })
            .then(function (urls) {
                paginasApresentacao = urls;
                apresentacaoPdfPronta = true;
                $('#status-apresentacao-rh').addClass('d-none');
                desenharApresentacao();
            })
            .catch(function () {
                $('#status-apresentacao-rh').removeClass('d-none').text('Não foi possível abrir a apresentação.');
            })
            .then(function () {
                apresentacaoCarregando = false;
            });
    }

    function mostrarPainelApresentacaoRh() {
        $('#painel-historico-home, #painel-rh-home, #painel-contratos-rh').addClass('d-none');
        $('#painel-apresentacao-rh').removeClass('d-none');
        $('#btn-rh-home, #btn-apresentacao-rh-home, #btn-contratos-rh-home').addClass('d-none');
        rotuloVoltarConsultaAtualHome();
        $('#btn-voltar-historico-home').removeClass('d-none');
        ilustracaoAcessoRapidoNfe('apresentacao');
        modoApresentacao = 'revista';
        spreadApresentacao = 0;
        slideApresentacao = 0;
        desenharApresentacao();
        carregarApresentacaoRh();
    }

    function mostrarPainelContratosRh() {
        $('#painel-historico-home, #painel-rh-home, #painel-apresentacao-rh').addClass('d-none');
        $('#painel-apresentacao-rh').removeClass('tela-cheia');
        $('#painel-contratos-rh').removeClass('d-none');
        $('#btn-rh-home, #btn-apresentacao-rh-home, #btn-contratos-rh-home').addClass('d-none');
        rotuloVoltarConsultaAtualHome();
        $('#btn-voltar-historico-home').removeClass('d-none');
        ilustracaoAcessoRapidoNfe('rh');
        carregarAcordosRh();
    }

    var routeAcordosListarRh = @json(Route::has('transportadora.rh.acordos.listar') ? route('transportadora.rh.acordos.listar') : '');
    var routeAcordosSalvarRh = @json(Route::has('transportadora.rh.acordos.salvar') ? route('transportadora.rh.acordos.salvar') : '');
    var acordosRh = [];
    var acordoAtualId = '';

    function textoAcordoRh(valor) {
        return valor == null ? '' : String(valor);
    }

    function lerAcordoRh() {
        return {
            id: acordoAtualId,
            reclamante_nome: $('#aco-reclamante-nome').val(),
            reclamante_cpf: $('#aco-reclamante-cpf').val(),
            numero_processo: $('#aco-processo').val(),
            dia_vencimento: $('#aco-dia-vencimento').val(),
            dia_prorrogacao: $('#aco-dia-prorrogacao').val(),
            dia: $('#aco-dia').val(),
            mes: $('#aco-mes').val(),
            ano: $('#aco-ano').val()
        };
    }

    function acordoRhTemTexto() {
        var dados = lerAcordoRh();
        return ['reclamante_nome', 'reclamante_cpf', 'numero_processo', 'dia_vencimento', 'dia_prorrogacao', 'dia', 'mes', 'ano'].some(function (campo) {
            return textoAcordoRh(dados[campo]).trim() !== '';
        });
    }

    function preencherAcordoRh(item) {
        item = item || {};
        acordoAtualId = item.id ? String(item.id) : '';
        $('#aco-reclamante-nome').val(textoAcordoRh(item.reclamante_nome));
        $('#aco-reclamante-cpf').val(textoAcordoRh(item.reclamante_cpf));
        $('#aco-processo').val(textoAcordoRh(item.numero_processo));
        $('#aco-dia-vencimento').val(textoAcordoRh(item.dia_vencimento));
        $('#aco-dia-prorrogacao').val(textoAcordoRh(item.dia_prorrogacao));
        $('#aco-dia').val(textoAcordoRh(item.dia));
        $('#aco-mes').val(textoAcordoRh(item.mes));
        $('#aco-ano').val(textoAcordoRh(item.ano));
        $('#aviso-contrato-acordo-rh').text('');
        renderizarListaAcordosRh();
    }

    function renderizarListaAcordosRh() {
        var lista = $('#lista-contratos-acordo');
        lista.empty();
        if (!acordosRh.length) {
            lista.append('<span class="vazio-contratos-acordo">Nenhum contrato salvo.</span>');
            return;
        }
        acordosRh.forEach(function (item) {
            var rotulo = textoAcordoRh(item.reclamante_nome).trim() || 'Contrato';
            if (textoAcordoRh(item.numero_processo).trim()) {
                rotulo += ' · ' + textoAcordoRh(item.numero_processo).trim();
            }
            var botao = $('<button type="button" class="item-contrato-acordo"></button>');
            botao.text(rotulo);
            botao.attr('data-id', item.id);
            botao.attr('title', 'Abrir este contrato');
            if (String(item.id) === String(acordoAtualId)) {
                botao.addClass('ativo');
            }
            lista.append(botao);
        });
    }

    function carregarAcordosRh() {
        if (!routeAcordosListarRh) {
            return;
        }
        $.get(routeAcordosListarRh)
            .done(function (resposta) {
                acordosRh = resposta && Array.isArray(resposta.dados) ? resposta.dados : [];
                renderizarListaAcordosRh();
            });
    }

    function mensagemErroAcordoRh(xhr) {
        var json = xhr && xhr.responseJSON ? xhr.responseJSON : {};
        if (json.errors) {
            var primeiro = Object.keys(json.errors)[0];
            if (primeiro && json.errors[primeiro] && json.errors[primeiro][0]) {
                return json.errors[primeiro][0];
            }
        }
        return json.message || 'Não foi possível salvar o contrato.';
    }

    $('#btn-apresentacao-rh-home').on('click', function () {
        mostrarPainelApresentacaoRh();
    });

    $('#btn-contratos-rh-home').on('click', function () {
        mostrarPainelContratosRh();
    });

    $('#btn-imprimir-contrato-acordo-rh').on('click', function () {
        window.print();
    });

    $('#btn-novo-contrato-acordo-rh').on('click', function () {
        if (acordoRhTemTexto() && !confirm('Abrir um contrato em branco? O que não foi salvo será descartado.')) {
            return;
        }
        preencherAcordoRh({});
    });

    $('#lista-contratos-acordo').on('click', '.item-contrato-acordo', function () {
        var id = String($(this).attr('data-id') || '');
        var item = acordosRh.find(function (acordo) {
            return String(acordo.id) === id;
        });
        if (!item) {
            return;
        }
        if (acordoRhTemTexto() && String(acordoAtualId) !== id && !confirm('Abrir o contrato selecionado? O que não foi salvo neste formulário será descartado.')) {
            return;
        }
        preencherAcordoRh(item);
    });

    $('#btn-salvar-contrato-acordo-rh').on('click', function () {
        var dados = lerAcordoRh();
        if (!textoAcordoRh(dados.reclamante_nome).trim()) {
            alert('Informe o nome do reclamante para salvar o contrato.');
            $('#aco-reclamante-nome').trigger('focus');
            return;
        }
        if (!routeAcordosSalvarRh) {
            alert('Não foi possível localizar o salvamento dos contratos.');
            return;
        }
        var botao = $(this);
        botao.prop('disabled', true);
        $.ajax({
            url: routeAcordosSalvarRh,
            type: 'POST',
            data: $.extend({ _token: csrfTokenHome }, dados),
            success: function (resposta) {
                if (resposta && resposta.dados) {
                    preencherAcordoRh(resposta.dados);
                }
                $('#aviso-contrato-acordo-rh').text(resposta && resposta.message ? resposta.message : 'Contrato salvo.');
                carregarAcordosRh();
            },
            error: function (xhr) {
                alert(mensagemErroAcordoRh(xhr));
            },
            complete: function () {
                botao.prop('disabled', false);
            }
        });
    });

    $('#btn-modo-revista-rh').on('click', function () {
        definirModoApresentacao('revista');
    });

    $('#btn-modo-slides-rh').on('click', function () {
        definirModoApresentacao('slides');
    });

    $('#btn-anterior-apresentacao-rh').on('click', function () {
        navegarApresentacao(-1);
    });

    $('#btn-proxima-apresentacao-rh').on('click', function () {
        navegarApresentacao(1);
    });

    $('#btn-tela-cheia-apresentacao-rh').on('click', function () {
        $('#painel-apresentacao-rh').toggleClass('tela-cheia');
        atualizarControlesApresentacao();
    });

    $(document).on('keydown.apresentacaoRh', function (evento) {
        if ($('#painel-apresentacao-rh').hasClass('d-none')) {
            return;
        }
        var tag = evento.target && evento.target.tagName ? evento.target.tagName : '';
        if (/INPUT|TEXTAREA|SELECT/.test(tag)) {
            return;
        }
        if (evento.key === 'ArrowRight') {
            evento.preventDefault();
            navegarApresentacao(1);
        } else if (evento.key === 'ArrowLeft') {
            evento.preventDefault();
            navegarApresentacao(-1);
        } else if (evento.key === 'Escape' && $('#painel-apresentacao-rh').hasClass('tela-cheia')) {
            $('#painel-apresentacao-rh').removeClass('tela-cheia');
            atualizarControlesApresentacao();
        }
    });
});
</script>
@endsection
