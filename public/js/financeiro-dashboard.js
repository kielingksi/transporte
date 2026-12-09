if (window.Chart && window.ChartDataLabels) { Chart.register(ChartDataLabels); }
var routePrevCustoMesHome = window.routePrevCustoMesHome || '';
var centrosCustoTransportesHome = window.centrosCustoTransportesHome || [];
var consultaMesPrevCustoAtualHome = { ano: null, mes: null, rotulo: '' };

function mostrarPainelPrevisaoCustoHome() {}
function formatarMoedaHome(valor) {
    var numero = parseFloat(valor || 0);
    if (isNaN(numero)) { numero = 0; }
    return 'R$ ' + numero.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
function escapeAttrHome(valor) {
    return String(valor == null ? '' : valor)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}
$.fn.modal = function (acao) {
    return this.each(function () {
        var abrir = acao === 'show';
        $(this).toggleClass('show aberta', abrir);
    });
};
function aplicarCascataCcPrevCustoHome(valores) {
    if (window.cascata) { window.cascata('evento-', valores || {}, 'Selecione...'); }
}
function alternarDataPrevisaoPrevCustoHome() {
    if (window.statusAtual) { window.statusAtual(); }
}
function recarregarConsultaAtualPrevCustoHome() {
    if (window.pesquisar) { window.pesquisar(); }
}
function executarExportacaoPdfPrevCustoHome(registros, opcoes) {
    exportarPainelDashboardHome(registros, opcoes, 'pdf');
}
function executarExportacaoExcelPrevCustoHome(registros, opcoes) {
    exportarPainelDashboardHome(registros, opcoes, 'excel');
}
function exportarPainelDashboardHome(registros, opcoes, tipo) {
    opcoes = opcoes || {};
    if (!window.FinanceiroRelatorio || !window.abrirProgresso) { return; }
    window.abrirProgresso({
        tipo: tipo,
        titulo: tipo === 'pdf' ? 'Gerar PDF da previsão de custos' : 'Gerar Excel da previsão de custos',
        arquivo: window.FinanceiroRelatorio.nome(opcoes.rotulo || '', tipo === 'pdf' ? 'pdf' : 'xls'),
        registros: registros || [],
        resumo: {},
        idc: null,
        periodo: opcoes.rotulo || '',
        estimado: tipo === 'pdf' ? 6 : 4
    });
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

$('#btn-fechar-analise-comparacao-prev-custo, #btn-fechar-detalhe-barra-prev-custo, #modal-detalhe-barra-prev-custo .close, #modal-analise-comparacao-prev-custo .close').on('click', function () {
    $(this).closest('.cortina').modal('hide');
});
$('#modal-analise-comparacao-prev-custo, #modal-detalhe-barra-prev-custo').on('click', function (evento) {
    if (evento.target === this) { $(this).modal('hide'); }
});
$('#btn-pdf-detalhe-barra-prev-custo').on('click', function () { exportarDetalheBarraPrevCustoHome('pdf'); });
$('#btn-excel-detalhe-barra-prev-custo').on('click', function () { exportarDetalheBarraPrevCustoHome('excel'); });
$('#btn-adicionar-detalhe-barra-prev-custo').on('click', function () {
    if (window.abrirForm) { window.abrirForm({}); }
    preencherCadastroDetalheBarraHome();
});
$(document).on('click', '#tabela-detalhe-barra-prev-custo .btn-editar-prev-custo', function () {
    if (!window.abrirForm) { return; }
    var botao = $(this);
    window.abrirForm({
        id: botao.attr('data-id'),
        data_pagamento: botao.attr('data-data-pagamento'),
        descricao: botao.attr('data-descricao'),
        valor: botao.attr('data-valor'),
        valor_pago: botao.attr('data-valor-pago'),
        status_pagamento: botao.attr('data-status') || 'pendente',
        data_previsao: botao.attr('data-data-previsao'),
        cc1: botao.attr('data-cc1'),
        cc2: botao.attr('data-cc2'),
        cc3: botao.attr('data-cc3')
    });
});
$(document).on('click', '#tabela-detalhe-barra-prev-custo .btn-excluir-prev-custo', function () {
    var id = $(this).attr('data-id');
    var descricao = $(this).attr('data-descricao') || 'este evento';
    if (!id || !window.urlsFinanceiro || !confirm('Excluir ' + descricao + '?')) { return; }
    fetch(window.urlsFinanceiro.excluir.replace('__ID__', encodeURIComponent(id)), {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': window.tokenCsrf || '' }
    }).then(function (resposta) { return resposta.json(); }).then(function () {
        if (window.pesquisar) { window.pesquisar(); }
        recarregarPainelAposDetalheBarraHome();
    });
});
window.aposSalvarFinanceiro = function () {
    if ($('#modal-detalhe-barra-prev-custo').hasClass('show') && detalheBarraEvolucaoPrevCustoHome) {
        recarregarPainelAposDetalheBarraHome();
    }
};
window.iniciarDashboardFinanceiro = function () {
    if (window.iniciarDashboardFinanceiro.feito) {
        Object.keys(graficosEvolucaoMesPrevCustoHome).forEach(function (chave) {
            if (graficosEvolucaoMesPrevCustoHome[chave]) { graficosEvolucaoMesPrevCustoHome[chave].resize(); }
        });
        return;
    }
    window.iniciarDashboardFinanceiro.feito = true;
    abrirEvolucaoMesPrevCustoHome();
};
