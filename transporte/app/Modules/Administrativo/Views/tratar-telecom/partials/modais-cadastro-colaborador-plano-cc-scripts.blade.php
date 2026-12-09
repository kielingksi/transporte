    function resetarFormularioCadastroRapido(seletor) {
        var form = $(seletor).get(0);
        if (form && typeof form.reset === 'function') {
            form.reset();
        }
    }

    function mascaraCpfColaborador(valor) {
        var d = String(valor || '').replace(/\D/g, '').slice(0, 11);
        if (d.length <= 3) return d;
        if (d.length <= 6) return d.slice(0, 3) + '.' + d.slice(3);
        if (d.length <= 9) return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6);
        return d.slice(0, 3) + '.' + d.slice(3, 6) + '.' + d.slice(6, 9) + '-' + d.slice(9);
    }

    function mascaraCnpjColaborador(valor) {
        var d = String(valor || '').replace(/\D/g, '').slice(0, 14);
        if (d.length <= 2) return d;
        if (d.length <= 5) return d.slice(0, 2) + '.' + d.slice(2);
        if (d.length <= 8) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5);
        if (d.length <= 12) return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8);
        return d.slice(0, 2) + '.' + d.slice(2, 5) + '.' + d.slice(5, 8) + '/' + d.slice(8, 12) + '-' + d.slice(12);
    }

    function atualizarDocumentoColaborador() {
        var input = document.getElementById('cpf_colaborador_popup');
        var tipo = document.getElementById('tipo_documento_colaborador_popup');
        if (!input || !tipo) return;
        var cpf = tipo.value === 'cpf';
        input.placeholder = cpf ? '000.000.000-00' : '00.000.000/0000-00';
        input.maxLength = cpf ? 14 : 18;
        input.value = (cpf ? mascaraCpfColaborador : mascaraCnpjColaborador)(input.value);
    }

    function definirDocumentoColaborador(valor) {
        var tipo = document.getElementById('tipo_documento_colaborador_popup');
        var input = document.getElementById('cpf_colaborador_popup');
        if (!tipo || !input) return;
        var digitos = String(valor || '').replace(/\D/g, '');
        tipo.value = digitos.length > 11 ? 'cnpj' : 'cpf';
        input.value = valor || '';
        atualizarDocumentoColaborador();
    }

    function selecionarCargoColaborador(valor) {
        var select = document.getElementById('cargo_colaborador_popup');
        if (!select) return;
        valor = valor || '';
        if (valor && !select.querySelector('option[value="' + valor.replace(/"/g, '\\"') + '"]')) {
            var opcao = document.createElement('option');
            opcao.value = valor;
            opcao.textContent = valor;
            select.appendChild(opcao);
        }
        select.value = valor;
    }

    $(document).on('input', '#cpf_colaborador_popup', atualizarDocumentoColaborador);
    $(document).on('change', '#tipo_documento_colaborador_popup', atualizarDocumentoColaborador);

    function abrirModalCadastroRapidoUi(seletor) {
        var $modal = $(seletor);
        if (!$modal.length) {
            alert('Não foi possível abrir o formulário. Recarregue a página e tente novamente.');
            return;
        }
        $modal.appendTo(document.body);
        $('body').addClass('modal-cadastro-rapido-aberto modal-open');
        $modal.off('hidden.bs.modal.cadastroRapidoUi').on('hidden.bs.modal.cadastroRapidoUi', function() {
            setTimeout(function() {
                if (!$('.modal-cadastro-rapido.show').length) {
                    $('body').removeClass('modal-cadastro-rapido-aberto');
                }
            }, 50);
        });
        try {
            if ($.fn.modal) {
                if (!$modal.data('bs.modal')) {
                    $modal.modal({ backdrop: true, keyboard: true, show: false, focus: true });
                }
                $modal.modal('show');
            }
        } catch (err) {
            console.error('Erro ao abrir popup de cadastro:', err);
        }
        $modal.addClass('show').attr('aria-hidden', 'false').attr('style', 'display: block !important; z-index: 4000 !important;');
        if (!$('.modal-backdrop').length) {
            $('<div class="modal-backdrop fade show"></div>').css('z-index', 3990).appendTo('body');
        }
    }
    window.abrirModalCadastroRapidoUi = abrirModalCadastroRapidoUi;

    // Botão Colaborador - abre lista de colaboradores
    $(document).off('click.cadastroRapidoColab', '#btn-cadastro-colaborador-popup').on('click.cadastroRapidoColab', '#btn-cadastro-colaborador-popup', function(e) {
        e.preventDefault();
        e.stopPropagation();
        // Limpar filtros ao abrir
        $('#filtro-empresa-colaboradores').val('');
        $('#filtro-nome-colaboradores').val('');
        $('#filtro-status-colaboradores').val('');
        
        // Não carregar automaticamente - esperar filtro
        var tbody = $('#tbody-lista-colaboradores');
        tbody.empty();
        tbody.append('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar colaboradores.</td></tr>');
        abrirModalCadastroRapidoUi('#modalListaColaboradores');
    });
    
    // Event delegation para filtros de colaborador (funciona mesmo se o modal for carregado depois)
    $(document).on('change', '#filtro-empresa-colaboradores', function() {
        carregarListaColaboradores();
    });
    
    $(document).on('change', '#filtro-status-colaboradores', function() {
        carregarListaColaboradores();
    });
    
    var timeoutBuscaColaborador;
    $(document).off('input.buscaColab keyup.buscaColab', '#filtro-nome-colaboradores')
        .on('input.buscaColab keyup.buscaColab', '#filtro-nome-colaboradores', function() {
            clearTimeout(timeoutBuscaColaborador);
            timeoutBuscaColaborador = setTimeout(function() {
                carregarListaColaboradores();
            }, 250);
        });
    
    function carregarListaColaboradores() {
        // Obter filtros
        var empresaId = $('#filtro-empresa-colaboradores').val();
        var nomeColaborador = $('#filtro-nome-colaboradores').val();
        var statusFiltro = $('#filtro-status-colaboradores').val();
        
        // Verificar se pelo menos um filtro foi aplicado
        var temFiltro = (empresaId && empresaId !== '') || 
                        (nomeColaborador && nomeColaborador.trim() !== '') || 
                        (statusFiltro && statusFiltro !== '');
        
        // Se não tiver filtro, mostrar mensagem e NÃO fazer requisição
        if (!temFiltro) {
            var tbody = $('#tbody-lista-colaboradores');
            tbody.empty();
            tbody.append('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar colaboradores.</td></tr>');
            return;
        }
        
        var dadosFiltro = { format: 'json' };
        if (empresaId && empresaId !== '') {
            dadosFiltro.empresa = empresaId;
        }
        if (nomeColaborador && nomeColaborador.trim() !== '') {
            dadosFiltro.search = nomeColaborador.trim();
        }
        if (statusFiltro && statusFiltro !== '') {
            dadosFiltro.status = statusFiltro;
        }
        
        $.ajax({
            url: '{{ route("telecom-colaboradores.index") }}',
            type: 'GET',
            data: dadosFiltro,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                var tbody = $('#tbody-lista-colaboradores');
                tbody.empty();
                
                if (response && response.colaboradores && response.colaboradores.length > 0) {
                    response.colaboradores.forEach(function(colaborador) {
                        var cpfDisplay = colaborador.cpf || '-';
                        // Se for CPF temporário, mostrar apenas parte dele ou tratar diferente
                        if (cpfDisplay.startsWith('TEMP-')) {
                            cpfDisplay = 'Não informado';
                        }
                        
                        var statusBadge = colaborador.status 
                            ? '<span class="badge badge-success" style="font-size: 9px;">Ativo</span>'
                            : '<span class="badge badge-secondary" style="font-size: 9px;">Inativo</span>';
                        
                        var btnExcluirTexto = colaborador.status ? 'Desativar' : 'Ativar';
                        var btnExcluirIcon = colaborador.status ? 'fa-ban' : 'fa-check';
                        var btnExcluirClass = colaborador.status ? 'btn-danger' : 'btn-success';
                        var qtdTelefones = parseInt(colaborador.qtd_telefones != null ? colaborador.qtd_telefones : 0, 10) || 0;
                        var qtdBadge = qtdTelefones > 0
                            ? '<span class="badge badge-info" title="' + qtdTelefones + ' telefone(s) vinculado(s) ao nome">' + qtdTelefones + '</span>'
                            : '<span class="badge badge-secondary" title="Nenhum telefone vinculado a este colaborador">0</span>';
                        var nomeEscapado = (colaborador.nome_colaborador || 'Colaborador').replace(/'/g, "\\'");
                        
                        var row = '<tr>' +
                            '<td>' + (colaborador.empresa || '-') + '</td>' +
                            '<td>' + (colaborador.nome_colaborador || '-') + '</td>' +
                            '<td>' + cpfDisplay + '</td>' +
                            '<td style="text-align:center;">' + qtdBadge + '</td>' +
                            '<td>' + statusBadge + '</td>' +
                            '<td>' +
                            '<button type="button" class="btn btn-sm btn-warning mr-1" onclick="editarColaborador(' + colaborador.id + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-edit"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm ' + btnExcluirClass + ' mr-1" onclick="excluirColaborador(' + colaborador.id + ', \'' + nomeEscapado + '\', ' + (colaborador.status ? 'true' : 'false') + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas ' + btnExcluirIcon + '"></i> ' + btnExcluirTexto +
                            '</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-danger" onclick="removerColaborador(' + colaborador.id + ', \'' + nomeEscapado + '\', ' + qtdTelefones + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-trash"></i> Excluir' +
                            '</button>' +
                            '</td>' +
                            '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="6" class="text-center text-muted">Nenhum colaborador encontrado com os filtros aplicados.</td></tr>');
                }
            },
            error: function(xhr) {
                console.error('Erro ao carregar lista de colaboradores:', xhr);
                var tbody = $('#tbody-lista-colaboradores');
                tbody.empty();
                var msg = 'Erro ao carregar colaboradores.';
                if (xhr.status === 403) {
                    msg = 'Sem permissão para listar colaboradores.';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                } else if (xhr.status === 401) {
                    msg = 'Sessão expirada. Faça login novamente.';
                }
                tbody.append('<tr><td colspan="6" class="text-center text-danger">' + $('<div>').text(msg).html() + '</td></tr>');
            }
        });
    }
    
    function abrirCadastroColaborador() {
        $('#modalListaColaboradores').modal('hide');
        resetarFormularioCadastroRapido('#form-colaborador-popup');
        $('#colaborador_id_popup').val('');
        $('#titulo-modal-colaborador').html('<i class="fas fa-users me-1"></i>Cadastrar Colaborador');
        // Mostrar campos simples para cadastro
        $('#div-nome-simples-colaborador').show();
        $('#div-nome-simples-colaborador-cpf').show();
        $('#div-nomes-multiplos-colaborador').hide();
        $('#div-telefones-vinculados-colaborador').hide();
        $('#div-telefones-vinculacao-cadastro').show();
        // Mostrar todos os campos novos
        $('#div-campos-login-perfil').show();
        $('#div-campos-endereco-1').show();
        $('#div-campos-endereco-2').show();
        $('#div-campos-email').show();
        
        // Resetar checkbox e campos desabilitados
        $('#ativar_login_colaborador_popup').prop('checked', false);
        $('#senha_colaborador_popup').prop('disabled', false).val('').attr('placeholder', 'Informe a senha');
        $('#perfil_colaborador_popup').prop('disabled', false).val('');
        $('#login_colaborador_popup').val('');
        
        $('#ativar_login_colaborador_popup').off('change').on('change', function() {
            if ($(this).is(':checked') && !$('#login_colaborador_popup').val()) {
                var nomeLogin = $('#nome_colaborador_popup').val().trim().toLowerCase().replace(/\s+/g, '.');
                $('#login_colaborador_popup').val(nomeLogin);
            }
            if (!$(this).is(':checked')) {
                $('#login_colaborador_popup').val('');
            }
        });
        
        abrirModalCadastroRapidoUi('#modalCadastroColaborador');
    }
    
    function editarColaborador(id) {
        $('#modalListaColaboradores').modal('hide');
        
        // Fechar modal de cadastro se estiver aberto
        $('#modalCadastroColaborador').modal('hide');
        
        // Aguardar um pouco para garantir que o modal foi fechado
        setTimeout(function() {
            // Resetar formulário
            resetarFormularioCadastroRapido('#form-colaborador-popup');
            $('#colaborador_id_popup').val(id);
            $('#titulo-modal-colaborador').html('<i class="fas fa-users me-1"></i>Editar Colaborador');
            
            // Mostrar campos simples, esconder textarea múltiplos
            $('#div-nomes-multiplos-colaborador').hide();
            $('#div-nome-simples-colaborador').show();
            $('#div-nome-simples-colaborador-cpf').show();
            $('#div-telefones-vinculados-colaborador').show();
            $('#div-telefones-vinculacao-cadastro').hide();
            // Mostrar todos os campos novos
            $('#div-campos-login-perfil').show();
            $('#div-campos-endereco-1').show();
            $('#div-campos-endereco-2').show();
            $('#div-campos-email').show();
            
            // Carregar dados do colaborador
            $.ajax({
                url: '{{ url("/telecom-colaboradores") }}/' + id + '/edit',
                type: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success && response.colaborador) {
                        var colaborador = response.colaborador;
                        
                        // Preencher campos
                        $('#colaborador_id_popup').val(colaborador.id || '');
                        $('#id_empresa_colaborador_popup').val(colaborador.id_empresa || '');
                        $('#nome_colaborador_popup').val(colaborador.nome_colaborador || '');
                        
                        // CPF
                        var cpfValue = colaborador.cpf || '';
                        if (cpfValue.startsWith('TEMP-')) {
                            cpfValue = ''; // Limpar CPF temporário
                        }
                        definirDocumentoColaborador(cpfValue);
                        
                        // Novos campos - Login agora é checkbox
                        var temLogin = colaborador.login && colaborador.login.trim() !== '';
                        $('#ativar_login_colaborador_popup').prop('checked', temLogin);
                        $('#login_colaborador_popup').val(colaborador.login || '');
                        $('#senha_colaborador_popup').prop('disabled', false).val('').attr('placeholder', 'Deixe em branco para manter a senha atual');
                        $('#perfil_colaborador_popup').prop('disabled', false).val(colaborador.perfil || '');
                        $('#cidade_colaborador_popup').val(colaborador.cidade || '');
                        $('#uf_colaborador_popup').val(colaborador.uf || '');
                        $('#cep_colaborador_popup').val(colaborador.cep || '');
                        $('#endereco_colaborador_popup').val(colaborador.endereco || '');
                        $('#bairro_colaborador_popup').val(colaborador.bairro || '');
                        selecionarCargoColaborador(colaborador.cargo || '');
                        $('#email_contato_colaborador_popup').val(colaborador.email_contato || '');
                        
                        // Carregar telefones vinculados
                        if (response.telefones && response.telefones.length > 0) {
                            var tbody = $('#tbody-telefones-vinculados-colaborador');
                            tbody.empty();
                            
                            response.telefones.forEach(function(tel) {
                                var row = '<tr>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.plano || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' +
                                    '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefoneColaborador(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                    '<i class="fas fa-unlink"></i> Remover' +
                                    '</button>' +
                                    '</td>' +
                                    '</tr>';
                                tbody.append(row);
                            });
                        } else {
                            var tbody = $('#tbody-telefones-vinculados-colaborador');
                            tbody.empty();
                            tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este colaborador.</td></tr>');
                        }
                        
                        // Mostrar modal
                        abrirModalCadastroRapidoUi('#modalCadastroColaborador');
                        
                        // Adicionar listener para checkbox de ativar login (se ainda não foi adicionado)
                        $('#ativar_login_colaborador_popup').off('change').on('change', function() {
                            if ($(this).is(':checked') && !$('#login_colaborador_popup').val()) {
                                var nomeLogin = $('#nome_colaborador_popup').val().trim().toLowerCase().replace(/\s+/g, '.');
                                $('#login_colaborador_popup').val(nomeLogin);
                            }
                            if (!$(this).is(':checked')) {
                                $('#login_colaborador_popup').val('');
                            }
                        });
                    } else {
                        alert('Erro ao carregar dados do colaborador.');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar colaborador:', {xhr: xhr, status: status, error: error});
                    alert('Erro ao carregar dados do colaborador. Status: ' + xhr.status);
                }
            });
        }, 300);
    }
    
    // Função para desvincular telefone do colaborador
    function desvincularTelefoneColaborador(telefoneId, numeroTelefone) {
        if (!confirm('Deseja realmente desvincular o telefone ' + numeroTelefone + ' deste colaborador?')) {
            return;
        }
        
        $.ajax({
            url: '{{ url("/telecom-telefones") }}/' + telefoneId + '/desvincular-colaborador',
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('✅ ' + (response.message || 'Telefone desvinculado com sucesso!'));
                    
                    // Recarregar a lista completa de telefones vinculados
                    var colaboradorId = $('#colaborador_id_popup').val();
                    if (colaboradorId) {
                        // Recarregar dados do colaborador (que inclui telefones)
                        $.ajax({
                            url: '{{ url("/telecom-colaboradores") }}/' + colaboradorId + '/edit',
                            type: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            success: function(response) {
                                if (response.success && response.telefones) {
                                    var tbody = $('#tbody-telefones-vinculados-colaborador');
                                    tbody.empty();
                                    
                                    if (response.telefones.length > 0) {
                                        response.telefones.forEach(function(tel) {
                                            var row = '<tr>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.plano || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' +
                                                '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefoneColaborador(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                                '<i class="fas fa-unlink"></i> Remover' +
                                                '</button>' +
                                                '</td>' +
                                                '</tr>';
                                            tbody.append(row);
                                        });
                                    } else {
                                        tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este colaborador.</td></tr>');
                                    }
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error('Erro ao recarregar telefones:', error);
                            }
                        });
                    }
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao desvincular telefone:', {xhr: xhr, status: status, error: error});
                var errorMsg = 'Erro ao desvincular telefone.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg = 'Telefone não encontrado.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor.';
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Tornar função globalmente acessível
    window.desvincularTelefoneColaborador = desvincularTelefoneColaborador;
    
    function excluirColaborador(id, nomeColaborador, isAtivo) {
        // Determinar ação baseada no status atual
        var acao = isAtivo ? 'desativar' : 'ativar';
        var novoStatus = isAtivo ? 'inativo' : 'ativo';
        
        // Montar mensagem de confirmação
        var mensagem = '⚠️ ATENÇÃO!\n\n';
        mensagem += 'Ao confirmar esta solicitação, o colaborador será marcado como ' + novoStatus + '.\n\n';
        mensagem += 'Colaborador: "' + nomeColaborador + '"\n';
        mensagem += 'Ação: ' + (isAtivo ? 'Desativar' : 'Ativar') + '\n\n';
        mensagem += 'O registro NÃO será excluído, apenas o status será alterado.\n\n';
        mensagem += 'Deseja continuar?';
        
        // Mostrar alerta de confirmação
        if (!confirm(mensagem)) {
            // Usuário cancelou
            return;
        }
        
        // Usuário confirmou - executar desativação/ativação
        executarExclusaoColaborador(id, !isAtivo);
    }

    function removerColaborador(id, nomeColaborador, qtdTelefones) {
        qtdTelefones = parseInt(qtdTelefones, 10) || 0;
        if (qtdTelefones > 0) {
            alert('Não é possível excluir o colaborador "' + nomeColaborador + '".\n\nExistem ' + qtdTelefones + ' telefone(s) vinculado(s) a este nome.\nDesvincule os telefones antes de excluir.');
            return;
        }
        if (!confirm('Excluir definitivamente o colaborador "' + nomeColaborador + '"?\n\nSó é permitido porque não há telefones vinculados.\nEsta ação não pode ser desfeita.')) {
            return;
        }

        $.ajax({
            url: '{{ url("/telecom-colaboradores") }}/' + id + '/excluir',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            dataType: 'json',
            success: function(response) {
                if (response && response.success) {
                    alert('✅ ' + (response.message || 'Colaborador excluído com sucesso!'));
                    carregarListaColaboradores();
                } else {
                    alert('❌ ' + (response.message || 'Não foi possível excluir o colaborador.'));
                }
            },
            error: function(xhr) {
                var errorMsg = 'Erro ao excluir colaborador.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function executarExclusaoColaborador(id, ativar) {
        var acao = ativar ? 'ativando' : 'desativando';
        console.log('=== INICIANDO ALTERAÇÃO STATUS COLABORADOR ===', {colaborador_id: id, acao: acao, versao: '2.0'});
        
        // Mostrar indicador de carregamento
        var btnExcluir = $('button[onclick*="excluirColaborador(' + id + ')"]');
        var textoOriginal = btnExcluir.html();
        btnExcluir.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> ' + (ativar ? 'Ativando...' : 'Desativando...'));
        
        // IMPORTANTE: Usar a rota POST /telecom-colaboradores/{id}/delete (que agora apenas desativa)
        var urlExclusao = '{{ url("/telecom-colaboradores") }}/' + id + '/delete';
        console.log('✅ URL de alteração de status (POST):', urlExclusao);
        console.log('✅ Método: POST');
        console.log('✅ ID:', id);
        console.log('✅ Ação:', ativar ? 'ATIVAR' : 'DESATIVAR');
        
        $.ajax({
            url: urlExclusao,
            type: 'POST',
            method: 'POST',
            data: {
                status: ativar ? 1 : 0,
                _token: '{{ csrf_token() }}'
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            dataType: 'json',
            timeout: 30000,
            success: function(response) {
                console.log('=== RESPOSTA RECEBIDA ===', response);
                
                // Restaurar botão
                btnExcluir.prop('disabled', false).html(textoOriginal);
                
                if (response && response.success) {
                    // Montar mensagem de sucesso
                    var mensagemSucesso = '✅ ' + (response.message || 'Status do colaborador alterado com sucesso!');
                    
                    alert(mensagemSucesso);
                    // Recarregar lista de colaboradores
                    setTimeout(function() {
                        carregarListaColaboradores();
                    }, 500);
                } else {
                    // Erro na resposta
                    var erroCompleto = '❌ Erro: ' + (response.message || 'Não foi possível alterar o status do colaborador.');
                    alert(erroCompleto);
                }
            },
            error: function(xhr, status, error) {
                console.error('=== ERRO NA ALTERAÇÃO DE STATUS ===', {
                    status: xhr.status,
                    statusText: status,
                    error: error,
                    responseText: xhr.responseText,
                    responseJSON: xhr.responseJSON
                });
                
                // Restaurar botão
                btnExcluir.prop('disabled', false).html(textoOriginal);
                
                var errorMsg = 'Erro ao alterar status do colaborador.';
                
                // Tentar extrair mensagem de erro da resposta
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Handler antigo removido - agora o botão abre a lista de centros de custo (ver função abaixo linha ~8304)
    
    // Prévia dos nomes de centro de custo no popup
    $('#nome_cc_popup').on('input', function() {
        var texto = $(this).val();
        var linhas = texto.split('\n');
        var nomesValidos = [];
        
        $.each(linhas, function(index, linha) {
            var nome = linha.trim();
            if (nome !== '') {
                nomesValidos.push(nome);
            }
        });
        
        // Remover duplicatas
        nomesValidos = [...new Set(nomesValidos)];
        
        // Atualizar contador
        var contador = $('#contador-nomes-popup');
        
        if (nomesValidos.length > 1) {
            contador.html('<i class="fas fa-info-circle"></i> <strong>' + nomesValidos.length + ' centros de custo</strong> serão criados com a mesma empresa e nível selecionados.');
            contador.removeClass('text-info').addClass('text-success');
        } else if (nomesValidos.length === 1) {
            contador.html('<i class="fas fa-info-circle"></i> <strong>1 centro de custo</strong> será criado.');
            contador.removeClass('text-success').addClass('text-info');
        } else {
            contador.html('');
        }
    });
    
    // Função para salvar empresa
    function salvarEmpresaPopup() {
        var empresaId = $('#empresa_id_popup').val();
        var formData = {
            nome_fantasia: $('#form-empresa-popup input[name="nome_fantasia"]').val(),
            razao_social: $('#form-empresa-popup input[name="razao_social"]').val(),
            cnpj: $('#form-empresa-popup input[name="cnpj"]').val(),
            nome_contato: $('#form-empresa-popup input[name="nome_contato"]').val(),
            telefone_contato: $('#form-empresa-popup input[name="telefone_contato"]').val(),
            email_contato: $('#form-empresa-popup input[name="email_contato"]').val(),
            endereco: $('#form-empresa-popup input[name="endereco"]').val(),
            bairro: $('#form-empresa-popup input[name="bairro"]').val(),
            cep: $('#form-empresa-popup input[name="cep"]').val(),
            cidade: $('#form-empresa-popup input[name="cidade"]').val(),
            uf: $('#form-empresa-popup input[name="uf"]').val(),
            percentual_faturamento: $('#form-empresa-popup input[name="percentual_faturamento"]').val(),
            status: $('#form-empresa-popup input[name="status"]').is(':checked') ? 1 : 0,
            _token: '{{ csrf_token() }}'
        };
        
        if (!formData.nome_fantasia || !formData.razao_social || !formData.cnpj) {
            alert('Por favor, preencha todos os campos obrigatórios.');
            return;
        }
        
        var url, metodo;
        
        // Se tem ID, é edição
        if (empresaId && empresaId !== '') {
            // Usar rota nomeada com o ID
            url = '{{ url("/telecom-empresas") }}/' + empresaId;
            metodo = 'POST'; // Laravel usa POST com _method para PUT
            formData._method = 'PUT';
        } else {
            url = '{{ route("telecom-empresas.store") }}';
            metodo = 'POST';
        }
        
        console.log('Salvando empresa:', {
            url: url, 
            metodo: metodo, 
            empresaId: empresaId, 
            formDataKeys: Object.keys(formData),
            temEmpresaId: !!empresaId
        });
        
        $.ajax({
            url: url,
            type: metodo,
            data: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            dataType: 'json',
            success: function(response) {
                console.log('Resposta recebida:', response);
                if (response.success) {
                    alert(empresaId ? '✅ Empresa atualizada com sucesso!' : '✅ Empresa cadastrada com sucesso!');
                    $('#modalCadastroEmpresa').modal('hide');
                    resetarFormularioCadastroRapido('#form-empresa-popup');
                    $('#empresa_id_popup').val('');
                    
                    // Recarregar a página para atualizar os selects
                    location.reload();
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.log('Erro AJAX:', {xhr: xhr, status: status, error: error});
                console.log('Status HTTP:', xhr.status);
                console.log('Response Text:', xhr.responseText);
                console.log('Response JSON:', xhr.responseJSON);
                
                // Se o status for 200 mas caiu no error, pode ser problema de parsing
                if (xhr.status === 200 || xhr.status === 201) {
                    alert(empresaId ? '✅ Empresa atualizada com sucesso!' : '✅ Empresa cadastrada com sucesso!');
                    $('#modalCadastroEmpresa').modal('hide');
                    resetarFormularioCadastroRapido('#form-empresa-popup');
                    $('#empresa_id_popup').val('');
                    location.reload();
                    return;
                }
                
                var errorMsg = empresaId ? 'Erro ao atualizar empresa.' : 'Erro ao cadastrar empresa.';
                var errorsDetalhes = '';
                
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    if (xhr.responseJSON.errors) {
                        errorsDetalhes = '\n\nDetalhes:\n';
                        $.each(xhr.responseJSON.errors, function(key, value) {
                            errorsDetalhes += key + ': ' + value[0] + '\n';
                        });
                    }
                } else if (xhr.status === 404) {
                    errorMsg = 'Empresa não encontrada.';
                } else if (xhr.status === 422) {
                    errorMsg = 'Erro de validação. Verifique os dados informados.';
                    if (xhr.responseText) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response.errors) {
                                errorsDetalhes = '\n\nDetalhes:\n';
                                $.each(response.errors, function(key, value) {
                                    errorsDetalhes += key + ': ' + value[0] + '\n';
                                });
                            }
                        } catch(e) {}
                    }
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor. Tente novamente.';
                } else if (xhr.status === 403) {
                    errorMsg = 'Você não tem permissão para realizar esta ação.';
                } else if (xhr.status === 419) {
                    errorMsg = 'Sessão expirada. Por favor, recarregue a página e tente novamente.';
                }
                
                alert('❌ ' + errorMsg + errorsDetalhes);
            }
        });
    }
    
    // Função para salvar operadora
    function salvarOperadoraPopup() {
        var formData = {
            nome_operadora: $('#form-operadora-popup input[name="nome_operadora"]').val(),
            status: $('#form-operadora-popup input[name="status"]').is(':checked') ? 1 : 0,
            _token: '{{ csrf_token() }}'
        };
        
        if (!formData.nome_operadora) {
            alert('Por favor, preencha o nome da operadora.');
            return;
        }
        
        $.ajax({
            url: '{{ route("telecom-operadoras.store") }}',
            type: 'POST',
            data: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response.success) {
                    alert('✓ Operadora cadastrada com sucesso!');
                    $('#modalCadastroOperadora').modal('hide');
                    location.reload(); // Recarregar para atualizar selects
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr) {
                var errorMsg = 'Erro ao cadastrar operadora.';
                
                if (xhr.responseJSON?.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 422) {
                    errorMsg = 'Já existe uma operadora com este nome.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor. Tente novamente.';
                }
                
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Função para salvar conta
    function salvarContaPopup() {
        var contaId = $('#conta_id_popup').val();
        var formData = {
            id_empresa: $('#id_empresa_popup').val(),
            id_operadora: $('#id_operadora_popup').val(),
            nome_conta: $('#nome_conta_popup').val(),
            agrupador_conta: $('#agrupador_conta_popup').val(),
            status: $('#status_conta_popup').is(':checked') ? 1 : 0,
            _token: '{{ csrf_token() }}'
        };
        
        if (!formData.id_empresa || !formData.id_operadora || !formData.nome_conta) {
            alert('Por favor, preencha todos os campos obrigatórios.');
            return;
        }
        
        var url = contaId ? '{{ url("/telecom-contas") }}/' + contaId : '{{ route("telecom-contas.store") }}';
        var method = contaId ? 'PUT' : 'POST';
        
        if (contaId) {
            formData._method = 'PUT';
        }
        
        $.ajax({
            url: url,
            type: method === 'PUT' ? 'POST' : 'POST',
            data: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            dataType: 'json',
            success: function(response) {
                console.log('Resposta recebida (Conta):', response);
                if (response.success) {
                    alert('✅ Conta ' + (contaId ? 'atualizada' : 'cadastrada') + ' com sucesso!');
                    $('#modalCadastroConta').modal('hide');
                    resetarFormularioCadastroRapido('#form-conta-popup');
                    $('#conta_id_popup').val('');
                    // Recarregar lista de contas
                    setTimeout(function() {
                        carregarListaContas();
                        if (response.conta) {
                            var nova = {
                                id: String(response.conta.id),
                                texto: response.conta.nome_conta || formData.nome_conta,
                                idEmpresa: String(response.conta.id_empresa || formData.id_empresa),
                                idOperadora: String(response.conta.id_operadora || formData.id_operadora)
                            };
                            window.contasImportacaoTodas = (window.contasImportacaoTodas || []).filter(function(item) {
                                return String(item.id) !== nova.id;
                            }).concat([nova]);
                        }
                        if (typeof window.filtrarContasImportacaoTelecom === 'function') {
                            window.filtrarContasImportacaoTelecom();
                        }
                    }, 300);
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.log('Erro AJAX (Conta):', xhr, status, error);
                console.log('Status:', xhr.status);
                console.log('Response:', xhr.responseText);
                
                var errorMsg = 'Erro ao ' + (contaId ? 'atualizar' : 'cadastrar') + ' conta.';
                
                if (xhr.responseJSON?.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 422) {
                    errorMsg = 'Já existe uma conta com este nome para esta operadora.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor. Tente novamente.';
                }
                
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Função para salvar colaborador(es)
    function salvarColaboradorPopup() {
        var colaboradorId = $('#colaborador_id_popup').val();
        var idEmpresa = $('#id_empresa_colaborador_popup').val();
        
        if (!idEmpresa) {
            alert('Por favor, selecione uma empresa.');
            return;
        }
        
        // Verificar se é edição ou cadastro
        if (colaboradorId && colaboradorId !== '') {
            // EDIÇÃO: usar campos simples (nome_colaborador e cpf)
            var nomeColaborador = $('#nome_colaborador_popup').val();
            
            if (!nomeColaborador || nomeColaborador.trim() === '') {
                alert('Por favor, informe o nome do colaborador.');
                return;
            }
            
            // Verificar se login está ativado
            var ativarLogin = $('#ativar_login_colaborador_popup').is(':checked');
            var loginValue = ativarLogin ? $('#login_colaborador_popup').val() || null : null;
            var senhaInformada = ($('#senha_colaborador_popup').val() || '').trim();
            
            var formData = {
                nome_colaborador: nomeColaborador,
                cpf: $('#cpf_colaborador_popup').val() || null,
                id_empresa: idEmpresa,
                login: loginValue,
                perfil: $('#perfil_colaborador_popup').val() || null,
                cidade: $('#cidade_colaborador_popup').val() || null,
                uf: $('#uf_colaborador_popup').val() || null,
                cep: $('#cep_colaborador_popup').val() || null,
                endereco: $('#endereco_colaborador_popup').val() || null,
                bairro: $('#bairro_colaborador_popup').val() || null,
                cargo: $('#cargo_colaborador_popup').val() || null,
                email_contato: $('#email_contato_colaborador_popup').val() || null,
                _method: 'PUT',
                _token: '{{ csrf_token() }}'
            };
            
            if (senhaInformada !== '') {
                formData.senha = senhaInformada;
            }
            
            var url = '{{ url("/telecom-colaboradores") }}/' + colaboradorId;
            
            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('✅ Colaborador atualizado com sucesso!');
                        $('#modalCadastroColaborador').modal('hide');
                        resetarFormularioCadastroRapido('#form-colaborador-popup');
                        $('#colaborador_id_popup').val('');
                        // Recarregar lista de colaboradores
                        setTimeout(function() {
                            carregarListaColaboradores();
                        }, 300);
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao atualizar colaborador.';
                    if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    alert('❌ ' + errorMsg);
                }
            });
        } else {
            // CADASTRO: usar campos simples para um único colaborador
            var nomeColaborador = $('#nome_colaborador_popup').val();
            
            if (!nomeColaborador || nomeColaborador.trim() === '') {
                alert('Por favor, informe o nome do colaborador.');
                return;
            }
            
            // Verificar se login está ativado
            var ativarLogin = $('#ativar_login_colaborador_popup').is(':checked');
            var loginValue = ativarLogin ? $('#login_colaborador_popup').val() || null : null;
            
            var formData = {
                nome_colaborador: nomeColaborador,
                cpf: $('#cpf_colaborador_popup').val() || null,
                id_empresa: idEmpresa,
                login: loginValue,
                senha: ($('#senha_colaborador_popup').val() || '').trim() || null,
                perfil: $('#perfil_colaborador_popup').val() || null,
                cidade: $('#cidade_colaborador_popup').val() || null,
                uf: $('#uf_colaborador_popup').val() || null,
                cep: $('#cep_colaborador_popup').val() || null,
                endereco: $('#endereco_colaborador_popup').val() || null,
                bairro: $('#bairro_colaborador_popup').val() || null,
                cargo: $('#cargo_colaborador_popup').val() || null,
                email_contato: $('#email_contato_colaborador_popup').val() || null,
                telefones_vinculacao: $('#telefones_vinculacao_popup').val() || null,
                _token: '{{ csrf_token() }}'
            };
            
            $.ajax({
                url: '{{ route("telecom-colaboradores.store") }}',
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('✅ ' + (response.message || 'Colaborador cadastrado com sucesso!'));
                        $('#modalCadastroColaborador').modal('hide');
                        resetarFormularioCadastroRapido('#form-colaborador-popup');
                        // Recarregar lista de colaboradores
                        setTimeout(function() {
                            carregarListaColaboradores();
                        }, 300);
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao cadastrar colaborador.';
                    if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.status === 422) {
                        errorMsg = 'Erro de validação. Verifique os dados informados.';
                    } else if (xhr.status === 500) {
                        errorMsg = 'Erro interno no servidor. Tente novamente.';
                    }
                    alert('❌ ' + errorMsg);
                }
            });
        }
    }
    
    // Tornar funções de colaborador acessíveis globalmente
    window.carregarListaColaboradores = carregarListaColaboradores;
    window.editarColaborador = editarColaborador;
    window.abrirCadastroColaborador = abrirCadastroColaborador;
    window.excluirColaborador = excluirColaborador;
    window.removerColaborador = removerColaborador;
    window.executarExclusaoColaborador = executarExclusaoColaborador;
    window.salvarColaboradorPopup = salvarColaboradorPopup;
    
    // ==================== FUNÇÕES PARA PLANOS ====================
    
    // Botão Planos - abre lista de planos
    $(document).off('click.cadastroRapidoPlano', '#btn-cadastro-plano-popup').on('click.cadastroRapidoPlano', '#btn-cadastro-plano-popup', function(e) {
        e.preventDefault();
        e.stopPropagation();
        // Limpar filtros ao abrir
        $('#filtro-empresa-planos').val('');
        $('#filtro-nome-planos').val('');
        $('#filtro-status-planos').val('');
        
        // Não carregar automaticamente - esperar filtro
        var tbody = $('#tbody-lista-planos');
        tbody.empty();
        tbody.append('<tr><td colspan="5" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar planos.</td></tr>');
        abrirModalCadastroRapidoUi('#modalListaPlanos');
    });
    
    // Event delegation para filtros de planos
    $(document).on('change', '#filtro-empresa-planos', function() {
        carregarListaPlanos();
    });
    
    $(document).on('change', '#filtro-status-planos', function() {
        carregarListaPlanos();
    });
    
    // Debounce para o campo de busca por nome
    var timeoutBuscaPlano;
    $(document).on('keyup', '#filtro-nome-planos', function() {
        clearTimeout(timeoutBuscaPlano);
        timeoutBuscaPlano = setTimeout(function() {
            carregarListaPlanos();
        }, 500);
    });
    
    function carregarListaPlanos() {
        // Obter filtros
        var empresaId = $('#filtro-empresa-planos').val();
        var nomePlano = $('#filtro-nome-planos').val();
        var statusFiltro = $('#filtro-status-planos').val();
        
        // Verificar se pelo menos um filtro foi aplicado
        var temFiltro = (empresaId && empresaId !== '') || 
                        (nomePlano && nomePlano.trim() !== '') || 
                        (statusFiltro && statusFiltro !== '');
        
        // Se não tiver filtro, mostrar mensagem
        if (!temFiltro) {
            var tbody = $('#tbody-lista-planos');
            tbody.empty();
            tbody.append('<tr><td colspan="5" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar planos.</td></tr>');
            return;
        }
        
        var dadosFiltro = { format: 'json' };
        if (empresaId && empresaId !== '') {
            dadosFiltro.empresa = empresaId;
        }
        if (nomePlano && nomePlano.trim() !== '') {
            dadosFiltro.search = nomePlano.trim();
        }
        if (statusFiltro && statusFiltro !== '') {
            dadosFiltro.status = statusFiltro;
        }
        
        $.ajax({
            url: '{{ route("telecom-planos.index") }}',
            type: 'GET',
            data: dadosFiltro,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                console.log('Resposta do servidor (Planos):', response);
                var tbody = $('#tbody-lista-planos');
                tbody.empty();
                
                if (response && response.planos && response.planos.length > 0) {
                    console.log('Encontrados ' + response.planos.length + ' planos');
                    response.planos.forEach(function(plano) {
                        var valorDisplay = plano.valor ? 'R$ ' + parseFloat(plano.valor).toFixed(2).replace('.', ',') : '-';
                        var qtdTelefones = parseInt(plano.qtd_telefones != null ? plano.qtd_telefones : (plano.telefones_count || 0), 10) || 0;
                        var qtdBadge = qtdTelefones > 0
                            ? '<span class="badge badge-info" title="' + qtdTelefones + ' telefone(s) vinculado(s) — plano em uso">' + qtdTelefones + '</span>'
                            : '<span class="badge badge-secondary" title="Nenhum telefone vinculado — plano não usado">0</span>';
                        
                        var row = '<tr>' +
                            '<td>' + (plano.empresa || '-') + '</td>' +
                            '<td>' + (plano.nome_plano || '-') + '</td>' +
                            '<td>' + valorDisplay + '</td>' +
                            '<td style="text-align:center;">' + qtdBadge + '</td>' +
                            '<td>' +
                            '<button type="button" class="btn btn-sm btn-warning mr-1" onclick="editarPlano(' + plano.id + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-edit"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm btn-danger" onclick="excluirPlano(' + plano.id + ', \'' + (plano.nome_plano || 'Plano').replace(/'/g, "\\'") + '\', ' + qtdTelefones + ')" style="font-size: 10px; padding: 2px 8px;">' +
                            '<i class="fas fa-trash"></i> Excluir' +
                            '</button>' +
                            '</td>' +
                            '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="5" class="text-center text-muted">Nenhum plano encontrado com os filtros aplicados.</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar lista de planos:', {xhr: xhr, status: status, error: error});
                console.error('Response Text:', xhr.responseText);
                console.error('Status Code:', xhr.status);
                var tbody = $('#tbody-lista-planos');
                tbody.empty();
                var errorMsg = 'Erro ao carregar planos.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                tbody.append('<tr><td colspan="5" class="text-center text-danger">' + errorMsg + '</td></tr>');
            }
        });
    }
    
    function abrirCadastroPlano() {
        $('#modalListaPlanos').modal('hide');
        resetarFormularioCadastroRapido('#form-plano-popup');
        $('#plano_id_popup').val('');
        $('#titulo-modal-plano').html('<i class="fas fa-mobile-alt me-1"></i>Cadastrar Plano');
        // Mostrar campos de cadastro
        $('#div-telefones-vinculados-plano').hide();
        $('#div-telefones-vinculacao-cadastro-plano').show();
        $('#div-telefones-vinculacao-edicao-plano').hide();
        abrirModalCadastroRapidoUi('#modalCadastroPlano');
    }
    
    function editarPlano(id) {
        $('#modalListaPlanos').modal('hide');
        
        // Fechar modal de cadastro se estiver aberto
        $('#modalCadastroPlano').modal('hide');
        
        // Aguardar um pouco para garantir que o modal foi fechado
        setTimeout(function() {
            // Resetar formulário
            resetarFormularioCadastroRapido('#form-plano-popup');
            $('#plano_id_popup').val(id);
            $('#titulo-modal-plano').html('<i class="fas fa-mobile-alt me-1"></i>Editar Plano');
            
            // Mostrar campos de edição
            $('#div-telefones-vinculados-plano').show();
            $('#div-telefones-vinculacao-cadastro-plano').hide();
            $('#div-telefones-vinculacao-edicao-plano').show();
            
            // Carregar dados do plano
            $.ajax({
                url: '{{ url("/telecom-planos") }}/' + id + '/edit',
                type: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success && response.plano) {
                        var plano = response.plano;
                        
                        // Preencher campos
                        $('#plano_id_popup').val(plano.id || '');
                        $('#id_empresa_plano_popup').val(plano.id_empresa || '');
                        $('#nome_plano_popup').val(plano.nome_plano || '');
                        $('#valor_plano_popup').val(plano.valor || '');
                        $('#status_plano_popup').val(plano.status ? '1' : '0');
                        
                        // Carregar telefones vinculados
                        if (response.telefones && response.telefones.length > 0) {
                            var tbody = $('#tbody-telefones-vinculados-plano');
                            tbody.empty();
                            
                            response.telefones.forEach(function(tel) {
                                var row = '<tr>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' + (tel.colaborador || '-') + '</td>' +
                                    '<td style="font-size: 10px; padding: 4px;">' +
                                    '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefonePlano(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                    '<i class="fas fa-unlink"></i> Remover' +
                                    '</button>' +
                                    '</td>' +
                                    '</tr>';
                                tbody.append(row);
                            });
                        } else {
                            var tbody = $('#tbody-telefones-vinculados-plano');
                            tbody.empty();
                            tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este plano.</td></tr>');
                        }
                        
                        // Limpar campo de telefones de vinculação na edição
                        $('#telefones_vinculacao_edicao_plano_popup').val('');
                        
                        // Mostrar modal
                        abrirModalCadastroRapidoUi('#modalCadastroPlano');
                    } else {
                        alert('Erro ao carregar dados do plano.');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar plano:', {xhr: xhr, status: status, error: error});
                    alert('Erro ao carregar dados do plano. Status: ' + xhr.status);
                }
            });
        }, 300);
    }
    
    function excluirPlano(id, nomePlano, qtdTelefones) {
        qtdTelefones = parseInt(qtdTelefones, 10) || 0;
        if (qtdTelefones > 0) {
            alert('Não é possível excluir o plano "' + nomePlano + '".\n\nExistem ' + qtdTelefones + ' telefone(s) vinculado(s).\nDesvincule os telefones antes de excluir.');
            return;
        }
        if (!confirm('Excluir definitivamente o plano "' + nomePlano + '"?\n\nSó é permitido porque não há telefones vinculados.\nEsta ação não pode ser desfeita.')) {
            return;
        }
        
        executarExclusaoPlano(id);
    }
    
    function executarExclusaoPlano(id) {
        $.ajax({
            url: '{{ url("/telecom-planos") }}/' + id + '/delete',
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('✅ ' + (response.message || 'Plano excluído com sucesso!'));
                    // Recarregar lista de planos
                    setTimeout(function() {
                        carregarListaPlanos();
                    }, 300);
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao excluir plano:', {xhr: xhr, status: status, error: error});
                var errorMsg = 'Erro ao excluir plano.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg = 'Plano não encontrado.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor.';
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function salvarPlanoPopup() {
        var planoId = $('#plano_id_popup').val();
        var idEmpresa = $('#id_empresa_plano_popup').val();
        
        if (!idEmpresa) {
            alert('Por favor, selecione uma empresa.');
            return;
        }
        
        var nomePlano = $('#nome_plano_popup').val();
        if (!nomePlano || nomePlano.trim() === '') {
            alert('Por favor, informe o nome do plano.');
            return;
        }
        
        if (planoId && planoId !== '') {
            // EDIÇÃO
            var formData = {
                nome_plano: nomePlano,
                id_empresa: idEmpresa,
                valor: $('#valor_plano_popup').val() || null,
                status: $('#status_plano_popup').val() || '1',
                telefones_vinculacao_edicao: $('#telefones_vinculacao_edicao_plano_popup').val() || null,
                _method: 'PUT',
                _token: '{{ csrf_token() }}'
            };
            
            var url = '{{ url("/telecom-planos") }}/' + planoId;
            
            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        var mensagem = '✅ Plano atualizado com sucesso!';
                        if (response.telefones_associados !== undefined && response.telefones_associados > 0) {
                            mensagem += ' ' + response.telefones_associados + ' telefone(s) vinculado(s).';
                        }
                        alert(mensagem);
                        
                        // Se foram vinculados telefones, manter modal aberto e recarregar a lista de telefones vinculados
                        if (response.telefones_associados !== undefined && response.telefones_associados > 0) {
                            var planoId = $('#plano_id_popup').val();
                            if (planoId) {
                                // Recarregar telefones vinculados
                                $.ajax({
                                    url: '{{ url("/telecom-planos") }}/' + planoId + '/edit',
                                    type: 'GET',
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Accept': 'application/json'
                                    },
                                    success: function(responseEdit) {
                                        if (responseEdit.success && responseEdit.telefones) {
                                            var tbody = $('#tbody-telefones-vinculados-plano');
                                            tbody.empty();
                                            
                                            if (responseEdit.telefones.length > 0) {
                                                responseEdit.telefones.forEach(function(tel) {
                                                    var row = '<tr>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.colaborador || '-') + '</td>' +
                                                        '<td style="font-size: 10px; padding: 4px;">' +
                                                        '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefonePlano(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                                        '<i class="fas fa-unlink"></i> Remover' +
                                                        '</button>' +
                                                        '</td>' +
                                                        '</tr>';
                                                    tbody.append(row);
                                                });
                                            } else {
                                                tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este plano.</td></tr>');
                                            }
                                            
                                            // Limpar campo de telefones de vinculação
                                            $('#telefones_vinculacao_edicao_plano_popup').val('');
                                        }
                                    },
                                    error: function(xhr, status, error) {
                                        console.error('Erro ao recarregar telefones:', error);
                                    }
                                });
                            }
                        } else {
                            // Limpar campo de telefones de vinculação e fechar modal
                            $('#telefones_vinculacao_edicao_plano_popup').val('');
                            $('#modalCadastroPlano').modal('hide');
                            resetarFormularioCadastroRapido('#form-plano-popup');
                            $('#plano_id_popup').val('');
                            
                            // Recarregar lista de planos
                            setTimeout(function() {
                                carregarListaPlanos();
                            }, 300);
                        }
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao atualizar plano.';
                    if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    alert('❌ ' + errorMsg);
                }
            });
        } else {
            // CADASTRO
            var formData = {
                nome_plano: nomePlano,
                id_empresa: idEmpresa,
                valor: $('#valor_plano_popup').val() || null,
                status: $('#status_plano_popup').val() || '1',
                telefones_vinculacao: $('#telefones_vinculacao_plano_popup').val() || null,
                _token: '{{ csrf_token() }}'
            };
            
            $.ajax({
                url: '{{ route("telecom-planos.store") }}',
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert('✅ ' + (response.message || 'Plano cadastrado com sucesso!'));
                        $('#modalCadastroPlano').modal('hide');
                        resetarFormularioCadastroRapido('#form-plano-popup');
                        // Recarregar lista de planos
                        setTimeout(function() {
                            carregarListaPlanos();
                        }, 300);
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao cadastrar plano.';
                    if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.status === 422) {
                        errorMsg = 'Erro de validação. Verifique os dados informados.';
                    } else if (xhr.status === 500) {
                        errorMsg = 'Erro interno no servidor. Tente novamente.';
                    }
                    alert('❌ ' + errorMsg);
                }
            });
        }
    }
    
    // Função para desvincular telefone do plano
    function desvincularTelefonePlano(telefoneId, numeroTelefone) {
        if (!confirm('Deseja realmente desvincular o telefone ' + numeroTelefone + ' deste plano?')) {
            return;
        }
        
        $.ajax({
            url: '{{ url("/telecom-telefones") }}/' + telefoneId + '/desvincular-plano',
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('✅ ' + (response.message || 'Telefone desvinculado com sucesso!'));
                    
                    // Recarregar a lista completa de telefones vinculados
                    var planoId = $('#plano_id_popup').val();
                    if (planoId) {
                        $.ajax({
                            url: '{{ url("/telecom-planos") }}/' + planoId + '/edit',
                            type: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            success: function(response) {
                                if (response.success && response.telefones) {
                                    var tbody = $('#tbody-telefones-vinculados-plano');
                                    tbody.empty();
                                    
                                    if (response.telefones.length > 0) {
                                        response.telefones.forEach(function(tel) {
                                            var row = '<tr>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' + (tel.colaborador || '-') + '</td>' +
                                                '<td style="font-size: 10px; padding: 4px;">' +
                                                '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefonePlano(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                                '<i class="fas fa-unlink"></i> Remover' +
                                                '</button>' +
                                                '</td>' +
                                                '</tr>';
                                            tbody.append(row);
                                        });
                                    } else {
                                        tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este plano.</td></tr>');
                                    }
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error('Erro ao recarregar telefones:', error);
                            }
                        });
                    }
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao desvincular telefone:', {xhr: xhr, status: status, error: error});
                var errorMsg = 'Erro ao desvincular telefone.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg = 'Telefone não encontrado.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor.';
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Tornar funções de plano acessíveis globalmente
    window.carregarListaPlanos = carregarListaPlanos;
    window.editarPlano = editarPlano;
    window.abrirCadastroPlano = abrirCadastroPlano;
    window.excluirPlano = excluirPlano;
    window.executarExclusaoPlano = executarExclusaoPlano;
    window.salvarPlanoPopup = salvarPlanoPopup;
    window.desvincularTelefonePlano = desvincularTelefonePlano;
    
    // ==================== FUNÇÕES PARA CENTROS DE CUSTO ====================
    
    // Botão Centro de Custo - abre lista de centros de custo
    $(document).off('click.cadastroRapidoCc', '#btn-cadastro-cc-popup').on('click.cadastroRapidoCc', '#btn-cadastro-cc-popup', function(e) {
        e.preventDefault();
        e.stopPropagation();
        // Limpar filtros ao abrir
        $('#filtro-empresa-cc').val('');
        $('#filtro-nome-cc').val('');
        $('#filtro-status-cc').val('');
        
        // Não carregar automaticamente - esperar filtro
        var tbody = $('#tbody-lista-cc');
        tbody.empty();
        tbody.append('<tr><td colspan="5" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar centros de custo.</td></tr>');
        abrirModalCadastroRapidoUi('#modalListaCentrosCusto');
    });
    
    // Event delegation para filtros de centros de custo - autofiltro
    $(document).on('change', '#filtro-empresa-cc', function() {
        // Carregar categorias dinamicamente e aplicar filtro automaticamente
        carregarCategoriasParaFiltroCC();
        // Limpar categoria selecionada quando empresa mudar
        $('#filtro-categoria-cc').val('');
        // Aplicar filtro automaticamente se houver outros filtros preenchidos
        setTimeout(function() {
            carregarListaCentrosCusto();
        }, 300);
    });
    
    $(document).on('change', '#filtro-categoria-cc', function() {
        // Aplicar filtro automaticamente quando categoria mudar
        carregarListaCentrosCusto();
    });
    
    $(document).on('change', '#filtro-status-cc', function() {
        // Aplicar filtro automaticamente quando status mudar
        carregarListaCentrosCusto();
    });
    
    // Carregar categorias dinamicamente baseado na empresa selecionada
    // Mesma funcionalidade da listbox de centro de custo na lista de categorias
    function carregarCategoriasParaFiltroCC() {
        var empresaId = $('#filtro-empresa-cc').val();
        var $selectCategoria = $('#filtro-categoria-cc');
        
        $selectCategoria.empty();
        $selectCategoria.append('<option value="">Todas as Categorias</option>');
        
        if (!empresaId || empresaId === '') {
            return;
        }
        
        $.ajax({
            url: '{{ route("telecom-categoria-cc.filtrar") }}',
            type: 'GET',
            data: { id_empresa: empresaId },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success && response.categorias) {
                    response.categorias.forEach(function(categoria) {
                        // Mostrar apenas o nome_categoria da tabela telecom_categoria_cc
                        var option = $('<option>', {
                            value: categoria.id,
                            text: categoria.nome_categoria || 'Categoria #' + categoria.id
                        });
                        $selectCategoria.append(option);
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar categorias:', error);
                console.error('Response:', xhr.responseText);
            }
        });
    }
    
    // Debounce para o campo de busca por nome - autofiltro
    var timeoutBuscaCC;
    $(document).on('keyup', '#filtro-nome-cc', function() {
        clearTimeout(timeoutBuscaCC);
        timeoutBuscaCC = setTimeout(function() {
            carregarListaCentrosCusto();
        }, 500);
    });
    
    // Autofiltro ao pressionar Enter no campo de busca
    $(document).on('keypress', '#filtro-nome-cc', function(e) {
        if (e.which === 13) { // Enter
            clearTimeout(timeoutBuscaCC);
            carregarListaCentrosCusto();
        }
    });
    
    function carregarListaCentrosCusto() {
        // Obter filtros
        var empresaId = $('#filtro-empresa-cc').val();
        var nomeCC = $('#filtro-nome-cc').val();
        var statusFiltro = $('#filtro-status-cc').val();
        
        var categoriaId = $('#filtro-categoria-cc').val();
        
        // Verificar se pelo menos um filtro foi aplicado
        var temFiltro = (empresaId && empresaId !== '') || 
                        (categoriaId && categoriaId !== '') ||
                        (nomeCC && nomeCC.trim() !== '') || 
                        (statusFiltro && statusFiltro !== '');
        
        // Se não tiver filtro, mostrar mensagem
        if (!temFiltro) {
            var tbody = $('#tbody-lista-cc');
            tbody.empty();
            tbody.append('<tr><td colspan="5" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar centros de custo.</td></tr>');
            return;
        }
        
        var categoriaId = $('#filtro-categoria-cc').val();
        
        var dadosFiltro = { format: 'json' };
        if (empresaId && empresaId !== '') {
            dadosFiltro.empresa = empresaId;
        }
        if (categoriaId && categoriaId !== '') {
            dadosFiltro.categoria = categoriaId;
        }
        if (nomeCC && nomeCC.trim() !== '') {
            dadosFiltro.search = nomeCC.trim();
        }
        if (statusFiltro && statusFiltro !== '') {
            dadosFiltro.status = statusFiltro;
        }
        
        $.ajax({
            url: '{{ route("telecom-centro-custo.index") }}',
            type: 'GET',
            data: dadosFiltro,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                console.log('Resposta do servidor (Centros de Custo):', response);
                var tbody = $('#tbody-lista-cc');
                tbody.empty();
                
                if (response && response.centros_custo && response.centros_custo.length > 0) {
                    console.log('Encontrados ' + response.centros_custo.length + ' centros de custo');
                    response.centros_custo.forEach(function(cc) {
                        var statusBadge = cc.status 
                            ? '<span class="badge badge-success" style="font-size: 9px;">Ativo</span>'
                            : '<span class="badge badge-secondary" style="font-size: 9px;">Inativo</span>';
                        
                        var btnDesativarTexto = cc.status ? 'Desativar' : 'Ativar';
                        var btnDesativarIcon = cc.status ? 'fa-ban' : 'fa-check';
                        var btnDesativarClass = cc.status ? 'btn-danger' : 'btn-success';
                        
                        var nivelText = cc.nivel_cc === 1 ? 'C1' : (cc.nivel_cc === 2 ? 'C2' : (cc.nivel_cc === 3 ? 'C3' : ''));
                        var categoriaComNivel = (cc.categoria || '-') + (nivelText ? ' (' + nivelText + ')' : '');
                        var qtdTelefones = parseInt(cc.qtd_telefones != null ? cc.qtd_telefones : 0, 10) || 0;
                        var qtdBadge = qtdTelefones > 0
                            ? '<span class="badge badge-info" title="' + qtdTelefones + ' telefone(s) vinculado(s) — centro de custo em uso">' + qtdTelefones + '</span>'
                            : '<span class="badge badge-secondary" title="Nenhum telefone vinculado — centro de custo não usado">0</span>';
                        
                        var row = '<tr>' +
                            '<td style="font-size: 11px;">' + (cc.empresa || '-') + '</td>' +
                            '<td style="font-size: 11px;">' + categoriaComNivel + '</td>' +
                            '<td style="font-size: 11px;">' + (cc.nome_cc || '-') + '</td>' +
                            '<td style="font-size: 11px; text-align:center;">' + qtdBadge + '</td>' +
                            '<td style="font-size: 11px; width: 230px;">' +
                            '<button type="button" class="btn btn-sm btn-info mr-1" onclick="editarCentroCusto(' + cc.id + ')" style="font-size: 9px; padding: 2px 8px; margin-right: 2px; white-space: nowrap;">' +
                            '<i class="fas fa-edit"></i> Editar' +
                            '</button>' +
                            '<button type="button" class="btn btn-sm ' + btnDesativarClass + ' mr-1" onclick="desativarCentroCusto(' + cc.id + ', \'' + (cc.nome_cc || 'Centro de Custo').replace(/'/g, "\\'") + '\', ' + (cc.status ? 'true' : 'false') + ')" style="font-size: 9px; padding: 2px 8px; white-space: nowrap;">' +
                            '<i class="fas ' + btnDesativarIcon + '"></i> ' + btnDesativarTexto +
                            '</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-danger" onclick="removerCentroCusto(' + cc.id + ', \'' + (cc.nome_cc || 'Centro de Custo').replace(/'/g, "\\'") + '\', ' + qtdTelefones + ')" style="font-size: 9px; padding: 2px 8px; white-space: nowrap;">' +
                            '<i class="fas fa-trash"></i> Excluir' +
                            '</button>' +
                            '</td>' +
                            '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="5" class="text-center text-muted">Nenhum centro de custo encontrado com os filtros aplicados.</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar lista de centros de custo:', {xhr: xhr, status: status, error: error});
                var tbody = $('#tbody-lista-cc');
                tbody.empty();
                var errorMsg = 'Erro ao carregar centros de custo.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                tbody.append('<tr><td colspan="5" class="text-center text-danger">' + errorMsg + '</td></tr>');
            }
        });
    }
    
    function abrirCadastroCentroCusto() {
        // Não fechar o modal da lista, apenas ajustar z-index
        resetarFormularioCadastroRapido('#form-cc-popup');
        $('#cc_id_popup').val('');
        $('#titulo-modal-cc').html('<i class="fas fa-sitemap me-1"></i>Cadastrar Centro de Custo');
        // Limpar categorias
        $('#id_categoria_cc_popup').empty().append('<option value="">Selecione primeiro a Empresa</option>');
        // Ajustar z-index para ficar na frente do modal da lista
        if ($('#modalListaCentrosCusto').hasClass('show')) {
            // Se o modal da lista estiver aberto, ajustar z-index e abrir sem backdrop
            $('#modalCadastroCentroCusto').css('z-index', '1060');
            $('.modal-backdrop').last().css('z-index', '1055');
            $('#modalCadastroCentroCusto').modal({backdrop: false, show: true});
        } else {
            $('#modalCadastroCentroCusto').css('z-index', '1050');
            abrirModalCadastroRapidoUi('#modalCadastroCentroCusto');
        }
        // Mostrar campos de cadastro
        $('#div-telefones-vinculados-cc').hide();
        $('#div-telefones-vinculacao-cadastro-cc').show();
        $('#div-telefones-vinculacao-edicao-cc').hide();
        $('#info-nivel-cc-cadastro').text('');
    }
    
    // Carregar categorias quando empresa for selecionada
    $(document).on('change', '#id_empresa_cc_popup', function() {
        var empresaId = $(this).val();
        var categoriaSelect = $('#id_categoria_cc_popup');
        
        categoriaSelect.empty().append('<option value="">Carregando...</option>');
        
        if (empresaId) {
            $.ajax({
                url: '{{ route("telecom-centro-custo.categorias-por-empresa") }}',
                type: 'GET',
                data: { empresa_id: empresaId },
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    categoriaSelect.empty();
                    categoriaSelect.append('<option value="">Selecione</option>');
                    
                    if (response.categorias && response.categorias.length > 0) {
                        response.categorias.forEach(function(cat) {
                            categoriaSelect.append('<option value="' + cat.id + '" data-nivel="' + (cat.nivel_cc || 1) + '">' + cat.nome_categoria + '</option>');
                        });
                    }
                },
                error: function() {
                    categoriaSelect.empty().append('<option value="">Erro ao carregar categorias</option>');
                }
            });
        } else {
            categoriaSelect.empty().append('<option value="">Selecione primeiro a Empresa</option>');
        }
    });
    
    // Atualizar informação do nível CC quando categoria for selecionada
    $(document).on('change', '#id_categoria_cc_popup', function() {
        var selectedOption = $(this).find('option:selected');
        var nivelCC = selectedOption.data('nivel') || 1;
        var campoCC = nivelCC == 1 ? 'id_cc1' : (nivelCC == 2 ? 'id_cc2' : 'id_cc3');
        var texto = 'Os telefones serão vinculados ao campo ' + campoCC + ' (Categoria ' + nivelCC + ')';
        
        $('#info-nivel-cc').text(texto);
        $('#info-nivel-cc-cadastro').text(texto);
    });
    
    function editarCentroCusto(id) {
        // Não fechar o modal da lista, apenas ajustar z-index
        // Resetar formulário
        resetarFormularioCadastroRapido('#form-cc-popup');
        $('#cc_id_popup').val(id);
        $('#titulo-modal-cc').html('<i class="fas fa-sitemap me-1"></i>Editar Centro de Custo');
        
        // Mostrar campos de edição
        $('#div-telefones-vinculados-cc').show();
        $('#div-telefones-vinculacao-cadastro-cc').hide();
        $('#div-telefones-vinculacao-edicao-cc').show();
        
        // Carregar dados do centro de custo
        $.ajax({
            url: '{{ url("/telecom-centro-custo") }}/' + id + '/edit',
                type: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                success: function(response) {
                    if (response.success && response.centro_custo) {
                        var cc = response.centro_custo;
                        
                        // Preencher campos
                        $('#cc_id_popup').val(cc.id || '');
                        $('#id_empresa_cc_popup').val(cc.id_empresa || '').trigger('change');
                        
                        // Aguardar categorias carregarem
                        setTimeout(function() {
                            $('#id_categoria_cc_popup').val(cc.id_categoria || '');
                            $('#nome_cc_popup').val(cc.nome_cc || '');
                            $('#status_cc_popup').val(cc.status ? '1' : '0');
                            
                            // Atualizar informação do nível CC
                            if (cc.campo_cc) {
                                var texto = 'Os telefones serão vinculados ao campo ' + cc.campo_cc + ' (Categoria ' + (cc.nivel_cc || 1) + ')';
                                $('#info-nivel-cc').text(texto);
                            }
                            
                            // Carregar telefones vinculados
                            if (response.telefones && response.telefones.length > 0) {
                                var tbody = $('#tbody-telefones-vinculados-cc');
                                tbody.empty();
                                
                                response.telefones.forEach(function(tel) {
                                    var row = '<tr>' +
                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.empresa || '-') + '</td>' +
                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.operadora || '-') + '</td>' +
                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.conta || '-') + '</td>' +
                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.numero_telefone || '-') + '</td>' +
                                        '<td style="font-size: 10px; padding: 4px;">' + (tel.colaborador || '-') + '</td>' +
                                        '<td style="font-size: 10px; padding: 4px;">' +
                                        '<button type="button" class="btn btn-sm btn-danger" onclick="desvincularTelefoneCentroCusto(' + tel.id + ', \'' + (tel.numero_telefone || '').replace(/'/g, "\\'") + '\', \'' + (tel.campo_cc || 'id_cc1') + '\')" style="font-size: 9px; padding: 2px 6px;" title="Desvincular telefone">' +
                                        '<i class="fas fa-unlink"></i> Remover' +
                                        '</button>' +
                                        '</td>' +
                                        '</tr>';
                                    tbody.append(row);
                                });
                            } else {
                                var tbody = $('#tbody-telefones-vinculados-cc');
                                tbody.empty();
                                tbody.append('<tr><td colspan="6" class="text-center text-muted" style="font-size: 10px;">Nenhum telefone vinculado a este centro de custo.</td></tr>');
                            }
                            
                            // Limpar campo de telefones de vinculação na edição
                            $('#telefones_vinculacao_edicao_cc_popup').val('');
                            
                            // Ajustar z-index para ficar na frente do modal da lista
                            if ($('#modalListaCentrosCusto').hasClass('show')) {
                                // Se o modal da lista estiver aberto, ajustar z-index e abrir sem backdrop
                                $('#modalCadastroCentroCusto').css('z-index', '1060');
                                $('.modal-backdrop').last().css('z-index', '1055');
                                $('#modalCadastroCentroCusto').modal({backdrop: false, show: true});
                            } else {
                                $('#modalCadastroCentroCusto').css('z-index', '1050');
                                abrirModalCadastroRapidoUi('#modalCadastroCentroCusto');
                            }
                        }, 500);
                    } else {
                        alert('Erro ao carregar dados do centro de custo.');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Erro ao carregar centro de custo:', {xhr: xhr, status: status, error: error});
                    alert('Erro ao carregar dados do centro de custo. Status: ' + xhr.status);
                }
            });
    }
    
    function desativarCentroCusto(id, nomeCC, estaAtivo) {
        var acao = estaAtivo ? 'desativar' : 'ativar';
        var mensagem = estaAtivo 
            ? 'Deseja realmente desativar o centro de custo "' + nomeCC + '"?\n\nEsta ação irá:\n- Desvincular todos os telefones deste centro de custo (campo id_cc será atualizado para null)\n- Tornar o centro de custo inativo'
            : 'Deseja realmente ativar o centro de custo "' + nomeCC + '"?';
        
        if (!confirm(mensagem)) {
            return;
        }
        
        executarDesativacaoCentroCusto(id, estaAtivo);
    }

    function removerCentroCusto(id, nomeCC, qtdTelefones) {
        qtdTelefones = parseInt(qtdTelefones, 10) || 0;
        if (qtdTelefones > 0) {
            alert('Não é possível excluir o centro de custo "' + nomeCC + '".\n\nExistem ' + qtdTelefones + ' telefone(s) vinculado(s).\nDesvincule os telefones antes de excluir.');
            return;
        }
        if (!confirm('Excluir definitivamente o centro de custo "' + nomeCC + '"?\n\nSó é permitido porque não há telefones vinculados.\nEsta ação não pode ser desfeita.')) {
            return;
        }

        $.ajax({
            url: '{{ url("/telecom-centro-custo") }}/' + id + '/excluir',
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('✅ ' + (response.message || 'Centro de custo excluído com sucesso!'));
                    carregarListaCentrosCusto();
                } else {
                    alert('❌ ' + (response.message || 'Não foi possível excluir o centro de custo.'));
                }
            },
            error: function(xhr) {
                var errorMsg = 'Erro ao excluir centro de custo.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function executarDesativacaoCentroCusto(id, estaAtivo) {
        $.ajax({
            url: '{{ url("/telecom-centro-custo") }}/' + id + '/delete',
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    alert('✅ ' + (response.message || 'Centro de custo ' + (estaAtivo ? 'desativado' : 'ativado') + ' com sucesso!'));
                    // Recarregar lista de centros de custo
                    setTimeout(function() {
                        carregarListaCentrosCusto();
                    }, 300);
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao desativar centro de custo:', {xhr: xhr, status: status, error: error});
                var errorMsg = 'Erro ao desativar centro de custo.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.status === 404) {
                    errorMsg = 'Centro de custo não encontrado.';
                } else if (xhr.status === 500) {
                    errorMsg = 'Erro interno no servidor.';
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Função para salvar centro de custo
    function salvarCentroCustoPopup() {
        var ccId = $('#cc_id_popup').val();
        var idEmpresa = $('#id_empresa_cc_popup').val();
        var idCategoria = $('#id_categoria_cc_popup').val();
        var nomeCC = $('#nome_cc_popup').val();
        
        if (!idEmpresa) {
            alert('Por favor, selecione uma empresa.');
            return;
        }
        
        if (!idCategoria) {
            alert('Por favor, selecione uma categoria.');
            return;
        }
        
        if (!nomeCC || nomeCC.trim() === '') {
            alert('Por favor, informe o nome do centro de custo.');
            return;
        }
        
        if (ccId && ccId !== '') {
            // EDIÇÃO
            var formData = {
                nome_cc: nomeCC,
                id_empresa: idEmpresa,
                id_categoria: idCategoria,
                status: $('#status_cc_popup').val() || '1',
                telefones_vinculacao_edicao: $('#telefones_vinculacao_edicao_cc_popup').val() || null,
                _method: 'PUT',
                _token: '{{ csrf_token() }}'
            };
            
            var url = '{{ url("/telecom-centro-custo") }}/' + ccId;
            
            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        var mensagem = '✅ Centro de Custo atualizado com sucesso!';
                        if (response.telefones_associados !== undefined && response.telefones_associados > 0) {
                            mensagem += ' ' + response.telefones_associados + ' telefone(s) vinculado(s).';
                        }
                        alert(mensagem);
                        
                        // Se foram vinculados telefones, manter modal aberto e recarregar a lista de telefones vinculados
                        if (response.telefones_associados !== undefined && response.telefones_associados > 0) {
                            var ccId = $('#cc_id_popup').val();
                            if (ccId) {
                                // Recarregar telefones vinculados
                                editarCentroCusto(ccId);
                                return;
                            }
                        } else {
                            // Limpar campo de telefones de vinculação e fechar modal
                            $('#telefones_vinculacao_edicao_cc_popup').val('');
                            fecharModalCentroCusto();
                            resetarFormularioCadastroRapido('#form-cc-popup');
                            $('#cc_id_popup').val('');
                            
                            // Recarregar lista de centros de custo
                            setTimeout(function() {
                                carregarListaCentrosCusto();
                            }, 300);
                        }
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao atualizar centro de custo.';
                    if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    alert('❌ ' + errorMsg);
                }
            });
        } else {
            // CADASTRO
            var formData = {
                nome_cc: nomeCC,
                id_empresa: idEmpresa,
                id_categoria: idCategoria,
                status: $('#status_cc_popup').val() || '1',
                telefones_vinculacao: $('#telefones_vinculacao_cc_popup').val() || null,
                _token: '{{ csrf_token() }}'
            };
            
            $.ajax({
                url: '{{ route("telecom-centro-custo.store") }}',
                type: 'POST',
                data: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        var mensagem = '✅ Centro de Custo criado com sucesso!';
                        if (response.telefones_associados !== undefined && response.telefones_associados > 0) {
                            mensagem += ' ' + response.telefones_associados + ' telefone(s) vinculado(s).';
                        }
                        alert(mensagem);
                        fecharModalCentroCusto();
                        resetarFormularioCadastroRapido('#form-cc-popup');
                        $('#cc_id_popup').val('');
                        // Recarregar lista de centros de custo
                        setTimeout(function() {
                            carregarListaCentrosCusto();
                        }, 300);
                    } else {
                        alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                },
                error: function(xhr, status, error) {
                    var errorMsg = 'Erro ao criar centro de custo.';
                    if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    alert('❌ ' + errorMsg);
                }
            });
        }
    }
    
    function desvincularTelefoneCentroCusto(telefoneId, numeroTelefone, campoCC) {
        if (!confirm('Deseja realmente desvincular o telefone ' + numeroTelefone + ' deste centro de custo?')) {
            return;
        }
        
        // Construir URL corretamente
        var url = '{{ url("/telecom-telefones") }}/' + telefoneId + '/desvincular-centro-custo';
        
        $.ajax({
            url: url,
            type: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            data: {
                campo_cc: campoCC,
                _token: '{{ csrf_token() }}'
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('✅ Telefone desvinculado com sucesso!');
                    // Recarregar dados do centro de custo
                    var ccId = $('#cc_id_popup').val();
                    if (ccId) {
                        editarCentroCusto(ccId);
                    }
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro ao desvincular telefone'));
                }
            },
            error: function(xhr, status, error) {
                var errorMsg = 'Erro ao desvincular telefone.';
                if (xhr.responseJSON?.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    // Tornar funções de centro de custo acessíveis globalmente
    window.carregarListaCentrosCusto = carregarListaCentrosCusto;
    
    // ========== FUNÇÕES PARA GERENCIAR CATEGORIAS CC ==========
    
    // Alternar entre Categoria e Centro de Custo
    $(document).on('click', '#btn-mostrar-categorias-cc', function() {
        $('#btn-mostrar-categorias-cc').removeClass('btn-outline-primary').addClass('btn-primary');
        $('#btn-mostrar-centros-custo').removeClass('btn-primary').addClass('btn-outline-primary');
        $('#filtros-categorias-cc').show();
        $('#filtros-centros-custo').hide();
        $('#div-lista-categorias-cc').show();
        $('#div-lista-centros-custo').hide();
        // Limpar e resetar filtros de categorias
        $('#filtro-empresa-categorias-cc').val('');
        $('#filtro-categoria-categorias-cc').empty().append('<option value="">Todas as Categorias</option>');
        // Limpar lista
        var tbody = $('#tbody-lista-categorias-cc-modal');
        tbody.empty();
        tbody.append('<tr><td colspan="4" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar categorias.</td></tr>');
    });
    
    $(document).on('click', '#btn-mostrar-centros-custo', function() {
        $('#btn-mostrar-centros-custo').removeClass('btn-outline-primary').addClass('btn-primary');
        $('#btn-mostrar-categorias-cc').removeClass('btn-primary').addClass('btn-outline-primary');
        $('#filtros-centros-custo').show();
        $('#filtros-categorias-cc').hide();
        $('#div-lista-centros-custo').show();
        $('#div-lista-categorias-cc').hide();
    });
    
    // Event delegation para filtros de categorias - autofiltro
    $(document).on('change', '#filtro-empresa-categorias-cc', function() {
        // Carregar categorias da empresa selecionada
        carregarCategoriasParaFiltroCategoriaModal();
        // Limpar categoria selecionada quando empresa mudar
        $('#filtro-categoria-categorias-cc').val('');
        // Aplicar filtro automaticamente
        setTimeout(function() {
            carregarListaCategoriasCC();
        }, 300);
    });
    
    $(document).on('change', '#filtro-categoria-categorias-cc', function() {
        // Aplicar filtro automaticamente quando categoria mudar
        carregarListaCategoriasCC();
    });
    
    // Carregar categorias da empresa selecionada (para filtro na lista de categorias)
    function carregarCategoriasParaFiltroCategoriaModal() {
        var empresaId = $('#filtro-empresa-categorias-cc').val();
        var $selectCategoria = $('#filtro-categoria-categorias-cc');
        
        $selectCategoria.empty();
        $selectCategoria.append('<option value="">Todas as Categorias</option>');
        
        if (!empresaId || empresaId === '') {
            return;
        }
        
        $.ajax({
            url: '{{ route("telecom-categoria-cc.filtrar") }}',
            type: 'GET',
            data: { id_empresa: empresaId },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success && response.categorias) {
                    response.categorias.forEach(function(categoria) {
                        var option = $('<option>', {
                            value: categoria.id,
                            text: categoria.nome_categoria || 'Categoria #' + categoria.id
                        });
                        $selectCategoria.append(option);
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar categorias:', error);
            }
        });
    }
    
    
    
    function carregarListaCategoriasCC() {
        var empresaId = $('#filtro-empresa-categorias-cc').val();
        var categoriaId = $('#filtro-categoria-categorias-cc').val();
        
        var temFiltro = (empresaId && empresaId !== '') || 
                        (categoriaId && categoriaId !== '');
        
        if (!temFiltro) {
            var tbody = $('#tbody-lista-categorias-cc-modal');
            tbody.empty();
            tbody.append('<tr><td colspan="4" class="text-center text-muted" style="font-size: 11px;"><i class="fas fa-filter me-1"></i>Use os filtros acima para buscar categorias.</td></tr>');
            return;
        }
        
        var dadosFiltro = { format: 'json' };
        if (empresaId && empresaId !== '') {
            dadosFiltro.empresa = empresaId;
        }
        // Se uma categoria específica foi selecionada, não precisamos filtrar adicionalmente
        // pois a lista já mostrará apenas as categorias da empresa selecionada
        
        $.ajax({
            url: '{{ route("telecom-categoria-cc.index") }}',
            type: 'GET',
            data: dadosFiltro,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                console.log('Resposta do servidor (Categorias):', response);
                var tbody = $('#tbody-lista-categorias-cc-modal');
                tbody.empty();
                
                if (response && response.success && response.categorias && response.categorias.length > 0) {
                    console.log('Encontradas ' + response.categorias.length + ' categorias');
                    response.categorias.forEach(function(categoria) {
                        var btnDesativarTexto = categoria.status ? 'Desativar' : 'Ativar';
                        var btnDesativarIcon = categoria.status ? 'fa-ban' : 'fa-check';
                        var btnDesativarClass = categoria.status ? 'btn-danger' : 'btn-success';
                        
                        var row = '<tr>' +
                            '<td style="font-size: 11px;">' + (categoria.empresa || 'N/A') + '</td>' +
                            '<td style="font-size: 11px;">' + categoria.nome_categoria + '</td>' +
                            '<td style="font-size: 11px;">' + categoria.nivel_cc_nome + '</td>' +
                            '<td style="font-size: 11px; width: 150px;">' +
                                '<button type="button" class="btn btn-sm btn-info" onclick="editarCategoriaCC(' + categoria.id + ')" style="font-size: 9px; padding: 2px 8px; margin-right: 2px; white-space: nowrap;">' +
                                    '<i class="fas fa-edit"></i> Editar' +
                                '</button>' +
                                '<button type="button" class="btn btn-sm ' + btnDesativarClass + '" onclick="desativarCategoriaCC(' + categoria.id + ', \'' + categoria.nome_categoria.replace(/'/g, "\\'") + '\', ' + (categoria.status ? 'true' : 'false') + ')" style="font-size: 9px; padding: 2px 8px; white-space: nowrap;">' +
                                    '<i class="fas ' + btnDesativarIcon + '"></i> ' + btnDesativarTexto +
                                '</button>' +
                            '</td>' +
                        '</tr>';
                        tbody.append(row);
                    });
                } else {
                    tbody.append('<tr><td colspan="4" class="text-center text-muted" style="font-size: 11px;">Nenhuma categoria encontrada com os filtros aplicados.</td></tr>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar categorias:', error);
                var tbody = $('#tbody-lista-categorias-cc-modal');
                tbody.empty();
                tbody.append('<tr><td colspan="4" class="text-center text-danger" style="font-size: 11px;">Erro ao carregar categorias.</td></tr>');
            }
        });
    }
    
    function abrirCadastroCategoriaCC() {
        resetarFormularioCadastroRapido('#form-categoria-cc-popup');
        $('#categoria_id_popup').val('');
        $('#titulo-modal-categoria-cc').html('<i class="fas fa-tags me-1"></i>Cadastrar Categoria');
        // Ajustar z-index para ficar na frente do modal da lista
        if ($('#modalListaCentrosCusto').hasClass('show')) {
            // Se o modal da lista estiver aberto, ajustar z-index e abrir sem backdrop
            $('#modalCadastroCategoriaCC').css('z-index', '1060');
            $('.modal-backdrop').last().css('z-index', '1055');
            $('#modalCadastroCategoriaCC').modal({backdrop: false, show: true});
        } else {
            $('#modalCadastroCategoriaCC').css('z-index', '1050');
            abrirModalCadastroRapidoUi('#modalCadastroCategoriaCC');
        }
    }
    
    function editarCategoriaCC(id) {
        $.ajax({
            url: '{{ url("/telecom-categoria-cc") }}/' + id + '/edit',
            type: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success && response.categoria) {
                    var cat = response.categoria;
                    $('#categoria_id_popup').val(cat.id);
                    $('#id_empresa_categoria_popup').val(cat.id_empresa);
                    $('#nome_categoria_popup').val(cat.nome_categoria);
                    $('#nivel_cc_popup').val(cat.nivel_cc);
                    $('#status_categoria_popup').val(cat.status ? '1' : '0');
                    $('#titulo-modal-categoria-cc').html('<i class="fas fa-tags me-1"></i>Editar Categoria');
                    // Ajustar z-index para ficar na frente do modal da lista
                    if ($('#modalListaCentrosCusto').hasClass('show')) {
                        // Se o modal da lista estiver aberto, ajustar z-index e abrir sem backdrop
                        $('#modalCadastroCategoriaCC').css('z-index', '1060');
                        $('.modal-backdrop').last().css('z-index', '1055');
                        $('#modalCadastroCategoriaCC').modal({backdrop: false, show: true});
                    } else {
                        $('#modalCadastroCategoriaCC').css('z-index', '1050');
                        abrirModalCadastroRapidoUi('#modalCadastroCategoriaCC');
                    }
                } else {
                    alert('Erro ao carregar dados da categoria.');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar categoria:', error);
                alert('Erro ao carregar dados da categoria.');
            }
        });
    }
    
    function desativarCategoriaCC(id, nomeCategoria, estaAtivo) {
        var acao = estaAtivo ? 'desativar' : 'ativar';
        var acaoTexto = estaAtivo ? 'Desativar' : 'Ativar';
        
        if (!confirm('Tem certeza que deseja ' + acao + ' a categoria "' + nomeCategoria + '"?')) {
            return;
        }
        
        // Similar ao centro de custo, apenas desativar/ativar
        executarDesativacaoCategoriaCC(id, estaAtivo);
    }
    
    function executarDesativacaoCategoriaCC(id, estaAtivo) {
        var url = '{{ url("/telecom-categoria-cc") }}/' + id;
        var novoStatus = estaAtivo ? false : true;
        
        $.ajax({
            url: url,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                status: novoStatus ? 1 : 0,
                _method: 'PUT'
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success) {
                    alert('✓ ' + (response.message || 'Categoria atualizada com sucesso!'));
                    setTimeout(function() {
                        carregarListaCategoriasCC();
                    }, 300);
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao desativar/ativar categoria:', error);
                var errorMsg = 'Erro ao atualizar categoria.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    
    function fecharModalCategoriaCC() {
        // Fechar o modal de cadastro
        $('#modalCadastroCategoriaCC').modal('hide');
        
        // Remover backdrops extras e limpar estilos
        setTimeout(function() {
            // Remover backdrops extras (manter apenas o do modal da lista se existir)
            var backdrops = $('.modal-backdrop');
            if (backdrops.length > 1) {
                // Remove todos os backdrops exceto o primeiro (da lista)
                backdrops.slice(1).remove();
            }
            
            // Ajustar z-index do backdrop restante se houver
            if ($('#modalListaCentrosCusto').hasClass('show')) {
                $('.modal-backdrop').css('z-index', '1040');
                // Garantir que o modal da lista esteja visível
                $('#modalListaCentrosCusto').css('z-index', '1050');
            } else {
                // Se não há modal da lista aberto, remover todos os backdrops
                $('.modal-backdrop').remove();
                // Remover classes do body
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': ''});
            }
            
            // Garantir que o body não fique com overflow hidden se não houver modais
            if ($('.modal.show').length === 0) {
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': ''});
                $('.modal-backdrop').remove();
            }
        }, 300);
    }
    
    function fecharModalCentroCusto() {
        // Fechar o modal de cadastro
        $('#modalCadastroCentroCusto').modal('hide');
        
        // Remover backdrops extras e limpar estilos
        setTimeout(function() {
            // Remover backdrops extras (manter apenas o do modal da lista se existir)
            var backdrops = $('.modal-backdrop');
            if (backdrops.length > 1) {
                // Remove todos os backdrops exceto o primeiro (da lista)
                backdrops.slice(1).remove();
            }
            
            // Ajustar z-index do backdrop restante se houver
            if ($('#modalListaCentrosCusto').hasClass('show')) {
                $('.modal-backdrop').css('z-index', '1040');
                // Garantir que o modal da lista esteja visível
                $('#modalListaCentrosCusto').css('z-index', '1050');
            } else {
                // Se não há modal da lista aberto, remover todos os backdrops
                $('.modal-backdrop').remove();
                // Remover classes do body
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': ''});
            }
            
            // Garantir que o body não fique com overflow hidden se não houver modais
            if ($('.modal.show').length === 0) {
                $('body').removeClass('modal-open').css({'padding-right': '', 'overflow': ''});
                $('.modal-backdrop').remove();
            }
        }, 300);
    }
    
    function salvarCategoriaCCPopup() {
        var categoriaId = $('#categoria_id_popup').val();
        var idEmpresa = $('#id_empresa_categoria_popup').val();
        var nomeCategoria = $('#nome_categoria_popup').val();
        var nivelCC = $('#nivel_cc_popup').val();
        
        if (!idEmpresa) {
            alert('Por favor, selecione uma empresa.');
            return;
        }
        
        if (!nivelCC) {
            alert('Por favor, selecione um nível CC.');
            return;
        }
        
        if (!nomeCategoria || nomeCategoria.trim() === '') {
            alert('Por favor, informe o nome da categoria.');
            return;
        }
        
        var formData = {
            id_empresa: idEmpresa,
            nome_categoria: nomeCategoria,
            nivel_cc: nivelCC,
            status: $('#status_categoria_popup').val() || '1',
            _token: '{{ csrf_token() }}'
        };
        
        var url, method;
        if (categoriaId && categoriaId !== '') {
            // EDIÇÃO
            url = '{{ url("/telecom-categoria-cc") }}/' + categoriaId;
            method = 'PUT';
            formData._method = 'PUT';
        } else {
            // CADASTRO
            url = '{{ route("telecom-categoria-cc.store") }}';
            method = 'POST';
        }
        
        $.ajax({
            url: url,
            type: method === 'PUT' ? 'POST' : 'POST',
            data: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            success: function(response) {
                if (response && response.success) {
                    alert('✓ ' + (response.message || 'Categoria salva com sucesso!'));
                    fecharModalCategoriaCC();
                    setTimeout(function() {
                        carregarListaCategoriasCC();
                    }, 300);
                } else {
                    alert('❌ Erro: ' + (response.message || 'Erro desconhecido'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao salvar categoria:', error);
                var errorMsg = 'Erro ao salvar categoria.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    var errors = Object.values(xhr.responseJSON.errors).flat().join('\n');
                    errorMsg = errors;
                }
                alert('❌ ' + errorMsg);
            }
        });
    }
    window.editarCentroCusto = editarCentroCusto;
    window.abrirCadastroCentroCusto = abrirCadastroCentroCusto;
    window.desativarCentroCusto = desativarCentroCusto;
    window.removerCentroCusto = removerCentroCusto;
    window.executarDesativacaoCentroCusto = executarDesativacaoCentroCusto;
    window.salvarCentroCustoPopup = salvarCentroCustoPopup;
    window.abrirCadastroCategoriaCC = abrirCadastroCategoriaCC;
    window.editarCategoriaCC = editarCategoriaCC;
    window.desativarCategoriaCC = desativarCategoriaCC;
    window.executarDesativacaoCategoriaCC = executarDesativacaoCategoriaCC;
    window.salvarCategoriaCCPopup = salvarCategoriaCCPopup;
    window.carregarListaCategoriasCC = carregarListaCategoriasCC;
    window.fecharModalCategoriaCC = fecharModalCategoriaCC;
    window.fecharModalCentroCusto = fecharModalCentroCusto;
    window.desvincularTelefoneCentroCusto = desvincularTelefoneCentroCusto;
    
    // ==================== FIM FUNÇÕES PARA CENTROS DE CUSTO ====================
