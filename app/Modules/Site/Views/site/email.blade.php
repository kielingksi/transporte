<div id="bloco-email">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
        #bloco-email [hidden] { display: none !important; }
        #bloco-email .olho { margin: 4px 0 0; color: var(--muted); }
        #bloco-email .btn { border: 0; border-radius: 999px; background: var(--orange); color: #fff; font: inherit; font-weight: 700; padding: 10px 16px; cursor: pointer; }
        #bloco-email .btn.claro { background: transparent; border: 1px solid var(--line); }
        #bloco-email .btn.azul { background: #1d6fe8; }
        #bloco-email .btn:disabled { opacity: .7; cursor: wait; }
        #bloco-email .consulta { margin-top: 16px; }
        #bloco-email .linha-abas { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        #bloco-email .abas { display: flex; align-items: flex-end; gap: 6px; margin: 0 0 0 14px; }
        #bloco-email .aba { position: relative; top: 1px; border: 1px solid var(--line); border-bottom: 0; border-radius: 12px 12px 0 0; background: #0a1c46; color: var(--muted); font: inherit; font-weight: 700; padding: 10px 22px; cursor: pointer; }
        #bloco-email .aba.ativa { background: var(--card); color: #fff; border-color: var(--orange); border-bottom: 1px solid var(--card); z-index: 1; }
        #bloco-email .tabela-wrap { overflow: auto; border: 1px solid var(--orange); border-radius: 0 12px 12px 12px; background: var(--card); padding: 16px; }
        #bloco-email .grade { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        #bloco-email .campo { display: flex; flex-direction: column; gap: 6px; }
        #bloco-email .campo.largo { grid-column: 1 / -1; }
        #bloco-email label { font-weight: 700; font-size: 14px; }
        #bloco-email input, #bloco-email select, #bloco-email textarea { width: 100%; border: 1px solid var(--line); border-radius: 10px; background: #071a4a; color: #fff; font: inherit; padding: 10px 12px; }
        #bloco-email textarea { min-height: 140px; resize: vertical; }
        #bloco-email .senha-mascara { position: relative; }
        #bloco-email .senha-mascara input { padding-right: 46px; }
        #bloco-email .ver-senha { position: absolute; top: 0; right: 0; width: 44px; height: 100%; border: 0; background: transparent; color: var(--muted); cursor: pointer; }
        #bloco-email .ver-senha[aria-pressed="true"] { color: #fff; }
        #bloco-email .aviso { display: none; margin: 0 0 12px; color: #ffb4a2; font-weight: 700; }
        #bloco-email .ok { display: none; margin: 0 0 12px; color: #b7f0cb; font-weight: 700; }
        #bloco-email table { width: 100%; border-collapse: collapse; min-width: 720px; }
        #bloco-email th, #bloco-email td { padding: 10px 12px; border-bottom: 1px solid var(--line); text-align: left; }
        #bloco-email th { color: var(--muted); font-size: 13px; }
        #bloco-email tr.nao-lida td { font-weight: 700; }
        #bloco-email tr.mensagem { cursor: pointer; }
        #bloco-email .vazio { padding: 24px; text-align: center; color: var(--muted); }
        #bloco-email .leitura { margin-top: 14px; border: 1px solid var(--line); border-radius: 12px; padding: 14px; }
        #bloco-email .leitura h2 { margin: 0 0 8px; font-size: 20px; }
        #bloco-email .leitura pre { white-space: pre-wrap; font: inherit; margin: 12px 0 0; }
        #bloco-email .rodape-form { display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px; }
        #bloco-email .cortina { position: fixed; inset: 0; background: rgba(0,0,0,.55); display: none; align-items: center; justify-content: center; padding: 16px; z-index: 30; }
        #bloco-email .cortina.aberta { display: flex; }
        #bloco-email .caixa { width: min(760px, 100%); background: var(--card); border: 1px solid var(--line); border-radius: 16px; padding: 18px; max-height: 92vh; overflow: auto; }
        #bloco-email .caixa h2 { margin: 0 0 14px; font-size: 22px; }
        @media (max-width: 760px) {
            #bloco-email .grade { grid-template-columns: 1fr; }
        }
    </style>
    <div id="painel-email" class="painel-aba{{ ($abaAtendimento ?? 'cotacao') === 'email' ? ' visivel' : '' }}">
        <div class="topo-interno">
            <div>
                <h2 class="titulo-painel">E-mail</h2>
                <p class="olho">Conta usada na área restrita</p>
            </div>
        </div>
        <div class="bloco">
                <div class="consulta">
                    <div class="linha-abas">
                        <div class="abas" role="tablist">
                            <button type="button" class="aba{{ $aba === 'entrada' ? ' ativa' : '' }}" data-aba="entrada">Caixa de entrada</button>
                            <button type="button" class="aba{{ $aba === 'saida' ? ' ativa' : '' }}" data-aba="saida">Caixa de saída</button>
                        </div>
                        <button class="btn" type="button" id="btn-dados">Dados do e-mail</button>
                    </div>
                    <p class="ok" id="pagina-ok"></p>

                    <div class="tabela-wrap" id="painel-entrada" @if($aba !== 'entrada') hidden @endif>
                        <p class="aviso" id="entrada-aviso"></p>
                        <div id="entrada-lista"></div>
                        <div class="leitura" id="entrada-leitura" hidden></div>
                    </div>

                    <div class="tabela-wrap" id="painel-saida" @if($aba !== 'saida') hidden @endif>
                        <p class="ok" id="saida-ok"></p>
                        <p class="aviso" id="saida-aviso"></p>
                        <form id="form-envio" autocomplete="off">
                            <div class="grade">
                                <div class="campo">
                                    <label for="envio-para">Para</label>
                                    <input id="envio-para" type="email" maxlength="190" required>
                                </div>
                                <div class="campo">
                                    <label for="envio-assunto">Assunto</label>
                                    <input id="envio-assunto" maxlength="180" required>
                                </div>
                                <div class="campo largo">
                                    <label for="envio-corpo">Mensagem</label>
                                    <textarea id="envio-corpo" maxlength="20000" required></textarea>
                                </div>
                            </div>
                            <div class="rodape-form">
                                <button class="btn azul" type="submit" id="enviar-email">Enviar</button>
                            </div>
                        </form>
                        <div id="saida-lista" style="margin-top: 16px;"></div>
                        <div class="leitura" id="saida-leitura" hidden></div>
                    </div>
                </div>
        </div>
    </div>

    <div class="cortina" id="cortina-conta">
        <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-conta">
            <h2 id="titulo-conta">Dados do e-mail</h2>
            <p class="aviso" id="cadastro-aviso"></p>
            <form id="form-conta" autocomplete="off">
                            <div class="grade">
                                <div class="campo">
                                    <label for="email-nome">Nome de exibição</label>
                                    <input id="email-nome" maxlength="120" value="{{ $conta['nome'] ?? '' }}">
                                </div>
                                <div class="campo">
                                    <label for="email-endereco">E-mail</label>
                                    <input id="email-endereco" type="email" maxlength="190" required value="{{ $conta['email'] ?? '' }}">
                                </div>
                                <div class="campo">
                                    <label for="email-usuario">Usuário</label>
                                    <input id="email-usuario" maxlength="190" placeholder="Se vazio, usa o e-mail" value="{{ $conta['usuario'] ?? '' }}">
                                </div>
                                <div class="campo">
                                    <label for="email-senha">Senha</label>
                                    <div class="senha-mascara">
                                        <input id="email-senha" type="password" maxlength="255" autocomplete="new-password" value="{{ $conta['senha'] ?? '' }}" placeholder="{{ !empty($conta['tem_senha']) && empty($conta['senha']) ? 'Senha já cadastrada' : 'Informe a senha' }}">
                                        <button class="ver-senha" type="button" id="ver-senha" aria-label="Mostrar senha" aria-pressed="false"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                    </div>
                                </div>
                                <div class="campo">
                                    <label for="imap-servidor">Servidor de entrada</label>
                                    <input id="imap-servidor" maxlength="190" required value="{{ $conta['imap_servidor'] ?? '' }}" placeholder="imap.provedor.com">
                                </div>
                                <div class="campo">
                                    <label for="imap-porta">Porta de entrada</label>
                                    <input id="imap-porta" type="number" min="1" max="65535" required value="{{ $conta['imap_porta'] ?? 993 }}">
                                </div>
                                <div class="campo">
                                    <label for="imap-seguranca">Segurança da entrada</label>
                                    <select id="imap-seguranca">
                                        @foreach(['ssl' => 'SSL', 'tls' => 'TLS', 'nenhuma' => 'Nenhuma'] as $valor => $rotulo)
                                            <option value="{{ $valor }}" @selected(($conta['imap_seguranca'] ?? 'ssl') === $valor)>{{ $rotulo }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="campo">
                                    <label for="smtp-servidor">Servidor de saída</label>
                                    <input id="smtp-servidor" maxlength="190" required value="{{ $conta['smtp_servidor'] ?? '' }}" placeholder="smtp.provedor.com">
                                </div>
                                <div class="campo">
                                    <label for="smtp-porta">Porta de saída</label>
                                    <input id="smtp-porta" type="number" min="1" max="65535" required value="{{ $conta['smtp_porta'] ?? 587 }}">
                                </div>
                                <div class="campo">
                                    <label for="smtp-seguranca">Segurança da saída</label>
                                    <select id="smtp-seguranca">
                                        @foreach(['tls' => 'TLS', 'ssl' => 'SSL', 'nenhuma' => 'Nenhuma'] as $valor => $rotulo)
                                            <option value="{{ $valor }}" @selected(($conta['smtp_seguranca'] ?? 'tls') === $valor)>{{ $rotulo }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="rodape-form">
                                <button class="btn claro" type="button" id="fechar-conta">Fechar</button>
                                <button class="btn" type="submit" id="salvar-conta">Salvar</button>
                            </div>
                        </form>
        </div>
    </div>
    <script>
        (function () {
            var token = document.querySelector('meta[name="csrf-token"]').content;
            var urls = {
                salvar: @json(route('site.email.salvar')),
                entrada: @json(route('site.email.entrada')),
                saida: @json(route('site.email.saida')),
                mensagem: @json(route('site.email.mensagem')),
                enviar: @json(route('site.email.enviar'))
            };
            var carregado = { entrada: false, saida: false };

            function aviso(id, texto) {
                var el = document.getElementById(id);
                el.textContent = texto || '';
                el.style.display = texto ? 'block' : 'none';
            }

            function abaAtiva() {
                var botao = document.querySelector('#bloco-email .aba.ativa');
                return botao ? botao.getAttribute('data-aba') : 'entrada';
            }

            function mostrarAba(nome) {
                document.querySelectorAll('#bloco-email .aba').forEach(function (botao) {
                    var ativa = botao.getAttribute('data-aba') === nome;
                    botao.classList.toggle('ativa', ativa);
                });
                ['entrada', 'saida'].forEach(function (aba) {
                    document.getElementById('painel-' + aba).hidden = aba !== nome;
                });
                carregar(nome);
            }

            function mascaraSenha(visivel) {
                var campo = document.getElementById('email-senha');
                var botao = document.getElementById('ver-senha');
                campo.type = visivel ? 'text' : 'password';
                botao.setAttribute('aria-pressed', visivel ? 'true' : 'false');
                botao.setAttribute('aria-label', visivel ? 'Ocultar senha' : 'Mostrar senha');
                botao.querySelector('i').className = visivel ? 'fas fa-eye-slash' : 'fas fa-eye';
            }

            function abrirConta() {
                aviso('cadastro-aviso', '');
                document.getElementById('cortina-conta').classList.add('aberta');
            }

            function fecharConta() {
                document.getElementById('cortina-conta').classList.remove('aberta');
                mascaraSenha(false);
                aviso('cadastro-aviso', '');
            }

            function tabela(mensagens, pasta) {
                if (!mensagens.length) {
                    return '<p class="vazio">Nenhuma mensagem na ' + (pasta === 'saida' ? 'caixa de saída' : 'caixa de entrada') + '.</p>';
                }
                return '<table><thead><tr><th>' + (pasta === 'saida' ? 'Para' : 'De') + '</th><th>Assunto</th><th>Data</th></tr></thead><tbody>' +
                    mensagens.map(function (item) {
                        var quem = pasta === 'saida' ? item.para : item.de;
                        return '<tr class="mensagem' + (item.lida ? '' : ' nao-lida') + '" data-pasta="' + pasta + '" data-numero="' + item.numero + '">' +
                            '<td>' + escapar(quem || '') + '</td><td>' + escapar(item.assunto || '') + '</td><td>' + escapar(item.data || '') + '</td></tr>';
                    }).join('') + '</tbody></table>';
            }

            function escapar(texto) {
                return String(texto).replace(/[&<>"']/g, function (letra) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[letra];
                });
            }

            function carregar(pasta) {
                aviso(pasta + '-aviso', '');
                document.getElementById(pasta + '-leitura').hidden = true;
                fetch(urls[pasta], { headers: { 'Accept': 'application/json' } })
                    .then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                    .then(function (resultado) {
                        var mensagens = (resultado.dados && resultado.dados.mensagens) || [];
                        if (!resultado.ok && !mensagens.length) {
                            document.getElementById(pasta + '-lista').innerHTML = '';
                            aviso(pasta + '-aviso', (resultado.dados && resultado.dados.message) || 'Não foi possível consultar a caixa.');
                            return;
                        }
                        document.getElementById(pasta + '-lista').innerHTML = tabela(mensagens, pasta);
                        if (!resultado.ok) aviso(pasta + '-aviso', (resultado.dados && resultado.dados.message) || 'Não foi possível consultar a caixa.');
                        carregado[pasta] = true;
                    })
                    .catch(function () { aviso(pasta + '-aviso', 'Não foi possível consultar a caixa.'); });
            }

            function abrirMensagem(pasta, numero) {
                var leitura = document.getElementById(pasta + '-leitura');
                leitura.hidden = false;
                leitura.innerHTML = '<p class="olho">Abrindo mensagem...</p>';
                fetch(urls.mensagem + '?pasta=' + encodeURIComponent(pasta) + '&numero=' + encodeURIComponent(numero), { headers: { 'Accept': 'application/json' } })
                    .then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                    .then(function (resultado) {
                        var item = resultado.dados && resultado.dados.mensagem;
                        if (!resultado.ok || !item) {
                            leitura.innerHTML = '<p class="aviso" style="display:block;">' + escapar((resultado.dados && resultado.dados.message) || 'Não foi possível abrir a mensagem.') + '</p>';
                            return;
                        }
                        leitura.innerHTML = '<h2>' + escapar(item.assunto || '') + '</h2>' +
                            '<p class="olho">De: ' + escapar(item.de || '') + '<br>Para: ' + escapar(item.para || '') + '<br>' + escapar(item.data || '') + '</p>' +
                            '<pre>' + escapar(item.corpo || '') + '</pre>';
                    })
                    .catch(function () { leitura.innerHTML = '<p class="aviso" style="display:block;">Não foi possível abrir a mensagem.</p>'; });
            }

            document.querySelectorAll('#bloco-email .aba').forEach(function (botao) {
                botao.addEventListener('click', function () { mostrarAba(botao.getAttribute('data-aba')); });
            });
            document.getElementById('btn-dados').addEventListener('click', abrirConta);
            document.getElementById('fechar-conta').addEventListener('click', fecharConta);
            document.getElementById('cortina-conta').addEventListener('click', function (evento) {
                if (evento.target === this) fecharConta();
            });
            document.addEventListener('keydown', function (evento) {
                if (evento.key === 'Escape') fecharConta();
            });
            document.getElementById('ver-senha').addEventListener('click', function () {
                mascaraSenha(document.getElementById('email-senha').type === 'password');
            });
            document.getElementById('form-conta').addEventListener('submit', function (evento) {
                evento.preventDefault();
                var botao = document.getElementById('salvar-conta');
                botao.disabled = true;
                aviso('cadastro-aviso', '');
                aviso('pagina-ok', '');
                fetch(urls.salvar, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({
                        nome: document.getElementById('email-nome').value.trim(),
                        email: document.getElementById('email-endereco').value.trim(),
                        usuario: document.getElementById('email-usuario').value.trim(),
                        senha: document.getElementById('email-senha').value,
                        imap_servidor: document.getElementById('imap-servidor').value.trim(),
                        imap_porta: document.getElementById('imap-porta').value,
                        imap_seguranca: document.getElementById('imap-seguranca').value,
                        smtp_servidor: document.getElementById('smtp-servidor').value.trim(),
                        smtp_porta: document.getElementById('smtp-porta').value,
                        smtp_seguranca: document.getElementById('smtp-seguranca').value
                    })
                }).then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                    .then(function (resultado) {
                        if (!resultado.ok) {
                            aviso('cadastro-aviso', (resultado.dados && (resultado.dados.message || (resultado.dados.errors && Object.values(resultado.dados.errors)[0][0]))) || 'Não foi possível salvar.');
                            return;
                        }
                        fecharConta();
                        aviso('pagina-ok', resultado.dados.message || 'Dados do e-mail salvos.');
                        carregado.entrada = false;
                        carregado.saida = false;
                        carregar(abaAtiva());
                    })
                    .catch(function () { aviso('cadastro-aviso', 'Não foi possível salvar.'); })
                    .finally(function () { botao.disabled = false; });
            });
            document.getElementById('form-envio').addEventListener('submit', function (evento) {
                evento.preventDefault();
                var botao = document.getElementById('enviar-email');
                botao.disabled = true;
                aviso('saida-aviso', '');
                aviso('saida-ok', '');
                fetch(urls.enviar, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({
                        para: document.getElementById('envio-para').value.trim(),
                        assunto: document.getElementById('envio-assunto').value.trim(),
                        corpo: document.getElementById('envio-corpo').value.trim()
                    })
                }).then(function (resposta) { return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; }); })
                    .then(function (resultado) {
                        if (!resultado.ok) {
                            aviso('saida-aviso', (resultado.dados && (resultado.dados.message || (resultado.dados.errors && Object.values(resultado.dados.errors)[0][0]))) || 'Não foi possível enviar.');
                            return;
                        }
                        document.getElementById('form-envio').reset();
                        aviso('saida-ok', resultado.dados.message || 'E-mail enviado.');
                        carregar('saida');
                    })
                    .catch(function () { aviso('saida-aviso', 'Não foi possível enviar.'); })
                    .finally(function () { botao.disabled = false; });
            });
            ['entrada', 'saida'].forEach(function (pasta) {
                document.getElementById(pasta + '-lista').addEventListener('click', function (evento) {
                    var linha = evento.target.closest('.mensagem');
                    if (!linha) return;
                    abrirMensagem(linha.getAttribute('data-pasta'), linha.getAttribute('data-numero'));
                });
            });
            carregar(@json($aba));
        })();
    </script>
</div>
