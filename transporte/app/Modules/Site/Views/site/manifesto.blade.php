<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Manifesto — KSI Transporte</title>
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
        .topo-interno, .bloco { max-width: 1400px; margin: 0 auto; padding: 16px; }
        .topo-interno { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        h1 { margin: 0; font-size: 28px; }
        .olho { margin: 4px 0 0; color: var(--muted); }
        .btn { border: 0; border-radius: 999px; background: var(--orange); color: #fff; font: inherit; font-weight: 700; padding: 10px 16px; cursor: pointer; }
        .btn.verde { background: #2e8b57; }
        .btn.azul { background: #1d6fe8; }
        .btn.claro { background: transparent; border: 2px solid rgba(255,255,255,.35); }
        .btn:disabled { opacity: .7; cursor: wait; }
        .barra { display: flex; justify-content: flex-start; margin-bottom: 14px; }
        .btn.icone { width: 36px; height: 36px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
        .btn.icone svg { width: 18px; height: 18px; display: block; }
        .btn.perigo { background: #a32020; }
        .acoes { display: flex; align-items: center; gap: 8px; }
        .acoes-direita { justify-content: flex-end; }
        .acoes-direita .excluir { margin-left: 18px; }
        .direita { text-align: right; }
        .selo-avaria { display: inline-block; margin-left: 6px; padding: 1px 8px; border-radius: 999px; background: #a32020; font-size: 12px; font-weight: 700; }
        .bloco-edicao { border: 1px solid var(--line); border-radius: 12px; padding: 12px; margin-bottom: 12px; }
        .bloco-edicao h3 { margin: 0 0 10px; font-size: 18px; }
        .foto-grade { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .foto-slot { border: 1px solid var(--line); border-radius: 12px; padding: 8px; display: flex; flex-direction: column; gap: 8px; }
        .foto-previa { width: 100%; height: 88px; object-fit: cover; border-radius: 8px; background: #071a4a; }
        .marca-avaria { display: flex; align-items: center; gap: 6px; font-weight: 700; }
        .marca-avaria input { width: auto; }
        .campo { display: flex; flex-direction: column; gap: 4px; }
        .grade { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        label { font-weight: 700; font-size: 14px; }
        input, select, textarea { width: 100%; border: 1px solid var(--line); border-radius: 10px; background: #071a4a; color: #fff; font: inherit; padding: 10px 12px; }
        textarea { min-height: 72px; resize: vertical; }
        .aviso { display: none; margin: 0 0 12px; padding: 10px 12px; border-radius: 10px; background: rgba(242,101,34,.18); font-weight: 700; }
        .cortina { position: fixed; inset: 0; background: rgba(0,0,0,.55); display: none; align-items: center; justify-content: center; padding: 16px; z-index: 30; }
        .cortina.aberta { display: flex; }
        .cortina.frente { z-index: 50; }
        .caixa { width: min(640px, 100%); max-height: 92vh; overflow: auto; background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 18px; }
        .caixa h2 { margin: 0 0 14px; font-size: 22px; }
        .cc-linha { display: flex; gap: 6px; align-items: center; }
        .cc-linha input, .cc-linha select { flex: 1; min-width: 0; }
        .cte-lista { display: flex; flex-direction: column; gap: 8px; }
        .cte-acoes { display: flex; gap: 6px; flex: 0 0 auto; }
        .cte-acoes label.btn { position: relative; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; white-space: nowrap; }
        .entrada-cte { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; font-size: 16px; cursor: pointer; }
        #leitura-cte { margin: 6px 0 0; min-height: 1.2em; }
        .btn.mini { padding: 8px 12px; border-radius: 10px; line-height: 1; }
        .sugestoes { margin-top: 6px; max-height: 140px; overflow: auto; }
        .sugestoes button { display: block; width: 100%; text-align: left; background: transparent; color: #fff; border: 0; border-bottom: 1px solid var(--line); padding: 8px; cursor: pointer; font: inherit; }
        .rodape-form { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
        .largo { grid-column: 1 / -1; }
        .abas { display: flex; align-items: flex-end; gap: 6px; margin: 0 0 0 14px; }
        .aba { position: relative; top: 1px; border: 1px solid var(--line); border-bottom: 0; border-radius: 12px 12px 0 0; background: #0a1c46; color: var(--muted); font: inherit; font-weight: 700; padding: 10px 22px; cursor: pointer; }
        .aba.ativa { background: var(--card); color: #fff; border-color: var(--orange); border-bottom: 1px solid var(--card); z-index: 1; }
        .tabela-wrap { overflow: auto; border: 1px solid var(--orange); border-radius: 0 12px 12px 12px; background: var(--card); }
        table { width: 100%; border-collapse: collapse; min-width: 760px; }
        th, td { padding: 10px 12px; border-bottom: 1px solid var(--line); text-align: left; }
        th { color: var(--muted); font-size: 13px; }
        .vazio { padding: 24px; text-align: center; color: var(--muted); }
        .painel { display: none; }
        .painel.visivel { display: block; }
        .cte-celula { display: flex; align-items: center; gap: 8px; }
        .expandir { width: 28px; height: 28px; flex: 0 0 28px; border-radius: 8px; border: 1px solid var(--line); background: transparent; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        tr.filho td { background: rgba(0,0,0,.18); }
        .resumo { color: var(--muted); font-weight: 700; }
        .barra { align-items: flex-end; gap: 12px; flex-wrap: wrap; }
        .busca { display: flex; flex: 1; flex-wrap: wrap; align-items: flex-end; gap: 10px; }
        .busca .campo { min-width: 180px; }
        [hidden] { display: none !important; }
        .prog-meta { margin: 0 0 6px; }
        .prog-trilha { height: 22px; border-radius: 999px; background: rgba(255,255,255,.12); overflow: hidden; margin: 12px 0; }
        .prog-barra { height: 100%; width: 0; background: #1d6fe8; color: #fff; font-weight: 700; font-size: 12px; display: flex; align-items: center; justify-content: flex-end; padding-right: 8px; }
        .prog-barra.ok { background: #2e8b57; }
        .prog-barra.erro { background: #d9534f; }
        .prog-tempos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; text-align: center; margin: 0; }
        .prog-tempos small { display: block; color: var(--muted); font-weight: 600; }
        .prog-status { text-align: center; color: var(--muted); margin: 10px 0 0; }
        @media (max-width: 760px) {
            .casca { flex-direction: column; }
            .menu-lateral { width: auto; flex-basis: auto; flex-direction: row; flex-wrap: wrap; border-right: 0; border-bottom: 3px solid var(--orange); }
            .grade { grid-template-columns: 1fr; }
            .cte-linha { flex-wrap: wrap; }
            .cte-linha > input { flex: 1 1 100%; }
            .cte-acoes { width: 100%; }
            .cte-acoes .btn { flex: 1; min-height: 44px; }
            .foto-grade { grid-template-columns: 1fr; }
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
                        <h1>Manifesto</h1>
                        <p class="olho">Manifesto do motorista, com transportadora, CT-e, data e horário</p>
                    </div>
                    <form method="post" action="{{ route('site.acesso.sair') }}">
                        @csrf
                        <button class="btn" type="submit">Sair</button>
                    </form>
                </div>
            </header>
            <main class="bloco">
                <p class="aviso" id="aviso-manifesto"></p>
                <div class="barra">
                    <button class="btn" type="button" id="abrir-manifesto">Adicionar manifesto</button>
                    <form class="busca" id="form-busca" autocomplete="off">
                        <div class="campo">
                            <label for="busca-cte">CT-e</label>
                            <input id="busca-cte" maxlength="40" placeholder="Número do CT-e">
                        </div>
                        <div class="campo">
                            <label for="busca-data">Data de criação</label>
                            <input type="date" id="busca-data">
                        </div>
                        <button class="btn claro" type="button" id="limpar-busca">Limpar</button>
                        <button class="btn verde" type="button" id="exportar-manifesto">Excel</button>
                    </form>
                </div>
                <div class="abas" role="tablist">
                    <button type="button" class="aba ativa" id="aba-pendentes" role="tab" aria-selected="true">Pendentes</button>
                    <button type="button" class="aba" id="aba-concluidos" role="tab" aria-selected="false">Concluídos</button>
                </div>
                <div class="painel visivel" id="painel-pendentes">
                    <div class="tabela-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th class="centro">Concluir</th>
                                    <th>ID</th>
                                    <th>Criação</th>
                                    <th>Motorista</th>
                                    <th>Transportadora</th>
                                    <th>CT-e</th>
                                    <th class="direita"></th>
                                </tr>
                            </thead>
                            <tbody id="corpo-pendentes"></tbody>
                        </table>
                    </div>
                </div>
                <div class="painel" id="painel-concluidos">
                    <div class="tabela-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th class="centro"></th>
                                    <th>ID</th>
                                    <th>Criação</th>
                                    <th>Motorista</th>
                                    <th>Transportadora</th>
                                    <th>CT-e</th>
                                    <th>Conclusão</th>
                                    <th class="direita"></th>
                                </tr>
                            </thead>
                            <tbody id="corpo-concluidos"></tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <div class="cortina" id="cortina-manifesto">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-manifesto">
            <h2 id="titulo-manifesto">Adicionar manifesto</h2>
            <p class="aviso" id="aviso-popup"></p>
            <form id="form-manifesto" autocomplete="off">
                <div class="grade">
                    <div class="campo">
                        <label for="manifesto-data">Data e horário de criação</label>
                        <input type="datetime-local" id="manifesto-data" required>
                    </div>
                    <div class="campo largo">
                        <label for="manifesto-motorista">Motorista</label>
                        <div class="cc-linha">
                            <select id="manifesto-motorista" required>
                                <option value="">Selecione</option>
                                @foreach($motoristas as $motorista)
                                    <option value="{{ $motorista['id'] }}">{{ $motorista['nome'] }}</option>
                                @endforeach
                            </select>
                            <button class="btn mini" type="button" id="novo-motorista" title="Cadastrar motorista">+</button>
                        </div>
                    </div>
                    <div class="campo">
                        <label for="manifesto-transportadora">Transportadora</label>
                        <select id="manifesto-transportadora" required>
                            <option value="">Selecione</option>
                            @foreach($transportadoras as $transportadora)
                                <option value="{{ $transportadora }}">{{ $transportadora }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="campo largo">
                        <label>Número do CT-e</label>
                        <div class="cte-lista" id="lista-cte">
                            <div class="cc-linha cte-linha">
                                <input class="cte-numero" maxlength="40" inputmode="numeric" placeholder="Número do CT-e" required>
                                <div class="cte-acoes">
                                    <label class="btn mini claro">Tirar foto<input class="entrada-cte" type="file" accept="image/*" capture="environment"></label>
                                    <label class="btn mini claro">Arquivo<input class="entrada-cte" type="file" accept="image/*"></label>
                                    <button class="btn mini" type="button" id="adicionar-cte" title="Adicionar outro CT-e">+</button>
                                </div>
                            </div>
                        </div>
                        <p class="olho" id="leitura-cte">No celular, tire a foto do número ou abra uma imagem. O CT-e lido é gravado no manifesto.</p>
                    </div>
                </div>
                <div class="rodape-form">
                    <button class="btn claro" type="button" id="fechar-manifesto">Fechar</button>
                    <button class="btn" type="submit" id="btn-adicionar">Salvar</button>
                </div>
            </form>
        </div>
    </div>
    <div class="cortina" id="cortina-conclusao">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-conclusao">
            <h2 id="titulo-conclusao">Concluir entrega</h2>
            <p class="aviso" id="aviso-conclusao"></p>
            <p class="olho" id="conclusao-escopo"></p>
            <form id="form-conclusao" autocomplete="off">
                <div class="campo">
                    <label for="conclusao-data">Data e horário da conclusão</label>
                    <input type="datetime-local" id="conclusao-data" required>
                </div>
                <div class="rodape-form">
                    <button class="btn claro" type="button" id="fechar-conclusao">Cancelar</button>
                    <button class="btn azul" type="submit" id="salvar-conclusao">Concluir</button>
                </div>
            </form>
        </div>
    </div>
    <div class="cortina" id="cortina-editar">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-editar">
            <h2 id="titulo-editar">Editar manifesto</h2>
            <p class="aviso" id="aviso-editar"></p>
            <form id="form-editar" autocomplete="off">
                <div id="blocos-editar"></div>
                <div class="rodape-form">
                    <button class="btn claro" type="button" id="fechar-editar">Cancelar</button>
                    <button class="btn" type="submit" id="salvar-editar">Salvar</button>
                </div>
            </form>
        </div>
    </div>
    <div class="cortina" id="cortina-excluir">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-excluir">
            <h2 id="titulo-excluir">Excluir</h2>
            <p id="texto-excluir"></p>
            <p class="aviso" id="aviso-excluir"></p>
            <div class="rodape-form">
                <button class="btn claro" type="button" id="fechar-excluir">Cancelar</button>
                <button class="btn perigo" type="button" id="confirmar-excluir">Excluir</button>
            </div>
        </div>
    </div>
    <div class="cortina frente" id="cortina-progresso">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="prog-titulo">
            <h2 id="prog-titulo">Gerar Excel dos manifestos</h2>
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
                <button type="button" class="btn verde" id="btn-prog-exportar">Exportar</button>
            </div>
        </div>
    </div>
    <div class="cortina frente" id="cortina-motorista">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-motorista">
            <h2 id="titulo-motorista">Novo motorista</h2>
            <p class="aviso" id="aviso-motorista"></p>
            <form id="form-motorista" autocomplete="off">
                <div class="campo">
                    <label for="motorista-nome">Nome do motorista</label>
                    <input id="motorista-nome" maxlength="160" required>
                    <p class="olho" id="motorista-status"></p>
                    <div class="sugestoes" id="motorista-sugestoes"></div>
                </div>
                <div class="rodape-form">
                    <button class="btn claro" type="button" id="fechar-motorista">Cancelar</button>
                    <button class="btn verde" type="submit" id="salvar-motorista">Salvar</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        (function () {
            var token = document.querySelector('meta[name="csrf-token"]').content;
            var pendentes = @json($pendentes);
            var concluidos = @json($concluidos);
            var cortina = document.getElementById('cortina-manifesto');
            var motorista = document.getElementById('manifesto-motorista');
            var aviso = document.getElementById('aviso-manifesto');
            var avisoPopup = document.getElementById('aviso-popup');

            function mostrarAviso(elemento, mensagem) {
                elemento.textContent = mensagem || '';
                elemento.style.display = mensagem ? 'block' : 'none';
            }
            function escapar(texto) {
                return String(texto == null ? '' : texto).replace(/[&<>"']/g, function (letra) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[letra];
                });
            }
            function dataHoraLocal() {
                var data = new Date();
                data.setMinutes(data.getMinutes() - data.getTimezoneOffset());
                return data.toISOString().slice(0, 16);
            }
            var abertos = {};
            function agrupar(lista) {
                var grupos = [];
                var mapa = {};
                lista.forEach(function (item) {
                    var chave = item.grupo || ('unico-' + item.id);
                    if (!mapa[chave]) {
                        mapa[chave] = { chave: chave, itens: [] };
                        grupos.push(mapa[chave]);
                    }
                    mapa[chave].itens.push(item);
                });
                grupos.forEach(function (grupo) {
                    grupo.itens.sort(function (a, b) { return a.id - b.id; });
                });
                return grupos;
            }
            var podeExcluir = @json($podeExcluir);
            function botaoExcluir(tipo, valor, rotulo) {
                if (!podeExcluir) return '';
                var titulo = tipo === 'manifesto' ? 'Excluir manifesto' : 'Excluir CT-e';
                return '<button type="button" class="btn perigo mini excluir" data-tipo="' + tipo + '" data-valor="' + escapar(valor) + '" data-rotulo="' + escapar(rotulo) + '" title="' + titulo + '" aria-label="' + titulo + '">Excluir</button>';
            }
            function totalDoManifesto(numero) {
                return pendentes.concat(concluidos).filter(function (item) {
                    return Number(item.numero) === Number(numero);
                }).length;
            }
            function botaoConcluir(ids) {
                var titulo = ids.length > 1 ? 'Concluir todos' : 'Concluir';
                return '<button type="button" class="btn azul mini concluir" data-ids="' + ids.join(',') + '">' + titulo + '</button>';
            }
            function botaoEditar(ids) {
                return '<button type="button" class="btn claro mini editar" data-ids="' + ids.join(',') + '">Editar</button>';
            }
            function marcaAvaria(item) {
                return item.avaria ? '<span class="selo-avaria">Avaria</span>' : '';
            }
            function celulaEsquerda(conteudo) {
                return '<td class="centro">' + (conteudo || '') + '</td>';
            }
            function celulaDireita(ids, exclusao) {
                return '<td class="direita"><div class="acoes acoes-direita">' + botaoEditar(ids) + (exclusao || '') + '</div></td>';
            }
            function linha(item, pendente, filha) {
                var total = totalDoManifesto(item.numero);
                var exclusao = filha
                    ? botaoExcluir('cte', item.id, item.numero_cte)
                    : botaoExcluir('manifesto', item.numero, item.numero) + (total > 1 ? botaoExcluir('cte', item.id, item.numero_cte) : '');
                var conclusao = pendente ? '' : '<td>' + escapar(item.data_conclusao) + '</td>';
                return '<tr class="' + (filha ? 'filho' : '') + '" data-id="' + item.id + '">' + celulaEsquerda(pendente ? botaoConcluir([item.id]) : '') + '<td>' + escapar(item.numero) + '</td><td>' + escapar(item.data) + '</td><td>' + escapar(item.motorista) + '</td><td>' + escapar(item.transportadora) + '</td><td>' + escapar(item.numero_cte) + marcaAvaria(item) + '</td>' + conclusao + celulaDireita([item.id], exclusao) + '</tr>';
            }
            function linhaGrupo(grupo, pendente, aberto) {
                var primeiro = grupo.itens[0];
                var ids = grupo.itens.map(function (item) { return item.id; });
                var conclusoes = grupo.itens.map(function (item) { return item.data_conclusao; });
                var mesma = conclusoes.every(function (data) { return data === conclusoes[0]; });
                var conclusao = pendente ? '' : '<td>' + escapar(mesma ? conclusoes[0] : '') + '</td>';
                var avaria = grupo.itens.some(function (item) { return item.avaria; });
                return '<tr data-grupo="' + escapar(grupo.chave) + '">' + celulaEsquerda(pendente ? botaoConcluir(ids) : '') + '<td>' + escapar(primeiro.numero) + '</td><td><div class="cte-celula"><button type="button" class="expandir" data-grupo="' + escapar(grupo.chave) + '" aria-expanded="' + (aberto ? 'true' : 'false') + '" title="' + (aberto ? 'Ocultar CT-e' : 'Mostrar CT-e') + '">' + (aberto ? '▾' : '▸') + '</button><span>' + escapar(primeiro.data) + '</span></div></td><td>' + escapar(primeiro.motorista) + '</td><td>' + escapar(primeiro.transportadora) + '</td><td class="resumo">' + grupo.itens.length + ' CT-e' + (avaria ? '<span class="selo-avaria">Avaria</span>' : '') + '</td>' + conclusao + celulaDireita(ids, botaoExcluir('manifesto', primeiro.numero, primeiro.numero)) + '</tr>';
            }
            function desenhar(corpo, lista, pendente, vazio, colunas) {
                var grupos = agrupar(lista);
                document.getElementById(corpo).innerHTML = grupos.length
                    ? grupos.map(function (grupo) {
                        if (grupo.itens.length < 2) return linha(grupo.itens[0], pendente, false);
                        var aberto = !!abertos[grupo.chave];
                        var filhos = aberto ? grupo.itens.map(function (item) { return linha(item, pendente, true); }).join('') : '';
                        return linhaGrupo(grupo, pendente, aberto) + filhos;
                    }).join('')
                    : '<tr><td class="vazio" colspan="' + colunas + '">' + vazio + '</td></tr>';
            }
            function filtrar(lista) {
                var cte = document.getElementById('busca-cte').value.trim().toLocaleLowerCase('pt-BR');
                var data = document.getElementById('busca-data').value;
                return lista.filter(function (item) {
                    var numero = String(item.numero_cte || '').toLocaleLowerCase('pt-BR');
                    if (cte && numero.indexOf(cte) === -1) return false;
                    if (data && String(item.ordem || '').slice(0, 10) !== data) return false;
                    return true;
                });
            }
            function pesquisaAtiva() {
                return document.getElementById('busca-cte').value.trim() !== '' || document.getElementById('busca-data').value !== '';
            }
            function renderizar() {
                var vazia = pesquisaAtiva() ? 'Nenhum manifesto encontrado para esta pesquisa.' : '';
                desenhar('corpo-pendentes', filtrar(pendentes), true, vazia || 'Nenhum manifesto pendente de entrega.', 7);
                desenhar('corpo-concluidos', filtrar(concluidos), false, vazia || 'Nenhum manifesto concluído.', 8);
            }
            var conclusaoIds = [];
            function abrirPopup() {
                document.getElementById('manifesto-data').value = dataHoraLocal();
                mostrarAviso(avisoPopup, '');
                cortina.classList.add('aberta');
            }
            function abrirConclusao(ids) {
                conclusaoIds = ids.filter(function (id) { return id; });
                document.getElementById('titulo-conclusao').textContent = conclusaoIds.length > 1 ? 'Concluir todas as entregas' : 'Concluir entrega';
                document.getElementById('conclusao-escopo').textContent = conclusaoIds.length > 1 ? 'A data e o horário valem para os ' + conclusaoIds.length + ' CT-e deste manifesto.' : '';
                document.getElementById('conclusao-data').value = dataHoraLocal();
                mostrarAviso(document.getElementById('aviso-conclusao'), '');
                document.getElementById('cortina-conclusao').classList.add('aberta');
                document.getElementById('conclusao-data').focus();
            }
            function fecharConclusao() {
                conclusaoIds = [];
                document.getElementById('cortina-conclusao').classList.remove('aberta');
            }
            function fecharPopup() {
                cortina.classList.remove('aberta');
                mostrarAviso(avisoPopup, '');
            }
            function numerosCte() {
                return Array.prototype.map.call(document.querySelectorAll('.cte-numero'), function (campo) {
                    return campo.value.trim();
                }).filter(function (numero, indice, lista) {
                    return numero !== '' && lista.indexOf(numero) === indice;
                });
            }
            function limparCtes() {
                var lista = document.getElementById('lista-cte');
                lista.querySelectorAll('.cte-linha').forEach(function (linha, indice) {
                    if (indice === 0) {
                        linha.querySelector('.cte-numero').value = '';
                    } else {
                        linha.remove();
                    }
                });
                leituraCte.textContent = 'No celular, tire a foto do número ou abra uma imagem. O CT-e lido é gravado no manifesto.';
            }
            var leituraCte = document.getElementById('leitura-cte');
            var linhaFotoCte = null;
            var lendoFotoCte = false;
            var leitorCte = null;
            function numeroDaChaveCte(chave) {
                if (!/^\d{44}$/.test(chave) || chave.slice(20, 22) !== '57') return '';
                var soma = 0;
                var peso = 2;
                var indice;
                for (indice = 42; indice >= 0; indice--) {
                    soma += Number(chave.charAt(indice)) * peso;
                    peso = peso === 9 ? 2 : peso + 1;
                }
                var resto = soma % 11;
                var digito = resto === 0 || resto === 1 ? 0 : 11 - resto;
                if (digito !== Number(chave.charAt(43))) return '';
                var numero = String(parseInt(chave.slice(25, 34), 10));
                return numero && numero !== '0' ? numero : '';
            }
            function extrairNumeroCte(texto) {
                var fonte = String(texto || '');
                var digitos = fonte.replace(/\D/g, '');
                var inicio;
                for (inicio = 0; inicio + 44 <= digitos.length; inicio++) {
                    var numeroChave = numeroDaChaveCte(digitos.slice(inicio, inicio + 44));
                    if (numeroChave) return numeroChave;
                }
                var normal = fonte.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase();
                var rotulo = /(?:NUMERO|NUMER0|NLMERO|NRO|CT-?E|N[º°O]\.?|NO\.?)\s*[:.\-]?\s*([0-9OQILSBZ.\s\-]{1,18})/g;
                var encontrado;
                while ((encontrado = rotulo.exec(normal))) {
                    var bruto = encontrado[1]
                        .replace(/[OQ]/g, '0')
                        .replace(/[IL|]/g, '1')
                        .replace(/S/g, '5')
                        .replace(/B/g, '8')
                        .replace(/Z/g, '2')
                        .replace(/\D/g, '')
                        .replace(/^0+/, '');
                    if (bruto.length >= 1 && bruto.length <= 9 && bruto !== '0') return bruto;
                }
                var grupos = (normal.match(/\d+/g) || []).map(function (item) {
                    return item.replace(/^0+/, '');
                }).filter(function (item) {
                    return item.length >= 4 && item.length <= 9;
                });
                var unicos = grupos.filter(function (item, indice) { return grupos.indexOf(item) === indice; });
                return unicos.length === 1 ? unicos[0] : '';
            }
            function telaDaImagem(origem, largura, altura) {
                var limite = 2000;
                var escala = Math.min(1, limite / Math.max(largura, altura));
                var tela = document.createElement('canvas');
                tela.width = Math.max(1, Math.round(largura * escala));
                tela.height = Math.max(1, Math.round(altura * escala));
                tela.getContext('2d').drawImage(origem, 0, 0, tela.width, tela.height);
                return tela;
            }
            function prepararFotoCte(arquivo) {
                if (window.createImageBitmap) {
                    return createImageBitmap(arquivo).then(function (bitmap) {
                        var tela = telaDaImagem(bitmap, bitmap.width, bitmap.height);
                        if (bitmap.close) bitmap.close();
                        return tela;
                    }).catch(function () { return prepararFotoPorImagem(arquivo); });
                }
                return prepararFotoPorImagem(arquivo);
            }
            function prepararFotoPorImagem(arquivo) {
                return new Promise(function (resolve, reject) {
                    var url = URL.createObjectURL(arquivo);
                    var imagem = new Image();
                    imagem.onload = function () {
                        URL.revokeObjectURL(url);
                        resolve(telaDaImagem(imagem, imagem.naturalWidth, imagem.naturalHeight));
                    };
                    imagem.onerror = function () {
                        URL.revokeObjectURL(url);
                        reject(new Error('imagem'));
                    };
                    imagem.src = url;
                });
            }
            function lerCodigoCte(tela) {
                if (!('BarcodeDetector' in window)) return Promise.resolve('');
                var detector;
                try {
                    detector = new BarcodeDetector({ formats: ['code_128', 'code_39', 'itf', 'qr_code', 'pdf417', 'ean_13'] });
                } catch (erro) {
                    return Promise.resolve('');
                }
                return detector.detect(tela).then(function (codigos) {
                    var indice;
                    for (indice = 0; indice < codigos.length; indice++) {
                        var valor = String(codigos[indice].rawValue || '');
                        var pelaChave = extrairNumeroCte(valor);
                        if (pelaChave) return pelaChave;
                        var curto = valor.replace(/\D/g, '').replace(/^0+/, '');
                        if (curto.length >= 3 && curto.length <= 9 && curto === valor.replace(/\D/g, '').replace(/^0+/, '')) return curto;
                    }
                    return '';
                }).catch(function () { return ''; });
            }
            function obterLeitorCte() {
                if (leitorCte) return leitorCte;
                leitorCte = new Promise(function (resolve, reject) {
                    if (window.Tesseract) {
                        resolve(window.Tesseract);
                        return;
                    }
                    var script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
                    script.onload = function () { resolve(window.Tesseract); };
                    script.onerror = function () { leitorCte = null; reject(new Error('sem-leitor')); };
                    document.head.appendChild(script);
                }).then(function (Tesseract) {
                    return Tesseract.createWorker('eng');
                }).catch(function (erro) {
                    leitorCte = null;
                    throw erro;
                });
                return leitorCte;
            }
            function lerTextoCte(tela, somenteNumero) {
                return obterLeitorCte().then(function (leitor) {
                    var ajuste = somenteNumero
                        ? { tessedit_char_whitelist: '0123456789', tessedit_pageseg_mode: '7' }
                        : { tessedit_char_whitelist: '', tessedit_pageseg_mode: '3' };
                    var aplicar = typeof leitor.setParameters === 'function' ? leitor.setParameters(ajuste) : Promise.resolve();
                    return aplicar.then(function () {
                        return leitor.recognize(tela);
                    }).then(function (resultado) {
                        return (resultado && resultado.data && resultado.data.text) || '';
                    });
                });
            }
            function gravarNumeroLido(numero) {
                var campo = linhaFotoCte && linhaFotoCte.querySelector('.cte-numero');
                if (campo) campo.value = numero;
                var formulario = document.getElementById('form-manifesto');
                if (!document.getElementById('manifesto-data').value || !motorista.value || !document.getElementById('manifesto-transportadora').value) {
                    leituraCte.textContent = 'Número ' + numero + ' lido. Selecione motorista e transportadora para gravar o registro.';
                    formulario.reportValidity();
                    return;
                }
                leituraCte.textContent = 'Número ' + numero + ' lido. Gravando o registro...';
                if (formulario.requestSubmit) formulario.requestSubmit();
                else document.getElementById('btn-adicionar').click();
            }
            function lerArquivoCte(linha, arquivo, entrada) {
                linhaFotoCte = linha;
                var tipo = String(arquivo.type || '');
                var nome = String(arquivo.name || '');
                var imagem = tipo.indexOf('image/') === 0 || tipo === '' || /octet-stream|heic|heif/i.test(tipo) || /\.(jpe?g|png|webp|gif|heic|heif|bmp)$/i.test(nome);
                if (!imagem) {
                    leituraCte.textContent = 'Abra uma foto ou imagem do número do CT-e.';
                    if (entrada) entrada.value = '';
                    return;
                }
                lendoFotoCte = true;
                leituraCte.textContent = 'Lendo o número do CT-e...';
                prepararFotoCte(arquivo).then(function (tela) {
                    return lerCodigoCte(tela).then(function (numero) {
                        if (numero) return numero;
                        leituraCte.textContent = 'Lendo os dígitos da imagem...';
                        return lerTextoCte(tela, true).then(function (texto) {
                            return extrairNumeroCte(texto) || lerTextoCte(tela, false).then(extrairNumeroCte);
                        });
                    });
                }).then(function (numero) {
                    if (numero) {
                        gravarNumeroLido(numero);
                        return;
                    }
                    leituraCte.textContent = 'Não foi possível ler o número. Aproxime a foto dos dígitos ou digite o CT-e.';
                }).catch(function () {
                    leituraCte.textContent = 'Não foi possível ler esta imagem. Tente outra foto ou um arquivo JPG ou PNG.';
                }).finally(function () {
                    lendoFotoCte = false;
                    if (entrada) entrada.value = '';
                });
            }
            function selecionarMotorista(item) {
                var opcao = Array.prototype.find.call(motorista.options, function (atual) {
                    return String(atual.value) === String(item.id);
                });
                if (!opcao) {
                    opcao = document.createElement('option');
                    opcao.value = item.id;
                    opcao.textContent = item.nome;
                    var inserida = false;
                    Array.prototype.forEach.call(motorista.options, function (atual) {
                        if (!inserida && atual.value && atual.textContent.localeCompare(item.nome, 'pt-BR') > 0) {
                            motorista.insertBefore(opcao, atual);
                            inserida = true;
                        }
                    });
                    if (!inserida) motorista.appendChild(opcao);
                }
                motorista.value = String(item.id);
            }
            function abrirMotorista() {
                document.getElementById('motorista-nome').value = '';
                document.getElementById('motorista-status').textContent = '';
                document.getElementById('motorista-sugestoes').innerHTML = '';
                mostrarAviso(document.getElementById('aviso-motorista'), '');
                document.getElementById('cortina-motorista').classList.add('aberta');
                document.getElementById('motorista-nome').focus();
            }
            function fecharMotorista() {
                document.getElementById('cortina-motorista').classList.remove('aberta');
            }
            function sugerirMotorista() {
                var nome = document.getElementById('motorista-nome').value.trim().toLocaleLowerCase('pt-BR');
                var lista = Array.prototype.filter.call(motorista.options, function (opcao) {
                    return opcao.value && opcao.textContent.toLocaleLowerCase('pt-BR').indexOf(nome) !== -1;
                });
                document.getElementById('motorista-sugestoes').innerHTML = nome ? lista.map(function (opcao) {
                    return '<button type="button" data-id="' + opcao.value + '">' + escapar(opcao.textContent) + '</button>';
                }).join('') : '';
                var igual = lista.find(function (opcao) {
                    return opcao.textContent.toLocaleLowerCase('pt-BR') === nome;
                });
                document.getElementById('motorista-status').textContent = igual ? 'Este motorista já existe e será selecionado.' : '';
            }
            function mostrarAba(nome) {
                var pendente = nome === 'pendentes';
                document.getElementById('aba-pendentes').classList.toggle('ativa', pendente);
                document.getElementById('aba-concluidos').classList.toggle('ativa', !pendente);
                document.getElementById('aba-pendentes').setAttribute('aria-selected', pendente ? 'true' : 'false');
                document.getElementById('aba-concluidos').setAttribute('aria-selected', pendente ? 'false' : 'true');
                document.getElementById('painel-pendentes').classList.toggle('visivel', pendente);
                document.getElementById('painel-concluidos').classList.toggle('visivel', !pendente);
            }
            document.getElementById('abrir-manifesto').addEventListener('click', abrirPopup);
            document.getElementById('fechar-manifesto').addEventListener('click', fecharPopup);
            document.getElementById('novo-motorista').addEventListener('click', abrirMotorista);
            document.getElementById('fechar-motorista').addEventListener('click', fecharMotorista);
            document.getElementById('motorista-nome').addEventListener('input', sugerirMotorista);
            document.getElementById('motorista-sugestoes').addEventListener('click', function (evento) {
                var botao = evento.target.closest('button');
                if (!botao) return;
                var opcao = motorista.querySelector('option[value="' + botao.getAttribute('data-id') + '"]');
                if (opcao) {
                    document.getElementById('motorista-nome').value = opcao.textContent;
                    sugerirMotorista();
                }
            });
            document.getElementById('adicionar-cte').addEventListener('click', function () {
                var linha = document.createElement('div');
                linha.className = 'cc-linha cte-linha';
                linha.innerHTML = '<input class="cte-numero" maxlength="40" inputmode="numeric" placeholder="Número do CT-e"><div class="cte-acoes"><label class="btn mini claro">Tirar foto<input class="entrada-cte" type="file" accept="image/*" capture="environment"></label><label class="btn mini claro">Arquivo<input class="entrada-cte" type="file" accept="image/*"></label><button class="btn mini claro remover-cte" type="button" title="Remover CT-e">×</button></div>';
                document.getElementById('lista-cte').appendChild(linha);
                linha.querySelector('input').focus();
            });
            document.getElementById('lista-cte').addEventListener('click', function (evento) {
                var remover = evento.target.closest('.remover-cte');
                if (remover) remover.closest('.cte-linha').remove();
            });
            document.getElementById('lista-cte').addEventListener('change', function (evento) {
                var entrada = evento.target.closest('.entrada-cte');
                if (!entrada || lendoFotoCte) return;
                var arquivo = entrada.files && entrada.files[0];
                if (!arquivo) return;
                lerArquivoCte(entrada.closest('.cte-linha'), arquivo, entrada);
            });
            document.getElementById('form-motorista').addEventListener('submit', function (evento) {
                evento.preventDefault();
                var nome = document.getElementById('motorista-nome').value.trim();
                var avisoMotorista = document.getElementById('aviso-motorista');
                mostrarAviso(avisoMotorista, '');
                var existente = Array.prototype.find.call(motorista.options, function (opcao) {
                    return opcao.value && opcao.textContent.toLocaleLowerCase('pt-BR') === nome.toLocaleLowerCase('pt-BR');
                });
                if (existente) {
                    motorista.value = existente.value;
                    fecharMotorista();
                    return;
                }
                var botao = document.getElementById('salvar-motorista');
                botao.disabled = true;
                fetch(@json(route('site.manifesto.motorista')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ nome: nome })
                }).then(function (resposta) {
                    return resposta.json().then(function (corpo) { return { ok: resposta.ok, corpo: corpo }; });
                }).then(function (resultado) {
                    if (!resultado.ok) {
                        mostrarAviso(avisoMotorista, (resultado.corpo && resultado.corpo.message) || 'Não foi possível cadastrar o motorista.');
                        return;
                    }
                    selecionarMotorista(resultado.corpo.motorista);
                    fecharMotorista();
                }).catch(function () {
                    mostrarAviso(avisoMotorista, 'Não foi possível cadastrar o motorista.');
                }).finally(function () {
                    botao.disabled = false;
                });
            });
            document.getElementById('cortina-motorista').addEventListener('click', function (evento) {
                if (evento.target === this) fecharMotorista();
            });
            cortina.addEventListener('click', function (evento) {
                if (evento.target === cortina) fecharPopup();
            });
            document.getElementById('aba-pendentes').addEventListener('click', function () { mostrarAba('pendentes'); });
            document.getElementById('aba-concluidos').addEventListener('click', function () { mostrarAba('concluidos'); });
            document.getElementById('form-manifesto').addEventListener('submit', function (evento) {
                evento.preventDefault();
                mostrarAviso(avisoPopup, '');
                var botao = document.getElementById('btn-adicionar');
                botao.disabled = true;
                fetch(@json(route('site.manifesto.criar')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({
                        data_manifesto: document.getElementById('manifesto-data').value,
                        motorista_id: motorista.value,
                        transportadora: document.getElementById('manifesto-transportadora').value,
                        numeros_cte: numerosCte()
                    })
                }).then(function (resposta) {
                    return resposta.json().then(function (corpo) { return { ok: resposta.ok, corpo: corpo }; });
                }).then(function (resultado) {
                    if (!resultado.ok) {
                        var mensagem = (resultado.corpo && resultado.corpo.message) || 'Não foi possível adicionar o manifesto.';
                        if (resultado.corpo && resultado.corpo.errors) {
                            mensagem = Object.values(resultado.corpo.errors)[0][0] || mensagem;
                        }
                        mostrarAviso(avisoPopup, mensagem);
                        return;
                    }
                    (resultado.corpo.manifestos || []).forEach(function (item) { pendentes.push(item); });
                    pendentes.sort(function (a, b) { return a.ordem.localeCompare(b.ordem) || a.motorista.localeCompare(b.motorista) || String(a.id).localeCompare(String(b.id)); });
                    limparCtes();
                    document.getElementById('manifesto-transportadora').value = '';
                    motorista.value = '';
                    renderizar();
                    mostrarAba('pendentes');
                    fecharPopup();
                }).catch(function () {
                    mostrarAviso(avisoPopup, 'Não foi possível adicionar o manifesto.');
                }).finally(function () {
                    botao.disabled = false;
                });
            });
            document.getElementById('fechar-conclusao').addEventListener('click', fecharConclusao);
            document.getElementById('cortina-conclusao').addEventListener('click', function (evento) {
                if (evento.target === this) fecharConclusao();
            });
            var urlEditar = @json(route('site.manifesto.editar', ['id' => '__ID__']));
            function itemPorId(id) {
                return pendentes.concat(concluidos).find(function (item) { return String(item.id) === String(id); });
            }
            function htmlFotoEdicao(foto, indice) {
                var url = foto && foto.url ? foto.url : '';
                return '<div class="foto-slot" data-remover="0">' +
                    '<img class="foto-previa" alt=""' + (url ? ' src="' + escapar(url) + '"' : ' hidden') + '>' +
                    '<div class="cte-acoes">' +
                    '<label class="btn mini claro">Foto<input class="entrada-cte foto-escolha" type="file" accept="image/*" capture="environment"></label>' +
                    '<label class="btn mini claro">Arquivo<input class="entrada-cte foto-escolha" type="file" accept="image/*"></label>' +
                    '</div>' +
                    '<label class="marca-avaria"><input type="checkbox" class="foto-avaria"' + (foto && foto.avaria ? ' checked' : '') + '> Avaria</label>' +
                    '<button type="button" class="btn mini claro foto-remover"' + (url ? '' : ' hidden') + '>Remover</button>' +
                    '</div>';
            }
            function htmlBlocoEdicao(item) {
                var fotos = item.fotos || [{}, {}, {}];
                return '<section class="bloco-edicao" data-id="' + item.id + '">' +
                    '<h3>CT-e ' + escapar(item.numero_cte) + '</h3>' +
                    '<div class="campo"><label>Status</label><select class="editar-status">' +
                    '<option value="pendente"' + (item.status !== 'concluido' ? ' selected' : '') + '>Pendente</option>' +
                    '<option value="concluido"' + (item.status === 'concluido' ? ' selected' : '') + '>Concluído</option>' +
                    '</select></div>' +
                    '<div class="campo"><label>Descrição</label><textarea class="editar-descricao" maxlength="2000">' + escapar(item.descricao || '') + '</textarea></div>' +
                    '<div class="foto-grade">' + fotos.slice(0, 3).map(htmlFotoEdicao).join('') + '</div>' +
                    '</section>';
            }
            function abrirEditar(ids) {
                var itens = ids.map(itemPorId).filter(Boolean);
                if (!itens.length) return;
                document.getElementById('blocos-editar').innerHTML = itens.map(htmlBlocoEdicao).join('');
                mostrarAviso(document.getElementById('aviso-editar'), '');
                document.getElementById('cortina-editar').classList.add('aberta');
            }
            function fecharEditar() {
                document.getElementById('cortina-editar').classList.remove('aberta');
            }
            function guardarItemEditado(item) {
                pendentes = pendentes.filter(function (atual) { return atual.id !== item.id; });
                concluidos = concluidos.filter(function (atual) { return atual.id !== item.id; });
                if (item.status === 'concluido') concluidos.push(item);
                else pendentes.push(item);
            }
            function enviarEdicao(bloco) {
                var dados = new FormData();
                dados.append('status', bloco.querySelector('.editar-status').value);
                dados.append('descricao', bloco.querySelector('.editar-descricao').value.trim());
                bloco.querySelectorAll('.foto-slot').forEach(function (slot, indice) {
                    var numero = indice + 1;
                    if (slot._arquivo) dados.append('foto_' + numero, slot._arquivo);
                    dados.append('avaria_' + numero, slot.querySelector('.foto-avaria').checked ? '1' : '0');
                    dados.append('remover_' + numero, slot.getAttribute('data-remover') === '1' && !slot._arquivo ? '1' : '0');
                });
                return fetch(urlEditar.replace('__ID__', bloco.getAttribute('data-id')), {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: dados
                }).then(function (resposta) {
                    return resposta.json().then(function (corpo) { return { ok: resposta.ok, corpo: corpo }; });
                }).then(function (resultado) {
                    if (!resultado.ok) {
                        var mensagem = (resultado.corpo && resultado.corpo.message) || 'Não foi possível salvar o manifesto.';
                        if (resultado.corpo && resultado.corpo.errors) {
                            mensagem = Object.values(resultado.corpo.errors)[0][0] || mensagem;
                        }
                        throw new Error(mensagem);
                    }
                    if (resultado.corpo.manifesto) guardarItemEditado(resultado.corpo.manifesto);
                });
            }
            document.getElementById('blocos-editar').addEventListener('change', function (evento) {
                var entrada = evento.target.closest('.foto-escolha');
                if (!entrada || !entrada.files || !entrada.files[0]) return;
                var slot = entrada.closest('.foto-slot');
                var arquivo = entrada.files[0];
                slot._arquivo = arquivo;
                slot.setAttribute('data-remover', '0');
                var previa = slot.querySelector('.foto-previa');
                previa.src = URL.createObjectURL(arquivo);
                previa.hidden = false;
                slot.querySelector('.foto-remover').hidden = false;
                entrada.value = '';
            });
            document.getElementById('blocos-editar').addEventListener('click', function (evento) {
                var remover = evento.target.closest('.foto-remover');
                if (!remover) return;
                var slot = remover.closest('.foto-slot');
                slot._arquivo = null;
                slot.setAttribute('data-remover', '1');
                var previa = slot.querySelector('.foto-previa');
                previa.removeAttribute('src');
                previa.hidden = true;
                slot.querySelector('.foto-avaria').checked = false;
                remover.hidden = true;
            });
            document.getElementById('fechar-editar').addEventListener('click', fecharEditar);
            document.getElementById('cortina-editar').addEventListener('click', function (evento) {
                if (evento.target === this) fecharEditar();
            });
            document.getElementById('form-editar').addEventListener('submit', function (evento) {
                evento.preventDefault();
                var avisoEditar = document.getElementById('aviso-editar');
                mostrarAviso(avisoEditar, '');
                var botao = document.getElementById('salvar-editar');
                var blocos = Array.prototype.slice.call(document.querySelectorAll('#blocos-editar .bloco-edicao'));
                botao.disabled = true;
                var cadeia = Promise.resolve();
                blocos.forEach(function (bloco) {
                    cadeia = cadeia.then(function () { return enviarEdicao(bloco); });
                });
                cadeia.then(function () {
                    renderizar();
                    fecharEditar();
                    mostrarAviso(aviso, 'Manifesto atualizado.');
                }).catch(function (erro) {
                    renderizar();
                    mostrarAviso(avisoEditar, erro && erro.message ? erro.message : 'Não foi possível salvar o manifesto.');
                }).finally(function () { botao.disabled = false; });
            });
            function aoClicarLista(evento) {
                var expandir = evento.target.closest('.expandir');
                if (expandir) {
                    var chave = expandir.getAttribute('data-grupo');
                    abertos[chave] = !abertos[chave];
                    renderizar();
                    return;
                }
                var editar = evento.target.closest('.editar');
                if (editar) {
                    abrirEditar(editar.getAttribute('data-ids').split(','));
                    return;
                }
                var excluir = evento.target.closest('.excluir');
                if (excluir) {
                    abrirExclusao(excluir);
                    return;
                }
                var botao = evento.target.closest('.concluir');
                if (!botao || botao.disabled) return;
                botao.disabled = true;
                conclusaoIds = botao.getAttribute('data-ids').split(',');
                document.getElementById('conclusao-data').value = dataHoraLocal();
                document.getElementById('form-conclusao').requestSubmit();
            }
            document.getElementById('corpo-pendentes').addEventListener('click', aoClicarLista);
            document.getElementById('corpo-concluidos').addEventListener('click', aoClicarLista);
            var exclusaoAtual = null;
            function abrirExclusao(botao) {
                exclusaoAtual = {
                    tipo: botao.getAttribute('data-tipo'),
                    valor: botao.getAttribute('data-valor'),
                    rotulo: botao.getAttribute('data-rotulo')
                };
                document.getElementById('titulo-excluir').textContent = exclusaoAtual.tipo === 'manifesto' ? 'Excluir manifesto' : 'Excluir CT-e';
                document.getElementById('texto-excluir').textContent = exclusaoAtual.tipo === 'manifesto'
                    ? 'Excluir o manifesto ' + exclusaoAtual.rotulo + ' e todos os CT-e?'
                    : 'Excluir o CT-e ' + exclusaoAtual.rotulo + '?';
                mostrarAviso(document.getElementById('aviso-excluir'), '');
                document.getElementById('cortina-excluir').classList.add('aberta');
            }
            function fecharExclusao() {
                exclusaoAtual = null;
                document.getElementById('cortina-excluir').classList.remove('aberta');
            }
            document.getElementById('fechar-excluir').addEventListener('click', fecharExclusao);
            document.getElementById('cortina-excluir').addEventListener('click', function (evento) {
                if (evento.target === this) fecharExclusao();
            });
            document.getElementById('confirmar-excluir').addEventListener('click', function () {
                if (!exclusaoAtual) return;
                var avisoExcluir = document.getElementById('aviso-excluir');
                mostrarAviso(avisoExcluir, '');
                var botao = document.getElementById('confirmar-excluir');
                var endereco = exclusaoAtual.tipo === 'manifesto'
                    ? @json(route('site.manifesto.excluir', ['numero' => '__NUM__'])).replace('__NUM__', exclusaoAtual.valor)
                    : @json(route('site.manifesto.excluir-cte', ['id' => '__ID__'])).replace('__ID__', exclusaoAtual.valor);
                botao.disabled = true;
                fetch(endereco, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }
                }).then(function (resposta) {
                    return resposta.json().then(function (corpo) { return { ok: resposta.ok, corpo: corpo }; });
                }).then(function (resultado) {
                    if (!resultado.ok) {
                        mostrarAviso(avisoExcluir, (resultado.corpo && resultado.corpo.message) || 'Não foi possível excluir.');
                        return;
                    }
                    var ids = (resultado.corpo.ids || []).map(function (id) { return Number(id); });
                    pendentes = pendentes.filter(function (item) { return ids.indexOf(Number(item.id)) === -1; });
                    concluidos = concluidos.filter(function (item) { return ids.indexOf(Number(item.id)) === -1; });
                    renderizar();
                    fecharExclusao();
                    mostrarAviso(aviso, '');
                }).catch(function () {
                    mostrarAviso(avisoExcluir, 'Não foi possível excluir.');
                }).finally(function () {
                    botao.disabled = false;
                });
            });
            document.getElementById('form-conclusao').addEventListener('submit', function (evento) {
                evento.preventDefault();
                if (!conclusaoIds.length) return;
                var avisoConclusao = document.getElementById('aviso-conclusao');
                mostrarAviso(avisoConclusao, '');
                var botao = document.getElementById('salvar-conclusao');
                var varios = conclusaoIds.length > 1;
                var endereco = varios
                    ? @json(route('site.manifesto.concluir-varios'))
                    : @json(route('site.manifesto.concluir', ['id' => '__ID__'])).replace('__ID__', conclusaoIds[0]);
                var corpo = { data_conclusao: document.getElementById('conclusao-data').value };
                if (varios) corpo.ids = conclusaoIds.map(function (id) { return Number(id); });
                botao.disabled = true;
                fetch(endereco, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify(corpo)
                }).then(function (resposta) {
                    return resposta.json().then(function (corpo) { return { ok: resposta.ok, corpo: corpo }; });
                }).then(function (resultado) {
                    if (!resultado.ok) {
                        var mensagem = (resultado.corpo && resultado.corpo.message) || 'Não foi possível concluir o manifesto.';
                        if (resultado.corpo && resultado.corpo.errors) {
                            mensagem = Object.values(resultado.corpo.errors)[0][0] || mensagem;
                        }
                        mostrarAviso(aviso, mensagem);
                        document.querySelectorAll('.concluir:disabled').forEach(function (item) { item.disabled = false; });
                        return;
                    }
                    var movidos = resultado.corpo.manifestos || (resultado.corpo.manifesto ? [resultado.corpo.manifesto] : []);
                    var ids = movidos.map(function (item) { return item.id; });
                    var grupo = movidos[0] ? movidos[0].grupo : '';
                    pendentes = pendentes.filter(function (item) { return ids.indexOf(item.id) === -1; });
                    movidos.forEach(function (item) { concluidos.push(item); });
                    concluidos.sort(function (a, b) { return a.ordem.localeCompare(b.ordem) || a.motorista.localeCompare(b.motorista) || (a.id - b.id); });
                    var restam = grupo && pendentes.some(function (item) { return item.grupo === grupo; });
                    renderizar();
                    fecharConclusao();
                    if (!restam) mostrarAba('concluidos');
                    mostrarAviso(aviso, '');
                }).catch(function () {
                    mostrarAviso(aviso, 'Não foi possível concluir o manifesto.');
                    document.querySelectorAll('.concluir:disabled').forEach(function (item) { item.disabled = false; });
                }).finally(function () {
                    botao.disabled = false;
                });
            });
            function registrosExcel() {
                return filtrar(pendentes.concat(concluidos)).sort(function (a, b) {
                    return (a.numero - b.numero) || a.ordem.localeCompare(b.ordem) || String(a.numero_cte).localeCompare(String(b.numero_cte), 'pt-BR');
                });
            }
            function xmlExcel(texto) {
                return String(texto == null ? '' : texto).replace(/[&<>"']/g, function (letra) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&apos;' })[letra];
                });
            }
            function colunaExcel(indice) {
                var numero = indice + 1;
                var nome = '';
                while (numero > 0) {
                    var resto = (numero - 1) % 26;
                    nome = String.fromCharCode(65 + resto) + nome;
                    numero = Math.floor((numero - 1) / 26);
                }
                return nome;
            }
            function crc32Excel(dados) {
                if (!crc32Excel.tabela) {
                    var tabela = new Uint32Array(256);
                    for (var n = 0; n < 256; n++) {
                        var c = n;
                        for (var k = 0; k < 8; k++) c = (c & 1) ? (0xEDB88320 ^ (c >>> 1)) : (c >>> 1);
                        tabela[n] = c >>> 0;
                    }
                    crc32Excel.tabela = tabela;
                }
                var crc = 0xFFFFFFFF;
                for (var i = 0; i < dados.length; i++) crc = crc32Excel.tabela[(crc ^ dados[i]) & 0xFF] ^ (crc >>> 8);
                return (crc ^ 0xFFFFFFFF) >>> 0;
            }
            function zipExcel(arquivos) {
                var encoder = new TextEncoder();
                var locais = [];
                var centrais = [];
                var deslocamento = 0;
                arquivos.forEach(function (arquivo) {
                    var nome = encoder.encode(arquivo.nome);
                    var conteudo = encoder.encode(arquivo.conteudo);
                    var crc = crc32Excel(conteudo);
                    var local = new Uint8Array(30 + nome.length + conteudo.length);
                    var visao = new DataView(local.buffer);
                    visao.setUint32(0, 0x04034b50, true);
                    visao.setUint16(4, 20, true);
                    visao.setUint16(8, 0, true);
                    visao.setUint16(10, 0, true);
                    visao.setUint16(12, 0, true);
                    visao.setUint32(14, crc, true);
                    visao.setUint32(18, conteudo.length, true);
                    visao.setUint32(22, conteudo.length, true);
                    visao.setUint16(26, nome.length, true);
                    local.set(nome, 30);
                    local.set(conteudo, 30 + nome.length);
                    locais.push(local);
                    var central = new Uint8Array(46 + nome.length);
                    var centro = new DataView(central.buffer);
                    centro.setUint32(0, 0x02014b50, true);
                    centro.setUint16(4, 20, true);
                    centro.setUint16(6, 20, true);
                    centro.setUint32(16, crc, true);
                    centro.setUint32(20, conteudo.length, true);
                    centro.setUint32(24, conteudo.length, true);
                    centro.setUint16(28, nome.length, true);
                    centro.setUint32(42, deslocamento, true);
                    central.set(nome, 46);
                    centrais.push(central);
                    deslocamento += local.length;
                });
                var tamanhoCentral = centrais.reduce(function (soma, parte) { return soma + parte.length; }, 0);
                var fim = new Uint8Array(22);
                var fimVisao = new DataView(fim.buffer);
                fimVisao.setUint32(0, 0x06054b50, true);
                fimVisao.setUint16(8, arquivos.length, true);
                fimVisao.setUint16(10, arquivos.length, true);
                fimVisao.setUint32(12, tamanhoCentral, true);
                fimVisao.setUint32(16, deslocamento, true);
                var saida = new Uint8Array(deslocamento + tamanhoCentral + fim.length);
                var posicao = 0;
                locais.forEach(function (parte) { saida.set(parte, posicao); posicao += parte.length; });
                centrais.forEach(function (parte) { saida.set(parte, posicao); posicao += parte.length; });
                saida.set(fim, posicao);
                return saida;
            }
            function celulaExcel(coluna, linha, valor, estilo, numero) {
                var ref = colunaExcel(coluna) + linha;
                if (numero) return '<c r="' + ref + '" s="' + estilo + '"><v>' + valor + '</v></c>';
                return '<c r="' + ref + '" t="inlineStr" s="' + estilo + '"><is><t xml:space="preserve">' + xmlExcel(valor) + '</t></is></c>';
            }
            function serialExcel(texto) {
                var partes = String(texto || '').match(/^(\d{2})\/(\d{2})\/(\d{4})(?:\s+(\d{2}):(\d{2}))?$/);
                if (!partes) return null;
                var marco = Date.UTC(partes[3], partes[2] - 1, partes[1], partes[4] || 0, partes[5] || 0);
                return (marco - Date.UTC(1899, 11, 30)) / 86400000;
            }
            function blobExcelManifestos(registros) {
                var cabecalhos = ['ID', 'Criação', 'Motorista', 'Transportadora', 'CT-e', 'Status', 'Conclusão'];
                var xmlLinhas = ['<row r="1">' + cabecalhos.map(function (texto, indice) {
                    return celulaExcel(indice, 1, texto, 1, false);
                }).join('') + '</row>'];
                registros.forEach(function (item, indice) {
                    var numero = indice + 2;
                    var criacao = serialExcel(item.data);
                    var conclusao = serialExcel(item.data_conclusao);
                    xmlLinhas.push('<row r="' + numero + '">'
                        + celulaExcel(0, numero, item.numero || 0, 2, true)
                        + (criacao === null ? celulaExcel(1, numero, item.data || '', 3, false) : celulaExcel(1, numero, criacao, 4, true))
                        + celulaExcel(2, numero, item.motorista, 3, false)
                        + celulaExcel(3, numero, item.transportadora, 3, false)
                        + celulaExcel(4, numero, item.numero_cte, 3, false)
                        + celulaExcel(5, numero, item.status === 'concluido' ? 'Concluído' : 'Pendente', 3, false)
                        + (conclusao === null ? celulaExcel(6, numero, item.data_conclusao || '', 3, false) : celulaExcel(6, numero, conclusao, 4, true))
                        + '</row>');
                });
                var ultima = Math.max(2, registros.length + 1);
                var larguras = [10, 20, 28, 16, 18, 14, 20];
                var colunasXml = larguras.map(function (largura, indice) {
                    var numero = indice + 1;
                    return '<col min="' + numero + '" max="' + numero + '" width="' + largura.toFixed(2) + '" customWidth="1"/>';
                }).join('');
                var filtro = '<autoFilter ref="A1:G' + ultima + '"/>';
                var planilha = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    + '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                    + '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
                    + '<cols>' + colunasXml + '</cols>'
                    + '<sheetData>' + xmlLinhas.join('') + '</sheetData>'
                    + filtro
                    + '</worksheet>';
                var estilos = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    + '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                    + '<numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy hh:mm"/></numFmts>'
                    + '<fonts count="2"><font><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
                    + '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF2F5396"/></patternFill></fill></fills>'
                    + '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFB0B0B0"/></left><right style="thin"><color rgb="FFB0B0B0"/></right><top style="thin"><color rgb="FFB0B0B0"/></top><bottom style="thin"><color rgb="FFB0B0B0"/></bottom><diagonal/></border></borders>'
                    + '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                    + '<cellXfs count="5">'
                    + '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                    + '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
                    + '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
                    + '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
                    + '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
                    + '</cellXfs></styleSheet>';
                var bytes = zipExcel([
                    { nome: '[Content_Types].xml', conteudo: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>' },
                    { nome: '_rels/.rels', conteudo: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' },
                    { nome: 'xl/workbook.xml', conteudo: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Manifestos" sheetId="1" r:id="rId1"/></sheets></workbook>' },
                    { nome: 'xl/_rels/workbook.xml.rels', conteudo: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>' },
                    { nome: 'xl/styles.xml', conteudo: estilos },
                    { nome: 'xl/worksheets/sheet1.xml', conteudo: planilha }
                ]);
                return new Blob([bytes], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            }
            var progressoExportacao = { timer: null, inicio: 0, estimado: 4, pct: 0, cancelado: false, arquivo: 'Manifestos.xlsx' };
            function formatarDuracao(segundos) {
                var total = Math.max(0, Math.round(Number(segundos) || 0));
                if (total < 60) return total + 's';
                var min = Math.floor(total / 60);
                var seg = total % 60;
                return min + 'm ' + seg + 's';
            }
            function atualizarProgresso(pct, decorrido, status) {
                pct = Math.max(0, Math.min(100, Number(pct) || 0));
                var barra = document.getElementById('prog-barra');
                barra.style.width = pct.toFixed(1) + '%';
                barra.textContent = Math.round(pct) + '%';
                document.getElementById('prog-decorrido').textContent = formatarDuracao(decorrido);
                document.getElementById('prog-restante-pct').textContent = Math.max(0, Math.round(100 - pct)) + '%';
                document.getElementById('prog-restante-tempo').textContent = formatarDuracao(Math.max(0, progressoExportacao.estimado - decorrido));
                if (status) document.getElementById('prog-status').textContent = status;
            }
            function pararTimerProgresso() {
                if (progressoExportacao.timer) {
                    clearInterval(progressoExportacao.timer);
                    progressoExportacao.timer = null;
                }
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
            function abrirProgresso() {
                var quantidade = registrosExcel().length;
                if (!quantidade) {
                    mostrarAviso(aviso, 'Nenhum manifesto na pesquisa para exportar.');
                    return;
                }
                mostrarAviso(aviso, '');
                var bytes = 2500 + quantidade * 180;
                progressoExportacao.estimado = Math.max(4, Math.ceil(quantidade / 40));
                document.getElementById('prog-arquivo').textContent = progressoExportacao.arquivo;
                document.getElementById('prog-registros').textContent = String(quantidade);
                document.getElementById('prog-tamanho').textContent = (bytes / 1024).toFixed(1).replace('.', ',') + ' KB';
                document.getElementById('prog-estimado').textContent = formatarDuracao(progressoExportacao.estimado);
                resetarProgresso();
                document.getElementById('cortina-progresso').classList.add('aberta');
            }
            function fecharProgresso() {
                progressoExportacao.cancelado = true;
                pararTimerProgresso();
                document.getElementById('cortina-progresso').classList.remove('aberta');
            }
            function concluirProgresso(destino) {
                pararTimerProgresso();
                var decorrido = progressoExportacao.inicio ? (Date.now() - progressoExportacao.inicio) / 1000 : 0;
                document.getElementById('prog-barra').className = 'prog-barra ok';
                atualizarProgresso(100, decorrido, destino === 'local' ? 'Arquivo salvo no local escolhido.' : 'Arquivo enviado para a pasta de Downloads.');
                setTimeout(function () {
                    document.getElementById('cortina-progresso').classList.remove('aberta');
                    resetarProgresso();
                }, 900);
            }
            function falharProgresso(mensagem) {
                pararTimerProgresso();
                var decorrido = progressoExportacao.inicio ? (Date.now() - progressoExportacao.inicio) / 1000 : 0;
                document.getElementById('prog-barra').className = 'prog-barra erro';
                atualizarProgresso(Math.min(95, progressoExportacao.pct || 0), decorrido, mensagem);
                document.getElementById('prog-acoes').hidden = false;
                document.getElementById('btn-prog-exportar').disabled = false;
                document.getElementById('btn-prog-cancelar').disabled = false;
            }
            function baixarExcel(blob, nome) {
                var url = URL.createObjectURL(blob);
                var link = document.createElement('a');
                link.href = url;
                link.download = nome;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
            }
            function escolherLocalExcel() {
                if (!window.showSaveFilePicker) return Promise.resolve(null);
                return window.showSaveFilePicker({
                    suggestedName: progressoExportacao.arquivo,
                    types: [{ description: 'Planilha Excel', accept: { 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': ['.xlsx'] } }]
                });
            }
            function iniciarExportacao() {
                if (document.getElementById('btn-prog-exportar').disabled) return;
                document.getElementById('btn-prog-exportar').disabled = true;
                escolherLocalExcel().then(function (handle) {
                    if (progressoExportacao.cancelado) return;
                    document.getElementById('prog-acoes').hidden = true;
                    pararTimerProgresso();
                    progressoExportacao.inicio = Date.now();
                    progressoExportacao.timer = setInterval(function () {
                        if (progressoExportacao.cancelado) return;
                        var decorrido = (Date.now() - progressoExportacao.inicio) / 1000;
                        var pct = Math.min(95, (decorrido / Math.max(1, progressoExportacao.estimado)) * 90);
                        atualizarProgresso(pct, decorrido, 'Gerando arquivo...');
                    }, 250);
                    return new Promise(function (resolve) { setTimeout(resolve, 40); }).then(function () {
                        if (progressoExportacao.cancelado) return;
                        var blob = blobExcelManifestos(registrosExcel());
                        var gravar = handle && handle.createWritable
                            ? handle.createWritable().then(function (stream) {
                                return stream.write(blob).then(function () { return stream.close(); });
                            }).then(function () { return 'local'; })
                            : Promise.resolve(baixarExcel(blob, progressoExportacao.arquivo)).then(function () { return 'download'; });
                        return gravar.then(concluirProgresso);
                    });
                }).catch(function (erro) {
                    if (erro && erro.name === 'AbortError') {
                        document.getElementById('btn-prog-exportar').disabled = false;
                        return;
                    }
                    falharProgresso('Erro ao gerar o arquivo: ' + ((erro && erro.message) ? erro.message : 'Erro desconhecido'));
                });
            }
            document.getElementById('form-busca').addEventListener('submit', function (evento) { evento.preventDefault(); renderizar(); });
            document.getElementById('busca-cte').addEventListener('input', renderizar);
            document.getElementById('busca-data').addEventListener('change', renderizar);
            document.getElementById('limpar-busca').addEventListener('click', function () {
                document.getElementById('busca-cte').value = '';
                document.getElementById('busca-data').value = '';
                renderizar();
            });
            document.getElementById('exportar-manifesto').addEventListener('click', abrirProgresso);
            document.getElementById('btn-prog-cancelar').addEventListener('click', fecharProgresso);
            document.getElementById('btn-prog-exportar').addEventListener('click', iniciarExportacao);
            document.getElementById('cortina-progresso').addEventListener('click', function (evento) {
                if (evento.target === this && !progressoExportacao.timer) fecharProgresso();
            });
            renderizar();
        })();
    </script>
</body>
</html>
