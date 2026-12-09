    var routeGpsPesquisarHome = @json(Route::has('transportadora.gps.pesquisar') ? route('transportadora.gps.pesquisar') : '');
    var routeGpsTotaisHome = @json(Route::has('transportadora.gps.totais') ? route('transportadora.gps.totais') : '');
    var routeGpsAtualizarHome = @json(Route::has('transportadora.gps.atualizar') ? route('transportadora.gps.atualizar') : '');
    var totaisDisponiveisGpsHome = null;
    var totaisFontesGpsHome = null;
    var filtroCidadesGpsHome = null;
    var filtroFontesGpsHome = null;
    var cidadesGpsHome = [
        { id: 'alegrete', nome: 'Alegrete', lat: -29.7831, lng: -55.7919 },
        { id: 'quarai', nome: 'Quaraí', lat: -30.3875, lng: -56.4514 },
        { id: 'manoel_viana', nome: 'Manoel Viana', lat: -29.5892, lng: -55.4844 }
    ];
    var fontesGpsHome = [
        { id: 'Google', nome: 'Google' },
        { id: 'Nosso Guia', nome: 'Nosso Guia' },
        { id: 'GuiaPJ', nome: 'GuiaPJ' },
        { id: 'Inteligue', nome: 'Inteligue' },
        { id: 'CNPJ', nome: 'CNPJ' }
    ];
    var resultadosGpsHome = [];
    var indiceResultadoGps = 0;

    function visibilidadeBotaoGpsHome() {
        var comercial = typeof aberturaComercialHome !== 'undefined' && aberturaComercialHome;
        var mostrar = isGestaoTransportesHome
            && (consultaTransportesHome === 'manifestos' || consultaTransportesHome === 'manifesto_rte' || comercial)
            && !$('#painel-historico-home').hasClass('d-none');
        $('#btn-gps-home').toggleClass('d-none', !mostrar);
    }

    function nomeCidadeGpsHome(id) {
        var achada = cidadesGpsHome.filter(function (cidade) { return cidade.id === id; })[0];
        return achada ? achada.nome : id;
    }

    function textoGpsHome(valor) {
        return $('<div>').text(valor == null ? '' : valor).html();
    }

    function coordenadaGpsHome(valor) {
        var numero = Number(valor);
        return isFinite(numero) ? numero.toFixed(6) : '';
    }

    function buscaEnderecoGpsHome(empresa) {
        var endereco = empresa.endereco || '';
        var bairro = empresa.bairro || '';
        var partes = [];
        if (endereco) {
            partes.push(endereco);
        }
        if (bairro && endereco.toLowerCase().indexOf(bairro.toLowerCase()) === -1) {
            partes.push(bairro);
        }
        partes.push(empresa.cidade, 'RS', empresa.cep);
        var local = partes.filter(Boolean).join(', ');
        if (empresa.nome && local) {
            return empresa.nome + ', ' + local;
        }
        if (local) {
            return local;
        }
        if (endereco) {
            return endereco;
        }
        var lat = coordenadaGpsHome(empresa.lat);
        var lng = coordenadaGpsHome(empresa.lng);
        if (lat && lng) {
            return lat + ',' + lng;
        }
        return [empresa.nome, empresa.cidade, 'RS'].filter(Boolean).join(', ');
    }

    function urlMapaGoogleGpsHome(empresa) {
        return 'https://www.google.com/maps/embed?origin=mfe&pb=!1m3!2m1!1s' + encodeURIComponent(buscaEnderecoGpsHome(empresa)) + '!6i17';
    }

    function urlFotoGoogleGpsHome(empresa) {
        var lat = coordenadaGpsHome(empresa.lat);
        var lng = coordenadaGpsHome(empresa.lng);
        if (!lat || !lng) {
            return '';
        }
        return 'https://www.google.com/maps/embed?origin=mfe&pb=!6m6!1m5!2m2!1d' + lat + '!2d' + lng + '!4f0!5f0';
    }

    function limparPesquisaGpsHome() {
        $('#filtro-cidade-gps').val('');
        $('#filtro-nome-gps').val('');
        $('#filtro-bairro-gps').val('');
        $('#filtro-categoria-gps').val('');
        $('#filtro-fonte-gps').val('');
        $('#filtro-cep-gps').val('');
        resultadosGpsHome = [];
        indiceResultadoGps = 0;
        esconderResultadoGpsHome();
        esconderTotaisFiltroGpsHome();
    }

    function formatarTotalGpsHome(numero) {
        return Number(numero || 0).toLocaleString('pt-BR');
    }

    function htmlTotaisGpsHome(itens, contagem, encontrados, comTotal) {
        var html = '';
        var geral = 0;
        var geralFiltro = 0;
        if (encontrados) {
            html += '<div class="totais-gps-linha cabecalho"><span></span><span>Total</span><span class="totais-gps-filtro-num">Filtro</span></div>';
        }
        (itens || []).forEach(function (item) {
            var total = contagem && contagem[item.id] ? contagem[item.id] : 0;
            var achados = encontrados ? (encontrados[item.id] || 0) : null;
            geral += total;
            if (achados !== null) {
                geralFiltro += achados;
            }
            html += '<div class="totais-gps-linha"><span>' + textoGpsHome(item.nome) + '</span>' +
                '<span class="totais-gps-fixo">' + formatarTotalGpsHome(total) + '</span>' +
                '<span class="totais-gps-filtro-num">' + (achados === null ? '' : formatarTotalGpsHome(achados)) + '</span></div>';
        });
        if (comTotal) {
            html += '<div class="totais-gps-linha geral"><span>Total geral</span>' +
                '<span class="totais-gps-fixo">' + formatarTotalGpsHome(geral) + '</span>' +
                '<span class="totais-gps-filtro-num">' + (encontrados ? formatarTotalGpsHome(geralFiltro) : '') + '</span></div>';
        }
        return html;
    }

    function pintarTotaisGpsHome() {
        if (!totaisDisponiveisGpsHome) {
            return;
        }
        $('#totais-gps-disponiveis').html(htmlTotaisGpsHome(cidadesGpsHome, totaisDisponiveisGpsHome, filtroCidadesGpsHome, true));
        $('#totais-gps-fontes').html(htmlTotaisGpsHome(fontesGpsHome, totaisFontesGpsHome || {}, filtroFontesGpsHome, false));
    }

    function fontesDaEmpresaGpsHome(empresa) {
        var atual = empresa && empresa.fonte ? String(empresa.fonte).trim() : '';
        if (!atual) {
            atual = 'Google';
        }
        var conhecidas = {};
        fontesGpsHome.forEach(function (fonte) {
            conhecidas[fonte.id.toLowerCase()] = fonte.id;
        });
        var lista = [];
        atual.split(/\s+e\s+/i).forEach(function (parte) {
            var id = conhecidas[parte.trim().toLowerCase()];
            if (id && lista.indexOf(id) === -1) {
                lista.push(id);
            }
        });
        return lista;
    }

    function carregarTotaisGpsHome() {
        $('#totais-gps-home, #btn-atualizar-gps-home').removeClass('d-none');
        if (totaisDisponiveisGpsHome) {
            pintarTotaisGpsHome();
            return;
        }
        if (!routeGpsTotaisHome) {
            $('#totais-gps-disponiveis').text('Totais indisponíveis.');
            return;
        }
        $('#totais-gps-disponiveis').text('Carregando...');
        $.get(routeGpsTotaisHome)
            .done(function (resposta) {
                var contagem = {};
                var cidades = resposta && Array.isArray(resposta.cidades) ? resposta.cidades : [];
                cidades.forEach(function (cidade) {
                    contagem[cidade.id] = Number(cidade.total) || 0;
                });
                var fontes = {};
                (resposta && Array.isArray(resposta.fontes) ? resposta.fontes : []).forEach(function (fonte) {
                    fontes[fonte.id] = Number(fonte.total) || 0;
                });
                totaisDisponiveisGpsHome = contagem;
                totaisFontesGpsHome = fontes;
                pintarTotaisGpsHome();
            })
            .fail(function () {
                $('#totais-gps-disponiveis').text('Totais indisponíveis.');
            });
    }

    function ocultarTotaisGpsHome() {
        $('#totais-gps-home, #btn-atualizar-gps-home').addClass('d-none');
    }

    function mostrarTotaisFiltroGpsHome(empresas) {
        var cidades = {};
        var fontes = {};
        (empresas || []).forEach(function (empresa) {
            var id = empresa && empresa.cidade_id ? empresa.cidade_id : '';
            if (id) {
                cidades[id] = (cidades[id] || 0) + 1;
            }
            fontesDaEmpresaGpsHome(empresa).forEach(function (fonte) {
                fontes[fonte] = (fontes[fonte] || 0) + 1;
            });
        });
        filtroCidadesGpsHome = cidades;
        filtroFontesGpsHome = fontes;
        pintarTotaisGpsHome();
    }

    function esconderTotaisFiltroGpsHome() {
        filtroCidadesGpsHome = null;
        filtroFontesGpsHome = null;
        pintarTotaisGpsHome();
    }

    function esconderResultadoGpsHome() {
        $('#iframe-mapa-gps, #iframe-foto-gps').attr('src', 'about:blank');
        $('#corpo-resultado-gps').empty();
        $('#titulo-resultado-gps').text('');
        $('#resultado-gps-home').addClass('d-none');
    }

    function mostrarPainelGpsHome() {
        $('#painel-historico-home, #painel-cadastro-home, #painel-evolucao-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-rh-home, #painel-manifestar-entrega-home, #painel-comercial-home, #painel-material-comercial-home, #painel-declaracao-home').addClass('d-none');
        $('#painel-gps-home').removeClass('d-none');
        $('#btn-atualizar-cadastro-home, #btn-evolucao-grafica-home, #btn-importar-home, #btn-tratar-telefonia-home, #btn-sistemas-apoio-home, #btn-previsao-custo-home, #btn-gps-home, #btn-rh-home, #btn-manifestar-entrega-home, #btn-comercial-home').addClass('d-none');
        if (typeof aberturaComercialHome !== 'undefined' && aberturaComercialHome && typeof prepararAcoesFormularioComercialHome === 'function') {
            prepararAcoesFormularioComercialHome();
        } else {
            rotuloVoltarConsultaAtualHome();
            ilustracaoAcessoRapidoNfe('gps');
            $('#btn-voltar-historico-home').removeClass('d-none');
        }
        limparPesquisaGpsHome();
    }

    function textoContatoGps(valor) {
        return valor ? valor : 'Não informado';
    }

    function colunaFichaGpsHome(linhas) {
        var html = '<div class="ficha-gps-col">';
        linhas.forEach(function (linha) {
            var valor = linha[1] ? linha[1] : 'Não informado';
            html += '<div><strong>' + textoGpsHome(linha[0]) + ':</strong> ' + textoGpsHome(valor) + '</div>';
        });
        html += '</div>';
        return html;
    }

    function fichaEmpresaGpsHome(empresa) {
        var html = '<div class="ficha-gps">';
        html += colunaFichaGpsHome([
            ['Empresa', empresa.nome],
            ['Categoria', empresa.categoria],
            ['Cidade', empresa.cidade],
            ['Bairro', empresa.bairro]
        ]);
        html += colunaFichaGpsHome([
            ['Endereço', empresa.endereco],
            ['CEP', empresa.cep],
            ['Telefone', textoContatoGps(empresa.telefone)],
            ['E-mail', textoContatoGps(empresa.email)]
        ]);
        html += '</div>';
        if (empresa.cnpj) {
            html += '<div class="ficha-gps-extra"><strong>CNPJ:</strong> ' + textoGpsHome(empresa.cnpj) + '</div>';
        }
        if (empresa.razao && empresa.razao.toLowerCase() !== String(empresa.nome || '').toLowerCase()) {
            html += '<div class="ficha-gps-extra"><strong>Razão social:</strong> ' + textoGpsHome(empresa.razao) + '</div>';
        }
        if (empresa.situacao && empresa.situacao !== 'ATIVA') {
            html += '<div class="ficha-gps-extra"><strong>Situação:</strong> ' + textoGpsHome(empresa.situacao) + '</div>';
        }
        html += '<div class="ficha-gps-extra"><strong>Cadastro:</strong> ' + textoGpsHome(empresa.fonte || 'Google') + '</div>';
        if (empresa.nome_contato) {
            html += '<div class="ficha-gps-extra"><strong>Contato:</strong> ' + textoGpsHome(empresa.nome_contato) + '</div>';
        }
        return html;
    }

    function mostrarLocalGoogleGps(empresa) {
        if (!empresa) {
            return;
        }
        $('#iframe-mapa-gps').attr('src', urlMapaGoogleGpsHome(empresa));
        var foto = urlFotoGoogleGpsHome(empresa);
        if (foto) {
            $('#sem-foto-gps').addClass('d-none');
            $('#iframe-foto-gps').removeClass('d-none').attr('src', foto);
        } else {
            $('#iframe-foto-gps').addClass('d-none').attr('src', 'about:blank');
            $('#sem-foto-gps').removeClass('d-none');
        }
    }

    function selecionarResultadoGpsHome(indice) {
        indiceResultadoGps = indice;
        var empresa = resultadosGpsHome[indice];
        $('#corpo-resultado-gps .empresa-gps').removeClass('selecionada');
        $('#corpo-resultado-gps .empresa-gps').eq(indice).addClass('selecionada');
        if (empresa) {
            $('#ficha-resultado-gps').html(fichaEmpresaGpsHome(empresa));
            mostrarLocalGoogleGps(empresa);
        }
    }

    function mostrarResultadoGpsHome(resposta) {
        resultadosGpsHome = resposta && Array.isArray(resposta.empresas) ? resposta.empresas : [];
        indiceResultadoGps = 0;
        var total = resposta && resposta.total != null ? Number(resposta.total) : resultadosGpsHome.length;
        var titulo = resultadosGpsHome.length === 1
            ? '1 empresa encontrada'
            : resultadosGpsHome.length + ' empresas encontradas';
        if (total > resultadosGpsHome.length) {
            titulo = resultadosGpsHome.length + ' de ' + formatarTotalGpsHome(total) + ' empresas. Refine o nome, o bairro ou o CEP para localizar as demais no mapa.';
        } else if (resposta && resposta.message && !resultadosGpsHome.length) {
            titulo = resposta.message;
        }
        $('#titulo-resultado-gps').text(titulo);
        mostrarTotaisFiltroGpsHome(resultadosGpsHome);

        if (!resultadosGpsHome.length) {
            $('#corpo-resultado-gps').html('<p class="mb-0">Nenhuma empresa encontrada para esta pesquisa.</p>');
            $('#resultado-gps-home').removeClass('d-none');
            return;
        }

        var lista = '';
        resultadosGpsHome.forEach(function (empresa, indice) {
            lista += '<div class="empresa-gps' + (indice === 0 ? ' selecionada' : '') + '" data-indice-gps="' + indice + '">' +
                '<div class="nome">' + textoGpsHome(empresa.nome) + '</div>' +
                '<div class="contato">' + textoGpsHome(empresa.fonte || 'Google') + '</div>' +
                (empresa.cnpj ? '<div class="contato">CNPJ: ' + textoGpsHome(empresa.cnpj) + '</div>' : '') +
                '<div class="contato">' + textoGpsHome([empresa.cidade, empresa.bairro].filter(Boolean).join(' · ')) + '</div>' +
                '<div class="contato">Tel: ' + textoGpsHome(textoContatoGps(empresa.telefone)) + '</div>' +
                '<div class="contato">E-mail: ' + textoGpsHome(textoContatoGps(empresa.email)) + '</div>' +
            '</div>';
        });
        $('#corpo-resultado-gps').html(
            '<div class="resultado-gps-corpo">' +
                '<div class="resultado-gps-lista">' + lista + '</div>' +
                '<div class="resultado-gps-detalhe">' +
                    '<div id="ficha-resultado-gps">' + fichaEmpresaGpsHome(resultadosGpsHome[0]) + '</div>' +
                    '<div class="mapa-resultado-gps">' +
                        '<div class="mapa-google-gps">' +
                            '<div class="rotulo">Localização pelo endereço cadastrado</div>' +
                            '<iframe id="iframe-mapa-gps" title="Localização no Google Maps" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>' +
                        '</div>' +
                        '<div class="mapa-google-gps">' +
                            '<div class="rotulo">Foto do local</div>' +
                            '<iframe id="iframe-foto-gps" title="Foto do local no Google Maps" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>' +
                            '<div id="sem-foto-gps" class="sem-foto d-none">Foto do local não disponível para esta empresa.</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>'
        );
        mostrarLocalGoogleGps(resultadosGpsHome[0]);
        $('#resultado-gps-home').removeClass('d-none');
        var bloco = document.getElementById('resultado-gps-home');
        if (bloco && bloco.scrollIntoView) {
            bloco.scrollIntoView({ block: 'nearest' });
        }
    }

    $('#btn-gps-home').on('click', function () {
        mostrarPainelGpsHome();
    });

    $('#btn-limpar-gps').on('click', function () {
        limparPesquisaGpsHome();
    });

    $('#filtro-cep-gps').on('input', function () {
        var digitos = $(this).val().replace(/\D/g, '').slice(0, 8);
        if (digitos.length > 5) {
            digitos = digitos.slice(0, 5) + '-' + digitos.slice(5);
        }
        $(this).val(digitos);
    });

    $('#form-pesquisa-gps').on('submit', function (evento) {
        evento.preventDefault();
        var cidade = $('#filtro-cidade-gps').val() || '';
        var nome = $.trim($('#filtro-nome-gps').val());
        var bairro = $.trim($('#filtro-bairro-gps').val());
        var categoria = $('#filtro-categoria-gps').val() || '';
        var fonte = $('#filtro-fonte-gps').val() || '';
        var cep = ($('#filtro-cep-gps').val() || '').replace(/\D/g, '');
        if (!cidade && !nome && !bairro && !categoria && !fonte && !cep) {
            alert('Informe ao menos um filtro: cidade, empresa, bairro, categoria, fonte ou CEP.');
            return;
        }
        if (!routeGpsPesquisarHome) {
            alert('Rota da pesquisa não encontrada.');
            return;
        }
        var $botao = $('#btn-pesquisar-gps');
        var htmlBotao = $botao.html();
        $botao.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Pesquisando...');
        $.ajax({
            url: routeGpsPesquisarHome,
            type: 'GET',
            timeout: 60000,
            data: {
                cidade_id: cidade,
                nome: nome,
                bairro: bairro,
                categoria: categoria,
                fonte: fonte,
                cep: cep
            },
            success: function (resposta) {
                mostrarResultadoGpsHome(resposta || {});
            },
            error: function (xhr, status) {
                var mensagem = xhr && xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Não foi possível pesquisar.';
                if (status === 'timeout') {
                    mensagem = 'A pesquisa demorou demais. Informe o nome, o bairro ou o CEP para reduzir a lista.';
                }
                alert(mensagem);
            },
            complete: function () {
                $botao.prop('disabled', false).html(htmlBotao);
            }
        });
    });

    $('#resultado-gps-home').on('click', '.empresa-gps', function () {
        selecionarResultadoGpsHome(parseInt($(this).attr('data-indice-gps'), 10) || 0);
    });

    var atualizacaoGpsRodando = false;
    var inicioAtualizacaoGps = 0;
    var timerAtualizacaoGps = null;

    function duracaoAtualizacaoGps(segundos) {
        segundos = Math.max(0, Math.floor(Number(segundos) || 0));
        var minutos = Math.floor(segundos / 60);
        var segs = segundos % 60;
        if (minutos > 0) {
            return minutos + 'min ' + String(segs).padStart(2, '0') + 's';
        }
        return segs + 's';
    }

    function htmlFontesAtualizacaoGps(fontes) {
        var html = '';
        (fontes || []).forEach(function (fonte) {
            var pct = Math.max(0, Math.min(100, Number(fonte.percentual) || 0));
            var classe = pct >= 100 ? 'bg-success' : 'bg-info progress-bar-animated';
            html += '<div class="mb-2">' +
                '<div class="d-flex justify-content-between"><strong>' + textoGpsHome(fonte.nome) + '</strong><span>' + Math.round(pct) + '%</span></div>' +
                '<div class="progress" style="height: 18px;">' +
                    '<div class="progress-bar progress-bar-striped ' + classe + '" style="width: ' + pct + '%;">' + Math.round(pct) + '%</div>' +
                '</div>' +
            '</div>';
        });
        return html;
    }

    function pintarAtualizacaoGps(resposta) {
        var fontes = resposta && Array.isArray(resposta.fontes) ? resposta.fontes : [];
        $('#prog-gps-fontes').html(htmlFontesAtualizacaoGps(fontes));
        var soma = 0;
        fontes.forEach(function (fonte) {
            soma += Math.max(0, Math.min(100, Number(fonte.percentual) || 0));
        });
        var medio = fontes.length ? soma / fontes.length : 0;
        var decorrido = inicioAtualizacaoGps ? (Date.now() - inicioAtualizacaoGps) / 1000 : 0;
        var estimado = medio > 1 ? Math.max(decorrido, decorrido / (medio / 100)) : 25 * 60;
        var restante = Math.max(0, estimado - decorrido);
        $('#prog-gps-estimado').text(duracaoAtualizacaoGps(estimado));
        $('#prog-gps-decorrido').text(duracaoAtualizacaoGps(decorrido));
        $('#prog-gps-restante-pct').text(Math.max(0, Math.round(100 - medio)) + '%');
        $('#prog-gps-restante-tempo').text(duracaoAtualizacaoGps(restante));
        $('#prog-gps-status').text(resposta && resposta.status ? resposta.status : 'Revisando fontes...');
    }

    function encerrarAtualizacaoGps(sucesso) {
        atualizacaoGpsRodando = false;
        if (timerAtualizacaoGps) {
            clearInterval(timerAtualizacaoGps);
            timerAtualizacaoGps = null;
        }
        $('#btn-atualizar-gps-home').prop('disabled', false).html('<i class="fas fa-sync-alt me-1"></i>Atualizar GPS');
        setTimeout(function () {
            $('#modalProgressoGps').modal('hide');
            if (sucesso) {
                totaisDisponiveisGpsHome = null;
                totaisFontesGpsHome = null;
                if (!$('#painel-gps-home').hasClass('d-none')) {
                    carregarTotaisGpsHome();
                    if (!$('#resultado-gps-home').hasClass('d-none')) {
                        $('#form-pesquisa-gps').trigger('submit');
                    }
                }
            }
        }, 700);
    }

    function passoAtualizacaoGps(reiniciar) {
        $.ajax({
            url: routeGpsAtualizarHome,
            type: 'POST',
            timeout: 90000,
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                reiniciar: reiniciar ? '1' : '0'
            },
            success: function (resposta) {
                if (!atualizacaoGpsRodando) {
                    return;
                }
                pintarAtualizacaoGps(resposta || {});
                if (resposta && resposta.concluido) {
                    pintarAtualizacaoGps(resposta);
                    encerrarAtualizacaoGps(true);
                    return;
                }
                passoAtualizacaoGps(false);
            },
            error: function () {
                $('#prog-gps-status').text('Não foi possível concluir a atualização.');
                encerrarAtualizacaoGps(false);
            }
        });
    }

    $('#btn-atualizar-gps-home').on('click', function () {
        if (atualizacaoGpsRodando || !routeGpsAtualizarHome) {
            return;
        }
        atualizacaoGpsRodando = true;
        inicioAtualizacaoGps = Date.now();
        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Atualizar GPS');
        $('#prog-gps-fontes').html(htmlFontesAtualizacaoGps([
            { nome: 'Google', percentual: 0 },
            { nome: 'Nosso Guia', percentual: 0 },
            { nome: 'GuiaPJ', percentual: 0 },
            { nome: 'Inteligue', percentual: 0 },
            { nome: 'CNPJ', percentual: 0 }
        ]));
        $('#prog-gps-estimado').text('25min 00s');
        $('#prog-gps-decorrido').text('0s');
        $('#prog-gps-restante-pct').text('100%');
        $('#prog-gps-restante-tempo').text('25min 00s');
        $('#prog-gps-status').text('Preparando atualização...');
        $('#modalProgressoGps').appendTo(document.body).modal('show');
        if (timerAtualizacaoGps) {
            clearInterval(timerAtualizacaoGps);
        }
        timerAtualizacaoGps = setInterval(function () {
            var decorrido = (Date.now() - inicioAtualizacaoGps) / 1000;
            $('#prog-gps-decorrido').text(duracaoAtualizacaoGps(decorrido));
        }, 250);
        passoAtualizacaoGps(true);
    });
