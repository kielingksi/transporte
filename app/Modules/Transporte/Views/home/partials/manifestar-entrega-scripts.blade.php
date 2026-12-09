    var routeManifestarEntregaHome = @json(Route::has('transportadora.manifestos.entregas') ? route('transportadora.manifestos.entregas') : '');

    function visibilidadeBotaoManifestarEntregaHome() {
        var mostrar = isGestaoTransportesHome
            && (consultaTransportesHome === 'manifestos' || consultaTransportesHome === 'manifesto_rte')
            && !(typeof aberturaComercialHome !== 'undefined' && aberturaComercialHome)
            && !$('#painel-historico-home').hasClass('d-none');
        $('#btn-manifestar-entrega-home').toggleClass('d-none', !mostrar);
    }

    function textoEntregaHome(valor) {
        return $('<div>').text(valor == null ? '' : valor).html();
    }

    function mostrarPainelManifestarEntregaHome() {
        $('#painel-historico-home, #painel-cadastro-home, #painel-evolucao-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-gps-home, #painel-comercial-home, #painel-material-comercial-home, #painel-declaracao-home, #painel-rh-home').addClass('d-none');
        $('#painel-manifestar-entrega-home').removeClass('d-none');
        $('#btn-atualizar-cadastro-home, #btn-evolucao-grafica-home, #btn-importar-home, #btn-tratar-telefonia-home, #btn-sistemas-apoio-home, #btn-previsao-custo-home, #btn-gps-home, #btn-rh-home, #btn-manifestar-entrega-home, #btn-comercial-home').addClass('d-none');
        rotuloVoltarConsultaAtualHome();
        ilustracaoAcessoRapidoNfe('historico');
        $('#btn-voltar-historico-home').removeClass('d-none');
        carregarManifestarEntregaHome();
    }

    function preencherSelectEntregaHome(seletor, itens, rotuloVazio) {
        var $select = $(seletor);
        var atual = String($select.val() || '');
        var html = '<option value="">' + textoEntregaHome(rotuloVazio) + '</option>';
        (Array.isArray(itens) ? itens : []).forEach(function(item) {
            html += '<option value="' + textoEntregaHome(item) + '">' + textoEntregaHome(item) + '</option>';
        });
        $select.html(html);
        if (atual && $select.find('option').filter(function() { return this.value === atual; }).length) {
            $select.val(atual);
        }
    }

    function preencherEmpresasEntregaHome(empresas) {
        preencherSelectEntregaHome('#filtro-empresa-entrega-home', empresas, 'Todas');
    }

    function preencherDestinosEntregaHome(destinos) {
        preencherSelectEntregaHome('#filtro-destino-entrega-home', destinos, 'Todos');
    }

    function formatarKmEntregaHome(valor) {
        if (valor == null || valor === '') {
            return '';
        }
        var numero = Number(valor);
        if (!isFinite(numero)) {
            return '';
        }
        return numero.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' km';
    }

    var entregasConsultaHome = [];
    var origemRotaEntregaHome = { lat: -29.8026923, lng: -55.8050301, texto: 'Rua Nilo Milano, 122, Bairro Lara, Alegrete, RS' };

    function carregarManifestarEntregaHome() {
        var $corpo = $('#tabela-manifestar-entrega-home tbody');
        $corpo.html('<tr><td colspan="15" class="text-center text-muted"><i class="fas fa-spinner fa-spin me-1"></i>Carregando entregas...</td></tr>');
        $('#resumo-entrega-home').text('');
        if (!routeManifestarEntregaHome) {
            $corpo.html('<tr><td colspan="12" class="text-center text-danger">Rota de entrega não encontrada.</td></tr>');
            return;
        }
        $.ajax({
            url: routeManifestarEntregaHome,
            type: 'GET',
            data: {
                empresa: $('#filtro-empresa-entrega-home').val() || '',
                destino: $('#filtro-destino-entrega-home').val() || '',
                data_chegada: $('#filtro-chegada-entrega-home').val() || ''
            },
            success: function(response) {
                if (!response || !response.success) {
                    $corpo.html('<tr><td colspan="15" class="text-center text-danger">' + textoEntregaHome((response && response.message) || 'Erro ao carregar as entregas.') + '</td></tr>');
                    return;
                }
                preencherEmpresasEntregaHome(response.empresas);
                preencherDestinosEntregaHome(response.destinos);
                var dados = Array.isArray(response.dados) ? response.dados : [];
                entregasConsultaHome = dados;
                $('#marcar-todos-entrega-home').prop('checked', false);
                atualizarBotaoRotaEntregaHome();
                var resumo = dados.length + ' registro' + (dados.length === 1 ? '' : 's') + ' · ' + (response.localizados || 0) + ' com endereço · ' + (response.identificados_cnpj || 0) + ' com CNPJ da Receita Federal';
                $('#resumo-entrega-home').text(resumo);
                if (!dados.length) {
                    $corpo.html('<tr><td colspan="15" class="text-center text-muted">Nenhum registro importado para este filtro.</td></tr>');
                    return;
                }
                var html = '';
                dados.forEach(function(item) {
                    html += '<tr>' +
                        '<td style="text-align: center;"><input type="checkbox" class="marcar-entrega-home" value="' + textoEntregaHome(item.id) + '"></td>' +
                        '<td>' + textoEntregaHome(item.ordem) + '</td>' +
                        '<td>' + textoEntregaHome(item.data_chegada) + '</td>' +
                        '<td>' + textoEntregaHome(item.destinatario) + '</td>' +
                        '<td>' + textoEntregaHome(item.destino) + '</td>' +
                        '<td title="' + textoEntregaHome(item.razao_social || '') + '">' + textoEntregaHome(item.endereco || 'Não localizado') + '</td>' +
                        '<td style="text-align: right; white-space: nowrap;">' + textoEntregaHome(formatarKmEntregaHome(item.distancia_km)) + '</td>' +
                        '<td>' + textoEntregaHome(item.bairro || '') + '</td>' +
                        '<td>' + textoEntregaHome(item.cnpj || '') + '</td>' +
                        '<td>' + textoEntregaHome(item.telefone || '') + '</td>' +
                        '<td>' + textoEntregaHome(item.email || '') + '</td>' +
                        '<td>' + textoEntregaHome(item.nota_fiscal) + '</td>' +
                        '<td>' + textoEntregaHome(item.numero_ctrc) + '</td>' +
                        '<td>' + textoEntregaHome(item.volume) + '</td>' +
                        '<td style="text-align: right;">' + formatarMoedaHome(item.valor_frete) + '</td>' +
                    '</tr>';
                });
                $corpo.html(html);
            },
            error: function(xhr) {
                var mensagem = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao carregar as entregas.';
                $corpo.html('<tr><td colspan="15" class="text-center text-danger">' + textoEntregaHome(mensagem) + '</td></tr>');
            }
        });
    }

    $('#btn-manifestar-entrega-home').on('click', function() {
        mostrarPainelManifestarEntregaHome();
    });

    function atualizarBotaoRotaEntregaHome() {
        $('#btn-criar-rota-entrega-home').prop('disabled', $('.marcar-entrega-home:checked').length === 0);
    }

    function distanciaKmEntregaHome(a, b) {
        var dLat = (b.lat - a.lat) * Math.PI / 180;
        var dLng = (b.lng - a.lng) * Math.PI / 180;
        var lat1 = a.lat * Math.PI / 180;
        var lat2 = b.lat * Math.PI / 180;
        var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 6371 * 2 * Math.asin(Math.min(1, Math.sqrt(h)));
    }

    function textoParadaEntregaHome(item) {
        if (item.lat != null && item.lng != null && !item.endereco) {
            return item.lat + ',' + item.lng;
        }
        var partes = [];
        if (item.endereco) {
            partes.push(item.endereco);
        }
        if (item.bairro) {
            partes.push(item.bairro);
        }
        if (item.destino && item.destino !== 'Sem destino') {
            partes.push(item.destino);
        }
        if (!partes.length && item.destinatario) {
            partes.push(item.destinatario);
        }
        partes.push('RS', 'Brasil');
        return partes.join(', ');
    }

    function ordenarRotaEntregaHome(marcados) {
        var comPonto = [];
        var semPonto = [];
        marcados.forEach(function(item) {
            var lat = Number(item.lat);
            var lng = Number(item.lng);
            if (isFinite(lat) && isFinite(lng)) {
                comPonto.push($.extend({}, item, { lat: lat, lng: lng }));
            } else {
                semPonto.push($.extend({}, item));
            }
        });
        var rota = [];
        var atual = origemRotaEntregaHome;
        while (comPonto.length) {
            var indice = 0;
            var menor = Infinity;
            comPonto.forEach(function(item, posicao) {
                var distancia = distanciaKmEntregaHome(atual, item);
                if (distancia < menor) {
                    menor = distancia;
                    indice = posicao;
                }
            });
            var escolhido = comPonto.splice(indice, 1)[0];
            escolhido.trecho_km = menor;
            rota.push(escolhido);
            atual = escolhido;
        }
        semPonto.forEach(function(item) {
            item.trecho_km = null;
            rota.push(item);
        });
        return rota;
    }

    function urlMapaRotaEntregaHome(rota) {
        var destino = rota.length ? textoParadaEntregaHome(rota[rota.length - 1]) : origemRotaEntregaHome.texto;
        var intermediarios = rota.slice(0, -1).slice(0, 9).map(textoParadaEntregaHome);
        var url = 'https://www.google.com/maps/dir/?api=1&travelmode=driving&origin=' + encodeURIComponent(origemRotaEntregaHome.texto) + '&destination=' + encodeURIComponent(destino);
        if (intermediarios.length) {
            url += '&waypoints=' + encodeURIComponent(intermediarios.join('|'));
        }
        return url;
    }

    function urlMapaEmbutidoRotaEntregaHome(rota) {
        var daddr = rota.slice(0, 10).map(textoParadaEntregaHome).join(' to:');
        return 'https://maps.google.com/maps?f=d&hl=pt-BR&saddr=' + encodeURIComponent(origemRotaEntregaHome.texto) + '&daddr=' + encodeURIComponent(daddr) + '&output=embed';
    }

    function abrirRotaEntregaHome() {
        var ids = {};
        $('.marcar-entrega-home:checked').each(function() {
            ids[String($(this).val())] = true;
        });
        var marcados = entregasConsultaHome.filter(function(item) {
            return ids[String(item.id)];
        });
        if (!marcados.length) {
            alert('Marque ao menos um registro para criar a rota.');
            return;
        }
        var rota = ordenarRotaEntregaHome(marcados);
        var acumulado = 0;
        var html = '<tr><td></td><td colspan="5">Partida: Rua Nilo Milano, 122, bairro Lara, Alegrete</td><td style="text-align:right;">0,00 km</td><td style="text-align:right;">0,00 km</td><td></td><td></td></tr>';
        rota.forEach(function(item, indice) {
            if (item.trecho_km != null) {
                acumulado += item.trecho_km;
            }
            html += '<tr>' +
                '<td>' + (indice + 1) + '</td>' +
                '<td>' + textoEntregaHome(item.destinatario) + '</td>' +
                '<td>' + textoEntregaHome(item.destino) + '</td>' +
                '<td>' + textoEntregaHome(item.endereco || 'Não localizado') + '</td>' +
                '<td>' + textoEntregaHome(item.bairro || '') + '</td>' +
                '<td>' + textoEntregaHome(item.telefone || '') + '</td>' +
                '<td style="text-align:right;">' + textoEntregaHome(formatarKmEntregaHome(item.trecho_km)) + '</td>' +
                '<td style="text-align:right;">' + textoEntregaHome(item.trecho_km == null ? '' : formatarKmEntregaHome(acumulado)) + '</td>' +
                '<td>' + textoEntregaHome(item.nota_fiscal) + '</td>' +
                '<td>' + textoEntregaHome(item.volume) + '</td>' +
            '</tr>';
        });
        var url = urlMapaRotaEntregaHome(rota);
        $('#resumo-rota-entrega-home').text('Partida na Rua Nilo Milano, 122, bairro Lara, Alegrete. ' + rota.length + ' entrega' + (rota.length === 1 ? '' : 's') + ' marcada' + (rota.length === 1 ? '' : 's') + '.');
        $('#total-rota-entrega-home').text('Percurso estimado: ' + formatarKmEntregaHome(acumulado));
        $('#tabela-rota-entrega-home tbody').html(html);
        $('#mapa-rota-entrega-home').attr('src', urlMapaEmbutidoRotaEntregaHome(rota));
        $('#btn-abrir-mapa-rota-entrega-home').attr('href', url);
        $('#modal-rota-entrega-home').modal('show');
    }

    $('#tabela-manifestar-entrega-home').on('change', '.marcar-entrega-home', function() {
        var todos = $('.marcar-entrega-home').length;
        var marcados = $('.marcar-entrega-home:checked').length;
        $('#marcar-todos-entrega-home').prop('checked', todos > 0 && marcados === todos);
        atualizarBotaoRotaEntregaHome();
    });

    $('#marcar-todos-entrega-home').on('change', function() {
        $('.marcar-entrega-home').prop('checked', $(this).prop('checked'));
        atualizarBotaoRotaEntregaHome();
    });

    $('#btn-criar-rota-entrega-home').on('click', function() {
        abrirRotaEntregaHome();
    });

    $('#btn-imprimir-rota-entrega-home').on('click', function() {
        window.print();
    });

    $('#modal-rota-entrega-home').on('hidden.bs.modal', function() {
        $('#mapa-rota-entrega-home').attr('src', 'about:blank');
    });

    $('#btn-buscar-entrega-home').on('click', function() {
        carregarManifestarEntregaHome();
    });

    $('#btn-limpar-entrega-home').on('click', function() {
        $('#filtro-empresa-entrega-home, #filtro-destino-entrega-home, #filtro-chegada-entrega-home').val('');
        carregarManifestarEntregaHome();
    });

    $('#filtro-empresa-entrega-home, #filtro-destino-entrega-home, #filtro-chegada-entrega-home').on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            carregarManifestarEntregaHome();
        }
    });
