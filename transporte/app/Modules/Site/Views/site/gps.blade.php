<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comercial — KSI Transporte</title>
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
        .topo-interno, .bloco { max-width: 1120px; margin: 0 auto; padding: 16px; }
        .topo-interno { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        h1 { margin: 0; font-size: 28px; }
        .btn { border: 0; border-radius: 999px; background: var(--orange); color: #fff; font: inherit; font-weight: 700; padding: 10px 16px; cursor: pointer; }
        .btn.azul { background: #1d6fe8; }
        .btn:disabled { opacity: .7; cursor: wait; }
        .filtros { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
        .campo { display: flex; flex-direction: column; gap: 4px; min-width: 160px; flex: 1 1 160px; }
        label { font-weight: 700; font-size: 14px; }
        input, select { width: 100%; border: 1px solid var(--line); border-radius: 10px; background: #071a4a; color: #fff; font: inherit; padding: 10px 12px; }
        .aviso { display: none; margin: 12px 0 0; color: #ffb4a2; font-weight: 700; }
        .resultado { margin-top: 18px; }
        .titulo-resultado { color: var(--orange-2); font-weight: 700; margin: 0 0 12px; }
        .corpo { display: flex; gap: 12px; align-items: stretch; }
        .lista { width: 280px; flex: 0 0 280px; max-height: 640px; overflow: auto; }
        .empresa { padding: 10px; border: 1px solid var(--line); border-radius: 10px; margin-bottom: 8px; background: var(--card); cursor: pointer; }
        .empresa.selecionada { border-color: var(--orange); }
        .empresa strong { display: block; }
        .empresa span { display: block; color: var(--muted); font-size: 13px; }
        .detalhe { flex: 1; min-width: 0; }
        .ficha { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; margin-bottom: 12px; }
        .ficha-topo { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 12px; }
        .ficha-topo .ficha { flex: 1; margin-bottom: 0; }
        .botoes-ficha { display: flex; flex-direction: column; gap: 8px; }
        .mapas { display: flex; gap: 8px; height: 420px; }
        .mapa { flex: 1; min-width: 0; display: flex; flex-direction: column; border: 1px solid var(--line); border-radius: 12px; overflow: hidden; background: #061433; }
        .mapa .rotulo { padding: 6px 10px; font-size: 13px; font-weight: 700; color: var(--orange-2); }
        .mapa iframe { flex: 1; width: 100%; border: 0; background: #061433; }
        .sem-foto { flex: 1; display: none; align-items: center; justify-content: center; text-align: center; color: var(--muted); padding: 12px; }
        .sem-foto.visivel { display: flex; }
        .abas { display: flex; align-items: flex-end; gap: 6px; margin: 0 0 0 14px; flex-wrap: wrap; }
        .aba { position: relative; top: 1px; border: 1px solid var(--line); border-bottom: 0; border-radius: 12px 12px 0 0; background: #0a1c46; color: var(--muted); font: inherit; font-weight: 700; padding: 10px 22px; cursor: pointer; }
        .aba.ativa { background: var(--card); color: #fff; border-color: var(--orange); border-bottom: 1px solid var(--card); z-index: 1; }
        .painel-aba { display: none; }
        .painel-aba.visivel { display: block; }
        #painel-gps.visivel { border: 1px solid var(--orange); border-radius: 0 12px 12px 12px; background: var(--card); padding: 16px; }
        @include('site.partials.carta-estilos')
        @media (max-width: 760px) {
            .casca { flex-direction: column; }
            .menu-lateral { width: auto; flex-basis: auto; flex-direction: row; flex-wrap: wrap; border-right: 0; border-bottom: 3px solid var(--orange); }
            .corpo, .mapas, .ficha { flex-direction: column; display: flex; height: auto; }
            .lista { width: 100%; flex-basis: auto; max-height: 220px; }
            .mapa { height: 240px; }
        }
    </style>
</head>
<body>
    <div class="casca">
        @include('site.menu', ['ativo' => 'gps'])
        <div class="miolo">
            <header class="topo">
                <div class="topo-interno">
                    <h1>Comercial</h1>
                    <form method="post" action="{{ route('site.acesso.sair') }}">
                        @csrf
                        <button class="btn" type="submit">Sair</button>
                    </form>
                </div>
            </header>
            <main class="bloco">
                <div class="abas" role="tablist">
                    <button type="button" class="aba ativa" data-aba="gps" role="tab" aria-selected="true">GPS</button>
                    <button type="button" class="aba" data-aba="declaracao" role="tab" aria-selected="false">Declaração</button>
                </div>
                <div class="painel-aba visivel" id="painel-gps">
                <form class="filtros" id="form-gps" autocomplete="off">
                    <div class="campo">
                        <label for="cidade">Cidade</label>
                        <select id="cidade">
                            <option value="">Todas</option>
                            <option value="alegrete">Alegrete</option>
                            <option value="quarai">Quaraí</option>
                            <option value="manoel_viana">Manoel Viana</option>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="nome">Nome da empresa</label>
                        <input id="nome" maxlength="255">
                    </div>
                    <div class="campo">
                        <label for="bairro">Bairro</label>
                        <input id="bairro" maxlength="120">
                    </div>
                    <div class="campo">
                        <label for="categoria">Categoria</label>
                        <select id="categoria">
                            <option value="">Todas</option>
                            <option>Farmácia</option>
                            <option>Supermercado</option>
                            <option>Mercado</option>
                            <option>Padaria</option>
                            <option>Açougue</option>
                            <option>Restaurante</option>
                            <option>Lanchonete</option>
                            <option>Café</option>
                            <option>Bar</option>
                            <option>Posto</option>
                            <option>Hotel</option>
                            <option>Clínica</option>
                            <option>Hospital</option>
                            <option>Banco</option>
                            <option>Oficina</option>
                            <option>Loja</option>
                            <option>Empresa</option>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="fonte">Fonte</label>
                        <select id="fonte">
                            <option value="">Todas</option>
                            <option>Google</option>
                            <option>Nosso Guia</option>
                            <option>GuiaPJ</option>
                            <option>Inteligue</option>
                            <option value="CNPJ">CNPJ</option>
                        </select>
                    </div>
                    <div class="campo">
                        <label for="cep">CEP</label>
                        <input id="cep" maxlength="9" placeholder="00000-000" inputmode="numeric">
                    </div>
                    <button class="btn" type="submit" id="pesquisar">Pesquisar</button>
                    <button class="btn azul" type="button" id="limpar">Limpar</button>
                </form>
                <p class="aviso" id="aviso"></p>
                <section class="resultado" id="resultado" hidden>
                    <p class="titulo-resultado" id="titulo-resultado"></p>
                    <div id="corpo"></div>
                </section>
                </div>
                <div class="painel-aba painel-documento" id="painel-declaracao">
                    <p class="intro-carta">Declaração de natureza e valor de conteúdo. Os campos da carta podem ser editados antes da impressão.</p>
                    @include('site.partials.declaracao-carta')
                    <div class="acoes-carta">
                        <button type="button" class="btn" id="imprimir-carta">Imprimir</button>
                        <button type="button" class="btn azul" id="limpar-carta">Limpar</button>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script>
        (function () {
            var empresas = [];
            var aviso = document.getElementById('aviso');
            var resultado = document.getElementById('resultado');
            var corpo = document.getElementById('corpo');

            function texto(valor) {
                return valor ? String(valor) : '';
            }

            function contato(valor) {
                return texto(valor) || 'Não informado';
            }

            function escapar(valor) {
                return texto(valor).replace(/[&<>"']/g, function (caractere) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[caractere];
                });
            }

            function coordenada(valor) {
                var numero = Number(valor);
                return isFinite(numero) ? numero.toFixed(6) : '';
            }

            function enderecoBusca(empresa) {
                var endereco = texto(empresa.endereco);
                var bairro = texto(empresa.bairro);
                var partes = [];
                if (endereco) partes.push(endereco);
                if (bairro && endereco.toLowerCase().indexOf(bairro.toLowerCase()) === -1) partes.push(bairro);
                if (empresa.cidade) partes.push(empresa.cidade);
                partes.push('RS');
                if (empresa.cep) partes.push(empresa.cep);
                var local = partes.filter(Boolean).join(', ');
                if (empresa.nome && local) return empresa.nome + ', ' + local;
                if (local) return local;
                var lat = coordenada(empresa.lat);
                var lng = coordenada(empresa.lng);
                if (lat && lng) return lat + ',' + lng;
                return [empresa.nome, empresa.cidade, 'RS'].filter(Boolean).join(', ');
            }

            function linha(rotulo, valor) {
                return '<div><strong>' + escapar(rotulo) + ':</strong> ' + escapar(contato(valor)) + '</div>';
            }

            function ficha(empresa) {
                var html = '<div class="ficha">' +
                    '<div>' + linha('Empresa', empresa.nome) + linha('Razão social', empresa.razao) + linha('Categoria', empresa.categoria) + linha('Cidade', empresa.cidade) + linha('Bairro', empresa.bairro) + '</div>' +
                    '<div>' + linha('Endereço', empresa.endereco) + linha('CEP', empresa.cep) + linha('Telefone', empresa.telefone) + linha('E-mail', empresa.email) + linha('CNPJ', empresa.cnpj) + '</div>' +
                    '</div>';
                if (empresa.situacao && empresa.situacao !== 'ATIVA') html += '<div><strong>Situação:</strong> ' + escapar(empresa.situacao) + '</div>';
                html += '<div><strong>Cadastro:</strong> ' + escapar(empresa.fonte || 'Google') + '</div>';
                return html;
            }

            function mostrarMapa(empresa) {
                document.getElementById('mapa').src = 'https://www.google.com/maps/embed?origin=mfe&pb=!1m3!2m1!1s' + encodeURIComponent(enderecoBusca(empresa)) + '!6i17';
                var lat = coordenada(empresa.lat);
                var lng = coordenada(empresa.lng);
                var foto = document.getElementById('foto');
                var semFoto = document.getElementById('sem-foto');
                if (lat && lng) {
                    foto.src = 'https://www.google.com/maps/embed?origin=mfe&pb=!6m6!1m5!2m2!1d' + lat + '!2d' + lng + '!4f0!5f0';
                    foto.hidden = false;
                    semFoto.classList.remove('visivel');
                } else {
                    foto.hidden = true;
                    foto.src = 'about:blank';
                    semFoto.classList.add('visivel');
                }
            }

            function selecionar(indice) {
                var empresa = empresas[indice];
                if (!empresa) return;
                window.empresaGpsSelecionada = empresa;
                corpo.querySelectorAll('.empresa').forEach(function (item, posicao) {
                    item.classList.toggle('selecionada', posicao === indice);
                });
                document.getElementById('ficha').innerHTML = ficha(empresa);
                mostrarMapa(empresa);
            }

            function mostrar(resposta) {
                empresas = (resposta && resposta.empresas) || [];
                var total = resposta && resposta.total != null ? Number(resposta.total) : empresas.length;
                var titulo = empresas.length + (empresas.length === 1 ? ' empresa encontrada' : ' empresas encontradas');
                if (total > empresas.length) {
                    titulo = empresas.length + ' de ' + total.toLocaleString('pt-BR') + ' empresas. Refine o nome, o bairro ou o CEP para localizar as demais.';
                } else if (resposta && resposta.message && !empresas.length) {
                    titulo = resposta.message;
                }
                document.getElementById('titulo-resultado').textContent = titulo;
                if (!empresas.length) {
                    corpo.innerHTML = '<p>Nenhuma empresa encontrada para esta pesquisa.</p>';
                    resultado.hidden = false;
                    return;
                }
                var lista = empresas.map(function (empresa, indice) {
                    return '<button type="button" class="empresa' + (indice === 0 ? ' selecionada' : '') + '" data-indice="' + indice + '">' +
                        '<strong>' + escapar(empresa.nome) + '</strong>' +
                        '<span>' + escapar(empresa.razao && empresa.razao !== empresa.nome ? empresa.razao : (empresa.fonte || 'Google')) + '</span>' +
                        (empresa.cnpj ? '<span>CNPJ: ' + escapar(empresa.cnpj) + '</span>' : '') +
                        '<span>' + escapar([empresa.cidade, empresa.bairro].filter(Boolean).join(' · ')) + '</span>' +
                        '</button>';
                }).join('');
                window.empresaGpsSelecionada = empresas[0];
                corpo.innerHTML = '<div class="corpo"><div class="lista">' + lista + '</div><div class="detalhe"><div class="ficha-topo"><div id="ficha">' + ficha(empresas[0]) + '</div><div class="botoes-ficha"><button type="button" class="btn" data-abrir-cotacao>Nova cotação</button></div></div><div class="mapas"><div class="mapa"><div class="rotulo">Localização pelo endereço cadastrado</div><iframe id="mapa" title="Localização no mapa" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe></div><div class="mapa"><div class="rotulo">Foto do local</div><iframe id="foto" title="Foto do local" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe><div id="sem-foto" class="sem-foto">Foto do local não disponível para esta empresa.</div></div></div></div></div>';
                mostrarMapa(empresas[0]);
                resultado.hidden = false;
            }

            document.getElementById('cep').addEventListener('input', function () {
                var digitos = this.value.replace(/\D/g, '').slice(0, 8);
                this.value = digitos.length > 5 ? digitos.slice(0, 5) + '-' + digitos.slice(5) : digitos;
            });

            document.getElementById('limpar').addEventListener('click', function () {
                document.getElementById('form-gps').reset();
                empresas = [];
                window.empresaGpsSelecionada = null;
                aviso.style.display = 'none';
                resultado.hidden = true;
                corpo.innerHTML = '';
            });

            corpo.addEventListener('click', function (evento) {
                var item = evento.target.closest('.empresa');
                if (!item) return;
                selecionar(parseInt(item.getAttribute('data-indice'), 10) || 0);
            });

            document.getElementById('form-gps').addEventListener('submit', function (evento) {
                evento.preventDefault();
                var cidade = document.getElementById('cidade').value;
                var nome = document.getElementById('nome').value.trim();
                var bairro = document.getElementById('bairro').value.trim();
                var categoria = document.getElementById('categoria').value;
                var fonte = document.getElementById('fonte').value;
                var cep = document.getElementById('cep').value.replace(/\D/g, '');
                if (!cidade && !nome && !bairro && !categoria && !fonte && !cep) {
                    aviso.textContent = 'Informe ao menos um filtro: cidade, empresa, bairro, categoria, fonte ou CEP.';
                    aviso.style.display = 'block';
                    return;
                }
                var botao = document.getElementById('pesquisar');
                botao.disabled = true;
                botao.textContent = 'Pesquisando...';
                aviso.style.display = 'none';
                var consulta = new URLSearchParams({ cidade_id: cidade, nome: nome, bairro: bairro, categoria: categoria, fonte: fonte, cep: cep });
                fetch(@json(route('site.gps.pesquisar')) + '?' + consulta.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function (resposta) {
                    return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; });
                }).then(function (resultadoBusca) {
                    if (!resultadoBusca.ok) {
                        aviso.textContent = (resultadoBusca.dados && resultadoBusca.dados.message) || 'Não foi possível pesquisar.';
                        aviso.style.display = 'block';
                        return;
                    }
                    mostrar(resultadoBusca.dados || {});
                }).catch(function () {
                    aviso.textContent = 'Não foi possível pesquisar.';
                    aviso.style.display = 'block';
                }).finally(function () {
                    botao.disabled = false;
                    botao.textContent = 'Pesquisar';
                });
            });
        })();
        (function () {
            var abas = document.querySelectorAll('.abas .aba');
            function mostrar(nome) {
                abas.forEach(function (botao) {
                    var ativa = botao.getAttribute('data-aba') === nome;
                    botao.classList.toggle('ativa', ativa);
                    botao.setAttribute('aria-selected', ativa ? 'true' : 'false');
                });
                document.querySelectorAll('.painel-aba').forEach(function (painel) {
                    painel.classList.toggle('visivel', painel.id === 'painel-' + nome);
                });
            }
            abas.forEach(function (botao) {
                botao.addEventListener('click', function () {
                    mostrar(botao.getAttribute('data-aba'));
                });
            });
            if (new URLSearchParams(window.location.search).get('aba') === 'declaracao') {
                mostrar('declaracao');
            }
        })();
    </script>
    @include('site.partials.carta-script')
    @include('site.partials.abrir-cotacao')
</body>
</html>
