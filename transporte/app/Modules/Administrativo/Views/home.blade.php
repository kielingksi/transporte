@extends('layouts.app')

@php
    $isGestaoTransportes = $isGestaoTransportes ?? false;
    $consultaAtualHome = strtolower((string) request('consulta', ''));
    $isConsultaMovHome = $isGestaoTransportes && $consultaAtualHome === 'movimentacao';
    $isConsultaComercialHome = $isGestaoTransportes && $consultaAtualHome === 'comercial';
    $isConsultaManHome = $isGestaoTransportes && in_array($consultaAtualHome, ['manifestos', 'comercial'], true);
    $isConsultaRteHome = $isGestaoTransportes && $consultaAtualHome === 'manifesto_rte';
@endphp

@section('title', $isGestaoTransportes ? 'Gestão de Transportes' : 'Home')

@section('content')
@php
    $isAdmin = $isAdmin ?? ((auth()->user()->perfil ?? null) === 'admin');
    $isMasterOuParceiro = $isMasterOuParceiro ?? in_array((auth()->user()->perfil ?? null), ['master', 'parceiro'], true);
@endphp
<style>
    @include('tratar-telecom.partials.cadastro-telefones-styles')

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

    .ilustracao-acesso-rapido-nfe.ilustracao-gps {
        width: 84%;
        margin-left: auto;
        margin-right: auto;
    }

    #modal-editar-nota-historico-home input[readonly],
    #modal-editar-nota-historico-home input[readonly]:focus,
    #modal-editar-nota-historico-home input[readonly]:hover,
    #modal-cadastrar-nota-historico-home input[readonly],
    #modal-cadastrar-nota-historico-home input[readonly]:focus,
    #modal-cadastrar-nota-historico-home input[readonly]:hover {
        background: #e9ecef !important;
        background-color: #e9ecef !important;
        color: #212529 !important;
        border-color: #c5c9ce !important;
        caret-color: #212529;
        cursor: default;
        opacity: 1;
        box-shadow: none !important;
    }

    #modal-cadastrar-nota-historico-home .btn-novo-cadastro-nf,
    #modal-editar-nota-historico-home .btn-novo-cadastro-nf,
    #modal-movimentacao-historico-home .btn-novo-cadastro-nf {
        min-width: 34px;
        padding: 0.25rem 0.55rem;
        line-height: 1.5;
    }

    #modal-editar-nota-historico-home .modal-dialog {
        max-width: 780px;
        margin: 0.4rem auto;
        max-height: calc(100vh - 0.8rem);
    }

    #modal-editar-nota-historico-home .modal-content {
        max-height: calc(100vh - 0.8rem);
    }

    #modal-editar-nota-historico-home .modal-header,
    #modal-editar-nota-historico-home .modal-footer {
        flex: 0 0 auto;
        padding: 0.4rem 0.85rem;
    }

    #modal-editar-nota-historico-home .modal-title {
        font-size: 1rem;
    }

    #modal-editar-nota-historico-home .modal-body {
        padding: 0.5rem 0.85rem;
        overflow-y: auto;
    }

    #modal-editar-nota-historico-home .form-group {
        margin-bottom: 0.4rem !important;
    }

    #modal-editar-nota-historico-home label {
        margin-bottom: 0.12rem;
        line-height: 1.2;
    }

    #modal-editar-nota-historico-home textarea {
        min-height: 42px;
        max-height: 64px;
    }

    #modal-novo-prestador-nf-home input[readonly],
    #modal-novo-prestador-nf-home input[readonly]:focus,
    #modal-novo-prestador-nf-home input[readonly]:hover,
    #modal-novo-tomador-nf-home input[readonly],
    #modal-novo-tomador-nf-home input[readonly]:focus,
    #modal-novo-tomador-nf-home input[readonly]:hover {
        background: #e9ecef !important;
        background-color: #e9ecef !important;
        color: #212529 !important;
        border-color: #c5c9ce !important;
        caret-color: #212529;
        cursor: default;
        opacity: 1;
        box-shadow: none !important;
    }

    #troca-consulta-transportes-home,
    #troca-consulta-evolucao-home {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        width: auto;
        flex: 0 0 auto;
        gap: 10px;
        flex-wrap: wrap;
    }

    @media (max-width: 767.98px) {
        #troca-consulta-transportes-home .btn,
        #troca-consulta-evolucao-home .btn {
            min-width: 0;
            flex: 1 1 110px;
            font-size: 11px;
            padding: 8px 10px;
        }
    }

    #troca-consulta-transportes-home .btn,
    #troca-consulta-evolucao-home .btn {
        font-family: "Source Sans Pro", sans-serif;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        min-width: 138px;
        padding: 8px 16px;
        border: 0;
        color: #ffffff !important;
        text-shadow: 0 1px 1px rgba(0, 0, 0, 0.25);
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
        opacity: 0.92;
    }

    #troca-consulta-transportes-home .btn:hover,
    #troca-consulta-evolucao-home .btn:hover {
        color: #ffffff !important;
        opacity: 1;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
    }

    #troca-consulta-transportes-home .btn.ativo,
    #troca-consulta-evolucao-home .btn.ativo {
        opacity: 1;
        box-shadow: 0 0 0 2px #ffffff, 0 4px 10px rgba(0, 0, 0, 0.4);
    }

    #troca-consulta-transportes-home #btn-consulta-nfe-home {
        background: #f1c40f !important;
        color: #1c2833 !important;
        text-shadow: none;
    }

    #troca-consulta-transportes-home #btn-consulta-nfe-home:hover,
    #troca-consulta-transportes-home #btn-consulta-nfe-home.ativo {
        background: #d4ac0d !important;
        color: #1c2833 !important;
    }

    #btn-evolucao-nfe-home {
        background: #e67e22 !important;
    }

    #btn-evolucao-nfe-home:hover,
    #btn-evolucao-nfe-home.ativo {
        background: #d35400 !important;
    }

    #btn-consulta-movimentacao-home {
        background: #2471a3 !important;
    }

    #btn-consulta-movimentacao-home:hover,
    #btn-consulta-movimentacao-home.ativo {
        background: #1a5276 !important;
    }

    #btn-evolucao-movimentacao-home {
        background: #1e8449 !important;
    }

    #btn-evolucao-movimentacao-home:hover,
    #btn-evolucao-movimentacao-home.ativo {
        background: #145a32 !important;
    }

    #barra-voltar-consulta-home.d-none {
        display: none !important;
    }

    #btn-consulta-manifestos-home {
        background: #e67e22 !important;
    }

    #btn-consulta-manifestos-home:hover,
    #btn-consulta-manifestos-home.ativo {
        background: #d35400 !important;
    }

    #btn-consulta-manifesto-rte-home {
        background: #0e6655 !important;
    }

    #btn-consulta-manifesto-rte-home:hover,
    #btn-consulta-manifesto-rte-home.ativo {
        background: #0b5345 !important;
    }

    #btn-home-inicial-transportes-home,
    .btn-menu-inicial-transportes {
        background: #1a5276 !important;
    }

    #btn-home-inicial-transportes-home:hover,
    .btn-menu-inicial-transportes:hover {
        background: #154360 !important;
    }

    #btn-consulta-telefonia-home,
    .btn-home-inicial-telefonia,
    #btn-evolucao-telefonia-home {
        background: #2471a3 !important;
    }

    #btn-consulta-telefonia-home:hover,
    #btn-consulta-telefonia-home.ativo,
    .btn-home-inicial-telefonia:hover,
    #btn-evolucao-telefonia-home:hover,
    #btn-evolucao-telefonia-home.ativo {
        background: #1a5276 !important;
    }

    .linha-cabecalho-consulta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
    }

    .linha-cabecalho-centro {
        justify-content: center;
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

    .linha-historico-telefonia .botoes-linha-consulta,
    .linha-historico-telefonia #troca-consulta-transportes-home {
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

    .titulo-linha-consulta,
    #titulo-destaque-consulta-transportes-home,
    #titulo-painel-evolucao-home,
    #titulo-painel-previsao-custo-home {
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

    .titulo-linha-consulta i,
    #titulo-destaque-consulta-transportes-home i,
    #titulo-painel-evolucao-home i,
    #titulo-painel-previsao-custo-home i {
        margin-right: 8px;
    }

    #filtros-consulta-manifesto-home,
    #filtros-consulta-nfe-home,
    #filtros-consulta-mov-home {
        font-size: 11px;
    }

    #filtros-consulta-comercial-home label,
    #filtros-consulta-manifesto-home label,
    #filtros-consulta-nfe-home label,
    #filtros-evolucao-transportadora-home label,
    #filtros-evolucao-manifesto-home label,
    #filtros-data-chegada-manifesto-home label,
    #filtros-periodo-rte-home label,
    #filtros-consulta-mov-home label {
        color: #dbe7f3;
        opacity: 0.9;
        font-size: 10px;
        margin-bottom: 2px;
    }

    .linha-filtro-totalizador-manifesto-home {
        display: flex;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
    }

    #filtros-evolucao-manifesto-home .linha-filtro-totalizador-manifesto-home,
    #filtros-evolucao-transportadora-home .linha-filtro-totalizador-manifesto-home {
        flex-wrap: nowrap;
        gap: 12px;
    }

    #meio-filtro-evolucao-nfe-home {
        flex: 0 0 280px;
        width: 280px;
        max-width: 100%;
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
    }

    #meio-filtro-evolucao-nfe-home .form-control {
        width: 100%;
    }

    #meio-filtro-evolucao-nfe-home #acoes-filtro-evolucao-nfe-home .btn {
        min-width: 0;
        flex: 1 1 0;
    }

    html.tema-azul #meio-filtro-evolucao-nfe-home label {
        color: #1c2833;
    }

    #filtros-evolucao-manifesto-home .moldura-filtro-manifesto-home {
        flex: 0 0 460px;
        width: 460px;
    }

    #filtros-evolucao-manifesto-home .linha-destino-filtro-manifesto > div:first-child {
        flex: 0.7 1 0;
    }

    #filtros-evolucao-manifesto-home .linha-destino-filtro-manifesto > div:last-child {
        flex: 1.7 1 0;
    }

    #filtros-evolucao-manifesto-home .form-control {
        font-size: 12px !important;
    }

    #filtros-evolucao-manifesto-home .moldura-totalizador-manifesto-home table,
    #filtros-evolucao-manifesto-home .moldura-totalizador-manifesto-home th,
    #filtros-evolucao-manifesto-home .moldura-totalizador-manifesto-home td {
        font-size: 11px;
    }

    #filtros-evolucao-manifesto-home .moldura-totalizador-manifesto-home th,
    #filtros-evolucao-manifesto-home .moldura-totalizador-manifesto-home td {
        padding: 3px 5px;
    }

    #acoes-filtro-evolucao-manifesto-home {
        margin-top: 10px;
    }

    .moldura-filtro-manifesto-home {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 10px;
        flex: 0 0 460px;
        width: 460px;
        max-width: 100%;
        border: 1px solid #e4d4ff;
        border-radius: 8px;
        padding: 12px 14px 14px;
        background: rgba(8, 14, 28, 0.45);
    }

    #resultado-consulta-comercial-home th,
    #resultado-consulta-comercial-home td {
        white-space: nowrap;
    }

    #resultado-consulta-comercial-home td:nth-child(2),
    #resultado-consulta-comercial-home td:nth-child(6),
    #resultado-consulta-comercial-home td:nth-child(8) {
        white-space: normal;
    }

    #resultado-consulta-comercial-home .btn-foto-comercial-home {
        display: block;
        padding: 0;
        border: 0;
        background: transparent;
        cursor: pointer;
        line-height: 0;
    }

    #resultado-consulta-comercial-home .foto-comercial-home {
        display: block;
        width: 2.2px;
        height: 1.3px;
        border: 0;
        background: #0b0f19;
        pointer-events: none;
    }

    #iframe-foto-comercial-home {
        display: block;
        width: 100%;
        height: 480px;
        border: 0;
        background: #0b0f19;
    }

    .titulo-base-totalizador-home {
        margin: 0 0 8px;
        font-family: Verdana, Geneva, sans-serif;
        font-size: 12px;
        font-weight: 700;
        color: #e4d4ff;
    }

    .moldura-totalizador-manifesto-home {
        flex: 0 0 auto;
        width: auto;
        max-width: 100%;
        border: 1px solid #e4d4ff;
        border-radius: 8px;
        padding: 10px 12px;
        background: rgba(8, 14, 28, 0.45);
        overflow-x: auto;
    }

    .moldura-totalizador-manifesto-home,
    .moldura-totalizador-manifesto-home table,
    .moldura-totalizador-manifesto-home th,
    .moldura-totalizador-manifesto-home td {
        font-family: Verdana, Geneva, sans-serif !important;
    }

    .moldura-totalizador-manifesto-home table {
        width: auto;
        border-collapse: collapse;
        color: #ffffff;
        font-size: 13px;
    }

    .moldura-totalizador-manifesto-home th,
    .moldura-totalizador-manifesto-home td {
        padding: 4px 6px;
        border-bottom: 1px solid rgba(228, 212, 255, 0.35);
        white-space: nowrap;
    }

    .moldura-totalizador-manifesto-home th:not(:first-child),
    .moldura-totalizador-manifesto-home td:not(:first-child) {
        width: 1%;
    }

    .moldura-totalizador-manifesto-home th {
        font-size: 11px;
        font-weight: 700;
        color: #e4d4ff;
        text-align: right;
    }

    .moldura-totalizador-manifesto-home th:first-child,
    .moldura-totalizador-manifesto-home td:first-child {
        text-align: left;
    }

    .moldura-totalizador-manifesto-home td {
        font-weight: 700;
        text-align: right;
    }

    .moldura-totalizador-manifesto-home tfoot td {
        border-bottom: 0;
        font-size: 13px;
        color: #f1c40f !important;
    }

    #tbody-totalizador-empresa-manifesto-home .linha-empresa-totalizador-manifesto-home {
        cursor: pointer;
    }

    #tbody-totalizador-empresa-manifesto-home .linha-empresa-totalizador-manifesto-home:hover td {
        background: rgba(228, 212, 255, 0.16);
    }

    html.tema-azul #tbody-totalizador-empresa-manifesto-home .linha-empresa-totalizador-manifesto-home:hover td {
        background: rgba(28, 40, 51, 0.08);
    }

    #modal-datas-empresa-manifesto-home .moldura-totalizador-manifesto-home,
    #modal-datas-empresa-manifesto-home .moldura-totalizador-manifesto-home table {
        width: 100%;
    }

    #modal-datas-empresa-manifesto-home .moldura-totalizador-manifesto-home th:nth-child(2),
    #modal-datas-empresa-manifesto-home .moldura-totalizador-manifesto-home td:nth-child(2) {
        text-align: left;
    }

    .moldura-filtro-manifesto-home .linha-datas-filtro-manifesto > div,
    .moldura-filtro-manifesto-home .linha-destino-filtro-manifesto > div {
        flex: 1 1 0;
        min-width: 0;
    }

    .moldura-filtro-manifesto-home .form-control {
        width: 100%;
    }

    html.tema-azul .moldura-filtro-manifesto-home,
    html.tema-azul .moldura-totalizador-manifesto-home {
        border-color: #b7c3d9;
        background: #f4f7fb;
    }

    html.tema-azul .moldura-filtro-manifesto-home label {
        color: #1c2833;
    }

    html.tema-azul .titulo-base-totalizador-home,
    html.tema-azul .moldura-totalizador-manifesto-home table,
    html.tema-azul .moldura-totalizador-manifesto-home th,
    html.tema-azul .moldura-totalizador-manifesto-home td {
        color: #1c2833;
    }

    html.tema-azul .moldura-totalizador-manifesto-home th,
    html.tema-azul .moldura-totalizador-manifesto-home td {
        border-bottom-color: #d5deea;
    }

    #acoes-filtro-manifesto-cs-home .btn,
    #acoes-filtro-nfe-home .btn,
    #acoes-filtro-manifesto-rte-home .btn,
    #acoes-filtro-evolucao-manifesto-home .btn,
    #acoes-filtro-evolucao-nfe-home .btn {
        font-size: 14px;
        font-weight: 600;
        min-width: 148px;
        padding: 9px 22px;
        line-height: 1.2;
    }

    #filtros-consulta-manifesto-home .form-control,
    #filtros-consulta-manifesto-home .form-control:focus,
    #filtros-consulta-nfe-home .form-control,
    #filtros-consulta-nfe-home .form-control:focus,
    #filtros-evolucao-transportadora-home .form-control,
    #filtros-evolucao-transportadora-home .form-control:focus,
    #filtros-evolucao-manifesto-home .form-control,
    #filtros-evolucao-manifesto-home .form-control:focus,
    #filtros-data-chegada-manifesto-home .form-control,
    #filtros-data-chegada-manifesto-home .form-control:focus,
    #filtros-periodo-rte-home .form-control,
    #filtros-periodo-rte-home .form-control:focus,
    #filtros-consulta-mov-home .form-control,
    #filtros-consulta-mov-home .form-control:focus,
    #filtros-consulta-mov-home .select2-container--bootstrap-5 .select2-selection,
    #filtros-consulta-mov-home .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    #filtros-consulta-mov-home .select2-container--bootstrap-5.select2-container--open .select2-selection {
        background-color: #0b1220 !important;
        border: 2px solid #7eb6ff !important;
        color: #ffffff !important;
        min-height: 31px;
        font-size: 11px;
        box-shadow: none !important;
        outline: none !important;
    }

    #filtros-consulta-mov-home .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
        background-color: #1c2e4a !important;
        border-color: #7eb6ff !important;
        color: #dbe7f3 !important;
    }

    #filtros-consulta-mov-home .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice__remove {
        color: #7eb6ff !important;
    }

    #filtros-consulta-mov-home .select2-container--bootstrap-5 .select2-selection__placeholder,
    #filtros-consulta-mov-home .select2-container--bootstrap-5 .select2-search__field {
        color: #9fb3c8 !important;
    }

    #modal-novo-prestador-nf-home.modal-cadastro-rapido,
    #modal-novo-tomador-nf-home.modal-cadastro-rapido,
    #modal-novo-cc-mov-home.modal-cadastro-rapido {
        z-index: 4100 !important;
    }

    #lista-sugestoes-cc-mov-home .list-group-item {
        cursor: pointer;
        font-size: 12px;
        padding: 4px 8px;
    }

    #lista-sugestoes-cc-mov-home .list-group-item:hover,
    #lista-sugestoes-cc-mov-home .list-group-item.active {
        background: #e8f4ff;
    }

    #painel-cadastro-home .stat-sem-importacao,
    #painel-cadastro-home .stat-com-faturamento {
        display: none !important;
    }

    #filtros-historico-home label {
        color: #dbe7f3;
        opacity: 0.9;
    }

    #filtros-historico-home .form-control,
    #filtros-historico-home .form-control:focus,
    #filtros-historico-home .select2-container--bootstrap-5 .select2-selection,
    #filtros-historico-home .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    #filtros-historico-home .select2-container--bootstrap-5.select2-container--open .select2-selection {
        background-color: #0b1220 !important;
        border: 2px solid #7eb6ff !important;
        color: #ffffff !important;
        min-height: 31px;
        box-shadow: none !important;
        outline: none !important;
    }

    #filtros-historico-home .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
        background-color: #1c2e4a !important;
        border-color: #7eb6ff !important;
        color: #dbe7f3 !important;
    }

    #filtros-historico-home .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice__remove {
        color: #7eb6ff !important;
    }

    #filtros-historico-home .select2-container--bootstrap-5 .select2-selection__placeholder {
        color: #9fb3c8 !important;
    }

    #filtros-evolucao-transportadora-home .select2-container--bootstrap-5 .select2-selection,
    #filtros-evolucao-transportadora-home .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    #filtros-evolucao-transportadora-home .select2-container--bootstrap-5.select2-container--open .select2-selection,
    #filtros-evolucao-mov-home .select2-container--bootstrap-5 .select2-selection,
    #filtros-evolucao-mov-home .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    #filtros-evolucao-mov-home .select2-container--bootstrap-5.select2-container--open .select2-selection {
        background-color: #0b1220 !important;
        border: 1px solid #7eb6ff !important;
        color: #ffffff !important;
        min-height: 31px;
        box-shadow: none !important;
        outline: none !important;
    }

    #filtros-evolucao-transportadora-home .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice,
    #filtros-evolucao-mov-home .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
        background-color: #1c2e4a !important;
        border-color: #7eb6ff !important;
        color: #dbe7f3 !important;
    }

    #filtros-evolucao-transportadora-home .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice__remove,
    #filtros-evolucao-mov-home .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice__remove {
        color: #7eb6ff !important;
    }

    #filtros-evolucao-transportadora-home .select2-container--bootstrap-5 .select2-selection__placeholder,
    #filtros-evolucao-transportadora-home .select2-container--bootstrap-5 .select2-search__field,
    #filtros-evolucao-mov-home .select2-container--bootstrap-5 .select2-selection__placeholder,
    #filtros-evolucao-mov-home .select2-container--bootstrap-5 .select2-search__field {
        color: #9fb3c8 !important;
    }

    #painel-cadastro-home .form-control,
    #painel-sistemas-apoio-home .form-control,
    #painel-cadastro-home .form-control:focus,
    #painel-sistemas-apoio-home .form-control:focus,
    #painel-cadastro-home .select2-container--bootstrap-5 .select2-selection,
    #painel-cadastro-home .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    #painel-cadastro-home .select2-container--bootstrap-5.select2-container--open .select2-selection {
        background-color: #0b1220 !important;
        border: 1px solid #7eb6ff !important;
        color: #ffffff !important;
        box-shadow: none !important;
        outline: none !important;
    }

    #painel-cadastro-home .select2-container--bootstrap-5 .select2-selection__rendered,
    #painel-cadastro-home .select2-container--bootstrap-5 .select2-selection__placeholder {
        color: #dbe7f3 !important;
    }

    #painel-sistemas-apoio-home label,
    #painel-sistemas-apoio-home .form-label {
        color: #dbe7f3;
    }

    #painel-sistemas-apoio-home a {
        color: #7eb6ff;
    }

    #painel-sistemas-apoio-home textarea.form-control {
        min-height: 72px;
    }

    #tabela-sistemas-apoio-home .btn {
        min-height: 24px !important;
        height: 24px;
        padding: 0 6px !important;
    }

    .logo-sistema-apoio-lista,
    .logo-sistema-apoio-preview {
        max-width: 56px;
        max-height: 40px;
        width: auto;
        height: auto;
        object-fit: contain;
        background: #0b1220;
        border: 1px solid #7eb6ff;
        border-radius: 4px;
        padding: 2px;
    }

    .logo-sistema-apoio-preview {
        max-width: 120px;
        max-height: 72px;
    }

    .logo-sistema-apoio-vazio {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 32px;
        color: #7eb6ff;
        opacity: 0.6;
        border: 1px dashed #7eb6ff;
        border-radius: 4px;
    }

    #modal-sistema-apoio-home .modal-content {
        background-color: #152238;
        color: #dbe7f3;
        border: 1px solid #7eb6ff;
    }

    #modal-sistema-apoio-home .modal-header,
    #modal-sistema-apoio-home .modal-footer {
        border-color: #27436b;
    }

    #modal-sistema-apoio-home .modal-title,
    #modal-sistema-apoio-home .close,
    #modal-sistema-apoio-home .form-label {
        color: #dbe7f3;
    }

    #modal-sistema-apoio-home .form-control,
    #modal-sistema-apoio-home .form-control:focus {
        background-color: #0b1220 !important;
        border: 1px solid #7eb6ff !important;
        color: #ffffff !important;
    }

    #modal-cadastro-colaborador-home .modal-content {
        background-color: #152238;
        color: #dbe7f3;
        border: 1px solid #7eb6ff;
    }

    #modal-cadastro-colaborador-home .modal-header,
    #modal-cadastro-colaborador-home .modal-footer {
        border-color: #27436b;
    }

    #modal-cadastro-colaborador-home .modal-title,
    #modal-cadastro-colaborador-home .close {
        color: #dbe7f3;
    }

    #modal-cadastro-colaborador-home .form-control,
    #modal-cadastro-colaborador-home .form-control:focus {
        background-color: #0b1220 !important;
        border: 1px solid #7eb6ff !important;
        color: #ffffff !important;
    }

    #modal-cadastro-colaborador-home .table {
        color: #dbe7f3;
    }

    .select2-container--bootstrap-5 .select2-dropdown {
        background-color: #152238 !important;
        border: 2px solid #7eb6ff !important;
        color: #dbe7f3 !important;
    }

    .select2-container--bootstrap-5 .select2-results__option {
        color: #dbe7f3 !important;
    }

    .select2-container--bootstrap-5 .select2-results__option--highlighted {
        background-color: #27436b !important;
        color: #ffe066 !important;
    }

    .select2-container--bootstrap-5 .select2-search__field {
        background-color: #0b1220 !important;
        color: #dbe7f3 !important;
        border: 2px solid #7eb6ff !important;
    }

    #tabela-historico-home .linha-posicao-resumo-home,
    #tabela-historico-home .linha-posicao-resumo-home td,
    #tabela-historico-home .linha-posicao-resumo-home:hover,
    #tabela-historico-home .linha-posicao-resumo-home:hover td,
    #tabela-historico-home .linha-total-geral-home,
    #tabela-historico-home .linha-total-geral-home td,
    #tabela-historico-home .linha-total-geral-home:hover,
    #tabela-historico-home .linha-total-geral-home:hover td,
    #tabela-historico-home tfoot tr.linha-total-geral-home,
    #tabela-historico-home tfoot tr.linha-total-geral-home td {
        background-color: #4a6fa5 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    #tabela-historico-home .linha-posicao-resumo-home .text-muted {
        color: #d6e4f5 !important;
        font-weight: 700 !important;
    }
    .wrap-tabela-resultado-grafico {
        width: max-content;
        max-width: 100%;
        overflow-x: auto;
    }
    .tabela-resultado-grafico {
        width: max-content !important;
        max-width: 100%;
        table-layout: auto !important;
    }
    .tabela-resultado-grafico th,
    .tabela-resultado-grafico td {
        width: 1%;
        white-space: nowrap;
        vertical-align: middle;
        padding: 6px 10px;
    }
    .tabela-resultado-grafico td[colspan] {
        width: auto;
        white-space: normal;
    }

    #painel-importar-home .form-label {
        color: #dbe7f3;
    }

    #painel-importar-home .form-control,
    #painel-importar-home .form-control:focus,
    #painel-importar-home .custom-file-label {
        background-color: #0b1220 !important;
        border: 1px solid #7eb6ff !important;
        color: #ffffff !important;
        box-shadow: none !important;
        outline: none !important;
    }

    #painel-importar-home .custom-file-label::after {
        background-color: #1c2e4a;
        color: #dbe7f3;
        border-left: 1px solid #7eb6ff;
    }

    #painel-importar-home .table {
        color: #dbe7f3;
    }

    #painel-importar-home .layout-importar-manifesto:not(.layout-manifesto-ativo) .moldura-importar-manifesto {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 8px;
    }

    #painel-importar-home .layout-importar-manifesto:not(.layout-manifesto-ativo) .campo-tipo-importacao {
        flex: 1 1 260px;
        margin-bottom: 0;
    }

    #painel-importar-home .layout-importar-manifesto:not(.layout-manifesto-ativo) .campo-arquivo-importacao {
        flex: 2 1 320px;
        margin-bottom: 0;
    }

    #painel-importar-home .layout-importar-manifesto:not(.layout-manifesto-ativo) .campo-botao-importacao {
        flex: 0 0 auto;
        margin-bottom: 0;
    }

    #painel-importar-home .layout-importar-manifesto:not(.layout-manifesto-ativo) .totais-lado-importar-manifesto {
        display: none;
    }

    #painel-importar-home .layout-importar-manifesto.layout-nfe-ativo:not(.layout-manifesto-ativo) {
        display: flex;
        align-items: flex-start;
        gap: 18px;
        margin-bottom: 8px;
    }

    #moldura-totalizador-importacao-nfe {
        display: none;
    }

    #painel-importar-home .layout-nfe-ativo:not(.layout-manifesto-ativo) #moldura-totalizador-importacao-nfe {
        display: block;
        flex: 0 0 auto;
    }

    #painel-importar-home .layout-importar-manifesto.layout-nfe-ativo:not(.layout-manifesto-ativo) .moldura-importar-manifesto {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        flex-wrap: nowrap;
        gap: 0;
        width: 380px;
        max-width: 100%;
        border: 1px solid #e4d4ff;
        border-radius: 8px;
        padding: 12px 14px 8px;
        background: rgba(8, 14, 28, 0.45);
        text-align: left;
    }

    #painel-importar-home .layout-nfe-ativo:not(.layout-manifesto-ativo) .campo-tipo-importacao,
    #painel-importar-home .layout-nfe-ativo:not(.layout-manifesto-ativo) .campo-arquivo-importacao,
    #painel-importar-home .layout-nfe-ativo:not(.layout-manifesto-ativo) .campo-botao-importacao {
        flex: none;
        width: 100%;
        max-width: 100%;
        margin-bottom: 8px;
    }

    #painel-importar-home .layout-nfe-ativo:not(.layout-manifesto-ativo) .moldura-importar-manifesto select.form-control {
        width: 85%;
        max-width: 85%;
        text-align: left;
        text-align-last: left;
        border: 1px solid #e4d4ff !important;
        border-radius: 6px;
    }

    #painel-importar-home .layout-nfe-ativo:not(.layout-manifesto-ativo) .campo-botao-importacao #btnImportar {
        width: 85%;
        text-align: center;
    }

    html.tema-azul #painel-importar-home .layout-nfe-ativo:not(.layout-manifesto-ativo) .moldura-importar-manifesto {
        border-color: #b7c3d9;
        background: #f4f7fb;
    }

    #painel-importar-home .layout-importar-manifesto.layout-manifesto-ativo {
        display: flex;
        align-items: flex-start;
        gap: 18px;
        margin-bottom: 8px;
    }

    #painel-importar-home .layout-manifesto-ativo .moldura-importar-manifesto {
        flex: 0 0 380px;
        width: 380px;
        max-width: 100%;
        border: 1px solid #e4d4ff;
        border-radius: 8px;
        padding: 12px 14px 8px;
        background: rgba(8, 14, 28, 0.45);
        text-align: left;
    }

    #painel-importar-home .layout-manifesto-ativo .moldura-importar-manifesto select.form-control {
        width: 85%;
        max-width: 85%;
        text-align: left;
        text-align-last: left;
        border: 1px solid #e4d4ff !important;
        border-radius: 6px;
    }

    #painel-importar-home .layout-manifesto-ativo .campo-botao-importacao #btnImportar {
        width: 85%;
        text-align: center;
    }

    #painel-importar-home .separador-consulta-manifesto {
        display: none;
    }

    #painel-importar-home .layout-manifesto-ativo ~ .separador-consulta-manifesto {
        display: block;
        margin-top: -8px;
    }

    #lista-importacoes-realizadas #botoes-transferencia-manifesto-lista:not(:has(> :not(.d-none))) {
        display: none;
    }
    #btn-transferir-manifesto-cs-historico:hover,
    #btn-transferir-manifesto-rte-historico:hover {
        background: #1a5276 !important;
        border-color: #154360 !important;
        color: #ffffff !important;
    }

    #painel-importar-home .botoes-troca-manifesto-importacao {
        display: flex;
        justify-content: center;
        gap: 12px;
        margin-bottom: 12px;
    }

    #painel-importar-home .traco-consulta-importacao {
        border-top: 1px solid #e4d4ff;
        margin: 0 0 8px;
    }

    html.tema-azul #painel-importar-home .traco-consulta-importacao {
        border-top-color: #b7c3d9;
    }

    #painel-importar-home .botoes-troca-manifesto-importacao .btn {
        font-family: Verdana, Geneva, sans-serif;
        font-size: 14px;
        font-weight: 600;
        min-width: 180px;
        padding: 8px 22px;
    }

    html.tema-azul #painel-importar-home .layout-manifesto-ativo .moldura-importar-manifesto {
        border-color: #b7c3d9;
        background: #f4f7fb;
    }

    #painel-importar-home .layout-manifesto-ativo .totais-lado-importar-manifesto {
        flex: 1 1 auto;
        min-width: 0;
        overflow-x: auto;
        padding-top: 2px;
    }

    #painel-importar-home .layout-manifesto-ativo .totais-lado-importar-manifesto:not(:has(> :not(.d-none))) {
        display: none;
    }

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

    html:not(.tema-azul) .card > .card-header.cabecalho-consulta-transportes,
    html:not(.tema-azul) #painel-evolucao-home .cabecalho-consulta-transportes {
        border-bottom: 1px solid #e4d4ff !important;
    }

    html.tema-azul .card > .card-header.cabecalho-consulta-transportes,
    html.tema-azul #painel-evolucao-home .cabecalho-consulta-transportes {
        border-bottom: 1px solid #e9edf7 !important;
    }
</style>

@if($isGestaoTransportes)
<div class="miniatura-carreta-topo">
    <img src="{{ asset('img/entrada/miniatura-carreta.jpg') }}?v=2" alt="Carreta">
</div>
@else
<div class="miniatura-carreta-topo">
    <img src="{{ asset('img/entrada/miniatura-telefonia.jpg') }}?v=4" alt="Telefonia">
</div>
@endif

<div class="row">
    <div class="col-md-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-bolt me-2"></i>Acesso Rápido
                </h3>
            </div>
            <div class="card-body home-acesso-rapido">
                @if($isGestaoTransportes)
                    <button type="button" class="btn btn-primary btn-sm btn-block {{ !empty($isConsultaComercialHome) ? 'd-none' : '' }}" id="btn-importar-home" title="{{ $isConsultaMovHome ? 'Abrir importação de movimentação' : (($isConsultaManHome || $isConsultaRteHome) ? 'Abrir importação de manifesto' : 'Abrir importação de NFE') }}">
                        <i class="fas fa-upload me-1"></i>{{ $isConsultaMovHome ? 'Importar Movimentação' : (($isConsultaManHome || $isConsultaRteHome) ? 'Importar Manifesto' : 'Importar NFE') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-block {{ (($isConsultaManHome || $isConsultaRteHome) && empty($isConsultaComercialHome)) ? '' : 'd-none' }}" id="btn-manifestar-entrega-home" title="Abrir a ordem de entrega dos registros importados">
                        <i class="fas fa-route me-1"></i>Manifestar Entrega
                    </button>
                @elseif(!$isAdmin && Route::has('tratar-telecom.index'))
                    <button type="button" class="btn btn-primary btn-sm btn-block" id="btn-tratar-telefonia-home" title="Abrir tratamento de telefonia">
                        <i class="fas fa-phone-alt me-1"></i>Tratar Telefonia
                    </button>
                @elseif($isAdmin)
                    {{-- Admin: somente Home, sem atalho para Tratar Telefonia --}}
                @else
                    <p class="text-muted mb-0">Nenhum atalho disponível.</p>
                @endif
                @if($isGestaoTransportes)
                <button type="button" class="btn btn-success btn-sm btn-block d-none" id="btn-atualizar-cadastro-home" title="Abrir cadastro de telefones">
                    <i class="fas fa-user-edit me-1"></i>Atualizar Cadastro
                </button>
                @endif
                <button type="button" class="btn btn-info btn-sm btn-block {{ !empty($isConsultaComercialHome) ? 'd-none' : '' }}" id="btn-evolucao-grafica-home" title="{{ !empty($isGestaoTransportes) ? 'Abrir evolução gráfica das notas fiscais' : 'Abrir evolução gráfica por vencimento' }}">
                    <i class="fas fa-chart-bar me-1"></i>Evolução Gráfica
                </button>
                <button type="button" class="btn btn-primary btn-sm btn-block {{ !empty($isConsultaComercialHome) ? 'd-none' : '' }}" id="btn-sistemas-apoio-home" title="Abrir sistemas de apoio cadastrados">
                    <i class="fas fa-external-link-alt me-1"></i>Sistemas de Apoio
                </button>
                @if(!empty($isConsultaComercialHome))
                <button type="button" class="btn btn-sm btn-block" id="btn-material-comercial-home" title="Abrir o material comercial de coleta">
                    <i class="fas fa-images me-1"></i>Material comercial
                </button>
                <button type="button" class="btn btn-sm btn-block" id="btn-declaracao-home" title="Abrir a declaração de natureza e valor do conteúdo">
                    <i class="fas fa-file-signature me-1"></i>Declaração
                </button>
                @endif
                @if($isGestaoTransportes)
                <button type="button" class="btn btn-sm btn-block {{ ($isConsultaManHome || $isConsultaRteHome) ? '' : 'd-none' }}" id="btn-gps-home" title="Abrir o mapa e as empresas por bairro">
                    <i class="fas fa-map-marker-alt me-1"></i>GPS
                </button>
                @endif
                @if($isGestaoTransportes)
                <button type="button" class="btn btn-primary btn-sm btn-block {{ $isConsultaMovHome ? '' : 'd-none' }}" id="btn-previsao-custo-home" title="Abrir previsão de custo">
                    <i class="fas fa-calendar-alt me-1"></i>Previsão de Custo
                </button>
                @endif
                <button type="button" class="btn btn-secondary btn-sm btn-block d-none" id="btn-voltar-historico-home" title="Voltar ao histórico de tratamento">
                    <i class="fas fa-history me-1"></i>Histórico Tratamento
                </button>
                <button type="button" class="btn btn-sm btn-block d-none" id="btn-evolucao-mes-previsao-custo-home" title="Abrir o dashboard da empresa">
                    <i class="fas fa-chart-line me-1"></i>Dashboard
                </button>
            </div>
        </div>
        @if($isGestaoTransportes)
        <div class="ilustracao-acesso-rapido-nfe" id="ilustracao-acesso-rapido-nfe">
            <img data-painel="historico" data-consulta="nfe" class="{{ ($isConsultaMovHome || $isConsultaManHome || $isConsultaRteHome) ? 'd-none' : '' }}" src="{{ asset('img/acesso-nfe/nota-fiscal.jpg') }}" alt="Nota fiscal">
            <img data-painel="historico" data-consulta="movimentacao" class="{{ $isConsultaMovHome ? '' : 'd-none' }}" src="{{ asset('img/acesso-nfe/extrato.jpg') }}" alt="Extrato bancário">
            <img data-painel="historico" data-consulta="manifesto" class="{{ ($isConsultaManHome || $isConsultaRteHome) ? '' : 'd-none' }}" src="{{ asset('img/acesso-nfe/manifesto.jpg') }}" alt="Manifesto">
            <img data-painel="importar" class="d-none" src="{{ asset('img/acesso-nfe/upload.jpg') }}" alt="Importar NFE">
            <img data-painel="evolucao" class="d-none" src="{{ asset('img/acesso-nfe/evolucao.jpg') }}" alt="Evolução gráfica">
            <img data-painel="sistemas" class="d-none" src="{{ asset('img/acesso-nfe/sistemas.jpg') }}" alt="Sistemas de apoio">
            <img data-painel="previsao" class="d-none" src="{{ asset('img/acesso-nfe/previsao-custo.jpg') }}" alt="Previsão de custo">
            <img data-painel="gps" class="d-none" src="{{ asset('img/acesso-nfe/gps.jpg') }}" alt="GPS">
        </div>
        <button type="button" class="btn btn-sm btn-block d-none" id="btn-atualizar-gps-home" title="Revisar as fontes e atualizar as empresas da pesquisa">
            <i class="fas fa-sync-alt me-1"></i>Atualizar GPS
        </button>
        <div id="totais-gps-home" class="d-none">
            <div class="totais-gps-titulo">Empresas disponíveis</div>
            <div id="totais-gps-disponiveis">Carregando...</div>
            <div class="totais-gps-titulo totais-gps-fontes-titulo">Por fonte</div>
            <div id="totais-gps-fontes"></div>
        </div>
        @endif
    </div>

    <div class="col-md-10">
        {{-- Painel padrão: Histórico de Tratamento --}}
        <div class="card" id="painel-historico-home">
            <div class="card-header cabecalho-consulta-transportes">
                <div class="linha-cabecalho-consulta linha-historico-telefonia">
                    <div id="titulo-destaque-consulta-transportes-home" class="titulo-linha-consulta">
                        @if($isGestaoTransportes)
                            @if($isConsultaMovHome)
                                <i class="fas fa-university"></i>Histórico Movimentação Bancária
                            @elseif(!empty($isConsultaComercialHome))
                                <i class="fas fa-handshake"></i>Comercial
                            @elseif($isConsultaManHome)
                                <i class="fas fa-clipboard-list"></i>Histórico de Manifesto CS
                            @elseif($isConsultaRteHome)
                                <i class="fas fa-truck"></i>Manifesto RTE
                            @else
                                <i class="fas fa-file-invoice"></i>Histórico de Notas Fiscais
                            @endif
                        @else
                            <i class="fas fa-history"></i>Histórico de Telefonia
                        @endif
                    </div>
                    @if($isGestaoTransportes)
                    <div id="troca-consulta-transportes-home" class="botoes-linha-consulta">
                        <button type="button" class="btn btn-sm d-none" id="btn-consulta-nfe-home" title="Exibir consulta de notas fiscais">
                            <i class="fas fa-file-invoice me-1"></i>NFE
                        </button>
                        <button type="button" class="btn btn-sm d-none" id="btn-consulta-movimentacao-home" title="Exibir consulta de movimentação bancária">
                            <i class="fas fa-university me-1"></i>Movimentação
                        </button>
                        <button type="button" class="btn btn-sm d-none" id="btn-consulta-manifestos-home" title="Exibir histórico de manifesto">
                            <i class="fas fa-clipboard-list me-1"></i>Manifesto
                        </button>
                        <button type="button" class="btn btn-sm d-none" id="btn-consulta-manifesto-rte-home" title="Conferir a importação do manifesto RTE">
                            <i class="fas fa-truck me-1"></i>Manifesto RTE
                        </button>
                        <a href="{{ route('home.transportadora') }}" class="btn btn-sm btn-menu-inicial-transportes" id="btn-home-inicial-transportes-home" title="Abrir a home de transportes">
                            <i class="fas fa-home me-1"></i>Home Transportes
                        </a>
                    </div>
                    @else
                    <div class="botoes-linha-consulta">
                        <a href="{{ route('home') }}" class="btn btn-sm btn-home-inicial-telefonia" id="btn-consulta-telefonia-home" title="Voltar à home inicial">
                            <i class="fas fa-home me-1"></i>Home Inicial
                        </a>
                    </div>
                    @endif
                </div>
            </div>
            <div class="card-body p-0">
                <div id="filtros-historico-home" class="px-3 pt-3 pb-2 {{ $isGestaoTransportes ? 'd-none' : '' }}">
                    <div class="row mb-2" style="font-size: 11px;">
                        <div class="col-md-4">
                            <label for="filtro-telefone-historico-home" class="form-label" style="font-size: 10px;">Telefone</label>
                            <select class="form-control form-control-sm" id="filtro-telefone-historico-home" multiple style="font-size: 10px; width: 100%;">
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="filtro-posicao-historico-home" class="form-label" style="font-size: 10px;">Posição</label>
                            <select class="form-control form-control-sm" id="filtro-posicao-historico-home" multiple style="font-size: 10px; width: 100%;">
                                @foreach($posicoesHistorico ?? [] as $posicao)
                                    <option value="{{ $posicao }}">{{ $posicao }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-primary btn-sm btn-block" id="btn-filtrar-historico-home" style="font-size: 10px;">
                                <i class="fas fa-search me-1"></i>Buscar
                            </button>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-secondary btn-sm btn-block" id="btn-limpar-historico-home" style="font-size: 10px;">
                                <i class="fas fa-eraser me-1"></i>Limpar consulta
                            </button>
                        </div>
                    </div>
                </div>
                <div id="barra-voltar-consulta-home" class="d-none px-3 pb-2 d-flex align-items-center" style="gap: 10px;">
                    <button type="button" class="btn btn-secondary btn-sm" id="btn-voltar-consulta-home" style="font-size: 11px;">
                        <i class="fas fa-arrow-left me-1"></i> Voltar ao agrupamento por conta
                    </button>
                    <button type="button" class="btn btn-success btn-sm d-none" id="btn-cadastrar-nota-historico-home" style="font-size: 11px;">
                        <i class="fas fa-plus me-1"></i>Cadastrar nota fiscal
                    </button>
                    <button type="button" class="btn btn-success btn-sm d-none" id="btn-cadastrar-mov-historico-home" style="font-size: 11px;">
                        <i class="fas fa-plus me-1"></i>Cadastrar movimentação
                    </button>
                    <button type="button" class="btn btn-danger btn-sm d-none" id="btn-gerar-pdf-mov-historico-home" title="Gerar PDF do extrato bancário" style="font-size: 11px;">
                        <i class="fas fa-file-pdf me-1"></i>Gerar PDF
                    </button>
                    <button type="button" class="btn btn-danger btn-sm d-none" id="btn-gerar-pdf-evento-historico-home" title="PDF Gestor do histórico de tratamento" style="font-size: 11px;">
                        <i class="fas fa-file-pdf me-1"></i>PDF Gestor
                    </button>
                    <button type="button" class="btn btn-danger btn-sm d-none" id="btn-gerar-pdf-evento-user-home" title="PDF User do histórico de tratamento" style="font-size: 11px;">
                        <i class="fas fa-file-pdf me-1"></i>PDF User
                    </button>
                    <small id="titulo-consulta-home" class="text-muted" style="font-size: 11px;"></small>
                </div>
                <div id="filtros-consulta-manifesto-home" class="d-none px-3 pb-2">
                    <div class="linha-filtro-totalizador-manifesto-home">
                    <div class="moldura-filtro-manifesto-home">
                        <div id="filtros-data-chegada-manifesto-home">
                            <div class="d-flex align-items-end linha-datas-filtro-manifesto" style="gap: 10px;">
                                <div>
                                    <label for="filtro-man-data-inicio-home">Período inicial</label>
                                    <input type="date" class="form-control form-control-sm" id="filtro-man-data-inicio-home">
                                </div>
                                <div>
                                    <label for="filtro-man-data-fim-home">Período final</label>
                                    <input type="date" class="form-control form-control-sm" id="filtro-man-data-fim-home">
                                </div>
                            </div>
                        </div>
                        <div id="filtros-periodo-rte-home" class="d-none">
                            <div class="d-flex align-items-end linha-datas-filtro-manifesto" style="gap: 10px;">
                                <div>
                                    <label for="filtro-rte-data-inicio-home">Período inicial</label>
                                    <input type="date" class="form-control form-control-sm" id="filtro-rte-data-inicio-home">
                                </div>
                                <div>
                                    <label for="filtro-rte-data-fim-home">Período final</label>
                                    <input type="date" class="form-control form-control-sm" id="filtro-rte-data-fim-home">
                                </div>
                            </div>
                        </div>
                        <div>
                            <label for="filtro-man-empresa-home">Empresa</label>
                            <select class="form-control form-control-sm" id="filtro-man-empresa-home">
                                <option value="">Todas</option>
                            </select>
                        </div>
                        <div class="d-flex align-items-end linha-destino-filtro-manifesto" style="gap: 10px;">
                            <div>
                                <label for="filtro-man-destino-home">Destino</label>
                                <select class="form-control form-control-sm" id="filtro-man-destino-home">
                                    <option value="">Todos</option>
                                </select>
                            </div>
                            <div>
                                <label for="filtro-man-destinatario-home">Destinatário</label>
                                <input type="text" class="form-control form-control-sm" id="filtro-man-destinatario-home" maxlength="255" placeholder="Parte do destinatário">
                            </div>
                        </div>
                        <div id="acoes-filtro-manifesto-cs-home">
                            <div class="d-flex" style="gap: 8px;">
                                <button type="button" class="btn btn-primary" id="btn-filtrar-manifesto-home">
                                    <i class="fas fa-search me-1"></i>Buscar
                                </button>
                                <button type="button" class="btn btn-secondary" id="btn-limpar-filtro-manifesto-home">
                                    <i class="fas fa-eraser me-1"></i>Limpar
                                </button>
                            </div>
                        </div>
                        <div id="acoes-filtro-manifesto-rte-home" class="d-none">
                            <div class="d-flex" style="gap: 8px;">
                                <button type="button" class="btn btn-primary" id="btn-filtrar-manifesto-rte-home">
                                    <i class="fas fa-search me-1"></i>Buscar
                                </button>
                                <button type="button" class="btn btn-secondary" id="btn-limpar-filtro-manifesto-rte-home">
                                    <i class="fas fa-eraser me-1"></i>Limpar
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="moldura-totalizador-manifesto-home moldura-totalizador-destino-manifesto-home">
                        <table>
                            <thead>
                                <tr>
                                    <th>Destino</th>
                                    <th>Registros</th>
                                    <th>Peso</th>
                                    <th>Volume</th>
                                    <th>Valor frete</th>
                                    <th>Comissão</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-totalizador-destino-manifesto-home"></tbody>
                            <tfoot id="tfoot-totalizador-destino-manifesto-home"></tfoot>
                        </table>
                    </div>
                    <div class="moldura-totalizador-manifesto-home moldura-totalizador-empresa-manifesto-home">
                        <table>
                            <thead>
                                <tr>
                                    <th>Empresa</th>
                                    <th>Registros</th>
                                    <th>Peso</th>
                                    <th>Volume</th>
                                    <th>Valor frete</th>
                                    <th>Comissão</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-totalizador-empresa-manifesto-home"></tbody>
                            <tfoot id="tfoot-totalizador-empresa-manifesto-home"></tfoot>
                        </table>
                    </div>
                    </div>
                </div>
                <div id="filtros-consulta-nfe-home" class="px-3 pb-2 {{ ($isGestaoTransportes && !$isConsultaMovHome && !$isConsultaManHome && !$isConsultaRteHome) ? '' : 'd-none' }}">
                    <div class="linha-filtro-totalizador-manifesto-home">
                    <div class="moldura-filtro-manifesto-home">
                        <div class="d-flex align-items-end linha-datas-filtro-manifesto" style="gap: 10px;">
                            <div>
                                <label for="filtro-nf-data-inicio-home">Período inicial</label>
                                <input type="date" class="form-control form-control-sm" id="filtro-nf-data-inicio-home">
                            </div>
                            <div>
                                <label for="filtro-nf-data-fim-home">Período final</label>
                                <input type="date" class="form-control form-control-sm" id="filtro-nf-data-fim-home">
                            </div>
                        </div>
                        <div class="d-flex align-items-end linha-destino-filtro-manifesto" style="gap: 10px;">
                            <div>
                                <label for="filtro-nf-tomador-home">Tomador</label>
                                <select class="form-control form-control-sm" id="filtro-nf-tomador-home">
                                    <option value="">Todos</option>
                                </select>
                            </div>
                            <div>
                                <label for="filtro-nf-grupo-home">Grupo econômico</label>
                                <select class="form-control form-control-sm" id="filtro-nf-grupo-home">
                                    <option value="">Todos</option>
                                </select>
                            </div>
                        </div>
                        <div id="acoes-filtro-nfe-home">
                            <div class="d-flex" style="gap: 8px;">
                                <button type="button" class="btn btn-primary" id="btn-filtrar-nfe-home">
                                    <i class="fas fa-search me-1"></i>Buscar
                                </button>
                                <button type="button" class="btn btn-secondary" id="btn-limpar-filtro-nfe-home">
                                    <i class="fas fa-eraser me-1"></i>Limpar
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="moldura-totalizador-manifesto-home">
                        <table>
                            <thead>
                                <tr>
                                    <th>Grupo econômico</th>
                                    <th>Registros</th>
                                    <th>Valor</th>
                                    <th>Avarias</th>
                                    <th>Compras</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-totalizador-grupo-nfe-home"></tbody>
                            <tfoot id="tfoot-totalizador-grupo-nfe-home"></tfoot>
                        </table>
                    </div>
                    </div>
                </div>
                <div id="filtros-consulta-mov-home" class="d-none px-3 pb-2">
                    <div class="row" style="font-size: 11px;">
                        <div class="col-md-2">
                            <label for="filtro-mov-data-inicio-home">Data inicial</label>
                            <input type="date" class="form-control form-control-sm" id="filtro-mov-data-inicio-home">
                        </div>
                        <div class="col-md-2">
                            <label for="filtro-mov-data-fim-home">Data final</label>
                            <input type="date" class="form-control form-control-sm" id="filtro-mov-data-fim-home">
                        </div>
                        <div class="col-md-2">
                            <label for="filtro-mov-descricao-home">Descrição</label>
                            <input type="text" class="form-control form-control-sm" id="filtro-mov-descricao-home" maxlength="255" placeholder="Parte da descrição">
                        </div>
                        <div class="col-md-3">
                            <label for="filtro-mov-tipo-evento-home">Tipo evento</label>
                            <select class="form-control form-control-sm" id="filtro-mov-tipo-evento-home" multiple style="width: 100%;">
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label for="filtro-mov-valor-home">Valor</label>
                            <input type="text" class="form-control form-control-sm" id="filtro-mov-valor-home" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                        </div>
                        <div class="col-md-2 d-flex align-items-end" style="gap: 6px;">
                            <button type="button" class="btn btn-primary btn-sm" id="btn-filtrar-mov-home" style="font-size: 10px;">
                                <i class="fas fa-search me-1"></i>Buscar
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm" id="btn-limpar-filtro-mov-home" style="font-size: 10px;">
                                <i class="fas fa-eraser me-1"></i>Limpar
                            </button>
                        </div>
                    </div>
                    <div class="row mt-2" style="font-size: 11px;">
                        <div class="col-md-4">
                            <label for="filtro-mov-cc1-home">CC1</label>
                            <select class="form-control form-control-sm" id="filtro-mov-cc1-home">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="filtro-mov-cc2-home">CC2</label>
                            <select class="form-control form-control-sm" id="filtro-mov-cc2-home" disabled>
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="filtro-mov-cc3-home">CC3</label>
                            <select class="form-control form-control-sm" id="filtro-mov-cc3-home" disabled>
                                <option value="">Todos</option>
                            </select>
                        </div>
                    </div>
                </div>
                @if(!empty($isConsultaComercialHome))
                <div id="totalizador-cnpj-comercial-home" class="px-3 pt-3 pb-3">
                    <div class="linha-filtro-totalizador-manifesto-home">
                        <div class="moldura-totalizador-manifesto-home">
                            <div class="titulo-base-totalizador-home">Total geral</div>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Cidade</th>
                                        <th>Google</th>
                                        <th>Nosso Guia</th>
                                        <th>GuiaPJ</th>
                                        <th>Receita Federal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($consultaGeralPorCidade ?? [] as $cidadeGeral)
                                        <tr>
                                            <td>{{ $cidadeGeral['cidade'] }}</td>
                                            <td>{{ number_format((int) $cidadeGeral['google'], 0, ',', '.') }}</td>
                                            <td>{{ number_format((int) $cidadeGeral['nosso_guia'], 0, ',', '.') }}</td>
                                            <td>{{ number_format((int) $cidadeGeral['guia_pj'], 0, ',', '.') }}</td>
                                            <td>{{ number_format((int) $cidadeGeral['receita'], 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5">Nenhum registro nas bases.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if(!empty($consultaGeralPorCidade))
                                    <tfoot>
                                        <tr>
                                            <td>Total</td>
                                            <td>{{ number_format((int) collect($consultaGeralPorCidade)->sum('google'), 0, ',', '.') }}</td>
                                            <td>{{ number_format((int) collect($consultaGeralPorCidade)->sum('nosso_guia'), 0, ',', '.') }}</td>
                                            <td>{{ number_format((int) collect($consultaGeralPorCidade)->sum('guia_pj'), 0, ',', '.') }}</td>
                                            <td>{{ number_format((int) collect($consultaGeralPorCidade)->sum('receita'), 0, ',', '.') }}</td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
                @endif
                @if(!empty($isGestaoTransportes))
                <div id="linha-totais-consulta-manifesto-home" class="d-none px-3 pb-2">
                    <div style="display: flex; align-items: flex-start; gap: 18px; flex-wrap: wrap;">
                <div id="totais-historico-man-home" class="d-none">
                    <table style="font-family: Verdana, Geneva, sans-serif; color: #ffffff; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: left; padding: 6px 14px; border: 1px solid #ffffff;">Destino</th>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Qtd CTRC</th>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Peso</th>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Vol</th>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Valor</th>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">CTRC líquido</th>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Prev comissão</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-totais-historico-man-home">
                            <tr>
                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: left; padding: 6px 14px; border: 1px solid #ffffff;">Total</td>
                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0</td>
                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0,00</td>
                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0</td>
                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">R$ 0,00</td>
                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">R$ 0,00</td>
                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">R$ 0,00</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div id="totais-historico-rte-home" class="d-none">
                    <div style="display: flex; align-items: flex-start; gap: 18px; flex-wrap: wrap;">
                    <table style="font-family: Verdana, Geneva, sans-serif; color: #ffffff; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: left; padding: 6px 14px; border: 1px solid #ffffff;">Destino</th>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Qtd CTRC</th>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Peso</th>
                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Vol</th>
                                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Valor CTRC</th>
                                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">CTRC líquido</th>
                                                <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Prev comissão</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-totais-historico-rte-home">
                                            <tr>
                                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: left; padding: 6px 14px; border: 1px solid #ffffff;">Total</td>
                                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0</td>
                                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0,00</td>
                                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0</td>
                                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">R$ 0,00</td>
                                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">R$ 0,00</td>
                                                <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">R$ 0,00</td>
                                            </tr>
                                        </tbody>
                    </table>
                    </div>
                </div>
                    </div>
                </div>
                @endif
                <div id="envoltorio-tabela-historico-home" class="table-responsive {{ !empty($isConsultaComercialHome) ? 'd-none' : '' }}" style="max-height: 480px; overflow-y: auto;">
                    <table class="table table-sm table-hover mb-0" id="tabela-historico-home" style="font-size: 12px;{{ $isGestaoTransportes ? ' table-layout: fixed; width: 100%;' : '' }}">
                        @if($isGestaoTransportes)
                            @php
                                $consultaNfPorAno = $consultaNfPorAno ?? [];
                                $formatarIdcNf = function ($idc) {
                                    if ($idc === null) {
                                        return ['texto' => '—', 'cor' => '#9fb3c8'];
                                    }
                                    $idc = (float) $idc;
                                    $cor = $idc > 0 ? '#5cb85c' : ($idc < 0 ? '#d9534f' : '#9fb3c8');
                                    $sinal = $idc > 0 ? '+' : '';
                                    return [
                                        'texto' => $sinal . number_format($idc, 2, ',', '.') . '%',
                                        'cor' => $cor,
                                    ];
                                };
                            @endphp
                            <thead class="thead-light" style="position: sticky; top: 0; z-index: 2;">
                                <tr>
                                    <th style="padding: 8px; width: 18%;">Ano</th>
                                    <th style="padding: 8px; width: 28%;">Mês</th>
                                    <th style="padding: 8px; width: 14%; text-align: right; white-space: nowrap;" title="Índice de crescimento em relação ao mesmo período do ano anterior">IDC</th>
                                    <th style="padding: 8px; width: 40%; text-align: right; white-space: nowrap;">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($consultaNfPorAno as $grupoAno)
                                    @php $idcAno = $formatarIdcNf($grupoAno['idc'] ?? null); @endphp
                                    <tr class="linha-ano-resumo-nf"
                                        data-ano="{{ $grupoAno['ano'] }}"
                                        style="cursor: pointer; font-weight: 600; background: rgba(255,255,255,0.06);"
                                        title="Clique para expandir ou recolher os meses">
                                        <td style="padding: 8px;">
                                            <i class="fas fa-chevron-right me-2 icone-expandir-ano-nf" aria-hidden="true"></i>
                                            {{ $grupoAno['ano'] }}
                                        </td>
                                        <td style="padding: 8px;"></td>
                                        <td style="padding: 8px; text-align: right; white-space: nowrap; color: {{ $idcAno['cor'] }};" title="Crescimento da soma do ano em relação ao ano anterior">
                                            {{ $idcAno['texto'] }}
                                        </td>
                                        <td style="padding: 8px; text-align: right; white-space: nowrap;">
                                            R$ {{ number_format((float) $grupoAno['valor'], 2, ',', '.') }}
                                        </td>
                                    </tr>
                                    @foreach($grupoAno['meses'] as $mesNf)
                                        @php $idcMes = $formatarIdcNf($mesNf['idc'] ?? null); @endphp
                                        <tr class="linha-mes-detalhe-nf d-none"
                                            data-ano="{{ $grupoAno['ano'] }}"
                                            style="background: rgba(255,255,255,0.02);">
                                            <td style="padding: 6px 8px 6px 28px; color: #9fb3c8;">{{ $grupoAno['ano'] }}</td>
                                            <td style="padding: 6px 8px;">
                                                <a href="#"
                                                   class="mes-consulta-nf-home"
                                                   data-ano="{{ $mesNf['ano'] }}"
                                                   data-mes="{{ $mesNf['mes'] }}"
                                                   data-rotulo="{{ $mesNf['rotulo'] }}"
                                                   style="color:#7eb6ff;text-decoration:underline;cursor:pointer;"
                                                   title="Ver notas deste mês">
                                                    {{ $mesNf['rotulo'] }}
                                                </a>
                                            </td>
                                            <td style="padding: 6px 8px; text-align: right; white-space: nowrap; color: {{ $idcMes['cor'] }};" title="Crescimento da soma do mês em relação ao mesmo mês do ano anterior">
                                                {{ $idcMes['texto'] }}
                                            </td>
                                            <td style="padding: 6px 8px; text-align: right; white-space: nowrap;">
                                                R$ {{ number_format((float) $mesNf['valor'], 2, ',', '.') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Nenhuma nota fiscal encontrada.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if(!empty($consultaNfPorAno))
                                <tfoot>
                                    <tr style="font-weight: 700; background: rgba(255,255,255,0.08);">
                                        <td colspan="3" style="padding: 8px;">Total Geral</td>
                                        <td style="padding: 8px; text-align: right; white-space: nowrap;">
                                            R$ {{ number_format((float) collect($consultaNfPorAno)->sum('valor'), 2, ',', '.') }}
                                        </td>
                                    </tr>
                                </tfoot>
                            @endif
                        @else
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 2;">
                            <tr>
                                <th style="padding: 8px;">Empresa</th>
                                <th style="padding: 8px;">Operadora</th>
                                <th style="padding: 8px;">Vencimento</th>
                                <th style="padding: 8px; text-align: center;">Qtd Contas</th>
                                <th style="padding: 8px; text-align: center;">Qtd Tel</th>
                                <th style="padding: 8px; text-align: right;">Valor Oper</th>
                                <th style="padding: 8px; text-align: right;">Valor Empr</th>
                                <th style="padding: 8px; text-align: right;">Receita</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($historicoPorEmpresa as $grupo)
                                <tr class="linha-empresa-resumo"
                                    data-empresa-id="{{ $grupo->id_empresa }}"
                                    style="cursor: pointer; font-weight: 600; background: rgba(255,255,255,0.06);"
                                    title="Clique para expandir ou recolher o detalhe por vencimento">
                                    <td style="padding: 8px;" colspan="3">
                                        <i class="fas fa-chevron-right me-2 icone-expandir" aria-hidden="true"></i>
                                        {{ $grupo->empresa }}
                                        <small class="text-muted ml-2">(subtotal)</small>
                                    </td>
                                    <td style="padding: 8px; text-align: center;">
                                        <span class="badge badge-info">{{ (int) $grupo->qtd_contas }}</span>
                                    </td>
                                    <td style="padding: 8px; text-align: center;">{{ (int) $grupo->qtd_telefones }}</td>
                                    <td style="padding: 8px; text-align: right;">
                                        R$ {{ number_format((float) $grupo->valor_total, 2, ',', '.') }}
                                    </td>
                                    <td style="padding: 8px; text-align: right;">
                                        R$ {{ number_format((float) $grupo->valor_empresa_total, 2, ',', '.') }}
                                    </td>
                                    <td style="padding: 8px; text-align: right;">
                                        R$ {{ number_format((float) $grupo->receita, 2, ',', '.') }}
                                    </td>
                                </tr>

                                @foreach($grupo->detalhes as $item)
                                    <tr class="linha-empresa-detalhe d-none"
                                        data-empresa-id="{{ $grupo->id_empresa }}"
                                        style="background: rgba(255,255,255,0.02);">
                                        <td style="padding: 6px 8px 6px 28px; color: #9fb3c8;">{{ $grupo->empresa }}</td>
                                        <td style="padding: 6px 8px;">{{ $item->operadora }}</td>
                                        <td style="padding: 6px 8px;">
                                            <a href="#"
                                               class="vencimento-consulta-home"
                                               data-id-empresa="{{ $item->id_empresa }}"
                                               data-id-operadora="{{ $item->id_operadora }}"
                                               data-vencimento="{{ $item->data_vencimento ? \Carbon\Carbon::parse($item->data_vencimento)->format('Y-m-d') : '' }}"
                                               data-empresa="{{ $grupo->empresa }}"
                                               data-operadora="{{ $item->operadora }}"
                                               style="color:#7eb6ff;text-decoration:underline;cursor:pointer;"
                                               title="Ver agrupamento por telefone">
                                                {{ $item->data_vencimento ? \Carbon\Carbon::parse($item->data_vencimento)->format('d/m/Y') : 'N/A' }}
                                            </a>
                                        </td>
                                        <td style="padding: 6px 8px; text-align: center;">
                                            <span class="badge badge-secondary">{{ (int) $item->qtd_contas }}</span>
                                        </td>
                                        <td style="padding: 6px 8px; text-align: center;">{{ (int) $item->qtd_telefones }}</td>
                                        <td style="padding: 6px 8px; text-align: right;">
                                            R$ {{ number_format((float) $item->valor_total, 2, ',', '.') }}
                                        </td>
                                        <td style="padding: 6px 8px; text-align: right;">
                                            R$ {{ number_format((float) $item->valor_empresa_total, 2, ',', '.') }}
                                        </td>
                                        <td style="padding: 6px 8px; text-align: right;">
                                            R$ {{ number_format((float) $item->receita, 2, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Nenhum histórico de tratamento encontrado.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($historicoPorEmpresa->isNotEmpty())
                            <tfoot>
                                <tr style="font-weight: 700; background: rgba(255,255,255,0.08);">
                                    <td colspan="3" style="padding: 8px;">Total Geral</td>
                                    <td style="padding: 8px; text-align: center;">{{ (int) $historicoTratamento->sum('qtd_contas') }}</td>
                                    <td style="padding: 8px; text-align: center;">{{ (int) $historicoTratamento->sum('qtd_telefones') }}</td>
                                    <td style="padding: 8px; text-align: right;">
                                        R$ {{ number_format((float) $historicoTratamento->sum('valor_total'), 2, ',', '.') }}
                                    </td>
                                    <td style="padding: 8px; text-align: right;">
                                        R$ {{ number_format((float) $historicoTratamento->sum('valor_empresa_total'), 2, ',', '.') }}
                                    </td>
                                    <td style="padding: 8px; text-align: right;">
                                        R$ {{ number_format((float) $historicoTratamento->sum('receita'), 2, ',', '.') }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                        @endif
                    </table>
                </div>
            </div>
        </div>

        @include('home.partials.sistemas-apoio')
        @if($isGestaoTransportes)
            @include('home.partials.previsao-custo')
            @include('home.partials.gps')
            @include('home.partials.manifestar-entrega')
            @include('home.partials.comercial')
        @endif

        @if(!$isGestaoTransportes && !$isAdmin && Route::has('tratar-telecom.index'))
        <div class="card d-none" id="painel-tratar-telefonia-home">
            <div class="card-header cabecalho-consulta-transportes">
                <div class="linha-cabecalho-consulta linha-cabecalho-centro">
                    <a href="{{ route('home') }}" class="btn btn-sm btn-home-inicial-telefonia" title="Voltar à home inicial">
                        <i class="fas fa-home me-1"></i>Home Inicial
                    </a>
                </div>
            </div>
            <div class="card-body">
                <iframe id="iframe-tratar-telefonia-home" title="Tratar telefonia" src="" style="width: 100%; min-height: 70vh; height: calc(100vh - 240px); border: 0; background: transparent;"></iframe>
            </div>
        </div>
        @endif

        @if($isGestaoTransportes)
        <div class="card d-none" id="painel-importar-home">
            <div class="card-header cabecalho-consulta-transportes">
                <div class="linha-cabecalho-consulta">
                    <h3 class="card-title mb-0 titulo-linha-consulta" id="titulo-painel-importar-home">
                        <i class="fas fa-upload me-2"></i>{{ $isConsultaMovHome ? 'Importar Movimentação' : (($isConsultaManHome || $isConsultaRteHome) ? 'Importar Manifesto' : 'Importar NFE') }}
                    </h3>
                    <div class="botoes-linha-consulta d-none" id="botoes-importar-home">
                        <a href="{{ route('home') }}" class="btn btn-sm btn-menu-inicial-transportes" id="btn-menu-inicial-importar-home" title="Voltar ao menu inicial">
                            <i class="fas fa-home me-1"></i>Menu Inicial
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                @include('tratar-telecom.partials.form-importacao')
            </div>
        </div>
        @endif

        {{-- Painel Cadastro: só aparece ao clicar em Atualizar Cadastro --}}
        <div class="card d-none" id="painel-cadastro-home">
            <div class="card-header cabecalho-consulta-transportes">
                <div class="linha-cabecalho-consulta">
                    <h3 class="card-title mb-0 titulo-linha-consulta">
                        <i class="fas fa-user-plus me-2"></i>Cadastro de Telefones
                    </h3>
                    <div class="botoes-linha-consulta">
                        @if($isGestaoTransportes)
                        <a href="{{ route('home') }}" class="btn btn-sm btn-menu-inicial-transportes" title="Voltar ao menu inicial">
                            <i class="fas fa-home me-1"></i>Menu Inicial
                        </a>
                        @else
                        <a href="{{ route('home') }}" class="btn btn-sm btn-home-inicial-telefonia" title="Voltar à home inicial">
                            <i class="fas fa-home me-1"></i>Home Inicial
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-body">
                @include('tratar-telecom.partials.cadastro-telefones-form', [
                    'incluirBotoesCadastroRapido' => true,
                    'mostrarFiltroEmpresaCadastro' => !empty($isMasterOuParceiro),
                ])
            </div>
        </div>

        {{-- Painel Evolução Gráfica --}}
        <div class="card d-none" id="painel-evolucao-home">
            <div class="card-header cabecalho-consulta-transportes">
                <div class="linha-cabecalho-consulta {{ $isGestaoTransportes ? '' : 'linha-historico-telefonia' }}">
                    <h3 class="card-title mb-0 titulo-linha-consulta" id="titulo-painel-evolucao-home">
                        <i class="fas fa-chart-bar me-2"></i>Evolução Gráfica
                    </h3>
                    <div id="troca-consulta-evolucao-home" class="botoes-linha-consulta">
                        @if($isGestaoTransportes)
                        <button type="button" class="btn btn-sm" id="btn-evolucao-nfe-home" title="Gráfico de evolução das notas fiscais">
                            <i class="fas fa-file-invoice me-1"></i>NFE
                        </button>
                        <button type="button" class="btn btn-sm" id="btn-evolucao-movimentacao-home" title="Gráfico de evolução da movimentação financeira">
                            <i class="fas fa-university me-1"></i>Movimentação
                        </button>
                        <button type="button" class="btn btn-sm" id="btn-evolucao-telefonia-home" title="Gráfico de evolução da telefonia">
                            <i class="fas fa-phone-alt me-1"></i>Telefonia
                        </button>
                        <a href="{{ route('home') }}" class="btn btn-sm btn-menu-inicial-transportes" title="Voltar ao menu inicial">
                            <i class="fas fa-home me-1"></i>Menu Inicial
                        </a>
                        @else
                        <a href="{{ route('home') }}" class="btn btn-sm btn-home-inicial-telefonia" title="Voltar à home inicial">
                            <i class="fas fa-home me-1"></i>Home Inicial
                        </a>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div id="filtros-evolucao-manifesto-home" class="d-none mb-3">
                    <div class="linha-filtro-totalizador-manifesto-home">
                        <div class="moldura-filtro-manifesto-home">
                            <div>
                                <div class="d-flex align-items-end linha-datas-filtro-manifesto" style="gap: 10px;">
                                    <div>
                                        <label for="filtro-evo-man-data-inicio">Período inicial</label>
                                        <input type="date" class="form-control form-control-sm" id="filtro-evo-man-data-inicio">
                                    </div>
                                    <div>
                                        <label for="filtro-evo-man-data-fim">Período final</label>
                                        <input type="date" class="form-control form-control-sm" id="filtro-evo-man-data-fim">
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label for="filtro-evo-man-empresa">Empresa</label>
                                <select class="form-control form-control-sm" id="filtro-evo-man-empresa">
                                    <option value="">Todas</option>
                                </select>
                            </div>
                            <div class="d-flex align-items-end linha-destino-filtro-manifesto" style="gap: 10px;">
                                <div>
                                    <label for="filtro-evo-man-destino">Destino</label>
                                    <select class="form-control form-control-sm" id="filtro-evo-man-destino">
                                        <option value="">Todos</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="filtro-tipo-grafico-evolucao-manifesto-home">Tipo de gráfico</label>
                                    <select class="form-control form-control-sm" id="filtro-tipo-grafico-evolucao-manifesto-home">
                                        <option value="peso" selected>Total mensal em barras por peso</option>
                                        <option value="volume">Total mensal em barras por volume</option>
                                        <option value="registros">Total mensal em barras por registros</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="moldura-totalizador-manifesto-home">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Destino</th>
                                        <th>Registros</th>
                                        <th>Peso</th>
                                        <th>Volume</th>
                                        <th>Valor frete</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-totalizador-destino-evolucao-man"></tbody>
                                <tfoot id="tfoot-totalizador-destino-evolucao-man"></tfoot>
                            </table>
                            <div id="acoes-filtro-evolucao-manifesto-home">
                                <div class="d-flex" style="gap: 8px;">
                                    <button type="button" class="btn btn-primary" id="btn-filtrar-evolucao-manifesto-home">
                                        <i class="fas fa-search me-1"></i>Buscar
                                    </button>
                                    <button type="button" class="btn btn-secondary" id="btn-limpar-evolucao-manifesto-home">
                                        <i class="fas fa-eraser me-1"></i>Limpar
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="moldura-totalizador-manifesto-home">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Empresa</th>
                                        <th>Registros</th>
                                        <th>Peso</th>
                                        <th>Volume</th>
                                        <th>Valor frete</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-totalizador-empresa-evolucao-man"></tbody>
                                <tfoot id="tfoot-totalizador-empresa-evolucao-man"></tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="row mb-3 {{ !empty($isGestaoTransportes) ? 'd-none' : '' }}" id="filtros-evolucao-telecom-home" style="font-size: 11px;">
                    <div class="col-md-2">
                        <label for="filtro-empresa-evolucao-home" class="form-label" style="font-size: 10px;">Empresa</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-evolucao-home" style="font-size: 10px;">
                            <option value="">Todas</option>
                            @foreach($empresasGrafico ?? [] as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filtro-conta-evolucao-home" class="form-label" style="font-size: 10px;">Conta</label>
                        <select class="form-control form-control-sm" id="filtro-conta-evolucao-home" style="font-size: 10px;">
                            <option value="">Todas</option>
                            @foreach($contasGrafico ?? [] as $conta)
                                <option value="{{ $conta->id }}" data-empresa="{{ $conta->id_empresa }}">{{ $conta->nome_conta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="filtro-telefone-evolucao-home" class="form-label" style="font-size: 10px;">Telefone</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-telefone-evolucao-home" placeholder="Número..." style="font-size: 10px;">
                    </div>
                    <div class="col-md-2">
                        <label for="filtro-vencimento-inicio-evolucao-home" class="form-label" style="font-size: 10px;">Venc. Inicial</label>
                        <input type="date" class="form-control form-control-sm" id="filtro-vencimento-inicio-evolucao-home" style="font-size: 10px;">
                    </div>
                    <div class="col-md-2">
                        <label for="filtro-vencimento-fim-evolucao-home" class="form-label" style="font-size: 10px;">Venc. Final</label>
                        <input type="date" class="form-control form-control-sm" id="filtro-vencimento-fim-evolucao-home" style="font-size: 10px;">
                    </div>
                    <div class="col-md-1">
                        <label for="filtro-metric-evolucao-home" class="form-label" style="font-size: 10px;">Resultado</label>
                        <select class="form-control form-control-sm" id="filtro-metric-evolucao-home" style="font-size: 10px;">
                            <option value="valor_empresa">Valor Empresa</option>
                            <option value="valor">Valor</option>
                            <option value="receita">Receita</option>
                            <option value="uso_dados">Uso de Dados</option>
                            <option value="uso_voz">Uso de Voz</option>
                            <option value="voz_x_dados">Voz x Dados</option>
                            <option value="excedente">Excedente</option>
                        </select>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="button" class="btn btn-primary btn-sm btn-block" id="btn-buscar-evolucao-home" style="font-size: 10px;">
                            <i class="fas fa-search me-1"></i>Buscar
                        </button>
                    </div>
                </div>
                <div class="{{ empty($isGestaoTransportes) ? 'd-none' : '' }} mb-3" id="filtros-evolucao-transportadora-home">
                    @php $anoPadraoGraficoNf = collect($anosGraficoNf ?? [])->first(); @endphp
                    <select class="d-none" id="filtro-ano-evolucao-nf-home" aria-hidden="true" tabindex="-1">
                        <option value="">Todos</option>
                        @foreach($anosGraficoNf ?? [] as $anoNf)
                            <option value="{{ $anoNf }}" {{ (string) $anoNf === (string) $anoPadraoGraficoNf ? 'selected' : '' }}>{{ $anoNf }}</option>
                        @endforeach
                    </select>
                    <input type="date" class="d-none" id="filtro-data-emissao-evolucao-nf-home" aria-hidden="true" tabindex="-1">
                    <div class="linha-filtro-totalizador-manifesto-home">
                    <div class="moldura-filtro-manifesto-home">
                        <div class="d-flex align-items-end linha-datas-filtro-manifesto" style="gap: 10px;">
                            <div>
                                <label for="filtro-periodo-inicio-evolucao-nf-home">Período inicial</label>
                                <input type="date" class="form-control form-control-sm" id="filtro-periodo-inicio-evolucao-nf-home" value="{{ $anoPadraoGraficoNf ? $anoPadraoGraficoNf . '-01-01' : '' }}">
                            </div>
                            <div>
                                <label for="filtro-periodo-fim-evolucao-nf-home">Período final</label>
                                <input type="date" class="form-control form-control-sm" id="filtro-periodo-fim-evolucao-nf-home" value="{{ $anoPadraoGraficoNf ? $anoPadraoGraficoNf . '-12-31' : '' }}">
                            </div>
                        </div>
                        <div>
                            <label for="filtro-tomador-evolucao-nf-home">Tomador</label>
                            <select class="form-control form-control-sm" id="filtro-tomador-evolucao-nf-home">
                                <option value="">Todos</option>
                                @foreach($tomadoresGraficoNf ?? [] as $tomadorNf)
                                    <option value="{{ $tomadorNf }}">{{ $tomadorNf }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div id="meio-filtro-evolucao-nfe-home">
                        <div>
                            <label for="filtro-grupo-economico-evolucao-nf-home">Grupo econômico</label>
                            <select class="form-control form-control-sm" id="filtro-grupo-economico-evolucao-nf-home" multiple style="width: 100%;">
                                @foreach($gruposEconomicosGraficoNf ?? [] as $grupoNf)
                                    <option value="{{ $grupoNf }}">{{ $grupoNf }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="filtro-tipo-grafico-evolucao-nf-home">Tipo de gráfico</label>
                            <select class="form-control form-control-sm" id="filtro-tipo-grafico-evolucao-nf-home">
                                <option value="emissao" selected>Por emissão</option>
                                <option value="tomador">Por tomador</option>
                            </select>
                        </div>
                        <div id="acoes-filtro-evolucao-nfe-home">
                            <div class="d-flex" style="gap: 8px;">
                                <button type="button" class="btn btn-primary" id="btn-buscar-evolucao-nf-home">
                                    <i class="fas fa-search me-1"></i>Buscar
                                </button>
                                <button type="button" class="btn btn-secondary" id="btn-limpar-evolucao-nf-home">
                                    <i class="fas fa-eraser me-1"></i>Limpar
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="moldura-totalizador-manifesto-home">
                        <table>
                            <thead>
                                <tr>
                                    <th>Grupo econômico</th>
                                    <th>Registros</th>
                                    <th>Valor</th>
                                    <th>Avarias</th>
                                    <th>Compras</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-totalizador-grupo-evolucao-nf-home"></tbody>
                            <tfoot id="tfoot-totalizador-grupo-evolucao-nf-home"></tfoot>
                        </table>
                    </div>
                    </div>
                </div>
                <div class="d-none" id="filtros-evolucao-mov-home" style="font-size: 11px;">
                    <div class="row mb-2">
                        <div class="col-md-1">
                            <label for="filtro-ano-evolucao-mov-home" class="form-label" style="font-size: 10px;">Ano</label>
                            <select class="form-control form-control-sm" id="filtro-ano-evolucao-mov-home" style="font-size: 10px;">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="filtro-periodo-inicio-evolucao-mov-home" class="form-label" style="font-size: 10px;">Período inicial</label>
                            <input type="date" class="form-control form-control-sm" id="filtro-periodo-inicio-evolucao-mov-home" style="font-size: 10px;">
                        </div>
                        <div class="col-md-2">
                            <label for="filtro-periodo-fim-evolucao-mov-home" class="form-label" style="font-size: 10px;">Período final</label>
                            <input type="date" class="form-control form-control-sm" id="filtro-periodo-fim-evolucao-mov-home" style="font-size: 10px;">
                        </div>
                        <div class="col-md-2">
                            <label for="filtro-data-evolucao-mov-home" class="form-label" style="font-size: 10px;">Data</label>
                            <input type="date" class="form-control form-control-sm" id="filtro-data-evolucao-mov-home" style="font-size: 10px;">
                        </div>
                        <div class="col-md-3">
                            <label for="filtro-banco-evolucao-mov-home" class="form-label" style="font-size: 10px;">Banco</label>
                            <select class="form-control form-control-sm" id="filtro-banco-evolucao-mov-home" style="font-size: 10px;">
                                <option value="">Todos</option>
                                <option value="SICOB">SICOB</option>
                                <option value="ASAS">ASAS</option>
                                <option value="MEI">MEI</option>
                                <option value="CCX FED - POUP">CCX FED - POUP</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-primary btn-sm btn-block" id="btn-buscar-evolucao-mov-home" style="font-size: 10px;">
                                <i class="fas fa-search me-1"></i>Buscar
                            </button>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-5">
                            <label for="filtro-tipo-evento-evolucao-mov-home" class="form-label" style="font-size: 10px;">Tipo evento</label>
                            <select class="form-control form-control-sm" id="filtro-tipo-evento-evolucao-mov-home" multiple style="font-size: 10px; width: 100%;">
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="filtro-tipo-grafico-evolucao-mov-home" class="form-label" style="font-size: 10px;">Tipo de gráfico</label>
                            <select class="form-control form-control-sm" id="filtro-tipo-grafico-evolucao-mov-home" style="font-size: 10px;">
                                <option value="emissao" selected>Por mês</option>
                                <option value="banco">Por banco</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12 d-flex justify-content-end">
                        <button type="button" class="btn btn-danger btn-sm" id="btn-gerar-pdf-evolucao-home" style="font-size: 10px;">
                            <i class="fas fa-file-pdf me-1"></i>Gerar PDF
                        </button>
                    </div>
                </div>
                <div id="barra-resultado-evolucao-home" class="d-flex align-items-center justify-content-between mb-3 px-3 py-2" style="background: rgba(23,162,184,0.12); border: 1px solid rgba(23,162,184,0.35); border-radius: 6px;">
                    <div>
                        <div style="font-size: 10px; text-transform: uppercase; letter-spacing: 0.4px; opacity: 0.8;">Resultado da pesquisa</div>
                        <div id="titulo-resultado-evolucao-home" style="font-size: 13px; font-weight: 700;">{{ !empty($isGestaoTransportes) ? 'Valor total' : 'Valor Empresa' }}</div>
                    </div>
                    <div class="text-right">
                        <div style="font-size: 10px; opacity: 0.8;">Total</div>
                        <div id="total-resultado-evolucao-home" style="font-size: 18px; font-weight: 800; color: #17a2b8;">R$ 0,00</div>
                    </div>
                </div>
                <div class="mb-2 text-center">
                    <h5 id="titulo-tipo-grafico-evolucao-home" class="mb-1" style="font-size: 14px; font-weight: 700;">
                        {{ !empty($isGestaoTransportes) ? 'Gráfico de Barras Verticais com Linha de Evolução — Todas as notas — Valor total' : 'Gráfico de Barras Verticais com Linha de Evolução' }}
                    </h5>
                    <small id="resumo-evolucao-home" class="text-muted" style="font-size: 11px;"></small>
                </div>
                <div style="position: relative; height: 420px;">
                    <canvas id="canvas-evolucao-home"></canvas>
                </div>
                <div class="table-responsive mt-3 wrap-tabela-resultado-grafico" id="wrap-tabela-resultado-evolucao-home">
                    <table class="table table-sm table-bordered mb-0 tabela-resultado-grafico" id="tabela-resultado-evolucao-home" style="font-size: 11px;">
                        <thead>
                            <tr>
                                <th style="padding: 6px 8px;">Período</th>
                                <th style="padding: 6px 8px; text-align: right;">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="2" class="text-center text-muted py-3">Execute uma busca para ver o resultado.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-datas-empresa-manifesto-home" tabindex="-1" role="dialog" aria-labelledby="titulo-datas-empresa-manifesto-home" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo-datas-empresa-manifesto-home">Datas de chegada</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="moldura-totalizador-manifesto-home">
                    <table>
                        <thead>
                            <tr>
                                <th>Data de chegada</th>
                                <th>Empresa</th>
                                <th>Registros</th>
                                <th>Peso</th>
                                <th>Volume</th>
                                <th>Valor frete</th>
                                <th>Comissão</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-datas-empresa-manifesto-home"></tbody>
                        <tfoot id="tfoot-datas-empresa-manifesto-home"></tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Fechar
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Gerar PDF Evolução --}}
<div class="modal fade" id="modal-foto-comercial-home" tabindex="-1" role="dialog" aria-labelledby="titulo-foto-comercial-home" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo-foto-comercial-home">Foto do local</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <iframe id="iframe-foto-comercial-home" title="Foto do local no Google Maps" allowfullscreen referrerpolicy="no-referrer-when-downgrade" src="about:blank"></iframe>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modal-pdf-evolucao-home" tabindex="-1" role="dialog" aria-labelledby="modal-pdf-evolucao-home-titulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-pdf-evolucao-home-titulo">
                    <i class="fas fa-file-pdf me-1 text-danger"></i>Gerar PDF do gráfico
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-3">
                    <label for="nome-arquivo-pdf-evolucao-home" style="font-size: 12px;">Nome do arquivo</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" id="nome-arquivo-pdf-evolucao-home" maxlength="120" placeholder="evolucao-grafica">
                        <div class="input-group-append">
                            <span class="input-group-text">.pdf</span>
                        </div>
                    </div>
                </div>
                <div class="alert alert-info mb-0" style="font-size: 12px;">
                    <i class="fas fa-folder-open me-1"></i>
                    Ao confirmar, o navegador abrirá a janela para você <strong>escolher a pasta</strong> e confirmar o endereço onde o arquivo será salvo.
                </div>
                <small id="destino-pdf-evolucao-home" class="d-block mt-2 text-muted" style="font-size: 11px;"></small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger btn-sm" id="btn-confirmar-pdf-evolucao-home">
                    <i class="fas fa-check me-1"></i>Confirmar e salvar
                </button>
            </div>
        </div>
    </div>
</div>
@if(!empty($isGestaoTransportes))
<div class="modal fade" id="modal-editar-nota-historico-home" tabindex="-1" role="dialog" aria-labelledby="modal-editar-nota-historico-home-titulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <form id="form-editar-nota-historico-home">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-editar-nota-historico-home-titulo">
                        <i class="fas fa-pencil-alt me-1"></i>Editar nota fiscal
                    </h5>
                    <div class="custom-control custom-checkbox mb-0 ml-3 mr-auto">
                        <input type="checkbox" class="custom-control-input" id="edit-nf-historico-permitir-edicao">
                        <label class="custom-control-label" for="edit-nf-historico-permitir-edicao" style="font-size: 12px;">
                            Editar
                        </label>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group d-none" id="grupo-selecionar-nota-historico-home">
                        <label for="select-nota-historico-home" style="font-size: 12px;">Nota fiscal</label>
                        <select class="form-control form-control-sm" id="select-nota-historico-home"></select>
                    </div>
                    <input type="hidden" id="edit-nf-historico-id">
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label for="edit-nf-historico-pk" style="font-size: 12px;">ID</label>
                                <input type="text" class="form-control form-control-sm" id="edit-nf-historico-pk" readonly tabindex="-1">
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label for="edit-nf-historico-numero-nfse" style="font-size: 12px;">Número da NFS-e</label>
                                <input type="text" class="form-control form-control-sm" id="edit-nf-historico-numero-nfse" maxlength="255" readonly tabindex="-1">
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label for="edit-nf-historico-data-emissao" style="font-size: 12px;">Data de emissão</label>
                                <input type="date" class="form-control form-control-sm" id="edit-nf-historico-data-emissao" style="font-size: 11px;">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label for="edit-nf-historico-numero-documento" style="font-size: 12px;">Nº documento</label>
                                <input type="text" class="form-control form-control-sm" id="edit-nf-historico-numero-documento" maxlength="255" readonly tabindex="-1">
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="form-group">
                                <label for="edit-nf-historico-nome-prestador" style="font-size: 12px;">Nome do prestador</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control form-control-sm" id="edit-nf-historico-nome-prestador" maxlength="255" readonly tabindex="-1">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-success btn-novo-cadastro-nf" id="btn-novo-prestador-nf-edit-home" title="Cadastrar ou editar prestador">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label for="edit-nf-historico-nome-tomador" style="font-size: 12px;">Nome do tomador</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control form-control-sm" id="edit-nf-historico-nome-tomador" maxlength="255" readonly tabindex="-1">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-success btn-novo-cadastro-nf" id="btn-novo-tomador-nf-edit-home" title="Cadastrar ou editar tomador">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="edit-nf-historico-documento-tomador" style="font-size: 12px;">Nº documento tomador</label>
                                <input type="text" class="form-control form-control-sm" id="edit-nf-historico-documento-tomador" maxlength="255" readonly tabindex="-1">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit-nf-historico-grupo-economico" style="font-size: 12px;">Grupo econômico</label>
                                <select class="form-control form-control-sm" id="edit-nf-historico-grupo-economico">
                                    <option value="">Selecione...</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit-nf-historico-valor" style="font-size: 12px;">Valor total da NFS-e (R$)</label>
                                <input type="text" class="form-control form-control-sm" id="edit-nf-historico-valor" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit-nf-historico-desconto-inadimplencia" style="font-size: 12px;">Descontos inadimplência (R$)</label>
                                <input type="text" class="form-control form-control-sm" id="edit-nf-historico-desconto-inadimplencia" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit-nf-historico-desconto-avarias" style="font-size: 12px;">Desconto avarias (R$)</label>
                                <input type="text" class="form-control form-control-sm" id="edit-nf-historico-desconto-avarias" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="edit-nf-historico-desconto-compras" style="font-size: 12px;">Desconto compras (R$)</label>
                                <input type="text" class="form-control form-control-sm" id="edit-nf-historico-desconto-compras" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="edit-nf-historico-descricao" style="font-size: 12px;">Descrição</label>
                        <textarea class="form-control form-control-sm" id="edit-nf-historico-descricao" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-md-0">
                                <label for="edit-nf-historico-created-at" style="font-size: 12px;">Criado em</label>
                                <input type="text" class="form-control form-control-sm" id="edit-nf-historico-created-at" maxlength="255" readonly tabindex="-1">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label for="edit-nf-historico-updated-at" style="font-size: 12px;">Atualizado em</label>
                                <input type="text" class="form-control form-control-sm" id="edit-nf-historico-updated-at" maxlength="255" readonly tabindex="-1">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="btn-salvar-nota-historico-home">
                        <i class="fas fa-save me-1"></i>Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="modal-cadastrar-nota-historico-home" tabindex="-1" role="dialog" aria-labelledby="modal-cadastrar-nota-historico-home-titulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <form id="form-cadastrar-nota-historico-home">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-cadastrar-nota-historico-home-titulo">
                        <i class="fas fa-plus me-1"></i>Cadastrar nota fiscal
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="cad-nf-historico-numero-nfse" style="font-size: 12px;">Número da NFS-e</label>
                        <input type="text" class="form-control form-control-sm" id="cad-nf-historico-numero-nfse" maxlength="255">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="cad-nf-historico-nome-prestador" style="font-size: 12px;">Nome do prestador</label>
                                <div class="input-group input-group-sm">
                                    <select class="form-control form-control-sm" id="cad-nf-historico-nome-prestador" required>
                                        <option value="">Selecione...</option>
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-success btn-novo-cadastro-nf" id="btn-novo-prestador-nf-home" title="Novo cadastro de prestador">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="cad-nf-historico-numero-documento" style="font-size: 12px;">Nº documento</label>
                                <input type="text" class="form-control form-control-sm" id="cad-nf-historico-numero-documento" maxlength="255" readonly tabindex="-1">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="cad-nf-historico-nome-tomador" style="font-size: 12px;">Nome do tomador</label>
                                <div class="input-group input-group-sm">
                                    <select class="form-control form-control-sm" id="cad-nf-historico-nome-tomador" required>
                                        <option value="">Selecione...</option>
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-success btn-novo-cadastro-nf" id="btn-novo-tomador-nf-home" title="Novo cadastro de tomador">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="cad-nf-historico-documento-tomador" style="font-size: 12px;">Nº documento tomador</label>
                                <input type="text" class="form-control form-control-sm" id="cad-nf-historico-documento-tomador" maxlength="255" readonly tabindex="-1">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="cad-nf-historico-grupo-economico" style="font-size: 12px;">Grupo econômico</label>
                                <select class="form-control form-control-sm" id="cad-nf-historico-grupo-economico">
                                    <option value="">Selecione...</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="cad-nf-historico-data-emissao" style="font-size: 12px;">Data de emissão</label>
                                <input type="date" class="form-control form-control-sm" id="cad-nf-historico-data-emissao" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="cad-nf-historico-valor" style="font-size: 12px;">Valor total da NFS-e (R$)</label>
                                <input type="text" class="form-control form-control-sm" id="cad-nf-historico-valor" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="cad-nf-historico-desconto-inadimplencia" style="font-size: 12px;">Descontos inadimplência (R$)</label>
                                <input type="text" class="form-control form-control-sm" id="cad-nf-historico-desconto-inadimplencia" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="cad-nf-historico-desconto-avarias" style="font-size: 12px;">Desconto avarias (R$)</label>
                                <input type="text" class="form-control form-control-sm" id="cad-nf-historico-desconto-avarias" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-3">
                                <label for="cad-nf-historico-desconto-compras" style="font-size: 12px;">Desconto compras (R$)</label>
                                <input type="text" class="form-control form-control-sm" id="cad-nf-historico-desconto-compras" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="cad-nf-historico-descricao" style="font-size: 12px;">Descrição</label>
                        <textarea class="form-control form-control-sm" id="cad-nf-historico-descricao" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm" id="btn-salvar-cadastro-nota-historico-home">
                        <i class="fas fa-save me-1"></i>Cadastrar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade modal-cadastro-rapido" id="modal-novo-prestador-nf-home" tabindex="-1" role="dialog" aria-labelledby="modal-novo-prestador-nf-home-titulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="form-novo-prestador-nf-home">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-novo-prestador-nf-home-titulo">
                        <i class="fas fa-plus me-1"></i>Novo cadastro de prestador
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="popup-prestador-id">
                    <div class="form-group mb-3">
                        <label for="popup-prestador-numero-documento" style="font-size: 12px;">Número documento</label>
                        <input type="text" class="form-control form-control-sm" id="popup-prestador-numero-documento" maxlength="18" autocomplete="off" required>
                        <small id="popup-prestador-status" class="form-text text-muted" style="font-size: 11px;"></small>
                    </div>
                    <div class="form-group mb-3 d-none" id="grupo-editar-prestador-nf-home">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="popup-prestador-permitir-edicao">
                            <label class="custom-control-label" for="popup-prestador-permitir-edicao" style="font-size: 12px;">
                                Permitir editar os dados do prestador
                            </label>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="popup-prestador-nome" style="font-size: 12px;">Nome prestador</label>
                        <input type="text" class="form-control form-control-sm" id="popup-prestador-nome" maxlength="255" autocomplete="off" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm" id="btn-salvar-novo-prestador-nf-home">
                        <i class="fas fa-save me-1"></i>Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade modal-cadastro-rapido" id="modal-novo-tomador-nf-home" tabindex="-1" role="dialog" aria-labelledby="modal-novo-tomador-nf-home-titulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="form-novo-tomador-nf-home">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-novo-tomador-nf-home-titulo">
                        <i class="fas fa-plus me-1"></i>Novo cadastro de tomador
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="popup-tomador-id">
                    <div class="form-group mb-3">
                        <label for="popup-tomador-numero-documento" style="font-size: 12px;">Número documento tomador</label>
                        <input type="text" class="form-control form-control-sm" id="popup-tomador-numero-documento" maxlength="18" autocomplete="off" required>
                        <small id="popup-tomador-status" class="form-text text-muted" style="font-size: 11px;"></small>
                    </div>
                    <div class="form-group mb-3 d-none" id="grupo-editar-tomador-nf-home">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="popup-tomador-permitir-edicao">
                            <label class="custom-control-label" for="popup-tomador-permitir-edicao" style="font-size: 12px;">
                                Permitir editar os dados do tomador
                            </label>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label for="popup-tomador-nome" style="font-size: 12px;">Nome tomador</label>
                        <input type="text" class="form-control form-control-sm" id="popup-tomador-nome" maxlength="255" autocomplete="off" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="popup-tomador-sigla" style="font-size: 12px;">Sigla</label>
                        <input type="text" class="form-control form-control-sm" id="popup-tomador-sigla" maxlength="40" autocomplete="off">
                    </div>
                    <div class="form-group mb-0">
                        <label for="popup-tomador-grupo-economico" style="font-size: 12px;">Grupo econômico</label>
                        <input type="text" class="form-control form-control-sm" id="popup-tomador-grupo-economico" list="datalist-grupos-economicos-tomador-nf" maxlength="255" autocomplete="off">
                        <datalist id="datalist-grupos-economicos-tomador-nf"></datalist>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm" id="btn-salvar-novo-tomador-nf-home">
                        <i class="fas fa-save me-1"></i>Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="modal-movimentacao-historico-home" tabindex="-1" role="dialog" aria-labelledby="modal-movimentacao-historico-home-titulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="form-movimentacao-historico-home">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-movimentacao-historico-home-titulo">
                        <i class="fas fa-plus me-1"></i>Cadastrar movimentação
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="mov-historico-id">
                    <input type="hidden" id="mov-historico-origem" value="historico">
                    <div class="form-group mb-3">
                        <label for="mov-historico-data" style="font-size: 12px;">Data</label>
                        <input type="date" class="form-control form-control-sm" id="mov-historico-data" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="mov-historico-descricao" style="font-size: 12px;">Descrição</label>
                        <input type="text" class="form-control form-control-sm" id="mov-historico-descricao" maxlength="255">
                    </div>
                    <div class="form-group mb-3">
                        <label for="mov-historico-tipo-evento" style="font-size: 12px;">Tipo evento</label>
                        <select class="form-control form-control-sm" id="mov-historico-tipo-evento" required>
                            <option value="">Selecione...</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label for="mov-historico-banco" style="font-size: 12px;">Banco</label>
                        <select class="form-control form-control-sm" id="mov-historico-banco" required>
                            <option value="">Selecione...</option>
                            <option value="SICOB">SICOB</option>
                            <option value="ASAS">ASAS</option>
                            <option value="MEI">MEI</option>
                            <option value="CCX FED - POUP">CCX FED - POUP</option>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label for="mov-historico-valor" style="font-size: 12px;">Valor (R$)</label>
                        <input type="text" class="form-control form-control-sm" id="mov-historico-valor" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="mov-historico-cc1" style="font-size: 12px;">CC1</label>
                        <div class="input-group input-group-sm">
                            <select class="form-control form-control-sm" id="mov-historico-cc1">
                                <option value="">Selecione...</option>
                            </select>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-success btn-novo-cadastro-nf" id="btn-novo-cc1-mov-home" title="Cadastrar CC1">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label for="mov-historico-cc2" style="font-size: 12px;">CC2</label>
                        <div class="input-group input-group-sm">
                            <select class="form-control form-control-sm" id="mov-historico-cc2" disabled>
                                <option value="">Selecione...</option>
                            </select>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-success btn-novo-cadastro-nf" id="btn-novo-cc2-mov-home" title="Cadastrar CC2" disabled>
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label for="mov-historico-cc3" style="font-size: 12px;">CC3</label>
                        <div class="input-group input-group-sm">
                            <select class="form-control form-control-sm" id="mov-historico-cc3" disabled>
                                <option value="">Selecione...</option>
                            </select>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-success btn-novo-cadastro-nf" id="btn-novo-cc3-mov-home" title="Cadastrar CC3" disabled>
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm" id="btn-salvar-mov-historico-home">
                        <i class="fas fa-save me-1"></i>Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade modal-cadastro-rapido" id="modal-novo-cc-mov-home" tabindex="-1" role="dialog" aria-labelledby="modal-novo-cc-mov-home-titulo" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="form-novo-cc-mov-home" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-novo-cc-mov-home-titulo">
                        <i class="fas fa-plus me-1"></i>Novo centro de custo
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="popup-cc-mov-id" value="">
                    <input type="hidden" id="popup-cc-mov-nivel" value="1">
                    <input type="hidden" id="popup-cc-mov-id-pai" value="">
                    <div class="form-group mb-3">
                        <label style="font-size: 12px;">Nível</label>
                        <input type="text" class="form-control form-control-sm" id="popup-cc-mov-nivel-texto" readonly>
                    </div>
                    <div class="form-group mb-3 d-none" id="grupo-popup-cc-mov-pai">
                        <label style="font-size: 12px;">Centro superior</label>
                        <input type="text" class="form-control form-control-sm" id="popup-cc-mov-pai-texto" readonly>
                    </div>
                    <div class="form-group mb-3">
                        <label for="popup-cc-mov-nome" style="font-size: 12px;">Nome do centro de custo</label>
                        <input type="text" class="form-control form-control-sm" id="popup-cc-mov-nome" maxlength="255" required>
                        <small id="popup-cc-mov-status" class="form-text text-muted" style="font-size: 11px;"></small>
                        <div id="lista-sugestoes-cc-mov-home" class="list-group mt-1" style="max-height: 140px; overflow-y: auto;"></div>
                    </div>
                    <div class="form-group mb-0 d-none" id="grupo-editar-cc-mov-home">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="popup-cc-mov-permitir-edicao">
                            <label class="custom-control-label" for="popup-cc-mov-permitir-edicao" style="font-size: 12px;">
                                Permitir editar os dados do centro de custo
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-danger btn-sm d-none mr-auto" id="btn-excluir-cc-mov-home">
                        <i class="fas fa-trash me-1"></i>Excluir
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm" id="btn-salvar-novo-cc-mov-home">
                        <i class="fas fa-save me-1"></i>Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@if(!empty($isGestaoTransportes))
    @include('tratar-telecom.partials.modais-cadastro-empresa-operadora-conta')
@endif
@include('tratar-telecom.partials.modais-cadastro-colaborador-plano-cc')
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js"></script>
<script>
if (window.Chart && window.ChartDataLabels) {
    Chart.register(ChartDataLabels);
}
$(function () {
    var htmlOriginalHome = {
        thead: $('#tabela-historico-home thead').html(),
        tbody: $('#tabela-historico-home tbody').html(),
        tfoot: $('#tabela-historico-home tfoot').html() || ''
    };
    var contextoHome = { nivel: 'conta', telefoneFiltro: null };
    var cadastroHomeInicializado = false;
    var graficoEvolucaoHome = null;
    var ultimoResultadoEvolucaoHome = null;
    var isGestaoTransportesHome = @json(!empty($isGestaoTransportes));
    var urlHomeInicialHome = @json(route('home'));
    var consultaTransportesHome = @json(!empty($isConsultaRteHome) ? 'manifesto_rte' : (!empty($isConsultaManHome) ? 'manifestos' : (!empty($isConsultaMovHome) ? 'movimentacao' : 'nfe')));
    var aberturaComercialHome = @json(!empty($isConsultaComercialHome));
    var routeEvolucaoTransportadoraHome = @json(Route::has('transportadora.evolucao-grafica') ? route('transportadora.evolucao-grafica') : '');
    var routeEvolucaoMovHome = @json(Route::has('transportadora.evolucao-grafica-movimentacao') ? route('transportadora.evolucao-grafica-movimentacao') : '');
    var routeNotasMesTransportadoraHome = @json(Route::has('transportadora.notas-fiscais.mes') ? route('transportadora.notas-fiscais.mes') : '');
    var routeAtualizarNomeTomadorHome = @json(Route::has('transportadora.nome-tomador.atualizar') ? route('transportadora.nome-tomador.atualizar', ['id' => '__ID__']) : '');
    var routeExcluirNomeTomadorHome = @json(Route::has('transportadora.nome-tomador.excluir') ? route('transportadora.nome-tomador.excluir', ['id' => '__ID__']) : '');
    var routeAtualizarNotaHistoricoHome = @json(Route::has('transportadora.notas-fiscais-historico.atualizar') ? route('transportadora.notas-fiscais-historico.atualizar', ['id' => '__ID__']) : '');
    var routeCriarNotaHistoricoHome = @json(Route::has('transportadora.notas-fiscais-historico.criar') ? route('transportadora.notas-fiscais-historico.criar') : '');
    var routeExcluirNotasFiscaisHome = @json(Route::has('transportadora.notas-fiscais.excluir') ? route('transportadora.notas-fiscais.excluir') : '');
    var routeExcluirManifestoHistoricoHome = @json(Route::has('transportadora.manifestos-historico.excluir') ? route('transportadora.manifestos-historico.excluir', ['id' => '__ID__']) : '');
    var routeExcluirMesManifestoHistoricoHome = @json(Route::has('transportadora.manifestos-historico.excluir-mes') ? route('transportadora.manifestos-historico.excluir-mes') : '');
    var routeBuscarNomePrestadorHome = @json(Route::has('transportadora.nome-prestador.buscar') ? route('transportadora.nome-prestador.buscar') : '');
    var routeSalvarNomePrestadorHome = @json(Route::has('transportadora.nome-prestador.salvar') ? route('transportadora.nome-prestador.salvar') : '');
    var routeBuscarNomeTomadorPopupHome = @json(Route::has('transportadora.nome-tomador.buscar') ? route('transportadora.nome-tomador.buscar') : '');
    var routeSalvarNomeTomadorPopupHome = @json(Route::has('transportadora.nome-tomador.salvar') ? route('transportadora.nome-tomador.salvar') : '');
    var consultaMesNfAtualHome = { ano: null, mes: null, rotulo: '' };
    var consultaNfPorAnoHome = @json($consultaNfPorAno ?? []);
    var consultaNfLinhasTotaisHome = @json($consultaNfLinhasTotais ?? []);
    var routeNfAgrupadasHome = @json(Route::has('transportadora.notas-fiscais.agrupadas') ? route('transportadora.notas-fiscais.agrupadas') : '');
    var notasEdicaoConsultaHome = [];
    var gruposEconomicosConsultaHome = [];
    var prestadoresCadastroNfHome = [];
    var tomadoresCadastroNfHome = @json($tomadoresCadastroNf ?? []);
    var consultaEvolucaoHome = isGestaoTransportesHome
        ? (consultaTransportesHome === 'movimentacao' ? 'movimentacao' : 'nfe')
        : 'telefonia';
    var consultaMovPorAnoHome = @json($consultaMovPorAno ?? []);
    var consultaMesMovAtualHome = { ano: null, mes: null, rotulo: '' };
    var movimentacoesConsultaMesHome = [];
    var eventosConsultaTelefoneHome = [];
    var filtroConsultaEventoHome = null;
    var tiposEventoMovHome = ['Credito', 'Debito', 'Lanc futuro', 'Saldo Bloq', 'Saldo do dia'];
    var bancosMovHome = ['SICOB', 'ASAS', 'MEI', 'CCX FED - POUP'];
    var consultaManPorAnoHome = @json($consultaManPorAno ?? []);
    var consultaManLinhasTotaisHome = @json($consultaManLinhasTotais ?? []);
    var consultaManTodosHome = Array.isArray(consultaManLinhasTotaisHome) ? consultaManLinhasTotaisHome.slice() : [];
    var consultaMesManAtualHome = { ano: null, mes: null, rotulo: '' };
    var manifestoCsConsultaMesHome = [];
    var routeManAgrupadosHome = @json(Route::has('transportadora.manifestos.agrupados') ? route('transportadora.manifestos.agrupados') : '');
    var routeManMesHome = @json(Route::has('transportadora.manifestos.mes') ? route('transportadora.manifestos.mes') : '');
    var routeManifestoRteHome = @json(Route::has('transportadora.manifesto-rte.listar') ? route('transportadora.manifesto-rte.listar') : '');
    var manifestoRteConsultaHome = [];
    var dadosTotalizadorManifestoHome = [];
    var routeMovAgrupadasHome = @json(Route::has('transportadora.movimentacoes.agrupadas') ? route('transportadora.movimentacoes.agrupadas') : '');
    var routeMovMesHome = @json(Route::has('transportadora.movimentacoes.mes') ? route('transportadora.movimentacoes.mes') : '');
    var routeCriarMovHistoricoHome = @json(Route::has('transportadora.movimentacoes-historico.criar') ? route('transportadora.movimentacoes-historico.criar') : '');
    var routeAtualizarMovHistoricoHome = @json(Route::has('transportadora.movimentacoes-historico.atualizar') ? route('transportadora.movimentacoes-historico.atualizar', ['id' => '__ID__']) : '');
    var routeExcluirMovHistoricoHome = @json(Route::has('transportadora.movimentacoes-historico.excluir') ? route('transportadora.movimentacoes-historico.excluir', ['id' => '__ID__']) : '');
    var routeSalvarCcTransportesHome = @json(Route::has('transportadora.centros-custo.salvar') ? route('transportadora.centros-custo.salvar') : '');
    var routeBuscarCcTransportesHome = @json(Route::has('transportadora.centros-custo.buscar') ? route('transportadora.centros-custo.buscar') : '');
    var routeExcluirCcTransportesHome = @json(Route::has('transportadora.centros-custo.excluir') ? route('transportadora.centros-custo.excluir', ['id' => '__ID__']) : '');
    var centrosCustoTransportesHome = @json($centrosCustoTransportes ?? []);
    var origemPopupCcHome = 'mov';
    var dadosCcEncontradoPopupMovHome = null;
    var buscaCcMovTimerHome = null;
    var csrfTokenHome = @json(csrf_token());
    var anoPadraoGraficoNfHome = @json(collect($anosGraficoNf ?? [])->first());
    var selectHistoricoHomeInicializado = false;
    var selectGrupoEconomicoEvolucaoNfInicializado = false;
    var selectTipoEventoEvolucaoMovInicializado = false;
    var contasGraficoHome = {!! json_encode(collect($contasGrafico ?? [])->map(function ($c) {
        return ['id' => $c->id, 'nome' => $c->nome_conta, 'id_empresa' => $c->id_empresa];
    })->values()) !!};

    @include('tratar-telecom.partials.modais-cadastro-colaborador-plano-cc-scripts')

    function estiloCelulaIdcEvolucaoHome(cabecalho, celula, idx) {
        var estilo = idx === 0 ? '' : 'text-align:right;';
        if (cabecalho !== 'IDC') {
            return estilo;
        }
        var texto = String(celula || '');
        var cor = '#9fb3c8';
        if (texto.indexOf('-') === 0) {
            cor = '#d9534f';
        } else if (texto.indexOf('+') === 0) {
            cor = '#5cb85c';
        }
        return estilo + 'color:' + cor + ';font-weight:700;';
    }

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

    function formatarIdcHome(idc) {
        if (idc === null || idc === undefined || idc === '') {
            return { texto: '—', cor: '#9fb3c8' };
        }
        var num = parseFloat(idc);
        if (isNaN(num)) {
            return { texto: '—', cor: '#9fb3c8' };
        }
        var cor = num > 0 ? '#5cb85c' : (num < 0 ? '#d9534f' : '#9fb3c8');
        var sinal = num > 0 ? '+' : '';
        return {
            texto: sinal + num.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '%',
            cor: cor
        };
    }

    function labelMetricEvolucaoHome(metric) {
        if (metric === 'valor') return 'Valor';
        if (metric === 'receita') return 'Receita';
        if (metric === 'uso_dados') return 'Uso de Dados';
        if (metric === 'uso_voz') return 'Uso de Voz';
        if (metric === 'voz_x_dados') return 'Voz x Dados';
        if (metric === 'excedente') return 'Excedente';
        return 'Valor Empresa';
    }

    function formatarHoraEvolucaoHome(segundos) {
        var total = Math.max(0, Math.round(parseFloat(segundos || 0)));
        var h = Math.floor(total / 3600);
        var m = Math.floor((total % 3600) / 60);
        var s = total % 60;
        return String(h).padStart(2, '0') + ':' +
            String(m).padStart(2, '0') + ':' +
            String(s).padStart(2, '0');
    }

    function formatarValorEvolucaoHome(valor, formato) {
        var num = parseFloat(valor || 0);
        if (formato === 'hora') {
            return formatarHoraEvolucaoHome(num);
        }
        if (formato === 'peso') {
            return formatarPesoRteHome(num);
        }
        if (formato === 'volume') {
            return formatarNumeroManHome(num);
        }
        if (formato === 'quantidade') {
            return Math.round(num).toLocaleString('pt-BR');
        }
        if (formato === 'gb' || formato === 'numerico') {
            return num.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' GB';
        }
        return formatarMoedaHome(num);
    }

    function formatoPadraoMetricHome(metric) {
        if (metric === 'uso_dados') return 'gb';
        if (metric === 'uso_voz') return 'hora';
        if (metric === 'voz_x_dados') return 'quantidade';
        return 'moeda';
    }

    function tituloGraficoEvolucaoHome(metricLabel, metric) {
        if (metric === 'voz_x_dados') {
            return 'Gráfico de Barras Comparativas — ' +
                nomeEmpresaEvolucaoHome() + ' — ' + metricLabel;
        }
        if (consultaEvolucaoHome === 'movimentacao' && tipoGraficoEvolucaoMovHome() === 'banco') {
            return 'Gráfico de Barras por Banco com Linha de Participação — ' +
                nomeEmpresaEvolucaoHome() + ' — ' + metricLabel;
        }
        if (consultaEvolucaoHome === 'nfe' && tipoGraficoEvolucaoNfHome() === 'tomador') {
            return 'Gráfico de Barras por Tomador com Linha de Participação — ' +
                nomeEmpresaEvolucaoHome() + ' — ' + metricLabel;
        }
        return 'Gráfico de Barras Verticais com Linha de Evolução — ' +
            nomeEmpresaEvolucaoHome() + ' — ' + metricLabel;
    }

    function tipoGraficoEvolucaoNfHome() {
        var tipo = $.trim($('#filtro-tipo-grafico-evolucao-nf-home').val() || '');
        return tipo === 'tomador' ? 'tomador' : 'emissao';
    }

    function tipoGraficoEvolucaoMovHome() {
        var tipo = $.trim($('#filtro-tipo-grafico-evolucao-mov-home').val() || '');
        return tipo === 'banco' ? 'banco' : 'emissao';
    }

    function formatarPercentualEvolucaoHome(valor) {
        var numero = parseFloat(valor);
        if (!isFinite(numero)) {
            numero = 0;
        }
        return numero.toFixed(2).replace('.', ',') + '%';
    }

    function sanitizeNomeArquivoPdfHome(nome) {
        var limpo = String(nome || '')
            .replace(/\.pdf$/i, '')
            .replace(/[<>:"/\\|?*\x00-\x1F]/g, '')
            .replace(/\s+/g, ' ')
            .trim();
        return limpo || 'evolucao-grafica';
    }

    function nomeSugeridoPdfEvolucaoHome() {
        var metric = consultaEvolucaoHome === 'nfe'
            ? ('nf-' + tipoGraficoEvolucaoNfHome())
            : (consultaEvolucaoHome === 'movimentacao'
                ? ('mov-' + tipoGraficoEvolucaoMovHome())
                : ($('#filtro-metric-evolucao-home').val() || 'valor_empresa'));
        var hoje = new Date();
        var y = hoje.getFullYear();
        var m = String(hoje.getMonth() + 1).padStart(2, '0');
        var d = String(hoje.getDate()).padStart(2, '0');
        return 'evolucao-' + metric + '-' + y + m + d;
    }

    function montarLinhasTabelaEvolucaoHome(dados) {
        if (!dados) {
            return { head: ['Período', 'Valor'], body: [], foot: null };
        }
        if (dados.comparativo) {
            var bodyComp = (dados.labels || []).map(function(label, i) {
                return [
                    label,
                    formatarValorEvolucaoHome((dados.valores_voz || [])[i], 'quantidade'),
                    formatarValorEvolucaoHome((dados.valores_dados || [])[i], 'quantidade')
                ];
            });
            return {
                head: ['Período', 'Voz', 'Dados'],
                body: bodyComp,
                foot: [
                    'Total',
                    formatarValorEvolucaoHome(dados.total_voz, 'quantidade'),
                    formatarValorEvolucaoHome(dados.total_dados, 'quantidade')
                ]
            };
        }
        if (dados.tipoGrafico === 'tomador' || dados.tipoGrafico === 'banco') {
            var rotuloCat = dados.tipoGrafico === 'banco' ? 'Banco' : 'Tomador';
            var bodyTomador = (dados.labels || []).map(function(label, i) {
                return [
                    label,
                    formatarPercentualEvolucaoHome((dados.participacoes || [])[i]),
                    formatarValorEvolucaoHome((dados.valores || [])[i], dados.formato)
                ];
            });
            return {
                head: [rotuloCat, 'Participação', dados.metricLabel || 'Valor'],
                body: bodyTomador,
                foot: [
                    'Total',
                    formatarPercentualEvolucaoHome(dados.labels && dados.labels.length ? 100 : 0),
                    formatarValorEvolucaoHome(dados.total, dados.formato)
                ]
            };
        }
        var body = (dados.labels || []).map(function(label, i) {
            var linha = [label];
            if (Array.isArray(dados.idcs)) {
                linha.push(formatarIdcHome((dados.idcs || [])[i]).texto);
            }
            linha.push(formatarValorEvolucaoHome((dados.valores || [])[i], dados.formato));
            return linha;
        });
        var head = ['Período'];
        var foot = ['Total / Média'];
        if (Array.isArray(dados.idcs)) {
            head.push('IDC');
            foot.push(formatarIdcHome(dados.idc).texto);
        }
        head.push(dados.metricLabel || 'Valor');
        foot.push(
            formatarValorEvolucaoHome(dados.total, dados.formato) +
                ' / ' +
                formatarValorEvolucaoHome(dados.media, dados.formato)
        );
        return {
            head: head,
            body: body,
            foot: foot
        };
    }

    function renderizarTabelaResultadoEvolucaoHome(dados) {
        var info = montarLinhasTabelaEvolucaoHome(dados);
        var $thead = $('#tabela-resultado-evolucao-home thead');
        var $tbody = $('#tabela-resultado-evolucao-home tbody');
        $thead.html('<tr>' + info.head.map(function(h, idx) {
            var align = idx === 0 ? '' : ' text-align:right;';
            return '<th style="padding:6px 8px;' + align + '">' + h + '</th>';
        }).join('') + '</tr>');
        $tbody.empty();
        if (!info.body.length) {
            $tbody.html(
                '<tr><td colspan="' + info.head.length +
                '" class="text-center text-muted py-3">Nenhum resultado para os filtros informados.</td></tr>'
            );
            return;
        }
        info.body.forEach(function(row) {
            $tbody.append(
                '<tr>' + row.map(function(cel, idx) {
                    return '<td style="padding:6px 8px;' + estiloCelulaIdcEvolucaoHome(info.head[idx], cel, idx) + '">' + cel + '</td>';
                }).join('') + '</tr>'
            );
        });
        if (info.foot) {
            $tbody.append(
                '<tr style="font-weight:700;background:rgba(255,255,255,0.06);">' +
                info.foot.map(function(cel, idx) {
                    return '<td style="padding:6px 8px;' + estiloCelulaIdcEvolucaoHome(info.head[idx], cel, idx) + '">' + cel + '</td>';
                }).join('') + '</tr>'
            );
        }
    }

    function capturarFiltrosTextoEvolucaoHome() {
        if (consultaEvolucaoHome === 'manifesto') {
            var inicioMan = $('#filtro-evo-man-data-inicio').val() || '-';
            var fimMan = $('#filtro-evo-man-data-fim').val() || '-';
            var empresaMan = $.trim($('#filtro-evo-man-empresa option:selected').text() || '') || 'Todas';
            var destinoMan = $.trim($('#filtro-evo-man-destino option:selected').text() || '') || 'Todos';
            var tipoMan = $.trim($('#filtro-tipo-grafico-evolucao-manifesto-home option:selected').text() || '');
            return 'Período: ' + inicioMan + ' a ' + fimMan +
                ' | Empresa: ' + empresaMan +
                ' | Destino: ' + destinoMan +
                ' | Tipo de gráfico: ' + tipoMan;
        }
        if (consultaEvolucaoHome === 'nfe') {
            var periodoInicioNf = $('#filtro-periodo-inicio-evolucao-nf-home').val() || '-';
            var periodoFimNf = $('#filtro-periodo-fim-evolucao-nf-home').val() || '-';
            var tomadorNf = $.trim($('#filtro-tomador-evolucao-nf-home option:selected').text() || '') || 'Todos';
            var gruposNf = $('#filtro-grupo-economico-evolucao-nf-home').val() || [];
            var gruposTextoNf = gruposNf.length ? gruposNf.join(', ') : 'Todos';
            var tipoGraficoNf = tipoGraficoEvolucaoNfHome() === 'tomador' ? 'Por tomador' : 'Por emissão';
            return 'Período: ' + periodoInicioNf + ' a ' + periodoFimNf +
                ' | Tomador: ' + tomadorNf +
                ' | Grupo econômico: ' + gruposTextoNf +
                ' | Tipo de gráfico: ' + tipoGraficoNf;
        }
        if (consultaEvolucaoHome === 'movimentacao') {
            var anoMov = $('#filtro-ano-evolucao-mov-home').val() || 'Todos';
            var periodoInicioMov = $('#filtro-periodo-inicio-evolucao-mov-home').val() || '-';
            var periodoFimMov = $('#filtro-periodo-fim-evolucao-mov-home').val() || '-';
            var dataMov = $('#filtro-data-evolucao-mov-home').val() || '-';
            var bancoMov = $.trim($('#filtro-banco-evolucao-mov-home option:selected').text() || '') || 'Todos';
            var tiposMov = $('#filtro-tipo-evento-evolucao-mov-home').val() || [];
            var tiposTextoMov = tiposMov.length ? tiposMov.join(', ') : 'Todos';
            var tipoGraficoMov = tipoGraficoEvolucaoMovHome() === 'banco' ? 'Por banco' : 'Por mês';
            return 'Ano: ' + anoMov +
                ' | Período: ' + periodoInicioMov + ' a ' + periodoFimMov +
                ' | Data: ' + dataMov +
                ' | Banco: ' + bancoMov +
                ' | Tipo evento: ' + tiposTextoMov +
                ' | Tipo de gráfico: ' + tipoGraficoMov;
        }
        var empresa = $('#filtro-empresa-evolucao-home option:selected').text() || 'Todas';
        var conta = $('#filtro-conta-evolucao-home option:selected').text() || 'Todas';
        var telefone = $.trim($('#filtro-telefone-evolucao-home').val() || '') || 'Todos';
        var di = $('#filtro-vencimento-inicio-evolucao-home').val() || '-';
        var df = $('#filtro-vencimento-fim-evolucao-home').val() || '-';
        return 'Empresa: ' + $.trim(empresa) +
            ' | Conta: ' + $.trim(conta) +
            ' | Telefone: ' + telefone +
            ' | Venc.: ' + di + ' a ' + df;
    }

    function abrirPdfSalvoNovaAbaHome(blob) {
        if (!blob) {
            return;
        }
        if (window.abrirPdfComLeitura) {
            window.abrirPdfComLeitura(blob);
            return;
        }
        var url = URL.createObjectURL(blob);
        var aba = window.open(url, '_blank');
        if (!aba) {
            URL.revokeObjectURL(url);
            alert('O PDF foi salvo, mas o navegador bloqueou a nova aba. Permita pop-ups deste site para abrir o arquivo.');
            return;
        }
        setTimeout(function() { URL.revokeObjectURL(url); }, 180000);
    }

    async function salvarBlobPdfEvolucaoHome(blob, nomeArquivo) {
        var nome = sanitizeNomeArquivoPdfHome(nomeArquivo) + '.pdf';
        if (window.showSaveFilePicker) {
            var handle = await window.showSaveFilePicker({
                suggestedName: nome,
                types: [{
                    description: 'Documento PDF',
                    accept: { 'application/pdf': ['.pdf'] }
                }]
            });
            var writable = await handle.createWritable();
            await writable.write(blob);
            await writable.close();
            abrirPdfSalvoNovaAbaHome(blob);
            return { ok: true, nome: handle.name || nome, via: 'dialogo' };
        }
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = nome;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function() { URL.revokeObjectURL(url); }, 1500);
        abrirPdfSalvoNovaAbaHome(blob);
        return { ok: true, nome: nome, via: 'download' };
    }

    function medirLargurasColunasPdfEvolucaoHome(doc, head, rows, fontSize, pad, temRodape) {
        var nCols = (head || []).length;
        var larguras = [];
        var i;
        for (i = 0; i < nCols; i++) {
            larguras[i] = 0;
        }

        function larguraTexto(texto, negrito) {
            doc.setFont('helvetica', negrito ? 'bold' : 'normal');
            doc.setFontSize(fontSize);
            return doc.getTextWidth(String(texto == null ? '' : texto));
        }

        (head || []).forEach(function(titulo, idx) {
            larguras[idx] = Math.max(larguras[idx], larguraTexto(titulo, true));
        });
        (rows || []).forEach(function(linha, idxLinha) {
            var negrito = !!temRodape && idxLinha === rows.length - 1;
            (linha || []).forEach(function(celula, idx) {
                if (idx < nCols) {
                    larguras[idx] = Math.max(larguras[idx], larguraTexto(celula, negrito));
                }
            });
        });

        var folga = (pad * 2) + 2.2;
        return larguras.map(function(largura, idx) {
            var minimo = idx === 0 ? 22 : 16;
            return Math.max(minimo, Math.round((largura + folga) * 10) / 10);
        });
    }

    async function gerarPdfEvolucaoHome(nomeArquivo) {
        if (!graficoEvolucaoHome || !ultimoResultadoEvolucaoHome) {
            throw new Error('Execute uma busca no gráfico antes de gerar o PDF.');
        }
        if (!window.jspdf || !window.jspdf.jsPDF) {
            throw new Error('Biblioteca PDF não carregada. Recarregue a página.');
        }

        var JsPDF = window.jspdf.jsPDF;
        var nPeriodos = (ultimoResultadoEvolucaoHome.labels || []).length;
        var umaPagina = nPeriodos > 0 && nPeriodos <= 12;
        var tabela = montarLinhasTabelaEvolucaoHome(ultimoResultadoEvolucaoHome);
        var bodyPdf = tabela.body.slice();
        if (tabela.foot) {
            bodyPdf.push(tabela.foot);
        }

        var canvasOrig = document.getElementById('canvas-evolucao-home');
        var tmpCanvas = document.createElement('canvas');
        tmpCanvas.width = canvasOrig.width;
        tmpCanvas.height = canvasOrig.height;
        var tmpCtx = tmpCanvas.getContext('2d');
        tmpCtx.fillStyle = '#152238';
        tmpCtx.fillRect(0, 0, tmpCanvas.width, tmpCanvas.height);
        tmpCtx.drawImage(canvasOrig, 0, 0);
        var imgData = tmpCanvas.toDataURL('image/png', 1.0);

        function montarDocumento(fatorTabela) {
            var doc = new JsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
            var pageW = doc.internal.pageSize.getWidth();
            var pageH = doc.internal.pageSize.getHeight();
            var margem = umaPagina ? 10 : 14;
            var y = margem;
            var titulo = ultimoResultadoEvolucaoHome.titulo || 'Evolução Gráfica';

            doc.setFont('helvetica', 'bold');
            doc.setFontSize(umaPagina ? 12 : 14);
            doc.text(titulo, margem, y);
            y += umaPagina ? 5.5 : 7;

            doc.setFont('helvetica', 'normal');
            doc.setFontSize(umaPagina ? 8 : 9);
            doc.setTextColor(80);
            var filtrosLinhas = doc.splitTextToSize(capturarFiltrosTextoEvolucaoHome(), pageW - margem * 2);
            doc.text(filtrosLinhas, margem, y);
            y += (filtrosLinhas.length * (umaPagina ? 3.4 : 4)) + (umaPagina ? 1.5 : 2);

            if (ultimoResultadoEvolucaoHome.resumo) {
                doc.text(String(ultimoResultadoEvolucaoHome.resumo), margem, y);
                y += umaPagina ? 4.5 : 6;
            }
            doc.setTextColor(0);

            var nLinhasTabela = (tabela.head ? 1 : 0) + bodyPdf.length;
            var fontTabela = umaPagina ? 7 : 8;
            var padTabela = umaPagina ? 0.7 : 1.5;
            var alturaLinhaTabela = (fontTabela * 0.35) + (padTabela * 2) + (umaPagina ? 1.6 : 1.1);
            var alturaTituloTabela = umaPagina ? 5.5 : 8;
            var reservaTabela = umaPagina
                ? ((nLinhasTabela * alturaLinhaTabela) + alturaTituloTabela + 4) * (fatorTabela || 1)
                : 55;

            var imgW = pageW - margem * 2;
            var imgHDisponivel = pageH - y - reservaTabela - margem;
            var imgH = umaPagina
                ? Math.max(0, Math.min(100, imgHDisponivel))
                : Math.min(95, Math.max(60, imgHDisponivel));
            doc.addImage(imgData, 'PNG', margem, y, imgW, imgH);
            y += imgH + (umaPagina ? 2.5 : 6);

            doc.setFont('helvetica', 'bold');
            doc.setFontSize(umaPagina ? 9 : 11);
            doc.text('Resultado da consulta', margem, y);
            y += umaPagina ? 2 : 3;

            var larguraUtil = pageW - margem * 2;
            var largurasColunas = medirLargurasColunasPdfEvolucaoHome(
                doc,
                tabela.head,
                bodyPdf,
                fontTabela,
                padTabela,
                !!tabela.foot
            );
            var somaColunas = largurasColunas.reduce(function(total, largura) {
                return total + largura;
            }, 0);
            if (somaColunas > larguraUtil) {
                var fatorAjuste = larguraUtil / somaColunas;
                largurasColunas = largurasColunas.map(function(largura) {
                    return Math.round((largura * fatorAjuste) * 10) / 10;
                });
                somaColunas = larguraUtil;
            }

            doc.autoTable({
                startY: y,
                head: [tabela.head],
                body: bodyPdf,
                theme: 'grid',
                tableWidth: somaColunas,
                pageBreak: umaPagina ? 'avoid' : 'auto',
                rowPageBreak: 'avoid',
                styles: {
                    fontSize: fontTabela,
                    cellPadding: padTabela,
                    overflow: 'ellipsize',
                    valign: 'middle'
                },
                headStyles: { fillColor: [23, 162, 184], textColor: 255, fontStyle: 'bold' },
                columnStyles: (function() {
                    var cols = {};
                    largurasColunas.forEach(function(largura, idx) {
                        cols[idx] = {
                            cellWidth: largura,
                            halign: idx === 0 ? 'left' : 'right'
                        };
                    });
                    return cols;
                })(),
                margin: { left: margem, right: margem, bottom: margem },
                didParseCell: function(data) {
                    if (tabela.foot && data.section === 'body' && data.row.index === bodyPdf.length - 1) {
                        data.cell.styles.fontStyle = 'bold';
                        data.cell.styles.fillColor = [235, 245, 248];
                    }
                }
            });

            return doc;
        }

        var docPdf = montarDocumento(1);
        if (umaPagina && docPdf.internal.getNumberOfPages() > 1) {
            docPdf = montarDocumento(1.3);
        }
        if (umaPagina && docPdf.internal.getNumberOfPages() > 1) {
            docPdf = montarDocumento(1.55);
        }

        return docPdf.output('blob');
    }

    function abrirExportacaoPdfEvolucaoHome() {
        if (!graficoEvolucaoHome || !ultimoResultadoEvolucaoHome) {
            if (window.toastr) {
                toastr.warning('Execute uma busca no gráfico antes de gerar o PDF.');
            } else {
                alert('Execute uma busca no gráfico antes de gerar o PDF.');
            }
            return;
        }
        var nome = sanitizeNomeArquivoPdfHome(nomeSugeridoPdfEvolucaoHome()) + '.pdf';
        ProgressoExportacao.executar({
            titulo: 'Gerar PDF do gráfico',
            arquivo: nome,
            tipo: 'pdf',
            estimado: 8,
            gerar: function() {
                return gerarPdfEvolucaoHome(nome);
            }
        });
    }

    function formatarDataHome(data) {
        if (!data) return 'N/A';
        var partes = String(data).substring(0, 10).split('-');
        if (partes.length === 3) {
            return partes[2] + '/' + partes[1] + '/' + partes[0];
        }
        return data;
    }

    function obterFiltrosHistoricoHome() {
        return {
            telefones: $('#filtro-telefone-historico-home').val() || [],
            posicoes: $('#filtro-posicao-historico-home').val() || []
        };
    }

    function inicializarFiltrosHistoricoHome() {
        if (selectHistoricoHomeInicializado || !$.fn.select2) {
            return;
        }
        var optsSelect2 = {
            theme: 'bootstrap-5',
            allowClear: true,
            width: '100%',
            closeOnSelect: false,
            dropdownParent: $('#painel-historico-home')
        };
        $('#filtro-telefone-historico-home').select2($.extend({}, optsSelect2, {
            placeholder: 'Selecione telefone(s)...'
        }));
        $('#filtro-posicao-historico-home').select2($.extend({}, optsSelect2, {
            placeholder: 'Selecione posição(ões)...'
        }));
        selectHistoricoHomeInicializado = true;
    }

    function atualizarOpcoesTelefoneHistoricoHome(filtroContexto) {
        var temContexto = filtroContexto && (filtroContexto.id_empresa || filtroContexto.id_operadora || filtroContexto.data_vencimento);
        if (!temContexto) {
            return;
        }
        var selecionados = $('#filtro-telefone-historico-home').val() || [];
        $.ajax({
            url: '{{ route("home.historico-opcoes-filtro") }}',
            type: 'GET',
            data: {
                id_empresa: filtroContexto.id_empresa || '',
                id_operadora: filtroContexto.id_operadora || '',
                data_vencimento: filtroContexto.data_vencimento || ''
            },
            success: function(response) {
                var $tel = $('#filtro-telefone-historico-home');
                var telefones = response.telefones || [];
                var html = '';
                for (var i = 0; i < telefones.length; i++) {
                    html += '<option value="' + $('<div>').text(telefones[i]).html() + '">' + $('<div>').text(telefones[i]).html() + '</option>';
                }
                $tel.html(html);
                var validos = selecionados.filter(function(v) {
                    return telefones.indexOf(v) !== -1;
                });
                $tel.val(validos).trigger('change.select2');
            }
        });
    }

    function limparFiltrosHistoricoHome() {
        $('#filtro-telefone-historico-home').val(null).trigger('change');
        $('#filtro-posicao-historico-home').val(null).trigger('change');
        restaurarConsultaContaHome(true);
    }

    function aplicarFiltroHistoricoHomeAtual() {
        var filtros = obterFiltrosHistoricoHome();
        var temTelefone = filtros.telefones && filtros.telefones.length > 0;
        var temPosicao = filtros.posicoes && filtros.posicoes.length > 0;

        if (!temTelefone && !temPosicao) {
            restaurarConsultaContaHome(true);
            return;
        }

        // Posição e/ou telefone: lista telefones com esses eventos
        // (sem telefone = todos que possuem a posição; com telefone = só o(s) informado(s))
        carregarConsultaTelefoneHome({
            id_empresa: '',
            id_operadora: '',
            data_vencimento: '',
            empresa: '',
            operadora: '',
            filtro_livre: true
        });
    }

    function alternarBotoesPdfEventoHome(mostrar) {
        $('#btn-gerar-pdf-evento-historico-home, #btn-gerar-pdf-evento-user-home').toggleClass('d-none', !mostrar);
    }

    function carregarConsultaVencimentoHome() {
        contextoHome.nivel = 'conta';
        contextoHome.telefoneFiltro = null;
        definirCabecalhoHome('conta');
        $('#barra-voltar-consulta-home').addClass('d-none');
        $('#titulo-consulta-home').text('');
        $('#btn-voltar-consulta-home').html('<i class="fas fa-arrow-left me-1"></i> Voltar ao agrupamento por conta');
        $('#btn-cadastrar-nota-historico-home').addClass('d-none');
        alternarBotoesPdfEventoHome(false);
        $('#tabela-historico-home tbody').html('<tr><td colspan="8" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Filtrando histórico...</td></tr>');
        $('#tabela-historico-home tfoot').empty();

        var filtros = obterFiltrosHistoricoHome();
        $.ajax({
            url: '{{ route("home.historico-vencimento") }}',
            type: 'GET',
            data: {
                telefones: filtros.telefones,
                posicoes: filtros.posicoes
            },
            traditional: true,
            success: function(response) {
                if (response.success && response.dados) {
                    renderizarConsultaVencimentoHome(response.dados);
                } else {
                    $('#tabela-historico-home tbody').html('<tr><td colspan="8" class="text-center text-muted py-4">Nenhum histórico encontrado para o filtro.</td></tr>');
                }
            },
            error: function() {
                $('#tabela-historico-home tbody').html('<tr><td colspan="8" class="text-center text-danger py-4">Erro ao filtrar o histórico de tratamento.</td></tr>');
            }
        });
    }

    function renderizarConsultaVencimentoHome(dados) {
        var $tbody = $('#tabela-historico-home tbody');
        var $tfoot = $('#tabela-historico-home tfoot');
        if (!$tfoot.length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
            $tfoot = $('#tabela-historico-home tfoot');
        }
        $tbody.empty();
        $tfoot.empty();

        if (!dados || dados.length === 0) {
            $tbody.html('<tr><td colspan="8" class="text-center text-muted py-4">Nenhum telefone com a posição selecionada.</td></tr>');
            return;
        }

        var grupos = {};
        var ordem = [];
        var totalContas = 0, totalTel = 0, totalOper = 0, totalEmpr = 0, totalReceita = 0;

        dados.forEach(function(item) {
            var empresaId = item.id_empresa || 0;
            var chave = empresaId + '|' + (item.empresa || 'N/A');
            if (!grupos[chave]) {
                grupos[chave] = {
                    id_empresa: empresaId,
                    empresa: item.empresa || 'N/A',
                    qtd_contas: 0,
                    qtd_telefones: 0,
                    valor_total: 0,
                    valor_empresa_total: 0,
                    receita: 0,
                    detalhes: []
                };
                ordem.push(chave);
            }
            grupos[chave].qtd_contas += parseInt(item.qtd_contas || 0, 10);
            grupos[chave].qtd_telefones += parseInt(item.qtd_telefones || 0, 10);
            grupos[chave].valor_total += parseFloat(item.valor_total || 0);
            grupos[chave].valor_empresa_total += parseFloat(item.valor_empresa_total || 0);
            grupos[chave].receita += parseFloat(item.receita || 0);
            grupos[chave].detalhes.push(item);
            totalContas += parseInt(item.qtd_contas || 0, 10);
            totalTel += parseInt(item.qtd_telefones || 0, 10);
            totalOper += parseFloat(item.valor_total || 0);
            totalEmpr += parseFloat(item.valor_empresa_total || 0);
            totalReceita += parseFloat(item.receita || 0);
        });

        ordem.sort(function(a, b) { return grupos[a].empresa.localeCompare(grupos[b].empresa, 'pt-BR'); });

        ordem.forEach(function(chave) {
            var grupo = grupos[chave];
            $tbody.append(
                '<tr class="linha-empresa-resumo" data-empresa-id="' + grupo.id_empresa + '" style="cursor:pointer;font-weight:600;background:rgba(255,255,255,0.06);" title="Clique para expandir ou recolher o detalhe por vencimento">' +
                    '<td style="padding:8px;" colspan="3"><i class="fas fa-chevron-right me-2 icone-expandir"></i>' + grupo.empresa + ' <small class="text-muted ml-2">(subtotal)</small></td>' +
                    '<td style="padding:8px;text-align:center;"><span class="badge badge-info">' + grupo.qtd_contas + '</span></td>' +
                    '<td style="padding:8px;text-align:center;">' + grupo.qtd_telefones + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(grupo.valor_total) + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(grupo.valor_empresa_total) + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(grupo.receita) + '</td>' +
                '</tr>'
            );
            grupo.detalhes.forEach(function(item) {
                var vencimentoIso = String(item.data_vencimento || '').substring(0, 10);
                $tbody.append(
                    '<tr class="linha-empresa-detalhe d-none" data-empresa-id="' + grupo.id_empresa + '" style="background:rgba(255,255,255,0.02);">' +
                        '<td style="padding:6px 8px 6px 28px;color:#9fb3c8;">' + grupo.empresa + '</td>' +
                        '<td style="padding:6px 8px;">' + (item.operadora || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' +
                            '<a href="#" class="vencimento-consulta-home" ' +
                                'data-id-empresa="' + (item.id_empresa || '') + '" ' +
                                'data-id-operadora="' + (item.id_operadora || '') + '" ' +
                                'data-vencimento="' + vencimentoIso + '" ' +
                                'data-empresa="' + String(grupo.empresa || '').replace(/"/g, '&quot;') + '" ' +
                                'data-operadora="' + String(item.operadora || '').replace(/"/g, '&quot;') + '" ' +
                                'style="color:#7eb6ff;text-decoration:underline;cursor:pointer;" title="Ver telefones da posição filtrada">' +
                                formatarDataHome(vencimentoIso) +
                            '</a>' +
                        '</td>' +
                        '<td style="padding:6px 8px;text-align:center;"><span class="badge badge-secondary">' + parseInt(item.qtd_contas || 0, 10) + '</span></td>' +
                        '<td style="padding:6px 8px;text-align:center;">' + parseInt(item.qtd_telefones || 0, 10) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHome(item.valor_total) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHome(item.valor_empresa_total) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHome(item.receita) + '</td>' +
                    '</tr>'
                );
            });
        });

        $tfoot.html(
            '<tr style="font-weight:700;background:rgba(255,255,255,0.08);">' +
                '<td colspan="3" style="padding:8px;">Total Geral</td>' +
                '<td style="padding:8px;text-align:center;">' + totalContas + '</td>' +
                '<td style="padding:8px;text-align:center;">' + totalTel + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(totalOper) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(totalEmpr) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(totalReceita) + '</td>' +
            '</tr>'
        );

        bindExpandirContaHome();
    }

    function definirCabecalhoHome(modo) {
        var html;
        if (modo === 'evento') {
            html = '<tr>' +
                '<th style="padding: 8px;">Posição / Empresa</th>' +
                '<th style="padding: 8px;">Operadora</th>' +
                '<th style="padding: 8px;">Vencimento</th>' +
                '<th style="padding: 8px;">Data</th>' +
                '<th style="padding: 8px;">Evento</th>' +
                '<th style="padding: 8px;">Quantidade</th>' +
                '<th style="padding: 8px; text-align: center;">Faturar</th>' +
                '<th style="padding: 8px; text-align: right;">Valor Oper</th>' +
                '<th style="padding: 8px; text-align: right;">Valor Empr</th>' +
                '<th style="padding: 8px; text-align: right;">Receita</th>' +
            '</tr>';
        } else if (modo === 'telefone') {
            html = '<tr>' +
                '<th style="padding: 8px;">Empresa</th>' +
                '<th style="padding: 8px;">Operadora</th>' +
                '<th style="padding: 8px;">Vencimento</th>' +
                '<th style="padding: 8px;">Conta</th>' +
                '<th style="padding: 8px;">Telefone</th>' +
                '<th style="padding: 8px; text-align: right;">Valor Oper</th>' +
                '<th style="padding: 8px; text-align: right;">Valor Empr</th>' +
                '<th style="padding: 8px; text-align: right;">Receita</th>' +
            '</tr>';
        } else {
            html = htmlOriginalHome.thead;
        }
        $('#tabela-historico-home thead').html(html);
    }

    function bindExpandirAnoNfHome() {
        $('#tabela-historico-home').off('click', '.linha-ano-resumo-nf').on('click', '.linha-ano-resumo-nf', function () {
            var ano = $(this).data('ano');
            var $detalhes = $('#tabela-historico-home .linha-mes-detalhe-nf[data-ano="' + ano + '"]');
            var $icone = $(this).find('.icone-expandir-ano-nf');
            var expandido = $(this).hasClass('expandido');

            if (expandido) {
                $detalhes.addClass('d-none');
                $(this).removeClass('expandido');
                $icone.removeClass('fa-chevron-down').addClass('fa-chevron-right');
            } else {
                $detalhes.removeClass('d-none');
                $(this).addClass('expandido');
                $icone.removeClass('fa-chevron-right').addClass('fa-chevron-down');
            }
        });
    }

    function filtrosConsultaNfHome() {
        var inicio = $('#filtro-nf-data-inicio-home').val() || '';
        var fim = $('#filtro-nf-data-fim-home').val() || '';
        if (inicio && fim && inicio > fim) {
            var troca = inicio;
            inicio = fim;
            fim = troca;
        }
        return {
            inicio: inicio,
            fim: fim,
            tomador: String($('#filtro-nf-tomador-home').val() || '').trim(),
            grupo: String($('#filtro-nf-grupo-home').val() || '').trim()
        };
    }

    function dataEmissaoIsoNfHome(item) {
        var direto = String((item && item.data_emissao_iso) || '').trim();
        if (/^\d{4}-\d{2}-\d{2}/.test(direto)) {
            return direto.slice(0, 10);
        }
        return dataChegadaIsoHome({ data: item && item.data_emissao });
    }

    function valorNotaNfHome(item) {
        var numero = Number(item && item.valor);
        return isFinite(numero) ? numero : 0;
    }

    function numeroMoedaNfHome(valor) {
        if (typeof valor === 'number') {
            return isFinite(valor) ? valor : 0;
        }
        var texto = String(valor == null ? '' : valor).trim().replace(/[^\d,.\-]/g, '');
        if (!texto || texto === '-' || texto === '.' || texto === ',') {
            return 0;
        }
        if (texto.indexOf(',') >= 0 && texto.indexOf('.') >= 0) {
            texto = texto.replace(/\./g, '').replace(',', '.');
        } else if (texto.indexOf(',') >= 0) {
            texto = texto.replace(',', '.');
        }
        var numero = parseFloat(texto);
        return isFinite(numero) ? numero : 0;
    }

    function descontoCampoNfHome(item, campo) {
        if (!item) {
            return 0;
        }
        var valor = item[campo];
        var nota = item.notas && item.notas[0] ? item.notas[0] : null;
        if ((valor == null || valor === '') && nota) {
            valor = nota[campo];
        }
        if (typeof valor === 'number') {
            return isFinite(valor) ? valor : 0;
        }
        return numeroMoedaNfHome(valor);
    }

    function notaPassaFiltroNfHome(item, filtros) {
        filtros = filtros || filtrosConsultaNfHome();
        var iso = dataEmissaoIsoNfHome(item);
        if (!iso) {
            return false;
        }
        if (filtros.inicio && iso < filtros.inicio) {
            return false;
        }
        if (filtros.fim && iso > filtros.fim) {
            return false;
        }
        if (filtros.tomador && String((item && item.nome_tomador) || '').trim() !== filtros.tomador) {
            return false;
        }
        if (filtros.grupo) {
            var grupoItem = String((item && item.grupo_economico) || '').trim() || 'Sem grupo';
            if (grupoItem !== filtros.grupo) {
                return false;
            }
        }
        return true;
    }

    function filtrarRegistrosNfHome(dados) {
        var filtros = filtrosConsultaNfHome();
        return (Array.isArray(dados) ? dados : []).filter(function(item) {
            return notaPassaFiltroNfHome(item, filtros);
        });
    }

    function agruparNotasNfHome(dados) {
        dados = Array.isArray(dados) ? dados : [];
        var porMes = {};
        dados.forEach(function(item) {
            var iso = dataEmissaoIsoNfHome(item);
            if (!iso) {
                return;
            }
            var ano = parseInt(iso.slice(0, 4), 10);
            var mes = parseInt(iso.slice(5, 7), 10);
            if (!ano || !mes) {
                return;
            }
            var chave = iso.slice(0, 7);
            if (!porMes[chave]) {
                porMes[chave] = {
                    ano: ano,
                    mes: mes,
                    rotulo: nomeMesManifestoHome(mes) + '/' + ano,
                    valor: 0,
                    avarias: 0,
                    compras: 0
                };
            }
            porMes[chave].valor += valorNotaNfHome(item);
            porMes[chave].avarias += descontoCampoNfHome(item, 'desconto_avarias');
            porMes[chave].compras += descontoCampoNfHome(item, 'desconto_compras');
        });
        var porAno = {};
        Object.keys(porMes).forEach(function(chave) {
            var item = porMes[chave];
            item.valor = Math.round(item.valor * 100) / 100;
            item.avarias = Math.round(item.avarias * 100) / 100;
            item.compras = Math.round(item.compras * 100) / 100;
            if (!porAno[item.ano]) {
                porAno[item.ano] = { ano: item.ano, valor: 0, avarias: 0, compras: 0, meses: [] };
            }
            porAno[item.ano].valor += item.valor;
            porAno[item.ano].avarias += item.avarias;
            porAno[item.ano].compras += item.compras;
            porAno[item.ano].meses.push(item);
        });
        var anos = Object.keys(porAno).map(function(ano) {
            return parseInt(ano, 10);
        }).sort(function(a, b) {
            return a - b;
        });
        anos.forEach(function(ano) {
            var grupo = porAno[ano];
            grupo.valor = Math.round(grupo.valor * 100) / 100;
            grupo.avarias = Math.round((grupo.avarias || 0) * 100) / 100;
            grupo.compras = Math.round((grupo.compras || 0) * 100) / 100;
            grupo.meses.sort(function(a, b) {
                return b.mes - a.mes;
            });
            var anterior = porAno[ano - 1];
            grupo.idc = calcularIdcManifestoHome(grupo.valor, anterior ? anterior.valor : null);
            var mapa = {};
            if (anterior) {
                anterior.meses.forEach(function(mesItem) {
                    mapa[mesItem.mes] = mesItem.valor;
                });
            }
            grupo.meses.forEach(function(mesItem) {
                mesItem.idc = calcularIdcManifestoHome(mesItem.valor, mapa[mesItem.mes] != null ? mapa[mesItem.mes] : null);
            });
        });
        anos.sort(function(a, b) {
            return b - a;
        });
        return anos.map(function(ano) {
            return porAno[ano];
        });
    }

    function atualizarTotalizadorGrupoNfHome(dados) {
        dados = Array.isArray(dados) ? dados : [];
        var grupos = {};
        var chaves = [];
        var qtdGeral = 0;
        var valorGeral = 0;
        var avariasGeral = 0;
        var comprasGeral = 0;
        dados.forEach(function(item) {
            var chave = String((item && item.grupo_economico) || '').trim() || 'Sem grupo';
            if (!grupos[chave]) {
                grupos[chave] = { qtd: 0, valor: 0, avarias: 0, compras: 0 };
                chaves.push(chave);
            }
            var valor = valorNotaNfHome(item);
            var avarias = descontoCampoNfHome(item, 'desconto_avarias');
            var compras = descontoCampoNfHome(item, 'desconto_compras');
            grupos[chave].qtd += 1;
            grupos[chave].valor += valor;
            grupos[chave].avarias += avarias;
            grupos[chave].compras += compras;
            qtdGeral += 1;
            valorGeral += valor;
            avariasGeral += avarias;
            comprasGeral += compras;
        });
        chaves.sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR');
        });
        var $corpo = $('#tbody-totalizador-grupo-nfe-home');
        var $rodape = $('#tfoot-totalizador-grupo-nfe-home');
        if (!chaves.length) {
            $corpo.html('<tr><td colspan="5" class="text-center text-muted">Nenhum registro</td></tr>');
            $rodape.empty();
            return;
        }
        var html = '';
        chaves.forEach(function(chave) {
            var grupo = grupos[chave];
            html += '<tr>' +
                '<td>' + $('<div>').text(chave).html() + '</td>' +
                '<td>' + formatarNumeroManHome(grupo.qtd) + '</td>' +
                '<td>' + formatarMoedaHome(grupo.valor) + '</td>' +
                '<td>' + formatarMoedaHome(grupo.avarias) + '</td>' +
                '<td>' + formatarMoedaHome(grupo.compras) + '</td>' +
            '</tr>';
        });
        $corpo.html(html);
        $rodape.html(
            '<tr>' +
                '<td>Total</td>' +
                '<td>' + formatarNumeroManHome(qtdGeral) + '</td>' +
                '<td>' + formatarMoedaHome(valorGeral) + '</td>' +
                '<td>' + formatarMoedaHome(avariasGeral) + '</td>' +
                '<td>' + formatarMoedaHome(comprasGeral) + '</td>' +
            '</tr>'
        );
    }

    function preencherTomadoresFiltroNfHome() {
        var atual = String($('#filtro-nf-tomador-home').val() || '');
        var nomes = {};
        (consultaNfLinhasTotaisHome || []).forEach(function(item) {
            var nome = String((item && item.nome_tomador) || '').trim();
            if (nome) {
                nomes[nome] = true;
            }
        });
        var lista = Object.keys(nomes).sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR');
        });
        var html = '<option value="">Todos</option>';
        lista.forEach(function(nome) {
            html += '<option value="' + escapeAttrHome(nome) + '">' + $('<div>').text(nome).html() + '</option>';
        });
        $('#filtro-nf-tomador-home').html(html);
        if (atual && nomes[atual]) {
            $('#filtro-nf-tomador-home').val(atual);
        }
    }

    function preencherGruposFiltroNfHome() {
        var atual = String($('#filtro-nf-grupo-home').val() || '');
        var nomes = {};
        (consultaNfLinhasTotaisHome || []).forEach(function(item) {
            var nome = String((item && item.grupo_economico) || '').trim() || 'Sem grupo';
            nomes[nome] = true;
        });
        var lista = Object.keys(nomes).sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR');
        });
        var html = '<option value="">Todos</option>';
        lista.forEach(function(nome) {
            html += '<option value="' + escapeAttrHome(nome) + '">' + $('<div>').text(nome).html() + '</option>';
        });
        $('#filtro-nf-grupo-home').html(html);
        if (atual && nomes[atual]) {
            $('#filtro-nf-grupo-home').val(atual);
        }
    }

    function mostrarFiltrosConsultaNfHome() {
        $('#filtros-consulta-nfe-home').removeClass('d-none');
    }

    function ocultarFiltrosConsultaNfHome() {
        $('#filtros-consulta-nfe-home').addClass('d-none');
    }

    function limparFiltrosConsultaNfHome() {
        $('#filtro-nf-data-inicio-home, #filtro-nf-data-fim-home').val('');
        $('#filtro-nf-tomador-home, #filtro-nf-grupo-home').val('');
    }

    function aplicarVisualConsultaNfHome() {
        if (consultaTransportesHome !== 'nfe') {
            ocultarFiltrosConsultaNfHome();
            return;
        }
        mostrarFiltrosConsultaNfHome();
        preencherTomadoresFiltroNfHome();
        preencherGruposFiltroNfHome();
        var linhas = filtrarRegistrosNfHome(consultaNfLinhasTotaisHome);
        atualizarTotalizadorGrupoNfHome(linhas);
        renderizarAgrupamentoNfHome(agruparNotasNfHome(linhas));
    }

    function restaurarConsultaNfHome() {
        aplicarVisualConsultaNfHome();
        $('#barra-voltar-consulta-home').addClass('d-none');
        $('#titulo-consulta-home').text('');
        $('#btn-cadastrar-nota-historico-home').addClass('d-none');
        $('#btn-cadastrar-mov-historico-home, #btn-gerar-pdf-mov-historico-home').addClass('d-none');
        alternarBotoesPdfEventoHome(false);
        $('#filtros-consulta-mov-home').addClass('d-none');
        ocultarFiltrosConsultaManifestoHome();
        ocultarTotaisHistoricoManHome();
        ocultarTotaisHistoricoRteHome();
        $('#tabela-historico-home').css('table-layout', 'fixed');
        bindExpandirAnoNfHome();
    }

    function renderizarAgrupamentoNfHome(grupos) {
        grupos = Array.isArray(grupos) ? grupos : [];
        $('#tabela-historico-home thead').html(
            '<tr>' +
                '<th style="padding: 8px; width: 14%;">Ano</th>' +
                '<th style="padding: 8px; width: 22%;">Mês</th>' +
                '<th style="padding: 8px; width: 12%; text-align: right; white-space: nowrap;" title="Índice de crescimento em relação ao mesmo período do ano anterior">IDC</th>' +
                '<th style="padding: 8px; width: 18%; text-align: right; white-space: nowrap;">Valor</th>' +
                '<th style="padding: 8px; width: 17%; text-align: right; white-space: nowrap;" title="Total de desconto de avarias">Avarias</th>' +
                '<th style="padding: 8px; width: 17%; text-align: right; white-space: nowrap;" title="Total de desconto de compras">Compras</th>' +
            '</tr>'
        );
        if (!grupos.length) {
            $('#tabela-historico-home tbody').html(
                '<tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i>Nenhuma nota fiscal encontrada.</td></tr>'
            );
            if (!$('#tabela-historico-home tfoot').length) {
                $('#tabela-historico-home').append('<tfoot></tfoot>');
            }
            $('#tabela-historico-home tfoot').empty();
            return;
        }
        var html = '';
        var total = 0;
        var totalAvarias = 0;
        var totalCompras = 0;
        grupos.forEach(function(grupoAno) {
            var idcAno = formatarIdcHome(grupoAno.idc);
            total += parseFloat(grupoAno.valor || 0);
            totalAvarias += parseFloat(grupoAno.avarias || 0);
            totalCompras += parseFloat(grupoAno.compras || 0);
            html += '<tr class="linha-ano-resumo-nf" data-ano="' + escapeAttrHome(grupoAno.ano) + '" style="cursor: pointer; font-weight: 600; background: rgba(255,255,255,0.06);" title="Clique para expandir ou recolher os meses">' +
                '<td style="padding: 8px;"><i class="fas fa-chevron-right me-2 icone-expandir-ano-nf" aria-hidden="true"></i>' + $('<div>').text(grupoAno.ano || '').html() + '</td>' +
                '<td style="padding: 8px;"></td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: ' + idcAno.cor + ';" title="Crescimento da soma do ano em relação ao ano anterior">' + idcAno.texto + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(grupoAno.valor) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(grupoAno.avarias) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(grupoAno.compras) + '</td>' +
            '</tr>';
            (grupoAno.meses || []).forEach(function(mesNf) {
                var idcMes = formatarIdcHome(mesNf.idc);
                html += '<tr class="linha-mes-detalhe-nf d-none" data-ano="' + escapeAttrHome(grupoAno.ano) + '" style="background: rgba(255,255,255,0.02);">' +
                    '<td style="padding: 6px 8px 6px 28px; color: #9fb3c8;">' + $('<div>').text(grupoAno.ano || '').html() + '</td>' +
                    '<td style="padding: 6px 8px;">' +
                        '<a href="#" class="mes-consulta-nf-home" data-ano="' + escapeAttrHome(mesNf.ano) + '" data-mes="' + escapeAttrHome(mesNf.mes) + '" data-rotulo="' + escapeAttrHome(mesNf.rotulo || '') + '" style="color:#7eb6ff;text-decoration:underline;cursor:pointer;" title="Ver notas deste mês">' +
                            $('<div>').text(mesNf.rotulo || '').html() +
                        '</a>' +
                    '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap; color: ' + idcMes.cor + ';" title="Crescimento da soma do mês em relação ao mesmo mês do ano anterior">' + idcMes.texto + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(mesNf.valor) + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(mesNf.avarias) + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(mesNf.compras) + '</td>' +
                '</tr>';
            });
        });
        $('#tabela-historico-home tbody').html(html);
        if (!$('#tabela-historico-home tfoot').length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
        }
        $('#tabela-historico-home tfoot').html(
            '<tr style="font-weight: 700; background: rgba(255,255,255,0.08);">' +
                '<td colspan="3" style="padding: 8px;">Total Geral</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(total) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(totalAvarias) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(totalCompras) + '</td>' +
            '</tr>'
        );
    }

    function recarregarAgrupamentoNfHome(depois, restaurarTela) {
        var restaurar = restaurarTela !== false;
        if (!routeNfAgrupadasHome) {
            if (restaurar) {
                restaurarConsultaNfHome();
            }
            if (typeof depois === 'function') {
                depois();
            }
            return;
        }
        $.ajax({
            url: routeNfAgrupadasHome,
            type: 'GET',
            success: function(response) {
                if (response && response.success && Array.isArray(response.dados)) {
                    consultaNfPorAnoHome = response.dados;
                }
                if (response && response.success && Array.isArray(response.linhas_totais)) {
                    consultaNfLinhasTotaisHome = response.linhas_totais;
                }
            },
            complete: function() {
                if (restaurar) {
                    restaurarConsultaNfHome();
                } else if (consultaTransportesHome === 'nfe') {
                    preencherTomadoresFiltroNfHome();
                    preencherGruposFiltroNfHome();
                    atualizarTotalizadorGrupoNfHome(filtrarRegistrosNfHome(consultaNfLinhasTotaisHome));
                }
                if (typeof depois === 'function') {
                    depois();
                }
            }
        });
    }

    function atualizarTotaisConsultaNfAposAlteracaoHome() {
        recarregarAgrupamentoNfHome(null, false);
        if (consultaMesNfAtualHome.ano && consultaMesNfAtualHome.mes) {
            carregarConsultaMesNfHome(consultaMesNfAtualHome.ano, consultaMesNfAtualHome.mes, consultaMesNfAtualHome.rotulo);
        }
    }

    function atualizarBotoesTrocaConsultaTransportesHome() {
        var isNfe = consultaTransportesHome === 'nfe';
        var isMov = consultaTransportesHome === 'movimentacao';
        var isMan = consultaTransportesHome === 'manifestos';
        var isRte = consultaTransportesHome === 'manifesto_rte';
        var isManifesto = isMan || isRte;
        var homeTransportes = isNfe || isMov || isManifesto;
        $('#btn-consulta-nfe-home, #btn-consulta-movimentacao-home, #btn-consulta-manifestos-home, #btn-consulta-manifesto-rte-home').addClass('d-none').removeClass('ativo');
        $('#painel-historico-home .linha-cabecalho-consulta').toggleClass('linha-historico-telefonia', homeTransportes);
        $('#btn-home-inicial-transportes-home')
            .html(homeTransportes ? '<i class="fas fa-home me-1"></i>Home Transportes' : '<i class="fas fa-home me-1"></i>Menu Inicial')
            .attr('title', homeTransportes ? 'Abrir a home de transportes' : 'Voltar ao menu inicial')
            .attr('href', homeTransportes ? @json(route('home.transportadora')) : @json(route('home')));
        $('#btn-importar-home')
            .html(isNfe
                ? '<i class="fas fa-upload me-1"></i>Importar NFE'
                : (isMov
                    ? '<i class="fas fa-upload me-1"></i>Importar Movimentação'
                    : '<i class="fas fa-upload me-1"></i>Importar Manifesto'))
            .attr('title', isNfe
                ? 'Abrir importação de NFE'
                : (isMov ? 'Abrir importação de movimentação' : 'Abrir importação de manifesto'));
        $('#btn-atualizar-cadastro-home').addClass('d-none');
        if (isMov) {
            $('#titulo-destaque-consulta-transportes-home').html('<i class="fas fa-university"></i>Histórico Movimentação Bancária');
        } else if (isMan) {
            $('#titulo-destaque-consulta-transportes-home').html(aberturaComercialHome
                ? '<i class="fas fa-handshake"></i>Comercial'
                : '<i class="fas fa-clipboard-list"></i>Histórico de Manifesto CS');
        } else if (isRte) {
            $('#titulo-destaque-consulta-transportes-home').html('<i class="fas fa-truck"></i>Manifesto RTE');
        } else {
            $('#titulo-destaque-consulta-transportes-home').html('<i class="fas fa-file-invoice"></i>Histórico de Notas Fiscais');
        }
        if (typeof visibilidadeBotaoPrevisaoCustoHome === 'function') {
            visibilidadeBotaoPrevisaoCustoHome();
        }
        if (typeof visibilidadeBotaoGpsHome === 'function') {
            visibilidadeBotaoGpsHome();
        }
        if (typeof visibilidadeBotaoManifestarEntregaHome === 'function') {
            visibilidadeBotaoManifestarEntregaHome();
        }
        if (!$('#painel-historico-home').hasClass('d-none')) {
            ilustracaoAcessoRapidoNfe((isNfe || isMov || isManifesto) ? 'historico' : '');
        }
    }

    function mostrarConsultaNfeHome() {
        consultaTransportesHome = 'nfe';
        consultaMesMovAtualHome = { ano: null, mes: null, rotulo: '' };
        consultaMesManAtualHome = { ano: null, mes: null, rotulo: '' };
        atualizarBotoesTrocaConsultaTransportesHome();
        restaurarConsultaNfHome();
    }

    function mostrarConsultaMovimentacaoHome(grupos) {
        consultaTransportesHome = 'movimentacao';
        consultaMesNfAtualHome = { ano: null, mes: null, rotulo: '' };
        if (Array.isArray(grupos)) {
            consultaMovPorAnoHome = grupos;
        }
        atualizarBotoesTrocaConsultaTransportesHome();
        restaurarConsultaMovHome();
    }

    function restaurarConsultaMovHome() {
        movimentacoesConsultaMesHome = [];
        renderizarAgrupamentoMovHome(consultaMovPorAnoHome || []);
        $('#barra-voltar-consulta-home').addClass('d-none');
        $('#titulo-consulta-home').text('');
        $('#btn-cadastrar-nota-historico-home').addClass('d-none');
        $('#btn-cadastrar-mov-historico-home, #btn-gerar-pdf-mov-historico-home').addClass('d-none');
        alternarBotoesPdfEventoHome(false);
        $('#filtros-consulta-mov-home').addClass('d-none');
        ocultarFiltrosConsultaManifestoHome();
        ocultarFiltrosConsultaNfHome();
        ocultarTotaisHistoricoManHome();
        ocultarTotaisHistoricoRteHome();
        $('#tabela-historico-home').css('table-layout', 'fixed');
        bindExpandirAnoMovHome();
    }

    function recarregarAgrupamentoMovHome(depois) {
        if (!routeMovAgrupadasHome) {
            restaurarConsultaMovHome();
            if (typeof depois === 'function') {
                depois();
            }
            return;
        }
        $.ajax({
            url: routeMovAgrupadasHome,
            type: 'GET',
            success: function(response) {
                if (response && response.success && Array.isArray(response.dados)) {
                    consultaMovPorAnoHome = response.dados;
                }
            },
            complete: function() {
                restaurarConsultaMovHome();
                if (typeof depois === 'function') {
                    depois();
                }
            }
        });
    }

    function bindExpandirAnoMovHome() {
        $('#tabela-historico-home').off('click', '.linha-ano-resumo-mov').on('click', '.linha-ano-resumo-mov', function () {
            var ano = $(this).data('ano');
            var $detalhes = $('#tabela-historico-home .linha-mes-detalhe-mov[data-ano="' + ano + '"]');
            var $icone = $(this).find('.icone-expandir-ano-mov');
            var expandido = $(this).hasClass('expandido');
            if (expandido) {
                $detalhes.addClass('d-none');
                $(this).removeClass('expandido');
                $icone.removeClass('fa-chevron-down').addClass('fa-chevron-right');
            } else {
                $detalhes.removeClass('d-none');
                $(this).addClass('expandido');
                $icone.removeClass('fa-chevron-right').addClass('fa-chevron-down');
            }
        });
    }

    function renderizarAgrupamentoMovHome(grupos) {
        grupos = Array.isArray(grupos) ? grupos : [];
        $('#tabela-historico-home thead').html(
            '<tr>' +
                '<th style="padding: 8px; width: 18%;">Ano</th>' +
                '<th style="padding: 8px; width: 28%;">Mês</th>' +
                '<th style="padding: 8px; width: 14%; text-align: right; white-space: nowrap;" title="Índice de crescimento em relação ao mesmo período do ano anterior">IDC</th>' +
                '<th style="padding: 8px; width: 40%; text-align: right; white-space: nowrap;">Valor</th>' +
            '</tr>'
        );
        if (!grupos.length) {
            $('#tabela-historico-home tbody').html(
                '<tr><td colspan="4" class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i>Nenhuma movimentação encontrada.</td></tr>'
            );
            $('#tabela-historico-home tfoot').empty();
            return;
        }
        var html = '';
        var total = 0;
        grupos.forEach(function(grupoAno) {
            var idcAno = formatarIdcHome(grupoAno.idc);
            total += parseFloat(grupoAno.valor || 0);
            html += '<tr class="linha-ano-resumo-mov" data-ano="' + escapeAttrHome(grupoAno.ano) + '" style="cursor: pointer; font-weight: 600; background: rgba(255,255,255,0.06);" title="Clique para expandir ou recolher os meses">' +
                '<td style="padding: 8px;"><i class="fas fa-chevron-right me-2 icone-expandir-ano-mov" aria-hidden="true"></i>' + $('<div>').text(grupoAno.ano || '').html() + '</td>' +
                '<td style="padding: 8px;"></td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: ' + idcAno.cor + ';" title="Crescimento da soma do ano em relação ao ano anterior">' + idcAno.texto + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(grupoAno.valor) + '</td>' +
            '</tr>';
            (grupoAno.meses || []).forEach(function(mesMov) {
                var idcMes = formatarIdcHome(mesMov.idc);
                html += '<tr class="linha-mes-detalhe-mov d-none" data-ano="' + escapeAttrHome(grupoAno.ano) + '" style="background: rgba(255,255,255,0.02);">' +
                    '<td style="padding: 6px 8px 6px 28px; color: #9fb3c8;">' + $('<div>').text(grupoAno.ano || '').html() + '</td>' +
                    '<td style="padding: 6px 8px;">' +
                        '<a href="#" class="mes-consulta-mov-home" data-ano="' + escapeAttrHome(mesMov.ano) + '" data-mes="' + escapeAttrHome(mesMov.mes) + '" data-rotulo="' + escapeAttrHome(mesMov.rotulo || '') + '" style="color:#7eb6ff;text-decoration:underline;cursor:pointer;" title="Ver lançamentos deste mês">' +
                            $('<div>').text(mesMov.rotulo || '').html() +
                        '</a>' +
                    '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap; color: ' + idcMes.cor + ';" title="Crescimento da soma do mês em relação ao mesmo mês do ano anterior">' + idcMes.texto + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(mesMov.valor) + '</td>' +
                '</tr>';
            });
        });
        $('#tabela-historico-home tbody').html(html);
        if (!$('#tabela-historico-home tfoot').length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
        }
        $('#tabela-historico-home tfoot').html(
            '<tr style="font-weight: 700; background: rgba(255,255,255,0.08);">' +
                '<td colspan="3" style="padding: 8px;">Total Geral</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(total) + '</td>' +
            '</tr>'
        );
    }

    function primeiroUltimoDiaMesMovHome(ano, mes) {
        ano = parseInt(ano, 10);
        mes = parseInt(mes, 10);
        if (!ano || !mes) {
            return { inicio: '', fim: '' };
        }
        var ultimo = new Date(ano, mes, 0).getDate();
        var pad = function(numero) {
            return String(numero).padStart(2, '0');
        };
        return {
            inicio: ano + '-' + pad(mes) + '-01',
            fim: ano + '-' + pad(mes) + '-' + pad(ultimo)
        };
    }

    function resetarFiltrosConsultaMovHome() {
        var dias = primeiroUltimoDiaMesMovHome(consultaMesMovAtualHome.ano, consultaMesMovAtualHome.mes);
        $('#filtro-mov-data-inicio-home').val(dias.inicio);
        $('#filtro-mov-data-fim-home').val(dias.fim);
        $('#filtro-mov-descricao-home').val('');
        var $tipo = $('#filtro-mov-tipo-evento-home');
        $tipo.val(null);
        if ($tipo.hasClass('select2-hidden-accessible')) {
            $tipo.trigger('change');
        }
        $('#filtro-mov-valor-home').val('');
        aplicarCascataFiltroCcMovHome({});
    }

    function aplicarCascataFiltroCcMovHome(valores) {
        valores = valores || {};
        var cc1 = preencherSelectCcMovHome('#filtro-mov-cc1-home', 1, null, valores.cc1 || '', 'Todos');
        $('#filtro-mov-cc2-home').prop('disabled', !cc1);
        var cc2 = preencherSelectCcMovHome('#filtro-mov-cc2-home', 2, cc1, valores.cc2 || '', 'Todos');
        $('#filtro-mov-cc3-home').prop('disabled', !cc2);
        preencherSelectCcMovHome('#filtro-mov-cc3-home', 3, cc2, valores.cc3 || '', 'Todos');
    }

    function textoCcConsultaMovHome(item, campo) {
        var nome = String((item && item[campo + '_nome']) || '').trim();
        if (nome) {
            return nome;
        }
        return nomeCcTransportesHome(item && item[campo]) || '';
    }

    function obterTiposFiltroMovHome() {
        var tipos = $('#filtro-mov-tipo-evento-home').val() || [];
        if (!Array.isArray(tipos)) {
            tipos = tipos ? [tipos] : [];
        }
        return tipos.map(function(tipo) {
            return String(tipo || '').trim();
        }).filter(function(tipo) {
            return tipo !== '';
        });
    }

    function obterFiltrosConsultaMovHome() {
        return {
            periodo_inicio: String($('#filtro-mov-data-inicio-home').val() || '').trim(),
            periodo_fim: String($('#filtro-mov-data-fim-home').val() || '').trim(),
            descricao: String($('#filtro-mov-descricao-home').val() || '').trim(),
            tipo_evento: obterTiposFiltroMovHome(),
            valor: String($('#filtro-mov-valor-home').val() || '').trim(),
            cc1: String($('#filtro-mov-cc1-home').val() || '').trim(),
            cc2: String($('#filtro-mov-cc2-home').val() || '').trim(),
            cc3: String($('#filtro-mov-cc3-home').val() || '').trim()
        };
    }

    function inicializarFiltroTipoEventoMovHome() {
        var $sel = $('#filtro-mov-tipo-evento-home');
        if (!$sel.length || !$.fn.select2 || $sel.hasClass('select2-hidden-accessible')) {
            return;
        }
        $sel.select2({
            theme: 'bootstrap-5',
            allowClear: true,
            width: '100%',
            closeOnSelect: false,
            placeholder: 'Todos',
            dropdownParent: $('#painel-historico-home')
        });
    }

    function preencherSelectFiltroTipoEventoMovHome() {
        var $sel = $('#filtro-mov-tipo-evento-home');
        var atual = obterTiposFiltroMovHome();
        var vistos = {};
        $sel.empty();
        (tiposEventoMovHome || []).forEach(function(tipo) {
            var texto = String(tipo || '').trim();
            var chave = texto.toLowerCase();
            if (!texto || vistos[chave]) {
                return;
            }
            vistos[chave] = true;
            $sel.append($('<option></option>').val(texto).text(texto));
        });
        atual.forEach(function(tipo) {
            if (tipo && !vistos[tipo.toLowerCase()]) {
                vistos[tipo.toLowerCase()] = true;
                $sel.append($('<option></option>').val(tipo).text(tipo));
            }
        });
        inicializarFiltroTipoEventoMovHome();
        $sel.val(atual.length ? atual : null);
        if ($sel.hasClass('select2-hidden-accessible')) {
            $sel.trigger('change.select2');
        }
    }

    function atualizarTituloConsultaMovHome() {
        var base = consultaMesMovAtualHome.rotulo || '';
        var periodo = periodoTextoMovPdfHome();
        $('#titulo-consulta-home').text(periodo ? (base + ' · ' + periodo) : base);
    }

    function carregarConsultaMesMovHome(ano, mes, rotulo, resetarFiltros) {
        consultaMesMovAtualHome = { ano: ano, mes: mes, rotulo: rotulo || (mes + '/' + ano) };
        movimentacoesConsultaMesHome = [];
        $('#barra-voltar-consulta-home').removeClass('d-none');
        $('#filtros-consulta-mov-home').removeClass('d-none');
        ocultarFiltrosConsultaManifestoHome();
        ocultarFiltrosConsultaNfHome();
        $('#btn-voltar-consulta-home').html('<i class="fas fa-arrow-left me-1"></i> Voltar à consulta por ano e mês');
        $('#btn-cadastrar-nota-historico-home').addClass('d-none');
        $('#btn-cadastrar-mov-historico-home, #btn-gerar-pdf-mov-historico-home').removeClass('d-none');
        alternarBotoesPdfEventoHome(false);
        if (resetarFiltros !== false) {
            resetarFiltrosConsultaMovHome();
        }
        preencherSelectFiltroTipoEventoMovHome();
        if (resetarFiltros !== false) {
            aplicarCascataFiltroCcMovHome({});
        } else {
            aplicarCascataFiltroCcMovHome({
                cc1: $('#filtro-mov-cc1-home').val() || '',
                cc2: $('#filtro-mov-cc2-home').val() || '',
                cc3: $('#filtro-mov-cc3-home').val() || ''
            });
        }
        atualizarTituloConsultaMovHome();
        $('#tabela-historico-home thead').html(
            '<tr>' +
                '<th style="padding: 8px; width: 5%; text-align: center;" title="Excluir">Excluir</th>' +
                '<th style="padding: 8px; width: 5%; text-align: center;" title="Editar">Editar</th>' +
                '<th style="padding: 8px; width: 10%;">Data</th>' +
                '<th style="padding: 8px; width: 18%;">Descrição</th>' +
                '<th style="padding: 8px; width: 10%;">Tipo evento</th>' +
                '<th style="padding: 8px; width: 8%;">Banco</th>' +
                '<th style="padding: 8px; width: 10%;">CC1</th>' +
                '<th style="padding: 8px; width: 10%;">CC2</th>' +
                '<th style="padding: 8px; width: 10%;">CC3</th>' +
                '<th style="padding: 8px; width: 14%; text-align: right;">Valor</th>' +
            '</tr>'
        );
        $('#tabela-historico-home tbody').html('<tr><td colspan="10" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Carregando lançamentos...</td></tr>');
        if (!$('#tabela-historico-home tfoot').length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
        }
        $('#tabela-historico-home tfoot').empty();

        var filtros = obterFiltrosConsultaMovHome();
        $.ajax({
            url: routeMovMesHome,
            type: 'GET',
            data: {
                ano: ano,
                mes: mes,
                periodo_inicio: filtros.periodo_inicio,
                periodo_fim: filtros.periodo_fim,
                descricao: filtros.descricao,
                tipo_evento: filtros.tipo_evento,
                valor: filtros.valor,
                cc1: filtros.cc1,
                cc2: filtros.cc2,
                cc3: filtros.cc3
            },
            success: function(response) {
                tiposEventoMovHome = response.tipos_evento && response.tipos_evento.length ? response.tipos_evento : tiposEventoMovHome;
                if (response.bancos && response.bancos.length) {
                    bancosMovHome = response.bancos;
                }
                preencherSelectFiltroTipoEventoMovHome();
                movimentacoesConsultaMesHome = (response.success && response.dados) ? response.dados.slice() : [];
                if (!response.success || !response.dados || !response.dados.length) {
                    $('#tabela-historico-home tbody').html('<tr><td colspan="10" class="text-center text-muted py-4">Nenhuma movimentação encontrada com os filtros informados.</td></tr>');
                    $('#tabela-historico-home tfoot').html(
                        '<tr style="font-weight: 700; background: rgba(255,255,255,0.08);">' +
                            '<td colspan="8" style="padding: 8px;">(=) Saldo</td>' +
                            '<td></td>' +
                            '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(0) + '</td>' +
                        '</tr>'
                    );
                    return;
                }
                var html = '';
                response.dados.forEach(function(item) {
                    html += '<tr data-id="' + escapeAttrHome(item.id) + '">' +
                        '<td style="padding: 6px 4px; text-align: center;">' +
                            '<button type="button" class="btn btn-link btn-sm p-0 btn-excluir-mov-historico" title="Excluir lançamento"' +
                                ' data-id="' + escapeAttrHome(item.id) + '"' +
                                ' data-origem="' + escapeAttrHome(item.origem || 'historico') + '"' +
                                ' data-descricao="' + escapeAttrHome(item.descricao || '') + '"' +
                                ' style="color:#d9534f;"><i class="fas fa-trash"></i></button>' +
                        '</td>' +
                        '<td style="padding: 6px 4px; text-align: center;">' +
                            '<button type="button" class="btn btn-link btn-sm p-0 btn-editar-mov-historico" title="Editar lançamento"' +
                                ' data-id="' + escapeAttrHome(item.id) + '"' +
                                ' data-origem="' + escapeAttrHome(item.origem || 'historico') + '"' +
                                ' data-data="' + escapeAttrHome(item.data || '') + '"' +
                                ' data-descricao="' + escapeAttrHome(item.descricao || '') + '"' +
                                ' data-tipo="' + escapeAttrHome(item.tipo_evento || '') + '"' +
                                ' data-banco="' + escapeAttrHome(item.banco || '') + '"' +
                                ' data-valor="' + escapeAttrHome(item.valor == null ? '' : item.valor) + '"' +
                                ' data-cc1="' + escapeAttrHome(item.cc1 || '') + '"' +
                                ' data-cc2="' + escapeAttrHome(item.cc2 || '') + '"' +
                                ' data-cc3="' + escapeAttrHome(item.cc3 || '') + '"' +
                                ' style="color:#f0ad4e;"><i class="fas fa-pencil-alt"></i></button>' +
                        '</td>' +
                        '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.data || '').html() + '</td>' +
                        '<td style="padding: 6px 8px;">' + $('<div>').text(item.descricao || '').html() + '</td>' +
                        '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.tipo_evento || '').html() + '</td>' +
                        '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.banco || '').html() + '</td>' +
                        '<td style="padding: 6px 8px;">' + $('<div>').text(textoCcConsultaMovHome(item, 'cc1')).html() + '</td>' +
                        '<td style="padding: 6px 8px;">' + $('<div>').text(textoCcConsultaMovHome(item, 'cc2')).html() + '</td>' +
                        '<td style="padding: 6px 8px;">' + $('<div>').text(textoCcConsultaMovHome(item, 'cc3')).html() + '</td>' +
                        '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(item.valor) + '</td>' +
                    '</tr>';
                });
                $('#tabela-historico-home tbody').html(html);
                var totaisResumo = totaisExtratoMovPdfHome(movimentacoesConsultaMesHome);
                if (response.resumo && typeof response.resumo === 'object') {
                    totaisResumo.credito = Number(response.resumo.credito) || 0;
                    totaisResumo.debito = Number(response.resumo.debito) || 0;
                }
                totaisResumo.saldo = Math.round((totaisResumo.credito - totaisResumo.debito) * 100) / 100;
                var idcTotal = formatarIdcHome(response.idc);
                $('#tabela-historico-home tfoot').html(
                    '<tr style="background: rgba(255,255,255,0.05);">' +
                        '<td colspan="8" style="padding: 6px 8px;">(+) Crédito</td>' +
                        '<td></td>' +
                        '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(totaisResumo.credito) + '</td>' +
                    '</tr>' +
                    '<tr style="background: rgba(255,255,255,0.05);">' +
                        '<td colspan="8" style="padding: 6px 8px;">(-) Débito</td>' +
                        '<td></td>' +
                        '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(totaisResumo.debito) + '</td>' +
                    '</tr>' +
                    '<tr style="font-weight: 700; background: rgba(255,255,255,0.08);">' +
                        '<td colspan="8" style="padding: 8px;">(=) Saldo</td>' +
                        '<td style="padding: 8px; text-align: right; white-space: nowrap; color: ' + idcTotal.cor + ';">' + idcTotal.texto + '</td>' +
                        '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(totaisResumo.saldo) + '</td>' +
                    '</tr>'
                );
            },
            error: function() {
                $('#tabela-historico-home tbody').html('<tr><td colspan="10" class="text-center text-danger py-4">Erro ao carregar os lançamentos.</td></tr>');
            }
        });
    }

    function preencherSelectTipoEventoMovHome(valorAtual) {
        var atual = String(valorAtual || '').trim();
        var $sel = $('#mov-historico-tipo-evento');
        var vistos = {};
        $sel.empty().append($('<option></option>').val('').text('Selecione...'));
        (tiposEventoMovHome || []).forEach(function(tipo) {
            var texto = String(tipo || '').trim();
            var chave = texto.toLowerCase();
            if (!texto || vistos[chave]) {
                return;
            }
            vistos[chave] = true;
            $sel.append($('<option></option>').val(texto).text(texto));
        });
        if (atual && !vistos[atual.toLowerCase()]) {
            $sel.append($('<option></option>').val(atual).text(atual));
        }
        $sel.val(atual);
    }

    function preencherSelectBancoMovHome(valorAtual) {
        var atual = String(valorAtual || '').trim().toUpperCase();
        if (atual === 'SICOOB') {
            atual = 'SICOB';
        }
        var $sel = $('#mov-historico-banco');
        $sel.empty().append($('<option></option>').val('').text('Selecione...'));
        (bancosMovHome || []).forEach(function(banco) {
            $sel.append($('<option></option>').val(banco).text(banco));
        });
        if (atual && bancosMovHome.indexOf(atual) === -1) {
            $sel.append($('<option></option>').val(atual).text(atual));
        }
        $sel.val(atual);
    }

    function centrosCustoPorNivelHome(nivel, idPai) {
        return (centrosCustoTransportesHome || []).filter(function(item) {
            if (Number(item.nivel) !== Number(nivel)) {
                return false;
            }
            if (nivel === 1) {
                return !item.id_pai;
            }
            return String(item.id_pai || '') === String(idPai || '');
        });
    }

    function preencherSelectCcMovHome(seletor, nivel, idPai, valorAtual, rotuloVazio) {
        var $sel = $(seletor);
        var atual = valorAtual ? String(valorAtual) : '';
        $sel.empty().append($('<option></option>').val('').text(rotuloVazio || 'Selecione...'));
        centrosCustoPorNivelHome(nivel, idPai).forEach(function(item) {
            $sel.append($('<option></option>').val(String(item.id)).text(item.nome_cc));
        });
        if (atual && $sel.find('option').filter(function() { return String(this.value) === atual; }).length) {
            $sel.val(atual);
        } else {
            $sel.val('');
        }
        return $sel.val() || '';
    }

    function aplicarCascataCcMovHome(valores) {
        valores = valores || {};
        var cc1 = preencherSelectCcMovHome('#mov-historico-cc1', 1, null, valores.cc1 || '');
        $('#mov-historico-cc2').prop('disabled', !cc1);
        $('#btn-novo-cc2-mov-home').prop('disabled', !cc1);
        var cc2 = preencherSelectCcMovHome('#mov-historico-cc2', 2, cc1, valores.cc2 || '');
        $('#mov-historico-cc3').prop('disabled', !cc2);
        $('#btn-novo-cc3-mov-home').prop('disabled', !cc2);
        preencherSelectCcMovHome('#mov-historico-cc3', 3, cc2, valores.cc3 || '');
    }

    function nomeCcTransportesHome(id) {
        var encontrado = (centrosCustoTransportesHome || []).find(function(item) {
            return String(item.id) === String(id);
        });
        return encontrado ? encontrado.nome_cc : '';
    }

    function popupCcMovEmEdicaoHome() {
        return !!$('#popup-cc-mov-id').val() && $('#popup-cc-mov-permitir-edicao').is(':checked');
    }

    function qtdVinculosCcPopupHome(dados) {
        if (!dados) {
            return 0;
        }
        if (dados.qtd_vinculos != null) {
            return parseInt(dados.qtd_vinculos, 10) || 0;
        }
        if (dados.vinculos && dados.vinculos.total != null) {
            return parseInt(dados.vinculos.total, 10) || 0;
        }
        return 0;
    }

    function mensagemVinculosCcPopupHome(dados) {
        var vinculos = (dados && dados.vinculos) ? dados.vinculos : {};
        var partes = [];
        if (parseInt(vinculos.movimentacao, 10) > 0) {
            partes.push(vinculos.movimentacao + ' movimentação(ões) salva(s)');
        }
        if (parseInt(vinculos.filhos, 10) > 0) {
            partes.push(vinculos.filhos + ' centro(s) de custo subordinado(s)');
        }
        return partes.join(' e ');
    }

    function limparSugestoesCcMovHome() {
        $('#lista-sugestoes-cc-mov-home').empty();
    }

    function atualizarEstadoEdicaoPopupCcMovHome() {
        var encontrado = !!$('#popup-cc-mov-id').val();
        var permitir = $('#popup-cc-mov-permitir-edicao').is(':checked');
        var nivel = parseInt($('#popup-cc-mov-nivel').val(), 10) || 1;
        $('#grupo-editar-cc-mov-home').toggleClass('d-none', !encontrado);
        $('#btn-excluir-cc-mov-home').toggleClass('d-none', !encontrado);
        if (!encontrado) {
            $('#popup-cc-mov-permitir-edicao').prop('checked', false);
            $('#modal-novo-cc-mov-home-titulo').html('<i class="fas fa-plus me-1"></i>Novo CC' + nivel);
            $('#btn-salvar-novo-cc-mov-home').html('<i class="fas fa-save me-1"></i>Salvar');
            return;
        }
        if (permitir) {
            $('#modal-novo-cc-mov-home-titulo').html('<i class="fas fa-pencil-alt me-1"></i>Editar CC' + nivel);
            $('#btn-salvar-novo-cc-mov-home').html('<i class="fas fa-save me-1"></i>Salvar alterações');
            $('#popup-cc-mov-status').removeClass('text-muted text-success').addClass('text-info')
                .text('Edição liberada. Altere o nome e salve.');
            limparSugestoesCcMovHome();
            return;
        }
        $('#modal-novo-cc-mov-home-titulo').html('<i class="fas fa-sitemap me-1"></i>Cadastro de CC' + nivel + ' encontrado');
        $('#btn-salvar-novo-cc-mov-home').html('<i class="fas fa-check me-1"></i>Usar este cadastro');
        var qtd = qtdVinculosCcPopupHome(dadosCcEncontradoPopupMovHome);
        var textoVinculo = mensagemVinculosCcPopupHome(dadosCcEncontradoPopupMovHome);
        $('#popup-cc-mov-status').removeClass('text-muted text-success').addClass('text-info')
            .text(qtd > 0
                ? 'Cadastro encontrado, com ' + textoVinculo + '. Marque a opção para editar. A exclusão só é permitida sem vínculos.'
                : 'Cadastro encontrado. Marque a opção para editar ou exclua se não houver vínculos.');
    }

    function aplicarDadosCcPopupMovHome(dados, encontrado) {
        if (encontrado && dados && dados.id) {
            dadosCcEncontradoPopupMovHome = dados;
            $('#popup-cc-mov-id').val(dados.id);
            $('#popup-cc-mov-nome').val(dados.nome_cc || '');
            $('#popup-cc-mov-permitir-edicao').prop('checked', false);
            limparSugestoesCcMovHome();
        } else {
            dadosCcEncontradoPopupMovHome = null;
            $('#popup-cc-mov-id').val('');
            $('#popup-cc-mov-permitir-edicao').prop('checked', false);
        }
        atualizarEstadoEdicaoPopupCcMovHome();
        if (!encontrado) {
            var nome = $.trim($('#popup-cc-mov-nome').val() || '');
            if (nome) {
                $('#popup-cc-mov-status').removeClass('text-muted text-info').addClass('text-success')
                    .text('Nenhum cadastro com este nome neste nível. Ao salvar, um novo registro será criado.');
            } else {
                $('#popup-cc-mov-status').removeClass('text-info text-success').addClass('text-muted').text('');
            }
        }
    }

    function gravarCcNaListaLocalHome(dados) {
        centrosCustoTransportesHome = centrosCustoTransportesHome || [];
        var id = String(dados.id || '');
        var atual = centrosCustoTransportesHome.find(function(item) {
            return String(item.id) === id;
        });
        if (atual) {
            atual.nome_cc = dados.nome_cc;
            atual.nivel = Number(dados.nivel || atual.nivel);
            atual.id_pai = dados.id_pai ? Number(dados.id_pai) : null;
        } else {
            centrosCustoTransportesHome.push({
                id: Number(dados.id),
                nome_cc: dados.nome_cc,
                nivel: Number(dados.nivel || 1),
                id_pai: dados.id_pai ? Number(dados.id_pai) : null
            });
        }
        centrosCustoTransportesHome.sort(function(a, b) {
            return String(a.nome_cc || '').localeCompare(String(b.nome_cc || ''), 'pt-BR');
        });
    }

    function removerCcDaListaLocalHome(id) {
        centrosCustoTransportesHome = (centrosCustoTransportesHome || []).filter(function(item) {
            return String(item.id) !== String(id);
        });
    }

    function selecionarCcSalvoNoFormularioHome(dados) {
        var nivel = Number(dados.nivel || $('#popup-cc-mov-nivel').val() || 1);
        if (origemPopupCcHome === 'previsao') {
            var valoresPrev = {
                cc1: $('#prev-custo-cc1').val() || '',
                cc2: $('#prev-custo-cc2').val() || '',
                cc3: $('#prev-custo-cc3').val() || ''
            };
            if (nivel === 1) {
                valoresPrev.cc1 = String(dados.id);
                valoresPrev.cc2 = '';
                valoresPrev.cc3 = '';
            } else if (nivel === 2) {
                valoresPrev.cc2 = String(dados.id);
                valoresPrev.cc3 = '';
            } else {
                valoresPrev.cc3 = String(dados.id);
            }
            aplicarCascataCcPrevCustoHome(valoresPrev);
            return;
        }
        var valores = {
            cc1: $('#mov-historico-cc1').val() || '',
            cc2: $('#mov-historico-cc2').val() || '',
            cc3: $('#mov-historico-cc3').val() || ''
        };
        if (nivel === 1) {
            valores.cc1 = String(dados.id);
            valores.cc2 = '';
            valores.cc3 = '';
        } else if (nivel === 2) {
            valores.cc2 = String(dados.id);
            valores.cc3 = '';
        } else {
            valores.cc3 = String(dados.id);
        }
        aplicarCascataCcMovHome(valores);
    }

    function buscarCcPorNomeLocalHome(nome, nivel, idPai) {
        var texto = String(nome || '').trim().toLowerCase();
        var lista = centrosCustoPorNivelHome(nivel, idPai);
        if (!texto) {
            return { exato: null, lista: lista.slice(0, 20) };
        }
        var filtrada = lista.filter(function(item) {
            return String(item.nome_cc || '').toLowerCase().indexOf(texto) !== -1;
        });
        var exato = filtrada.find(function(item) {
            return String(item.nome_cc || '').toLowerCase() === texto;
        }) || null;
        return { exato: exato, lista: filtrada.slice(0, 20) };
    }

    function renderizarSugestoesCcMovHome(lista, idAtual) {
        var $box = $('#lista-sugestoes-cc-mov-home');
        $box.empty();
        if (!lista || !lista.length) {
            return;
        }
        lista.forEach(function(item) {
            var $item = $('<button type="button" class="list-group-item list-group-item-action"></button>')
                .text(item.nome_cc || '')
                .attr('data-id', item.id);
            if (idAtual && String(item.id) === String(idAtual)) {
                $item.addClass('active');
            }
            $box.append($item);
        });
    }

    function buscarCcPorNomePopupHome(forcarServidor) {
        if (popupCcMovEmEdicaoHome()) {
            return;
        }
        var nome = $.trim($('#popup-cc-mov-nome').val() || '');
        var nivel = parseInt($('#popup-cc-mov-nivel').val(), 10) || 1;
        var idPai = $('#popup-cc-mov-id-pai').val() || '';
        if (!nome) {
            aplicarDadosCcPopupMovHome(null, false);
            limparSugestoesCcMovHome();
            return;
        }
        var local = buscarCcPorNomeLocalHome(nome, nivel, idPai);
        renderizarSugestoesCcMovHome(local.lista, local.exato ? local.exato.id : '');
        if (local.exato) {
            aplicarDadosCcPopupMovHome(local.exato, true);
        } else {
            aplicarDadosCcPopupMovHome(null, false);
        }
        if (!routeBuscarCcTransportesHome || (!forcarServidor && !local.exato && local.lista.length)) {
            return;
        }
        $.ajax({
            url: routeBuscarCcTransportesHome,
            type: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            data: { nome_cc: nome, nivel: nivel, id_pai: idPai },
            success: function(response) {
                if (popupCcMovEmEdicaoHome()) {
                    return;
                }
                var nomeAtual = $.trim($('#popup-cc-mov-nome').val() || '');
                if (nomeAtual !== nome) {
                    return;
                }
                var lista = (response && response.lista) ? response.lista : [];
                var exato = (response && response.dados && response.dados.id) ? response.dados : null;
                if (lista.length) {
                    renderizarSugestoesCcMovHome(lista, exato ? exato.id : '');
                }
                if (exato) {
                    aplicarDadosCcPopupMovHome(exato, true);
                } else if (!local.exato) {
                    aplicarDadosCcPopupMovHome(null, false);
                }
            }
        });
    }

    function abrirPopupNovoCcMovHome(nivel) {
        origemPopupCcHome = 'mov';
        nivel = Number(nivel) || 1;
        var idPai = '';
        var nomePai = '';
        var selecionado = '';
        if (nivel === 2) {
            idPai = $('#mov-historico-cc1').val() || '';
            if (!idPai) {
                alert('Selecione o CC1 antes de cadastrar o CC2.');
                return;
            }
            nomePai = $('#mov-historico-cc1 option:selected').text() || nomeCcTransportesHome(idPai);
            selecionado = $('#mov-historico-cc2').val() || '';
        } else if (nivel === 3) {
            idPai = $('#mov-historico-cc2').val() || '';
            if (!idPai) {
                alert('Selecione o CC2 antes de cadastrar o CC3.');
                return;
            }
            nomePai = $('#mov-historico-cc2 option:selected').text() || nomeCcTransportesHome(idPai);
            selecionado = $('#mov-historico-cc3').val() || '';
        } else {
            selecionado = $('#mov-historico-cc1').val() || '';
        }
        $('#popup-cc-mov-nivel').val(String(nivel));
        $('#popup-cc-mov-id-pai').val(idPai);
        $('#popup-cc-mov-nivel-texto').val('CC' + nivel);
        $('#popup-cc-mov-id').val('');
        $('#popup-cc-mov-nome').val('');
        $('#popup-cc-mov-permitir-edicao').prop('checked', false);
        $('#popup-cc-mov-status').removeClass('text-info text-success').addClass('text-muted').text('');
        dadosCcEncontradoPopupMovHome = null;
        limparSugestoesCcMovHome();
        if (nivel === 1) {
            $('#grupo-popup-cc-mov-pai').addClass('d-none');
            $('#popup-cc-mov-pai-texto').val('');
        } else {
            $('#grupo-popup-cc-mov-pai').removeClass('d-none');
            $('#popup-cc-mov-pai-texto').val(nomePai);
        }
        atualizarEstadoEdicaoPopupCcMovHome();
        abrirModalCadastroRapidoNfHome('#modal-novo-cc-mov-home');
        var atual = selecionado ? (centrosCustoTransportesHome || []).find(function(item) {
            return String(item.id) === String(selecionado);
        }) : null;
        setTimeout(function() {
            if (atual) {
                $('#popup-cc-mov-nome').val(atual.nome_cc || '');
                buscarCcPorNomePopupHome(true);
            } else {
                $('#popup-cc-mov-nome').trigger('focus');
            }
        }, 200);
    }

    function dataPadraoConsultaMovHome() {
        var mes = parseInt(consultaMesMovAtualHome.mes, 10);
        var ano = consultaMesMovAtualHome.ano;
        if (!ano || !mes) {
            return '';
        }
        return String(ano) + '-' + String(mes).padStart(2, '0') + '-01';
    }

    function dataMovimentacaoParaInputHome(valor) {
        return dataEmissaoParaInputDateHome(valor);
    }

    function dataMovimentacaoDoInputHome(valor) {
        var texto = String(valor || '').trim();
        if (!texto) {
            return '';
        }
        var iso = texto.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (iso) {
            return iso[3] + '/' + iso[2] + '/' + iso[1];
        }
        return texto;
    }

    function abrirCadastroMovimentacaoHome(origem) {
        origem = origem || 'historico';
        $('#mov-historico-id').val('');
        $('#mov-historico-origem').val(origem);
        $('#modal-movimentacao-historico-home-titulo').html('<i class="fas fa-plus me-1"></i>Cadastrar movimentação');
        $('#mov-historico-data').val(origem === 'movimentacao' ? dataHojeInputMovHome() : dataPadraoConsultaMovHome());
        $('#mov-historico-descricao').val('');
        preencherSelectTipoEventoMovHome('Credito');
        preencherSelectBancoMovHome('SICOB');
        $('#mov-historico-valor').val('');
        aplicarCascataCcMovHome({});
        $('#modal-movimentacao-historico-home').modal('show');
    }

    function dataHojeInputMovHome() {
        var hoje = new Date();
        return String(hoje.getFullYear()) + '-' +
            String(hoje.getMonth() + 1).padStart(2, '0') + '-' +
            String(hoje.getDate()).padStart(2, '0');
    }

    function abrirEdicaoMovimentacaoHome(item) {
        item = item || {};
        $('#mov-historico-id').val(item.id || '');
        $('#mov-historico-origem').val(item.origem || 'historico');
        $('#modal-movimentacao-historico-home-titulo').html('<i class="fas fa-pencil-alt me-1"></i>Editar movimentação');
        $('#mov-historico-data').val(dataMovimentacaoParaInputHome(item.data || ''));
        $('#mov-historico-descricao').val(item.descricao || '');
        preencherSelectTipoEventoMovHome(item.tipo_evento || '');
        preencherSelectBancoMovHome(item.banco || '');
        $('#mov-historico-valor').val(valorParaMascaraMoedaNfse(item.valor == null ? '' : item.valor));
        aplicarCascataCcMovHome({ cc1: item.cc1, cc2: item.cc2, cc3: item.cc3 });
        $('#modal-movimentacao-historico-home').modal('show');
    }

    function recarregarMesMovAtualHome() {
        if (consultaMesMovAtualHome.ano && consultaMesMovAtualHome.mes) {
            carregarConsultaMesMovHome(consultaMesMovAtualHome.ano, consultaMesMovAtualHome.mes, consultaMesMovAtualHome.rotulo, false);
        }
    }

    function recarregarConsultasMovHome() {
        recarregarMesMovAtualHome();
        if (typeof window.carregarListaMovimentacoesHome === 'function'
            && !$('#painel-importar-home').hasClass('d-none')
            && $('#tipo_importacao').val() === 'extrato_sicob') {
            window.carregarListaMovimentacoesHome();
        }
    }

    function normalizarTipoMovPdfHome(tipo) {
        var texto = String(tipo == null ? '' : tipo).toLowerCase().trim();
        texto = texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        texto = texto.replace(/[^a-z]+/g, ' ').trim();
        if (texto.indexOf('lanc futuro') !== -1) {
            return 'lanc futuro';
        }
        if (texto.indexOf('saldo bloq') !== -1) {
            return 'saldo bloq';
        }
        if (texto.indexOf('saldo do dia') !== -1) {
            return 'saldo do dia';
        }
        if (texto.indexOf('debit') !== -1) {
            return 'debito';
        }
        if (texto.indexOf('credit') !== -1) {
            return 'credito';
        }
        return texto;
    }

    function converterValorMovPdfHome(valor) {
        var texto = String(valor == null ? '' : valor).trim();
        if (!texto || /^null$/i.test(texto) || /^\(null\)$/i.test(texto)) {
            return null;
        }
        texto = texto.replace(/[A-Za-z*]/g, '').replace(/R\$/gi, '').replace(/\s/g, '');
        if (texto.indexOf(',') !== -1) {
            texto = texto.replace(/\./g, '').replace(',', '.');
        }
        var numero = Number(texto);
        if (!isFinite(numero)) {
            return null;
        }
        return Math.round(Math.abs(numero) * 100) / 100;
    }

    function sufixoValorMovPdfHome(tipo) {
        var chave = normalizarTipoMovPdfHome(tipo);
        if (chave === 'credito' || chave === 'saldo do dia') {
            return 'C';
        }
        if (chave === 'saldo bloq') {
            return '*';
        }
        if (chave === 'debito' || chave === 'lanc futuro') {
            return 'D';
        }
        return '';
    }

    function formatarValorExtratoMovPdfHome(valor, tipo) {
        var numero = converterValorMovPdfHome(valor);
        var texto = numero == null
            ? String(valor == null ? '' : valor)
            : numero.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        var sufixo = sufixoValorMovPdfHome(tipo);
        return sufixo ? (texto + ' ' + sufixo) : texto;
    }

    function totaisExtratoMovPdfHome(linhas) {
        var credito = 0;
        var debito = 0;
        (linhas || []).forEach(function(linha) {
            var tipo = normalizarTipoMovPdfHome(linha.tipo_evento);
            var valor = converterValorMovPdfHome(linha.valor);
            if (valor == null) {
                return;
            }
            if (tipo === 'credito') {
                credito += valor;
            } else if (tipo === 'debito') {
                debito += valor;
            }
        });
        return {
            credito: Math.round(credito * 100) / 100,
            debito: Math.round(debito * 100) / 100,
            saldo: Math.round((credito - debito) * 100) / 100
        };
    }

    function separarLinhasExtratoMovPdfHome(linhas) {
        var historico = [];
        var futuros = [];
        (linhas || []).forEach(function(linha) {
            if (normalizarTipoMovPdfHome(linha.tipo_evento) === 'lanc futuro') {
                futuros.push(linha);
            } else {
                historico.push(linha);
            }
        });
        return { historico: historico, futuros: futuros };
    }

    function periodoTextoMovPdfHome() {
        var inicio = String($('#filtro-mov-data-inicio-home').val() || '').trim();
        var fim = String($('#filtro-mov-data-fim-home').val() || '').trim();
        var formatarIso = function(iso) {
            var partes = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            if (!partes) {
                return '';
            }
            return partes[3] + '/' + partes[2] + '/' + partes[1];
        };
        if (inicio || fim) {
            return (formatarIso(inicio) || '...') + ' a ' + (formatarIso(fim) || '...');
        }
        var ano = consultaMesMovAtualHome.ano;
        var mes = parseInt(consultaMesMovAtualHome.mes, 10);
        if (!ano || !mes) {
            return consultaMesMovAtualHome.rotulo || '';
        }
        var pad = String(mes).padStart(2, '0');
        var ultimo = new Date(ano, mes, 0).getDate();
        return '01/' + pad + '/' + ano + ' a ' + String(ultimo).padStart(2, '0') + '/' + pad + '/' + ano;
    }

    function nomeArquivoPdfMovHome() {
        var agora = new Date();
        var pad = function(numero) {
            return String(numero).padStart(2, '0');
        };
        var periodo = '';
        if (consultaMesMovAtualHome.ano && consultaMesMovAtualHome.mes) {
            periodo = consultaMesMovAtualHome.ano + '-' + pad(consultaMesMovAtualHome.mes) + '_';
        }
        return 'extrato_movimentacao_' + periodo +
            agora.getFullYear() + '-' +
            pad(agora.getMonth() + 1) + '-' +
            pad(agora.getDate()) + '_' +
            pad(agora.getHours()) + '-' +
            pad(agora.getMinutes()) + '-' +
            pad(agora.getSeconds());
    }

    function linhasTabelaExtratoMovPdfHome(registros) {
        return (registros || []).map(function(item) {
            return [
                String(item.banco || ''),
                String(item.data || ''),
                String(item.descricao || ''),
                formatarValorExtratoMovPdfHome(item.valor, item.tipo_evento)
            ];
        });
    }

    function desenharCabecalhoExtratoMovPdfHome(doc, margem, pageW) {
        var y = margem;
        var agora = new Date();
        var emitido = String(agora.getDate()).padStart(2, '0') + '/' +
            String(agora.getMonth() + 1).padStart(2, '0') + '/' +
            agora.getFullYear() + ' ' +
            String(agora.getHours()).padStart(2, '0') + ':' +
            String(agora.getMinutes()).padStart(2, '0');

        doc.setFillColor(0, 102, 71);
        doc.rect(0, 0, pageW, 22, 'F');
        doc.setTextColor(255, 255, 255);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(14);
        doc.text('MOVIMENTAÇÃO FINANCEIRA', margem, 10);
        doc.setFontSize(10);
        doc.text('EXTRATO CONTA CORRENTE', margem, 17);
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(8);
        doc.text(emitido, pageW - margem, 10, { align: 'right' });

        y = 30;
        doc.setTextColor(30, 30, 30);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(11);
        doc.text('Gestão de Transportes', margem, y);
        y += 6;
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(9);
        doc.text('PERÍODO: ' + periodoTextoMovPdfHome(), margem, y);
        y += 8;
        doc.setDrawColor(0, 102, 71);
        doc.setLineWidth(0.4);
        doc.line(margem, y, pageW - margem, y);
        return y + 4;
    }

    function desenharResumoExtratoMovPdfHome(doc, totais, startY, margem, pageW) {
        var y = startY + 2;
        var boxX = margem;
        var boxW = 78;
        var credito = Number(totais && totais.credito) || 0;
        var debito = Number(totais && totais.debito) || 0;
        var saldo = Math.round((credito - debito) * 100) / 100;
        var linhas = [
            ['(+) CRÉDITO', credito],
            ['(-) DÉBITO', debito],
            ['(=) SALDO', saldo]
        ];
        doc.setFillColor(245, 248, 246);
        doc.setDrawColor(0, 102, 71);
        doc.roundedRect(boxX, y, boxW, 24, 1.2, 1.2, 'FD');
        doc.setFontSize(8);
        linhas.forEach(function(item, idx) {
            var linhaY = y + 6 + (idx * 6);
            doc.setFont('helvetica', idx === 2 ? 'bold' : 'normal');
            doc.setTextColor(40, 40, 40);
            doc.text(item[0], boxX + 3, linhaY);
            doc.text(formatarMoedaHome(item[1]).replace('R$ ', ''), boxX + boxW - 3, linhaY, { align: 'right' });
        });
        return y + 28;
    }

    function gerarPdfExtratoMovHome() {
        if (!window.jspdf || !window.jspdf.jsPDF) {
            throw new Error('Biblioteca PDF não carregada. Recarregue a página.');
        }
        var linhas = movimentacoesConsultaMesHome.slice();
        if (!linhas.length) {
            throw new Error('Nenhum registro na consulta para exportar.');
        }

        var grupos = separarLinhasExtratoMovPdfHome(linhas);
        var totais = totaisExtratoMovPdfHome(linhas);
        totais.saldo = Math.round((totais.credito - totais.debito) * 100) / 100;
        var JsPDF = window.jspdf.jsPDF;
        var doc = new JsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
        var pageW = doc.internal.pageSize.getWidth();
        var margem = 14;
        var y = desenharCabecalhoExtratoMovPdfHome(doc, margem, pageW);

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(10);
        doc.setTextColor(0, 102, 71);
        doc.text('RESUMO', margem, y + 2);
        y = desenharResumoExtratoMovPdfHome(doc, totais, y, margem, pageW);

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(10);
        doc.setTextColor(0, 102, 71);
        doc.text('HISTÓRICO DE MOVIMENTAÇÃO', margem, y + 2);

        doc.autoTable({
            startY: y + 5,
            head: [['BANCO', 'DATA', 'HISTÓRICO', 'VALOR']],
            body: linhasTabelaExtratoMovPdfHome(grupos.historico),
            theme: 'plain',
            styles: {
                font: 'helvetica',
                fontSize: 8,
                cellPadding: { top: 1.4, right: 1.2, bottom: 1.4, left: 1.2 },
                overflow: 'linebreak',
                valign: 'top',
                textColor: [35, 35, 35]
            },
            headStyles: {
                fillColor: [0, 102, 71],
                textColor: 255,
                fontStyle: 'bold',
                fontSize: 8
            },
            columnStyles: {
                0: { cellWidth: 22 },
                1: { cellWidth: 26 },
                2: { cellWidth: 'auto' },
                3: { cellWidth: 32, halign: 'right', fontStyle: 'bold' }
            },
            alternateRowStyles: { fillColor: [245, 248, 246] },
            margin: { left: margem, right: margem, top: 12, bottom: 16 },
            didDrawPage: function(data) {
                if (data.pageNumber > 1) {
                    doc.setFillColor(0, 102, 71);
                    doc.rect(0, 0, pageW, 10, 'F');
                    doc.setTextColor(255, 255, 255);
                    doc.setFont('helvetica', 'bold');
                    doc.setFontSize(8);
                    doc.text('MOVIMENTAÇÃO FINANCEIRA', margem, 6.5);
                    doc.setFont('helvetica', 'normal');
                    doc.text(periodoTextoMovPdfHome(), pageW - margem, 6.5, { align: 'right' });
                }
                var pageH = doc.internal.pageSize.getHeight();
                doc.setFontSize(7);
                doc.setTextColor(110);
                doc.text('Página ' + data.pageNumber, pageW / 2, pageH - 8, { align: 'center' });
            }
        });

        if (grupos.futuros.length) {
            y = (doc.lastAutoTable && doc.lastAutoTable.finalY ? doc.lastAutoTable.finalY : y) + 8;
            var pageH = doc.internal.pageSize.getHeight();
            if (y + 28 > pageH - 16) {
                doc.addPage();
                y = 18;
            }
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(10);
            doc.setTextColor(0, 102, 71);
            doc.text('LANÇAMENTOS FUTUROS', margem, y + 6);
            doc.autoTable({
                startY: y + 9,
                head: [['BANCO', 'DATA', 'HISTÓRICO', 'VALOR']],
                body: linhasTabelaExtratoMovPdfHome(grupos.futuros),
                theme: 'plain',
                styles: {
                    font: 'helvetica',
                    fontSize: 8,
                    cellPadding: { top: 1.4, right: 1.2, bottom: 1.4, left: 1.2 },
                    overflow: 'linebreak',
                    valign: 'top',
                    textColor: [35, 35, 35]
                },
                headStyles: {
                    fillColor: [120, 90, 20],
                    textColor: 255,
                    fontStyle: 'bold',
                    fontSize: 8
                },
                columnStyles: {
                    0: { cellWidth: 22 },
                    1: { cellWidth: 26 },
                    2: { cellWidth: 'auto' },
                    3: { cellWidth: 32, halign: 'right', fontStyle: 'bold' }
                },
                alternateRowStyles: { fillColor: [252, 247, 236] },
                margin: { left: margem, right: margem, top: 12, bottom: 16 }
            });
        }

        return doc.output('blob');
    }

    function abrirExportacaoPdfMovHome() {
        if (!movimentacoesConsultaMesHome.length) {
            alert('Nenhum registro na consulta para exportar.');
            return;
        }
        var nome = sanitizeNomeArquivoPdfHome(nomeArquivoPdfMovHome()) + '.pdf';
        if (window.ProgressoExportacao && typeof ProgressoExportacao.executar === 'function') {
            ProgressoExportacao.executar({
                titulo: 'Gerar PDF do extrato',
                arquivo: nome,
                tipo: 'pdf',
                estimado: 6,
                gerar: function() {
                    return gerarPdfExtratoMovHome();
                }
            });
            return;
        }
        try {
            var blob = gerarPdfExtratoMovHome();
            salvarBlobPdfEvolucaoHome(blob, nome.replace(/\.pdf$/i, ''));
        } catch (erro) {
            alert(erro && erro.message ? erro.message : 'Erro ao gerar o PDF do extrato.');
        }
    }

    function carregarConsultaMesNfHome(ano, mes, rotulo) {
        consultaMesNfAtualHome = { ano: ano, mes: mes, rotulo: rotulo || (mes + '/' + ano) };
        $('#barra-voltar-consulta-home').removeClass('d-none');
        $('#btn-voltar-consulta-home').html('<i class="fas fa-arrow-left me-1"></i> Voltar à consulta por ano e mês');
        $('#btn-cadastrar-nota-historico-home').removeClass('d-none');
        $('#btn-cadastrar-mov-historico-home, #btn-gerar-pdf-mov-historico-home').addClass('d-none');
        alternarBotoesPdfEventoHome(false);
        $('#filtros-consulta-mov-home').addClass('d-none');
        ocultarFiltrosConsultaManifestoHome();
        $('#titulo-consulta-home').text(consultaMesNfAtualHome.rotulo);
        $('#tabela-historico-home thead').html(
            '<tr>' +
                '<th style="padding: 8px; width: 5%; text-align: center;" title="Excluir">Excluir</th>' +
                '<th style="padding: 8px; width: 5%; text-align: center;" title="Editar">Editar</th>' +
                '<th style="padding: 8px; width: 11%;">Data de emissão</th>' +
                '<th style="padding: 8px; width: 18%;">Tomador</th>' +
                '<th style="padding: 8px; width: 12%;">Nº documento tomador</th>' +
                '<th style="padding: 8px; width: 14%;">Grupo econômico</th>' +
                '<th style="padding: 8px; width: 11%;">Número da NFS-e</th>' +
                '<th style="padding: 8px; width: 8%; text-align: right;" title="Crescimento da soma do tomador em relação ao mesmo mês do ano anterior">IDC</th>' +
                '<th style="padding: 8px; width: 10%; text-align: right;">Valor</th>' +
                '<th style="padding: 8px; width: 9%; text-align: right;" title="Total de desconto de avarias">Avarias</th>' +
                '<th style="padding: 8px; width: 9%; text-align: right;" title="Total de desconto de compras">Compras</th>' +
            '</tr>'
        );
        $('#tabela-historico-home tbody').html('<tr><td colspan="11" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Carregando tomadores do mês...</td></tr>');
        if (!$('#tabela-historico-home tfoot').length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
        }
        $('#tabela-historico-home tfoot').empty();

        $.ajax({
            url: routeNotasMesTransportadoraHome,
            type: 'GET',
            data: { ano: ano, mes: mes },
            success: function(response) {
                gruposEconomicosConsultaHome = response.grupos_economicos || [];
                prestadoresCadastroNfHome = response.prestadores || [];
                tomadoresCadastroNfHome = response.tomadores || [];
                if (!response.success || !response.dados || !response.dados.length) {
                    $('#tabela-historico-home tbody').html('<tr><td colspan="11" class="text-center text-muted py-4">Nenhuma nota fiscal encontrada neste mês.</td></tr>');
                    return;
                }
                var html = '';
                var totalMes = 0;
                var totalAvariasMes = 0;
                var totalComprasMes = 0;
                var excluiuLinha = false;
                var filtrosNf = filtrosConsultaNfHome();
                notasEdicaoConsultaHome = [];
                response.dados.forEach(function(item, idx) {
                    if (!notaPassaFiltroNfHome(item, filtrosNf)) {
                        excluiuLinha = true;
                        return;
                    }
                    var idc = formatarIdcHome(item.idc);
                    var idTomador = item.id_nome_tomador ? String(item.id_nome_tomador) : '';
                    var avariasItem = descontoCampoNfHome(item, 'desconto_avarias');
                    var comprasItem = descontoCampoNfHome(item, 'desconto_compras');
                    totalMes += parseFloat(item.valor || 0);
                    totalAvariasMes += avariasItem;
                    totalComprasMes += comprasItem;
                    notasEdicaoConsultaHome[idx] = item.notas || [];
                    html += '<tr data-id-nome-tomador="' + escapeAttrHome(idTomador) + '" data-indice-notas="' + idx + '">' +
                        '<td style="padding: 6px 4px; text-align: center;">' +
                            '<button type="button" class="btn btn-link btn-sm p-0 btn-excluir-nota-fiscal-nf" title="Excluir esta nota fiscal"' +
                                ' data-indice-notas="' + idx + '"' +
                                ' data-nome="' + escapeAttrHome(item.nome_tomador || '') + '"' +
                                ' data-nfse="' + escapeAttrHome(item.numero_nfse || '') + '"' +
                                ' style="color:#d9534f;"><i class="fas fa-trash"></i></button>' +
                        '</td>' +
                        '<td style="padding: 6px 4px; text-align: center;">' +
                            '<button type="button" class="btn btn-link btn-sm p-0 btn-editar-nota-historico-nf" title="Editar nota fiscal"' +
                                ' data-indice-notas="' + idx + '"' +
                                ' style="color:#f0ad4e;"><i class="fas fa-pencil-alt"></i></button>' +
                        '</td>' +
                        '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.data_emissao || '').html() + '</td>' +
                        '<td style="padding: 6px 8px;">' + $('<div>').text(item.nome_tomador || '').html() + '</td>' +
                        '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.numero_documento_tomador || '').html() + '</td>' +
                        '<td style="padding: 6px 8px;">' + $('<div>').text(item.grupo_economico || '').html() + '</td>' +
                        '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.numero_nfse || '').html() + '</td>' +
                        '<td style="padding: 6px 8px; text-align: right; white-space: nowrap; color: ' + idc.cor + ';" title="Crescimento da soma do tomador em relação ao mesmo mês do ano anterior">' + idc.texto + '</td>' +
                        '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(item.valor) + '</td>' +
                        '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(avariasItem) + '</td>' +
                        '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(comprasItem) + '</td>' +
                    '</tr>';
                });
                if (!html) {
                    $('#tabela-historico-home tbody').html('<tr><td colspan="11" class="text-center text-muted py-4">Nenhuma nota fiscal encontrada neste mês.</td></tr>');
                    return;
                }
                var idcTotal = formatarIdcHome(excluiuLinha ? null : response.idc);
                var totalExibir = Math.round(totalMes * 100) / 100;
                var avariasExibir = Math.round(totalAvariasMes * 100) / 100;
                var comprasExibir = Math.round(totalComprasMes * 100) / 100;
                var linhaTotal = '<tr class="linha-total-geral-home">' +
                        '<td colspan="7" style="padding: 8px;">Total</td>' +
                        '<td style="padding: 8px; text-align: right; white-space: nowrap; color: ' + idcTotal.cor + ';">' + idcTotal.texto + '</td>' +
                        '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(totalExibir) + '</td>' +
                        '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(avariasExibir) + '</td>' +
                        '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(comprasExibir) + '</td>' +
                    '</tr>';
                $('#tabela-historico-home tbody').html(linhaTotal + html);
                $('#tabela-historico-home tfoot').empty();
            },
            error: function() {
                $('#tabela-historico-home tbody').html('<tr><td colspan="11" class="text-center text-danger py-4">Erro ao carregar os tomadores do mês.</td></tr>');
            }
        });
    }

    function urlNomeTomadorHome(rota, id) {
        return String(rota || '').replace('__ID__', encodeURIComponent(id));
    }

    function tokenCsrfHome() {
        return $('meta[name="csrf-token"]').attr('content') || csrfTokenHome || '';
    }

    function escapeAttrHome(valor) {
        return String(valor == null ? '' : valor)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function notasDoIndiceConsultaHome(indice) {
        var lista = notasEdicaoConsultaHome[indice];
        return Array.isArray(lista) ? lista : [];
    }

    function rotuloNotaHistoricoHome(nota, ordem) {
        var nfse = String((nota && nota.numero_nfse) || '').trim();
        var data = String((nota && nota.data_emissao) || '').trim();
        var partes = [];
        partes.push(nfse ? ('NFS-e ' + nfse) : ('Nota ' + ordem));
        if (data) {
            partes.push(data);
        }
        return partes.join(' — ');
    }

    function preencherSelectGrupoEconomicoHome(valorAtual) {
        preencherSelectGrupoEconomicoEm($('#edit-nf-historico-grupo-economico'), valorAtual);
    }

    function preencherSelectGrupoEconomicoEm($sel, valorAtual) {
        var atual = String(valorAtual || '').trim();
        var vistos = {};
        $sel.empty();
        $sel.append($('<option></option>').val('').text('Selecione...'));
        (gruposEconomicosConsultaHome || []).forEach(function(grupo) {
            var texto = String(grupo || '').trim();
            var chave = texto.toUpperCase();
            if (!texto || vistos[chave]) {
                return;
            }
            vistos[chave] = true;
            $sel.append($('<option></option>').val(texto).text(texto));
        });
        if (atual && !vistos[atual.toUpperCase()]) {
            $sel.append($('<option></option>').val(atual).text(atual));
        }
        $sel.val(atual);
    }

    function preencherFormNotaHistoricoHome(nota) {
        nota = nota || {};
        $('#edit-nf-historico-id').val(nota.id || '');
        $('#edit-nf-historico-pk').val(nota.id || '');
        $('#edit-nf-historico-numero-documento').val(nota.numero_documento || '');
        $('#edit-nf-historico-nome-prestador').val(nota.nome_prestador || '');
        $('#edit-nf-historico-nome-tomador').val(nota.nome_tomador || '');
        $('#edit-nf-historico-documento-tomador').val(nota.numero_documento_tomador || '');
        preencherSelectGrupoEconomicoHome(nota.grupo_economico || '');
        $('#edit-nf-historico-numero-nfse').val(nota.numero_nfse || '');
        $('#edit-nf-historico-data-emissao').val(dataEmissaoParaInputDateHome(nota.data_emissao || ''));
        $('#edit-nf-historico-valor').val(valorParaMascaraMoedaNfse(nota.valor_total_nfse || ''));
        $('#edit-nf-historico-desconto-inadimplencia').val(valorParaMascaraMoedaNfse(nota.desconto_inadimplencia || ''));
        $('#edit-nf-historico-desconto-avarias').val(valorParaMascaraMoedaNfse(nota.desconto_avarias || ''));
        $('#edit-nf-historico-desconto-compras').val(valorParaMascaraMoedaNfse(nota.desconto_compras || ''));
        $('#edit-nf-historico-descricao').val(nota.descricao || '');
        $('#edit-nf-historico-created-at').val(nota.created_at || '');
        $('#edit-nf-historico-updated-at').val(nota.updated_at || '');
        $('#edit-nf-historico-permitir-edicao').prop('checked', false);
        aplicarEdicaoCamposBloqueadosNotaHome();
    }

    function camposBloqueadosEdicaoNotaHome() {
        return [
            '#edit-nf-historico-numero-nfse',
            '#edit-nf-historico-numero-documento',
            '#edit-nf-historico-nome-prestador',
            '#edit-nf-historico-nome-tomador',
            '#edit-nf-historico-documento-tomador'
        ];
    }

    function aplicarEdicaoCamposBloqueadosNotaHome() {
        var permitir = $('#edit-nf-historico-permitir-edicao').is(':checked');
        camposBloqueadosEdicaoNotaHome().forEach(function(seletor) {
            definirCampoSomenteLeituraPopupNfHome($(seletor), !permitir);
        });
    }

    function abrirEdicaoNotaHistoricoHome(notas) {
        notas = Array.isArray(notas) ? notas.filter(function(item) { return item && item.id; }) : [];
        if (!notas.length) {
            alert('Nenhuma nota fiscal encontrada para editar.');
            return;
        }
        var $select = $('#select-nota-historico-home');
        $select.empty();
        notas.forEach(function(nota, idx) {
            $select.append($('<option></option>').val(String(nota.id)).text(rotuloNotaHistoricoHome(nota, idx + 1)));
        });
        $select.data('notas', notas);
        if (notas.length > 1) {
            $('#grupo-selecionar-nota-historico-home').removeClass('d-none');
        } else {
            $('#grupo-selecionar-nota-historico-home').addClass('d-none');
        }
        preencherFormNotaHistoricoHome(notas[0]);
        $('#modal-editar-nota-historico-home').modal('show');
    }

    function dataEmissaoParaInputDateHome(valor) {
        var texto = String(valor || '').trim();
        if (!texto) {
            return '';
        }
        var iso = texto.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (iso) {
            return iso[1] + '-' + iso[2] + '-' + iso[3];
        }
        var br = texto.match(/^(\d{2})\/(\d{2})\/(\d{4})/);
        if (br) {
            return br[3] + '-' + br[2] + '-' + br[1];
        }
        return '';
    }

    function dataEmissaoDoInputDateHome(valor) {
        var texto = String(valor || '').trim();
        if (!texto) {
            return '';
        }
        var iso = texto.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (iso) {
            return iso[3] + '/' + iso[2] + '/' + iso[1] + ' 00:00:00';
        }
        return texto;
    }

    function dataEmissaoPadraoConsultaHome() {
        var mes = parseInt(consultaMesNfAtualHome.mes, 10);
        var ano = consultaMesNfAtualHome.ano;
        if (!ano || !mes) {
            return '';
        }
        return String(ano) + '-' + String(mes).padStart(2, '0') + '-01';
    }

    function preencherSelectPrestadoresCadastroNfHome() {
        var $sel = $('#cad-nf-historico-nome-prestador');
        $sel.empty().append($('<option></option>').val('').text('Selecione...'));
        (prestadoresCadastroNfHome || []).forEach(function(item, idx) {
            var nome = String((item && item.nome_prestador) || '').trim();
            var doc = String((item && (item.numero_documento_prestador || item.numero_documento)) || '').trim();
            if (!nome && !doc) {
                return;
            }
            var valor = doc || ('nome:' + nome + ':' + idx);
            var rotulo = nome || doc;
            $sel.append(
                $('<option></option>')
                    .val(valor)
                    .attr('data-id', item && item.id ? item.id : '')
                    .attr('data-nome', nome)
                    .attr('data-documento', doc)
                    .text(rotulo)
            );
        });
    }

    function preencherSelectTomadoresCadastroNfHome() {
        var $sel = $('#cad-nf-historico-nome-tomador');
        $sel.empty().append($('<option></option>').val('').text('Selecione...'));
        (tomadoresCadastroNfHome || []).forEach(function(item, idx) {
            var nome = String((item && item.nome_tomador) || '').trim();
            var doc = String((item && item.numero_documento_tomador) || '').trim();
            var grupo = String((item && item.grupo_economico) || '').trim();
            if (!nome && !doc) {
                return;
            }
            var valor = doc || ('nome:' + nome + ':' + idx);
            var rotulo = nome || doc;
            $sel.append(
                $('<option></option>')
                    .val(valor)
                    .attr('data-id', item && item.id ? item.id : '')
                    .attr('data-nome', nome)
                    .attr('data-documento', doc)
                    .attr('data-grupo', grupo)
                    .text(rotulo)
            );
        });
    }

    function aplicarPrestadorSelecionadoCadastroNfHome() {
        var $opt = $('#cad-nf-historico-nome-prestador option:selected');
        $('#cad-nf-historico-numero-documento').val($opt.attr('data-documento') || '');
    }

    function aplicarTomadorSelecionadoCadastroNfHome() {
        var $opt = $('#cad-nf-historico-nome-tomador option:selected');
        $('#cad-nf-historico-documento-tomador').val($opt.attr('data-documento') || '');
        var grupo = $opt.attr('data-grupo') || '';
        if (grupo) {
            preencherSelectGrupoEconomicoEm($('#cad-nf-historico-grupo-economico'), grupo);
        }
    }

    function aplicarPrestadorSalvoNosFormulariosNfHome(dados, documento, nome) {
        var doc = (dados && (dados.numero_documento_prestador || dados.numero_documento)) || documento;
        var nomeSalvo = (dados && dados.nome_prestador) || nome;
        preencherSelectPrestadoresCadastroNfHome();
        selecionarOpcaoPorDocumentoNfHome($('#cad-nf-historico-nome-prestador'), doc, nomeSalvo);
        aplicarPrestadorSelecionadoCadastroNfHome();
        if ($('#modal-editar-nota-historico-home').hasClass('show')) {
            $('#edit-nf-historico-nome-prestador').val(nomeSalvo || '');
            $('#edit-nf-historico-numero-documento').val(doc || '');
        }
    }

    function aplicarTomadorSalvoNosFormulariosNfHome(dados, documento, nome, grupo) {
        var doc = (dados && dados.numero_documento_tomador) || documento;
        var nomeSalvo = (dados && dados.nome_tomador) || nome;
        var grupoSalvo = (dados && dados.grupo_economico) || grupo || '';
        preencherSelectTomadoresCadastroNfHome();
        if (grupoSalvo) {
            preencherSelectGrupoEconomicoEm($('#cad-nf-historico-grupo-economico'), grupoSalvo);
            if ($('#modal-editar-nota-historico-home').hasClass('show')) {
                preencherSelectGrupoEconomicoEm($('#edit-nf-historico-grupo-economico'), grupoSalvo);
            }
        }
        selecionarOpcaoPorDocumentoNfHome($('#cad-nf-historico-nome-tomador'), doc, nomeSalvo);
        var $opt = $('#cad-nf-historico-nome-tomador option:selected');
        if (grupoSalvo && !$opt.attr('data-grupo')) {
            $opt.attr('data-grupo', grupoSalvo);
        }
        aplicarTomadorSelecionadoCadastroNfHome();
        if ($('#modal-editar-nota-historico-home').hasClass('show')) {
            $('#edit-nf-historico-nome-tomador').val(nomeSalvo || '');
            $('#edit-nf-historico-documento-tomador').val(doc || '');
        }
    }

    var buscaDocumentoPrestadorNfTimerHome = null;
    var buscaDocumentoTomadorNfTimerHome = null;
    var nomePrestadorAutoPreenchidoNfHome = false;
    var nomeTomadorAutoPreenchidoNfHome = false;
    var dadosPrestadorEncontradoPopupNfHome = null;
    var dadosTomadorEncontradoPopupNfHome = null;

    function somenteDigitosDocumentoNfHome(valor) {
        return String(valor || '').replace(/\D+/g, '');
    }

    function formatarDocumentoCnpjCpfNfHome(valor) {
        var digitos = somenteDigitosDocumentoNfHome(valor).slice(0, 14);
        if (digitos.length <= 11) {
            return digitos
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        }
        return digitos
            .replace(/(\d{2})(\d)/, '$1.$2')
            .replace(/(\d{3})(\d)/, '$1.$2')
            .replace(/(\d{3})(\d)/, '$1/$2')
            .replace(/(\d{4})(\d{1,2})$/, '$1-$2');
    }

    function mensagemAjaxCadastroNfHome(xhr, padrao) {
        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : padrao;
        if (xhr.responseJSON && xhr.responseJSON.errors) {
            var erros = [];
            $.each(xhr.responseJSON.errors, function(_, lista) {
                erros = erros.concat(lista);
            });
            if (erros.length) {
                msg = erros.join('\n');
            }
        }
        return msg;
    }

    function abrirModalCadastroRapidoNfHome(seletor) {
        if (typeof window.abrirModalCadastroRapidoUi === 'function') {
            window.abrirModalCadastroRapidoUi(seletor);
            return;
        }
        $(seletor).modal('show');
    }

    function restaurarModalPaiCadastroNfHome() {
        if ($('#modal-cadastrar-nota-historico-home').hasClass('show')
            || $('#modal-editar-nota-historico-home').hasClass('show')
            || $('#modal-movimentacao-historico-home').hasClass('show')) {
            $('body').addClass('modal-open');
        }
    }

    function preencherDatalistGruposEconomicosTomadorNfHome() {
        var $lista = $('#datalist-grupos-economicos-tomador-nf');
        $lista.empty();
        (gruposEconomicosConsultaHome || []).forEach(function(grupo) {
            var texto = String(grupo || '').trim();
            if (texto) {
                $lista.append($('<option></option>').attr('value', texto));
            }
        });
    }

    function selecionarOpcaoPorDocumentoNfHome($sel, documento, nome) {
        var docDigitos = somenteDigitosDocumentoNfHome(documento);
        var encontrado = false;
        $sel.find('option').each(function() {
            var atual = somenteDigitosDocumentoNfHome($(this).attr('data-documento') || '');
            if (docDigitos && atual === docDigitos) {
                $sel.val($(this).val());
                encontrado = true;
                return false;
            }
        });
        if (!encontrado && (nome || documento)) {
            var valor = documento || ('nome:' + nome);
            $sel.append(
                $('<option></option>')
                    .val(valor)
                    .attr('data-nome', nome || '')
                    .attr('data-documento', documento || '')
                    .text(nome || documento)
            );
            $sel.val(valor);
        }
    }

    function popupPrestadorEmEdicaoNfHome() {
        return !!$('#popup-prestador-id').val() && $('#popup-prestador-permitir-edicao').is(':checked');
    }

    function popupTomadorEmEdicaoNfHome() {
        return !!$('#popup-tomador-id').val() && $('#popup-tomador-permitir-edicao').is(':checked');
    }

    function definirCampoSomenteLeituraPopupNfHome($campo, somenteLeitura) {
        $campo.prop('readonly', !!somenteLeitura).prop('tabindex', somenteLeitura ? -1 : 0);
    }

    function atualizarEstadoEdicaoPopupPrestadorNfHome() {
        var encontrado = !!$('#popup-prestador-id').val();
        var permitir = $('#popup-prestador-permitir-edicao').is(':checked');
        $('#grupo-editar-prestador-nf-home').toggleClass('d-none', !encontrado);
        if (!encontrado) {
            $('#popup-prestador-permitir-edicao').prop('checked', false);
            definirCampoSomenteLeituraPopupNfHome($('#popup-prestador-numero-documento'), false);
            definirCampoSomenteLeituraPopupNfHome($('#popup-prestador-nome'), false);
            $('#modal-novo-prestador-nf-home-titulo').html('<i class="fas fa-plus me-1"></i>Novo cadastro de prestador');
            $('#btn-salvar-novo-prestador-nf-home').html('<i class="fas fa-save me-1"></i>Salvar');
            return;
        }
        definirCampoSomenteLeituraPopupNfHome($('#popup-prestador-numero-documento'), encontrado && !permitir);
        definirCampoSomenteLeituraPopupNfHome($('#popup-prestador-nome'), encontrado && !permitir);
        if (permitir) {
            $('#modal-novo-prestador-nf-home-titulo').html('<i class="fas fa-pencil-alt me-1"></i>Editar cadastro de prestador');
            $('#btn-salvar-novo-prestador-nf-home').html('<i class="fas fa-save me-1"></i>Salvar alterações');
            $('#popup-prestador-status').removeClass('text-muted text-success').addClass('text-info')
                .text('Edição liberada. Altere os campos e salve.');
            return;
        }
        $('#modal-novo-prestador-nf-home-titulo').html('<i class="fas fa-id-card me-1"></i>Cadastro de prestador encontrado');
        $('#btn-salvar-novo-prestador-nf-home').html('<i class="fas fa-check me-1"></i>Usar este cadastro');
        $('#popup-prestador-status').removeClass('text-muted text-success').addClass('text-info')
            .text('Cadastro encontrado. Marque a opção para editar todos os dados.');
    }

    function atualizarEstadoEdicaoPopupTomadorNfHome() {
        var encontrado = !!$('#popup-tomador-id').val();
        var permitir = $('#popup-tomador-permitir-edicao').is(':checked');
        $('#grupo-editar-tomador-nf-home').toggleClass('d-none', !encontrado);
        if (!encontrado) {
            $('#popup-tomador-permitir-edicao').prop('checked', false);
            definirCampoSomenteLeituraPopupNfHome($('#popup-tomador-numero-documento'), false);
            definirCampoSomenteLeituraPopupNfHome($('#popup-tomador-nome'), false);
            definirCampoSomenteLeituraPopupNfHome($('#popup-tomador-sigla'), false);
            definirCampoSomenteLeituraPopupNfHome($('#popup-tomador-grupo-economico'), false);
            $('#modal-novo-tomador-nf-home-titulo').html('<i class="fas fa-plus me-1"></i>Novo cadastro de tomador');
            $('#btn-salvar-novo-tomador-nf-home').html('<i class="fas fa-save me-1"></i>Salvar');
            return;
        }
        definirCampoSomenteLeituraPopupNfHome($('#popup-tomador-numero-documento'), encontrado && !permitir);
        definirCampoSomenteLeituraPopupNfHome($('#popup-tomador-nome'), encontrado && !permitir);
        definirCampoSomenteLeituraPopupNfHome($('#popup-tomador-sigla'), encontrado && !permitir);
        definirCampoSomenteLeituraPopupNfHome($('#popup-tomador-grupo-economico'), encontrado && !permitir);
        if (permitir) {
            $('#modal-novo-tomador-nf-home-titulo').html('<i class="fas fa-pencil-alt me-1"></i>Editar cadastro de tomador');
            $('#btn-salvar-novo-tomador-nf-home').html('<i class="fas fa-save me-1"></i>Salvar alterações');
            $('#popup-tomador-status').removeClass('text-muted text-success').addClass('text-info')
                .text('Edição liberada. Altere os campos e salve.');
            return;
        }
        $('#modal-novo-tomador-nf-home-titulo').html('<i class="fas fa-id-card me-1"></i>Cadastro de tomador encontrado');
        $('#btn-salvar-novo-tomador-nf-home').html('<i class="fas fa-check me-1"></i>Usar este cadastro');
        $('#popup-tomador-status').removeClass('text-muted text-success').addClass('text-info')
            .text('Cadastro encontrado. Marque a opção para editar todos os dados.');
    }

    function restaurarDadosPrestadorEncontradoPopupNfHome() {
        var dados = dadosPrestadorEncontradoPopupNfHome;
        if (!dados) {
            return;
        }
        $('#popup-prestador-id').val(dados.id || '');
        $('#popup-prestador-numero-documento').val(formatarDocumentoCnpjCpfNfHome(dados.numero_documento_prestador || dados.numero_documento || ''));
        $('#popup-prestador-nome').val(dados.nome_prestador || '');
        nomePrestadorAutoPreenchidoNfHome = true;
    }

    function restaurarDadosTomadorEncontradoPopupNfHome() {
        var dados = dadosTomadorEncontradoPopupNfHome;
        if (!dados) {
            return;
        }
        $('#popup-tomador-id').val(dados.id || '');
        $('#popup-tomador-numero-documento').val(formatarDocumentoCnpjCpfNfHome(dados.numero_documento_tomador || ''));
        $('#popup-tomador-nome').val(dados.nome_tomador || '');
        $('#popup-tomador-sigla').val(dados.sigla || '');
        $('#popup-tomador-grupo-economico').val(dados.grupo_economico || '');
        nomeTomadorAutoPreenchidoNfHome = true;
    }

    function aplicarStatusCadastroPopupNfHome($status, encontrado) {
        if (encontrado) {
            $status.removeClass('text-muted text-success').addClass('text-info')
                .text('Cadastro encontrado. Marque a opção para editar todos os dados.');
            return;
        }
        $status.removeClass('text-muted text-info').addClass('text-success')
            .text('Nenhum cadastro com este documento. Ao salvar, um novo registro será criado.');
    }

    function aplicarDadosPrestadorPopupNfHome(dados, encontrado) {
        if (encontrado && dados) {
            dadosPrestadorEncontradoPopupNfHome = dados;
            $('#popup-prestador-id').val(dados.id || '');
            $('#popup-prestador-numero-documento').val(formatarDocumentoCnpjCpfNfHome(dados.numero_documento_prestador || dados.numero_documento || $('#popup-prestador-numero-documento').val()));
            $('#popup-prestador-nome').val(dados.nome_prestador || '');
            nomePrestadorAutoPreenchidoNfHome = true;
            $('#popup-prestador-permitir-edicao').prop('checked', false);
        } else {
            dadosPrestadorEncontradoPopupNfHome = null;
            $('#popup-prestador-id').val('');
            if (nomePrestadorAutoPreenchidoNfHome) {
                $('#popup-prestador-nome').val('');
                nomePrestadorAutoPreenchidoNfHome = false;
            }
            $('#popup-prestador-permitir-edicao').prop('checked', false);
        }
        aplicarStatusCadastroPopupNfHome($('#popup-prestador-status'), encontrado);
        atualizarEstadoEdicaoPopupPrestadorNfHome();
    }

    function aplicarDadosTomadorPopupNfHome(dados, encontrado) {
        if (encontrado && dados) {
            dadosTomadorEncontradoPopupNfHome = dados;
            $('#popup-tomador-id').val(dados.id || '');
            $('#popup-tomador-numero-documento').val(formatarDocumentoCnpjCpfNfHome(dados.numero_documento_tomador || $('#popup-tomador-numero-documento').val()));
            $('#popup-tomador-nome').val(dados.nome_tomador || '');
            $('#popup-tomador-sigla').val(dados.sigla || '');
            $('#popup-tomador-grupo-economico').val(dados.grupo_economico || '');
            nomeTomadorAutoPreenchidoNfHome = true;
            $('#popup-tomador-permitir-edicao').prop('checked', false);
        } else {
            dadosTomadorEncontradoPopupNfHome = null;
            $('#popup-tomador-id').val('');
            if (nomeTomadorAutoPreenchidoNfHome) {
                $('#popup-tomador-nome').val('');
                $('#popup-tomador-sigla').val('');
                $('#popup-tomador-grupo-economico').val('');
                nomeTomadorAutoPreenchidoNfHome = false;
            }
            $('#popup-tomador-permitir-edicao').prop('checked', false);
        }
        aplicarStatusCadastroPopupNfHome($('#popup-tomador-status'), encontrado);
        atualizarEstadoEdicaoPopupTomadorNfHome();
    }

    function buscarPrestadorPorDocumentoLocalNfHome(documento) {
        var doc = somenteDigitosDocumentoNfHome(documento);
        if (!doc) {
            return null;
        }
        var achado = null;
        (prestadoresCadastroNfHome || []).some(function(item) {
            var atual = somenteDigitosDocumentoNfHome(item && (item.numero_documento_prestador || item.numero_documento));
            if (atual === doc) {
                achado = item;
                return true;
            }
            return false;
        });
        return achado;
    }

    function buscarTomadorPorDocumentoLocalNfHome(documento) {
        var doc = somenteDigitosDocumentoNfHome(documento);
        if (!doc) {
            return null;
        }
        var achado = null;
        (tomadoresCadastroNfHome || []).some(function(item) {
            var atual = somenteDigitosDocumentoNfHome(item && item.numero_documento_tomador);
            if (atual === doc) {
                achado = item;
                return true;
            }
            return false;
        });
        return achado;
    }

    function documentoCadastroCompletoNfHome(doc) {
        return doc.length === 11 || doc.length === 14;
    }

    function buscarPrestadorPorDocumentoNfHome(documento, forcarServidor) {
        if (popupPrestadorEmEdicaoNfHome()) {
            return;
        }
        var doc = somenteDigitosDocumentoNfHome(documento);
        if (!doc) {
            dadosPrestadorEncontradoPopupNfHome = null;
            $('#popup-prestador-id').val('');
            $('#popup-prestador-permitir-edicao').prop('checked', false);
            $('#popup-prestador-status').removeClass('text-info text-success').addClass('text-muted').text('');
            atualizarEstadoEdicaoPopupPrestadorNfHome();
            return;
        }
        var local = buscarPrestadorPorDocumentoLocalNfHome(doc);
        if (local) {
            aplicarDadosPrestadorPopupNfHome(local, true);
            if (!forcarServidor) {
                return;
            }
        } else if (!documentoCadastroCompletoNfHome(doc) && !forcarServidor) {
            dadosPrestadorEncontradoPopupNfHome = null;
            $('#popup-prestador-id').val('');
            $('#popup-prestador-permitir-edicao').prop('checked', false);
            $('#popup-prestador-status').removeClass('text-info text-success').addClass('text-muted')
                .text('Digite o CNPJ completo para verificar se já existe cadastro.');
            atualizarEstadoEdicaoPopupPrestadorNfHome();
            return;
        }
        if (!routeBuscarNomePrestadorHome) {
            if (!local) {
                aplicarDadosPrestadorPopupNfHome(null, false);
            }
            return;
        }
        $.ajax({
            url: routeBuscarNomePrestadorHome,
            type: 'GET',
            data: { numero_documento: doc },
            success: function(response) {
                if (popupPrestadorEmEdicaoNfHome()) {
                    return;
                }
                aplicarDadosPrestadorPopupNfHome(response.dados || null, !!(response && response.encontrado));
            }
        });
    }

    function buscarTomadorPorDocumentoNfHome(documento, forcarServidor) {
        if (popupTomadorEmEdicaoNfHome()) {
            return;
        }
        var doc = somenteDigitosDocumentoNfHome(documento);
        if (!doc) {
            dadosTomadorEncontradoPopupNfHome = null;
            $('#popup-tomador-id').val('');
            $('#popup-tomador-permitir-edicao').prop('checked', false);
            $('#popup-tomador-status').removeClass('text-info text-success').addClass('text-muted').text('');
            atualizarEstadoEdicaoPopupTomadorNfHome();
            return;
        }
        var local = buscarTomadorPorDocumentoLocalNfHome(doc);
        if (local) {
            aplicarDadosTomadorPopupNfHome(local, true);
            if (!forcarServidor) {
                return;
            }
        } else if (!documentoCadastroCompletoNfHome(doc) && !forcarServidor) {
            dadosTomadorEncontradoPopupNfHome = null;
            $('#popup-tomador-id').val('');
            $('#popup-tomador-permitir-edicao').prop('checked', false);
            $('#popup-tomador-status').removeClass('text-info text-success').addClass('text-muted')
                .text('Digite o CNPJ completo para verificar se já existe cadastro.');
            atualizarEstadoEdicaoPopupTomadorNfHome();
            return;
        }
        if (!routeBuscarNomeTomadorPopupHome) {
            if (!local) {
                aplicarDadosTomadorPopupNfHome(null, false);
            }
            return;
        }
        $.ajax({
            url: routeBuscarNomeTomadorPopupHome,
            type: 'GET',
            data: { numero_documento: doc },
            success: function(response) {
                if (popupTomadorEmEdicaoNfHome()) {
                    return;
                }
                aplicarDadosTomadorPopupNfHome(response.dados || null, !!(response && response.encontrado));
            }
        });
    }

    function abrirPopupNovoPrestadorNfHome(documentoInicial) {
        nomePrestadorAutoPreenchidoNfHome = false;
        dadosPrestadorEncontradoPopupNfHome = null;
        $('#popup-prestador-id').val('');
        $('#popup-prestador-permitir-edicao').prop('checked', false);
        $('#popup-prestador-numero-documento').val(documentoInicial ? formatarDocumentoCnpjCpfNfHome(documentoInicial) : '');
        $('#popup-prestador-nome').val('');
        $('#popup-prestador-status').removeClass('text-info text-success').addClass('text-muted').text('Digite o CNPJ para verificar se já existe cadastro.');
        atualizarEstadoEdicaoPopupPrestadorNfHome();
        abrirModalCadastroRapidoNfHome('#modal-novo-prestador-nf-home');
        setTimeout(function() {
            if (documentoInicial) {
                buscarPrestadorPorDocumentoNfHome($('#popup-prestador-numero-documento').val(), true);
            } else {
                $('#popup-prestador-numero-documento').trigger('focus');
            }
        }, 200);
    }

    function abrirPopupNovoTomadorNfHome(documentoInicial) {
        nomeTomadorAutoPreenchidoNfHome = false;
        dadosTomadorEncontradoPopupNfHome = null;
        $('#popup-tomador-id').val('');
        $('#popup-tomador-permitir-edicao').prop('checked', false);
        $('#popup-tomador-numero-documento').val(documentoInicial ? formatarDocumentoCnpjCpfNfHome(documentoInicial) : '');
        $('#popup-tomador-nome').val('');
        $('#popup-tomador-sigla').val('');
        $('#popup-tomador-grupo-economico').val('');
        preencherDatalistGruposEconomicosTomadorNfHome();
        $('#popup-tomador-status').removeClass('text-info text-success').addClass('text-muted').text('Digite o CNPJ para verificar se já existe cadastro.');
        atualizarEstadoEdicaoPopupTomadorNfHome();
        abrirModalCadastroRapidoNfHome('#modal-novo-tomador-nf-home');
        setTimeout(function() {
            if (documentoInicial) {
                buscarTomadorPorDocumentoNfHome($('#popup-tomador-numero-documento').val(), true);
            } else {
                $('#popup-tomador-numero-documento').trigger('focus');
            }
        }, 200);
    }

    function abrirCadastroNotaHistoricoHome() {
        $('#cad-nf-historico-numero-nfse').val('');
        $('#cad-nf-historico-numero-documento').val('');
        $('#cad-nf-historico-documento-tomador').val('');
        $('#cad-nf-historico-valor').val('');
        $('#cad-nf-historico-desconto-inadimplencia').val('');
        $('#cad-nf-historico-desconto-avarias').val('');
        $('#cad-nf-historico-desconto-compras').val('');
        $('#cad-nf-historico-descricao').val('');
        $('#cad-nf-historico-data-emissao').val(dataEmissaoPadraoConsultaHome());
        preencherSelectPrestadoresCadastroNfHome();
        preencherSelectTomadoresCadastroNfHome();
        preencherSelectGrupoEconomicoEm($('#cad-nf-historico-grupo-economico'), '');
        $('#modal-cadastrar-nota-historico-home').modal('show');
    }

    function bindExpandirContaHome() {
        $('#tabela-historico-home').off('click', '.linha-empresa-resumo').on('click', '.linha-empresa-resumo', function () {
            var empresaId = $(this).data('empresa-id');
            var $detalhes = $('#tabela-historico-home .linha-empresa-detalhe[data-empresa-id="' + empresaId + '"]');
            var $icone = $(this).find('.icone-expandir');
            var expandido = $(this).hasClass('expandido');

            if (expandido) {
                $detalhes.addClass('d-none');
                $(this).removeClass('expandido');
                $icone.removeClass('fa-chevron-down').addClass('fa-chevron-right');
            } else {
                $detalhes.removeClass('d-none');
                $(this).addClass('expandido');
                $icone.removeClass('fa-chevron-right').addClass('fa-chevron-down');
            }
        });
    }

    function restaurarConsultaContaHome(forcarOriginal) {
        contextoHome.nivel = 'conta';
        contextoHome.telefoneFiltro = null;
        definirCabecalhoHome('conta');
        $('#tabela-historico-home tbody').html(htmlOriginalHome.tbody);
        $('#tabela-historico-home tfoot').html(htmlOriginalHome.tfoot);
        $('#barra-voltar-consulta-home').addClass('d-none');
        $('#titulo-consulta-home').text('');
        $('#btn-voltar-consulta-home').html('<i class="fas fa-arrow-left me-1"></i> Voltar ao agrupamento por conta');
        $('#btn-cadastrar-nota-historico-home').addClass('d-none');
        $('#btn-cadastrar-mov-historico-home, #btn-gerar-pdf-mov-historico-home').addClass('d-none');
        alternarBotoesPdfEventoHome(false);
        $('#filtros-consulta-mov-home').addClass('d-none');
        ocultarFiltrosConsultaManifestoHome();
        ocultarFiltrosConsultaNfHome();
        eventosConsultaTelefoneHome = [];
        filtroConsultaEventoHome = null;
        bindExpandirContaHome();
    }

    function voltarConsultaHome() {
        if (isGestaoTransportesHome) {
            if (consultaTransportesHome === 'movimentacao') {
                recarregarAgrupamentoMovHome();
                return;
            }
            if (consultaTransportesHome === 'manifestos') {
                recarregarAgrupamentoManHome();
                return;
            }
            recarregarAgrupamentoNfHome();
            return;
        }
        if (contextoHome.nivel === 'evento' && contextoHome.telefoneFiltro) {
            carregarConsultaTelefoneHome(contextoHome.telefoneFiltro);
            return;
        }
        restaurarConsultaContaHome(true);
    }

    function carregarConsultaTelefoneHome(filtro) {
        contextoHome.nivel = 'telefone';
        contextoHome.telefoneFiltro = filtro;
        definirCabecalhoHome('telefone');
        $('#barra-voltar-consulta-home').removeClass('d-none');
        $('#btn-voltar-consulta-home').html('<i class="fas fa-arrow-left me-1"></i> Voltar ao agrupamento por conta');
        $('#btn-cadastrar-nota-historico-home').addClass('d-none');
        alternarBotoesPdfEventoHome(false);
        eventosConsultaTelefoneHome = [];
        filtroConsultaEventoHome = null;

        var filtrosExtra = obterFiltrosHistoricoHome();
        var tituloPartes = [];
        if (filtro.empresa || filtro.operadora || filtro.data_vencimento) {
            tituloPartes.push((filtro.empresa || '') + ' · ' + (filtro.operadora || '') + ' · ' + formatarDataHome(filtro.data_vencimento));
        }
        if (filtrosExtra.posicoes && filtrosExtra.posicoes.length) {
            tituloPartes.push('Posição: ' + filtrosExtra.posicoes.join(', '));
        }
        if (filtrosExtra.telefones && filtrosExtra.telefones.length) {
            tituloPartes.push('Telefone: ' + filtrosExtra.telefones.join(', '));
        }
        $('#titulo-consulta-home').text(tituloPartes.join(' · ') || 'Telefones filtrados');
        $('#tabela-historico-home tbody').html('<tr><td colspan="8" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Carregando telefones...</td></tr>');
        $('#tabela-historico-home tfoot').empty();
        atualizarOpcoesTelefoneHistoricoHome(filtro);

        $.ajax({
            url: '{{ route("home.historico-telefone") }}',
            type: 'GET',
            data: {
                id_empresa: filtro.id_empresa || '',
                id_operadora: filtro.id_operadora || '',
                data_vencimento: filtro.data_vencimento || '',
                telefones: filtrosExtra.telefones || [],
                posicoes: filtrosExtra.posicoes || []
            },
            traditional: true,
            success: function(response) {
                if (response.success && response.dados) {
                    renderizarConsultaTelefoneHome(response.dados);
                } else {
                    $('#tabela-historico-home tbody').html('<tr><td colspan="8" class="text-center text-muted py-4">Nenhum telefone encontrado.</td></tr>');
                }
            },
            error: function() {
                $('#tabela-historico-home tbody').html('<tr><td colspan="8" class="text-center text-danger py-4">Erro ao carregar o agrupamento por telefone.</td></tr>');
            }
        });
    }

    function renderizarConsultaTelefoneHome(dados) {
        var $tbody = $('#tabela-historico-home tbody');
        var $tfoot = $('#tabela-historico-home tfoot');
        if (!$tfoot.length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
            $tfoot = $('#tabela-historico-home tfoot');
        }
        $tbody.empty();
        $tfoot.empty();

        if (!dados || dados.length === 0) {
            $tbody.html('<tr><td colspan="8" class="text-center text-muted py-4">Nenhum telefone encontrado.</td></tr>');
            return;
        }

        var grupos = {};
        var ordem = [];
        var totalOper = 0, totalEmpr = 0, totalReceita = 0;

        dados.forEach(function(item) {
            var empresaId = item.id_empresa || 0;
            var chave = empresaId + '|' + (item.empresa || 'N/A');
            if (!grupos[chave]) {
                grupos[chave] = { id_empresa: empresaId, empresa: item.empresa || 'N/A', valor_total: 0, valor_empresa_total: 0, receita: 0, detalhes: [] };
                ordem.push(chave);
            }
            grupos[chave].valor_total += parseFloat(item.valor_total || 0);
            grupos[chave].valor_empresa_total += parseFloat(item.valor_empresa_total || 0);
            grupos[chave].receita += parseFloat(item.receita || 0);
            grupos[chave].detalhes.push(item);
            totalOper += parseFloat(item.valor_total || 0);
            totalEmpr += parseFloat(item.valor_empresa_total || 0);
            totalReceita += parseFloat(item.receita || 0);
        });

        ordem.sort(function(a, b) { return grupos[a].empresa.localeCompare(grupos[b].empresa, 'pt-BR'); });

        ordem.forEach(function(chave) {
            var grupo = grupos[chave];
            $tbody.append(
                '<tr class="linha-empresa-resumo-tel-home" data-empresa-id="' + grupo.id_empresa + '" style="cursor:pointer;font-weight:600;background:rgba(255,255,255,0.06);">' +
                    '<td style="padding:8px;" colspan="5"><i class="fas fa-chevron-down me-2 icone-expandir-tel-home"></i>' + grupo.empresa + ' <small class="text-muted ml-2">(subtotal)</small></td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(grupo.valor_total) + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(grupo.valor_empresa_total) + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(grupo.receita) + '</td>' +
                '</tr>'
            );
            grupo.detalhes.forEach(function(item) {
                var vencimentoIso = item.data_vencimento || '';
                $tbody.append(
                    '<tr class="linha-empresa-detalhe-tel-home" data-empresa-id="' + grupo.id_empresa + '" style="background:rgba(255,255,255,0.02);">' +
                        '<td style="padding:6px 8px 6px 28px;color:#9fb3c8;">' + (item.empresa || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' + (item.operadora || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' + formatarDataHome(vencimentoIso) + '</td>' +
                        '<td style="padding:6px 8px;">' + (item.conta || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' +
                            '<a href="#" class="telefone-consulta-home" ' +
                                'data-id-empresa="' + (item.id_empresa || '') + '" ' +
                                'data-id-operadora="' + (item.id_operadora || '') + '" ' +
                                'data-id-conta="' + (item.id_conta || '') + '" ' +
                                'data-vencimento="' + String(vencimentoIso).substring(0, 10) + '" ' +
                                'data-telefone="' + String(item.telefone || '').replace(/"/g, '&quot;') + '" ' +
                                'data-empresa="' + String(item.empresa || '').replace(/"/g, '&quot;') + '" ' +
                                'data-operadora="' + String(item.operadora || '').replace(/"/g, '&quot;') + '" ' +
                                'data-conta="' + String(item.conta || '').replace(/"/g, '&quot;') + '" ' +
                                'style="color:#7eb6ff;text-decoration:underline;cursor:pointer;" title="Ver eventos do telefone">' +
                                (item.telefone || '-') +
                            '</a>' +
                        '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHome(item.valor_total) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHome(item.valor_empresa_total) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHome(item.receita) + '</td>' +
                    '</tr>'
                );
            });
        });

        $tfoot.html(
            '<tr style="font-weight:700;background:rgba(255,255,255,0.08);">' +
                '<td colspan="5" style="padding:8px;">Total Geral</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(totalOper) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(totalEmpr) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(totalReceita) + '</td>' +
            '</tr>'
        );

        $('#tabela-historico-home').off('click', '.linha-empresa-resumo-tel-home').on('click', '.linha-empresa-resumo-tel-home', function() {
            var empresaId = $(this).data('empresa-id');
            var $detalhes = $('#tabela-historico-home .linha-empresa-detalhe-tel-home[data-empresa-id="' + empresaId + '"]');
            var $icone = $(this).find('.icone-expandir-tel-home');
            var recolhido = $(this).hasClass('recolhido');
            if (recolhido) {
                $detalhes.removeClass('d-none');
                $(this).removeClass('recolhido');
                $icone.removeClass('fa-chevron-right').addClass('fa-chevron-down');
            } else {
                $detalhes.addClass('d-none');
                $(this).addClass('recolhido');
                $icone.removeClass('fa-chevron-down').addClass('fa-chevron-right');
            }
        });
    }

    function carregarConsultaEventoHome(filtro) {
        contextoHome.nivel = 'evento';
        filtroConsultaEventoHome = filtro || {};
        eventosConsultaTelefoneHome = [];
        definirCabecalhoHome('evento');
        $('#barra-voltar-consulta-home').removeClass('d-none');
        $('#btn-voltar-consulta-home').html('<i class="fas fa-arrow-left me-1"></i> Voltar ao agrupamento por telefone');
        $('#btn-cadastrar-nota-historico-home').addClass('d-none');
        $('#btn-gerar-pdf-mov-historico-home').addClass('d-none');
        alternarBotoesPdfEventoHome(true);
        $('#titulo-consulta-home').text((filtro.conta || '') + ' · ' + (filtro.telefone || '') + ' · ' + formatarDataHome(filtro.data_vencimento));
        $('#tabela-historico-home tbody').html('<tr><td colspan="10" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Carregando eventos...</td></tr>');
        $('#tabela-historico-home tfoot').empty();

        var filtrosExtra = obterFiltrosHistoricoHome();
        // Eventos do telefone clicado (ou do filtro se for busca direta);
        // posição marcada restringe os eventos; filtro de telefone só quando a busca veio sem telefone no contexto
        var dataEvento = {
            id_empresa: filtro.id_empresa || '',
            id_operadora: filtro.id_operadora || '',
            id_conta: filtro.id_conta || '',
            data_vencimento: filtro.data_vencimento || '',
            posicoes: filtrosExtra.posicoes
        };
        if (filtro.telefone) {
            dataEvento.telefone = filtro.telefone;
        } else if (filtrosExtra.telefones && filtrosExtra.telefones.length) {
            dataEvento.telefones = filtrosExtra.telefones;
            if (filtrosExtra.telefones.length === 1) {
                dataEvento.telefone = filtrosExtra.telefones[0];
            }
        }

        $.ajax({
            url: '{{ route("home.historico-evento") }}',
            type: 'GET',
            data: dataEvento,
            traditional: true,
            success: function(response) {
                if (response.success && response.dados) {
                    eventosConsultaTelefoneHome = response.dados || [];
                    renderizarConsultaEventoHome(eventosConsultaTelefoneHome);
                } else {
                    eventosConsultaTelefoneHome = [];
                    $('#tabela-historico-home tbody').html('<tr><td colspan="10" class="text-center text-muted py-4">Nenhum evento encontrado.</td></tr>');
                }
            },
            error: function() {
                eventosConsultaTelefoneHome = [];
                $('#tabela-historico-home tbody').html('<tr><td colspan="10" class="text-center text-danger py-4">Erro ao carregar os eventos.</td></tr>');
            }
        });
    }

    function formatarDataEventoHome(data) {
        if (!data) return 'N/A';
        var texto = String(data).trim();
        if (/^\d{4}-\d{2}-\d{2}/.test(texto)) {
            return formatarDataHome(texto);
        }
        return texto;
    }

    function classificarPosicaoQuantidadeHome(nome) {
        var t = String(nome || '').toLowerCase();
        if (
            t.indexOf('dados') !== -1 ||
            t.indexOf('dado') !== -1 ||
            t.indexOf('internet') !== -1 ||
            t.indexOf('trafego') !== -1 ||
            t.indexOf('tráfego') !== -1
        ) {
            return 'dados';
        }
        if (
            t.indexOf('voz') !== -1 ||
            t.indexOf('vdi') !== -1 ||
            t.indexOf('chamada') !== -1 ||
            t.indexOf('liga') !== -1 ||
            t.indexOf('minuto') !== -1
        ) {
            return 'voz';
        }
        return 'outro';
    }

    function pad2Home(n) {
        return (n < 10 ? '0' : '') + n;
    }

    function formatarNumeroBrHome(valor, casas) {
        casas = casas == null ? 2 : casas;
        var fator = Math.pow(10, casas);
        return (Math.round((parseFloat(valor) || 0) * fator) / fator).toFixed(casas).replace('.', ',');
    }

    function formatarDadosMbGbHome(quantidadeBruta) {
        var mb = Math.round(((parseFloat(quantidadeBruta) || 0) / 1024) * 100) / 100;
        var gb = Math.round((mb / 1024) * 100) / 100;
        var texto = formatarNumeroBrHome(mb) + ' MB';
        if (gb > 0) {
            texto += ' | ' + formatarNumeroBrHome(gb) + ' GB';
        }
        return texto;
    }

    function formatarSegundosHmsHome(total) {
        total = Math.max(0, Math.floor(parseFloat(total) || 0));
        var h = Math.floor(total / 3600);
        var m = Math.floor((total % 3600) / 60);
        var s = total % 60;
        return pad2Home(h) + ':' + pad2Home(m) + ':' + pad2Home(s);
    }

    function parseQuantidadeRegistroHome(valor) {
        var texto = String(valor == null ? '' : valor).trim();
        if (!texto) {
            return null;
        }
        var m = texto.match(/^(\d{1,3}):(\d{1,2}):(\d{1,2})$/);
        if (m) {
            return {
                tipo: 'tempo',
                segundos: (parseInt(m[1], 10) * 3600) + (parseInt(m[2], 10) * 60) + parseInt(m[3], 10)
            };
        }
        var num = texto.replace(/\s/g, '').replace(',', '.');
        if (/^-?\d+(\.\d+)?$/.test(num)) {
            return { tipo: 'numero', valor: parseFloat(num) };
        }
        return null;
    }

    function classificarQuantidadeLinhaHome(item) {
        var tipo = classificarPosicaoQuantidadeHome(item && item.posicao);
        if (tipo === 'outro') {
            tipo = classificarPosicaoQuantidadeHome(item && item.evento);
        }
        return tipo;
    }

    function somarQuantidadeRegistroHome(acc, valor, tipoPosicao) {
        var parsed = parseQuantidadeRegistroHome(valor);
        if (!parsed) {
            return acc;
        }
        if (tipoPosicao === 'voz') {
            if (parsed.tipo === 'tempo') {
                acc.segundos += parsed.segundos;
            } else if (parsed.tipo === 'numero') {
                acc.segundos += parsed.valor;
            }
            return acc;
        }
        if (tipoPosicao === 'dados') {
            if (parsed.tipo === 'numero') {
                acc.numero += parsed.valor;
            }
            return acc;
        }
        if (parsed.tipo === 'tempo') {
            acc.segundos += parsed.segundos;
        } else {
            acc.numero += parsed.valor;
        }
        return acc;
    }

    function formatarQuantidadePosicaoHome(tipoPosicao, acc) {
        if (!acc) {
            return '';
        }
        if (tipoPosicao === 'dados') {
            return formatarDadosMbGbHome(acc.numero || 0);
        }
        if (tipoPosicao === 'voz') {
            return formatarSegundosHmsHome(acc.segundos || 0);
        }
        if (acc.segundos > 0 && acc.numero === 0) {
            return formatarSegundosHmsHome(acc.segundos);
        }
        if (acc.numero !== 0) {
            return formatarNumeroBrHome(acc.numero);
        }
        return acc.segundos > 0 ? formatarSegundosHmsHome(acc.segundos) : '';
    }

    function formatarQuantidadeTotalGeralHome(totais) {
        var partes = [];
        if (totais.dados && totais.dados.numero) {
            partes.push(formatarQuantidadePosicaoHome('dados', totais.dados));
        }
        if (totais.voz && totais.voz.segundos) {
            partes.push(formatarQuantidadePosicaoHome('voz', totais.voz));
        }
        if (totais.outro && (totais.outro.numero || totais.outro.segundos)) {
            partes.push(formatarQuantidadePosicaoHome('outro', totais.outro));
        }
        return partes.join(' | ');
    }

    function montarConsultaEventoHome(dados) {
        var gruposMap = {};
        var ordem = [];
        var totalOper = 0, totalEmpr = 0, totalReceita = 0;
        var totalQtd = {
            dados: { numero: 0, segundos: 0 },
            voz: { numero: 0, segundos: 0 },
            outro: { numero: 0, segundos: 0 }
        };

        (dados || []).forEach(function(item) {
            var ve = String(item.ve) === '1' ? '1' : '2';
            var valorOper = parseFloat(item.valor_total || 0);
            var valorEmprOriginal = parseFloat(item.valor_empresa_bruto || item.valor_empresa_total || 0);
            var valorEmpr = ve === '1' ? valorEmprOriginal : 0;
            var receita = valorEmpr - valorOper;
            var posicao = $.trim(item.posicao || '') || 'Sem posição';
            var chave = posicao.toLowerCase();

            if (!gruposMap[chave]) {
                gruposMap[chave] = {
                    posicao: posicao,
                    ordem: 999999,
                    tipoQtd: classificarPosicaoQuantidadeHome(posicao),
                    qtd: { numero: 0, segundos: 0 },
                    valor_total: 0,
                    valor_empresa_total: 0,
                    receita: 0,
                    detalhes: []
                };
                ordem.push(chave);
            }
            var ordemItem = parseInt(item.posicao_ordem, 10);
            if (!isNaN(ordemItem) && ordemItem < gruposMap[chave].ordem) {
                gruposMap[chave].ordem = ordemItem;
            }
            var tipoLinha = classificarQuantidadeLinhaHome(item);
            somarQuantidadeRegistroHome(gruposMap[chave].qtd, item.quantidade, gruposMap[chave].tipoQtd);
            gruposMap[chave].valor_total += valorOper;
            gruposMap[chave].valor_empresa_total += valorEmpr;
            gruposMap[chave].receita += receita;
            gruposMap[chave].detalhes.push({
                item: item,
                valorOper: valorOper,
                valorEmpr: valorEmpr,
                receita: receita,
                ve: ve
            });
            totalOper += valorOper;
            totalEmpr += valorEmpr;
            totalReceita += receita;
            somarQuantidadeRegistroHome(totalQtd[tipoLinha], item.quantidade, tipoLinha);
        });

        ordem.sort(function(a, b) {
            var diff = (gruposMap[a].ordem || 999999) - (gruposMap[b].ordem || 999999);
            if (diff !== 0) {
                return diff;
            }
            return gruposMap[a].posicao.localeCompare(gruposMap[b].posicao, 'pt-BR');
        });

        var grupos = ordem.map(function(chave) {
            var grupo = gruposMap[chave];
            var eventos = {};
            var ordemEventos = [];
            grupo.detalhes.forEach(function(detalhe) {
                var item = detalhe.item;
                var eventoNome = item.evento || 'N/A';
                var chaveEvento = String(eventoNome).toLowerCase();
                if (!eventos[chaveEvento]) {
                    eventos[chaveEvento] = {
                        item: item,
                        valorOper: 0,
                        valorEmpr: 0,
                        receita: 0,
                        qtd: { numero: 0, segundos: 0 },
                        datas: {},
                        veNao: false
                    };
                    ordemEventos.push(chaveEvento);
                }
                eventos[chaveEvento].valorOper += detalhe.valorOper;
                eventos[chaveEvento].valorEmpr += detalhe.valorEmpr;
                eventos[chaveEvento].receita += detalhe.receita;
                somarQuantidadeRegistroHome(eventos[chaveEvento].qtd, item.quantidade, grupo.tipoQtd);
                if (detalhe.ve !== '1') {
                    eventos[chaveEvento].veNao = true;
                }
                if (item.data) {
                    eventos[chaveEvento].datas[item.data] = true;
                }
            });
            ordemEventos.sort(function(a, b) {
                return (eventos[a].item.evento || '').localeCompare(eventos[b].item.evento || '', 'pt-BR');
            });
            grupo.eventos = ordemEventos.map(function(chaveEvento) {
                var ev = eventos[chaveEvento];
                var datas = Object.keys(ev.datas);
                var dataExibir = datas.length === 1
                    ? formatarDataEventoHome(datas[0])
                    : (datas.length > 1 ? datas.length + ' datas' : formatarDataEventoHome(ev.item.data));
                return {
                    item: ev.item,
                    valorOper: ev.valorOper,
                    valorEmpr: ev.valorEmpr,
                    receita: ev.receita,
                    qtd: ev.qtd,
                    dataExibir: dataExibir,
                    veNao: ev.veNao,
                    qtdExibir: formatarQuantidadePosicaoHome(grupo.tipoQtd, ev.qtd)
                };
            });
            return grupo;
        });

        return {
            grupos: grupos,
            totalOper: totalOper,
            totalEmpr: totalEmpr,
            totalReceita: totalReceita,
            totalQtd: totalQtd
        };
    }

    function renderizarConsultaEventoHome(dados) {
        var $tbody = $('#tabela-historico-home tbody');
        var $tfoot = $('#tabela-historico-home tfoot');
        if (!$tfoot.length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
            $tfoot = $('#tabela-historico-home tfoot');
        }
        $tbody.empty();
        $tfoot.empty();

        if (!dados || dados.length === 0) {
            $tbody.html('<tr><td colspan="10" class="text-center text-muted py-4">Nenhum evento encontrado.</td></tr>');
            return;
        }

        var consulta = montarConsultaEventoHome(dados);

        consulta.grupos.forEach(function(grupo, idx) {
            var posicaoId = 'pos-' + idx;
            $tbody.append(
                '<tr class="linha-posicao-resumo-home" data-posicao-id="' + posicaoId + '" ' +
                    'style="cursor:pointer;" ' +
                    'title="Clique para expandir ou recolher os eventos desta posição">' +
                    '<td style="padding:8px;" colspan="5">' +
                        '<i class="fas fa-chevron-down me-2 icone-expandir-pos-home"></i>' +
                        (grupo.posicao || 'Sem posição') +
                        ' <small class="text-muted ml-2">(subtotal)</small>' +
                    '</td>' +
                    '<td style="padding:8px;">' + formatarQuantidadePosicaoHome(grupo.tipoQtd, grupo.qtd) + '</td>' +
                    '<td style="padding:8px;"></td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(grupo.valor_total) + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(grupo.valor_empresa_total) + '</td>' +
                    '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(grupo.receita) + '</td>' +
                '</tr>'
            );
            grupo.eventos.forEach(function(ev) {
                var item = ev.item;
                var badgeVe = ev.veNao
                    ? '<span class="badge badge-secondary">Não</span>'
                    : '<span class="badge badge-success">Sim</span>';
                $tbody.append(
                    '<tr class="linha-posicao-detalhe-home" data-posicao-id="' + posicaoId + '" style="background:rgba(255,255,255,0.02);">' +
                        '<td style="padding:6px 8px 6px 28px;color:#9fb3c8;">' + (item.empresa || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' + (item.operadora || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' + formatarDataHome(item.data_vencimento) + '</td>' +
                        '<td style="padding:6px 8px;">' + ev.dataExibir + '</td>' +
                        '<td style="padding:6px 8px;">' + (item.evento || 'N/A') + '</td>' +
                        '<td style="padding:6px 8px;">' + ev.qtdExibir + '</td>' +
                        '<td style="padding:6px 8px;text-align:center;">' + badgeVe + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHome(ev.valorOper) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHome(ev.valorEmpr) + '</td>' +
                        '<td style="padding:6px 8px;text-align:right;">' + formatarMoedaHome(ev.receita) + '</td>' +
                    '</tr>'
                );
            });
        });

        $tfoot.html(
            '<tr class="linha-total-geral-home">' +
                '<td colspan="5" style="padding:8px;">Total Geral</td>' +
                '<td style="padding:8px;">' + formatarQuantidadeTotalGeralHome(consulta.totalQtd) + '</td>' +
                '<td style="padding:8px;"></td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(consulta.totalOper) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(consulta.totalEmpr) + '</td>' +
                '<td style="padding:8px;text-align:right;">' + formatarMoedaHome(consulta.totalReceita) + '</td>' +
            '</tr>'
        );

        $('#tabela-historico-home').off('click', '.linha-posicao-resumo-home').on('click', '.linha-posicao-resumo-home', function() {
            var posicaoId = $(this).data('posicao-id');
            var $detalhes = $('#tabela-historico-home .linha-posicao-detalhe-home[data-posicao-id="' + posicaoId + '"]');
            var $icone = $(this).find('.icone-expandir-pos-home');
            var recolhido = $(this).hasClass('recolhido');
            if (recolhido) {
                $detalhes.removeClass('d-none');
                $(this).removeClass('recolhido');
                $icone.removeClass('fa-chevron-right').addClass('fa-chevron-down');
            } else {
                $detalhes.addClass('d-none');
                $(this).addClass('recolhido');
                $icone.removeClass('fa-chevron-down').addClass('fa-chevron-right');
            }
        });
    }

    function formatarQuantidadeEventoPdfHome(tipoPosicao, acc) {
        return String(formatarQuantidadePosicaoHome(tipoPosicao, acc) || '').replace(' | ', '\n');
    }

    function formatarQuantidadeTotalPdfHome(totais) {
        var partes = [];
        if (totais.dados && totais.dados.numero) {
            partes.push(formatarQuantidadeEventoPdfHome('dados', totais.dados));
        }
        if (totais.voz && totais.voz.segundos) {
            partes.push(formatarQuantidadeEventoPdfHome('voz', totais.voz));
        }
        if (totais.outro && (totais.outro.numero || totais.outro.segundos)) {
            partes.push(formatarQuantidadeEventoPdfHome('outro', totais.outro));
        }
        return partes.join(' | ');
    }

    function quebrarTextoLongoPdfHome(texto, maxLen) {
        var bruto = String(texto == null ? '' : texto).trim();
        if (!bruto) {
            return 'N/A';
        }
        maxLen = maxLen || 26;
        return bruto.replace(new RegExp('(\\S{' + maxLen + '})', 'g'), '$1 ');
    }

    function formatarMoedaNumeroPdfHome(valor) {
        return formatarMoedaHome(valor).replace('R$ ', '');
    }

    function identificacaoConsultaEventoPdfHome() {
        var filtro = filtroConsultaEventoHome || {};
        var primeiro = (eventosConsultaTelefoneHome && eventosConsultaTelefoneHome[0]) || {};
        var empresa = filtro.empresa || primeiro.empresa || 'N/A';
        var usuario = primeiro.usuario || primeiro.colaborador || primeiro.nome_colaborador || 'N/A';
        var operadora = filtro.operadora || primeiro.operadora || 'N/A';
        var conta = filtro.conta || primeiro.conta || 'N/A';
        var telefone = filtro.telefone || primeiro.telefone || 'N/A';
        var vencimento = formatarDataHome(filtro.data_vencimento || primeiro.data_vencimento);
        return {
            empresa: empresa,
            usuario: usuario,
            operadora: operadora,
            conta: conta,
            telefone: telefone,
            vencimento: vencimento
        };
    }

    function nomeArquivoPdfEventoHome(modo) {
        var agora = new Date();
        var pad = function(numero) {
            return String(numero).padStart(2, '0');
        };
        var filtro = filtroConsultaEventoHome || {};
        var tel = String(filtro.telefone || 'telefone').replace(/\D/g, '') || 'telefone';
        var venc = String(filtro.data_vencimento || '').substring(0, 10).replace(/-/g, '');
        var sufixo = modo === 'user' ? '_user' : '_gestor';
        return 'historico_tratamento_' + tel + (venc ? '_' + venc : '') + sufixo + '_' +
            agora.getFullYear() + '-' +
            pad(agora.getMonth() + 1) + '-' +
            pad(agora.getDate()) + '_' +
            pad(agora.getHours()) + '-' +
            pad(agora.getMinutes()) + '-' +
            pad(agora.getSeconds());
    }

    function corTracoPdfEventoHome() {
        return [190, 190, 190];
    }

    function aplicarTracoCinzaPdfHome(doc) {
        var cor = corTracoPdfEventoHome();
        doc.setDrawColor(cor[0], cor[1], cor[2]);
        doc.setLineWidth(0.2);
    }

    function desenharLinhasTituloColunaPdfHome(doc, data, pageW) {
        if (data.section !== 'head' || data.column.index !== 0) {
            return;
        }
        var x1 = data.settings.margin.left;
        var x2 = pageW - data.settings.margin.right;
        aplicarTracoCinzaPdfHome(doc);
        doc.line(x1, data.cell.y, x2, data.cell.y);
        doc.line(x1, data.cell.y + data.row.height, x2, data.cell.y + data.row.height);
    }

    function desenharBordaTabelaPdfHome(doc, margem, pageW) {
        var tabela = doc.lastAutoTable;
        if (!tabela) {
            return;
        }
        var inicio = (tabela.table && tabela.table.startY) || tabela.startY || 0;
        var fim = tabela.finalY || inicio;
        var largura = pageW - (margem * 2);
        aplicarTracoCinzaPdfHome(doc);
        doc.setFillColor(240, 247, 252);
        doc.roundedRect(margem, inicio - 1, largura, Math.max(fim - inicio + 2, 4), 1.2, 1.2, 'S');
    }

    function desenharCabecalhoEventoPdfHome(doc, margem, pageW, ident) {
        var agora = new Date();
        var emitido = String(agora.getDate()).padStart(2, '0') + '/' +
            String(agora.getMonth() + 1).padStart(2, '0') + '/' +
            agora.getFullYear() + ' ' +
            String(agora.getHours()).padStart(2, '0') + ':' +
            String(agora.getMinutes()).padStart(2, '0');

        doc.setFillColor(36, 113, 163);
        doc.rect(0, 0, pageW, 16, 'F');
        doc.setTextColor(255, 255, 255);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(8);
        var tituloEmpresa = String(ident.empresa || 'N/A');
        var larguraTitulo = pageW - (margem * 2) - 40;
        while (doc.getTextWidth(tituloEmpresa) > larguraTitulo && doc.getFontSize() > 6) {
            doc.setFontSize(doc.getFontSize() - 0.5);
        }
        doc.text(tituloEmpresa, margem, 10);
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(8);
        doc.text(emitido, pageW - margem, 10, { align: 'right' });

        var y = 24;
        doc.setTextColor(0, 0, 0);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(8);
        doc.text('DADOS CADASTRAIS', margem, y);
        y += 2;
        aplicarTracoCinzaPdfHome(doc);
        doc.line(margem, y, pageW - margem, y);
        y += 5;
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(8);
        doc.text('USUÁRIO: ' + ident.usuario + '  |  OPERADORA: ' + ident.operadora, margem, y);
        y += 4.5;
        doc.text('CONTA: ' + ident.conta + '  |  TELEFONE: ' + ident.telefone + '  |  VENCIMENTO: ' + ident.vencimento, margem, y);
        y += 4;
        aplicarTracoCinzaPdfHome(doc);
        doc.line(margem, y, pageW - margem, y);
        return y + 3;
    }

    function desenharResumoEventoPdfHome(doc, consulta, startY, margem, pageW) {
        var y = startY + 2;
        var boxX = margem;
        var boxW = 78;
        var linhas = [
            ['VALOR OPERADORA', consulta.totalOper],
            ['VALOR EMPRESA', consulta.totalEmpr],
            ['RECEITA', consulta.totalReceita]
        ];
        doc.setFillColor(240, 247, 252);
        aplicarTracoCinzaPdfHome(doc);
        doc.roundedRect(boxX, y, boxW, 22, 1.2, 1.2, 'FD');
        doc.setFontSize(8);
        linhas.forEach(function(item, idx) {
            var linhaY = y + 5.5 + (idx * 5.5);
            doc.setFont('helvetica', idx === 2 ? 'bold' : 'normal');
            doc.setTextColor(0, 0, 0);
            doc.text(item[0], boxX + 3, linhaY);
            doc.text(formatarMoedaNumeroPdfHome(item[1]), boxX + boxW - 3, linhaY, { align: 'right' });
        });
        return y + 25;
    }

    function desenharRodapePaginaEventoPdfHome(doc, data, pageW, margem, ident) {
        if (data.pageNumber > 1) {
            doc.setFillColor(36, 113, 163);
            doc.rect(0, 0, pageW, 10, 'F');
            doc.setTextColor(255, 255, 255);
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(8);
            doc.text(String(ident.empresa || 'N/A'), margem, 6.5);
            doc.setFont('helvetica', 'normal');
            doc.text((ident.telefone || '') + ' · ' + (ident.vencimento || ''), pageW - margem, 6.5, { align: 'right' });
        }
        var pageH = doc.internal.pageSize.getHeight();
        doc.setFontSize(8);
        doc.setTextColor(0, 0, 0);
        doc.text('Página ' + data.pageNumber, pageW / 2, pageH - 8, { align: 'center' });
    }

    function opcoesTabelaEventoPdfHome(doc, margem, pageW, ident) {
        return {
            theme: 'plain',
            styles: {
                font: 'helvetica',
                fontSize: 8,
                cellPadding: { top: 0.7, right: 0.8, bottom: 0.7, left: 0.8 },
                overflow: 'linebreak',
                valign: 'middle',
                textColor: [0, 0, 0]
            },
            headStyles: {
                fillColor: [255, 255, 255],
                textColor: [0, 0, 0],
                fontStyle: 'bold',
                fontSize: 8
            },
            margin: { left: margem, right: margem, top: 14, bottom: 16 },
            didDrawPage: function(data) {
                desenharRodapePaginaEventoPdfHome(doc, data, pageW, margem, ident);
            },
            didDrawCell: function(data) {
                desenharLinhasTituloColunaPdfHome(doc, data, pageW);
            }
        };
    }

    function gerarPdfEventoHistoricoHome(modo) {
        if (!window.jspdf || !window.jspdf.jsPDF) {
            throw new Error('Biblioteca PDF não carregada. Recarregue a página.');
        }
        if (!eventosConsultaTelefoneHome.length) {
            throw new Error('Nenhum evento na consulta para exportar.');
        }

        var isUser = modo === 'user';
        var consulta = montarConsultaEventoHome(eventosConsultaTelefoneHome);
        var ident = identificacaoConsultaEventoPdfHome();
        var JsPDF = window.jspdf.jsPDF;
        var doc = new JsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
        var pageW = doc.internal.pageSize.getWidth();
        var margem = 10;
        var y = desenharCabecalhoEventoPdfHome(doc, margem, pageW, ident);
        var opcoesTabela = opcoesTabelaEventoPdfHome(doc, margem, pageW, ident);

        var bodyResumo = consulta.grupos.map(function(grupo) {
            var linha = [
                grupo.posicao || 'Sem posição',
                formatarQuantidadeEventoPdfHome(grupo.tipoQtd, grupo.qtd) || ''
            ];
            if (!isUser) {
                linha.push(formatarMoedaNumeroPdfHome(grupo.valor_total));
            }
            linha.push(formatarMoedaNumeroPdfHome(grupo.valor_empresa_total));
            if (!isUser) {
                linha.push(formatarMoedaNumeroPdfHome(grupo.receita));
            }
            return linha;
        });
        var totalResumo = [
            { content: 'TOTAL GERAL', styles: { fontStyle: 'bold' } },
            { content: formatarQuantidadeTotalPdfHome(consulta.totalQtd) || '', styles: { fontStyle: 'bold' } }
        ];
        if (!isUser) {
            totalResumo.push({ content: formatarMoedaNumeroPdfHome(consulta.totalOper), styles: { fontStyle: 'bold', halign: 'right' } });
        }
        totalResumo.push({ content: formatarMoedaNumeroPdfHome(consulta.totalEmpr), styles: { fontStyle: 'bold', halign: 'right' } });
        if (!isUser) {
            totalResumo.push({ content: formatarMoedaNumeroPdfHome(consulta.totalReceita), styles: { fontStyle: 'bold', halign: 'right' } });
        }
        bodyResumo.push(totalResumo);

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(8);
        doc.setTextColor(0, 0, 0);
        doc.text('RESUMO DE COBRANÇA', margem, y + 2);

        doc.autoTable($.extend(true, {}, opcoesTabela, {
            startY: y + 4,
            head: [isUser ? ['POSIÇÃO', 'QTD', 'VALOR'] : ['POSIÇÃO', 'QTD', 'VALOR OPER', 'VALOR EMPR', 'RECEITA']],
            body: bodyResumo,
            styles: {
                font: 'helvetica',
                fontSize: 8,
                cellPadding: { top: 0.4, right: 0.6, bottom: 0.4, left: 0.6 },
                overflow: 'linebreak',
                valign: 'middle',
                textColor: [0, 0, 0]
            },
            columnStyles: isUser ? {
                0: { cellWidth: 'auto', overflow: 'linebreak' },
                1: { cellWidth: 36, overflow: 'linebreak' },
                2: { cellWidth: 32, halign: 'right', fontStyle: 'bold' }
            } : {
                0: { cellWidth: 'auto', overflow: 'linebreak' },
                1: { cellWidth: 28, overflow: 'linebreak' },
                2: { cellWidth: 26, halign: 'right' },
                3: { cellWidth: 26, halign: 'right' },
                4: { cellWidth: 26, halign: 'right', fontStyle: 'bold' }
            }
        }));
        desenharBordaTabelaPdfHome(doc, margem, pageW);

        y = (doc.lastAutoTable && doc.lastAutoTable.finalY ? doc.lastAutoTable.finalY : y) + 6;
        var pageH = doc.internal.pageSize.getHeight();
        if (y + 20 > pageH - 16) {
            doc.addPage();
            y = 18;
        }

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(8);
        doc.setTextColor(0, 0, 0);
        doc.text('DETALHAMENTO DE EVENTOS', margem, y + 2);
        y += 5;

        (consulta.grupos || []).forEach(function(grupo) {
            if (y + 22 > pageH - 16) {
                doc.addPage();
                y = 18;
            }
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(8);
            doc.setTextColor(0, 0, 0);
            doc.text(String(grupo.posicao || 'Sem posição'), margem, y + 3);

            var bodyGrupo = (grupo.eventos || []).map(function(ev) {
                var tipoEvento = grupo.tipoQtd !== 'outro'
                    ? grupo.tipoQtd
                    : classificarQuantidadeLinhaHome(ev.item || {});
                var linha = [
                    ev.dataExibir || '',
                    quebrarTextoLongoPdfHome((ev.item && ev.item.evento) || 'N/A', isUser ? 32 : 22),
                    formatarQuantidadeEventoPdfHome(tipoEvento, ev.qtd) || ''
                ];
                if (!isUser) {
                    linha.push(ev.veNao ? 'Não' : 'Sim');
                    linha.push(formatarMoedaNumeroPdfHome(ev.valorOper));
                }
                linha.push(formatarMoedaNumeroPdfHome(ev.valorEmpr));
                if (!isUser) {
                    linha.push(formatarMoedaNumeroPdfHome(ev.receita));
                }
                return linha;
            });
            var subtotal = [
                { content: 'SUBTOTAL', colSpan: 2, styles: { fontStyle: 'bold' } },
                { content: formatarQuantidadeEventoPdfHome(grupo.tipoQtd, grupo.qtd) || '', styles: { fontStyle: 'bold' } }
            ];
            if (!isUser) {
                subtotal.push({ content: '', styles: { fontStyle: 'bold' } });
                subtotal.push({ content: formatarMoedaNumeroPdfHome(grupo.valor_total), styles: { fontStyle: 'bold', halign: 'right' } });
            }
            subtotal.push({ content: formatarMoedaNumeroPdfHome(grupo.valor_empresa_total), styles: { fontStyle: 'bold', halign: 'right' } });
            if (!isUser) {
                subtotal.push({ content: formatarMoedaNumeroPdfHome(grupo.receita), styles: { fontStyle: 'bold', halign: 'right' } });
            }
            bodyGrupo.push(subtotal);

            doc.autoTable($.extend(true, {}, opcoesTabela, {
                startY: y + 5,
                tableWidth: pageW - (margem * 2),
                head: [isUser
                    ? ['DATA', 'EVENTO', 'QTD', 'VALOR']
                    : ['DATA', 'EVENTO', 'QTD', 'FATURAR', 'VALOR OPER', 'VALOR EMPR', 'RECEITA']],
                body: bodyGrupo,
                styles: {
                    font: 'helvetica',
                    fontSize: 8,
                    cellPadding: { top: 0.7, right: 0.8, bottom: 0.7, left: 0.8 },
                    overflow: 'linebreak',
                    valign: 'top',
                    textColor: [0, 0, 0]
                },
                columnStyles: isUser ? {
                    0: { cellWidth: 22, overflow: 'linebreak' },
                    1: { cellWidth: 98, overflow: 'linebreak' },
                    2: { cellWidth: 36, overflow: 'linebreak' },
                    3: { cellWidth: 34, halign: 'right', fontStyle: 'bold' }
                } : {
                    0: { cellWidth: 18, overflow: 'linebreak' },
                    1: { cellWidth: 52, overflow: 'linebreak' },
                    2: { cellWidth: 32, overflow: 'linebreak' },
                    3: { cellWidth: 16, halign: 'center' },
                    4: { cellWidth: 24, halign: 'right' },
                    5: { cellWidth: 24, halign: 'right' },
                    6: { cellWidth: 24, halign: 'right', fontStyle: 'bold' }
                }
            }));

            y = (doc.lastAutoTable && doc.lastAutoTable.finalY ? doc.lastAutoTable.finalY : y) + 2;
            aplicarTracoCinzaPdfHome(doc);
            doc.line(margem, y, pageW - margem, y);
            y += 4;
        });

        return doc.output('blob');
    }

    function abrirExportacaoPdfEventoHome(modo) {
        modo = modo === 'user' ? 'user' : 'gestor';
        if (!eventosConsultaTelefoneHome.length) {
            alert('Nenhum evento na consulta para exportar.');
            return;
        }
        var nome = sanitizeNomeArquivoPdfHome(nomeArquivoPdfEventoHome(modo)) + '.pdf';
        if (window.ProgressoExportacao && typeof ProgressoExportacao.executar === 'function') {
            ProgressoExportacao.executar({
                titulo: modo === 'user' ? 'PDF User do histórico' : 'PDF Gestor do histórico',
                arquivo: nome,
                tipo: 'pdf',
                estimado: 6,
                registros: eventosConsultaTelefoneHome.length,
                gerar: function() {
                    return gerarPdfEventoHistoricoHome(modo);
                }
            });
            return;
        }
        try {
            var blob = gerarPdfEventoHistoricoHome(modo);
            salvarBlobPdfEvolucaoHome(blob, nome.replace(/\.pdf$/i, ''));
        } catch (erro) {
            alert(erro && erro.message ? erro.message : 'Erro ao gerar o PDF do histórico.');
        }
    }

    function ilustracaoAcessoRapidoNfe(painel) {
        var $box = $('#ilustracao-acesso-rapido-nfe');
        if (!$box.length) {
            return;
        }
        var consulta = consultaTransportesHome;
        var isManifesto = consulta === 'manifestos' || consulta === 'manifesto_rte';
        var paineisComuns = painel === 'historico' || painel === 'importar' || painel === 'evolucao' || painel === 'sistemas';
        var mostrar = isGestaoTransportesHome && !!painel && (
            (consulta === 'nfe' && paineisComuns)
            || (consulta === 'movimentacao' && (paineisComuns || painel === 'previsao'))
            || (isManifesto && (paineisComuns || painel === 'gps'))
        );
        $box.toggleClass('d-none', !mostrar);
        $box.toggleClass('ilustracao-gps', mostrar && painel === 'gps');
        $box.find('img').addClass('d-none');
        if (!mostrar) {
            if (typeof ocultarTotaisGpsHome === 'function') {
                ocultarTotaisGpsHome();
            }
            return;
        }
        var $img = $box.find('img[data-painel="' + painel + '"]');
        if (painel === 'historico') {
            var consultaImg = isManifesto ? 'manifesto' : consulta;
            $img = $img.filter('[data-consulta="' + consultaImg + '"]');
        }
        $img.removeClass('d-none');
        if (painel === 'gps' && typeof carregarTotaisGpsHome === 'function') {
            carregarTotaisGpsHome();
            return;
        }
        if (typeof ocultarTotaisGpsHome === 'function') {
            ocultarTotaisGpsHome();
        }
    }

    function rotuloVoltarHistoricoHome(texto, titulo) {
        $('#btn-voltar-historico-home')
            .html('<i class="fas fa-history me-1"></i>' + texto)
            .attr('title', titulo);
    }

    function mostrarPainelHistoricoHome() {
        $('#painel-cadastro-home, #painel-evolucao-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-gps-home, #painel-comercial-home, #painel-material-comercial-home, #painel-declaracao-home, #painel-rh-home, #painel-manifestar-entrega-home').addClass('d-none');
        $('#painel-historico-home').removeClass('d-none');
        rotuloVoltarHistoricoHome('Histórico Tratamento', 'Voltar ao histórico de tratamento');
        $('#btn-voltar-historico-home').addClass('d-none');
        $('#btn-evolucao-mes-previsao-custo-home').addClass('d-none').removeClass('ativo');
        $('#btn-evolucao-grafica-home, #btn-importar-home, #btn-tratar-telefonia-home, #btn-sistemas-apoio-home, #btn-comercial-home').removeClass('d-none');
        if (typeof aberturaComercialHome !== 'undefined' && aberturaComercialHome) {
            $('#btn-importar-home, #btn-evolucao-grafica-home, #btn-sistemas-apoio-home, #btn-manifestar-entrega-home').addClass('d-none');
            $('#btn-material-comercial-home, #btn-declaracao-home, #btn-gps-home').removeClass('d-none ativo');
        }
        $('#btn-atualizar-cadastro-home').addClass('d-none');
        ilustracaoAcessoRapidoNfe((consultaTransportesHome === 'nfe' || consultaTransportesHome === 'movimentacao' || consultaTransportesHome === 'manifestos' || consultaTransportesHome === 'manifesto_rte') ? 'historico' : '');
        if (typeof visibilidadeBotaoPrevisaoCustoHome === 'function') {
            visibilidadeBotaoPrevisaoCustoHome();
        }
        if (typeof visibilidadeBotaoGpsHome === 'function') {
            visibilidadeBotaoGpsHome();
        }
        if (typeof visibilidadeBotaoManifestarEntregaHome === 'function') {
            visibilidadeBotaoManifestarEntregaHome();
        }
    }

    function rotuloVoltarConsultaAtualHome() {
        if (consultaTransportesHome === 'nfe') {
            rotuloVoltarHistoricoHome('Histórico NFE', 'Voltar ao histórico de notas fiscais');
            return;
        }
        if (consultaTransportesHome === 'movimentacao') {
            rotuloVoltarHistoricoHome('Histórico Movimentação', 'Voltar ao histórico de movimentação bancária');
            return;
        }
        if (consultaTransportesHome === 'manifestos' || consultaTransportesHome === 'manifesto_rte') {
            rotuloVoltarHistoricoHome('Histórico Manifesto', 'Voltar ao histórico de manifesto');
            return;
        }
        rotuloVoltarHistoricoHome('Histórico Tratamento', 'Voltar ao histórico de tratamento');
    }

    function mostrarPainelImportarHome() {
        var isNfe = consultaTransportesHome === 'nfe';
        var isMov = consultaTransportesHome === 'movimentacao';
        var isManifesto = consultaTransportesHome === 'manifestos' || consultaTransportesHome === 'manifesto_rte';
        $('#painel-historico-home, #painel-cadastro-home, #painel-evolucao-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-gps-home, #painel-comercial-home, #painel-material-comercial-home, #painel-declaracao-home, #painel-rh-home, #painel-manifestar-entrega-home').addClass('d-none');
        $('#painel-importar-home').removeClass('d-none');
        $('#titulo-painel-importar-home').html(isNfe
            ? '<i class="fas fa-upload me-2"></i>Importar NFE'
            : (isMov
                ? '<i class="fas fa-upload me-2"></i>Importar Movimentação'
                : '<i class="fas fa-upload me-2"></i>Importar Manifesto'));
        $('#botoes-importar-home').addClass('d-none');
        $('#btn-atualizar-cadastro-home, #btn-evolucao-grafica-home, #btn-importar-home, #btn-sistemas-apoio-home, #btn-previsao-custo-home, #btn-gps-home, #btn-rh-home, #btn-manifestar-entrega-home, #btn-comercial-home').addClass('d-none');
        rotuloVoltarConsultaAtualHome();
        $('#btn-voltar-historico-home').removeClass('d-none');
        ilustracaoAcessoRapidoNfe((isNfe || isMov || isManifesto) ? 'importar' : '');
        if (typeof window.inicializarImportacaoHome === 'function') {
            window.inicializarImportacaoHome(consultaTransportesHome);
        }
    }

    function mostrarPainelCadastroHome() {
        $('#painel-historico-home, #painel-evolucao-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-gps-home, #painel-comercial-home, #painel-material-comercial-home, #painel-declaracao-home, #painel-rh-home, #painel-manifestar-entrega-home').addClass('d-none');
        $('#painel-cadastro-home').removeClass('d-none');
        $('#btn-atualizar-cadastro-home, #btn-evolucao-grafica-home, #btn-importar-home, #btn-sistemas-apoio-home, #btn-previsao-custo-home, #btn-gps-home, #btn-rh-home, #btn-manifestar-entrega-home, #btn-comercial-home').addClass('d-none');
        $('#btn-voltar-historico-home').removeClass('d-none');

        if (!cadastroHomeInicializado) {
            cadastroHomeInicializado = true;
            carregarListaTelefones();
        } else {
            carregarResumoTelefonesCadastro();
        }
    }

    function mostrarPainelTratarTelefoniaHome() {
        $('#painel-historico-home, #painel-cadastro-home, #painel-evolucao-home, #painel-importar-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-gps-home, #painel-comercial-home, #painel-material-comercial-home, #painel-declaracao-home, #painel-rh-home, #painel-manifestar-entrega-home').addClass('d-none');
        $('#painel-tratar-telefonia-home').removeClass('d-none');
        $('#btn-atualizar-cadastro-home, #btn-evolucao-grafica-home, #btn-importar-home, #btn-tratar-telefonia-home, #btn-sistemas-apoio-home, #btn-previsao-custo-home, #btn-gps-home, #btn-rh-home, #btn-manifestar-entrega-home, #btn-comercial-home').addClass('d-none');
        $('#btn-voltar-historico-home').removeClass('d-none');
        var $iframe = $('#iframe-tratar-telefonia-home');
        if ($iframe.length && !$iframe.data('carregado')) {
            $iframe.attr('src', @json(Route::has('tratar-telecom.index') ? route('tratar-telecom.index', ['embedded' => 1]) : ''));
            $iframe.data('carregado', 1);
        }
    }

    function mostrarPainelEvolucaoHome() {
        $('#painel-historico-home, #painel-cadastro-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-gps-home, #painel-comercial-home, #painel-material-comercial-home, #painel-declaracao-home, #painel-rh-home, #painel-manifestar-entrega-home').addClass('d-none');
        $('#painel-evolucao-home').removeClass('d-none');
        $('#btn-atualizar-cadastro-home, #btn-evolucao-grafica-home, #btn-importar-home, #btn-tratar-telefonia-home, #btn-sistemas-apoio-home, #btn-previsao-custo-home, #btn-gps-home, #btn-rh-home, #btn-manifestar-entrega-home, #btn-comercial-home').addClass('d-none');
        $('#btn-voltar-historico-home').removeClass('d-none');
        if (isGestaoTransportesHome) {
            if (consultaTransportesHome === 'manifestos') {
                consultaEvolucaoHome = 'manifesto';
            } else if (consultaTransportesHome === 'movimentacao') {
                consultaEvolucaoHome = 'movimentacao';
            } else {
                consultaEvolucaoHome = 'nfe';
            }
        } else {
            consultaEvolucaoHome = 'telefonia';
        }
        aplicarModoEvolucaoGraficaHome(true);
    }

    function aplicarModoEvolucaoGraficaHome(resetarFiltros) {
        var modo = consultaEvolucaoHome || 'telefonia';
        $('#filtros-evolucao-telecom-home').toggleClass('d-none', modo !== 'telefonia');
        $('#filtros-evolucao-transportadora-home').toggleClass('d-none', modo !== 'nfe');
        $('#filtros-evolucao-mov-home').toggleClass('d-none', modo !== 'movimentacao');
        $('#filtros-evolucao-manifesto-home').toggleClass('d-none', modo !== 'manifesto');
        $('#btn-evolucao-nfe-home').toggleClass('ativo', modo === 'nfe');
        $('#btn-evolucao-movimentacao-home').toggleClass('ativo', modo === 'movimentacao');
        $('#btn-evolucao-telefonia-home').toggleClass('ativo', modo === 'telefonia');
        var titulo = 'Evolução Gráfica';
        if (modo === 'nfe') {
            titulo = 'Evolução Gráfica — Notas Fiscais';
        } else if (modo === 'movimentacao') {
            titulo = 'Evolução Gráfica — Movimentação Financeira';
        } else if (modo === 'manifesto') {
            titulo = 'Evolução Gráfica — Manifesto';
        } else {
            titulo = 'Evolução Gráfica — Telefonia';
        }
        $('#titulo-painel-evolucao-home').html('<i class="fas fa-chart-bar me-2"></i>' + titulo);
        if (isGestaoTransportesHome && (modo === 'nfe' || modo === 'movimentacao' || modo === 'manifesto')) {
            $('#troca-consulta-evolucao-home').addClass('d-none');
            rotuloVoltarConsultaAtualHome();
            ilustracaoAcessoRapidoNfe('evolucao');
        } else if (isGestaoTransportesHome) {
            $('#troca-consulta-evolucao-home').removeClass('d-none');
            rotuloVoltarHistoricoHome('Histórico Tratamento', 'Voltar ao histórico de tratamento');
            ilustracaoAcessoRapidoNfe('');
        }
        if (modo === 'telefonia') {
            filtrarContasEvolucaoHome();
        }
        if (modo === 'nfe') {
            inicializarFiltroGrupoEconomicoEvolucaoNfHome();
            if (resetarFiltros) {
                aplicarConsultaPadraoEvolucaoNfHome();
            }
        }
        if (modo === 'movimentacao') {
            inicializarFiltroTipoEventoEvolucaoMovHome();
            if (resetarFiltros) {
                aplicarConsultaPadraoEvolucaoMovHome();
            }
        }
        if (modo === 'manifesto') {
            if (resetarFiltros) {
                aplicarMesCorrenteEvolucaoManifestoHome();
            }
            carregarEvolucaoManifestoHome();
            return;
        }
        carregarEvolucaoGraficaHome();
    }

    function filtrarContasEvolucaoHome() {
        var empresaId = $('#filtro-empresa-evolucao-home').val();
        var $conta = $('#filtro-conta-evolucao-home');
        var valorAtual = $conta.val();
        $conta.find('option:not(:first)').remove();
        (contasGraficoHome || []).forEach(function(conta) {
            if (!empresaId || String(conta.id_empresa) === String(empresaId)) {
                $conta.append('<option value="' + conta.id + '">' + $('<div>').text(conta.nome || '').html() + '</option>');
            }
        });
        if (valorAtual && $conta.find('option[value="' + valorAtual + '"]').length) {
            $conta.val(valorAtual);
        } else {
            $conta.val('');
        }
    }

    function ultimoAnoEvolucaoNfHome() {
        var anos = [];
        $('#filtro-ano-evolucao-nf-home option').each(function() {
            var valor = $.trim($(this).val() || '');
            if (valor) {
                anos.push(parseInt(valor, 10));
            }
        });
        if (anos.length) {
            return String(Math.max.apply(null, anos));
        }
        return anoPadraoGraficoNfHome ? String(anoPadraoGraficoNfHome) : '';
    }

    function preencherPeriodoAnoEvolucaoNfHome(ano) {
        if (ano) {
            $('#filtro-periodo-inicio-evolucao-nf-home').val(ano + '-01-01');
            $('#filtro-periodo-fim-evolucao-nf-home').val(ano + '-12-31');
            return;
        }
        $('#filtro-periodo-inicio-evolucao-nf-home').val('');
        $('#filtro-periodo-fim-evolucao-nf-home').val('');
    }

    function aplicarConsultaPadraoEvolucaoNfHome() {
        var ultimoAno = ultimoAnoEvolucaoNfHome();
        $('#filtro-ano-evolucao-nf-home').val(ultimoAno);
        preencherPeriodoAnoEvolucaoNfHome(ultimoAno);
        $('#filtro-data-emissao-evolucao-nf-home').val('');
        $('#filtro-tomador-evolucao-nf-home').val('');
        var $grupo = $('#filtro-grupo-economico-evolucao-nf-home');
        $grupo.val(null);
        if (selectGrupoEconomicoEvolucaoNfInicializado) {
            $grupo.trigger('change');
        }
    }

    function inicializarFiltroGrupoEconomicoEvolucaoNfHome() {
        var $sel = $('#filtro-grupo-economico-evolucao-nf-home');
        if (!$sel.length || !$.fn.select2 || selectGrupoEconomicoEvolucaoNfInicializado) {
            return;
        }
        $sel.select2({
            theme: 'bootstrap-5',
            allowClear: true,
            width: '100%',
            closeOnSelect: false,
            placeholder: 'Selecione grupo(s) econômico(s)...',
            dropdownParent: $('#painel-evolucao-home')
        });
        selectGrupoEconomicoEvolucaoNfInicializado = true;
    }

    function ultimoAnoEvolucaoMovHome() {
        var anos = [];
        $('#filtro-ano-evolucao-mov-home option').each(function() {
            var valor = $.trim($(this).val() || '');
            if (valor) {
                anos.push(parseInt(valor, 10));
            }
        });
        if (anos.length) {
            return String(Math.max.apply(null, anos));
        }
        return '';
    }

    function preencherPeriodoAnoEvolucaoMovHome(ano) {
        if (ano) {
            $('#filtro-periodo-inicio-evolucao-mov-home').val(ano + '-01-01');
            $('#filtro-periodo-fim-evolucao-mov-home').val(ano + '-12-31');
            return;
        }
        $('#filtro-periodo-inicio-evolucao-mov-home').val('');
        $('#filtro-periodo-fim-evolucao-mov-home').val('');
    }

    function aplicarConsultaPadraoEvolucaoMovHome() {
        var ultimoAno = ultimoAnoEvolucaoMovHome();
        $('#filtro-ano-evolucao-mov-home').val(ultimoAno);
        preencherPeriodoAnoEvolucaoMovHome(ultimoAno);
        $('#filtro-data-evolucao-mov-home').val('');
        $('#filtro-banco-evolucao-mov-home').val('');
        var $tipo = $('#filtro-tipo-evento-evolucao-mov-home');
        $tipo.val(null);
        if (selectTipoEventoEvolucaoMovInicializado) {
            $tipo.trigger('change');
        }
        $('#filtro-tipo-grafico-evolucao-mov-home').val('emissao');
    }

    function inicializarFiltroTipoEventoEvolucaoMovHome() {
        var $sel = $('#filtro-tipo-evento-evolucao-mov-home');
        if (!$sel.length || !$.fn.select2 || selectTipoEventoEvolucaoMovInicializado) {
            return;
        }
        $sel.select2({
            theme: 'bootstrap-5',
            allowClear: true,
            width: '100%',
            closeOnSelect: false,
            placeholder: 'Selecione tipo(s) de evento...',
            dropdownParent: $('#painel-evolucao-home')
        });
        selectTipoEventoEvolucaoMovInicializado = true;
    }

    function atualizarOpcoesFiltroEvolucaoMovHome(anos, bancos, tipos) {
        var $ano = $('#filtro-ano-evolucao-mov-home');
        var $banco = $('#filtro-banco-evolucao-mov-home');
        var $tipo = $('#filtro-tipo-evento-evolucao-mov-home');
        if (!$ano.length || !$banco.length) {
            return;
        }
        var anoAtual = $ano.val();
        var bancoAtual = $banco.val();
        var tiposAtuais = $tipo.val() || [];
        $ano.find('option:not(:first)').remove();
        (anos || []).forEach(function(ano) {
            $ano.append($('<option></option>').val(ano).text(ano));
        });
        if (anoAtual && $ano.find('option[value="' + anoAtual + '"]').length) {
            $ano.val(anoAtual);
        } else if (!anoAtual) {
            var ultimoAno = ultimoAnoEvolucaoMovHome();
            if (ultimoAno) {
                $ano.val(ultimoAno);
                if (!$('#filtro-periodo-inicio-evolucao-mov-home').val()) {
                    preencherPeriodoAnoEvolucaoMovHome(ultimoAno);
                }
            }
        }
        $banco.find('option:not(:first)').remove();
        (bancos || []).forEach(function(nome) {
            var texto = String(nome || '').trim();
            if (texto) {
                $banco.append($('<option></option>').val(texto).text(texto));
            }
        });
        if (bancoAtual && $banco.find('option[value="' + bancoAtual + '"]').length) {
            $banco.val(bancoAtual);
        }
        if ($tipo.length) {
            $tipo.empty();
            (tipos || []).forEach(function(nome) {
                var texto = String(nome || '').trim();
                if (texto) {
                    $tipo.append($('<option></option>').val(texto).text(texto));
                }
            });
            var validos = (tiposAtuais || []).filter(function(item) {
                return $tipo.find('option').filter(function() {
                    return $(this).val() === item;
                }).length > 0;
            });
            $tipo.val(validos.length ? validos : null);
            if ($tipo.hasClass('select2-hidden-accessible')) {
                $tipo.trigger('change.select2');
            }
        }
    }

    function filtrosEvolucaoMovHome() {
        return {
            ano: $('#filtro-ano-evolucao-mov-home').val() || '',
            periodo_inicio: $('#filtro-periodo-inicio-evolucao-mov-home').val() || '',
            periodo_fim: $('#filtro-periodo-fim-evolucao-mov-home').val() || '',
            data: $('#filtro-data-evolucao-mov-home').val() || '',
            banco: $('#filtro-banco-evolucao-mov-home').val() || '',
            tipos_evento: $('#filtro-tipo-evento-evolucao-mov-home').val() || [],
            tipo_grafico: tipoGraficoEvolucaoMovHome()
        };
    }

    function atualizarOpcoesFiltroEvolucaoNfHome(anos, tomadores, grupos) {
        var $ano = $('#filtro-ano-evolucao-nf-home');
        var $tomador = $('#filtro-tomador-evolucao-nf-home');
        var $grupo = $('#filtro-grupo-economico-evolucao-nf-home');
        if (!$ano.length || !$tomador.length) {
            return;
        }
        var anoAtual = $ano.val();
        var tomadorAtual = $tomador.val();
        var gruposAtuais = $grupo.val() || [];
        $ano.find('option:not(:first)').remove();
        (anos || []).forEach(function(ano) {
            $ano.append($('<option></option>').val(ano).text(ano));
        });
        if (anoAtual && $ano.find('option[value="' + anoAtual + '"]').length) {
            $ano.val(anoAtual);
        }
        $tomador.find('option:not(:first)').remove();
        (tomadores || []).forEach(function(nome) {
            $tomador.append($('<option></option>').val(nome).text(nome));
        });
        if (tomadorAtual && $tomador.find('option[value="' + tomadorAtual + '"]').length) {
            $tomador.val(tomadorAtual);
        }
        if ($grupo.length) {
            $grupo.empty();
            (grupos || []).forEach(function(nome) {
                var texto = String(nome || '').trim();
                if (texto) {
                    $grupo.append($('<option></option>').val(texto).text(texto));
                }
            });
            var validos = (gruposAtuais || []).filter(function(item) {
                return $grupo.find('option').filter(function() {
                    return $(this).val() === item;
                }).length > 0;
            });
            $grupo.val(validos.length ? validos : null);
            if ($grupo.hasClass('select2-hidden-accessible')) {
                $grupo.trigger('change.select2');
            }
        }
    }

    function linhasFiltradasEvolucaoNfHome() {
        var inicio = $('#filtro-periodo-inicio-evolucao-nf-home').val() || '';
        var fim = $('#filtro-periodo-fim-evolucao-nf-home').val() || '';
        if (inicio && fim && inicio > fim) {
            var troca = inicio;
            inicio = fim;
            fim = troca;
        }
        var tomador = String($('#filtro-tomador-evolucao-nf-home').val() || '').trim();
        var grupos = $('#filtro-grupo-economico-evolucao-nf-home').val() || [];
        var mapa = {};
        (Array.isArray(grupos) ? grupos : [grupos]).forEach(function(grupo) {
            var texto = String(grupo || '').trim();
            if (texto) {
                mapa[texto.toLocaleUpperCase('pt-BR')] = true;
            }
        });
        var temGrupo = Object.keys(mapa).length > 0;
        return (consultaNfLinhasTotaisHome || []).filter(function(item) {
            var iso = dataEmissaoIsoNfHome(item);
            if (!iso) {
                return false;
            }
            if (inicio && iso < inicio) {
                return false;
            }
            if (fim && iso > fim) {
                return false;
            }
            if (tomador && String((item && item.nome_tomador) || '').trim() !== tomador) {
                return false;
            }
            if (temGrupo) {
                var grupoItem = String((item && item.grupo_economico) || '').trim();
                if (!grupoItem || !mapa[grupoItem.toLocaleUpperCase('pt-BR')]) {
                    return false;
                }
            }
            return true;
        });
    }

    function atualizarTotalizadorGrupoEvolucaoNfHome() {
        var dados = linhasFiltradasEvolucaoNfHome();
        var grupos = {};
        var chaves = [];
        var qtdGeral = 0;
        var valorGeral = 0;
        var avariasGeral = 0;
        var comprasGeral = 0;
        dados.forEach(function(item) {
            var chave = String((item && item.grupo_economico) || '').trim() || 'Sem grupo';
            if (!grupos[chave]) {
                grupos[chave] = { qtd: 0, valor: 0, avarias: 0, compras: 0 };
                chaves.push(chave);
            }
            var valor = valorNotaNfHome(item);
            var avarias = descontoCampoNfHome(item, 'desconto_avarias');
            var compras = descontoCampoNfHome(item, 'desconto_compras');
            grupos[chave].qtd += 1;
            grupos[chave].valor += valor;
            grupos[chave].avarias += avarias;
            grupos[chave].compras += compras;
            qtdGeral += 1;
            valorGeral += valor;
            avariasGeral += avarias;
            comprasGeral += compras;
        });
        chaves.sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR');
        });
        var $corpo = $('#tbody-totalizador-grupo-evolucao-nf-home');
        var $rodape = $('#tfoot-totalizador-grupo-evolucao-nf-home');
        if (!chaves.length) {
            $corpo.html('<tr><td colspan="5" class="text-center text-muted">Nenhum registro</td></tr>');
            $rodape.empty();
            return;
        }
        var html = '';
        chaves.forEach(function(chave) {
            var grupo = grupos[chave];
            html += '<tr>' +
                '<td>' + $('<div>').text(chave).html() + '</td>' +
                '<td>' + formatarNumeroManHome(grupo.qtd) + '</td>' +
                '<td>' + formatarMoedaHome(grupo.valor) + '</td>' +
                '<td>' + formatarMoedaHome(grupo.avarias) + '</td>' +
                '<td>' + formatarMoedaHome(grupo.compras) + '</td>' +
            '</tr>';
        });
        $corpo.html(html);
        $rodape.html(
            '<tr>' +
                '<td>Total</td>' +
                '<td>' + formatarNumeroManHome(qtdGeral) + '</td>' +
                '<td>' + formatarMoedaHome(valorGeral) + '</td>' +
                '<td>' + formatarMoedaHome(avariasGeral) + '</td>' +
                '<td>' + formatarMoedaHome(comprasGeral) + '</td>' +
            '</tr>'
        );
    }

    function filtrosEvolucaoTransportadoraHome() {
        return {
            periodo_inicio: $('#filtro-periodo-inicio-evolucao-nf-home').val() || '',
            periodo_fim: $('#filtro-periodo-fim-evolucao-nf-home').val() || '',
            tomador: $('#filtro-tomador-evolucao-nf-home').val() || '',
            grupos_economicos: $('#filtro-grupo-economico-evolucao-nf-home').val() || [],
            tipo_grafico: tipoGraficoEvolucaoNfHome()
        };
    }

    function nomeEmpresaEvolucaoHome() {
        if (consultaEvolucaoHome === 'nfe') {
            var $optTomador = $('#filtro-tomador-evolucao-nf-home option:selected');
            var nomeTomador = $.trim($optTomador.text() || '');
            if (!$optTomador.val() || !nomeTomador || nomeTomador.toLowerCase() === 'todos') {
                return 'Todas as notas';
            }
            return nomeTomador;
        }
        if (consultaEvolucaoHome === 'movimentacao') {
            var $optBanco = $('#filtro-banco-evolucao-mov-home option:selected');
            var nomeBanco = $.trim($optBanco.text() || '');
            if (!$optBanco.val() || !nomeBanco || nomeBanco.toLowerCase() === 'todos') {
                return 'Todas as movimentações';
            }
            return nomeBanco;
        }
        var $opt = $('#filtro-empresa-evolucao-home option:selected');
        var nome = $.trim($opt.text() || '');
        if (!$opt.val() || !nome || nome.toLowerCase() === 'todas') {
            return 'Todas as empresas';
        }
        return nome;
    }

    function tipoGraficoEvolucaoManifestoHome() {
        var tipo = $.trim($('#filtro-tipo-grafico-evolucao-manifesto-home').val() || '');
        if (tipo === 'volume' || tipo === 'registros') {
            return tipo;
        }
        return 'peso';
    }

    function metricasEvolucaoManifestoHome(tipo) {
        if (tipo === 'volume') {
            return { label: 'Volume', formato: 'volume', titulo: 'Total mensal em barras por volume' };
        }
        if (tipo === 'registros') {
            return { label: 'Registros', formato: 'quantidade', titulo: 'Total mensal em barras por registros' };
        }
        return { label: 'Peso', formato: 'peso', titulo: 'Total mensal em barras por peso' };
    }

    function preencherFiltrosEvolucaoManifestoHome(dados) {
        dados = Array.isArray(dados) ? dados : [];
        var destinoAtual = String($('#filtro-evo-man-destino').val() || '');
        var empresaAtual = String($('#filtro-evo-man-empresa').val() || '');
        var destinos = [];
        var empresas = [];
        dados.forEach(function(item) {
            var destino = String((item && (item.destino || item.entrega)) || '').trim();
            var empresa = String((item && item.empresa) || '').trim();
            if (destino && destinos.indexOf(destino) < 0) {
                destinos.push(destino);
            }
            if (empresa && empresas.indexOf(empresa) < 0) {
                empresas.push(empresa);
            }
        });
        destinos.sort(function(a, b) { return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' }); });
        empresas.sort(function(a, b) { return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' }); });
        var htmlDestino = '<option value="">Todos</option>';
        destinos.forEach(function(destino) {
            htmlDestino += '<option value="' + escapeAttrHome(destino) + '">' + textoRteHome(destino) + '</option>';
        });
        var htmlEmpresa = '<option value="">Todas</option>';
        empresas.forEach(function(empresa) {
            htmlEmpresa += '<option value="' + escapeAttrHome(empresa) + '">' + textoRteHome(empresa) + '</option>';
        });
        $('#filtro-evo-man-destino').html(htmlDestino);
        $('#filtro-evo-man-empresa').html(htmlEmpresa);
        if (destinoAtual) {
            $('#filtro-evo-man-destino').val(destinoAtual);
        }
        if (empresaAtual) {
            $('#filtro-evo-man-empresa').val(empresaAtual);
        }
    }

    function filtrarRegistrosEvolucaoManifestoHome(dados) {
        dados = Array.isArray(dados) ? dados : [];
        var inicio = String($('#filtro-evo-man-data-inicio').val() || '').trim();
        var fim = String($('#filtro-evo-man-data-fim').val() || '').trim();
        if (inicio && fim && inicio > fim) {
            var troca = inicio;
            inicio = fim;
            fim = troca;
        }
        var destinoFiltro = String($('#filtro-evo-man-destino').val() || '').trim();
        var empresaFiltro = String($('#filtro-evo-man-empresa').val() || '').trim();
        return dados.filter(function(item) {
            var iso = dataChegadaIsoHome(item);
            if (inicio && (!iso || iso < inicio)) {
                return false;
            }
            if (fim && (!iso || iso > fim)) {
                return false;
            }
            if (destinoFiltro) {
                var destino = String((item && (item.destino || item.entrega)) || '').trim();
                if (destino !== destinoFiltro) {
                    return false;
                }
            }
            if (empresaFiltro) {
                var empresa = String((item && item.empresa) || '').trim();
                if (empresa !== empresaFiltro) {
                    return false;
                }
            }
            return true;
        });
    }

    function serieMensalEvolucaoManifestoHome(dados, tipo) {
        var porMes = {};
        var menor = '';
        var maior = '';
        (Array.isArray(dados) ? dados : []).forEach(function(item) {
            var iso = dataChegadaIsoHome(item);
            if (!iso || iso.length < 7) {
                return;
            }
            var chave = iso.slice(0, 7);
            if (!porMes[chave]) {
                porMes[chave] = { qtd: 0, peso: 0, volume: 0 };
            }
            porMes[chave].qtd += 1;
            porMes[chave].peso += pesoManHome(item);
            porMes[chave].volume += volumeManHome(item);
            if (!menor || chave < menor) {
                menor = chave;
            }
            if (!maior || chave > maior) {
                maior = chave;
            }
        });
        var labels = [];
        var valores = [];
        if (!menor || !maior) {
            return { labels: labels, valores: valores, total: 0 };
        }
        var partes = menor.split('-');
        var ano = parseInt(partes[0], 10);
        var mes = parseInt(partes[1], 10);
        var limite = maior;
        var guard = 0;
        while (guard < 240) {
            var chaveMes = ano + '-' + String(mes).padStart(2, '0');
            var grupo = porMes[chaveMes] || { qtd: 0, peso: 0, volume: 0 };
            var valor = tipo === 'registros' ? grupo.qtd : (tipo === 'volume' ? grupo.volume : grupo.peso);
            labels.push(nomeMesManifestoHome(mes) + '/' + ano);
            valores.push(Math.round(valor * 100) / 100);
            if (chaveMes >= limite) {
                break;
            }
            mes += 1;
            if (mes > 12) {
                mes = 1;
                ano += 1;
            }
            guard += 1;
        }
        var total = valores.reduce(function(soma, valor) { return soma + valor; }, 0);
        return { labels: labels, valores: valores, total: total };
    }

    function atualizarTotalizadoresEvolucaoManifestoHome(dados) {
        atualizarTotalizadorAgrupadoManifestoHome(
            dados,
            '#tbody-totalizador-destino-evolucao-man',
            '#tfoot-totalizador-destino-evolucao-man',
            destinoRteHome
        );
        atualizarTotalizadorAgrupadoManifestoHome(
            dados,
            '#tbody-totalizador-empresa-evolucao-man',
            '#tfoot-totalizador-empresa-evolucao-man',
            function(item) {
                var empresa = String((item && item.empresa) || '').trim();
                return empresa || 'Sem empresa';
            },
            false,
            true
        );
    }

    function desenharGraficoEvolucaoManifestoHome(filtrados) {
        var tipo = tipoGraficoEvolucaoManifestoHome();
        var meta = metricasEvolucaoManifestoHome(tipo);
        var serie = serieMensalEvolucaoManifestoHome(filtrados, tipo);
        var media = serie.labels.length ? serie.total / serie.labels.length : 0;
        var totalFmt = formatarValorEvolucaoHome(serie.total, meta.formato);
        var canvas = document.getElementById('canvas-evolucao-home');
        if (graficoEvolucaoHome) {
            graficoEvolucaoHome.destroy();
            graficoEvolucaoHome = null;
        }
        ultimoResultadoEvolucaoHome = {
            comparativo: false,
            tipoGrafico: 'mensal',
            titulo: meta.titulo,
            metricLabel: meta.label,
            formato: meta.formato,
            labels: serie.labels,
            valores: serie.valores,
            total: serie.total,
            media: media,
            resumo: filtrados.length + ' registro(s) · ' + serie.labels.length + ' mês(es) · Total: ' + totalFmt
        };
        renderizarTabelaResultadoEvolucaoHome(ultimoResultadoEvolucaoHome);
        $('#titulo-resultado-evolucao-home').text(meta.label);
        $('#total-resultado-evolucao-home').text(totalFmt);
        $('#titulo-tipo-grafico-evolucao-home').text(meta.titulo);
        $('#resumo-evolucao-home').text(ultimoResultadoEvolucaoHome.resumo);
        if (!canvas || typeof Chart === 'undefined') {
            return;
        }
        graficoEvolucaoHome = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: serie.labels,
                datasets: [{
                    type: 'bar',
                    label: meta.label,
                    data: serie.valores,
                    backgroundColor: 'rgba(23, 162, 184, 0.55)',
                    borderColor: 'rgba(23, 162, 184, 1)',
                    borderWidth: 1,
                    datalabels: {
                        display: true,
                        anchor: 'end',
                        align: 'top',
                        offset: 2,
                        clamp: true,
                        color: '#cdeff5',
                        font: { size: 11, weight: '700' },
                        formatter: function(value) {
                            return formatarValorEvolucaoHome(value, meta.formato);
                        }
                    }
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 24 } },
                plugins: {
                    legend: { display: false },
                    title: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                var valor = ctx.parsed && ctx.parsed.y != null ? ctx.parsed.y : ctx.parsed;
                                return meta.label + ': ' + formatarValorEvolucaoHome(valor, meta.formato);
                            }
                        }
                    },
                    datalabels: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#dbe7f3',
                            callback: function(value) {
                                return formatarValorEvolucaoHome(value, meta.formato);
                            }
                        },
                        grid: { color: 'rgba(219, 231, 243, 0.12)' }
                    },
                    x: {
                        ticks: { color: '#dbe7f3', maxRotation: 45, minRotation: 0 },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    function periodoMesCorrenteEvolucaoManifestoHome() {
        var hoje = new Date();
        var ano = hoje.getFullYear();
        var mes = hoje.getMonth();
        var ultimoDia = new Date(ano, mes + 1, 0).getDate();
        var mesTexto = String(mes + 1).padStart(2, '0');
        return {
            inicio: ano + '-' + mesTexto + '-01',
            fim: ano + '-' + mesTexto + '-' + String(ultimoDia).padStart(2, '0')
        };
    }

    function aplicarMesCorrenteEvolucaoManifestoHome() {
        var periodo = periodoMesCorrenteEvolucaoManifestoHome();
        $('#filtro-evo-man-data-inicio').val(periodo.inicio);
        $('#filtro-evo-man-data-fim').val(periodo.fim);
        $('#filtro-evo-man-empresa, #filtro-evo-man-destino').val('');
    }

    function carregarEvolucaoManifestoHome() {
        if ((consultaEvolucaoHome || '') !== 'manifesto') {
            return;
        }
        var desenhar = function() {
            preencherFiltrosEvolucaoManifestoHome(consultaManTodosHome);
            var filtrados = filtrarRegistrosEvolucaoManifestoHome(consultaManTodosHome);
            atualizarTotalizadoresEvolucaoManifestoHome(filtrados);
            desenharGraficoEvolucaoManifestoHome(filtrados);
        };
        if (Array.isArray(consultaManTodosHome) && consultaManTodosHome.length) {
            desenhar();
            return;
        }
        if (!routeManAgrupadosHome) {
            desenhar();
            return;
        }
        $.ajax({
            url: routeManAgrupadosHome,
            type: 'GET',
            success: function(response) {
                if (response && response.success && Array.isArray(response.linhas_totais)) {
                    consultaManLinhasTotaisHome = response.linhas_totais;
                    consultaManTodosHome = response.linhas_totais.slice();
                }
            },
            complete: desenhar
        });
    }

    function carregarEvolucaoGraficaHome() {
        var modo = consultaEvolucaoHome || (isGestaoTransportesHome ? 'nfe' : 'telefonia');
        if (modo === 'manifesto') {
            carregarEvolucaoManifestoHome();
            return;
        }
        var isGraficoNf = modo === 'nfe';
        var isGraficoMov = modo === 'movimentacao';
        var isTransportadora = isGraficoNf || isGraficoMov;
        var metric = isTransportadora ? 'valor_total' : ($('#filtro-metric-evolucao-home').val() || 'valor_empresa');
        var labelMetric = isGraficoMov
            ? 'Saldo (crédito − débito)'
            : (isGraficoNf ? 'Valor total' : labelMetricEvolucaoHome(metric));
        var isComparativo = !isTransportadora && metric === 'voz_x_dados';
        var urlEvolucao = '{{ route("home.evolucao-grafica") }}';
        var dataEvolucao = {
            id_empresa: $('#filtro-empresa-evolucao-home').val() || '',
            id_conta: $('#filtro-conta-evolucao-home').val() || '',
            telefone: $('#filtro-telefone-evolucao-home').val() || '',
            data_inicio: $('#filtro-vencimento-inicio-evolucao-home').val() || '',
            data_fim: $('#filtro-vencimento-fim-evolucao-home').val() || '',
            metric: metric
        };
        if (isGraficoNf) {
            urlEvolucao = routeEvolucaoTransportadoraHome;
            dataEvolucao = filtrosEvolucaoTransportadoraHome();
            atualizarTotalizadorGrupoEvolucaoNfHome();
        } else if (isGraficoMov) {
            urlEvolucao = routeEvolucaoMovHome;
            dataEvolucao = filtrosEvolucaoMovHome();
        }
        $('#titulo-resultado-evolucao-home').text(labelMetric);
        $('#total-resultado-evolucao-home').text('...');
        $('#titulo-tipo-grafico-evolucao-home').text(tituloGraficoEvolucaoHome(labelMetric, metric));
        $('#resumo-evolucao-home').html('<i class="fas fa-spinner fa-spin me-1"></i>Carregando gráfico...');

        if (!urlEvolucao) {
            $('#resumo-evolucao-home').text('Rota da evolução gráfica não encontrada.');
            return;
        }

        $.ajax({
            url: urlEvolucao,
            type: 'GET',
            data: dataEvolucao,
            success: function(response) {
                if (isGraficoNf && Array.isArray(response.anos) && Array.isArray(response.tomadores)) {
                    atualizarOpcoesFiltroEvolucaoNfHome(response.anos, response.tomadores, response.grupos_economicos || []);
                }
                if (isGraficoMov && Array.isArray(response.anos)) {
                    atualizarOpcoesFiltroEvolucaoMovHome(response.anos, response.bancos || [], response.tipos_evento || []);
                }
                if (!response.success) {
                    ultimoResultadoEvolucaoHome = null;
                    $('#resumo-evolucao-home').text('Não foi possível carregar a evolução gráfica.');
                    $('#total-resultado-evolucao-home').text(formatarValorEvolucaoHome(0, formatoPadraoMetricHome(metric)));
                    renderizarTabelaResultadoEvolucaoHome(null);
                    return;
                }

                var labelsBase = response.labels || [];
                var metricLabel = response.metric_label || labelMetric;
                var formato = response.formato || formatoPadraoMetricHome(metric);
                var qtdPeriodos = response.qtd_periodos != null ? response.qtd_periodos : labelsBase.length;
                var tipoGrafico = response.tipo_grafico || (isComparativo ? 'comparativo' : 'evolucao');
                var canvas = document.getElementById('canvas-evolucao-home');
                if (!canvas) {
                    return;
                }

                if (graficoEvolucaoHome) {
                    graficoEvolucaoHome.destroy();
                    graficoEvolucaoHome = null;
                }

                if (isTransportadora && (tipoGrafico === 'tomador' || tipoGrafico === 'banco')) {
                    var nomeCat = tipoGrafico === 'banco' ? 'banco' : 'tomador';
                    var nomeCats = tipoGrafico === 'banco' ? 'banco(s)' : 'tomador(es)';
                    var valoresTomador = (response.valores || []).map(function(v) { return parseFloat(v) || 0; });
                    var participacoesTomador = (response.participacoes || []).map(function(v) { return parseFloat(v) || 0; });
                    var totalTomador = response.total || 0;
                    var totalTomadorFmt = formatarValorEvolucaoHome(totalTomador, formato);
                    var qtdTomadores = valoresTomador.length;
                    var resumoTomador = metricLabel + ' por ' + nomeCat + ' · ' +
                        qtdTomadores + ' ' + nomeCats + ' · ' +
                        'Total: ' + totalTomadorFmt;
                    var tituloTomador = tituloGraficoEvolucaoHome(metricLabel, metric);

                    ultimoResultadoEvolucaoHome = {
                        comparativo: false,
                        tipoGrafico: tipoGrafico,
                        titulo: tituloTomador,
                        metricLabel: metricLabel,
                        formato: formato,
                        labels: labelsBase,
                        valores: valoresTomador,
                        participacoes: participacoesTomador,
                        total: totalTomador,
                        media: typeof response.media === 'number' ? response.media : 0,
                        resumo: resumoTomador
                    };
                    renderizarTabelaResultadoEvolucaoHome(ultimoResultadoEvolucaoHome);

                    $('#titulo-resultado-evolucao-home').text(metricLabel);
                    $('#total-resultado-evolucao-home').text(totalTomadorFmt);
                    $('#titulo-tipo-grafico-evolucao-home').text(tituloTomador);
                    $('#resumo-evolucao-home').text(resumoTomador);

                    graficoEvolucaoHome = new Chart(canvas.getContext('2d'), {
                        data: {
                            labels: labelsBase,
                            datasets: [
                                {
                                    type: 'bar',
                                    label: metricLabel,
                                    data: valoresTomador,
                                    backgroundColor: 'rgba(23, 162, 184, 0.55)',
                                    borderColor: 'rgba(23, 162, 184, 1)',
                                    borderWidth: 1,
                                    yAxisID: 'y',
                                    order: 2,
                                    datalabels: {
                                        display: true,
                                        anchor: 'end',
                                        align: 'top',
                                        offset: 2,
                                        clamp: true,
                                        color: '#cdeff5',
                                        font: { size: 9, weight: '700' },
                                        formatter: function(value) {
                                            return formatarValorEvolucaoHome(value, formato);
                                        }
                                    }
                                },
                                {
                                    type: 'line',
                                    label: 'Participação',
                                    data: participacoesTomador,
                                    borderColor: 'rgba(255, 193, 7, 1)',
                                    backgroundColor: 'rgba(255, 193, 7, 0.15)',
                                    borderWidth: 2,
                                    pointRadius: 4,
                                    pointBackgroundColor: 'rgba(255, 193, 7, 0.95)',
                                    tension: 0.25,
                                    fill: false,
                                    yAxisID: 'yPercent',
                                    order: 1,
                                    datalabels: {
                                        display: true,
                                        anchor: 'end',
                                        align: 'bottom',
                                        offset: 4,
                                        color: '#ffe066',
                                        font: { size: 9, weight: '700' },
                                        formatter: function(value) {
                                            return formatarPercentualEvolucaoHome(value);
                                        }
                                    }
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            layout: { padding: { top: 28, right: 16 } },
                            plugins: {
                                title: {
                                    display: true,
                                    text: 'Barras: soma por ' + nomeCat + ' | Linha: participação no total da consulta',
                                    color: '#dbe7f3',
                                    font: { size: 12, weight: '600' },
                                    padding: { bottom: 10 }
                                },
                                legend: { position: 'top' },
                                tooltip: {
                                    callbacks: {
                                        label: function(ctx) {
                                            var v = ctx.parsed.y != null ? ctx.parsed.y : ctx.parsed;
                                            if (ctx.dataset.yAxisID === 'yPercent') {
                                                return ctx.dataset.label + ': ' + formatarPercentualEvolucaoHome(v);
                                            }
                                            return ctx.dataset.label + ': ' + formatarValorEvolucaoHome(v, formato);
                                        }
                                    }
                                },
                                datalabels: { display: false }
                            },
                            scales: {
                                x: {
                                    ticks: {
                                        maxRotation: 45,
                                        minRotation: 0,
                                        autoSkip: true,
                                        callback: function(valor, indice) {
                                            var texto = this.getLabelForValue(valor);
                                            if (texto && String(texto).length > 22) {
                                                return String(texto).substring(0, 20) + '…';
                                            }
                                            return texto;
                                        }
                                    }
                                },
                                y: {
                                    beginAtZero: true,
                                    position: 'left',
                                    ticks: {
                                        callback: function(value) {
                                            return formatarValorEvolucaoHome(value, formato);
                                        }
                                    }
                                },
                                yPercent: {
                                    beginAtZero: true,
                                    position: 'right',
                                    max: 100,
                                    grid: { drawOnChartArea: false },
                                    ticks: {
                                        callback: function(value) {
                                            return formatarPercentualEvolucaoHome(value);
                                        }
                                    }
                                }
                            }
                        }
                    });
                    return;
                }

                if (tipoGrafico === 'comparativo' || isComparativo) {
                    var valoresVoz = (response.valores_voz || []).map(function(v) { return parseInt(v, 10) || 0; });
                    var valoresDados = (response.valores_dados || []).map(function(v) { return parseInt(v, 10) || 0; });
                    var totalVoz = response.total_voz != null ? parseInt(response.total_voz, 10) : valoresVoz.reduce(function(a, b) { return a + b; }, 0);
                    var totalDados = response.total_dados != null ? parseInt(response.total_dados, 10) : valoresDados.reduce(function(a, b) { return a + b; }, 0);
                    var totalVozFmt = formatarValorEvolucaoHome(totalVoz, 'quantidade');
                    var totalDadosFmt = formatarValorEvolucaoHome(totalDados, 'quantidade');
                    var resumoComp = metricLabel + ' por mês · ' +
                        qtdPeriodos + ' mês(es) · ' +
                        'Voz: ' + totalVozFmt + ' · Dados: ' + totalDadosFmt;
                    var tituloComp = tituloGraficoEvolucaoHome(metricLabel, metric);

                    ultimoResultadoEvolucaoHome = {
                        comparativo: true,
                        titulo: tituloComp,
                        metricLabel: metricLabel,
                        formato: 'quantidade',
                        labels: labelsBase,
                        valores_voz: valoresVoz,
                        valores_dados: valoresDados,
                        total_voz: totalVoz,
                        total_dados: totalDados,
                        resumo: resumoComp
                    };
                    renderizarTabelaResultadoEvolucaoHome(ultimoResultadoEvolucaoHome);

                    $('#titulo-resultado-evolucao-home').text(metricLabel);
                    $('#total-resultado-evolucao-home').html(
                        '<span style="font-size:12px;font-weight:600;">Voz ' + totalVozFmt +
                        ' · Dados ' + totalDadosFmt + '</span>'
                    );
                    $('#titulo-tipo-grafico-evolucao-home').text(tituloComp);
                    $('#resumo-evolucao-home').text(resumoComp);

                    graficoEvolucaoHome = new Chart(canvas.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: labelsBase,
                            datasets: [
                                {
                                    label: 'Voz',
                                    data: valoresVoz,
                                    backgroundColor: 'rgba(255, 193, 7, 0.65)',
                                    borderColor: 'rgba(255, 193, 7, 1)',
                                    borderWidth: 1,
                                    datalabels: {
                                        display: true,
                                        anchor: 'end',
                                        align: 'top',
                                        offset: 2,
                                        clamp: true,
                                        color: '#ffe066',
                                        font: { size: 9, weight: '700' },
                                        formatter: function(value) {
                                            return formatarValorEvolucaoHome(value, 'quantidade');
                                        }
                                    }
                                },
                                {
                                    label: 'Dados',
                                    data: valoresDados,
                                    backgroundColor: 'rgba(23, 162, 184, 0.65)',
                                    borderColor: 'rgba(23, 162, 184, 1)',
                                    borderWidth: 1,
                                    datalabels: {
                                        display: true,
                                        anchor: 'end',
                                        align: 'top',
                                        offset: 2,
                                        clamp: true,
                                        color: '#cdeff5',
                                        font: { size: 9, weight: '700' },
                                        formatter: function(value) {
                                            return formatarValorEvolucaoHome(value, 'quantidade');
                                        }
                                    }
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            layout: { padding: { top: 28, right: 16 } },
                            plugins: {
                                title: {
                                    display: true,
                                    text: 'Quantidade de registros por mês — Voz x Dados',
                                    color: '#dbe7f3',
                                    font: { size: 12, weight: '600' },
                                    padding: { bottom: 10 }
                                },
                                legend: { position: 'top' },
                                tooltip: {
                                    callbacks: {
                                        label: function(ctx) {
                                            var v = ctx.parsed.y != null ? ctx.parsed.y : ctx.parsed;
                                            return ctx.dataset.label + ': ' + formatarValorEvolucaoHome(v, 'quantidade');
                                        }
                                    }
                                },
                                datalabels: { display: false }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0,
                                        callback: function(value) {
                                            return formatarValorEvolucaoHome(value, 'quantidade');
                                        }
                                    }
                                }
                            }
                        }
                    });
                    return;
                }

                var valoresBase = (response.valores || []).map(function(v) { return parseFloat(v) || 0; });
                var idcsBase = Array.isArray(response.idcs) ? response.idcs : [];
                var idcTotal = response.idc;
                var total = response.total || 0;
                var totalFormatado = formatarValorEvolucaoHome(total, formato);
                var media = typeof response.media === 'number'
                    ? response.media
                    : (valoresBase.length
                        ? (valoresBase.reduce(function(acc, v) { return acc + v; }, 0) / valoresBase.length)
                        : 0);
                var mediaArredondada = Math.round(media * 100) / 100;
                var mediaFormatada = formatarValorEvolucaoHome(mediaArredondada, formato);

                var labels = labelsBase.slice();
                var valoresBarras = valoresBase.slice();
                var valoresLinha = valoresBase.slice();
                if (labelsBase.length) {
                    labels.push('Média');
                    valoresBarras.push(null);
                    valoresLinha.push(mediaArredondada);
                }

                var resumoEvol = isTransportadora
                    ? (metricLabel + ' por mês · ' +
                        qtdPeriodos + ' mês(es) · ' +
                        'Total: ' + totalFormatado + ' · ' +
                        'Média: ' + mediaFormatada)
                    : (metricLabel + ' por vencimento · ' +
                    qtdPeriodos + ' período(s) · ' +
                    'Total: ' + totalFormatado + ' · ' +
                    'Média: ' + mediaFormatada);
                var tituloEvol = tituloGraficoEvolucaoHome(metricLabel, metric);

                ultimoResultadoEvolucaoHome = {
                    comparativo: false,
                    titulo: tituloEvol,
                    metricLabel: metricLabel,
                    formato: formato,
                    labels: labelsBase,
                    valores: valoresBase,
                    idcs: isTransportadora ? idcsBase : undefined,
                    idc: isTransportadora ? idcTotal : undefined,
                    total: total,
                    media: mediaArredondada,
                    resumo: resumoEvol
                };
                renderizarTabelaResultadoEvolucaoHome(ultimoResultadoEvolucaoHome);

                $('#titulo-resultado-evolucao-home').text(metricLabel);
                $('#total-resultado-evolucao-home').text(totalFormatado);
                $('#titulo-tipo-grafico-evolucao-home').text(tituloEvol);
                $('#resumo-evolucao-home').text(resumoEvol);

                graficoEvolucaoHome = new Chart(canvas.getContext('2d'), {
                    data: {
                        labels: labels,
                        datasets: [
                            {
                                type: 'bar',
                                label: metricLabel,
                                data: valoresBarras,
                                backgroundColor: 'rgba(23, 162, 184, 0.55)',
                                borderColor: 'rgba(23, 162, 184, 1)',
                                borderWidth: 1,
                                order: 2,
                                datalabels: isTransportadora ? {
                                    labels: {
                                        valor: {
                                            display: function(ctx) {
                                                return ctx.dataset.data[ctx.dataIndex] != null;
                                            },
                                            anchor: 'end',
                                            align: 'top',
                                            offset: 2,
                                            clamp: true,
                                            color: '#cdeff5',
                                            font: { size: 9, weight: '700' },
                                            formatter: function(value) {
                                                return value == null ? '' : formatarValorEvolucaoHome(value, formato);
                                            }
                                        },
                                        idc: {
                                            display: function(ctx) {
                                                return ctx.dataset.data[ctx.dataIndex] != null;
                                            },
                                            anchor: 'center',
                                            align: 'center',
                                            color: '#ffe066',
                                            font: { size: 11, weight: '700' },
                                            textStrokeColor: 'rgba(11, 22, 40, 0.65)',
                                            textStrokeWidth: 3,
                                            formatter: function(value, ctx) {
                                                return formatarIdcHome(idcsBase[ctx.dataIndex]).texto;
                                            }
                                        }
                                    }
                                } : {
                                    display: function(ctx) {
                                        return ctx.dataset.data[ctx.dataIndex] != null;
                                    },
                                    anchor: 'end',
                                    align: 'top',
                                    offset: 2,
                                    clamp: true,
                                    color: '#cdeff5',
                                    font: { size: 9, weight: '700' },
                                    formatter: function(value) {
                                        return value == null ? '' : formatarValorEvolucaoHome(value, formato);
                                    }
                                }
                            },
                            {
                                type: 'line',
                                label: 'Evolução (média: ' + mediaFormatada + ')',
                                data: valoresLinha,
                                borderColor: 'rgba(255, 193, 7, 1)',
                                backgroundColor: 'rgba(255, 193, 7, 0.15)',
                                borderWidth: 2,
                                pointRadius: function(ctx) {
                                    return ctx.dataIndex === valoresLinha.length - 1 ? 5 : 3;
                                },
                                pointBackgroundColor: function(ctx) {
                                    return ctx.dataIndex === valoresLinha.length - 1
                                        ? 'rgba(255, 193, 7, 1)'
                                        : 'rgba(255, 193, 7, 0.9)';
                                },
                                tension: 0.25,
                                fill: false,
                                spanGaps: false,
                                order: 1,
                                datalabels: {
                                    display: function(ctx) {
                                        return ctx.dataIndex === valoresLinha.length - 1;
                                    },
                                    anchor: 'end',
                                    align: 'right',
                                    offset: 8,
                                    color: '#ffe066',
                                    backgroundColor: 'rgba(0,0,0,0.35)',
                                    borderRadius: 4,
                                    padding: 4,
                                    font: { size: 10, weight: '700' },
                                    formatter: function() {
                                        return 'Média\n' + mediaFormatada;
                                    }
                                }
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 28, right: 56 } },
                        plugins: {
                            title: {
                                display: true,
                                text: isTransportadora
                                    ? 'Barras: Valor total por mês | Linha: evolução com média apurada'
                                    : ('Barras: ' + metricLabel + ' por vencimento | Linha: evolução com média apurada'),
                                color: '#dbe7f3',
                                font: { size: 12, weight: '600' },
                                padding: { bottom: 10 }
                            },
                            legend: { position: 'top' },
                                tooltip: {
                                    callbacks: {
                                        label: function(ctx) {
                                            var v = ctx.parsed.y != null ? ctx.parsed.y : ctx.parsed;
                                            if (v == null) {
                                                return ctx.dataset.label + ': -';
                                            }
                                            var texto = ctx.dataset.label + ': ' + formatarValorEvolucaoHome(v, formato);
                                            if (isTransportadora && ctx.dataset.type === 'bar' && ctx.dataIndex < idcsBase.length) {
                                                return [texto, 'IDC: ' + formatarIdcHome(idcsBase[ctx.dataIndex]).texto];
                                            }
                                            return texto;
                                        }
                                    }
                                },
                            datalabels: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return formatarValorEvolucaoHome(value, formato);
                                    }
                                }
                            }
                        }
                    }
                });
            },
            error: function() {
                ultimoResultadoEvolucaoHome = null;
                $('#resumo-evolucao-home').text('Erro ao carregar a evolução gráfica.');
                $('#total-resultado-evolucao-home').text('R$ 0,00');
                renderizarTabelaResultadoEvolucaoHome(null);
            }
        });
    }

    try {
        if (isGestaoTransportesHome) {
            bindExpandirAnoNfHome();
            if (consultaTransportesHome === 'nfe') {
                aplicarVisualConsultaNfHome();
            }
        } else {
            bindExpandirContaHome();
            inicializarFiltrosHistoricoHome();
        }
    } catch (errInitHome) {
        console.error('Erro ao inicializar filtros da Home:', errInitHome);
    }

    $('#btn-filtrar-historico-home').on('click', function() {
        aplicarFiltroHistoricoHomeAtual();
    });

    $('#btn-limpar-historico-home').on('click', function() {
        limparFiltrosHistoricoHome();
    });

    $('#btn-gerar-pdf-evolucao-home').on('click', function() {
        abrirExportacaoPdfEvolucaoHome();
    });

    function mostrarEntradaComercialHome() {
        $('#filtros-consulta-manifesto-home, #filtros-consulta-nfe-home, #filtros-consulta-mov-home, #linha-totais-consulta-manifesto-home, #barra-voltar-consulta-home').addClass('d-none');
        $('#envoltorio-tabela-historico-home').addClass('d-none');
        $('#totalizador-cnpj-comercial-home').removeClass('d-none');
    }

    function restaurarConsultaManHome() {
        if (aberturaComercialHome) {
            mostrarEntradaComercialHome();
            return;
        }
        consultaMesManAtualHome = { ano: null, mes: null, rotulo: '' };
        manifestoCsConsultaMesHome = [];
        mostrarFiltrosConsultaManifestoHome('manifestos');
        preencherFiltroDestinoManifestoHome(consultaManTodosHome);
        var filtrados = dadosManifestoCsFiltradosHome();
        renderizarAgrupamentoManHome(agruparManifestosCsHome(filtrados), filtrados);
        $('#barra-voltar-consulta-home').addClass('d-none');
        $('#titulo-consulta-home').text('');
        $('#btn-cadastrar-nota-historico-home').addClass('d-none');
        $('#btn-cadastrar-mov-historico-home, #btn-gerar-pdf-mov-historico-home').addClass('d-none');
        alternarBotoesPdfEventoHome(false);
        $('#filtros-consulta-mov-home').addClass('d-none');
        ocultarTotaisHistoricoRteHome();
        $('#tabela-historico-home').css('table-layout', 'fixed');
        bindExpandirAnoManHome();
    }

    function recarregarAgrupamentoManHome() {
        if (!routeManAgrupadosHome) {
            restaurarConsultaManHome();
            return;
        }
        $.ajax({
            url: routeManAgrupadosHome,
            type: 'GET',
            success: function(response) {
                if (response && response.success && Array.isArray(response.dados)) {
                    consultaManPorAnoHome = response.dados;
                }
                if (response && response.success && Array.isArray(response.linhas_totais)) {
                    consultaManLinhasTotaisHome = response.linhas_totais;
                    consultaManTodosHome = response.linhas_totais.slice();
                    preencherFiltroDestinoManifestoHome(consultaManTodosHome);
                }
            },
            complete: function() {
                restaurarConsultaManHome();
            }
        });
    }

    function bindExpandirAnoManHome() {
        $('#tabela-historico-home').off('click', '.linha-ano-resumo-man').on('click', '.linha-ano-resumo-man', function () {
            var ano = $(this).data('ano');
            var $detalhes = $('#tabela-historico-home .linha-mes-detalhe-man[data-ano="' + ano + '"]');
            var $icone = $(this).find('.icone-expandir-ano-man');
            var expandido = $(this).hasClass('expandido');
            if (expandido) {
                $detalhes.addClass('d-none');
                $(this).removeClass('expandido');
                $icone.removeClass('fa-chevron-down').addClass('fa-chevron-right');
            } else {
                $detalhes.removeClass('d-none');
                $(this).addClass('expandido');
                $icone.removeClass('fa-chevron-right').addClass('fa-chevron-down');
            }
        });
    }

    function mostrarFiltrosConsultaManifestoHome(tipo) {
        var rte = tipo === 'manifesto_rte';
        $('#filtros-consulta-manifesto-home').removeClass('d-none');
        ocultarFiltrosConsultaNfHome();
        $('#linha-totais-consulta-manifesto-home').toggleClass('d-none', !rte);
        $('#totais-historico-man-home').addClass('d-none');
        $('#filtros-data-chegada-manifesto-home, #acoes-filtro-manifesto-cs-home').toggleClass('d-none', rte);
        $('#filtros-periodo-rte-home, #acoes-filtro-manifesto-rte-home').toggleClass('d-none', !rte);
    }

    function ocultarFiltrosConsultaManifestoHome() {
        $('#filtros-consulta-manifesto-home, #linha-totais-consulta-manifesto-home').addClass('d-none');
    }

    function limparFiltrosConsultaManifestoHome() {
        $('#filtro-man-data-inicio-home, #filtro-man-data-fim-home, #filtro-rte-data-inicio-home, #filtro-rte-data-fim-home, #filtro-man-destinatario-home').val('');
        $('#filtro-man-destino-home, #filtro-man-empresa-home').val('');
    }

    function dataChegadaIsoHome(item) {
        if (item && item.data_chegada_iso) {
            return String(item.data_chegada_iso).slice(0, 10);
        }
        var texto = String((item && (item.data_chegada || item.data)) || '').trim();
        var matchBr = texto.match(/^(\d{2})\/(\d{2})\/(\d{4})/);
        if (matchBr) {
            return matchBr[3] + '-' + matchBr[2] + '-' + matchBr[1];
        }
        if (/^\d{4}-\d{2}-\d{2}/.test(texto)) {
            return texto.slice(0, 10);
        }
        return '';
    }

    function preencherFiltroDestinoManifestoHome(dados) {
        var atual = String($('#filtro-man-destino-home').val() || '');
        var destinos = [];
        (Array.isArray(dados) ? dados : []).forEach(function(item) {
            var destino = String((item && (item.destino || item.entrega)) || '').trim();
            if (destino && destinos.indexOf(destino) < 0) {
                destinos.push(destino);
            }
        });
        destinos.sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' });
        });
        var html = '<option value="">Todos</option>';
        destinos.forEach(function(destino) {
            html += '<option value="' + escapeAttrHome(destino) + '">' + textoRteHome(destino) + '</option>';
        });
        $('#filtro-man-destino-home').html(html);
        if (atual) {
            $('#filtro-man-destino-home').val(atual);
        }
        preencherFiltroEmpresaManifestoHome(dados);
    }

    function preencherFiltroEmpresaManifestoHome(dados) {
        var atual = String($('#filtro-man-empresa-home').val() || '');
        var empresas = [];
        (Array.isArray(dados) ? dados : []).forEach(function(item) {
            var empresa = String((item && item.empresa) || '').trim();
            if (empresa && empresas.indexOf(empresa) < 0) {
                empresas.push(empresa);
            }
        });
        empresas.sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' });
        });
        var html = '<option value="">Todas</option>';
        empresas.forEach(function(empresa) {
            html += '<option value="' + escapeAttrHome(empresa) + '">' + textoRteHome(empresa) + '</option>';
        });
        $('#filtro-man-empresa-home').html(html);
        if (atual) {
            $('#filtro-man-empresa-home').val(atual);
        }
    }

    function datasFiltroPeriodoManifestoHome() {
        if (consultaTransportesHome === 'manifesto_rte') {
            return {
                inicio: String($('#filtro-rte-data-inicio-home').val() || '').trim(),
                fim: String($('#filtro-rte-data-fim-home').val() || '').trim()
            };
        }
        return {
            inicio: String($('#filtro-man-data-inicio-home').val() || '').trim(),
            fim: String($('#filtro-man-data-fim-home').val() || '').trim()
        };
    }

    function filtrarRegistrosManifestoHome(dados) {
        dados = Array.isArray(dados) ? dados : [];
        var periodo = datasFiltroPeriodoManifestoHome();
        var inicio = periodo.inicio;
        var fim = periodo.fim;
        if (inicio && fim && inicio > fim) {
            var troca = inicio;
            inicio = fim;
            fim = troca;
        }
        var destinoFiltro = String($('#filtro-man-destino-home').val() || '').trim();
        var empresaFiltro = String($('#filtro-man-empresa-home').val() || '').trim();
        var destinatarioFiltro = String($('#filtro-man-destinatario-home').val() || '').trim().toLocaleLowerCase('pt-BR');
        return dados.filter(function(item) {
            var iso = dataChegadaIsoHome(item);
            if (inicio && (!iso || iso < inicio)) {
                return false;
            }
            if (fim && (!iso || iso > fim)) {
                return false;
            }
            if (destinoFiltro) {
                var destino = String((item && (item.destino || item.entrega)) || '').trim();
                if (destino !== destinoFiltro) {
                    return false;
                }
            }
            if (empresaFiltro) {
                var empresa = String((item && item.empresa) || '').trim();
                if (empresa !== empresaFiltro) {
                    return false;
                }
            }
            if (destinatarioFiltro) {
                var destinatario = String((item && item.destinatario) || '').toLocaleLowerCase('pt-BR');
                if (destinatario.indexOf(destinatarioFiltro) < 0) {
                    return false;
                }
            }
            return true;
        });
    }

    function dadosManifestoCsFiltradosHome() {
        return filtrarRegistrosManifestoHome(consultaManTodosHome);
    }

    function dadosManifestoRteFiltradosHome() {
        return filtrarRegistrosManifestoHome(manifestoRteConsultaHome);
    }

    function nomeMesManifestoHome(mes) {
        var meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
        return meses[mes - 1] || String(mes).padStart(2, '0');
    }

    function calcularIdcManifestoHome(atual, anterior) {
        if (anterior == null || Math.abs(anterior) < 0.00001) {
            return null;
        }
        return Math.round(((atual - anterior) / Math.abs(anterior)) * 10000) / 100;
    }

    function agruparManifestosCsHome(dados) {
        dados = Array.isArray(dados) ? dados : [];
        var porMes = {};
        dados.forEach(function(item) {
            var iso = dataChegadaIsoHome(item);
            if (!iso) {
                return;
            }
            var partes = iso.split('-');
            var ano = parseInt(partes[0], 10);
            var mes = parseInt(partes[1], 10);
            if (!ano || !mes) {
                return;
            }
            var chave = iso.slice(0, 7);
            if (!porMes[chave]) {
                porMes[chave] = {
                    ano: ano,
                    mes: mes,
                    rotulo: nomeMesManifestoHome(mes) + '/' + ano,
                    qtd: 0,
                    valor: 0,
                    peso: 0,
                    volume: 0,
                    comissao: 0
                };
            }
            porMes[chave].qtd += 1;
            porMes[chave].valor += valorManHome(item);
            porMes[chave].peso += pesoManHome(item);
            porMes[chave].volume += volumeManHome(item);
            porMes[chave].comissao += comissaoFreteManifestoHome(item);
        });
        var porAno = {};
        Object.keys(porMes).forEach(function(chave) {
            var item = porMes[chave];
            item.valor = Math.round(item.valor * 100) / 100;
            item.peso = Math.round(item.peso * 100) / 100;
            item.volume = Math.round(item.volume * 100) / 100;
            item.comissao = Math.round(item.comissao * 100) / 100;
            if (!porAno[item.ano]) {
                porAno[item.ano] = { ano: item.ano, qtd: 0, valor: 0, peso: 0, volume: 0, comissao: 0, meses: [] };
            }
            porAno[item.ano].qtd += item.qtd;
            porAno[item.ano].valor += item.valor;
            porAno[item.ano].peso += item.peso;
            porAno[item.ano].volume += item.volume;
            porAno[item.ano].comissao += item.comissao;
            porAno[item.ano].meses.push(item);
        });
        var anos = Object.keys(porAno).map(function(ano) { return parseInt(ano, 10); }).sort(function(a, b) { return b - a; });
        return anos.map(function(ano) {
            var grupo = porAno[ano];
            grupo.valor = Math.round(grupo.valor * 100) / 100;
            grupo.peso = Math.round(grupo.peso * 100) / 100;
            grupo.volume = Math.round(grupo.volume * 100) / 100;
            grupo.comissao = Math.round(grupo.comissao * 100) / 100;
            grupo.meses.sort(function(a, b) { return b.mes - a.mes; });
            grupo.idc = calcularIdcManifestoHome(grupo.valor, porAno[ano - 1] ? porAno[ano - 1].valor : null);
            var mesesAnterior = {};
            if (porAno[ano - 1]) {
                porAno[ano - 1].meses.forEach(function(mesAnterior) {
                    mesesAnterior[mesAnterior.mes] = mesAnterior.valor;
                });
            }
            grupo.meses.forEach(function(mesItem) {
                mesItem.idc = calcularIdcManifestoHome(mesItem.valor, mesesAnterior[mesItem.mes] != null ? mesesAnterior[mesItem.mes] : null);
            });
            return grupo;
        });
    }

    function aplicarFiltroConsultaManifestoHome() {
        if (consultaTransportesHome === 'manifesto_rte') {
            renderizarConsultaRteHome();
            return;
        }
        if (consultaTransportesHome !== 'manifestos') {
            return;
        }
        if (consultaMesManAtualHome.ano && consultaMesManAtualHome.mes) {
            carregarConsultaMesManHome(consultaMesManAtualHome.ano, consultaMesManAtualHome.mes, consultaMesManAtualHome.rotulo);
            return;
        }
        restaurarConsultaManHome();
    }

    function numeroCampoManHome(valor) {
        if (typeof valor === 'number') {
            return isFinite(valor) ? valor : 0;
        }
        var texto = String(valor == null ? '' : valor).trim();
        if (!texto) {
            return 0;
        }
        if (texto.indexOf(',') >= 0) {
            texto = texto.replace(/\./g, '').replace(',', '.');
        }
        var numero = parseFloat(texto);
        return isFinite(numero) ? numero : 0;
    }

    function formatarNumeroManHome(valor) {
        var numero = Number(valor) || 0;
        var casas = Math.abs(numero - Math.round(numero)) < 0.00001 ? 0 : 2;
        return numero.toLocaleString('pt-BR', { minimumFractionDigits: casas, maximumFractionDigits: casas });
    }

    function destinoManHome(item) {
        var destino = String((item && (item.destino || '')) || '').trim();
        return destino || 'Sem destino';
    }

    function pesoManHome(item) {
        if (!item) {
            return 0;
        }
        if (item.peso != null && item.peso !== '') {
            return numeroCampoManHome(item.peso);
        }
        return numeroCampoManHome(item.cubag);
    }

    function volumeManHome(item) {
        if (!item) {
            return 0;
        }
        var volume = item.volume != null && item.volume !== '' ? item.volume : item.vol;
        return numeroVolRteHome(volume);
    }

    function valorManHome(item) {
        if (!item) {
            return 0;
        }
        if (item.valor_frete != null && item.valor_frete !== '') {
            return numeroCampoManHome(item.valor_frete);
        }
        return numeroCampoManHome(item.vlr != null ? item.vlr : item.valor);
    }

    function minimoPrevComissaoCsHome(destino) {
        var chave = chaveDestinoRteHome(destino);
        if (chave.indexOf('manoel vian') >= 0 || chave.indexOf('quarai') >= 0) {
            return 26;
        }
        return 17;
    }

    function prevComissaoCsHome(valor, destino) {
        var comissao = ctrcLiquidoRteHome(valor) * aliquotaPrevComissaoRteHome(destino);
        var minimo = minimoPrevComissaoCsHome(destino);
        if (minimo > 0 && comissao < minimo) {
            return minimo;
        }
        return comissao;
    }

    function valorTotalizadorFiltroManifestoHome(item) {
        if (!item) {
            return 0;
        }
        if (item.valor_frete != null && item.valor_frete !== '') {
            return numeroCampoManHome(item.valor_frete);
        }
        if (item.valor_ctrc != null && item.valor_ctrc !== '') {
            return numeroCampoManHome(item.valor_ctrc);
        }
        return valorManHome(item);
    }

    function empresaNormalizadaManHome(item) {
        var empresa = String((item && item.empresa) || '');
        if (empresa.normalize) {
            empresa = empresa.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        return empresa.toLocaleLowerCase('pt-BR').replace(/[^a-z0-9]+/g, ' ').replace(/\s+/g, ' ').trim();
    }

    function empresaRodonavesManHome(item) {
        return empresaNormalizadaManHome(item).indexOf('rodonaves') >= 0;
    }

    function empresaJaOuMafManHome(item) {
        var empresa = empresaNormalizadaManHome(item);
        if (!empresa) {
            return false;
        }
        return empresa.indexOf('ja ') === 0 || empresa === 'ja' || empresa.indexOf('maf') === 0;
    }

    function minimoComissaoJaMafManHome(destino) {
        var chave = chaveDestinoRteHome(destino);
        if (chave.indexOf('manoel vian') >= 0) {
            return 25;
        }
        if (chave.indexOf('quarai') >= 0) {
            return 26;
        }
        return 17;
    }

    function taxaRegistroComissaoRteHome() {
        return 30;
    }

    function comissaoFreteManifestoHome(item) {
        var liquido = ctrcLiquidoRteHome(valorManHome(item));
        if (empresaRodonavesManHome(item)) {
            return liquido * aliquotaPrevComissaoRteHome(destinoManHome(item)) + taxaRegistroComissaoRteHome();
        }
        if (!empresaJaOuMafManHome(item)) {
            return 0;
        }
        var comissao = liquido * 0.20;
        var minimo = minimoComissaoJaMafManHome(destinoManHome(item));
        if (minimo > 0 && liquido > 0 && comissao < minimo) {
            return minimo;
        }
        return comissao;
    }

    function chaveNomeTomadorHome(nome) {
        return String(nome || '').replace(/,/g, ' ').replace(/\s+/g, ' ').trim().toLocaleUpperCase('pt-BR');
    }

    function siglaTomadorPorNomeHome(nome) {
        var alvo = chaveNomeTomadorHome(nome);
        if (!alvo || alvo === 'SEM EMPRESA') {
            return '';
        }
        var sigla = '';
        (tomadoresCadastroNfHome || []).some(function(item) {
            if (chaveNomeTomadorHome(item && item.nome_tomador) !== alvo) {
                return false;
            }
            sigla = String((item && item.sigla) || '').trim();
            return true;
        });
        return sigla;
    }

    function atualizarTotalizadorAgrupadoManifestoHome(dados, seletorCorpo, seletorRodape, rotuloGrupo, comComissao, usarSigla) {
        dados = Array.isArray(dados) ? dados : [];
        var grupos = {};
        var chaves = [];
        var pesoGeral = 0;
        var volGeral = 0;
        var valorGeral = 0;
        var comissaoGeral = 0;
        dados.forEach(function(item) {
            var chave = rotuloGrupo(item);
            var peso = pesoManHome(item);
            var volume = volumeManHome(item);
            var valor = valorTotalizadorFiltroManifestoHome(item);
            var comissao = comComissao ? comissaoFreteManifestoHome(item) : 0;
            if (!grupos[chave]) {
                grupos[chave] = { qtd: 0, peso: 0, vol: 0, valor: 0, comissao: 0 };
                chaves.push(chave);
            }
            grupos[chave].qtd += 1;
            grupos[chave].peso += peso;
            grupos[chave].vol += volume;
            grupos[chave].valor += valor;
            grupos[chave].comissao += comissao;
            pesoGeral += peso;
            volGeral += volume;
            valorGeral += valor;
            comissaoGeral += comissao;
        });
        chaves.sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' });
        });
        var html = '';
        var colunas = comComissao ? 6 : 5;
        if (!chaves.length) {
            html = '<tr><td colspan="' + colunas + '" style="text-align: left; font-weight: 600;">Nenhum registro</td></tr>';
        } else {
            var linhaEmpresa = seletorCorpo === '#tbody-totalizador-empresa-manifesto-home';
            chaves.forEach(function(chave) {
                var grupo = grupos[chave];
                var rotulo = usarSigla ? (siglaTomadorPorNomeHome(chave) || chave) : chave;
                var dica = rotulo !== chave ? chave : '';
                if (linhaEmpresa) {
                    dica = dica ? (dica + ' — Clique para ver por data de chegada') : 'Clique para ver por data de chegada';
                }
                var titulo = dica ? ' title="' + escapeAttrHome(dica) + '"' : '';
                var attrsLinha = linhaEmpresa
                    ? ' class="linha-empresa-totalizador-manifesto-home" data-empresa="' + escapeAttrHome(chave) + '"'
                    : '';
                html += '<tr' + attrsLinha + '>' +
                    '<td' + titulo + '>' + textoRteHome(rotulo) + '</td>' +
                    '<td>' + formatarNumeroManHome(grupo.qtd) + '</td>' +
                    '<td>' + formatarPesoRteHome(grupo.peso) + '</td>' +
                    '<td>' + formatarNumeroManHome(grupo.vol) + '</td>' +
                    '<td>' + formatarMoedaHome(grupo.valor) + '</td>' +
                    (comComissao ? '<td>' + formatarMoedaHome(grupo.comissao) + '</td>' : '') +
                '</tr>';
            });
        }
        $(seletorCorpo).html(html);
        $(seletorRodape).html(
            chaves.length
                ? '<tr>' +
                    '<td>Total</td>' +
                    '<td>' + formatarNumeroManHome(dados.length) + '</td>' +
                    '<td>' + formatarPesoRteHome(pesoGeral) + '</td>' +
                    '<td>' + formatarNumeroManHome(volGeral) + '</td>' +
                    '<td>' + formatarMoedaHome(valorGeral) + '</td>' +
                    (comComissao ? '<td>' + formatarMoedaHome(comissaoGeral) + '</td>' : '') +
                '</tr>'
                : ''
        );
    }

    function empresaChaveManifestoHome(item) {
        var empresa = String((item && item.empresa) || '').trim();
        return empresa || 'Sem empresa';
    }

    function atualizarTotalizadorDestinoManifestoHome(dados) {
        dadosTotalizadorManifestoHome = Array.isArray(dados) ? dados.slice() : [];
        atualizarTotalizadorAgrupadoManifestoHome(dados, '#tbody-totalizador-destino-manifesto-home', '#tfoot-totalizador-destino-manifesto-home', destinoRteHome, true);
        atualizarTotalizadorAgrupadoManifestoHome(dados, '#tbody-totalizador-empresa-manifesto-home', '#tfoot-totalizador-empresa-manifesto-home', empresaChaveManifestoHome, true, true);
    }

    function textoDataChegadaManifestoHome(iso, texto) {
        var exibicao = String(texto || '').trim();
        if (exibicao) {
            return exibicao;
        }
        if (/^\d{4}-\d{2}-\d{2}$/.test(iso)) {
            var partes = iso.split('-');
            return partes[2] + '/' + partes[1] + '/' + partes[0];
        }
        return 'Sem data';
    }

    function abrirPopupDatasEmpresaManifestoHome(empresa) {
        empresa = String(empresa || '');
        var dados = (dadosTotalizadorManifestoHome || []).filter(function(item) {
            return empresaChaveManifestoHome(item) === empresa;
        });
        var grupos = {};
        var chaves = [];
        var pesoGeral = 0;
        var volGeral = 0;
        var valorGeral = 0;
        var comissaoGeral = 0;
        dados.forEach(function(item) {
            var iso = dataChegadaIsoHome(item) || '';
            var peso = pesoManHome(item);
            var volume = volumeManHome(item);
            var valor = valorTotalizadorFiltroManifestoHome(item);
            var comissao = comissaoFreteManifestoHome(item);
            if (!grupos[iso]) {
                grupos[iso] = {
                    iso: iso,
                    texto: String((item && (item.data_chegada || item.data)) || '').trim(),
                    qtd: 0,
                    peso: 0,
                    vol: 0,
                    valor: 0,
                    comissao: 0
                };
                chaves.push(iso);
            }
            grupos[iso].qtd += 1;
            grupos[iso].peso += peso;
            grupos[iso].vol += volume;
            grupos[iso].valor += valor;
            grupos[iso].comissao += comissao;
            if (!grupos[iso].texto) {
                grupos[iso].texto = String((item && (item.data_chegada || item.data)) || '').trim();
            }
            pesoGeral += peso;
            volGeral += volume;
            valorGeral += valor;
            comissaoGeral += comissao;
        });
        chaves.sort(function(a, b) {
            if (!a && !b) {
                return 0;
            }
            if (!a) {
                return 1;
            }
            if (!b) {
                return -1;
            }
            return a < b ? -1 : (a > b ? 1 : 0);
        });
        var sigla = siglaTomadorPorNomeHome(empresa) || empresa;
        var html = '';
        if (!chaves.length) {
            html = '<tr><td colspan="7" style="text-align: left; font-weight: 600;">Nenhum registro</td></tr>';
        } else {
            chaves.forEach(function(chave) {
                var grupo = grupos[chave];
                html += '<tr>' +
                    '<td>' + textoRteHome(textoDataChegadaManifestoHome(grupo.iso, grupo.texto)) + '</td>' +
                    '<td title="' + escapeAttrHome(empresa) + '">' + textoRteHome(sigla) + '</td>' +
                    '<td>' + formatarNumeroManHome(grupo.qtd) + '</td>' +
                    '<td>' + formatarPesoRteHome(grupo.peso) + '</td>' +
                    '<td>' + formatarNumeroManHome(grupo.vol) + '</td>' +
                    '<td>' + formatarMoedaHome(grupo.valor) + '</td>' +
                    '<td>' + formatarMoedaHome(grupo.comissao) + '</td>' +
                '</tr>';
            });
        }
        var titulo = 'Datas de chegada — ' + sigla;
        if (sigla !== empresa) {
            titulo += ' (' + empresa + ')';
        }
        $('#titulo-datas-empresa-manifesto-home').text(titulo);
        $('#tbody-datas-empresa-manifesto-home').html(html);
        $('#tfoot-datas-empresa-manifesto-home').html(
            chaves.length
                ? '<tr>' +
                    '<td>Total</td>' +
                    '<td></td>' +
                    '<td>' + formatarNumeroManHome(dados.length) + '</td>' +
                    '<td>' + formatarPesoRteHome(pesoGeral) + '</td>' +
                    '<td>' + formatarNumeroManHome(volGeral) + '</td>' +
                    '<td>' + formatarMoedaHome(valorGeral) + '</td>' +
                    '<td>' + formatarMoedaHome(comissaoGeral) + '</td>' +
                '</tr>'
                : ''
        );
        $('#modal-datas-empresa-manifesto-home').modal('show');
    }

    $('#tbody-totalizador-empresa-manifesto-home').on('click', '.linha-empresa-totalizador-manifesto-home', function() {
        abrirPopupDatasEmpresaManifestoHome($(this).attr('data-empresa') || '');
    });

    function atualizarTotaisHistoricoManHome(dados) {
        dados = Array.isArray(dados) ? dados : [];
        atualizarTotalizadorDestinoManifestoHome(dados);
        $('#totais-historico-man-home').addClass('d-none');
        var grupos = {};
        var destinos = [];
        var pesoGeral = 0;
        var volGeral = 0;
        var valorGeral = 0;
        var liquidoGeral = 0;
        var comissaoGeral = 0;
        dados.forEach(function(item) {
            var destino = destinoManHome(item);
            var valor = valorManHome(item);
            var peso = numeroCampoManHome(item.peso != null && item.peso !== '' ? item.peso : item.cubag);
            var liquido = ctrcLiquidoRteHome(valor);
            var comissao = prevComissaoCsHome(valor, destino);
            if (!grupos[destino]) {
                grupos[destino] = { qtd: 0, peso: 0, vol: 0, valor: 0, liquido: 0, comissao: 0 };
                destinos.push(destino);
            }
            grupos[destino].qtd += 1;
            grupos[destino].peso += peso;
            grupos[destino].vol += numeroVolRteHome(item.volume != null && item.volume !== '' ? item.volume : item.vol);
            grupos[destino].valor += valor;
            grupos[destino].liquido += liquido;
            grupos[destino].comissao += comissao;
            pesoGeral += peso;
            volGeral += numeroVolRteHome(item.volume != null && item.volume !== '' ? item.volume : item.vol);
            valorGeral += valor;
            liquidoGeral += liquido;
            comissaoGeral += comissao;
        });
        destinos.sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' });
        });
        var html = '';
        destinos.forEach(function(destino) {
            var grupo = grupos[destino];
            html += '<tr>' +
                celulaTotalRteHome(textoRteHome(destino), 'left', 700) +
                celulaTotalRteHome(String(grupo.qtd), 'center', 800) +
                celulaTotalRteHome(formatarPesoRteHome(grupo.peso), 'center', 800) +
                celulaTotalRteHome(formatarNumeroManHome(grupo.vol), 'center', 800) +
                celulaTotalRteHome(formatarMoedaHome(grupo.valor), 'center', 800) +
                celulaTotalRteHome(formatarMoedaHome(grupo.liquido), 'center', 800) +
                celulaTotalRteHome(formatarMoedaHome(grupo.comissao), 'center', 800) +
            '</tr>';
        });
        html += '<tr>' +
            celulaTotalRteHome('Total', 'left', 800) +
            celulaTotalRteHome(String(dados.length), 'center', 800) +
            celulaTotalRteHome(formatarPesoRteHome(pesoGeral), 'center', 800) +
            celulaTotalRteHome(formatarNumeroManHome(volGeral), 'center', 800) +
            celulaTotalRteHome(formatarMoedaHome(valorGeral), 'center', 800) +
            celulaTotalRteHome(formatarMoedaHome(liquidoGeral), 'center', 800) +
            celulaTotalRteHome(formatarMoedaHome(comissaoGeral), 'center', 800) +
        '</tr>';
        $('#tbody-totais-historico-man-home').html(html);
    }

    function ocultarTotaisHistoricoManHome() {
        $('#totais-historico-man-home').addClass('d-none');
    }

    function ocultarTotaisHistoricoRteHome() {
        $('#totais-historico-rte-home').addClass('d-none');
    }

    function textoRteHome(valor) {
        return $('<div>').text(valor == null ? '' : valor).html();
    }

    function numeroRteHome(valor) {
        var numero = Number(valor);
        return isFinite(numero) ? numero : 0;
    }

    function formatarPesoRteHome(valor) {
        return numeroRteHome(valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function destinoRteHome(item) {
        var destino = String((item && (item.destino || item.entrega)) || '').trim();
        return destino || 'Sem destino';
    }

    function chaveDestinoRteHome(destino) {
        var texto = String(destino || '');
        if (texto.normalize) {
            texto = texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        texto = texto.toLocaleLowerCase('pt-BR').replace(/\s*-\s*[a-z]{2}\s*$/i, '');
        return texto.replace(/[^a-z0-9]+/g, ' ').replace(/\s+/g, ' ').trim();
    }

    function aliquotaPrevComissaoRteHome(destino) {
        var chave = chaveDestinoRteHome(destino);
        if (chave.indexOf('manoel vian') >= 0) {
            return 0.25;
        }
        if (chave.indexOf('quarai') >= 0) {
            return 0.30;
        }
        return 0.20;
    }

    function ctrcLiquidoRteHome(valor) {
        return numeroRteHome(valor) * 0.83;
    }

    function numeroVolRteHome(valor) {
        var texto = String(valor == null ? '' : valor).trim();
        if (!texto) {
            return 0;
        }
        texto = texto.split('/')[0].trim();
        if (texto.indexOf(',') >= 0) {
            texto = texto.replace(/\./g, '').replace(',', '.');
        }
        var numero = parseFloat(texto);
        return isFinite(numero) ? numero : 0;
    }

    function celulaTotalRteHome(texto, alinhamento, pesoFonte) {
        return '<td style="font-size: 16px; font-weight: ' + (pesoFonte || 800) + '; color: #ffffff; text-align: ' + (alinhamento || 'center') + '; padding: 6px 14px; border: 1px solid #ffffff; white-space: nowrap;">' + texto + '</td>';
    }

    function atualizarTotaisHistoricoRteHome(dados) {
        dados = Array.isArray(dados) ? dados : [];
        atualizarTotalizadorDestinoManifestoHome(dados);
        var grupos = {};
        var destinos = [];
        var pesoGeral = 0;
        var volGeral = 0;
        var valorGeral = 0;
        var liquidoGeral = 0;
        var comissaoGeral = 0;
        dados.forEach(function(item) {
            var destino = destinoRteHome(item);
            var vol = numeroVolRteHome(item.vol);
            if (!grupos[destino]) {
                grupos[destino] = { qtd: 0, peso: 0, vol: 0, valor: 0 };
                destinos.push(destino);
            }
            grupos[destino].qtd += 1;
            grupos[destino].peso += numeroRteHome(item.peso);
            grupos[destino].vol += vol;
            grupos[destino].valor += numeroRteHome(item.valor_ctrc);
            pesoGeral += numeroRteHome(item.peso);
            volGeral += vol;
            valorGeral += numeroRteHome(item.valor_ctrc);
        });
        destinos.sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' });
        });
        var html = '';
        destinos.forEach(function(destino) {
            var grupo = grupos[destino];
            var liquido = ctrcLiquidoRteHome(grupo.valor);
            var comissao = liquido * aliquotaPrevComissaoRteHome(destino) + grupo.qtd * taxaRegistroComissaoRteHome();
            liquidoGeral += liquido;
            comissaoGeral += comissao;
            html += '<tr>' +
                celulaTotalRteHome(textoRteHome(destino), 'left', 700) +
                celulaTotalRteHome(String(grupo.qtd), 'center', 800) +
                celulaTotalRteHome(formatarPesoRteHome(grupo.peso), 'center', 800) +
                celulaTotalRteHome(formatarNumeroManHome(grupo.vol), 'center', 800) +
                celulaTotalRteHome(formatarMoedaHome(grupo.valor), 'center', 800) +
                celulaTotalRteHome(formatarMoedaHome(liquido), 'center', 800) +
                celulaTotalRteHome(formatarMoedaHome(comissao), 'center', 800) +
            '</tr>';
        });
        html += '<tr>' +
            celulaTotalRteHome('Total', 'left', 800) +
            celulaTotalRteHome(String(dados.length), 'center', 800) +
            celulaTotalRteHome(formatarPesoRteHome(pesoGeral), 'center', 800) +
            celulaTotalRteHome(formatarNumeroManHome(volGeral), 'center', 800) +
            celulaTotalRteHome(formatarMoedaHome(valorGeral), 'center', 800) +
            celulaTotalRteHome(formatarMoedaHome(liquidoGeral), 'center', 800) +
            celulaTotalRteHome(formatarMoedaHome(comissaoGeral), 'center', 800) +
        '</tr>';
        $('#tbody-totais-historico-rte-home').html(html);
    }

    function cabecalhoConsultaRteHome() {
        return '<tr>' +
            '<th style="padding: 8px; white-space: nowrap;">Chegada</th>' +
            '<th style="padding: 8px;">Empresa</th>' +
            '<th style="padding: 8px; white-space: nowrap;">Nr.CTRC</th>' +
            '<th style="padding: 8px; white-space: nowrap;">NOTA</th>' +
            '<th style="padding: 8px; white-space: nowrap;">TIPO</th>' +
            '<th style="padding: 8px; white-space: nowrap;">VOL</th>' +
            '<th style="padding: 8px;">REMETENTE</th>' +
            '<th style="padding: 8px;">COLETA</th>' +
            '<th style="padding: 8px;">DESTINATÁRIO</th>' +
            '<th style="padding: 8px;">ENTREGA</th>' +
            '<th style="padding: 8px; text-align: right; white-space: nowrap;">PESO</th>' +
            '<th style="padding: 8px; text-align: right; white-space: nowrap;">VALOR CTRC</th>' +
        '</tr>';
    }

    function renderizarConsultaRteHome() {
        var dados = dadosManifestoRteFiltradosHome();
        $('#tabela-historico-home').css('table-layout', 'auto');
        $('#tabela-historico-home thead').html(cabecalhoConsultaRteHome());
        if (!$('#tabela-historico-home tfoot').length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
        }
        if (!dados.length) {
            $('#tabela-historico-home tbody').html('<tr><td colspan="12" class="text-center text-muted py-4">Nenhum CTRC do manifesto RTE encontrado.</td></tr>');
            $('#tabela-historico-home tfoot').empty();
            atualizarTotaisHistoricoRteHome([]);
            return;
        }
        var html = '';
        var peso = 0;
        var valor = 0;
        dados.forEach(function(item) {
            peso += numeroRteHome(item.peso);
            valor += numeroRteHome(item.valor_ctrc);
            html += '<tr>' +
                '<td style="padding: 6px 8px; white-space: nowrap;">' + textoRteHome(item.data_chegada) + '</td>' +
                '<td style="padding: 6px 8px;">' + textoRteHome(item.empresa) + '</td>' +
                '<td style="padding: 6px 8px; white-space: nowrap;">' + textoRteHome(item.nr_ctrc) + '</td>' +
                '<td style="padding: 6px 8px; white-space: nowrap;">' + textoRteHome(item.nota) + '</td>' +
                '<td style="padding: 6px 8px; white-space: nowrap;">' + textoRteHome(item.tipo) + '</td>' +
                '<td style="padding: 6px 8px; white-space: nowrap;">' + textoRteHome(item.vol) + '</td>' +
                '<td style="padding: 6px 8px;">' + textoRteHome(item.remetente) + '</td>' +
                '<td style="padding: 6px 8px;">' + textoRteHome(item.coleta) + '</td>' +
                '<td style="padding: 6px 8px;">' + textoRteHome(item.destinatario) + '</td>' +
                '<td style="padding: 6px 8px;">' + textoRteHome(item.destino || item.entrega) + '</td>' +
                '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarPesoRteHome(item.peso) + '</td>' +
                '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(item.valor_ctrc) + '</td>' +
            '</tr>';
        });
        $('#tabela-historico-home tbody').html(html);
        $('#tabela-historico-home tfoot').html(
            '<tr style="font-weight: 700; background: rgba(255,255,255,0.08);">' +
                '<td colspan="10" style="padding: 8px;">Total</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarPesoRteHome(peso) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(valor) + '</td>' +
            '</tr>'
        );
        atualizarTotaisHistoricoRteHome(dados);
    }

    function carregarConsultaRteHome() {
        consultaTransportesHome = 'manifesto_rte';
        consultaMesNfAtualHome = { ano: null, mes: null, rotulo: '' };
        consultaMesManAtualHome = { ano: null, mes: null, rotulo: '' };
        consultaMesMovAtualHome = { ano: null, mes: null, rotulo: '' };
        atualizarBotoesTrocaConsultaTransportesHome();
        $('#barra-voltar-consulta-home').addClass('d-none');
        $('#titulo-consulta-home').text('');
        $('#btn-cadastrar-nota-historico-home').addClass('d-none');
        $('#btn-cadastrar-mov-historico-home, #btn-gerar-pdf-mov-historico-home').addClass('d-none');
        alternarBotoesPdfEventoHome(false);
        $('#filtros-consulta-mov-home').addClass('d-none');
        mostrarFiltrosConsultaManifestoHome('manifesto_rte');
        ocultarTotaisHistoricoManHome();
        $('#totais-historico-rte-home').removeClass('d-none');
        $('#tabela-historico-home').css('table-layout', 'auto');
        $('#tabela-historico-home thead').html(cabecalhoConsultaRteHome());
        $('#tabela-historico-home tbody').html('<tr><td colspan="12" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Carregando manifesto RTE...</td></tr>');
        if (!$('#tabela-historico-home tfoot').length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
        }
        $('#tabela-historico-home tfoot').empty();
        if (!routeManifestoRteHome) {
            manifestoRteConsultaHome = [];
            renderizarConsultaRteHome();
            return;
        }
        $.ajax({
            url: routeManifestoRteHome,
            type: 'GET',
            success: function(response) {
                manifestoRteConsultaHome = (response && response.success && Array.isArray(response.dados)) ? response.dados : [];
                preencherFiltroDestinoManifestoHome(manifestoRteConsultaHome);
                renderizarConsultaRteHome();
            },
            error: function() {
                manifestoRteConsultaHome = [];
                $('#tabela-historico-home tbody').html('<tr><td colspan="12" class="text-center text-danger py-4">Erro ao carregar o manifesto RTE.</td></tr>');
            }
        });
    }

    function renderizarAgrupamentoManHome(grupos, filtrados) {
        grupos = Array.isArray(grupos) ? grupos : [];
        filtrados = Array.isArray(filtrados) ? filtrados : dadosManifestoCsFiltradosHome();
        $('#tabela-historico-home thead').html(
            '<tr>' +
                '<th style="padding: 8px; width: 12%;">Ano</th>' +
                '<th style="padding: 8px; width: 16%;">Mês</th>' +
                '<th style="padding: 8px; width: 8%; text-align: center;">Ações</th>' +
                '<th style="padding: 8px; width: 10%; text-align: right; white-space: nowrap;" title="Índice de crescimento em relação ao mesmo período do ano anterior">IDC</th>' +
                '<th style="padding: 8px; width: 14%; text-align: right; white-space: nowrap;">Registros</th>' +
                '<th style="padding: 8px; width: 15%; text-align: right; white-space: nowrap;">Peso</th>' +
                '<th style="padding: 8px; width: 12%; text-align: right; white-space: nowrap;">Volume</th>' +
                '<th style="padding: 8px; width: 19%; text-align: right; white-space: nowrap;">Valor frete</th>' +
                '<th style="padding: 8px; width: 16%; text-align: right; white-space: nowrap;">Comissão</th>' +
            '</tr>'
        );
        if (!grupos.length) {
            $('#tabela-historico-home tbody').html(
                '<tr><td colspan="9" class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i>Nenhum registro encontrado no histórico do manifesto.</td></tr>'
            );
            if (!$('#tabela-historico-home tfoot').length) {
                $('#tabela-historico-home').append('<tfoot></tfoot>');
            }
            $('#tabela-historico-home tfoot').empty();
            atualizarTotaisHistoricoManHome([]);
            return;
        }
        var html = '';
        var qtdTotal = 0;
        var pesoTotal = 0;
        var volumeTotal = 0;
        var valorTotal = 0;
        var comissaoTotal = 0;
        grupos.forEach(function(grupoAno) {
            var idcAno = formatarIdcHome(grupoAno.idc);
            qtdTotal += Number(grupoAno.qtd) || 0;
            pesoTotal += Number(grupoAno.peso) || 0;
            volumeTotal += Number(grupoAno.volume) || 0;
            valorTotal += Number(grupoAno.valor) || 0;
            comissaoTotal += Number(grupoAno.comissao) || 0;
            html += '<tr class="linha-ano-resumo-man" data-ano="' + escapeAttrHome(grupoAno.ano) + '" style="cursor: pointer; font-weight: 600; background: rgba(255,255,255,0.06);" title="Clique para expandir ou recolher os meses">' +
                '<td style="padding: 8px;"><i class="fas fa-chevron-right me-2 icone-expandir-ano-man" aria-hidden="true"></i>' + $('<div>').text(grupoAno.ano || '').html() + '</td>' +
                '<td style="padding: 8px;">Total</td>' +
                '<td style="padding: 8px;"></td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: ' + idcAno.cor + ';">' + idcAno.texto + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarNumeroManHome(grupoAno.qtd) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarPesoRteHome(grupoAno.peso) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarNumeroManHome(grupoAno.volume) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(grupoAno.valor) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(grupoAno.comissao) + '</td>' +
            '</tr>';
            (grupoAno.meses || []).forEach(function(mesMan) {
                var idcMes = formatarIdcHome(mesMan.idc);
                html += '<tr class="linha-mes-detalhe-man d-none" data-ano="' + escapeAttrHome(grupoAno.ano) + '" style="background: rgba(255,255,255,0.02);">' +
                    '<td style="padding: 6px 8px 6px 28px; color: #9fb3c8;">' + $('<div>').text(grupoAno.ano || '').html() + '</td>' +
                    '<td style="padding: 6px 8px;">' +
                        '<a href="#" class="mes-consulta-man-home" data-ano="' + escapeAttrHome(mesMan.ano) + '" data-mes="' + escapeAttrHome(mesMan.mes) + '" data-rotulo="' + escapeAttrHome(mesMan.rotulo || '') + '" style="color:#7eb6ff;text-decoration:underline;cursor:pointer;" title="Ver manifestos deste mês">' +
                            $('<div>').text(mesMan.rotulo || '').html() +
                        '</a>' +
                    '</td>' +
                    '<td style="padding: 6px 4px; text-align: center;">' +
                        '<button type="button" class="btn btn-link btn-sm p-0 btn-excluir-mes-manifesto-historico" title="Excluir os registros deste mês"' +
                            ' data-ano="' + escapeAttrHome(mesMan.ano) + '"' +
                            ' data-mes="' + escapeAttrHome(mesMan.mes) + '"' +
                            ' data-rotulo="' + escapeAttrHome(mesMan.rotulo || '') + '"' +
                            ' style="color:#d9534f;"><i class="fas fa-trash"></i></button>' +
                    '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap; color: ' + idcMes.cor + ';">' + idcMes.texto + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarNumeroManHome(mesMan.qtd) + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarPesoRteHome(mesMan.peso) + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarNumeroManHome(mesMan.volume) + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(mesMan.valor) + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(mesMan.comissao) + '</td>' +
                '</tr>';
            });
        });
        $('#tabela-historico-home tbody').html(html);
        if (!$('#tabela-historico-home tfoot').length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
        }
        $('#tabela-historico-home tfoot').html(
            '<tr style="font-weight: 700; background: rgba(255,255,255,0.08);">' +
                '<td colspan="4" style="padding: 8px;">Total</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarNumeroManHome(qtdTotal) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarPesoRteHome(pesoTotal) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarNumeroManHome(volumeTotal) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(valorTotal) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(comissaoTotal) + '</td>' +
            '</tr>'
        );
        atualizarTotaisHistoricoManHome(filtrados);
    }

    function cabecalhoConsultaManHome() {
        return '<tr>' +
            '<th style="padding: 8px; width: 70px; text-align: center; white-space: nowrap;">Ações</th>' +
            '<th style="padding: 8px; white-space: nowrap;">Chegada</th>' +
            '<th style="padding: 8px;">Empresa</th>' +
            '<th style="padding: 8px;">Remetente</th>' +
            '<th style="padding: 8px;">Destinatário</th>' +
            '<th style="padding: 8px;">Destino</th>' +
            '<th style="padding: 8px; white-space: nowrap;">Nota fiscal</th>' +
            '<th style="padding: 8px; white-space: nowrap;">Nº CTRC</th>' +
            '<th style="padding: 8px; text-align: right; white-space: nowrap;">Peso</th>' +
            '<th style="padding: 8px; text-align: center; white-space: nowrap;">Volume</th>' +
            '<th style="padding: 8px; text-align: right; white-space: nowrap;">Valor frete</th>' +
            '<th style="padding: 8px; text-align: right; white-space: nowrap;">Comissão</th>' +
        '</tr>';
    }

    function renderizarLinhasConsultaManHome(dados) {
        dados = Array.isArray(dados) ? dados : [];
        manifestoCsConsultaMesHome = dados.slice();
        $('#tabela-historico-home thead').html(cabecalhoConsultaManHome());
        if (!$('#tabela-historico-home tfoot').length) {
            $('#tabela-historico-home').append('<tfoot></tfoot>');
        }
        $('#tabela-historico-home tfoot').empty();
        if (!dados.length) {
            atualizarTotaisHistoricoManHome([]);
            $('#tabela-historico-home tbody').html('<tr><td colspan="12" class="text-center text-muted py-4">Nenhum registro encontrado no histórico do manifesto.</td></tr>');
            return;
        }
        var html = '';
        var pesoTotal = 0;
        var volumeTotal = 0;
        var valorTotal = 0;
        var comissaoTotal = 0;
        dados.forEach(function(item) {
            var comissao = comissaoFreteManifestoHome(item);
            pesoTotal += pesoManHome(item);
            volumeTotal += volumeManHome(item);
            valorTotal += valorManHome(item);
            comissaoTotal += comissao;
            html += '<tr>' +
                '<td style="padding: 6px 4px; text-align: center;">' +
                    '<button type="button" class="btn btn-link btn-sm p-0 btn-excluir-manifesto-historico" title="Excluir este registro"' +
                        ' data-id="' + escapeAttrHome(item.id) + '"' +
                        ' data-ctrc="' + escapeAttrHome(item.numero_ctrc || item.nr_ctrc || '') + '"' +
                        ' data-destinatario="' + escapeAttrHome(item.destinatario || '') + '"' +
                        ' style="color:#d9534f;"><i class="fas fa-trash"></i></button>' +
                '</td>' +
                '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.data_chegada || '').html() + '</td>' +
                '<td style="padding: 6px 8px;">' + $('<div>').text(item.empresa || '').html() + '</td>' +
                '<td style="padding: 6px 8px;">' + $('<div>').text(item.remetente || '').html() + '</td>' +
                '<td style="padding: 6px 8px;">' + $('<div>').text(item.destinatario || '').html() + '</td>' +
                '<td style="padding: 6px 8px;">' + $('<div>').text(item.destino || '').html() + '</td>' +
                '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.nota_fiscal || item.nota || '').html() + '</td>' +
                '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.numero_ctrc || item.nr_ctrc || '').html() + '</td>' +
                '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + (item.peso == null || item.peso === '' ? '' : formatarPesoRteHome(item.peso)) + '</td>' +
                '<td style="padding: 6px 8px; text-align: center; white-space: nowrap;">' + $('<div>').text(item.volume || item.vol || '').html() + '</td>' +
                '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(item.valor_frete != null ? item.valor_frete : item.vlr) + '</td>' +
                '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(comissao) + '</td>' +
            '</tr>';
        });
        atualizarTotaisHistoricoManHome(dados);
        $('#tabela-historico-home tbody').html(html);
        $('#tabela-historico-home tfoot').html(
            '<tr style="font-weight: 700; background: rgba(255,255,255,0.08);">' +
                '<td colspan="8" style="padding: 8px;">Total — ' + formatarNumeroManHome(dados.length) + ' registros</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarPesoRteHome(pesoTotal) + '</td>' +
                '<td style="padding: 8px; text-align: center; white-space: nowrap;">' + formatarNumeroManHome(volumeTotal) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(valorTotal) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(comissaoTotal) + '</td>' +
            '</tr>'
        );
    }

    function carregarConsultaMesManHome(ano, mes, rotulo) {
        consultaMesManAtualHome = { ano: parseInt(ano, 10), mes: parseInt(mes, 10), rotulo: rotulo || (mes + '/' + ano) };
        mostrarFiltrosConsultaManifestoHome('manifestos');
        $('#barra-voltar-consulta-home').removeClass('d-none');
        $('#btn-voltar-consulta-home').html('<i class="fas fa-arrow-left me-1"></i> Voltar à consulta por ano e mês');
        $('#btn-cadastrar-nota-historico-home, #btn-cadastrar-mov-historico-home, #btn-gerar-pdf-mov-historico-home').addClass('d-none');
        alternarBotoesPdfEventoHome(false);
        $('#filtros-consulta-mov-home').addClass('d-none');
        $('#titulo-consulta-home').text(consultaMesManAtualHome.rotulo);
        var dados = dadosManifestoCsFiltradosHome().filter(function(item) {
            var iso = dataChegadaIsoHome(item);
            if (!iso) {
                return false;
            }
            var partes = iso.split('-');
            return parseInt(partes[0], 10) === consultaMesManAtualHome.ano && parseInt(partes[1], 10) === consultaMesManAtualHome.mes;
        });
        renderizarLinhasConsultaManHome(dados);
    }

    $('#tabela-historico-home').on('click', '.mes-consulta-nf-home', function(e) {
        e.preventDefault();
        e.stopPropagation();
        carregarConsultaMesNfHome($(this).data('ano'), $(this).data('mes'), $(this).data('rotulo'));
    });

    $('#tabela-historico-home').on('click', '.mes-consulta-man-home', function(e) {
        e.preventDefault();
        e.stopPropagation();
        carregarConsultaMesManHome($(this).data('ano'), $(this).data('mes'), $(this).data('rotulo'));
    });

    function removerManifestoHistoricoLocalHome(id) {
        var alvo = String(id);
        function semRegistro(lista) {
            return (Array.isArray(lista) ? lista : []).filter(function(item) {
                return String(item && item.id) !== alvo;
            });
        }
        consultaManTodosHome = semRegistro(consultaManTodosHome);
        consultaManLinhasTotaisHome = semRegistro(consultaManLinhasTotaisHome);
    }

    $('#tabela-historico-home').on('click', '.btn-excluir-mes-manifesto-historico', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this);
        var ano = parseInt($btn.attr('data-ano'), 10);
        var mes = parseInt($btn.attr('data-mes'), 10);
        var rotulo = $btn.attr('data-rotulo') || (mes + '/' + ano);
        if (!ano || !mes) {
            alert('Mês do manifesto não encontrado para excluir.');
            return;
        }
        if (!routeExcluirMesManifestoHistoricoHome) {
            alert('Rota de exclusão do mês não encontrada.');
            return;
        }
        if (!confirm('Deseja excluir os registros de ' + rotulo + '?\n\nOs manifestos deste mês serão removidos do histórico. Esta ação não pode ser desfeita.')) {
            return;
        }
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        $.ajax({
            url: routeExcluirMesManifestoHistoricoHome,
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: { _token: tokenCsrfHome(), ano: ano, mes: mes },
            success: function(response) {
                var mensagem = (response && response.message) ? response.message : 'Registros do mês excluídos.';
                if (response && response.quantidade_removida) {
                    mensagem += '\nRegistros removidos: ' + response.quantidade_removida;
                }
                alert(mensagem);
                function semMes(lista) {
                    return (Array.isArray(lista) ? lista : []).filter(function(item) {
                        var iso = dataChegadaIsoHome(item);
                        if (!iso) {
                            return true;
                        }
                        var partes = iso.split('-');
                        return !(parseInt(partes[0], 10) === ano && parseInt(partes[1], 10) === mes);
                    });
                }
                consultaManTodosHome = semMes(consultaManTodosHome);
                consultaManLinhasTotaisHome = semMes(consultaManLinhasTotaisHome);
                restaurarConsultaManHome();
                var $ano = $('#tabela-historico-home .linha-ano-resumo-man[data-ano="' + ano + '"]');
                if ($ano.length && !$ano.hasClass('expandido')) {
                    $ano.trigger('click');
                }
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir os registros do mês.');
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });

    $('#tabela-historico-home').on('click', '.btn-excluir-manifesto-historico', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $btn = $(this);
        var id = $btn.attr('data-id');
        var ctrc = $btn.attr('data-ctrc') || '';
        var destinatario = $btn.attr('data-destinatario') || '';
        if (!id) {
            alert('Registro do manifesto não encontrado para excluir.');
            return;
        }
        if (!routeExcluirManifestoHistoricoHome) {
            alert('Rota de exclusão do manifesto não encontrada.');
            return;
        }
        var mensagem = 'Deseja excluir este registro do manifesto' +
            (ctrc ? (' (CTRC ' + ctrc + ')') : '') +
            (destinatario ? (' de "' + destinatario + '"') : '') +
            '?\n\nEsta ação não pode ser desfeita.';
        if (!confirm(mensagem)) {
            return;
        }
        $btn.prop('disabled', true);
        $.ajax({
            url: urlNomeTomadorHome(routeExcluirManifestoHistoricoHome, id),
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: { _token: tokenCsrfHome(), _method: 'DELETE' },
            success: function(response) {
                alert((response && response.message) ? response.message : 'Registro do manifesto excluído.');
                removerManifestoHistoricoLocalHome(id);
                if (consultaMesManAtualHome && consultaMesManAtualHome.ano && consultaMesManAtualHome.mes) {
                    carregarConsultaMesManHome(consultaMesManAtualHome.ano, consultaMesManAtualHome.mes, consultaMesManAtualHome.rotulo);
                } else {
                    restaurarConsultaManHome();
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false);
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir o registro do manifesto.');
            }
        });
    });

    $('#tabela-historico-home').on('click', '.mes-consulta-mov-home', function(e) {
        e.preventDefault();
        e.stopPropagation();
        carregarConsultaMesMovHome($(this).data('ano'), $(this).data('mes'), $(this).data('rotulo'));
    });

    $('#btn-consulta-nfe-home').on('click', function(e) {
        if (!isGestaoTransportesHome) {
            return;
        }
        e.preventDefault();
        mostrarConsultaNfeHome();
    });

    $('#btn-consulta-movimentacao-home').on('click', function(e) {
        if (!isGestaoTransportesHome) {
            return;
        }
        e.preventDefault();
        consultaTransportesHome = 'movimentacao';
        consultaMesNfAtualHome = { ano: null, mes: null, rotulo: '' };
        consultaMesManAtualHome = { ano: null, mes: null, rotulo: '' };
        atualizarBotoesTrocaConsultaTransportesHome();
        restaurarConsultaMovHome();
        recarregarAgrupamentoMovHome();
    });

    $('#btn-consulta-manifestos-home').on('click', function(e) {
        if (!isGestaoTransportesHome) {
            return;
        }
        e.preventDefault();
        consultaTransportesHome = 'manifestos';
        consultaMesNfAtualHome = { ano: null, mes: null, rotulo: '' };
        consultaMesMovAtualHome = { ano: null, mes: null, rotulo: '' };
        limparFiltrosConsultaManifestoHome();
        atualizarBotoesTrocaConsultaTransportesHome();
        restaurarConsultaManHome();
        recarregarAgrupamentoManHome();
    });

    $('#btn-consulta-manifesto-rte-home').on('click', function(e) {
        if (!isGestaoTransportesHome) {
            return;
        }
        e.preventDefault();
        limparFiltrosConsultaManifestoHome();
        carregarConsultaRteHome();
    });

    $('#btn-filtrar-nfe-home').on('click', function() {
        consultaMesNfAtualHome = { ano: null, mes: null, rotulo: '' };
        restaurarConsultaNfHome();
    });

    $('#btn-limpar-filtro-nfe-home').on('click', function() {
        limparFiltrosConsultaNfHome();
        consultaMesNfAtualHome = { ano: null, mes: null, rotulo: '' };
        restaurarConsultaNfHome();
    });

    $('#filtro-nf-data-inicio-home, #filtro-nf-data-fim-home').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#btn-filtrar-nfe-home').trigger('click');
        }
    });

    $('#btn-filtrar-manifesto-home, #btn-filtrar-manifesto-rte-home').on('click', function() {
        aplicarFiltroConsultaManifestoHome();
    });

    $('#filtro-rte-data-inicio-home, #filtro-rte-data-fim-home').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            aplicarFiltroConsultaManifestoHome();
        }
    });

    $('#filtro-man-destinatario-home').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            aplicarFiltroConsultaManifestoHome();
        }
    });

    $('#btn-limpar-filtro-manifesto-home, #btn-limpar-filtro-manifesto-rte-home').on('click', function() {
        limparFiltrosConsultaManifestoHome();
        aplicarFiltroConsultaManifestoHome();
    });

    if (isGestaoTransportesHome) {
        var consultaUrlHome = String(new URLSearchParams(window.location.search).get('consulta') || '').toLowerCase();
        if (consultaUrlHome === 'movimentacao') {
            consultaTransportesHome = 'movimentacao';
            consultaMesNfAtualHome = { ano: null, mes: null, rotulo: '' };
            atualizarBotoesTrocaConsultaTransportesHome();
            restaurarConsultaMovHome();
            recarregarAgrupamentoMovHome();
        } else if (consultaUrlHome === 'comercial') {
            consultaTransportesHome = 'manifestos';
            consultaMesNfAtualHome = { ano: null, mes: null, rotulo: '' };
            atualizarBotoesTrocaConsultaTransportesHome();
            mostrarEntradaComercialHome();
        } else if (consultaUrlHome === 'manifestos') {
            consultaTransportesHome = 'manifestos';
            consultaMesNfAtualHome = { ano: null, mes: null, rotulo: '' };
            atualizarBotoesTrocaConsultaTransportesHome();
            restaurarConsultaManHome();
            recarregarAgrupamentoManHome();
        } else if (consultaUrlHome === 'manifesto_rte') {
            carregarConsultaRteHome();
        }
    }

    $('#btn-cadastrar-mov-historico-home').on('click', function() {
        abrirCadastroMovimentacaoHome();
    });

    $('#btn-gerar-pdf-mov-historico-home').on('click', function() {
        abrirExportacaoPdfMovHome();
    });

    $('#btn-gerar-pdf-evento-historico-home').on('click', function() {
        abrirExportacaoPdfEventoHome('gestor');
    });

    $('#btn-gerar-pdf-evento-user-home').on('click', function() {
        abrirExportacaoPdfEventoHome('user');
    });

    $('#btn-filtrar-mov-home').on('click', function() {
        if (consultaMesMovAtualHome.ano && consultaMesMovAtualHome.mes) {
            carregarConsultaMesMovHome(consultaMesMovAtualHome.ano, consultaMesMovAtualHome.mes, consultaMesMovAtualHome.rotulo, false);
        }
    });

    $(document).on('change', '#filtro-mov-cc1-home', function() {
        aplicarCascataFiltroCcMovHome({
            cc1: $(this).val() || '',
            cc2: '',
            cc3: ''
        });
    });

    $(document).on('change', '#filtro-mov-cc2-home', function() {
        aplicarCascataFiltroCcMovHome({
            cc1: $('#filtro-mov-cc1-home').val() || '',
            cc2: $(this).val() || '',
            cc3: ''
        });
    });

    $('#btn-limpar-filtro-mov-home').on('click', function() {
        if (consultaMesMovAtualHome.ano && consultaMesMovAtualHome.mes) {
            resetarFiltrosConsultaMovHome();
            carregarConsultaMesMovHome(consultaMesMovAtualHome.ano, consultaMesMovAtualHome.mes, consultaMesMovAtualHome.rotulo, false);
        }
    });

    $('#filtros-consulta-mov-home').on('keydown', 'input', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            e.preventDefault();
            $('#btn-filtrar-mov-home').trigger('click');
        }
    });

    $(document).on('click', '.btn-editar-mov-historico', function(e) {
        e.preventDefault();
        e.stopPropagation();
        abrirEdicaoMovimentacaoHome({
            id: $(this).attr('data-id'),
            origem: $(this).attr('data-origem') || 'historico',
            data: $(this).attr('data-data'),
            descricao: $(this).attr('data-descricao'),
            tipo_evento: $(this).attr('data-tipo'),
            banco: $(this).attr('data-banco'),
            valor: $(this).attr('data-valor'),
            cc1: $(this).attr('data-cc1'),
            cc2: $(this).attr('data-cc2'),
            cc3: $(this).attr('data-cc3')
        });
    });

    $(document).on('click', '.btn-excluir-mov-historico', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var id = $(this).attr('data-id');
        var origem = $(this).attr('data-origem') || 'historico';
        var descricao = $(this).attr('data-descricao') || 'este lançamento';
        if (!id) {
            alert('Lançamento não encontrado para excluir.');
            return;
        }
        if (!confirm('Deseja excluir a movimentação "' + descricao + '"?\n\nEsta ação não pode ser desfeita.')) {
            return;
        }
        $.ajax({
            url: urlNomeTomadorHome(routeExcluirMovHistoricoHome, id),
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: { _token: tokenCsrfHome(), _method: 'DELETE', origem: origem },
            success: function(response) {
                alert((response && response.message) ? response.message : 'Movimentação excluída.');
                recarregarConsultasMovHome();
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir a movimentação.');
            }
        });
    });

    $('#form-movimentacao-historico-home').on('submit', function(e) {
        e.preventDefault();
        var id = $('#mov-historico-id').val();
        var dados = {
            _token: tokenCsrfHome(),
            origem: $('#mov-historico-origem').val() || 'historico',
            data: dataMovimentacaoDoInputHome($('#mov-historico-data').val()),
            descricao: $('#mov-historico-descricao').val(),
            tipo_evento: $('#mov-historico-tipo-evento').val(),
            banco: String($('#mov-historico-banco').val() || '').trim().toUpperCase(),
            valor: valorParaMascaraMoedaNfse($('#mov-historico-valor').val()),
            cc1: $('#mov-historico-cc1').val() || '',
            cc2: $('#mov-historico-cc2').val() || '',
            cc3: $('#mov-historico-cc3').val() || ''
        };
        if (!dados.data || !dados.tipo_evento || !dados.banco || !dados.valor) {
            alert('Preencha data, tipo evento, banco e valor.');
            return;
        }
        var $btn = $('#btn-salvar-mov-historico-home');
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Salvando...');
        var url = routeCriarMovHistoricoHome;
        if (id) {
            url = urlNomeTomadorHome(routeAtualizarMovHistoricoHome, id);
            dados._method = 'PUT';
        }
        $.ajax({
            url: url,
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: dados,
            success: function(response) {
                $('#modal-movimentacao-historico-home').modal('hide');
                alert((response && response.message) ? response.message : 'Movimentação salva.');
                recarregarConsultasMovHome();
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao salvar a movimentação.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var erros = [];
                    $.each(xhr.responseJSON.errors, function(_, lista) {
                        erros = erros.concat(lista);
                    });
                    if (erros.length) {
                        msg = erros.join('\n');
                    }
                }
                alert(msg);
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });

    $(document).on('input', '#mov-historico-valor', function() {
        this.value = formatarMascaraMoedaNfse(this.value);
    });

    $(document).on('change', '#mov-historico-cc1', function() {
        aplicarCascataCcMovHome({
            cc1: $(this).val() || '',
            cc2: '',
            cc3: ''
        });
    });

    $(document).on('change', '#mov-historico-cc2', function() {
        aplicarCascataCcMovHome({
            cc1: $('#mov-historico-cc1').val() || '',
            cc2: $(this).val() || '',
            cc3: ''
        });
    });

    $('#btn-novo-cc1-mov-home').on('click', function() {
        abrirPopupNovoCcMovHome(1);
    });
    $('#btn-novo-cc2-mov-home').on('click', function() {
        abrirPopupNovoCcMovHome(2);
    });
    $('#btn-novo-cc3-mov-home').on('click', function() {
        abrirPopupNovoCcMovHome(3);
    });

    $('#form-novo-cc-mov-home').on('submit', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var nome = $.trim($('#popup-cc-mov-nome').val() || '');
        var nivel = parseInt($('#popup-cc-mov-nivel').val(), 10) || 1;
        var idPai = $('#popup-cc-mov-id-pai').val() || '';
        var idExistente = $('#popup-cc-mov-id').val() || '';
        var permitirEdicao = $('#popup-cc-mov-permitir-edicao').is(':checked');
        if (!nome) {
            alert('Informe o nome do centro de custo.');
            return;
        }
        if (idExistente && !permitirEdicao) {
            selecionarCcSalvoNoFormularioHome(dadosCcEncontradoPopupMovHome || {
                id: idExistente,
                nome_cc: nome,
                nivel: nivel,
                id_pai: idPai || null
            });
            $('#modal-novo-cc-mov-home').modal('hide');
            restaurarModalPaiCadastroNfHome();
            return;
        }
        if (!routeSalvarCcTransportesHome) {
            alert('Rota de cadastro de centro de custo não encontrada.');
            return;
        }
        var $btn = $('#btn-salvar-novo-cc-mov-home');
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Salvando...');
        var payload = {
            _token: tokenCsrfHome(),
            nome_cc: nome,
            nivel: nivel,
            id_pai: idPai
        };
        if (idExistente && permitirEdicao) {
            payload.id = idExistente;
        }
        $.ajax({
            url: routeSalvarCcTransportesHome,
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: payload,
            success: function(response) {
                var dados = (response && response.dados) ? response.dados : {};
                if (dados.id) {
                    gravarCcNaListaLocalHome({
                        id: dados.id,
                        nome_cc: dados.nome_cc || nome,
                        nivel: dados.nivel || nivel,
                        id_pai: dados.id_pai || idPai || null
                    });
                    selecionarCcSalvoNoFormularioHome(dados);
                }
                $('#modal-novo-cc-mov-home').modal('hide');
                restaurarModalPaiCadastroNfHome();
            },
            error: function(xhr) {
                alert(mensagemAjaxCadastroNfHome(xhr, 'Erro ao salvar o centro de custo.'));
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });

    $(document).on('input', '#popup-cc-mov-nome', function() {
        if (popupCcMovEmEdicaoHome()) {
            return;
        }
        clearTimeout(buscaCcMovTimerHome);
        buscaCcMovTimerHome = setTimeout(function() {
            buscarCcPorNomePopupHome(false);
        }, 250);
    });

    $(document).on('click', '#lista-sugestoes-cc-mov-home .list-group-item', function() {
        var id = $(this).attr('data-id');
        var item = (centrosCustoTransportesHome || []).find(function(cc) {
            return String(cc.id) === String(id);
        });
        if (item) {
            $('#popup-cc-mov-nome').val(item.nome_cc || '');
            aplicarDadosCcPopupMovHome(item, true);
            buscarCcPorNomePopupHome(true);
        }
    });

    $('#popup-cc-mov-permitir-edicao').on('change', function() {
        if (!$(this).is(':checked') && dadosCcEncontradoPopupMovHome) {
            $('#popup-cc-mov-nome').val(dadosCcEncontradoPopupMovHome.nome_cc || '');
        }
        atualizarEstadoEdicaoPopupCcMovHome();
        if ($(this).is(':checked')) {
            $('#popup-cc-mov-nome').trigger('focus');
        } else {
            buscarCcPorNomePopupHome(true);
        }
    });

    $('#btn-excluir-cc-mov-home').on('click', function() {
        var id = $('#popup-cc-mov-id').val() || '';
        var nome = $.trim($('#popup-cc-mov-nome').val() || (dadosCcEncontradoPopupMovHome && dadosCcEncontradoPopupMovHome.nome_cc) || '');
        var nivel = parseInt($('#popup-cc-mov-nivel').val(), 10) || 1;
        if (!id) {
            return;
        }
        var qtd = qtdVinculosCcPopupHome(dadosCcEncontradoPopupMovHome);
        if (qtd > 0) {
            var detalhe = mensagemVinculosCcPopupHome(dadosCcEncontradoPopupMovHome);
            alert('Não é possível excluir o centro de custo "' + nome + '".\n\nExistem ' + detalhe + '.\nRemova os vínculos antes de excluir.');
            return;
        }
        if (!routeExcluirCcTransportesHome) {
            alert('Rota de exclusão de centro de custo não encontrada.');
            return;
        }
        if (!confirm('Excluir definitivamente o CC' + nivel + ' "' + nome + '"?\n\nSó é permitido porque não há movimentações nem centros subordinados vinculados.\nEsta ação não pode ser desfeita.')) {
            return;
        }
        var $btn = $(this);
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Excluindo...');
        $.ajax({
            url: urlNomeTomadorHome(routeExcluirCcTransportesHome, id),
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: { _token: tokenCsrfHome() },
            success: function(response) {
                removerCcDaListaLocalHome(id);
                var valores = {
                    cc1: $('#mov-historico-cc1').val() || '',
                    cc2: $('#mov-historico-cc2').val() || '',
                    cc3: $('#mov-historico-cc3').val() || ''
                };
                if (String(valores.cc1) === String(id)) {
                    valores.cc1 = '';
                    valores.cc2 = '';
                    valores.cc3 = '';
                } else if (String(valores.cc2) === String(id)) {
                    valores.cc2 = '';
                    valores.cc3 = '';
                } else if (String(valores.cc3) === String(id)) {
                    valores.cc3 = '';
                }
                aplicarCascataCcMovHome(valores);
                $('#modal-novo-cc-mov-home').modal('hide');
                restaurarModalPaiCadastroNfHome();
                alert((response && response.message) ? response.message : 'Centro de custo excluído.');
            },
            error: function(xhr) {
                alert(mensagemAjaxCadastroNfHome(xhr, 'Erro ao excluir o centro de custo.'));
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });

    $('#tabela-historico-home').on('click', '.btn-excluir-nota-fiscal-nf', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var indice = $(this).attr('data-indice-notas');
        var nome = $(this).attr('data-nome') || 'este tomador';
        var nfse = $(this).attr('data-nfse') || '';
        var notas = notasDoIndiceConsultaHome(indice);
        var notaLinha = notas.length ? notas[0] : null;
        var id = parseInt(notaLinha && notaLinha.id, 10);
        if (!id) {
            alert('Nenhuma nota fiscal encontrada para excluir nesta linha.');
            return;
        }
        if (!routeExcluirNotasFiscaisHome) {
            alert('Rota de exclusão da nota fiscal não encontrada.');
            return;
        }
        var rotuloNfse = nfse || notaLinha.numero_nfse || '';
        var mensagem = 'Deseja excluir a nota fiscal' + (rotuloNfse ? (' NFS-e ' + rotuloNfse) : '') +
            ' de "' + nome + '"?\n\nSomente esta nota será excluída. As demais notas do tomador neste mês serão mantidas.';
        if (!confirm(mensagem)) {
            return;
        }
        $.ajax({
            url: routeExcluirNotasFiscaisHome,
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: { _token: tokenCsrfHome(), ids: [id] },
            success: function(response) {
                alert((response && response.message) ? response.message : 'Nota fiscal excluída.');
                atualizarTotaisConsultaNfAposAlteracaoHome();
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir a nota fiscal.');
            }
        });
    });

    $('#tabela-historico-home').on('click', '.btn-editar-nota-historico-nf', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var indice = $(this).attr('data-indice-notas');
        abrirEdicaoNotaHistoricoHome(notasDoIndiceConsultaHome(indice));
    });

    $(document).on('change', '#edit-nf-historico-permitir-edicao', aplicarEdicaoCamposBloqueadosNotaHome);

    $('#select-nota-historico-home').on('change', function() {
        var id = String($(this).val() || '');
        var notas = $(this).data('notas') || [];
        var nota = null;
        for (var i = 0; i < notas.length; i++) {
            if (String(notas[i].id) === id) {
                nota = notas[i];
                break;
            }
        }
        if (nota) {
            preencherFormNotaHistoricoHome(nota);
        }
    });

    $('#form-editar-nota-historico-home').on('submit', function(e) {
        e.preventDefault();
        var id = $('#edit-nf-historico-id').val();
        if (!id) {
            alert('Nota fiscal não encontrada para editar.');
            return;
        }
        var $btn = $('#btn-salvar-nota-historico-home');
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Salvando...');
        $.ajax({
            url: urlNomeTomadorHome(routeAtualizarNotaHistoricoHome, id),
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: {
                _token: tokenCsrfHome(),
                _method: 'PUT',
                numero_documento: $('#edit-nf-historico-numero-documento').val(),
                nome_prestador: $('#edit-nf-historico-nome-prestador').val(),
                nome_tomador: $('#edit-nf-historico-nome-tomador').val(),
                numero_documento_tomador: $('#edit-nf-historico-documento-tomador').val(),
                grupo_economico: $('#edit-nf-historico-grupo-economico').val(),
                numero_nfse: $('#edit-nf-historico-numero-nfse').val(),
                data_emissao: dataEmissaoDoInputDateHome($('#edit-nf-historico-data-emissao').val()),
                valor_total_nfse: valorParaMascaraMoedaNfse($('#edit-nf-historico-valor').val()),
                desconto_inadimplencia: valorParaMascaraMoedaNfse($('#edit-nf-historico-desconto-inadimplencia').val()),
                desconto_avarias: valorParaMascaraMoedaNfse($('#edit-nf-historico-desconto-avarias').val()),
                desconto_compras: valorParaMascaraMoedaNfse($('#edit-nf-historico-desconto-compras').val()),
                descricao: $('#edit-nf-historico-descricao').val()
            },
            success: function(response) {
                $('#modal-editar-nota-historico-home').modal('hide');
                alert((response && response.message) ? response.message : 'Nota fiscal atualizada.');
                atualizarTotaisConsultaNfAposAlteracaoHome();
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao salvar a nota fiscal.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var erros = [];
                    $.each(xhr.responseJSON.errors, function(_, lista) {
                        erros = erros.concat(lista);
                    });
                    if (erros.length) {
                        msg = erros.join('\n');
                    }
                }
                alert(msg);
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });

    $('#btn-cadastrar-nota-historico-home').on('click', function() {
        abrirCadastroNotaHistoricoHome();
    });

    $(document).on('input', '#cad-nf-historico-valor, #edit-nf-historico-valor, #cad-nf-historico-desconto-inadimplencia, #edit-nf-historico-desconto-inadimplencia, #cad-nf-historico-desconto-avarias, #edit-nf-historico-desconto-avarias, #cad-nf-historico-desconto-compras, #edit-nf-historico-desconto-compras', function() {
        this.value = formatarMascaraMoedaNfse(this.value);
    });

    $('#cad-nf-historico-nome-prestador').on('change', function() {
        aplicarPrestadorSelecionadoCadastroNfHome();
    });

    $('#cad-nf-historico-nome-tomador').on('change', function() {
        aplicarTomadorSelecionadoCadastroNfHome();
    });

    $('#form-cadastrar-nota-historico-home').on('submit', function(e) {
        e.preventDefault();
        var $optPrestador = $('#cad-nf-historico-nome-prestador option:selected');
        var $optTomador = $('#cad-nf-historico-nome-tomador option:selected');
        var nomePrestador = $optPrestador.attr('data-nome') || '';
        var nomeTomador = $optTomador.attr('data-nome') || '';
        if (!nomePrestador) {
            alert('Selecione o nome do prestador.');
            return;
        }
        if (!nomeTomador) {
            alert('Selecione o nome do tomador.');
            return;
        }
        var $btn = $('#btn-salvar-cadastro-nota-historico-home');
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Salvando...');
        $.ajax({
            url: routeCriarNotaHistoricoHome,
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: {
                _token: tokenCsrfHome(),
                numero_documento: $('#cad-nf-historico-numero-documento').val() || $optPrestador.attr('data-documento') || '',
                nome_prestador: nomePrestador,
                nome_tomador: nomeTomador,
                numero_documento_tomador: $('#cad-nf-historico-documento-tomador').val() || $optTomador.attr('data-documento') || '',
                grupo_economico: $('#cad-nf-historico-grupo-economico').val(),
                numero_nfse: $('#cad-nf-historico-numero-nfse').val(),
                data_emissao: dataEmissaoDoInputDateHome($('#cad-nf-historico-data-emissao').val()),
                valor_total_nfse: valorParaMascaraMoedaNfse($('#cad-nf-historico-valor').val()),
                desconto_inadimplencia: valorParaMascaraMoedaNfse($('#cad-nf-historico-desconto-inadimplencia').val()),
                desconto_avarias: valorParaMascaraMoedaNfse($('#cad-nf-historico-desconto-avarias').val()),
                desconto_compras: valorParaMascaraMoedaNfse($('#cad-nf-historico-desconto-compras').val()),
                descricao: $('#cad-nf-historico-descricao').val()
            },
            success: function(response) {
                $('#modal-cadastrar-nota-historico-home').modal('hide');
                alert((response && response.message) ? response.message : 'Nota fiscal cadastrada.');
                atualizarTotaisConsultaNfAposAlteracaoHome();
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao cadastrar a nota fiscal.';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var erros = [];
                    $.each(xhr.responseJSON.errors, function(_, lista) {
                        erros = erros.concat(lista);
                    });
                    if (erros.length) {
                        msg = erros.join('\n');
                    }
                }
                alert(msg);
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });

    $('#btn-novo-prestador-nf-home, #btn-novo-prestador-nf-edit-home').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var doc = $(this).is('#btn-novo-prestador-nf-edit-home')
            ? $('#edit-nf-historico-numero-documento').val()
            : $('#cad-nf-historico-numero-documento').val();
        abrirPopupNovoPrestadorNfHome(doc);
    });

    $('#btn-novo-tomador-nf-home, #btn-novo-tomador-nf-edit-home').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var doc = $(this).is('#btn-novo-tomador-nf-edit-home')
            ? $('#edit-nf-historico-documento-tomador').val()
            : $('#cad-nf-historico-documento-tomador').val();
        abrirPopupNovoTomadorNfHome(doc);
    });

    $('#popup-prestador-permitir-edicao').on('change', function() {
        if (!$(this).is(':checked')) {
            restaurarDadosPrestadorEncontradoPopupNfHome();
        }
        atualizarEstadoEdicaoPopupPrestadorNfHome();
        if ($(this).is(':checked')) {
            $('#popup-prestador-nome').trigger('focus');
        }
    });

    $('#popup-tomador-permitir-edicao').on('change', function() {
        if (!$(this).is(':checked')) {
            restaurarDadosTomadorEncontradoPopupNfHome();
        }
        atualizarEstadoEdicaoPopupTomadorNfHome();
        if ($(this).is(':checked')) {
            $('#popup-tomador-nome').trigger('focus');
        }
    });

    $('#popup-prestador-numero-documento').on('input', function() {
        var $campo = $(this);
        $campo.val(formatarDocumentoCnpjCpfNfHome($campo.val()));
        if (popupPrestadorEmEdicaoNfHome()) {
            return;
        }
        clearTimeout(buscaDocumentoPrestadorNfTimerHome);
        buscaDocumentoPrestadorNfTimerHome = setTimeout(function() {
            buscarPrestadorPorDocumentoNfHome($campo.val(), false);
        }, 350);
    });

    $('#popup-prestador-numero-documento').on('blur', function() {
        if (popupPrestadorEmEdicaoNfHome()) {
            return;
        }
        buscarPrestadorPorDocumentoNfHome($(this).val(), true);
    });

    $('#popup-tomador-numero-documento').on('input', function() {
        var $campo = $(this);
        $campo.val(formatarDocumentoCnpjCpfNfHome($campo.val()));
        if (popupTomadorEmEdicaoNfHome()) {
            return;
        }
        clearTimeout(buscaDocumentoTomadorNfTimerHome);
        buscaDocumentoTomadorNfTimerHome = setTimeout(function() {
            buscarTomadorPorDocumentoNfHome($campo.val(), false);
        }, 350);
    });

    $('#popup-tomador-numero-documento').on('blur', function() {
        if (popupTomadorEmEdicaoNfHome()) {
            return;
        }
        buscarTomadorPorDocumentoNfHome($(this).val(), true);
    });

    $('#popup-prestador-nome').on('input', function() {
        nomePrestadorAutoPreenchidoNfHome = false;
    });

    $('#popup-tomador-nome, #popup-tomador-sigla, #popup-tomador-grupo-economico').on('input', function() {
        nomeTomadorAutoPreenchidoNfHome = false;
    });

    $('#modal-novo-prestador-nf-home, #modal-novo-tomador-nf-home, #modal-novo-cc-mov-home').on('hidden.bs.modal', function() {
        restaurarModalPaiCadastroNfHome();
    });

    $('#form-novo-prestador-nf-home').on('submit', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var documento = $('#popup-prestador-numero-documento').val();
        var nome = $.trim($('#popup-prestador-nome').val() || '');
        var idExistente = $('#popup-prestador-id').val();
        var permitirEdicao = $('#popup-prestador-permitir-edicao').is(':checked');
        if (!somenteDigitosDocumentoNfHome(documento)) {
            alert('Informe o número do documento do prestador.');
            return;
        }
        if (!nome) {
            alert('Informe o nome do prestador.');
            return;
        }
        if (idExistente && !permitirEdicao) {
            aplicarPrestadorSalvoNosFormulariosNfHome(dadosPrestadorEncontradoPopupNfHome || {
                id: idExistente,
                nome_prestador: nome,
                numero_documento_prestador: documento
            }, documento, nome);
            $('#modal-novo-prestador-nf-home').modal('hide');
            restaurarModalPaiCadastroNfHome();
            return;
        }
        if (!routeSalvarNomePrestadorHome) {
            alert('Rota de cadastro de prestador não encontrada.');
            return;
        }
        var $btn = $('#btn-salvar-novo-prestador-nf-home');
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Salvando...');
        var payload = {
            _token: tokenCsrfHome(),
            numero_documento_prestador: documento,
            nome_prestador: nome
        };
        if (idExistente && permitirEdicao) {
            payload.id = idExistente;
        }
        $.ajax({
            url: routeSalvarNomePrestadorHome,
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: payload,
            success: function(response) {
                prestadoresCadastroNfHome = response.prestadores || prestadoresCadastroNfHome;
                var dados = response.dados || {};
                aplicarPrestadorSalvoNosFormulariosNfHome(dados, documento, nome);
                $('#modal-novo-prestador-nf-home').modal('hide');
                restaurarModalPaiCadastroNfHome();
            },
            error: function(xhr) {
                alert(mensagemAjaxCadastroNfHome(xhr, 'Erro ao salvar o prestador.'));
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });

    $('#form-novo-tomador-nf-home').on('submit', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var documento = $('#popup-tomador-numero-documento').val();
        var nome = $.trim($('#popup-tomador-nome').val() || '');
        var sigla = $.trim($('#popup-tomador-sigla').val() || '');
        var grupo = $.trim($('#popup-tomador-grupo-economico').val() || '');
        var idExistente = $('#popup-tomador-id').val();
        var permitirEdicao = $('#popup-tomador-permitir-edicao').is(':checked');
        if (!somenteDigitosDocumentoNfHome(documento)) {
            alert('Informe o número do documento do tomador.');
            return;
        }
        if (!nome) {
            alert('Informe o nome do tomador.');
            return;
        }
        if (idExistente && !permitirEdicao) {
            aplicarTomadorSalvoNosFormulariosNfHome(dadosTomadorEncontradoPopupNfHome || {
                id: idExistente,
                nome_tomador: nome,
                numero_documento_tomador: documento,
                sigla: sigla,
                grupo_economico: grupo
            }, documento, nome, grupo);
            $('#modal-novo-tomador-nf-home').modal('hide');
            restaurarModalPaiCadastroNfHome();
            return;
        }
        if (!routeSalvarNomeTomadorPopupHome) {
            alert('Rota de cadastro de tomador não encontrada.');
            return;
        }
        var $btn = $('#btn-salvar-novo-tomador-nf-home');
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Salvando...');
        var payload = {
            _token: tokenCsrfHome(),
            numero_documento_tomador: documento,
            nome_tomador: nome,
            sigla: sigla,
            grupo_economico: grupo
        };
        if (idExistente && permitirEdicao) {
            payload.id = idExistente;
        }
        $.ajax({
            url: routeSalvarNomeTomadorPopupHome,
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': tokenCsrfHome(), 'X-Requested-With': 'XMLHttpRequest' },
            data: payload,
            success: function(response) {
                tomadoresCadastroNfHome = response.tomadores || tomadoresCadastroNfHome;
                if (response.grupos_economicos) {
                    gruposEconomicosConsultaHome = response.grupos_economicos;
                }
                var dados = response.dados || {};
                aplicarTomadorSalvoNosFormulariosNfHome(dados, documento, nome, grupo);
                $('#modal-novo-tomador-nf-home').modal('hide');
                restaurarModalPaiCadastroNfHome();
            },
            error: function(xhr) {
                alert(mensagemAjaxCadastroNfHome(xhr, 'Erro ao salvar o tomador.'));
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });

    $('#tabela-historico-home').on('click', '.linha-mes-detalhe-nf', function(e) {
        if ($(e.target).closest('.mes-consulta-nf-home').length) {
            return;
        }
        var $link = $(this).find('.mes-consulta-nf-home');
        if ($link.length) {
            carregarConsultaMesNfHome($link.data('ano'), $link.data('mes'), $link.data('rotulo'));
        }
    });

    $('#tabela-historico-home').on('click', '.linha-mes-detalhe-man', function(e) {
        if ($(e.target).closest('.mes-consulta-man-home, .btn-excluir-mes-manifesto-historico').length) {
            return;
        }
        var $link = $(this).find('.mes-consulta-man-home');
        if ($link.length) {
            carregarConsultaMesManHome($link.data('ano'), $link.data('mes'), $link.data('rotulo'));
        }
    });

    $('#tabela-historico-home').on('click', '.linha-mes-detalhe-mov', function(e) {
        if ($(e.target).closest('.mes-consulta-mov-home').length) {
            return;
        }
        var $link = $(this).find('.mes-consulta-mov-home');
        if ($link.length) {
            carregarConsultaMesMovHome($link.data('ano'), $link.data('mes'), $link.data('rotulo'));
        }
    });

    $('#tabela-historico-home').on('click', '.vencimento-consulta-home', function(e) {
        e.preventDefault();
        e.stopPropagation();
        carregarConsultaTelefoneHome({
            id_empresa: $(this).attr('data-id-empresa'),
            id_operadora: $(this).attr('data-id-operadora'),
            data_vencimento: $(this).attr('data-vencimento'),
            empresa: $(this).attr('data-empresa'),
            operadora: $(this).attr('data-operadora')
        });
    });

    $('#tabela-historico-home').on('click', '.telefone-consulta-home', function(e) {
        e.preventDefault();
        e.stopPropagation();
        carregarConsultaEventoHome({
            id_empresa: $(this).attr('data-id-empresa'),
            id_operadora: $(this).attr('data-id-operadora'),
            id_conta: $(this).attr('data-id-conta'),
            data_vencimento: $(this).attr('data-vencimento'),
            telefone: $(this).attr('data-telefone'),
            empresa: $(this).attr('data-empresa'),
            operadora: $(this).attr('data-operadora'),
            conta: $(this).attr('data-conta')
        });
    });

    $('#btn-voltar-consulta-home').on('click', function() {
        voltarConsultaHome();
    });

    $('#btn-atualizar-cadastro-home').on('click', function() {
        mostrarPainelCadastroHome();
    });

    $('#btn-tratar-telefonia-home').on('click', function() {
        mostrarPainelTratarTelefoniaHome();
    });

    $('#btn-importar-home').on('click', function() {
        mostrarPainelImportarHome();
    });

    $('#btn-evolucao-grafica-home').on('click', function() {
        mostrarPainelEvolucaoHome();
    });

    $('#btn-evolucao-nfe-home').on('click', function() {
        consultaEvolucaoHome = 'nfe';
        aplicarModoEvolucaoGraficaHome(true);
    });

    $('#btn-evolucao-movimentacao-home').on('click', function() {
        consultaEvolucaoHome = 'movimentacao';
        aplicarModoEvolucaoGraficaHome(true);
    });

    $('#btn-evolucao-telefonia-home').on('click', function() {
        consultaEvolucaoHome = 'telefonia';
        aplicarModoEvolucaoGraficaHome(true);
    });

    $('#btn-voltar-historico-home, #btn-retorno-consulta-home, #btn-retorno-evolucao-home, #btn-retorno-importar-home, #btn-retorno-tratar-telefonia-home, #btn-retorno-sistemas-apoio-home').on('click', function() {
        if (!$('#painel-comercial-home').hasClass('d-none') && typeof routeHomeTransportadoraComercial !== 'undefined' && routeHomeTransportadoraComercial) {
            window.location.href = routeHomeTransportadoraComercial;
            return;
        }
        mostrarPainelHistoricoHome();
    });

    $('#btn-filtrar-evolucao-manifesto-home').on('click', function() {
        if ($('#painel-evolucao-home').hasClass('d-none')) {
            return;
        }
        carregarEvolucaoManifestoHome();
    });

    $('#btn-limpar-evolucao-manifesto-home').on('click', function() {
        aplicarMesCorrenteEvolucaoManifestoHome();
        if ($('#painel-evolucao-home').hasClass('d-none')) {
            return;
        }
        carregarEvolucaoManifestoHome();
    });

    $('#filtro-tipo-grafico-evolucao-manifesto-home').on('change', function() {
        if ($('#painel-evolucao-home').hasClass('d-none') || consultaEvolucaoHome !== 'manifesto') {
            return;
        }
        carregarEvolucaoManifestoHome();
    });

    $('#filtros-evolucao-manifesto-home').on('keydown', 'input, select', function(e) {
        if (e.key !== 'Enter') {
            return;
        }
        e.preventDefault();
        if ($('#painel-evolucao-home').hasClass('d-none')) {
            return;
        }
        carregarEvolucaoManifestoHome();
    });

    $('#filtro-empresa-evolucao-home').on('change', function() {
        filtrarContasEvolucaoHome();
    });

    $('#btn-limpar-evolucao-nf-home').on('click', function() {
        if ($('#painel-evolucao-home').hasClass('d-none') || consultaEvolucaoHome !== 'nfe') {
            return;
        }
        aplicarConsultaPadraoEvolucaoNfHome();
        carregarEvolucaoGraficaHome();
    });

    $('#btn-buscar-evolucao-home, #btn-buscar-evolucao-nf-home, #btn-buscar-evolucao-mov-home, #filtro-metric-evolucao-home, #filtro-tipo-grafico-evolucao-nf-home, #filtro-tipo-grafico-evolucao-mov-home').on('click change', function(e) {
        if (e.type === 'change' && this.id !== 'filtro-metric-evolucao-home' && this.id !== 'filtro-tipo-grafico-evolucao-nf-home' && this.id !== 'filtro-tipo-grafico-evolucao-mov-home') {
            return;
        }
        if ($('#painel-evolucao-home').hasClass('d-none')) {
            return;
        }
        carregarEvolucaoGraficaHome();
    });

    $('#filtro-ano-evolucao-nf-home').on('change', function() {
        preencherPeriodoAnoEvolucaoNfHome($(this).val());
    });

    $('#filtro-ano-evolucao-mov-home').on('change', function() {
        preencherPeriodoAnoEvolucaoMovHome($(this).val());
    });

    $('#filtros-evolucao-transportadora-home, #filtros-evolucao-mov-home').on('keydown', 'input, select', function(e) {
        if (e.key !== 'Enter') {
            return;
        }
        e.preventDefault();
        if ($('#painel-evolucao-home').hasClass('d-none')) {
            return;
        }
        carregarEvolucaoGraficaHome();
    });

    window.abrirCadastroMovimentacaoHome = abrirCadastroMovimentacaoHome;
    window.abrirEdicaoMovimentacaoHome = abrirEdicaoMovimentacaoHome;
    window.recarregarConsultasMovHome = recarregarConsultasMovHome;

    @include('tratar-telecom.partials.cadastro-telefones-scripts')
    @include('home.partials.sistemas-apoio-scripts')
    @if(!empty($isGestaoTransportes))
        @include('home.partials.previsao-custo-scripts')
        @include('home.partials.gps-scripts')
        @include('home.partials.manifestar-entrega-scripts')
        @include('home.partials.comercial-scripts')
    @endif
});
</script>
@if(!empty($isGestaoTransportes))
    @include('tratar-telecom.partials.form-importacao-scripts')
    <script>
        @include('tratar-telecom.partials.modais-cadastro-empresa-operadora-conta-scripts')
    </script>
@endif
@endsection
