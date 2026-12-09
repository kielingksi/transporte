    var routePrevCustoAgrupadasHome = @json(Route::has('transportadora.previsao-custo.agrupadas') ? route('transportadora.previsao-custo.agrupadas') : '');
    var routePrevCustoMesHome = @json(Route::has('transportadora.previsao-custo.mes') ? route('transportadora.previsao-custo.mes') : '');
    var routePrevCustoCriarHome = @json(Route::has('transportadora.previsao-custo.criar') ? route('transportadora.previsao-custo.criar') : '');
    var routePrevCustoAtualizarHome = @json(Route::has('transportadora.previsao-custo.atualizar') ? route('transportadora.previsao-custo.atualizar', ['id' => '__ID__']) : '');
    var routePrevCustoExcluirHome = @json(Route::has('transportadora.previsao-custo.excluir') ? route('transportadora.previsao-custo.excluir', ['id' => '__ID__']) : '');
    var routePrevCustoListarHome = @json(Route::has('transportadora.previsao-custo.listar') ? route('transportadora.previsao-custo.listar') : '');
    var routePrevCustoCopiarHome = @json(Route::has('transportadora.previsao-custo.copiar') ? route('transportadora.previsao-custo.copiar') : '');
    var routePrevCustoCopiaOpcoesHome = @json(Route::has('transportadora.previsao-custo.copia-opcoes') ? route('transportadora.previsao-custo.copia-opcoes') : '');
    var routePrevCustoExcluirMesHome = @json(Route::has('transportadora.previsao-custo.excluir-mes') ? route('transportadora.previsao-custo.excluir-mes') : '');
    var routePrevCustoEnviarWhatsappHome = @json(Route::has('transportadora.previsao-custo.enviar-whatsapp') ? route('transportadora.previsao-custo.enviar-whatsapp') : '');
    var whatsappApiHabilitadaPrevCustoHome = @json(
        (filled(config('services.whatsapp.token')) && filled(config('services.whatsapp.phone_number_id')))
        || (filled(config('services.whatsapp.evolution_url')) && filled(config('services.whatsapp.evolution_instance')) && filled(config('services.whatsapp.evolution_key')))
    );
    var pdfWhatsappPrevCustoHome = { gerando: null, blob: null, nome: '' };
    var consultaPrevCustoPorAnoHome = [];
    var consultaPrevCustoResumoHome = { pendente: 0, pago: 0, em_atraso: 0, total: 0, valores_receber: 0, demais: 0, saldo: 0, pagamentos_concluidos: 0, pagamentos_nao_concluidos: 0, recebimentos_nao_concluidos: 0 };
    var consultaMesPrevCustoAtualHome = { ano: null, mes: null, rotulo: '' };
    var eventosPrevCustoConsultaHome = [];

    function visibilidadeBotaoPrevisaoCustoHome() {
        var mostrar = isGestaoTransportesHome
            && consultaTransportesHome === 'movimentacao'
            && !$('#painel-historico-home').hasClass('d-none');
        $('#btn-previsao-custo-home').toggleClass('d-none', !mostrar);
    }

    function aplicarCascataCcPrevCustoHome(valores) {
        valores = valores || {};
        var cc1 = preencherSelectCcMovHome('#prev-custo-cc1', 1, null, valores.cc1 || '');
        $('#prev-custo-cc2').prop('disabled', !cc1);
        $('#btn-novo-cc2-prev-custo').prop('disabled', !cc1);
        var cc2 = preencherSelectCcMovHome('#prev-custo-cc2', 2, cc1, valores.cc2 || '');
        $('#prev-custo-cc3').prop('disabled', !cc2);
        $('#btn-novo-cc3-prev-custo').prop('disabled', !cc2);
        preencherSelectCcMovHome('#prev-custo-cc3', 3, cc2, valores.cc3 || '');
    }

    function aplicarCascataFiltroCcPrevCustoHome(valores) {
        valores = valores || {};
        var cc1 = preencherSelectCcMovHome('#filtro-prev-custo-cc1', 1, null, valores.cc1 || '', 'Todos');
        $('#filtro-prev-custo-cc2').prop('disabled', !cc1);
        var cc2 = preencherSelectCcMovHome('#filtro-prev-custo-cc2', 2, cc1, valores.cc2 || '', 'Todos');
        $('#filtro-prev-custo-cc3').prop('disabled', !cc2);
        preencherSelectCcMovHome('#filtro-prev-custo-cc3', 3, cc2, valores.cc3 || '', 'Todos');
    }

    function statusPrevCustoAtualHome() {
        var dataPagamento = String($('#prev-custo-data-pagamento').val() || '');
        var status = String($('#prev-custo-status').val() || 'pendente');
        if (status !== 'pago' && status !== 'pagamento_suspenso' && status !== 'removido' && dataPagamento && dataPagamento < dataHojeIsoPrevCustoHome()) {
            status = 'em_atraso';
            if ($('#prev-custo-status').val() !== 'em_atraso') {
                $('#prev-custo-status').val('em_atraso');
            }
        }
        return status;
    }

    function dataHojeIsoPrevCustoHome() {
        var hoje = new Date();
        var pad = function(n) { return String(n).padStart(2, '0'); };
        return hoje.getFullYear() + '-' + pad(hoje.getMonth() + 1) + '-' + pad(hoje.getDate());
    }

    function alternarDataPrevisaoPrevCustoHome() {
        var status = statusPrevCustoAtualHome();
        $('#grupo-prev-custo-data-previsao').toggleClass('d-none', status !== 'em_atraso');
        if (status !== 'em_atraso') {
            return;
        }
        if (!$('#prev-custo-data-previsao').val()) {
            $('#prev-custo-data-previsao').trigger('focus');
        }
    }

    function mostrarPainelPrevisaoCustoHome() {
        $('#painel-historico-home, #painel-cadastro-home, #painel-evolucao-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-gps-home, #painel-comercial-home, #painel-material-comercial-home, #painel-declaracao-home, #painel-rh-home, #painel-manifestar-entrega-home').addClass('d-none');
        $('#painel-previsao-custo-home').removeClass('d-none');
        $('#btn-atualizar-cadastro-home, #btn-evolucao-grafica-home, #btn-importar-home, #btn-tratar-telefonia-home, #btn-sistemas-apoio-home, #btn-previsao-custo-home, #btn-gps-home, #btn-rh-home, #btn-manifestar-entrega-home, #btn-comercial-home').addClass('d-none');
        $('#botoes-previsao-custo-home').addClass('d-none');
        rotuloVoltarConsultaAtualHome();
        ilustracaoAcessoRapidoNfe('previsao');
        $('#btn-voltar-historico-home').removeClass('d-none');
        $('#btn-evolucao-mes-previsao-custo-home').removeClass('d-none');
        ocultarEvolucaoMesPrevCustoHome();
        recarregarAgrupamentoPrevCustoHome();
    }

    function recarregarAgrupamentoPrevCustoHome(depois) {
        if (!routePrevCustoAgrupadasHome) {
            consultaPrevCustoPorAnoHome = [];
            consultaPrevCustoResumoHome = { pendente: 0, pago: 0, em_atraso: 0, total: 0, valores_receber: 0, demais: 0, saldo: 0, pagamentos_concluidos: 0, pagamentos_nao_concluidos: 0, recebimentos_nao_concluidos: 0 };
            restaurarConsultaPrevCustoHome();
            if (typeof depois === 'function') {
                depois();
            }
            return;
        }
        $.ajax({
            url: routePrevCustoAgrupadasHome,
            type: 'GET',
            success: function(response) {
                consultaPrevCustoPorAnoHome = (response && response.success && Array.isArray(response.dados)) ? response.dados : [];
                consultaPrevCustoResumoHome = (response && response.resumo) ? response.resumo : { pendente: 0, pago: 0, em_atraso: 0, total: 0, valores_receber: 0, demais: 0, saldo: 0, pagamentos_concluidos: 0, pagamentos_nao_concluidos: 0, recebimentos_nao_concluidos: 0 };
            },
            complete: function() {
                restaurarConsultaPrevCustoHome();
                if (typeof depois === 'function') {
                    depois();
                }
            }
        });
    }

    function restaurarConsultaPrevCustoHome() {
        ocultarEvolucaoMesPrevCustoHome();
        consultaMesPrevCustoAtualHome = { ano: null, mes: null, rotulo: '' };
        eventosPrevCustoConsultaHome = [];
        $('#filtros-consulta-previsao-custo-home').addClass('d-none');
        $('#wrap-voltar-agrupamento-previsao-custo-home').addClass('d-none');
        $('#wrap-copiar-previsao-custo-home').removeClass('d-none');
        $('#titulo-consulta-previsao-custo-home').text('');
        renderizarAgrupamentoPrevCustoHome(consultaPrevCustoPorAnoHome || []);
    }

    function expandirOuRecolherAnoPrevCustoHome($linha) {
        if (!$linha || !$linha.length) {
            return;
        }
        var ano = $linha.data('ano');
        var $detalhes = $('#tabela-previsao-custo-home .linha-mes-detalhe-prev-custo[data-ano="' + ano + '"]');
        var $icone = $linha.find('.icone-expandir-ano-prev-custo');
        var expandido = $linha.hasClass('expandido');
        if (expandido) {
            $detalhes.addClass('d-none');
            $linha.removeClass('expandido');
            $icone.removeClass('fa-chevron-down').addClass('fa-chevron-right');
        } else {
            $detalhes.removeClass('d-none');
            $linha.addClass('expandido');
            $icone.removeClass('fa-chevron-right').addClass('fa-chevron-down');
        }
    }

    function renderizarAgrupamentoPrevCustoHome(grupos) {
        grupos = Array.isArray(grupos) ? grupos : [];
        $('#tabela-previsao-custo-home thead').html(
            '<tr>' +
                '<th style="padding: 8px; width: 14%;">Ano</th>' +
                '<th style="padding: 8px; width: 20%;">Mês</th>' +
                '<th style="padding: 8px; width: 10%; text-align: right; white-space: nowrap;" title="Índice de crescimento em relação ao mesmo período do ano anterior">IDC</th>' +
                '<th style="padding: 8px; width: 18%; text-align: right; white-space: nowrap;">Valor a receber</th>' +
                '<th style="padding: 8px; width: 18%; text-align: right; white-space: nowrap;">Valor previsto</th>' +
                '<th style="padding: 8px; width: 20%; text-align: right; white-space: nowrap;">Saldo mês</th>' +
            '</tr>'
        );
        if (!grupos.length) {
            $('#tabela-previsao-custo-home tbody').html(
                '<tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i>Nenhuma previsão de custo encontrada.</td></tr>'
            );
            $('#tabela-previsao-custo-home tfoot').empty();
            return;
        }
        var html = '';
        var total = 0;
        grupos.forEach(function(grupoAno) {
            var idcAno = formatarIdcHome(grupoAno.idc);
            total += parseFloat(grupoAno.valor || 0);
            html += '<tr class="linha-ano-resumo-prev-custo" data-ano="' + escapeAttrHome(grupoAno.ano) + '" style="cursor: pointer; font-weight: 600; background: rgba(255,255,255,0.06);" title="Clique para expandir ou recolher os meses">' +
                '<td style="padding: 8px;">' +
                    '<a href="#" class="ano-consulta-prev-custo-home" data-ano="' + escapeAttrHome(grupoAno.ano) + '" style="color:#ffffff;text-decoration:none;cursor:pointer;">' +
                        '<i class="fas fa-chevron-right me-2 icone-expandir-ano-prev-custo" aria-hidden="true"></i>' + $('<div>').text(grupoAno.ano || '').html() +
                    '</a>' +
                '</td>' +
                '<td style="padding: 8px;"></td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: ' + idcAno.cor + ';">' + idcAno.texto + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(grupoAno.valores_receber) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(valoresPagarPrevCustoHome(grupoAno, grupoAno.valor)) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(saldoPrevCustoHome(grupoAno).valor) + '</td>' +
            '</tr>';
            (grupoAno.meses || []).forEach(function(mesItem) {
                var idcMes = formatarIdcHome(mesItem.idc);
                html += '<tr class="linha-mes-detalhe-prev-custo d-none" data-ano="' + escapeAttrHome(grupoAno.ano) + '" data-mes="' + escapeAttrHome(mesItem.mes) + '" style="background: rgba(255,255,255,0.02);">' +
                    '<td style="padding: 6px 8px 6px 28px; color: #9fb3c8;">' + $('<div>').text(grupoAno.ano || '').html() + '</td>' +
                    '<td style="padding: 6px 8px;">' +
                        '<a href="#" class="mes-consulta-prev-custo-home" data-ano="' + escapeAttrHome(mesItem.ano) + '" data-mes="' + escapeAttrHome(mesItem.mes) + '" data-rotulo="' + escapeAttrHome(mesItem.rotulo || '') + '" style="color:#7eb6ff;text-decoration:underline;cursor:pointer;" title="Ver eventos deste mês">' +
                            $('<div>').text(mesItem.rotulo || '').html() +
                        '</a>' +
                        '<button type="button" class="btn btn-sm ml-2 btn-excluir-mes-prev-custo" title="Excluir todos os registros deste mês" data-ano="' + escapeAttrHome(mesItem.ano) + '" data-mes="' + escapeAttrHome(mesItem.mes) + '" data-rotulo="' + escapeAttrHome(mesItem.rotulo || '') + '" style="font-size: 10px; background: #d9534f; color: #ffffff; border: 0; padding: 2px 8px; min-height: 22px !important;">' +
                            '<i class="fas fa-trash me-1"></i>Excluir' +
                        '</button>' +
                    '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap; color: ' + idcMes.cor + ';">' + idcMes.texto + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(mesItem.valores_receber) + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(valoresPagarPrevCustoHome(mesItem, mesItem.valor)) + '</td>' +
                    '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(saldoPrevCustoHome(mesItem).valor) + '</td>' +
                '</tr>';
            });
        });
        $('#tabela-previsao-custo-home tbody').html(html);
        var saldo = saldoPrevCustoHome(consultaPrevCustoResumoHome);
        var valoresPagar = valoresPagarPrevCustoHome(consultaPrevCustoResumoHome, total);
        $('#tabela-previsao-custo-home tfoot').html(
            '<tr style="font-weight: 700; background: rgba(255,255,255,0.08); color: #ffffff;">' +
                '<td colspan="3" style="padding: 8px; color: #ffffff;">Valores a Pagar</td>' +
                '<td></td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: #ffffff;">' + formatarMoedaHome(valoresPagar) + '</td>' +
                '<td></td>' +
            '</tr>' +
            '<tr style="font-weight: 700; background: rgba(255,255,255,0.08); color: #ffffff;">' +
                '<td colspan="3" style="padding: 8px; color: #ffffff;">Valores a Receber</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: #ffffff;">' + formatarMoedaHome(consultaPrevCustoResumoHome.valores_receber) + '</td>' +
                '<td></td>' +
                '<td></td>' +
            '</tr>' +
            '<tr style="font-weight: 700; background: rgba(255,255,255,0.08); color: #ffffff;">' +
                '<td colspan="3" style="padding: 8px; color: #ffffff;">Saldo do mês</td>' +
                '<td></td>' +
                '<td></td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: #ffffff;">' + formatarMoedaHome(saldo.valor) + '</td>' +
            '</tr>'
        );
    }

    function ehCcValoresAReceberPrevCustoHome(nome) {
        var texto = String(nome || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/\s+/g, ' ')
            .trim()
            .toLowerCase();
        return texto.indexOf('valores a receber') !== -1;
    }

    function indicadorMoedaPrevCustoHome(valor) {
        valor = Math.round((parseFloat(valor) || 0) * 100) / 100;
        return {
            valor: valor,
            cor: '#ffffff'
        };
    }

    function valoresPagarPrevCustoHome(resumo, fallback) {
        resumo = resumo || {};
        if (resumo.valores_pagar != null && resumo.valores_pagar !== '') {
            return parseFloat(resumo.valores_pagar) || 0;
        }
        if (resumo.demais != null && resumo.demais !== '') {
            return parseFloat(resumo.demais) || 0;
        }
        if (resumo.total != null && resumo.total !== '') {
            return parseFloat(resumo.total) || 0;
        }
        return parseFloat(fallback == null ? 0 : fallback) || 0;
    }

    function saldoPrevCustoHome(resumo) {
        resumo = resumo || {};
        var receber = parseFloat(resumo.valores_receber == null ? 0 : resumo.valores_receber) || 0;
        var pagar = valoresPagarPrevCustoHome(resumo, 0);
        var valor = (typeof resumo.saldo === 'number' || (resumo.saldo !== '' && resumo.saldo != null))
            ? parseFloat(resumo.saldo)
            : (receber - pagar);
        if (isNaN(valor)) {
            valor = receber - pagar;
        }
        return indicadorMoedaPrevCustoHome(valor);
    }

    function primeiroUltimoDiaMesPrevCustoHome(ano, mes) {
        ano = parseInt(ano, 10);
        mes = parseInt(mes, 10);
        if (!ano || !mes) {
            return { inicio: '', fim: '' };
        }
        var ultimo = new Date(ano, mes, 0).getDate();
        var pad = function(numero) { return String(numero).padStart(2, '0'); };
        return {
            inicio: ano + '-' + pad(mes) + '-01',
            fim: ano + '-' + pad(mes) + '-' + pad(ultimo)
        };
    }

    function resetarFiltrosConsultaPrevCustoHome() {
        var dias = primeiroUltimoDiaMesPrevCustoHome(consultaMesPrevCustoAtualHome.ano, consultaMesPrevCustoAtualHome.mes);
        $('#filtro-prev-custo-data-inicio').val(dias.inicio);
        $('#filtro-prev-custo-data-fim').val(dias.fim);
        $('#filtro-prev-custo-descricao').val('');
        $('#filtro-prev-custo-status').val('');
        $('#filtro-prev-custo-valor').val('');
        $('#filtro-prev-custo-previsto-sem-pagamento').prop('checked', false);
        aplicarCascataFiltroCcPrevCustoHome({});
    }

    function obterFiltrosConsultaPrevCustoHome() {
        return {
            periodo_inicio: String($('#filtro-prev-custo-data-inicio').val() || '').trim(),
            periodo_fim: String($('#filtro-prev-custo-data-fim').val() || '').trim(),
            descricao: String($('#filtro-prev-custo-descricao').val() || '').trim(),
            status: String($('#filtro-prev-custo-status').val() || '').trim(),
            valor: String($('#filtro-prev-custo-valor').val() || '').trim(),
            previsto_sem_pagamento: $('#filtro-prev-custo-previsto-sem-pagamento').prop('checked') ? '1' : '',
            cc1: String($('#filtro-prev-custo-cc1').val() || '').trim(),
            cc2: String($('#filtro-prev-custo-cc2').val() || '').trim(),
            cc3: String($('#filtro-prev-custo-cc3').val() || '').trim()
        };
    }

    function corStatusPrevCustoHome(status) {
        if (status === 'pago') {
            return '#5cb85c';
        }
        if (status === 'em_atraso') {
            return '#d9534f';
        }
        if (status === 'pagamento_suspenso') {
            return '#9b8cff';
        }
        if (status === 'removido') {
            return '#c5cdd6';
        }
        return '#f0ad4e';
    }

    function htmlLinhaEventoPrevCustoHome(item) {
        item = item || {};
        return '<tr data-id="' + escapeAttrHome(item.id) + '">' +
            '<td style="padding: 6px 4px; text-align: center;">' +
                '<button type="button" class="btn btn-link btn-sm p-0 btn-excluir-prev-custo" title="Excluir evento"' +
                    ' data-id="' + escapeAttrHome(item.id) + '"' +
                    ' data-descricao="' + escapeAttrHome(item.descricao || '') + '"' +
                    ' style="color:#d9534f;"><i class="fas fa-trash"></i></button>' +
            '</td>' +
            '<td style="padding: 6px 4px; text-align: center;">' +
                '<button type="button" class="btn btn-link btn-sm p-0 btn-editar-prev-custo" title="Editar evento"' +
                    ' data-id="' + escapeAttrHome(item.id) + '"' +
                    ' data-data-pagamento="' + escapeAttrHome(item.data_pagamento || '') + '"' +
                    ' data-descricao="' + escapeAttrHome(item.descricao || '') + '"' +
                    ' data-valor="' + escapeAttrHome(item.valor == null ? '' : item.valor) + '"' +
                    ' data-valor-pago="' + escapeAttrHome(item.valor_pago == null ? '' : item.valor_pago) + '"' +
                    ' data-status="' + escapeAttrHome(item.status_pagamento || 'pendente') + '"' +
                    ' data-data-previsao="' + escapeAttrHome(item.data_previsao || '') + '"' +
                    ' data-cc1="' + escapeAttrHome(item.cc1 || '') + '"' +
                    ' data-cc2="' + escapeAttrHome(item.cc2 || '') + '"' +
                    ' data-cc3="' + escapeAttrHome(item.cc3 || '') + '"' +
                    ' style="color:#f0ad4e;"><i class="fas fa-pencil-alt"></i></button>' +
            '</td>' +
            '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.data_pagamento || '').html() + '</td>' +
            '<td style="padding: 6px 8px;">' + $('<div>').text(item.descricao || '').html() + '</td>' +
            '<td style="padding: 6px 8px; color: ' + corStatusPrevCustoHome(item.status_pagamento) + ';">' + $('<div>').text(item.status_pagamento_nome || item.status_pagamento || '').html() + '</td>' +
            '<td style="padding: 6px 8px;">' + $('<div>').text(item.cc1_nome || '').html() + '</td>' +
            '<td style="padding: 6px 8px;">' + $('<div>').text(item.cc2_nome || '').html() + '</td>' +
            '<td style="padding: 6px 8px;">' + $('<div>').text(item.cc3_nome || '').html() + '</td>' +
            '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(item.valor) + '</td>' +
            '<td style="padding: 6px 8px; white-space: nowrap;">' + $('<div>').text(item.data_previsao || '').html() + '</td>' +
            '<td style="padding: 6px 8px; text-align: right; white-space: nowrap;">' + (item.valor_pago == null || item.valor_pago === '' ? '' : formatarMoedaHome(item.valor_pago)) + '</td>' +
        '</tr>';
    }

    function carregarConsultaMesPrevCustoHome(ano, mes, rotulo, resetarFiltros) {
        ocultarEvolucaoMesPrevCustoHome();
        consultaMesPrevCustoAtualHome = { ano: ano, mes: mes, rotulo: rotulo || (mes + '/' + ano) };
        $('#wrap-voltar-agrupamento-previsao-custo-home').removeClass('d-none');
        $('#wrap-copiar-previsao-custo-home').removeClass('d-none');
        $('#filtros-consulta-previsao-custo-home').removeClass('d-none');
        if (resetarFiltros !== false) {
            resetarFiltrosConsultaPrevCustoHome();
        } else {
            aplicarCascataFiltroCcPrevCustoHome({
                cc1: $('#filtro-prev-custo-cc1').val() || '',
                cc2: $('#filtro-prev-custo-cc2').val() || '',
                cc3: $('#filtro-prev-custo-cc3').val() || ''
            });
        }
        $('#titulo-consulta-previsao-custo-home').text(consultaMesPrevCustoAtualHome.rotulo || '');
        $('#tabela-previsao-custo-home thead').html(
            '<tr>' +
                '<th style="padding: 8px; width: 5%; text-align: center;">Excluir</th>' +
                '<th style="padding: 8px; width: 5%; text-align: center;">Editar</th>' +
                '<th style="padding: 8px; width: 10%;">Data previsão</th>' +
                '<th style="padding: 8px; width: 13%;">Descrição</th>' +
                '<th style="padding: 8px; width: 11%;">Status</th>' +
                '<th style="padding: 8px; width: 9%;">CC1</th>' +
                '<th style="padding: 8px; width: 9%;">CC2</th>' +
                '<th style="padding: 8px; width: 9%;">CC3</th>' +
                '<th style="padding: 8px; width: 10%; text-align: right;">Valor previsto</th>' +
                '<th style="padding: 8px; width: 10%;">Data pagamento</th>' +
                '<th style="padding: 8px; width: 9%; text-align: right;">Valor pago</th>' +
            '</tr>'
        );
        $('#tabela-previsao-custo-home tbody').html('<tr><td colspan="11" class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Carregando eventos...</td></tr>');
        $('#tabela-previsao-custo-home tfoot').empty();

        var filtros = obterFiltrosConsultaPrevCustoHome();
        $.ajax({
            url: routePrevCustoMesHome,
            type: 'GET',
            data: {
                ano: ano,
                mes: mes,
                periodo_inicio: filtros.periodo_inicio,
                periodo_fim: filtros.periodo_fim,
                descricao: filtros.descricao,
                status: filtros.status,
                valor: filtros.valor,
                previsto_sem_pagamento: filtros.previsto_sem_pagamento,
                cc1: filtros.cc1,
                cc2: filtros.cc2,
                cc3: filtros.cc3
            },
            success: function(response) {
                var registros = ordenarRegistrosPrevCustoHome((response && response.dados) ? response.dados : []);
                eventosPrevCustoConsultaHome = registros.slice();
                if (!response.success || !registros.length) {
                    $('#tabela-previsao-custo-home tbody').html('<tr><td colspan="11" class="text-center text-muted py-4">Nenhum evento encontrado com os filtros informados.</td></tr>');
                    $('#tabela-previsao-custo-home tfoot').html(htmlRodapePrevCustoHome(response.resumo || {}, response.idc));
                    return;
                }
                var html = '';
                registros.forEach(function(item) {
                    html += htmlLinhaEventoPrevCustoHome(item);
                });
                $('#tabela-previsao-custo-home tbody').html(html);
                $('#tabela-previsao-custo-home tfoot').html(htmlRodapePrevCustoHome(response.resumo || {}, response.idc));
            },
            error: function() {
                eventosPrevCustoConsultaHome = [];
                $('#tabela-previsao-custo-home tbody').html('<tr><td colspan="11" class="text-center text-danger py-4">Erro ao carregar os eventos.</td></tr>');
            }
        });
    }

    function htmlRodapePrevCustoHome(resumo, idc) {
        var idcTotal = formatarIdcHome(idc);
        var saldo = saldoPrevCustoHome(resumo);
        return '<tr style="font-weight: 700; background: rgba(255,255,255,0.08); color: #ffffff;">' +
                '<td colspan="8" style="padding: 8px; color: #ffffff;">Valores a Pagar</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: #ffffff;">' + formatarMoedaHome(valoresPagarPrevCustoHome(resumo, resumo.total)) + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: #ffffff;">' + idcTotal.texto + '</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: #ffffff;">' + formatarMoedaHome(resumo.valor_pago) + '</td>' +
            '</tr>' +
            '<tr style="font-weight: 700; background: rgba(255,255,255,0.08); color: #ffffff;">' +
                '<td colspan="8" style="padding: 8px; color: #ffffff;">Valores a Receber</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: #ffffff;">' + formatarMoedaHome(resumo.valores_receber) + '</td>' +
                '<td></td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: #ffffff;">' + formatarMoedaHome(resumo.valor_pago_receber) + '</td>' +
            '</tr>' +
            '<tr style="font-weight: 700; background: rgba(255,255,255,0.08); color: #ffffff;">' +
                '<td colspan="8" style="padding: 8px; color: #ffffff;">Saldo do mês</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap; color: #ffffff;">' + formatarMoedaHome(saldo.valor) + '</td>' +
                '<td></td><td></td>' +
            '</tr>';
    }

    function recarregarConsultaAtualPrevCustoHome() {
        if (consultaMesPrevCustoAtualHome.ano && consultaMesPrevCustoAtualHome.mes) {
            carregarConsultaMesPrevCustoHome(
                consultaMesPrevCustoAtualHome.ano,
                consultaMesPrevCustoAtualHome.mes,
                consultaMesPrevCustoAtualHome.rotulo,
                false
            );
            return;
        }
        recarregarAgrupamentoPrevCustoHome();
    }

    function abrirCadastroPrevCustoHome() {
        $('#prev-custo-id').val('');
        $('#modal-previsao-custo-home-titulo').html('<i class="fas fa-plus me-1"></i>Adicionar evento');
        $('#prev-custo-data-pagamento').prop('required', true).val(dataHojeIsoPrevCustoHome());
        $('#prev-custo-descricao').val('');
        $('#prev-custo-valor').val('');
        $('#prev-custo-valor-pago').val('');
        $('#prev-custo-status').val('pendente');
        $('#prev-custo-data-previsao').val('');
        aplicarCascataCcPrevCustoHome({});
        alternarDataPrevisaoPrevCustoHome();
        $('#modal-previsao-custo-home').modal('show');
        setTimeout(function() {
            $('#prev-custo-data-pagamento').trigger('focus');
        }, 200);
    }

    function valorMesIsoPrevCustoHome(ano, mes) {
        var numeroAno = parseInt(ano, 10);
        var numeroMes = parseInt(mes, 10);
        if (!numeroAno || !numeroMes) {
            return '';
        }
        return String(numeroAno) + '-' + String(numeroMes).padStart(2, '0');
    }

    function parsearMesIsoPrevCustoHome(valor) {
        var partes = String(valor || '').trim().match(/^(\d{4})-(\d{2})$/);
        if (!partes) {
            return null;
        }
        var ano = parseInt(partes[1], 10);
        var mes = parseInt(partes[2], 10);
        if (ano < 1990 || mes < 1 || mes > 12) {
            return null;
        }
        return { ano: ano, mes: mes };
    }

    function rotuloMesIsoPrevCustoHome(valor) {
        var parsed = parsearMesIsoPrevCustoHome(valor);
        if (!parsed) {
            return String(valor || '');
        }
        var nomes = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
        return nomes[parsed.mes] + '/' + parsed.ano;
    }

    function abrirCopiaPrevCustoHome() {
        if (!routePrevCustoCopiarHome) {
            alert('Rota de cópia da previsão de custo não encontrada.');
            return;
        }
        var origem = '';
        if (consultaMesPrevCustoAtualHome.ano && consultaMesPrevCustoAtualHome.mes) {
            origem = valorMesIsoPrevCustoHome(consultaMesPrevCustoAtualHome.ano, consultaMesPrevCustoAtualHome.mes);
        }
        $('#copia-prev-custo-origem').val(origem);
        $('#copia-prev-custo-destino').val('');
        $('#copia-prev-custo-marcar-todos').prop('checked', true).prop('indeterminate', false);
        carregarOpcoesCopiaPrevCustoHome();
        $('#modal-copiar-previsao-custo-home').modal('show');
        setTimeout(function() {
            var $foco = origem ? $('#copia-prev-custo-destino') : $('#copia-prev-custo-origem');
            $foco.trigger('focus');
        }, 200);
    }

    function htmlVazioCopiaCcPrevCustoHome(texto) {
        return '<div class="text-muted" style="font-size: 12px;">' + $('<div>').text(texto).html() + '</div>';
    }

    function carregarOpcoesCopiaPrevCustoHome() {
        var origem = parsearMesIsoPrevCustoHome($('#copia-prev-custo-origem').val());
        var $lista = $('#lista-copia-cc-prev-custo-home');
        if (!origem) {
            $lista.html(htmlVazioCopiaCcPrevCustoHome('Informe o mês de origem para listar os centros de custo.'));
            atualizarMarcarTodosCopiaPrevCustoHome();
            return;
        }
        if (!routePrevCustoCopiaOpcoesHome) {
            $lista.html(htmlVazioCopiaCcPrevCustoHome('Não foi possível carregar os CC1 e CC2 da origem.'));
            return;
        }
        $lista.html(htmlVazioCopiaCcPrevCustoHome('Carregando centros de custo...'));
        $.ajax({
            url: routePrevCustoCopiaOpcoesHome,
            type: 'GET',
            data: { ano: origem.ano, mes: origem.mes },
            success: function(response) {
                renderizarOpcoesCopiaPrevCustoHome((response && response.grupos) ? response.grupos : []);
            },
            error: function(xhr) {
                $lista.html(htmlVazioCopiaCcPrevCustoHome((xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao carregar os CC1 e CC2 da origem.'));
            }
        });
    }

    function renderizarOpcoesCopiaPrevCustoHome(grupos) {
        grupos = Array.isArray(grupos) ? grupos : [];
        var $lista = $('#lista-copia-cc-prev-custo-home');
        if (!grupos.length) {
            $lista.html(htmlVazioCopiaCcPrevCustoHome('Não há registros no mês de origem para selecionar CC1 e CC2.'));
            atualizarMarcarTodosCopiaPrevCustoHome();
            return;
        }
        var html = '';
        grupos.forEach(function(grupo) {
            var cc1 = parseInt(grupo.cc1, 10) || 0;
            var filhos = Array.isArray(grupo.cc2) ? grupo.cc2 : [];
            var qtdCc1 = parseInt(grupo.qtd, 10) || 0;
            html += '<div class="copia-cc1-item" data-cc1="' + cc1 + '">' +
                '<label>' +
                    '<input type="checkbox" class="copia-cc1-check" data-cc1="' + cc1 + '" checked> ' +
                    '<strong>' + $('<div>').text(grupo.cc1_nome || 'CC1').html() + '</strong>' +
                    ' <span class="text-muted">(' + qtdCc1 + ')</span>' +
                    ' <span class="copia-cc1-estado text-muted" style="font-size: 11px;">todos os CC2</span>' +
                '</label>' +
                '<div class="copia-cc2-lista">';
            filhos.forEach(function(filho) {
                var cc2 = parseInt(filho.cc2, 10) || 0;
                var qtdCc2 = parseInt(filho.qtd, 10) || 0;
                html += '<div>' +
                    '<label>' +
                        '<input type="checkbox" class="copia-cc2-check" data-cc1="' + cc1 + '" data-cc2="' + cc2 + '" checked> ' +
                        $('<div>').text(filho.cc2_nome || 'CC2').html() +
                        ' <span class="text-muted">(' + qtdCc2 + ')</span>' +
                    '</label>' +
                '</div>';
            });
            html += '</div></div>';
        });
        $lista.html(html);
        $('#lista-copia-cc-prev-custo-home .copia-cc1-item').each(function() {
            atualizarEstadoCc1CopiaPrevCustoHome($(this));
        });
        atualizarMarcarTodosCopiaPrevCustoHome();
    }

    function atualizarEstadoCc1CopiaPrevCustoHome($item) {
        var $cc2 = $item.find('.copia-cc2-check');
        var $cc1 = $item.find('.copia-cc1-check');
        var total = $cc2.length;
        var marcados = $cc2.filter(':checked').length;
        if (!total) {
            $cc1.prop('indeterminate', false);
            $item.find('.copia-cc1-estado').text('');
            return;
        }
        $cc1.prop('checked', marcados === total);
        $cc1.prop('indeterminate', marcados > 0 && marcados < total);
        var texto = marcados === total ? 'todos os CC2' : (marcados > 0 ? 'parte dos CC2' : 'nenhum CC2');
        $item.find('.copia-cc1-estado').text(texto);
    }

    function atualizarMarcarTodosCopiaPrevCustoHome() {
        var $checks = $('#lista-copia-cc-prev-custo-home .copia-cc1-check, #lista-copia-cc-prev-custo-home .copia-cc2-check');
        var $todos = $('#copia-prev-custo-marcar-todos');
        if (!$checks.length) {
            $todos.prop('checked', false).prop('indeterminate', false);
            return;
        }
        var marcados = $checks.filter(':checked').length;
        $todos.prop('checked', marcados === $checks.length);
        $todos.prop('indeterminate', marcados > 0 && marcados < $checks.length);
    }

    function coletarSelecaoCopiaPrevCustoHome() {
        var cc1 = [];
        var cc2 = [];
        var semCc2 = [];
        $('#lista-copia-cc-prev-custo-home .copia-cc1-item').each(function() {
            var $item = $(this);
            var idCc1 = parseInt($item.find('.copia-cc1-check').attr('data-cc1'), 10);
            if (isNaN(idCc1)) {
                return;
            }
            var temCc2Marcado = false;
            var temCc2 = $item.find('.copia-cc2-check').length > 0;
            $item.find('.copia-cc2-check:checked').each(function() {
                var idCc2 = parseInt($(this).attr('data-cc2'), 10) || 0;
                temCc2Marcado = true;
                if (idCc2 > 0) {
                    cc2.push(idCc2);
                } else {
                    semCc2.push(idCc1);
                }
            });
            if (temCc2Marcado || (!temCc2 && $item.find('.copia-cc1-check').prop('checked'))) {
                cc1.push(idCc1);
                if (!temCc2) {
                    semCc2.push(idCc1);
                }
            }
        });
        return { cc1: cc1, cc2: cc2, sem_cc2: semCc2 };
    }

    function abrirEdicaoPrevCustoHome($btn) {
        $('#prev-custo-id').val($btn.data('id') || '');
        $('#modal-previsao-custo-home-titulo').html('<i class="fas fa-pencil-alt me-1"></i>Editar evento');
        $('#prev-custo-data-pagamento').val(dataEmissaoParaInputDateHome($btn.attr('data-data-pagamento') || ''));
        $('#prev-custo-descricao').val($btn.attr('data-descricao') || '');
        var valor = $btn.attr('data-valor');
        $('#prev-custo-valor').val(valor === '' || valor == null ? '' : valorParaMascaraMoedaNfse(valor));
        var valorPago = $btn.attr('data-valor-pago');
        $('#prev-custo-valor-pago').val(valorPago === '' || valorPago == null ? '' : valorParaMascaraMoedaNfse(valorPago));
        $('#prev-custo-status').val($btn.attr('data-status') || 'pendente');
        $('#prev-custo-data-previsao').val(dataEmissaoParaInputDateHome($btn.attr('data-data-previsao') || ''));
        aplicarCascataCcPrevCustoHome({
            cc1: $btn.attr('data-cc1') || '',
            cc2: $btn.attr('data-cc2') || '',
            cc3: $btn.attr('data-cc3') || ''
        });
        alternarDataPrevisaoPrevCustoHome();
        $('#modal-previsao-custo-home').modal('show');
    }

    function abrirPopupCcPrevCustoHome(nivel) {
        origemPopupCcHome = 'previsao';
        var idPai = '';
        var nomePai = '';
        var selecionado = '';
        if (nivel === 2) {
            idPai = $('#prev-custo-cc1').val() || '';
            if (!idPai) {
                alert('Selecione o CC1 antes de cadastrar o CC2.');
                return;
            }
            nomePai = $('#prev-custo-cc1 option:selected').text() || nomeCcTransportesHome(idPai);
            selecionado = $('#prev-custo-cc2').val() || '';
        } else if (nivel === 3) {
            idPai = $('#prev-custo-cc2').val() || '';
            if (!idPai) {
                alert('Selecione o CC2 antes de cadastrar o CC3.');
                return;
            }
            nomePai = $('#prev-custo-cc2 option:selected').text() || nomeCcTransportesHome(idPai);
            selecionado = $('#prev-custo-cc3').val() || '';
        } else {
            selecionado = $('#prev-custo-cc1').val() || '';
        }
        $('#popup-cc-mov-nivel').val(String(nivel));
        $('#popup-cc-mov-id-pai').val(idPai);
        $('#popup-cc-mov-nivel-texto').val('CC' + nivel);
        $('#popup-cc-mov-id').val('');
        $('#popup-cc-mov-nome').val('');
        $('#popup-cc-mov-permitir-edicao').prop('checked', false);
        $('#popup-cc-mov-status').removeClass('text-info text-success').addClass('text-muted').text('');
        dadosCcEncontradoPopupMovHome = null;
        limparSugestoesCcMovHome();
        if (nivel === 1) {
            $('#grupo-popup-cc-mov-pai').addClass('d-none');
            $('#popup-cc-mov-pai-texto').val('');
        } else {
            $('#grupo-popup-cc-mov-pai').removeClass('d-none');
            $('#popup-cc-mov-pai-texto').val(nomePai);
        }
        atualizarEstadoEdicaoPopupCcMovHome();
        abrirModalCadastroRapidoNfHome('#modal-novo-cc-mov-home');
        var atual = selecionado ? (centrosCustoTransportesHome || []).find(function(item) {
            return String(item.id) === String(selecionado);
        }) : null;
        setTimeout(function() {
            if (atual) {
                $('#popup-cc-mov-nome').val(atual.nome_cc || '');
                buscarCcPorNomePopupHome(true);
            } else {
                $('#popup-cc-mov-nome').trigger('focus');
            }
        }, 200);
    }

    function textoPdfPrevCustoHome(valor) {
        return String(valor == null ? '' : valor)
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function compararCcPrevCustoHome(a, b) {
        a = String(a || '').trim();
        b = String(b || '').trim();
        if (a === b) {
            return 0;
        }
        if (a === '') {
            return 1;
        }
        if (b === '') {
            return -1;
        }
        return a.localeCompare(b, 'pt-BR', { sensitivity: 'base', numeric: true });
    }

    function ordenarRegistrosPrevCustoHome(lista) {
        return (Array.isArray(lista) ? lista : []).slice().sort(function(a, b) {
            var porData = chaveDataOrdenacaoPrevCustoHome(a && a.data_pagamento).localeCompare(chaveDataOrdenacaoPrevCustoHome(b && b.data_pagamento));
            if (porData !== 0) {
                return porData;
            }
            var porCc1 = compararCcPrevCustoHome(a && a.cc1_nome, b && b.cc1_nome);
            if (porCc1 !== 0) {
                return porCc1;
            }
            var porCc2 = compararCcPrevCustoHome(a && a.cc2_nome, b && b.cc2_nome);
            if (porCc2 !== 0) {
                return porCc2;
            }
            var porCc3 = compararCcPrevCustoHome(a && a.cc3_nome, b && b.cc3_nome);
            if (porCc3 !== 0) {
                return porCc3;
            }
            return (parseInt(a && a.id, 10) || 0) - (parseInt(b && b.id, 10) || 0);
        });
    }

    function chaveDataOrdenacaoPrevCustoHome(texto) {
        var iso = dataPrevCustoParaIsoPdfHome(texto);
        return iso ? iso : '9999-99-99';
    }

    function dataPrevCustoParaIsoPdfHome(texto) {
        var partes = String(texto || '').match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
        return partes ? (partes[3] + '-' + partes[2] + '-' + partes[1]) : String(texto || '');
    }

    var rotuloExportacaoPrevCustoHome = '';

    function periodoTextoPdfPrevCustoHome() {
        var informado = String(rotuloExportacaoPrevCustoHome || '').trim();
        if (informado) {
            return informado;
        }
        return String(consultaMesPrevCustoAtualHome.rotulo || '').trim() || 'Todos os períodos';
    }

    function trechoArquivoExportacaoPrevCustoHome() {
        var informado = String(rotuloExportacaoPrevCustoHome || '').trim();
        if (!informado) {
            return '';
        }
        return informado
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-zA-Z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '')
            .slice(0, 48);
    }

    function nomeArquivoPdfPrevCustoHome() {
        var agora = new Date();
        var pad = function(numero) {
            return String(numero).padStart(2, '0');
        };
        var periodo = '';
        var trecho = trechoArquivoExportacaoPrevCustoHome();
        if (trecho) {
            periodo = trecho + '_';
        } else if (consultaMesPrevCustoAtualHome.ano && consultaMesPrevCustoAtualHome.mes) {
            periodo = consultaMesPrevCustoAtualHome.ano + '-' + pad(consultaMesPrevCustoAtualHome.mes) + '_';
        }
        return 'relatorio_previsao_custos_' + periodo +
            agora.getFullYear() + '-' +
            pad(agora.getMonth() + 1) + '-' +
            pad(agora.getDate()) + '_' +
            pad(agora.getHours()) + '-' +
            pad(agora.getMinutes()) + '-' +
            pad(agora.getSeconds());
    }

    function parametrosConsultaPdfPrevCustoHome() {
        var filtros = obterFiltrosConsultaPrevCustoHome();
        if (consultaMesPrevCustoAtualHome.ano && consultaMesPrevCustoAtualHome.mes) {
            filtros.ano = consultaMesPrevCustoAtualHome.ano;
            filtros.mes = consultaMesPrevCustoAtualHome.mes;
        }
        return filtros;
    }

    function corCremePdfPrevCustoHome() {
        return [255, 248, 232];
    }

    function corTracoPdfPrevCustoHome() {
        return [190, 190, 190];
    }

    function aplicarTracoCinzaPdfPrevCustoHome(doc) {
        var cor = corTracoPdfPrevCustoHome();
        doc.setDrawColor(cor[0], cor[1], cor[2]);
        doc.setLineWidth(escalaPdfPrevCustoHome(0.3));
    }

    function escalaPdfPrevCustoHome(valor) {
        return Math.round((Number(valor) || 0) * 0.75 * 100) / 100;
    }

    function fonteTituloPdfPrevCustoHome() {
        return escalaPdfPrevCustoHome(9);
    }

    function fonteCorpoPdfPrevCustoHome() {
        return escalaPdfPrevCustoHome(8);
    }

    function paddingCelulaPdfPrevCustoHome(extra) {
        return $.extend({
            top: escalaPdfPrevCustoHome(1.3),
            right: escalaPdfPrevCustoHome(1.2),
            bottom: escalaPdfPrevCustoHome(1.3),
            left: escalaPdfPrevCustoHome(1.2)
        }, extra || {});
    }

    function estiloTituloPdfPrevCustoHome(extra) {
        return $.extend({
            fillColor: corCremePdfPrevCustoHome(),
            textColor: [0, 0, 0],
            fontStyle: 'bold',
            fontSize: fonteTituloPdfPrevCustoHome(),
            cellPadding: paddingCelulaPdfPrevCustoHome(),
            halign: 'left'
        }, extra || {});
    }

    function estiloSubtotalPdfPrevCustoHome(extra) {
        return estiloTituloPdfPrevCustoHome(extra);
    }

    function textoCelulaPdfPrevCustoHome(celula) {
        if (celula && typeof celula === 'object' && celula.content != null) {
            return String(celula.content);
        }
        return String(celula == null ? '' : celula);
    }

    function valorPdfPrevCustoHome(valor) {
        return textoPdfPrevCustoHome(formatarMoedaHome(valor).replace('R$ ', ''));
    }

    function agruparEventosPdfPrevCustoHome(registros) {
        var mapa = {};
        (registros || []).forEach(function(item) {
            var cc1 = String(item.cc1_nome || '').trim() || 'Sem CC1';
            var cc2 = String(item.cc2_nome || '').trim() || 'Sem CC2';
            if (!mapa[cc1]) {
                mapa[cc1] = {};
            }
            if (!mapa[cc1][cc2]) {
                mapa[cc1][cc2] = [];
            }
            mapa[cc1][cc2].push(item);
        });

        var totalGeral = 0;
        var pagoPagar = 0;
        var pendentePagar = 0;
        var atrasoPagar = 0;
        var suspensoPagar = 0;
        var pendenteReceber = 0;
        var atrasoReceber = 0;
        var suspensoReceber = 0;
        var valoresReceber = 0;
        var demais = 0;
        var removido = 0;
        var grupos = Object.keys(mapa).sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR');
        }).map(function(nomeCc1) {
            var totalCc1 = 0;
            var ehReceber = ehCcValoresAReceberPrevCustoHome(nomeCc1);
            var cc2Lista = Object.keys(mapa[nomeCc1]).sort(function(a, b) {
                return a.localeCompare(b, 'pt-BR');
            }).map(function(nomeCc2) {
                var itens = ordenarRegistrosPrevCustoHome(mapa[nomeCc1][nomeCc2]);
                var totalCc2 = 0;
                itens.forEach(function(item) {
                    var valorItem = Number(item.valor) || 0;
                    var status = String(item.status_pagamento || '').toLowerCase();
                    if (status === 'removido') {
                        removido += valorItem;
                        return;
                    }
                    totalCc2 += valorItem;
                    if (ehReceber) {
                        if (status === 'em_atraso') {
                            atrasoReceber += valorItem;
                        } else if (status === 'pagamento_suspenso') {
                            suspensoReceber += valorItem;
                        } else if (status !== 'pago') {
                            pendenteReceber += valorItem;
                        }
                    } else if (status === 'pago') {
                        pagoPagar += valorItem;
                    } else if (status === 'em_atraso') {
                        atrasoPagar += valorItem;
                    } else if (status === 'pagamento_suspenso') {
                        suspensoPagar += valorItem;
                    } else {
                        pendentePagar += valorItem;
                    }
                });
                totalCc1 += totalCc2;
                return { nome: nomeCc2, total: totalCc2, itens: itens };
            });
            if (ehReceber) {
                valoresReceber += totalCc1;
            } else {
                demais += totalCc1;
                totalGeral += totalCc1;
            }
            return { nome: nomeCc1, total: totalCc1, cc2: cc2Lista };
        });

        return {
            grupos: grupos,
            totalGeral: Math.round(totalGeral * 100) / 100,
            valores_receber: Math.round(valoresReceber * 100) / 100,
            demais: Math.round(demais * 100) / 100,
            saldo: Math.round((valoresReceber - demais) * 100) / 100,
            pagamentos_concluidos: Math.round((pagoPagar - (pendentePagar + atrasoPagar + suspensoPagar)) * 100) / 100,
            pagamentos_nao_concluidos: Math.round((pendentePagar + atrasoPagar + suspensoPagar) * 100) / 100,
            recebimentos_nao_concluidos: Math.round((pendenteReceber + atrasoReceber + suspensoReceber) * 100) / 100,
            removido: Math.round(removido * 100) / 100
        };
    }

    function montarResumoAgrupamentoPdfPrevCustoHome(agrupado) {
        var body = [];
        (agrupado.grupos || []).forEach(function(grupoCc1) {
            body.push([
                { content: textoPdfPrevCustoHome('CC1: ' + grupoCc1.nome), styles: estiloTituloPdfPrevCustoHome() },
                { content: valorPdfPrevCustoHome(grupoCc1.total), styles: estiloTituloPdfPrevCustoHome({ halign: 'right' }) }
            ]);
            (grupoCc1.cc2 || []).forEach(function(grupoCc2) {
                body.push([
                    { content: textoPdfPrevCustoHome('CC2: ' + grupoCc2.nome), styles: estiloTituloPdfPrevCustoHome({ cellPadding: paddingCelulaPdfPrevCustoHome({ left: escalaPdfPrevCustoHome(10) }) }) },
                    { content: valorPdfPrevCustoHome(grupoCc2.total), styles: estiloTituloPdfPrevCustoHome({ halign: 'right' }) }
                ]);
            });
        });
        body.push([
            { content: 'VALORES A PAGAR', styles: estiloTituloPdfPrevCustoHome() },
            { content: valorPdfPrevCustoHome(agrupado.totalGeral), styles: estiloTituloPdfPrevCustoHome({ halign: 'right' }) }
        ]);
        body.push([
            { content: 'VALORES A RECEBER', styles: estiloTituloPdfPrevCustoHome() },
            { content: valorPdfPrevCustoHome(agrupado.valores_receber), styles: estiloTituloPdfPrevCustoHome({ halign: 'right' }) }
        ]);
        body.push([
            { content: 'SALDO DO MES', styles: estiloTituloPdfPrevCustoHome() },
            { content: valorPdfPrevCustoHome(agrupado.saldo), styles: estiloTituloPdfPrevCustoHome({ halign: 'right' }) }
        ]);
        return body;
    }

    function montarLinhasPdfPrevCustoHome(agrupado) {
        var body = [];
        (agrupado.grupos || []).forEach(function(grupoCc1) {
            body.push([
                { content: textoPdfPrevCustoHome('CC1: ' + grupoCc1.nome), colSpan: 5, styles: estiloTituloPdfPrevCustoHome() },
                { content: '', styles: estiloTituloPdfPrevCustoHome() },
                { content: valorPdfPrevCustoHome(grupoCc1.total), styles: estiloTituloPdfPrevCustoHome({ halign: 'right' }) }
            ]);
            (grupoCc1.cc2 || []).forEach(function(grupoCc2) {
                body.push([
                    { content: textoPdfPrevCustoHome('CC2: ' + grupoCc2.nome), colSpan: 5, styles: estiloTituloPdfPrevCustoHome() },
                    { content: '', styles: estiloTituloPdfPrevCustoHome() },
                    { content: valorPdfPrevCustoHome(grupoCc2.total), styles: estiloTituloPdfPrevCustoHome({ halign: 'right' }) }
                ]);
                (grupoCc2.itens || []).forEach(function(item) {
                    var valorPago = item.valor_pago == null || item.valor_pago === '' ? '' : valorPdfPrevCustoHome(item.valor_pago);
                    body.push([
                        textoPdfPrevCustoHome(item.data_pagamento || ''),
                        textoPdfPrevCustoHome(item.descricao || ''),
                        textoPdfPrevCustoHome(item.status_pagamento_nome || item.status_pagamento || ''),
                        textoPdfPrevCustoHome(item.cc3_nome || ''),
                        textoPdfPrevCustoHome(item.data_previsao || ''),
                        valorPago,
                        valorPdfPrevCustoHome(item.valor)
                    ]);
                });
            });
        });
        body.push([
            { content: 'VALORES A PAGAR', colSpan: 5, styles: estiloTituloPdfPrevCustoHome() },
            { content: '', styles: estiloTituloPdfPrevCustoHome() },
            { content: valorPdfPrevCustoHome(agrupado.totalGeral), styles: estiloTituloPdfPrevCustoHome({ halign: 'right' }) }
        ]);
        body.push([
            { content: 'VALORES A RECEBER', colSpan: 5, styles: estiloTituloPdfPrevCustoHome() },
            { content: '', styles: estiloTituloPdfPrevCustoHome() },
            { content: valorPdfPrevCustoHome(agrupado.valores_receber), styles: estiloTituloPdfPrevCustoHome({ halign: 'right' }) }
        ]);
        body.push([
            { content: 'SALDO DO MES', colSpan: 5, styles: estiloTituloPdfPrevCustoHome() },
            { content: '', styles: estiloTituloPdfPrevCustoHome() },
            { content: valorPdfPrevCustoHome(agrupado.saldo), styles: estiloTituloPdfPrevCustoHome({ halign: 'right' }) }
        ]);
        return body;
    }

    function dataGeracaoPdfPrevCustoHome() {
        var agora = new Date();
        var pad = function(numero) {
            return String(numero).padStart(2, '0');
        };
        return pad(agora.getDate()) + '/' +
            pad(agora.getMonth() + 1) + '/' +
            agora.getFullYear() + ' ' +
            pad(agora.getHours()) + ':' +
            pad(agora.getMinutes());
    }

    function paginaAtualPdfPrevCustoHome(doc) {
        return (doc.internal.getCurrentPageInfo() || {}).pageNumber || doc.internal.getNumberOfPages();
    }

    function deslocamentoTopoPdfPrevCustoHome() {
        return escalaPdfPrevCustoHome(36);
    }

    function desenharFaixaPaginaPdfPrevCustoHome(doc, margem, pageW, titulo) {
        var creme = corCremePdfPrevCustoHome();
        var topo = deslocamentoTopoPdfPrevCustoHome();
        var faixaH = escalaPdfPrevCustoHome(12);
        doc.setFillColor(creme[0], creme[1], creme[2]);
        doc.rect(0, topo, pageW, faixaH, 'F');
        doc.setTextColor(0, 0, 0);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fonteTituloPdfPrevCustoHome());
        doc.text(textoPdfPrevCustoHome(titulo || ''), margem, topo + escalaPdfPrevCustoHome(8));
        aplicarTracoCinzaPdfPrevCustoHome(doc);
        doc.line(margem, topo + escalaPdfPrevCustoHome(11), pageW - margem, topo + escalaPdfPrevCustoHome(11));
    }

    function desenharRodapePdfPrevCustoHome(doc, margem, pageW, pageH, pagina, emitido) {
        aplicarTracoCinzaPdfPrevCustoHome(doc);
        doc.line(margem, pageH - escalaPdfPrevCustoHome(12), pageW - margem, pageH - escalaPdfPrevCustoHome(12));
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(fonteCorpoPdfPrevCustoHome());
        doc.setTextColor(0, 0, 0);
        if (pagina === 1) {
            doc.text('Data de geracao: ' + emitido, pageW - margem, pageH - escalaPdfPrevCustoHome(8), { align: 'right' });
            return;
        }
        doc.text('Pagina ' + pagina, pageW / 2, pageH - escalaPdfPrevCustoHome(8), { align: 'center' });
    }

    function desenharCapaPdfPrevCustoHome(doc, margem, pageW, pageH, emitido) {
        var centro = pageW / 2;
        var creme = corCremePdfPrevCustoHome();
        var y = 165;
        var blocoH = escalaPdfPrevCustoHome(40);
        doc.setFillColor(creme[0], creme[1], creme[2]);
        doc.rect(margem, y - escalaPdfPrevCustoHome(10), pageW - (margem * 2), blocoH, 'F');

        doc.setTextColor(0, 0, 0);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fonteTituloPdfPrevCustoHome());
        doc.text('RELATORIO DE PREVISAO DE CUSTOS', centro, y, { align: 'center' });
        aplicarTracoCinzaPdfPrevCustoHome(doc);
        doc.line(margem + escalaPdfPrevCustoHome(8), y + escalaPdfPrevCustoHome(2.5), pageW - margem - escalaPdfPrevCustoHome(8), y + escalaPdfPrevCustoHome(2.5));

        y += escalaPdfPrevCustoHome(12);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fonteTituloPdfPrevCustoHome());
        doc.text('Kieling Solucoes Inteligentes', centro, y, { align: 'center' });
        aplicarTracoCinzaPdfPrevCustoHome(doc);
        doc.line(margem + escalaPdfPrevCustoHome(8), y + escalaPdfPrevCustoHome(2.5), pageW - margem - escalaPdfPrevCustoHome(8), y + escalaPdfPrevCustoHome(2.5));

        y += escalaPdfPrevCustoHome(12);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fonteTituloPdfPrevCustoHome());
        doc.text(textoPdfPrevCustoHome('PERIODO: ' + periodoTextoPdfPrevCustoHome()), centro, y, { align: 'center' });
        aplicarTracoCinzaPdfPrevCustoHome(doc);
        doc.line(margem + escalaPdfPrevCustoHome(8), y + escalaPdfPrevCustoHome(2.5), pageW - margem - escalaPdfPrevCustoHome(8), y + escalaPdfPrevCustoHome(2.5));

        desenharRodapePdfPrevCustoHome(doc, margem, pageW, pageH, 1, emitido);
    }

    function desenharQuadroAgrupamentoPdfPrevCustoHome(doc, agrupado, startY, margem, pageW) {
        var boxX = margem;
        var boxW = pageW - (margem * 2);
        var tituloY = startY + escalaPdfPrevCustoHome(6);
        var tabelaY = startY + escalaPdfPrevCustoHome(10);
        var margemTabela = deslocamentoTopoPdfPrevCustoHome() + escalaPdfPrevCustoHome(16);

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fonteTituloPdfPrevCustoHome());
        doc.setTextColor(0, 0, 0);
        doc.text('AGRUPAMENTO POR CC1 E CC2', margem + escalaPdfPrevCustoHome(3), tituloY);
        aplicarTracoCinzaPdfPrevCustoHome(doc);
        doc.line(margem + escalaPdfPrevCustoHome(3), tituloY + escalaPdfPrevCustoHome(2), pageW - margem - escalaPdfPrevCustoHome(3), tituloY + escalaPdfPrevCustoHome(2));

        doc.autoTable({
            startY: tabelaY,
            body: montarResumoAgrupamentoPdfPrevCustoHome(agrupado),
            theme: 'plain',
            styles: {
                font: 'helvetica',
                fontSize: fonteCorpoPdfPrevCustoHome(),
                cellPadding: paddingCelulaPdfPrevCustoHome({ right: escalaPdfPrevCustoHome(2), left: escalaPdfPrevCustoHome(2) }),
                overflow: 'linebreak',
                valign: 'middle',
                textColor: [0, 0, 0]
            },
            columnStyles: {
                0: { cellWidth: 'auto' },
                1: { cellWidth: escalaPdfPrevCustoHome(36), halign: 'right' }
            },
            margin: { left: margem + escalaPdfPrevCustoHome(2), right: margem + escalaPdfPrevCustoHome(2), top: margemTabela, bottom: margemTabela },
            didDrawCell: function(data) {
                if (data.section !== 'body' || data.column.index !== 0) {
                    return;
                }
                var texto = textoCelulaPdfPrevCustoHome(data.cell && data.cell.raw);
                if (texto.indexOf('CC1:') !== 0) {
                    return;
                }
                var x1 = data.settings.margin.left;
                var x2 = pageW - data.settings.margin.right;
                aplicarTracoCinzaPdfPrevCustoHome(doc);
                doc.line(x1, data.cell.y + data.row.height, x2, data.cell.y + data.row.height);
            }
        });

        var fim = (doc.lastAutoTable && doc.lastAutoTable.finalY) ? doc.lastAutoTable.finalY : tabelaY;
        var boxH = Math.max(fim - startY + escalaPdfPrevCustoHome(3), escalaPdfPrevCustoHome(16));
        aplicarTracoCinzaPdfPrevCustoHome(doc);
        doc.setLineWidth(escalaPdfPrevCustoHome(0.45));
        doc.roundedRect(boxX, startY, boxW, boxH, escalaPdfPrevCustoHome(1.6), escalaPdfPrevCustoHome(1.6), 'S');
        return startY + boxH + escalaPdfPrevCustoHome(5);
    }

    function ordenarItensGraficoPdfPrevCustoHome(itens, totalReceber) {
        itens.sort(function(a, b) {
            if (b.valor !== a.valor) {
                return b.valor - a.valor;
            }
            return a.nome.localeCompare(b.nome, 'pt-BR');
        });
        var total = itens.reduce(function(acc, item) {
            return acc + item.valor;
        }, 0);
        totalReceber = Number(totalReceber) || 0;
        return {
            labels: itens.map(function(item) { return item.nome; }),
            valores: itens.map(function(item) { return item.valor; }),
            percentuais: itens.map(function(item) {
                return total > 0 ? (item.valor / total) * 100 : 0;
            }),
            percentuaisReceber: itens.map(function(item) {
                return totalReceber > 0 ? (item.valor / totalReceber) * 100 : 0;
            }),
            total: Math.round(total * 100) / 100,
            totalReceber: Math.round(totalReceber * 100) / 100
        };
    }

    function dadosGraficoCc1PdfPrevCustoHome(agrupado) {
        var itens = [];
        (agrupado.grupos || []).forEach(function(grupo) {
            if (ehCcValoresAReceberPrevCustoHome(grupo.nome)) {
                return;
            }
            itens.push({
                nome: String(grupo.nome || 'Sem CC1'),
                valor: Math.round((Number(grupo.total) || 0) * 100) / 100
            });
        });
        return ordenarItensGraficoPdfPrevCustoHome(itens, agrupado && agrupado.valores_receber);
    }

    function dadosGraficoCc2PdfPrevCustoHome(agrupado) {
        var itens = [];
        (agrupado.grupos || []).forEach(function(grupoCc1) {
            if (ehCcValoresAReceberPrevCustoHome(grupoCc1.nome)) {
                return;
            }
            var nomeCc1 = String(grupoCc1.nome || 'Sem CC1');
            (grupoCc1.cc2 || []).forEach(function(grupoCc2) {
                itens.push({
                    nome: nomeCc1 + '/' + String(grupoCc2.nome || 'Sem CC2'),
                    valor: Math.round((Number(grupoCc2.total) || 0) * 100) / 100
                });
            });
        });
        return ordenarItensGraficoPdfPrevCustoHome(itens, agrupado && agrupado.valores_receber);
    }

    function montarLinhasDashboardPdfPrevCustoHome(dados) {
        var body = [];
        var labels = (dados && dados.labels) || [];
        labels.forEach(function(label, indice) {
            body.push([
                textoPdfPrevCustoHome(label),
                textoPdfPrevCustoHome(formatarMoedaHome(dados.valores[indice])),
                textoPdfPrevCustoHome(formatarPercentualEvolucaoHome(dados.percentuais[indice]))
            ]);
        });
        if (!labels.length) {
            return body;
        }
        var estiloDir = estiloTituloPdfPrevCustoHome({ halign: 'right' });
        body.push([
            { content: 'TOTAL', styles: estiloTituloPdfPrevCustoHome() },
            { content: textoPdfPrevCustoHome(formatarMoedaHome(dados.total)), styles: estiloDir },
            { content: '100,00%', styles: estiloDir }
        ]);
        return body;
    }

    function desenharTabelaDashboardPdfPrevCustoHome(doc, dados, tituloSecao, margemEsquerda, largura, pageW, pageH, emitido, inicioY) {
        var topo = deslocamentoTopoPdfPrevCustoHome() + escalaPdfPrevCustoHome(12);
        var rodape = escalaPdfPrevCustoHome(16);
        var margemDireita = Math.max(pageW - margemEsquerda - largura, 0);
        var colunaResultado = Math.round(largura * 0.48 * 100) / 100;
        var colunaValor = Math.round(largura * 0.30 * 100) / 100;
        var colunaParticipacao = Math.round((largura - colunaResultado - colunaValor) * 100) / 100;
        doc.autoTable({
            startY: inicioY || topo,
            tableWidth: largura,
            head: [[
                { content: textoPdfPrevCustoHome(tituloSecao), colSpan: 3, styles: { halign: 'left' } }
            ], [
                'Resultado',
                'Valor previsto',
                'Participacao'
            ]],
            body: montarLinhasDashboardPdfPrevCustoHome(dados),
            theme: 'grid',
            styles: {
                font: 'helvetica',
                fontSize: fonteCorpoPdfPrevCustoHome(),
                cellPadding: paddingCelulaPdfPrevCustoHome({
                    top: escalaPdfPrevCustoHome(0.8),
                    right: escalaPdfPrevCustoHome(0.8),
                    bottom: escalaPdfPrevCustoHome(0.8),
                    left: escalaPdfPrevCustoHome(0.8)
                }),
                overflow: 'linebreak',
                valign: 'middle',
                textColor: [21, 34, 56],
                lineColor: [23, 162, 184],
                lineWidth: escalaPdfPrevCustoHome(0.25)
            },
            headStyles: {
                fillColor: corCremePdfPrevCustoHome(),
                textColor: [0, 0, 0],
                fontStyle: 'bold',
                fontSize: fonteCorpoPdfPrevCustoHome(),
                halign: 'center',
                valign: 'middle',
                lineColor: [23, 162, 184],
                lineWidth: escalaPdfPrevCustoHome(0.25)
            },
            columnStyles: {
                0: { cellWidth: colunaResultado, halign: 'left' },
                1: { cellWidth: colunaValor, halign: 'right' },
                2: { cellWidth: colunaParticipacao, halign: 'right' }
            },
            margin: { left: margemEsquerda, right: margemDireita, top: topo, bottom: rodape },
            didDrawPage: function() {
                desenharFaixaPaginaPdfPrevCustoHome(doc, escalaPdfPrevCustoHome(14), pageW, 'DASHBOARD COMPARATIVO');
                desenharRodapePdfPrevCustoHome(doc, escalaPdfPrevCustoHome(14), pageW, pageH, paginaAtualPdfPrevCustoHome(doc), emitido);
            }
        });
    }

    function desenharDashboardPdfPrevCustoHome(doc, agrupado, margem, pageW, pageH, emitido) {
        var cc1 = dadosGraficoCc1PdfPrevCustoHome(agrupado);
        var cc2 = dadosGraficoCc2PdfPrevCustoHome(agrupado);
        var temCc1 = cc1 && cc1.labels && cc1.labels.length;
        var temCc2 = cc2 && cc2.labels && cc2.labels.length;
        if (!temCc1 && !temCc2) {
            return;
        }
        doc.addPage();
        var pagina = doc.internal.getNumberOfPages();
        var topo = deslocamentoTopoPdfPrevCustoHome() + escalaPdfPrevCustoHome(12);
        var gap = escalaPdfPrevCustoHome(3);
        var util = pageW - (margem * 2);
        var ladoALado = temCc1 && temCc2;
        var largura = ladoALado ? (util - gap) / 2 : util;
        if (temCc1) {
            desenharTabelaDashboardPdfPrevCustoHome(
                doc,
                cc1,
                'CC1 | Sem Valores a Receber',
                margem,
                largura,
                pageW,
                pageH,
                emitido,
                topo
            );
        }
        if (temCc2) {
            doc.setPage(pagina);
            desenharTabelaDashboardPdfPrevCustoHome(
                doc,
                cc2,
                'CC2 | Sem Valores a Receber',
                ladoALado ? margem + largura + gap : margem,
                largura,
                pageW,
                pageH,
                emitido,
                topo
            );
        }
    }

    function gerarPdfPrevisaoCustoHome(registros) {
        if (!window.jspdf || !window.jspdf.jsPDF) {
            throw new Error('Biblioteca PDF não carregada. Recarregue a página.');
        }
        var linhas = (registros || []).slice();
        if (!linhas.length) {
            throw new Error('Nenhum registro na consulta para exportar.');
        }

        var JsPDF = window.jspdf.jsPDF;
        var doc = new JsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
        var pageW = doc.internal.pageSize.getWidth();
        var pageH = doc.internal.pageSize.getHeight();
        var margem = escalaPdfPrevCustoHome(14);
        var inicioTabela = deslocamentoTopoPdfPrevCustoHome() + escalaPdfPrevCustoHome(16);
        var agrupado = agruparEventosPdfPrevCustoHome(linhas);
        var emitido = dataGeracaoPdfPrevCustoHome();
        var creme = corCremePdfPrevCustoHome();

        desenharCapaPdfPrevCustoHome(doc, margem, pageW, pageH, emitido);

        doc.addPage();
        desenharFaixaPaginaPdfPrevCustoHome(doc, margem, pageW, 'AGRUPAMENTO POR CC1 E CC2');
        desenharQuadroAgrupamentoPdfPrevCustoHome(doc, agrupado, inicioTabela, margem, pageW);
        desenharRodapePdfPrevCustoHome(doc, margem, pageW, pageH, paginaAtualPdfPrevCustoHome(doc), emitido);

        doc.addPage();
        doc.autoTable({
            startY: inicioTabela,
            head: [['Data previsao', 'Descricao', 'Status', 'CC3', 'Data pagamento', 'Valor pago', 'Valor previsto']],
            body: montarLinhasPdfPrevCustoHome(agrupado),
            theme: 'plain',
            styles: {
                font: 'helvetica',
                fontSize: fonteCorpoPdfPrevCustoHome(),
                cellPadding: paddingCelulaPdfPrevCustoHome(),
                overflow: 'linebreak',
                valign: 'middle',
                textColor: [0, 0, 0]
            },
            headStyles: {
                fillColor: creme,
                textColor: [0, 0, 0],
                fontStyle: 'bold',
                fontSize: fonteTituloPdfPrevCustoHome()
            },
            columnStyles: {
                0: { cellWidth: escalaPdfPrevCustoHome(24) },
                1: { cellWidth: 'auto' },
                2: { cellWidth: escalaPdfPrevCustoHome(22) },
                3: { cellWidth: escalaPdfPrevCustoHome(24) },
                4: { cellWidth: escalaPdfPrevCustoHome(24) },
                5: { cellWidth: escalaPdfPrevCustoHome(24), halign: 'right' },
                6: { cellWidth: escalaPdfPrevCustoHome(24), halign: 'right' }
            },
            margin: { left: margem, right: margem, top: inicioTabela, bottom: inicioTabela },
            didDrawCell: function(data) {
                if (data.section !== 'body' || data.column.index !== 0) {
                    return;
                }
                var x1 = data.settings.margin.left;
                var x2 = pageW - data.settings.margin.right;
                aplicarTracoCinzaPdfPrevCustoHome(doc);
                doc.line(x1, data.cell.y + data.row.height, x2, data.cell.y + data.row.height);
            },
            didDrawPage: function() {
                desenharFaixaPaginaPdfPrevCustoHome(doc, margem, pageW, 'DETALHAMENTO DOS EVENTOS');
                desenharRodapePdfPrevCustoHome(doc, margem, pageW, pageH, paginaAtualPdfPrevCustoHome(doc), emitido);
            }
        });

        desenharDashboardPdfPrevCustoHome(doc, agrupado, margem, pageW, pageH, emitido);
        return doc.output('blob');
    }

    function gerarComRotuloExportacaoPrevCustoHome(rotulo, gerar) {
        var anterior = rotuloExportacaoPrevCustoHome;
        rotuloExportacaoPrevCustoHome = String(rotulo || '');
        try {
            return gerar();
        } finally {
            rotuloExportacaoPrevCustoHome = anterior;
        }
    }

    function executarExportacaoPdfPrevCustoHome(registros, opcoes) {
        opcoes = opcoes || {};
        if (!registros || !registros.length) {
            alert('Nenhum registro na consulta para exportar.');
            return;
        }
        var rotulo = String(opcoes.rotulo || '');
        var nome = gerarComRotuloExportacaoPrevCustoHome(rotulo, function() {
            return sanitizeNomeArquivoPdfHome(nomeArquivoPdfPrevCustoHome()) + '.pdf';
        });
        var gerarPdf = function() {
            return gerarComRotuloExportacaoPrevCustoHome(rotulo, function() {
                return gerarPdfPrevisaoCustoHome(registros);
            });
        };
        if (window.ProgressoExportacao && typeof ProgressoExportacao.executar === 'function') {
            ProgressoExportacao.executar({
                titulo: 'Gerar PDF da previsão de custos',
                arquivo: nome,
                tipo: 'pdf',
                estimado: 6,
                gerar: gerarPdf
            });
            return;
        }
        Promise.resolve(gerarPdf()).then(function(blob) {
            salvarBlobPdfEvolucaoHome(blob, nome.replace(/\.pdf$/i, ''));
        }).catch(function(erro) {
            alert(erro && erro.message ? erro.message : 'Erro ao gerar o PDF da previsão de custos.');
        });
    }

    function obterRegistrosPdfPrevCustoHome() {
        return new Promise(function(resolve, reject) {
            if (consultaMesPrevCustoAtualHome.ano && consultaMesPrevCustoAtualHome.mes) {
                resolve(eventosPrevCustoConsultaHome.slice());
                return;
            }
            if (!routePrevCustoListarHome) {
                reject(new Error('Rota de listagem da previsão de custo não encontrada.'));
                return;
            }
            $.ajax({
                url: routePrevCustoListarHome,
                type: 'GET',
                data: parametrosConsultaPdfPrevCustoHome(),
                success: function(response) {
                    var dados = (response && response.success && response.dados) ? response.dados : [];
                    resolve(dados);
                },
                error: function() {
                    reject(new Error('Erro ao carregar os eventos para o PDF.'));
                }
            });
        });
    }

    function abrirExportacaoPdfPrevCustoHome() {
        obterRegistrosPdfPrevCustoHome().then(function(registros) {
            executarExportacaoPdfPrevCustoHome(registros);
        }).catch(function(erro) {
            alert(erro && erro.message ? erro.message : 'Erro ao carregar os eventos para o PDF.');
        });
    }

    function escaparXmlExcelPrevCustoHome(valor) {
        return String(valor == null ? '' : valor)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function celulaTextoExcelPrevCustoHome(texto, estilo) {
        var style = estilo ? ' ss:StyleID="' + estilo + '"' : '';
        return '<Cell' + style + '><Data ss:Type="String">' + escaparXmlExcelPrevCustoHome(texto) + '</Data></Cell>';
    }

    function celulaNumeroExcelPrevCustoHome(valor, estilo) {
        var numero = Math.round((Number(valor) || 0) * 100) / 100;
        return '<Cell ss:StyleID="' + (estilo || 'Moeda') + '"><Data ss:Type="Number">' + numero + '</Data></Cell>';
    }

    function linhaExcelPrevCustoHome(celulas) {
        return '<Row>' + celulas.join('') + '</Row>';
    }

    function indicadoresExcelPrevCustoHome(agrupado) {
        return [
            ['Valores a pagar', agrupado.totalGeral],
            ['Valores a receber', agrupado.valores_receber],
            ['Saldo do mês', agrupado.saldo]
        ];
    }

    function xmlPlanilhaExcelPrevCustoHome(nome, larguras, linhas) {
        var partes = [
            '<Worksheet ss:Name="' + escaparXmlExcelPrevCustoHome(nome) + '">',
            '<Table ss:ExpandedColumnCount="' + larguras.length + '" ss:ExpandedRowCount="' + linhas.length + '">'
        ];
        larguras.forEach(function(largura) {
            partes.push('<Column ss:AutoFitWidth="0" ss:Width="' + largura + '"/>');
        });
        linhas.forEach(function(linha) {
            partes.push(linha);
        });
        partes.push('</Table></Worksheet>');
        return partes.join('');
    }

    function xmlAbaEventosExcelPrevCustoHome(registros, agrupado) {
        var linhas = [
            linhaExcelPrevCustoHome([
                '<Cell ss:MergeAcross="7" ss:StyleID="Titulo"><Data ss:Type="String">' +
                    escaparXmlExcelPrevCustoHome('Relatório de previsão de custos — ' + periodoTextoPdfPrevCustoHome()) +
                '</Data></Cell>'
            ]),
            linhaExcelPrevCustoHome([
                celulaTextoExcelPrevCustoHome('CC1', 'Header'),
                celulaTextoExcelPrevCustoHome('CC2', 'Header'),
                celulaTextoExcelPrevCustoHome('Data previsão', 'Header'),
                celulaTextoExcelPrevCustoHome('Descrição', 'Header'),
                celulaTextoExcelPrevCustoHome('Status', 'Header'),
                celulaTextoExcelPrevCustoHome('CC3', 'Header'),
                celulaTextoExcelPrevCustoHome('Data pagamento', 'Header'),
                celulaTextoExcelPrevCustoHome('Valor previsto', 'Header')
            ])
        ];
        (agrupado.grupos || []).forEach(function(grupoCc1) {
            (grupoCc1.cc2 || []).forEach(function(grupoCc2) {
                (grupoCc2.itens || []).forEach(function(item) {
                    linhas.push(linhaExcelPrevCustoHome([
                        celulaTextoExcelPrevCustoHome(item.cc1_nome || grupoCc1.nome || ''),
                        celulaTextoExcelPrevCustoHome(item.cc2_nome || grupoCc2.nome || ''),
                        celulaTextoExcelPrevCustoHome(item.data_pagamento || ''),
                        celulaTextoExcelPrevCustoHome(item.descricao || ''),
                        celulaTextoExcelPrevCustoHome(item.status_pagamento_nome || item.status_pagamento || ''),
                        celulaTextoExcelPrevCustoHome(item.cc3_nome || ''),
                        celulaTextoExcelPrevCustoHome(item.data_previsao || ''),
                        celulaNumeroExcelPrevCustoHome(item.valor)
                    ]));
                });
            });
        });
        linhas.push('<Row></Row>');
        indicadoresExcelPrevCustoHome(agrupado).forEach(function(item) {
            linhas.push(linhaExcelPrevCustoHome([
                '<Cell ss:MergeAcross="6" ss:StyleID="TotalTxt"><Data ss:Type="String">' + escaparXmlExcelPrevCustoHome(item[0]) + '</Data></Cell>',
                celulaNumeroExcelPrevCustoHome(item[1], 'TotalVal')
            ]));
        });
        return xmlPlanilhaExcelPrevCustoHome('Eventos', [150, 150, 110, 240, 140, 140, 110, 120], linhas);
    }

    function xmlAbaResumoExcelPrevCustoHome(registros, agrupado) {
        var linhas = [
            linhaExcelPrevCustoHome([
                '<Cell ss:MergeAcross="2" ss:StyleID="Titulo"><Data ss:Type="String">' +
                    escaparXmlExcelPrevCustoHome('Agrupamento por CC1 e CC2 — ' + periodoTextoPdfPrevCustoHome()) +
                '</Data></Cell>'
            ]),
            linhaExcelPrevCustoHome([
                celulaTextoExcelPrevCustoHome('CC1', 'Header'),
                celulaTextoExcelPrevCustoHome('CC2', 'Header'),
                celulaTextoExcelPrevCustoHome('Valor previsto', 'Header')
            ])
        ];
        (agrupado.grupos || []).forEach(function(grupoCc1) {
            linhas.push(linhaExcelPrevCustoHome([
                celulaTextoExcelPrevCustoHome(grupoCc1.nome || '', 'TotalTxt'),
                celulaTextoExcelPrevCustoHome('', 'TotalTxt'),
                celulaNumeroExcelPrevCustoHome(grupoCc1.total, 'TotalVal')
            ]));
            (grupoCc1.cc2 || []).forEach(function(grupoCc2) {
                linhas.push(linhaExcelPrevCustoHome([
                    celulaTextoExcelPrevCustoHome(''),
                    celulaTextoExcelPrevCustoHome(grupoCc2.nome || ''),
                    celulaNumeroExcelPrevCustoHome(grupoCc2.total)
                ]));
            });
        });
        linhas.push('<Row></Row>');
        linhas.push(linhaExcelPrevCustoHome([
            celulaTextoExcelPrevCustoHome('Indicador', 'Header'),
            celulaTextoExcelPrevCustoHome('Valor', 'Header'),
            celulaTextoExcelPrevCustoHome('', 'Header')
        ]));
        indicadoresExcelPrevCustoHome(agrupado).forEach(function(item) {
            linhas.push(linhaExcelPrevCustoHome([
                celulaTextoExcelPrevCustoHome(item[0], 'TotalTxt'),
                celulaNumeroExcelPrevCustoHome(item[1], 'TotalVal'),
                celulaTextoExcelPrevCustoHome('')
            ]));
        });
        linhas.push('<Row></Row>');
        linhas.push(linhaExcelPrevCustoHome([
            '<Cell ss:MergeAcross="2"><Data ss:Type="String">' +
                escaparXmlExcelPrevCustoHome('Gerado em ' + dataGeracaoPdfPrevCustoHome()) +
            '</Data></Cell>'
        ]));
        return xmlPlanilhaExcelPrevCustoHome('Agrupamento', [220, 220, 140], linhas);
    }

    function gerarConteudoExcelPrevCustoHome(registros) {
        var agrupado = agruparEventosPdfPrevCustoHome(registros);
        var estilos = [
            '<Style ss:ID="Titulo"><Font ss:Bold="1" ss:Size="14" ss:Color="#000000"/></Style>',
            '<Style ss:ID="Header"><Font ss:Bold="1" ss:Color="#000000"/><Interior ss:Color="#D9E2F3" ss:Pattern="Solid"/></Style>',
            '<Style ss:ID="Moeda"><Font ss:Color="#000000"/><NumberFormat ss:Format="&quot;R$ &quot;#,##0.00"/></Style>',
            '<Style ss:ID="TotalTxt"><Font ss:Bold="1" ss:Color="#000000"/><Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/></Style>',
            '<Style ss:ID="TotalVal"><Font ss:Bold="1" ss:Color="#000000"/><Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/><NumberFormat ss:Format="&quot;R$ &quot;#,##0.00"/></Style>'
        ].join('');
        return '<?xml version="1.0" encoding="UTF-8"?>' +
            '<?mso-application progid="Excel.Sheet"?>' +
            '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' +
            '<Styles>' + estilos + '</Styles>' +
            xmlAbaEventosExcelPrevCustoHome(registros, agrupado) +
            xmlAbaResumoExcelPrevCustoHome(registros, agrupado) +
            '</Workbook>';
    }

    function executarExportacaoExcelPrevCustoHome(registros, opcoes) {
        opcoes = opcoes || {};
        if (!registros || !registros.length) {
            alert('Nenhum registro na consulta para exportar.');
            return;
        }
        var rotulo = String(opcoes.rotulo || '');
        var nome = gerarComRotuloExportacaoPrevCustoHome(rotulo, function() {
            return sanitizeNomeArquivoPdfHome(nomeArquivoPdfPrevCustoHome()) + '.xls';
        });
        var gerar = function() {
            return gerarComRotuloExportacaoPrevCustoHome(rotulo, function() {
                return new Blob(['\ufeff' + gerarConteudoExcelPrevCustoHome(registros)], {
                    type: 'application/vnd.ms-excel;charset=utf-8;'
                });
            });
        };
        if (window.ProgressoExportacao && typeof ProgressoExportacao.executar === 'function') {
            ProgressoExportacao.executar({
                titulo: 'Gerar Excel da previsão de custos',
                arquivo: nome,
                tipo: 'excel',
                estimado: 4,
                gerar: gerar
            });
            return;
        }
        var blob = gerar();
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = url;
        link.download = nome;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(function() {
            URL.revokeObjectURL(url);
        }, 1000);
    }

    function abrirExportacaoExcelPrevCustoHome() {
        obterRegistrosPdfPrevCustoHome().then(function(registros) {
            executarExportacaoExcelPrevCustoHome(registros);
        }).catch(function(erro) {
            alert(erro && erro.message ? erro.message : 'Erro ao carregar os eventos para o Excel.');
        });
    }

    function chaveTelefoneWhatsappPrevCustoHome() {
        return 'gestaoempresa.prevCusto.whatsappTelefone';
    }

    function mascaraTelefoneWhatsappPrevCustoHome(valor) {
        var d = String(valor || '').replace(/\D/g, '').slice(0, 13);
        var rest = d;
        var prefixo = '';
        if (d.indexOf('55') === 0 && d.length > 11) {
            rest = d.slice(2);
            prefixo = '+55 ';
        }
        if (rest.length <= 2) {
            return prefixo + (rest ? '(' + rest : '');
        }
        if (rest.length <= 6) {
            return prefixo + '(' + rest.slice(0, 2) + ') ' + rest.slice(2);
        }
        if (rest.length <= 10) {
            return prefixo + '(' + rest.slice(0, 2) + ') ' + rest.slice(2, 6) + '-' + rest.slice(6);
        }
        return prefixo + '(' + rest.slice(0, 2) + ') ' + rest.slice(2, 7) + '-' + rest.slice(7, 11);
    }

    function normalizarTelefoneWhatsappPrevCustoHome(valor) {
        var digitos = String(valor || '').replace(/\D/g, '');
        if (!digitos) {
            return '';
        }
        if (digitos.length === 10 || digitos.length === 11) {
            digitos = '55' + digitos;
        }
        if (digitos.length < 12 || digitos.length > 13) {
            return '';
        }
        return digitos;
    }

    function prepararPdfWhatsappPrevCustoHome() {
        pdfWhatsappPrevCustoHome = { gerando: null, blob: null, nome: '' };
        pdfWhatsappPrevCustoHome.nome = sanitizeNomeArquivoPdfHome(nomeArquivoPdfPrevCustoHome()) + '.pdf';
        pdfWhatsappPrevCustoHome.gerando = obterRegistrosPdfPrevCustoHome().then(function(registros) {
            if (!registros || !registros.length) {
                throw new Error('Nenhum registro na consulta para enviar.');
            }
            return Promise.resolve(gerarPdfPrevisaoCustoHome(registros));
        }).then(function(blob) {
            pdfWhatsappPrevCustoHome.blob = blob;
            return blob;
        });
        return pdfWhatsappPrevCustoHome.gerando;
    }

    function arquivoPdfWhatsappPrevCustoHome(blob, nomeArquivo) {
        var pdfBlob = blob.slice(0, blob.size, 'application/pdf');
        return new File([pdfBlob], nomeArquivo, { type: 'application/pdf', lastModified: Date.now() });
    }

    function postarPdfWhatsappServidorPrevCustoHome(arquivo, telefone) {
        if (!routePrevCustoEnviarWhatsappHome || !whatsappApiHabilitadaPrevCustoHome) {
            return Promise.resolve({ success: false, configurado: false });
        }
        var form = new FormData();
        form.append('_token', csrfTokenHome);
        form.append('telefone', telefone);
        form.append('arquivo', arquivo, arquivo.name);
        return fetch(routePrevCustoEnviarWhatsappHome, {
            method: 'POST',
            body: form,
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        }).then(function(resposta) {
            return resposta.json().catch(function() {
                return {};
            }).then(function(json) {
                json = json || {};
                json.http = resposta.status;
                json.success = !!(json.success && resposta.ok);
                return json;
            });
        });
    }

    function compartilharPdfWhatsappPrevCustoHome(arquivo, telefone) {
        var dados = {
            files: [arquivo],
            title: 'Previsão de custos',
            text: 'Segue o PDF da previsão de custos para o WhatsApp ' + telefone + '.'
        };
        if (!navigator.share) {
            return Promise.reject(new Error('share-indisponivel'));
        }
        return navigator.share(dados);
    }

    function enviarPdfWhatsappPrevCustoHome(blob, nomeArquivo, telefone) {
        var arquivo = arquivoPdfWhatsappPrevCustoHome(blob, nomeArquivo);
        if (whatsappApiHabilitadaPrevCustoHome) {
            return postarPdfWhatsappServidorPrevCustoHome(arquivo, telefone).then(function(json) {
                if (json && json.success) {
                    alert(json.message || 'PDF enviado para o WhatsApp com o anexo.');
                    return;
                }
                throw new Error((json && json.message) || 'Não foi possível enviar o anexo pelo WhatsApp.');
            });
        }
        return compartilharPdfWhatsappPrevCustoHome(arquivo, telefone).catch(function(erro) {
            if (erro && erro.name === 'AbortError') {
                return;
            }
            throw new Error('O navegador não anexou o PDF no WhatsApp. Clique novamente em Enviar anexo com o WhatsApp instalado neste computador.');
        });
    }

    function definirEstadoBotaoEnviarWhatsappPrevCustoHome(enviando) {
        var $btn = $('#btn-confirmar-enviar-whatsapp-previsao-custo-home');
        $btn.prop('disabled', !!enviando);
        if (enviando) {
            $btn.data('html-original', $btn.html());
            $btn.html('<i class="fas fa-spinner fa-spin me-1"></i>Enviando...');
            return;
        }
        $btn.html($btn.data('html-original') || '<i class="fab fa-whatsapp me-1"></i>Enviar');
    }

    function abrirEnvioWhatsappPrevCustoHome() {
        var $modal = $('#modal-enviar-whatsapp-previsao-custo-home');
        if (!$modal.length) {
            alert('Não foi possível abrir a solicitação do telefone WhatsApp.');
            return;
        }
        var salvo = '';
        try {
            salvo = localStorage.getItem(chaveTelefoneWhatsappPrevCustoHome()) || '';
        } catch (e) {}
        $('#enviar-whatsapp-prev-custo-telefone').val(mascaraTelefoneWhatsappPrevCustoHome(salvo));
        definirEstadoBotaoEnviarWhatsappPrevCustoHome(false);
        prepararPdfWhatsappPrevCustoHome().catch(function() {});
        $modal.appendTo(document.body);
        $('body').addClass('modal-whatsapp-prev-custo-aberto');
        $modal.off('shown.bs.modal.prevWhatsapp hidden.bs.modal.prevWhatsapp');
        $modal.on('shown.bs.modal.prevWhatsapp', function() {
            $modal.appendTo(document.body);
            $modal.css('z-index', 5000);
            $('.modal-backdrop').last().css('z-index', 4990);
            $('#enviar-whatsapp-prev-custo-telefone').trigger('focus');
        });
        $modal.on('hidden.bs.modal.prevWhatsapp', function() {
            $('body').removeClass('modal-whatsapp-prev-custo-aberto');
        });
        $modal.modal({
            backdrop: 'static',
            keyboard: true,
            show: true
        });
    }

    function confirmarEnvioWhatsappPrevCustoHome() {
        var telefone = normalizarTelefoneWhatsappPrevCustoHome($('#enviar-whatsapp-prev-custo-telefone').val());
        if (!telefone) {
            alert('Informe um telefone válido com DDD, por exemplo (11) 98765-4321.');
            $('#enviar-whatsapp-prev-custo-telefone').trigger('focus');
            return;
        }
        try {
            localStorage.setItem(chaveTelefoneWhatsappPrevCustoHome(), telefone);
        } catch (e) {}
        var nome = pdfWhatsappPrevCustoHome.nome || (sanitizeNomeArquivoPdfHome(nomeArquivoPdfPrevCustoHome()) + '.pdf');
        var concluirEnvio = function(blob) {
            var envio = enviarPdfWhatsappPrevCustoHome(blob, nome, telefone);
            definirEstadoBotaoEnviarWhatsappPrevCustoHome(true);
            return Promise.resolve(envio).then(function() {
                $('#modal-enviar-whatsapp-previsao-custo-home').modal('hide');
            }).catch(function(erro) {
                alert(erro && erro.message ? erro.message : 'Erro ao enviar o PDF para o WhatsApp.');
            }).then(function() {
                definirEstadoBotaoEnviarWhatsappPrevCustoHome(false);
            });
        };
        if (pdfWhatsappPrevCustoHome.blob) {
            concluirEnvio(pdfWhatsappPrevCustoHome.blob);
            return;
        }
        definirEstadoBotaoEnviarWhatsappPrevCustoHome(true);
        Promise.resolve(pdfWhatsappPrevCustoHome.gerando || prepararPdfWhatsappPrevCustoHome()).then(function(blob) {
            definirEstadoBotaoEnviarWhatsappPrevCustoHome(false);
            var $btn = $('#btn-confirmar-enviar-whatsapp-previsao-custo-home');
            $btn.html('<i class="fab fa-whatsapp me-1"></i>Enviar anexo');
            alert('PDF pronto. Clique em Enviar anexo para mandar o arquivo ao WhatsApp.');
            return blob;
        }).catch(function(erro) {
            definirEstadoBotaoEnviarWhatsappPrevCustoHome(false);
            alert(erro && erro.message ? erro.message : 'Erro ao gerar o PDF para o WhatsApp.');
        });
    }

    function ocultarEvolucaoMesPrevCustoHome() {
        $('#evolucao-mes-previsao-custo-home').addClass('d-none');
        $('#btn-evolucao-mes-previsao-custo-home').removeClass('ativo');
        $('#wrap-tabela-previsao-custo-home').removeClass('d-none');
        destruirGraficosEvolucaoMesPrevCustoHome();
    }

    function evolucaoMesPrevCustoAbertaHome() {
        return !$('#evolucao-mes-previsao-custo-home').hasClass('d-none');
    }

    function fecharEvolucaoMesPrevCustoHome() {
        ocultarEvolucaoMesPrevCustoHome();
        if (consultaMesPrevCustoAtualHome.ano) {
            $('#filtros-consulta-previsao-custo-home').removeClass('d-none');
        }
    }

    function mesEvolucaoPrevCustoHome() {
        var nomes = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
        var ano = parseInt(consultaMesPrevCustoAtualHome.ano, 10);
        var mes = parseInt(consultaMesPrevCustoAtualHome.mes, 10);
        if (!(ano >= 1990 && mes >= 1 && mes <= 12)) {
            var hoje = new Date();
            ano = hoje.getFullYear();
            mes = hoje.getMonth() + 1;
        }
        var rotulo = consultaMesPrevCustoAtualHome.rotulo;
        if (!rotulo || parseInt(consultaMesPrevCustoAtualHome.ano, 10) !== ano || parseInt(consultaMesPrevCustoAtualHome.mes, 10) !== mes) {
            rotulo = (nomes[mes] || String(mes)) + '/' + ano;
        }
        return { ano: ano, mes: mes, rotulo: rotulo };
    }

    function partesDataPrevisaoPrevCustoHome(item) {
        var texto = String((item && item.data_pagamento) || '').trim();
        var br = texto.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
        if (br) {
            return {
                dia: parseInt(br[1], 10) || 0,
                mes: parseInt(br[2], 10) || 0,
                ano: parseInt(br[3], 10) || 0
            };
        }
        var iso = texto.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (iso) {
            return {
                dia: parseInt(iso[3], 10) || 0,
                mes: parseInt(iso[2], 10) || 0,
                ano: parseInt(iso[1], 10) || 0
            };
        }
        return { dia: 0, mes: 0, ano: 0 };
    }

    function diaRegistroPrevCustoHome(item) {
        return partesDataPrevisaoPrevCustoHome(item).dia;
    }

    function nomeCcNormalizadoEvolucaoPrevCustoHome(nome) {
        return String(nome || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/\s+/g, ' ')
            .trim()
            .toLowerCase();
    }

    function ehReceberEvolucaoPrevCustoHome(nome) {
        return nomeCcNormalizadoEvolucaoPrevCustoHome(nome) === 'valores a receber';
    }

    function ehSalarioEvolucaoPrevCustoHome(nome) {
        return /(^|\s)salarios?($|\s)/.test(nomeCcNormalizadoEvolucaoPrevCustoHome(nome));
    }

    function ehTributoEvolucaoPrevCustoHome(nome) {
        return nomeCcNormalizadoEvolucaoPrevCustoHome(nome) === 'tributos';
    }

    function ehMecanicaEvolucaoPrevCustoHome(nome) {
        var texto = nomeCcNormalizadoEvolucaoPrevCustoHome(nome);
        return texto === 'mecanico' || texto === 'mecanica';
    }

    function ehServicoEvolucaoPrevCustoHome(nome) {
        return nomeCcNormalizadoEvolucaoPrevCustoHome(nome) === 'servicos';
    }

    function ehCombustivelEvolucaoPrevCustoHome(nome) {
        return nomeCcNormalizadoEvolucaoPrevCustoHome(nome) === 'combustivel';
    }

    function ehIndenizadoEvolucaoPrevCustoHome(nome) {
        return nomeCcNormalizadoEvolucaoPrevCustoHome(nome) === 'valores indenizados';
    }

    var graficosEvolucaoMesPrevCustoHome = { receberPagar: null, salarios: null, tributos: null, mecanica: null, combustivel: null, indenizados: null };
    var modoBarrasEvolucaoPrevCustoHome = {};
    var serieBarraReceberPagarHome = 'pagar';
    var drillCc1ReceberPagarHome = null;
    var cc2BarraReceberHome = '';
    var cc3BarraReceberHome = '';
    var visaoBarraReceberHome = 'mes';
    var cc2BarraSalariosHome = '';
    var cc3BarraSalariosHome = '';
    var visaoBarraSalariosHome = 'mes';
    var cc3BarraTributosHome = '';
    var cc3BarraCombustivelHome = '';
    var cc2BarraIndenizadosHome = '';
    var cc3BarraIndenizadosHome = '';
    var seqBarraEvolucaoPrevCustoHome = {};
    var cacheAnoBarrasEvolucaoPrevCustoHome = { ano: null, registros: null };
    var detalheBarraEvolucaoPrevCustoHome = null;
    var registrosDetalheBarraPrevCustoHome = [];
    var buscaAnoBarrasEvolucaoPrevCustoHome = null;
    var geracaoAnoBarrasEvolucaoPrevCustoHome = 0;
    var periodosEvolucaoPrevCustoHome = [];
    var anoPainelPeriodoEvolucaoHome = new Date().getFullYear();
    var periodosSalariosHome = [];
    var anoPainelSalariosHome = new Date().getFullYear();
    var registrosSalariosHome = [];
    var pedidoSalariosHome = 0;
    var abaValorEvolucaoPrevCustoHome = 'previsto';
    var registrosEvolucaoPrevCustoHome = [];

    var campoForcadoEvolucaoPrevCustoHome = '';
    var graficosComparacaoPrevCustoHome = {};

    function brutoCampoEvolucaoPrevCustoHome(item) {
        var aba = campoForcadoEvolucaoPrevCustoHome || abaValorEvolucaoPrevCustoHome;
        if (!item) {
            return null;
        }
        return aba === 'pago' ? item.valor_pago : item.valor;
    }

    function campoPreenchidoEvolucaoPrevCustoHome(item) {
        var bruto = brutoCampoEvolucaoPrevCustoHome(item);
        if (bruto === null || bruto === undefined) {
            return false;
        }
        if (typeof bruto === 'string' && bruto.trim() === '') {
            return false;
        }
        return Math.abs(parseFloat(bruto) || 0) > 0;
    }

    function valorRegistroEvolucaoPrevCustoHome(item) {
        if (!campoPreenchidoEvolucaoPrevCustoHome(item)) {
            return 0;
        }
        return Math.abs(parseFloat(brutoCampoEvolucaoPrevCustoHome(item)) || 0);
    }

    function comCampoForcadoEvolucaoPrevCustoHome(campo, acao) {
        var anterior = campoForcadoEvolucaoPrevCustoHome;
        campoForcadoEvolucaoPrevCustoHome = campo === 'pago' ? 'pago' : (campo === 'previsto' ? 'previsto' : '');
        try {
            return acao();
        } finally {
            campoForcadoEvolucaoPrevCustoHome = anterior;
        }
    }

    function partesReceberPagarEvolucaoPrevCustoHome(item) {
        if (!item || String(item.status_pagamento || '') === 'removido') {
            return { receber: 0, pagar: 0 };
        }
        var valor = valorRegistroEvolucaoPrevCustoHome(item);
        if (ehReceberEvolucaoPrevCustoHome(item.cc1_nome)) {
            return { receber: valor, pagar: 0 };
        }
        return { receber: 0, pagar: valor };
    }

    function periodoMarcadoEvolucaoPrevCustoHome(ano, mes) {
        return periodosEvolucaoPrevCustoHome.some(function(item) {
            return item.ano === ano && item.mes === mes;
        });
    }

    function registroNoPeriodosListaEvolucaoPrevCustoHome(item, periodos) {
        var data = anoMesRegistroEvolucaoPrevCustoHome(item);
        if (!(data.mes >= 1 && data.mes <= 12)) {
            return false;
        }
        return (periodos || []).some(function(periodo) {
            return periodo.ano === data.ano && periodo.mes === data.mes;
        });
    }

    function registroNoPeriodoSelecionadoEvolucaoPrevCustoHome(item) {
        return registroNoPeriodosListaEvolucaoPrevCustoHome(item, periodosEvolucaoPrevCustoHome);
    }

    function textoPeriodosListaEvolucaoPrevCustoHome(periodos) {
        var itens = (periodos || []).slice().sort(function(a, b) {
            return (a.ano - b.ano) || (a.mes - b.mes);
        });
        if (itens.length === 1) {
            return rotuloMesEvolucaoPrevCustoHome(itens[0].ano, itens[0].mes);
        }
        if (itens.length > 1 && itens.length <= 3) {
            return itens.map(function(item) {
                return rotuloMesEvolucaoPrevCustoHome(item.ano, item.mes);
            }).join(', ');
        }
        if (itens.length > 3) {
            return itens.length + ' meses';
        }
        return 'período selecionado';
    }

    function textoPeriodoSelecionadoEvolucaoPrevCustoHome() {
        return textoPeriodosListaEvolucaoPrevCustoHome(periodosEvolucaoPrevCustoHome);
    }

    function chavePeriodosEvolucaoPrevCustoHome(periodos) {
        return (periodos || []).slice().sort(function(a, b) {
            return (a.ano - b.ano) || (a.mes - b.mes);
        }).map(function(item) {
            return item.ano + '-' + item.mes;
        }).join('|');
    }

    function ehDetalheSalariosHome(ctx) {
        return !!ctx && (ctx.chave === 'salarios' || ctx.tipo === 'cc3-salarios');
    }

    function registrosDoContextoBarraHome(ctx) {
        return ehDetalheSalariosHome(ctx) ? registrosSalariosHome : registrosEvolucaoPrevCustoHome;
    }

    function destruirComparacaoBarrasPrevCustoHome(chave) {
        var par = graficosComparacaoPrevCustoHome[chave];
        if (!par) {
            return;
        }
        ['previsto', 'pago'].forEach(function(campo) {
            if (par[campo]) {
                par[campo].destroy();
                par[campo] = null;
            }
        });
        delete graficosComparacaoPrevCustoHome[chave];
    }

    function destruirGraficosEvolucaoMesPrevCustoHome() {
        Object.keys(graficosEvolucaoMesPrevCustoHome).forEach(function(chave) {
            if (graficosEvolucaoMesPrevCustoHome[chave]) {
                graficosEvolucaoMesPrevCustoHome[chave].destroy();
                graficosEvolucaoMesPrevCustoHome[chave] = null;
            }
            destruirComparacaoBarrasPrevCustoHome(chave);
        });
        Object.keys(graficosComparacaoPrevCustoHome).forEach(function(chave) {
            destruirComparacaoBarrasPrevCustoHome(chave);
        });
    }

    function arredondarMoedaEvolucaoPrevCustoHome(valor) {
        return Math.round((parseFloat(valor) || 0) * 100) / 100;
    }

    function percentualSobreReceberEvolucaoPrevCustoHome(parte, receber) {
        if (!(receber > 0)) {
            return '—';
        }
        var pct = Math.round(((parte / receber) * 100) * 10) / 10;
        return pct.toFixed(1).replace('.', ',') + '%';
    }

    function totaisGraficosEvolucaoMesPrevCustoHome(registros, periodos) {
        var receber = 0;
        var pagar = 0;
        var salarios = 0;
        var tributos = 0;
        var mecanica = 0;
        var combustivel = 0;
        var indenizados = 0;
        (Array.isArray(registros) ? registros : []).forEach(function(item) {
            if (String(item.status_pagamento || '') === 'removido') {
                return;
            }
            if (!registroNoPeriodosListaEvolucaoPrevCustoHome(item, periodos || periodosEvolucaoPrevCustoHome)) {
                return;
            }
            var valor = valorRegistroEvolucaoPrevCustoHome(item);
            var partes = partesReceberPagarEvolucaoPrevCustoHome(item);
            receber += partes.receber;
            pagar += partes.pagar;
            if (partes.pagar) {
                if (ehSalarioEvolucaoPrevCustoHome(item.cc1_nome)) {
                    salarios += valor;
                }
                if (ehTributoEvolucaoPrevCustoHome(item.cc1_nome)) {
                    tributos += valor;
                }
                if (ehCombustivelEvolucaoPrevCustoHome(item.cc1_nome)) {
                    combustivel += valor;
                }
                if (ehIndenizadoEvolucaoPrevCustoHome(item.cc1_nome)) {
                    indenizados += valor;
                }
            }
            if (ehServicoEvolucaoPrevCustoHome(item.cc1_nome)) {
                mecanica += valor;
            }
        });
        return {
            receber: arredondarMoedaEvolucaoPrevCustoHome(receber),
            pagar: arredondarMoedaEvolucaoPrevCustoHome(pagar),
            salarios: arredondarMoedaEvolucaoPrevCustoHome(salarios),
            tributos: arredondarMoedaEvolucaoPrevCustoHome(tributos),
            mecanica: arredondarMoedaEvolucaoPrevCustoHome(mecanica),
            combustivel: arredondarMoedaEvolucaoPrevCustoHome(combustivel),
            indenizados: arredondarMoedaEvolucaoPrevCustoHome(indenizados)
        };
    }

    function htmlLegendaPizzaEvolucaoMesPrevCustoHome(fatias) {
        return fatias.map(function(fatia) {
            var percentual = fatia.percentual
                ? '<span class="evolucao-mes-grafico-percentual">' + fatia.percentual + '</span>'
                : '';
            var marca = fatia.legenda || fatia.cor;
            return '<div class="evolucao-mes-grafico-linha">' +
                '<span class="nome"><span class="marca" style="background:' + marca + ';"></span>' + fatia.nome + '</span>' +
                '<span class="valor"><strong>' + formatarMoedaHome(fatia.valor) + '</strong>' + percentual + '</span>' +
            '</div>';
        }).join('');
    }

    function gradienteFatiaEvolucaoPrevCustoHome(chart, tipo) {
        var area = chart.chartArea;
        if (!area) {
            if (tipo === 'pagar') {
                return '#1565c0';
            }
            if (tipo === 'saldo') {
                return '#f4f7fb';
            }
            return '#ffc107';
        }
        var gradiente = chart.ctx.createLinearGradient(area.left, area.top, area.right, area.bottom);
        if (tipo === 'pagar') {
            gradiente.addColorStop(0, '#d6ecff');
            gradiente.addColorStop(0.5, '#4da3ff');
            gradiente.addColorStop(1, '#0d47a1');
        } else if (tipo === 'saldo') {
            gradiente.addColorStop(0, '#ffffff');
            gradiente.addColorStop(0.5, '#d9e2ec');
            gradiente.addColorStop(1, '#8fa4b8');
        } else {
            gradiente.addColorStop(0, '#fff4b8');
            gradiente.addColorStop(0.5, '#ffd54a');
            gradiente.addColorStop(1, '#e09400');
        }
        return gradiente;
    }

    function fatiaReceberEvolucaoPrevCustoHome(valor) {
        return {
            nome: 'Valores a receber',
            valor: valor,
            cor: '#ffc107',
            gradiente: 'receber',
            legenda: 'linear-gradient(135deg, #fff4b8, #e09400)',
            percentual: ''
        };
    }

    function fatiaPagarEvolucaoPrevCustoHome(valor, receber) {
        return {
            nome: 'Valores a pagar',
            valor: valor,
            cor: '#1565c0',
            gradiente: 'pagar',
            legenda: 'linear-gradient(135deg, #d6ecff, #0d47a1)',
            percentual: percentualSobreReceberEvolucaoPrevCustoHome(valor, receber)
        };
    }

    function fatiaSaldoEvolucaoPrevCustoHome(valor, receber) {
        return {
            nome: 'Saldo disponível',
            valor: valor,
            cor: '#f4f7fb',
            gradiente: 'saldo',
            legenda: 'linear-gradient(135deg, #ffffff, #8fa4b8)',
            percentual: percentualSobreReceberEvolucaoPrevCustoHome(valor, receber)
        };
    }

    function criarPizzaEvolucaoMesPrevCustoHome(canvas, fatias) {
        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }
        var comValor = fatias.filter(function(fatia) {
            return fatia.valor > 0;
        });
        if (!comValor.length) {
            return null;
        }
        return new Chart(canvas.getContext('2d'), {
            type: 'pie',
            data: {
                labels: comValor.map(function(fatia) { return fatia.nome; }),
                datasets: [{
                    data: comValor.map(function(fatia) { return fatia.valor; }),
                    backgroundColor: function(context) {
                        var fatia = comValor[context.dataIndex];
                        if (fatia && fatia.gradiente) {
                            return gradienteFatiaEvolucaoPrevCustoHome(context.chart, fatia.gradiente);
                        }
                        return fatia ? fatia.cor : '#7eb6ff';
                    },
                    borderColor: '#0b1220',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                var fatia = comValor[ctx.dataIndex];
                                var texto = fatia.nome + ': ' + formatarMoedaHome(fatia.valor);
                                return fatia.percentual ? texto + ' (' + fatia.percentual + ')' : texto;
                            }
                        }
                    },
                    datalabels: {
                        color: function(ctx) {
                            var fatia = comValor[ctx.dataIndex];
                            return fatia && (fatia.gradiente === 'receber' || fatia.gradiente === 'saldo') ? '#3a2a00' : '#ffffff';
                        },
                        textAlign: 'center',
                        font: { size: 11, weight: '700' },
                        display: function(ctx) {
                            var dados = ctx.dataset.data || [];
                            var total = dados.reduce(function(soma, valor) { return soma + valor; }, 0);
                            var valor = dados[ctx.dataIndex] || 0;
                            return total > 0 && (valor / total) >= 0.08;
                        },
                        formatter: function(value, ctx) {
                            var fatia = comValor[ctx.dataIndex];
                            if (fatia.percentual) {
                                return formatarMoedaHome(fatia.valor) + '\n' + fatia.percentual;
                            }
                            return formatarMoedaHome(fatia.valor);
                        }
                    }
                }
            }
        });
    }

    function fatiasContraReceberEvolucaoPrevCustoHome(nome, valor, cor, receber) {
        return [
            {
                nome: nome,
                valor: valor,
                cor: cor,
                percentual: percentualSobreReceberEvolucaoPrevCustoHome(valor, receber)
            },
            fatiaReceberEvolucaoPrevCustoHome(receber)
        ];
    }

    function aplicarPizzaEvolucaoMesPrevCustoHome(chave, idCanvas, idVazio, idLegenda, fatias) {
        $('#' + idLegenda).html(htmlLegendaPizzaEvolucaoMesPrevCustoHome(fatias));
        var vazio = !fatias.some(function(fatia) { return fatia.valor > 0; });
        $('#' + idCanvas).toggleClass('d-none', vazio);
        $('#' + idVazio).toggleClass('visivel', vazio);
        if (!vazio) {
            graficosEvolucaoMesPrevCustoHome[chave] = criarPizzaEvolucaoMesPrevCustoHome(
                document.getElementById(idCanvas),
                fatias
            );
        }
    }

    var definicoesGraficoEvolucaoPrevCustoHome = {
        receberPagar: {
            chave: 'receberPagar',
            canvas: 'grafico-evolucao-mes-receber-pagar',
            vazio: 'vazio-evolucao-mes-receber-pagar',
            legenda: 'legenda-evolucao-mes-receber-pagar',
            tituloPizza: 'Receita x Custos',
            serie: 'pagar',
            nomeSerie: 'Valores a pagar',
            nomeSoma: 'valores a pagar',
            notaPizza: 'Percentual de valores a pagar e do saldo disponível em relação aos valores a receber.',
            fatias: function(totais) {
                return [
                    fatiaReceberEvolucaoPrevCustoHome(totais.receber),
                    fatiaPagarEvolucaoPrevCustoHome(totais.pagar, totais.receber),
                    fatiaSaldoEvolucaoPrevCustoHome(
                        arredondarMoedaEvolucaoPrevCustoHome(totais.receber - totais.pagar),
                        totais.receber
                    )
                ];
            }
        },
        salarios: {
            chave: 'salarios',
            canvas: 'grafico-evolucao-mes-salarios',
            vazio: 'vazio-evolucao-mes-salarios',
            legenda: 'legenda-evolucao-mes-salarios',
            tituloPizza: 'Salarios x Receita',
            serie: 'salarios',
            nomeSerie: 'Salários',
            nomeSoma: 'salários',
            notaPizza: 'Percentual de salários em relação aos valores a receber.',
            fatias: function(totais) {
                return [
                    {
                        nome: 'Salários',
                        valor: totais.salarios,
                        cor: '#1565c0',
                        gradiente: 'pagar',
                        legenda: 'linear-gradient(135deg, #d6ecff, #0d47a1)',
                        percentual: percentualSobreReceberEvolucaoPrevCustoHome(totais.salarios, totais.receber)
                    },
                    fatiaReceberEvolucaoPrevCustoHome(totais.receber)
                ];
            }
        },
        tributos: {
            chave: 'tributos',
            canvas: 'grafico-evolucao-mes-tributos',
            vazio: 'vazio-evolucao-mes-tributos',
            legenda: 'legenda-evolucao-mes-tributos',
            tituloPizza: 'Tributos x Receita',
            serie: 'tributos',
            nomeSerie: 'Tributos',
            nomeSoma: 'tributos',
            notaPizza: 'Percentual de tributos em relação aos valores a receber.',
            fatias: function(totais) {
                return fatiasContraReceberEvolucaoPrevCustoHome('Tributos', totais.tributos, '#9b8cff', totais.receber);
            }
        },
        mecanica: {
            chave: 'mecanica',
            canvas: 'grafico-evolucao-mes-mecanica',
            vazio: 'vazio-evolucao-mes-mecanica',
            legenda: 'legenda-evolucao-mes-mecanica',
            tituloPizza: 'Serviços x Receita',
            serie: 'mecanica',
            nomeSerie: 'Serviços',
            nomeSoma: 'serviços',
            notaPizza: 'Percentual de serviços em relação aos valores a receber.',
            fatias: function(totais) {
                return fatiasContraReceberEvolucaoPrevCustoHome('Serviços', totais.mecanica, '#17a2b8', totais.receber);
            }
        },
        combustivel: {
            chave: 'combustivel',
            canvas: 'grafico-evolucao-mes-combustivel',
            vazio: 'vazio-evolucao-mes-combustivel',
            legenda: 'legenda-evolucao-mes-combustivel',
            tituloPizza: 'Combustível x Receita',
            serie: 'combustivel',
            nomeSerie: 'Combustível',
            nomeSoma: 'combustível',
            notaPizza: 'Percentual de combustível em relação aos valores a receber.',
            fatias: function(totais) {
                return [
                    {
                        nome: 'Combustível',
                        valor: totais.combustivel,
                        cor: '#1565c0',
                        gradiente: 'pagar',
                        legenda: 'linear-gradient(135deg, #d6ecff, #0d47a1)',
                        percentual: percentualSobreReceberEvolucaoPrevCustoHome(totais.combustivel, totais.receber)
                    },
                    fatiaReceberEvolucaoPrevCustoHome(totais.receber)
                ];
            }
        },
        indenizados: {
            chave: 'indenizados',
            canvas: 'grafico-evolucao-mes-indenizados',
            vazio: 'vazio-evolucao-mes-indenizados',
            legenda: 'legenda-evolucao-mes-indenizados',
            tituloPizza: 'Valores Indenizados x Receita',
            serie: 'indenizados',
            nomeSerie: 'Valores Indenizados',
            nomeSoma: 'valores indenizados',
            notaPizza: 'Percentual de valores indenizados em relação aos valores a receber.',
            fatias: function(totais) {
                return [
                    {
                        nome: 'Valores Indenizados',
                        valor: totais.indenizados,
                        cor: '#1565c0',
                        gradiente: 'pagar',
                        legenda: 'linear-gradient(135deg, #d6ecff, #0d47a1)',
                        percentual: percentualSobreReceberEvolucaoPrevCustoHome(totais.indenizados, totais.receber)
                    },
                    fatiaReceberEvolucaoPrevCustoHome(totais.receber)
                ];
            }
        }
    };

    function cartaoGraficoEvolucaoPrevCustoHome(chave) {
        return $('#evolucao-mes-prev-custo-graficos .evolucao-mes-grafico[data-grafico="' + chave + '"]');
    }

    function destruirGraficoChaveEvolucaoPrevCustoHome(chave) {
        if (graficosEvolucaoMesPrevCustoHome[chave]) {
            graficosEvolucaoMesPrevCustoHome[chave].destroy();
            graficosEvolucaoMesPrevCustoHome[chave] = null;
        }
        destruirComparacaoBarrasPrevCustoHome(chave);
    }

    function prepararCartaoPizzaEvolucaoPrevCustoHome(def) {
        var $card = cartaoGraficoEvolucaoPrevCustoHome(def.chave);
        $card.removeClass('modo-barras filtro-cc comparacao-barras');
        $card.find('.evolucao-mes-grafico-voltar').addClass('d-none');
        $card.find('.evolucao-mes-grafico-titulo').text(def.tituloPizza);
        $card.find('.evolucao-mes-grafico-nota').text(def.notaPizza);
        $card.find('.evolucao-mes-grafico-canvas').attr('title', 'Clique para ver a evolução por mês');
        $('#' + def.vazio).text('Sem valores neste período.');
    }

    function anoVigentePesquisaEvolucaoPrevCustoHome() {
        var ano = 0;
        periodosEvolucaoPrevCustoHome.forEach(function(item) {
            if (item.ano > ano) {
                ano = item.ano;
            }
        });
        if (ano >= 1990) {
            return ano;
        }
        return new Date().getFullYear();
    }

    function invalidarCacheAnoBarrasEvolucaoPrevCustoHome() {
        geracaoAnoBarrasEvolucaoPrevCustoHome += 1;
        cacheAnoBarrasEvolucaoPrevCustoHome = { ano: null, registros: null };
        buscaAnoBarrasEvolucaoPrevCustoHome = null;
    }

    function anoMesRegistroEvolucaoPrevCustoHome(item) {
        var data = partesDataPrevisaoPrevCustoHome(item);
        return { ano: data.ano, mes: data.mes };
    }

    function valorSerieEvolucaoPrevCustoHome(item, serie) {
        if (String(item.status_pagamento || '') === 'removido') {
            return 0;
        }
        var valor = valorRegistroEvolucaoPrevCustoHome(item);
        if (serie === 'mecanica') {
            return ehServicoEvolucaoPrevCustoHome(item.cc1_nome) ? valor : 0;
        }
        if (serie === 'receber') {
            if (!ehReceberEvolucaoPrevCustoHome(item.cc1_nome) || !itemCombinaCc3BarraReceberHome(item)) {
                return 0;
            }
            return valor;
        }
        if (ehReceberEvolucaoPrevCustoHome(item.cc1_nome)) {
            return 0;
        }
        if (serie === 'pagar') {
            return valor;
        }
        if (serie === 'salarios') {
            if (!ehSalarioEvolucaoPrevCustoHome(item.cc1_nome) || !itemCombinaCc3BarraSalariosHome(item)) {
                return 0;
            }
            return valor;
        }
        if (serie === 'tributos') {
            return ehTributoEvolucaoPrevCustoHome(item.cc1_nome) && itemCombinaCcBarraEvolucaoPrevCustoHome(item, '', cc3BarraTributosHome) ? valor : 0;
        }
        if (serie === 'combustivel') {
            return ehCombustivelEvolucaoPrevCustoHome(item.cc1_nome) && itemCombinaCcBarraEvolucaoPrevCustoHome(item, '', cc3BarraCombustivelHome) ? valor : 0;
        }
        if (serie === 'indenizados') {
            return ehIndenizadoEvolucaoPrevCustoHome(item.cc1_nome) && itemCombinaCcBarraEvolucaoPrevCustoHome(item, cc2BarraIndenizadosHome, cc3BarraIndenizadosHome) ? valor : 0;
        }
        return 0;
    }

    function somasMesesAnoEvolucaoPrevCustoHome(registros, ano, serie) {
        if (serie === 'saldo') {
            var receberMes = somasMesesAnoEvolucaoPrevCustoHome(registros, ano, 'receber');
            var pagarMes = somasMesesAnoEvolucaoPrevCustoHome(registros, ano, 'pagar');
            return receberMes.map(function(valor, indice) {
                return arredondarMoedaEvolucaoPrevCustoHome(valor - pagarMes[indice]);
            });
        }
        var valores = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        (Array.isArray(registros) ? registros : []).forEach(function(item) {
            var data = anoMesRegistroEvolucaoPrevCustoHome(item);
            if (data.ano !== ano || data.mes < 1 || data.mes > 12) {
                return;
            }
            valores[data.mes - 1] += valorSerieEvolucaoPrevCustoHome(item, serie);
        });
        return valores.map(arredondarMoedaEvolucaoPrevCustoHome);
    }

    function somasPeriodoEvolucaoPrevCustoHome(registros, serie, periodosFonte) {
        var periodos = (periodosFonte || periodosEvolucaoPrevCustoHome).slice().sort(function(a, b) {
            return (a.ano - b.ano) || (a.mes - b.mes);
        });
        var nomes = ['', 'Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
        var anos = {};
        periodos.forEach(function(item) {
            anos[item.ano] = true;
        });
        var variosAnos = Object.keys(anos).length > 1;
        var rotulos = periodos.map(function(item) {
            var nome = nomes[item.mes] || String(item.mes);
            return variosAnos ? nome + '/' + String(item.ano).slice(-2) : nome;
        });
        if (serie === 'saldo') {
            var receberMes = somasPeriodoEvolucaoPrevCustoHome(registros, 'receber', periodos);
            var pagarMes = somasPeriodoEvolucaoPrevCustoHome(registros, 'pagar', periodos);
            return {
                rotulos: rotulos,
                periodos: periodos,
                valores: receberMes.valores.map(function(valor, indice) {
                    return arredondarMoedaEvolucaoPrevCustoHome(valor - pagarMes.valores[indice]);
                })
            };
        }
        var valores = periodos.map(function() { return 0; });
        var indice = {};
        periodos.forEach(function(item, posicao) {
            indice[item.ano + '-' + item.mes] = posicao;
        });
        (Array.isArray(registros) ? registros : []).forEach(function(item) {
            var data = anoMesRegistroEvolucaoPrevCustoHome(item);
            var posicao = indice[data.ano + '-' + data.mes];
            if (posicao === undefined) {
                return;
            }
            valores[posicao] += valorSerieEvolucaoPrevCustoHome(item, serie);
        });
        return {
            rotulos: rotulos,
            periodos: periodos,
            valores: valores.map(arredondarMoedaEvolucaoPrevCustoHome)
        };
    }

    function rotuloBarraEvolucaoPrevCustoHome(valor) {
        var numero = parseFloat(valor) || 0;
        var absoluto = Math.abs(numero);
        if (!(absoluto > 0)) {
            return '';
        }
        var texto;
        if (absoluto >= 1000000) {
            texto = (absoluto / 1000000).toFixed(1).replace('.', ',') + ' mi';
        } else if (absoluto >= 1000) {
            texto = (absoluto / 1000).toFixed(1).replace('.', ',') + ' mil';
        } else {
            texto = String(Math.round(absoluto));
        }
        return numero < 0 ? '-' + texto : texto;
    }

    function temaBarraEvolucaoPrevCustoHome(tema) {
        if (tema === 'receber') {
            return {
                barra: 'linear-gradient(180deg, #fff4b8, #e09400)',
                media: '#1565c0',
                label: '#ffc107',
                borda: '#e09400',
                stops: ['#e09400', '#ffd54a', '#fff4b8'],
                corMedia: 'azul'
            };
        }
        if (tema === 'saldo') {
            return {
                barra: 'linear-gradient(180deg, #ffffff, #8fa4b8)',
                media: '#ffc107',
                label: '#ffffff',
                borda: '#8fa4b8',
                stops: ['#8fa4b8', '#d9e2ec', '#ffffff'],
                corMedia: 'amarela'
            };
        }
        return {
            barra: 'linear-gradient(180deg, #d6ecff, #0d47a1)',
            media: '#ffc107',
            label: '#d6ecff',
            borda: '#0d47a1',
            stops: ['#0d47a1', '#4da3ff', '#d6ecff'],
            corMedia: 'amarela'
        };
    }

    function listaCc3SalariosEvolucaoPrevCustoHome(registros) {
        return listaCc3PorCc1EvolucaoPrevCustoHome(ehSalarioEvolucaoPrevCustoHome, registros);
    }

    function listaCc3ReceberEvolucaoPrevCustoHome(registros) {
        return listaCc3PorCc1EvolucaoPrevCustoHome(ehReceberEvolucaoPrevCustoHome, registros);
    }

    function listaCc3PorCc1EvolucaoPrevCustoHome(aceitaCc1, registros) {
        var cc1 = (typeof centrosCustoTransportesHome !== 'undefined' ? centrosCustoTransportesHome : []).find(function(item) {
            return Number(item.nivel) === 1 && aceitaCc1(item.nome_cc);
        });
        var opcoes = [];
        if (cc1) {
            var pais = {};
            (centrosCustoTransportesHome || []).forEach(function(item) {
                if (Number(item.nivel) === 2 && String(item.id_pai || '') === String(cc1.id)) {
                    pais[String(item.id)] = true;
                }
            });
            (centrosCustoTransportesHome || []).forEach(function(item) {
                if (Number(item.nivel) === 3 && pais[String(item.id_pai || '')]) {
                    opcoes.push({ id: String(item.id), nome: String(item.nome_cc || '').trim(), idPai: String(item.id_pai || '') });
                }
            });
        }
        if (!opcoes.length) {
            var vistos = {};
            (Array.isArray(registros) ? registros : []).forEach(function(item) {
                if (!aceitaCc1(item.cc1_nome)) {
                    return;
                }
                var id = String(item.cc3 || '');
                var nome = String(item.cc3_nome || '').trim();
                if (!id || !nome || vistos[id]) {
                    return;
                }
                vistos[id] = true;
                opcoes.push({ id: id, nome: nome, idPai: String(item.cc2 || '') });
            });
        }
        opcoes.sort(function(a, b) {
            return a.nome.localeCompare(b.nome, 'pt');
        });
        return opcoes;
    }

    function listaCc2PorCc1EvolucaoPrevCustoHome(aceitaCc1, registros) {
        var cc1 = (typeof centrosCustoTransportesHome !== 'undefined' ? centrosCustoTransportesHome : []).find(function(item) {
            return Number(item.nivel) === 1 && aceitaCc1(item.nome_cc);
        });
        var opcoes = [];
        if (cc1) {
            (centrosCustoTransportesHome || []).forEach(function(item) {
                if (Number(item.nivel) === 2 && String(item.id_pai || '') === String(cc1.id)) {
                    opcoes.push({ id: String(item.id), nome: String(item.nome_cc || '').trim() });
                }
            });
        }
        if (!opcoes.length) {
            var vistos = {};
            (Array.isArray(registros) ? registros : []).forEach(function(item) {
                if (!aceitaCc1(item.cc1_nome)) {
                    return;
                }
                var id = String(item.cc2 || '');
                var nome = String(item.cc2_nome || '').trim();
                if (!id || !nome || vistos[id]) {
                    return;
                }
                vistos[id] = true;
                opcoes.push({ id: id, nome: nome });
            });
        }
        opcoes.sort(function(a, b) {
            return a.nome.localeCompare(b.nome, 'pt');
        });
        return opcoes;
    }

    function filtrarCc3PorCc2EvolucaoPrevCustoHome(opcoes, cc2Id) {
        var selecionado = String(cc2Id || '');
        if (!selecionado) {
            return opcoes;
        }
        return opcoes.filter(function(item) {
            return String(item.idPai || '') === selecionado;
        });
    }

    function preencherSelectCcHome(seletor, opcoes, atual) {
        var $sel = $(seletor);
        if (!$sel.length) {
            return '';
        }
        var valor = String(atual || '');
        $sel.empty().append($('<option></option>').val('').text('Todos'));
        opcoes.forEach(function(item) {
            $sel.append($('<option></option>').val(item.id).text(item.nome));
        });
        if (valor && $sel.find('option').filter(function() { return String(this.value) === valor; }).length) {
            $sel.val(valor);
            return valor;
        }
        $sel.val('');
        return '';
    }

    function itemCombinaCc3BarraReceberHome(item) {
        var cc2 = String(cc2BarraReceberHome || '');
        var cc3 = String(cc3BarraReceberHome || '');
        if (cc2 && String(item.cc2 || '') !== cc2) {
            return false;
        }
        if (cc3 && String(item.cc3 || '') !== cc3) {
            return false;
        }
        return true;
    }

    function nomeCcPorIdEvolucaoPrevCustoHome(opcoes, selecionado) {
        var id = String(selecionado || '');
        if (!id) {
            return '';
        }
        var achado = opcoes.find(function(item) {
            return item.id === id;
        });
        return achado ? achado.nome : '';
    }

    function nomeCc2BarraReceberHome(registros) {
        return nomeCcPorIdEvolucaoPrevCustoHome(listaCc2PorCc1EvolucaoPrevCustoHome(ehReceberEvolucaoPrevCustoHome, registros), cc2BarraReceberHome);
    }

    function nomeCc3BarraReceberHome(registros) {
        return nomeCcPorIdEvolucaoPrevCustoHome(
            filtrarCc3PorCc2EvolucaoPrevCustoHome(listaCc3ReceberEvolucaoPrevCustoHome(registros), cc2BarraReceberHome),
            cc3BarraReceberHome
        );
    }

    function preencherSelectCc3BarraReceberHome(registros) {
        cc2BarraReceberHome = preencherSelectCcHome(
            '#cc2-barra-receber',
            listaCc2PorCc1EvolucaoPrevCustoHome(ehReceberEvolucaoPrevCustoHome, registros),
            cc2BarraReceberHome
        );
        cc3BarraReceberHome = preencherSelectCcHome(
            '#cc3-barra-receber',
            filtrarCc3PorCc2EvolucaoPrevCustoHome(listaCc3ReceberEvolucaoPrevCustoHome(registros), cc2BarraReceberHome),
            cc3BarraReceberHome
        );
    }

    function itemCombinaCc3BarraSalariosHome(item) {
        var cc2 = String(cc2BarraSalariosHome || '');
        var cc3 = String(cc3BarraSalariosHome || '');
        if (cc2 && String(item.cc2 || '') !== cc2) {
            return false;
        }
        if (cc3 && String(item.cc3 || '') !== cc3) {
            return false;
        }
        return true;
    }

    function nomeCc2BarraSalariosHome(registros) {
        return nomeCcPorIdEvolucaoPrevCustoHome(listaCc2PorCc1EvolucaoPrevCustoHome(ehSalarioEvolucaoPrevCustoHome, registros), cc2BarraSalariosHome);
    }

    function nomeCc3BarraSalariosHome(registros) {
        return nomeCcPorIdEvolucaoPrevCustoHome(
            filtrarCc3PorCc2EvolucaoPrevCustoHome(listaCc3SalariosEvolucaoPrevCustoHome(registros), cc2BarraSalariosHome),
            cc3BarraSalariosHome
        );
    }

    function preencherSelectCc3BarraSalariosHome(registros) {
        cc2BarraSalariosHome = preencherSelectCcHome(
            '#cc2-barra-salarios',
            listaCc2PorCc1EvolucaoPrevCustoHome(ehSalarioEvolucaoPrevCustoHome, registros),
            cc2BarraSalariosHome
        );
        cc3BarraSalariosHome = preencherSelectCcHome(
            '#cc3-barra-salarios',
            filtrarCc3PorCc2EvolucaoPrevCustoHome(listaCc3SalariosEvolucaoPrevCustoHome(registros), cc2BarraSalariosHome),
            cc3BarraSalariosHome
        );
    }

    function sincronizarCc3BarraSalariosHome(registros) {
        var $card = cartaoGraficoEvolucaoPrevCustoHome('salarios');
        var acumulado = visaoBarraSalariosHome === 'cc3';
        $card.addClass('serie-salarios');
        $card.toggleClass('visao-cc3', acumulado);
        $('#visao-barra-salarios .evolucao-mes-serie').removeClass('ativo');
        $('#visao-barra-salarios .evolucao-mes-serie[data-visao="' + (acumulado ? 'cc3' : 'mes') + '"]').addClass('ativo');
        preencherSelectCc3BarraSalariosHome(registros);
    }

    function sincronizarCc3BarraReceberHome(registros) {
        var $card = cartaoGraficoEvolucaoPrevCustoHome('receberPagar');
        var ativo = serieBarraReceberPagarHome === 'receber';
        var acumulado = ativo && visaoBarraReceberHome === 'cc3';
        $card.toggleClass('serie-receber', ativo);
        $card.toggleClass('visao-cc3', acumulado);
        $('#visao-barra-receber .evolucao-mes-serie').removeClass('ativo');
        $('#visao-barra-receber .evolucao-mes-serie[data-visao="' + (acumulado ? 'cc3' : 'mes') + '"]').addClass('ativo');
        if (ativo) {
            preencherSelectCc3BarraReceberHome(registros);
        }
    }

    function itemCombinaCcBarraEvolucaoPrevCustoHome(item, cc2, cc3) {
        cc2 = String(cc2 || '');
        cc3 = String(cc3 || '');
        if (cc2 && String(item.cc2 || '') !== cc2) {
            return false;
        }
        if (cc3 && String(item.cc3 || '') !== cc3) {
            return false;
        }
        return true;
    }

    function nomesFiltroCcBarraEvolucaoPrevCustoHome(aceitaCc1, cc2Id, cc3Id, registros) {
        var nomes = [];
        if (cc2Id) {
            nomes.push(nomeCcPorIdEvolucaoPrevCustoHome(listaCc2PorCc1EvolucaoPrevCustoHome(aceitaCc1, registros), cc2Id));
        }
        if (cc3Id) {
            nomes.push(nomeCcPorIdEvolucaoPrevCustoHome(
                filtrarCc3PorCc2EvolucaoPrevCustoHome(listaCc3PorCc1EvolucaoPrevCustoHome(aceitaCc1, registros), cc2Id),
                cc3Id
            ));
        }
        return nomes.filter(Boolean);
    }

    function apresentacaoComFiltroCcEvolucaoPrevCustoHome(def, nomes) {
        var nomeSerie = def.nomeSerie;
        var nomeSoma = def.nomeSoma;
        if (nomes.length) {
            nomeSerie += ' / ' + nomes.join(' / ');
            nomeSoma += ' de ' + nomes.join(' / ');
        }
        return { serie: def.serie, nomeSerie: nomeSerie, nomeSoma: nomeSoma, tema: 'pagar' };
    }

    function sincronizarFiltroCcBarraEvolucaoPrevCustoHome(chave, registros) {
        var $card = cartaoGraficoEvolucaoPrevCustoHome(chave);
        $card.addClass('filtro-cc');
        if (chave === 'tributos') {
            cc3BarraTributosHome = preencherSelectCcHome(
                '#cc3-barra-tributos',
                listaCc3PorCc1EvolucaoPrevCustoHome(ehTributoEvolucaoPrevCustoHome, registros),
                cc3BarraTributosHome
            );
            return;
        }
        if (chave === 'combustivel') {
            cc3BarraCombustivelHome = preencherSelectCcHome(
                '#cc3-barra-combustivel',
                listaCc3PorCc1EvolucaoPrevCustoHome(ehCombustivelEvolucaoPrevCustoHome, registros),
                cc3BarraCombustivelHome
            );
            return;
        }
        if (chave === 'indenizados') {
            cc2BarraIndenizadosHome = preencherSelectCcHome(
                '#cc2-barra-indenizados',
                listaCc2PorCc1EvolucaoPrevCustoHome(ehIndenizadoEvolucaoPrevCustoHome, registros),
                cc2BarraIndenizadosHome
            );
            cc3BarraIndenizadosHome = preencherSelectCcHome(
                '#cc3-barra-indenizados',
                filtrarCc3PorCc2EvolucaoPrevCustoHome(
                    listaCc3PorCc1EvolucaoPrevCustoHome(ehIndenizadoEvolucaoPrevCustoHome, registros),
                    cc2BarraIndenizadosHome
                ),
                cc3BarraIndenizadosHome
            );
        }
    }

    function acumuladoCc3ReceberAnoEvolucaoPrevCustoHome(registros, ano) {
        return acumuladoCc3AnoEvolucaoPrevCustoHome(registros, ano, ehReceberEvolucaoPrevCustoHome);
    }

    function acumuladoCc3SalariosAnoEvolucaoPrevCustoHome(registros, ano) {
        return acumuladoCc3AnoEvolucaoPrevCustoHome(registros, ano, ehSalarioEvolucaoPrevCustoHome);
    }

    function acumuladoCc3AnoEvolucaoPrevCustoHome(registros, ano, aceitaCc1) {
        var mapa = {};
        (Array.isArray(registros) ? registros : []).forEach(function(item) {
            if (String(item.status_pagamento || '') === 'removido') {
                return;
            }
            if (!registroNoPeriodoSelecionadoEvolucaoPrevCustoHome(item)) {
                return;
            }
            if (!aceitaCc1(item.cc1_nome)) {
                return;
            }
            var valor = valorRegistroEvolucaoPrevCustoHome(item);
            if (!(valor > 0)) {
                return;
            }
            var id = String(item.cc3 || '0');
            var nome = String(item.cc3_nome || '').trim() || 'Sem CC3';
            if (!mapa[id]) {
                mapa[id] = { id: id, nome: nome, valor: 0 };
            }
            mapa[id].valor += valor;
        });
        var lista = Object.keys(mapa).map(function(id) {
            mapa[id].valor = arredondarMoedaEvolucaoPrevCustoHome(mapa[id].valor);
            return mapa[id];
        }).filter(function(item) {
            return item.valor !== 0;
        });
        lista = ordenarAcumuladoCc3DecrescenteEvolucaoPrevCustoHome(lista);
        var total = arredondarMoedaEvolucaoPrevCustoHome(lista.reduce(function(soma, item) {
            return soma + item.valor;
        }, 0));
        lista.forEach(function(item) {
            item.percentual = percentualSobreReceberEvolucaoPrevCustoHome(item.valor, total);
        });
        return { lista: lista, total: total };
    }

    function apresentacaoBarraEvolucaoPrevCustoHome(def) {
        if (def.chave === 'receberPagar') {
            var serie = serieBarraReceberPagarHome === 'receber' || serieBarraReceberPagarHome === 'saldo' ? serieBarraReceberPagarHome : 'pagar';
            var nomeReceber = 'Valores a receber';
            var somaReceber = 'valores a receber';
            if (serie === 'receber') {
                var nomesReceber = [];
                var nomeCc2 = nomeCc2BarraReceberHome(registrosEvolucaoPrevCustoHome);
                var nomeCc3 = nomeCc3BarraReceberHome(registrosEvolucaoPrevCustoHome);
                if (nomeCc2) {
                    nomesReceber.push(nomeCc2);
                }
                if (nomeCc3) {
                    nomesReceber.push(nomeCc3);
                }
                if (nomesReceber.length) {
                    nomeReceber += ' / ' + nomesReceber.join(' / ');
                    somaReceber += ' de ' + nomesReceber.join(' / ');
                }
            }
            var opcoes = {
                pagar: { serie: 'pagar', nomeSerie: 'Valores a pagar', nomeSoma: 'valores a pagar', tema: 'pagar' },
                receber: { serie: 'receber', nomeSerie: nomeReceber, nomeSoma: somaReceber, tema: 'receber' },
                saldo: { serie: 'saldo', nomeSerie: 'Saldo disponível', nomeSoma: 'saldo disponível', tema: 'saldo' }
            };
            return opcoes[serie];
        }
        if (def.chave === 'salarios' && visaoBarraSalariosHome !== 'cc3') {
            var nomeSalarios = def.nomeSerie;
            var somaSalarios = def.nomeSoma;
            var nomesSalarios = [];
            var nomeCc2Salarios = nomeCc2BarraSalariosHome(registrosEvolucaoPrevCustoHome);
            var nomeCc3Salarios = nomeCc3BarraSalariosHome(registrosEvolucaoPrevCustoHome);
            if (nomeCc2Salarios) {
                nomesSalarios.push(nomeCc2Salarios);
            }
            if (nomeCc3Salarios) {
                nomesSalarios.push(nomeCc3Salarios);
            }
            if (nomesSalarios.length) {
                nomeSalarios += ' / ' + nomesSalarios.join(' / ');
                somaSalarios += ' de ' + nomesSalarios.join(' / ');
            }
            return { serie: 'salarios', nomeSerie: nomeSalarios, nomeSoma: somaSalarios, tema: 'pagar' };
        }
        var registrosFiltro = registrosEvolucaoPrevCustoHome;
        if (def.chave === 'tributos') {
            return apresentacaoComFiltroCcEvolucaoPrevCustoHome(def, nomesFiltroCcBarraEvolucaoPrevCustoHome(
                ehTributoEvolucaoPrevCustoHome, '', cc3BarraTributosHome, registrosFiltro
            ));
        }
        if (def.chave === 'combustivel') {
            return apresentacaoComFiltroCcEvolucaoPrevCustoHome(def, nomesFiltroCcBarraEvolucaoPrevCustoHome(
                ehCombustivelEvolucaoPrevCustoHome, '', cc3BarraCombustivelHome, registrosFiltro
            ));
        }
        if (def.chave === 'indenizados') {
            return apresentacaoComFiltroCcEvolucaoPrevCustoHome(def, nomesFiltroCcBarraEvolucaoPrevCustoHome(
                ehIndenizadoEvolucaoPrevCustoHome, cc2BarraIndenizadosHome, cc3BarraIndenizadosHome, registrosFiltro
            ));
        }
        return { serie: def.serie, nomeSerie: def.nomeSerie, nomeSoma: def.nomeSoma, tema: 'pagar' };
    }

    function tituloBarraEvolucaoPrevCustoHome(def, nomeSerie) {
        return def.tituloPizza + ' / ' + nomeSerie;
    }

    function mediaMesesComResultadoEvolucaoPrevCustoHome(valores) {
        var soma = 0;
        var quantidade = 0;
        valores.forEach(function(valor) {
            if (valor !== 0) {
                soma += valor;
                quantidade += 1;
            }
        });
        if (!quantidade) {
            return 0;
        }
        return arredondarMoedaEvolucaoPrevCustoHome(soma / quantidade);
    }

    function notaBarraEvolucaoPrevCustoHome(nomeSoma, textoPeriodo) {
        return 'Soma de ' + nomeSoma + ' em ' + (textoPeriodo || textoPeriodoSelecionadoEvolucaoPrevCustoHome()) + '. A linha de evolução é a média dos meses com resultado.';
    }

    function htmlLegendaBarrasEvolucaoPrevCustoHome(nomeSerie, total, media, tema) {
        var cores = temaBarraEvolucaoPrevCustoHome(tema);
        var rotuloTotal = tema === 'saldo' ? 'Saldo do período' : 'Total do período';
        return '<div class="evolucao-mes-grafico-linha">' +
            '<span class="nome"><span class="marca" style="background:' + cores.barra + ';"></span>' + nomeSerie + '</span>' +
            '<span class="valor"><strong>' + formatarMoedaHome(total) + '</strong><span class="evolucao-mes-grafico-percentual">' + rotuloTotal + '</span></span>' +
        '</div>' +
        '<div class="evolucao-mes-grafico-linha">' +
            '<span class="nome"><span class="marca" style="background:' + cores.media + ';"></span>Evolução</span>' +
            '<span class="valor"><strong>' + formatarMoedaHome(media) + '</strong><span class="evolucao-mes-grafico-percentual">Média dos meses com resultado</span></span>' +
        '</div>';
    }

    function buscarRegistrosAnoBarrasEvolucaoPrevCustoHome(ano) {
        if (cacheAnoBarrasEvolucaoPrevCustoHome.ano === ano && cacheAnoBarrasEvolucaoPrevCustoHome.registros) {
            return $.Deferred().resolve(cacheAnoBarrasEvolucaoPrevCustoHome.registros).promise();
        }
        if (buscaAnoBarrasEvolucaoPrevCustoHome && buscaAnoBarrasEvolucaoPrevCustoHome.ano === ano) {
            return buscaAnoBarrasEvolucaoPrevCustoHome.promise;
        }
        var geracao = ++geracaoAnoBarrasEvolucaoPrevCustoHome;
        var meses = [];
        var mes;
        for (mes = 1; mes <= 12; mes++) {
            meses.push(valorMesEvolucaoPrevCustoHome(ano, mes));
        }
        var promise = $.ajax({
            url: routePrevCustoMesHome,
            type: 'GET',
            data: { meses: meses }
        }).then(function(response) {
            var registros = (response && response.dados) ? response.dados : [];
            if (geracaoAnoBarrasEvolucaoPrevCustoHome === geracao) {
                cacheAnoBarrasEvolucaoPrevCustoHome = { ano: ano, registros: registros };
            }
            return registros;
        }, function() {
            return $.Deferred().reject().promise();
        });
        buscaAnoBarrasEvolucaoPrevCustoHome = { ano: ano, promise: promise };
        promise.always(function() {
            if (buscaAnoBarrasEvolucaoPrevCustoHome && buscaAnoBarrasEvolucaoPrevCustoHome.promise === promise) {
                buscaAnoBarrasEvolucaoPrevCustoHome = null;
            }
        });
        return promise;
    }

    function elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt) {
        if (!chart || !evt) {
            return null;
        }
        var ativos = chart.getElementsAtEventForMode(evt, 'index', { intersect: true }, true) || [];
        var i;
        for (i = 0; i < ativos.length; i++) {
            var ds = chart.data.datasets[ativos[i].datasetIndex];
            if (ds && ds.type !== 'line') {
                return ativos[i];
            }
        }
        return null;
    }

    function registroDaBarraEvolucaoPrevCustoHome(item, ctx) {
        if (!item || !ctx) {
            return false;
        }
        if (String(item.status_pagamento || '') === 'removido') {
            return false;
        }
        if (!campoPreenchidoEvolucaoPrevCustoHome(item)) {
            return false;
        }
        var data = anoMesRegistroEvolucaoPrevCustoHome(item);
        if (!registroNoPeriodosListaEvolucaoPrevCustoHome(item, ehDetalheSalariosHome(ctx) ? periodosSalariosHome : periodosEvolucaoPrevCustoHome)) {
            return false;
        }
        if (ctx.tipo === 'periodo') {
            if (ctx.serie === 'saldo') {
                return valorSerieEvolucaoPrevCustoHome(item, 'receber') !== 0 || valorSerieEvolucaoPrevCustoHome(item, 'pagar') !== 0;
            }
            return ctx.serie ? valorSerieEvolucaoPrevCustoHome(item, ctx.serie) !== 0 : true;
        }
        if (ctx.tipo === 'mes' || ctx.tipo === 'cc1-mes') {
            if (data.ano !== ctx.ano || data.mes !== ctx.mes) {
                return false;
            }
            if (ctx.tipo === 'cc1-mes' && !registroCombinaCc1MesHome(item, ctx)) {
                return false;
            }
            if (ctx.serie === 'saldo') {
                return valorSerieEvolucaoPrevCustoHome(item, 'receber') !== 0 || valorSerieEvolucaoPrevCustoHome(item, 'pagar') !== 0;
            }
            return valorSerieEvolucaoPrevCustoHome(item, ctx.serie) !== 0;
        }
        if (ctx.tipo === 'cc2-servicos') {
            if (!ehServicoEvolucaoPrevCustoHome(item.cc1_nome)) {
                return false;
            }
            var nomeServico = String(item.cc2_nome || '').trim() || 'Sem CC2';
            var chaveServico = nomeCcNormalizadoEvolucaoPrevCustoHome(nomeServico) || 'sem cc2';
            return chaveServico === String(ctx.chaveNome || '') && valorRegistroEvolucaoPrevCustoHome(item) > 0;
        }
        if (ctx.tipo === 'cc3-receber') {
            return ehReceberEvolucaoPrevCustoHome(item.cc1_nome)
                && String(item.cc3 || '0') === String(ctx.id || '0')
                && valorRegistroEvolucaoPrevCustoHome(item) > 0;
        }
        if (ctx.tipo === 'cc3-salarios') {
            if (!ehSalarioEvolucaoPrevCustoHome(item.cc1_nome) || !(valorRegistroEvolucaoPrevCustoHome(item) > 0)) {
                return false;
            }
            if (cc2BarraSalariosHome && String(item.cc2 || '') !== String(cc2BarraSalariosHome)) {
                return false;
            }
            if (!ehCc2MeiEvolucaoPrevCustoHome(item.cc2_nome) && !ehCc2CltEvolucaoPrevCustoHome(item.cc2_nome) && !ehCc2ExtraEvolucaoPrevCustoHome(item.cc2_nome)) {
                return false;
            }
            var nome = String(item.cc3_nome || '').trim() || 'Sem CC3';
            var chave = nomeCcNormalizadoEvolucaoPrevCustoHome(nome) || 'sem cc3';
            return chave === String(ctx.chaveNome || '');
        }
        return false;
    }

    function registrosDaBarraEvolucaoPrevCustoHome(registros, ctx) {
        return comCampoForcadoEvolucaoPrevCustoHome(ctx && ctx.campo, function() {
            return ordenarRegistrosPrevCustoHome((Array.isArray(registros) ? registros : []).filter(function(item) {
                return registroDaBarraEvolucaoPrevCustoHome(item, ctx);
            }));
        });
    }

    function somaValorBarraEvolucaoPrevCustoHome(registros, ctx) {
        return comCampoForcadoEvolucaoPrevCustoHome(ctx && ctx.campo, function() {
            var receber = 0;
            var pagar = 0;
            (Array.isArray(registros) ? registros : []).forEach(function(item) {
                if (ctx && (ctx.tipo === 'mes' || ctx.tipo === 'periodo' || ctx.tipo === 'cc1-mes') && ctx.serie === 'saldo') {
                    receber += valorSerieEvolucaoPrevCustoHome(item, 'receber');
                    pagar += valorSerieEvolucaoPrevCustoHome(item, 'pagar');
                    return;
                }
                if (ctx && (ctx.tipo === 'mes' || ctx.tipo === 'cc1-mes')) {
                    receber += valorSerieEvolucaoPrevCustoHome(item, ctx.serie);
                    return;
                }
                receber += valorRegistroEvolucaoPrevCustoHome(item);
            });
            if (ctx && (ctx.tipo === 'mes' || ctx.tipo === 'periodo' || ctx.tipo === 'cc1-mes') && ctx.serie === 'saldo') {
                return arredondarMoedaEvolucaoPrevCustoHome(receber - pagar);
            }
            return arredondarMoedaEvolucaoPrevCustoHome(receber);
        });
    }

    function pintarDetalheBarraEvolucaoPrevCustoHome(registrosAno) {
        var ctx = detalheBarraEvolucaoPrevCustoHome;
        var $corpo = $('#tabela-detalhe-barra-prev-custo tbody');
        var $rodape = $('#tabela-detalhe-barra-prev-custo tfoot');
        if (!ctx) {
            registrosDetalheBarraPrevCustoHome = [];
            $corpo.empty();
            $rodape.empty();
            $('#resumo-detalhe-barra-prev-custo').text('');
            return;
        }
        var lista = registrosDaBarraEvolucaoPrevCustoHome(registrosAno, ctx);
        registrosDetalheBarraPrevCustoHome = lista.slice();
        var totalPrevisto = arredondarMoedaEvolucaoPrevCustoHome(lista.reduce(function(soma, item) {
            return soma + (parseFloat(item.valor) || 0);
        }, 0));
        var totalPago = arredondarMoedaEvolucaoPrevCustoHome(lista.reduce(function(soma, item) {
            return soma + (parseFloat(item.valor_pago) || 0);
        }, 0));
        var totalBarra = somaValorBarraEvolucaoPrevCustoHome(lista, ctx);
        $('#titulo-detalhe-barra-prev-custo').text(ctx.titulo || 'Registros da barra');
        var textoResumo = lista.length + (lista.length === 1 ? ' registro' : ' registros');
        textoResumo += ' · valor da barra ' + formatarMoedaHome(totalBarra);
        $('#resumo-detalhe-barra-prev-custo').text(textoResumo);
        if (!lista.length) {
            var vazio = 'Nenhum registro compõe esta barra.';
            $corpo.html('<tr><td colspan="11" class="text-center text-muted py-4">' + vazio + '</td></tr>');
            $rodape.empty();
            return;
        }
        var html = '';
        lista.forEach(function(item) {
            html += htmlLinhaEventoPrevCustoHome(item);
        });
        $corpo.html(html);
        $rodape.html(
            '<tr>' +
                '<td colspan="8" style="padding: 8px;">Total dos registros</td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(totalPrevisto) + '</td>' +
                '<td></td>' +
                '<td style="padding: 8px; text-align: right; white-space: nowrap;">' + formatarMoedaHome(totalPago) + '</td>' +
            '</tr>'
        );
    }

    function abrirDetalheBarraEvolucaoPrevCustoHome(ctx) {
        if (!ctx) {
            return;
        }
        detalheBarraEvolucaoPrevCustoHome = ctx;
        pintarDetalheBarraEvolucaoPrevCustoHome(registrosDoContextoBarraHome(ctx));
        $('#modal-detalhe-barra-prev-custo').modal('show');
    }

    function exportarDetalheBarraPrevCustoHome(tipo) {
        var registros = (registrosDetalheBarraPrevCustoHome || []).slice();
        var rotulo = String(
            (detalheBarraEvolucaoPrevCustoHome && detalheBarraEvolucaoPrevCustoHome.titulo)
            || $('#titulo-detalhe-barra-prev-custo').text()
            || ''
        ).trim();
        if (tipo === 'excel') {
            executarExportacaoExcelPrevCustoHome(registros, { rotulo: rotulo });
            return;
        }
        executarExportacaoPdfPrevCustoHome(registros, { rotulo: rotulo });
    }

    function preencherCadastroDetalheBarraHome() {
        var ctx = detalheBarraEvolucaoPrevCustoHome;
        if (!ctx) {
            return;
        }
        var registros = registrosDaBarraEvolucaoPrevCustoHome(
            registrosDoContextoBarraHome(ctx),
            ctx
        );
        var unico = function(campo) {
            var ids = {};
            registros.forEach(function(item) {
                var id = String(item[campo] || '');
                if (id) {
                    ids[id] = true;
                }
            });
            var chaves = Object.keys(ids);
            return chaves.length === 1 ? chaves[0] : '';
        };
        var cc1 = unico('cc1');
        var cc2 = unico('cc2');
        var cc3 = unico('cc3');
        if (!cc1 && ctx.tipo === 'cc3-salarios' && typeof centrosCustoTransportesHome !== 'undefined') {
            var salario = (centrosCustoTransportesHome || []).find(function(item) {
                return Number(item.nivel) === 1 && ehSalarioEvolucaoPrevCustoHome(item.nome_cc);
            });
            cc1 = salario ? String(salario.id) : '';
        }
        if (cc1 && !cc3 && ctx.chaveNome && typeof centrosCustoTransportesHome !== 'undefined') {
            var cc3s = (centrosCustoTransportesHome || []).filter(function(item) {
                return Number(item.nivel) === 3 && (nomeCcNormalizadoEvolucaoPrevCustoHome(item.nome_cc) || '') === String(ctx.chaveNome);
            });
            if (cc3s.length === 1) {
                cc3 = String(cc3s[0].id);
                cc2 = String(cc3s[0].id_pai || '');
            }
        }
        if (cc1) {
            aplicarCascataCcPrevCustoHome({ cc1: cc1, cc2: cc2, cc3: cc3 });
        }
        alternarDataPrevisaoPrevCustoHome();
    }

    function recarregarPainelAposDetalheBarraHome() {
        var ctx = detalheBarraEvolucaoPrevCustoHome;
        invalidarCacheAnoBarrasEvolucaoPrevCustoHome();
        if (!evolucaoMesPrevCustoAbertaHome() || !periodosEvolucaoPrevCustoHome.length) {
            return;
        }
        $.ajax({
            url: routePrevCustoMesHome,
            type: 'GET',
            data: {
                meses: periodosEvolucaoPrevCustoHome.map(function(item) {
                    return valorMesEvolucaoPrevCustoHome(item.ano, item.mes);
                })
            }
        }).done(function(response) {
            if (!evolucaoMesPrevCustoAbertaHome()) {
                return;
            }
            registrosEvolucaoPrevCustoHome = (response && response.dados) ? response.dados : [];
            var mesmoPeriodoSalarios = chavePeriodosEvolucaoPrevCustoHome(periodosSalariosHome) === chavePeriodosEvolucaoPrevCustoHome(periodosEvolucaoPrevCustoHome);
            if (mesmoPeriodoSalarios) {
                registrosSalariosHome = registrosEvolucaoPrevCustoHome;
            }
            $('#evolucao-mes-prev-custo-molduras').html(htmlMoldurasEvolucaoMesPrevCustoHome(registrosEvolucaoPrevCustoHome));
            renderizarGraficosEvolucaoMesPrevCustoHome(registrosEvolucaoPrevCustoHome);
            if (detalheBarraEvolucaoPrevCustoHome === ctx && mesmoPeriodoSalarios) {
                pintarDetalheBarraEvolucaoPrevCustoHome(registrosDoContextoBarraHome(ctx));
            }
            if (!mesmoPeriodoSalarios) {
                carregarGraficoSalariosHome(function() {
                    if (detalheBarraEvolucaoPrevCustoHome === ctx && ehDetalheSalariosHome(ctx)) {
                        pintarDetalheBarraEvolucaoPrevCustoHome(registrosSalariosHome);
                    }
                });
            }
        });
    }

    function concluirAlteracaoEventoPrevCustoHome() {
        if ($('#modal-detalhe-barra-prev-custo').hasClass('show') && detalheBarraEvolucaoPrevCustoHome && evolucaoMesPrevCustoAbertaHome()) {
            recarregarPainelAposDetalheBarraHome();
            return;
        }
        recarregarConsultaAtualPrevCustoHome();
    }

    function criarBarraEvolucaoMesPrevCustoHome(canvas, valores, media, nomeSerie, tema, detalhe) {
        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }
        var cores = temaBarraEvolucaoPrevCustoHome(tema);
        var meses = (detalhe && detalhe.rotulos && detalhe.rotulos.length)
            ? detalhe.rotulos
            : ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
        var linhaMedia = valores.map(function() { return media; });
        return new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: meses,
                datasets: [
                    {
                        type: 'bar',
                        label: nomeSerie,
                        data: valores,
                        backgroundColor: function(context) {
                            var chart = context.chart;
                            var area = chart.chartArea;
                            if (!area) {
                                return cores.borda;
                            }
                            var gradiente = chart.ctx.createLinearGradient(0, area.bottom, 0, area.top);
                            gradiente.addColorStop(0, cores.stops[0]);
                            gradiente.addColorStop(0.5, cores.stops[1]);
                            gradiente.addColorStop(1, cores.stops[2]);
                            return gradiente;
                        },
                        borderColor: cores.borda,
                        borderWidth: 1,
                        borderRadius: 4,
                        maxBarThickness: (detalhe && detalhe.espessura) || 42,
                        order: 3
                    },
                    {
                        type: 'line',
                        label: 'Evolução',
                        data: linhaMedia,
                        borderColor: cores.media,
                        backgroundColor: cores.media,
                        borderWidth: 2,
                        borderDash: [6, 4],
                        pointRadius: 0,
                        tension: 0,
                        order: 1,
                        datalabels: {
                            display: function(ctx) {
                                return ctx.dataIndex === ctx.dataset.data.length - 1;
                            },
                            color: cores.media,
                            anchor: 'center',
                            align: 'right',
                            offset: 8,
                            clamp: false,
                            clip: false,
                            font: { size: 11, weight: '700' },
                            formatter: function() {
                                return formatarMoedaHome(media);
                            }
                        }
                    }
                ]
            },
            options: {
                onHover: function(evt, elements, chart) {
                    var hit = elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt);
                    chart.canvas.style.cursor = hit ? 'pointer' : 'default';
                },
                onClick: function(evt, elements, chart) {
                    if (!detalhe) {
                        return;
                    }
                    var hit = elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt);
                    if (!hit) {
                        return;
                    }
                    var defClique = definicoesGraficoEvolucaoPrevCustoHome[detalhe.chave] || {};
                    var sufixoCampo = detalhe.campo === 'pago' ? ' / Valor pago' : (detalhe.campo === 'previsto' ? ' / Valor previsto' : '');
                    var periodoClique = (detalhe.periodos || [])[hit.index] || null;
                    var anoClique = periodoClique ? periodoClique.ano : detalhe.ano;
                    var mesClique = periodoClique ? periodoClique.mes : (hit.index + 1);
                    if (detalhe.drillCc1) {
                        drillCc1ReceberPagarHome = {
                            ano: parseInt(anoClique, 10) || 0,
                            mes: parseInt(mesClique, 10) || 0,
                            serie: detalhe.serie || 'pagar',
                            campo: detalhe.campo === 'pago' ? 'pago' : 'previsto'
                        };
                        var defDrill = definicoesGraficoEvolucaoPrevCustoHome[detalhe.chave];
                        if (defDrill) {
                            window.setTimeout(function() {
                                if (!drillCc1ReceberPagarHome || !defDrill) {
                                    return;
                                }
                                desenharBarraGraficoEvolucaoPrevCustoHome(
                                    defDrill,
                                    anoVigentePesquisaEvolucaoPrevCustoHome(),
                                    registrosEvolucaoPrevCustoHome
                                );
                            }, 0);
                        }
                        return;
                    }
                    var prefixoSerie = detalhe.serie === 'saldo' ? 'Saldo disponível / ' : '';
                    abrirDetalheBarraEvolucaoPrevCustoHome({
                        tipo: 'mes',
                        ano: anoClique,
                        mes: mesClique,
                        serie: detalhe.serie,
                        chave: detalhe.chave,
                        campo: detalhe.campo || '',
                        titulo: (defClique.tituloPizza || nomeSerie) + ' / ' + prefixoSerie + rotuloMesEvolucaoPrevCustoHome(anoClique, mesClique) + sufixoCampo
                    });
                },
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 22, right: (detalhe && detalhe.paddingRight) || 92 } },
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: {
                        ticks: { color: '#dbe7f3', font: { size: 10 }, maxRotation: 0, autoSkip: false },
                        grid: { color: 'rgba(255,255,255,0.06)' }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#9fb3c8',
                            font: { size: 10 },
                            maxTicksLimit: 5,
                            callback: function(value) {
                                return rotuloBarraEvolucaoPrevCustoHome(value) || '0';
                            }
                        },
                        grid: { color: 'rgba(255,255,255,0.08)' }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                return ctx.dataset.label + ': ' + formatarMoedaHome(ctx.parsed.y);
                            }
                        }
                    },
                    datalabels: {
                        display: function(ctx) {
                            if (ctx.dataset.type === 'line') {
                                return false;
                            }
                            return Math.abs(ctx.dataset.data[ctx.dataIndex] || 0) > 0;
                        },
                        color: cores.label,
                        anchor: 'end',
                        align: 'end',
                        offset: 4,
                        clamp: false,
                        clip: false,
                        font: { size: 10, weight: '700' },
                        formatter: function(value) {
                            return rotuloBarraEvolucaoPrevCustoHome(value);
                        }
                    }
                }
            }
        });
    }

    function ordenarAcumuladoCc3DecrescenteEvolucaoPrevCustoHome(lista) {
        return (Array.isArray(lista) ? lista : []).slice().sort(function(a, b) {
            var diferenca = (parseFloat(b.valor) || 0) - (parseFloat(a.valor) || 0);
            if (diferenca !== 0) {
                return diferenca;
            }
            return String(a.nome || '').localeCompare(String(b.nome || ''), 'pt');
        });
    }

    function criarBarraAcumuladoCc3EvolucaoPrevCustoHome(canvas, lista, opcoes) {
        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }
        opcoes = opcoes || {};
        var nomeSerie = opcoes.nome || 'Valores a receber';
        var borda = opcoes.borda || '#e09400';
        var stops = opcoes.stops || ['#e09400', '#ffd54a', '#fff4b8'];
        var corValor = opcoes.corValor || '#ffc107';
        var corPercentual = opcoes.corPercentual || '#3a2a00';
        lista = ordenarAcumuladoCc3DecrescenteEvolucaoPrevCustoHome(lista);
        var valores = lista.map(function(item) { return item.valor; });
        var percentuais = lista.map(function(item) { return item.percentual; });
        return new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: lista.map(function(item) { return item.nome; }),
                datasets: [{
                    label: nomeSerie,
                    data: valores,
                    backgroundColor: function(context) {
                        var chart = context.chart;
                        var area = chart.chartArea;
                        if (!area) {
                            return borda;
                        }
                        var gradiente = chart.ctx.createLinearGradient(0, area.bottom, 0, area.top);
                        gradiente.addColorStop(0, stops[0]);
                        gradiente.addColorStop(0.5, stops[1]);
                        gradiente.addColorStop(1, stops[2]);
                        return gradiente;
                    },
                    borderColor: borda,
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 72
                }]
            },
            options: {
                onHover: function(evt, elements, chart) {
                    var hit = elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt);
                    chart.canvas.style.cursor = hit ? 'pointer' : 'default';
                },
                onClick: function(evt, elements, chart) {
                    var hit = elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt);
                    var item = hit ? lista[hit.index] : null;
                    if (!item || !opcoes.ano) {
                        return;
                    }
                    var campoCc3 = opcoes.campo === 'pago' ? 'pago' : 'previsto';
                    abrirDetalheBarraEvolucaoPrevCustoHome({
                        tipo: 'cc3-receber',
                        ano: opcoes.ano,
                        id: item.id,
                        campo: campoCc3,
                        titulo: 'Valores a receber / ' + item.nome + (campoCc3 === 'pago' ? ' / Valor pago' : ' / Valor previsto')
                    });
                },
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 28 } },
                scales: {
                    x: {
                        reverse: false,
                        ticks: { color: '#dbe7f3', font: { size: 10 }, maxRotation: 40, minRotation: 0, autoSkip: false },
                        grid: { color: 'rgba(255,255,255,0.06)' }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#9fb3c8',
                            font: { size: 10 },
                            maxTicksLimit: 5,
                            callback: function(value) {
                                return rotuloBarraEvolucaoPrevCustoHome(value) || '0';
                            }
                        },
                        grid: { color: 'rgba(255,255,255,0.08)' }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                var item = lista[ctx.dataIndex];
                                return formatarMoedaHome(item.valor) + ' (' + item.percentual + ')';
                            }
                        }
                    },
                    datalabels: {
                        labels: {
                            valor: {
                                display: function(ctx) {
                                    return Math.abs(ctx.dataset.data[ctx.dataIndex] || 0) > 0;
                                },
                                anchor: 'end',
                                align: 'end',
                                offset: 4,
                                clamp: false,
                                clip: false,
                                color: corValor,
                                font: { size: 10, weight: '700' },
                                formatter: function(value) {
                                    return formatarMoedaHome(value);
                                }
                            },
                            percentual: {
                                display: function(ctx) {
                                    return Math.abs(ctx.dataset.data[ctx.dataIndex] || 0) > 0;
                                },
                                anchor: 'center',
                                align: 'center',
                                clamp: true,
                                color: corPercentual,
                                font: { size: 12, weight: '700' },
                                formatter: function(value, ctx) {
                                    return percentuais[ctx.dataIndex] || '';
                                }
                            }
                        }
                    }
                }
            }
        });
    }

    function desenharAcumuladoCc3ReceberEvolucaoPrevCustoHome(def, ano, registros) {
        var resumo = acumuladoCc3ReceberAnoEvolucaoPrevCustoHome(registros, ano);
        var $card = cartaoGraficoEvolucaoPrevCustoHome(def.chave);
        $card.addClass('modo-barras').removeClass('comparacao-barras');
        destruirComparacaoBarrasPrevCustoHome(def.chave);
        $card.find('.evolucao-mes-grafico-voltar').removeClass('d-none');
        $card.find('.evolucao-mes-grafico-titulo').text('Receita x Custos / Valores a receber / Acumulado por CC3');
        $card.find('.evolucao-mes-grafico-canvas').attr('title', 'Clique na barra para abrir os registros');
        $card.find('.evolucao-mes-grafico-nota').text(
            'Acumulado de valores a receber em ' + textoPeriodoSelecionadoEvolucaoPrevCustoHome() + ' agrupado por CC3. O valor fica no topo da barra e o percentual de participação no total fica no centro.'
        );
        destruirGraficoChaveEvolucaoPrevCustoHome(def.chave);
        if (!resumo.lista.length) {
            $('#' + def.canvas).addClass('d-none');
            $('#' + def.vazio).text('Sem valores a receber neste período.').addClass('visivel');
            $('#' + def.legenda).empty();
            return;
        }
        $('#' + def.vazio).removeClass('visivel').text('Sem valores neste período.');
        $('#' + def.canvas).removeClass('d-none');
        $('#' + def.legenda).html(
            '<div class="evolucao-mes-grafico-linha">' +
                '<span class="nome"><span class="marca" style="background:linear-gradient(180deg, #fff4b8, #e09400);"></span>Valores a receber</span>' +
                '<span class="valor"><strong>' + formatarMoedaHome(resumo.total) + '</strong><span class="evolucao-mes-grafico-percentual">Total do período</span></span>' +
            '</div>'
        );
        var graficoBarra = criarBarraAcumuladoCc3EvolucaoPrevCustoHome(document.getElementById(def.canvas), resumo.lista, {
            ano: ano,
            campo: abaValorEvolucaoPrevCustoHome === 'pago' ? 'pago' : 'previsto'
        });
        graficosEvolucaoMesPrevCustoHome[def.chave] = graficoBarra;
        if (graficoBarra) {
            requestAnimationFrame(function() {
                if (graficosEvolucaoMesPrevCustoHome[def.chave] === graficoBarra) {
                    graficoBarra.resize();
                }
            });
        }
    }

    function ehCc2MeiEvolucaoPrevCustoHome(nome) {
        return nomeCcNormalizadoEvolucaoPrevCustoHome(nome) === 'mei';
    }

    function ehCc2CltEvolucaoPrevCustoHome(nome) {
        return nomeCcNormalizadoEvolucaoPrevCustoHome(nome) === 'clt';
    }

    function ehCc2ExtraEvolucaoPrevCustoHome(nome) {
        return nomeCcNormalizadoEvolucaoPrevCustoHome(nome) === 'extra';
    }

    function acumuladoCc3SalariosMeiCltEvolucaoPrevCustoHome(registros, ano) {
        var mapa = {};
        (Array.isArray(registros) ? registros : []).forEach(function(item) {
            if (String(item.status_pagamento || '') === 'removido') {
                return;
            }
            if (!registroNoPeriodosListaEvolucaoPrevCustoHome(item, periodosSalariosHome)) {
                return;
            }
            if (!ehSalarioEvolucaoPrevCustoHome(item.cc1_nome)) {
                return;
            }
            if (cc2BarraSalariosHome && String(item.cc2 || '') !== String(cc2BarraSalariosHome)) {
                return;
            }
            var valor = valorRegistroEvolucaoPrevCustoHome(item);
            if (!(valor > 0)) {
                return;
            }
            var nome = String(item.cc3_nome || '').trim() || 'Sem CC3';
            var chave = nomeCcNormalizadoEvolucaoPrevCustoHome(nome) || 'sem cc3';
            if (!mapa[chave]) {
                mapa[chave] = {
                    id: chave,
                    nome: nome,
                    mei: 0,
                    clt: 0,
                    extra: 0
                };
            }
            if (ehCc2MeiEvolucaoPrevCustoHome(item.cc2_nome)) {
                mapa[chave].mei += valor;
            } else if (ehCc2CltEvolucaoPrevCustoHome(item.cc2_nome)) {
                mapa[chave].clt += valor;
            } else if (ehCc2ExtraEvolucaoPrevCustoHome(item.cc2_nome)) {
                mapa[chave].extra += valor;
            }
        });
        var lista = Object.keys(mapa).map(function(id) {
            mapa[id].mei = arredondarMoedaEvolucaoPrevCustoHome(mapa[id].mei);
            mapa[id].clt = arredondarMoedaEvolucaoPrevCustoHome(mapa[id].clt);
            mapa[id].extra = arredondarMoedaEvolucaoPrevCustoHome(mapa[id].extra);
            mapa[id].total = arredondarMoedaEvolucaoPrevCustoHome(mapa[id].mei + mapa[id].clt + mapa[id].extra);
            mapa[id].valor = mapa[id].total;
            return mapa[id];
        }).filter(function(item) {
            return item.total !== 0;
        });
        lista = ordenarAcumuladoCc3DecrescenteEvolucaoPrevCustoHome(lista);
        var totalMei = arredondarMoedaEvolucaoPrevCustoHome(lista.reduce(function(soma, item) { return soma + item.mei; }, 0));
        var totalClt = arredondarMoedaEvolucaoPrevCustoHome(lista.reduce(function(soma, item) { return soma + item.clt; }, 0));
        var totalExtra = arredondarMoedaEvolucaoPrevCustoHome(lista.reduce(function(soma, item) { return soma + item.extra; }, 0));
        return {
            lista: lista,
            totalMei: totalMei,
            totalClt: totalClt,
            totalExtra: totalExtra,
            total: arredondarMoedaEvolucaoPrevCustoHome(totalMei + totalClt + totalExtra)
        };
    }

    function criarBarraSalariosCc3MeiCltEvolucaoPrevCustoHome(canvas, lista, ano, campo) {
        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }
        var mei = lista.map(function(item) { return item.mei; });
        var clt = lista.map(function(item) { return item.clt; });
        var extra = lista.map(function(item) { return item.extra; });
        var totais = lista.map(function(item) { return item.total; });
        function gradienteBarra(chart, stops, reserva) {
            var area = chart.chartArea;
            if (!area) {
                return reserva;
            }
            var gradiente = chart.ctx.createLinearGradient(0, area.bottom, 0, area.top);
            gradiente.addColorStop(0, stops[0]);
            gradiente.addColorStop(0.5, stops[1]);
            gradiente.addColorStop(1, stops[2]);
            return gradiente;
        }
        function rotuloValorSegmento(prefixo) {
            return function(value) {
                if (!(Math.abs(value) > 0)) {
                    return '';
                }
                return prefixo + '\n' + formatarMoedaHome(value);
            };
        }
        return new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: lista.map(function(item) { return item.nome; }),
                datasets: [
                    {
                        label: 'CLT',
                        data: clt,
                        stack: 'salario',
                        backgroundColor: function(context) {
                            return gradienteBarra(context.chart, ['#0d47a1', '#4da3ff', '#d6ecff'], '#1565c0');
                        },
                        borderColor: '#0d47a1',
                        borderWidth: 1,
                        maxBarThickness: 72,
                        datalabels: {
                            labels: {
                                valor: {
                                    display: function(ctx) {
                                        return Math.abs(ctx.dataset.data[ctx.dataIndex] || 0) > 0;
                                    },
                                    anchor: 'center',
                                    align: 'center',
                                    color: '#ffffff',
                                    font: { size: 10, weight: '700' },
                                    formatter: rotuloValorSegmento('CLT')
                                },
                                total: {
                                    display: function(ctx) {
                                        return !(Math.abs(mei[ctx.dataIndex] || 0) > 0) && !(Math.abs(extra[ctx.dataIndex] || 0) > 0) && Math.abs(clt[ctx.dataIndex] || 0) > 0;
                                    },
                                    anchor: 'end',
                                    align: 'end',
                                    offset: 4,
                                    clamp: false,
                                    clip: false,
                                    color: '#ffffff',
                                    font: { size: 11, weight: '700' },
                                    formatter: function(value, ctx) {
                                        return formatarMoedaHome(totais[ctx.dataIndex]);
                                    }
                                }
                            }
                        }
                    },
                    {
                        label: 'MEI',
                        data: mei,
                        stack: 'salario',
                        backgroundColor: function(context) {
                            return gradienteBarra(context.chart, ['#e09400', '#ffd54a', '#fff4b8'], '#e09400');
                        },
                        borderColor: '#e09400',
                        borderWidth: 1,
                        maxBarThickness: 72,
                        datalabels: {
                            labels: {
                                valor: {
                                    display: function(ctx) {
                                        return Math.abs(ctx.dataset.data[ctx.dataIndex] || 0) > 0;
                                    },
                                    anchor: 'center',
                                    align: 'center',
                                    color: '#3a2a00',
                                    font: { size: 10, weight: '700' },
                                    formatter: rotuloValorSegmento('MEI')
                                },
                                total: {
                                    display: function(ctx) {
                                        return !(Math.abs(extra[ctx.dataIndex] || 0) > 0) && Math.abs(mei[ctx.dataIndex] || 0) > 0;
                                    },
                                    anchor: 'end',
                                    align: 'end',
                                    offset: 4,
                                    clamp: false,
                                    clip: false,
                                    color: '#ffffff',
                                    font: { size: 11, weight: '700' },
                                    formatter: function(value, ctx) {
                                        return formatarMoedaHome(totais[ctx.dataIndex]);
                                    }
                                }
                            }
                        }
                    },
                    {
                        label: 'EXTRA',
                        data: extra,
                        stack: 'salario',
                        backgroundColor: function(context) {
                            return gradienteBarra(context.chart, ['#ff8a3d', '#ffb074', '#ffe0c2'], '#ff8a3d');
                        },
                        borderColor: '#ff8a3d',
                        borderWidth: 1,
                        maxBarThickness: 72,
                        datalabels: {
                            labels: {
                                valor: {
                                    display: function(ctx) {
                                        return Math.abs(ctx.dataset.data[ctx.dataIndex] || 0) > 0;
                                    },
                                    anchor: 'center',
                                    align: 'center',
                                    color: '#4a2a00',
                                    font: { size: 10, weight: '700' },
                                    formatter: rotuloValorSegmento('EXTRA')
                                },
                                total: {
                                    display: function(ctx) {
                                        return Math.abs(extra[ctx.dataIndex] || 0) > 0;
                                    },
                                    anchor: 'end',
                                    align: 'end',
                                    offset: 4,
                                    clamp: false,
                                    clip: false,
                                    color: '#ffffff',
                                    font: { size: 11, weight: '700' },
                                    formatter: function(value, ctx) {
                                        return formatarMoedaHome(totais[ctx.dataIndex]);
                                    }
                                }
                            }
                        }
                    }
                ]
            },
            options: {
                onHover: function(evt, elements, chart) {
                    var hit = elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt);
                    chart.canvas.style.cursor = hit ? 'pointer' : 'default';
                },
                onClick: function(evt, elements, chart) {
                    var hit = elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt);
                    var item = hit ? lista[hit.index] : null;
                    if (!item) {
                        return;
                    }
                    var nomeCc2Salario = nomeCc2BarraSalariosHome(registrosEvolucaoPrevCustoHome);
                    var campoSalario = campo === 'pago' ? 'pago' : 'previsto';
                    abrirDetalheBarraEvolucaoPrevCustoHome({
                        tipo: 'cc3-salarios',
                        ano: ano,
                        chaveNome: item.id,
                        campo: campoSalario,
                        titulo: 'Salarios x Receita / ' + (nomeCc2Salario ? nomeCc2Salario + ' / ' : '') + item.nome + (campoSalario === 'pago' ? ' / Valor pago' : ' / Valor previsto')
                    });
                },
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 28 } },
                scales: {
                    x: {
                        stacked: true,
                        reverse: false,
                        ticks: { color: '#dbe7f3', font: { size: 10 }, maxRotation: 40, minRotation: 0, autoSkip: false },
                        grid: { color: 'rgba(255,255,255,0.06)' }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: {
                            color: '#9fb3c8',
                            font: { size: 10 },
                            maxTicksLimit: 5,
                            callback: function(value) {
                                return rotuloBarraEvolucaoPrevCustoHome(value) || '0';
                            }
                        },
                        grid: { color: 'rgba(255,255,255,0.08)' }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                var item = lista[ctx.dataIndex];
                                if (ctx.dataset.label === 'MEI') {
                                    return 'MEI: ' + formatarMoedaHome(item.mei);
                                }
                                if (ctx.dataset.label === 'EXTRA') {
                                    return 'EXTRA: ' + formatarMoedaHome(item.extra);
                                }
                                return 'CLT: ' + formatarMoedaHome(item.clt);
                            },
                            footer: function(itens) {
                                if (!itens.length) {
                                    return '';
                                }
                                return 'Total: ' + formatarMoedaHome(lista[itens[0].dataIndex].total);
                            }
                        }
                    }
                }
            }
        });
    }

    function desenharAcumuladoCc3SalariosEvolucaoPrevCustoHome(def, ano, registros) {
        var resumo = acumuladoCc3SalariosMeiCltEvolucaoPrevCustoHome(registros, ano);
        var $card = cartaoGraficoEvolucaoPrevCustoHome(def.chave);
        $card.addClass('modo-barras').removeClass('comparacao-barras');
        destruirComparacaoBarrasPrevCustoHome(def.chave);
        $card.find('.evolucao-mes-grafico-voltar').removeClass('d-none');
        var nomeCc2SalariosCc3 = nomeCc2BarraSalariosHome(registros);
        $card.find('.evolucao-mes-grafico-titulo').text(
            'Salarios x Receita / Salários' + (nomeCc2SalariosCc3 ? ' / ' + nomeCc2SalariosCc3 : '') + ' / Por CC3'
        );
        $card.find('.evolucao-mes-grafico-canvas').attr('title', 'Clique na barra para abrir os registros');
        $card.find('.evolucao-mes-grafico-nota').text(
            'Centros com o mesmo nome entram na mesma barra de ' + textoPeriodosListaEvolucaoPrevCustoHome(periodosSalariosHome) + '. CLT fica em azul na base, MEI em amarelo acima dele e EXTRA em laranja claro na parte de cima. No topo está a soma dos três.'
        );
        destruirGraficoChaveEvolucaoPrevCustoHome(def.chave);
        if (!resumo.lista.length) {
            $('#' + def.canvas).addClass('d-none');
            $('#' + def.vazio).text('Sem salários neste período.').addClass('visivel');
            $('#' + def.legenda).empty();
            return;
        }
        $('#' + def.vazio).removeClass('visivel').text('Sem valores neste período.');
        $('#' + def.canvas).removeClass('d-none');
        $('#' + def.legenda).html(
            '<div class="evolucao-mes-grafico-linha">' +
                '<span class="nome"><span class="marca" style="background:linear-gradient(180deg, #d6ecff, #0d47a1);"></span>CLT</span>' +
                '<span class="valor"><strong>' + formatarMoedaHome(resumo.totalClt) + '</strong><span class="evolucao-mes-grafico-percentual">Base da barra</span></span>' +
            '</div>' +
            '<div class="evolucao-mes-grafico-linha">' +
                '<span class="nome"><span class="marca" style="background:linear-gradient(180deg, #fff4b8, #e09400);"></span>MEI</span>' +
                '<span class="valor"><strong>' + formatarMoedaHome(resumo.totalMei) + '</strong><span class="evolucao-mes-grafico-percentual">Acima do CLT</span></span>' +
            '</div>' +
            '<div class="evolucao-mes-grafico-linha">' +
                '<span class="nome"><span class="marca" style="background:linear-gradient(180deg, #ffe0c2, #ff8a3d);"></span>EXTRA</span>' +
                '<span class="valor"><strong>' + formatarMoedaHome(resumo.totalExtra) + '</strong><span class="evolucao-mes-grafico-percentual">Parte superior</span></span>' +
            '</div>' +
            '<div class="evolucao-mes-grafico-linha">' +
                '<span class="nome"><span class="marca" style="background:#ffffff;"></span>Soma</span>' +
                '<span class="valor"><strong>' + formatarMoedaHome(resumo.total) + '</strong><span class="evolucao-mes-grafico-percentual">Topo da barra</span></span>' +
            '</div>'
        );
        var graficoBarra = criarBarraSalariosCc3MeiCltEvolucaoPrevCustoHome(
            document.getElementById(def.canvas),
            resumo.lista,
            ano,
            abaValorEvolucaoPrevCustoHome === 'pago' ? 'pago' : 'previsto'
        );
        graficosEvolucaoMesPrevCustoHome[def.chave] = graficoBarra;
        if (graficoBarra) {
            requestAnimationFrame(function() {
                if (graficosEvolucaoMesPrevCustoHome[def.chave] === graficoBarra) {
                    graficoBarra.resize();
                }
            });
        }
    }

    function textoVoltarReceberPagarHome(paraMeses) {
        cartaoGraficoEvolucaoPrevCustoHome('receberPagar')
            .find('.evolucao-mes-grafico-voltar')
            .text(paraMeses ? 'Voltar aos meses' : 'Voltar à pizza');
    }

    function chaveCc1MesReceberPagarHome(item) {
        var id = item && item.cc1 ? String(item.cc1) : '';
        var nome = String((item && item.cc1_nome) || '').trim() || 'Sem CC1';
        if (id) {
            return { id: id, chaveNome: '', nome: nome };
        }
        return {
            id: '',
            chaveNome: nomeCcNormalizadoEvolucaoPrevCustoHome(nome) || 'sem cc1',
            nome: nome
        };
    }

    function registroCombinaCc1MesHome(item, ctx) {
        var info = chaveCc1MesReceberPagarHome(item);
        if (ctx && ctx.id) {
            return info.id === String(ctx.id);
        }
        return info.chaveNome === String((ctx && ctx.chaveNome) || '');
    }

    function valorCc1MesReceberPagarHome(item, serie) {
        if (serie === 'saldo') {
            return valorSerieEvolucaoPrevCustoHome(item, 'receber') - valorSerieEvolucaoPrevCustoHome(item, 'pagar');
        }
        return valorSerieEvolucaoPrevCustoHome(item, serie || 'pagar');
    }

    function drillCc1ReceberPagarAplicavelHome() {
        var drill = drillCc1ReceberPagarHome;
        if (!drill || drill.serie !== serieBarraReceberPagarHome) {
            return false;
        }
        if (serieBarraReceberPagarHome === 'receber' && visaoBarraReceberHome === 'cc3') {
            return false;
        }
        return periodosEvolucaoPrevCustoHome.some(function(item) {
            return item.ano === drill.ano && item.mes === drill.mes;
        });
    }

    function listaCc1MesReceberPagarHome(registros, drill) {
        return comCampoForcadoEvolucaoPrevCustoHome(drill.campo, function() {
            var mapa = {};
            (Array.isArray(registros) ? registros : []).forEach(function(item) {
                var data = anoMesRegistroEvolucaoPrevCustoHome(item);
                if (data.ano !== drill.ano || data.mes !== drill.mes) {
                    return;
                }
                var valor = valorCc1MesReceberPagarHome(item, drill.serie);
                if (valor === 0) {
                    return;
                }
                var info = chaveCc1MesReceberPagarHome(item);
                var chave = info.id ? 'id:' + info.id : 'nome:' + info.chaveNome;
                if (!mapa[chave]) {
                    mapa[chave] = { id: info.id, chaveNome: info.chaveNome, nome: info.nome, valor: 0 };
                } else if (mapa[chave].nome === 'Sem CC1' && info.nome !== 'Sem CC1') {
                    mapa[chave].nome = info.nome;
                }
                mapa[chave].valor += valor;
            });
            var lista = Object.keys(mapa).map(function(chave) {
                mapa[chave].valor = arredondarMoedaEvolucaoPrevCustoHome(mapa[chave].valor);
                return mapa[chave];
            }).filter(function(item) {
                return item.valor !== 0;
            }).sort(function(a, b) {
                return (b.valor - a.valor) || a.nome.localeCompare(b.nome, 'pt-BR');
            });
            var total = arredondarMoedaEvolucaoPrevCustoHome(lista.reduce(function(acumulado, item) {
                return acumulado + item.valor;
            }, 0));
            return { lista: lista, total: total };
        });
    }

    function criarBarraCc1MesPrevCustoHome(canvas, itens, opcoes) {
        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }
        opcoes = opcoes || {};
        var cores = temaBarraEvolucaoPrevCustoHome(opcoes.tema || 'pagar');
        return new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: itens.map(function(item) { return item.nome; }),
                datasets: [{
                    data: itens.map(function(item) { return item.valor; }),
                    backgroundColor: function(context) {
                        var area = context.chart.chartArea;
                        if (!area) {
                            return cores.borda;
                        }
                        var gradiente = context.chart.ctx.createLinearGradient(0, area.bottom, 0, area.top);
                        gradiente.addColorStop(0, cores.stops[0]);
                        gradiente.addColorStop(0.55, cores.stops[1]);
                        gradiente.addColorStop(1, cores.stops[2]);
                        return gradiente;
                    },
                    borderColor: cores.borda,
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 48
                }]
            },
            options: {
                onHover: function(evt, elements, chart) {
                    var hit = elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt);
                    chart.canvas.style.cursor = hit ? 'pointer' : 'default';
                },
                onClick: function(evt, elements, chart) {
                    var hit = elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt);
                    var item = hit ? itens[hit.index] : null;
                    if (!item || typeof opcoes.aoClicar !== 'function') {
                        return;
                    }
                    opcoes.aoClicar(item);
                },
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 22, bottom: 8 } },
                scales: {
                    x: {
                        ticks: { color: '#dbe7f3', font: { size: 10 }, maxRotation: 40, minRotation: 0, autoSkip: false },
                        grid: { color: 'rgba(255,255,255,0.06)' }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#9fb3c8',
                            font: { size: 10 },
                            maxTicksLimit: 5,
                            callback: function(value) {
                                return rotuloBarraEvolucaoPrevCustoHome(value) || '0';
                            }
                        },
                        grid: { color: 'rgba(255,255,255,0.08)' }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                var item = itens[ctx.dataIndex];
                                return formatarMoedaHome(item ? item.valor : 0);
                            }
                        }
                    },
                    datalabels: {
                        display: function(ctx) {
                            return Math.abs(ctx.dataset.data[ctx.dataIndex] || 0) > 0;
                        },
                        anchor: 'end',
                        align: 'end',
                        offset: 2,
                        clamp: false,
                        clip: false,
                        color: cores.label,
                        font: { size: 10, weight: '700' },
                        formatter: function(value) {
                            return formatarMoedaHome(value);
                        }
                    }
                }
            }
        });
    }

    function desenharBarrasCc1MesReceberPagarHome(def, registros) {
        var drill = drillCc1ReceberPagarHome;
        var apresentacao = apresentacaoBarraEvolucaoPrevCustoHome(def);
        var resumo = listaCc1MesReceberPagarHome(registros, drill);
        var sufixoCampo = drill.campo === 'pago' ? 'Valor pago' : 'Valor previsto';
        var titulo = 'Receita x Custos / ' + apresentacao.nomeSerie + ' / ' +
            rotuloMesEvolucaoPrevCustoHome(drill.ano, drill.mes) + ' / Por CC1 / ' + sufixoCampo;
        var $card = cartaoGraficoEvolucaoPrevCustoHome(def.chave);
        $card.addClass('modo-barras').removeClass('comparacao-barras');
        destruirComparacaoBarrasPrevCustoHome(def.chave);
        textoVoltarReceberPagarHome(true);
        $card.find('.evolucao-mes-grafico-voltar').removeClass('d-none');
        $card.find('.evolucao-mes-grafico-titulo').text(titulo);
        $card.find('.evolucao-mes-grafico-canvas').attr('title', 'Clique na barra para abrir os registros');
        $card.find('.evolucao-mes-grafico-nota').text(
            'Barras de ' + rotuloMesEvolucaoPrevCustoHome(drill.ano, drill.mes) +
            ' agrupadas por CC1. O clique na barra abre os registros que compõem aquele valor.'
        );
        destruirGraficoChaveEvolucaoPrevCustoHome(def.chave);
        if (!resumo.lista.length) {
            $('#' + def.canvas).addClass('d-none');
            $('#' + def.vazio).text('Sem valores neste mês.').addClass('visivel');
            $('#' + def.legenda).empty();
            return;
        }
        $('#' + def.vazio).removeClass('visivel').text('Sem valores neste período.');
        $('#' + def.canvas).removeClass('d-none');
        var nomeLegenda = $('<div>').text(apresentacao.nomeSerie).html();
        $('#' + def.legenda).html(
            '<div class="evolucao-mes-grafico-linha">' +
                '<span class="nome"><span class="marca" style="background:' + temaBarraEvolucaoPrevCustoHome(apresentacao.tema).barra + ';"></span>' +
                nomeLegenda + '</span>' +
                '<span class="valor"><strong>' + formatarMoedaHome(resumo.total) + '</strong><span class="evolucao-mes-grafico-percentual">Total do mês</span></span>' +
            '</div>'
        );
        var graficoBarra = criarBarraCc1MesPrevCustoHome(document.getElementById(def.canvas), resumo.lista, {
            tema: apresentacao.tema,
            aoClicar: function(item) {
                abrirDetalheBarraEvolucaoPrevCustoHome({
                    tipo: 'cc1-mes',
                    ano: drill.ano,
                    mes: drill.mes,
                    serie: drill.serie,
                    chave: 'receberPagar',
                    campo: drill.campo,
                    id: item.id,
                    chaveNome: item.chaveNome,
                    titulo: 'Receita x Custos / ' + apresentacao.nomeSerie + ' / ' +
                        rotuloMesEvolucaoPrevCustoHome(drill.ano, drill.mes) + ' / ' + item.nome + ' / ' + sufixoCampo
                });
            }
        });
        graficosEvolucaoMesPrevCustoHome[def.chave] = graficoBarra;
        if (graficoBarra) {
            requestAnimationFrame(function() {
                if (graficosEvolucaoMesPrevCustoHome[def.chave] === graficoBarra) {
                    graficoBarra.resize();
                }
            });
        }
    }

    function desenharBarraGraficoEvolucaoPrevCustoHome(def, ano, registros) {
        if (def.chave === 'receberPagar') {
            sincronizarCc3BarraReceberHome(registros);
            if (serieBarraReceberPagarHome === 'receber' && visaoBarraReceberHome === 'cc3') {
                drillCc1ReceberPagarHome = null;
                textoVoltarReceberPagarHome(false);
                desenharAcumuladoCc3ReceberEvolucaoPrevCustoHome(def, ano, registros);
                return;
            }
            if (drillCc1ReceberPagarHome && !drillCc1ReceberPagarAplicavelHome()) {
                drillCc1ReceberPagarHome = null;
            }
            if (drillCc1ReceberPagarAplicavelHome()) {
                desenharBarrasCc1MesReceberPagarHome(def, registros);
                return;
            }
        }
        if (def.chave === 'salarios') {
            sincronizarCc3BarraSalariosHome(registros);
            if (visaoBarraSalariosHome === 'cc3') {
                desenharAcumuladoCc3SalariosEvolucaoPrevCustoHome(def, ano, registros);
                return;
            }
        }
        if (def.chave === 'mecanica') {
            desenharBarrasCc2ServicosPrevCustoHome(def, registros);
            return;
        }
        if (def.chave === 'tributos' || def.chave === 'combustivel' || def.chave === 'indenizados') {
            sincronizarFiltroCcBarraEvolucaoPrevCustoHome(def.chave, registros);
        }
        var apresentacao = apresentacaoBarraEvolucaoPrevCustoHome(def);
        var periodosBarra = def.chave === 'salarios' ? periodosSalariosHome : periodosEvolucaoPrevCustoHome;
        desenharComparacaoBarrasPrevCustoHome(def, ano, registros, apresentacao, periodosBarra);
    }

    function mapaCc2ServicosPrevCustoHome(registros, campo) {
        return comCampoForcadoEvolucaoPrevCustoHome(campo, function() {
            var mapa = {};
            (Array.isArray(registros) ? registros : []).forEach(function(item) {
                if (String(item.status_pagamento || '') === 'removido') {
                    return;
                }
                if (!registroNoPeriodoSelecionadoEvolucaoPrevCustoHome(item)) {
                    return;
                }
                if (!ehServicoEvolucaoPrevCustoHome(item.cc1_nome)) {
                    return;
                }
                var valor = valorRegistroEvolucaoPrevCustoHome(item);
                if (!(valor > 0)) {
                    return;
                }
                var nome = String(item.cc2_nome || '').trim() || 'Sem CC2';
                var chave = nomeCcNormalizadoEvolucaoPrevCustoHome(nome) || 'sem cc2';
                if (!mapa[chave]) {
                    mapa[chave] = { chave: chave, nome: nome, valor: 0 };
                }
                mapa[chave].valor += valor;
            });
            Object.keys(mapa).forEach(function(chave) {
                mapa[chave].valor = arredondarMoedaEvolucaoPrevCustoHome(mapa[chave].valor);
            });
            return mapa;
        });
    }

    function criarBarraCc2ServicosPrevCustoHome(canvas, itens, campo) {
        if (!canvas || typeof Chart === 'undefined') {
            return null;
        }
        var cores = temaBarraEvolucaoPrevCustoHome('pagar');
        return new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: itens.map(function(item) { return item.nome; }),
                datasets: [{
                    data: itens.map(function(item) { return item.valor; }),
                    backgroundColor: function(context) {
                        var area = context.chart.chartArea;
                        if (!area) {
                            return cores.borda;
                        }
                        var gradiente = context.chart.ctx.createLinearGradient(0, area.bottom, 0, area.top);
                        gradiente.addColorStop(0, cores.stops[0]);
                        gradiente.addColorStop(0.55, cores.stops[1]);
                        gradiente.addColorStop(1, cores.stops[2]);
                        return gradiente;
                    },
                    borderColor: cores.borda,
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 48
                }]
            },
            options: {
                onHover: function(evt, elements, chart) {
                    var hit = elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt);
                    chart.canvas.style.cursor = hit ? 'pointer' : 'default';
                },
                onClick: function(evt, elements, chart) {
                    var hit = elementoBarraClicadoEvolucaoPrevCustoHome(chart, evt);
                    var item = hit ? itens[hit.index] : null;
                    if (!item) {
                        return;
                    }
                    abrirDetalheBarraEvolucaoPrevCustoHome({
                        tipo: 'cc2-servicos',
                        serie: 'mecanica',
                        chave: 'mecanica',
                        campo: campo,
                        chaveNome: item.chave,
                        titulo: 'Serviços x Receita / ' + item.nome + (campo === 'pago' ? ' / Realizado' : ' / Previsto')
                    });
                },
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 22 } },
                scales: {
                    x: {
                        ticks: { color: '#dbe7f3', font: { size: 10 }, maxRotation: 40, minRotation: 0, autoSkip: false },
                        grid: { color: 'rgba(255,255,255,0.06)' }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#9fb3c8',
                            font: { size: 10 },
                            maxTicksLimit: 5,
                            callback: function(value) {
                                return rotuloBarraEvolucaoPrevCustoHome(value) || '0';
                            }
                        },
                        grid: { color: 'rgba(255,255,255,0.08)' }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                var item = itens[ctx.dataIndex];
                                return formatarMoedaHome(item ? item.valor : 0);
                            }
                        }
                    },
                    datalabels: {
                        display: function(ctx) {
                            return Math.abs(ctx.dataset.data[ctx.dataIndex] || 0) > 0;
                        },
                        anchor: 'end',
                        align: 'end',
                        offset: 2,
                        clamp: false,
                        clip: false,
                        color: '#ffffff',
                        font: { size: 10, weight: '700' },
                        formatter: function(value) {
                            return formatarMoedaHome(value);
                        }
                    }
                }
            }
        });
    }

    function desenharBarrasCc2ServicosPrevCustoHome(def, registros) {
        var mapaPrevisto = mapaCc2ServicosPrevCustoHome(registros, 'previsto');
        var mapaPago = mapaCc2ServicosPrevCustoHome(registros, 'pago');
        var nomes = {};
        Object.keys(mapaPrevisto).forEach(function(chave) {
            nomes[chave] = mapaPrevisto[chave].nome;
        });
        Object.keys(mapaPago).forEach(function(chave) {
            nomes[chave] = nomes[chave] || mapaPago[chave].nome;
        });
        var lista = Object.keys(nomes).map(function(chave) {
            return {
                chave: chave,
                nome: nomes[chave],
                previsto: mapaPrevisto[chave] ? mapaPrevisto[chave].valor : 0,
                pago: mapaPago[chave] ? mapaPago[chave].valor : 0
            };
        }).sort(function(a, b) {
            return (b.previsto - a.previsto) || (b.pago - a.pago) || a.nome.localeCompare(b.nome, 'pt-BR');
        });
        var totalPrevisto = arredondarMoedaEvolucaoPrevCustoHome(lista.reduce(function(soma, item) {
            return soma + item.previsto;
        }, 0));
        var totalPago = arredondarMoedaEvolucaoPrevCustoHome(lista.reduce(function(soma, item) {
            return soma + item.pago;
        }, 0));
        var $card = cartaoGraficoEvolucaoPrevCustoHome(def.chave);
        $card.find('.evolucao-mes-grafico-voltar').removeClass('d-none');
        $card.find('.evolucao-mes-grafico-titulo').text('Serviços x Receita / Por CC2');
        if (!lista.length) {
            $card.addClass('modo-barras').removeClass('comparacao-barras');
            destruirGraficoChaveEvolucaoPrevCustoHome(def.chave);
            $('#' + def.canvas).addClass('d-none');
            $('#' + def.vazio).text('Sem serviços neste período.').addClass('visivel');
            $('#' + def.legenda).empty();
            $card.find('.evolucao-mes-grafico-nota').text('Nenhum registro com CC1 Serviços no período selecionado.');
            return;
        }
        garantirComparacaoBarrasPrevCustoHome(def.chave);
        $card.addClass('modo-barras comparacao-barras');
        $card.find('.evolucao-mes-grafico-nota').text(
            'Barras agrupadas por CC2 dos registros com CC1 Serviços. À esquerda, o previsto. À direita, o realizado.'
        );
        $('#' + def.vazio).removeClass('visivel');
        $('#' + def.legenda).empty();
        destruirGraficoChaveEvolucaoPrevCustoHome(def.chave);
        var resumo = htmlResumoComparacaoPrevCustoHome(totalPrevisto, totalPago);
        $('#resumo-comparacao-' + def.chave).removeClass('assertiva diferente').addClass(resumo.classe).html(resumo.html);
        var par = {
            previsto: criarBarraCc2ServicosPrevCustoHome(
                document.getElementById('grafico-comparacao-' + def.chave + '-previsto'),
                lista.map(function(item) { return { chave: item.chave, nome: item.nome, valor: item.previsto }; }),
                'previsto'
            ),
            pago: criarBarraCc2ServicosPrevCustoHome(
                document.getElementById('grafico-comparacao-' + def.chave + '-pago'),
                lista.map(function(item) { return { chave: item.chave, nome: item.nome, valor: item.pago }; }),
                'pago'
            )
        };
        graficosComparacaoPrevCustoHome[def.chave] = par;
        requestAnimationFrame(function() {
            ['previsto', 'pago'].forEach(function(campo) {
                var grafico = graficosComparacaoPrevCustoHome[def.chave] && graficosComparacaoPrevCustoHome[def.chave][campo];
                if (grafico) {
                    grafico.resize();
                }
            });
        });
    }

    function garantirComparacaoBarrasPrevCustoHome(chave) {
        var $card = cartaoGraficoEvolucaoPrevCustoHome(chave);
        if ($card.find('.evolucao-mes-comparacao').length) {
            return;
        }
        var htmlComparacao = (
            '<div class="evolucao-mes-comparacao">' +
                '<div class="evolucao-mes-par-coluna">' +
                    '<div class="evolucao-mes-par-titulo">Valor previsto</div>' +
                    '<div class="evolucao-mes-grafico-canvas"><canvas id="grafico-comparacao-' + chave + '-previsto"></canvas></div>' +
                '</div>' +
                '<div class="evolucao-mes-par-resumo" id="resumo-comparacao-' + chave + '" role="button" tabindex="0" title="Clique para ampliar a análise"></div>' +
                '<div class="evolucao-mes-par-coluna">' +
                    '<div class="evolucao-mes-par-titulo">Valor pago</div>' +
                    '<div class="evolucao-mes-grafico-canvas"><canvas id="grafico-comparacao-' + chave + '-pago"></canvas></div>' +
                '</div>' +
            '</div>'
        );
        var $nota = $card.children('.evolucao-mes-grafico-nota').first();
        if ($nota.length) {
            $nota.before(htmlComparacao);
        } else {
            $card.append(htmlComparacao);
        }
    }

    function textoAnalisePrevisaoPrevCustoHome(previsto, pago) {
        var diferenca = arredondarMoedaEvolucaoPrevCustoHome(pago - previsto);
        if (Math.abs(diferenca) < 0.01) {
            if (!(previsto > 0) && !(pago > 0)) {
                return { assertiva: true, texto: 'Sem valores neste período.', diferenca: 0, percentual: '' };
            }
            return { assertiva: true, texto: 'Previsão assertiva. O valor pago ficou igual ao previsto.', diferenca: 0, percentual: '0%' };
        }
        var percentual = previsto > 0
            ? (Math.round((Math.abs(diferenca) / previsto) * 1000) / 10).toFixed(1).replace('.', ',') + '%'
            : '';
        var sentido = diferenca > 0 ? 'Pago acima da previsão' : 'Pago abaixo da previsão';
        return {
            assertiva: false,
            texto: sentido + (percentual ? ' em ' + percentual + '.' : '.') + ' A previsão ficou diferente do realizado.',
            diferenca: diferenca,
            percentual: percentual
        };
    }

    function textoMoedaComSinalPrevCustoHome(valor) {
        var absoluto = formatarMoedaHome(Math.abs(valor));
        if (valor > 0) {
            return '+' + absoluto;
        }
        if (valor < 0) {
            return '-' + absoluto;
        }
        return absoluto;
    }

    function htmlResumoComparacaoPrevCustoHome(previsto, pago) {
        var analise = textoAnalisePrevisaoPrevCustoHome(previsto, pago);
        var semValor = !(previsto > 0) && !(pago > 0);
        return {
            classe: semValor ? '' : (analise.assertiva ? 'assertiva' : 'diferente'),
            html: '<span>Previsto</span><strong>' + formatarMoedaHome(previsto) + '</strong>' +
                '<span>Realizado</span><strong>' + formatarMoedaHome(pago) + '</strong>' +
                '<span>Diferença</span><strong>' + textoMoedaComSinalPrevCustoHome(analise.diferenca) + '</strong>' +
                '<p class="analise">' + analise.texto + '</p>'
        };
    }

    function desenharComparacaoBarrasPrevCustoHome(def, ano, registros, apresentacao, periodosBarra) {
        var somaPrevisto = comCampoForcadoEvolucaoPrevCustoHome('previsto', function() {
            return somasPeriodoEvolucaoPrevCustoHome(registros, apresentacao.serie, periodosBarra);
        });
        var somaPago = comCampoForcadoEvolucaoPrevCustoHome('pago', function() {
            return somasPeriodoEvolucaoPrevCustoHome(registros, apresentacao.serie, periodosBarra);
        });
        var totalPrevisto = arredondarMoedaEvolucaoPrevCustoHome(somaPrevisto.valores.reduce(function(soma, valor) {
            return soma + valor;
        }, 0));
        var totalPago = arredondarMoedaEvolucaoPrevCustoHome(somaPago.valores.reduce(function(soma, valor) {
            return soma + valor;
        }, 0));
        var $card = cartaoGraficoEvolucaoPrevCustoHome(def.chave);
        garantirComparacaoBarrasPrevCustoHome(def.chave);
        $card.addClass('modo-barras comparacao-barras');
        $card.find('.evolucao-mes-grafico-voltar').removeClass('d-none');
        $card.find('.evolucao-mes-grafico-titulo').text(tituloBarraEvolucaoPrevCustoHome(def, apresentacao.nomeSerie));
        var notaComparacao = 'À esquerda, a soma do valor previsto. À direita, a soma do valor pago. No centro, a comparação mostra se a previsão ficou assertiva ou se houve diferença. O clique na barra abre só os registros que compõem aquele valor.';
        if (def.chave === 'receberPagar') {
            textoVoltarReceberPagarHome(false);
            notaComparacao = 'À esquerda, a soma do valor previsto. À direita, a soma do valor pago. No centro, a comparação mostra se a previsão ficou assertiva ou se houve diferença. O clique na barra abre o detalhe por CC1.';
        }
        $card.find('.evolucao-mes-grafico-nota').text(notaComparacao);
        $('#' + def.vazio).removeClass('visivel');
        $('#' + def.legenda).empty();
        destruirGraficoChaveEvolucaoPrevCustoHome(def.chave);
        var resumo = htmlResumoComparacaoPrevCustoHome(totalPrevisto, totalPago);
        var $resumo = $('#resumo-comparacao-' + def.chave);
        $resumo.removeClass('assertiva diferente').addClass(resumo.classe).html(resumo.html).attr('title', 'Clique para ampliar a análise');
        var detalheBase = {
            chave: def.chave,
            ano: ano,
            serie: apresentacao.serie,
            rotulos: somaPrevisto.rotulos,
            periodos: somaPrevisto.periodos,
            espessura: 28,
            paddingRight: 36,
            drillCc1: def.chave === 'receberPagar'
        };
        var par = {};
        [
            { campo: 'previsto', soma: somaPrevisto, rotulo: 'Valor previsto' },
            { campo: 'pago', soma: somaPago, rotulo: 'Valor pago' }
        ].forEach(function(item) {
            var canvas = document.getElementById('grafico-comparacao-' + def.chave + '-' + item.campo);
            var media = mediaMesesComResultadoEvolucaoPrevCustoHome(item.soma.valores);
            par[item.campo] = criarBarraEvolucaoMesPrevCustoHome(
                canvas,
                item.soma.valores,
                media,
                item.rotulo,
                apresentacao.tema,
                $.extend({}, detalheBase, { campo: item.campo, rotulos: item.soma.rotulos, periodos: item.soma.periodos })
            );
        });
        graficosComparacaoPrevCustoHome[def.chave] = par;
        requestAnimationFrame(function() {
            ['previsto', 'pago'].forEach(function(campo) {
                var grafico = graficosComparacaoPrevCustoHome[def.chave] && graficosComparacaoPrevCustoHome[def.chave][campo];
                if (grafico) {
                    grafico.resize();
                }
            });
        });
    }

    function montarBarraGraficoEvolucaoPrevCustoHome(def) {
        if (!def || modoBarrasEvolucaoPrevCustoHome[def.chave] !== true) {
            return;
        }
        desenharBarraGraficoEvolucaoPrevCustoHome(
            def,
            anoVigentePesquisaEvolucaoPrevCustoHome(),
            def.chave === 'salarios' ? registrosSalariosHome : registrosEvolucaoPrevCustoHome
        );
    }

    function abrirBarrasGraficoEvolucaoPrevCustoHome(chave) {
        var def = definicoesGraficoEvolucaoPrevCustoHome[chave];
        if (!def || modoBarrasEvolucaoPrevCustoHome[chave]) {
            return;
        }
        modoBarrasEvolucaoPrevCustoHome[chave] = true;
        montarBarraGraficoEvolucaoPrevCustoHome(def);
    }

    function voltarPizzaGraficoEvolucaoPrevCustoHome(chave) {
        var def = definicoesGraficoEvolucaoPrevCustoHome[chave];
        if (!def) {
            return;
        }
        if (chave === 'receberPagar' && drillCc1ReceberPagarHome) {
            drillCc1ReceberPagarHome = null;
            desenharBarraGraficoEvolucaoPrevCustoHome(
                def,
                anoVigentePesquisaEvolucaoPrevCustoHome(),
                registrosEvolucaoPrevCustoHome
            );
            return;
        }
        if (chave === 'receberPagar') {
            drillCc1ReceberPagarHome = null;
            textoVoltarReceberPagarHome(false);
        }
        modoBarrasEvolucaoPrevCustoHome[chave] = false;
        seqBarraEvolucaoPrevCustoHome[chave] = (seqBarraEvolucaoPrevCustoHome[chave] || 0) + 1;
        destruirGraficoChaveEvolucaoPrevCustoHome(chave);
        prepararCartaoPizzaEvolucaoPrevCustoHome(def);
        aplicarPizzaEvolucaoMesPrevCustoHome(
            chave,
            def.canvas,
            def.vazio,
            def.legenda,
            def.fatias(totaisGraficosEvolucaoMesPrevCustoHome(
                chave === 'salarios' ? registrosSalariosHome : registrosEvolucaoPrevCustoHome,
                chave === 'salarios' ? periodosSalariosHome : periodosEvolucaoPrevCustoHome
            ))
        );
        var graficoPizza = graficosEvolucaoMesPrevCustoHome[chave];
        if (graficoPizza) {
            requestAnimationFrame(function() {
                if (graficosEvolucaoMesPrevCustoHome[chave] === graficoPizza) {
                    graficoPizza.resize();
                }
            });
        }
    }

    function renderizarGraficoSalariosHome() {
        var def = definicoesGraficoEvolucaoPrevCustoHome.salarios;
        if (!def) {
            return;
        }
        if (!periodosSalariosHome.length) {
            destruirGraficoChaveEvolucaoPrevCustoHome('salarios');
            cartaoGraficoEvolucaoPrevCustoHome('salarios').removeClass('comparacao-barras');
            $('#' + def.canvas).addClass('d-none');
            $('#' + def.vazio).text('Marque ao menos um mês no período.').addClass('visivel');
            $('#' + def.legenda).empty();
            return;
        }
        if (modoBarrasEvolucaoPrevCustoHome.salarios) {
            desenharBarraGraficoEvolucaoPrevCustoHome(def, anoVigentePesquisaEvolucaoPrevCustoHome(), registrosSalariosHome);
            return;
        }
        prepararCartaoPizzaEvolucaoPrevCustoHome(def);
        aplicarPizzaEvolucaoMesPrevCustoHome(
            'salarios',
            def.canvas,
            def.vazio,
            def.legenda,
            def.fatias(totaisGraficosEvolucaoMesPrevCustoHome(registrosSalariosHome, periodosSalariosHome))
        );
        var graficoPizza = graficosEvolucaoMesPrevCustoHome.salarios;
        if (graficoPizza) {
            requestAnimationFrame(function() {
                if (graficosEvolucaoMesPrevCustoHome.salarios === graficoPizza) {
                    graficoPizza.resize();
                }
            });
        }
    }

    function renderizarGraficosEvolucaoMesPrevCustoHome(registros) {
        $('#evolucao-mes-prev-custo-molduras').html(htmlMoldurasEvolucaoMesPrevCustoHome(registros));
        var totais = totaisGraficosEvolucaoMesPrevCustoHome(registros);
        destruirGraficosEvolucaoMesPrevCustoHome();
        Object.keys(definicoesGraficoEvolucaoPrevCustoHome).forEach(function(chave) {
            var def = definicoesGraficoEvolucaoPrevCustoHome[chave];
            if (chave === 'salarios') {
                renderizarGraficoSalariosHome();
                return;
            }
            if (modoBarrasEvolucaoPrevCustoHome[chave]) {
                montarBarraGraficoEvolucaoPrevCustoHome(def);
                return;
            }
            prepararCartaoPizzaEvolucaoPrevCustoHome(def);
            aplicarPizzaEvolucaoMesPrevCustoHome(chave, def.canvas, def.vazio, def.legenda, def.fatias(totais));
        });
    }

    function htmlMoldurasEvolucaoMesPrevCustoHome(registros) {
        var faixas = [
            { titulo: '01 a 07', inicio: 1, fim: 7, receber: 0, pagar: 0 },
            { titulo: '08 a 15', inicio: 8, fim: 15, receber: 0, pagar: 0 },
            { titulo: '16 a 20', inicio: 16, fim: 20, receber: 0, pagar: 0 },
            { titulo: '21 a 31', inicio: 21, fim: 31, receber: 0, pagar: 0 }
        ];
        (Array.isArray(registros) ? registros : []).forEach(function(item) {
            var data = partesDataPrevisaoPrevCustoHome(item);
            if (!registroNoPeriodoSelecionadoEvolucaoPrevCustoHome(item)) {
                return;
            }
            var faixa = null;
            faixas.forEach(function(itemFaixa) {
                if (data.dia >= itemFaixa.inicio && data.dia <= itemFaixa.fim) {
                    faixa = itemFaixa;
                }
            });
            if (!faixa) {
                return;
            }
            var partes = partesReceberPagarEvolucaoPrevCustoHome(item);
            faixa.receber += partes.receber;
            faixa.pagar += partes.pagar;
        });
        var html = '';
        var saldoAcumulado = 0;
        faixas.forEach(function(faixa) {
            faixa.receber = arredondarMoedaEvolucaoPrevCustoHome(faixa.receber);
            faixa.pagar = arredondarMoedaEvolucaoPrevCustoHome(faixa.pagar);
            saldoAcumulado = arredondarMoedaEvolucaoPrevCustoHome(saldoAcumulado + faixa.receber - faixa.pagar);
            faixa.saldo = saldoAcumulado;
            html += '<div class="moldura-periodo">' +
                '<div class="moldura-periodo-titulo">' + faixa.titulo + '</div>' +
                '<div class="moldura-periodo-linha moldura-periodo-receber"><span>Valores a receber</span><strong>' + formatarMoedaHome(faixa.receber) + '</strong></div>' +
                '<div class="moldura-periodo-linha moldura-periodo-pagar"><span>Valores a pagar</span><strong>' + formatarMoedaHome(faixa.pagar) + '</strong></div>' +
                '<div class="moldura-periodo-linha moldura-periodo-saldo"><span>Saldo disponível</span><strong>' + formatarMoedaHome(faixa.saldo) + '</strong></div>' +
            '</div>';
        });
        return html;
    }

    var evolucaoMesPedidoHome = 0;

    function rotuloMesEvolucaoPrevCustoHome(ano, mes) {
        var nomes = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
        return (nomes[mes] || String(mes)) + '/' + ano;
    }

    function valorMesEvolucaoPrevCustoHome(ano, mes) {
        return String(ano) + '-' + String(mes).padStart(2, '0');
    }

    function atualizarRotuloPeriodoEvolucaoPrevCustoHome() {
        var itens = periodosEvolucaoPrevCustoHome.slice().sort(function(a, b) {
            return (a.ano - b.ano) || (a.mes - b.mes);
        });
        var texto = 'Selecione os meses';
        if (itens.length === 1) {
            texto = rotuloMesEvolucaoPrevCustoHome(itens[0].ano, itens[0].mes);
        } else if (itens.length > 1 && itens.length <= 3) {
            texto = itens.map(function(item) {
                return rotuloMesEvolucaoPrevCustoHome(item.ano, item.mes);
            }).join(', ');
        } else if (itens.length > 3) {
            texto = itens.length + ' meses';
        }
        $('#rotulo-periodo-evolucao-prev-custo').text(texto);
    }

    function renderizarMesesPeriodoEvolucaoPrevCustoHome() {
        var nomes = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
        var html = '';
        var mes;
        $('#rotulo-ano-periodo-evolucao').text(String(anoPainelPeriodoEvolucaoHome));
        for (mes = 1; mes <= 12; mes++) {
            html += '<label class="evolucao-mes-periodo-mes">' +
                '<input type="checkbox" data-mes="' + mes + '"' + (periodoMarcadoEvolucaoPrevCustoHome(anoPainelPeriodoEvolucaoHome, mes) ? ' checked' : '') + '>' +
                '<span>' + nomes[mes] + '</span>' +
            '</label>';
        }
        $('#lista-meses-periodo-evolucao').html(html);
    }

    function garantirPeriodoInicialEvolucaoPrevCustoHome() {
        if (periodosEvolucaoPrevCustoHome.length) {
            return;
        }
        var periodo = mesEvolucaoPrevCustoHome();
        periodosEvolucaoPrevCustoHome = [{ ano: periodo.ano, mes: periodo.mes }];
        anoPainelPeriodoEvolucaoHome = periodo.ano;
    }

    function copiarPeriodoGeralParaSalariosHome() {
        periodosSalariosHome = periodosEvolucaoPrevCustoHome.map(function(item) {
            return { ano: item.ano, mes: item.mes };
        });
        anoPainelSalariosHome = anoPainelPeriodoEvolucaoHome;
        pedidoSalariosHome += 1;
        atualizarRotuloPeriodoSalariosHome();
        renderizarMesesPeriodoSalariosHome();
    }

    function carregarGraficoSalariosHome(aoConcluir) {
        atualizarRotuloPeriodoSalariosHome();
        var pedido = ++pedidoSalariosHome;
        var def = definicoesGraficoEvolucaoPrevCustoHome.salarios;
        if (!periodosSalariosHome.length) {
            registrosSalariosHome = [];
            renderizarGraficoSalariosHome();
            if (typeof aoConcluir === 'function') {
                aoConcluir();
            }
            return;
        }
        if (chavePeriodosEvolucaoPrevCustoHome(periodosSalariosHome) === chavePeriodosEvolucaoPrevCustoHome(periodosEvolucaoPrevCustoHome)) {
            registrosSalariosHome = registrosEvolucaoPrevCustoHome;
            renderizarGraficoSalariosHome();
            if (typeof aoConcluir === 'function') {
                aoConcluir();
            }
            return;
        }
        if (def) {
            destruirGraficoChaveEvolucaoPrevCustoHome('salarios');
            $('#' + def.canvas).addClass('d-none');
            $('#' + def.vazio).text('Carregando período...').addClass('visivel');
            $('#' + def.legenda).empty();
        }
        $.ajax({
            url: routePrevCustoMesHome,
            type: 'GET',
            data: {
                meses: periodosSalariosHome.map(function(item) {
                    return valorMesEvolucaoPrevCustoHome(item.ano, item.mes);
                })
            }
        }).done(function(response) {
            if (pedido !== pedidoSalariosHome) {
                return;
            }
            registrosSalariosHome = (response && response.dados) ? response.dados : [];
            renderizarGraficoSalariosHome();
            if (typeof aoConcluir === 'function') {
                aoConcluir();
            }
        }).fail(function() {
            if (pedido !== pedidoSalariosHome || !def) {
                return;
            }
            registrosSalariosHome = [];
            $('#' + def.canvas).addClass('d-none');
            $('#' + def.vazio).text('Erro ao carregar o período.').addClass('visivel');
            $('#' + def.legenda).empty();
        });
    }

    function atualizarRotuloPeriodoSalariosHome() {
        var itens = periodosSalariosHome.slice().sort(function(a, b) {
            return (a.ano - b.ano) || (a.mes - b.mes);
        });
        var texto = 'Selecione os meses';
        if (itens.length === 1) {
            texto = rotuloMesEvolucaoPrevCustoHome(itens[0].ano, itens[0].mes);
        } else if (itens.length > 1 && itens.length <= 3) {
            texto = itens.map(function(item) {
                return rotuloMesEvolucaoPrevCustoHome(item.ano, item.mes);
            }).join(', ');
        } else if (itens.length > 3) {
            texto = itens.length + ' meses';
        }
        $('#rotulo-periodo-salarios').text(texto);
    }

    function renderizarMesesPeriodoSalariosHome() {
        var nomes = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
        var html = '';
        var mes;
        $('#rotulo-ano-periodo-salarios').text(String(anoPainelSalariosHome));
        for (mes = 1; mes <= 12; mes++) {
            var marcado = periodosSalariosHome.some(function(item) {
                return item.ano === anoPainelSalariosHome && item.mes === mes;
            });
            html += '<label class="evolucao-mes-periodo-mes">' +
                '<input type="checkbox" data-mes="' + mes + '"' + (marcado ? ' checked' : '') + '>' +
                '<span>' + nomes[mes] + '</span>' +
            '</label>';
        }
        $('#lista-meses-periodo-salarios').html(html);
    }

    function carregarEvolucaoMesPrevCustoHome() {
        var pedido = ++evolucaoMesPedidoHome;
        copiarPeriodoGeralParaSalariosHome();
        invalidarCacheAnoBarrasEvolucaoPrevCustoHome();
        var periodos = periodosEvolucaoPrevCustoHome.slice().sort(function(a, b) {
            return (a.ano - b.ano) || (a.mes - b.mes);
        });
        $('#evolucao-mes-prev-custo-rotulo').text('Dashboard Empresa');
        destruirGraficosEvolucaoMesPrevCustoHome();
        registrosEvolucaoPrevCustoHome = [];
        if (!periodos.length) {
            $('#evolucao-mes-prev-custo-molduras').html('<div class="text-muted" style="font-size: 12px;">Marque ao menos um mês no período.</div>');
            $('#evolucao-mes-prev-custo-graficos').addClass('d-none');
            return;
        }
        $('#evolucao-mes-prev-custo-molduras').html('<div class="text-muted" style="font-size: 12px;"><i class="fas fa-spinner fa-spin me-1"></i>Carregando períodos...</div>');
        $('#evolucao-mes-prev-custo-graficos').addClass('d-none');
        $.ajax({
            url: routePrevCustoMesHome,
            type: 'GET',
            data: {
                meses: periodos.map(function(item) {
                    return valorMesEvolucaoPrevCustoHome(item.ano, item.mes);
                })
            },
            success: function(response) {
                if (pedido !== evolucaoMesPedidoHome) {
                    return;
                }
                var registros = (response && response.dados) ? response.dados : [];
                registrosEvolucaoPrevCustoHome = registros;
                if (chavePeriodosEvolucaoPrevCustoHome(periodosSalariosHome) === chavePeriodosEvolucaoPrevCustoHome(periodosEvolucaoPrevCustoHome)) {
                    registrosSalariosHome = registros;
                }
                $('#evolucao-mes-prev-custo-molduras').html(htmlMoldurasEvolucaoMesPrevCustoHome(registros));
                $('#evolucao-mes-prev-custo-graficos').removeClass('d-none');
                requestAnimationFrame(function() {
                    if (pedido !== evolucaoMesPedidoHome) {
                        return;
                    }
                    renderizarGraficosEvolucaoMesPrevCustoHome(registros);
                });
            },
            error: function() {
                if (pedido !== evolucaoMesPedidoHome) {
                    return;
                }
                registrosEvolucaoPrevCustoHome = [];
                $('#evolucao-mes-prev-custo-molduras').html('<div class="text-danger" style="font-size: 12px;">Erro ao carregar o período.</div>');
                $('#evolucao-mes-prev-custo-graficos').addClass('d-none');
            }
        });
    }

    function abrirEvolucaoMesPrevCustoHome() {
        if (!routePrevCustoMesHome) {
            alert('Rota da previsão de custo não encontrada.');
            return;
        }
        var hojeEntrada = new Date();
        anoPainelPeriodoEvolucaoHome = hojeEntrada.getFullYear();
        periodosEvolucaoPrevCustoHome = [{ ano: hojeEntrada.getFullYear(), mes: hojeEntrada.getMonth() + 1 }];
        atualizarRotuloPeriodoEvolucaoPrevCustoHome();
        renderizarMesesPeriodoEvolucaoPrevCustoHome();
        $('#wrap-tabela-previsao-custo-home').addClass('d-none');
        $('#filtros-consulta-previsao-custo-home').addClass('d-none');
        $('#evolucao-mes-previsao-custo-home').removeClass('d-none');
        $('#btn-evolucao-mes-previsao-custo-home').addClass('ativo');
        $('#painel-periodo-evolucao-prev-custo').addClass('d-none');
        carregarEvolucaoMesPrevCustoHome();
    }

    function aplicarAbaValorEvolucaoPrevCustoHome(aba) {
        abaValorEvolucaoPrevCustoHome = aba === 'pago' ? 'pago' : 'previsto';
        $('#btn-aba-previsto-evolucao, #btn-aba-pago-evolucao').removeClass('ativo');
        $(abaValorEvolucaoPrevCustoHome === 'pago' ? '#btn-aba-pago-evolucao' : '#btn-aba-previsto-evolucao').addClass('ativo');
        if (!evolucaoMesPrevCustoAbertaHome()) {
            return;
        }
        destruirGraficosEvolucaoMesPrevCustoHome();
        $('#evolucao-mes-prev-custo-molduras').html(htmlMoldurasEvolucaoMesPrevCustoHome(registrosEvolucaoPrevCustoHome));
        if (!registrosEvolucaoPrevCustoHome.length && !periodosEvolucaoPrevCustoHome.length) {
            $('#evolucao-mes-prev-custo-molduras').html('<div class="text-muted" style="font-size: 12px;">Marque ao menos um mês no período.</div>');
            $('#evolucao-mes-prev-custo-graficos').addClass('d-none');
            return;
        }
        $('#evolucao-mes-prev-custo-graficos').removeClass('d-none');
        requestAnimationFrame(function() {
            renderizarGraficosEvolucaoMesPrevCustoHome(registrosEvolucaoPrevCustoHome);
        });
    }

    $('#btn-previsao-custo-home').on('click', function() {
        mostrarPainelPrevisaoCustoHome();
    });

    $('#btn-evolucao-mes-previsao-custo-home').on('click', function() {
        if (evolucaoMesPrevCustoAbertaHome()) {
            fecharEvolucaoMesPrevCustoHome();
            return;
        }
        abrirEvolucaoMesPrevCustoHome();
    });

    $('#btn-periodo-evolucao-prev-custo').on('click', function(e) {
        e.stopPropagation();
        $('#painel-periodo-evolucao-prev-custo').toggleClass('d-none');
    });

    $('#btn-periodo-ano-anterior-evolucao').on('click', function(e) {
        e.stopPropagation();
        anoPainelPeriodoEvolucaoHome -= 1;
        renderizarMesesPeriodoEvolucaoPrevCustoHome();
    });

    $('#btn-periodo-ano-proximo-evolucao').on('click', function(e) {
        e.stopPropagation();
        anoPainelPeriodoEvolucaoHome += 1;
        renderizarMesesPeriodoEvolucaoPrevCustoHome();
    });

    $('#btn-limpar-periodo-evolucao').on('click', function() {
        var hoje = new Date();
        anoPainelPeriodoEvolucaoHome = hoje.getFullYear();
        periodosEvolucaoPrevCustoHome = [{ ano: hoje.getFullYear(), mes: hoje.getMonth() + 1 }];
        atualizarRotuloPeriodoEvolucaoPrevCustoHome();
        renderizarMesesPeriodoEvolucaoPrevCustoHome();
        $('#painel-periodo-evolucao-prev-custo').addClass('d-none');
        carregarEvolucaoMesPrevCustoHome();
    });

    $(document).on('change', '#lista-meses-periodo-evolucao input', function() {
        var mes = parseInt($(this).data('mes'), 10);
        var ano = anoPainelPeriodoEvolucaoHome;
        if (!(mes >= 1 && mes <= 12)) {
            return;
        }
        if ($(this).prop('checked')) {
            if (!periodoMarcadoEvolucaoPrevCustoHome(ano, mes)) {
                periodosEvolucaoPrevCustoHome.push({ ano: ano, mes: mes });
            }
        } else {
            periodosEvolucaoPrevCustoHome = periodosEvolucaoPrevCustoHome.filter(function(item) {
                return !(item.ano === ano && item.mes === mes);
            });
        }
        atualizarRotuloPeriodoEvolucaoPrevCustoHome();
        carregarEvolucaoMesPrevCustoHome();
    });

    $('#btn-aba-previsto-evolucao, #btn-aba-pago-evolucao').on('click', function() {
        aplicarAbaValorEvolucaoPrevCustoHome($(this).data('aba'));
    });

    function abrirPopupAnaliseComparacaoPrevCustoHome($resumo) {
        if (!$resumo || !$resumo.length || !$.trim($resumo.text())) {
            return;
        }
        var titulo = $.trim($resumo.closest('.evolucao-mes-grafico').find('.evolucao-mes-grafico-titulo').text()) || 'Análise da previsão';
        var $modal = $('#modal-analise-comparacao-prev-custo');
        $modal.removeClass('analise-assertiva analise-diferente');
        if ($resumo.hasClass('assertiva')) {
            $modal.addClass('analise-assertiva');
        } else if ($resumo.hasClass('diferente')) {
            $modal.addClass('analise-diferente');
        }
        $('#titulo-analise-comparacao-prev-custo').text(titulo);
        var $painel = $('#painel-analise-comparacao-prev-custo');
        $painel.html($resumo.html());
        $painel.find('span').each(function() {
            var texto = $.trim($(this).text());
            if (texto === 'Valor previsto') {
                $(this).text('Previsto');
            } else if (texto === 'Valor pago') {
                $(this).text('Realizado');
            }
        });
        $modal.modal('show');
    }

    $(document).on('click', '#evolucao-mes-prev-custo-graficos .evolucao-mes-par-resumo', function(e) {
        e.preventDefault();
        e.stopPropagation();
        abrirPopupAnaliseComparacaoPrevCustoHome($(this));
    });

    $(document).on('keydown', '#evolucao-mes-prev-custo-graficos .evolucao-mes-par-resumo', function(e) {
        if (e.key !== 'Enter' && e.key !== ' ') {
            return;
        }
        e.preventDefault();
        e.stopPropagation();
        abrirPopupAnaliseComparacaoPrevCustoHome($(this));
    });

    $(document).on('click', '#evolucao-mes-prev-custo-graficos .evolucao-mes-grafico-canvas', function() {
        var $card = $(this).closest('.evolucao-mes-grafico');
        if ($card.hasClass('modo-barras')) {
            return;
        }
        abrirBarrasGraficoEvolucaoPrevCustoHome(String($card.attr('data-grafico') || ''));
    });

    $(document).on('click', '#evolucao-mes-prev-custo-graficos .evolucao-mes-grafico-voltar', function(e) {
        e.preventDefault();
        e.stopPropagation();
        voltarPizzaGraficoEvolucaoPrevCustoHome(String($(this).attr('data-grafico') || ''));
    });

    $(document).on('click', '#series-barra-receber-pagar .evolucao-mes-serie', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var serie = String($(this).attr('data-serie') || '');
        if (serie !== 'pagar' && serie !== 'receber' && serie !== 'saldo') {
            return;
        }
        if (serie === serieBarraReceberPagarHome) {
            return;
        }
        serieBarraReceberPagarHome = serie;
        drillCc1ReceberPagarHome = null;
        $('#series-barra-receber-pagar .evolucao-mes-serie').removeClass('ativo');
        $(this).addClass('ativo');
        var def = definicoesGraficoEvolucaoPrevCustoHome.receberPagar;
        if (!def || !modoBarrasEvolucaoPrevCustoHome.receberPagar) {
            return;
        }
        desenharBarraGraficoEvolucaoPrevCustoHome(def, anoVigentePesquisaEvolucaoPrevCustoHome(), registrosEvolucaoPrevCustoHome);
    });

    $(document).on('click', '#visao-barra-salarios .evolucao-mes-serie', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var visao = String($(this).attr('data-visao') || '');
        if (visao !== 'mes' && visao !== 'cc3') {
            return;
        }
        if (visao === visaoBarraSalariosHome) {
            return;
        }
        visaoBarraSalariosHome = visao;
        if (!modoBarrasEvolucaoPrevCustoHome.salarios) {
            return;
        }
        var def = definicoesGraficoEvolucaoPrevCustoHome.salarios;
        desenharBarraGraficoEvolucaoPrevCustoHome(def, anoVigentePesquisaEvolucaoPrevCustoHome(), registrosSalariosHome);
    });

    $(document).on('change', '#cc3-barra-tributos, #cc3-barra-combustivel, #cc2-barra-indenizados, #cc3-barra-indenizados', function() {
        var chave = '';
        if (this.id === 'cc3-barra-tributos') {
            cc3BarraTributosHome = String($(this).val() || '');
            chave = 'tributos';
        } else if (this.id === 'cc3-barra-combustivel') {
            cc3BarraCombustivelHome = String($(this).val() || '');
            chave = 'combustivel';
        } else if (this.id === 'cc2-barra-indenizados') {
            cc2BarraIndenizadosHome = String($(this).val() || '');
            chave = 'indenizados';
        } else {
            cc3BarraIndenizadosHome = String($(this).val() || '');
            chave = 'indenizados';
        }
        if (!modoBarrasEvolucaoPrevCustoHome[chave]) {
            return;
        }
        var defFiltro = definicoesGraficoEvolucaoPrevCustoHome[chave];
        desenharBarraGraficoEvolucaoPrevCustoHome(defFiltro, anoVigentePesquisaEvolucaoPrevCustoHome(), registrosEvolucaoPrevCustoHome);
    });

    $(document).on('change', '#cc2-barra-salarios, #cc3-barra-salarios', function() {
        if (this.id === 'cc2-barra-salarios') {
            cc2BarraSalariosHome = String($(this).val() || '');
        } else {
            cc3BarraSalariosHome = String($(this).val() || '');
        }
        if (!modoBarrasEvolucaoPrevCustoHome.salarios) {
            return;
        }
        if (this.id === 'cc3-barra-salarios' && visaoBarraSalariosHome !== 'mes') {
            return;
        }
        var def = definicoesGraficoEvolucaoPrevCustoHome.salarios;
        desenharBarraGraficoEvolucaoPrevCustoHome(def, anoVigentePesquisaEvolucaoPrevCustoHome(), registrosSalariosHome);
    });

    $(document).on('click', '#visao-barra-receber .evolucao-mes-serie', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var visao = String($(this).attr('data-visao') || '');
        if (visao !== 'mes' && visao !== 'cc3') {
            return;
        }
        if (visao === visaoBarraReceberHome) {
            return;
        }
        visaoBarraReceberHome = visao;
        if (visao === 'cc3') {
            drillCc1ReceberPagarHome = null;
        }
        if (serieBarraReceberPagarHome !== 'receber' || !modoBarrasEvolucaoPrevCustoHome.receberPagar) {
            return;
        }
        var def = definicoesGraficoEvolucaoPrevCustoHome.receberPagar;
        desenharBarraGraficoEvolucaoPrevCustoHome(def, anoVigentePesquisaEvolucaoPrevCustoHome(), registrosEvolucaoPrevCustoHome);
    });

    $(document).on('change', '#cc2-barra-receber, #cc3-barra-receber', function() {
        if (this.id === 'cc2-barra-receber') {
            cc2BarraReceberHome = String($(this).val() || '');
        } else {
            cc3BarraReceberHome = String($(this).val() || '');
        }
        if (serieBarraReceberPagarHome !== 'receber' || !modoBarrasEvolucaoPrevCustoHome.receberPagar) {
            return;
        }
        var def = definicoesGraficoEvolucaoPrevCustoHome.receberPagar;
        desenharBarraGraficoEvolucaoPrevCustoHome(def, anoVigentePesquisaEvolucaoPrevCustoHome(), registrosEvolucaoPrevCustoHome);
    });

    $('#btn-periodo-salarios').on('click', function(e) {
        e.stopPropagation();
        $('#painel-periodo-salarios').toggleClass('d-none');
    });

    $('#btn-periodo-ano-anterior-salarios').on('click', function(e) {
        e.stopPropagation();
        anoPainelSalariosHome -= 1;
        renderizarMesesPeriodoSalariosHome();
    });

    $('#btn-periodo-ano-proximo-salarios').on('click', function(e) {
        e.stopPropagation();
        anoPainelSalariosHome += 1;
        renderizarMesesPeriodoSalariosHome();
    });

    $('#btn-limpar-periodo-salarios').on('click', function(e) {
        e.stopPropagation();
        var hoje = new Date();
        anoPainelSalariosHome = hoje.getFullYear();
        periodosSalariosHome = [{ ano: hoje.getFullYear(), mes: hoje.getMonth() + 1 }];
        atualizarRotuloPeriodoSalariosHome();
        renderizarMesesPeriodoSalariosHome();
        $('#painel-periodo-salarios').addClass('d-none');
        carregarGraficoSalariosHome();
    });

    $(document).on('change', '#lista-meses-periodo-salarios input', function() {
        var mes = parseInt($(this).data('mes'), 10);
        var ano = anoPainelSalariosHome;
        if (!(mes >= 1 && mes <= 12)) {
            return;
        }
        if ($(this).prop('checked')) {
            if (!periodosSalariosHome.some(function(item) { return item.ano === ano && item.mes === mes; })) {
                periodosSalariosHome.push({ ano: ano, mes: mes });
            }
        } else {
            periodosSalariosHome = periodosSalariosHome.filter(function(item) {
                return !(item.ano === ano && item.mes === mes);
            });
        }
        atualizarRotuloPeriodoSalariosHome();
        carregarGraficoSalariosHome();
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#wrap-periodo-evolucao-prev-custo').length) {
            $('#painel-periodo-evolucao-prev-custo').addClass('d-none');
        }
        if (!$(e.target).closest('#wrap-periodo-salarios').length) {
            $('#painel-periodo-salarios').addClass('d-none');
        }
    });

    $('#btn-retorno-previsao-custo-home').on('click', function() {
        mostrarPainelHistoricoHome();
    });

    $('#btn-voltar-agrupamento-previsao-custo-home').on('click', function() {
        recarregarAgrupamentoPrevCustoHome();
    });

    $('#btn-adicionar-evento-previsao-custo-home').on('click', function() {
        abrirCadastroPrevCustoHome();
    });

    $(document).on('click', '#btn-copiar-previsao-custo-home', function() {
        abrirCopiaPrevCustoHome();
    });

    $('#copia-prev-custo-origem').on('change', function() {
        carregarOpcoesCopiaPrevCustoHome();
    });

    $('#copia-prev-custo-marcar-todos').on('change', function() {
        var marcado = $(this).prop('checked');
        $('#lista-copia-cc-prev-custo-home .copia-cc1-check, #lista-copia-cc-prev-custo-home .copia-cc2-check')
            .prop('checked', marcado)
            .prop('indeterminate', false);
        $('#lista-copia-cc-prev-custo-home .copia-cc1-item').each(function() {
            atualizarEstadoCc1CopiaPrevCustoHome($(this));
        });
        $(this).prop('indeterminate', false);
    });

    $(document).on('change', '#lista-copia-cc-prev-custo-home .copia-cc1-check', function() {
        var marcado = $(this).prop('checked');
        var $item = $(this).closest('.copia-cc1-item');
        $item.find('.copia-cc2-check').prop('checked', marcado);
        atualizarEstadoCc1CopiaPrevCustoHome($item);
        atualizarMarcarTodosCopiaPrevCustoHome();
    });

    $(document).on('change', '#lista-copia-cc-prev-custo-home .copia-cc2-check', function() {
        atualizarEstadoCc1CopiaPrevCustoHome($(this).closest('.copia-cc1-item'));
        atualizarMarcarTodosCopiaPrevCustoHome();
    });

    $('#btn-gerar-pdf-previsao-custo-home').on('click', function() {
        abrirExportacaoPdfPrevCustoHome();
    });

    $('#btn-gerar-excel-previsao-custo-home').on('click', function() {
        abrirExportacaoExcelPrevCustoHome();
    });

    $('#btn-pdf-detalhe-barra-prev-custo').on('click', function() {
        exportarDetalheBarraPrevCustoHome('pdf');
    });

    $('#btn-excel-detalhe-barra-prev-custo').on('click', function() {
        exportarDetalheBarraPrevCustoHome('excel');
    });

    $(document).on('show.bs.modal', '#modalProgressoExportacaoArquivo', function() {
        if ($('#modal-detalhe-barra-prev-custo').hasClass('show')) {
            $(this).css('z-index', 1065);
        }
    });

    $(document).on('hidden.bs.modal', '#modalProgressoExportacaoArquivo', function() {
        $(this).css('z-index', '');
        if ($('#modal-detalhe-barra-prev-custo').hasClass('show')) {
            $('body').addClass('modal-open');
        }
    });

    $(document).on('click', '#btn-enviar-whatsapp-previsao-custo-home', function(e) {
        e.preventDefault();
        e.stopPropagation();
        abrirEnvioWhatsappPrevCustoHome();
    });

    $('#enviar-whatsapp-prev-custo-telefone').on('input', function() {
        this.value = mascaraTelefoneWhatsappPrevCustoHome(this.value);
    });

    $('#form-enviar-whatsapp-previsao-custo-home').on('submit', function(e) {
        e.preventDefault();
        confirmarEnvioWhatsappPrevCustoHome();
    });

    $(document).on('click', '#tabela-previsao-custo-home .linha-ano-resumo-prev-custo', function(e) {
        e.preventDefault();
        expandirOuRecolherAnoPrevCustoHome($(this));
    });

    $(document).on('click', '#tabela-previsao-custo-home .mes-consulta-prev-custo-home', function(e) {
        e.preventDefault();
        e.stopPropagation();
        carregarConsultaMesPrevCustoHome($(this).data('ano'), $(this).data('mes'), $(this).data('rotulo'));
    });

    $(document).on('click', '#tabela-previsao-custo-home .linha-mes-detalhe-prev-custo', function(e) {
        if ($(e.target).closest('.mes-consulta-prev-custo-home, .btn-excluir-mes-prev-custo').length) {
            return;
        }
        var $link = $(this).find('.mes-consulta-prev-custo-home');
        if ($link.length) {
            carregarConsultaMesPrevCustoHome($link.data('ano'), $link.data('mes'), $link.data('rotulo'));
        }
    });

    $(document).on('click', '#tabela-previsao-custo-home .btn-excluir-mes-prev-custo', function(e) {
        e.preventDefault();
        e.stopPropagation();
        if (!routePrevCustoExcluirMesHome) {
            alert('Rota de exclusão do mês não encontrada.');
            return;
        }
        var ano = parseInt($(this).attr('data-ano'), 10);
        var mes = parseInt($(this).attr('data-mes'), 10);
        var rotulo = $(this).attr('data-rotulo') || (mes + '/' + ano);
        if (!ano || !mes) {
            return;
        }
        if (!confirm('Excluir o mês ' + rotulo + ' e todos os seus registros? Esta ação não pode ser desfeita.')) {
            return;
        }
        var $btn = $(this);
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        $.ajax({
            url: routePrevCustoExcluirMesHome,
            type: 'POST',
            data: {
                _token: csrfTokenHome,
                ano: ano,
                mes: mes
            },
            success: function(response) {
                if (response && response.message) {
                    alert(response.message);
                }
                recarregarAgrupamentoPrevCustoHome(function() {
                    var $linhaAno = $('#tabela-previsao-custo-home .linha-ano-resumo-prev-custo[data-ano="' + ano + '"]');
                    if ($linhaAno.length) {
                        expandirOuRecolherAnoPrevCustoHome($linhaAno);
                    }
                });
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao excluir o mês.');
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });

    $('#btn-filtrar-previsao-custo-home').on('click', function() {
        if (consultaMesPrevCustoAtualHome.ano && consultaMesPrevCustoAtualHome.mes) {
            carregarConsultaMesPrevCustoHome(
                consultaMesPrevCustoAtualHome.ano,
                consultaMesPrevCustoAtualHome.mes,
                consultaMesPrevCustoAtualHome.rotulo,
                false
            );
        }
    });

    $('#btn-limpar-filtro-previsao-custo-home').on('click', function() {
        if (consultaMesPrevCustoAtualHome.ano && consultaMesPrevCustoAtualHome.mes) {
            carregarConsultaMesPrevCustoHome(
                consultaMesPrevCustoAtualHome.ano,
                consultaMesPrevCustoAtualHome.mes,
                consultaMesPrevCustoAtualHome.rotulo,
                true
            );
        }
    });

    $('#filtro-prev-custo-cc1').on('change', function() {
        aplicarCascataFiltroCcPrevCustoHome({ cc1: $(this).val() || '' });
    });
    $('#filtro-prev-custo-cc2').on('change', function() {
        aplicarCascataFiltroCcPrevCustoHome({
            cc1: $('#filtro-prev-custo-cc1').val() || '',
            cc2: $(this).val() || ''
        });
    });

    $('#prev-custo-cc1').on('change', function() {
        aplicarCascataCcPrevCustoHome({ cc1: $(this).val() || '' });
    });
    $('#prev-custo-cc2').on('change', function() {
        aplicarCascataCcPrevCustoHome({
            cc1: $('#prev-custo-cc1').val() || '',
            cc2: $(this).val() || ''
        });
    });

    $('#prev-custo-data-pagamento, #prev-custo-status').on('change', function() {
        alternarDataPrevisaoPrevCustoHome();
    });

    $('#btn-novo-cc1-prev-custo').on('click', function() { abrirPopupCcPrevCustoHome(1); });
    $('#btn-novo-cc2-prev-custo').on('click', function() { abrirPopupCcPrevCustoHome(2); });
    $('#btn-novo-cc3-prev-custo').on('click', function() { abrirPopupCcPrevCustoHome(3); });

    $('#tabela-previsao-custo-home, #tabela-detalhe-barra-prev-custo').on('click', '.btn-editar-prev-custo', function() {
        abrirEdicaoPrevCustoHome($(this));
    });

    $('#btn-adicionar-detalhe-barra-prev-custo').on('click', function() {
        abrirCadastroPrevCustoHome();
        preencherCadastroDetalheBarraHome();
    });

    $('#modal-previsao-custo-home, #modal-novo-cc-mov-home').on('hidden.bs.modal', function() {
        if ($('#modal-detalhe-barra-prev-custo').hasClass('show')) {
            $('body').addClass('modal-open');
        }
    });

    $('#modal-detalhe-barra-prev-custo').on('hidden.bs.modal', function() {
        detalheBarraEvolucaoPrevCustoHome = null;
        registrosDetalheBarraPrevCustoHome = [];
    });

    $('#tabela-previsao-custo-home, #tabela-detalhe-barra-prev-custo').on('click', '.btn-excluir-prev-custo', function() {
        var id = $(this).data('id');
        var descricao = $(this).attr('data-descricao') || '';
        if (!id || !routePrevCustoExcluirHome) {
            return;
        }
        if (!confirm('Excluir o evento' + (descricao ? ' "' + descricao + '"' : '') + '?')) {
            return;
        }
        $.ajax({
            url: String(routePrevCustoExcluirHome).replace('__ID__', encodeURIComponent(id)),
            type: 'POST',
            data: { _method: 'DELETE', _token: csrfTokenHome },
            success: function(response) {
                if (response && response.message) {
                    alert(response.message);
                }
                concluirAlteracaoEventoPrevCustoHome();
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao excluir o evento.');
            }
        });
    });

    $(document).on('input', '#prev-custo-valor, #prev-custo-valor-pago, #filtro-prev-custo-valor', function() {
        this.value = formatarMascaraMoedaNfse(this.value);
    });

    $('#form-previsao-custo-home').on('submit', function(e) {
        e.preventDefault();
        var id = String($('#prev-custo-id').val() || '').trim();
        var url = id
            ? String(routePrevCustoAtualizarHome).replace('__ID__', encodeURIComponent(id))
            : routePrevCustoCriarHome;
        if (!url) {
            return;
        }
        var dataPrevisao = String($('#prev-custo-data-pagamento').val() || '').trim();
        if (!dataPrevisao) {
            alert('Informe a data de previsão.');
            $('#prev-custo-data-pagamento').trigger('focus');
            return;
        }
        var payload = {
            _token: csrfTokenHome,
            data_pagamento: dataPrevisao,
            descricao: $('#prev-custo-descricao').val() || '',
            valor: $('#prev-custo-valor').val() || '',
            valor_pago: $('#prev-custo-valor-pago').val() || '',
            status_pagamento: statusPrevCustoAtualHome(),
            data_previsao: $('#prev-custo-data-previsao').val() || '',
            cc1: $('#prev-custo-cc1').val() || '',
            cc2: $('#prev-custo-cc2').val() || '',
            cc3: $('#prev-custo-cc3').val() || ''
        };
        if (id) {
            payload._method = 'PUT';
        }
        var $btn = $('#btn-salvar-previsao-custo-home');
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Salvando');
        $.ajax({
            url: url,
            type: 'POST',
            data: payload,
            success: function(response) {
                $('#modal-previsao-custo-home').modal('hide');
                if (response && response.message) {
                    alert(response.message);
                }
                concluirAlteracaoEventoPrevCustoHome();
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao salvar o evento.');
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });

    $('#form-copiar-previsao-custo-home').on('submit', function(e) {
        e.preventDefault();
        if (!routePrevCustoCopiarHome) {
            alert('Rota de cópia da previsão de custo não encontrada.');
            return;
        }
        var origem = parsearMesIsoPrevCustoHome($('#copia-prev-custo-origem').val());
        var destino = parsearMesIsoPrevCustoHome($('#copia-prev-custo-destino').val());
        if (!origem) {
            alert('Informe o mês de origem.');
            $('#copia-prev-custo-origem').trigger('focus');
            return;
        }
        if (!destino) {
            alert('Informe o mês para o qual deseja replicar os registros.');
            $('#copia-prev-custo-destino').trigger('focus');
            return;
        }
        if (origem.ano === destino.ano && origem.mes === destino.mes) {
            alert('Informe um mês de destino diferente do mês de origem.');
            $('#copia-prev-custo-destino').trigger('focus');
            return;
        }
        var selecao = coletarSelecaoCopiaPrevCustoHome();
        if (!selecao.cc1.length) {
            alert('Marque ao menos um CC1, com todos os CC2 ou só parte deles.');
            return;
        }
        var rotuloOrigem = rotuloMesIsoPrevCustoHome($('#copia-prev-custo-origem').val());
        var rotuloDestino = rotuloMesIsoPrevCustoHome($('#copia-prev-custo-destino').val());
        if (!confirm('Copiar os CC1/CC2 marcados de ' + rotuloOrigem + ' para as mesmas datas em ' + rotuloDestino + ' com status pendente? Registros já existentes no destino não serão duplicados.')) {
            return;
        }
        var $btn = $('#btn-confirmar-copia-previsao-custo-home');
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Copiando');
        $.ajax({
            url: routePrevCustoCopiarHome,
            type: 'POST',
            data: {
                _token: csrfTokenHome,
                ano_origem: origem.ano,
                mes_origem: origem.mes,
                ano_destino: destino.ano,
                mes_destino: destino.mes,
                cc1: selecao.cc1,
                cc2: selecao.cc2,
                sem_cc2: selecao.sem_cc2
            },
            success: function(response) {
                if (response && response.message) {
                    alert(response.message);
                }
                $('#modal-copiar-previsao-custo-home').modal('hide');
                if (response && response.ano && response.mes) {
                    carregarConsultaMesPrevCustoHome(response.ano, response.mes, response.rotulo || rotuloDestino);
                    return;
                }
                recarregarConsultaAtualPrevCustoHome();
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Erro ao copiar a previsão de custo.');
            },
            complete: function() {
                $btn.prop('disabled', false).html(htmlOriginal);
            }
        });
    });
