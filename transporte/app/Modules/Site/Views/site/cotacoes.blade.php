<div id="bloco-cotacao">
<style>
        #bloco-cotacao .resumo { flex-direction: column; align-items: stretch; padding-bottom: 0; }
        #bloco-cotacao .total { margin: 0; font-size: 22px; font-weight: 700; color: var(--orange-2); }
        #bloco-cotacao .periodo { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; width: 100%; }
        #bloco-cotacao .periodo label { font-size: 13px; }
        #bloco-cotacao .periodo input { width: 160px; }
        #bloco-cotacao .periodo input.largo { width: 190px; }
        #bloco-cotacao .periodo .rotulo-doc { display: flex; align-items: center; justify-content: space-between; gap: 8px; width: 190px; }
        #bloco-cotacao .periodo .rotulo-doc select { width: auto; font-size: 13px; font-weight: 700; padding: 2px 8px; }
        #bloco-cotacao .btn.azul { background: #1d6fe8; }
        #bloco-cotacao .aviso-periodo { margin: 8px 16px 0; color: #ffb4a2; font-weight: 700; }
        #bloco-cotacao .acoes { display: flex; gap: 8px; flex-wrap: wrap; }
        #bloco-cotacao .btn { border: 0; border-radius: 999px; background: var(--orange); color: #fff; font: inherit; font-weight: 700; padding: 10px 16px; cursor: pointer; text-decoration: none; }
        #bloco-cotacao .btn.claro { background: transparent; border: 2px solid rgba(255,255,255,.45); }
        #bloco-cotacao .consulta { margin-top: 16px; }
        #bloco-cotacao .abas { display: flex; align-items: flex-end; gap: 6px; margin: 0 0 0 14px; flex-wrap: wrap; }
        #bloco-cotacao .aba { position: relative; top: 1px; border: 1px solid var(--line); border-bottom: 0; border-radius: 12px 12px 0 0; background: #0a1c46; color: var(--muted); font: inherit; font-weight: 700; padding: 10px 22px; cursor: pointer; }
        #bloco-cotacao .aba.ativa { background: var(--card); color: #fff; border-color: var(--orange); border-bottom: 1px solid var(--card); z-index: 1; }
        #bloco-cotacao table { width: 100%; border-collapse: collapse; min-width: 860px; background: var(--card); }
        #bloco-cotacao th, #bloco-cotacao td { padding: 12px 10px; border-bottom: 1px solid var(--line); text-align: left; vertical-align: top; }
        #bloco-cotacao th { color: var(--orange-2); background: #061433; }
        #bloco-cotacao .consulta .tabela-box { margin-top: 0; overflow: auto; border: 1px solid var(--orange); border-radius: 0 12px 12px 12px; background: var(--card); }
        #bloco-cotacao .vazio { color: var(--orange-2); font-weight: 700; }
        #bloco-cotacao .tabela-box .vazio { padding: 24px; }
        #bloco-cotacao .alteracao { color: var(--muted); font-size: 14px; }
        #bloco-cotacao .modal { position: fixed; inset: 0; z-index: 20; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(5,15,44,.78); }
        #bloco-cotacao .modal.aberto { display: flex; }
        #bloco-cotacao .painel { width: min(860px, 100%); max-height: 92vh; overflow: auto; background: var(--card); border: 1px solid var(--orange); border-radius: 16px; padding: 22px; }
        #bloco-cotacao .grade { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        #bloco-cotacao .campo { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
        #bloco-cotacao .campo.largo, #bloco-cotacao .medidas { grid-column: 1 / -1; }
        #bloco-cotacao .medidas { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; }
        #bloco-cotacao label { font-weight: 700; font-size: 14px; }
        #bloco-cotacao input, #bloco-cotacao select, #bloco-cotacao textarea { width: 100%; border: 1px solid var(--line); border-radius: 10px; background: #071a4a; color: #fff; font: inherit; padding: 10px 12px; }
        #bloco-cotacao textarea { min-height: 88px; resize: vertical; }
        #bloco-cotacao input:disabled, #bloco-cotacao select:disabled, #bloco-cotacao textarea:disabled { opacity: .6; }
        #bloco-cotacao .empresa, #bloco-cotacao .modo { margin: 0; color: var(--orange-2); font-size: 14px; }
        #bloco-cotacao .erro { color: #ffb4a2; font-size: 13px; }
        #bloco-cotacao .aviso { display: none; color: #ffb4a2; font-weight: 700; }
        #bloco-cotacao .ok { display: none; color: var(--orange-2); font-weight: 700; }
        @media (max-width: 760px) { #bloco-cotacao .grade, #bloco-cotacao .medidas { grid-template-columns: 1fr; } }
    </style>
    <div id="painel-cotacao" class="painel-aba{{ ($abaAtendimento ?? 'cotacao') === 'cotacao' ? ' visivel' : '' }}">
        <div class="topo-interno resumo">
            <p class="total" id="total-registros">Total: 0 registros</p>
            <form class="periodo" id="form-consulta">
                <div class="campo">
                    <label for="data_inicio">Data inicial</label>
                    <input id="data_inicio" type="date">
                </div>
                <div class="campo">
                    <label for="data_fim">Data final</label>
                    <input id="data_fim" type="date">
                </div>
                <div class="campo">
                    <div class="rotulo-doc">
                        <label for="filtro_cnpj">Remetente</label>
                        <select id="filtro_tipo_remetente" aria-label="Tipo de documento do remetente">
                            <option value="cnpj">CNPJ</option>
                            <option value="cpf">CPF</option>
                        </select>
                    </div>
                    <input id="filtro_cnpj" class="largo" inputmode="numeric" placeholder="00.000.000/0000-00" maxlength="18" autocomplete="off">
                </div>
                <div class="campo">
                    <label for="filtro_telefone">Telefone contato</label>
                    <input id="filtro_telefone" inputmode="numeric" placeholder="(00) 00000-0000" maxlength="15" autocomplete="off">
                </div>
                <button class="btn" type="submit">Pesquisar</button>
                <button class="btn azul" type="button" id="limpar">Limpar</button>
                <button class="btn" type="button" data-abrir-cotacao>Nova cotação</button>
            </form>
        </div>
        <p class="aviso-periodo" id="aviso-periodo" hidden>A data inicial deve ser anterior ou igual à data final.</p>
        <h2 class="titulo-painel">Cotações registradas</h2>
    <div class="bloco">
        <p class="ok" id="salvo">Registro atualizado.</p>
        @if($registros->isEmpty())
            <p class="vazio">Nenhuma cotação registrada.</p>
        @else
            <div class="consulta">
            <div class="abas" role="tablist">
                <button class="aba ativa" type="button" data-status="pendente">Pendente <span class="qtd"></span></button>
                <button class="aba" type="button" data-status="confirmada">Confirmada <span class="qtd"></span></button>
                <button class="aba" type="button" data-status="coleta realizada">Coleta realizada <span class="qtd"></span></button>
                <button class="aba" type="button" data-status="envio realizado">Envio realizado <span class="qtd"></span></button>
                <button class="aba" type="button" data-status="perdida">Perdida <span class="qtd"></span></button>
                <button class="aba" type="button" data-status="">Todas <span class="qtd"></span></button>
            </div>
            <div class="tabela-box">
            <p class="vazio" id="vazio-aba" hidden>Nenhum registro neste status.</p>
                <table>
                    <thead>
                        <tr>
                            <th>Protocolo</th>
                            <th>Data</th>
                            <th>Nome</th>
                            <th>Razão social remetente</th>
                            <th>Telefone</th>
                            <th>Volumes</th>
                            <th>Transportadora</th>
                            <th>Status</th>
                            <th>Alteração</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="lista">
                        @foreach($registros as $registro)
                            <tr data-id="{{ $registro['id'] }}" data-status="{{ $registro['status'] }}" data-registro="{{ $registro['registrada_data'] }}" data-cnpj="{{ preg_replace('/\D/', '', $registro['cnpj_remetente']) }}" data-telefone="{{ preg_replace('/\D/', '', $registro['telefone_contato']) }}" @if($registro['status'] !== 'pendente') hidden @endif>
                                <td>{{ $registro['id'] }}</td>
                                <td>{{ $registro['registrada_em'] }}</td>
                                <td class="nome">{{ $registro['nome_contato'] }}</td>
                                <td class="remetente">{{ ($registro['empresa_remetente']['encontrado'] ?? false) ? $registro['empresa_remetente']['razao_social'] : '—' }}</td>
                                <td class="telefone">{{ $registro['telefone_contato'] }}</td>
                                <td class="volume">{{ $registro['volume'] !== null && $registro['volume'] !== '' ? $registro['volume'] : '—' }}</td>
                                <td class="transportadora">{{ $registro['transportadora'] ?: '—' }}</td>
                                <td class="status">{{ $registro['status_rotulo'] }}</td>
                                <td class="alteracao">{{ $registro['alterado_em'] ? trim($registro['alterado_em'].($registro['alterado_nome'] ? ' · '.$registro['alterado_nome'] : '')) : '—' }}</td>
                                <td><button class="btn js-editar" type="button" data-id="{{ $registro['id'] }}">Editar</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            </div>
        @endif
    </div>

    <div class="modal" id="modal-editar" hidden>
        <div class="painel" role="dialog" aria-modal="true" aria-labelledby="titulo-editar">
            <h2 id="titulo-editar">Editar cotação</h2>
            <p class="modo" id="modo-edicao"></p>
            <p class="aviso" id="aviso-editar"></p>
            <form id="form-editar">
                <input type="hidden" id="registro_id">
                <div class="grade" id="bloco-cadastro">
                    <div class="campo"><label for="nome_contato">Nome de contato</label><input id="nome_contato"><span class="erro" data-erro="nome_contato"></span></div>
                    <div class="campo"><label for="telefone_contato">Telefone</label><input id="telefone_contato"><span class="erro" data-erro="telefone_contato"></span></div>
                    <div class="campo">
                        <label for="cnpj_remetente">Remetente</label>
                        <select id="tipo_pessoa_remetente"><option value="cnpj">CNPJ</option><option value="cpf">CPF</option></select>
                        <input id="cnpj_remetente">
                        <p class="empresa" id="empresa-remetente"></p>
                        <span class="erro" data-erro="cnpj_remetente"></span>
                    </div>
                    <div class="campo">
                        <label for="cnpj_destinatario">Destinatário</label>
                        <select id="tipo_pessoa_destinatario"><option value="cnpj">CNPJ</option><option value="cpf">CPF</option></select>
                        <input id="cnpj_destinatario">
                        <p class="empresa" id="empresa-destinatario"></p>
                        <span class="erro" data-erro="cnpj_destinatario"></span>
                    </div>
                    <div class="campo"><label for="cep_remetente">CEP remetente</label><input id="cep_remetente"><span class="erro" data-erro="cep_remetente"></span></div>
                    <div class="campo"><label for="cep_destinatario">CEP destinatário</label><input id="cep_destinatario"><span class="erro" data-erro="cep_destinatario"></span></div>
                    <div class="campo"><label for="tipo_documento">Documento da carga</label><select id="tipo_documento"><option value="nfe">NFe de transferência</option><option value="declaracao">Declaração até R$ 2.500</option></select></div>
                    <div class="campo"><label for="numero_documento">Número da NFe</label><input id="numero_documento"><span class="erro" data-erro="numero_documento"></span></div>
                    <div class="campo"><label for="valor_nfe">Valor da NFe (R$)</label><input id="valor_nfe" inputmode="decimal" maxlength="18" placeholder="0,00"><span class="erro" data-erro="valor_nfe"></span></div>
                    <div class="campo"><label for="volume">Volume</label><input id="volume" type="number" inputmode="numeric" min="1" max="99999" step="1" placeholder="0"><span class="erro" data-erro="volume"></span></div>
                    <div class="medidas">
                        <div class="campo"><label for="comprimento">Comprimento (cm)</label><input id="comprimento" inputmode="decimal" maxlength="16" placeholder="0,00"><span class="erro" data-erro="comprimento"></span></div>
                        <div class="campo"><label for="largura">Largura (cm)</label><input id="largura" inputmode="decimal" maxlength="16" placeholder="0,00"><span class="erro" data-erro="largura"></span></div>
                        <div class="campo"><label for="altura">Altura (cm)</label><input id="altura" inputmode="decimal" maxlength="16" placeholder="0,00"><span class="erro" data-erro="altura"></span></div>
                        <div class="campo"><label for="peso">Peso (kg)</label><input id="peso" inputmode="decimal" maxlength="16" placeholder="0,00"><span class="erro" data-erro="peso"></span></div>
                        <div class="campo"><label for="cubagem">Cubagem (m³)</label><input id="cubagem" readonly></div>
                    </div>
                </div>
                <div class="grade" style="margin-top: 12px;">
                    <div class="campo">
                        <label for="transportadora">Transportadora</label>
                        <select id="transportadora">
                            <option value="">Selecione</option>
                            <option value="TW">TW</option>
                            <option value="RTE">RTE</option>
                            <option value="CS">CS</option>
                            <option value="VOP">VOP</option>
                            <option value="BBM">BBM</option>
                        </select>
                        <span class="erro" data-erro="transportadora"></span>
                    </div>
                    <div class="campo">
                        <label for="status">Status</label>
                        <select id="status">
                            <option value="pendente">Pendente</option>
                            <option value="confirmada">Confirmada</option>
                            <option value="coleta realizada">Coleta realizada</option>
                            <option value="envio realizado">Envio realizado</option>
                            <option value="perdida">Perdida</option>
                        </select>
                        <span class="erro" data-erro="status"></span>
                    </div>
                    <div class="campo largo" id="grupo-detalhes">
                        <label for="detalhes">Detalhes da solicitação</label>
                        <textarea id="detalhes" maxlength="2000"></textarea>
                        <span class="erro" data-erro="detalhes"></span>
                    </div>
                    <div class="campo" id="grupo-coleta">
                        <label for="data_coleta">Data de coleta *</label>
                        <input id="data_coleta" type="date">
                        <span class="erro" data-erro="data_coleta"></span>
                    </div>
                    <div class="campo" id="grupo-envio">
                        <label for="data_envio">Data de envio *</label>
                        <input id="data_envio" type="date">
                        <span class="erro" data-erro="data_envio"></span>
                    </div>
                </div>
                <p class="alteracao" id="ultima-alteracao"></p>
                <p id="conta-cubagem"></p>
                <button class="btn" type="submit" id="salvar">Salvar</button>
                <button class="btn claro" type="button" id="fechar-editar">Fechar</button>
            </form>
        </div>
    </div>
    <script>
        (function () {
            var registros = @json($registros);
            var porId = {};
            var aberto = null;
            var filtro = '';
            var consulta = { inicio: '', fim: '', cnpj: '', telefone: '' };
            registros.forEach(function (item) { porId[String(item.id)] = item; });
            var modal = document.getElementById('modal-editar');
            var form = document.getElementById('form-editar');
            var aviso = document.getElementById('aviso-editar');
            var campos = ['nome_contato','telefone_contato','cnpj_remetente','cnpj_destinatario','cep_remetente','cep_destinatario','numero_documento','valor_nfe','volume','comprimento','largura','altura','peso'];

            function numero(valor) {
                valor = String(valor || '').trim().replace(/\s/g, '');
                var virgula = valor.lastIndexOf(',');
                var ponto = valor.lastIndexOf('.');
                if (virgula >= 0 && virgula > ponto) valor = valor.replace(/\./g, '').replace(',', '.');
                else if (ponto >= 0 && virgula >= 0) valor = valor.replace(/,/g, '');
                else if (virgula >= 0) valor = valor.replace(/\./g, '').replace(',', '.');
                else if (/^\d{1,3}(\.\d{3})+$/.test(valor)) valor = valor.replace(/\./g, '');
                var n = parseFloat(valor);
                return isFinite(n) ? n : 0;
            }

            function formatarNumero(valor, casas) {
                var fixo = Math.abs(valor).toFixed(casas).split('.');
                fixo[0] = fixo[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                return (valor < 0 ? '-' : '') + fixo[0] + ',' + fixo[1];
            }

            function mascaraDecimal(valor) {
                var digitosValor = String(valor || '').replace(/\D/g, '').replace(/^0+/, '').slice(0, 11);
                if (!digitosValor) return '';
                while (digitosValor.length < 3) digitosValor = '0' + digitosValor;
                var inteiro = digitosValor.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                return inteiro + ',' + digitosValor.slice(-2);
            }

            function aplicarDecimal(input, aoMudar) {
                input.addEventListener('input', function () {
                    var cursor = input.selectionStart || 0;
                    var noFim = cursor >= input.value.length;
                    var digitosAntes = input.value.slice(0, cursor).replace(/\D/g, '').length;
                    var formatado = mascaraDecimal(input.value);
                    input.value = formatado;
                    var posicao = formatado.length;
                    if (!noFim) {
                        posicao = 0;
                        var vistos = 0;
                        while (posicao < formatado.length && vistos < digitosAntes) {
                            if (/\d/.test(formatado.charAt(posicao))) vistos++;
                            posicao++;
                        }
                    }
                    input.setSelectionRange(posicao, posicao);
                    if (aoMudar) aoMudar();
                });
            }

            function atualizarCubagem() {
                var c = numero(document.getElementById('comprimento').value);
                var l = numero(document.getElementById('largura').value);
                var a = numero(document.getElementById('altura').value);
                var cubagem = c > 0 && l > 0 && a > 0 ? (c * l * a) / 1000000 : 0;
                document.getElementById('cubagem').value = cubagem ? formatarNumero(cubagem, 3) : '';
                document.getElementById('conta-cubagem').textContent = cubagem ? (formatarNumero(c, 2) + ' × ' + formatarNumero(l, 2) + ' × ' + formatarNumero(a, 2) + ' ÷ 1.000.000 = ' + formatarNumero(cubagem, 3) + ' m³') : '';
            }

            function textoEmpresa(info, tipo) {
                if (tipo !== 'cnpj') return '';
                if (!info || !info.encontrado) return 'CNPJ não encontrado na base de cadastro PJ.';
                return 'Razão social: ' + info.razao_social + ' · Cidade: ' + (info.cidade || 'não informada');
            }

            function aplicarCampos() {
                if (!aberto) return;
                var livre = aberto.status === 'pendente';
                var selecionado = document.getElementById('status').value;
                document.querySelectorAll('#bloco-cadastro input, #bloco-cadastro select').forEach(function (el) {
                    if (el.id !== 'cubagem') el.disabled = !livre;
                });
                document.getElementById('transportadora').disabled = !livre;
                document.getElementById('grupo-detalhes').hidden = selecionado === 'pendente';
                document.getElementById('grupo-coleta').hidden = selecionado !== 'coleta realizada';
                document.getElementById('grupo-envio').hidden = selecionado !== 'envio realizado';
                document.getElementById('data_coleta').required = selecionado === 'coleta realizada';
                document.getElementById('data_envio').required = selecionado === 'envio realizado';
                var texto = livre
                    ? 'Status pendente: todos os campos podem ser editados.'
                    : 'Neste status é possível alterar o status e os detalhes da solicitação.';
                if (selecionado === 'coleta realizada') texto += ' A data de coleta é obrigatória.';
                if (selecionado === 'envio realizado') texto += ' A data de envio é obrigatória.';
                document.getElementById('modo-edicao').textContent = texto;
            }

            function consultarEmpresa(lado) {
                var tipo = document.getElementById('tipo_pessoa_' + lado).value;
                var destino = document.getElementById('empresa-' + lado);
                if (tipo !== 'cnpj') {
                    destino.textContent = '';
                    return;
                }
                var digitos = document.getElementById('cnpj_' + lado).value.replace(/\D/g, '');
                if (digitos.length !== 14) {
                    destino.textContent = '';
                    return;
                }
                fetch(@json(route('site.cotacoes.cadastro-pj')) + '?cnpj=' + digitos, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function (resposta) { return resposta.json(); }).then(function (dados) {
                    destino.textContent = textoEmpresa(dados, 'cnpj');
                }).catch(function () {
                    destino.textContent = 'Não foi possível consultar a base de cadastro PJ.';
                });
            }

            function abrir(id) {
                var item = porId[String(id)];
                if (!item) return;
                aberto = item;
                document.getElementById('registro_id').value = item.id;
                document.getElementById('titulo-editar').textContent = 'Editar cotação ' + item.id;
                campos.forEach(function (campo) { document.getElementById(campo).value = item[campo] || ''; });
                document.getElementById('tipo_pessoa_remetente').value = item.tipo_pessoa_remetente;
                document.getElementById('tipo_pessoa_destinatario').value = item.tipo_pessoa_destinatario;
                document.getElementById('tipo_documento').value = item.tipo_documento || 'nfe';
                document.getElementById('transportadora').value = item.transportadora || '';
                document.getElementById('status').value = item.status || 'pendente';
                document.getElementById('detalhes').value = item.detalhes || '';
                document.getElementById('data_coleta').value = item.data_coleta || '';
                document.getElementById('data_envio').value = item.data_envio || '';
                document.getElementById('empresa-remetente').textContent = textoEmpresa(item.empresa_remetente, item.tipo_pessoa_remetente);
                document.getElementById('empresa-destinatario').textContent = textoEmpresa(item.empresa_destinatario, item.tipo_pessoa_destinatario);
                document.getElementById('ultima-alteracao').textContent = item.alterado_em
                    ? ('Última alteração: ' + item.alterado_em + (item.alterado_nome ? ' · ' + item.alterado_nome : ''))
                    : 'Ainda não houve alteração neste registro.';
                aviso.style.display = 'none';
                form.querySelectorAll('[data-erro]').forEach(function (el) { el.textContent = ''; });
                aplicarCampos();
                atualizarCubagem();
                modal.hidden = false;
                modal.classList.add('aberto');
            }

            function fechar() {
                modal.classList.remove('aberto');
                modal.hidden = true;
                aberto = null;
            }

            function digitos(valor) {
                return String(valor || '').replace(/\D/g, '');
            }

            function mascaraCpf(valor) {
                var d = digitos(valor).slice(0, 11);
                if (d.length <= 3) return d;
                if (d.length <= 6) return d.slice(0, 3) + '.' + d.slice(3);
                if (d.length <= 9) return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6);
                return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6, 9) + '-' + d.slice(9);
            }

            function mascaraCnpj(valor) {
                var d = digitos(valor).slice(0, 14);
                if (d.length <= 2) return d;
                if (d.length <= 5) return d.slice(0, 2) + '.' + d.slice(2);
                if (d.length <= 8) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5);
                if (d.length <= 12) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8);
                return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8, 12) + '-' + d.slice(12);
            }

            function atualizarFiltroDocumento() {
                var input = document.getElementById('filtro_cnpj');
                var cpf = document.getElementById('filtro_tipo_remetente').value === 'cpf';
                input.placeholder = cpf ? '000.000.000-00' : '00.000.000/0000-00';
                input.maxLength = cpf ? 14 : 18;
                input.value = (cpf ? mascaraCpf : mascaraCnpj)(input.value);
            }

            function mascaraTelefone(valor) {
                var d = digitos(valor).slice(0, 11);
                if (d.length < 3) return d;
                if (d.length <= 10) return d.replace(/^(\d{2})(\d{0,4})(\d{0,4}).*/, function (_, a, b, c) { return '(' + a + ') ' + b + (c ? '-' + c : ''); });
                return d.replace(/^(\d{2})(\d{5})(\d{0,4}).*/, function (_, a, b, c) { return '(' + a + ') ' + b + (c ? '-' + c : ''); });
            }

            function corresponde(linha) {
                var data = linha.getAttribute('data-registro') || '';
                if (consulta.inicio && data < consulta.inicio) return false;
                if (consulta.fim && data > consulta.fim) return false;
                if (consulta.cnpj && (linha.getAttribute('data-cnpj') || '').indexOf(consulta.cnpj) === -1) return false;
                if (consulta.telefone && (linha.getAttribute('data-telefone') || '').indexOf(consulta.telefone) === -1) return false;
                return true;
            }

            function atualizarTotal(qtd) {
                var texto = 'Total: ' + qtd + (qtd === 1 ? ' registro' : ' registros');
                document.getElementById('total-registros').textContent = texto;
            }

            function atualizarAbas() {
                var totais = { '': 0, 'pendente': 0, 'confirmada': 0, 'coleta realizada': 0, 'envio realizado': 0, 'perdida': 0 };
                document.querySelectorAll('#lista tr').forEach(function (linha) {
                    if (!corresponde(linha)) return;
                    totais[''] += 1;
                    var status = linha.getAttribute('data-status');
                    if (totais[status] !== undefined) totais[status] += 1;
                });
                document.querySelectorAll('#bloco-cotacao .aba').forEach(function (aba) {
                    aba.querySelector('.qtd').textContent = totais[aba.getAttribute('data-status')] || 0;
                });
            }

            function filtrar(status) {
                filtro = status;
                var visiveis = 0;
                document.querySelectorAll('#bloco-cotacao .aba').forEach(function (aba) {
                    aba.classList.toggle('ativa', aba.getAttribute('data-status') === status);
                });
                document.querySelectorAll('#lista tr').forEach(function (linha) {
                    var mostra = corresponde(linha) && (status === '' || linha.getAttribute('data-status') === status);
                    linha.hidden = !mostra;
                    if (mostra) visiveis += 1;
                });
                var vazio = document.getElementById('vazio-aba');
                if (vazio) {
                    vazio.hidden = visiveis > 0;
                    vazio.textContent = status ? 'Nenhum registro neste status.' : 'Nenhum registro encontrado.';
                }
                atualizarTotal(visiveis);
            }

            document.querySelectorAll('#bloco-cotacao .aba').forEach(function (aba) {
                aba.addEventListener('click', function () { filtrar(aba.getAttribute('data-status')); });
            });
            if (document.getElementById('lista')) {
                atualizarAbas();
                var statusInicial = new URLSearchParams(window.location.search).get('status') || 'pendente';
                if (['pendente', 'confirmada', 'coleta realizada', 'envio realizado', 'perdida', ''].indexOf(statusInicial) === -1) {
                    statusInicial = 'pendente';
                }
                filtrar(statusInicial);
            } else {
                atualizarTotal(0);
            }
            document.getElementById('form-consulta').addEventListener('submit', function (evento) {
                evento.preventDefault();
                var inicio = document.getElementById('data_inicio').value;
                var fim = document.getElementById('data_fim').value;
                var aviso = document.getElementById('aviso-periodo');
                if (inicio && fim && inicio > fim) {
                    aviso.hidden = false;
                    return;
                }
                aviso.hidden = true;
                consulta = {
                    inicio: inicio,
                    fim: fim,
                    cnpj: digitos(document.getElementById('filtro_cnpj').value),
                    telefone: digitos(document.getElementById('filtro_telefone').value)
                };
                if (document.getElementById('lista')) {
                    atualizarAbas();
                    filtrar(filtro);
                }
            });
            document.getElementById('filtro_cnpj').addEventListener('input', function () {
                var input = this;
                var posicao = input.selectionStart || 0;
                var digitosAntes = digitos(input.value.slice(0, posicao));
                atualizarFiltroDocumento();
                var formatado = input.value;
                var novaPosicao = 0;
                var vistos = 0;
                while (novaPosicao < formatado.length && vistos < digitosAntes.length) {
                    if (/\d/.test(formatado.charAt(novaPosicao))) vistos++;
                    novaPosicao++;
                }
                input.setSelectionRange(novaPosicao, novaPosicao);
            });
            document.getElementById('filtro_tipo_remetente').addEventListener('change', atualizarFiltroDocumento);
            document.getElementById('filtro_telefone').addEventListener('input', function () {
                this.value = mascaraTelefone(this.value);
            });
            document.getElementById('limpar').addEventListener('click', function () {
                document.getElementById('data_inicio').value = '';
                document.getElementById('data_fim').value = '';
                document.getElementById('filtro_tipo_remetente').value = 'cnpj';
                document.getElementById('filtro_cnpj').value = '';
                atualizarFiltroDocumento();
                document.getElementById('filtro_telefone').value = '';
                document.getElementById('aviso-periodo').hidden = true;
                consulta = { inicio: '', fim: '', cnpj: '', telefone: '' };
                if (document.getElementById('lista')) {
                    atualizarAbas();
                    filtrar('');
                }
            });

            document.querySelectorAll('.js-editar').forEach(function (botao) {
                botao.addEventListener('click', function () { abrir(botao.getAttribute('data-id')); });
            });
            document.getElementById('fechar-editar').addEventListener('click', fechar);
            modal.addEventListener('click', function (evento) { if (evento.target === modal) fechar(); });
            document.getElementById('status').addEventListener('change', aplicarCampos);
            aplicarDecimal(document.getElementById('valor_nfe'));
            ['comprimento','largura','altura','peso'].forEach(function (id) {
                aplicarDecimal(document.getElementById(id), id === 'peso' ? null : atualizarCubagem);
            });
            ['remetente', 'destinatario'].forEach(function (lado) {
                document.getElementById('cnpj_' + lado).addEventListener('input', function () { consultarEmpresa(lado); });
                document.getElementById('tipo_pessoa_' + lado).addEventListener('change', function () { consultarEmpresa(lado); });
            });

            form.addEventListener('submit', function (evento) {
                evento.preventDefault();
                var id = document.getElementById('registro_id').value;
                var botao = document.getElementById('salvar');
                botao.disabled = true;
                aviso.style.display = 'none';
                form.querySelectorAll('[data-erro]').forEach(function (el) { el.textContent = ''; });
                var statusSelecionado = document.getElementById('status').value;
                if (statusSelecionado === 'coleta realizada' && !document.getElementById('data_coleta').value) {
                    form.querySelector('[data-erro="data_coleta"]').textContent = 'Informe a data de coleta.';
                    aviso.textContent = 'Informe a data de coleta.';
                    aviso.style.display = 'block';
                    botao.disabled = false;
                    return;
                }
                if (statusSelecionado === 'envio realizado' && !document.getElementById('data_envio').value) {
                    form.querySelector('[data-erro="data_envio"]').textContent = 'Informe a data de envio.';
                    aviso.textContent = 'Informe a data de envio.';
                    aviso.style.display = 'block';
                    botao.disabled = false;
                    return;
                }
                var corpo = {
                    status: document.getElementById('status').value,
                    tipo_documento: document.getElementById('tipo_documento').value,
                    tipo_pessoa_remetente: document.getElementById('tipo_pessoa_remetente').value,
                    tipo_pessoa_destinatario: document.getElementById('tipo_pessoa_destinatario').value,
                    transportadora: document.getElementById('transportadora').value,
                    detalhes: document.getElementById('detalhes').value,
                    data_coleta: document.getElementById('data_coleta').value,
                    data_envio: document.getElementById('data_envio').value
                };
                campos.forEach(function (campo) { corpo[campo] = document.getElementById(campo).value; });
                fetch(@json(url('/site/cotacoes')) + '/' + id, {
                    method: 'PUT',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()), 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify(corpo)
                }).then(function (resposta) {
                    return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; });
                }).then(function (resultado) {
                    if (!resultado.ok) {
                        var erros = (resultado.dados && resultado.dados.errors) || {};
                        Object.keys(erros).forEach(function (campo) {
                            var alvo = form.querySelector('[data-erro="' + campo + '"]');
                            if (alvo) alvo.textContent = erros[campo][0];
                        });
                        aviso.textContent = (resultado.dados && resultado.dados.message) || 'Não foi possível salvar.';
                        aviso.style.display = 'block';
                        return;
                    }
                    var item = resultado.dados.registro;
                    porId[String(item.id)] = item;
                    var linha = document.querySelector('tr[data-id="' + item.id + '"]');
                    if (linha) {
                        linha.setAttribute('data-status', item.status);
                        linha.setAttribute('data-cnpj', digitos(item.cnpj_remetente));
                        linha.setAttribute('data-telefone', digitos(item.telefone_contato));
                        linha.querySelector('.nome').textContent = item.nome_contato;
                        linha.querySelector('.remetente').textContent = (item.empresa_remetente && item.empresa_remetente.encontrado && item.empresa_remetente.razao_social) ? item.empresa_remetente.razao_social : '—';
                        linha.querySelector('.telefone').textContent = item.telefone_contato;
                        linha.querySelector('.volume').textContent = (item.volume !== null && item.volume !== undefined && item.volume !== '') ? item.volume : '—';
                        linha.querySelector('.transportadora').textContent = item.transportadora || '—';
                        linha.querySelector('.status').textContent = item.status_rotulo;
                        linha.querySelector('.alteracao').textContent = item.alterado_em ? (item.alterado_em + (item.alterado_nome ? ' · ' + item.alterado_nome : '')) : '—';
                    }
                    atualizarAbas();
                    filtrar(filtro);
                    fechar();
                    var salvo = document.getElementById('salvo');
                    salvo.style.display = 'block';
                }).catch(function () {
                    aviso.textContent = 'Não foi possível salvar.';
                    aviso.style.display = 'block';
                }).finally(function () { botao.disabled = false; });
            });
        })();
    </script>
    </div>
    @include('site.partials.abrir-cotacao', ['recarregar' => true])
</div>
