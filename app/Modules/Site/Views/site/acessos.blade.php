<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>RH — KSI Transporte</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700&display=swap">
    <style>
        :root { --navy: #071a4a; --card: #10275f; --orange: #f26522; --muted: #d5e2f7; --line: rgba(255,255,255,.16); }
        * { box-sizing: border-box; }
        [hidden] { display: none !important; }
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
        .btn.mini { padding: 6px 10px; border-radius: 8px; }
        .acoes { display: flex; gap: 10px; margin-bottom: 14px; }
        .cc-linha { display: flex; gap: 4px; align-items: center; }
        .cc-linha select { flex: 1; min-width: 0; }
        .cortina.frente { z-index: 40; }
        .sugestoes { margin-top: 6px; max-height: 140px; overflow: auto; }
        .sugestoes button { display: block; width: 100%; text-align: left; background: transparent; color: #fff; border: 0; border-bottom: 1px solid var(--line); padding: 8px; cursor: pointer; }
        .menus input:disabled { cursor: default; }
        #form-acesso .menus input[type="checkbox"] {
            appearance: none;
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            margin: 0;
            flex: 0 0 18px;
            border: 2px solid rgba(213, 226, 247, .75);
            border-radius: 4px;
            background: transparent;
            display: inline-grid;
            place-content: center;
            opacity: 1;
        }
        #form-acesso .menus input[type="checkbox"]:checked {
            background: #ffe14a;
            border-color: #ffe14a;
        }
        #form-acesso .menus input[type="checkbox"]:checked::after {
            content: "";
            width: 5px;
            height: 9px;
            border: solid #071a4a;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg) translate(-1px, -1px);
        }
        .lista-perfil { list-style: none; margin: 12px 0 0; padding: 0; display: flex; flex-direction: column; gap: 8px; max-height: 360px; overflow: auto; }
        .lista-perfil li { display: flex; justify-content: space-between; align-items: center; gap: 8px; border: 1px solid var(--line); border-radius: 10px; padding: 8px 10px; }
        .lista-perfil button.nome { background: transparent; border: 0; color: #fff; font: inherit; font-weight: 700; cursor: pointer; text-align: left; }
        .filtros { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
        .campo { display: flex; flex-direction: column; gap: 6px; flex: 1 1 160px; }
        label { font-weight: 700; font-size: 14px; }
        input, select, textarea { width: 100%; border: 1px solid var(--line); border-radius: 10px; background: #071a4a; color: #fff; font: inherit; padding: 10px 12px; }
        textarea { min-height: 80px; resize: vertical; }
        .barra-aba { padding: 14px 14px 0; }
        .barra-aba .acoes { margin-bottom: 12px; }
        .grade-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .aviso { display: none; margin: 12px 0 0; padding: 10px 12px; border-radius: 10px; background: rgba(242,101,34,.18); }
        .consulta { margin-top: 16px; }
        .abas { display: flex; align-items: flex-end; gap: 6px; margin: 0 0 0 14px; }
        .abas-principais { margin: 0 0 14px; }
        .abas-principais .aba { top: 0; border-bottom: 1px solid var(--line); }
        .abas-principais .aba.ativa { border-bottom-color: var(--orange); }
        .aba { position: relative; top: 1px; border: 1px solid var(--line); border-bottom: 0; border-radius: 12px 12px 0 0; background: #0a1c46; color: var(--muted); font: inherit; font-weight: 700; padding: 10px 22px; cursor: pointer; }
        .aba.ativa { background: var(--card); color: #fff; border-color: var(--orange); border-bottom: 1px solid var(--card); z-index: 1; }
        .consulta .tabela-wrap, #painel-feriados .tabela-wrap { margin-top: 0; overflow: auto; border: 1px solid var(--orange); border-radius: 0 12px 12px 12px; background: var(--card); }
        table { width: 100%; border-collapse: collapse; min-width: 760px; }
        th, td { padding: 10px 12px; border-bottom: 1px solid var(--line); text-align: left; }
        th { color: var(--muted); font-size: 13px; }
        .centro { text-align: center; }
        .icone { background: transparent; border: 0; color: inherit; cursor: pointer; font-size: 16px; }
        .vazio { padding: 24px; text-align: center; color: var(--muted); }
        .cortina { position: fixed; inset: 0; background: rgba(0,0,0,.55); display: none; align-items: center; justify-content: center; padding: 16px; z-index: 20; }
        .cortina.aberta { display: flex; }
        .caixa { width: min(820px, 100%); background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 18px; max-height: 92vh; overflow: auto; }
        .caixa h2 { margin: 0 0 14px; font-size: 22px; }
        .menus { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 16px; margin-top: 6px; }
        .menus label { font-weight: 600; display: flex; align-items: center; gap: 8px; }
        .menus input { width: auto; }
        .rodape-form { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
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
            .menus, .grade-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="casca">
        @include('site.menu')
        <div class="miolo">
            <header class="topo">
                <div class="topo-interno">
                    @php
                        $abaRh = request('aba') === 'acessos' ? 'acessos' : (request('aba') === 'feriados' ? 'feriados' : 'colaboradores');
                    @endphp
                    <div>
                        <h1>RH</h1>
                        <p class="olho" id="olho-secao">{{ $abaRh === 'acessos' ? 'Consulta de usuários e perfis' : ($abaRh === 'feriados' ? 'Feriados nacionais, estaduais e municipais de Quaraí, Alegrete e Manoel Viana' : 'Consulta de usuários, cadastro e contrato MEI') }}</p>
                    </div>
                    <form method="post" action="{{ route('site.acesso.sair') }}">
                        @csrf
                        <button class="btn" type="submit">Sair</button>
                    </form>
                </div>
            </header>
            <main class="bloco">
                <div class="abas abas-principais" role="tablist">
                    <button type="button" class="aba {{ $abaRh === 'colaboradores' ? 'ativa' : '' }}" id="aba-colaboradores" role="tab" aria-selected="{{ $abaRh === 'colaboradores' ? 'true' : 'false' }}">Colaboradores</button>
                    <button type="button" class="aba {{ $abaRh === 'acessos' ? 'ativa' : '' }}" id="aba-acessos" role="tab" aria-selected="{{ $abaRh === 'acessos' ? 'true' : 'false' }}">Acessos</button>
                    <button type="button" class="aba {{ $abaRh === 'feriados' ? 'ativa' : '' }}" id="aba-feriados" role="tab" aria-selected="{{ $abaRh === 'feriados' ? 'true' : 'false' }}">Feriados</button>
                </div>
                <div class="consulta" id="painel-rh-consulta" @if($abaRh === 'feriados') hidden @endif>
                    <div class="abas" role="tablist" hidden>
                        <button type="button" class="aba ativa" id="aba-colaborador" role="tab" aria-selected="true">Colaborador</button>
                        <button type="button" class="aba" id="aba-contrato" role="tab" aria-selected="false">Contrato MEI</button>
                    </div>
                    <div class="tabela-wrap" id="painel-colaborador">
                        <div class="barra-aba">
                            <div class="acoes">
                                <button type="button" class="btn" id="btn-adicionar">{{ $abaRh === 'acessos' ? 'Novo acesso' : 'Novo colaborador' }}</button>
                            </div>
                            <form class="filtros" id="filtros">
                                <div class="campo">
                                    <label for="filtro-nome">Nome</label>
                                    <input type="text" id="filtro-nome" placeholder="Parte do nome">
                                </div>
                                <div class="campo">
                                    <label for="filtro-login">CPF/Login</label>
                                    <input type="text" id="filtro-login" placeholder="CPF ou login">
                                </div>
                                <div class="campo">
                                    <label for="filtro-empresa">Empresa</label>
                                    <select id="filtro-empresa">
                                        @if($acessoTotal)
                                            <option value="">Todas</option>
                                        @endif
                                        @foreach($empresas as $id => $nome)
                                            <option value="{{ $id }}">{{ $nome }}</option>
                                        @endforeach
                                        @if($acessoTotal)
                                            <option value="__vazio">Sem empresa</option>
                                        @endif
                                    </select>
                                </div>
                                <div class="campo">
                                    <label for="filtro-perfil">Perfil</label>
                                    <select id="filtro-perfil">
                                        <option value="">Todos</option>
                                        @foreach($perfis as $chave => $rotulo)
                                            <option value="{{ $chave }}">{{ $rotulo }}</option>
                                        @endforeach
                                        <option value="__vazio">Sem perfil</option>
                                    </select>
                                </div>
                                <div class="campo">
                                    <label for="filtro-status">Status</label>
                                    <select id="filtro-status">
                                        <option value="">Todos</option>
                                        <option value="1">Ativo</option>
                                        <option value="0">Inativo</option>
                                    </select>
                                </div>
                                <div class="campo">
                                    <label for="filtro-acesso">Login</label>
                                    <select id="filtro-acesso">
                                        <option value="">Todos</option>
                                        <option value="com">Com login</option>
                                        <option value="sem">Sem login</option>
                                    </select>
                                </div>
                                <button class="btn" type="submit">Pesquisar</button>
                                <button class="btn azul" type="button" id="btn-limpar">Limpar</button>
                            </form>
                        </div>
                        <p class="aviso" id="aviso"></p>
                        <p class="olho" id="total" style="margin: 12px 14px 0;"></p>
                        <table>
                            <thead>
                                <tr>
                                    <th class="centro" id="col-contrato" @if(request('aba') === 'acessos') hidden @endif>Contrato</th>
                                    <th class="centro">Editar</th>
                                    <th>Nome</th>
                                    <th>CPF/Login</th>
                                    <th>Empresa</th>
                                    <th>Status</th>
                                    <th>Perfil</th>
                                </tr>
                            </thead>
                            <tbody id="corpo"></tbody>
                        </table>
                    </div>
                    @include('site.partials.contrato-mei')
                </div>
                <div id="painel-feriados" @if($abaRh !== 'feriados') hidden @endif>
                    <form class="filtros" id="form-feriados" autocomplete="off">
                        <div class="campo" style="flex: 0 1 140px;">
                            <label for="feriado-ano">Ano</label>
                            <input type="number" id="feriado-ano" min="2000" max="2100" value="{{ now()->year }}">
                        </div>
                        <div class="campo" style="flex: 0 1 220px;">
                            <label for="feriado-cidade">Cidade</label>
                            <select id="feriado-cidade">
                                <option value="">Todas</option>
                                <option value="Quaraí">Quaraí</option>
                                <option value="Alegrete">Alegrete</option>
                                <option value="Manoel Viana">Manoel Viana</option>
                            </select>
                        </div>
                        <div class="campo" style="flex: 0 1 240px;">
                            <label for="feriado-tipo">Tipo</label>
                            <select id="feriado-tipo">
                                <option value="">Todos</option>
                                <option value="local">Municipal e Estadual</option>
                                <option value="nacional">Nacional</option>
                            </select>
                        </div>
                        <button class="btn" type="submit">Pesquisar</button>
                        <button class="btn verde" type="button" id="btn-excel-feriados">Excel</button>
                    </form>
                    <p class="aviso" id="aviso-feriados"></p>
                    <p class="olho" id="total-feriados" style="margin: 12px 0 0;"></p>
                    <div class="tabela-wrap" style="margin-top: 12px;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Dia da semana</th>
                                    <th>Tipo</th>
                                    <th>Descrição</th>
                                    <th class="centro">Quaraí</th>
                                    <th class="centro">Alegrete</th>
                                    <th class="centro">Manoel Viana</th>
                                </tr>
                            </thead>
                            <tbody id="corpo-feriados"></tbody>
                        </table>
                    </div>
                </div>
            </main>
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
                <button type="button" class="btn verde" id="btn-prog-exportar">Exportar</button>
            </div>
        </div>
    </div>

    <div class="cortina" id="cortina">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-form">
            <h2 id="titulo-form">{{ $abaRh === 'acessos' ? 'Novo acesso' : 'Novo colaborador' }}</h2>
            <form id="form-acesso" autocomplete="off">
                <input type="hidden" id="usuario-id">
                <div class="campo">
                    <label for="usuario-nome">Nome</label>
                    <input type="text" id="usuario-nome" maxlength="255" required>
                </div>
                <div class="grade-2">
                    <div class="campo">
                        <label for="usuario-login">CPF</label>
                        <input type="text" id="usuario-login" maxlength="14" inputmode="numeric" placeholder="000.000.000-00" autocomplete="off" required>
                    </div>
                    <div class="campo" id="grupo-senha">
                        <label for="usuario-senha">Senha</label>
                        <input type="password" id="usuario-senha" maxlength="255" autocomplete="new-password" placeholder="Opcional">
                    </div>
                </div>
                <div id="grupo-colaborador" class="somente-colaborador" @if($abaRh === 'acessos') hidden @endif>
                <div class="grade-2">
                    <div class="campo">
                        <label for="usuario-cargo">Cargo</label>
                        <select id="usuario-cargo">
                            <option value="">Selecione...</option>
                            @foreach($cargos as $valor => $rotulo)
                                <option value="{{ $valor }}">{{ $rotulo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="campo">
                        <label for="usuario-email">E-mail</label>
                        <input type="email" id="usuario-email" maxlength="255" autocomplete="off">
                    </div>
                </div>
                <div class="campo">
                    <label for="usuario-empresa">Empresa</label>
                    <div class="cc-linha">
                        <select id="usuario-empresa">
                            <option value="">Selecione...</option>
                            @foreach($empresas as $id => $nome)
                                <option value="{{ $id }}">{{ $nome }}</option>
                            @endforeach
                        </select>
                        @if($acessoTotal)
                            <button type="button" class="btn mini" id="btn-nova-empresa" title="Cadastrar empresa">+</button>
                        @endif
                    </div>
                </div>
                <div class="grade-2">
                    <div class="campo">
                        <label for="usuario-centro">Centro de custo</label>
                        <input type="text" id="usuario-centro" inputmode="numeric" maxlength="20" placeholder="Código">
                    </div>
                    <div class="campo">
                        <label for="usuario-cep">CEP</label>
                        <input type="text" id="usuario-cep" inputmode="numeric" maxlength="9" placeholder="00000-000">
                    </div>
                </div>
                <div class="campo">
                    <label for="usuario-endereco">Endereço</label>
                    <input type="text" id="usuario-endereco" maxlength="255">
                </div>
                <div class="grade-2">
                    <div class="campo">
                        <label for="usuario-bairro">Bairro</label>
                        <input type="text" id="usuario-bairro" maxlength="255">
                    </div>
                    <div class="campo">
                        <label for="usuario-cidade">Cidade</label>
                        <input type="text" id="usuario-cidade" maxlength="255">
                    </div>
                    <div class="campo">
                        <label for="usuario-uf">UF</label>
                        <select id="usuario-uf">
                            <option value="">Selecione...</option>
                            @foreach(['AC','AL','AM','AP','BA','CE','DF','ES','GO','MA','MG','MS','MT','PA','PB','PE','PI','PR','RJ','RN','RO','RR','RS','SC','SE','SP','TO'] as $uf)
                                <option value="{{ $uf }}">{{ $uf }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                </div>
                <div class="campo">
                    <label for="usuario-status">Status</label>
                    <select id="usuario-status">
                        <option value="1">Ativo</option>
                        <option value="0">Inativo</option>
                    </select>
                </div>
                <div class="campo">
                    <label for="usuario-perfil">Perfil</label>
                    <div class="cc-linha">
                        <select id="usuario-perfil">
                            <option value="">Selecione...</option>
                            @foreach($perfis as $chave => $rotulo)
                                <option value="{{ $chave }}">{{ $rotulo }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn mini" id="btn-novo-perfil" title="Perfis">+</button>
                    </div>
                </div>
                <div class="campo" id="grupo-menus-perfil">
                    <label>Acessos do perfil</label>
                    <p class="olho">Marcados conforme o perfil selecionado.</p>
                    <div class="menus">
                        @foreach($menus as $chave => $rotulo)
                            <label><input type="checkbox" name="menus" value="{{ $chave }}" disabled> {{ $rotulo }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="grade-2" id="grupo-auditoria" hidden>
                    <div class="campo">
                        <label for="usuario-login-criacao">Login de criação</label>
                        <input type="text" id="usuario-login-criacao" readonly>
                    </div>
                    <div class="campo">
                        <label for="usuario-criado">Data de criação</label>
                        <input type="text" id="usuario-criado" readonly>
                    </div>
                    <div class="campo">
                        <label for="usuario-alterado">Última alteração</label>
                        <input type="text" id="usuario-alterado" readonly>
                    </div>
                </div>
                <div class="rodape-form">
                    <button type="button" class="btn claro" id="btn-cancelar">Cancelar</button>
                    <button type="submit" class="btn" id="btn-salvar">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="cortina frente" id="cortina-cadastro">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-cadastro">
            <h2 id="titulo-cadastro">Nova empresa</h2>
            <form id="form-cadastro" autocomplete="off">
                <input type="hidden" id="cadastro-tipo">
                <input type="hidden" id="cadastro-id">
                <div class="campo">
                    <label for="cadastro-nome" id="rotulo-cadastro-nome">Nome</label>
                    <input id="cadastro-nome" maxlength="255" required>
                    <p class="olho" id="cadastro-status"></p>
                    <div class="sugestoes" id="cadastro-sugestoes"></div>
                </div>
                <div class="campo" id="grupo-cnpj">
                    <label for="cadastro-cnpj">CNPJ</label>
                    <input id="cadastro-cnpj" maxlength="18" placeholder="00.000.000/0000-00" inputmode="numeric">
                </div>
                <div class="rodape-form">
                    <button type="button" class="btn claro" id="btn-cancelar-cadastro">Cancelar</button>
                    <button type="submit" class="btn verde" id="btn-salvar-cadastro">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="cortina frente" id="cortina-perfil">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-perfil">
            <div id="painel-lista-perfil">
                <h2 id="titulo-perfil">Perfis</h2>
                <button type="button" class="btn" id="btn-perfil-novo">Adicionar perfil</button>
                <ul class="lista-perfil" id="lista-perfis"></ul>
                <div class="rodape-form">
                    <button type="button" class="btn claro" id="btn-fechar-perfil">Fechar</button>
                </div>
            </div>
            <form id="form-perfil" hidden autocomplete="off">
                <h2 id="titulo-form-perfil">Adicionar perfil</h2>
                <input type="hidden" id="perfil-id">
                <div class="campo">
                    <label for="perfil-nome">Nome do perfil</label>
                    <input id="perfil-nome" maxlength="255" required>
                </div>
                <div class="campo">
                    <label>Acessos do menu lateral</label>
                    <div class="menus">
                        @foreach($menus as $chave => $rotulo)
                            <label><input type="checkbox" name="menus-perfil" value="{{ $chave }}"> {{ $rotulo }}</label>
                        @endforeach
                    </div>
                </div>
                <p class="olho" id="perfil-status"></p>
                <div class="rodape-form">
                    <button type="button" class="btn claro" id="btn-voltar-perfil">Voltar</button>
                    <button type="submit" class="btn verde" id="btn-salvar-perfil">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        var perfis = @json($perfis);
        var acessosPerfil = @json($acessosPerfil);
        var urlLista = @json(route('site.acessos.listar'));
        var urlCriar = @json(route('site.acessos.criar'));
        var urlAtualizar = @json(route('site.acessos.atualizar', ['id' => '__ID__']));
        var urlBuscarEmpresa = @json(route('site.acessos.empresas.buscar'));
        var urlSalvarEmpresa = @json(route('site.acessos.empresas.salvar'));
        var urlBuscarPerfil = @json(route('site.acessos.perfis.buscar'));
        var urlSalvarPerfil = @json(route('site.acessos.perfis.salvar'));
        var token = document.querySelector('meta[name="csrf-token"]').content;
        var corpo = document.getElementById('corpo');
        var aviso = document.getElementById('aviso');
        var usuarios = [];
        var consultaSeq = 0;
        var listaPadraoAcesso = !consultaRh;
        var secaoAtual = @json($abaRh);

        function mostrarAviso(mensagem) {
            aviso.textContent = mensagem || '';
            aviso.style.display = mensagem ? 'block' : 'none';
        }

        function escapar(valor) {
            return String(valor == null ? '' : valor)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function renderizar() {
            document.getElementById('total').textContent = usuarios.length + (usuarios.length === 1 ? ' usuário' : ' usuários');
            var colunas = consultaRh ? 7 : 6;
            if (!usuarios.length) {
                corpo.innerHTML = '<tr><td class="vazio" colspan="' + colunas + '">Nenhum usuário encontrado.</td></tr>';
                return;
            }
            corpo.innerHTML = usuarios.map(function (item, indice) {
                var contrato = consultaRh
                    ? '<td class="centro"><button type="button" class="icone gerar-contrato-usuario" data-indice="' + indice + '" title="Gerar contrato">&#128196;</button></td>'
                    : '';
                return '<tr>' +
                    contrato +
                    '<td class="centro"><button type="button" class="icone editar" data-indice="' + indice + '" title="' + (consultaRh ? 'Editar colaborador' : 'Editar acesso') + '">&#9998;</button></td>' +
                    '<td>' + escapar(item.nome) + '</td>' +
                    '<td>' + escapar(item.cpf) + '</td>' +
                    '<td>' + escapar(item.empresa) + '</td>' +
                    '<td>' + (item.status ? 'Ativo' : 'Inativo') + '</td>' +
                    '<td>' + escapar(item.perfil_nome) + '</td>' +
                    '</tr>';
            }).join('');
        }

        function pesquisar() {
            var seq = ++consultaSeq;
            var params = new URLSearchParams({
                nome: document.getElementById('filtro-nome').value.trim(),
                login: document.getElementById('filtro-login').value.trim(),
                empresa: document.getElementById('filtro-empresa').value,
                perfil: document.getElementById('filtro-perfil').value,
                status: document.getElementById('filtro-status').value,
                acesso: document.getElementById('filtro-acesso').value
            });
            if (!consultaRh && listaPadraoAcesso) {
                params.set('padrao_acesso', '1');
            }
            return fetch(urlLista + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
                .then(function (resposta) { return resposta.json(); })
                .then(function (dados) {
                    if (seq !== consultaSeq) { return; }
                    usuarios = dados.usuarios || [];
                    renderizar();
                })
                .catch(function () { mostrarAviso('Erro ao consultar os usuários.'); });
        }

        function garantirOpcao(select, valor, texto, antesDe) {
            if (valor === '' || valor == null) { return; }
            var seletor = 'option[value="' + String(valor).replace(/"/g, '\\"') + '"]';
            if (!select.querySelector(seletor)) {
                var opcao = document.createElement('option');
                opcao.value = valor;
                opcao.textContent = texto || valor;
                var ancora = antesDe ? select.querySelector('option[value="' + antesDe + '"]') : null;
                if (ancora) { select.insertBefore(opcao, ancora); }
                else { select.appendChild(opcao); }
            }
        }

        function aplicarModoFormulario() {
            var cadastro = !!consultaRh;
            document.querySelectorAll('.somente-colaborador').forEach(function (el) {
                el.hidden = !cadastro;
            });
            document.getElementById('btn-adicionar').textContent = cadastro ? 'Novo colaborador' : 'Novo acesso';
        }
        function abrir(item) {
            var novo = !item || !item.id;
            var cadastro = !!consultaRh;
            aplicarModoFormulario();
            document.getElementById('titulo-form').textContent = cadastro
                ? (novo ? 'Novo colaborador' : 'Editar colaborador')
                : (novo ? 'Novo acesso' : 'Editar acesso');
            document.getElementById('usuario-id').value = novo ? '' : item.id;
            document.getElementById('usuario-nome').value = novo ? '' : (item.nome || '');
            document.getElementById('usuario-nome').readOnly = false;
            var campoLogin = document.getElementById('usuario-login');
            campoLogin.maxLength = 14;
            campoLogin.value = novo ? '' : cpfDoRegistro(item);
            campoLogin.readOnly = false;
            document.getElementById('grupo-senha').hidden = false;
            var campoSenha = document.getElementById('usuario-senha');
            campoSenha.type = 'password';
            campoSenha.value = novo ? '' : (item.senha || '');
            campoSenha.placeholder = novo ? 'Opcional' : (item.senha ? '' : (item.tem_senha ? 'Senha já cadastrada' : 'Opcional'));
            document.getElementById('usuario-cargo').value = '';
            if (!novo && item.cargo) {
                garantirOpcao(document.getElementById('usuario-cargo'), item.cargo, item.cargo);
                document.getElementById('usuario-cargo').value = item.cargo;
            }
            document.getElementById('usuario-email').value = novo ? '' : (item.email || '');
            document.getElementById('usuario-centro').value = novo ? '' : (item.centro_custo || '');
            document.getElementById('usuario-cep').value = novo ? '' : mascaraCep(item.cep || '');
            document.getElementById('usuario-endereco').value = novo ? '' : (item.endereco || '');
            document.getElementById('usuario-bairro').value = novo ? '' : (item.bairro || '');
            document.getElementById('usuario-cidade').value = novo ? '' : (item.cidade || '');
            document.getElementById('usuario-uf').value = novo ? '' : (item.uf || '');
            document.getElementById('grupo-auditoria').hidden = !cadastro || novo;
            document.getElementById('usuario-login-criacao').value = novo ? '' : (item.login_criacao || '');
            document.getElementById('usuario-criado').value = novo ? '' : (item.criado_em || '');
            document.getElementById('usuario-alterado').value = novo ? '' : (item.alterado_em || '');
            document.getElementById('usuario-status').value = novo || item.status ? '1' : '0';
            if (!novo && item.empresa_id) {
                garantirOpcao(document.getElementById('usuario-empresa'), item.empresa_id, item.empresa);
            }
            document.getElementById('usuario-empresa').value = novo ? '' : (item.empresa_id || '');
            var perfil = document.getElementById('usuario-perfil');
            if (!novo && item.perfil) {
                garantirOpcao(perfil, item.perfil, item.perfil_nome || item.perfil);
            }
            perfil.value = novo ? '' : (item.perfil || '');
            mostrarAcessosDoPerfil(perfil.value);
            document.getElementById('cortina').classList.add('aberta');
        }

        var todosMenus = @json(array_keys($menus));
        function mostrarAcessosDoPerfil(slug) {
            var liberados = slug ? (acessosPerfil[slug] || []) : todosMenus;
            document.querySelectorAll('input[name="menus"]').forEach(function (caixa) {
                caixa.checked = liberados.indexOf(caixa.value) !== -1;
                caixa.disabled = true;
            });
        }

        document.getElementById('filtros').addEventListener('submit', function (evento) {
            evento.preventDefault();
            listaPadraoAcesso = false;
            mostrarAviso('');
            pesquisar();
        });
        document.getElementById('btn-limpar').addEventListener('click', function () {
            document.getElementById('filtro-nome').value = '';
            document.getElementById('filtro-login').value = '';
            document.getElementById('filtro-empresa').value = '';
            document.getElementById('filtro-perfil').value = '';
            document.getElementById('filtro-status').value = '';
            document.getElementById('filtro-acesso').value = '';
            listaPadraoAcesso = !consultaRh;
            mostrarAviso('');
            pesquisar();
        });
        function mostrarAba(nome) {
            var contrato = nome === 'contrato';
            document.getElementById('aba-colaborador').classList.toggle('ativa', !contrato);
            document.getElementById('aba-colaborador').setAttribute('aria-selected', contrato ? 'false' : 'true');
            document.getElementById('aba-contrato').classList.toggle('ativa', contrato);
            document.getElementById('aba-contrato').setAttribute('aria-selected', contrato ? 'true' : 'false');
            document.getElementById('painel-colaborador').hidden = contrato;
            var painelContrato = document.getElementById('painel-contrato');
            if (painelContrato) painelContrato.hidden = !contrato;
            if (contrato && typeof carregarContratos === 'function') { carregarContratos(); }
        }
        document.getElementById('aba-colaborador').addEventListener('click', function () { mostrarAba('colaborador'); });
        document.getElementById('aba-contrato').addEventListener('click', function () { mostrarAba('contrato'); });
        function mostrarPrincipal(nome) {
            var colaboradores = nome === 'colaboradores';
            var feriados = nome === 'feriados';
            var mudou = secaoAtual !== nome;
            consultaRh = colaboradores;
            secaoAtual = nome;
            [
                ['aba-colaboradores', colaboradores],
                ['aba-acessos', nome === 'acessos'],
                ['aba-feriados', feriados]
            ].forEach(function (item) {
                var aba = document.getElementById(item[0]);
                aba.classList.toggle('ativa', item[1]);
                aba.setAttribute('aria-selected', item[1] ? 'true' : 'false');
            });
            document.getElementById('painel-rh-consulta').hidden = feriados;
            document.getElementById('painel-feriados').hidden = !feriados;
            var coluna = document.getElementById('col-contrato');
            if (coluna) coluna.hidden = !colaboradores;
            var olho = document.getElementById('olho-secao');
            if (olho) {
                olho.textContent = feriados
                    ? 'Feriados nacionais, estaduais e municipais de Quaraí, Alegrete e Manoel Viana'
                    : (colaboradores ? 'Consulta de usuários, cadastro e contrato MEI' : 'Consulta de usuários e perfis');
            }
            aplicarModoFormulario();
            if (feriados) {
                renderizarFeriados();
                return;
            }
            if (nome === 'acessos' && mudou) {
                listaPadraoAcesso = true;
            }
            if (colaboradores) {
                listaPadraoAcesso = false;
            }
            if (mudou) pesquisar();
            else renderizar();
        }
        var cidadesFeriado = ['Quaraí', 'Alegrete', 'Manoel Viana'];
        var feriadosMunicipais = {
            'Quaraí': [
                { mes: 4, dia: 8, descricao: 'Aniversário do município' },
                { movel: 'corpus', descricao: 'Corpus Christi' },
                { mes: 6, dia: 24, descricao: 'Dia do Padroeiro São João Batista' }
            ],
            'Alegrete': [
                { movel: 'corpus', descricao: 'Corpus Christi' },
                { mes: 12, dia: 8, descricao: 'Dia de Nossa Senhora da Conceição' }
            ],
            'Manoel Viana': [
                { mes: 2, dia: 2, descricao: 'Dia da Padroeira Nossa Senhora dos Navegantes' },
                { mes: 3, dia: 20, descricao: 'Aniversário do município' }
            ]
        };
        var feriadosExibidos = [];
        function pascoa(ano) {
            var a = ano % 19;
            var b = Math.floor(ano / 100);
            var c = ano % 100;
            var d = Math.floor(b / 4);
            var e = b % 4;
            var f = Math.floor((b + 8) / 25);
            var g = Math.floor((b - f + 1) / 3);
            var h = (19 * a + b - d - g + 15) % 30;
            var i = Math.floor(c / 4);
            var k = c % 4;
            var l = (32 + 2 * e + 2 * i - h - k) % 7;
            var m = Math.floor((a + 11 * h + 22 * l) / 451);
            var mes = Math.floor((h + l - 7 * m + 114) / 31);
            var dia = ((h + l - 7 * m + 114) % 31) + 1;
            return new Date(ano, mes - 1, dia);
        }
        function dataMovel(ano, tipo) {
            var base = pascoa(ano);
            var data = new Date(base.getFullYear(), base.getMonth(), base.getDate() + (tipo === 'sexta' ? -2 : 60));
            return { mes: data.getMonth() + 1, dia: data.getDate() };
        }
        function feriadosDoAno(ano) {
            var nacionais = [
                { mes: 1, dia: 1, descricao: 'Confraternização Universal' },
                { movel: 'sexta', descricao: 'Sexta-feira Santa' },
                { mes: 4, dia: 21, descricao: 'Tiradentes' },
                { mes: 5, dia: 1, descricao: 'Dia do Trabalho' },
                { mes: 9, dia: 7, descricao: 'Independência do Brasil' },
                { mes: 10, dia: 12, descricao: 'Nossa Senhora Aparecida' },
                { mes: 11, dia: 2, descricao: 'Finados' },
                { mes: 11, dia: 15, descricao: 'Proclamação da República' }
            ];
            if (ano >= 2024) nacionais.push({ mes: 11, dia: 20, descricao: 'Dia Nacional de Zumbi e da Consciência Negra' });
            nacionais.push({ mes: 12, dia: 25, descricao: 'Natal' });
            var estaduais = [{ mes: 9, dia: 20, descricao: 'Revolução Farroupilha' }];
            var cidadeFiltro = document.getElementById('feriado-cidade').value;
            var mapa = {};
            var lista = [];
            function incluir(item, tipo, cidade) {
                var data = item.movel ? dataMovel(ano, item.movel) : item;
                var textoData = String(data.dia).padStart(2, '0') + '/' + String(data.mes).padStart(2, '0') + '/' + ano;
                var nomesDia = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
                var semana = nomesDia[new Date(ano, data.mes - 1, data.dia).getDay()];
                var chave = textoData + '|' + tipo + '|' + item.descricao;
                if (!mapa[chave]) {
                    mapa[chave] = {
                        ordem: data.mes * 100 + data.dia,
                        data: textoData,
                        semana: semana.charAt(0).toUpperCase() + semana.slice(1),
                        tipo: tipo,
                        descricao: item.descricao,
                        cidades: {}
                    };
                    lista.push(mapa[chave]);
                }
                mapa[chave].cidades[cidade] = true;
            }
            cidadesFeriado.forEach(function (cidade) {
                nacionais.forEach(function (item) { incluir(item, 'Nacional', cidade); });
                estaduais.forEach(function (item) { incluir(item, 'Estadual', cidade); });
                (feriadosMunicipais[cidade] || []).forEach(function (item) { incluir(item, 'Municipal', cidade); });
            });
            lista.sort(function (a, b) { return a.ordem - b.ordem; });
            if (cidadeFiltro) {
                lista = lista.filter(function (item) { return item.cidades[cidadeFiltro]; });
            }
            var tipoFiltro = document.getElementById('feriado-tipo').value;
            if (tipoFiltro === 'nacional') {
                lista = lista.filter(function (item) { return item.tipo === 'Nacional'; });
            } else if (tipoFiltro === 'local') {
                lista = lista.filter(function (item) { return item.tipo === 'Municipal' || item.tipo === 'Estadual'; });
            }
            return lista;
        }
        function colunasCidade(item) {
            return cidadesFeriado.map(function (cidade) {
                return '<td class="centro">' + (item.cidades[cidade] ? 'Sim' : '') + '</td>';
            }).join('');
        }
        function avisoFeriados(mensagem) {
            var aviso = document.getElementById('aviso-feriados');
            aviso.textContent = mensagem || '';
            aviso.style.display = mensagem ? 'block' : 'none';
        }
        function renderizarFeriados() {
            var ano = parseInt(document.getElementById('feriado-ano').value, 10);
            if (!ano || ano < 2000 || ano > 2100) {
                feriadosExibidos = [];
                document.getElementById('corpo-feriados').innerHTML = '';
                document.getElementById('total-feriados').textContent = '';
                avisoFeriados('Informe um ano entre 2000 e 2100.');
                return;
            }
            avisoFeriados('');
            feriadosExibidos = feriadosDoAno(ano);
            document.getElementById('total-feriados').textContent = feriadosExibidos.length + (feriadosExibidos.length === 1 ? ' feriado' : ' feriados');
            document.getElementById('corpo-feriados').innerHTML = feriadosExibidos.map(function (item) {
                return '<tr><td>' + escapar(item.data) + '</td><td>' + escapar(item.semana) + '</td><td>' + escapar(item.tipo) + '</td><td>' + escapar(item.descricao) + '</td>' + colunasCidade(item) + '</tr>';
            }).join('');
        }
        function registrosExcelFeriados() {
            var ano = parseInt(document.getElementById('feriado-ano').value, 10);
            if (!ano || ano < 2000 || ano > 2100) return [];
            return feriadosDoAno(ano);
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
        function linhasPlanilhaFeriados(registros) {
            var linhas = [];
            registros.forEach(function (item) {
                var partes = String(item.data || '').split('/');
                var dia = parseInt(partes[0], 10);
                var mes = parseInt(partes[1], 10);
                var ano = parseInt(partes[2], 10);
                var serial = Math.round((Date.UTC(ano, mes - 1, dia) - Date.UTC(1899, 11, 30)) / 86400000);
                cidadesFeriado.forEach(function (cidade) {
                    if (!item.cidades[cidade]) return;
                    linhas.push({ unidade: '009', cidade: cidade, uf: 'RS', serial: serial, tipo: item.tipo });
                });
            });
            linhas.sort(function (a, b) {
                var cidade = a.cidade.localeCompare(b.cidade, 'pt-BR', { sensitivity: 'base' });
                if (cidade !== 0) return cidade;
                return a.serial - b.serial;
            });
            return linhas;
        }
        function celulaExcel(coluna, linha, valor, estilo, numero) {
            var ref = colunaExcel(coluna) + linha;
            if (numero) {
                return '<c r="' + ref + '" s="' + estilo + '"><v>' + valor + '</v></c>';
            }
            return '<c r="' + ref + '" t="inlineStr" s="' + estilo + '"><is><t xml:space="preserve">' + xmlExcel(valor) + '</t></is></c>';
        }
        function blobExcelFeriados(registros) {
            var ano = parseInt(document.getElementById('feriado-ano').value, 10);
            var titulo = 'Feriados ' + ano;
            var linhas = linhasPlanilhaFeriados(registros);
            var cabecalhos = ['Código\nUnidade', 'Cidade', 'UF', 'Data Feriado', 'Tipo Feriado\nMunicipal / Estadual / Nacional'];
            var xmlLinhas = [
                '<row r="1" ht="10.5" customHeight="1"/>',
                '<row r="2" ht="18" customHeight="1">' + celulaExcel(1, 2, titulo, 1, false) + '</row>',
                '<row r="3" ht="5.1" customHeight="1"/>',
                '<row r="4" ht="32.25" customHeight="1">' + cabecalhos.map(function (texto, indice) {
                    return celulaExcel(indice + 1, 4, texto, 2, false);
                }).join('') + '</row>'
            ];
            linhas.forEach(function (linha, indice) {
                var numero = indice + 5;
                xmlLinhas.push('<row r="' + numero + '" ht="15.75" customHeight="1">'
                    + celulaExcel(1, numero, linha.unidade, 3, false)
                    + celulaExcel(2, numero, linha.cidade, 3, false)
                    + celulaExcel(3, numero, linha.uf, 3, false)
                    + celulaExcel(4, numero, linha.serial, 4, true)
                    + celulaExcel(5, numero, linha.tipo, 3, false)
                    + '</row>');
            });
            var ultima = Math.max(5, linhas.length + 4);
            var larguras = [2.14, 14.29, 40.71, 10.71, 18.43, 42, 8.86];
            var colunasXml = larguras.map(function (largura, indice) {
                var numero = indice + 1;
                return '<col min="' + numero + '" max="' + numero + '" width="' + largura.toFixed(2) + '" customWidth="1"/>';
            }).join('');
            var filtro = linhas.length
                ? '<autoFilter ref="B4:F' + ultima + '"/>'
                    + '<sortState ref="B5:F' + ultima + '"><sortCondition ref="C5:C' + ultima + '"/></sortState>'
                : '';
            var validacao = linhas.length
                ? '<dataValidations count="1"><dataValidation type="list" allowBlank="1" showDropDown="0" showErrorMessage="1" sqref="F5:F' + ultima + '"><formula1>Planilha2!$B$2:$B$4</formula1></dataValidation></dataValidations>'
                : '';
            var planilha = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                + '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                + '<dimension ref="A1:G' + ultima + '"/>'
                + '<sheetFormatPr defaultRowHeight="15"/>'
                + '<cols>' + colunasXml + '</cols>'
                + '<sheetData>' + xmlLinhas.join('') + '</sheetData>'
                + filtro
                + '<mergeCells count="1"><mergeCell ref="B2:F2"/></mergeCells>'
                + validacao
                + '</worksheet>';
            var apoio = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                + '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
                + '<row r="2">' + celulaExcel(1, 2, 'Municipal', 0, false) + '</row>'
                + '<row r="3">' + celulaExcel(1, 3, 'Estadual', 0, false) + '</row>'
                + '<row r="4">' + celulaExcel(1, 4, 'Nacional', 0, false) + '</row>'
                + '</sheetData></worksheet>';
            var estilos = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                + '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                + '<numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/></numFmts>'
                + '<fonts count="3">'
                + '<font><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>'
                + '<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
                + '<font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
                + '</fonts>'
                + '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
                + '<fill><patternFill patternType="solid"><fgColor rgb="FF2F5396"/><bgColor indexed="64"/></patternFill></fill></fills>'
                + '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
                + '<border><left style="medium"><color rgb="FF8EA9DB"/></left><right style="medium"><color rgb="FF8EA9DB"/></right><top style="medium"><color rgb="FF8EA9DB"/></top><bottom style="medium"><color rgb="FF8EA9DB"/></bottom><diagonal/></border></borders>'
                + '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                + '<cellXfs count="5">'
                + '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                + '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="bottom"/></xf>'
                + '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
                + '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="bottom"/></xf>'
                + '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="bottom"/></xf>'
                + '</cellXfs></styleSheet>';
            var bytes = zipExcel([
                { nome: '[Content_Types].xml', conteudo: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>' },
                { nome: '_rels/.rels', conteudo: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' },
                { nome: 'xl/workbook.xml', conteudo: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' + xmlExcel(titulo) + '" sheetId="1" r:id="rId1"/><sheet name="Planilha2" sheetId="2" r:id="rId3"/></sheets></workbook>' },
                { nome: 'xl/_rels/workbook.xml.rels', conteudo: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/></Relationships>' },
                { nome: 'xl/styles.xml', conteudo: estilos },
                { nome: 'xl/worksheets/sheet1.xml', conteudo: planilha },
                { nome: 'xl/worksheets/sheet2.xml', conteudo: apoio }
            ]);
            return new Blob([bytes], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
        }
        var progressoExportacao = { timer: null, inicio: 0, estimado: 4, pct: 0, cancelado: false, arquivo: '' };
        function formatarDuracao(segundos) {
            var total = Math.max(0, Math.round(Number(segundos) || 0));
            if (total < 60) { return total + 's'; }
            var min = Math.floor(total / 60);
            var seg = total % 60;
            if (min < 60) { return min + 'm ' + seg + 's'; }
            return Math.floor(min / 60) + 'h ' + (min % 60) + 'm';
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
        function abrirProgressoFeriados() {
            if (!feriadosExibidos.length) renderizarFeriados();
            if (!feriadosExibidos.length) {
                avisoFeriados('Nenhum feriado na consulta para exportar.');
                return;
            }
            avisoFeriados('');
            var ano = document.getElementById('feriado-ano').value;
            var quantidade = linhasPlanilhaFeriados(feriadosExibidos).length;
            var bytes = 2500 + quantidade * 220;
            progressoExportacao.arquivo = 'Feriados ' + ano + '.xlsx';
            progressoExportacao.estimado = Math.max(4, Math.ceil(quantidade / 30));
            document.getElementById('prog-titulo').textContent = 'Gerar Excel dos feriados';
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
            document.getElementById('prog-acoes').hidden = false;
            document.getElementById('btn-prog-cancelar').disabled = false;
            document.getElementById('btn-prog-exportar').disabled = false;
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
            if (!window.showSaveFilePicker) { return Promise.resolve(null); }
            return window.showSaveFilePicker({
                suggestedName: progressoExportacao.arquivo,
                types: [{ description: 'Planilha Excel', accept: { 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': ['.xlsx'] } }]
            });
        }
        function iniciarExportacaoFeriados() {
            if (document.getElementById('btn-prog-exportar').disabled) { return; }
            document.getElementById('btn-prog-exportar').disabled = true;
            escolherLocalExcel().then(function (handle) {
                if (progressoExportacao.cancelado) { return; }
                document.getElementById('prog-acoes').hidden = true;
                iniciarTimerProgresso();
                return new Promise(function (resolve) { setTimeout(resolve, 40); }).then(function () {
                    if (progressoExportacao.cancelado) { return; }
                    var registros = registrosExcelFeriados();
                    feriadosExibidos = registros;
                    var blob = blobExcelFeriados(registros);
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
        document.getElementById('aba-colaboradores').addEventListener('click', function () { mostrarPrincipal('colaboradores'); });
        document.getElementById('aba-acessos').addEventListener('click', function () { mostrarPrincipal('acessos'); });
        document.getElementById('aba-feriados').addEventListener('click', function () { mostrarPrincipal('feriados'); });
        document.getElementById('form-feriados').addEventListener('submit', function (evento) {
            evento.preventDefault();
            renderizarFeriados();
        });
        document.getElementById('feriado-ano').addEventListener('change', renderizarFeriados);
        document.getElementById('feriado-cidade').addEventListener('change', renderizarFeriados);
        document.getElementById('feriado-tipo').addEventListener('change', renderizarFeriados);
        document.getElementById('btn-excel-feriados').addEventListener('click', abrirProgressoFeriados);
        document.getElementById('btn-prog-cancelar').addEventListener('click', fecharProgresso);
        document.getElementById('btn-prog-exportar').addEventListener('click', iniciarExportacaoFeriados);
        document.getElementById('cortina-progresso').addEventListener('click', function (evento) {
            if (evento.target === this && !progressoExportacao.timer) { fecharProgresso(); }
        });
        corpo.addEventListener('click', function (evento) {
            var gerar = evento.target.closest('.gerar-contrato-usuario');
            if (gerar) {
                var registro = usuarios[parseInt(gerar.getAttribute('data-indice'), 10)];
                try {
                    gerarContratoDoColaborador(registro || {});
                    mostrarAviso('');
                } catch (erro) {
                    mostrarAviso(erro.message || 'Erro ao gerar o contrato.');
                }
                return;
            }
            var botao = evento.target.closest('.editar');
            if (!botao) { return; }
            abrir(usuarios[parseInt(botao.getAttribute('data-indice'), 10)] || {});
        });
        document.getElementById('btn-cancelar').addEventListener('click', function () {
            document.getElementById('cortina').classList.remove('aberta');
        });
        document.getElementById('cortina').addEventListener('click', function (evento) {
            if (evento.target === this) { this.classList.remove('aberta'); }
        });
        document.getElementById('usuario-perfil').addEventListener('change', function () {
            mostrarAcessosDoPerfil(this.value);
        });
        document.getElementById('form-acesso').addEventListener('submit', function (evento) {
            evento.preventDefault();
            var id = document.getElementById('usuario-id').value;
            var corpoForm = {
                nome: document.getElementById('usuario-nome').value.trim(),
                perfil: document.getElementById('usuario-perfil').value,
                empresa: document.getElementById('usuario-empresa').value || null,
                status: document.getElementById('usuario-status').value === '1',
                centro_custo: document.getElementById('usuario-centro').value.trim() || null,
                cargo: document.getElementById('usuario-cargo').value,
                email: document.getElementById('usuario-email').value.trim(),
                cep: document.getElementById('usuario-cep').value.trim(),
                endereco: document.getElementById('usuario-endereco').value.trim(),
                bairro: document.getElementById('usuario-bairro').value.trim(),
                cidade: document.getElementById('usuario-cidade').value.trim(),
                uf: document.getElementById('usuario-uf').value
            };
            var senhaInformada = document.getElementById('usuario-senha').value;
            var cpfLogin = document.getElementById('usuario-login').value.trim();
            var digitosLogin = cpfLogin.replace(/\D/g, '');
            if (!corpoForm.nome) {
                mostrarAviso('Informe o nome.');
                return;
            }
            if (digitosLogin.length !== 11) {
                mostrarAviso('Informe o CPF com 11 números.');
                return;
            }
            corpoForm.login = cpfLogin;
            corpoForm.cadastro_completo = !!consultaRh;
            if (!consultaRh) {
                delete corpoForm.empresa;
                delete corpoForm.centro_custo;
                delete corpoForm.cargo;
                delete corpoForm.email;
                delete corpoForm.cep;
                delete corpoForm.endereco;
                delete corpoForm.bairro;
                delete corpoForm.cidade;
                delete corpoForm.uf;
            }
            if (senhaInformada.trim() !== '') {
                corpoForm.senha = senhaInformada;
            }
            var botao = document.getElementById('btn-salvar');
            botao.disabled = true;
            fetch(id ? urlAtualizar.replace('__ID__', encodeURIComponent(id)) : urlCriar, {
                method: id ? 'PUT' : 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(corpoForm)
            }).then(function (resposta) {
                return resposta.json().then(function (dados) { return { ok: resposta.ok, status: resposta.status, dados: dados }; });
            })
                .then(function (resultado) {
                    var mensagem = resultado.status === 429
                        ? 'Aguarde um instante e tente novamente.'
                        : ((resultado.dados && (resultado.dados.message || (resultado.dados.errors && Object.values(resultado.dados.errors)[0][0]))) || (resultado.ok ? 'Acesso atualizado.' : 'Erro ao salvar.'));
                    mostrarAviso(mensagem);
                    if (resultado.ok) {
                        document.getElementById('cortina').classList.remove('aberta');
                        pesquisar();
                    }
                })
                .catch(function () { mostrarAviso('Erro ao salvar o acesso.'); })
                .finally(function () { botao.disabled = false; });
        });

        function cpfDoRegistro(item) {
            var cpf = item && item.cpf && item.cpf !== '—' ? item.cpf : '';
            if (String(cpf).replace(/\D/g, '').length !== 11 && item && item.login && item.login !== '—') {
                cpf = item.login;
            }
            return mascaraCpf(cpf);
        }
        function mascaraCep(valor) {
            var d = String(valor || '').replace(/\D/g, '').slice(0, 8);
            if (d.length <= 5) { return d; }
            return d.slice(0, 5) + '-' + d.slice(5);
        }
        function mascaraCpf(valor) {
            var d = String(valor || '').replace(/\D/g, '').slice(0, 11);
            if (d.length <= 3) { return d; }
            if (d.length <= 6) { return d.slice(0, 3) + '.' + d.slice(3); }
            if (d.length <= 9) { return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6); }
            return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6, 9) + '-' + d.slice(9);
        }
        document.getElementById('usuario-login').addEventListener('input', function () {
            if (this.readOnly) { return; }
            this.value = mascaraCpf(this.value);
        });
        document.getElementById('usuario-cep').addEventListener('input', function () {
            this.value = mascaraCep(this.value);
        });
        document.getElementById('usuario-centro').addEventListener('input', function () {
            this.value = String(this.value || '').replace(/\D/g, '').slice(0, 20);
        });
        document.getElementById('btn-adicionar').addEventListener('click', function () { abrir(null); });

        function abrirCadastro(tipo) {
            document.getElementById('cadastro-tipo').value = tipo;
            document.getElementById('cadastro-id').value = '';
            document.getElementById('cadastro-nome').value = '';
            document.getElementById('cadastro-cnpj').value = '';
            document.getElementById('cadastro-status').textContent = '';
            document.getElementById('cadastro-sugestoes').innerHTML = '';
            document.getElementById('grupo-cnpj').hidden = tipo !== 'empresa';
            document.getElementById('titulo-cadastro').textContent = tipo === 'empresa' ? 'Nova empresa' : 'Novo perfil';
            document.getElementById('rotulo-cadastro-nome').textContent = tipo === 'empresa' ? 'Nome da empresa' : 'Nome do perfil';
            document.getElementById('cortina-cadastro').classList.add('aberta');
            document.getElementById('cadastro-nome').focus();
        }
        function fecharCadastro() {
            document.getElementById('cortina-cadastro').classList.remove('aberta');
        }
        function mascaraCnpj(valor) {
            var d = String(valor || '').replace(/\D/g, '').slice(0, 14);
            if (d.length <= 2) { return d; }
            if (d.length <= 5) { return d.slice(0, 2) + '.' + d.slice(2); }
            if (d.length <= 8) { return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5); }
            if (d.length <= 12) { return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8); }
            return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8, 12) + '-' + d.slice(12);
        }
        function buscarCadastro() {
            var tipo = document.getElementById('cadastro-tipo').value;
            var nome = document.getElementById('cadastro-nome').value.trim();
            document.getElementById('cadastro-id').value = '';
            if (!nome) {
                document.getElementById('cadastro-sugestoes').innerHTML = '';
                document.getElementById('cadastro-status').textContent = '';
                return;
            }
            var url = (tipo === 'empresa' ? urlBuscarEmpresa : urlBuscarPerfil) + '?nome=' + encodeURIComponent(nome);
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (resposta) { return resposta.json(); })
                .then(function (dados) {
                    if (document.getElementById('cadastro-nome').value.trim() !== nome) { return; }
                    var lista = (dados && dados.lista) || [];
                    document.getElementById('cadastro-sugestoes').innerHTML = lista.map(function (item) {
                        return '<button type="button" data-id="' + escapar(item.id) + '">' + escapar(item.nome) + '</button>';
                    }).join('');
                    if (dados && dados.dados && dados.dados.id) {
                        document.getElementById('cadastro-id').value = dados.dados.id;
                        document.getElementById('cadastro-status').textContent = tipo === 'empresa'
                            ? 'Esta empresa já existe e será selecionada.'
                            : 'Este perfil já existe e será selecionado.';
                    } else {
                        document.getElementById('cadastro-status').textContent = '';
                    }
                });
        }
        function aplicarCadastro(item) {
            if (!item || item.id == null || item.id === '') { return; }
            var tipo = document.getElementById('cadastro-tipo').value;
            if (tipo === 'empresa') {
                garantirOpcao(document.getElementById('usuario-empresa'), item.id, item.nome);
                garantirOpcao(document.getElementById('filtro-empresa'), item.id, item.nome, '__vazio');
                document.getElementById('usuario-empresa').value = String(item.id);
            } else {
                garantirOpcao(document.getElementById('usuario-perfil'), item.id, item.nome);
                garantirOpcao(document.getElementById('filtro-perfil'), item.id, item.nome, '__vazio');
                document.getElementById('usuario-perfil').value = String(item.id);
            }
        }
        var botaoNovaEmpresa = document.getElementById('btn-nova-empresa');
        if (botaoNovaEmpresa) botaoNovaEmpresa.addEventListener('click', function () { abrirCadastro('empresa'); });
        document.getElementById('btn-novo-perfil').addEventListener('click', abrirListaPerfis);
        document.getElementById('btn-cancelar-cadastro').addEventListener('click', fecharCadastro);
        document.getElementById('cortina-cadastro').addEventListener('click', function (evento) {
            if (evento.target === this) { fecharCadastro(); }
        });
        var buscaTimer = null;
        document.getElementById('cadastro-nome').addEventListener('input', function () {
            clearTimeout(buscaTimer);
            buscaTimer = setTimeout(buscarCadastro, 350);
        });
        document.getElementById('cadastro-cnpj').addEventListener('input', function () {
            this.value = mascaraCnpj(this.value);
        });
        document.getElementById('cadastro-sugestoes').addEventListener('click', function (evento) {
            var botao = evento.target.closest('button');
            if (!botao) { return; }
            document.getElementById('cadastro-nome').value = botao.textContent;
            document.getElementById('cadastro-id').value = botao.getAttribute('data-id');
            document.getElementById('cadastro-status').textContent = document.getElementById('cadastro-tipo').value === 'empresa'
                ? 'Esta empresa já existe e será selecionada.'
                : 'Este perfil já existe e será selecionado.';
        });
        document.getElementById('form-cadastro').addEventListener('submit', function (evento) {
            evento.preventDefault();
            var tipo = document.getElementById('cadastro-tipo').value;
            var idExistente = document.getElementById('cadastro-id').value;
            var nome = document.getElementById('cadastro-nome').value.trim();
            if (idExistente) {
                aplicarCadastro({ id: idExistente, nome: nome });
                fecharCadastro();
                return;
            }
            var botao = document.getElementById('btn-salvar-cadastro');
            botao.disabled = true;
            fetch(tipo === 'empresa' ? urlSalvarEmpresa : urlSalvarPerfil, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({
                    nome: nome,
                    cnpj: document.getElementById('cadastro-cnpj').value
                })
            }).then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                .then(function (resultado) {
                    if (!resultado.ok) {
                        document.getElementById('cadastro-status').textContent = (resultado.dados && resultado.dados.message) || 'Erro ao cadastrar.';
                        return;
                    }
                    aplicarCadastro(resultado.dados.dados);
                    fecharCadastro();
                })
                .catch(function () { document.getElementById('cadastro-status').textContent = 'Erro ao cadastrar.'; })
                .finally(function () { botao.disabled = false; });
        });

        var oficiais = ['master', 'parceiro', 'empresa', 'admin', 'user'];
        function renderListaPerfis() {
            var chaves = Object.keys(perfis);
            document.getElementById('lista-perfis').innerHTML = chaves.map(function (chave) {
                return '<li><button type="button" class="nome" data-id="' + escapar(chave) + '">' + escapar(perfis[chave]) + '</button>' +
                    '<button type="button" class="btn mini editar-perfil" data-id="' + escapar(chave) + '">Editar</button></li>';
            }).join('');
        }
        function abrirListaPerfis() {
            document.getElementById('painel-lista-perfil').hidden = false;
            document.getElementById('form-perfil').hidden = true;
            document.getElementById('perfil-status').textContent = '';
            renderListaPerfis();
            document.getElementById('cortina-perfil').classList.add('aberta');
        }
        function fecharListaPerfis() {
            document.getElementById('cortina-perfil').classList.remove('aberta');
        }
        function abrirFormPerfil(chave) {
            var novo = !chave;
            document.getElementById('painel-lista-perfil').hidden = true;
            document.getElementById('form-perfil').hidden = false;
            document.getElementById('titulo-form-perfil').textContent = novo ? 'Adicionar perfil' : 'Editar perfil';
            document.getElementById('perfil-id').value = novo ? '' : chave;
            document.getElementById('perfil-nome').value = novo ? '' : (perfis[chave] || '');
            document.getElementById('perfil-nome').readOnly = !novo && oficiais.indexOf(chave) !== -1;
            document.getElementById('perfil-status').textContent = '';
            var marcados = novo ? todosMenus : (acessosPerfil[chave] || []);
            document.querySelectorAll('input[name="menus-perfil"]').forEach(function (caixa) {
                caixa.checked = marcados.indexOf(caixa.value) !== -1;
            });
            document.getElementById('perfil-nome').focus();
        }
        function aplicarPerfilSalvo(item) {
            if (!item || !item.id) { return; }
            perfis[item.id] = item.nome;
            acessosPerfil[item.id] = item.menus || [];
            garantirOpcao(document.getElementById('usuario-perfil'), item.id, item.nome);
            garantirOpcao(document.getElementById('filtro-perfil'), item.id, item.nome, '__vazio');
            document.getElementById('usuario-perfil').value = String(item.id);
            mostrarAcessosDoPerfil(item.id);
        }
        document.getElementById('btn-fechar-perfil').addEventListener('click', fecharListaPerfis);
        document.getElementById('btn-perfil-novo').addEventListener('click', function () { abrirFormPerfil(''); });
        document.getElementById('btn-voltar-perfil').addEventListener('click', function () {
            document.getElementById('form-perfil').hidden = true;
            document.getElementById('painel-lista-perfil').hidden = false;
            renderListaPerfis();
        });
        document.getElementById('cortina-perfil').addEventListener('click', function (evento) {
            if (evento.target === this) { fecharListaPerfis(); }
        });
        document.getElementById('lista-perfis').addEventListener('click', function (evento) {
            var editar = evento.target.closest('.editar-perfil');
            var nome = evento.target.closest('.nome');
            if (editar) {
                abrirFormPerfil(editar.getAttribute('data-id'));
                return;
            }
            if (nome) {
                var id = nome.getAttribute('data-id');
                document.getElementById('usuario-perfil').value = id;
                mostrarAcessosDoPerfil(id);
                fecharListaPerfis();
            }
        });
        document.getElementById('form-perfil').addEventListener('submit', function (evento) {
            evento.preventDefault();
            var menus = Array.prototype.map.call(document.querySelectorAll('input[name="menus-perfil"]:checked'), function (caixa) {
                return caixa.value;
            });
            if (!menus.length) {
                document.getElementById('perfil-status').textContent = 'Marque ao menos um acesso do menu.';
                return;
            }
            var botao = document.getElementById('btn-salvar-perfil');
            botao.disabled = true;
            fetch(urlSalvarPerfil, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({
                    id: document.getElementById('perfil-id').value,
                    nome: document.getElementById('perfil-nome').value.trim(),
                    menus: menus
                })
            }).then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                .then(function (resultado) {
                    if (!resultado.ok) {
                        document.getElementById('perfil-status').textContent = (resultado.dados && resultado.dados.message) || 'Erro ao salvar o perfil.';
                        return;
                    }
                    aplicarPerfilSalvo(resultado.dados.dados);
                    fecharListaPerfis();
                })
                .catch(function () { document.getElementById('perfil-status').textContent = 'Erro ao salvar o perfil.'; })
                .finally(function () { botao.disabled = false; });
        });

        if (!document.getElementById('painel-feriados').hidden) {
            renderizarFeriados();
        }
        if (!document.getElementById('painel-colaborador').hidden) {
            pesquisar();
        }
    </script>
</body>
</html>
