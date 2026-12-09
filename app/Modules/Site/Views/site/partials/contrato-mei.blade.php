<div class="cortina" id="cortina-contrato">
    <div class="caixa" role="dialog" aria-modal="true" aria-labelledby="titulo-contrato">
        <h2 id="titulo-contrato">Novo colaborador</h2>
        <form id="form-contrato" autocomplete="off">
            <input type="hidden" id="mei-id">
            <div class="grade-2">
                <div class="campo">
                    <label for="mei-nome">Nome completo</label>
                    <input type="text" id="mei-nome" maxlength="255" required>
                </div>
                <div class="campo">
                    <label for="mei-tipo">Tipo</label>
                    <select id="mei-tipo" required>
                        <option value="pf">Pessoa física</option>
                        <option value="mei">MEI</option>
                    </select>
                </div>
                <div class="campo">
                    <label for="mei-empresa">Empresa</label>
                    <select id="mei-empresa">
                        <option value="">Selecione...</option>
                        @foreach(($empresas ?? []) as $id => $nome)
                            <option value="{{ $id }}">{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="campo">
                <label for="mei-endereco">Endereço</label>
                <input type="text" id="mei-endereco" maxlength="255">
            </div>
            <div class="grade-2">
                <div class="campo">
                    <label for="mei-cpf">CPF/Login</label>
                    <input type="text" id="mei-cpf" maxlength="14" inputmode="numeric" placeholder="000.000.000-00" required>
                </div>
                <div class="campo">
                    <label for="mei-rg">RG</label>
                    <input type="text" id="mei-rg" maxlength="30">
                </div>
                <div class="campo">
                    <label for="mei-telefone">Telefone de contato</label>
                    <input type="text" id="mei-telefone" maxlength="20">
                </div>
                <div class="campo" id="grupo-mei-cnpj" hidden>
                    <label for="mei-cnpj">CNPJ (MEI)</label>
                    <input type="text" id="mei-cnpj" maxlength="18" inputmode="numeric">
                </div>
            </div>
            <div class="grade-2">
                <div class="campo">
                    <label for="mei-banco">Banco</label>
                    <input type="text" id="mei-banco" maxlength="255">
                </div>
                <div class="campo">
                    <label for="mei-agencia">Agência</label>
                    <input type="text" id="mei-agencia" maxlength="20">
                </div>
                <div class="campo">
                    <label for="mei-conta">Conta</label>
                    <input type="text" id="mei-conta" maxlength="30">
                </div>
                <div class="campo">
                    <label for="mei-pix">Código PIX</label>
                    <input type="text" id="mei-pix" maxlength="255">
                </div>
            </div>
            <div class="grade-2">
                <div class="campo">
                    <label for="mei-funcao">Função a ser contratada</label>
                    <select id="mei-funcao" required>
                        <option value="">Selecione...</option>
                        <option value="auxiliar_carga">Auxiliar de carga</option>
                        <option value="conferente">Conferente</option>
                        <option value="motorista">Motorista</option>
                        <option value="gestor_unidade">Gestor Unidade</option>
                        <option value="administrativo">Administrativo</option>
                    </select>
                </div>
                <div class="campo">
                    <label for="mei-valor">Valor mensal (R$)</label>
                    <input type="text" id="mei-valor" inputmode="decimal" placeholder="0,00" maxlength="30" required>
                </div>
                <div class="campo">
                    <label for="mei-data">Data de contratação</label>
                    <input type="date" id="mei-data" required>
                </div>
            </div>
            <div class="grade-2">
                <div class="campo">
                    <label for="mei-perfil">Perfil</label>
                    <select id="mei-perfil">
                        <option value="">Selecione...</option>
                        <option value="master">Master</option>
                        <option value="parceiro">Parceiro</option>
                        <option value="empresa">Empresa</option>
                        <option value="admin">Admin</option>
                        <option value="user">User</option>
                    </select>
                </div>
                <div class="campo">
                    <label for="mei-senha">Senha</label>
                    <input type="password" id="mei-senha" maxlength="255" autocomplete="new-password" placeholder="Informe a senha">
                </div>
            </div>
            <div class="campo">
                <label for="mei-obrigacoes">Obrigações</label>
                <textarea id="mei-obrigacoes" maxlength="4000"></textarea>
            </div>
            <div class="grade-2" id="grupo-auditoria-contrato" hidden>
                <div class="campo">
                    <label for="mei-criado">Data de criação</label>
                    <input type="text" id="mei-criado" readonly>
                </div>
                <div class="campo">
                    <label for="mei-alterado">Última alteração</label>
                    <input type="text" id="mei-alterado" readonly>
                </div>
            </div>
            <p class="olho" id="contrato-status"></p>
            <div class="rodape-form">
                <button type="button" class="btn claro" id="btn-cancelar-contrato">Cancelar</button>
                <button type="button" class="btn" id="btn-gerar-contrato">Gerar contrato</button>
                <button type="submit" class="btn verde" id="btn-salvar-contrato">Salvar</button>
            </div>
        </form>
    </div>
</div>

<div class="cortina frente" id="cortina-contrato-vista">
    <div class="caixa caixa-contrato" role="dialog" aria-modal="true" aria-labelledby="titulo-contrato-vista">
        <div class="acoes-contrato-vista">
            <button type="button" class="btn" id="imprimir-contrato-vista">Imprimir</button>
            <button type="button" class="btn azul" id="fechar-contrato-vista">Fechar</button>
        </div>
        <article class="contrato-vista" id="contrato-vista" aria-labelledby="titulo-contrato-vista"></article>
    </div>
</div>
<style>
    .caixa-contrato { width: min(900px, calc(100vw - 32px)); max-width: calc(100vw - 32px); background: #fff; color: #111; }
    .acoes-contrato-vista { position: sticky; top: 0; z-index: 1; display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 10px; margin: -6px 0 14px; padding-bottom: 12px; background: #fff; }
    .contrato-vista { font-family: "Times New Roman", Times, serif; color: #111; }
    .contrato-vista h2 { margin: 0 0 10px; color: #111; font-size: 16px; line-height: 1.3; text-align: center; }
    .contrato-vista p { margin: 0 0 8px; color: #111; font-size: 13px; line-height: 1.4; text-align: justify; }
    .contrato-vista .lei { font-style: italic; font-size: 12px; }
    .contrato-vista .data { margin-top: 18px; text-align: right; }
    .contrato-vista .assinaturas { display: flex; justify-content: space-between; gap: 24px; margin-top: 42px; }
    .contrato-vista .assinaturas div { display: flex; flex-direction: column; gap: 4px; width: 240px; font-size: 12px; }
    .contrato-vista .linha { display: block; height: 36px; border-top: 1px solid #222; }
    @media print {
        body.imprimindo-contrato { background: #fff; }
        body.imprimindo-contrato .menu-lateral,
        body.imprimindo-contrato .topo,
        body.imprimindo-contrato .abas,
        body.imprimindo-contrato .tabela-wrap,
        body.imprimindo-contrato .aviso,
        body.imprimindo-contrato .lupa-controles,
        body.imprimindo-contrato .lupa-lente,
        body.imprimindo-contrato .acoes-contrato-vista,
        body.imprimindo-contrato .cortina:not(#cortina-contrato-vista) { display: none !important; }
        body.imprimindo-contrato,
        body.imprimindo-contrato .casca,
        body.imprimindo-contrato .miolo,
        body.imprimindo-contrato main,
        body.imprimindo-contrato .consulta { display: block !important; background: #fff !important; }
        body.imprimindo-contrato #cortina-contrato-vista { display: block !important; position: static !important; inset: auto !important; padding: 0 !important; background: #fff !important; }
        body.imprimindo-contrato #cortina-contrato-vista .caixa-contrato { width: auto !important; max-height: none !important; overflow: visible !important; border: 0 !important; border-radius: 0 !important; padding: 0 !important; background: #fff !important; }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
<script>
    var consultaRh = @json(request('aba') !== 'acessos');
    var urlContratos = @json(route('site.acessos.contratos.listar'));
    var urlCriarContrato = @json(route('site.acessos.contratos.criar'));
    var urlAtualizarContrato = @json(route('site.acessos.contratos.atualizar', ['id' => '__ID__']));
    var urlExcluirContrato = @json(route('site.acessos.contratos.excluir', ['id' => '__ID__']));
    var contratosMei = [];
    var empresaContratoMei = {
        nome: 'Kieling Soluções Integradas',
        razao: 'Kieling Soluções Integradas',
        cnpj: '55.123.349/0001-02',
        endereco: 'Rua Nilo Milano, n. 122, Bairro Lara, Alegrete/RS'
    };

    function digitosMei(valor) {
        return String(valor || '').replace(/\D/g, '');
    }
    function mascaraCpfMei(valor) {
        var d = digitosMei(valor).slice(0, 11);
        if (d.length <= 3) return d;
        if (d.length <= 6) return d.slice(0, 3) + '.' + d.slice(3);
        if (d.length <= 9) return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6);
        return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6, 9) + '-' + d.slice(9);
    }
    function mascaraCnpjMei(valor) {
        var d = digitosMei(valor).slice(0, 14);
        if (d.length <= 2) return d;
        if (d.length <= 5) return d.slice(0, 2) + '.' + d.slice(2);
        if (d.length <= 8) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5);
        if (d.length <= 12) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8);
        return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8, 12) + '-' + d.slice(12);
    }
    function mascaraMoedaMei(valor) {
        var d = digitosMei(valor).slice(0, 12).replace(/^0+/, '');
        if (!d) return '';
        while (d.length < 3) d = '0' + d;
        var inteiro = d.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return inteiro + ',' + d.slice(-2);
    }
    function moedaMei(valor) {
        var numero = typeof valor === 'number' ? valor : parseFloat(String(valor || '').replace(/\./g, '').replace(',', '.'));
        if (isNaN(numero)) return 'R$ 0,00';
        return numero.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    }
    function avisoContrato(mensagem) {
        var aviso = document.getElementById('aviso-contrato');
        if (!aviso) return;
        aviso.textContent = mensagem || '';
        aviso.style.display = mensagem ? 'block' : 'none';
    }
    function alternarCnpjMei() {
        var mei = document.getElementById('mei-tipo').value === 'mei';
        document.getElementById('grupo-mei-cnpj').hidden = !mei;
        document.getElementById('mei-cnpj').required = mei;
        if (!mei) document.getElementById('mei-cnpj').value = '';
    }
    function renderizarContratos() {
        var corpo = document.getElementById('corpo-contrato');
        if (!corpo) return;
        document.getElementById('total-contrato').textContent = contratosMei.length + (contratosMei.length === 1 ? ' contrato' : ' contratos');
        if (!contratosMei.length) {
            corpo.innerHTML = '<tr><td class="vazio" colspan="8">Nenhum contrato cadastrado.</td></tr>';
            return;
        }
        corpo.innerHTML = contratosMei.map(function (item, indice) {
            return '<tr>' +
                '<td class="centro"><button type="button" class="icone gerar-contrato" data-indice="' + indice + '" title="Gerar contrato">&#128196;</button></td>' +
                '<td class="centro"><button type="button" class="icone editar-contrato" data-indice="' + indice + '" title="Editar">&#9998;</button></td>' +
                '<td class="centro"><button type="button" class="icone excluir-contrato" data-indice="' + indice + '" title="Excluir">&#128465;</button></td>' +
                '<td>' + escapar(item.nome_completo) + '</td>' +
                '<td>' + escapar(item.cpf) + '</td>' +
                '<td>' + escapar(item.tipo_pessoa_nome) + '</td>' +
                '<td>' + escapar(item.funcao_nome) + '</td>' +
                '<td>' + escapar(moedaMei(item.valor_diaria)) + '</td>' +
                '</tr>';
        }).join('');
    }
    function carregarContratos() {
        return fetch(urlContratos, { headers: { 'Accept': 'application/json' } })
            .then(function (resposta) { return resposta.json(); })
            .then(function (dados) {
                contratosMei = dados.dados || [];
                renderizarContratos();
            })
            .catch(function () { avisoContrato('Erro ao consultar os contratos.'); });
    }
    function abrirContrato(item) {
        var novo = !item || !item.id;
        document.getElementById('titulo-contrato').textContent = novo ? 'Novo colaborador' : 'Editar colaborador';
        document.getElementById('mei-id').value = novo ? '' : item.id;
        document.getElementById('mei-nome').value = novo ? '' : (item.nome_completo || '');
        document.getElementById('mei-tipo').value = novo ? 'mei' : (item.tipo_pessoa || 'pf');
        var campoEmpresa = document.getElementById('mei-empresa');
        if (!novo && item.empresa_id && !campoEmpresa.querySelector('option[value="' + String(item.empresa_id).replace(/"/g, '') + '"]')) {
            var opcaoEmpresa = document.createElement('option');
            opcaoEmpresa.value = item.empresa_id;
            opcaoEmpresa.textContent = 'Empresa ' + item.empresa_id;
            campoEmpresa.appendChild(opcaoEmpresa);
        }
        campoEmpresa.value = novo ? '' : (item.empresa_id || '');
        document.getElementById('mei-endereco').value = novo ? '' : (item.endereco || '');
        document.getElementById('mei-cpf').value = novo ? '' : mascaraCpfMei(item.cpf || '');
        document.getElementById('mei-rg').value = novo ? '' : (item.rg || '');
        document.getElementById('mei-telefone').value = novo ? '' : (item.telefone_contato || '');
        document.getElementById('mei-cnpj').value = novo ? '' : (item.cnpj || '');
        document.getElementById('mei-banco').value = novo ? '' : (item.banco || '');
        document.getElementById('mei-agencia').value = novo ? '' : (item.agencia || '');
        document.getElementById('mei-conta').value = novo ? '' : (item.conta || '');
        document.getElementById('mei-pix').value = novo ? '' : (item.pix || '');
        document.getElementById('mei-funcao').value = novo ? '' : (item.funcao || '');
        var campoPerfil = document.getElementById('mei-perfil');
        var perfilSalvo = novo ? '' : (item.perfil || '');
        if (perfilSalvo && !campoPerfil.querySelector('option[value="' + perfilSalvo.replace(/"/g, '') + '"]')) {
            var opcaoPerfil = document.createElement('option');
            opcaoPerfil.value = perfilSalvo;
            opcaoPerfil.textContent = perfilSalvo;
            campoPerfil.appendChild(opcaoPerfil);
        }
        campoPerfil.value = perfilSalvo;
        var campoSenha = document.getElementById('mei-senha');
        campoSenha.type = 'password';
        campoSenha.value = novo ? '' : (item.senha || '');
        campoSenha.placeholder = novo ? 'Informe a senha' : (item.senha ? '' : (item.tem_senha ? 'Senha já cadastrada' : 'Deixe em branco para manter a senha atual'));
        document.getElementById('grupo-auditoria-contrato').hidden = novo;
        document.getElementById('mei-criado').value = novo ? '' : (item.criado_em || '');
        document.getElementById('mei-alterado').value = novo ? '' : (item.alterado_em || '');
        document.getElementById('mei-valor').value = novo || item.valor_diaria == null ? '' : moedaMei(item.valor_diaria).replace('R$', '').trim();
        document.getElementById('mei-data').value = novo ? '' : (item.data_contratacao || '');
        document.getElementById('mei-obrigacoes').value = novo ? '' : (item.obrigacoes || '');
        document.getElementById('contrato-status').textContent = '';
        alternarCnpjMei();
        document.getElementById('cortina-contrato').classList.add('aberta');
    }
    function payloadContrato() {
        return {
            nome_completo: document.getElementById('mei-nome').value.trim(),
            endereco: document.getElementById('mei-endereco').value.trim(),
            telefone_contato: document.getElementById('mei-telefone').value.trim(),
            cpf: document.getElementById('mei-cpf').value.trim(),
            id_empresa: document.getElementById('mei-empresa').value || null,
            rg: document.getElementById('mei-rg').value.trim(),
            tipo_pessoa: document.getElementById('mei-tipo').value,
            cnpj: document.getElementById('mei-cnpj').value.trim(),
            banco: document.getElementById('mei-banco').value.trim(),
            agencia: document.getElementById('mei-agencia').value.trim(),
            conta: document.getElementById('mei-conta').value.trim(),
            pix: document.getElementById('mei-pix').value.trim(),
            funcao: document.getElementById('mei-funcao').value,
            perfil: document.getElementById('mei-perfil').value,
            senha: document.getElementById('mei-senha').value.trim(),
            valor_diaria: document.getElementById('mei-valor').value.trim(),
            data_contratacao: document.getElementById('mei-data').value,
            obrigacoes: document.getElementById('mei-obrigacoes').value.trim()
        };
    }
    function salvarContrato() {
        var id = document.getElementById('mei-id').value;
        var status = document.getElementById('contrato-status');
        status.textContent = '';
        return fetch(id ? urlAtualizarContrato.replace('__ID__', id) : urlCriarContrato, {
            method: id ? 'PUT' : 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(payloadContrato())
        }).then(function (resposta) {
            return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; });
        }).then(function (resultado) {
            if (!resultado.ok) {
                status.textContent = (resultado.dados && (resultado.dados.message || (resultado.dados.errors && Object.values(resultado.dados.errors)[0][0]))) || 'Erro ao salvar o contrato.';
                return null;
            }
            return resultado.dados.dados || null;
        }).catch(function () {
            status.textContent = 'Erro ao salvar o contrato.';
            return null;
        });
    }
    function textoPdfMei(valor) {
        return String(valor == null ? '' : valor).normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }
    function dataExtensoMei(dataIso) {
        var meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
        var partes = String(dataIso || '').slice(0, 10).split('-');
        var data = partes.length === 3 ? new Date(parseInt(partes[0], 10), parseInt(partes[1], 10) - 1, parseInt(partes[2], 10)) : new Date();
        if (!data || isNaN(data.getTime())) data = new Date();
        return data.getDate() + ' de ' + meses[data.getMonth()] + ' de ' + data.getFullYear();
    }
    function paragrafosContratoMei(item) {
        var contratante = empresaContratoMei.razao || empresaContratoMei.nome || 'Kieling Soluções Integradas';
        var cnpjEmpresa = empresaContratoMei.cnpj || 'nao informado';
        var endEmpresa = empresaContratoMei.endereco || 'endereco da contratante';
        var valorMensalNumero = (function (valor) {
            if (typeof valor === 'number') return valor;
            var texto = String(valor == null ? '' : valor).trim();
            if (!texto) return NaN;
            if (texto.indexOf(',') >= 0) texto = texto.replace(/\./g, '').replace(',', '.');
            return parseFloat(texto);
        })(item.valor_diaria);
        var temValor = !(item.valor_diaria == null || String(item.valor_diaria).trim() === '') && !isNaN(valorMensalNumero);
        var valorMensal = temValor ? moedaMei(valorMensalNumero) : 'a informar';
        var valorDiaria = temValor ? moedaMei(valorMensalNumero / 30) : 'a informar';
        var valorHora = temValor ? moedaMei(valorMensalNumero / 30 / 8) : 'a informar';
        var funcao = item.funcao_nome || 'a funcao informada';
        var bancarios = [];
        if (item.banco) bancarios.push('Banco: ' + item.banco);
        if (item.agencia) bancarios.push('Agencia: ' + item.agencia);
        if (item.conta) bancarios.push('Conta: ' + item.conta);
        if (item.pix) bancarios.push('Codigo PIX: ' + item.pix);
        var dadosBancarios = bancarios.length ? bancarios.join('; ') : 'a informar pelo CONTRATADO';
        var obrigacoesExtra = String(item.obrigacoes || '').trim();
        var clausulaObrigacoes = obrigacoesExtra
            ? 'Alem das obrigacoes legais e deste instrumento, o CONTRATADO assume: ' + obrigacoesExtra
            : 'O CONTRATADO cumprira as obrigacoes legais do MEI e as demais previstas neste contrato.';
        return [
            { tipo: 'titulo', texto: 'CONTRATO DE PRESTACAO DE SERVICOS AUTONOMOS - MEI' },
            { tipo: 'lei', texto: 'Lei Complementar n. 123/2006 e n. 128/2008, Codigo Civil e legislacao trabalhista aplicavel a ausencia de vinculo de emprego.' },
            { tipo: 'texto', texto: 'Pelo presente instrumento particular, de um lado:' },
            { tipo: 'texto', texto: 'CONTRATANTE: ' + contratante + ', inscrita no CNPJ sob n. ' + cnpjEmpresa + ', com endereco em ' + endEmpresa + ', neste ato denominada CONTRATANTE, empresa do ramo de transportes.' },
            { tipo: 'texto', texto: 'CONTRATADO: ' + (item.nome_completo || '') + ', inscrito no CPF sob n. ' + (item.cpf || '') + (item.rg ? ', RG n. ' + item.rg : '') + (item.cnpj ? ', representado pelo MEI inscrito no CNPJ n. ' + item.cnpj : '') + ', residente e domiciliado em ' + (item.endereco || 'endereco informado no cadastro') + (item.telefone_contato ? ', telefone ' + item.telefone_contato : '') + ', neste ato denominado CONTRATADO.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 1 - OBJETO', texto: 'O presente contrato tem por objeto a prestacao de servicos autonomos, de natureza civil e eventual, sem exclusividade, para apoio a operacao da transportadora, abrangendo as atividades de auxiliar de carga, conferente e motorista, conforme a demanda da CONTRATANTE e a habilitacao do CONTRATADO. A funcao principal contratada e a de ' + funcao + '.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 2 - NATUREZA JURIDICA', texto: 'As partes reconhecem que este instrumento regula relacao de prestacao de servicos por Microempreendedor Individual, nos termos das Leis Complementares n. 123/2006 e n. 128/2008 e dos arts. 593 e seguintes do Codigo Civil. Nao ha vinculo de emprego, subordinacao juridica, habitualidade ou pessoalidade tipicas da relacao de trabalho prevista nos arts. 2o e 3o da CLT. O CONTRATADO nao se integra ao quadro de empregados da CONTRATANTE.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 3 - REMUNERACAO', texto: 'O contrato tem como valor fixo mensal o informado de ' + valorMensal + ', aplicavel as atividades de auxiliar de carga, conferente e motorista. Esse valor podera ser pago por diaria trabalhada, fracionando o valor informado: o valor da diaria sera o valor mensal dividido por 30 (trinta), correspondente a ' + valorDiaria + '; o valor da hora sera o valor da diaria dividido por 8 (oito), correspondente a ' + valorHora + '. Nao ha salario, 13o, ferias, FGTS, aviso previo ou demais verbas proprias do contrato de emprego. O pagamento ocorrera mediante apresentacao de nota fiscal/fatura do MEI, na conta/PIX informados: ' + dadosBancarios + '.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 4 - JORNADA DE TRABALHO', texto: 'A jornada sera de segunda a sexta-feira, em turno de 8 horas, com 2 horas de descanso: das 8h as 12h, intervalo das 12h as 14h e retorno das 14h as 18h. Aos sabados, o turno sera de 4 horas, das 8h as 12h. Os servicos serao prestados sem exclusividade. Quando atuar como motorista, o CONTRATADO mantera CNH valida na categoria exigida para o veiculo.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 5 - OBRIGACOES DO CONTRATADO', texto: 'Manter o MEI ativo e regular; recolher o DAS e demais tributos de sua responsabilidade; emitir documento fiscal dos servicos; observar normas de seguranca, transito e operacao da transportadora; zelar pela carga, conferencia e veiculo quando aplicavel; e nao transferir este contrato sem anuencia. ' + clausulaObrigacoes },
            { tipo: 'clausula', titulo: 'CLÁUSULA 6 - OBRIGACOES DA CONTRATANTE', texto: 'Disponibilizar as informacoes necessarias a execucao; pagar as diarias dos dias efetivamente trabalhados; fornecer orientacoes de seguranca do local; e nao exigir pessoalidade, subordinacao ou habitualidade caracterizadoras de emprego.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 7 - RESPONSABILIDADE', texto: 'O CONTRATADO responde civil e administrativamente pelos atos que praticar na execucao dos servicos, inclusive avarias decorrentes de dolo ou culpa. A CONTRATANTE nao se responsabiliza por encargos previdenciarios, trabalhistas ou fiscais do MEI.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 8 - CONSERVACAO, LIMPEZA E FERRAMENTAS', texto: 'O CONTRATADO deve conservar e manter a limpeza do ambiente de trabalho, bem como conservar e zelar pelas ferramentas de trabalho utilizadas na execucao dos servicos. As ferramentas devem ser empregadas apenas na finalidade contratada, e qualquer dano ou extravio sera comunicado de imediato a CONTRATANTE.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 9 - UNIFORME E ITENS DE SEGURANCA', texto: 'O CONTRATADO deve conservar o uniforme e os itens de seguranca que a CONTRATANTE lhe conceder para sua seguranca e apresentacao. Esses bens permanecem de propriedade da CONTRATANTE. Em caso de rescisao deste contrato, o CONTRATADO fica obrigado a devolver o uniforme e os itens de seguranca, ressalvado apenas o desgaste natural do uso.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 10 - CONFIDENCIALIDADE', texto: 'O CONTRATADO deve manter em sigilo absoluto todas as informacoes que lhe sejam confiadas sobre clientes e estrategias da CONTRATANTE e de seus parceiros de negocio. Essa obrigacao permanece durante a vigencia deste contrato e apos o seu encerramento, sendo vedada a divulgacao, copia ou uso dessas informacoes para finalidade diversa da execucao dos servicos.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 11 - VIGENCIA E RESCISAO', texto: 'O contrato vige por prazo indeterminado a partir desta data, podendo ser rescindido por qualquer das partes mediante comunicacao escrita com antecedencia minima de 15 (quinze) dias, ou de imediato em caso de descumprimento grave.' },
            { tipo: 'clausula', titulo: 'CLÁUSULA 12 - FORO', texto: 'Fica eleito o foro do domicilio da CONTRATANTE para dirimir duvidas oriundas deste contrato, com renuncia de qualquer outro, por mais privilegiado que seja.' },
            { tipo: 'texto', texto: 'E, por estarem justas e contratadas, as partes assinam o presente em duas vias de igual teor.' },
            { tipo: 'data', texto: 'Alegrete, ' + dataExtensoMei(item.data_contratacao) + '.' }
        ];
    }
    function contratoDoColaborador(usuario) {
        var digitos = digitosMei(usuario && usuario.cpf && usuario.cpf !== '—' ? usuario.cpf : (usuario && usuario.login));
        if (digitos.length !== 11) return null;
        return contratosMei.find(function (contrato) {
            return digitosMei(contrato.cpf) === digitos;
        }) || null;
    }
    function escaparContrato(valor) {
        return String(valor == null ? '' : valor)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
    function itemContratoDoUsuario(usuario) {
        usuario = usuario || {};
        var salvo = contratoDoColaborador(usuario);
        var cidadeUf = usuario.cidade && usuario.uf ? usuario.cidade + '/' + usuario.uf : (usuario.cidade || usuario.uf || '');
        var endereco = [usuario.endereco, usuario.bairro, cidadeUf].filter(function (parte) {
            return String(parte || '').trim() !== '';
        }).join(', ');
        var cpf = usuario.cpf && usuario.cpf !== '—' ? usuario.cpf : (usuario.login || '');
        if (salvo) {
            return Object.assign({}, salvo, {
                nome_completo: salvo.nome_completo || usuario.nome || '',
                cpf: salvo.cpf || cpf,
                endereco: salvo.endereco || endereco,
                funcao_nome: salvo.funcao_nome || usuario.cargo || ''
            });
        }
        return {
            nome_completo: usuario.nome || '',
            cpf: cpf,
            endereco: endereco,
            telefone_contato: '',
            rg: '',
            cnpj: '',
            funcao_nome: usuario.cargo || '',
            valor_diaria: '',
            data_contratacao: '',
            banco: '',
            agencia: '',
            conta: '',
            pix: '',
            obrigacoes: ''
        };
    }
    function htmlContrato(item) {
        var corpo = paragrafosContratoMei(item).map(function (bloco) {
            if (bloco.tipo === 'titulo') return '<h2 id="titulo-contrato-vista">' + escaparContrato(bloco.texto) + '</h2>';
            if (bloco.tipo === 'lei') return '<p class="lei">' + escaparContrato(bloco.texto) + '</p>';
            if (bloco.tipo === 'clausula') return '<p><strong>' + escaparContrato(bloco.titulo) + '.</strong> ' + escaparContrato(bloco.texto) + '</p>';
            if (bloco.tipo === 'data') return '<p class="data">' + escaparContrato(bloco.texto) + '</p>';
            return '<p>' + escaparContrato(bloco.texto) + '</p>';
        }).join('');
        return corpo +
            '<div class="assinaturas">' +
                '<div><span class="linha"></span><strong>CONTRATANTE</strong><span>' + escaparContrato(empresaContratoMei.nome || '') + '</span></div>' +
                '<div><span class="linha"></span><strong>CONTRATADO</strong><span>' + escaparContrato(item.nome_completo || '') + '</span></div>' +
            '</div>';
    }
    function abrirVistaContrato(item) {
        document.getElementById('contrato-vista').innerHTML = htmlContrato(item || {});
        document.getElementById('cortina-contrato-vista').classList.add('aberta');
    }
    function fecharVistaContrato() {
        document.getElementById('cortina-contrato-vista').classList.remove('aberta');
        document.body.classList.remove('imprimindo-contrato');
    }
    function gerarContratoDoColaborador(usuario) {
        var abrir = function () { abrirVistaContrato(itemContratoDoUsuario(usuario)); };
        if (!contratosMei.length) {
            carregarContratos().then(abrir, abrir);
            return;
        }
        abrir();
    }
    function gerarPdfContratoMei(item) {
        if (!window.jspdf || !window.jspdf.jsPDF) throw new Error('Biblioteca PDF não carregada. Recarregue a página.');
        if (!item || String(item.tipo_pessoa || '') !== 'mei' || digitosMei(item.cnpj).length !== 14) {
            throw new Error('O contrato de prestação de serviços é destinado a MEI. Informe tipo MEI e CNPJ válido.');
        }
        if (!String(item.nome_completo || '').trim() || digitosMei(item.cpf).length !== 11) {
            throw new Error('Informe nome completo e CPF para gerar o contrato.');
        }
        var JsPDF = window.jspdf.jsPDF;
        var doc = new JsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
        var margem = 12;
        var pageW = doc.internal.pageSize.getWidth();
        var pageH = doc.internal.pageSize.getHeight();
        var maxW = pageW - margem * 2;
        var y = 12;
        function escrever(texto) {
            doc.splitTextToSize(textoPdfMei(texto), maxW).forEach(function (linha) {
                if (y > pageH - margem) { doc.addPage(); y = margem; }
                doc.text(linha, margem, y);
                y += 3.15;
            });
        }
        paragrafosContratoMei(item).forEach(function (bloco) {
            if (bloco.tipo === 'titulo') {
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(10);
                doc.text(textoPdfMei(bloco.texto), pageW / 2, y, { align: 'center', maxWidth: maxW });
                y += 4.2;
                return;
            }
            if (bloco.tipo === 'clausula') {
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(7.5);
                escrever(bloco.titulo);
                doc.setFont('helvetica', 'normal');
                escrever(bloco.texto);
                y += 1.1;
                return;
            }
            if (bloco.tipo === 'data') {
                y += 12;
                if (y > pageH - 36) { doc.addPage(); y = 24; }
                doc.setFont('helvetica', 'normal');
                doc.setFontSize(9);
                doc.text(textoPdfMei(bloco.texto), pageW - margem, y, { align: 'right' });
                y += 14;
                return;
            }
            doc.setFont('helvetica', bloco.tipo === 'lei' ? 'italic' : 'normal');
            doc.setFontSize(7.5);
            escrever(bloco.texto);
            y += 0.9;
        });
        y += 4;
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(7);
        doc.line(margem, y, margem + 70, y);
        doc.line(pageW - margem - 70, y, pageW - margem, y);
        y += 3.4;
        doc.text(textoPdfMei('CONTRATANTE'), margem, y);
        doc.text(textoPdfMei('CONTRATADO'), pageW - margem - 70, y);
        y += 4;
        doc.text(textoPdfMei(empresaContratoMei.nome || ''), margem, y);
        doc.text(textoPdfMei(item.nome_completo || ''), pageW - margem - 70, y);
        var url = URL.createObjectURL(doc.output('blob'));
        var aba = window.open(url, '_blank');
        if (!aba) {
            URL.revokeObjectURL(url);
            throw new Error('O navegador bloqueou a nova aba. Permita pop-ups para este site e tente de novo.');
        }
        setTimeout(function () { URL.revokeObjectURL(url); }, 120000);
    }
    document.getElementById('mei-tipo').addEventListener('change', alternarCnpjMei);
    document.getElementById('mei-cpf').addEventListener('input', function () { this.value = mascaraCpfMei(this.value); });
    document.getElementById('mei-cnpj').addEventListener('input', function () { this.value = mascaraCnpjMei(this.value); });
    document.getElementById('mei-valor').addEventListener('input', function () { this.value = mascaraMoedaMei(this.value); });
    var botaoNovoContrato = document.getElementById('btn-adicionar-contrato');
    if (botaoNovoContrato) botaoNovoContrato.addEventListener('click', function () { abrirContrato(null); });
    document.getElementById('btn-cancelar-contrato').addEventListener('click', function () {
        document.getElementById('cortina-contrato').classList.remove('aberta');
    });
    document.getElementById('fechar-contrato-vista').addEventListener('click', fecharVistaContrato);
    document.getElementById('cortina-contrato-vista').addEventListener('click', function (evento) {
        if (evento.target === this) fecharVistaContrato();
    });
    document.getElementById('imprimir-contrato-vista').addEventListener('click', function () {
        document.body.classList.add('imprimindo-contrato');
        window.print();
    });
    window.addEventListener('afterprint', function () {
        document.body.classList.remove('imprimindo-contrato');
    });
    document.getElementById('cortina-contrato').addEventListener('click', function (evento) {
        if (evento.target === this) this.classList.remove('aberta');
    });
    document.getElementById('form-contrato').addEventListener('submit', function (evento) {
        evento.preventDefault();
        salvarContrato().then(function (salvo) {
            if (!salvo) return;
            document.getElementById('cortina-contrato').classList.remove('aberta');
            carregarContratos();
        });
    });
    document.getElementById('btn-gerar-contrato').addEventListener('click', function () {
        salvarContrato().then(function (salvo) {
            if (!salvo) return;
            try {
                gerarPdfContratoMei(salvo);
                document.getElementById('cortina-contrato').classList.remove('aberta');
                carregarContratos();
            } catch (erro) {
                document.getElementById('contrato-status').textContent = erro.message || 'Erro ao gerar o contrato.';
            }
        });
    });
    var corpoContrato = document.getElementById('corpo-contrato');
    if (corpoContrato) corpoContrato.addEventListener('click', function (evento) {
        var gerar = evento.target.closest('.gerar-contrato');
        var editar = evento.target.closest('.editar-contrato');
        var excluir = evento.target.closest('.excluir-contrato');
        var indice = parseInt((gerar || editar || excluir || {}).getAttribute ? (gerar || editar || excluir).getAttribute('data-indice') : '', 10);
        var item = contratosMei[indice];
        if (!item) return;
        if (gerar) {
            try { gerarPdfContratoMei(item); }
            catch (erro) { avisoContrato(erro.message || 'Erro ao gerar o contrato.'); }
            return;
        }
        if (editar) { abrirContrato(item); return; }
        if (!confirm('Excluir ' + (item.nome_completo || 'este contrato') + '?')) return;
        fetch(urlExcluirContrato.replace('__ID__', item.id), {
            method: 'DELETE',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }
        }).then(function (resposta) {
            return resposta.json().then(function (dados) { return { ok: resposta.ok, dados: dados }; });
        }).then(function (resultado) {
            if (!resultado.ok) {
                avisoContrato((resultado.dados && resultado.dados.message) || 'Erro ao excluir o contrato.');
                return;
            }
            carregarContratos();
        }).catch(function () { avisoContrato('Erro ao excluir o contrato.'); });
    });
    if (consultaRh) carregarContratos();
</script>
