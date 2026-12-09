        // ========== CONSULTA DE CADASTRO DE TELEFONES ==========
        var telefonesConsultaBase = [];
        var filtroContadorTelefoneAtivo = '';
        var consultaTelefonesTipo = 'com_importacao';
        var carregandoSemFaturamento = false;
        var opcoesCadastroPreparadas = false;
        var opcoesHtmlPorEmpresa = { colaborador: {}, plano: {}, cc: {} };
        var htmlOpcoesStatus = '<option value="1">Ativo</option><option value="0">Inativo</option>';
        var resumoTelefonesCadastroInicial = {!! json_encode($resumoTelefonesCadastro ?? ['total' => 0, 'sem_colaborador' => 0, 'sem_plano' => 0, 'sem_importacao' => 0, 'com_faturamento' => 0]) !!};
        var consultaTodosCadastro = {!! !empty($consultaTodosCadastro) ? 'true' : 'false' !!};
        var idsEmpresasTratamentoCadastro = {!! json_encode($idsEmpresasTratamento ?? null) !!};
        var cadastroColaboradores = {!! json_encode(collect($colaboradoresCadastro ?? $colaboradores ?? [])->map(function ($item) {
            return ['id' => $item->id, 'nome' => $item->nome_colaborador, 'id_empresa' => $item->id_empresa];
        })->values()) !!};
        var cadastroPlanos = {!! json_encode(collect($planosCadastro ?? $planos ?? [])->map(function ($item) {
            return ['id' => $item->id, 'nome' => $item->nome_plano, 'valor' => $item->valor, 'id_empresa' => $item->id_empresa];
        })->values()) !!};
        var cadastroCentrosCusto = {!! json_encode(collect($centrosCustoCadastro ?? $centrosCusto ?? [])->map(function ($item) {
            return ['id' => $item->id, 'nome' => $item->nome_cc, 'id_empresa' => $item->id_empresa];
        })->values()) !!};

        function idEmpresaFiltroCadastro() {
            var $el = $('#filtro-empresa-cadastro');
            if (!$el.length) {
                return '';
            }
            return $el.val() || '';
        }

        function dadosFiltrosCadastroTelefones(extras) {
            var dados = $.extend({
                _token: '{{ csrf_token() }}',
                telefone: $('#filtro-telefone').val() || '',
                colaborador: $('#filtro-colaborador').val() || ''
            }, extras || {});
            var empresa = idEmpresaFiltroCadastro();
            if (empresa) {
                dados.id_empresa = empresa;
            }
            if (consultaTodosCadastro) {
                dados.consultar_todos = 1;
            }
            return dados;
        }

        function atualizarFiltroColaboradorPorEmpresa() {
            var empresaId = idEmpresaFiltroCadastro();
            var lista = cadastroColaboradores || [];
            if (empresaId) {
                lista = lista.filter(function(item) {
                    return String(item.id_empresa || '') === String(empresaId);
                });
            }
            var filtroVal = $('#filtro-colaborador').val();
            var htmlFiltro = '<option value="">Todos</option>';
            lista.forEach(function(item) {
                htmlFiltro += '<option value="' + item.id + '">' + escapeHtmlCadastro(item.nome || '') + '</option>';
            });
            if ($('#filtro-colaborador').data('select2')) {
                $('#filtro-colaborador').select2('destroy');
            }
            var aindaExiste = lista.some(function(item) {
                return String(item.id) === String(filtroVal || '');
            });
            $('#filtro-colaborador').html(htmlFiltro).val(aindaExiste ? filtroVal : '');
            if ($.fn.select2) {
                inicializarSelect2FiltrosCadastro();
            }
        }

        function filtrarOpcoesPorEmpresasTratamento(lista) {
            if (!Array.isArray(idsEmpresasTratamentoCadastro)) {
                return lista || [];
            }
            if (!idsEmpresasTratamentoCadastro.length) {
                return [];
            }
            var ids = idsEmpresasTratamentoCadastro.map(String);
            return (lista || []).filter(function(item) {
                return ids.indexOf(String(item.id_empresa || '')) !== -1;
            });
        }

        function escapeHtmlCadastro(valor) {
            return $('<div>').text(valor == null ? '' : String(valor)).html();
        }

        function rotuloPlanoCadastro(nome, valor) {
            var nomePlano = nome || '';
            if (!nomePlano) {
                return '';
            }

            var valorFormatado = formatarMoedaCadastro(valor);
            if (!valorFormatado) {
                return nomePlano;
            }

            return nomePlano + ' (' + valorFormatado + ')';
        }

        function agruparOpcoesCadastro(lista) {
            var porEmpresa = { todos: '<option value="">Selecione</option>' };
            (lista || []).forEach(function(item) {
                var empresaId = String(item.id_empresa || '');
                var option = '<option value="' + item.id + '">' + escapeHtmlCadastro(item.nome || '') + '</option>';
                if (!porEmpresa[empresaId]) {
                    porEmpresa[empresaId] = '<option value="">Selecione</option>';
                }
                porEmpresa[empresaId] += option;
                porEmpresa.todos += option;
            });
            return porEmpresa;
        }

        function agruparOpcoesPlanosCadastro(lista) {
            var porEmpresa = { todos: '<option value="">Selecione</option>' };
            (lista || []).forEach(function(item) {
                var empresaId = String(item.id_empresa || '');
                var nomePlano = item.nome || '';
                var valorFranquia = item.valor != null && item.valor !== '' ? String(item.valor) : '';
                var rotulo = rotuloPlanoCadastro(nomePlano, valorFranquia);
                var attrs = ' data-nome-plano="' + escapeHtmlCadastro(nomePlano) + '"';
                if (valorFranquia !== '') {
                    attrs += ' data-valor-franquia="' + escapeHtmlCadastro(valorFranquia) + '"';
                }
                var option = '<option value="' + item.id + '"' + attrs + '>' + escapeHtmlCadastro(rotulo) + '</option>';
                if (!porEmpresa[empresaId]) {
                    porEmpresa[empresaId] = '<option value="">Selecione</option>';
                }
                porEmpresa[empresaId] += option;
                porEmpresa.todos += option;
            });
            return porEmpresa;
        }

        function prepararOpcoesCadastroTelefones() {
            if (opcoesCadastroPreparadas) {
                return;
            }
            opcoesHtmlPorEmpresa.colaborador = agruparOpcoesCadastro(cadastroColaboradores);
            opcoesHtmlPorEmpresa.plano = agruparOpcoesPlanosCadastro(cadastroPlanos);
            opcoesHtmlPorEmpresa.cc = agruparOpcoesCadastro(cadastroCentrosCusto);
            opcoesCadastroPreparadas = true;
        }

        function marcarOpcaoSelecionada(htmlOpcoes, valor) {
            if (valor === null || valor === undefined || valor === '') {
                return htmlOpcoes;
            }
            var needle = 'value="' + valor + '"';
            if (htmlOpcoes.indexOf(needle) === -1) {
                return htmlOpcoes;
            }
            return htmlOpcoes.replace(needle, needle + ' selected');
        }

        function htmlOpcoesPorEmpresa(grupo, empresaId, selecionado) {
            var mapa = opcoesHtmlPorEmpresa[grupo] || {};
            var html = mapa[empresaId] || mapa.todos || '<option value="">Selecione</option>';
            return marcarOpcaoSelecionada(html, selecionado);
        }

        function parseMoedaCadastro(valor) {
            if (valor === null || valor === undefined) {
                return '';
            }

            var texto = String(valor).trim();
            if (texto === '' || texto === '-') {
                return '';
            }

            texto = texto.replace(/[R$\s]/g, '');
            if (texto.indexOf(',') !== -1) {
                texto = texto.replace(/\./g, '').replace(',', '.');
            }

            var numero = parseFloat(texto);
            if (isNaN(numero)) {
                return '';
            }

            return numero.toFixed(2);
        }

        function formatarMoedaCadastro(valor) {
            var numero = parseMoedaCadastro(valor);
            if (numero === '') {
                return '';
            }

            return Number(numero).toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function telefoneSemColaborador(telefone) {
            return !telefone || telefone.id_colaborador === null || telefone.id_colaborador === undefined || telefone.id_colaborador === '';
        }

        function telefoneSemPlano(telefone) {
            return !telefone || telefone.id_plano === null || telefone.id_plano === undefined || telefone.id_plano === '';
        }

        function exibirResumoContadoresTelefones(resumo) {
            if (!resumo) {
                return;
            }

            if (resumo.total !== undefined && resumo.total !== null) {
                $('#stat-total-qtd').text(resumo.total);
            }
            if (resumo.sem_colaborador !== undefined && resumo.sem_colaborador !== null) {
                $('#stat-sem-colaborador-qtd').text(resumo.sem_colaborador);
            }
            if (resumo.sem_plano !== undefined && resumo.sem_plano !== null) {
                $('#stat-sem-plano-qtd').text(resumo.sem_plano);
            }
            if (resumo.sem_importacao !== undefined && resumo.sem_importacao !== null) {
                $('#stat-sem-importacao-qtd').text(resumo.sem_importacao);
            }
            if (resumo.com_faturamento !== undefined && resumo.com_faturamento !== null) {
                $('#stat-com-faturamento-qtd').text(resumo.com_faturamento);
            }
        }

        function carregarResumoTelefonesCadastro(callback) {
            $.ajax({
                url: '{{ route("tratar-telecom.resumo-telefones-cadastro") }}',
                type: 'POST',
                data: dadosFiltrosCadastroTelefones(),
                success: function(response) {
                    if (response.success && response.resumo) {
                        resumoTelefonesCadastroInicial = response.resumo;
                        exibirResumoContadoresTelefones(response.resumo);
                    }

                    if (typeof callback === 'function') {
                        callback();
                    }
                },
                error: function() {
                    exibirResumoContadoresTelefones(resumoTelefonesCadastroInicial);

                    if (typeof callback === 'function') {
                        callback();
                    }
                }
            });
        }

        function marcarStatTelefoneAtivo(filtro) {
            $('.stat-telefone').removeClass('ativo');
            if (filtro) {
                $('.stat-telefone[data-filtro="' + filtro + '"]').addClass('ativo');
            }
        }

        function construirLinhaTelefone(telefone) {
            var empresaId = String(telefone.id_empresa || '');
            var id = telefone.id;
            var htmlStatus = marcarOpcaoSelecionada(htmlOpcoesStatus, String(parseInt(telefone.status, 10) === 1 ? 1 : 0));

            return '<tr class="linha-telefone linha-telefone-resumo" data-id="' + id + '" data-empresa="' + empresaId + '">' +
                '<td style="white-space:nowrap;">' +
                    '<a href="#" class="telefone-expandir-cadastro-home" data-id="' + id + '" ' +
                        'title="Clique para expandir ou ocultar os centros de custo (CC1, CC2 e CC3)">' +
                        '<span class="setas-expansao-tel" aria-hidden="true">' +
                            '<i class="fas fa-caret-up seta-cima"></i>' +
                            '<i class="fas fa-caret-down seta-baixo"></i>' +
                        '</span>' +
                        '<span class="telefone-numero-cadastro-home">' + escapeHtmlCadastro(telefone.numero_telefone) + '</span>' +
                    '</a>' +
                '</td>' +
                '<td><select class="form-control form-control-sm campo-status" data-id="' + id + '">' +
                    htmlStatus +
                '</select></td>' +
                '<td><select class="form-control form-control-sm campo-colaborador" data-id="' + id + '" data-empresa="' + empresaId + '">' +
                    htmlOpcoesPorEmpresa('colaborador', empresaId, telefone.id_colaborador) +
                '</select></td>' +
                '<td><select class="form-control form-control-sm campo-plano" data-id="' + id + '" data-empresa="' + empresaId + '">' +
                    htmlOpcoesPorEmpresa('plano', empresaId, telefone.id_plano) +
                '</select></td>' +
                '<td><input type="text" class="form-control form-control-sm campo-contrato-oper" data-id="' + id + '" value="' + escapeHtmlCadastro(formatarMoedaCadastro(telefone.contrato_oper)) + '" inputmode="decimal" placeholder="0,00"></td>' +
            '</tr>' +
            '<tr class="linha-telefone-detalhe d-none" data-id="' + id + '" style="background:rgba(255,255,255,0.03);">' +
                '<td colspan="5" style="padding:8px 12px 10px 28px;">' +
                    '<div class="row" style="font-size:11px;">' +
                        '<div class="col-md-4">' +
                            '<label class="mb-1" style="font-size:10px;font-weight:700;">CC1</label>' +
                            '<select class="form-control form-control-sm campo-cc1" data-id="' + id + '">' +
                                htmlOpcoesPorEmpresa('cc', empresaId, telefone.id_cc1) +
                            '</select>' +
                        '</div>' +
                        '<div class="col-md-4">' +
                            '<label class="mb-1" style="font-size:10px;font-weight:700;">CC2</label>' +
                            '<select class="form-control form-control-sm campo-cc2" data-id="' + id + '">' +
                                htmlOpcoesPorEmpresa('cc', empresaId, telefone.id_cc2) +
                            '</select>' +
                        '</div>' +
                        '<div class="col-md-4">' +
                            '<label class="mb-1" style="font-size:10px;font-weight:700;">CC3</label>' +
                            '<select class="form-control form-control-sm campo-cc3" data-id="' + id + '">' +
                                htmlOpcoesPorEmpresa('cc', empresaId, telefone.id_cc3) +
                            '</select>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
            '</tr>';
        }

        function colspanCadastroTelefones() {
            return 5;
        }

        function atualizarContadorRegistrosConsulta(total) {
            var quantidade = total || 0;
            $('#contador-registros-consulta').text('Registros apresentados: ' + quantidade);
        }

        function atualizarTabelaTelefones(telefones) {
            var $tbody = $('#tbody-telefones');
            var $mensagemSemTelefones = $('#mensagem-sem-telefones');
            var colspan = colspanCadastroTelefones();

            prepararOpcoesCadastroTelefones();
            destruirSelect2CadastroTabela();
            $tbody.empty();

            if (telefones && telefones.length > 0) {
                var htmlLinhas = '';
                telefones.forEach(function(telefone) {
                    htmlLinhas += construirLinhaTelefone(telefone);
                });
                $tbody.html(htmlLinhas);
                $mensagemSemTelefones.hide();
                atualizarContadorRegistrosConsulta(telefones.length);
                inicializarTelefonesEdicaoInline();
                inicializarExpandirCadastroHome();
                inicializarSelect2CadastroTabela();
            } else {
                $tbody.html('<tr><td colspan="' + colspan + '" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-info-circle me-1"></i>Nenhum telefone encontrado com os filtros aplicados.</td></tr>');
                $mensagemSemTelefones.hide();
                atualizarContadorRegistrosConsulta(0);
            }
        }

        function definirConsultaTelefones(telefones, resetarFiltroContador, manterResumoExibido) {
            telefonesConsultaBase = telefones || [];

            if (!manterResumoExibido) {
                exibirResumoContadoresTelefones({
                    total: telefonesConsultaBase.length,
                    sem_colaborador: telefonesConsultaBase.filter(telefoneSemColaborador).length,
                    sem_plano: telefonesConsultaBase.filter(telefoneSemPlano).length
                });
            }

            if (resetarFiltroContador) {
                filtroContadorTelefoneAtivo = filtroContadorTelefoneAtivo || 'total';
            }

            marcarStatTelefoneAtivo(filtroContadorTelefoneAtivo);
            atualizarTabelaTelefones(telefonesConsultaBase);
        }

        function limparListaTelefonesCadastro() {
            telefonesConsultaBase = [];
            consultaTelefonesTipo = 'com_importacao';
            filtroContadorTelefoneAtivo = '';
            marcarStatTelefoneAtivo('');
            $('#mensagem-sem-telefones').hide();
            atualizarContadorRegistrosConsulta(0);
            $('#tbody-telefones').html('<tr><td colspan="' + colspanCadastroTelefones() + '" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-info-circle me-1"></i>Clique em um dos botões de pré-filtro para consultar os telefones.</td></tr>');
        }

        function limparFiltrosTelefones() {
            filtroContadorTelefoneAtivo = '';
            $('#filtro-telefone').val('');
            $('#filtro-sem-campo').val('');
            if ($('#filtro-empresa-cadastro').length) {
                $('#filtro-empresa-cadastro').val('');
                atualizarFiltroColaboradorPorEmpresa();
            } else {
                $('#filtro-colaborador').val(null).trigger('change');
            }
            limparListaTelefonesCadastro();
            carregarResumoTelefonesCadastro();
        }

        function filtrarTelefones() {
            var campoSem = $('#filtro-sem-campo').val();

            if (campoSem) {
                filtrarTelefonesSemCampo(campoSem, '');
                return;
            }

            $('#tbody-telefones').html('<tr><td colspan="' + colspanCadastroTelefones() + '" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-spinner fa-spin me-1"></i>Carregando telefones...</td></tr>');

            $.ajax({
                url: '{{ route("tratar-telecom.filtrar-telefones") }}',
                type: 'POST',
                data: dadosFiltrosCadastroTelefones(),
                success: function(response) {
                    if (response.success) {
                        consultaTelefonesTipo = response.tipo_consulta || 'com_importacao';
                        definirConsultaTelefones(response.telefones || [], filtroContadorTelefoneAtivo !== 'sem_colaborador' && filtroContadorTelefoneAtivo !== 'sem_plano', true);
                    } else {
                        alert('Erro ao filtrar telefones: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function() {
                    alert('Erro ao filtrar telefones. Tente novamente.');
                }
            });
        }

        function filtrarTelefonesSemCampo(campo, descricao) {
            $('#filtro-sem-campo').prop('disabled', true);
            $('#tbody-telefones').html('<tr><td colspan="' + colspanCadastroTelefones() + '" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-spinner fa-spin me-1"></i>Carregando telefones...</td></tr>');

            $.ajax({
                url: '{{ route("tratar-telecom.telefones-sem-campo") }}',
                type: 'POST',
                data: dadosFiltrosCadastroTelefones({
                    campo: campo
                }),
                success: function(response) {
                    if (response.success) {
                        consultaTelefonesTipo = response.tipo_consulta || 'com_importacao';
                        definirConsultaTelefones(response.telefones || [], true, true);
                    } else {
                        alert('Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function() {
                    alert('Erro ao buscar telefones' + (descricao ? ' ' + descricao.toLowerCase() : '') + '. Tente novamente.');
                },
                complete: function() {
                    $('#filtro-sem-campo').prop('disabled', false);
                }
            });
        }

        function carregarTelefonesSemImportacao() {
            if (carregandoSemFaturamento) {
                return;
            }

            carregandoSemFaturamento = true;
            filtroContadorTelefoneAtivo = 'sem_importacao';
            marcarStatTelefoneAtivo('sem_importacao');
            $('#tbody-telefones').html('<tr><td colspan="' + colspanCadastroTelefones() + '" class="text-center text-muted" style="padding: 20px;"><i class="fas fa-spinner fa-spin me-1"></i>Carregando telefones sem faturamento...</td></tr>');

            $.ajax({
                url: '{{ route("tratar-telecom.telefones-sem-importacao") }}',
                type: 'POST',
                data: dadosFiltrosCadastroTelefones(),
                success: function(response) {
                    if (response.success) {
                        consultaTelefonesTipo = response.tipo_consulta || 'sem_importacao';
                        definirConsultaTelefones(response.telefones || [], false, true);
                    } else {
                        alert('Erro ao buscar telefones sem faturamento: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function() {
                    alert('Erro ao buscar telefones sem faturamento. Tente novamente.');
                },
                complete: function() {
                    carregandoSemFaturamento = false;
                }
            });
        }

        function aplicarFiltroContadorTelefones(filtro) {
            filtroContadorTelefoneAtivo = filtro || 'total';
            marcarStatTelefoneAtivo(filtroContadorTelefoneAtivo);

            if (filtro === 'sem_importacao') {
                carregarTelefonesSemImportacao();
                return;
            }

            if (filtro === 'com_faturamento') {
                $('#filtro-sem-campo').val('status_inativo');
                filtrarTelefonesSemCampo('status_inativo', 'Com Faturamento (Inativos)');
                return;
            }

            if (filtro === 'sem_colaborador') {
                $('#filtro-sem-campo').val('id_colaborador');
                filtrarTelefonesSemCampo('id_colaborador', 'Sem Colaborador');
                return;
            }

            if (filtro === 'sem_plano') {
                $('#filtro-sem-campo').val('id_plano');
                filtrarTelefonesSemCampo('id_plano', 'Sem Plano');
                return;
            }

            $('#filtro-sem-campo').val('');
            consultaTelefonesTipo = 'com_importacao';
            filtrarTelefones();
        }

        function textoOpcaoCadastroExport($select) {
            var valor = $select.val();
            if (!valor) {
                return '-';
            }

            var texto = $select.find('option:selected').text().trim();
            return texto === 'Selecione' ? '-' : texto;
        }

        function dadosPlanoCadastroExport($select) {
            if (!$select.val()) {
                return { plano: '-', valor_franquia: '-' };
            }

            var $opcao = $select.find('option:selected');
            var nomePlano = ($opcao.attr('data-nome-plano') || '').trim();
            if (!nomePlano) {
                var texto = $opcao.text().trim();
                var indiceParentese = texto.lastIndexOf(' (');
                nomePlano = indiceParentese > -1 ? texto.substring(0, indiceParentese) : texto;
            }

            var valorFranquia = $opcao.attr('data-valor-franquia');
            return {
                plano: nomePlano || '-',
                valor_franquia: valorFranquia ? (formatarMoedaCadastro(valorFranquia) || '-') : '-'
            };
        }

        function coletarLinhasConsultaCadastro() {
            var linhasAlteradas = {};
            $('#tbody-telefones tr.linha-alterada-telefone').each(function() {
                var id = $(this).data('id');
                if (id) {
                    linhasAlteradas[id] = $(this);
                }
            });

            if (!Object.keys(linhasAlteradas).length && telefonesConsultaBase.length) {
                return telefonesConsultaBase.map(function(telefone) {
                    return {
                        telefone: telefone.numero_telefone || '',
                        colaborador: telefone.colaborador || '-',
                        plano: telefone.plano || '-',
                        valor_franquia: telefone.valor_franquia != null && telefone.valor_franquia !== ''
                            ? (formatarMoedaCadastro(telefone.valor_franquia) || '-')
                            : '-',
                        cc1: telefone.cc1 || '-',
                        cc2: telefone.cc2 || '-',
                        cc3: telefone.cc3 || '-',
                        contrato_oper: formatarMoedaCadastro(telefone.contrato_oper) || '',
                        status: parseInt(telefone.status, 10) === 1 ? 'Ativo' : 'Inativo'
                    };
                });
            }

            var linhas = [];
            $('#tbody-telefones tr.linha-telefone').each(function() {
                var $linha = $(this);
                var id = $linha.data('id');
                var $detalhe = id ? $('#tbody-telefones tr.linha-telefone-detalhe[data-id="' + id + '"]') : $();
                var $plano = $linha.find('.campo-plano');
                var dadosPlano = dadosPlanoCadastroExport($plano);
                var $cc1 = $linha.find('.campo-cc1');
                var $cc2 = $linha.find('.campo-cc2');
                var $cc3 = $linha.find('.campo-cc3');
                if (!$cc1.length && $detalhe.length) {
                    $cc1 = $detalhe.find('.campo-cc1');
                    $cc2 = $detalhe.find('.campo-cc2');
                    $cc3 = $detalhe.find('.campo-cc3');
                }
                var telefoneTexto = $linha.find('.telefone-numero-cadastro-home').length
                    ? $linha.find('.telefone-numero-cadastro-home').text().trim()
                    : ($linha.find('.telefone-expandir-cadastro-home').length
                        ? $linha.find('.telefone-expandir-cadastro-home').clone().children().remove().end().text().trim()
                        : $linha.find('td:eq(0)').text().trim());
                linhas.push({
                    telefone: telefoneTexto,
                    colaborador: textoOpcaoCadastroExport($linha.find('.campo-colaborador')),
                    plano: dadosPlano.plano,
                    valor_franquia: dadosPlano.valor_franquia,
                    cc1: textoOpcaoCadastroExport($cc1),
                    cc2: textoOpcaoCadastroExport($cc2),
                    cc3: textoOpcaoCadastroExport($cc3),
                    contrato_oper: ($linha.find('.campo-contrato-oper').val() || '').trim(),
                    status: textoOpcaoCadastroExport($linha.find('.campo-status'))
                });
            });

            return linhas;
        }

        function escaparXmlExcelCadastro(valor) {
            return String(valor == null ? '' : valor)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function gerarNomeArquivoExcelCadastro() {
            var agora = new Date();
            var pad = function(numero) {
                return String(numero).padStart(2, '0');
            };

            return 'cadastro_telefones_' +
                agora.getFullYear() + '-' +
                pad(agora.getMonth() + 1) + '-' +
                pad(agora.getDate()) + '_' +
                pad(agora.getHours()) + '-' +
                pad(agora.getMinutes()) + '-' +
                pad(agora.getSeconds()) + '.xls';
        }

        function colunasExcelCadastro() {
            return {
                headers: ['Colaborador', 'Telefone', 'Plano', 'Valor Plano', 'Contratado Oper', 'CC1', 'CC2', 'CC3', 'Status'],
                campos: ['colaborador', 'telefone', 'plano', 'valor_franquia', 'contrato_oper', 'cc1', 'cc2', 'cc3', 'status']
            };
        }

        function ordenarLinhasExportCadastro(linhas) {
            return (linhas || []).slice().sort(function(a, b) {
                var nomeA = String(a.colaborador || '').trim();
                var nomeB = String(b.colaborador || '').trim();
                var vazioA = !nomeA || nomeA === '-';
                var vazioB = !nomeB || nomeB === '-';
                if (vazioA && !vazioB) {
                    return 1;
                }
                if (!vazioA && vazioB) {
                    return -1;
                }
                var cmp = nomeA.localeCompare(nomeB, 'pt-BR', { sensitivity: 'base' });
                if (cmp !== 0) {
                    return cmp;
                }
                return String(a.telefone || '').localeCompare(String(b.telefone || ''), 'pt-BR', { numeric: true, sensitivity: 'base' });
            });
        }

        function formatarDuracaoExportCadastro(segundos) {
            segundos = Math.max(0, Math.round(Number(segundos) || 0));
            if (segundos < 60) {
                return segundos + 's';
            }
            var minutos = Math.floor(segundos / 60);
            var resto = segundos % 60;
            return minutos + 'm ' + resto + 's';
        }

        function formatarTamanhoExportCadastro(bytes) {
            if (!bytes) {
                return '0 KB';
            }
            if (bytes < 1024) {
                return bytes + ' B';
            }
            if (bytes < 1024 * 1024) {
                return (bytes / 1024).toFixed(1) + ' KB';
            }
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }

        function estimarSegundosExportCadastro(qtd) {
            return Math.max(5, Math.round((Number(qtd) || 0) / 80) + 3);
        }

        function estimarBytesExportCadastro(qtd) {
            return 900 + ((Number(qtd) || 0) * 240);
        }

        function atualizarModalProgressoExportCadastro(pct, decorrido, estimado, status) {
            pct = Math.max(0, Math.min(100, pct));
            var restantePct = Math.max(0, Math.round(100 - pct));
            var restanteSeg = Math.max(0, estimado - decorrido);
            $('#prog-exp-cad-barra').css('width', pct.toFixed(1) + '%').text(Math.round(pct) + '%');
            $('#prog-exp-cad-decorrido').text(formatarDuracaoExportCadastro(decorrido));
            $('#prog-exp-cad-restante-pct').text(restantePct + '%');
            $('#prog-exp-cad-restante-tempo').text(formatarDuracaoExportCadastro(restanteSeg));
            $('#prog-exp-cad-status').text(status);
        }

        function iniciarTimerExportCadastro(estimado) {
            window._inicioExportCadastro = Date.now();
            window._estimadoExportCadastro = estimado;
            window._pctExportCadastro = 0;
            if (window._timerExportCadastro) {
                clearInterval(window._timerExportCadastro);
            }
            window._timerExportCadastro = setInterval(function() {
                var decorrido = (Date.now() - window._inicioExportCadastro) / 1000;
                var pctLinhas = window._pctExportCadastro || 0;
                var pctTempo = Math.min(90, (decorrido / Math.max(1, window._estimadoExportCadastro)) * 90);
                var pct = Math.min(95, Math.max(pctLinhas, pctTempo));
                var status = 'Gerando planilha...';
                if (pct < 20) {
                    status = 'Preparando arquivo Excel...';
                } else if (pct < 70) {
                    status = 'Gravando registros na planilha...';
                } else {
                    status = 'Finalizando exportação...';
                }
                atualizarModalProgressoExportCadastro(pct, decorrido, window._estimadoExportCadastro, status);
            }, 250);
        }

        function encerrarTimerExportCadastro() {
            if (window._timerExportCadastro) {
                clearInterval(window._timerExportCadastro);
                window._timerExportCadastro = null;
            }
        }

        function gerarExcelCadastroClientAsync(linhas, onProgress) {
            var colunas = colunasExcelCadastro();
            var partes = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<?mso-application progid="Excel.Sheet"?>',
                '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"',
                ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">',
                '<Styles>',
                '<Style ss:ID="Header"><Font ss:Bold="1"/></Style>',
                '</Styles>',
                '<Worksheet ss:Name="Cadastro Telefones"><Table>'
            ];

            partes.push('<Row>');
            colunas.headers.forEach(function(header) {
                partes.push('<Cell ss:StyleID="Header"><Data ss:Type="String">' + escaparXmlExcelCadastro(header) + '</Data></Cell>');
            });
            partes.push('</Row>');

            return new Promise(function(resolve) {
                var indice = 0;
                var lote = 80;

                function processarLote() {
                    var fim = Math.min(indice + lote, linhas.length);
                    for (; indice < fim; indice++) {
                        var linha = linhas[indice];
                        partes.push('<Row>');
                        colunas.campos.forEach(function(campo) {
                            partes.push('<Cell><Data ss:Type="String">' + escaparXmlExcelCadastro(linha[campo]) + '</Data></Cell>');
                        });
                        partes.push('</Row>');
                    }

                    if (typeof onProgress === 'function') {
                        onProgress(linhas.length ? (indice / linhas.length) : 1);
                    }

                    if (indice < linhas.length) {
                        setTimeout(processarLote, 0);
                        return;
                    }

                    partes.push('</Table></Worksheet></Workbook>');
                    resolve(partes.join(''));
                }

                processarLote();
            });
        }

        function baixarArquivoExcelCadastro(conteudo, nomeArquivo) {
            var blob = new Blob(['\ufeff' + conteudo], { type: 'application/vnd.ms-excel;charset=utf-8;' });
            var url = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.href = url;
            link.download = nomeArquivo;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(function() {
                URL.revokeObjectURL(url);
            }, 1000);
        }

        async function salvarExcelCadastroNaPasta(conteudo, nomeArquivo, fileHandle) {
            var blob = new Blob(['\ufeff' + conteudo], { type: 'application/vnd.ms-excel;charset=utf-8;' });
            if (fileHandle && fileHandle.createWritable) {
                var stream = await fileHandle.createWritable();
                await stream.write(blob);
                await stream.close();
                return 'local';
            }
            baixarArquivoExcelCadastro(conteudo, nomeArquivo);
            return 'download';
        }

        function resetarModalExportCadastro() {
            encerrarTimerExportCadastro();
            window._exportCadastroLinhas = [];
            window._pctExportCadastro = 0;
            $('#prog-exp-cad-acoes').show();
            $('#btn-exp-cad-cancelar, #btn-exp-cad-iniciar').prop('disabled', false);
            $('#prog-exp-cad-barra').removeClass('bg-danger bg-success').addClass('bg-info').css('width', '0%').text('0%');
        }

        function exportarExcelCadastroTelefones() {
            var linhas = ordenarLinhasExportCadastro(coletarLinhasConsultaCadastro());
            if (!linhas.length) {
                alert('Nenhum registro na consulta para exportar. Clique em um dos botões de pré-filtro para consultar os telefones.');
                return;
            }

            var nomeArquivo = gerarNomeArquivoExcelCadastro();
            var estimado = estimarSegundosExportCadastro(linhas.length);
            window._exportCadastroLinhas = linhas;
            window._exportCadastroNomeArquivo = nomeArquivo;
            window._pctExportCadastro = 0;

            $('#prog-exp-cad-nome').text(nomeArquivo);
            $('#prog-exp-cad-registros').text(linhas.length);
            $('#prog-exp-cad-tamanho').text(formatarTamanhoExportCadastro(estimarBytesExportCadastro(linhas.length)));
            $('#prog-exp-cad-estimado').text(formatarDuracaoExportCadastro(estimado));
            $('#prog-exp-cad-acoes').show();
            $('#btn-exp-cad-cancelar, #btn-exp-cad-iniciar').prop('disabled', false);
            $('#prog-exp-cad-barra').removeClass('bg-danger bg-success').addClass('bg-info');
            atualizarModalProgressoExportCadastro(0, 0, estimado, 'Clique em Exportar para gerar o arquivo.');
            $('#modalProgressoExportacaoCadastro').modal('show');
        }

        async function iniciarExportacaoCadastro() {
            var linhas = ordenarLinhasExportCadastro(window._exportCadastroLinhas || []);
            var nomeArquivo = window._exportCadastroNomeArquivo || gerarNomeArquivoExcelCadastro();
            if (!linhas.length) {
                alert('Nenhum registro na consulta para exportar.');
                return;
            }

            var fileHandle = null;
            if (window.showSaveFilePicker) {
                try {
                    fileHandle = await window.showSaveFilePicker({
                        suggestedName: nomeArquivo,
                        types: [{
                            description: 'Planilha Excel',
                            accept: { 'application/vnd.ms-excel': ['.xls'] }
                        }]
                    });
                } catch (erro) {
                    if (erro && erro.name === 'AbortError') {
                        return;
                    }
                    alert('Não foi possível escolher o local do arquivo: ' + (erro.message || 'Erro desconhecido'));
                    return;
                }
            }

            var estimado = estimarSegundosExportCadastro(linhas.length);
            $('#prog-exp-cad-acoes').hide();
            $('#prog-exp-cad-barra').removeClass('bg-danger bg-success').addClass('bg-info');
            iniciarTimerExportCadastro(estimado);

            try {
                var conteudo = await gerarExcelCadastroClientAsync(linhas, function(fracao) {
                    window._pctExportCadastro = Math.min(92, fracao * 92);
                });
                var destino = await salvarExcelCadastroNaPasta(conteudo, nomeArquivo, fileHandle);
                encerrarTimerExportCadastro();
                var decorrido = window._inicioExportCadastro ? (Date.now() - window._inicioExportCadastro) / 1000 : 0;
                var mensagem = destino === 'local'
                    ? 'Arquivo salvo no local escolhido.'
                    : 'Arquivo enviado para a pasta de Downloads.';
                atualizarModalProgressoExportCadastro(100, decorrido, estimado, mensagem);
                $('#prog-exp-cad-barra').removeClass('bg-info bg-danger').addClass('bg-success');
                setTimeout(function() {
                    $('#modalProgressoExportacaoCadastro').modal('hide');
                    resetarModalExportCadastro();
                }, 900);
            } catch (erro) {
                encerrarTimerExportCadastro();
                if (erro && erro.name === 'AbortError') {
                    $('#prog-exp-cad-acoes').show();
                    atualizarModalProgressoExportCadastro(0, 0, estimado, 'Exportação cancelada. Clique em Exportar para tentar novamente.');
                    return;
                }
                var mensagemErro = 'Erro ao gerar o arquivo Excel: ' + (erro.message || 'Erro desconhecido');
                atualizarModalProgressoExportCadastro(Math.min(95, window._pctExportCadastro || 0), window._inicioExportCadastro ? (Date.now() - window._inicioExportCadastro) / 1000 : 0, estimado, mensagemErro);
                $('#prog-exp-cad-barra').removeClass('bg-info bg-success').addClass('bg-danger');
                $('#prog-exp-cad-acoes').show();
                alert(mensagemErro);
            }
        }

        function normalizarTextoBuscaCadastro(texto) {
            return String(texto || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-z0-9]+/g, ' ')
                .trim();
        }

        function matcherBuscaCadastro(params, data) {
            if ($.trim(params.term || '') === '') {
                return data;
            }
            if (typeof data.text === 'undefined') {
                return null;
            }
            var termo = normalizarTextoBuscaCadastro(params.term);
            var texto = normalizarTextoBuscaCadastro(data.text);
            if (!termo) {
                return data;
            }
            if (texto.indexOf(termo) !== -1) {
                return data;
            }
            var tokens = termo.split(' ').filter(Boolean);
            var todos = tokens.every(function(token) {
                return texto.indexOf(token) !== -1;
            });
            return todos ? data : null;
        }

        function parentSelect2Cadastro() {
            return $(document.body);
        }

        function opcoesSelect2Cadastro(placeholder) {
            return {
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: placeholder || 'Digite para buscar...',
                allowClear: true,
                matcher: matcherBuscaCadastro,
                dropdownParent: parentSelect2Cadastro(),
                minimumResultsForSearch: 0,
                language: {
                    noResults: function() { return 'Nenhum registro encontrado'; },
                    searching: function() { return 'Buscando...'; }
                }
            };
        }

        function destruirSelect2CadastroTabela() {
            if (!$.fn.select2) {
                return;
            }
            $('#tbody-telefones select').each(function() {
                var $el = $(this);
                if ($el.data('select2')) {
                    $el.select2('destroy');
                }
            });
        }

        function inicializarSelect2CadastroTabela() {
            if (!$.fn.select2) {
                return;
            }
            var seletor = '#tbody-telefones select.campo-colaborador, #tbody-telefones select.campo-plano, #tbody-telefones select.campo-cc1, #tbody-telefones select.campo-cc2, #tbody-telefones select.campo-cc3';
            $('#tbody-telefones')
                .off('mousedown.select2cad focus.select2cad', seletor)
                .on('mousedown.select2cad focus.select2cad', seletor, function(e) {
                    var $el = $(this);
                    if ($el.data('select2')) {
                        return;
                    }
                    if (e.type === 'mousedown') {
                        e.preventDefault();
                    }
                    var placeholder = 'Digite para buscar...';
                    if ($el.hasClass('campo-colaborador')) {
                        placeholder = 'Buscar colaborador...';
                    } else if ($el.hasClass('campo-plano')) {
                        placeholder = 'Buscar plano...';
                    } else {
                        placeholder = 'Buscar centro de custo...';
                    }
                    $el.select2(opcoesSelect2Cadastro(placeholder));
                    $el.select2('open');
                });
        }

        function inicializarSelect2FiltrosCadastro() {
            if (!$.fn.select2) {
                return;
            }
            var $filtroCol = $('#filtro-colaborador');
            if ($filtroCol.length && !$filtroCol.hasClass('select2-hidden-accessible')) {
                $filtroCol.select2(opcoesSelect2Cadastro('Todos (digite para buscar)...'));
            }
        }

        function inicializarTelefonesFiltros() {
            inicializarSelect2FiltrosCadastro();
            $('#btn-limpar-filtros').off('click').on('click', function() {
                limparFiltrosTelefones();
            });

            $('.stat-telefone').off('click').on('click', function() {
                aplicarFiltroContadorTelefones($(this).data('filtro'));
            });

            $('#btn-exportar-excel-cadastro-telefones').off('click').on('click', function() {
                exportarExcelCadastroTelefones();
            });

            $('#btn-exp-cad-cancelar').off('click.expcad').on('click.expcad', function() {
                $('#modalProgressoExportacaoCadastro').modal('hide');
                resetarModalExportCadastro();
            });
            $('#btn-exp-cad-iniciar').off('click.expcad').on('click.expcad', function() {
                iniciarExportacaoCadastro();
            });
            $('#modalProgressoExportacaoCadastro').off('shown.bs.modal.expcad').on('shown.bs.modal.expcad', function() {
                $(this).appendTo(document.body);
            });

            $('#filtro-sem-campo').off('change').on('change', function() {
                var campo = $(this).val();
                if (campo) {
                    if (campo === 'id_colaborador') {
                        filtroContadorTelefoneAtivo = 'sem_colaborador';
                    } else if (campo === 'id_plano') {
                        filtroContadorTelefoneAtivo = 'sem_plano';
                    } else if (campo === 'status_inativo') {
                        filtroContadorTelefoneAtivo = 'com_faturamento';
                    } else {
                        filtroContadorTelefoneAtivo = campo;
                    }
                    marcarStatTelefoneAtivo(filtroContadorTelefoneAtivo);
                    filtrarTelefonesSemCampo(campo, $(this).find('option:selected').text());
                } else if (filtroContadorTelefoneAtivo) {
                    filtrarTelefones();
                } else {
                    limparListaTelefonesCadastro();
                }
            });

            var timeoutFiltroTelefone;
            $('#filtro-telefone').off('input').on('input', function() {
                clearTimeout(timeoutFiltroTelefone);
                timeoutFiltroTelefone = setTimeout(function() {
                    if (filtroContadorTelefoneAtivo) {
                        filtrarTelefones();
                    }
                }, 800);
            });

            $('#filtro-telefone').off('keypress').on('keypress', function(e) {
                if (e.which === 13) {
                    clearTimeout(timeoutFiltroTelefone);
                    if (filtroContadorTelefoneAtivo) {
                        filtrarTelefones();
                    }
                }
            });

            $('#filtro-colaborador').off('change').on('change', function() {
                if (filtroContadorTelefoneAtivo) {
                    filtrarTelefones();
                }
            });

            $('#filtro-empresa-cadastro').off('change.cadastroEmpresa').on('change.cadastroEmpresa', function() {
                atualizarFiltroColaboradorPorEmpresa();
                carregarResumoTelefonesCadastro(function() {
                    if (consultaTodosCadastro && idEmpresaFiltroCadastro()) {
                        aplicarFiltroContadorTelefones(filtroContadorTelefoneAtivo || 'total');
                    } else if (filtroContadorTelefoneAtivo) {
                        aplicarFiltroContadorTelefones(filtroContadorTelefoneAtivo);
                    } else if ($('#filtro-sem-campo').val() || $('#filtro-telefone').val()) {
                        filtrarTelefones();
                    } else {
                        limparListaTelefonesCadastro();
                    }
                });
            });

            inicializarPopupColaboradorCadastro();
        }

        function abrirModalCadastroRapido(tipo, empresaId) {
            var mapa = {
                colaborador: {
                    botao: '#btn-cadastro-colaborador-popup',
                    filtroEmpresa: '#filtro-empresa-colaboradores'
                },
                plano: {
                    botao: '#btn-cadastro-plano-popup',
                    filtroEmpresa: '#filtro-empresa-planos'
                },
                cc: {
                    botao: '#btn-cadastro-cc-popup',
                    filtroEmpresa: '#filtro-empresa-cc'
                }
            };
            var cfg = mapa[tipo];
            if (!cfg || !$(cfg.botao).length) {
                return;
            }
            $(cfg.botao).trigger('click');
            if (empresaId) {
                setTimeout(function() {
                    $(cfg.filtroEmpresa).val(String(empresaId)).trigger('change');
                }, 80);
            }
        }

        function atualizarSelectsCadastroMantendoValor(seletor, grupo) {
            $(seletor).each(function() {
                var $sel = $(this);
                var valor = $sel.val();
                var empresaId = String($sel.data('empresa') || $sel.closest('tr').data('empresa') || '');
                if ($sel.data('select2')) {
                    $sel.select2('destroy');
                }
                $sel.html(htmlOpcoesPorEmpresa(grupo, empresaId, valor));
            });
        }

        function recarregarOpcoesAposCadastroRapido() {
            if (!$('#tbody-telefones').length) {
                return;
            }
            $.when(
                $.ajax({
                    url: '{{ route("telecom-colaboradores.index") }}',
                    type: 'GET',
                    data: { format: 'json' },
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }),
                $.ajax({
                    url: '{{ route("telecom-planos.index") }}',
                    type: 'GET',
                    data: { format: 'json' },
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }),
                $.ajax({
                    url: '{{ route("telecom-centro-custo.index") }}',
                    type: 'GET',
                    data: { format: 'json' },
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
            ).done(function(colabResp, planoResp, ccResp) {
                var colaboradores = (colabResp[0] && colabResp[0].colaboradores) ? colabResp[0].colaboradores : [];
                var planos = (planoResp[0] && planoResp[0].planos) ? planoResp[0].planos : [];
                var ccs = (ccResp[0] && (ccResp[0].centros_custo || ccResp[0].centrosCusto)) ? (ccResp[0].centros_custo || ccResp[0].centrosCusto) : [];

                cadastroColaboradores = filtrarOpcoesPorEmpresasTratamento(colaboradores.map(function(item) {
                    return { id: item.id, nome: item.nome_colaborador || item.nome, id_empresa: item.id_empresa };
                }));
                cadastroPlanos = filtrarOpcoesPorEmpresasTratamento(planos.map(function(item) {
                    return { id: item.id, nome: item.nome_plano || item.nome, valor: item.valor, id_empresa: item.id_empresa };
                }));
                cadastroCentrosCusto = filtrarOpcoesPorEmpresasTratamento(ccs.map(function(item) {
                    return { id: item.id, nome: item.nome_cc || item.nome, id_empresa: item.id_empresa };
                }));
                opcoesCadastroPreparadas = false;
                prepararOpcoesCadastroTelefones();

                var filtroVal = $('#filtro-colaborador').val();
                var htmlFiltro = '<option value="">Todos</option>';
                cadastroColaboradores.forEach(function(item) {
                    htmlFiltro += '<option value="' + item.id + '">' + escapeHtmlCadastro(item.nome || '') + '</option>';
                });
                if ($('#filtro-colaborador').data('select2')) {
                    $('#filtro-colaborador').select2('destroy');
                }
                $('#filtro-colaborador').html(htmlFiltro).val(filtroVal);
                if ($.fn.select2) {
                    inicializarSelect2FiltrosCadastro();
                }

                atualizarSelectsCadastroMantendoValor('#tbody-telefones select.campo-colaborador', 'colaborador');
                atualizarSelectsCadastroMantendoValor('#tbody-telefones select.campo-plano', 'plano');
                atualizarSelectsCadastroMantendoValor('#tbody-telefones select.campo-cc1, #tbody-telefones select.campo-cc2, #tbody-telefones select.campo-cc3', 'cc');
            });
        }

        function inicializarPopupColaboradorCadastro() {
            $('#modalCadastroColaborador, #modalCadastroPlano, #modalCadastroCentroCusto')
                .off('hidden.bs.modal.cadastroHome')
                .on('hidden.bs.modal.cadastroHome', function() {
                    recarregarOpcoesAposCadastroRapido();
                });
        }

        function carregarListaTelefones() {
            telefonesConsultaBase = [];
            consultaTelefonesTipo = 'com_importacao';
            filtroContadorTelefoneAtivo = '';
            marcarStatTelefoneAtivo('');
            $('#mensagem-sem-telefones').hide();
            inicializarTelefonesFiltros();
            inicializarTelefonesEdicaoInline();
            prepararOpcoesCadastroTelefones();
            aplicarCabecalhoCadastroHome();
            carregarResumoTelefonesCadastro();
            if (consultaTodosCadastro && (!$('#filtro-empresa-cadastro').length || idEmpresaFiltroCadastro())) {
                aplicarFiltroContadorTelefones('total');
            } else {
                limparListaTelefonesCadastro();
            }
        }

        function valorCampoCadastroPorId(id, classe) {
            var $campo = $('#tbody-telefones .' + classe + '[data-id="' + id + '"]');
            return $campo.length ? ($campo.val() || '') : '';
        }

        function inicializarExpandirCadastroHome() {
            $('#tbody-telefones')
                .off('click.expandirCadHome', '.telefone-expandir-cadastro-home')
                .on('click.expandirCadHome', '.telefone-expandir-cadastro-home', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var id = $(this).data('id') || $(this).closest('tr').data('id');
                    var $resumo = $('#tbody-telefones tr.linha-telefone-resumo[data-id="' + id + '"]');
                    var $detalhe = $('#tbody-telefones tr.linha-telefone-detalhe[data-id="' + id + '"]');
                    var expandido = $resumo.hasClass('expandido');

                    if (expandido) {
                        $detalhe.addClass('d-none');
                        $resumo.removeClass('expandido');
                        $(this).attr('title', 'Clique para expandir os centros de custo (CC1, CC2 e CC3)');
                    } else {
                        $detalhe.removeClass('d-none');
                        $resumo.addClass('expandido');
                        $(this).attr('title', 'Clique para ocultar os centros de custo');
                    }
                });
        }

        function aplicarCabecalhoCadastroHome() {
            var $table = $('.tabela-cadastro-telefones');
            $table.each(function() {
                var $t = $(this);
                if (!$t.find('colgroup').length) {
                    $t.prepend(
                        '<colgroup>' +
                            '<col class="col-tel">' +
                            '<col class="col-status">' +
                            '<col class="col-colaborador">' +
                            '<col class="col-plano">' +
                            '<col class="col-contrato">' +
                        '</colgroup>'
                    );
                }
                $t.find('thead tr').html(
                    '<th style="font-size: 10px; padding: 4px;">Telefone</th>' +
                    '<th style="font-size: 10px; padding: 4px;">Status</th>' +
                    '<th style="font-size: 10px; padding: 4px;">Colaborador</th>' +
                    '<th style="font-size: 10px; padding: 4px;">Plano</th>' +
                    '<th style="font-size: 10px; padding: 4px;">Contr Oper</th>'
                );
            });
        }

        function inicializarTelefonesEdicaoInline() {
            $('#tbody-telefones')
                .off('change.cadastroTelefone', 'select, .campo-contrato-oper')
                .on('change.cadastroTelefone', 'select, .campo-contrato-oper', function() {
                    $(this).addClass('campo-alterado-telefone');
                    var id = $(this).data('id') || $(this).closest('tr').data('id');
                    var $resumo = $('#tbody-telefones tr.linha-telefone[data-id="' + id + '"]');
                    if ($resumo.length) {
                        $resumo.addClass('linha-alterada-telefone');
                    } else {
                        $(this).closest('tr').addClass('linha-alterada-telefone');
                    }
                })
                .off('blur.cadastroTelefone', '.campo-contrato-oper')
                .on('blur.cadastroTelefone', '.campo-contrato-oper', function() {
                    $(this).val(formatarMoedaCadastro($(this).val()));
                });

            $('#btn-atualizar-telefones').off('click').on('click', function() {
                atualizarMultiplosTelefones();
            });
        }

        function atualizarMultiplosTelefones() {
            var linhasAlteradas = $('#tbody-telefones tr.linha-alterada-telefone');
            if (linhasAlteradas.length === 0) {
                alert('Nenhuma alteração foi feita nos telefones.');
                return;
            }

            var telefonesValidos = [];
            var idsProcessados = {};
            linhasAlteradas.each(function() {
                var $linha = $(this);
                var id = $linha.data('id') || $linha.find('select').first().data('id');
                if (!id || idsProcessados[id]) {
                    return;
                }
                idsProcessados[id] = true;

                telefonesValidos.push({
                    id: id,
                    colaborador: valorCampoCadastroPorId(id, 'campo-colaborador'),
                    plano: valorCampoCadastroPorId(id, 'campo-plano'),
                    cc1: valorCampoCadastroPorId(id, 'campo-cc1'),
                    cc2: valorCampoCadastroPorId(id, 'campo-cc2'),
                    cc3: valorCampoCadastroPorId(id, 'campo-cc3'),
                    contrato_oper: parseMoedaCadastro(valorCampoCadastroPorId(id, 'campo-contrato-oper')),
                    status: valorCampoCadastroPorId(id, 'campo-status')
                });
            });

            if (telefonesValidos.length === 0) {
                alert('Nenhum telefone válido encontrado para atualização.');
                return;
            }

            $('#btn-atualizar-telefones').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Salvando...');

            $.ajax({
                url: '{{ route("tratar-telecom.atualizar-multiplos-telefones") }}',
                type: 'POST',
                data: dadosFiltrosCadastroTelefones({
                    telefones: telefonesValidos
                }),
                success: function(response) {
                    if (response.success) {
                        alert(response.message || 'Telefones atualizados com sucesso.');
                        $('.campo-alterado-telefone').removeClass('campo-alterado-telefone');
                        $('.linha-alterada-telefone').removeClass('linha-alterada-telefone');

                        var recarregarConsultaAtual = function() {
                            if (filtroContadorTelefoneAtivo) {
                                aplicarFiltroContadorTelefones(filtroContadorTelefoneAtivo);
                            } else if ($('#filtro-sem-campo').val() || $('#filtro-telefone').val() || $('#filtro-colaborador').val()) {
                                filtrarTelefones();
                            } else if (consultaTelefonesTipo === 'sem_importacao') {
                                carregarTelefonesSemImportacao();
                            } else if (telefonesConsultaBase.length > 0) {
                                filtrarTelefones();
                            }
                        };

                        if (response.resumo) {
                            resumoTelefonesCadastroInicial = response.resumo;
                            exibirResumoContadoresTelefones(response.resumo);
                            recarregarConsultaAtual();
                        } else {
                            carregarResumoTelefonesCadastro(recarregarConsultaAtual);
                        }
                    } else {
                        alert('Erro: ' + (response.message || 'Não foi possível atualizar os telefones.'));
                    }
                },
                error: function() {
                    alert('Erro ao atualizar telefones. Tente novamente.');
                },
                complete: function() {
                    $('#btn-atualizar-telefones').prop('disabled', false).html('<i class="fas fa-save"></i> Atualizar Telefones');
                }
            });
        }
