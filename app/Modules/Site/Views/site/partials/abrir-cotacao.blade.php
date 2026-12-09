<div class="modal-abrir" id="modal-abrir-cotacao" hidden>
    <div class="painel-abrir" role="dialog" aria-modal="true" aria-labelledby="titulo-abrir-cotacao">
        <div id="formulario-abrir-cotacao">
            <div class="topo-abrir">
                <h2 id="titulo-abrir-cotacao">Solicite sua cotação</h2>
                <button class="fechar-abrir" type="button" id="fechar-abrir-cotacao" aria-label="Fechar">&times;</button>
            </div>
            <p class="aviso-abrir" id="aviso-abrir-cotacao"></p>
            <form id="form-abrir-cotacao" novalidate>
                <div class="grade-abrir">
                    <div class="campo">
                        <label for="abre_nome_contato">Nome de contato</label>
                        <input id="abre_nome_contato" name="nome_contato" type="text" maxlength="120" required>
                        <span class="erro" data-erro="nome_contato"></span>
                    </div>
                    <div class="campo">
                        <label for="abre_telefone_contato">Telefone de contato</label>
                        <input id="abre_telefone_contato" name="telefone_contato" type="tel" inputmode="tel" maxlength="15" placeholder="(00) 00000-0000" required>
                        <span class="erro" data-erro="telefone_contato"></span>
                    </div>
                    <div class="campo">
                        <div class="rotulo-abrir">
                            <label for="abre_cnpj_remetente">Remetente</label>
                            <select id="abre_tipo_pessoa_remetente" name="tipo_pessoa_remetente" aria-label="Tipo de documento do remetente">
                                <option value="cnpj">CNPJ</option>
                                <option value="cpf">CPF</option>
                            </select>
                        </div>
                        <input id="abre_cnpj_remetente" name="cnpj_remetente" type="text" inputmode="numeric" maxlength="18" placeholder="00.000.000/0000-00" required>
                        <span class="erro" data-erro="cnpj_remetente"></span>
                    </div>
                    <div class="campo">
                        <div class="rotulo-abrir">
                            <label for="abre_cnpj_destinatario">Destinatário</label>
                            <select id="abre_tipo_pessoa_destinatario" name="tipo_pessoa_destinatario" aria-label="Tipo de documento do destinatário">
                                <option value="cnpj">CNPJ</option>
                                <option value="cpf">CPF</option>
                            </select>
                        </div>
                        <input id="abre_cnpj_destinatario" name="cnpj_destinatario" type="text" inputmode="numeric" maxlength="18" placeholder="00.000.000/0000-00" required>
                        <span class="erro" data-erro="cnpj_destinatario"></span>
                    </div>
                    <div class="campo">
                        <label for="abre_cep_remetente">CEP do remetente</label>
                        <input id="abre_cep_remetente" name="cep_remetente" type="text" inputmode="numeric" maxlength="9" placeholder="00000-000" required>
                        <span class="erro" data-erro="cep_remetente"></span>
                    </div>
                    <div class="campo">
                        <label for="abre_cep_destinatario">CEP do destinatário</label>
                        <input id="abre_cep_destinatario" name="cep_destinatario" type="text" inputmode="numeric" maxlength="9" placeholder="00000-000" required>
                        <span class="erro" data-erro="cep_destinatario"></span>
                    </div>
                    <div class="campo">
                        <label for="abre_tipo_documento">Documento da carga</label>
                        <select id="abre_tipo_documento" name="tipo_documento" required>
                            <option value="nfe">NFe de transferência</option>
                            <option value="declaracao">Declaração até R$ 2.500</option>
                        </select>
                        <span class="erro" data-erro="tipo_documento"></span>
                    </div>
                    <div class="campo" id="abre-campo-numero">
                        <label for="abre_numero_documento">Número da NFe</label>
                        <input id="abre_numero_documento" name="numero_documento" type="text" maxlength="60">
                        <span class="erro" data-erro="numero_documento"></span>
                    </div>
                    <div class="campo">
                        <label for="abre_valor_nfe">Valor da NFe (R$)</label>
                        <input id="abre_valor_nfe" name="valor_nfe" type="text" inputmode="decimal" maxlength="18" placeholder="0,00" required>
                        <span class="erro" data-erro="valor_nfe"></span>
                    </div>
                    <div class="campo">
                        <label for="abre_volume">Volume</label>
                        <input id="abre_volume" name="volume" type="number" inputmode="numeric" min="1" max="99999" step="1" placeholder="0" required>
                        <span class="erro" data-erro="volume"></span>
                    </div>
                    <div class="medidas-abrir">
                        <div class="campo">
                            <label for="abre_comprimento">Comprimento (cm)</label>
                            <input id="abre_comprimento" name="comprimento" type="text" inputmode="decimal" maxlength="16" placeholder="0,00" required>
                            <span class="erro" data-erro="comprimento"></span>
                        </div>
                        <div class="campo">
                            <label for="abre_largura">Largura (cm)</label>
                            <input id="abre_largura" name="largura" type="text" inputmode="decimal" maxlength="16" placeholder="0,00" required>
                            <span class="erro" data-erro="largura"></span>
                        </div>
                        <div class="campo">
                            <label for="abre_altura">Altura (cm)</label>
                            <input id="abre_altura" name="altura" type="text" inputmode="decimal" maxlength="16" placeholder="0,00" required>
                            <span class="erro" data-erro="altura"></span>
                        </div>
                        <div class="campo">
                            <label for="abre_peso">Peso (kg)</label>
                            <input id="abre_peso" name="peso" type="text" inputmode="decimal" maxlength="16" placeholder="0,00" required>
                            <span class="erro" data-erro="peso"></span>
                        </div>
                        <div class="campo">
                            <label for="abre_cubagem">Cubagem (m³)</label>
                            <input id="abre_cubagem" type="text" readonly tabindex="-1" aria-live="polite">
                        </div>
                    </div>
                    <p class="conta-abrir" id="abre-calculo-cubagem">Cubagem (m³) = comprimento × largura × altura ÷ 1.000.000</p>
                </div>
                <div class="acoes-abrir">
                    <button class="btn" type="submit" id="enviar-abrir-cotacao">Enviar solicitação</button>
                    <button class="btn claro" type="button" id="fechar-abrir-cotacao-rodape">Fechar</button>
                </div>
            </form>
        </div>
        <div id="sucesso-abrir-cotacao" hidden>
            <div class="topo-abrir">
                <h2>Solicitação registrada</h2>
                <button class="fechar-abrir" type="button" data-fechar-abrir aria-label="Fechar">&times;</button>
            </div>
            <p id="mensagem-abrir-cotacao">Registro realizado com sucesso. Você receberá retorno em até 4 horas úteis.</p>
            <p>Número do protocolo</p>
            <p class="numero-abrir" id="protocolo-abrir-cotacao"></p>
            <button class="btn" type="button" data-fechar-abrir>Fechar</button>
        </div>
    </div>
</div>
<style>
    .modal-abrir { position: fixed; inset: 0; z-index: 50; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(5,15,44,.78); }
    .modal-abrir.aberto { display: flex; }
    .painel-abrir { width: min(920px, 100%); max-height: 92vh; overflow: auto; background: #10275f; border: 1px solid #f26522; border-radius: 16px; padding: 22px; color: #fff; }
    .topo-abrir { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; }
    .topo-abrir h2 { margin: 0; font-size: 24px; }
    .fechar-abrir { border: 0; background: transparent; color: #fff; font-size: 32px; line-height: 1; cursor: pointer; }
    .grade-abrir { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .grade-abrir .largo, .medidas-abrir, .conta-abrir { grid-column: 1 / -1; }
    .medidas-abrir { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px; }
    .rotulo-abrir { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .rotulo-abrir select { width: auto; }
    .painel-abrir .campo { min-width: 0; flex: none; }
    .painel-abrir .erro { display: block; color: #ffb4a2; font-size: 13px; }
    .aviso-abrir { display: none; margin: 0 0 10px; color: #ffb4a2; font-weight: 700; }
    .conta-abrir { margin: 0; color: #ffb088; }
    .numero-abrir { margin: 0 0 12px; font-size: 32px; font-weight: 700; color: #ffb088; }
    .acoes-abrir { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 14px; }
    #sucesso-abrir-cotacao p { margin: 0 0 8px; }
    @media (max-width: 760px) { .grade-abrir, .medidas-abrir { grid-template-columns: 1fr; } }
</style>
<script>
    (function () {
        var modal = document.getElementById('modal-abrir-cotacao');
        var form = document.getElementById('form-abrir-cotacao');
        var blocoForm = document.getElementById('formulario-abrir-cotacao');
        var blocoOk = document.getElementById('sucesso-abrir-cotacao');
        var aviso = document.getElementById('aviso-abrir-cotacao');
        var tipo = document.getElementById('abre_tipo_documento');
        var recarregar = @json(!empty($recarregar));
        var salvou = false;

        function digitos(valor, limite) {
            var numeros = String(valor || '').replace(/\D/g, '');
            return limite ? numeros.slice(0, limite) : numeros;
        }
        function mascaraTelefone(valor) {
            var d = digitos(valor, 11);
            if (!d) return '';
            if (d.length < 3) return '(' + d;
            if (d.length <= 6) return '(' + d.slice(0, 2) + ') ' + d.slice(2);
            if (d.length <= 10) return '(' + d.slice(0, 2) + ') ' + d.slice(2, 6) + '-' + d.slice(6);
            return '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7);
        }
        function mascaraCep(valor) {
            var d = digitos(valor, 8);
            return d.length > 5 ? d.slice(0, 5) + '-' + d.slice(5) : d;
        }
        function mascaraCpf(valor) {
            var d = digitos(valor, 11);
            if (d.length <= 3) return d;
            if (d.length <= 6) return d.slice(0, 3) + '.' + d.slice(3);
            if (d.length <= 9) return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6);
            return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6, 9) + '-' + d.slice(9);
        }
        function mascaraCnpj(valor) {
            var d = digitos(valor, 14);
            if (d.length <= 2) return d;
            if (d.length <= 5) return d.slice(0, 2) + '.' + d.slice(2);
            if (d.length <= 8) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5);
            if (d.length <= 12) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8);
            return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8, 12) + '-' + d.slice(12);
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
        function aplicarMascara(input, formatar) {
            input.addEventListener('input', function () {
                var posicao = input.selectionStart || 0;
                var digitosAntes = digitos(input.value.slice(0, posicao));
                var formatado = formatar(input.value);
                input.value = formatado;
                var novaPosicao = 0;
                var vistos = 0;
                while (novaPosicao < formatado.length && vistos < digitosAntes.length) {
                    if (/\d/.test(formatado.charAt(novaPosicao))) vistos++;
                    novaPosicao++;
                }
                input.setSelectionRange(novaPosicao, novaPosicao);
            });
        }
        function atualizarDocumento(lado) {
            var input = document.getElementById(lado === 'remetente' ? 'abre_cnpj_remetente' : 'abre_cnpj_destinatario');
            var cpf = document.getElementById('abre_tipo_pessoa_' + lado).value === 'cpf';
            input.placeholder = cpf ? '000.000.000-00' : '00.000.000/0000-00';
            input.maxLength = cpf ? 14 : 18;
            input.value = (cpf ? mascaraCpf : mascaraCnpj)(input.value);
        }
        function ajustarDocumento() {
            var nfe = tipo.value === 'nfe';
            document.getElementById('abre-campo-numero').style.display = nfe ? '' : 'none';
            document.getElementById('abre_numero_documento').required = nfe;
        }
        function numeroMedida(valor) {
            valor = String(valor || '').trim().replace(/\s/g, '');
            var virgula = valor.lastIndexOf(',');
            var ponto = valor.lastIndexOf('.');
            if (virgula >= 0 && virgula > ponto) valor = valor.replace(/\./g, '').replace(',', '.');
            else if (ponto >= 0 && virgula >= 0) valor = valor.replace(/,/g, '');
            else if (virgula >= 0) valor = valor.replace(/\./g, '').replace(',', '.');
            else if (/^\d{1,3}(\.\d{3})+$/.test(valor)) valor = valor.replace(/\./g, '');
            var numero = parseFloat(valor);
            return isFinite(numero) ? numero : 0;
        }
        function formatarNumero(valor, casas) {
            var fixo = Math.abs(valor).toFixed(casas).split('.');
            fixo[0] = fixo[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return (valor < 0 ? '-' : '') + fixo[0] + ',' + fixo[1];
        }
        function atualizarCubagem() {
            var comprimento = numeroMedida(document.getElementById('abre_comprimento').value);
            var largura = numeroMedida(document.getElementById('abre_largura').value);
            var altura = numeroMedida(document.getElementById('abre_altura').value);
            var resultado = document.getElementById('abre_cubagem');
            var texto = document.getElementById('abre-calculo-cubagem');
            if (comprimento > 0 && largura > 0 && altura > 0) {
                var cubagem = (comprimento * largura * altura) / 1000000;
                resultado.value = formatarNumero(cubagem, 3);
                texto.textContent = formatarNumero(comprimento, 2) + ' × ' + formatarNumero(largura, 2) + ' × ' + formatarNumero(altura, 2) + ' ÷ 1.000.000 = ' + formatarNumero(cubagem, 3) + ' m³';
                return;
            }
            resultado.value = '';
            texto.textContent = 'Cubagem (m³) = comprimento × largura × altura ÷ 1.000.000';
        }
        function limparErros() {
            aviso.textContent = '';
            aviso.style.display = 'none';
            form.querySelectorAll('[data-erro]').forEach(function (el) { el.textContent = ''; });
        }
        function primeiroTelefone(valor) {
            var partes = String(valor || '').split('·');
            var i;
            for (i = 0; i < partes.length; i++) {
                if (digitos(partes[i]).length >= 10) return mascaraTelefone(digitos(partes[i], 11));
            }
            var todos = digitos(valor, 11);
            return todos.length >= 10 ? mascaraTelefone(todos) : '';
        }
        function preencherEmpresa(empresa) {
            if (!empresa) return;
            document.getElementById('abre_nome_contato').value = empresa.nome || '';
            document.getElementById('abre_telefone_contato').value = primeiroTelefone(empresa.telefone);
            var documento = digitos(empresa.cnpj);
            var tipoPessoa = document.getElementById('abre_tipo_pessoa_remetente');
            tipoPessoa.value = documento.length === 11 ? 'cpf' : 'cnpj';
            atualizarDocumento('remetente');
            document.getElementById('abre_cnpj_remetente').value = documento.length === 11 ? mascaraCpf(documento) : (documento.length === 14 ? mascaraCnpj(documento) : '');
            document.getElementById('abre_cep_remetente').value = mascaraCep(empresa.cep);
        }
        function abrir() {
            salvou = false;
            form.reset();
            atualizarDocumento('remetente');
            atualizarDocumento('destinatario');
            ajustarDocumento();
            atualizarCubagem();
            limparErros();
            preencherEmpresa(window.empresaGpsSelecionada || null);
            blocoForm.hidden = false;
            blocoOk.hidden = true;
            modal.hidden = false;
            modal.classList.add('aberto');
        }
        function fechar() {
            modal.classList.remove('aberto');
            modal.hidden = true;
            if (salvou && recarregar) window.location.reload();
        }

        document.addEventListener('click', function (evento) {
            if (evento.target.closest('[data-abrir-cotacao]')) abrir();
        });
        document.getElementById('fechar-abrir-cotacao').addEventListener('click', fechar);
        document.getElementById('fechar-abrir-cotacao-rodape').addEventListener('click', fechar);
        modal.querySelectorAll('[data-fechar-abrir]').forEach(function (botao) {
            botao.addEventListener('click', fechar);
        });
        modal.addEventListener('click', function (evento) {
            if (evento.target === modal) fechar();
        });
        tipo.addEventListener('change', ajustarDocumento);
        document.getElementById('abre_tipo_pessoa_remetente').addEventListener('change', function () { atualizarDocumento('remetente'); });
        document.getElementById('abre_tipo_pessoa_destinatario').addEventListener('change', function () { atualizarDocumento('destinatario'); });
        aplicarMascara(document.getElementById('abre_telefone_contato'), mascaraTelefone);
        aplicarMascara(document.getElementById('abre_cep_remetente'), mascaraCep);
        aplicarMascara(document.getElementById('abre_cep_destinatario'), mascaraCep);
        aplicarDecimal(document.getElementById('abre_valor_nfe'));
        ['abre_comprimento', 'abre_largura', 'abre_altura', 'abre_peso'].forEach(function (id) {
            aplicarDecimal(document.getElementById(id), id === 'abre_peso' ? null : atualizarCubagem);
        });
        aplicarMascara(document.getElementById('abre_cnpj_remetente'), function (valor) {
            return document.getElementById('abre_tipo_pessoa_remetente').value === 'cpf' ? mascaraCpf(valor) : mascaraCnpj(valor);
        });
        aplicarMascara(document.getElementById('abre_cnpj_destinatario'), function (valor) {
            return document.getElementById('abre_tipo_pessoa_destinatario').value === 'cpf' ? mascaraCpf(valor) : mascaraCnpj(valor);
        });
        ['abre_comprimento', 'abre_largura', 'abre_altura'].forEach(function (id) {
            document.getElementById(id).addEventListener('input', atualizarCubagem);
        });
        ajustarDocumento();

        form.addEventListener('submit', function (evento) {
            evento.preventDefault();
            limparErros();
            var botao = document.getElementById('enviar-abrir-cotacao');
            botao.disabled = true;
            fetch(@json(route('cotacao.store')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            }).then(function (resposta) {
                return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; });
            }).then(function (resultado) {
                if (!resultado.ok) {
                    var erros = (resultado.dados && resultado.dados.errors) || {};
                    Object.keys(erros).forEach(function (campo) {
                        var alvo = form.querySelector('[data-erro="' + campo + '"]');
                        if (alvo) alvo.textContent = erros[campo][0];
                    });
                    aviso.textContent = (resultado.dados && resultado.dados.message) || 'Não foi possível registrar a solicitação.';
                    aviso.style.display = 'block';
                    return;
                }
                salvou = true;
                document.getElementById('protocolo-abrir-cotacao').textContent = resultado.dados.protocolo;
                document.getElementById('mensagem-abrir-cotacao').textContent = resultado.dados.mensagem;
                blocoForm.hidden = true;
                blocoOk.hidden = false;
            }).catch(function () {
                aviso.textContent = 'Não foi possível registrar a solicitação.';
                aviso.style.display = 'block';
            }).finally(function () { botao.disabled = false; });
        });
    })();
</script>
