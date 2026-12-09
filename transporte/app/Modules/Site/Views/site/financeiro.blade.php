<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Financeiro — KSI Transporte</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/financeiro-dashboard.css') }}">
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
        .topo-interno, .bloco { margin: 0 auto; padding: 16px; }
        .topo-interno { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; max-width: 1400px; }
        .bloco { max-width: 1400px; }
        h1 { margin: 0; font-size: 28px; }
        .olho { margin: 4px 0 0; color: var(--muted); }
        .btn { border: 0; border-radius: 999px; background: var(--orange); color: #fff; font: inherit; font-weight: 700; padding: 10px 16px; cursor: pointer; }
        .btn.azul { background: #1d6fe8; }
        .btn.verde { background: #2e8b57; }
        .btn.claro { background: transparent; border: 1px solid var(--line); }
        .btn:disabled { opacity: .7; cursor: wait; }
        .acoes, .grupo-acoes { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .acoes { margin-bottom: 14px; }
        .consulta { margin-top: 16px; }
        .abas { display: flex; align-items: flex-end; gap: 6px; margin: 0 0 0 14px; }
        .abas-principais { margin: 0 0 14px 14px; }
        .abas-principais .aba { top: 0; border-bottom: 1px solid var(--line); }
        .abas-principais .aba.ativa { border-bottom-color: var(--orange); }
        #painel-movimentacao[hidden] { display: none !important; }
        .aba { position: relative; top: 1px; border: 1px solid var(--line); border-bottom: 0; border-radius: 12px 12px 0 0; background: #0a1c46; color: var(--muted); font: inherit; font-weight: 700; padding: 10px 22px; cursor: pointer; }
        .aba.ativa { background: var(--card); color: #fff; border-color: var(--orange); border-bottom: 1px solid var(--card); z-index: 1; }
        tr.subtotal td { font-weight: 700; background: rgba(255,255,255,.08); }
        tr.mes td.mes { padding-left: 22px; }
        .filtros { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
        #form-filtros[hidden],
        .acoes[hidden] { display: none !important; }
        .campo { display: flex; flex-direction: column; gap: 4px; min-width: 140px; flex: 1 1 140px; }
        .campo.check { flex: 1 1 100%; min-width: 240px; flex-direction: row; align-items: center; gap: 8px; }
        .campo.check input { width: auto; }
        label { font-weight: 700; font-size: 14px; }
        input, select { width: 100%; border: 1px solid var(--line); border-radius: 10px; background: #071a4a; color: #fff; font: inherit; padding: 10px 12px; }
        .aviso { display: none; margin: 12px 0 0; color: #ffb4a2; font-weight: 700; }
        .consulta .tabela-wrap, .consulta .painel-dashboard { margin-top: 0; overflow: auto; border: 1px solid var(--orange); border-radius: 0 12px 12px 12px; background: var(--card); }
        .consulta .painel-dashboard { padding: 12px 14px 16px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 980px; }
        th, td { padding: 8px; border-bottom: 1px solid var(--line); text-align: left; vertical-align: top; }
        th { position: sticky; top: 0; background: #061433; }
        td.centro, th.centro { text-align: center; }
        td.dir, th.dir { text-align: right; white-space: nowrap; }
        tfoot td { font-weight: 700; background: rgba(255,255,255,.06); }
        .icone { background: transparent; border: 0; color: inherit; cursor: pointer; font-size: 16px; }
        .vazio { padding: 24px; text-align: center; color: var(--muted); }
        .cortina { position: fixed; inset: 0; background: rgba(0,0,0,.55); display: none; align-items: center; justify-content: center; padding: 16px; z-index: 20; }
        .cortina.aberta { display: flex; }
        #cortina { z-index: 50; }
        #modal-detalhe-barra-prev-custo, #modal-analise-comparacao-prev-custo { z-index: 35; }
        .cortina.frente { z-index: 60; }
        .caixa { width: min(520px, 100%); background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 18px; max-height: 92vh; overflow: auto; }
        .caixa.larga { width: min(1080px, 100%); }
        .caixa .filtros .campo { flex-basis: 150px; margin-bottom: 0; }
        .lista-proj { max-height: 340px; overflow: auto; margin-top: 12px; border: 1px solid var(--line); border-radius: 12px; }
        .lista-proj table { min-width: 860px; }
        .lista-proj input[type="text"], .lista-proj input[type="date"], .lista-proj select { padding: 6px 8px; }
        .cc-linha { display: flex; gap: 4px; align-items: center; }
        .cc-linha select { min-width: 110px; }
        .caixa .cc-linha select { flex: 1; min-width: 0; }
        .btn.mini { padding: 6px 10px; border-radius: 8px; }
        .btn.mini:disabled { cursor: not-allowed; }
        .sugestoes { margin-top: 6px; max-height: 140px; overflow: auto; }
        .sugestoes button { display: block; width: 100%; text-align: left; background: transparent; color: #fff; border: 0; border-bottom: 1px solid var(--line); padding: 8px; cursor: pointer; }
        .origem-proj { display: flex; gap: 16px; align-items: center; flex-wrap: wrap; }
        .origem-proj label { font-weight: 600; display: flex; align-items: center; gap: 6px; }
        .origem-proj input, .lista-proj input[type="checkbox"] { width: auto; }
        .caixa h2 { margin: 0 0 14px; font-size: 22px; }
        .caixa .campo { margin-bottom: 10px; flex-basis: 100%; }
        .rodape-form { display: flex; justify-content: flex-end; gap: 8px; margin-top: 8px; }
        .prog-meta { margin: 0 0 6px; }
        .prog-trilha { height: 22px; border-radius: 999px; background: rgba(255,255,255,.12); overflow: hidden; margin: 12px 0; }
        .prog-barra { height: 100%; width: 0; background: #1d6fe8; color: #fff; font-weight: 700; font-size: 12px; display: flex; align-items: center; justify-content: flex-end; padding-right: 8px; transition: width .25s linear; }
        .prog-barra.ok { background: #2e8b57; }
        .prog-barra.erro { background: #d9534f; }
        .prog-tempos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; text-align: center; margin: 0; }
        .prog-tempos small { display: block; color: var(--muted); font-weight: 600; }
        .prog-status { text-align: center; color: var(--muted); margin: 10px 0 0; }
        @media (max-width: 760px) {
            .casca { flex-direction: column; }
            .menu-lateral { width: auto; flex-basis: auto; flex-direction: row; flex-wrap: wrap; border-right: 0; border-bottom: 3px solid var(--orange); }
        }
    </style>
    <style>
        @include('site.partials.carta-estilos')
    </style>
</head>
<body>
    <div class="casca">
        @include('site.menu')
        <div class="miolo">
            <header class="topo">
                <div class="topo-interno">
                    <div>
                        <h1>Financeiro</h1>
                        <p class="olho">Previsão de custo</p>
                    </div>
                    <form method="post" action="{{ route('site.acesso.sair') }}">
                        @csrf
                        <button class="btn" type="submit">Sair</button>
                    </form>
                </div>
            </header>
            <main class="bloco">
                <div class="abas abas-principais" role="tablist">
                    <button type="button" class="aba ativa" id="aba-movimentacao" role="tab" aria-selected="true">Movimentação</button>
                    <button type="button" class="aba" id="aba-recibo" role="tab" aria-selected="false">Recibo</button>
                </div>
                <div id="painel-movimentacao">
                <div class="acoes">
                    <div class="grupo-acoes">
                        <button type="button" class="btn" id="btn-adicionar">Adicionar evento</button>
                        <button type="button" class="btn azul" id="btn-projetar">Projetar próximo mês</button>
                    </div>
                </div>
                <form class="filtros" id="form-filtros" autocomplete="off">
                    <div class="campo">
                        <label for="filtro-inicio">Data inicial</label>
                        <input type="date" id="filtro-inicio">
                    </div>
                    <div class="campo">
                        <label for="filtro-fim">Data final</label>
                        <input type="date" id="filtro-fim">
                    </div>
                    <div class="campo">
                        <label for="filtro-descricao">Descrição</label>
                        <input type="text" id="filtro-descricao" maxlength="255" placeholder="Parte da descrição">
                    </div>
                    <div class="campo">
                        <label for="filtro-soma">Registros da soma</label>
                        <select id="filtro-soma">
                            <option value="">Todos</option>
                            <option value="previsto">Total previsto</option>
                            <option value="pago">Total pago</option>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="filtro-status">Status</label>
                        <select id="filtro-status">
                            <option value="">Todos</option>
                            <option value="pendente">Pendente</option>
                            <option value="pago">Pago</option>
                            <option value="em_atraso">Em atraso</option>
                            <option value="pagamento_suspenso">Pagamento suspenso</option>
                            <option value="removido">Removido</option>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="filtro-valor">Valor previsto</label>
                        <input type="text" id="filtro-valor" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                    </div>
                    <div class="campo">
                        <label for="filtro-cc1">CC1</label>
                        <select id="filtro-cc1"><option value="">Todos</option></select>
                    </div>
                    <div class="campo">
                        <label for="filtro-cc2">CC2</label>
                        <select id="filtro-cc2" disabled><option value="">Todos</option></select>
                    </div>
                    <div class="campo">
                        <label for="filtro-cc3">CC3</label>
                        <select id="filtro-cc3" disabled><option value="">Todos</option></select>
                    </div>
                    <div class="campo check">
                        <input type="checkbox" id="filtro-previsto-sem-pagamento">
                        <label for="filtro-previsto-sem-pagamento">Somente valor previsto maior que 0,01 e valor pago menor que 0,01</label>
                    </div>
                    <button class="btn" type="submit">Pesquisar</button>
                    <button class="btn azul" type="button" id="btn-limpar">Limpar</button>
                    <button class="btn" type="button" id="btn-pdf">PDF</button>
                    <button class="btn verde" type="button" id="btn-excel">Excel</button>
                </form>
                <p class="aviso" id="aviso"></p>
                <div class="consulta">
                <div class="abas" role="tablist">
                    <button type="button" class="aba ativa" id="aba-resumo" role="tab" aria-selected="true">Resumo</button>
                    <button type="button" class="aba" id="aba-detalhamento" role="tab" aria-selected="false">Detalhamento</button>
                    <button type="button" class="aba" id="aba-dashboard" role="tab" aria-selected="false">Dashboard</button>
                </div>
                <div class="tabela-wrap" id="painel-detalhamento" hidden>
                    <table>
                        <thead>
                            <tr>
                                <th class="centro">Excluir</th>
                                <th class="centro">Editar</th>
                                <th>Data previsão</th>
                                <th>Descrição</th>
                                <th>Status</th>
                                <th>CC1</th>
                                <th>CC2</th>
                                <th>CC3</th>
                                <th class="dir">Valor previsto</th>
                                <th>Data pagamento</th>
                                <th class="dir">Valor pago</th>
                            </tr>
                        </thead>
                        <tbody id="corpo"></tbody>
                        <tfoot id="rodape"></tfoot>
                    </table>
                </div>
                <div class="tabela-wrap" id="painel-resumo">
                    <table>
                        <thead>
                            <tr>
                                <th>Ano</th>
                                <th>Mês</th>
                                <th class="dir">Registros</th>
                                <th class="dir">Valor a receber</th>
                                <th class="dir">Valor previsto</th>
                                <th class="dir">Valor pago</th>
                                <th class="dir">Saldo</th>
                            </tr>
                        </thead>
                        <tbody id="corpo-resumo"></tbody>
                        <tfoot id="rodape-resumo"></tfoot>
                    </table>
                </div>
                <div class="painel-dashboard" id="painel-dashboard" hidden>
                    @include('site.partials.financeiro-dashboard')
                </div>
                </div>
                </div>
                <div class="painel-documento" id="painel-recibo" hidden>
                    <p class="intro-carta">Recibo emitido pelo recebedor para a KSI Transportes, CNPJ 55.123.349/0001-02, referente ao pagamento de prestação de serviços de terceiros.</p>
                    @include('site.partials.recibo-carta')
                    <div class="acoes-carta">
                        <button type="button" class="btn" id="imprimir-carta">Imprimir</button>
                        <button type="button" class="btn azul" id="limpar-carta">Limpar</button>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <div class="cortina" id="cortina">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-form">
            <h2 id="titulo-form">Adicionar evento</h2>
            <form id="form-evento" autocomplete="off">
                <input type="hidden" id="evento-id">
                <div class="campo">
                    <label for="evento-data">Data de previsão</label>
                    <input type="date" id="evento-data" required>
                </div>
                <div class="campo">
                    <label for="evento-valor">Valor previsto (R$)</label>
                    <input type="text" id="evento-valor" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off" required>
                </div>
                <div class="campo">
                    <label for="evento-valor-pago">Valor pago (R$)</label>
                    <input type="text" id="evento-valor-pago" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="evento-status">Status de pagamento</label>
                    <select id="evento-status">
                        <option value="pendente">Pendente</option>
                        <option value="pago">Pago</option>
                        <option value="em_atraso">Em atraso</option>
                        <option value="pagamento_suspenso">Pagamento suspenso</option>
                        <option value="removido">Removido</option>
                    </select>
                </div>
                <div class="campo" id="grupo-data-pagamento" hidden>
                    <label for="evento-data-pagamento">Data de pagamento</label>
                    <input type="date" id="evento-data-pagamento">
                </div>
                <div class="campo">
                    <label for="evento-cc1">CC1</label>
                    <div class="cc-linha">
                        <select id="evento-cc1"><option value="">Selecione...</option></select>
                        <button type="button" class="btn mini novo-cc" data-nivel="1" data-destino="evento" title="Cadastrar CC1">+</button>
                    </div>
                </div>
                <div class="campo">
                    <label for="evento-cc2">CC2</label>
                    <div class="cc-linha">
                        <select id="evento-cc2" disabled><option value="">Selecione...</option></select>
                        <button type="button" class="btn mini novo-cc" id="btn-novo-cc2-evento" data-nivel="2" data-destino="evento" title="Cadastrar CC2" disabled>+</button>
                    </div>
                </div>
                <div class="campo">
                    <label for="evento-cc3">CC3</label>
                    <div class="cc-linha">
                        <select id="evento-cc3" disabled><option value="">Selecione...</option></select>
                        <button type="button" class="btn mini novo-cc" id="btn-novo-cc3-evento" data-nivel="3" data-destino="evento" title="Cadastrar CC3" disabled>+</button>
                    </div>
                </div>
                <div class="campo">
                    <label for="evento-descricao">Descrição do evento</label>
                    <input type="text" id="evento-descricao" maxlength="255">
                </div>
                <div class="rodape-form">
                    <button type="button" class="btn claro" id="btn-cancelar">Cancelar</button>
                    <button type="submit" class="btn verde" id="btn-salvar">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="cortina" id="cortina-projetar">
        <div class="caixa larga" role="dialog" aria-modal="true" aria-labelledby="titulo-projetar">
            <h2 id="titulo-projetar">Projetar próximo mês</h2>
            <p class="olho">Os eventos marcados são lançados no mês selecionado. Ajuste a data, o CC2, o CC3 e o valor previsto. O valor pago fica 0.</p>
            <form id="form-projetar" autocomplete="off">
                <div class="origem-proj" style="margin: 12px 0;">
                    <span>Eventos de</span>
                    <label><input type="radio" name="origem-proj" value="anterior"> Mês anterior</label>
                    <label><input type="radio" name="origem-proj" value="atual" checked> Mês atual</label>
                </div>
                <div class="filtros">
                    <div class="campo">
                        <label for="proj-destino">Mês de destino</label>
                        <input type="month" id="proj-destino" required>
                    </div>
                    <div class="campo">
                        <label for="proj-cc1">CC1</label>
                        <select id="proj-cc1"><option value="">Todos</option></select>
                    </div>
                    <div class="campo">
                        <label for="proj-cc2">CC2</label>
                        <select id="proj-cc2" disabled><option value="">Todos</option></select>
                    </div>
                    <div class="campo">
                        <label for="proj-cc3">CC3</label>
                        <select id="proj-cc3" disabled><option value="">Todos</option></select>
                    </div>
                    <button class="btn" type="button" id="btn-filtrar-proj">Filtrar</button>
                </div>
                <p class="aviso" id="aviso-proj"></p>
                <div class="lista-proj">
                    <table>
                        <thead>
                            <tr>
                                <th class="centro"><input type="checkbox" id="proj-todos" title="Selecionar todos"></th>
                                <th>Data</th>
                                <th>Data no mês</th>
                                <th>Descrição</th>
                                <th>CC1</th>
                                <th>CC2</th>
                                <th>CC3</th>
                                <th>Valor previsto</th>
                            </tr>
                        </thead>
                        <tbody id="corpo-proj"></tbody>
                    </table>
                </div>
                <div class="rodape-form">
                    <button type="button" class="btn claro" id="btn-cancelar-proj">Cancelar</button>
                    <button type="submit" class="btn verde" id="btn-salvar-proj">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="cortina frente" id="cortina-cc">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-cc">
            <h2 id="titulo-cc">Novo centro de custo</h2>
            <form id="form-cc" autocomplete="off">
                <input type="hidden" id="cc-nivel">
                <input type="hidden" id="cc-pai">
                <input type="hidden" id="cc-id">
                <div class="campo">
                    <label for="cc-nivel-texto">Nível</label>
                    <input id="cc-nivel-texto" readonly>
                </div>
                <div class="campo" id="grupo-cc-pai">
                    <label for="cc-pai-texto">Centro superior</label>
                    <input id="cc-pai-texto" readonly>
                </div>
                <div class="campo">
                    <label for="cc-nome">Nome do centro de custo</label>
                    <input id="cc-nome" maxlength="255" required>
                    <p class="olho" id="cc-status"></p>
                    <div class="sugestoes" id="cc-sugestoes"></div>
                </div>
                <div class="rodape-form">
                    <button type="button" class="btn claro" id="btn-cancelar-cc">Cancelar</button>
                    <button type="submit" class="btn verde" id="btn-salvar-cc">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="cortina frente" id="cortina-progresso">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="prog-titulo">
            <h2 id="prog-titulo">Exportação</h2>
            <p class="prog-meta"><strong>Arquivo:</strong> <span id="prog-arquivo">-</span></p>
            <p class="prog-meta"><strong>Registros:</strong> <span id="prog-registros">—</span></p>
            <p class="prog-meta"><strong>Tamanho estimado:</strong> <span id="prog-tamanho">—</span></p>
            <div class="prog-trilha" aria-hidden="true">
                <div class="prog-barra" id="prog-barra">0%</div>
            </div>
            <div class="prog-tempos">
                <div><small>Tempo estimado</small><strong id="prog-estimado">--</strong></div>
                <div><small>Tempo decorrido</small><strong id="prog-decorrido">0s</strong></div>
                <div><small>Percentual restante</small><strong id="prog-restante-pct">100%</strong></div>
            </div>
            <p class="prog-status" id="prog-status">Clique em Exportar para gerar o arquivo.</p>
            <p class="prog-status">Tempo restante: <strong id="prog-restante-tempo">--</strong></p>
            <div class="rodape-form" id="prog-acoes">
                <button type="button" class="btn claro" id="btn-prog-cancelar">Cancelar</button>
                <button type="button" class="btn" id="btn-prog-exportar">Exportar</button>
            </div>
        </div>
    </div>

    <div class="cortina modal fade" id="modal-detalhe-barra-prev-custo" role="dialog" aria-labelledby="titulo-detalhe-barra-prev-custo">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="titulo-detalhe-barra-prev-custo">Registros da barra</h5>
                    <button type="button" class="close" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex align-items-center flex-wrap mb-2" style="gap: 10px;">
                        <button type="button" class="btn btn-sm btn-success" id="btn-adicionar-detalhe-barra-prev-custo">Adicionar evento</button>
                        <small id="resumo-detalhe-barra-prev-custo" style="color:#dbe7f3;"></small>
                        <span class="ml-auto d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <button type="button" class="btn btn-sm btn-prev-laranja" id="btn-pdf-detalhe-barra-prev-custo">Gerar PDF</button>
                            <button type="button" class="btn btn-sm btn-prev-verde" id="btn-excel-detalhe-barra-prev-custo">Gerar Excel</button>
                        </span>
                    </div>
                    <div style="max-height: 62vh; overflow: auto;">
                        <table id="tabela-detalhe-barra-prev-custo">
                            <thead>
                                <tr>
                                    <th class="centro">Excluir</th>
                                    <th class="centro">Editar</th>
                                    <th>Data previsão</th>
                                    <th>Descrição</th>
                                    <th>Status</th>
                                    <th>CC1</th>
                                    <th>CC2</th>
                                    <th>CC3</th>
                                    <th class="dir">Valor previsto</th>
                                    <th>Data pagamento</th>
                                    <th class="dir">Valor pago</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot></tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn claro" id="btn-fechar-detalhe-barra-prev-custo">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="cortina modal fade" id="modal-analise-comparacao-prev-custo" role="dialog" aria-labelledby="titulo-analise-comparacao-prev-custo">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="titulo-analise-comparacao-prev-custo">Análise da previsão</h5>
                    <button type="button" class="close" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div id="painel-analise-comparacao-prev-custo"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn claro" id="btn-fechar-analise-comparacao-prev-custo">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.4/dist/jspdf.plugin.autotable.min.js"></script>
    <script src="{{ asset('js/financeiro-relatorio.js') }}"></script>
    <script>
        var centros = @json($centros);
        var urls = {
            mes: @json(route('site.financeiro.mes')),
            criar: @json(route('site.financeiro.criar')),
            atualizar: @json(route('site.financeiro.atualizar', ['id' => '__ID__'])),
            excluir: @json(route('site.financeiro.excluir', ['id' => '__ID__'])),
            projetar: @json(route('site.financeiro.projetar')),
            buscarCc: @json(route('site.financeiro.centros-custo.buscar')),
            salvarCc: @json(route('site.financeiro.centros-custo.salvar'))
        };
        var token = document.querySelector('meta[name="csrf-token"]').content;
        var corpo = document.getElementById('corpo');
        var rodape = document.getElementById('rodape');
        var aviso = document.getElementById('aviso');

        function texto(valor) {
            return String(valor == null ? '' : valor);
        }

        function escapar(valor) {
            return texto(valor).replace(/[&<>"']/g, function (c) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
            });
        }

        function pad(n) { return String(n).padStart(2, '0'); }

        function hojeIso() {
            var hoje = new Date();
            return hoje.getFullYear() + '-' + pad(hoje.getMonth() + 1) + '-' + pad(hoje.getDate());
        }

        function periodoMesAtual() {
            var hoje = new Date();
            var ultimo = new Date(hoje.getFullYear(), hoje.getMonth() + 1, 0).getDate();
            return {
                inicio: hoje.getFullYear() + '-' + pad(hoje.getMonth() + 1) + '-01',
                fim: hoje.getFullYear() + '-' + pad(hoje.getMonth() + 1) + '-' + pad(ultimo)
            };
        }

        function moedaMascara(valor) {
            var digitos = texto(valor).replace(/\D/g, '');
            if (!digitos) { return ''; }
            digitos = digitos.replace(/^0+(?=\d)/, '');
            while (digitos.length < 3) { digitos = '0' + digitos; }
            return digitos.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',' + digitos.slice(-2);
        }

        function moedaDeNumero(valor) {
            if (valor === '' || valor == null) { return ''; }
            var numero = Math.round((parseFloat(valor) || 0) * 100);
            return moedaMascara(String(Math.abs(numero)));
        }

        function moedaExibir(valor) {
            var numero = parseFloat(valor);
            if (isNaN(numero)) { return ''; }
            return numero.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function isoDeBr(valor) {
            var partes = texto(valor).match(/^(\d{2})\/(\d{2})\/(\d{4})/);
            return partes ? partes[3] + '-' + partes[2] + '-' + partes[1] : '';
        }

        function corStatus(status) {
            if (status === 'pago') { return '#5cb85c'; }
            if (status === 'em_atraso') { return '#d9534f'; }
            if (status === 'pagamento_suspenso') { return '#9b8cff'; }
            if (status === 'removido') { return '#c5cdd6'; }
            return '#f0ad4e';
        }

        function opcoes(select, nivel, idPai, atual, vazio) {
            var html = '<option value="">' + escapar(vazio) + '</option>';
            centros.filter(function (item) {
                if (Number(item.nivel) !== nivel) { return false; }
                if (nivel === 1) { return !item.id_pai; }
                return String(item.id_pai || '') === String(idPai || '');
            }).forEach(function (item) {
                html += '<option value="' + item.id + '">' + escapar(item.nome_cc) + '</option>';
            });
            select.innerHTML = html;
            select.value = atual && select.querySelector('option[value="' + atual + '"]') ? String(atual) : '';
            return select.value;
        }

        function cascata(prefixo, valores, vazio) {
            valores = valores || {};
            var cc1 = opcoes(document.getElementById(prefixo + 'cc1'), 1, null, valores.cc1 || '', vazio);
            var sel2 = document.getElementById(prefixo + 'cc2');
            var sel3 = document.getElementById(prefixo + 'cc3');
            sel2.disabled = !cc1;
            var cc2 = opcoes(sel2, 2, cc1, valores.cc2 || '', vazio);
            sel3.disabled = !cc2;
            opcoes(sel3, 3, cc2, valores.cc3 || '', vazio);
            if (prefixo === 'evento-') {
                document.getElementById('btn-novo-cc2-evento').disabled = !cc1;
                document.getElementById('btn-novo-cc3-evento').disabled = !cc2;
            }
        }

        function mostrarAviso(mensagem) {
            aviso.textContent = mensagem || '';
            aviso.style.display = mensagem ? 'block' : 'none';
        }

        function statusAtual() {
            var data = document.getElementById('evento-data').value;
            var status = document.getElementById('evento-status').value || 'pendente';
            if (status !== 'pago' && status !== 'pagamento_suspenso' && status !== 'removido' && data && data < hojeIso()) {
                status = 'em_atraso';
                document.getElementById('evento-status').value = status;
            }
            document.getElementById('grupo-data-pagamento').hidden = status !== 'em_atraso';
            return status;
        }

        function abrirForm(item) {
            item = item || {};
            document.getElementById('titulo-form').textContent = item.id ? 'Editar evento' : 'Adicionar evento';
            document.getElementById('evento-id').value = item.id || '';
            document.getElementById('evento-data').value = isoDeBr(item.data_pagamento) || item.data_pagamento_iso || '';
            document.getElementById('evento-descricao').value = item.descricao || '';
            document.getElementById('evento-valor').value = item.valor == null || item.valor === '' ? '' : moedaDeNumero(item.valor);
            document.getElementById('evento-valor-pago').value = item.valor_pago == null || item.valor_pago === '' ? '' : moedaDeNumero(item.valor_pago);
            document.getElementById('evento-status').value = item.status_pagamento || 'pendente';
            document.getElementById('evento-data-pagamento').value = isoDeBr(item.data_previsao) || '';
            cascata('evento-', { cc1: item.cc1 || '', cc2: item.cc2 || '', cc3: item.cc3 || '' }, 'Selecione...');
            statusAtual();
            document.getElementById('cortina').classList.add('aberta');
        }

        function fecharForm() {
            document.getElementById('cortina').classList.remove('aberta');
        }

        function linha(item) {
            return '<tr>' +
                '<td class="centro"><button type="button" class="icone excluir" data-id="' + escapar(item.id) + '" data-descricao="' + escapar(item.descricao || '') + '" title="Excluir evento" style="color:#d9534f;">&#128465;</button></td>' +
                '<td class="centro"><button type="button" class="icone editar" title="Editar evento" style="color:#f0ad4e;">&#9998;</button></td>' +
                '<td>' + escapar(item.data_pagamento || '') + '</td>' +
                '<td>' + escapar(item.descricao || '') + '</td>' +
                '<td style="color:' + corStatus(item.status_pagamento) + ';">' + escapar(item.status_pagamento_nome || item.status_pagamento || '') + '</td>' +
                '<td>' + escapar(item.cc1_nome || '') + '</td>' +
                '<td>' + escapar(item.cc2_nome || '') + '</td>' +
                '<td>' + escapar(item.cc3_nome || '') + '</td>' +
                '<td class="dir">' + moedaExibir(item.valor) + '</td>' +
                '<td>' + escapar(item.data_previsao || '') + '</td>' +
                '<td class="dir">' + (item.valor_pago == null || item.valor_pago === '' ? '' : moedaExibir(item.valor_pago)) + '</td>' +
            '</tr>';
        }

        function preencherRodape(resumo, idc) {
            resumo = resumo || {};
            var pagar = parseFloat(resumo.valores_pagar != null ? resumo.valores_pagar : (resumo.total || 0)) || 0;
            var receber = parseFloat(resumo.valores_receber || 0) || 0;
            var saldo = resumo.saldo != null && resumo.saldo !== '' ? parseFloat(resumo.saldo) : (receber - pagar);
            var idcTexto = idc == null || idc === '' ? '' : (Number(idc).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%');
            rodape.innerHTML =
                '<tr><td colspan="8">Valores a Pagar</td><td class="dir">' + moedaExibir(pagar) + '</td><td class="dir">' + escapar(idcTexto) + '</td><td class="dir">' + moedaExibir(resumo.valor_pago) + '</td></tr>' +
                '<tr><td colspan="8">Valores a Receber</td><td class="dir">' + moedaExibir(receber) + '</td><td></td><td class="dir">' + moedaExibir(resumo.valor_pago_receber) + '</td></tr>' +
                '<tr><td colspan="8">Saldo do mês</td><td class="dir">' + moedaExibir(saldo) + '</td><td></td><td></td></tr>';
        }

        function parametrosConsulta() {
            var inicio = document.getElementById('filtro-inicio').value;
            var params = new URLSearchParams({
                periodo_inicio: inicio,
                periodo_fim: document.getElementById('filtro-fim').value,
                descricao: document.getElementById('filtro-descricao').value.trim(),
                status: document.getElementById('filtro-status').value,
                valor: document.getElementById('filtro-valor').value.trim(),
                soma: document.getElementById('filtro-soma').value,
                previsto_sem_pagamento: document.getElementById('filtro-previsto-sem-pagamento').checked ? '1' : '',
                cc1: document.getElementById('filtro-cc1').value,
                cc2: document.getElementById('filtro-cc2').value,
                cc3: document.getElementById('filtro-cc3').value
            });
            if (inicio) {
                params.set('ano', inicio.slice(0, 4));
                params.set('mes', String(parseInt(inicio.slice(5, 7), 10)));
            }
            return params;
        }

        function rotuloPeriodoConsulta() {
            var inicio = document.getElementById('filtro-inicio').value;
            var fim = document.getElementById('filtro-fim').value;
            var meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
            function br(iso) {
                var partes = String(iso || '').split('-');
                return partes.length === 3 ? partes[2] + '/' + partes[1] + '/' + partes[0] : '';
            }
            if (inicio && fim && inicio.slice(0, 7) === fim.slice(0, 7) && inicio.slice(8) === '01') {
                var ano = parseInt(inicio.slice(0, 4), 10);
                var mes = parseInt(inicio.slice(5, 7), 10);
                var ultimo = new Date(ano, mes, 0).getDate();
                if (fim === inicio.slice(0, 7) + '-' + String(ultimo).padStart(2, '0')) {
                    return meses[mes - 1] + '/' + ano;
                }
            }
            if (inicio || fim) {
                return (br(inicio) || '...') + ' a ' + (br(fim) || '...');
            }
            return 'Todos os períodos';
        }

        function baixarArquivo(blob, nome) {
            var url = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.href = url;
            link.download = nome;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
        }

        var progressoExportacao = { timer: null, inicio: 0, estimado: 6, pct: 0, cancelado: false, opcoes: null, aba: null };

        function formatarDuracao(segundos) {
            var total = Math.max(0, Math.round(Number(segundos) || 0));
            if (total < 60) { return total + 's'; }
            var min = Math.floor(total / 60);
            var seg = total % 60;
            if (min < 60) { return min + 'm ' + seg + 's'; }
            var horas = Math.floor(min / 60);
            return horas + 'h ' + (min % 60) + 'm';
        }

        function tamanhoEstimado(tipo, quantidade) {
            var bytes = tipo === 'pdf' ? 18000 + quantidade * 250 : 800 + quantidade * 180;
            if (bytes < 1024) { return bytes + ' B'; }
            return (bytes / 1024).toFixed(1).replace('.', ',') + ' KB';
        }

        function atualizarProgresso(pct, decorrido, status) {
            pct = Math.max(0, Math.min(100, Number(pct) || 0));
            var barra = document.getElementById('prog-barra');
            barra.style.width = pct.toFixed(1) + '%';
            barra.textContent = Math.round(pct) + '%';
            document.getElementById('prog-decorrido').textContent = formatarDuracao(decorrido);
            document.getElementById('prog-restante-pct').textContent = Math.max(0, Math.round(100 - pct)) + '%';
            document.getElementById('prog-restante-tempo').textContent = formatarDuracao(Math.max(0, progressoExportacao.estimado - decorrido));
            if (status) { document.getElementById('prog-status').textContent = status; }
        }

        function pararTimerProgresso() {
            if (progressoExportacao.timer) {
                clearInterval(progressoExportacao.timer);
                progressoExportacao.timer = null;
            }
        }

        function fecharAbaPdf() {
            if (progressoExportacao.aba && !progressoExportacao.aba.closed) {
                try { progressoExportacao.aba.close(); } catch (e) {}
            }
            progressoExportacao.aba = null;
        }

        function resetarProgresso() {
            pararTimerProgresso();
            progressoExportacao.cancelado = false;
            progressoExportacao.pct = 0;
            var barra = document.getElementById('prog-barra');
            barra.className = 'prog-barra';
            document.getElementById('prog-acoes').hidden = false;
            document.getElementById('btn-prog-cancelar').disabled = false;
            document.getElementById('btn-prog-exportar').disabled = false;
            atualizarProgresso(0, 0, 'Clique em Exportar para gerar o arquivo.');
        }

        function iniciarTimerProgresso() {
            pararTimerProgresso();
            progressoExportacao.inicio = Date.now();
            progressoExportacao.pct = 0;
            progressoExportacao.timer = setInterval(function () {
                if (progressoExportacao.cancelado) { return; }
                var decorrido = (Date.now() - progressoExportacao.inicio) / 1000;
                var pctTempo = Math.min(90, (decorrido / Math.max(1, progressoExportacao.estimado)) * 90);
                var pct = Math.min(95, Math.max(progressoExportacao.pct, pctTempo));
                var status = 'Gerando arquivo...';
                if (pct < 20) { status = 'Preparando arquivo...'; }
                else if (pct < 70) { status = 'Processando dados...'; }
                else { status = 'Finalizando exportação...'; }
                atualizarProgresso(pct, decorrido, status);
            }, 250);
        }

        function abrirProgresso(opcoes) {
            progressoExportacao.opcoes = opcoes;
            progressoExportacao.estimado = Math.max(4, Number(opcoes.estimado) || 6);
            document.getElementById('prog-titulo').textContent = opcoes.titulo;
            document.getElementById('prog-arquivo').textContent = opcoes.arquivo;
            document.getElementById('prog-registros').textContent = String(opcoes.registros.length);
            document.getElementById('prog-tamanho').textContent = tamanhoEstimado(opcoes.tipo, opcoes.registros.length);
            document.getElementById('prog-estimado').textContent = formatarDuracao(progressoExportacao.estimado);
            document.getElementById('btn-prog-exportar').className = opcoes.tipo === 'pdf' ? 'btn' : 'btn verde';
            resetarProgresso();
            document.getElementById('cortina-progresso').classList.add('aberta');
        }

        function fecharProgresso() {
            progressoExportacao.cancelado = true;
            fecharAbaPdf();
            pararTimerProgresso();
            document.getElementById('cortina-progresso').classList.remove('aberta');
            document.getElementById('prog-acoes').hidden = false;
            document.getElementById('btn-prog-cancelar').disabled = false;
            document.getElementById('btn-prog-exportar').disabled = false;
        }

        function exibirPdf(blob) {
            var url = URL.createObjectURL(blob);
            var aba = progressoExportacao.aba;
            if (aba && !aba.closed) {
                aba.location.href = url;
            } else {
                aba = window.open(url, '_blank');
            }
            progressoExportacao.aba = null;
            if (!aba) {
                URL.revokeObjectURL(url);
                return;
            }
            setTimeout(function () { URL.revokeObjectURL(url); }, 180000);
        }

        function concluirProgresso(destino, tipo) {
            pararTimerProgresso();
            var decorrido = progressoExportacao.inicio ? (Date.now() - progressoExportacao.inicio) / 1000 : 0;
            var mensagem = destino === 'local'
                ? (tipo === 'pdf' ? 'Arquivo salvo no local escolhido e aberto em uma nova aba.' : 'Arquivo salvo no local escolhido.')
                : (tipo === 'pdf' ? 'Arquivo enviado para a pasta de Downloads e aberto em uma nova aba.' : 'Arquivo enviado para a pasta de Downloads.');
            document.getElementById('prog-barra').className = 'prog-barra ok';
            atualizarProgresso(100, decorrido, mensagem);
            setTimeout(function () {
                document.getElementById('cortina-progresso').classList.remove('aberta');
                resetarProgresso();
            }, 900);
        }

        function falharProgresso(mensagem) {
            pararTimerProgresso();
            fecharAbaPdf();
            var decorrido = progressoExportacao.inicio ? (Date.now() - progressoExportacao.inicio) / 1000 : 0;
            document.getElementById('prog-barra').className = 'prog-barra erro';
            atualizarProgresso(Math.min(95, progressoExportacao.pct || 0), decorrido, mensagem);
            document.getElementById('prog-acoes').hidden = false;
            document.getElementById('btn-prog-exportar').disabled = false;
            document.getElementById('btn-prog-cancelar').disabled = false;
        }

        function escolherLocal(opcoes) {
            if (!window.showSaveFilePicker) { return Promise.resolve(null); }
            var info = opcoes.tipo === 'pdf'
                ? { description: 'Documento PDF', accept: { 'application/pdf': ['.pdf'] } }
                : { description: 'Planilha Excel', accept: { 'application/vnd.ms-excel': ['.xls'] } };
            return window.showSaveFilePicker({
                suggestedName: opcoes.arquivo,
                types: [info]
            });
        }

        function iniciarExportacao() {
            var opcoes = progressoExportacao.opcoes;
            if (!opcoes || document.getElementById('btn-prog-exportar').disabled) { return; }
            document.getElementById('btn-prog-exportar').disabled = true;
            escolherLocal(opcoes).then(function (handle) {
                if (progressoExportacao.cancelado) { return; }
                if (opcoes.tipo === 'pdf') {
                    progressoExportacao.aba = window.open('about:blank', '_blank');
                    if (progressoExportacao.aba) {
                        try {
                            progressoExportacao.aba.document.title = 'PDF';
                            progressoExportacao.aba.document.body.innerHTML = '<p style="font-family:sans-serif;padding:24px;">Gerando o PDF. O arquivo será exibido nesta aba.</p>';
                        } catch (e) {}
                    }
                }
                document.getElementById('prog-acoes').hidden = true;
                iniciarTimerProgresso();
                return new Promise(function (resolve) { setTimeout(resolve, 40); }).then(function () {
                    if (progressoExportacao.cancelado) {
                        fecharAbaPdf();
                        return;
                    }
                    var blob = opcoes.tipo === 'pdf'
                        ? FinanceiroRelatorio.pdf(opcoes.registros, opcoes.periodo)
                        : FinanceiroRelatorio.excel(opcoes.registros, opcoes.resumo, opcoes.idc, opcoes.periodo);
                    if (progressoExportacao.cancelado) {
                        fecharAbaPdf();
                        return;
                    }
                    var gravar = handle && handle.createWritable
                        ? handle.createWritable().then(function (stream) {
                            return stream.write(blob).then(function () { return stream.close(); });
                        }).then(function () { return 'local'; })
                        : Promise.resolve(baixarArquivo(blob, opcoes.arquivo)).then(function () { return 'download'; });
                    return gravar.then(function (destino) {
                        if (opcoes.tipo === 'pdf') { exibirPdf(blob); }
                        concluirProgresso(destino, opcoes.tipo);
                    });
                });
            }).catch(function (erro) {
                if (erro && erro.name === 'AbortError') {
                    document.getElementById('btn-prog-exportar').disabled = false;
                    return;
                }
                falharProgresso('Erro ao gerar o arquivo: ' + ((erro && erro.message) ? erro.message : 'Erro desconhecido'));
            });
        }

        function exportarRelatorio(tipo, botao) {
            botao.disabled = true;
            mostrarAviso('');
            var periodo = rotuloPeriodoConsulta();
            fetch(urls.mes + '?' + parametrosConsulta().toString(), { headers: { 'Accept': 'application/json' } })
                .then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                .then(function (resultado) {
                    var registros = (resultado.dados && resultado.dados.dados) || [];
                    if (!resultado.ok || !registros.length) {
                        mostrarAviso((resultado.dados && resultado.dados.message) || 'Nenhum registro na consulta para exportar.');
                        return;
                    }
                    abrirProgresso({
                        tipo: tipo,
                        titulo: tipo === 'pdf' ? 'Gerar PDF da previsão de custos' : 'Gerar Excel da previsão de custos',
                        arquivo: FinanceiroRelatorio.nome(periodo, tipo === 'pdf' ? 'pdf' : 'xls'),
                        registros: registros,
                        resumo: resultado.dados.resumo || {},
                        idc: resultado.dados.idc,
                        periodo: periodo,
                        estimado: tipo === 'pdf' ? 6 : 4
                    });
                })
                .catch(function (erro) {
                    mostrarAviso(erro && erro.message ? erro.message : 'Erro ao gerar o relatório.');
                })
                .finally(function () { botao.disabled = false; });
        }

        function mostrarPrincipal(nome) {
            var recibo = nome === 'recibo';
            document.getElementById('aba-movimentacao').classList.toggle('ativa', !recibo);
            document.getElementById('aba-movimentacao').setAttribute('aria-selected', recibo ? 'false' : 'true');
            document.getElementById('aba-recibo').classList.toggle('ativa', recibo);
            document.getElementById('aba-recibo').setAttribute('aria-selected', recibo ? 'true' : 'false');
            document.getElementById('painel-movimentacao').hidden = recibo;
            document.getElementById('painel-recibo').hidden = !recibo;
            if (recibo) mostrarAviso('');
        }

        function mostrarAba(nome) {
            mostrarPrincipal('movimentacao');
            ['resumo', 'detalhamento', 'dashboard'].forEach(function (aba) {
                var ativa = aba === nome;
                var botao = document.getElementById('aba-' + aba);
                var painel = document.getElementById('painel-' + aba);
                botao.classList.toggle('ativa', ativa);
                botao.setAttribute('aria-selected', ativa ? 'true' : 'false');
                painel.hidden = !ativa;
            });
            if (nome === 'dashboard' && window.iniciarDashboardFinanceiro) {
                window.iniciarDashboardFinanceiro();
            }
        }

        function ehReceberNome(nome) {
            var texto = String(nome || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim().toLowerCase();
            return texto === 'valores a receber';
        }

        function grupoVazio() {
            return { registros: 0, receber: 0, pagar: 0, pago: 0, pagoReceber: 0 };
        }

        function somarGrupo(grupo, item) {
            grupo.registros += 1;
            if (item.status_pagamento === 'removido') { return; }
            var valor = Math.abs(parseFloat(item.valor) || 0);
            var pago = Math.abs(parseFloat(item.valor_pago) || 0);
            if (ehReceberNome(item.cc1_nome)) {
                grupo.receber = Math.round((grupo.receber + valor) * 100) / 100;
                grupo.pagoReceber = Math.round((grupo.pagoReceber + pago) * 100) / 100;
            } else {
                grupo.pagar = Math.round((grupo.pagar + valor) * 100) / 100;
                grupo.pago = Math.round((grupo.pago + pago) * 100) / 100;
            }
        }

        function linhaResumo(ano, mes, grupo, classe) {
            var saldo = Math.round((grupo.receber - grupo.pagar) * 100) / 100;
            return '<tr class="' + classe + '">' +
                '<td>' + escapar(ano) + '</td>' +
                '<td class="mes">' + escapar(mes) + '</td>' +
                '<td class="dir">' + grupo.registros + '</td>' +
                '<td class="dir">' + moedaExibir(grupo.receber) + '</td>' +
                '<td class="dir">' + moedaExibir(grupo.pagar) + '</td>' +
                '<td class="dir">' + moedaExibir(grupo.pago) + '</td>' +
                '<td class="dir">' + moedaExibir(saldo) + '</td>' +
            '</tr>';
        }

        function renderizarResumo(registros) {
            var corpoResumo = document.getElementById('corpo-resumo');
            var rodapeResumo = document.getElementById('rodape-resumo');
            var meses = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
            if (!registros.length) {
                corpoResumo.innerHTML = '<tr><td class="vazio" colspan="7">Nenhum evento encontrado com os filtros informados.</td></tr>';
                rodapeResumo.innerHTML = '';
                return;
            }
            var anos = {};
            registros.forEach(function (item) {
                var iso = isoDeBr(item.data_pagamento);
                var ano = iso ? parseInt(iso.slice(0, 4), 10) : 0;
                var mes = iso ? parseInt(iso.slice(5, 7), 10) : 0;
                if (!anos[ano]) { anos[ano] = { meses: {}, total: grupoVazio() }; }
                if (!anos[ano].meses[mes]) { anos[ano].meses[mes] = grupoVazio(); }
                somarGrupo(anos[ano].meses[mes], item);
                somarGrupo(anos[ano].total, item);
            });
            var geral = grupoVazio();
            var html = Object.keys(anos).map(function (ano) { return parseInt(ano, 10); }).sort(function (a, b) { return b - a; }).map(function (ano) {
                var grupo = anos[ano];
                somarGrupoTotais(geral, grupo.total);
                var mesesHtml = Object.keys(grupo.meses).map(function (mes) { return parseInt(mes, 10); }).sort(function (a, b) { return b - a; }).map(function (mes) {
                    return linhaResumo('', mes ? meses[mes] : 'Sem mês', grupo.meses[mes], 'mes');
                }).join('');
                return linhaResumo(ano ? String(ano) : 'Sem data', 'Subtotal', grupo.total, 'subtotal') + mesesHtml;
            }).join('');
            corpoResumo.innerHTML = html;
            var saldo = Math.round((geral.receber - geral.pagar) * 100) / 100;
            rodapeResumo.innerHTML =
                '<tr class="subtotal"><td colspan="2">Total geral</td><td class="dir">' + geral.registros + '</td><td class="dir">' + moedaExibir(geral.receber) + '</td><td class="dir">' + moedaExibir(geral.pagar) + '</td><td class="dir">' + moedaExibir(geral.pago) + '</td><td class="dir">' + moedaExibir(saldo) + '</td></tr>' +
                '<tr><td colspan="4">Valores a Pagar</td><td class="dir">' + moedaExibir(geral.pagar) + '</td><td class="dir">' + moedaExibir(geral.pago) + '</td><td></td></tr>' +
                '<tr><td colspan="3">Valores a Receber</td><td class="dir">' + moedaExibir(geral.receber) + '</td><td></td><td class="dir">' + moedaExibir(geral.pagoReceber) + '</td><td></td></tr>' +
                '<tr><td colspan="6">Saldo</td><td class="dir">' + moedaExibir(saldo) + '</td></tr>';
        }

        function somarGrupoTotais(destino, origem) {
            destino.registros += origem.registros;
            destino.receber = Math.round((destino.receber + origem.receber) * 100) / 100;
            destino.pagar = Math.round((destino.pagar + origem.pagar) * 100) / 100;
            destino.pago = Math.round((destino.pago + origem.pago) * 100) / 100;
            destino.pagoReceber = Math.round((destino.pagoReceber + origem.pagoReceber) * 100) / 100;
        }

        function pesquisar() {
            mostrarAviso('');
            var params = parametrosConsulta();
            corpo.innerHTML = '<tr><td class="vazio" colspan="11">Carregando eventos...</td></tr>';
            rodape.innerHTML = '';
            document.getElementById('corpo-resumo').innerHTML = '<tr><td class="vazio" colspan="7">Carregando eventos...</td></tr>';
            document.getElementById('rodape-resumo').innerHTML = '';
            return fetch(urls.mes + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
                .then(function (resposta) { return resposta.json(); })
                .then(function (dados) {
                    var registros = (dados && dados.dados) || [];
                    corpo._registros = registros;
                    if (!registros.length) {
                        corpo.innerHTML = '<tr><td class="vazio" colspan="11">Nenhum evento encontrado com os filtros informados.</td></tr>';
                    } else {
                        corpo.innerHTML = registros.map(function (item, indice) {
                            return linha(item).replace('class="icone editar"', 'class="icone editar" data-indice="' + indice + '"');
                        }).join('');
                    }
                    preencherRodape(dados.resumo || {}, dados.idc);
                    renderizarResumo(registros);
                })
                .catch(function () {
                    corpo._registros = [];
                    corpo.innerHTML = '<tr><td class="vazio" colspan="11">Erro ao carregar os eventos.</td></tr>';
                    renderizarResumo([]);
                    document.getElementById('corpo-resumo').innerHTML = '<tr><td class="vazio" colspan="7">Erro ao carregar os eventos.</td></tr>';
                });
        }

        function limparFiltros() {
            var dias = periodoMesAtual();
            document.getElementById('filtro-inicio').value = dias.inicio;
            document.getElementById('filtro-fim').value = dias.fim;
            document.getElementById('filtro-descricao').value = '';
            document.getElementById('filtro-status').value = '';
            document.getElementById('filtro-soma').value = '';
            document.getElementById('filtro-valor').value = '';
            document.getElementById('filtro-previsto-sem-pagamento').checked = false;
            cascata('filtro-', {}, 'Todos');
        }

        document.getElementById('filtro-cc1').addEventListener('change', function () {
            cascata('filtro-', { cc1: this.value }, 'Todos');
        });
        document.getElementById('filtro-cc2').addEventListener('change', function () {
            opcoes(document.getElementById('filtro-cc3'), 3, this.value, '', 'Todos');
            document.getElementById('filtro-cc3').disabled = !this.value;
        });
        document.getElementById('evento-cc1').addEventListener('change', function () {
            cascata('evento-', { cc1: this.value }, 'Selecione...');
        });
        document.getElementById('evento-cc2').addEventListener('change', function () {
            opcoes(document.getElementById('evento-cc3'), 3, this.value, '', 'Selecione...');
            document.getElementById('evento-cc3').disabled = !this.value;
            document.getElementById('btn-novo-cc3-evento').disabled = !this.value;
        });
        document.getElementById('form-evento').addEventListener('click', function (evento) {
            var botao = evento.target.closest('.novo-cc');
            if (botao) { abrirNovoCc(botao); }
        });
        ['filtro-valor', 'evento-valor', 'evento-valor-pago'].forEach(function (id) {
            document.getElementById(id).addEventListener('input', function () { this.value = moedaMascara(this.value); });
        });
        document.getElementById('evento-data').addEventListener('change', statusAtual);
        document.getElementById('evento-status').addEventListener('change', statusAtual);
        document.getElementById('form-filtros').addEventListener('submit', function (evento) {
            evento.preventDefault();
            pesquisar();
        });
        document.getElementById('aba-resumo').addEventListener('click', function () { mostrarAba('resumo'); });
        document.getElementById('aba-detalhamento').addEventListener('click', function () { mostrarAba('detalhamento'); });
        document.getElementById('aba-dashboard').addEventListener('click', function () { mostrarAba('dashboard'); });
        document.getElementById('aba-movimentacao').addEventListener('click', function () { mostrarPrincipal('movimentacao'); });
        document.getElementById('aba-recibo').addEventListener('click', function () { mostrarPrincipal('recibo'); });
        document.getElementById('btn-limpar').addEventListener('click', function () {
            limparFiltros();
            pesquisar();
        });
        document.getElementById('btn-pdf').addEventListener('click', function () {
            exportarRelatorio('pdf', this);
        });
        document.getElementById('btn-excel').addEventListener('click', function () {
            exportarRelatorio('excel', this);
        });
        document.getElementById('btn-prog-cancelar').addEventListener('click', fecharProgresso);
        document.getElementById('btn-prog-exportar').addEventListener('click', iniciarExportacao);
        document.getElementById('btn-adicionar').addEventListener('click', function () { abrirForm({}); });
        document.getElementById('btn-cancelar').addEventListener('click', fecharForm);
        document.getElementById('cortina').addEventListener('click', function (evento) {
            if (evento.target === this) { fecharForm(); }
        });
        corpo.addEventListener('click', function (evento) {
            var editar = evento.target.closest('.editar');
            if (editar) {
                var indice = parseInt(editar.getAttribute('data-indice'), 10);
                abrirForm((corpo._registros || [])[indice] || {});
                return;
            }
            var excluir = evento.target.closest('.excluir');
            if (!excluir) { return; }
            var id = excluir.getAttribute('data-id');
            var descricao = excluir.getAttribute('data-descricao') || 'este evento';
            if (!confirm('Excluir ' + descricao + '?')) { return; }
            fetch(urls.excluir.replace('__ID__', encodeURIComponent(id)), {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }
            }).then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                .then(function (resultado) {
                    var mensagem = (resultado.dados && resultado.dados.message) || (resultado.ok ? 'Evento excluído.' : 'Erro ao excluir o evento.');
                    if (resultado.ok) {
                        pesquisar().then(function () {
                            mostrarAviso(mensagem);
                            if (window.aposSalvarFinanceiro) { window.aposSalvarFinanceiro(); }
                        });
                    } else {
                        mostrarAviso(mensagem);
                    }
                });
        });
        document.getElementById('form-evento').addEventListener('submit', function (evento) {
            evento.preventDefault();
            var id = document.getElementById('evento-id').value.trim();
            var data = document.getElementById('evento-data').value;
            if (!data) {
                mostrarAviso('Informe a data de previsão.');
                return;
            }
            var botao = document.getElementById('btn-salvar');
            botao.disabled = true;
            var corpoForm = new URLSearchParams({
                data_pagamento: data,
                descricao: document.getElementById('evento-descricao').value,
                valor: document.getElementById('evento-valor').value,
                valor_pago: document.getElementById('evento-valor-pago').value,
                status_pagamento: statusAtual(),
                data_previsao: document.getElementById('evento-data-pagamento').value,
                cc1: document.getElementById('evento-cc1').value,
                cc2: document.getElementById('evento-cc2').value,
                cc3: document.getElementById('evento-cc3').value
            });
            fetch(id ? urls.atualizar.replace('__ID__', encodeURIComponent(id)) : urls.criar, {
                method: id ? 'PUT' : 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': token },
                body: corpoForm
            }).then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                .then(function (resultado) {
                    var mensagem = (resultado.dados && resultado.dados.message) || (resultado.ok ? 'Evento salvo.' : 'Erro ao salvar o evento.');
                    if (resultado.ok) {
                        fecharForm();
                        pesquisar().then(function () {
                            mostrarAviso(mensagem);
                            if (window.aposSalvarFinanceiro) { window.aposSalvarFinanceiro(); }
                        });
                    } else {
                        mostrarAviso(mensagem);
                    }
                })
                .catch(function () { mostrarAviso('Erro ao salvar o evento.'); })
                .finally(function () { botao.disabled = false; });
        });

        var avisoProj = document.getElementById('aviso-proj');
        var corpoProj = document.getElementById('corpo-proj');
        var nomesMes = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

        function mostrarAvisoProj(mensagem) {
            avisoProj.textContent = mensagem || '';
            avisoProj.style.display = mensagem ? 'block' : 'none';
        }

        function mesDeslocado(base, deslocamento) {
            var data = new Date(base.getFullYear(), base.getMonth() + deslocamento, 1);
            return { ano: data.getFullYear(), mes: data.getMonth() + 1 };
        }

        function origemProjecao() {
            var escolha = document.querySelector('input[name="origem-proj"]:checked');
            return mesDeslocado(new Date(), escolha && escolha.value === 'anterior' ? -1 : 0);
        }

        function destinoProjecao() {
            var valor = document.getElementById('proj-destino').value;
            var partes = valor.match(/^(\d{4})-(\d{2})$/);
            return partes ? { ano: parseInt(partes[1], 10), mes: parseInt(partes[2], 10) } : null;
        }

        function isoNoDestino(dataBr, destino) {
            var iso = isoDeBr(dataBr);
            if (!iso || !destino) { return ''; }
            var diaOrigem = parseInt(iso.slice(8, 10), 10);
            var ultimo = new Date(destino.ano, destino.mes, 0).getDate();
            return destino.ano + '-' + pad(destino.mes) + '-' + pad(Math.min(diaOrigem, ultimo));
        }

        function limitesDestino(destino) {
            var ultimo = new Date(destino.ano, destino.mes, 0).getDate();
            return {
                min: destino.ano + '-' + pad(destino.mes) + '-01',
                max: destino.ano + '-' + pad(destino.mes) + '-' + pad(ultimo),
                ultimo: ultimo
            };
        }

        function htmlOpcoesCc(nivel, idPai, atual, vazio) {
            var html = '<option value="">' + escapar(vazio) + '</option>';
            centros.filter(function (item) {
                if (Number(item.nivel) !== nivel) { return false; }
                return String(item.id_pai || '') === String(idPai || '');
            }).forEach(function (item) {
                html += '<option value="' + item.id + '"' + (String(item.id) === String(atual || '') ? ' selected' : '') + '>' + escapar(item.nome_cc) + '</option>';
            });
            return html;
        }

        function atualizarDatasProjecao() {
            var destino = destinoProjecao();
            if (!destino) { return; }
            var limites = limitesDestino(destino);
            corpoProj.querySelectorAll('.data-destino').forEach(function (campo) {
                var dia = parseInt((campo.value || '').slice(8, 10), 10) || parseInt(isoDeBr(campo.closest('tr').getAttribute('data-data')).slice(8, 10), 10) || 1;
                campo.min = limites.min;
                campo.max = limites.max;
                campo.value = destino.ano + '-' + pad(destino.mes) + '-' + pad(Math.min(dia, limites.ultimo));
            });
        }

        function carregarProjecao() {
            var origem = origemProjecao();
            var ultimo = new Date(origem.ano, origem.mes, 0).getDate();
            var params = new URLSearchParams({
                ano: String(origem.ano),
                mes: String(origem.mes),
                periodo_inicio: origem.ano + '-' + pad(origem.mes) + '-01',
                periodo_fim: origem.ano + '-' + pad(origem.mes) + '-' + pad(ultimo),
                cc1: document.getElementById('proj-cc1').value,
                cc2: document.getElementById('proj-cc2').value,
                cc3: document.getElementById('proj-cc3').value
            });
            mostrarAvisoProj('');
            corpoProj.innerHTML = '<tr><td class="vazio" colspan="8">Carregando eventos...</td></tr>';
            document.getElementById('proj-todos').checked = false;
            fetch(urls.mes + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
                .then(function (resposta) { return resposta.json(); })
                .then(function (dados) {
                    var destino = destinoProjecao();
                    var registros = ((dados && dados.dados) || []).filter(function (item) {
                        return item.status_pagamento !== 'removido';
                    });
                    if (!registros.length) {
                        corpoProj.innerHTML = '<tr><td class="vazio" colspan="8">Nenhum evento encontrado com os filtros informados.</td></tr>';
                        return;
                    }
                    var limites = destino ? limitesDestino(destino) : { min: '', max: '' };
                    corpoProj.innerHTML = registros.map(function (item) {
                        var data = isoNoDestino(item.data_pagamento, destino);
                        var semCc2 = !item.cc2;
                        return '<tr data-id="' + escapar(item.id) + '" data-cc1="' + escapar(item.cc1 || '') + '" data-data="' + escapar(item.data_pagamento || '') + '">' +
                            '<td class="centro"><input type="checkbox" class="marcar-proj"></td>' +
                            '<td>' + escapar(item.data_pagamento || '') + '</td>' +
                            '<td><input type="date" class="data-destino" min="' + limites.min + '" max="' + limites.max + '" value="' + escapar(data) + '" required></td>' +
                            '<td>' + escapar(item.descricao || '') + '</td>' +
                            '<td>' + escapar(item.cc1_nome || '') + '</td>' +
                            '<td><div class="cc-linha"><select class="cc2-proj"' + (item.cc1 ? '' : ' disabled') + '>' + htmlOpcoesCc(2, item.cc1, item.cc2, 'Selecione...') + '</select>' +
                                '<button type="button" class="btn mini novo-cc" data-nivel="2"' + (item.cc1 ? '' : ' disabled') + ' title="Cadastrar CC2">+</button></div></td>' +
                            '<td><div class="cc-linha"><select class="cc3-proj"' + (semCc2 ? ' disabled' : '') + '>' + htmlOpcoesCc(3, item.cc2, item.cc3, 'Selecione...') + '</select>' +
                                '<button type="button" class="btn mini novo-cc" data-nivel="3"' + (semCc2 ? ' disabled' : '') + ' title="Cadastrar CC3">+</button></div></td>' +
                            '<td><input type="text" class="valor-proj" inputmode="decimal" maxlength="30" value="' + escapar(moedaDeNumero(item.valor)) + '"></td>' +
                        '</tr>';
                    }).join('');
                })
                .catch(function () {
                    corpoProj.innerHTML = '<tr><td class="vazio" colspan="8">Erro ao carregar os eventos.</td></tr>';
                });
        }

        function abrirProjecao() {
            var destino = mesDeslocado(new Date(), 1);
            document.getElementById('proj-destino').value = destino.ano + '-' + pad(destino.mes);
            document.querySelector('input[name="origem-proj"][value="atual"]').checked = true;
            cascata('proj-', {}, 'Todos');
            document.getElementById('cortina-projetar').classList.add('aberta');
            carregarProjecao();
        }

        function fecharProjecao() {
            document.getElementById('cortina-projetar').classList.remove('aberta');
        }

        document.getElementById('btn-projetar').addEventListener('click', abrirProjecao);
        document.getElementById('btn-cancelar-proj').addEventListener('click', fecharProjecao);
        document.getElementById('cortina-projetar').addEventListener('click', function (evento) {
            if (evento.target === this) { fecharProjecao(); }
        });
        document.getElementById('btn-filtrar-proj').addEventListener('click', carregarProjecao);
        document.querySelectorAll('input[name="origem-proj"]').forEach(function (radio) {
            radio.addEventListener('change', carregarProjecao);
        });
        document.getElementById('proj-destino').addEventListener('change', atualizarDatasProjecao);
        document.getElementById('proj-cc1').addEventListener('change', function () {
            cascata('proj-', { cc1: this.value }, 'Todos');
        });
        document.getElementById('proj-cc2').addEventListener('change', function () {
            opcoes(document.getElementById('proj-cc3'), 3, this.value, '', 'Todos');
            document.getElementById('proj-cc3').disabled = !this.value;
        });
        document.getElementById('proj-todos').addEventListener('change', function () {
            var marcado = this.checked;
            corpoProj.querySelectorAll('.marcar-proj').forEach(function (caixa) { caixa.checked = marcado; });
        });
        corpoProj.addEventListener('input', function (evento) {
            if (evento.target.classList.contains('valor-proj')) {
                evento.target.value = moedaMascara(evento.target.value);
            }
        });
        corpoProj.addEventListener('change', function (evento) {
            if (evento.target.classList.contains('cc2-proj')) {
                var linhaCc = evento.target.closest('tr');
                var cc3 = linhaCc.querySelector('.cc3-proj');
                cc3.innerHTML = htmlOpcoesCc(3, evento.target.value, '', 'Selecione...');
                cc3.disabled = !evento.target.value;
                linhaCc.querySelector('.novo-cc[data-nivel="3"]').disabled = !evento.target.value;
                return;
            }
            if (!evento.target.classList.contains('marcar-proj')) { return; }
            var caixas = corpoProj.querySelectorAll('.marcar-proj');
            var marcadas = corpoProj.querySelectorAll('.marcar-proj:checked');
            document.getElementById('proj-todos').checked = caixas.length > 0 && caixas.length === marcadas.length;
        });
        var linhaCcAtual = null;
        var destinoCc = 'linha';
        function nomeCentro(id) {
            var encontrado = centros.find(function (item) { return String(item.id) === String(id); });
            return encontrado ? encontrado.nome_cc : '';
        }
        function preencherSelectCcLinha(select, nivel, idPai, atual) {
            select.innerHTML = htmlOpcoesCc(nivel, idPai, atual, 'Selecione...');
            select.disabled = !idPai;
        }
        function abrirNovoCc(botao) {
            var nivel = parseInt(botao.getAttribute('data-nivel'), 10);
            var noEvento = botao.getAttribute('data-destino') === 'evento';
            var idPai = '';
            var nomePai = '';
            if (noEvento) {
                if (nivel === 2) {
                    idPai = document.getElementById('evento-cc1').value;
                    nomePai = idPai ? document.getElementById('evento-cc1').selectedOptions[0].text : '';
                } else if (nivel === 3) {
                    idPai = document.getElementById('evento-cc2').value;
                    nomePai = idPai ? document.getElementById('evento-cc2').selectedOptions[0].text : '';
                }
                if (nivel > 1 && !idPai) {
                    alert(nivel === 2 ? 'Selecione o CC1 antes de cadastrar o CC2.' : 'Selecione o CC2 antes de cadastrar o CC3.');
                    return;
                }
                linhaCcAtual = null;
                destinoCc = 'evento';
            } else {
                var linha = botao.closest('tr');
                idPai = nivel === 3 ? linha.querySelector('.cc2-proj').value : linha.getAttribute('data-cc1');
                if (!idPai) {
                    mostrarAvisoProj(nivel === 3 ? 'Selecione o CC2 antes de cadastrar o CC3.' : 'Este evento não tem CC1 para cadastrar o CC2.');
                    return;
                }
                linhaCcAtual = linha;
                destinoCc = 'linha';
                nomePai = nomeCentro(idPai);
            }
            document.getElementById('cc-nivel').value = String(nivel);
            document.getElementById('cc-pai').value = idPai;
            document.getElementById('cc-id').value = '';
            document.getElementById('cc-nivel-texto').value = 'CC' + nivel;
            document.getElementById('grupo-cc-pai').hidden = nivel === 1;
            document.getElementById('cc-pai-texto').value = nomePai;
            document.getElementById('cc-nome').value = '';
            document.getElementById('cc-status').textContent = '';
            document.getElementById('cc-sugestoes').innerHTML = '';
            document.getElementById('titulo-cc').textContent = 'Novo CC' + nivel;
            document.getElementById('cortina-cc').classList.add('aberta');
            document.getElementById('cc-nome').focus();
        }
        function fecharNovoCc() {
            document.getElementById('cortina-cc').classList.remove('aberta');
            linhaCcAtual = null;
        }
        function buscarCcPorNome() {
            var nome = document.getElementById('cc-nome').value.trim();
            var nivel = document.getElementById('cc-nivel').value;
            var idPai = document.getElementById('cc-pai').value;
            document.getElementById('cc-id').value = '';
            if (!nome) {
                document.getElementById('cc-sugestoes').innerHTML = '';
                document.getElementById('cc-status').textContent = '';
                return;
            }
            var params = new URLSearchParams({ nome_cc: nome, nivel: nivel, id_pai: idPai });
            fetch(urls.buscarCc + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
                .then(function (resposta) { return resposta.json(); })
                .then(function (dados) {
                    if (document.getElementById('cc-nome').value.trim() !== nome) { return; }
                    var lista = (dados && dados.lista) || [];
                    document.getElementById('cc-sugestoes').innerHTML = lista.map(function (item) {
                        return '<button type="button" data-id="' + item.id + '">' + escapar(item.nome_cc) + '</button>';
                    }).join('');
                    if (dados && dados.dados && dados.dados.id) {
                        document.getElementById('cc-id').value = dados.dados.id;
                        document.getElementById('cc-status').textContent = 'Este centro de custo já existe e será selecionado.';
                    } else {
                        document.getElementById('cc-status').textContent = '';
                    }
                });
        }
        function dadosCentroInformado() {
            var nivel = parseInt(document.getElementById('cc-nivel').value, 10);
            var pai = document.getElementById('cc-pai').value;
            return {
                nome_cc: document.getElementById('cc-nome').value.trim(),
                nivel: nivel,
                id_pai: nivel === 1 || !pai ? null : parseInt(pai, 10)
            };
        }
        function garantirCentro(item) {
            if (!item || !item.id) { return; }
            if (!centros.some(function (atual) { return String(atual.id) === String(item.id); })) {
                centros.push({
                    id: item.id,
                    nome_cc: item.nome_cc,
                    nivel: Number(item.nivel),
                    id_pai: item.id_pai == null || item.id_pai === '' ? null : Number(item.id_pai)
                });
            }
        }
        function atualizarListasCc() {
            cascata('filtro-', {
                cc1: document.getElementById('filtro-cc1').value,
                cc2: document.getElementById('filtro-cc2').value,
                cc3: document.getElementById('filtro-cc3').value
            }, 'Todos');
            if (document.getElementById('cortina-projetar').classList.contains('aberta')) {
                cascata('proj-', {
                    cc1: document.getElementById('proj-cc1').value,
                    cc2: document.getElementById('proj-cc2').value,
                    cc3: document.getElementById('proj-cc3').value
                }, 'Todos');
            }
        }
        function aplicarCentroNoEvento(item) {
            var cc1 = document.getElementById('evento-cc1').value;
            var cc2 = document.getElementById('evento-cc2').value;
            var cc3 = document.getElementById('evento-cc3').value;
            if (Number(item.nivel) === 1) {
                cascata('evento-', { cc1: item.id }, 'Selecione...');
            } else if (Number(item.nivel) === 2) {
                cascata('evento-', { cc1: item.id_pai, cc2: item.id, cc3: String(cc2) === String(item.id) ? cc3 : '' }, 'Selecione...');
            } else {
                cascata('evento-', { cc1: cc1, cc2: item.id_pai, cc3: item.id }, 'Selecione...');
            }
            corpoProj.querySelectorAll('tr[data-cc1]').forEach(function (linha) {
                if (Number(item.nivel) === 2 && String(linha.getAttribute('data-cc1')) === String(item.id_pai)) {
                    var select = linha.querySelector('.cc2-proj');
                    preencherSelectCcLinha(select, 2, item.id_pai, select.value);
                }
                if (Number(item.nivel) === 3) {
                    var sel2 = linha.querySelector('.cc2-proj');
                    if (sel2 && String(sel2.value) === String(item.id_pai)) {
                        var sel3 = linha.querySelector('.cc3-proj');
                        preencherSelectCcLinha(sel3, 3, item.id_pai, sel3.value);
                    }
                }
            });
        }
        function aplicarCentroCriado(item) {
            if (!item) { return; }
            garantirCentro(item);
            if (destinoCc === 'evento') {
                aplicarCentroNoEvento(item);
            } else {
                aplicarCentroNaLinha(item);
            }
            atualizarListasCc();
        }
        function aplicarCentroNaLinha(item) {
            if (!linhaCcAtual || !item) { return; }
            if (Number(item.nivel) === 2) {
                var anterior = linhaCcAtual.querySelector('.cc2-proj').value;
                corpoProj.querySelectorAll('tr').forEach(function (linha) {
                    if (String(linha.getAttribute('data-cc1')) !== String(item.id_pai)) { return; }
                    var select = linha.querySelector('.cc2-proj');
                    var atual = linha === linhaCcAtual ? item.id : select.value;
                    preencherSelectCcLinha(select, 2, item.id_pai, atual);
                });
                if (String(anterior) !== String(item.id)) {
                    linhaCcAtual.querySelector('.cc3-proj').innerHTML = htmlOpcoesCc(3, item.id, '', 'Selecione...');
                    linhaCcAtual.querySelector('.cc3-proj').disabled = false;
                    linhaCcAtual.querySelector('.novo-cc[data-nivel="3"]').disabled = false;
                }
            } else {
                preencherSelectCcLinha(linhaCcAtual.querySelector('.cc3-proj'), 3, item.id_pai, item.id);
                linhaCcAtual.querySelector('.novo-cc[data-nivel="3"]').disabled = false;
            }
        }
        corpoProj.addEventListener('click', function (evento) {
            var botao = evento.target.closest('.novo-cc');
            if (botao) { abrirNovoCc(botao); }
        });
        document.getElementById('btn-cancelar-cc').addEventListener('click', fecharNovoCc);
        document.getElementById('cortina-cc').addEventListener('click', function (evento) {
            if (evento.target === this) { fecharNovoCc(); }
        });
        document.getElementById('cc-nome').addEventListener('input', buscarCcPorNome);
        document.getElementById('cc-sugestoes').addEventListener('click', function (evento) {
            var botao = evento.target.closest('button');
            if (!botao) { return; }
            document.getElementById('cc-nome').value = botao.textContent;
            document.getElementById('cc-id').value = botao.getAttribute('data-id');
            document.getElementById('cc-status').textContent = 'Este centro de custo já existe e será selecionado.';
        });
        document.getElementById('form-cc').addEventListener('submit', function (evento) {
            evento.preventDefault();
            var informado = dadosCentroInformado();
            var idExistente = document.getElementById('cc-id').value;
            if (idExistente) {
                informado.id = parseInt(idExistente, 10);
                aplicarCentroCriado(informado);
                fecharNovoCc();
                return;
            }
            var botao = document.getElementById('btn-salvar-cc');
            botao.disabled = true;
            fetch(urls.salvarCc, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(informado)
            }).then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                .then(function (resultado) {
                    if (!resultado.ok) {
                        document.getElementById('cc-status').textContent = (resultado.dados && resultado.dados.message) || 'Erro ao cadastrar o centro de custo.';
                        return;
                    }
                    aplicarCentroCriado(resultado.dados.dados);
                    fecharNovoCc();
                })
                .catch(function () { document.getElementById('cc-status').textContent = 'Erro ao cadastrar o centro de custo.'; })
                .finally(function () { botao.disabled = false; });
        });
        document.getElementById('form-projetar').addEventListener('submit', function (evento) {
            evento.preventDefault();
            var destino = destinoProjecao();
            var origem = origemProjecao();
            if (!destino) {
                mostrarAvisoProj('Selecione o mês de destino.');
                return;
            }
            if (origem.ano === destino.ano && origem.mes === destino.mes) {
                mostrarAvisoProj('Selecione um mês de destino diferente do mês dos eventos.');
                return;
            }
            var eventos = [];
            corpoProj.querySelectorAll('tr[data-id]').forEach(function (linha) {
                if (!linha.querySelector('.marcar-proj').checked) { return; }
                eventos.push({
                    id: parseInt(linha.getAttribute('data-id'), 10),
                    data: linha.querySelector('.data-destino').value,
                    cc2: linha.querySelector('.cc2-proj').value,
                    cc3: linha.querySelector('.cc3-proj').value,
                    valor: linha.querySelector('.valor-proj').value
                });
            });
            if (!eventos.length) {
                mostrarAvisoProj('Selecione ao menos um evento.');
                return;
            }
            var rotulo = nomesMes[destino.mes] + '/' + destino.ano;
            if (!confirm('Lançar ' + eventos.length + ' evento(s) em ' + rotulo + ' com valor pago 0?')) { return; }
            var botao = document.getElementById('btn-salvar-proj');
            botao.disabled = true;
            fetch(urls.projetar, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({
                    ano_origem: origem.ano,
                    mes_origem: origem.mes,
                    ano_destino: destino.ano,
                    mes_destino: destino.mes,
                    eventos: eventos
                })
            }).then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                .then(function (resultado) {
                    var mensagem = (resultado.dados && resultado.dados.message) || (resultado.ok ? 'Eventos lançados.' : 'Erro ao lançar os eventos.');
                    if (!resultado.ok) {
                        mostrarAvisoProj(mensagem);
                        return;
                    }
                    fecharProjecao();
                    var ultimo = new Date(destino.ano, destino.mes, 0).getDate();
                    document.getElementById('filtro-inicio').value = destino.ano + '-' + pad(destino.mes) + '-01';
                    document.getElementById('filtro-fim').value = destino.ano + '-' + pad(destino.mes) + '-' + pad(ultimo);
                    pesquisar().then(function () { mostrarAviso(mensagem); });
                })
                .catch(function () { mostrarAvisoProj('Erro ao lançar os eventos.'); })
                .finally(function () { botao.disabled = false; });
        });

        window.pesquisar = pesquisar;
        window.abrirForm = abrirForm;
        window.cascata = cascata;
        window.statusAtual = statusAtual;
        window.abrirProgresso = abrirProgresso;
        window.urlsFinanceiro = urls;
        window.tokenCsrf = token;

        function aplicarFiltroDaUrl() {
            var params = new URLSearchParams(window.location.search);
            var inicio = params.get('inicio') || '';
            var fim = params.get('fim') || '';
            var soma = params.get('soma') || '';
            var aba = params.get('aba') || '';
            if (/^\d{4}-\d{2}-\d{2}$/.test(inicio)) {
                document.getElementById('filtro-inicio').value = inicio;
            }
            if (/^\d{4}-\d{2}-\d{2}$/.test(fim)) {
                document.getElementById('filtro-fim').value = fim;
            }
            if (soma === 'previsto' || soma === 'pago') {
                document.getElementById('filtro-soma').value = soma;
            }
            if (aba === 'recibo') {
                mostrarPrincipal('recibo');
            } else if (aba === 'detalhamento' || aba === 'resumo' || aba === 'dashboard') {
                mostrarAba(aba);
            }
        }

        limparFiltros();
        aplicarFiltroDaUrl();
        pesquisar();
    </script>
    <script>
        window.routePrevCustoMesHome = @json(route('site.financeiro.mes'));
        window.centrosCustoTransportesHome = @json($centros);
    </script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
    <script src="{{ asset('js/financeiro-dashboard.js') }}"></script>
    @include('site.partials.carta-script')
</body>
</html>
