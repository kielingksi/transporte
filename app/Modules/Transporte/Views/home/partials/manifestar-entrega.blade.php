<style>
    #btn-manifestar-entrega-home {
        background: #e67e22 !important;
        color: #ffffff !important;
        margin-top: 6px;
    }

    #btn-manifestar-entrega-home:hover {
        background: #d35400 !important;
        color: #ffffff !important;
    }

    #painel-manifestar-entrega-home .filtros-entrega {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: flex-end;
        margin-bottom: 12px;
    }

    #painel-manifestar-entrega-home .filtros-entrega .campo {
        min-width: 180px;
    }

    #painel-manifestar-entrega-home .partida-entrega {
        margin-bottom: 10px;
        font-size: 13px;
    }

    #painel-manifestar-entrega-home .resumo-entrega {
        margin-bottom: 8px;
        font-size: 12px;
    }

    #tabela-manifestar-entrega-home {
        font-size: 12px;
    }

    #tabela-manifestar-entrega-home th,
    #tabela-manifestar-entrega-home td {
        white-space: nowrap;
        vertical-align: middle;
    }

    #btn-criar-rota-entrega-home {
        background: #e67e22;
        color: #ffffff;
    }

    #btn-criar-rota-entrega-home:hover:not(:disabled) {
        background: #d35400;
        color: #ffffff;
    }

    #modal-rota-entrega-home .mapa-rota-entrega {
        width: 100%;
        height: 360px;
        border: 0;
        background: #dfe6e9;
    }

    #modal-rota-entrega-home .total-rota-entrega {
        font-size: 16px;
        font-weight: 700;
        margin: 8px 0;
    }

    @media print {
        body * {
            visibility: hidden !important;
        }

        #modal-rota-entrega-home,
        #modal-rota-entrega-home * {
            visibility: visible !important;
        }

        #modal-rota-entrega-home {
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            height: auto !important;
            overflow: visible !important;
        }

        #modal-rota-entrega-home .modal-dialog {
            max-width: 100% !important;
            margin: 0 !important;
        }

        .no-print-rota,
        .modal-backdrop {
            display: none !important;
        }
    }
</style>

<div class="card d-none" id="painel-manifestar-entrega-home">
    <div class="card-header cabecalho-consulta-transportes">
        <div class="linha-cabecalho-consulta">
            <h3 class="card-title mb-0 titulo-linha-consulta">
                <i class="fas fa-route me-2"></i>Manifestar Entrega
            </h3>
        </div>
    </div>
    <div class="card-body">
        <div class="filtros-entrega">
            <div class="campo">
                <label for="filtro-empresa-entrega-home">Empresa</label>
                <select class="form-control form-control-sm" id="filtro-empresa-entrega-home">
                    <option value="">Todas</option>
                </select>
            </div>
            <div class="campo">
                <label for="filtro-destino-entrega-home">Destino</label>
                <select class="form-control form-control-sm" id="filtro-destino-entrega-home">
                    <option value="">Todos</option>
                </select>
            </div>
            <div class="campo">
                <label for="filtro-chegada-entrega-home">Data de chegada</label>
                <input type="date" class="form-control form-control-sm" id="filtro-chegada-entrega-home">
            </div>
            <button type="button" class="btn btn-primary btn-sm" id="btn-buscar-entrega-home">Buscar</button>
            <button type="button" class="btn btn-secondary btn-sm" id="btn-limpar-entrega-home">Limpar</button>
            <button type="button" class="btn btn-sm" id="btn-criar-rota-entrega-home" disabled title="Criar a rota com os registros marcados">
                <i class="fas fa-route me-1"></i>Criar rota
            </button>
        </div>
        <div class="partida-entrega">
            Partida: <strong>Rua Nilo Milano, 122</strong>, bairro <strong>Lara</strong>, Alegrete.
            A lista segue por destino e, em cada destino, pelo endereço a partir deste ponto.
            Endereço e contato saem do Cadastro Nacional de CNPJ da Receita Federal quando o GPS não tem o logradouro.
        </div>
        <div class="resumo-entrega" id="resumo-entrega-home"></div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0" id="tabela-manifestar-entrega-home">
                <thead>
                    <tr>
                        <th style="width: 36px; text-align: center;"><input type="checkbox" id="marcar-todos-entrega-home" title="Marcar todos"></th>
                        <th>Ordem</th>
                        <th>Chegada</th>
                        <th>Destinatário</th>
                        <th>Destino</th>
                        <th>Endereço</th>
                        <th>Km</th>
                        <th>Bairro</th>
                        <th>CNPJ</th>
                        <th>Telefone</th>
                        <th>E-mail</th>
                        <th>Nota fiscal</th>
                        <th>Nº CTRC</th>
                        <th>Volume</th>
                        <th>Valor frete</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="15" class="text-center text-muted">Nenhum registro carregado.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-rota-entrega-home" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Rota de entrega</h5>
                <button type="button" class="close no-print-rota" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="resumo-rota-entrega-home"></div>
                <div class="total-rota-entrega" id="total-rota-entrega-home"></div>
                <iframe class="mapa-rota-entrega" id="mapa-rota-entrega-home" title="Mapa da rota no Google Maps" src="about:blank"></iframe>
                <div class="table-responsive mt-2">
                    <table class="table table-sm mb-0" id="tabela-rota-entrega-home">
                        <thead>
                            <tr>
                                <th>Ordem</th>
                                <th>Destinatário</th>
                                <th>Destino</th>
                                <th>Endereço</th>
                                <th>Bairro</th>
                                <th>Telefone</th>
                                <th>Km do trecho</th>
                                <th>Km acumulado</th>
                                <th>Nota fiscal</th>
                                <th>Volume</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer no-print-rota">
                <a class="btn btn-primary btn-sm" id="btn-abrir-mapa-rota-entrega-home" href="#" target="_blank" rel="noopener">Abrir no Google Maps</a>
                <button type="button" class="btn btn-secondary btn-sm" id="btn-imprimir-rota-entrega-home">Imprimir</button>
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>
