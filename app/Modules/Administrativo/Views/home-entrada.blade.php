@extends('layouts.app')

@section('title', 'Home')

@section('content')
<style>
    .pagina-entrada-home {
        position: relative;
        min-height: calc(100vh - 180px);
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 48px 16px 32px;
        overflow: hidden;
        background: transparent;
    }

    .fundo-entrada-telefonia,
    .fundo-entrada-transporte {
        position: absolute;
        top: 0;
        bottom: 0;
        width: 52%;
        background-size: cover;
        background-position: center;
        opacity: 0.82;
        filter: brightness(1.7) contrast(1.12) saturate(1.15);
        pointer-events: none;
        z-index: 0;
    }

    .fundo-entrada-telefonia {
        left: 0;
        background-image: url('{{ asset('img/entrada/fundo-telefonia.jpg') }}');
        -webkit-mask-image: linear-gradient(to right, #000 68%, transparent 100%);
        mask-image: linear-gradient(to right, #000 68%, transparent 100%);
    }

    .fundo-entrada-transporte {
        right: 0;
        background-image: url('{{ asset('img/entrada/fundo-transportadora.jpg') }}');
        -webkit-mask-image: linear-gradient(to left, #000 68%, transparent 100%);
        mask-image: linear-gradient(to left, #000 68%, transparent 100%);
    }

    .cartao-entrada-home {
        position: relative;
        z-index: 1;
        width: 100%;
        max-width: 760px;
        background: #152238;
        border: 2px solid #7eb6ff;
        border-radius: 14px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.28);
        padding: 36px 32px 32px;
        text-align: center;
    }

    .cartao-entrada-home h1 {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 8px;
        color: #ffffff;
    }

    .cartao-entrada-home .subtitulo-entrada {
        color: #d6e4ff;
        font-size: 1.05rem;
        margin-bottom: 22px;
    }

    .dados-acesso-entrada {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px 18px;
        text-align: left;
        margin: 0 auto 12px;
        max-width: 100%;
    }

    .dados-acesso-entrada-tripla {
        display: grid;
        grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.3fr) minmax(0, 1.2fr);
        gap: 10px;
        text-align: left;
        margin: 0 auto 28px;
        max-width: 100%;
    }

    .dados-acesso-entrada .item-dado,
    .dados-acesso-entrada-tripla .item-dado {
        background: #0b1220;
        border: 1px solid #3d5578;
        border-radius: 8px;
        padding: 8px 10px;
        min-width: 0;
    }

    .dados-acesso-entrada .item-dado span,
    .dados-acesso-entrada-tripla .item-dado span {
        display: block;
        color: #9fb3c8;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 3px;
        white-space: nowrap;
    }

    .dados-acesso-entrada .item-dado strong,
    .dados-acesso-entrada-tripla .item-dado strong {
        color: #ffffff;
        font-size: 0.92rem;
        font-weight: 700;
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .totalizadores-entrada {
        margin: 0 auto 22px;
        text-align: left;
    }

    .totalizadores-entrada-cabeca {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }

    .totalizadores-entrada-cabeca .rotulo-totalizadores {
        color: #ffe066;
        font-size: 0.85rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        margin: 0;
    }

    .seletor-mes-entrada {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
    }

    .seletor-mes-entrada .btn-mes-entrada {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border-radius: 8px;
        border: 1px solid #7eb6ff;
        background: #0b1220;
        color: #ffffff;
        font-size: 1.1rem;
        font-weight: 700;
        text-decoration: none;
        line-height: 1;
    }

    .seletor-mes-entrada .btn-mes-entrada:hover {
        background: #1c3354;
        color: #ffffff;
    }

    .seletor-mes-entrada input[type="month"] {
        height: 34px;
        background: #0b1220;
        color: #ffffff;
        border: 1px solid #7eb6ff;
        border-radius: 8px;
        padding: 0 10px;
        font-weight: 700;
        color-scheme: dark;
    }

    .seletor-mes-entrada .btn-mes-atual {
        height: 34px;
        border-radius: 8px;
        border: 1px solid #7eb6ff;
        background: #0b1220;
        color: #d6e4ff;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 0 10px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
    }

    .seletor-mes-entrada .btn-mes-atual:hover {
        background: #1c3354;
        color: #ffffff;
    }

    .valores-totalizadores-entrada {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .valores-totalizadores-entrada .total-entrada {
        background: #0b1220;
        border: 1px solid #3d5578;
        border-radius: 10px;
        padding: 14px 14px 12px;
        min-width: 0;
    }

    .valores-totalizadores-entrada .total-entrada span {
        display: block;
        color: #9fb3c8;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 4px;
    }

    .valores-totalizadores-entrada .total-entrada strong {
        display: block;
        font-size: 1.35rem;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .valores-totalizadores-entrada .total-previsto {
        border-color: #ffe066;
    }

    .valores-totalizadores-entrada .total-previsto strong {
        color: #ffe066;
    }

    .valores-totalizadores-entrada .total-pago {
        border-color: #3dd68c;
    }

    .valores-totalizadores-entrada .total-pago strong {
        color: #3dd68c;
    }

    .moldura-botoes-entrada {
        border: 2px solid #7eb6ff;
        border-radius: 12px;
        padding: 28px 20px;
        background: #102033;
        max-width: 520px;
        margin: 0 auto;
    }

    .moldura-botoes-entrada .rotulo-moldura {
        color: #ffe066;
        font-size: 0.85rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        margin-bottom: 18px;
    }

    .grupo-botoes-entrada {
        display: flex;
        justify-content: center;
        align-items: flex-start;
        gap: 18px;
        flex-wrap: wrap;
    }

    .coluna-botoes-entrada {
        display: flex;
        flex-direction: column;
        gap: 12px;
        align-items: stretch;
    }

    .grupo-botoes-entrada .btn-modulo-entrada {
        min-width: 180px;
        min-height: 54px;
        font-size: 1.05rem;
        font-weight: 700;
        border-radius: 8px;
        padding: 12px 22px;
    }

    .opcao-menu-lateral-entrada {
        margin-top: 22px;
        padding-top: 18px;
        border-top: 1px solid #3d5578;
        text-align: center;
    }

    .opcao-menu-lateral-entrada .form-check {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        padding: 8px 14px;
        background: #0b1220;
        border: 1px solid #3d5578;
        border-radius: 8px;
    }

    .opcao-menu-lateral-entrada .form-check-input {
        width: 18px;
        height: 18px;
        margin: 0;
        cursor: pointer;
    }

    .opcao-menu-lateral-entrada .form-check-label {
        color: #ffffff;
        font-weight: 700;
        cursor: pointer;
        margin: 0;
    }

    @media (max-width: 576px) {
        .dados-acesso-entrada,
        .dados-acesso-entrada-tripla {
            grid-template-columns: 1fr;
        }

        .valores-totalizadores-entrada {
            grid-template-columns: 1fr;
        }

        .grupo-botoes-entrada .btn-modulo-entrada {
            width: 100%;
        }

        .coluna-botoes-entrada {
            width: 100%;
        }

        .pagina-entrada-home {
            padding: 16px 8px 24px;
            min-height: auto;
        }

        .cartao-entrada-home {
            padding: 20px 14px;
        }

        .cartao-entrada-home h1 {
            font-size: 1.3rem;
        }
    }
</style>

<div class="pagina-entrada-home">
    <div class="fundo-entrada-telefonia" aria-hidden="true"></div>
    <div class="fundo-entrada-transporte" aria-hidden="true"></div>
    <div class="cartao-entrada-home">
        <h1>Bem-vindo(a), {{ $nomeUsuario }}</h1>
        <p class="subtitulo-entrada mb-0">Acesso registrado no sistema</p>

        <div class="dados-acesso-entrada mt-4">
            <div class="item-dado">
                <span>Usuário</span>
                <strong title="{{ $nomeUsuario }}">{{ $nomeUsuario }}</strong>
            </div>
            <div class="item-dado">
                <span>Login</span>
                <strong title="{{ $loginUsuario }}">{{ $loginUsuario }}</strong>
            </div>
        </div>
        <div class="dados-acesso-entrada-tripla">
            <div class="item-dado">
                <span>Perfil</span>
                <strong title="{{ $perfilUsuario }}">{{ $perfilUsuario }}</strong>
            </div>
            <div class="item-dado">
                <span>Empresa</span>
                <strong title="{{ $nomeEmpresaUsuario }}">{{ $nomeEmpresaUsuario }}</strong>
            </div>
            <div class="item-dado">
                <span>Data e horário do acesso</span>
                <strong title="{{ $acessoEm }}">{{ $acessoEm }}</strong>
            </div>
        </div>

        <div class="totalizadores-entrada">
            <div class="totalizadores-entrada-cabeca">
                <p class="rotulo-totalizadores">Previsão de custo — {{ $mesEntradaRotulo }}</p>
                <form method="get" action="{{ route('home') }}" class="seletor-mes-entrada">
                    <a href="{{ route('home', ['mes' => $mesEntradaAnterior]) }}" class="btn-mes-entrada" title="Mês anterior" aria-label="Mês anterior">‹</a>
                    <input type="month" name="mes" value="{{ $mesEntradaValor }}" aria-label="Alterar mês" onchange="this.form.submit()">
                    <a href="{{ route('home', ['mes' => $mesEntradaSeguinte]) }}" class="btn-mes-entrada" title="Próximo mês" aria-label="Próximo mês">›</a>
                    @unless($mesEntradaEhAtual)
                        <a href="{{ route('home') }}" class="btn-mes-atual" title="Voltar ao mês atual">Mês atual</a>
                    @endunless
                </form>
            </div>
            <div class="valores-totalizadores-entrada">
                <div class="total-entrada total-previsto">
                    <span>Total previsto</span>
                    <strong title="R$ {{ number_format($totaisMesEntrada['previsto'], 2, ',', '.') }}">R$ {{ number_format($totaisMesEntrada['previsto'], 2, ',', '.') }}</strong>
                </div>
                <div class="total-entrada total-pago">
                    <span>Total pago</span>
                    <strong title="R$ {{ number_format($totaisMesEntrada['pago'], 2, ',', '.') }}">R$ {{ number_format($totaisMesEntrada['pago'], 2, ',', '.') }}</strong>
                </div>
            </div>
        </div>

        <div class="moldura-botoes-entrada">
            <div class="rotulo-moldura">Módulos</div>
            <div class="grupo-botoes-entrada">
                <a href="{{ route('home.telefonia') }}" class="btn btn-primary btn-modulo-entrada" title="Abrir a home de telefonia">
                    <i class="fas fa-phone-alt me-2"></i>Telefonia
                </a>
                @if(Route::has('transportadora.index'))
                    <a href="{{ route('home.transportadora') }}" class="btn btn-info btn-modulo-entrada" title="Abrir a home da transportadora">
                        <i class="fas fa-truck me-2"></i>Transporte
                    </a>
                @endif
            </div>
            <div class="opcao-menu-lateral-entrada">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="chk-ativar-menu-lateral">
                    <label class="form-check-label" for="chk-ativar-menu-lateral">Ativar menu lateral</label>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
