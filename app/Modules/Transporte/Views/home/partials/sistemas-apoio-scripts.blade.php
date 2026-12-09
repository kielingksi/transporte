    var urlSistemasApoioIndexHome = @json(!empty($isGestaoTransportes) ? route('home.sistemas-apoio-transportes.index') : route('home.sistemas-apoio.index'));
    var urlSistemasApoioStoreHome = @json(!empty($isGestaoTransportes) ? route('home.sistemas-apoio-transportes.store') : route('home.sistemas-apoio.store'));
    var urlSistemasApoioUpdateHome = @json(!empty($isGestaoTransportes) ? route('home.sistemas-apoio-transportes.update', ['sistema' => '__ID__']) : route('home.sistemas-apoio.update', ['sistema' => '__ID__']));
    var urlSistemasApoioDestroyHome = @json(!empty($isGestaoTransportes) ? route('home.sistemas-apoio-transportes.destroy', ['sistema' => '__ID__']) : route('home.sistemas-apoio.destroy', ['sistema' => '__ID__']));
    var empresaUnicaSistemasApoioHome = @json(optional(($empresasGrafico ?? collect())->count() === 1 ? ($empresasGrafico ?? collect())->first() : null)->id);
    var sistemasApoioCarregadosHome = false;
    var logoAtualSistemaApoioHome = '';

    function urlSistemaApoioHome(rota, id) {
        return String(rota || '').replace('__ID__', encodeURIComponent(id));
    }

    function escapeHtmlSistemasApoioHome(valor) {
        return $('<div>').text(valor == null ? '' : String(valor)).html();
    }

    function mostrarAlertaSistemasApoioHome(tipo, mensagem, noModal) {
        var $alerta = noModal ? $('#alerta-modal-sistema-apoio-home') : $('#alerta-sistemas-apoio-home');
        if (!mensagem) {
            $alerta.addClass('d-none').text('');
            return;
        }
        $alerta
            .removeClass('d-none alert-success alert-danger')
            .addClass(tipo === 'success' ? 'alert-success' : 'alert-danger')
            .text(mensagem);
    }

    function atualizarPreviewLogoSistemaApoioHome(url) {
        if (url) {
            $('#sistema-apoio-logo-preview-home').attr('src', url);
            $('#sistema-apoio-logo-preview-wrap-home').removeClass('d-none');
            return;
        }
        $('#sistema-apoio-logo-preview-home').attr('src', '');
        $('#sistema-apoio-logo-preview-wrap-home').addClass('d-none');
    }

    function limparFormSistemasApoioHome() {
        $('#sistema-apoio-id-home').val('');
        $('#sistema-apoio-nome-home').val('');
        $('#sistema-apoio-link-home').val('');
        $('#sistema-apoio-login-home').val('');
        $('#sistema-apoio-senha-home').val('');
        $('#sistema-apoio-descricao-home').val('');
        $('#sistema-apoio-logo-home').val('');
        logoAtualSistemaApoioHome = '';
        atualizarPreviewLogoSistemaApoioHome('');
        if (empresaUnicaSistemasApoioHome) {
            $('#sistema-apoio-empresa-home').val(String(empresaUnicaSistemasApoioHome));
        } else if (!$('#sistema-apoio-empresa-home').prop('disabled')) {
            $('#sistema-apoio-empresa-home').val('');
        }
    }

    function preencherFormSistemasApoioHome(sistema) {
        $('#sistema-apoio-id-home').val(sistema.id || '');
        $('#sistema-apoio-empresa-home').val(String(sistema.id_empresa || empresaUnicaSistemasApoioHome || ''));
        $('#sistema-apoio-nome-home').val(sistema.nome_sistema || '');
        $('#sistema-apoio-link-home').val(sistema.link_sistema || '');
        $('#sistema-apoio-login-home').val(sistema.login || '');
        $('#sistema-apoio-senha-home').val(sistema.senha || '');
        $('#sistema-apoio-descricao-home').val(sistema.descricao_sistema || '');
        $('#sistema-apoio-logo-home').val('');
        logoAtualSistemaApoioHome = sistema.logo_url || '';
        atualizarPreviewLogoSistemaApoioHome(logoAtualSistemaApoioHome);
    }

    function abrirPopupSistemaApoioHome(edicao) {
        mostrarAlertaSistemasApoioHome('', '', true);
        $('#modal-sistema-apoio-home-titulo').html(
            edicao
                ? '<i class="fas fa-pencil-alt me-1"></i>Editar Sistema'
                : '<i class="fas fa-plus me-1"></i>Novo Sistema'
        );
        $('#modal-sistema-apoio-home').modal('show');
        setTimeout(function() {
            $('#sistema-apoio-nome-home').trigger('focus');
        }, 250);
    }

    function htmlLogoSistemaApoioHome(sistema) {
        if (sistema && sistema.logo_url) {
            return '<img src="' + escapeAttrHome(sistema.logo_url) + '" alt="' + escapeAttrHome(sistema.nome_sistema || 'Logo') + '" class="logo-sistema-apoio-lista">';
        }
        return '<span class="logo-sistema-apoio-vazio"><i class="fas fa-image"></i></span>';
    }

    function renderizarListaSistemasApoioHome(sistemas) {
        var $tbody = $('#tabela-sistemas-apoio-home tbody');
        $tbody.empty();
        if (!sistemas || !sistemas.length) {
            $tbody.html('<tr><td colspan="8" class="text-center text-muted py-4">Nenhum sistema de apoio cadastrado.</td></tr>');
            return;
        }

        sistemas.forEach(function(sistema) {
            var link = String(sistema.link_sistema || '');
            var linkHtml = link
                ? '<a href="' + escapeAttrHome(link) + '" target="_blank" rel="noopener noreferrer">' + escapeHtmlSistemasApoioHome(link) + '</a>'
                : '';
            $tbody.append(
                '<tr>' +
                    '<td class="text-center align-middle">' + htmlLogoSistemaApoioHome(sistema) + '</td>' +
                    '<td>' + escapeHtmlSistemasApoioHome(sistema.empresa) + '</td>' +
                    '<td>' + escapeHtmlSistemasApoioHome(sistema.nome_sistema) + '</td>' +
                    '<td>' + linkHtml + '</td>' +
                    '<td>' + escapeHtmlSistemasApoioHome(sistema.login) + '</td>' +
                    '<td>' + escapeHtmlSistemasApoioHome(sistema.senha) + '</td>' +
                    '<td>' + escapeHtmlSistemasApoioHome(sistema.descricao_sistema) + '</td>' +
                    '<td class="text-center">' +
                        '<button type="button" class="btn btn-warning btn-sm py-0 px-1 mr-1 btn-editar-sistema-apoio-home" data-id="' + escapeAttrHome(sistema.id) + '" title="Editar" style="font-size: 10px; min-height: 24px;">' +
                            '<i class="fas fa-edit"></i>' +
                        '</button>' +
                        '<button type="button" class="btn btn-danger btn-sm py-0 px-1 btn-excluir-sistema-apoio-home" data-id="' + escapeAttrHome(sistema.id) + '" title="Excluir" style="font-size: 10px; min-height: 24px;">' +
                            '<i class="fas fa-trash"></i>' +
                        '</button>' +
                    '</td>' +
                '</tr>'
            );
            $tbody.find('tr:last').data('sistema', sistema);
        });
    }

    function carregarListaSistemasApoioHome() {
        var $tbody = $('#tabela-sistemas-apoio-home tbody');
        $tbody.html('<tr><td colspan="8" class="text-center text-muted py-4">Carregando sistemas...</td></tr>');
        $.ajax({
            url: urlSistemasApoioIndexHome,
            method: 'GET',
            success: function(response) {
                renderizarListaSistemasApoioHome(response && response.sistemas ? response.sistemas : []);
                sistemasApoioCarregadosHome = true;
            },
            error: function() {
                $tbody.html('<tr><td colspan="8" class="text-center text-danger py-4">Erro ao carregar os sistemas de apoio.</td></tr>');
            }
        });
    }

    function mostrarPainelSistemasApoioHome() {
        var isNfe = isGestaoTransportesHome && consultaTransportesHome === 'nfe';
        var isMov = isGestaoTransportesHome && consultaTransportesHome === 'movimentacao';
        var isManifesto = isGestaoTransportesHome && (consultaTransportesHome === 'manifestos' || consultaTransportesHome === 'manifesto_rte');
        $('#painel-historico-home, #painel-cadastro-home, #painel-evolucao-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-previsao-custo-home, #painel-gps-home, #painel-comercial-home, #painel-material-comercial-home, #painel-declaracao-home, #painel-rh-home, #painel-manifestar-entrega-home').addClass('d-none');
        $('#painel-sistemas-apoio-home').removeClass('d-none');
        $('#botoes-sistemas-apoio-home').toggleClass('d-none', isNfe || isMov || isManifesto);
        $('#btn-atualizar-cadastro-home, #btn-evolucao-grafica-home, #btn-importar-home, #btn-tratar-telefonia-home, #btn-sistemas-apoio-home, #btn-previsao-custo-home, #btn-gps-home, #btn-rh-home, #btn-manifestar-entrega-home, #btn-comercial-home').addClass('d-none');
        if (isGestaoTransportesHome) {
            rotuloVoltarConsultaAtualHome();
        }
        $('#btn-voltar-historico-home').removeClass('d-none');
        ilustracaoAcessoRapidoNfe((isNfe || isMov || isManifesto) ? 'sistemas' : '');
        mostrarAlertaSistemasApoioHome();
        carregarListaSistemasApoioHome();
    }

    $('#btn-sistemas-apoio-home').on('click', function() {
        mostrarPainelSistemasApoioHome();
    });

    $('#btn-novo-sistema-apoio-home').on('click', function() {
        limparFormSistemasApoioHome();
        abrirPopupSistemaApoioHome(false);
    });

    $('#tabela-sistemas-apoio-home').on('click', '.btn-editar-sistema-apoio-home', function() {
        var sistema = $(this).closest('tr').data('sistema');
        if (!sistema) {
            return;
        }
        preencherFormSistemasApoioHome(sistema);
        abrirPopupSistemaApoioHome(true);
    });

    $('#sistema-apoio-logo-home').on('change', function() {
        var arquivo = this.files && this.files[0];
        if (!arquivo) {
            atualizarPreviewLogoSistemaApoioHome(logoAtualSistemaApoioHome);
            return;
        }
        var leitor = new FileReader();
        leitor.onload = function(evento) {
            atualizarPreviewLogoSistemaApoioHome(evento.target.result);
        };
        leitor.readAsDataURL(arquivo);
    });

    $('#tabela-sistemas-apoio-home').on('click', '.btn-excluir-sistema-apoio-home', function() {
        var $tr = $(this).closest('tr');
        var sistema = $tr.data('sistema');
        if (!sistema || !sistema.id) {
            return;
        }
        if (!confirm('Excluir o sistema "' + (sistema.nome_sistema || '') + '"?')) {
            return;
        }
        $.ajax({
            url: urlSistemaApoioHome(urlSistemasApoioDestroyHome, sistema.id),
            method: 'POST',
            data: {
                _method: 'DELETE',
                _token: tokenCsrfHome()
            },
            success: function(response) {
                mostrarAlertaSistemasApoioHome('success', response.message || 'Sistema excluído.');
                carregarListaSistemasApoioHome();
            },
            error: function(xhr) {
                var mensagem = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir o sistema.';
                mostrarAlertaSistemasApoioHome('error', mensagem);
            }
        });
    });

    $('#form-cadastro-sistema-apoio-home').on('submit', function(e) {
        e.preventDefault();
        var id = $('#sistema-apoio-id-home').val();
        var dados = new FormData();
        dados.append('_token', tokenCsrfHome());
        dados.append('id_empresa', $('#sistema-apoio-empresa-home').val() || empresaUnicaSistemasApoioHome || '');
        dados.append('nome_sistema', $.trim($('#sistema-apoio-nome-home').val() || ''));
        dados.append('link_sistema', $.trim($('#sistema-apoio-link-home').val() || ''));
        dados.append('login', $.trim($('#sistema-apoio-login-home').val() || ''));
        dados.append('senha', $('#sistema-apoio-senha-home').val() || '');
        dados.append('descricao_sistema', $.trim($('#sistema-apoio-descricao-home').val() || ''));
        if (id) {
            dados.append('_method', 'PUT');
        }
        var arquivoLogo = $('#sistema-apoio-logo-home')[0].files[0];
        if (arquivoLogo) {
            dados.append('logo_sistema', arquivoLogo);
        }
        $('#btn-salvar-sistema-apoio-home').prop('disabled', true);
        $.ajax({
            url: id ? urlSistemaApoioHome(urlSistemasApoioUpdateHome, id) : urlSistemasApoioStoreHome,
            method: 'POST',
            data: dados,
            processData: false,
            contentType: false,
            success: function(response) {
                $('#modal-sistema-apoio-home').modal('hide');
                mostrarAlertaSistemasApoioHome('success', response.message || 'Sistema salvo.');
                carregarListaSistemasApoioHome();
            },
            error: function(xhr) {
                var mensagem = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao salvar o sistema.';
                mostrarAlertaSistemasApoioHome('error', mensagem, true);
            },
            complete: function() {
                $('#btn-salvar-sistema-apoio-home').prop('disabled', false);
            }
        });
    });
