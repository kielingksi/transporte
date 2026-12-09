<style>
    #btn-comercial-home,
    #btn-base-regiao-comercial,
    #btn-material-comercial-home,
    #btn-declaracao-home {
        background: #6c3483 !important;
        color: #ffffff !important;
    }

    #btn-comercial-home:hover,
    #btn-base-regiao-comercial:hover,
    #btn-base-regiao-comercial.ativo,
    #btn-material-comercial-home:hover,
    #btn-material-comercial-home.ativo,
    #btn-declaracao-home:hover,
    #btn-declaracao-home.ativo {
        background: #5b2c6f !important;
        color: #ffffff !important;
    }

    #painel-declaracao-home .corpo-declaracao {
        padding: 8px 12px 24px;
    }

    #carta-declaracao-home {
        width: min(210mm, 100%);
        background: #ffffff;
        color: #111111;
        font-family: "Times New Roman", Times, serif;
        padding: 14mm 16mm 16mm;
        border: 1px solid #d9d9d9;
    }

    #carta-declaracao-home .titulo-declaracao,
    #carta-declaracao-home .subtitulo-declaracao,
    #carta-declaracao-home p {
        margin: 0;
        color: #111111 !important;
    }

    #carta-declaracao-home .titulo-declaracao {
        display: block;
        font-size: 18px;
        font-weight: 700;
        line-height: 1.3;
        text-align: center;
    }

    #carta-declaracao-home .subtitulo-declaracao {
        display: block;
        margin-top: 2px;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.3;
        text-align: center;
    }

    #carta-declaracao-home p {
        margin-top: 10px;
        font-size: 13px;
        line-height: 1.35;
        text-align: justify;
    }

    #carta-declaracao-home table {
        width: 100%;
        margin-top: 12px;
        border-collapse: collapse;
    }

    #carta-declaracao-home th,
    #carta-declaracao-home td {
        border: 1px solid #222222;
        padding: 4px 6px;
        vertical-align: middle;
        font-size: 13px;
    }

    #carta-declaracao-home th {
        width: 1%;
        font-weight: 700;
        text-align: left;
        white-space: nowrap;
    }

    #carta-declaracao-home input {
        width: 100%;
        border: 0;
        border-bottom: 1px solid transparent;
        background: transparent;
        color: #111111;
        font-family: "Times New Roman", Times, serif;
        font-size: 13px;
        padding: 1px 2px;
    }

    #carta-declaracao-home input:focus {
        outline: none;
        border-bottom-color: #6c3483;
        background: #faf7ff;
    }

    #carta-declaracao-home .data-declaracao {
        margin-top: 4em;
        text-align: left;
    }

    #carta-declaracao-home .data-declaracao input {
        width: 88px;
        border-bottom: 1px solid #222222;
        text-align: center;
    }

    #carta-declaracao-home .assinatura-declaracao {
        margin-top: 4.1em;
        width: 240px;
        border-top: 1px solid #222222;
        padding-top: 4px;
        font-size: 12px;
        font-weight: 700;
        color: #111111;
    }

    #painel-declaracao-home .acoes-declaracao {
        width: min(210mm, 100%);
        margin-top: 14px;
    }

    #btn-imprimir-declaracao-home {
        background: #1a5276 !important;
        border-color: #1a5276 !important;
        color: #ffffff !important;
    }

    @media print {
        body * {
            visibility: hidden;
        }

        #carta-declaracao-home,
        #carta-declaracao-home * {
            visibility: visible;
        }

        #carta-declaracao-home {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            border: 0;
        }

        #carta-declaracao-home input {
            border-bottom-color: transparent;
            background: transparent !important;
        }
    }

    #painel-material-comercial-home .corpo-material-comercial {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 16px;
        padding: 8px 12px 20px 4em;
    }

    #painel-material-comercial-home .abas-material-comercial {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        width: 100%;
    }

    #painel-material-comercial-home .aba-material {
        border: 1px solid #c9a6ef;
        background: transparent;
        color: #dbe7f3;
        border-radius: 8px 8px 0 0;
        padding: 8px 22px;
        font-weight: 700;
    }

    #painel-material-comercial-home .aba-material.ativo {
        background: #6c3483;
        border-color: #6c3483;
        color: #ffffff;
    }

    html.tema-azul #painel-material-comercial-home .aba-material {
        color: #1b2559;
        border-color: #b7c3d9;
        background: #ffffff;
    }

    html.tema-azul #painel-material-comercial-home .aba-material.ativo {
        background: #6c3483;
        border-color: #6c3483;
        color: #ffffff;
    }

    #painel-material-comercial-home .painel-aba-material {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    #painel-material-comercial-home .grade-pecas-material {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        width: 100%;
    }

    #painel-material-comercial-home .grade-pecas-material .peca-material {
        width: 70%;
        justify-self: center;
    }

    #painel-material-comercial-home .logos-fachada-empresa {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        width: 100%;
        margin-top: 8px;
    }

    #painel-material-comercial-home .logos-fachada-empresa .largo {
        grid-column: 1 / -1;
    }

    #painel-material-comercial-home .logos-fachada-empresa label {
        display: block;
        margin-bottom: 2px;
        font-size: 11px;
        color: #dbe7f3;
    }

    html.tema-azul #painel-material-comercial-home .logos-fachada-empresa label {
        color: #1b2559;
    }

    #painel-material-comercial-home .grade-pecas-material .moldura-material-comercial,
    #painel-material-comercial-home .grade-pecas-material .acoes-material-comercial {
        width: 100%;
    }

    #painel-material-comercial-home .grupo-excluir-adicionar {
        display: inline-flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 6px;
    }

    #painel-material-comercial-home .btn-adicionar-peca-material {
        background: #6c3483 !important;
        border-color: #6c3483 !important;
        color: #ffffff !important;
        font-size: 11px !important;
        line-height: 1.2 !important;
        padding: 2px 8px !important;
        min-height: 0 !important;
    }

    #painel-material-comercial-home .btn-salvar-jpg-copia {
        background: #1a5276 !important;
        border-color: #1a5276 !important;
        color: #ffffff !important;
    }

    #painel-material-comercial-home .btn-editar-copia-material,
    #btn-salvar-editor-material {
        background: #c2410c !important;
        border-color: #c2410c !important;
        color: #ffffff !important;
    }

    #painel-material-comercial-home .btn-excluir-copia-material {
        background: #922b21 !important;
        border-color: #922b21 !important;
        color: #ffffff !important;
    }

    #painel-material-comercial-home .imagem-envio-whats,
    #painel-material-comercial-home .imagem-envio-whats img {
        cursor: pointer;
    }

    #btn-editar-material-comercial,
    #btn-salvar-editor-material {
        background: #c2410c !important;
        border-color: #c2410c !important;
        color: #ffffff !important;
    }

    #painel-material-comercial-home .editor-material-comercial {
        width: min(980px, 100%);
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    #painel-material-comercial-home .modelos-material,
    #painel-material-comercial-home .acoes-editor-material {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    #painel-material-comercial-home .modelo-material {
        border: 1px solid #c9a6ef;
        background: transparent;
        color: #dbe7f3;
        border-radius: 8px;
        padding: 8px 10px;
        text-align: left;
        max-width: 220px;
    }

    #painel-material-comercial-home .modelo-material strong,
    #painel-material-comercial-home .modelo-material span {
        display: block;
    }

    #painel-material-comercial-home .modelo-material span {
        font-size: 11px;
        opacity: 0.85;
    }

    #painel-material-comercial-home .modelo-material.ativo {
        background: #1a5276;
        border-color: #1a5276;
        color: #fff;
    }

    html.tema-azul #painel-material-comercial-home .modelo-material {
        color: #1b2559;
        border-color: #b7c3d9;
        background: #fff;
    }

    #painel-material-comercial-home .grade-editor-material {
        display: flex;
        gap: 16px;
        align-items: flex-start;
        flex-wrap: wrap;
    }

    #painel-material-comercial-home .campos-editor-material {
        flex: 1 1 320px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px 12px;
    }

    #painel-material-comercial-home .campos-editor-material label {
        display: block;
        font-size: 11px;
        margin-bottom: 2px;
        color: #dbe7f3;
    }

    html.tema-azul #painel-material-comercial-home .campos-editor-material label,
    html.tema-azul #painel-material-comercial-home .aviso-editor-material {
        color: #1b2559;
    }

    #painel-material-comercial-home .campos-editor-material .largo {
        grid-column: 1 / -1;
    }

    #painel-material-comercial-home #tela-editor-material,
    #painel-material-comercial-home #tela-editor-cartao-verso,
    #painel-material-comercial-home #tela-editor-veiculo-lateral,
    #painel-material-comercial-home #tela-editor-uniforme-bone {
        width: min(196px, 70%);
        height: auto;
        border-radius: 8px;
        background: #fff;
    }

    #painel-material-comercial-home .lados-cartao {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    #painel-material-comercial-home .rotulo-lado-cartao {
        display: block;
        margin-bottom: 4px;
        font-size: 12px;
        font-weight: 700;
    }

    #painel-material-comercial-home .aviso-copia-material,
    #painel-material-comercial-home .aviso-editor-material {
        font-size: 12px;
        color: #dbe7f3;
    }

    html.tema-azul #painel-material-comercial-home .aviso-copia-material {
        color: #1b2559;
    }

    #painel-material-comercial-home .moldura-material-comercial,
    #modal-envio-material-comercial .moldura-material-comercial {
        width: min(390px, 100%);
        border: 2px solid #e4d4ff;
        border-radius: 12px;
        padding: 10px;
        background: rgba(8, 14, 28, 0.45);
    }

    html.tema-azul #painel-material-comercial-home .moldura-material-comercial,
    html.tema-azul #modal-envio-material-comercial .moldura-material-comercial {
        border-color: #b7c3d9;
        background: #f4f7fb;
    }

    #painel-material-comercial-home .moldura-material-comercial img,
    #modal-envio-material-comercial .moldura-material-comercial img {
        display: block;
        width: 100%;
        height: auto;
        border-radius: 8px;
    }

    #painel-material-comercial-home .moldura-logo-material,
    #painel-material-comercial-home .moldura-logo-material img {
        background: #071a4a;
    }

    #painel-material-comercial-home #grade-logo-material {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 28px;
    }

    #painel-material-comercial-home #grade-logo-material > .peca-material {
        width: auto;
        max-width: 100%;
        justify-self: start;
    }

    #painel-material-comercial-home #grade-logo-material > .peca-assinatura-email {
        width: min(640px, 100%);
    }

    #painel-material-comercial-home #grade-logo-material .moldura-assinatura-email {
        width: 100%;
    }

    #painel-material-comercial-home #grade-logo-material .moldura-logo-material {
        width: max-content;
        max-width: 100%;
    }

    #painel-material-comercial-home #grade-logo-material .moldura-logo-material img {
        width: 192px;
        max-width: 100%;
        height: auto;
    }

    #painel-material-comercial-home .moldura-assinatura-email,
    #painel-material-comercial-home .moldura-assinatura-email img {
        background: #ffffff;
    }

    #painel-material-comercial-home .campos-assinatura-email {
        width: 100%;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px 12px;
        margin-top: 12px;
    }

    #painel-material-comercial-home .campos-assinatura-email .form-control {
        min-height: 44px;
        font-size: 16px;
        padding: 8px 10px;
    }

    #painel-material-comercial-home .campos-assinatura-email label {
        display: block;
        margin-bottom: 2px;
        font-size: 13px;
        color: #dbe7f3;
    }

    #painel-material-comercial-home .btn-nova-assinatura-email {
        background: #6c3483 !important;
        border-color: #6c3483 !important;
        color: #ffffff !important;
    }

    #painel-material-comercial-home .btn-excluir-assinatura-email {
        background: #922b21 !important;
        border-color: #922b21 !important;
        color: #ffffff !important;
    }

    html.tema-azul #painel-material-comercial-home .campos-assinatura-email label {
        color: #1b2559;
    }

    #painel-material-comercial-home .campos-assinatura-email .largo {
        grid-column: 1 / -1;
    }

    #painel-material-comercial-home .acoes-material-comercial {
        width: min(390px, 100%);
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: flex-end;
        justify-content: flex-start;
    }

    #painel-material-comercial-home .campo-whats-material {
        flex: 0 0 auto;
        width: auto;
        max-width: none;
    }

    #painel-material-comercial-home .campo-whats-material .form-control {
        width: 20ch;
        min-width: 20ch;
        max-width: none;
    }

    #painel-material-comercial-home .campo-saudacao-material {
        flex: 1 1 100%;
        width: 100%;
    }

    #painel-material-comercial-home .campo-saudacao-material .form-control {
        width: 100%;
        min-width: 0;
        max-width: none;
        resize: vertical;
    }

    #painel-material-comercial-home .campo-whats-material label {
        display: block;
        margin-bottom: 2px;
        font-size: 11px;
        color: #dbe7f3;
    }

    html.tema-azul #painel-material-comercial-home .campo-whats-material label {
        color: #1b2559;
    }

    #btn-salvar-jpg-material-comercial {
        background: #1a5276 !important;
        border-color: #1a5276 !important;
        color: #ffffff !important;
    }

    #btn-enviar-whats-material-comercial,
    #btn-confirmar-envio-material-comercial {
        background: #128c7e !important;
        border-color: #128c7e !important;
        color: #ffffff !important;
        white-space: nowrap;
    }

    #modal-envio-material-comercial .modal-body {
        padding: 12px 16px;
    }

    #modal-envio-material-comercial label {
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 4px;
    }

    #modal-envio-material-comercial textarea {
        margin-bottom: 12px;
    }

    #modal-envio-material-comercial .moldura-material-comercial {
        width: min(390px, 100%);
    }

    #painel-comercial-home .acesso-comercial .card {
        margin-bottom: 0;
    }

    #painel-comercial-home .filtros-comercial {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: flex-end;
        margin-bottom: 12px;
    }

    #painel-comercial-home .filtros-comercial .campo {
        min-width: 180px;
        max-width: 280px;
        flex: 1 1 180px;
    }

    #painel-comercial-home .filtros-comercial label {
        color: #dbe7f3;
        font-size: 11px;
        margin-bottom: 2px;
    }

    html.tema-azul #painel-comercial-home .filtros-comercial label {
        color: #1b2559;
    }

    #painel-comercial-home #btn-pesquisar-base-regiao,
    #painel-comercial-home #btn-limpar-base-regiao {
        flex: 0 0 auto;
        min-height: 31px;
    }

    #painel-comercial-home #btn-pesquisar-base-regiao {
        background: #117a65 !important;
        border-color: #117a65 !important;
        color: #ffffff !important;
    }

    #painel-comercial-home #btn-pesquisar-base-regiao:hover {
        background: #0e6655 !important;
    }

    #painel-comercial-home #btn-limpar-base-regiao {
        background: #1a5276 !important;
        border-color: #1a5276 !important;
        color: #ffffff !important;
    }

    #painel-comercial-home .tabela-base-regiao {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }

    #painel-comercial-home .tabela-base-regiao th,
    #painel-comercial-home .tabela-base-regiao td {
        padding: 6px 8px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        vertical-align: top;
    }

    #painel-comercial-home .tabela-base-regiao th {
        white-space: nowrap;
        color: #dbe7f3;
    }

    html.tema-azul #painel-comercial-home .tabela-base-regiao th,
    html.tema-azul #painel-comercial-home .tabela-base-regiao td {
        border-bottom-color: #e9edf7;
        color: #1b2559;
    }

    #painel-comercial-home .aviso-base-regiao {
        margin-bottom: 8px;
        color: #f1c40f;
        font-size: 12px;
    }
</style>

<div class="card d-none" id="painel-comercial-home">
    <div class="card-header cabecalho-consulta-transportes">
        <div class="linha-cabecalho-consulta">
            <h3 class="card-title mb-0 titulo-linha-consulta" id="titulo-painel-comercial-home">
                <i class="fas fa-handshake me-2"></i>Comercial
            </h3>
        </div>
    </div>
    <div class="card-body">
        <div class="row acesso-comercial">
            <div class="col-md-2">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-bolt me-2"></i>Acesso Rápido
                        </h3>
                    </div>
                    <div class="card-body home-acesso-rapido">
                        <button type="button" class="btn btn-sm btn-block" id="btn-base-regiao-comercial" title="Consultar a base de CNPJ da região">
                            <i class="fas fa-building me-1"></i>Base da região
                        </button>
                    </div>
                </div>
            </div>
            <div class="col-md-10">
                <p class="text-muted mb-0" id="aviso-comercial-home">Selecione um acesso rápido.</p>
                <div id="consulta-base-regiao-home" class="d-none">
                    <form id="form-base-regiao-comercial" class="filtros-comercial" autocomplete="off">
                        <div class="campo">
                            <label for="filtro-cidade-base-regiao">Cidade</label>
                            <select class="form-control form-control-sm" id="filtro-cidade-base-regiao">
                                <option value="">Todas</option>
                                <option value="alegrete">Alegrete</option>
                                <option value="quarai">Quaraí</option>
                                <option value="manoel_viana">Manoel Viana</option>
                            </select>
                        </div>
                        <div class="campo">
                            <label for="filtro-bairro-base-regiao">Bairro</label>
                            <input type="text" class="form-control form-control-sm" id="filtro-bairro-base-regiao" maxlength="120">
                        </div>
                        <div class="campo">
                            <label for="filtro-empresa-base-regiao">Empresa</label>
                            <input type="text" class="form-control form-control-sm" id="filtro-empresa-base-regiao" maxlength="255">
                        </div>
                        <button type="submit" class="btn btn-sm" id="btn-pesquisar-base-regiao">
                            <i class="fas fa-search me-1"></i>Pesquisar
                        </button>
                        <button type="button" class="btn btn-sm" id="btn-limpar-base-regiao">
                            <i class="fas fa-eraser me-1"></i>Limpar
                        </button>
                    </form>
                    <div id="aviso-base-regiao" class="aviso-base-regiao d-none"></div>
                    <div class="table-responsive">
                        <table class="tabela-base-regiao">
                            <thead>
                                <tr>
                                    <th>Empresa</th>
                                    <th>Base</th>
                                    <th>CNPJ</th>
                                    <th>Cidade</th>
                                    <th>Bairro</th>
                                    <th>Endereço</th>
                                    <th>Telefone</th>
                                    <th>E-mail</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-base-regiao-comercial">
                                <tr>
                                    <td colspan="8" class="text-muted">Informe a cidade, o bairro ou a empresa e pesquise.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card d-none" id="painel-material-comercial-home">
    <div class="card-header cabecalho-consulta-transportes">
        <div class="linha-cabecalho-consulta">
            <h3 class="card-title mb-0 titulo-linha-consulta">
                <i class="fas fa-images me-2"></i>Material comercial
            </h3>
        </div>
    </div>
    <div class="card-body corpo-material-comercial">
        <div class="abas-material-comercial" role="tablist">
            <button type="button" class="aba-material ativo" data-aba="folder" role="tab">Folder</button>
            <button type="button" class="aba-material" data-aba="logo" role="tab">Logo</button>
            <button type="button" class="aba-material" data-aba="cracha" role="tab">Crachá</button>
            <button type="button" class="aba-material" data-aba="cartao" role="tab">Cartão</button>
            <button type="button" class="aba-material" data-aba="uniforme" role="tab">Uniforme</button>
            <button type="button" class="aba-material" data-aba="veiculo" role="tab">Veículos</button>
        </div>
        <div class="painel-aba-material" data-aba="folder">
            <div class="grade-pecas-material" id="grade-folder-material"></div>
        </div>
        <div class="painel-aba-material d-none" data-aba="logo">
            <div class="grade-pecas-material" id="grade-logo-material"></div>
        </div>
        <div class="painel-aba-material d-none" data-aba="cracha">
            <div class="grade-pecas-material" id="grade-cracha-material"></div>
        </div>
        <div class="painel-aba-material d-none" data-aba="cartao">
            <div class="grade-pecas-material" id="grade-cartao-material"></div>
        </div>
        <div class="painel-aba-material d-none" data-aba="uniforme">
            <div class="grade-pecas-material" id="grade-uniforme-material"></div>
        </div>
        <div class="painel-aba-material d-none" data-aba="veiculo">
            <div class="grade-pecas-material" id="grade-veiculo-material"></div>
        </div>
        <div id="editor-material-comercial" class="editor-material-comercial d-none">
            <p class="aviso-editor-material" id="intro-editor-material">Escolha um modelo e ajuste textos e figuras. Salvar substitui a imagem usada na tela e na cópia.</p>
            <div class="modelos-material modelos-folder">
                <button type="button" class="modelo-material ativo" data-modelo="atual">
                    <strong>Atual</strong>
                    <span>Mantém a arte do folder. Mudar o telefone troca só o número.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="cotacao">
                    <strong>Cotação</strong>
                    <span>Faixa azul, chamada e foto. Monta um layout novo.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="institucional">
                    <strong>Institucional</strong>
                    <span>Fundo claro, título em destaque e contatos embaixo.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="foto">
                    <strong>Foto</strong>
                    <span>A figura ocupa a arte e os textos ficam na faixa inferior.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="entrega">
                    <strong>Entrega</strong>
                    <span>Prazo em destaque, com a chamada e o contato.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="contato">
                    <strong>Contato</strong>
                    <span>Telefone grande e o endereço da empresa.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="parceiros">
                    <strong>Parceiros</strong>
                    <span>A rede de parceiros em cartões.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="brasil">
                    <strong>Brasil</strong>
                    <span>Chamada para todo o Brasil e o rodapé de contato.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="substituir">
                    <strong>Substituir</strong>
                    <span>Troca o folder inteiro pelo arquivo enviado, sem remontar o texto.</span>
                </button>
            </div>
            <div class="modelos-material modelos-cracha d-none">
                <button type="button" class="modelo-material ativo" data-modelo="identificacao">
                    <strong>Identificação</strong>
                    <span>Foto do funcionário, nome, cargo e endereço da empresa.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="institucional-cracha">
                    <strong>Institucional</strong>
                    <span>Fundo claro com a marca no topo azul.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="foto-cracha">
                    <strong>Foto</strong>
                    <span>Espaço para a foto da pessoa e os dados abaixo.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="substituir">
                    <strong>Substituir</strong>
                    <span>Troca o crachá inteiro pelo arquivo enviado.</span>
                </button>
            </div>
            <div class="modelos-material modelos-cartao d-none">
                <button type="button" class="modelo-material ativo" data-modelo="empresa">
                    <strong>Frente</strong>
                    <span>Logo à esquerda, nome, setor, telefone e endereço no rodapé.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="substituir">
                    <strong>Substituir</strong>
                    <span>Troca a frente pelo arquivo enviado. O verso continua com o logo.</span>
                </button>
            </div>
            <div class="modelos-material modelos-uniforme d-none">
                <button type="button" class="modelo-material ativo" data-modelo="camiseta">
                    <strong>Camiseta</strong>
                    <span>Frente azul com o logo no peito e costas com a chamada.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="substituir">
                    <strong>Substituir</strong>
                    <span>Troca a frente pelo arquivo enviado. As costas continuam com o texto.</span>
                </button>
            </div>
            <div class="modelos-material modelos-calca d-none">
                <button type="button" class="modelo-material ativo" data-modelo="calca">
                    <strong>Calça</strong>
                    <span>Igual ao modelo: uma faixa laranja e o logo nas duas pernas.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="substituir">
                    <strong>Substituir</strong>
                    <span>Troca a calça pelo arquivo enviado.</span>
                </button>
            </div>
            <div class="modelos-material modelos-bone d-none">
                <button type="button" class="modelo-material ativo" data-modelo="bone">
                    <strong>Boné</strong>
                    <span>Azul da camiseta com o logo sobreposto na frente.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="substituir">
                    <strong>Substituir</strong>
                    <span>Troca o boné pelo arquivo enviado.</span>
                </button>
            </div>
            <div class="modelos-material modelos-jaqueta d-none">
                <button type="button" class="modelo-material ativo" data-modelo="jaqueta">
                    <strong>Jaqueta</strong>
                    <span>Frente com o logo e costas com a mesma chamada da camiseta.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="substituir">
                    <strong>Substituir</strong>
                    <span>Troca a frente pelo arquivo enviado. As costas continuam com o texto.</span>
                </button>
            </div>
            <div class="modelos-material modelos-veiculo d-none">
                <button type="button" class="modelo-material ativo" data-modelo="fiorino">
                    <strong>Fiorino</strong>
                    <span>Frente com o logo, lateral com os parceiros e traseira com o contato.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="substituir">
                    <strong>Substituir</strong>
                    <span>Troca a frente pelo arquivo enviado. Lateral e traseira continuam montadas.</span>
                </button>
            </div>
            <div class="modelos-material modelos-jaleco d-none">
                <button type="button" class="modelo-material ativo" data-modelo="jaleco">
                    <strong>Jaleco</strong>
                    <span>Colete azul com o logo no peito e a chamada nas costas.</span>
                </button>
                <button type="button" class="modelo-material" data-modelo="substituir">
                    <strong>Substituir</strong>
                    <span>Troca a frente pelo arquivo enviado. As costas continuam com o texto.</span>
                </button>
            </div>
            <div class="grade-editor-material">
                <form id="form-editor-material" class="campos-editor-material" autocomplete="off">
                    <div class="campo-folder">
                        <label for="ed-titulo">Título</label>
                        <input type="text" class="form-control form-control-sm" id="ed-titulo" maxlength="80" value="Faça sua cotação conosco">
                    </div>
                    <div class="campo-folder">
                        <label for="ed-destaque">Destaque</label>
                        <input type="text" class="form-control form-control-sm" id="ed-destaque" maxlength="80" value="para todo o Brasil!">
                    </div>
                    <div class="largo campo-folder">
                        <label for="ed-apoio">Texto de apoio</label>
                        <input type="text" class="form-control form-control-sm" id="ed-apoio" maxlength="160" value="Com a força de grandes parceiros, levamos seus produtos mais longe!">
                    </div>
                    <div class="largo campo-folder">
                        <label for="ed-prazo">Prazo</label>
                        <input type="text" class="form-control form-control-sm" id="ed-prazo" maxlength="80" value="Prazo de entrega de 1 a 8 dias úteis">
                    </div>
                    <div class="campo-cracha d-none">
                        <label for="ed-cracha-nome">Nome</label>
                        <input type="text" class="form-control form-control-sm" id="ed-cracha-nome" maxlength="60" value="Nome do funcionário">
                    </div>
                    <div class="campo-cracha d-none">
                        <label for="ed-cracha-cargo">Cargo</label>
                        <input type="text" class="form-control form-control-sm" id="ed-cracha-cargo" maxlength="40" value="Cargo">
                    </div>
                    <div class="campo-cartao d-none">
                        <label for="ed-cartao-nome">Nome</label>
                        <input type="text" class="form-control form-control-sm" id="ed-cartao-nome" maxlength="60" value="Nome">
                    </div>
                    <div class="campo-cartao d-none">
                        <label for="ed-cartao-setor">Setor</label>
                        <input type="text" class="form-control form-control-sm" id="ed-cartao-setor" maxlength="40" value="Administrativo">
                    </div>
                    <div class="campo-cartao d-none largo">
                        <label for="ed-cartao-endereco">Endereço da empresa</label>
                        <input type="text" class="form-control form-control-sm" id="ed-cartao-endereco" maxlength="120" value="Rua Nilo Milano, 122 - Lara - Alegrete/RS">
                    </div>
                    <div class="campo-uniforme d-none largo">
                        <label for="ed-uniforme-chamada">Chamada das costas</label>
                        <input type="text" class="form-control form-control-sm" id="ed-uniforme-chamada" maxlength="60" value="Atendemos todo o Brasil">
                    </div>
                    <div class="campo-uniforme d-none largo">
                        <label for="ed-uniforme-prazo">Prazo</label>
                        <input type="text" class="form-control form-control-sm" id="ed-uniforme-prazo" maxlength="60" value="Prazo de 1 a 8 dias úteis">
                    </div>
                    <div class="campo-telefone">
                        <label for="ed-telefone">Telefone</label>
                        <input type="text" class="form-control form-control-sm" id="ed-telefone" maxlength="40" value="(55) 99692-4678">
                    </div>
                    <div class="campo-endereco">
                        <label for="ed-endereco" id="rotulo-ed-endereco">Endereço</label>
                        <input type="text" class="form-control form-control-sm" id="ed-endereco" maxlength="120" value="Rua Nilo Milano, 122 — Alegrete/RS">
                    </div>
                    <div class="largo campo-folder">
                        <label for="ed-parceiros">Parceiros</label>
                        <input type="text" class="form-control form-control-sm" id="ed-parceiros" maxlength="180" value="TW · RODONAVES · CENTROSUL · AVIAÇÃO OURO E PRATA · Lovato">
                    </div>
                    <div class="campo-veiculo d-none largo">
                        <label for="ed-veiculo-lateral-chamada">Escrita da lateral</label>
                        <input type="text" class="form-control form-control-sm" id="ed-veiculo-lateral-chamada" maxlength="60" value="Atendemos todo o Brasil">
                    </div>
                    <div class="campo-veiculo d-none largo">
                        <label for="ed-veiculo-lateral-prazo">Prazo na lateral</label>
                        <input type="text" class="form-control form-control-sm" id="ed-veiculo-lateral-prazo" maxlength="60" value="Prazo de 1 a 8 dias úteis">
                    </div>
                    <div class="campo-veiculo d-none">
                        <label for="ed-veiculo-nome">Nome na lateral</label>
                        <input type="text" class="form-control form-control-sm" id="ed-veiculo-nome" maxlength="40" value="KSI TRANSPORTES">
                    </div>
                    <div class="campo-veiculo d-none">
                        <label for="ed-veiculo-lateral-telefone">Telefone na lateral</label>
                        <input type="text" class="form-control form-control-sm" id="ed-veiculo-lateral-telefone" maxlength="40" value="(55) 99692-4678">
                    </div>
                    <div class="campo-veiculo d-none largo">
                        <label for="ed-veiculo-endereco">Endereço na lateral</label>
                        <input type="text" class="form-control form-control-sm" id="ed-veiculo-endereco" maxlength="120" value="Rua Nilo Milano, 122 - Lara - Alegrete/RS">
                    </div>
                    <div class="campo-veiculo d-none">
                        <label for="ed-veiculo-tras-nome">Nome atrás</label>
                        <input type="text" class="form-control form-control-sm" id="ed-veiculo-tras-nome" maxlength="40" value="KSI TRANSPORTES">
                    </div>
                    <div class="campo-veiculo d-none">
                        <label for="ed-veiculo-tras-telefone">Telefone atrás</label>
                        <input type="text" class="form-control form-control-sm" id="ed-veiculo-tras-telefone" maxlength="40" value="(55) 99692-4678">
                    </div>
                    <div class="campo-veiculo d-none largo">
                        <label for="ed-veiculo-tras-endereco">Endereço atrás</label>
                        <input type="text" class="form-control form-control-sm" id="ed-veiculo-tras-endereco" maxlength="120" value="Rua Nilo Milano, 122 - Lara - Alegrete/RS">
                    </div>
                    <div class="campo-veiculo d-none">
                        <label for="ed-veiculo-parceiro-1">Logo TW</label>
                        <input type="file" class="form-control form-control-sm ed-veiculo-parceiro" id="ed-veiculo-parceiro-1" data-indice="0" accept="image/*">
                    </div>
                    <div class="campo-veiculo d-none">
                        <label for="ed-veiculo-parceiro-2">Logo Rodonaves</label>
                        <input type="file" class="form-control form-control-sm ed-veiculo-parceiro" id="ed-veiculo-parceiro-2" data-indice="1" accept="image/*">
                    </div>
                    <div class="campo-veiculo d-none">
                        <label for="ed-veiculo-parceiro-3">Logo Centrosul</label>
                        <input type="file" class="form-control form-control-sm ed-veiculo-parceiro" id="ed-veiculo-parceiro-3" data-indice="2" accept="image/*">
                    </div>
                    <div class="campo-veiculo d-none">
                        <label for="ed-veiculo-parceiro-4">Logo Ouro e Prata</label>
                        <input type="file" class="form-control form-control-sm ed-veiculo-parceiro" id="ed-veiculo-parceiro-4" data-indice="3" accept="image/*">
                    </div>
                    <div class="campo-veiculo d-none">
                        <label for="ed-veiculo-parceiro-5">Logo Lovato</label>
                        <input type="file" class="form-control form-control-sm ed-veiculo-parceiro" id="ed-veiculo-parceiro-5" data-indice="4" accept="image/*">
                    </div>
                    <div class="campo-foto">
                        <label for="ed-foto" id="rotulo-ed-foto">Figura principal</label>
                        <input type="file" class="form-control form-control-sm" id="ed-foto" accept="image/*">
                    </div>
                    <div>
                        <label for="ed-logo">Logo</label>
                        <input type="file" class="form-control form-control-sm" id="ed-logo" accept="image/*">
                    </div>
                </form>
                <canvas id="tela-editor-material" width="864" height="1152"></canvas>
                <canvas id="tela-editor-cartao-verso" class="d-none" width="1050" height="600"></canvas>
                <canvas id="tela-editor-veiculo-lateral" class="d-none" width="800" height="780"></canvas>
                <canvas id="tela-editor-uniforme-bone" class="d-none" width="800" height="780"></canvas>
            </div>
            <div class="acoes-editor-material">
                <button type="button" class="btn btn-sm" id="btn-salvar-editor-material">Salvar imagem</button>
                <button type="button" class="btn btn-sm btn-secondary" id="btn-fechar-editor-material">Fechar</button>
                <span class="aviso-editor-material" id="aviso-editor-material"></span>
            </div>
        </div>
    </div>
</div>

<div class="card d-none" id="painel-declaracao-home">
    <div class="card-header cabecalho-consulta-transportes">
        <div class="linha-cabecalho-consulta">
            <h3 class="card-title mb-0 titulo-linha-consulta">
                <i class="fas fa-file-signature me-2"></i>Declaração de natureza e valor de conteúdo
            </h3>
        </div>
    </div>
    <div class="card-body corpo-declaracao">
        <article id="carta-declaracao-home">
            <div class="titulo-declaracao">Declaração de natureza e valor de conteúdo</div>
            <div class="subtitulo-declaracao">(PARA TRANSPORTE DE ENCOMENDA NÃO COMERCIALIZADA)</div>
            <p>Declaro, para todos os fins de direito e sob pena de Lei, que o(s) volume(s) abaixo relacionado(s), por mim entregues a KSI Transportes, contém apenas objeto(s) de uso pessoal, não contendo correspondência a constituir monopólio postal a União, nem mercadoria(s) destinada(s) a comercialização sujeita(s) a Tributos Municipais, Estaduais ou Federais, nem drogas ou produtos perigosos relacionados a NORMA BRASILEIRA NBR-7502, cujo teor é de meu conhecimento, ou mesmo a terceiros que sejam obrigados a manipulá-la(s).</p>
            <p>Responsabilizo-me integralmente por quaisquer ônus ou prejuízos que em seu transporte possam decorrer, inclusive em caso de apreensão ou aplicação de multas.</p>
            <p>Declaro ainda, estar ciente de que só terei direito a receber o valor por mim declarado.</p>
            <p>Por ser expressão da verdade, passo e assino abaixo.</p>

            <table>
                <tbody>
                    <tr>
                        <th>REMETENTE</th>
                        <td colspan="3"><input type="text" id="dec-remetente-nome" maxlength="120" autocomplete="name"></td>
                    </tr>
                    <tr>
                        <th>ENDEREÇO</th>
                        <td><input type="text" id="dec-remetente-endereco" maxlength="160" autocomplete="street-address"></td>
                        <th>CEP</th>
                        <td><input type="text" id="dec-remetente-cep" maxlength="9" autocomplete="postal-code"></td>
                    </tr>
                    <tr>
                        <th>CIDADE</th>
                        <td><input type="text" id="dec-remetente-cidade" maxlength="80" autocomplete="address-level2"></td>
                        <th>UF</th>
                        <td><input type="text" id="dec-remetente-uf" maxlength="2" autocomplete="address-level1"></td>
                    </tr>
                    <tr>
                        <th>CNPJ/CPF</th>
                        <td colspan="3"><input type="text" id="dec-remetente-documento" maxlength="18"></td>
                    </tr>
                    <tr>
                        <th>TELEFONE</th>
                        <td colspan="3"><input type="tel" id="dec-remetente-telefone" maxlength="20" autocomplete="tel"></td>
                    </tr>
                </tbody>
            </table>

            <table>
                <tbody>
                    <tr>
                        <th>DESTINATÁRIO</th>
                        <td colspan="3"><input type="text" id="dec-destinatario-nome" maxlength="120" autocomplete="name"></td>
                    </tr>
                    <tr>
                        <th>ENDEREÇO</th>
                        <td><input type="text" id="dec-destinatario-endereco" maxlength="160" autocomplete="street-address"></td>
                        <th>CEP</th>
                        <td><input type="text" id="dec-destinatario-cep" maxlength="9" autocomplete="postal-code"></td>
                    </tr>
                    <tr>
                        <th>CIDADE</th>
                        <td><input type="text" id="dec-destinatario-cidade" maxlength="80" autocomplete="address-level2"></td>
                        <th>UF</th>
                        <td><input type="text" id="dec-destinatario-uf" maxlength="2" autocomplete="address-level1"></td>
                    </tr>
                    <tr>
                        <th>CNPJ/CPF</th>
                        <td colspan="3"><input type="text" id="dec-destinatario-documento" maxlength="18"></td>
                    </tr>
                    <tr>
                        <th>TELEFONE</th>
                        <td colspan="3"><input type="tel" id="dec-destinatario-telefone" maxlength="20" autocomplete="tel"></td>
                    </tr>
                </tbody>
            </table>

            <table>
                <tbody>
                    <tr>
                        <th>QTDE DE VOLUMES</th>
                        <td><input type="text" id="dec-volumes" maxlength="20"></td>
                        <th>PESO</th>
                        <td><input type="text" id="dec-peso" maxlength="20"></td>
                    </tr>
                    <tr>
                        <th>VALOR DECLARADO</th>
                        <td colspan="3"><input type="text" id="dec-valor" maxlength="30"></td>
                    </tr>
                    <tr>
                        <th>TIPO DE MERCADORIA</th>
                        <td colspan="3"><input type="text" id="dec-mercadoria" maxlength="120"></td>
                    </tr>
                    <tr>
                        <th>MEDIDAS</th>
                        <td colspan="3"><input type="text" id="dec-medidas" maxlength="80"></td>
                    </tr>
                    <tr>
                        <th>VALOR DO FRETE</th>
                        <td colspan="3"><input type="text" id="dec-frete" maxlength="30"></td>
                    </tr>
                    <tr>
                        <th>COMBINADO COM</th>
                        <td colspan="3"><input type="text" id="dec-combinado" maxlength="80"></td>
                    </tr>
                </tbody>
            </table>

            <p class="data-declaracao">Porto Alegre, <input type="text" id="dec-dia" maxlength="2" aria-label="Dia"> de <input type="text" id="dec-mes" maxlength="12" aria-label="Mês"> de <input type="text" id="dec-ano" maxlength="4" aria-label="Ano">.</p>
            <div class="assinatura-declaracao">ASSINATURA REMETENTE</div>
        </article>
        <div class="acoes-declaracao">
            <button type="button" class="btn btn-sm" id="btn-imprimir-declaracao-home" title="Imprimir a declaração preenchida">
                <i class="fas fa-print me-1"></i>Imprimir
            </button>
        </div>
    </div>
</div>

