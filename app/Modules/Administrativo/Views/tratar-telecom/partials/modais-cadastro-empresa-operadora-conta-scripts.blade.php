    function abrirListaImportacao(seletor) {
        if (typeof abrirModalCadastroRapidoUi === 'function') {
            abrirModalCadastroRapidoUi(seletor);
            return;
        }
        $(seletor).modal('show');
    }

    function escaparTextoListaImportacao(texto) {
        return String(texto || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
    }

    function formatarCnpjListaImportacao(cnpj) {
        if (!cnpj) return '-';
        var limpo = String(cnpj).replace(/\D/g, '');
        if (limpo.length === 14) {
            return limpo.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5');
        }
        return cnpj;
    }

    function badgeStatusListaImportacao(status) {
        return status
            ? '<span class="badge badge-success" style="font-size: 9px;">Ativo</span>'
            : '<span class="badge badge-secondary" style="font-size: 9px;">Inativo</span>';
    }

    function botoesAcoesListaImportacao(cfg) {
        var btnStatusTexto = cfg.status ? 'Desativar' : 'Ativar';
        var btnStatusIcon = cfg.status ? 'fa-ban' : 'fa-check';
        var btnStatusClass = cfg.status ? 'btn-danger' : 'btn-success';
        var qtd = parseInt(cfg.qtdVinculos, 10) || 0;
        return '<button type="button" class="btn btn-sm btn-warning mr-1" onclick="' + cfg.fnEditar + '(' + cfg.id + ')" style="font-size: 10px; padding: 2px 8px;">' +
            '<i class="fas fa-edit"></i> Editar</button>' +
            '<button type="button" class="btn btn-sm ' + btnStatusClass + ' mr-1" onclick="' + cfg.fnStatus + '(' + cfg.id + ', \'' + escaparTextoListaImportacao(cfg.nome) + '\', ' + (cfg.status ? 'true' : 'false') + ')" style="font-size: 10px; padding: 2px 8px;">' +
            '<i class="fas ' + btnStatusIcon + '"></i> ' + btnStatusTexto + '</button>' +
            '<button type="button" class="btn btn-sm btn-outline-danger" onclick="' + cfg.fnExcluir + '(' + cfg.id + ', \'' + escaparTextoListaImportacao(cfg.nome) + '\', ' + qtd + ')" style="font-size: 10px; padding: 2px 8px;">' +
            '<i class="fas fa-trash"></i> Excluir</button>';
    }

    $('#btn-cadastro-empresa-popup').off('click');
    $(document).off('click.cadastroRapidoEmpresa', '#btn-cadastro-empresa-popup').on('click.cadastroRapidoEmpresa', '#btn-cadastro-empresa-popup', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $('#filtro-nome-empresas').val('');
        $('#filtro-status-empresas').val('');
        $('#tbody-lista-empresas').html('<tr><td colspan="5" class="text-center text-muted"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar empresas.</td></tr>');
        abrirListaImportacao('#modalListaEmpresas');
    });

    $(document).off('change.listaEmpresas', '#filtro-status-empresas').on('change.listaEmpresas', '#filtro-status-empresas', function() {
        carregarListaEmpresas();
    });
    var timeoutBuscaEmpresa;
    $(document).off('keyup.listaEmpresas input.listaEmpresas', '#filtro-nome-empresas')
        .on('keyup.listaEmpresas input.listaEmpresas', '#filtro-nome-empresas', function() {
            clearTimeout(timeoutBuscaEmpresa);
            timeoutBuscaEmpresa = setTimeout(carregarListaEmpresas, 250);
        });

    function carregarListaEmpresas() {
        var busca = ($('#filtro-nome-empresas').val() || '').trim();
        var statusFiltro = $('#filtro-status-empresas').val();
        if (!busca && !statusFiltro) {
            $('#tbody-lista-empresas').html('<tr><td colspan="5" class="text-center text-muted"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar empresas.</td></tr>');
            return;
        }

        $.ajax({
            url: '{{ route("telecom-empresas.index") }}',
            type: 'GET',
            data: { format: 'json', search: busca, status: statusFiltro },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                var tbody = $('#tbody-lista-empresas');
                tbody.empty();
                var lista = (response && response.empresas) ? response.empresas : [];
                if (!lista.length) {
                    tbody.append('<tr><td colspan="5" class="text-center text-muted">Nenhuma empresa encontrada com os filtros aplicados.</td></tr>');
                    return;
                }
                lista.forEach(function(empresa) {
                    var nome = empresa.nome_fantasia || empresa.razao_social || 'Empresa';
                    var qtd = parseInt(empresa.qtd_vinculos != null ? empresa.qtd_vinculos : 0, 10) || 0;
                    var qtdBadge = qtd > 0
                        ? '<span class="badge badge-info" title="Contas, colaboradores ou telefones vinculados">' + qtd + '</span>'
                        : '<span class="badge badge-secondary">0</span>';
                    tbody.append('<tr>' +
                        '<td>' + nome + '</td>' +
                        '<td>' + formatarCnpjListaImportacao(empresa.cnpj) + '</td>' +
                        '<td style="text-align:center;">' + qtdBadge + '</td>' +
                        '<td>' + badgeStatusListaImportacao(empresa.status) + '</td>' +
                        '<td>' + botoesAcoesListaImportacao({
                            id: empresa.id,
                            nome: nome,
                            status: !!empresa.status,
                            qtdVinculos: qtd,
                            fnEditar: 'editarEmpresa',
                            fnStatus: 'alterarStatusEmpresaLista',
                            fnExcluir: 'removerEmpresaLista'
                        }) + '</td></tr>');
                });
            },
            error: function() {
                $('#tbody-lista-empresas').html('<tr><td colspan="5" class="text-center text-danger">Erro ao carregar empresas.</td></tr>');
            }
        });
    }

    function alterarStatusEmpresaLista(id, nome, isAtivo) {
        var acao = isAtivo ? 'Desativar' : 'Ativar';
        if (!confirm(acao + ' a empresa "' + nome + '"?')) {
            return;
        }
        $.ajax({
            url: '{{ url("/telecom-empresas") }}/' + id + '/status',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}', status: isAtivo ? 0 : 1 },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                alert((response && response.message) ? response.message : 'Status atualizado.');
                carregarListaEmpresas();
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao alterar status da empresa.');
            }
        });
    }

    function removerEmpresaLista(id, nome, qtdVinculos) {
        qtdVinculos = parseInt(qtdVinculos, 10) || 0;
        if (qtdVinculos > 0) {
            alert('Não é possível excluir a empresa "' + nome + '".\n\nExistem ' + qtdVinculos + ' vínculo(s) (contas, colaboradores ou telefones).\nDesative a empresa ou remova os vínculos antes de excluir.');
            return;
        }
        if (!confirm('Excluir definitivamente a empresa "' + nome + '"?\n\nSó é permitido porque não há vínculos.\nEsta ação não pode ser desfeita.')) {
            return;
        }
        $.ajax({
            url: '{{ url("/telecom-empresas") }}/' + id + '/delete',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                if (response && response.success) {
                    alert(response.message || 'Empresa excluída com sucesso!');
                    carregarListaEmpresas();
                } else {
                    alert((response && response.message) ? response.message : 'Não foi possível excluir a empresa.');
                }
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir empresa.');
            }
        });
    }

    $(document).off('click.cadastroRapidoOperadora', '#btn-cadastro-operadora-popup').on('click.cadastroRapidoOperadora', '#btn-cadastro-operadora-popup', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $('#filtro-nome-operadoras').val('');
        $('#filtro-status-operadoras').val('');
        $('#tbody-lista-operadoras').html('<tr><td colspan="4" class="text-center text-muted"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar operadoras.</td></tr>');
        abrirListaImportacao('#modalListaOperadoras');
    });

    $(document).off('change.listaOperadoras', '#filtro-status-operadoras').on('change.listaOperadoras', '#filtro-status-operadoras', function() {
        carregarListaOperadoras();
    });
    var timeoutBuscaOperadora;
    $(document).off('keyup.listaOperadoras input.listaOperadoras', '#filtro-nome-operadoras')
        .on('keyup.listaOperadoras input.listaOperadoras', '#filtro-nome-operadoras', function() {
            clearTimeout(timeoutBuscaOperadora);
            timeoutBuscaOperadora = setTimeout(carregarListaOperadoras, 250);
        });

    function carregarListaOperadoras() {
        var busca = ($('#filtro-nome-operadoras').val() || '').trim();
        var statusFiltro = $('#filtro-status-operadoras').val();
        if (!busca && !statusFiltro) {
            $('#tbody-lista-operadoras').html('<tr><td colspan="4" class="text-center text-muted"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar operadoras.</td></tr>');
            return;
        }
        $.ajax({
            url: '{{ route("telecom-operadoras.index") }}',
            type: 'GET',
            data: { format: 'json', search: busca, status: statusFiltro },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                var tbody = $('#tbody-lista-operadoras');
                tbody.empty();
                var lista = (response && response.operadoras) ? response.operadoras : [];
                if (!lista.length) {
                    tbody.append('<tr><td colspan="4" class="text-center text-muted">Nenhuma operadora encontrada com os filtros aplicados.</td></tr>');
                    return;
                }
                lista.forEach(function(operadora) {
                    var nome = operadora.nome_operadora || 'Operadora';
                    var qtd = parseInt(operadora.qtd_contas != null ? operadora.qtd_contas : (operadora.qtd_vinculos || 0), 10) || 0;
                    var qtdBadge = qtd > 0
                        ? '<span class="badge badge-info" title="' + qtd + ' conta(s) vinculada(s)">' + qtd + '</span>'
                        : '<span class="badge badge-secondary">0</span>';
                    tbody.append('<tr>' +
                        '<td>' + nome + '</td>' +
                        '<td style="text-align:center;">' + qtdBadge + '</td>' +
                        '<td>' + badgeStatusListaImportacao(operadora.status) + '</td>' +
                        '<td>' + botoesAcoesListaImportacao({
                            id: operadora.id,
                            nome: nome,
                            status: !!operadora.status,
                            qtdVinculos: qtd,
                            fnEditar: 'editarOperadoraLista',
                            fnStatus: 'alterarStatusOperadoraLista',
                            fnExcluir: 'removerOperadoraLista'
                        }) + '</td></tr>');
                });
            },
            error: function() {
                $('#tbody-lista-operadoras').html('<tr><td colspan="4" class="text-center text-danger">Erro ao carregar operadoras.</td></tr>');
            }
        });
    }

    function abrirCadastroOperadora() {
        $('#form-operadora-popup')[0].reset();
        $('#operadora_id_popup').val('');
        $('#titulo-modal-operadora').html('<i class="fas fa-broadcast-tower me-1"></i>Cadastrar Operadora');
        $('#status_operadora_popup').prop('checked', true);
        if ($('#modalListaOperadoras').hasClass('show')) {
            $('#modalCadastroOperadora').css('z-index', 4100);
            $('#modalCadastroOperadora').modal({ backdrop: false, show: true });
        } else {
            abrirListaImportacao('#modalCadastroOperadora');
        }
    }

    function editarOperadoraLista(id) {
        $.ajax({
            url: '{{ url("/telecom-operadoras") }}/' + id + '/edit',
            type: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                var operadora = response.operadora || response;
                $('#operadora_id_popup').val(operadora.id || id);
                $('#form-operadora-popup input[name="nome_operadora"]').val(operadora.nome_operadora || '');
                $('#status_operadora_popup').prop('checked', !!(operadora.status === true || operadora.status === 1 || operadora.status === '1'));
                $('#titulo-modal-operadora').html('<i class="fas fa-broadcast-tower me-1"></i>Editar Operadora');
                if ($('#modalListaOperadoras').hasClass('show')) {
                    $('#modalCadastroOperadora').css('z-index', 4100);
                    $('#modalCadastroOperadora').modal({ backdrop: false, show: true });
                } else {
                    abrirListaImportacao('#modalCadastroOperadora');
                }
            },
            error: function() {
                alert('Erro ao carregar dados da operadora.');
            }
        });
    }

    function alterarStatusOperadoraLista(id, nome, isAtivo) {
        var acao = isAtivo ? 'Desativar' : 'Ativar';
        if (!confirm(acao + ' a operadora "' + nome + '"?')) {
            return;
        }
        $.ajax({
            url: '{{ url("/telecom-operadoras") }}/' + id + '/status',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}', status: isAtivo ? 0 : 1 },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                alert((response && response.message) ? response.message : 'Status atualizado.');
                carregarListaOperadoras();
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao alterar status da operadora.');
            }
        });
    }

    function removerOperadoraLista(id, nome, qtdVinculos) {
        qtdVinculos = parseInt(qtdVinculos, 10) || 0;
        if (qtdVinculos > 0) {
            alert('Não é possível excluir a operadora "' + nome + '".\n\nExistem ' + qtdVinculos + ' conta(s) vinculada(s).\nDesative a operadora ou remova as contas antes de excluir.');
            return;
        }
        if (!confirm('Excluir definitivamente a operadora "' + nome + '"?\n\nSó é permitido porque não há contas vinculadas.\nEsta ação não pode ser desfeita.')) {
            return;
        }
        $.ajax({
            url: '{{ url("/telecom-operadoras") }}/' + id + '/delete',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                if (response && response.success) {
                    alert(response.message || 'Operadora excluída com sucesso!');
                    carregarListaOperadoras();
                } else {
                    alert((response && response.message) ? response.message : 'Não foi possível excluir a operadora.');
                }
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir operadora.');
            }
        });
    }

    var salvarOperadoraPopupOriginal = typeof salvarOperadoraPopup === 'function' ? salvarOperadoraPopup : null;
    window.salvarOperadoraPopup = function() {
        var operadoraId = $('#operadora_id_popup').val();
        var formData = {
            nome_operadora: $('#form-operadora-popup input[name="nome_operadora"]').val(),
            status: $('#form-operadora-popup input[name="status"]').is(':checked') ? 1 : 0,
            _token: '{{ csrf_token() }}'
        };
        if (!formData.nome_operadora) {
            alert('Por favor, preencha o nome da operadora.');
            return;
        }
        var url = '{{ route("telecom-operadoras.store") }}';
        var metodo = 'POST';
        if (operadoraId) {
            url = '{{ url("/telecom-operadoras") }}/' + operadoraId;
            formData._method = 'PUT';
        }
        $.ajax({
            url: url,
            type: metodo,
            data: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                if (response && response.success !== false) {
                    alert(operadoraId ? 'Operadora atualizada com sucesso!' : 'Operadora cadastrada com sucesso!');
                    $('#modalCadastroOperadora').modal('hide');
                    if ($('#modalListaOperadoras').hasClass('show')) {
                        carregarListaOperadoras();
                    } else if (salvarOperadoraPopupOriginal) {
                        location.reload();
                    }
                } else {
                    alert((response && response.message) ? response.message : 'Erro ao salvar operadora.');
                }
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao salvar operadora.');
            }
        });
    };

    $('#btn-cadastro-conta-popup').off('click');
    $(document).off('click.cadastroRapidoConta', '#btn-cadastro-conta-popup').on('click.cadastroRapidoConta', '#btn-cadastro-conta-popup', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $('#filtro-empresa-contas').val('');
        $('#filtro-nome-contas').val('');
        $('#filtro-status-contas').val('');
        $('#tbody-lista-contas').html('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar contas.</td></tr>');
        abrirListaImportacao('#modalListaContas');
    });

    $(document).off('change.listaContas', '#filtro-empresa-contas, #filtro-status-contas').on('change.listaContas', '#filtro-empresa-contas, #filtro-status-contas', function() {
        carregarListaContas();
    });
    var timeoutBuscaConta;
    $(document).off('keyup.listaContas input.listaContas', '#filtro-nome-contas')
        .on('keyup.listaContas input.listaContas', '#filtro-nome-contas', function() {
            clearTimeout(timeoutBuscaConta);
            timeoutBuscaConta = setTimeout(carregarListaContas, 250);
        });

    function carregarListaContas() {
        var empresaId = $('#filtro-empresa-contas').val();
        var busca = ($('#filtro-nome-contas').val() || '').trim();
        var statusFiltro = $('#filtro-status-contas').val();
        if (!empresaId && !busca && !statusFiltro) {
            $('#tbody-lista-contas').html('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar contas.</td></tr>');
            return;
        }
        $.ajax({
            url: '{{ route("telecom-contas.index") }}',
            type: 'GET',
            data: { format: 'json', empresa: empresaId, search: busca, status: statusFiltro },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                var tbody = $('#tbody-lista-contas');
                tbody.empty();
                var lista = (response && response.contas) ? response.contas : [];
                if (!lista.length) {
                    tbody.append('<tr><td colspan="6" class="text-center text-muted">Nenhuma conta encontrada com os filtros aplicados.</td></tr>');
                    return;
                }
                lista.forEach(function(conta) {
                    var nome = conta.nome_conta || 'Conta';
                    var qtd = parseInt(conta.qtd_telefones != null ? conta.qtd_telefones : (conta.qtd_vinculos || 0), 10) || 0;
                    var qtdBadge = qtd > 0
                        ? '<span class="badge badge-info" title="' + qtd + ' telefone(s) vinculado(s)">' + qtd + '</span>'
                        : '<span class="badge badge-secondary">0</span>';
                    tbody.append('<tr>' +
                        '<td>' + (conta.empresa || '-') + '</td>' +
                        '<td>' + (conta.operadora || '-') + '</td>' +
                        '<td>' + nome + '</td>' +
                        '<td style="text-align:center;">' + qtdBadge + '</td>' +
                        '<td>' + badgeStatusListaImportacao(conta.status) + '</td>' +
                        '<td>' + botoesAcoesListaImportacao({
                            id: conta.id,
                            nome: nome,
                            status: !!conta.status,
                            qtdVinculos: qtd,
                            fnEditar: 'editarConta',
                            fnStatus: 'alterarStatusContaLista',
                            fnExcluir: 'removerContaLista'
                        }) + '</td></tr>');
                });
            },
            error: function() {
                $('#tbody-lista-contas').html('<tr><td colspan="6" class="text-center text-danger">Erro ao carregar contas.</td></tr>');
            }
        });
    }

    function alterarStatusContaLista(id, nome, isAtivo) {
        var acao = isAtivo ? 'Desativar' : 'Ativar';
        if (!confirm(acao + ' a conta "' + nome + '"?')) {
            return;
        }
        $.ajax({
            url: '{{ url("/telecom-contas") }}/' + id + '/status',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}', status: isAtivo ? 0 : 1 },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                alert((response && response.message) ? response.message : 'Status atualizado.');
                carregarListaContas();
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao alterar status da conta.');
            }
        });
    }

    function removerContaLista(id, nome, qtdVinculos) {
        qtdVinculos = parseInt(qtdVinculos, 10) || 0;
        if (qtdVinculos > 0) {
            alert('Não é possível excluir a conta "' + nome + '".\n\nExistem ' + qtdVinculos + ' telefone(s) vinculado(s).\nDesative a conta ou desvincule os telefones antes de excluir.');
            return;
        }
        if (!confirm('Excluir definitivamente a conta "' + nome + '"?\n\nSó é permitido porque não há telefones vinculados.\nEsta ação não pode ser desfeita.')) {
            return;
        }
        $.ajax({
            url: '{{ url("/telecom-contas") }}/' + id + '/delete',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            success: function(response) {
                if (response && response.success) {
                    alert(response.message || 'Conta excluída com sucesso!');
                    carregarListaContas();
                } else {
                    alert((response && response.message) ? response.message : 'Não foi possível excluir a conta.');
                }
            },
            error: function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir conta.');
            }
        });
    }

    window.carregarListaEmpresas = carregarListaEmpresas;
    window.alterarStatusEmpresaLista = alterarStatusEmpresaLista;
    window.removerEmpresaLista = removerEmpresaLista;
    window.carregarListaOperadoras = carregarListaOperadoras;
    window.abrirCadastroOperadora = abrirCadastroOperadora;
    window.editarOperadoraLista = editarOperadoraLista;
    window.alterarStatusOperadoraLista = alterarStatusOperadoraLista;
    window.removerOperadoraLista = removerOperadoraLista;
    window.carregarListaContas = carregarListaContas;
    window.alterarStatusContaLista = alterarStatusContaLista;
    window.removerContaLista = removerContaLista;
