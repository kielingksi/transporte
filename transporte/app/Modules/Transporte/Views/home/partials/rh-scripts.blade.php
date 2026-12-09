    var routeRhListarHome = @json(Route::has('transportadora.rh.listar') ? route('transportadora.rh.listar') : '');
    var routeRhCriarHome = @json(Route::has('transportadora.rh.criar') ? route('transportadora.rh.criar') : '');
    var routeRhAtualizarHome = @json(Route::has('transportadora.rh.atualizar') ? route('transportadora.rh.atualizar', ['id' => '__ID__']) : '');
    var routeRhExcluirHome = @json(Route::has('transportadora.rh.excluir') ? route('transportadora.rh.excluir', ['id' => '__ID__']) : '');
    var routeRhArquivosListarHome = @json(Route::has('transportadora.rh.arquivos.listar') ? route('transportadora.rh.arquivos.listar', ['id' => '__ID__']) : '');
    var routeRhArquivosCriarHome = @json(Route::has('transportadora.rh.arquivos.criar') ? route('transportadora.rh.arquivos.criar', ['id' => '__ID__']) : '');
    var routeRhArquivosExcluirHome = @json(Route::has('transportadora.rh.arquivos.excluir') ? route('transportadora.rh.arquivos.excluir', ['id' => '__ID__', 'arquivo' => '__ARQUIVO__']) : '');
    var colaboradoresRhHome = [];
    var empresaContratoRhHome = {
        nome: 'Kieling Soluções Integradas',
        razao: 'Kieling Soluções Integradas',
        cnpj: '55.123.349/0001-02',
        endereco: 'Rua Nilo Milano, n. 122, Bairro Lara, Alegrete/RS'
    };

    function mostrarPainelRhHome() {
        $('#painel-historico-home, #painel-cadastro-home, #painel-evolucao-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-gps-home, #painel-comercial-home, #painel-material-comercial-home, #painel-declaracao-home, #painel-manifestar-entrega-home').addClass('d-none');
        $('#painel-rh-home').removeClass('d-none');
        $('#btn-atualizar-cadastro-home, #btn-evolucao-grafica-home, #btn-importar-home, #btn-tratar-telefonia-home, #btn-sistemas-apoio-home, #btn-previsao-custo-home, #btn-rh-home, #btn-gps-home, #btn-manifestar-entrega-home, #btn-comercial-home').addClass('d-none');
        $('#botoes-rh-home').addClass('d-none');
        rotuloVoltarConsultaAtualHome();
        ilustracaoAcessoRapidoNfe('rh');
        $('#btn-voltar-historico-home').removeClass('d-none');
        carregarListaRhHome();
    }

    function escapeHtmlRhHome(valor) {
        return $('<div>').text(valor == null ? '' : String(valor)).html();
    }

    function somenteDigitosRhHome(valor) {
        return String(valor || '').replace(/\D/g, '');
    }

    function mascaraCpfRhHome(valor) {
        var d = somenteDigitosRhHome(valor).slice(0, 11);
        if (d.length <= 3) return d;
        if (d.length <= 6) return d.slice(0, 3) + '.' + d.slice(3);
        if (d.length <= 9) return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6);
        return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6, 9) + '-' + d.slice(9);
    }

    function mascaraCnpjRhHome(valor) {
        var d = somenteDigitosRhHome(valor).slice(0, 14);
        if (d.length <= 2) return d;
        if (d.length <= 5) return d.slice(0, 2) + '.' + d.slice(2);
        if (d.length <= 8) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5);
        if (d.length <= 12) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8);
        return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8, 12) + '-' + d.slice(12);
    }

    function alternarCnpjRhHome() {
        var mei = $('#rh-tipo').val() === 'mei';
        $('#grupo-rh-cnpj').toggleClass('d-none', !mei);
        $('#rh-cnpj').prop('required', mei);
        if (!mei) {
            $('#rh-cnpj').val('');
        }
    }

    function payloadRhHome() {
        return {
            _token: csrfTokenHome,
            nome_completo: $('#rh-nome').val() || '',
            endereco: $('#rh-endereco').val() || '',
            telefone_contato: $('#rh-telefone').val() || '',
            cpf: $('#rh-cpf').val() || '',
            rg: $('#rh-rg').val() || '',
            tipo_pessoa: $('#rh-tipo').val() || 'pf',
            cnpj: $('#rh-cnpj').val() || '',
            banco: $('#rh-banco').val() || '',
            agencia: $('#rh-agencia').val() || '',
            conta: $('#rh-conta').val() || '',
            pix: $('#rh-pix').val() || '',
            funcao: $('#rh-funcao').val() || '',
            perfil: $('#rh-perfil').val() || '',
            senha: ($('#rh-senha').val() || '').trim(),
            valor_diaria: $('#rh-diaria').val() || '',
            data_contratacao: $('#rh-data-contratacao').val() || '',
            obrigacoes: $('#rh-obrigacoes').val() || ''
        };
    }

    function limparFormRhHome() {
        $('#rh-id').val('');
        $('#rh-nome').val('');
        $('#rh-endereco').val('');
        $('#rh-telefone').val('');
        $('#rh-cpf').val('');
        $('#rh-rg').val('');
        $('#rh-tipo').val('pf');
        $('#rh-cnpj').val('');
        $('#rh-banco').val('');
        $('#rh-agencia').val('');
        $('#rh-conta').val('');
        $('#rh-pix').val('');
        $('#rh-funcao').val('');
        $('#rh-perfil').val('');
        $('#rh-senha').val('').attr('placeholder', 'Informe a senha');
        $('#rh-diaria').val('');
        $('#rh-data-contratacao').val('');
        $('#rh-obrigacoes').val('');
        $('#rh-arquivo').val('');
        alternarCnpjRhHome();
        atualizarPainelArquivosRhHome();
    }

    function preencherFormRhHome(item) {
        item = item || {};
        $('#rh-id').val(item.id || '');
        $('#rh-nome').val(item.nome_completo || '');
        $('#rh-endereco').val(item.endereco || '');
        $('#rh-telefone').val(item.telefone_contato || '');
        $('#rh-cpf').val(item.cpf || '');
        $('#rh-rg').val(item.rg || '');
        $('#rh-tipo').val(item.tipo_pessoa || 'pf');
        $('#rh-cnpj').val(item.cnpj || '');
        $('#rh-banco').val(item.banco || '');
        $('#rh-agencia').val(item.agencia || '');
        $('#rh-conta').val(item.conta || '');
        $('#rh-pix').val(item.pix || '');
        $('#rh-funcao').val(item.funcao || '');
        $('#rh-perfil').val(item.perfil || '');
        $('#rh-senha').val(item.senha || '').attr('placeholder', item.senha ? '' : (item.id ? (item.tem_senha ? 'Senha já cadastrada' : 'Deixe em branco para manter a senha atual') : 'Informe a senha'));
        $('#rh-diaria').val(item.valor_diaria == null || item.valor_diaria === '' ? '' : valorParaMascaraMoedaNfse(item.valor_diaria));
        $('#rh-data-contratacao').val(item.data_contratacao || '');
        $('#rh-obrigacoes').val(item.obrigacoes || '');
        alternarCnpjRhHome();
        atualizarPainelArquivosRhHome();
    }

    function urlArquivoRhHome(modelo, id, arquivoId) {
        return String(modelo || '')
            .replace('__ID__', encodeURIComponent(id))
            .replace('__ARQUIVO__', encodeURIComponent(arquivoId || ''));
    }

    function formatarTamanhoArquivoRhHome(bytes) {
        var valor = Number(bytes) || 0;
        if (valor < 1024) return valor + ' B';
        if (valor < 1048576) return (valor / 1024).toFixed(1).replace('.', ',') + ' KB';
        return (valor / 1048576).toFixed(1).replace('.', ',') + ' MB';
    }

    function renderizarArquivosRhHome(lista) {
        var itens = Array.isArray(lista) ? lista : [];
        if (!itens.length) {
            $('#lista-rh-arquivos').html('<li class="text-muted">Nenhum arquivo vinculado.</li>');
            return;
        }
        var html = '';
        itens.forEach(function(arquivo) {
            var icone = arquivo.tipo === 'PDF' ? 'fa-file-pdf' : 'fa-file-image';
            html += '<li>' +
                '<i class="fas ' + icone + '"></i>' +
                '<span class="rh-arquivo-nome" title="' + escapeHtmlRhHome(arquivo.nome) + '">' + escapeHtmlRhHome(arquivo.nome) + '</span>' +
                '<span>' + escapeHtmlRhHome(arquivo.tipo) + '</span>' +
                '<span class="text-muted">' + escapeHtmlRhHome(formatarTamanhoArquivoRhHome(arquivo.tamanho)) + '</span>' +
                '<span class="rh-arquivo-acoes">' +
                    '<button type="button" class="btn btn-info btn-sm btn-ver-arquivo-rh" data-url="' + escapeHtmlRhHome(arquivo.url) + '"><i class="fas fa-eye me-1"></i>Visualizar</button>' +
                    '<button type="button" class="btn btn-danger btn-sm btn-remover-arquivo-rh" data-id="' + escapeHtmlRhHome(arquivo.id) + '"><i class="fas fa-trash me-1"></i>Excluir</button>' +
                '</span>' +
            '</li>';
        });
        $('#lista-rh-arquivos').html(html);
    }

    function atualizarPainelArquivosRhHome() {
        var id = String($('#rh-id').val() || '').trim();
        var edicao = id !== '';
        $('#grupo-rh-arquivos').toggleClass('d-none', !edicao);
        if (!edicao) {
            renderizarArquivosRhHome([]);
            return;
        }
        carregarArquivosRhHome(id);
    }

    function carregarArquivosRhHome(id) {
        if (!routeRhArquivosListarHome) {
            renderizarArquivosRhHome([]);
            return;
        }
        $.ajax({
            url: urlArquivoRhHome(routeRhArquivosListarHome, id),
            type: 'GET',
            success: function(response) {
                renderizarArquivosRhHome(response && response.success ? response.dados : []);
            },
            error: function() {
                $('#lista-rh-arquivos').html('<li class="text-danger">Erro ao carregar os arquivos vinculados.</li>');
            }
        });
    }

    function arquivoPermitidoRhHome(arquivo) {
        var nome = String(arquivo && arquivo.name ? arquivo.name : '').toLowerCase();
        var tipo = String(arquivo && arquivo.type ? arquivo.type : '').toLowerCase();
        if (tipo === 'application/pdf' || /\.pdf$/.test(nome)) return true;
        if (tipo.indexOf('image/') === 0) return true;
        return /\.(jpe?g|png|gif|webp|bmp)$/.test(nome);
    }

    function vincularArquivosRhHome() {
        var id = String($('#rh-id').val() || '').trim();
        var entrada = document.getElementById('rh-arquivo');
        var arquivos = entrada && entrada.files ? Array.prototype.slice.call(entrada.files) : [];
        if (!id) {
            alert('Salve o colaborador antes de vincular arquivos.');
            return;
        }
        if (!arquivos.length) {
            alert('Selecione um PDF ou uma imagem para vincular.');
            return;
        }
        if (!routeRhArquivosCriarHome) {
            alert('Rota de arquivos do RH não encontrada.');
            return;
        }
        var invalidos = arquivos.filter(function(arquivo) { return !arquivoPermitidoRhHome(arquivo); });
        if (invalidos.length) {
            alert('Vincule apenas PDF ou imagem (JPG, PNG, GIF, WEBP ou BMP).');
            return;
        }
        var $btn = $('#btn-vincular-rh-arquivo');
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Vinculando');
        var indice = 0;
        function enviarProximo() {
            if (indice >= arquivos.length) {
                $btn.prop('disabled', false).html(htmlOriginal);
                $('#rh-arquivo').val('');
                carregarArquivosRhHome(id);
                return;
            }
            var form = new FormData();
            form.append('_token', csrfTokenHome);
            form.append('arquivo', arquivos[indice]);
            $.ajax({
                url: urlArquivoRhHome(routeRhArquivosCriarHome, id),
                type: 'POST',
                data: form,
                processData: false,
                contentType: false,
                success: function() {
                    indice++;
                    enviarProximo();
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).html(htmlOriginal);
                    alert((xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao vincular o arquivo.');
                    carregarArquivosRhHome(id);
                }
            });
        }
        enviarProximo();
    }

    function colaboradorRhPorIdHome(id) {
        var achado = null;
        (colaboradoresRhHome || []).forEach(function(item) {
            if (String(item.id) === String(id)) {
                achado = item;
            }
        });
        return achado;
    }

    function dadosFormularioRhHome() {
        var funcao = $('#rh-funcao').val() || '';
        var nomes = {
            auxiliar_carga: 'Auxiliar de carga',
            conferente: 'Conferente',
            motorista: 'Motorista',
            gestor_unidade: 'Gestor Unidade',
            administrativo: 'Administrativo'
        };
        var diaria = $('#rh-diaria').val() || '';
        var numero = null;
        if (typeof formatarMascaraMoedaNfse === 'function' && diaria) {
            var bruto = String(diaria).replace(/\./g, '').replace(',', '.');
            numero = parseFloat(bruto);
        }
        return {
            id: $('#rh-id').val() || '',
            nome_completo: $('#rh-nome').val() || '',
            endereco: $('#rh-endereco').val() || '',
            telefone_contato: $('#rh-telefone').val() || '',
            cpf: $('#rh-cpf').val() || '',
            rg: $('#rh-rg').val() || '',
            tipo_pessoa: $('#rh-tipo').val() || 'pf',
            tipo_pessoa_nome: $('#rh-tipo').val() === 'mei' ? 'MEI' : 'Pessoa física',
            cnpj: $('#rh-cnpj').val() || '',
            banco: $('#rh-banco').val() || '',
            agencia: $('#rh-agencia').val() || '',
            conta: $('#rh-conta').val() || '',
            pix: $('#rh-pix').val() || '',
            funcao: funcao,
            funcao_nome: nomes[funcao] || funcao,
            valor_diaria: isNaN(numero) ? diaria : numero,
            data_contratacao: $('#rh-data-contratacao').val() || '',
            obrigacoes: $('#rh-obrigacoes').val() || ''
        };
    }

    function renderizarListaRhHome(lista) {
        colaboradoresRhHome = Array.isArray(lista) ? lista : [];
        if (!colaboradoresRhHome.length) {
            $('#tabela-rh-home tbody').html('<tr><td colspan="8" class="text-center text-muted py-4">Nenhum colaborador cadastrado.</td></tr>');
            return;
        }
        var html = '';
        colaboradoresRhHome.forEach(function(item) {
            html += '<tr>' +
                '<td class="acao-rh">' +
                    '<button type="button" class="btn btn-link btn-sm p-0 btn-contrato-lista-rh" title="Gerar contrato" data-id="' + escapeHtmlRhHome(item.id) + '" style="color:#d9534f;"><i class="fas fa-file-pdf"></i></button>' +
                '</td>' +
                '<td class="acao-rh">' +
                    '<button type="button" class="btn btn-link btn-sm p-0 btn-editar-rh" title="Editar colaborador" data-id="' + escapeHtmlRhHome(item.id) + '" style="color:#7eb6ff;"><i class="fas fa-pencil-alt"></i></button>' +
                '</td>' +
                '<td class="acao-rh">' +
                    '<button type="button" class="btn btn-link btn-sm p-0 btn-excluir-rh" title="Excluir colaborador" data-id="' + escapeHtmlRhHome(item.id) + '" data-nome="' + escapeHtmlRhHome(item.nome_completo) + '" style="color:#d9534f;"><i class="fas fa-trash"></i></button>' +
                '</td>' +
                '<td style="padding:6px 8px;">' + escapeHtmlRhHome(item.nome_completo) + '</td>' +
                '<td style="padding:6px 8px; white-space:nowrap;">' + escapeHtmlRhHome(item.cpf) + '</td>' +
                '<td style="padding:6px 8px;">' + escapeHtmlRhHome(item.tipo_pessoa_nome) + '</td>' +
                '<td style="padding:6px 8px;">' + escapeHtmlRhHome(item.funcao_nome) + '</td>' +
                '<td style="padding:6px 8px; text-align:right; white-space:nowrap;">' + formatarMoedaHome(item.valor_diaria) + '</td>' +
            '</tr>';
        });
        $('#tabela-rh-home tbody').html(html);
    }

    function carregarListaRhHome() {
        if (!routeRhListarHome) {
            $('#tabela-rh-home tbody').html('<tr><td colspan="8" class="text-center text-danger py-4">Rota de RH não encontrada.</td></tr>');
            return;
        }
        $('#tabela-rh-home tbody').html('<tr><td colspan="8" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin me-1"></i>Carregando...</td></tr>');
        $.ajax({
            url: routeRhListarHome,
            type: 'GET',
            success: function(response) {
                renderizarListaRhHome(response && response.success && Array.isArray(response.dados) ? response.dados : []);
            },
            error: function() {
                $('#tabela-rh-home tbody').html('<tr><td colspan="8" class="text-center text-danger py-4">Erro ao carregar os colaboradores.</td></tr>');
            }
        });
    }

    function abrirCadastroRhHome() {
        limparFormRhHome();
        $('#modal-rh-home-titulo').html('<i class="fas fa-plus me-1"></i>Adicionar colaborador');
        $('#modal-rh-home').modal('show');
        setTimeout(function() {
            $('#rh-nome').trigger('focus');
        }, 200);
    }

    function abrirEdicaoRhHome(id) {
        var item = colaboradorRhPorIdHome(id);
        if (!item) {
            alert('Colaborador não encontrado.');
            return;
        }
        preencherFormRhHome(item);
        $('#modal-rh-home-titulo').html('<i class="fas fa-pencil-alt me-1"></i>Editar colaborador');
        $('#modal-rh-home').modal('show');
    }

    function salvarRhHome(depois) {
        var id = String($('#rh-id').val() || '').trim();
        var url = id
            ? String(routeRhAtualizarHome).replace('__ID__', encodeURIComponent(id))
            : routeRhCriarHome;
        if (!url) {
            alert('Rota de RH não encontrada.');
            return;
        }
        var payload = payloadRhHome();
        if (id) {
            payload._method = 'PUT';
        }
        var $btn = $('#btn-salvar-rh-home');
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Salvando');
        $.ajax({
            url: url,
            type: 'POST',
            data: payload,
            success: function(response) {
                if (response && response.message) {
                    alert(response.message);
                }
                if (response && response.dados) {
                    preencherFormRhHome(response.dados);
                }
                carregarListaRhHome();
                if (typeof depois === 'function') {
                    depois(response && response.dados ? response.dados : dadosFormularioRhHome());
                    return;
                }
                $('#modal-rh-home').modal('hide');
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao salvar o colaborador.');
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    }

    function textoPdfRhHome(valor) {
        return String(valor == null ? '' : valor)
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function dataExtensoRhHome(dataIso) {
        var meses = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
        var data = null;
        var partes = String(dataIso || '').slice(0, 10).split('-');
        if (partes.length === 3) {
            data = new Date(parseInt(partes[0], 10), parseInt(partes[1], 10) - 1, parseInt(partes[2], 10));
        }
        if (!data || isNaN(data.getTime())) {
            data = new Date();
        }
        return data.getDate() + ' de ' + meses[data.getMonth()] + ' de ' + data.getFullYear();
    }

    function nomeArquivoContratoRhHome(item) {
        var nome = String(item && item.nome_completo ? item.nome_completo : 'colaborador')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-zA-Z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '')
            .toLowerCase();
        return 'contrato_prestacao_servicos_mei_' + (nome || 'colaborador');
    }

    function paragrafosContratoRhHome(item) {
        var contratante = empresaContratoRhHome.razao || empresaContratoRhHome.nome || 'Kieling Soluções Integradas';
        var cnpjEmpresa = empresaContratoRhHome.cnpj || 'nao informado';
        var endEmpresa = empresaContratoRhHome.endereco || 'endereco da contratante';
        var valorMensalNumero = (function(valor) {
            if (typeof valor === 'number') {
                return valor;
            }
            var texto = String(valor == null ? '' : valor).trim();
            if (!texto) {
                return NaN;
            }
            if (texto.indexOf(',') >= 0) {
                texto = texto.replace(/\./g, '').replace(',', '.');
            }
            return parseFloat(texto);
        })(item.valor_diaria);
        var valorMensal = formatarMoedaHome(item.valor_diaria);
        var valorDiaria = isNaN(valorMensalNumero) ? valorMensal : formatarMoedaHome(valorMensalNumero / 30);
        var valorHora = isNaN(valorMensalNumero) ? valorMensal : formatarMoedaHome(valorMensalNumero / 30 / 8);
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
            { tipo: 'texto', texto: 'CONTRATADO: ' + (item.nome_completo || '') + ', inscrito no CPF sob n. ' + (item.cpf || '') +
                (item.rg ? ', RG n. ' + item.rg : '') +
                (item.cnpj ? ', representado pelo MEI inscrito no CNPJ n. ' + item.cnpj : '') +
                ', residente e domiciliado em ' + (item.endereco || 'endereco informado no cadastro') +
                (item.telefone_contato ? ', telefone ' + item.telefone_contato : '') +
                ', neste ato denominado CONTRATADO.' },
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
            { tipo: 'data', texto: 'Alegrete, ' + dataExtensoRhHome(item.data_contratacao) + '.' }
        ];
    }

    function gerarPdfContratoRhHome(item) {
        if (!window.jspdf || !window.jspdf.jsPDF) {
            throw new Error('Biblioteca PDF não carregada. Recarregue a página.');
        }
        if (!item || String(item.tipo_pessoa || '') !== 'mei' || somenteDigitosRhHome(item.cnpj).length !== 14) {
            throw new Error('O contrato de prestação de serviços é destinado a MEI. Informe tipo MEI e CNPJ válido.');
        }
        if (!String(item.nome_completo || '').trim() || somenteDigitosRhHome(item.cpf).length !== 11) {
            throw new Error('Informe nome completo e CPF para gerar o contrato.');
        }
        var JsPDF = window.jspdf.jsPDF;
        var doc = new JsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
        var margem = 12;
        var pageW = doc.internal.pageSize.getWidth();
        var pageH = doc.internal.pageSize.getHeight();
        var maxW = pageW - margem * 2;
        var y = 12;
        var blocos = paragrafosContratoRhHome(item);
        var linhaAltura = 3.15;

        function escreverTextoPdfRh(texto) {
            var linhas = doc.splitTextToSize(textoPdfRhHome(texto), maxW);
            linhas.forEach(function(linha) {
                if (y > pageH - margem) {
                    doc.addPage();
                    y = margem;
                }
                doc.text(linha, margem, y);
                y += linhaAltura;
            });
        }

        blocos.forEach(function(bloco) {
            if (bloco.tipo === 'titulo') {
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(10);
                doc.text(textoPdfRhHome(bloco.texto), pageW / 2, y, { align: 'center', maxWidth: maxW });
                y += 4.2;
                return;
            }
            if (bloco.tipo === 'clausula') {
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(7.5);
                escreverTextoPdfRh(bloco.titulo);
                doc.setFont('helvetica', 'normal');
                escreverTextoPdfRh(bloco.texto);
                y += 1.1;
                return;
            }
            if (bloco.tipo === 'data') {
                y += 12;
                if (y > pageH - 36) {
                    doc.addPage();
                    y = 24;
                }
                doc.setFont('helvetica', 'normal');
                doc.setFontSize(9);
                doc.text(textoPdfRhHome(bloco.texto), pageW - margem, y, { align: 'right' });
                y += 14;
                return;
            }
            doc.setFont('helvetica', bloco.tipo === 'lei' ? 'italic' : 'normal');
            doc.setFontSize(7.5);
            escreverTextoPdfRh(bloco.texto);
            y += 0.9;
        });

        y += 4;
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(7);
        doc.line(margem, y, margem + 70, y);
        doc.line(pageW - margem - 70, y, pageW - margem, y);
        y += 3.4;
        doc.text(textoPdfRhHome('CONTRATANTE'), margem, y);
        doc.text(textoPdfRhHome('CONTRATADO'), pageW - margem - 70, y);
        y += 4;
        doc.text(textoPdfRhHome(empresaContratoRhHome.nome || ''), margem, y);
        doc.text(textoPdfRhHome(item.nome_completo || ''), pageW - margem - 70, y);

        return doc.output('blob');
    }

    function executarContratoRhHome(item) {
        try {
            var blob = gerarPdfContratoRhHome(item);
            if (window.abrirPdfComLeitura) {
                if (!window.abrirPdfComLeitura(blob)) {
                    return;
                }
                return;
            }
            var url = URL.createObjectURL(blob);
            var aba = window.open(url, '_blank');
            if (!aba) {
                URL.revokeObjectURL(url);
                alert('O navegador bloqueou a nova aba. Permita pop-ups para este site e tente de novo.');
                return;
            }
            setTimeout(function() {
                URL.revokeObjectURL(url);
            }, 120000);
        } catch (erro) {
            alert(erro && erro.message ? erro.message : 'Erro ao gerar o contrato em PDF.');
        }
    }

    $('#btn-rh-home').on('click', function() {
        mostrarPainelRhHome();
    });

    $('#btn-retorno-rh-home').on('click', function() {
        mostrarPainelHistoricoHome();
    });

    $('#btn-adicionar-rh-home').on('click', function() {
        abrirCadastroRhHome();
    });

    $('#rh-tipo').on('change', function() {
        alternarCnpjRhHome();
    });

    $(document).on('input', '#rh-cpf', function() {
        this.value = mascaraCpfRhHome(this.value);
    });

    $(document).on('input', '#rh-cnpj', function() {
        this.value = mascaraCnpjRhHome(this.value);
    });

    $(document).on('input', '#rh-diaria', function() {
        this.value = formatarMascaraMoedaNfse(this.value);
    });

    $('#form-rh-home').on('submit', function(e) {
        e.preventDefault();
        salvarRhHome();
    });

    $('#btn-vincular-rh-arquivo').on('click', function() {
        vincularArquivosRhHome();
    });

    $('#lista-rh-arquivos').on('click', '.btn-ver-arquivo-rh', function() {
        var url = $(this).attr('data-url') || '';
        if (!url) {
            return;
        }
        var aba = window.open(url, '_blank');
        if (!aba) {
            alert('O navegador bloqueou a visualização. Permita pop-ups deste site para abrir o arquivo.');
        }
    });

    $('#lista-rh-arquivos').on('click', '.btn-remover-arquivo-rh', function() {
        var colaboradorId = String($('#rh-id').val() || '').trim();
        var arquivoId = $(this).data('id');
        if (!colaboradorId || !arquivoId || !routeRhArquivosExcluirHome) {
            return;
        }
        if (!confirm('Excluir este arquivo vinculado?')) {
            return;
        }
        $.ajax({
            url: urlArquivoRhHome(routeRhArquivosExcluirHome, colaboradorId, arquivoId),
            type: 'POST',
            data: { _method: 'DELETE', _token: csrfTokenHome },
            success: function(response) {
                renderizarArquivosRhHome(response && response.dados ? response.dados : []);
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao excluir o arquivo.');
            }
        });
    });

    $('#btn-contrato-rh-home').on('click', function() {
        var dados = dadosFormularioRhHome();
        if (String(dados.tipo_pessoa) !== 'mei') {
            alert('O contrato de prestação de serviços é destinado a MEI. Selecione o tipo MEI e informe o CNPJ.');
            return;
        }
        salvarRhHome(function(salvo) {
            executarContratoRhHome(salvo || dados);
        });
    });

    $('#tabela-rh-home').on('click', '.btn-editar-rh', function() {
        abrirEdicaoRhHome($(this).data('id'));
    });

    $('#tabela-rh-home').on('click', '.btn-contrato-lista-rh', function() {
        var item = colaboradorRhPorIdHome($(this).data('id'));
        if (!item) {
            alert('Colaborador não encontrado.');
            return;
        }
        executarContratoRhHome(item);
    });

    $('#tabela-rh-home').on('click', '.btn-excluir-rh', function() {
        var id = $(this).data('id');
        var nome = $(this).attr('data-nome') || 'este colaborador';
        if (!confirm('Excluir ' + nome + '?')) {
            return;
        }
        if (!routeRhExcluirHome) {
            return;
        }
        $.ajax({
            url: String(routeRhExcluirHome).replace('__ID__', encodeURIComponent(id)),
            type: 'POST',
            data: { _method: 'DELETE', _token: csrfTokenHome },
            success: function(response) {
                if (response && response.message) {
                    alert(response.message);
                }
                carregarListaRhHome();
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao excluir o colaborador.');
            }
        });
    });
