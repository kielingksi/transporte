@extends('layouts.app')

@section('title', 'Home Transportadora')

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

    .pagina-home-transportadora {
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 28px 16px 32px;
    }

    .moldura-home-transportadora {
        width: 100%;
        max-width: 320px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        padding: 22px 18px;
        border: 2px solid #e4d4ff;
        border-radius: 12px;
        background: transparent;
    }

    html.tema-azul .moldura-home-transportadora {
        border-color: #4318ff;
        background: #ffffff;
    }

    .moldura-home-transportadora .btn {
        width: 100%;
        min-height: 48px;
        margin: 0;
        border: 0;
        border-radius: 8px;
        font-family: "Source Sans Pro", sans-serif;
        font-size: 15px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #ffffff;
    }

    .btn-home-transp-nfe {
        background: #f1c40f !important;
        color: #1c2833 !important;
    }

    .btn-home-transp-nfe:hover {
        background: #d4ac0d !important;
        color: #1c2833 !important;
    }

    .btn-home-transp-mov {
        background: #2471a3 !important;
    }

    .btn-home-transp-mov:hover {
        background: #1a5276 !important;
    }

    .btn-home-transp-man {
        background: #e67e22 !important;
    }

    .btn-home-transp-man:hover {
        background: #d35400 !important;
    }

    .btn-home-transp-rh {
        background: #148f77 !important;
    }

    .btn-home-transp-rh:hover {
        background: #0e6655 !important;
    }

    .btn-home-transp-comercial {
        background: #6c3483 !important;
    }

    .btn-home-transp-comercial:hover {
        background: #5b2c6f !important;
    }

    .btn-home-transp-inicio {
        background: #1a5276 !important;
    }

    .btn-home-transp-inicio:hover {
        background: #154360 !important;
    }
</style>

<div class="miniatura-carreta-topo">
    <img src="{{ asset('img/entrada/miniatura-carreta.jpg') }}?v=2" alt="Carreta">
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header cabecalho-consulta-transportes">
                <div class="linha-cabecalho-consulta">
                    <h3 class="card-title mb-0 titulo-linha-consulta">
                        <i class="fas fa-truck me-2"></i>Home Transportadora
                    </h3>
                </div>
            </div>
            <div class="card-body pagina-home-transportadora">
                <div class="moldura-home-transportadora">
                    <a href="{{ route('transportadora.index') }}" class="btn btn-home-transp-nfe" title="Abrir a consulta de notas fiscais">
                        <i class="fas fa-file-invoice me-2"></i>NFE
                    </a>
                    <a href="{{ route('transportadora.index', ['consulta' => 'movimentacao']) }}" class="btn btn-home-transp-mov" title="Abrir a consulta de movimentação bancária">
                        <i class="fas fa-university me-2"></i>Movimentação
                    </a>
                    <a href="{{ route('transportadora.index', ['consulta' => 'manifestos']) }}" class="btn btn-home-transp-man" title="Abrir a consulta de manifesto">
                        <i class="fas fa-clipboard-list me-2"></i>Manifesto
                    </a>
                    <a href="{{ route('home.rh') }}" class="btn btn-home-transp-rh" title="Abrir a home de RH">
                        <i class="fas fa-id-badge me-2"></i>RH
                    </a>
                    <a href="{{ route('transportadora.index', ['consulta' => 'comercial']) }}" class="btn btn-home-transp-comercial" title="Abrir o comercial">
                        <i class="fas fa-handshake me-2"></i>Comercial
                    </a>
                    <a href="{{ route('home') }}" class="btn btn-home-transp-inicio" title="Voltar à home inicial">
                        <i class="fas fa-home me-2"></i>Home Inicial
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
