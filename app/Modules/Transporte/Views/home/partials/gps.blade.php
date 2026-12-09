<style>
    #btn-gps-home {
        background: #117a65 !important;
        color: #ffffff !important;
    }

    #btn-gps-home:hover {
        background: #0e6655 !important;
        color: #ffffff !important;
    }

    #btn-atualizar-gps-home {
        margin-top: 8px;
        background: #117a65 !important;
        color: #ffffff !important;
        font-size: 12px;
    }

    #btn-atualizar-gps-home:hover {
        background: #0e6655 !important;
        color: #ffffff !important;
    }

    #totais-gps-home {
        margin-top: 10px;
        padding: 8px 10px;
        border: 1px solid #e4d4ff;
        border-radius: 12px;
        background: #161b2c;
        color: #e8eef9;
        font-size: 12px;
    }

    html.tema-azul #totais-gps-home {
        background: #ffffff;
        color: #1b2559;
        border-color: #e9edf7;
    }

    #totais-gps-home .totais-gps-titulo {
        font-weight: 700;
        margin-bottom: 6px;
    }

    #totais-gps-home .totais-gps-linha {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 4.6rem 4.8rem;
        gap: 8px;
        align-items: baseline;
        margin-bottom: 2px;
    }

    #totais-gps-home .totais-gps-fixo,
    #totais-gps-home .totais-gps-filtro-num {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    #totais-gps-home .totais-gps-filtro-num {
        color: #f1c40f;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.2;
    }

    html.tema-azul #totais-gps-home .totais-gps-filtro-num {
        color: #d4ac0d;
    }

    #totais-gps-home .totais-gps-linha.cabecalho {
        color: #9eb0c9;
        font-size: 13px;
        font-weight: 700;
    }

    #totais-gps-home .totais-gps-linha.cabecalho .totais-gps-filtro-num {
        color: #f1c40f;
        font-size: 13px;
    }

    html.tema-azul #totais-gps-home .totais-gps-linha.cabecalho {
        color: #5d6b89;
    }

    html.tema-azul #totais-gps-home .totais-gps-linha.cabecalho .totais-gps-filtro-num {
        color: #d4ac0d;
    }

    #totais-gps-home .totais-gps-fontes-titulo {
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid #e4d4ff;
    }

    html.tema-azul #totais-gps-home .totais-gps-fontes-titulo {
        border-top-color: #e9edf7;
    }

    #totais-gps-home .totais-gps-linha.geral {
        margin-top: 4px;
        padding-top: 4px;
        border-top: 1px solid #e4d4ff;
        font-weight: 700;
    }

    html.tema-azul #totais-gps-home .totais-gps-linha.geral {
        border-top-color: #e9edf7;
    }

    #painel-gps-home .filtros-gps {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: flex-end;
    }

    #painel-gps-home .filtros-gps .campo {
        min-width: 180px;
        max-width: 260px;
        flex: 1 1 180px;
    }

    #painel-gps-home .filtros-gps label {
        color: #dbe7f3;
        font-size: 11px;
        margin-bottom: 2px;
    }

    #painel-gps-home #btn-pesquisar-gps,
    #painel-gps-home #btn-limpar-gps {
        flex: 0 0 auto;
        min-height: 31px;
    }

    #painel-gps-home #btn-pesquisar-gps {
        background: #117a65 !important;
        border-color: #117a65 !important;
        color: #ffffff !important;
    }

    #painel-gps-home #btn-pesquisar-gps:hover {
        background: #0e6655 !important;
    }

    #painel-gps-home #btn-limpar-gps {
        background: #1a5276 !important;
        border-color: #1a5276 !important;
        color: #ffffff !important;
    }

    #painel-gps-home #btn-limpar-gps:hover {
        background: #154360 !important;
    }

    #painel-gps-home .form-control,
    #painel-gps-home .form-control:focus {
        background-color: #0b1220 !important;
        border: 1px solid #7eb6ff !important;
        color: #ffffff !important;
        font-size: 12px !important;
        min-height: 31px;
        box-shadow: none !important;
    }

    #resultado-gps-home {
        margin-top: 16px;
        padding-top: 12px;
        border-top: 1px solid #e4d4ff;
        color: #dbe7f3;
    }

    #resultado-gps-home .titulo-resultado-gps {
        font-size: 16px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    #resultado-gps-home .resultado-gps-corpo {
        display: flex;
        gap: 12px;
        align-items: stretch;
    }

    #resultado-gps-home .resultado-gps-lista {
        width: 280px;
        max-height: 520px;
        overflow: auto;
        flex: 0 0 280px;
    }

    #resultado-gps-home .resultado-gps-detalhe {
        flex: 1 1 auto;
        min-width: 0;
    }

    #resultado-gps-home .empresa-gps {
        padding: 8px 10px;
        border: 1px solid #27436b;
        border-radius: 8px;
        margin-bottom: 6px;
        background: #0b1220;
        color: #dbe7f3;
        cursor: pointer;
    }

    #resultado-gps-home .empresa-gps.selecionada {
        border-color: #1abc9c;
    }

    #resultado-gps-home .empresa-gps .nome {
        font-weight: 700;
    }

    #resultado-gps-home .empresa-gps .contato {
        font-size: 12px;
        color: #9fb3c8;
    }

    #resultado-gps-home .ficha-gps {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        column-gap: 28px;
        margin-bottom: 8px;
    }

    #resultado-gps-home .ficha-gps-col div,
    #resultado-gps-home .ficha-gps-extra {
        margin-bottom: 4px;
        font-size: 13px;
    }

    #resultado-gps-home .mapa-resultado-gps {
        height: 480px;
        display: flex;
        gap: 8px;
    }

    #resultado-gps-home .mapa-google-gps {
        flex: 1 1 50%;
        min-width: 0;
        height: 100%;
        display: flex;
        flex-direction: column;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e4d4ff;
        background: #0b0f19;
    }

    #resultado-gps-home .mapa-google-gps .rotulo {
        flex: 0 0 auto;
        padding: 4px 8px;
        font-size: 12px;
        color: #dbe7f3;
        background: #12182a;
    }

    #resultado-gps-home .mapa-google-gps iframe {
        flex: 1 1 auto;
        width: 100%;
        height: 100%;
        border: 0;
        background: #0b0f19;
    }

    #resultado-gps-home .mapa-google-gps .sem-foto {
        flex: 1 1 auto;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: #9fb3c8;
        padding: 12px;
    }

    @media (max-width: 768px) {
        #resultado-gps-home .resultado-gps-corpo {
            flex-direction: column;
        }

        #resultado-gps-home .resultado-gps-lista {
            width: 100%;
            flex-basis: auto;
            max-height: 180px;
        }

        #resultado-gps-home .ficha-gps {
            grid-template-columns: 1fr;
        }

        #resultado-gps-home .mapa-resultado-gps {
            flex-direction: column;
            height: auto;
        }

        #resultado-gps-home .mapa-google-gps {
            height: 240px;
            flex-basis: auto;
        }
    }
</style>

<div class="card d-none" id="painel-gps-home">
    <div class="card-header cabecalho-consulta-transportes">
        <div class="linha-cabecalho-consulta">
            <h3 class="card-title mb-0 titulo-linha-consulta" id="titulo-painel-gps-home">
                <i class="fas fa-map-marker-alt me-2"></i>GPS
            </h3>
        </div>
    </div>
    <div class="card-body">
        <form id="form-pesquisa-gps" class="filtros-gps" autocomplete="off">
            <div class="campo">
                <label for="filtro-cidade-gps">Cidade</label>
                <select class="form-control" id="filtro-cidade-gps">
                    <option value="">Todas</option>
                    <option value="alegrete">Alegrete</option>
                    <option value="quarai">Quaraí</option>
                    <option value="manoel_viana">Manoel Viana</option>
                </select>
            </div>
            <div class="campo">
                <label for="filtro-nome-gps">Nome da empresa</label>
                <input type="text" class="form-control" id="filtro-nome-gps" maxlength="255">
            </div>
            <div class="campo">
                <label for="filtro-bairro-gps">Bairro</label>
                <input type="text" class="form-control" id="filtro-bairro-gps" maxlength="120">
            </div>
            <div class="campo">
                <label for="filtro-categoria-gps">Categoria</label>
                <select class="form-control" id="filtro-categoria-gps">
                    <option value="">Todas</option>
                    <option value="Farmácia">Farmácia</option>
                    <option value="Supermercado">Supermercado</option>
                    <option value="Mercado">Mercado</option>
                    <option value="Padaria">Padaria</option>
                    <option value="Açougue">Açougue</option>
                    <option value="Restaurante">Restaurante</option>
                    <option value="Lanchonete">Lanchonete</option>
                    <option value="Café">Café</option>
                    <option value="Bar">Bar</option>
                    <option value="Posto">Posto</option>
                    <option value="Hotel">Hotel</option>
                    <option value="Clínica">Clínica</option>
                    <option value="Hospital">Hospital</option>
                    <option value="Banco">Banco</option>
                    <option value="Oficina">Oficina</option>
                    <option value="Loja">Loja</option>
                    <option value="Empresa">Empresa</option>
                </select>
            </div>
            <div class="campo">
                <label for="filtro-fonte-gps">Fonte</label>
                <select class="form-control" id="filtro-fonte-gps">
                    <option value="">Todas</option>
                    <option value="Google">Google</option>
                    <option value="Nosso Guia">Nosso Guia</option>
                    <option value="GuiaPJ">GuiaPJ</option>
                    <option value="Inteligue">Inteligue</option>
                    <option value="CNPJ">CNPJ</option>
                </select>
            </div>
            <div class="campo">
                <label for="filtro-cep-gps">CEP</label>
                <input type="text" class="form-control" id="filtro-cep-gps" maxlength="9" placeholder="00000-000">
            </div>
            <button type="submit" class="btn btn-sm" id="btn-pesquisar-gps">
                <i class="fas fa-search me-1"></i>Pesquisar
            </button>
            <button type="button" class="btn btn-sm" id="btn-limpar-gps">
                <i class="fas fa-eraser me-1"></i>Limpar
            </button>
        </form>
        <div id="resultado-gps-home" class="d-none">
            <div class="titulo-resultado-gps" id="titulo-resultado-gps"></div>
            <div id="corpo-resultado-gps"></div>
        </div>
    </div>
</div>
<div class="modal fade" id="modalProgressoGps" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header py-2 bg-primary text-white">
                <h5 class="modal-title mb-0" style="font-size: 14px;">
                    <i class="fas fa-sync-alt mr-1"></i> Atualização do GPS
                </h5>
            </div>
            <div class="modal-body" style="font-size: 12px;">
                <p class="mb-2"><strong>Operação:</strong> Revisão das fontes</p>
                <div id="prog-gps-fontes"></div>
                <div class="row text-center mb-2 mt-2">
                    <div class="col-4">
                        <small class="text-muted d-block">Tempo estimado</small>
                        <strong id="prog-gps-estimado">--</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Tempo decorrido</small>
                        <strong id="prog-gps-decorrido">0s</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block">Percentual restante</small>
                        <strong id="prog-gps-restante-pct">100%</strong>
                    </div>
                </div>
                <p class="text-center text-muted mb-1" id="prog-gps-status">Preparando atualização...</p>
                <p class="text-center mb-0"><small>Tempo restante: <strong id="prog-gps-restante-tempo">--</strong></small></p>
            </div>
        </div>
    </div>
</div>
