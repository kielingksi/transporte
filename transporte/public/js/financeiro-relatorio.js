(function () {
    var periodoAtual = 'Todos os períodos';

    function textoPdf(valor) {
        return String(valor == null ? '' : valor)
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function compararCc(a, b) {
        a = String(a || '').trim();
        b = String(b || '').trim();
        if (a === b) { return 0; }
        if (a === '') { return 1; }
        if (b === '') { return -1; }
        return a.localeCompare(b, 'pt-BR', { sensitivity: 'base', numeric: true });
    }

    function dataParaIso(texto) {
        var partes = String(texto || '').match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
        return partes ? (partes[3] + '-' + partes[2] + '-' + partes[1]) : String(texto || '');
    }

    function chaveData(texto) {
        var iso = dataParaIso(texto);
        return iso ? iso : '9999-99-99';
    }

    function ordenarRegistros(lista) {
        return (Array.isArray(lista) ? lista : []).slice().sort(function (a, b) {
            var porData = chaveData(a && a.data_pagamento).localeCompare(chaveData(b && b.data_pagamento));
            if (porData !== 0) { return porData; }
            var porCc1 = compararCc(a && a.cc1_nome, b && b.cc1_nome);
            if (porCc1 !== 0) { return porCc1; }
            var porCc2 = compararCc(a && a.cc2_nome, b && b.cc2_nome);
            if (porCc2 !== 0) { return porCc2; }
            var porCc3 = compararCc(a && a.cc3_nome, b && b.cc3_nome);
            if (porCc3 !== 0) { return porCc3; }
            return (parseInt(a && a.id, 10) || 0) - (parseInt(b && b.id, 10) || 0);
        });
    }

    function estender(base, extra) {
        var saida = {};
        Object.keys(base || {}).forEach(function (chave) { saida[chave] = base[chave]; });
        Object.keys(extra || {}).forEach(function (chave) { saida[chave] = extra[chave]; });
        return saida;
    }

    function moeda(valor) {
        return 'R$ ' + parseFloat(valor || 0).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function percentual(valor) {
        var numero = parseFloat(valor);
        if (!isFinite(numero)) { numero = 0; }
        return numero.toFixed(2).replace('.', ',') + '%';
    }

    function ehReceber(nome) {
        var texto = String(nome || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/\s+/g, ' ')
            .trim()
            .toLowerCase();
        return texto.indexOf('valores a receber') !== -1;
    }

    function escala(valor) {
        return Math.round((Number(valor) || 0) * 0.75 * 100) / 100;
    }

    function creme() { return [255, 248, 232]; }
    function fonteTitulo() { return escala(9); }
    function fonteCorpo() { return escala(8); }

    function padding(extra) {
        return estender({
            top: escala(1.3),
            right: escala(1.2),
            bottom: escala(1.3),
            left: escala(1.2)
        }, extra || {});
    }

    function estiloTitulo(extra) {
        return estender({
            fillColor: creme(),
            textColor: [0, 0, 0],
            fontStyle: 'bold',
            fontSize: fonteTitulo(),
            cellPadding: padding(),
            halign: 'left'
        }, extra || {});
    }

    function textoCelula(celula) {
        if (celula && typeof celula === 'object' && celula.content != null) {
            return String(celula.content);
        }
        return String(celula == null ? '' : celula);
    }

    function valorPdf(valor) {
        return textoPdf(moeda(valor).replace('R$ ', ''));
    }

    function agrupar(registros) {
        var mapa = {};
        (registros || []).forEach(function (item) {
            var cc1 = String(item.cc1_nome || '').trim() || 'Sem CC1';
            var cc2 = String(item.cc2_nome || '').trim() || 'Sem CC2';
            if (!mapa[cc1]) { mapa[cc1] = {}; }
            if (!mapa[cc1][cc2]) { mapa[cc1][cc2] = []; }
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
        var grupos = Object.keys(mapa).sort(function (a, b) {
            return a.localeCompare(b, 'pt-BR');
        }).map(function (nomeCc1) {
            var totalCc1 = 0;
            var receber = ehReceber(nomeCc1);
            var cc2Lista = Object.keys(mapa[nomeCc1]).sort(function (a, b) {
                return a.localeCompare(b, 'pt-BR');
            }).map(function (nomeCc2) {
                var itens = ordenarRegistros(mapa[nomeCc1][nomeCc2]);
                var totalCc2 = 0;
                itens.forEach(function (item) {
                    var valorItem = Number(item.valor) || 0;
                    var status = String(item.status_pagamento || '').toLowerCase();
                    if (status === 'removido') {
                        removido += valorItem;
                        return;
                    }
                    totalCc2 += valorItem;
                    if (receber) {
                        if (status === 'em_atraso') { atrasoReceber += valorItem; }
                        else if (status === 'pagamento_suspenso') { suspensoReceber += valorItem; }
                        else if (status !== 'pago') { pendenteReceber += valorItem; }
                    } else if (status === 'pago') { pagoPagar += valorItem; }
                    else if (status === 'em_atraso') { atrasoPagar += valorItem; }
                    else if (status === 'pagamento_suspenso') { suspensoPagar += valorItem; }
                    else { pendentePagar += valorItem; }
                });
                totalCc1 += totalCc2;
                return { nome: nomeCc2, total: totalCc2, itens: itens };
            });
            if (receber) { valoresReceber += totalCc1; }
            else {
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

    function resumoAgrupamento(agrupado) {
        var body = [];
        (agrupado.grupos || []).forEach(function (grupoCc1) {
            body.push([
                { content: textoPdf('CC1: ' + grupoCc1.nome), styles: estiloTitulo() },
                { content: valorPdf(grupoCc1.total), styles: estiloTitulo({ halign: 'right' }) }
            ]);
            (grupoCc1.cc2 || []).forEach(function (grupoCc2) {
                body.push([
                    { content: textoPdf('CC2: ' + grupoCc2.nome), styles: estiloTitulo({ cellPadding: padding({ left: escala(10) }) }) },
                    { content: valorPdf(grupoCc2.total), styles: estiloTitulo({ halign: 'right' }) }
                ]);
            });
        });
        body.push([
            { content: 'VALORES A PAGAR', styles: estiloTitulo() },
            { content: valorPdf(agrupado.totalGeral), styles: estiloTitulo({ halign: 'right' }) }
        ]);
        body.push([
            { content: 'VALORES A RECEBER', styles: estiloTitulo() },
            { content: valorPdf(agrupado.valores_receber), styles: estiloTitulo({ halign: 'right' }) }
        ]);
        body.push([
            { content: 'SALDO DO MES', styles: estiloTitulo() },
            { content: valorPdf(agrupado.saldo), styles: estiloTitulo({ halign: 'right' }) }
        ]);
        return body;
    }

    function linhasDetalhe(agrupado) {
        var body = [];
        (agrupado.grupos || []).forEach(function (grupoCc1) {
            body.push([
                { content: textoPdf('CC1: ' + grupoCc1.nome), colSpan: 5, styles: estiloTitulo() },
                { content: '', styles: estiloTitulo() },
                { content: valorPdf(grupoCc1.total), styles: estiloTitulo({ halign: 'right' }) }
            ]);
            (grupoCc1.cc2 || []).forEach(function (grupoCc2) {
                body.push([
                    { content: textoPdf('CC2: ' + grupoCc2.nome), colSpan: 5, styles: estiloTitulo() },
                    { content: '', styles: estiloTitulo() },
                    { content: valorPdf(grupoCc2.total), styles: estiloTitulo({ halign: 'right' }) }
                ]);
                (grupoCc2.itens || []).forEach(function (item) {
                    var valorPago = item.valor_pago == null || item.valor_pago === '' ? '' : valorPdf(item.valor_pago);
                    body.push([
                        textoPdf(item.data_pagamento || ''),
                        textoPdf(item.descricao || ''),
                        textoPdf(item.status_pagamento_nome || item.status_pagamento || ''),
                        textoPdf(item.cc3_nome || ''),
                        textoPdf(item.data_previsao || ''),
                        valorPago,
                        valorPdf(item.valor)
                    ]);
                });
            });
        });
        body.push([
            { content: 'VALORES A PAGAR', colSpan: 5, styles: estiloTitulo() },
            { content: '', styles: estiloTitulo() },
            { content: valorPdf(agrupado.totalGeral), styles: estiloTitulo({ halign: 'right' }) }
        ]);
        body.push([
            { content: 'VALORES A RECEBER', colSpan: 5, styles: estiloTitulo() },
            { content: '', styles: estiloTitulo() },
            { content: valorPdf(agrupado.valores_receber), styles: estiloTitulo({ halign: 'right' }) }
        ]);
        body.push([
            { content: 'SALDO DO MES', colSpan: 5, styles: estiloTitulo() },
            { content: '', styles: estiloTitulo() },
            { content: valorPdf(agrupado.saldo), styles: estiloTitulo({ halign: 'right' }) }
        ]);
        return body;
    }

    function emitidoAgora() {
        var agora = new Date();
        var pad = function (numero) { return String(numero).padStart(2, '0'); };
        return pad(agora.getDate()) + '/' + pad(agora.getMonth() + 1) + '/' + agora.getFullYear() + ' ' + pad(agora.getHours()) + ':' + pad(agora.getMinutes());
    }

    function paginaAtual(doc) {
        return (doc.internal.getCurrentPageInfo() || {}).pageNumber || doc.internal.getNumberOfPages();
    }

    function topo() { return escala(36); }

    function traco(doc) {
        doc.setDrawColor(190, 190, 190);
        doc.setLineWidth(escala(0.3));
    }

    function faixa(doc, margem, pageW, titulo) {
        var cor = creme();
        var y = topo();
        doc.setFillColor(cor[0], cor[1], cor[2]);
        doc.rect(0, y, pageW, escala(12), 'F');
        doc.setTextColor(0, 0, 0);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fonteTitulo());
        doc.text(textoPdf(titulo || ''), margem, y + escala(8));
        traco(doc);
        doc.line(margem, y + escala(11), pageW - margem, y + escala(11));
    }

    function rodape(doc, margem, pageW, pageH, pagina, emitido) {
        traco(doc);
        doc.line(margem, pageH - escala(12), pageW - margem, pageH - escala(12));
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(fonteCorpo());
        doc.setTextColor(0, 0, 0);
        if (pagina === 1) {
            doc.text('Data de geracao: ' + emitido, pageW - margem, pageH - escala(8), { align: 'right' });
            return;
        }
        doc.text('Pagina ' + pagina, pageW / 2, pageH - escala(8), { align: 'center' });
    }

    function capa(doc, margem, pageW, pageH, emitido) {
        var centro = pageW / 2;
        var cor = creme();
        var y = 165;
        doc.setFillColor(cor[0], cor[1], cor[2]);
        doc.rect(margem, y - escala(10), pageW - (margem * 2), escala(40), 'F');
        doc.setTextColor(0, 0, 0);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fonteTitulo());
        doc.text('RELATORIO DE PREVISAO DE CUSTOS', centro, y, { align: 'center' });
        traco(doc);
        doc.line(margem + escala(8), y + escala(2.5), pageW - margem - escala(8), y + escala(2.5));
        y += escala(12);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fonteTitulo());
        doc.text('Kieling Solucoes Inteligentes', centro, y, { align: 'center' });
        traco(doc);
        doc.line(margem + escala(8), y + escala(2.5), pageW - margem - escala(8), y + escala(2.5));
        y += escala(12);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fonteTitulo());
        doc.text(textoPdf('PERIODO: ' + periodoAtual), centro, y, { align: 'center' });
        traco(doc);
        doc.line(margem + escala(8), y + escala(2.5), pageW - margem - escala(8), y + escala(2.5));
        rodape(doc, margem, pageW, pageH, 1, emitido);
    }

    function quadro(doc, agrupado, startY, margem, pageW) {
        var tabelaY = startY + escala(10);
        var margemTabela = topo() + escala(16);
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fonteTitulo());
        doc.setTextColor(0, 0, 0);
        doc.text('AGRUPAMENTO POR CC1 E CC2', margem + escala(3), startY + escala(6));
        traco(doc);
        doc.line(margem + escala(3), startY + escala(8), pageW - margem - escala(3), startY + escala(8));
        doc.autoTable({
            startY: tabelaY,
            body: resumoAgrupamento(agrupado),
            theme: 'plain',
            styles: {
                font: 'helvetica',
                fontSize: fonteCorpo(),
                cellPadding: padding({ right: escala(2), left: escala(2) }),
                overflow: 'linebreak',
                valign: 'middle',
                textColor: [0, 0, 0]
            },
            columnStyles: {
                0: { cellWidth: 'auto' },
                1: { cellWidth: escala(36), halign: 'right' }
            },
            margin: { left: margem + escala(2), right: margem + escala(2), top: margemTabela, bottom: margemTabela },
            didDrawCell: function (data) {
                if (data.section !== 'body' || data.column.index !== 0) { return; }
                if (textoCelula(data.cell && data.cell.raw).indexOf('CC1:') !== 0) { return; }
                traco(doc);
                doc.line(data.settings.margin.left, data.cell.y + data.row.height, pageW - data.settings.margin.right, data.cell.y + data.row.height);
            }
        });
        var fim = (doc.lastAutoTable && doc.lastAutoTable.finalY) ? doc.lastAutoTable.finalY : tabelaY;
        traco(doc);
        doc.setLineWidth(escala(0.45));
        doc.roundedRect(margem, startY, pageW - (margem * 2), Math.max(fim - startY + escala(3), escala(16)), escala(1.6), escala(1.6), 'S');
    }

    function ordenarGrafico(itens, totalReceber) {
        itens.sort(function (a, b) {
            if (b.valor !== a.valor) { return b.valor - a.valor; }
            return a.nome.localeCompare(b.nome, 'pt-BR');
        });
        var total = itens.reduce(function (acc, item) { return acc + item.valor; }, 0);
        totalReceber = Number(totalReceber) || 0;
        return {
            labels: itens.map(function (item) { return item.nome; }),
            valores: itens.map(function (item) { return item.valor; }),
            percentuais: itens.map(function (item) { return total > 0 ? (item.valor / total) * 100 : 0; }),
            total: Math.round(total * 100) / 100,
            totalReceber: Math.round(totalReceber * 100) / 100
        };
    }

    function dadosCc1(agrupado) {
        var itens = [];
        (agrupado.grupos || []).forEach(function (grupo) {
            if (ehReceber(grupo.nome)) { return; }
            itens.push({ nome: String(grupo.nome || 'Sem CC1'), valor: Math.round((Number(grupo.total) || 0) * 100) / 100 });
        });
        return ordenarGrafico(itens, agrupado && agrupado.valores_receber);
    }

    function dadosCc2(agrupado) {
        var itens = [];
        (agrupado.grupos || []).forEach(function (grupoCc1) {
            if (ehReceber(grupoCc1.nome)) { return; }
            var nomeCc1 = String(grupoCc1.nome || 'Sem CC1');
            (grupoCc1.cc2 || []).forEach(function (grupoCc2) {
                itens.push({
                    nome: nomeCc1 + '/' + String(grupoCc2.nome || 'Sem CC2'),
                    valor: Math.round((Number(grupoCc2.total) || 0) * 100) / 100
                });
            });
        });
        return ordenarGrafico(itens, agrupado && agrupado.valores_receber);
    }

    function linhasDashboard(dados) {
        var body = [];
        var labels = (dados && dados.labels) || [];
        labels.forEach(function (label, indice) {
            body.push([
                textoPdf(label),
                textoPdf(moeda(dados.valores[indice])),
                textoPdf(percentual(dados.percentuais[indice]))
            ]);
        });
        if (!labels.length) { return body; }
        var estiloDir = estiloTitulo({ halign: 'right' });
        body.push([
            { content: 'TOTAL', styles: estiloTitulo() },
            { content: textoPdf(moeda(dados.total)), styles: estiloDir },
            { content: '100,00%', styles: estiloDir }
        ]);
        return body;
    }

    function tabelaDashboard(doc, dados, tituloSecao, margemEsquerda, largura, pageW, pageH, emitido, inicioY) {
        var colunaResultado = Math.round(largura * 0.48 * 100) / 100;
        var colunaValor = Math.round(largura * 0.30 * 100) / 100;
        var colunaParticipacao = Math.round((largura - colunaResultado - colunaValor) * 100) / 100;
        doc.autoTable({
            startY: inicioY || (topo() + escala(12)),
            tableWidth: largura,
            head: [[
                { content: textoPdf(tituloSecao), colSpan: 3, styles: { halign: 'left' } }
            ], ['Resultado', 'Valor previsto', 'Participacao']],
            body: linhasDashboard(dados),
            theme: 'grid',
            styles: {
                font: 'helvetica',
                fontSize: fonteCorpo(),
                cellPadding: padding({ top: escala(0.8), right: escala(0.8), bottom: escala(0.8), left: escala(0.8) }),
                overflow: 'linebreak',
                valign: 'middle',
                textColor: [21, 34, 56],
                lineColor: [23, 162, 184],
                lineWidth: escala(0.25)
            },
            headStyles: {
                fillColor: creme(),
                textColor: [0, 0, 0],
                fontStyle: 'bold',
                fontSize: fonteCorpo(),
                halign: 'center',
                valign: 'middle',
                lineColor: [23, 162, 184],
                lineWidth: escala(0.25)
            },
            columnStyles: {
                0: { cellWidth: colunaResultado, halign: 'left' },
                1: { cellWidth: colunaValor, halign: 'right' },
                2: { cellWidth: colunaParticipacao, halign: 'right' }
            },
            margin: { left: margemEsquerda, right: Math.max(pageW - margemEsquerda - largura, 0), top: topo() + escala(12), bottom: escala(16) },
            didDrawPage: function () {
                faixa(doc, escala(14), pageW, 'DASHBOARD COMPARATIVO');
                rodape(doc, escala(14), pageW, pageH, paginaAtual(doc), emitido);
            }
        });
    }

    function dashboard(doc, agrupado, margem, pageW, pageH, emitido) {
        var cc1 = dadosCc1(agrupado);
        var cc2 = dadosCc2(agrupado);
        var temCc1 = cc1 && cc1.labels && cc1.labels.length;
        var temCc2 = cc2 && cc2.labels && cc2.labels.length;
        if (!temCc1 && !temCc2) { return; }
        doc.addPage();
        var pagina = doc.internal.getNumberOfPages();
        var inicio = topo() + escala(12);
        var gap = escala(3);
        var util = pageW - (margem * 2);
        var ladoALado = temCc1 && temCc2;
        var largura = ladoALado ? (util - gap) / 2 : util;
        if (temCc1) {
            tabelaDashboard(doc, cc1, 'CC1 | Sem Valores a Receber', margem, largura, pageW, pageH, emitido, inicio);
        }
        if (temCc2) {
            doc.setPage(pagina);
            tabelaDashboard(doc, cc2, 'CC2 | Sem Valores a Receber', ladoALado ? margem + largura + gap : margem, largura, pageW, pageH, emitido, inicio);
        }
    }

    function xml(valor) {
        return String(valor == null ? '' : valor)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function celulaTexto(texto, estilo) {
        return '<Cell' + (estilo ? ' ss:StyleID="' + estilo + '"' : '') + '><Data ss:Type="String">' + xml(texto) + '</Data></Cell>';
    }

    function celulaNumero(valor, estilo) {
        var numero = Math.round((Number(valor) || 0) * 100) / 100;
        return '<Cell ss:StyleID="' + (estilo || 'Moeda') + '"><Data ss:Type="Number">' + numero + '</Data></Cell>';
    }

    function linha(celulas) {
        return '<Row>' + celulas.join('') + '</Row>';
    }

    function excel(registros, resumo, idc, periodo) {
        resumo = resumo || {};
        var pagar = parseFloat(resumo.valores_pagar != null ? resumo.valores_pagar : (resumo.total || 0)) || 0;
        var receber = parseFloat(resumo.valores_receber || 0) || 0;
        var saldo = resumo.saldo != null && resumo.saldo !== '' ? parseFloat(resumo.saldo) : (receber - pagar);
        var linhas = [
            linha(['<Cell ss:MergeAcross="8" ss:StyleID="Titulo"><Data ss:Type="String">' + xml('Relatório de previsão de custos — ' + (periodo || periodoAtual)) + '</Data></Cell>']),
            linha([
                celulaTexto('Data previsão', 'Header'),
                celulaTexto('Descrição', 'Header'),
                celulaTexto('Status', 'Header'),
                celulaTexto('CC1', 'Header'),
                celulaTexto('CC2', 'Header'),
                celulaTexto('CC3', 'Header'),
                celulaTexto('Valor previsto', 'Header'),
                celulaTexto('Data pagamento', 'Header'),
                celulaTexto('Valor pago', 'Header')
            ])
        ];
        (registros || []).forEach(function (item) {
            var pago = item.valor_pago == null || item.valor_pago === ''
                ? celulaTexto('')
                : celulaNumero(item.valor_pago);
            linhas.push(linha([
                celulaTexto(item.data_pagamento || ''),
                celulaTexto(item.descricao || ''),
                celulaTexto(item.status_pagamento_nome || item.status_pagamento || ''),
                celulaTexto(item.cc1_nome || ''),
                celulaTexto(item.cc2_nome || ''),
                celulaTexto(item.cc3_nome || ''),
                celulaNumero(item.valor),
                celulaTexto(item.data_previsao || ''),
                pago
            ]));
        });
        linhas.push('<Row></Row>');
        [
            ['Valores a pagar', pagar],
            ['Valores a receber', receber],
            ['Saldo do mês', saldo],
            ['Valor pago', resumo.valor_pago],
            ['Valor pago a receber', resumo.valor_pago_receber]
        ].forEach(function (item) {
            linhas.push(linha([
                '<Cell ss:MergeAcross="5" ss:StyleID="TotalTxt"><Data ss:Type="String">' + xml(item[0]) + '</Data></Cell>',
                celulaNumero(item[1], 'TotalVal'),
                celulaTexto('', 'TotalTxt'),
                celulaTexto('', 'TotalTxt')
            ]));
        });
        var idcTexto = idc == null || idc === '' ? '' : percentual(idc);
        linhas.push(linha([
            '<Cell ss:MergeAcross="5" ss:StyleID="TotalTxt"><Data ss:Type="String">IDC</Data></Cell>',
            celulaTexto(idcTexto, 'TotalTxt'),
            celulaTexto('', 'TotalTxt'),
            celulaTexto('', 'TotalTxt')
        ]));
        var estilos = [
            '<Style ss:ID="Titulo"><Font ss:Bold="1" ss:Size="14" ss:Color="#000000"/></Style>',
            '<Style ss:ID="Header"><Font ss:Bold="1" ss:Color="#000000"/><Interior ss:Color="#D9E2F3" ss:Pattern="Solid"/></Style>',
            '<Style ss:ID="Moeda"><Font ss:Color="#000000"/><NumberFormat ss:Format="&quot;R$ &quot;#,##0.00"/></Style>',
            '<Style ss:ID="TotalTxt"><Font ss:Bold="1" ss:Color="#000000"/><Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/></Style>',
            '<Style ss:ID="TotalVal"><Font ss:Bold="1" ss:Color="#000000"/><Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/><NumberFormat ss:Format="&quot;R$ &quot;#,##0.00"/></Style>'
        ].join('');
        var larguras = [110, 240, 140, 150, 150, 140, 120, 110, 120];
        var tabela = [
            '<Worksheet ss:Name="Previsão de custo">',
            '<Table ss:ExpandedColumnCount="9" ss:ExpandedRowCount="' + linhas.length + '">'
        ];
        larguras.forEach(function (largura) {
            tabela.push('<Column ss:AutoFitWidth="0" ss:Width="' + largura + '"/>');
        });
        tabela.push(linhas.join(''));
        tabela.push('</Table></Worksheet>');
        return '<?xml version="1.0" encoding="UTF-8"?>' +
            '<?mso-application progid="Excel.Sheet"?>' +
            '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' +
            '<Styles>' + estilos + '</Styles>' +
            tabela.join('') +
            '</Workbook>';
    }

    function nome(periodo, extensao) {
        var agora = new Date();
        var pad = function (numero) { return String(numero).padStart(2, '0'); };
        var trecho = String(periodo || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-zA-Z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '')
            .slice(0, 48);
        return 'relatorio_previsao_custos_' + (trecho ? trecho + '_' : '') +
            agora.getFullYear() + '-' + pad(agora.getMonth() + 1) + '-' + pad(agora.getDate()) + '_' +
            pad(agora.getHours()) + '-' + pad(agora.getMinutes()) + '-' + pad(agora.getSeconds()) +
            '.' + extensao;
    }

    window.FinanceiroRelatorio = {
        pdf: function (registros, periodo) {
            if (!window.jspdf || !window.jspdf.jsPDF) {
                throw new Error('Biblioteca PDF não carregada. Recarregue a página.');
            }
            var linhas = (registros || []).slice();
            if (!linhas.length) {
                throw new Error('Nenhum registro na consulta para exportar.');
            }
            periodoAtual = String(periodo || '').trim() || 'Todos os períodos';
            var JsPDF = window.jspdf.jsPDF;
            var doc = new JsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
            var pageW = doc.internal.pageSize.getWidth();
            var pageH = doc.internal.pageSize.getHeight();
            var margem = escala(14);
            var inicioTabela = topo() + escala(16);
            var agrupado = agrupar(linhas);
            var emitido = emitidoAgora();
            capa(doc, margem, pageW, pageH, emitido);
            doc.addPage();
            faixa(doc, margem, pageW, 'AGRUPAMENTO POR CC1 E CC2');
            quadro(doc, agrupado, inicioTabela, margem, pageW);
            rodape(doc, margem, pageW, pageH, paginaAtual(doc), emitido);
            doc.addPage();
            doc.autoTable({
                startY: inicioTabela,
                head: [['Data previsao', 'Descricao', 'Status', 'CC3', 'Data pagamento', 'Valor pago', 'Valor previsto']],
                body: linhasDetalhe(agrupado),
                theme: 'plain',
                styles: {
                    font: 'helvetica',
                    fontSize: fonteCorpo(),
                    cellPadding: padding(),
                    overflow: 'linebreak',
                    valign: 'middle',
                    textColor: [0, 0, 0]
                },
                headStyles: {
                    fillColor: creme(),
                    textColor: [0, 0, 0],
                    fontStyle: 'bold',
                    fontSize: fonteTitulo()
                },
                columnStyles: {
                    0: { cellWidth: escala(24) },
                    1: { cellWidth: 'auto' },
                    2: { cellWidth: escala(22) },
                    3: { cellWidth: escala(24) },
                    4: { cellWidth: escala(24) },
                    5: { cellWidth: escala(24), halign: 'right' },
                    6: { cellWidth: escala(24), halign: 'right' }
                },
                margin: { left: margem, right: margem, top: inicioTabela, bottom: inicioTabela },
                didDrawCell: function (data) {
                    if (data.section !== 'body' || data.column.index !== 0) { return; }
                    traco(doc);
                    doc.line(data.settings.margin.left, data.cell.y + data.row.height, pageW - data.settings.margin.right, data.cell.y + data.row.height);
                },
                didDrawPage: function () {
                    faixa(doc, margem, pageW, 'DETALHAMENTO DOS EVENTOS');
                    rodape(doc, margem, pageW, pageH, paginaAtual(doc), emitido);
                }
            });
            dashboard(doc, agrupado, margem, pageW, pageH, emitido);
            return doc.output('blob');
        },
        excel: function (registros, resumo, idc, periodo) {
            if (!registros || !registros.length) {
                throw new Error('Nenhum registro na consulta para exportar.');
            }
            periodoAtual = String(periodo || '').trim() || 'Todos os períodos';
            return new Blob(['\ufeff' + excel(registros, resumo, idc, periodoAtual)], {
                type: 'application/vnd.ms-excel;charset=utf-8;'
            });
        },
        nome: nome
    };
})();
