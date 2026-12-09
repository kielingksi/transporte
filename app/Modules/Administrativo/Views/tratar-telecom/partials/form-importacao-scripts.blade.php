<script>
(function() {
    if (!document.getElementById('form-importar-telecom')) {
        return;
    }

    var importacaoHomeInicializada = false;
    var isGestaoTransportesHome = @json(!empty($isGestaoTransportes));
    var routeListarTratamentoHome = @json(route('telecom.gestao-registros.listar-tratamento'));
    var routeListarNotasFiscaisHome = @json(Route::has('transportadora.notas-fiscais.listar') ? route('transportadora.notas-fiscais.listar') : '');
    var routeListarMovimentacoesHome = @json(Route::has('transportadora.movimentacoes.listar') ? route('transportadora.movimentacoes.listar') : '');
    var routeListarManifestosHome = @json(Route::has('transportadora.manifestos.listar') ? route('transportadora.manifestos.listar') : '');
    var routeListarManifestoRteHome = @json(Route::has('transportadora.manifesto-rte.listar') ? route('transportadora.manifesto-rte.listar') : '');
    var routeExcluirManifestoRteHome = @json(Route::has('transportadora.manifesto-rte.excluir') ? route('transportadora.manifesto-rte.excluir') : '');
    var routeExcluirManifestoCsHome = @json(Route::has('transportadora.manifestos.excluir') ? route('transportadora.manifestos.excluir') : '');
    var routeTransferirNfHistoricoHome = @json(Route::has('transportadora.notas-fiscais.transferir-historico') ? route('transportadora.notas-fiscais.transferir-historico') : '');
    var routeTransferirMovHistoricoHome = @json(Route::has('transportadora.movimentacoes.transferir-historico') ? route('transportadora.movimentacoes.transferir-historico') : '');
    var routeTransferirManifestoCsHistoricoHome = @json(Route::has('transportadora.manifestos.transferir-historico') ? route('transportadora.manifestos.transferir-historico') : '');
    var routeTransferirManifestoRteHistoricoHome = @json(Route::has('transportadora.manifesto-rte.transferir-historico') ? route('transportadora.manifesto-rte.transferir-historico') : '');
    var routeRemoverMovimentacoesHome = @json(Route::has('transportadora.movimentacoes.remover') ? route('transportadora.movimentacoes.remover') : '');
    var movimentacoesConsultaSicobHome = [];

    var opcoesTipoImportacaoOriginais = null;

    function tiposPorContextoImportacao(contexto) {
        if (contexto === 'movimentacao') {
            return ['extrato_sicob'];
        }
        if (contexto === 'manifestos' || contexto === 'manifesto_rte') {
            return ['manifesto_centro_sul', 'manifesto_rte'];
        }
        return ['nota_fiscal'];
    }

    function tipoPreferidoImportacao(contexto) {
        if (contexto === 'movimentacao') {
            return 'extrato_sicob';
        }
        if (contexto === 'manifestos') {
            return 'manifesto_centro_sul';
        }
        if (contexto === 'manifesto_rte') {
            return 'manifesto_rte';
        }
        return 'nota_fiscal';
    }

    function abrirListaImportacaoPorTipo(tipo) {
        if (tipo === 'extrato_sicob') {
            mostrarConsultaExtratoSicobImportacaoHome();
            return;
        }
        if (tipo === 'manifesto_centro_sul') {
            mostrarConsultaManifestosImportacaoHome();
            return;
        }
        if (tipo === 'manifesto_rte') {
            mostrarConsultaManifestoRteImportacaoHome();
            return;
        }
        mostrarConsultaNotasFiscaisImportacaoHome();
    }

    window.aplicarContextoImportacaoHome = function(contexto) {
        if (!isGestaoTransportesHome) {
            return;
        }
        contexto = contexto || 'nfe';
        var permitidos = tiposPorContextoImportacao(contexto);
        var preferido = tipoPreferidoImportacao(contexto);
        var $select = $('#tipo_importacao');
        if (!$select.length) {
            return;
        }
        if (!opcoesTipoImportacaoOriginais) {
            opcoesTipoImportacaoOriginais = $select.find('option').clone();
        }
        $select.empty();
        opcoesTipoImportacaoOriginais.each(function() {
            var valor = $(this).val();
            if (permitidos.indexOf(valor) >= 0) {
                $select.append($(this).clone());
            }
        });

        var botoes = {
            nota_fiscal: '#btn-mostrar-notas-fiscais-importacao',
            extrato_sicob: '#btn-mostrar-extrato-sicob-importacao',
            manifesto_centro_sul: '#btn-mostrar-manifestos-importacao',
            manifesto_rte: '#btn-mostrar-manifesto-rte-importacao'
        };
        $('#btn-mostrar-notas-fiscais-importacao, #btn-mostrar-manifestos-importacao, #btn-mostrar-manifesto-rte-importacao, #btn-mostrar-extrato-sicob-importacao').addClass('d-none');
        permitidos.forEach(function(tipo) {
            $(botoes[tipo]).removeClass('d-none');
        });
        var consultaManifesto = contexto === 'manifestos' || contexto === 'manifesto_rte';
        $('#botoes-consulta-importacao-transportes').toggleClass('d-none', consultaManifesto);
        $select.val(preferido).trigger('change');
    };

    window.inicializarImportacaoHome = function(contexto) {
        if (!importacaoHomeInicializada) {
            importacaoHomeInicializada = true;
            inicializarEventosFormularioImportarHome();
            inicializarConsultaImportacaoCadastroHome();
            inicializarTransferenciaHistoricoHome();
        }
        if (isGestaoTransportesHome) {
            window.aplicarContextoImportacaoHome(contexto || 'nfe');
            return;
        }
        carregarListaImportacoesRealizadasHome();
    };

    function inicializarEventosFormularioImportarHome() {
        function filtrarContasImportacao() {
            if (typeof window.filtrarContasImportacaoTelecom === 'function') {
                window.filtrarContasImportacaoTelecom();
            }
        }

        function aplicarRegrasTipoImportacao() {
            var tipo = $('#tipo_importacao').val();
            var $descricao = $('#descricao-tipo');
            var $dataVencimento = $('#data_vencimento');
            var $operadora = $('#id_operadora');
            var $conta = $('#id_conta');
            var $dataVencimentoGroup = $dataVencimento.closest('.col-md-2');
            var $operadoraGroup = $operadora.closest('.col-md-2');
            var $contaGroup = $conta.closest('.col-md-2');
            var $empresa = $('#id_empresa');
            var $empresaGroup = $empresa.closest('.col-md-2');
            var $arquivo = $('#arquivo');
            var camposCompletos = (tipo === 'claro_txt' || tipo === 'vivo_tabulador' || tipo === 'vivo_txt' || tipo === 'extrato_sicob');

            if (isGestaoTransportesHome) {
                $arquivo.prop('required', true);
                var manifestoCentroSul = tipo === 'manifesto_centro_sul';
                var manifestoRte = tipo === 'manifesto_rte';
                var manifestoComEmpresa = manifestoCentroSul || manifestoRte;
                $('#campo-data-chegada-manifesto').toggleClass('d-none', !manifestoComEmpresa);
                $('#campo-empresa-manifesto').toggleClass('d-none', !manifestoComEmpresa);
                $('#layout-importar-manifesto').toggleClass('layout-manifesto-ativo', manifestoComEmpresa);
                $('#layout-importar-manifesto').toggleClass('layout-nfe-ativo', tipo === 'nota_fiscal');
                $('#data_chegada').prop('required', manifestoComEmpresa).prop('disabled', !manifestoComEmpresa);
                $('#id_tomador').prop('required', manifestoComEmpresa).prop('disabled', !manifestoComEmpresa);
                if (tipo === 'nota_fiscal') {
                    $arquivo.attr('accept', '.pdf,application/pdf');
                    $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                    $descricao.html('<small><i class="fas fa-file-pdf mr-1"></i><strong>Importar Nota Fiscal:</strong> selecione o tipo e o arquivo <strong>PDF</strong> a ser importado.</small>');
                } else if (tipo === 'extrato_sicob') {
                    $arquivo.attr('accept', '.pdf,application/pdf');
                    $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                    $descricao.html('<small><i class="fas fa-file-pdf mr-1"></i><strong>Importar Extrato SICOB:</strong> selecione um arquivo <strong>PDF</strong>. Os registros abaixo de <strong>DATA</strong>, <strong>HISTÓRICO</strong> e <strong>VALOR</strong> serão gravados nos campos data, descrição e valor.</small>');
                } else if (manifestoCentroSul) {
                    $arquivo.attr('accept', '.pdf,application/pdf');
                    $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                    $descricao.html('<small><i class="fas fa-file-pdf mr-1"></i><strong>Importar Manifesto CS:</strong> informe a data de chegada, a empresa (tomador da nota fiscal) e o <strong>PDF</strong>. As colunas Conhec, Orig, Remetente, Destinatário, Destino, Cubag, Frete, Vlr, Serviço, Vol, Vlr, Nota, Nota e C/F serão gravadas na tabela de manifesto CS.</small>');
                } else if (tipo === 'manifesto_rte') {
                    $arquivo.attr('accept', '.pdf,application/pdf');
                    $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                    $descricao.html('<small><i class="fas fa-file-pdf mr-1"></i><strong>Importar Manifesto RTE:</strong> informe a data de chegada, a empresa (tomador da nota fiscal) e o PDF do romaneio. As colunas gravadas são Nr.CTRC, NOTA, TIPO, VOL, REMETENTE, COLETA, DESTINATÁRIO, ENTREGA, PESO e VALOR CTRC, além da data de chegada e da empresa selecionada.</small>');
                } else {
                    $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                    $descricao.html('<small><i class="fas fa-info-circle mr-1"></i><strong>Selecione o tipo de importação</strong> e o caminho do arquivo.</small>');
                }
                if (tipo === 'nota_fiscal' || tipo === 'extrato_sicob' || tipo === 'manifesto_centro_sul' || tipo === 'manifesto_rte') {
                    abrirListaImportacaoPorTipo(tipo);
                }
                return;
            }

            if (tipo === 'dados_cadastrais') {
                $dataVencimentoGroup.hide();
                $operadoraGroup.hide();
                $contaGroup.hide();
                $empresaGroup.show();
                $dataVencimento.prop('required', false).val('');
                $operadora.prop('required', false).val('');
                $conta.prop('required', false).val('');
                $empresa.prop('required', true);
                $arquivo.attr('accept', '.txt,.csv,.xlsx,.xls');
                $descricao.removeClass('alert-info alert-warning').addClass('alert-success');
                $descricao.html('<small><i class="fas fa-file-excel mr-1"></i><strong>Dados Cadastrais:</strong> informe a empresa e o arquivo. Vencimento, operadora e conta não são obrigatórios neste tipo.</small>');
                return;
            }

            if (tipo === 'nota_fiscal') {
                $dataVencimentoGroup.hide();
                $operadoraGroup.hide();
                $contaGroup.hide();
                $empresaGroup.hide();
                $dataVencimento.prop('required', false).val('');
                $operadora.prop('required', false).val('');
                $conta.prop('required', false).val('');
                $empresa.prop('required', false);
                $arquivo.attr('accept', '.pdf,application/pdf').prop('required', true);
                $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                $descricao.html('<small><i class="fas fa-file-pdf mr-1"></i><strong>Importar Nota Fiscal:</strong> selecione um arquivo <strong>PDF</strong>. Cada registro será lido no intervalo de <strong>Número do documento</strong> até <strong>Descrição</strong> e gravado na tabela.</small>');
                return;
            }

            $dataVencimentoGroup.show();
            $operadoraGroup.show();
            $contaGroup.show();
            $('#id_empresa').closest('.col-md-2').show();
            $dataVencimento.prop('required', camposCompletos);
            $operadora.prop('required', camposCompletos);
            $conta.prop('required', camposCompletos);
            $('#id_empresa').prop('required', true);
            $('#arquivo').attr('accept', '.txt,.csv,.xlsx,.xls').prop('required', true);

            if (tipo === 'claro_txt') {
                $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                $descricao.html('<small><i class="fas fa-file-alt mr-1"></i><strong>Importar Claro TXT:</strong> preencha todos os campos. A conta lista apenas registros da empresa e operadora selecionadas.</small>');
            } else if (tipo === 'vivo_tabulador') {
                $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                $descricao.html('<small><i class="fas fa-table mr-1"></i><strong>Importar Vivo Tabulador:</strong> preencha todos os campos. A conta lista apenas registros da empresa e operadora selecionadas.</small>');
            } else if (tipo === 'vivo_txt') {
                $arquivo.attr('accept', '.txt');
                $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                $descricao.html('<small><i class="fas fa-file-alt mr-1"></i><strong>Importar Vivo Arq TXT:</strong> selecione o TXT da conta eletrônica (VIVO_1_conta_MMAA.TXT). Os lançamentos vão para a tabela telecom_recebe_vivo_txt.</small>');
            } else if (tipo === 'extrato_sicob') {
                $arquivo.attr('accept', '.pdf,application/pdf');
                $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                $descricao.html('<small><i class="fas fa-file-pdf mr-1"></i><strong>Importar Extrato SICOB:</strong> selecione um arquivo <strong>PDF</strong>. Os registros abaixo de <strong>DATA</strong>, <strong>HISTÓRICO</strong> e <strong>VALOR</strong> serão gravados nos campos data, descrição e valor.</small>');
            } else {
                $descricao.removeClass('alert-warning alert-success').addClass('alert-info');
                $descricao.html('<small><i class="fas fa-info-circle mr-1"></i><strong>Selecione o tipo de importação</strong> para ver as instruções específicas.</small>');
            }
            filtrarContasImportacao();
        }

        window.validarCamposImportacao = function() {
            var tipo = $('#tipo_importacao').val();
            if (!tipo) {
                alert('Selecione o tipo de importação.');
                $('#tipo_importacao').focus();
                return false;
            }
            if (!$('#arquivo').val()) {
                alert('Selecione o arquivo para importação.');
                $('#arquivo').focus();
                return false;
            }
            if (isGestaoTransportesHome) {
                if (tipo === 'nota_fiscal') {
                    var nomeArquivoNf = ($('#arquivo').val() || '').toLowerCase();
                    if (!/\.pdf$/i.test(nomeArquivoNf)) {
                        alert('Para Importar Nota Fiscal, selecione um arquivo PDF.');
                        $('#arquivo').focus();
                        return false;
                    }
                }
                if (tipo === 'extrato_sicob') {
                    var nomeArquivoSicob = ($('#arquivo').val() || '').toLowerCase();
                    if (!/\.pdf$/i.test(nomeArquivoSicob)) {
                        alert('Para Importar Extrato SICOB, selecione um arquivo PDF.');
                        $('#arquivo').focus();
                        return false;
                    }
                }
                if (tipo === 'manifesto_rte') {
                    var nomeArquivoRte = ($('#arquivo').val() || '').toLowerCase();
                    if (!/\.pdf$/i.test(nomeArquivoRte)) {
                        alert('Para Importar Manifesto RTE, selecione um arquivo PDF.');
                        $('#arquivo').focus();
                        return false;
                    }
                    if (!$('#data_chegada').val()) {
                        alert('Informe a data de chegada.');
                        $('#data_chegada').focus();
                        return false;
                    }
                    if (!$('#id_tomador').val()) {
                        alert('Selecione a empresa cadastrada como tomador.');
                        $('#id_tomador').focus();
                        return false;
                    }
                }
                if (tipo === 'manifesto_centro_sul') {
                    var nomeArquivoMan = ($('#arquivo').val() || '').toLowerCase();
                    if (!/\.pdf$/i.test(nomeArquivoMan)) {
                        alert('Para Importar Manifesto CS, selecione um arquivo PDF.');
                        $('#arquivo').focus();
                        return false;
                    }
                    if (!$('#data_chegada').val()) {
                        alert('Informe a data de chegada.');
                        $('#data_chegada').focus();
                        return false;
                    }
                    if (!$('#id_tomador').val()) {
                        alert('Selecione a empresa cadastrada como tomador.');
                        $('#id_tomador').focus();
                        return false;
                    }
                }
                return true;
            }
            if (tipo === 'nota_fiscal') {
                var nomeArquivo = ($('#arquivo').val() || '').toLowerCase();
                if (!/\.pdf$/i.test(nomeArquivo)) {
                    alert('Para Importar Nota Fiscal, selecione um arquivo PDF.');
                    $('#arquivo').focus();
                    return false;
                }
                return true;
            }
            if (!$('#id_empresa').val()) {
                alert('Selecione a empresa.');
                $('#id_empresa').focus();
                return false;
            }
            if (tipo === 'claro_txt' || tipo === 'vivo_tabulador' || tipo === 'vivo_txt' || tipo === 'extrato_sicob') {
                var pendentes = [];
                if (!$('#data_vencimento').val()) pendentes.push('Vencimento');
                if (!$('#id_operadora').val()) pendentes.push('Operadora');
                if (!$('#id_conta').val()) pendentes.push('Conta');
                if (pendentes.length) {
                    alert('Para este tipo de importação, preencha todos os campos:\n- ' + pendentes.join('\n- '));
                    return false;
                }
            }
            return true;
        };

        $('#tipo_importacao').off('change').on('change', aplicarRegrasTipoImportacao);
        $('#id_empresa, #id_operadora').off('change.filtroContaImportacao').on('change.filtroContaImportacao', filtrarContasImportacao);
        aplicarRegrasTipoImportacao();

        $('#arquivo').off('change').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName || 'Selecione...');
        });

        function formatarDuracaoImportacao(segundos) {
            segundos = Math.max(0, Math.floor(segundos));
            var horas = Math.floor(segundos / 3600);
            var minutos = Math.floor((segundos % 3600) / 60);
            var segs = segundos % 60;
            if (horas > 0) {
                return horas + 'h ' + String(minutos).padStart(2, '0') + 'min ' + String(segs).padStart(2, '0') + 's';
            }
            if (minutos > 0) {
                return minutos + 'min ' + String(segs).padStart(2, '0') + 's';
            }
            return segs + 's';
        }

        function formatarTamanhoArquivoImportacao(bytes) {
            if (!bytes) return '0 KB';
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }

        function estimarSegundosImportacao(arquivo, tipo) {
            var mb = arquivo && arquivo.size ? arquivo.size / (1024 * 1024) : 1;
            var segundosPorMb = 8;
            if (tipo === 'vivo_tabulador') segundosPorMb = 14;
            else if (tipo === 'vivo_txt') segundosPorMb = 20;
            else if (tipo === 'dados_cadastrais') segundosPorMb = 6;
            return Math.max(12, Math.round((mb * segundosPorMb) + 6));
        }

        function atualizarModalProgressoImportacao(pct, decorrido, estimado, status) {
            pct = Math.max(0, Math.min(100, pct));
            var restantePct = Math.max(0, Math.round(100 - pct));
            var restanteSeg = Math.max(0, estimado - decorrido);
            $('#prog-imp-barra').css('width', pct.toFixed(1) + '%').text(Math.round(pct) + '%');
            $('#prog-imp-decorrido').text(formatarDuracaoImportacao(decorrido));
            $('#prog-imp-restante-pct').text(restantePct + '%');
            $('#prog-imp-restante-tempo').text(formatarDuracaoImportacao(restanteSeg));
            $('#prog-imp-status').text(status);
        }

        function iniciarMonitorImportacao(arquivo, tipo) {
            var estimado = estimarSegundosImportacao(arquivo, tipo);
            window._uploadPctImportacao = 0;
            window._inicioImportacao = Date.now();
            window._estimadoImportacao = estimado;
            $('#prog-imp-nome').text(arquivo ? arquivo.name : '-');
            $('#prog-imp-tamanho').text(formatarTamanhoArquivoImportacao(arquivo ? arquivo.size : 0));
            $('#prog-imp-estimado').text(formatarDuracaoImportacao(estimado));
            atualizarModalProgressoImportacao(0, 0, estimado, 'Enviando arquivo...');
            $('#modalProgressoImportacao').modal('show');
            if (window._timerImportacao) clearInterval(window._timerImportacao);
            window._timerImportacao = setInterval(function() {
                var decorrido = (Date.now() - window._inicioImportacao) / 1000;
                var uploadParte = Math.min(18, (window._uploadPctImportacao || 0) * 0.18);
                var processParte = Math.min(77, (decorrido / Math.max(1, window._estimadoImportacao)) * 77);
                var pct = Math.min(95, uploadParte + processParte);
                var status = 'Processando arquivo...';
                if (pct < 18) status = 'Enviando arquivo...';
                else if (pct < 50) status = 'Lendo e gravando registros...';
                else if (pct < 80) status = 'Validando informações importadas...';
                else status = 'Finalizando importação...';
                atualizarModalProgressoImportacao(pct, decorrido, window._estimadoImportacao, status);
            }, 250);
        }

        function encerrarMonitorImportacao(sucesso, mensagem) {
            if (window._timerImportacao) {
                clearInterval(window._timerImportacao);
                window._timerImportacao = null;
            }
            var decorrido = window._inicioImportacao ? (Date.now() - window._inicioImportacao) / 1000 : 0;
            var estimado = window._estimadoImportacao || decorrido;
            if (sucesso) {
                atualizarModalProgressoImportacao(100, decorrido, estimado, 'Importação concluída.');
                $('#prog-imp-barra').removeClass('bg-danger').addClass('bg-success');
            } else {
                atualizarModalProgressoImportacao(Math.min(95, (decorrido / Math.max(1, estimado)) * 100), decorrido, estimado, mensagem || 'Falha na importação.');
                $('#prog-imp-barra').removeClass('bg-success').addClass('bg-danger');
            }
        }

        $('#form-importar-telecom').off('submit.importHome').on('submit.importHome', function(e) {
            if (typeof window.validarCamposImportacao === 'function' && !window.validarCamposImportacao()) {
                e.preventDefault();
                return false;
            }
            e.preventDefault();
            var $btn = $('#btnImportar');
            var arquivoInput = document.getElementById('arquivo');
            var arquivo = arquivoInput && arquivoInput.files ? arquivoInput.files[0] : null;
            var tipo = $('#tipo_importacao').val();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Importando...');
            $('#progressContainer').hide();
            $('#prog-imp-barra').removeClass('bg-danger bg-success').addClass('bg-info');
            iniciarMonitorImportacao(arquivo, tipo);
            var formData = new FormData(this);
            var formAction = $(this).attr('action') || '';
            $.ajax({
                url: formAction,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                xhr: function() {
                    var xhr = $.ajaxSettings.xhr();
                    if (xhr.upload) {
                        xhr.upload.addEventListener('progress', function(evt) {
                            if (evt.lengthComputable && evt.total > 0) {
                                window._uploadPctImportacao = Math.round((evt.loaded / evt.total) * 100);
                            }
                        }, false);
                    }
                    return xhr;
                },
                success: function(response) {
                    encerrarMonitorImportacao(true);
                    setTimeout(function() {
                        $('#modalProgressoImportacao').modal('hide');
                        var tipoImp = $('#tipo_importacao').val();
                        alert((response && response.message) ? response.message : '✓ Importação concluída com sucesso!');
                        if (tipoImp === 'dados_cadastrais' || (response && response.tipo === 'dados_cadastrais')) {
                            mostrarConsultaDadosCadastraisHome();
                        } else if (tipoImp === 'vivo_txt' || (response && response.tipo === 'vivo_txt')) {
                            mostrarConsultaVivoTxtHome();
                        } else if (tipoImp === 'nota_fiscal' || (response && response.tipo === 'nota_fiscal')) {
                            mostrarConsultaNotasFiscaisImportacaoHome();
                        } else if (tipoImp === 'extrato_sicob' || (response && response.tipo === 'extrato_sicob')) {
                            mostrarConsultaExtratoSicobImportacaoHome();
                        } else if (tipoImp === 'manifesto_centro_sul' || (response && response.tipo === 'manifesto_centro_sul')) {
                            mostrarConsultaManifestosImportacaoHome();
                        } else if (tipoImp === 'manifesto_rte' || (response && response.tipo === 'manifesto_rte')) {
                            mostrarConsultaManifestoRteImportacaoHome();
                        } else {
                            mostrarConsultaImportacaoTelefoniaHome();
                        }
                        $btn.prop('disabled', false).html('<i class="fas fa-upload"></i>');
                    }, 900);
                },
                error: function(xhr) {
                    var mensagem = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : '';
                    if (!mensagem && (xhr.status === 413 || /Content-Length|post size|PostTooLarge/i.test(xhr.responseText || ''))) {
                        mensagem = 'O arquivo passou do limite de envio do servidor. Reinicie o Apache do XAMPP e tente de novo.';
                    }
                    if (!mensagem) {
                        mensagem = 'Erro desconhecido' + (xhr.status ? ' (HTTP ' + xhr.status + ')' : '');
                    }
                    encerrarMonitorImportacao(false, 'Erro na importação.');
                    setTimeout(function() {
                        $('#modalProgressoImportacao').modal('hide');
                        if (xhr.status !== 419 && xhr.status !== 403) {
                            if (/^erro na importa/i.test(mensagem)) {
                                alert(mensagem);
                            } else {
                                alert('Erro na importação: ' + mensagem);
                            }
                        }
                        $btn.prop('disabled', false).html('<i class="fas fa-upload"></i>');
                    }, 800);
                }
            });
        });
    }

    function carregarListaImportacoesRealizadasHome() {
        if (isGestaoTransportesHome) {
            carregarListaNotasFiscaisHome();
            return;
        }
        $('#tbody-importacoes-realizadas').html('<tr><td colspan="7" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando importações...</td></tr>');
        $.ajax({
            url: routeListarTratamentoHome,
            type: 'GET',
            success: function(response) {
                if (response.success && response.dados && response.dados.length > 0) {
                    atualizarListaImportacoesHome(response.dados);
                } else {
                    $('#tbody-importacoes-realizadas').html('<tr><td colspan="7" class="text-center text-muted">Nenhuma importação encontrada</td></tr>');
                    $('#thead-importacoes').empty();
                }
            },
            error: function(xhr) {
                $('#tbody-importacoes-realizadas').html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar dados (Código: ' + xhr.status + ')</td></tr>');
            }
        });
    }

    function escaparHtmlImportacaoHome(texto) {
        return $('<div>').text(texto == null ? '' : String(texto)).html();
    }

    function inicializarTransferenciaHistoricoHome() {
        if (!isGestaoTransportesHome) {
            return;
        }
        inicializarBotaoTransferenciaHistoricoHome(
            '#btn-transferir-nf-historico',
            routeTransferirNfHistoricoHome,
            'Deseja transferir os registros da tabela de notas fiscais para o histórico?\n\nRegistros que já existirem no histórico não serão duplicados.',
            carregarListaNotasFiscaisHome
        );
        inicializarBotaoTransferenciaHistoricoHome(
            '#btn-transferir-mov-historico',
            routeTransferirMovHistoricoHome,
            'Deseja transferir os registros da tabela de movimentação para o histórico?\n\nRegistros que já existirem no histórico não serão duplicados.',
            carregarListaMovimentacoesHome
        );
        inicializarBotaoTransferenciaHistoricoHome(
            '#btn-transferir-manifesto-cs-historico',
            routeTransferirManifestoCsHistoricoHome,
            'Deseja transferir os registros do manifesto CS para o histórico?\n\nRegistros que já existirem no histórico não serão duplicados. Depois da transferência, a tabela de origem será esvaziada.',
            carregarListaManifestosHome
        );
        inicializarBotaoTransferenciaHistoricoHome(
            '#btn-transferir-manifesto-rte-historico',
            routeTransferirManifestoRteHistoricoHome,
            'Deseja transferir os registros do manifesto RTE para o histórico?\n\nRegistros que já existirem no histórico não serão duplicados. Depois da transferência, a tabela de origem será esvaziada.',
            carregarListaManifestoRteHome
        );
        inicializarBotaoRemoverMovimentacoesHome();
        inicializarBotaoExcluirManifestoRteImportacaoHome();
        inicializarBotaoExcluirManifestoCsImportacaoHome();
        inicializarBotaoExportarMovExcelHome();
        inicializarBotaoCadastrarMovSicobHome();
    }

    function inicializarBotaoExcluirManifestoCsImportacaoHome() {
        $('#btn-excluir-manifesto-cs-importacao').off('click.removCs').on('click.removCs', function() {
            if (!routeExcluirManifestoCsHome) {
                alert('Rota de exclusão do manifesto CS não encontrada.');
                return;
            }
            if (!confirm('Deseja excluir todos os registros do manifesto CS?\n\nEsta ação não poderá ser desfeita.')) {
                return;
            }
            var $btn = $(this);
            var htmlOriginal = $btn.html();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Excluindo...');
            $.ajax({
                url: routeExcluirManifestoCsHome,
                type: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    var mensagem = (response && response.message) ? response.message : 'Registros excluídos com sucesso.';
                    if (response && response.quantidade_removida) {
                        mensagem += '\nRegistros removidos: ' + response.quantidade_removida;
                    }
                    alert(mensagem);
                    carregarListaManifestosHome();
                },
                error: function(xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir os registros do manifesto CS.');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(htmlOriginal);
                }
            });
        });
    }

    function inicializarBotaoExcluirManifestoRteImportacaoHome() {
        $('#btn-excluir-manifesto-rte-importacao').off('click.removRte').on('click.removRte', function() {
            if (!routeExcluirManifestoRteHome) {
                alert('Rota de exclusão do manifesto RTE não encontrada.');
                return;
            }
            if (!confirm('Deseja excluir todos os registros do manifesto RTE?\n\nEsta ação não poderá ser desfeita.')) {
                return;
            }
            var $btn = $(this);
            var htmlOriginal = $btn.html();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Excluindo...');
            $.ajax({
                url: routeExcluirManifestoRteHome,
                type: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    var mensagem = (response && response.message) ? response.message : 'Registros excluídos com sucesso.';
                    if (response && response.quantidade_removida) {
                        mensagem += '\nRegistros removidos: ' + response.quantidade_removida;
                    }
                    alert(mensagem);
                    carregarListaManifestoRteHome();
                },
                error: function(xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir os registros do manifesto RTE.');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(htmlOriginal);
                }
            });
        });
    }

    function inicializarBotaoCadastrarMovSicobHome() {
        $('#btn-cadastrar-mov-sicob-home').off('click.cadSicob').on('click.cadSicob', function() {
            if (typeof window.abrirCadastroMovimentacaoHome === 'function') {
                window.abrirCadastroMovimentacaoHome('movimentacao');
                return;
            }
            alert('Formulário de movimentação não encontrado.');
        });
    }

    function inicializarBotaoRemoverMovimentacoesHome() {
        $('#btn-remover-movimentacoes').off('click.removSicob').on('click.removSicob', function() {
            if (!routeRemoverMovimentacoesHome) {
                alert('Rota de remoção dos registros não encontrada.');
                return;
            }
            if (!confirm('Deseja remover todos os registros da tabela de movimentação?\n\nEsta ação não envia os dados para o histórico e não poderá ser desfeita.')) {
                return;
            }
            var $btn = $(this);
            var htmlOriginal = $btn.html();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Removendo...');
            $.ajax({
                url: routeRemoverMovimentacoesHome,
                type: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    var mensagem = (response && response.message) ? response.message : 'Registros removidos com sucesso.';
                    if (response && response.quantidade_removida) {
                        mensagem += '\nRegistros removidos: ' + response.quantidade_removida;
                    }
                    alert(mensagem);
                    movimentacoesConsultaSicobHome = [];
                    if (typeof carregarListaMovimentacoesHome === 'function') {
                        carregarListaMovimentacoesHome();
                    }
                },
                error: function(xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao remover os registros da tabela de movimentação.');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(htmlOriginal);
                }
            });
        });
    }

    function inicializarBotaoExportarMovExcelHome() {
        $('#btn-exportar-mov-excel').off('click.expSicob').on('click.expSicob', function() {
            exportarExcelConsultaSicobHome($(this));
        });
    }

    function colunasExcelConsultaSicobHome() {
        return {
            headers: ['Data', 'Descrição', 'Tipo evento', 'Banco', 'CC1', 'CC2', 'CC3', 'Valor'],
            campos: ['data', 'descricao', 'tipo_evento', 'banco', 'cc1_nome', 'cc2_nome', 'cc3_nome', 'valor']
        };
    }

    function escaparXmlExcelConsultaSicobHome(valor) {
        return String(valor == null ? '' : valor)
            .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function gerarNomeArquivoExcelConsultaSicobHome() {
        var agora = new Date();
        var pad = function(numero) {
            return String(numero).padStart(2, '0');
        };

        return 'extrato_sicob_' +
            agora.getFullYear() + '-' +
            pad(agora.getMonth() + 1) + '-' +
            pad(agora.getDate()) + '_' +
            pad(agora.getHours()) + '-' +
            pad(agora.getMinutes()) + '-' +
            pad(agora.getSeconds()) + '.xls';
    }

    function coletarLinhasConsultaSicobHome() {
        if (movimentacoesConsultaSicobHome.length) {
            return movimentacoesConsultaSicobHome.slice();
        }

        var linhas = [];
        $('#tbody-importacoes-realizadas tr').each(function() {
            var $tds = $(this).find('td');
            if ($tds.length < 10 || $tds.first().attr('colspan')) {
                return;
            }
            linhas.push({
                data: $tds.eq(2).text().trim(),
                descricao: $tds.eq(3).text().trim(),
                tipo_evento: $tds.eq(4).text().trim(),
                banco: $tds.eq(5).text().trim(),
                cc1_nome: $tds.eq(6).text().trim(),
                cc2_nome: $tds.eq(7).text().trim(),
                cc3_nome: $tds.eq(8).text().trim(),
                valor: $tds.eq(9).text().trim()
            });
        });
        return linhas;
    }

    function converterValorExcelSicobHome(valor) {
        var texto = String(valor == null ? '' : valor).trim();
        if (!texto || /^null$/i.test(texto) || /^\(null\)$/i.test(texto)) {
            return null;
        }
        texto = texto.replace(/[A-Za-z*]/g, '');
        texto = texto.replace(/R\$/gi, '').replace(/\s/g, '');
        if (texto.indexOf(',') !== -1) {
            texto = texto.replace(/\./g, '').replace(',', '.');
        }
        var numero = Number(texto);
        if (!isFinite(numero)) {
            return null;
        }
        return Math.round(numero * 100) / 100;
    }

    function normalizarTipoEventoExcelSicobHome(tipo) {
        var texto = String(tipo == null ? '' : tipo).toLowerCase().trim();
        texto = texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        texto = texto.replace(/[^a-z]+/g, ' ').trim();
        if (texto.indexOf('debit') !== -1) {
            return 'debito';
        }
        if (texto.indexOf('credit') !== -1) {
            return 'credito';
        }
        return texto;
    }

    function totaisExcelConsultaSicobHome(linhas) {
        var credito = 0;
        var debito = 0;
        (linhas || []).forEach(function(linha) {
            var tipo = normalizarTipoEventoExcelSicobHome(linha.tipo_evento);
            var valor = converterValorExcelSicobHome(linha.valor);
            if (valor == null) {
                return;
            }
            valor = Math.abs(valor);
            if (tipo === 'credito') {
                credito += valor;
            } else if (tipo === 'debito') {
                debito += valor;
            }
        });
        return {
            credito: Math.round(credito * 100) / 100,
            debito: Math.round(debito * 100) / 100,
            saldo: Math.round((credito - debito) * 100) / 100
        };
    }

    function estimarLarguraExcelSicobHome(caracteres, minimo, maximo) {
        var pontos = (Number(caracteres) + 3) * 7;
        return Math.max(minimo || 50, Math.min(maximo || 420, pontos));
    }

    function largurasColunasExcelSicobHome(linhas, headers) {
        var colunas = colunasExcelConsultaSicobHome();
        var campos = colunas.campos;
        var indiceValor = campos.indexOf('valor');
        var maximos = (headers || []).map(function(header) {
            return String(header || '').length;
        });
        if (indiceValor > 0) {
            maximos[indiceValor - 1] = Math.max(maximos[indiceValor - 1] || 0, 'Total'.length);
        }
        if (indiceValor >= 0) {
            maximos[indiceValor] = Math.max(maximos[indiceValor] || 0, 18);
        }
        (linhas || []).forEach(function(linha) {
            campos.forEach(function(campo, indice) {
                var texto = campo === 'valor'
                    ? 'R$ 000.000.000,00'
                    : String(linha[campo] == null ? '' : linha[campo]);
                maximos[indice] = Math.max(maximos[indice] || 0, texto.length);
            });
        });
        return campos.map(function(campo, indice) {
            if (campo === 'descricao') {
                return estimarLarguraExcelSicobHome(maximos[indice], 140, 420);
            }
            if (campo === 'valor') {
                return estimarLarguraExcelSicobHome(maximos[indice], 110, 180);
            }
            return estimarLarguraExcelSicobHome(maximos[indice], 70, 180);
        });
    }

    function xmlColunaAutoAjusteExcelSicobHome(largura) {
        return '<Column ss:AutoFitWidth="1" ss:Width="' + Number(largura).toFixed(2) + '"/>';
    }

    function xmlCelulaValorExcelSicobHome(valor, estilo) {
        var numero = converterValorExcelSicobHome(valor);
        if (numero === null) {
            return '<Cell ss:StyleID="' + estilo + '"><Data ss:Type="String">' + escaparXmlExcelConsultaSicobHome(valor) + '</Data></Cell>';
        }
        return '<Cell ss:StyleID="' + estilo + '"><Data ss:Type="Number">' + numero.toFixed(2) + '</Data></Cell>';
    }

    function xmlAbaTotalizadoresExcelSicobHome(totais) {
        var credito = Number(totais && totais.credito != null ? totais.credito : 0).toFixed(2);
        var debito = Number(totais && totais.debito != null ? totais.debito : 0).toFixed(2);
        var saldo = Number(totais && totais.saldo != null ? totais.saldo : 0).toFixed(2);
        var titulo = 'movimentação mensal';
        return [
            '<Worksheet ss:Name="totalizadores">',
            '<Table ss:ExpandedColumnCount="3" ss:ExpandedRowCount="7">',
            xmlColunaAutoAjusteExcelSicobHome(20),
            xmlColunaAutoAjusteExcelSicobHome(estimarLarguraExcelSicobHome(titulo.length, 110, 220)),
            xmlColunaAutoAjusteExcelSicobHome(estimarLarguraExcelSicobHome(18, 130, 200)),
            '<Row ss:Index="4">',
            '<Cell ss:Index="2" ss:MergeAcross="1" ss:StyleID="TotTitulo"><Data ss:Type="String">' + escaparXmlExcelConsultaSicobHome(titulo) + '</Data></Cell>',
            '</Row>',
            '<Row>',
            '<Cell ss:Index="2" ss:StyleID="TotTxt"><Data ss:Type="String">Credito</Data></Cell>',
            '<Cell ss:StyleID="TotVal"><Data ss:Type="Number">' + credito + '</Data></Cell>',
            '</Row>',
            '<Row>',
            '<Cell ss:Index="2" ss:StyleID="TotTxt"><Data ss:Type="String">Debito</Data></Cell>',
            '<Cell ss:StyleID="TotVal"><Data ss:Type="Number">' + debito + '</Data></Cell>',
            '</Row>',
            '<Row>',
            '<Cell ss:Index="2" ss:StyleID="TotTxt"><Data ss:Type="String">Saldo</Data></Cell>',
            '<Cell ss:StyleID="TotVal"><Data ss:Type="Number">' + saldo + '</Data></Cell>',
            '</Row>',
            '</Table>',
            '</Worksheet>'
        ].join('');
    }

    function gerarExcelConsultaSicobHomeAsync(linhas, onProgress) {
        var colunas = colunasExcelConsultaSicobHome();
        var totais = totaisExcelConsultaSicobHome(linhas);
        var qtdColunas = colunas.campos.length;
        var ultimaLinhaDados = linhas.length + 2;
        var rangeFiltro = 'R2C1:R' + ultimaLinhaDados + 'C' + qtdColunas;
        var larguras = largurasColunasExcelSicobHome(linhas, colunas.headers);
        var estiloBorda = [
            '<Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>',
            '<Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>',
            '<Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>',
            '<Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#000000"/>'
        ].join('');
        var partes = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<?mso-application progid="Excel.Sheet"?>',
            '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"',
            ' xmlns:o="urn:schemas-microsoft-com:office:office"',
            ' xmlns:x="urn:schemas-microsoft-com:office:excel"',
            ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">',
            '<Styles>',
            '<Style ss:ID="Header"><Font ss:Bold="1"/></Style>',
            '<Style ss:ID="Moeda"><NumberFormat ss:Format="&quot;R$ &quot;#,##0.00"/></Style>',
            '<Style ss:ID="MoedaTotal"><Font ss:Bold="1"/><NumberFormat ss:Format="&quot;R$ &quot;#,##0.00"/></Style>',
            '<Style ss:ID="TotTxt"><Font ss:Bold="1"/><Alignment ss:Horizontal="Left" ss:Vertical="Center"/><Borders>' + estiloBorda + '</Borders></Style>',
            '<Style ss:ID="TotVal"><Font ss:Bold="1"/><Alignment ss:Horizontal="Right" ss:Vertical="Center"/><NumberFormat ss:Format="&quot;R$ &quot;#,##0.00"/><Borders>' + estiloBorda + '</Borders></Style>',
            '<Style ss:ID="TotTitulo"><Font ss:Bold="1"/><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders>' + estiloBorda + '</Borders></Style>',
            '</Styles>',
            '<Worksheet ss:Name="Extrato SICOB">',
            '<Names><NamedRange ss:Name="_FilterDatabase" ss:RefersTo="=\'Extrato SICOB\'!' + rangeFiltro + '" ss:Hidden="1"/></Names>',
            '<Table ss:ExpandedColumnCount="' + qtdColunas + '" ss:ExpandedRowCount="' + (ultimaLinhaDados) + '">'
        ];
        larguras.forEach(function(largura) {
            partes.push(xmlColunaAutoAjusteExcelSicobHome(largura));
        });

        partes.push('<Row>');
        partes.push('<Cell ss:Index="' + (qtdColunas - 1) + '" ss:StyleID="Header"><Data ss:Type="String">Total</Data></Cell>');
        partes.push('<Cell ss:StyleID="MoedaTotal" ss:Formula="=SUBTOTAL(9,R3C' + qtdColunas + ':R' + ultimaLinhaDados + 'C' + qtdColunas + ')"><Data ss:Type="Number">0</Data></Cell>');
        partes.push('</Row>');

        partes.push('<Row>');
        colunas.headers.forEach(function(header) {
            partes.push('<Cell ss:StyleID="Header"><Data ss:Type="String">' + escaparXmlExcelConsultaSicobHome(header) + '</Data></Cell>');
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
                        if (campo === 'valor') {
                            partes.push(xmlCelulaValorExcelSicobHome(linha[campo], 'Moeda'));
                            return;
                        }
                        partes.push('<Cell><Data ss:Type="String">' + escaparXmlExcelConsultaSicobHome(linha[campo]) + '</Data></Cell>');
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

                partes.push('</Table>');
                partes.push('<AutoFilter x:Range="' + rangeFiltro + '" xmlns="urn:schemas-microsoft-com:office:excel"></AutoFilter>');
                partes.push('<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><FilterOn/></WorksheetOptions>');
                partes.push('</Worksheet>');
                partes.push(xmlAbaTotalizadoresExcelSicobHome(totais));
                partes.push('</Workbook>');
                resolve(partes.join(''));
            }

            processarLote();
        });
    }

    function baixarArquivoExcelConsultaSicobHome(conteudo, nomeArquivo) {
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

    async function salvarExcelConsultaSicobHome(conteudo, nomeArquivo, fileHandle) {
        var blob = new Blob(['\ufeff' + conteudo], { type: 'application/vnd.ms-excel;charset=utf-8;' });
        if (fileHandle && fileHandle.createWritable) {
            var stream = await fileHandle.createWritable();
            await stream.write(blob);
            await stream.close();
            return 'local';
        }
        baixarArquivoExcelConsultaSicobHome(conteudo, nomeArquivo);
        return 'download';
    }

    async function exportarExcelConsultaSicobHome($btn) {
        var linhas = coletarLinhasConsultaSicobHome();
        if (!linhas.length) {
            alert('Nenhum registro na consulta para exportar.');
            return;
        }

        var nomeArquivo = gerarNomeArquivoExcelConsultaSicobHome();
        var htmlOriginal = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Exportando...');

        try {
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
                } catch (erroEscolha) {
                    if (erroEscolha && erroEscolha.name === 'AbortError') {
                        return;
                    }
                    alert('Não foi possível escolher o local do arquivo: ' + (erroEscolha.message || 'Erro desconhecido'));
                    return;
                }
            }

            var conteudo = await gerarExcelConsultaSicobHomeAsync(linhas);
            await salvarExcelConsultaSicobHome(conteudo, nomeArquivo, fileHandle);
        } catch (erro) {
            alert('Erro ao gerar o arquivo Excel: ' + (erro.message || 'Erro desconhecido'));
        } finally {
            $btn.prop('disabled', false).html(htmlOriginal);
        }
    }

    function inicializarBotaoTransferenciaHistoricoHome(seletor, rota, confirmacao, recarregar) {
        $(seletor).off('click.histTransp').on('click.histTransp', function() {
            if (!rota) {
                alert('Rota de transferência para histórico não encontrada.');
                return;
            }
            if (!confirm(confirmacao)) {
                return;
            }
            var $btn = $(this);
            var htmlOriginal = $btn.html();
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Transferindo...');
            $.ajax({
                url: rota,
                type: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    var mensagem = (response && response.message) ? response.message : 'Transferência concluída.';
                    if (response && response.quantidade_transferida) {
                        mensagem += '\nRegistros transferidos: ' + response.quantidade_transferida;
                    }
                    if (response && response.quantidade_ignorada) {
                        mensagem += '\nRegistros ignorados (já existiam no histórico): ' + response.quantidade_ignorada;
                    }
                    if (response && response.quantidade_removida) {
                        mensagem += '\nRegistros removidos da origem: ' + response.quantidade_removida;
                    }
                    alert(mensagem);
                    if (typeof recarregar === 'function') {
                        recarregar();
                    }
                    window.location.reload();
                },
                error: function(xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao transferir os registros para o histórico.');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(htmlOriginal);
                }
            });
        });
    }

    function atualizarBotoesTransferenciaHistoricoHome(tipo) {
        if (!isGestaoTransportesHome) {
            return;
        }
        if (tipo === 'nota_fiscal') {
            $('#btn-transferir-nf-historico').removeClass('d-none');
            $('#btn-transferir-mov-historico, #btn-exportar-mov-excel, #btn-remover-movimentacoes, #btn-cadastrar-mov-sicob-home, #btn-transferir-manifesto-cs-historico, #btn-excluir-manifesto-cs-importacao, #btn-transferir-manifesto-rte-historico, #btn-excluir-manifesto-rte-importacao').addClass('d-none');
            return;
        }
        if (tipo === 'extrato_sicob') {
            $('#btn-transferir-nf-historico, #btn-transferir-manifesto-cs-historico, #btn-excluir-manifesto-cs-importacao, #btn-transferir-manifesto-rte-historico, #btn-excluir-manifesto-rte-importacao').addClass('d-none');
            $('#btn-transferir-mov-historico, #btn-exportar-mov-excel, #btn-remover-movimentacoes, #btn-cadastrar-mov-sicob-home').removeClass('d-none');
            return;
        }
        if (tipo === 'manifesto_rte') {
            $('#btn-transferir-nf-historico, #btn-transferir-mov-historico, #btn-exportar-mov-excel, #btn-remover-movimentacoes, #btn-cadastrar-mov-sicob-home, #btn-transferir-manifesto-cs-historico, #btn-excluir-manifesto-cs-importacao').addClass('d-none');
            $('#btn-transferir-manifesto-rte-historico, #btn-excluir-manifesto-rte-importacao').removeClass('d-none');
            return;
        }
        if (tipo === 'manifesto_centro_sul') {
            $('#btn-transferir-nf-historico, #btn-transferir-mov-historico, #btn-exportar-mov-excel, #btn-remover-movimentacoes, #btn-cadastrar-mov-sicob-home, #btn-transferir-manifesto-rte-historico, #btn-excluir-manifesto-rte-importacao').addClass('d-none');
            $('#btn-transferir-manifesto-cs-historico, #btn-excluir-manifesto-cs-importacao').removeClass('d-none');
            return;
        }
        $('#btn-transferir-nf-historico, #btn-transferir-mov-historico, #btn-exportar-mov-excel, #btn-remover-movimentacoes, #btn-cadastrar-mov-sicob-home, #btn-transferir-manifesto-cs-historico, #btn-excluir-manifesto-cs-importacao, #btn-transferir-manifesto-rte-historico, #btn-excluir-manifesto-rte-importacao').addClass('d-none');
    }

    function chaveMesNotaImportacao(data) {
        var texto = String(data == null ? '' : data).trim();
        var barra = texto.match(/^(\d{2})\/(\d{2})\/(\d{4})/);
        if (barra) {
            return barra[3] + '-' + barra[2];
        }
        var iso = texto.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (iso) {
            return iso[1] + '-' + iso[2];
        }
        return '';
    }

    function rotuloMesNotaImportacao(chave) {
        var partes = String(chave || '').split('-');
        var meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
        var mes = parseInt(partes[1], 10);
        if (!partes[0] || !(mes >= 1 && mes <= 12)) {
            return 'Sem mês';
        }
        return meses[mes - 1] + '/' + partes[0];
    }

    function valorNotaImportacao(valor) {
        if (typeof valor === 'number') {
            return isFinite(valor) ? valor : 0;
        }
        var texto = String(valor == null ? '' : valor).replace(/[^\d,.\-]/g, '');
        return numeroManifestoImportacao(texto);
    }

    function moedaNotaImportacao(valor) {
        var numero = valorNotaImportacao(valor);
        return 'R$ ' + numero.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function atualizarTotalizadorImportacaoNfHome(dados) {
        var grupos = {};
        var chaves = [];
        var qtdGeral = 0;
        var valorGeral = 0;
        (dados || []).forEach(function(item) {
            var chave = chaveMesNotaImportacao(item && item.data_emissao);
            if (!grupos[chave]) {
                grupos[chave] = { qtd: 0, valor: 0 };
                chaves.push(chave);
            }
            var valor = valorNotaImportacao(item && item.valor_total_nfse);
            grupos[chave].qtd += 1;
            grupos[chave].valor += valor;
            qtdGeral += 1;
            valorGeral += valor;
        });
        chaves.sort(function(a, b) {
            if (!a) return 1;
            if (!b) return -1;
            return a < b ? -1 : (a > b ? 1 : 0);
        });
        var $corpo = $('#tbody-totalizador-importacao-nfe');
        var $rodape = $('#tfoot-totalizador-importacao-nfe');
        if (!chaves.length) {
            $corpo.html('<tr><td colspan="3" class="text-center text-muted">Nenhum registro</td></tr>');
            $rodape.html(
                '<tr>' +
                    '<td>Total geral</td>' +
                    '<td>0</td>' +
                    '<td>' + moedaNotaImportacao(0) + '</td>' +
                '</tr>'
            );
            return;
        }
        var html = '';
        chaves.forEach(function(chave) {
            var grupo = grupos[chave];
            html += '<tr>' +
                '<td>' + escaparHtmlImportacaoHome(rotuloMesNotaImportacao(chave)) + '</td>' +
                '<td>' + (grupo.qtd).toLocaleString('pt-BR') + '</td>' +
                '<td>' + moedaNotaImportacao(grupo.valor) + '</td>' +
            '</tr>';
        });
        $corpo.html(html);
        $rodape.html(
            '<tr>' +
                '<td>Total geral</td>' +
                '<td>' + qtdGeral.toLocaleString('pt-BR') + '</td>' +
                '<td>' + moedaNotaImportacao(valorGeral) + '</td>' +
            '</tr>'
        );
    }

    function carregarListaNotasFiscaisHome() {
        aplicarCabecalhoNotasFiscaisImportacaoHome();
        var tbody = $('#tbody-importacoes-realizadas');
        tbody.html('<tr><td colspan="9" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando notas fiscais...</td></tr>');
        if (!routeListarNotasFiscaisHome) {
            tbody.html('<tr><td colspan="9" class="text-center text-danger">Rota de notas fiscais não encontrada.</td></tr>');
            atualizarTotalizadorImportacaoNfHome([]);
            return;
        }
        $.ajax({
            url: routeListarNotasFiscaisHome,
            type: 'GET',
            success: function(response) {
                if (!response.success || !response.dados || !response.dados.length) {
                    tbody.html('<tr><td colspan="9" class="text-center text-muted">Nenhuma nota fiscal importada</td></tr>');
                    atualizarTotalizadorImportacaoNfHome([]);
                    return;
                }
                atualizarTotalizadorImportacaoNfHome(response.dados);
                tbody.empty();
                response.dados.forEach(function(item) {
                    tbody.append(
                        '<tr>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.numero_documento) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.nome_prestador) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.nome_tomador) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.numero_documento_tomador) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.grupo_economico) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.numero_nfse) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.data_emissao) + '</td>' +
                            '<td style="padding: 4px; text-align: right;">' + escaparHtmlImportacaoHome(item.valor_total_nfse) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.descricao) + '</td>' +
                        '</tr>'
                    );
                });
            },
            error: function(xhr) {
                atualizarTotalizadorImportacaoNfHome([]);
                tbody.html('<tr><td colspan="9" class="text-center text-danger">Erro ao carregar notas fiscais (Código: ' + xhr.status + ')</td></tr>');
            }
        });
    }

    function aplicarCabecalhoNotasFiscaisImportacaoHome() {
        $('#titulo-lista-importacoes').html('<i class="fas fa-list me-1"></i>Notas Fiscais Importadas');
        $('#thead-colunas-importacao').html(
            '<th style="font-size: 10px; padding: 4px;">Nº documento</th>' +
            '<th style="font-size: 10px; padding: 4px;">Nome do prestador</th>' +
            '<th style="font-size: 10px; padding: 4px;">Nome do tomador</th>' +
            '<th style="font-size: 10px; padding: 4px;">Nº doc. tomador</th>' +
            '<th style="font-size: 10px; padding: 4px;">Grupo econômico</th>' +
            '<th style="font-size: 10px; padding: 4px;">Número da NFS-e</th>' +
            '<th style="font-size: 10px; padding: 4px;">Data de emissão</th>' +
            '<th style="font-size: 10px; padding: 4px;">Valor total da NFS-e (R$)</th>' +
            '<th style="font-size: 10px; padding: 4px;">Descrição</th>'
        );
        $('#btn-mostrar-notas-fiscais-importacao').addClass('btn-info active').removeClass('btn-secondary');
        $('#btn-mostrar-extrato-sicob-importacao, #btn-mostrar-manifestos-importacao, #btn-mostrar-manifesto-rte-importacao').addClass('btn-secondary').removeClass('btn-info active');
        atualizarBotoesTransferenciaHistoricoHome('nota_fiscal');
        $('#totais-extrato-sicob-importacao, #totais-manifestos-importacao, #totais-manifesto-rte-importacao').addClass('d-none');
    }

    function aplicarCabecalhoExtratoSicobImportacaoHome() {
        $('#titulo-lista-importacoes').html('<i class="fas fa-list me-1"></i>Extrato SICOB Importado');
        $('#thead-colunas-importacao').html(
            '<th style="font-size: 10px; padding: 4px; text-align: center;">Excluir</th>' +
            '<th style="font-size: 10px; padding: 4px; text-align: center;">Editar</th>' +
            '<th style="font-size: 10px; padding: 4px;">Data</th>' +
            '<th style="font-size: 10px; padding: 4px;">Descrição</th>' +
            '<th style="font-size: 10px; padding: 4px;">Tipo evento</th>' +
            '<th style="font-size: 10px; padding: 4px;">Banco</th>' +
            '<th style="font-size: 10px; padding: 4px;">CC1</th>' +
            '<th style="font-size: 10px; padding: 4px;">CC2</th>' +
            '<th style="font-size: 10px; padding: 4px;">CC3</th>' +
            '<th style="font-size: 10px; padding: 4px; text-align: right;">Valor</th>'
        );
        $('#btn-mostrar-extrato-sicob-importacao').addClass('btn-info active').removeClass('btn-secondary');
        $('#btn-mostrar-notas-fiscais-importacao, #btn-mostrar-manifestos-importacao, #btn-mostrar-manifesto-rte-importacao').addClass('btn-secondary').removeClass('btn-info active');
        atualizarBotoesTransferenciaHistoricoHome('extrato_sicob');
        $('#totais-extrato-sicob-importacao').removeClass('d-none');
        $('#totais-manifestos-importacao, #totais-manifesto-rte-importacao').addClass('d-none');
    }

    function formatarMoedaSicobImportacao(valor) {
        var numero = Number(valor);
        if (!isFinite(numero)) {
            numero = 0;
        }
        return numero.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function atualizarTotaisExtratoSicobImportacaoHome(totais) {
        var credito = totais && totais.credito != null ? totais.credito : 0;
        var debito = totais && totais.debito != null ? totais.debito : 0;
        var saldo = totais && totais.saldo != null ? totais.saldo : (Number(credito) - Number(debito));
        $('#total-credito-sicob-importacao').text(formatarMoedaSicobImportacao(credito));
        $('#total-debito-sicob-importacao').text(formatarMoedaSicobImportacao(debito));
        $('#total-saldo-sicob-importacao').text(formatarMoedaSicobImportacao(saldo));
    }

    function escaparAttrSicobHome(valor) {
        return String(valor == null ? '' : valor)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function textoCcSicobImportacaoHome(item, campo) {
        var nome = String((item && item[campo + '_nome']) || '').trim();
        if (nome) {
            return nome;
        }
        return item && item[campo] ? String(item[campo]) : '';
    }

    function htmlLinhaMovimentacaoSicobHome(item) {
        return '<tr data-id="' + escaparAttrSicobHome(item.id) + '">' +
            '<td style="padding: 4px; text-align: center;">' +
                '<button type="button" class="btn btn-link btn-sm p-0 btn-excluir-mov-historico" title="Excluir lançamento"' +
                    ' data-id="' + escaparAttrSicobHome(item.id) + '"' +
                    ' data-origem="movimentacao"' +
                    ' data-descricao="' + escaparAttrSicobHome(item.descricao || '') + '"' +
                    ' style="color:#d9534f;"><i class="fas fa-trash"></i></button>' +
            '</td>' +
            '<td style="padding: 4px; text-align: center;">' +
                '<button type="button" class="btn btn-link btn-sm p-0 btn-editar-mov-historico" title="Editar lançamento"' +
                    ' data-id="' + escaparAttrSicobHome(item.id) + '"' +
                    ' data-origem="movimentacao"' +
                    ' data-data="' + escaparAttrSicobHome(item.data || '') + '"' +
                    ' data-descricao="' + escaparAttrSicobHome(item.descricao || '') + '"' +
                    ' data-tipo="' + escaparAttrSicobHome(item.tipo_evento || '') + '"' +
                    ' data-banco="' + escaparAttrSicobHome(item.banco || '') + '"' +
                    ' data-valor="' + escaparAttrSicobHome(item.valor == null ? '' : item.valor) + '"' +
                    ' data-cc1="' + escaparAttrSicobHome(item.cc1 || '') + '"' +
                    ' data-cc2="' + escaparAttrSicobHome(item.cc2 || '') + '"' +
                    ' data-cc3="' + escaparAttrSicobHome(item.cc3 || '') + '"' +
                    ' style="color:#f0ad4e;"><i class="fas fa-pencil-alt"></i></button>' +
            '</td>' +
            '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.data) + '</td>' +
            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.descricao) + '</td>' +
            '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.tipo_evento) + '</td>' +
            '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.banco) + '</td>' +
            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(textoCcSicobImportacaoHome(item, 'cc1')) + '</td>' +
            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(textoCcSicobImportacaoHome(item, 'cc2')) + '</td>' +
            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(textoCcSicobImportacaoHome(item, 'cc3')) + '</td>' +
            '<td style="padding: 4px; text-align: right; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.valor) + '</td>' +
        '</tr>';
    }

    function carregarListaMovimentacoesHome() {
        aplicarCabecalhoExtratoSicobImportacaoHome();
        var tbody = $('#tbody-importacoes-realizadas');
        tbody.html('<tr><td colspan="10" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando extrato SICOB...</td></tr>');
        movimentacoesConsultaSicobHome = [];
        if (!routeListarMovimentacoesHome) {
            tbody.html('<tr><td colspan="10" class="text-center text-danger">Rota de movimentações não encontrada.</td></tr>');
            atualizarTotaisExtratoSicobImportacaoHome({ credito: 0, debito: 0, saldo: 0 });
            return;
        }
        $.ajax({
            url: routeListarMovimentacoesHome,
            type: 'GET',
            success: function(response) {
                atualizarTotaisExtratoSicobImportacaoHome(response && response.totais ? response.totais : { credito: 0, debito: 0, saldo: 0 });
                if (!response.success || !response.dados || !response.dados.length) {
                    tbody.html('<tr><td colspan="10" class="text-center text-muted">Nenhuma movimentação importada</td></tr>');
                    return;
                }
                movimentacoesConsultaSicobHome = response.dados.map(function(item) {
                    return {
                        id: item.id,
                        origem: item.origem || 'movimentacao',
                        data: item.data == null ? '' : String(item.data),
                        descricao: item.descricao == null ? '' : String(item.descricao),
                        tipo_evento: item.tipo_evento == null ? '' : String(item.tipo_evento),
                        banco: item.banco == null ? '' : String(item.banco),
                        cc1: item.cc1 || '',
                        cc2: item.cc2 || '',
                        cc3: item.cc3 || '',
                        cc1_nome: item.cc1_nome == null ? '' : String(item.cc1_nome),
                        cc2_nome: item.cc2_nome == null ? '' : String(item.cc2_nome),
                        cc3_nome: item.cc3_nome == null ? '' : String(item.cc3_nome),
                        valor: item.valor == null ? '' : String(item.valor)
                    };
                });
                tbody.empty();
                movimentacoesConsultaSicobHome.forEach(function(item) {
                    tbody.append(htmlLinhaMovimentacaoSicobHome(item));
                });
            },
            error: function(xhr) {
                movimentacoesConsultaSicobHome = [];
                atualizarTotaisExtratoSicobImportacaoHome({ credito: 0, debito: 0, saldo: 0 });
                tbody.html('<tr><td colspan="10" class="text-center text-danger">Erro ao carregar o extrato SICOB (Código: ' + xhr.status + ')</td></tr>');
            }
        });
    }

    window.carregarListaMovimentacoesHome = carregarListaMovimentacoesHome;

    function mostrarConsultaNotasFiscaisImportacaoHome() {
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-importacoes-realizadas').show();
        carregarListaNotasFiscaisHome();
    }

    function mostrarConsultaExtratoSicobImportacaoHome() {
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-importacoes-realizadas').show();
        carregarListaMovimentacoesHome();
    }

    function aplicarCabecalhoManifestosImportacaoHome() {
        $('#titulo-lista-importacoes').html('<i class="fas fa-list me-1"></i>Manifesto CS importado');
        $('#thead-colunas-importacao').html(
            '<th style="font-size: 10px; padding: 4px; white-space: nowrap;">Chegada</th>' +
            '<th style="font-size: 10px; padding: 4px;">Remetente</th>' +
            '<th style="font-size: 10px; padding: 4px;">Destinatário</th>' +
            '<th style="font-size: 10px; padding: 4px;">Destino</th>' +
            '<th style="font-size: 10px; padding: 4px;">Cubag</th>' +
            '<th style="font-size: 10px; padding: 4px;">Vlr</th>' +
            '<th style="font-size: 10px; padding: 4px;">Comissão</th>' +
            '<th style="font-size: 10px; padding: 4px;">Vol</th>' +
            '<th style="font-size: 10px; padding: 4px;">Nota</th>'
        );
        $('#btn-mostrar-manifestos-importacao').addClass('btn-info active').removeClass('btn-secondary');
        $('#btn-mostrar-notas-fiscais-importacao, #btn-mostrar-extrato-sicob-importacao, #btn-mostrar-manifesto-rte-importacao').addClass('btn-secondary').removeClass('btn-info active');
        atualizarBotoesTransferenciaHistoricoHome('manifesto_centro_sul');
        $('#totais-extrato-sicob-importacao, #totais-manifesto-rte-importacao').addClass('d-none');
        $('#totais-manifestos-importacao').removeClass('d-none');
    }

    function numeroManifestoImportacao(valor) {
        if (typeof valor === 'number') {
            return isFinite(valor) ? valor : 0;
        }
        var texto = String(valor == null ? '' : valor).trim();
        if (!texto) {
            return 0;
        }
        if (texto.indexOf(',') >= 0) {
            texto = texto.replace(/\./g, '').replace(',', '.');
        }
        var numero = parseFloat(texto);
        return isFinite(numero) ? numero : 0;
    }

    function formatarNumeroManifestoImportacao(valor) {
        var numero = Number(valor) || 0;
        var casas = Math.abs(numero - Math.round(numero)) < 0.00001 ? 0 : 2;
        return numero.toLocaleString('pt-BR', { minimumFractionDigits: casas, maximumFractionDigits: casas });
    }

    function corrigirDestinoManifestoImportacao(destino) {
        var texto = String(destino || '').replace(/\s+/g, ' ').trim();
        if (!texto) {
            return 'Sem destino';
        }
        var chave = chaveDestinoManifestoRteImportacao(texto);
        if (chave.indexOf('alegrete') >= 0) {
            return 'Alegrete';
        }
        if (chave.indexOf('manoel vian') >= 0) {
            return 'Manoel Viana';
        }
        if (chave.indexOf('quarai') >= 0) {
            return 'Quaraí';
        }
        return texto;
    }

    function destinoManifestoImportacao(item) {
        return corrigirDestinoManifestoImportacao(item && item.destino);
    }

    function minimoPrevComissaoCsImportacao(destino) {
        var chave = chaveDestinoManifestoRteImportacao(destino);
        if (chave.indexOf('manoel vian') >= 0 || chave.indexOf('quarai') >= 0) {
            return 26;
        }
        return 17;
    }

    function prevComissaoCsImportacao(valor, destino) {
        var comissao = ctrcLiquidoManifestoRteImportacao(valor) * aliquotaPrevComissaoManifestoRteImportacao(destino);
        var minimo = minimoPrevComissaoCsImportacao(destino);
        if (minimo > 0 && comissao < minimo) {
            return minimo;
        }
        return comissao;
    }

    function atualizarTotaisManifestosImportacao(dados) {
        dados = Array.isArray(dados) ? dados : [];
        var grupos = {};
        var destinos = [];
        var pesoGeral = 0;
        var volGeral = 0;
        var valorGeral = 0;
        var liquidoGeral = 0;
        var comissaoGeral = 0;
        dados.forEach(function(item) {
            var destino = destinoManifestoImportacao(item);
            var valor = numeroManifestoImportacao(item.vlr);
            var peso = numeroManifestoImportacao(item.cubag);
            var liquido = ctrcLiquidoManifestoRteImportacao(valor);
            var comissao = prevComissaoCsImportacao(valor, destino);
            if (!grupos[destino]) {
                grupos[destino] = { qtd: 0, peso: 0, vol: 0, valor: 0, liquido: 0, comissao: 0 };
                destinos.push(destino);
            }
            grupos[destino].qtd += 1;
            grupos[destino].peso += peso;
            grupos[destino].vol += numeroManifestoImportacao(item.vol);
            grupos[destino].valor += valor;
            grupos[destino].liquido += liquido;
            grupos[destino].comissao += comissao;
            pesoGeral += peso;
            volGeral += numeroManifestoImportacao(item.vol);
            valorGeral += valor;
            liquidoGeral += liquido;
            comissaoGeral += comissao;
        });
        destinos.sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' });
        });
        var html = '';
        destinos.forEach(function(destino) {
            var grupo = grupos[destino];
            html += '<tr>' +
                celulaTotalManifestoRteImportacao(escaparHtmlImportacaoHome(destino), 'left', 700) +
                celulaTotalManifestoRteImportacao(String(grupo.qtd), 'center', 800) +
                celulaTotalManifestoRteImportacao(formatarPesoManifestoRteImportacao(grupo.peso), 'center', 800) +
                celulaTotalManifestoRteImportacao(formatarNumeroManifestoImportacao(grupo.vol), 'center', 800) +
                celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(grupo.valor), 'center', 800) +
                celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(grupo.liquido), 'center', 800) +
                celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(grupo.comissao), 'center', 800) +
            '</tr>';
        });
        html += '<tr>' +
            celulaTotalManifestoRteImportacao('Total', 'left', 800) +
            celulaTotalManifestoRteImportacao(String(dados.length), 'center', 800) +
            celulaTotalManifestoRteImportacao(formatarPesoManifestoRteImportacao(pesoGeral), 'center', 800) +
            celulaTotalManifestoRteImportacao(formatarNumeroManifestoImportacao(volGeral), 'center', 800) +
            celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(valorGeral), 'center', 800) +
            celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(liquidoGeral), 'center', 800) +
            celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(comissaoGeral), 'center', 800) +
        '</tr>';
        $('#tbody-totais-manifestos-importacao').html(html);
    }

    function carregarListaManifestosHome() {
        aplicarCabecalhoManifestosImportacaoHome();
        var tbody = $('#tbody-importacoes-realizadas');
        tbody.html('<tr><td colspan="9" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando manifestos...</td></tr>');
        if (!routeListarManifestosHome) {
            atualizarTotaisManifestosImportacao([]);
            tbody.html('<tr><td colspan="9" class="text-center text-danger">Rota de manifestos não encontrada.</td></tr>');
            return;
        }
        $.ajax({
            url: routeListarManifestosHome,
            type: 'GET',
            success: function(response) {
                if (!response.success || !response.dados || !response.dados.length) {
                    atualizarTotaisManifestosImportacao([]);
                    tbody.html('<tr><td colspan="9" class="text-center text-muted">Nenhum manifesto importado</td></tr>');
                    return;
                }
                atualizarTotaisManifestosImportacao(response.dados);
                tbody.empty();
                response.dados.forEach(function(item) {
                    tbody.append(
                        '<tr>' +
                            '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.data_chegada) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.remetente) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.destinatario) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(corrigirDestinoManifestoImportacao(item.destino)) + '</td>' +
                            '<td style="padding: 4px; text-align: center;">' + escaparHtmlImportacaoHome(item.cubag) + '</td>' +
                            '<td style="padding: 4px; text-align: right; white-space: nowrap;">' + formatarMoedaSicobImportacao(item.vlr) + '</td>' +
                            '<td style="padding: 4px; text-align: right; white-space: nowrap;">' + formatarMoedaSicobImportacao(prevComissaoCsImportacao(item.vlr, item.destino)) + '</td>' +
                            '<td style="padding: 4px; text-align: center;">' + escaparHtmlImportacaoHome(item.vol) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.nota) + '</td>' +
                        '</tr>'
                    );
                });
            },
            error: function(xhr) {
                atualizarTotaisManifestosImportacao([]);
                tbody.html('<tr><td colspan="9" class="text-center text-danger">Erro ao carregar manifestos (Código: ' + xhr.status + ')</td></tr>');
            }
        });
    }

    function mostrarConsultaManifestosImportacaoHome() {
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-importacoes-realizadas').show();
        carregarListaManifestosHome();
    }

    function formatarPesoManifestoRteImportacao(valor) {
        var numero = numeroManifestoImportacao(valor);
        return numero.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function destinoManifestoRteImportacao(item) {
        return corrigirDestinoManifestoImportacao(item && (item.destino || item.entrega));
    }

    function chaveDestinoManifestoRteImportacao(destino) {
        var texto = String(destino || '');
        if (texto.normalize) {
            texto = texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }
        texto = texto.toLocaleLowerCase('pt-BR').replace(/\s*-\s*[a-z]{2}\s*$/i, '');
        return texto.replace(/[^a-z0-9]+/g, ' ').replace(/\s+/g, ' ').trim();
    }

    function taxaRegistroComissaoRteImportacao() {
        return 30;
    }

    function aliquotaPrevComissaoManifestoRteImportacao(destino) {
        var chave = chaveDestinoManifestoRteImportacao(destino);
        if (chave.indexOf('manoel vian') >= 0) {
            return 0.25;
        }
        if (chave.indexOf('quarai') >= 0) {
            return 0.30;
        }
        return 0.20;
    }

    function ctrcLiquidoManifestoRteImportacao(valor) {
        return numeroManifestoImportacao(valor) * 0.83;
    }

    function numeroVolManifestoRteImportacao(valor) {
        var texto = String(valor == null ? '' : valor).trim();
        if (!texto) {
            return 0;
        }
        texto = texto.split('/')[0].trim();
        if (texto.indexOf(',') >= 0) {
            texto = texto.replace(/\./g, '').replace(',', '.');
        }
        var numero = parseFloat(texto);
        return isFinite(numero) ? numero : 0;
    }

    function celulaTotalManifestoRteImportacao(texto, alinhamento, pesoFonte) {
        return '<td style="font-size: 16px; font-weight: ' + (pesoFonte || 800) + '; color: #ffffff; text-align: ' + (alinhamento || 'center') + '; padding: 6px 14px; border: 1px solid #ffffff; white-space: nowrap;">' + texto + '</td>';
    }

    function atualizarTotaisManifestoRteImportacao(dados) {
        dados = Array.isArray(dados) ? dados : [];
        var grupos = {};
        var destinos = [];
        var pesoGeral = 0;
        var volGeral = 0;
        var valorGeral = 0;
        var liquidoGeral = 0;
        var comissaoGeral = 0;
        dados.forEach(function(item) {
            var destino = destinoManifestoRteImportacao(item);
            var vol = numeroVolManifestoRteImportacao(item.vol);
            if (!grupos[destino]) {
                grupos[destino] = { qtd: 0, peso: 0, vol: 0, valor: 0 };
                destinos.push(destino);
            }
            grupos[destino].qtd += 1;
            grupos[destino].peso += numeroManifestoImportacao(item.peso);
            grupos[destino].vol += vol;
            grupos[destino].valor += numeroManifestoImportacao(item.valor_ctrc);
            pesoGeral += numeroManifestoImportacao(item.peso);
            volGeral += vol;
            valorGeral += numeroManifestoImportacao(item.valor_ctrc);
        });
        destinos.sort(function(a, b) {
            return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' });
        });
        var html = '';
        destinos.forEach(function(destino) {
            var grupo = grupos[destino];
            var liquido = ctrcLiquidoManifestoRteImportacao(grupo.valor);
            var comissao = liquido * aliquotaPrevComissaoManifestoRteImportacao(destino) + grupo.qtd * taxaRegistroComissaoRteImportacao();
            liquidoGeral += liquido;
            comissaoGeral += comissao;
            html += '<tr>' +
                celulaTotalManifestoRteImportacao(escaparHtmlImportacaoHome(destino), 'left', 700) +
                celulaTotalManifestoRteImportacao(String(grupo.qtd), 'center', 800) +
                celulaTotalManifestoRteImportacao(formatarPesoManifestoRteImportacao(grupo.peso), 'center', 800) +
                celulaTotalManifestoRteImportacao(formatarNumeroManifestoImportacao(grupo.vol), 'center', 800) +
                celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(grupo.valor), 'center', 800) +
                celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(liquido), 'center', 800) +
                celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(comissao), 'center', 800) +
            '</tr>';
        });
        html += '<tr>' +
            celulaTotalManifestoRteImportacao('Total', 'left', 800) +
            celulaTotalManifestoRteImportacao(String(dados.length), 'center', 800) +
            celulaTotalManifestoRteImportacao(formatarPesoManifestoRteImportacao(pesoGeral), 'center', 800) +
            celulaTotalManifestoRteImportacao(formatarNumeroManifestoImportacao(volGeral), 'center', 800) +
            celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(valorGeral), 'center', 800) +
            celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(liquidoGeral), 'center', 800) +
            celulaTotalManifestoRteImportacao(formatarMoedaSicobImportacao(comissaoGeral), 'center', 800) +
        '</tr>';
        $('#tbody-totais-manifesto-rte-importacao').html(html);
    }

    function aplicarCabecalhoManifestoRteImportacaoHome() {
        $('#titulo-lista-importacoes').html('<i class="fas fa-list me-1"></i>Manifesto RTE importado');
        $('#thead-colunas-importacao').html(
            '<th style="font-size: 10px; padding: 4px; white-space: nowrap;">Chegada</th>' +
            '<th style="font-size: 10px; padding: 4px;">Empresa</th>' +
            '<th style="font-size: 10px; padding: 4px; white-space: nowrap;">Nr.CTRC</th>' +
            '<th style="font-size: 10px; padding: 4px; white-space: nowrap;">NOTA</th>' +
            '<th style="font-size: 10px; padding: 4px; white-space: nowrap;">TIPO</th>' +
            '<th style="font-size: 10px; padding: 4px; white-space: nowrap;">VOL</th>' +
            '<th style="font-size: 10px; padding: 4px;">REMETENTE</th>' +
            '<th style="font-size: 10px; padding: 4px;">COLETA</th>' +
            '<th style="font-size: 10px; padding: 4px;">DESTINATÁRIO</th>' +
            '<th style="font-size: 10px; padding: 4px;">ENTREGA</th>' +
            '<th style="font-size: 10px; padding: 4px; text-align: right; white-space: nowrap;">PESO</th>' +
            '<th style="font-size: 10px; padding: 4px; text-align: right; white-space: nowrap;">VALOR CTRC</th>'
        );
        $('#btn-mostrar-manifesto-rte-importacao').addClass('btn-info active').removeClass('btn-secondary');
        $('#btn-mostrar-notas-fiscais-importacao, #btn-mostrar-manifestos-importacao, #btn-mostrar-extrato-sicob-importacao').addClass('btn-secondary').removeClass('btn-info active');
        atualizarBotoesTransferenciaHistoricoHome('manifesto_rte');
        $('#totais-extrato-sicob-importacao, #totais-manifestos-importacao').addClass('d-none');
        $('#totais-manifesto-rte-importacao').removeClass('d-none');
    }

    function carregarListaManifestoRteHome() {
        aplicarCabecalhoManifestoRteImportacaoHome();
        var tbody = $('#tbody-importacoes-realizadas');
        tbody.html('<tr><td colspan="12" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando manifesto RTE...</td></tr>');
        if (!routeListarManifestoRteHome) {
            atualizarTotaisManifestoRteImportacao([]);
            tbody.html('<tr><td colspan="12" class="text-center text-danger">Rota do manifesto RTE não encontrada.</td></tr>');
            return;
        }
        $.ajax({
            url: routeListarManifestoRteHome,
            type: 'GET',
            success: function(response) {
                var dados = (response && response.success && Array.isArray(response.dados)) ? response.dados : [];
                if (!dados.length) {
                    atualizarTotaisManifestoRteImportacao([]);
                    tbody.html('<tr><td colspan="12" class="text-center text-muted">Nenhum CTRC do manifesto RTE importado</td></tr>');
                    return;
                }
                tbody.empty();
                dados.forEach(function(item) {
                    tbody.append(
                        '<tr>' +
                            '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.data_chegada) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.empresa) + '</td>' +
                            '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.nr_ctrc) + '</td>' +
                            '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.nota) + '</td>' +
                            '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.tipo) + '</td>' +
                            '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.vol) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.remetente) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.coleta) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.destinatario) + '</td>' +
                            '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(corrigirDestinoManifestoImportacao(item.destino || item.entrega)) + '</td>' +
                            '<td style="padding: 4px; text-align: right; white-space: nowrap;">' + formatarPesoManifestoRteImportacao(item.peso) + '</td>' +
                            '<td style="padding: 4px; text-align: right; white-space: nowrap;">' + formatarMoedaSicobImportacao(item.valor_ctrc) + '</td>' +
                        '</tr>'
                    );
                });
                atualizarTotaisManifestoRteImportacao(dados);
            },
            error: function(xhr) {
                atualizarTotaisManifestoRteImportacao([]);
                tbody.html('<tr><td colspan="12" class="text-center text-danger">Erro ao carregar o manifesto RTE (Código: ' + xhr.status + ')</td></tr>');
            }
        });
    }

    function mostrarConsultaManifestoRteImportacaoHome() {
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-importacoes-realizadas').show();
        carregarListaManifestoRteHome();
    }

    function atualizarListaImportacoesHome(dados) {
        var tbody = $('#tbody-importacoes-realizadas');
        var thead = $('#thead-importacoes');
        tbody.empty();
        thead.empty();
        if (!dados || !dados.length) {
            tbody.html('<tr><td colspan="7" class="text-center text-muted">Nenhuma importação encontrada</td></tr>');
            return;
        }
        if (dados.length > 1) {
            var totalTelefones = dados.reduce(function(sum, item) { return sum + parseInt(item.qtd_telefones || 0); }, 0);
            var totalValor = dados.reduce(function(sum, item) { return sum + parseFloat(item.valor_total || 0); }, 0);
            thead.html('<tr><th colspan="7" style="font-size: 11px; padding: 6px; text-align: center; background-color: #343a40; color: white;"><i class="fas fa-calculator me-1"></i><strong>TOTAL GERAL:</strong> ' + totalTelefones + ' telefones | R$ ' + totalValor.toFixed(2).replace('.', ',') + '</th></tr>');
        }
        dados.forEach(function(item) {
            tbody.append(
                '<tr>' +
                    '<td style="padding: 4px;">' + (item.empresa || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.operadora || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.conta || 'N/A') + '</td>' +
                    '<td style="padding: 4px;">' + (item.data_vencimento || 'N/A') + '</td>' +
                    '<td style="padding: 4px; text-align: center;">' + (item.qtd_telefones || 0) + '</td>' +
                    '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_total || 0).toFixed(2).replace('.', ',')) + '</td>' +
                    '<td style="padding: 4px; text-align: center;">' +
                        '<button class="btn btn-danger btn-xs excluir-importacao" ' +
                            'data-id-empresa="' + item.id_empresa + '" ' +
                            'data-id-operadora="' + item.id_operadora + '" ' +
                            'data-id-conta="' + item.id_conta + '" ' +
                            'data-vencimento="' + item.data_vencimento + '" ' +
                            'data-conta-nome="' + (item.conta || '') + '" ' +
                            'title="Excluir Importação" style="font-size: 10px; padding: 2px 6px;">' +
                            '<i class="fas fa-trash"></i></button>' +
                    '</td>' +
                '</tr>'
            );
        });
        $('.excluir-importacao').off('click').on('click', function() {
            var $btn = $(this);
            var contaNome = $btn.attr('data-conta-nome') || $btn.closest('tr').find('td:eq(2)').text();
            var vencimento = $btn.attr('data-vencimento');
            if (!confirm('Deseja excluir a importação?\n\nConta: ' + contaNome + '\nVencimento: ' + vencimento + '\n\nEsta ação não pode ser desfeita!')) {
                return;
            }
            var dataVencimentoNormalizada = vencimento;
            if (vencimento && /^\d{2}\/\d{2}\/\d{4}$/.test(vencimento)) {
                var parts = vencimento.split('/');
                dataVencimentoNormalizada = parts[2] + '-' + parts[1] + '-' + parts[0];
            }
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            $.ajax({
                url: @json(route('telecom-importacao.destroy-all')),
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    _method: 'DELETE',
                    id_empresa: parseInt($btn.attr('data-id-empresa'), 10),
                    id_operadora: parseInt($btn.attr('data-id-operadora'), 10),
                    id_conta: parseInt($btn.attr('data-id-conta'), 10),
                    data_vencimento: dataVencimentoNormalizada
                },
                success: function(response) {
                    if (response.success) {
                        alert('Exclusão realizada com sucesso!');
                        carregarListaImportacoesRealizadasHome();
                    } else {
                        alert('Erro: ' + (response.message || 'Erro desconhecido'));
                        $btn.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                    }
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir importação.';
                    alert(msg);
                    $btn.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                }
            });
        });
    }

    function mostrarConsultaImportacaoTelefoniaHome() {
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-importacoes-vivo-txt').hide();
        $('#lista-detalhe-vivo-txt').hide();
        $('#lista-importacoes-realizadas').show();
        $('#btn-mostrar-importacao-telefonia').removeClass('btn-secondary').addClass('btn-info active');
        $('#btn-mostrar-dados-cadastrais, #btn-mostrar-vivo-txt, #btn-mostrar-detalhe-vivo-txt').removeClass('btn-info active').addClass('btn-secondary');
        carregarListaImportacoesRealizadasHome();
    }

    function mostrarConsultaDadosCadastraisHome() {
        $('#lista-importacoes-realizadas').hide();
        $('#lista-importacoes-vivo-txt').hide();
        $('#lista-detalhe-vivo-txt').hide();
        $('#lista-importacoes-cadastrais').show();
        $('#btn-mostrar-dados-cadastrais').removeClass('btn-secondary').addClass('btn-info active');
        $('#btn-mostrar-importacao-telefonia, #btn-mostrar-vivo-txt, #btn-mostrar-detalhe-vivo-txt').removeClass('btn-info active').addClass('btn-secondary');
        carregarListaDadosCadastraisHome();
    }

    function mostrarConsultaVivoTxtHome() {
        $('#lista-importacoes-realizadas').hide();
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-detalhe-vivo-txt').hide();
        $('#lista-importacoes-vivo-txt').show();
        $('#btn-mostrar-vivo-txt').removeClass('btn-secondary').addClass('btn-info active');
        $('#btn-mostrar-importacao-telefonia, #btn-mostrar-dados-cadastrais, #btn-mostrar-detalhe-vivo-txt').removeClass('btn-info active').addClass('btn-secondary');
        carregarListaVivoTxtHome();
    }

    function carregarListaVivoTxtHome() {
        var $tbody = $('#tbody-importacoes-vivo-txt');
        var $thead = $('#thead-vivo-txt');
        if (!$tbody.length) return;
        $thead.empty();
        $tbody.html('<tr><td colspan="7" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando arquivo Vivo TXT...</td></tr>');
        $.ajax({
            url: @json(route('telecom-importacao.vivo-txt.listar')),
            type: 'GET',
            success: function(response) {
                if (!response.success) {
                    $tbody.html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar o arquivo Vivo TXT.</td></tr>');
                    return;
                }
                var dados = response.dados || [];
                if (!dados.length) {
                    $tbody.html('<tr><td colspan="7" class="text-center text-muted">Nenhuma importação encontrada</td></tr>');
                    return;
                }
                if (dados.length > 1) {
                    var totalTelefones = dados.reduce(function(sum, item) { return sum + parseInt(item.qtd_telefones || 0, 10); }, 0);
                    var totalValor = dados.reduce(function(sum, item) { return sum + parseFloat(item.valor_total || 0); }, 0);
                    $thead.html('<tr><th colspan="7" style="font-size: 11px; padding: 6px; text-align: center; background-color: #343a40; color: white;"><i class="fas fa-calculator me-1"></i><strong>TOTAL GERAL:</strong> ' + totalTelefones + ' telefones | R$ ' + totalValor.toFixed(2).replace('.', ',') + '</th></tr>');
                }
                var html = '';
                dados.forEach(function(item) {
                    html += '<tr>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.empresa || 'N/A') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.operadora || 'N/A') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.conta || 'N/A') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.data_vencimento || 'N/A') + '</td>' +
                        '<td style="padding: 4px; text-align: center;">' + (item.qtd_telefones || 0) + '</td>' +
                        '<td style="padding: 4px; text-align: right;">R$ ' + (parseFloat(item.valor_total || 0).toFixed(2).replace('.', ',')) + '</td>' +
                        '<td style="padding: 4px; text-align: center; white-space: nowrap;">' +
                            '<button class="btn btn-success btn-xs transferir-vivo-txt" ' +
                                'data-id-empresa="' + item.id_empresa + '" ' +
                                'data-id-operadora="' + item.id_operadora + '" ' +
                                'data-id-conta="' + item.id_conta + '" ' +
                                'data-vencimento="' + escaparHtmlImportacaoHome(item.data_vencimento || '') + '" ' +
                                'data-conta-nome="' + escaparHtmlImportacaoHome(item.conta || '') + '" ' +
                                'title="Transferir para Vivo Tabulador" style="font-size: 10px; padding: 2px 6px; margin-right: 4px;">' +
                                '<i class="fas fa-share"></i>' +
                            '</button>' +
                            '<button class="btn btn-danger btn-xs excluir-vivo-txt" ' +
                                'data-id-empresa="' + item.id_empresa + '" ' +
                                'data-id-operadora="' + item.id_operadora + '" ' +
                                'data-id-conta="' + item.id_conta + '" ' +
                                'data-vencimento="' + escaparHtmlImportacaoHome(item.data_vencimento || '') + '" ' +
                                'data-conta-nome="' + escaparHtmlImportacaoHome(item.conta || '') + '" ' +
                                'title="Excluir Importação" style="font-size: 10px; padding: 2px 6px;">' +
                                '<i class="fas fa-trash"></i></button>' +
                        '</td>' +
                        '</tr>';
                });
                $tbody.html(html);
                $('#tbody-importacoes-vivo-txt .transferir-vivo-txt').off('click').on('click', function() {
                    var $btn = $(this);
                    var contaNome = $btn.attr('data-conta-nome') || '';
                    var vencimento = $btn.attr('data-vencimento') || '';
                    if (!confirm('Transferir os registros considerados deste vencimento para a importação Vivo Tabulador?\n\nConta: ' + contaNome + '\nVencimento: ' + vencimento + '\n\nO telefone será gravado sem espaços e traços, e as regras do tabulador Vivo serão aplicadas em seguida.')) {
                        return;
                    }
                    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                    $.ajax({
                        url: @json(route('telecom-importacao.vivo-txt.transferir')),
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            id_empresa: $btn.attr('data-id-empresa'),
                            id_operadora: $btn.attr('data-id-operadora'),
                            id_conta: $btn.attr('data-id-conta'),
                            data_vencimento: vencimento
                        },
                        success: function(resp) {
                            alert(resp.message || 'Transferência concluída.');
                            $btn.prop('disabled', false).html('<i class="fas fa-share"></i>');
                        },
                        error: function(xhr) {
                            alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao transferir os registros.');
                            $btn.prop('disabled', false).html('<i class="fas fa-share"></i>');
                        }
                    });
                });
                $('#tbody-importacoes-vivo-txt .excluir-vivo-txt').off('click').on('click', function() {
                    var $btn = $(this);
                    var contaNome = $btn.attr('data-conta-nome') || '';
                    var vencimento = $btn.attr('data-vencimento') || '';
                    if (!confirm('Deseja excluir a importação?\n\nConta: ' + contaNome + '\nVencimento: ' + vencimento + '\n\nEsta ação não pode ser desfeita!')) {
                        return;
                    }
                    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                    $.ajax({
                        url: @json(route('telecom-importacao.vivo-txt.excluir')),
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            id_empresa: $btn.attr('data-id-empresa'),
                            id_operadora: $btn.attr('data-id-operadora'),
                            id_conta: $btn.attr('data-id-conta'),
                            data_vencimento: vencimento
                        },
                        success: function(resp) {
                            if (resp.success) {
                                alert(resp.message || 'Exclusão realizada com sucesso!');
                                carregarListaVivoTxtHome();
                            } else {
                                alert('Erro: ' + (resp.message || 'Erro desconhecido'));
                                $btn.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                            }
                        },
                        error: function(xhr) {
                            alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir importação.');
                            $btn.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                        }
                    });
                });
            },
            error: function() {
                $tbody.html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar o arquivo Vivo TXT.</td></tr>');
            }
        });
    }

    function atualizarContadorDadosCadastraisHome(total) {
        var $num = $('#total-dados-cadastrais .qtd-cadastro-num');
        var $label = $('#total-dados-cadastrais .qtd-cadastro-label');
        if (!$num.length) return;
        if (total === null || total === undefined) {
            $num.text('...');
            $label.text('registros importados');
            return;
        }
        var n = parseInt(total, 10) || 0;
        $num.text(n.toLocaleString('pt-BR'));
        $label.text(n === 1 ? 'registro importado' : 'registros importados');
    }

    function escaparHtmlImportacaoHome(valor) {
        return $('<div>').text(valor == null ? '' : String(valor)).html();
    }

    function carregarListaDadosCadastraisHome() {
        var $tbody = $('#tbody-importacoes-cadastrais');
        $tbody.html('<tr><td colspan="9" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando dados cadastrais...</td></tr>');
        atualizarContadorDadosCadastraisHome(null);
        $.ajax({
            url: @json(route('telecom-importacao.dados-cadastrais.listar')),
            type: 'GET',
            success: function(response) {
                if (!response.success) {
                    $tbody.html('<tr><td colspan="9" class="text-center text-danger">Erro ao carregar dados cadastrais.</td></tr>');
                    return;
                }
                var dados = response.dados || [];
                atualizarContadorDadosCadastraisHome(dados.length);
                if (!dados.length) {
                    $tbody.html('<tr><td colspan="9" class="text-center text-muted">Nenhum registro cadastral importado.</td></tr>');
                    return;
                }
                var html = '';
                dados.forEach(function(item) {
                    html += '<tr>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.empresa || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.colaborador || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.telefone || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.plano || '-') + '</td>' +
                        '<td style="padding: 4px; text-align: right;">' + escaparHtmlImportacaoHome(item.valor != null && item.valor !== '' ? item.valor : '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.contratados || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.cc1 || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.cc2 || '-') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.cc3 || '-') + '</td>' +
                        '</tr>';
                });
                $tbody.html(html);
            },
            error: function() {
                $tbody.html('<tr><td colspan="9" class="text-center text-danger">Erro ao carregar dados cadastrais.</td></tr>');
            }
        });
    }

    function limparDetalheVivoTxtHome() {
        $('#total-detalhe-vivo-txt').text('');
        $('#aviso-detalhe-vivo-txt').show().text('Selecione um telefone para ver os registros.');
        $('#tabela-detalhe-vivo-txt').hide();
        $('#tbody-detalhe-vivo-txt').empty();
    }

    function mostrarConsultaDetalheVivoTxtHome() {
        $('#lista-importacoes-realizadas').hide();
        $('#lista-importacoes-cadastrais').hide();
        $('#lista-importacoes-vivo-txt').hide();
        $('#lista-detalhe-vivo-txt').show();
        $('#btn-mostrar-detalhe-vivo-txt').removeClass('btn-secondary').addClass('btn-info active');
        $('#btn-mostrar-importacao-telefonia, #btn-mostrar-dados-cadastrais, #btn-mostrar-vivo-txt').removeClass('btn-info active').addClass('btn-secondary');
        carregarTelefonesDetalheVivoTxtHome();
    }

    function carregarTelefonesDetalheVivoTxtHome() {
        var $select = $('#select-telefone-vivo-txt');
        limparDetalheVivoTxtHome();
        $select.html('<option value="">Carregando telefones...</option>');
        $.ajax({
            url: @json(route('telecom-importacao.vivo-txt.telefones')),
            type: 'GET',
            success: function(response) {
                var html = '<option value="">Selecione o telefone</option>';
                if (response.success && response.telefones) {
                    response.telefones.forEach(function(telefone) {
                        html += '<option value="' + escaparHtmlImportacaoHome(telefone) + '">' + escaparHtmlImportacaoHome(telefone) + '</option>';
                    });
                }
                $select.html(html);
            },
            error: function() {
                $select.html('<option value="">Selecione o telefone</option>');
                $('#aviso-detalhe-vivo-txt').text('Erro ao carregar os telefones importados.');
            }
        });
    }

    function carregarDetalheVivoTxtHome() {
        var telefone = $('#select-telefone-vivo-txt').val();
        if (!telefone) {
            limparDetalheVivoTxtHome();
            return;
        }
        var somenteAcimaZero = $('#select-valor-vivo-txt').val() === 'acima_zero';
        var considerado = $('#select-considerado-vivo-txt').val() || '';
        var $tbody = $('#tbody-detalhe-vivo-txt');
        $('#aviso-detalhe-vivo-txt').hide();
        $('#tabela-detalhe-vivo-txt').show();
        $('#total-detalhe-vivo-txt').text('');
        $tbody.html('<tr><td colspan="17" class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Carregando registros do telefone...</td></tr>');
        $.ajax({
            url: @json(route('telecom-importacao.vivo-txt.detalhe')),
            type: 'GET',
            data: {
                telefone: telefone,
                valor: somenteAcimaZero ? 'acima_zero' : '',
                considerado: considerado
            },
            success: function(response) {
                if (!response.success) {
                    $tbody.html('<tr><td colspan="17" class="text-center text-danger">Erro ao carregar o detalhe do telefone.</td></tr>');
                    return;
                }
                var dados = response.dados || [];
                var total = dados.length;
                $('#total-detalhe-vivo-txt').text(total.toLocaleString('pt-BR') + (total === 1 ? ' registro' : ' registros'));
                if (!total) {
                    var vazio = 'Nenhum registro para este telefone.';
                    if (considerado === 'considerados' && somenteAcimaZero) {
                        vazio = 'Nenhum registro considerado com valor acima de zero para este telefone.';
                    } else if (considerado === 'considerados') {
                        vazio = 'Nenhum registro considerado para este telefone.';
                    } else if (considerado === 'nao_considerados' && somenteAcimaZero) {
                        vazio = 'Nenhum registro não considerado com valor acima de zero para este telefone.';
                    } else if (considerado === 'nao_considerados') {
                        vazio = 'Nenhum registro não considerado para este telefone.';
                    } else if (somenteAcimaZero) {
                        vazio = 'Nenhum registro com valor acima de zero para este telefone.';
                    }
                    $tbody.html('<tr><td colspan="17" class="text-center text-muted">' + vazio + '</td></tr>');
                    return;
                }
                var html = '';
                dados.forEach(function(item) {
                    var quantidade = (item.quantidade === null || item.quantidade === undefined || item.quantidade === '')
                        ? '—'
                        : parseFloat(item.quantidade).toFixed(2).replace('.', ',');
                    html += '<tr>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.empresa || 'N/A') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.operadora || 'N/A') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.conta || 'N/A') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.data_vencimento || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.tipo_registro || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.grupo || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.telefone || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.data_evento || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.periodo_inicio || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.periodo_fim || '—') + '</td>' +
                        '<td style="padding: 4px;">' + escaparHtmlImportacaoHome(item.secao || '—') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.destino || '—') + '</td>' +
                        '<td style="padding: 4px; text-align: right; white-space: nowrap;">' + quantidade + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.unidade || '—') + '</td>' +
                        '<td style="padding: 4px; text-align: right; white-space: nowrap;">R$ ' + parseFloat(item.valor || 0).toFixed(2).replace('.', ',') + '</td>' +
                        '<td style="padding: 4px; text-align: center; white-space: nowrap;">' + (item.duplicado ? 'Não' : 'Sim') + '</td>' +
                        '<td style="padding: 4px; white-space: nowrap;">' + escaparHtmlImportacaoHome(item.nome_arquivo || '—') + '</td>' +
                        '</tr>';
                });
                $tbody.html(html);
            },
            error: function() {
                $tbody.html('<tr><td colspan="17" class="text-center text-danger">Erro ao carregar o detalhe do telefone.</td></tr>');
            }
        });
    }

    function inicializarConsultaImportacaoCadastroHome() {
        $('#btn-mostrar-importacao-telefonia').off('click.impCad').on('click.impCad', mostrarConsultaImportacaoTelefoniaHome);
        $('#btn-mostrar-dados-cadastrais').off('click.impCad').on('click.impCad', mostrarConsultaDadosCadastraisHome);
        $('#btn-mostrar-vivo-txt').off('click.impCad').on('click.impCad', mostrarConsultaVivoTxtHome);
        $('#btn-mostrar-detalhe-vivo-txt').off('click.impCad').on('click.impCad', mostrarConsultaDetalheVivoTxtHome);
        $('#select-telefone-vivo-txt').off('change.impCad').on('change.impCad', function() {
            carregarDetalheVivoTxtHome();
        });
        $('#select-valor-vivo-txt, #select-considerado-vivo-txt').off('change.impCad').on('change.impCad', function() {
            if ($('#select-telefone-vivo-txt').val()) {
                carregarDetalheVivoTxtHome();
            }
        });
        $('#btn-mostrar-notas-fiscais-importacao').off('click.impTransp').on('click.impTransp', mostrarConsultaNotasFiscaisImportacaoHome);
        $('#btn-mostrar-extrato-sicob-importacao').off('click.impTransp').on('click.impTransp', mostrarConsultaExtratoSicobImportacaoHome);
        $('#btn-mostrar-manifestos-importacao').off('click.impTransp').on('click.impTransp', mostrarConsultaManifestosImportacaoHome);
        $('#btn-mostrar-manifesto-rte-importacao').off('click.impTransp').on('click.impTransp', mostrarConsultaManifestoRteImportacaoHome);
        $('#btn-excluir-dados-cadastrais').off('click.impCad').on('click.impCad', function() {
            if (!confirm('Excluir todos os registros da tabela de dados cadastrais?\n\nEsta ação limpa a importação cadastral e não pode ser desfeita.')) {
                return;
            }
            var $btn = $(this);
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Excluindo...');
            $.ajax({
                url: @json(route('telecom-importacao.dados-cadastrais.excluir')),
                type: 'POST',
                data: { _token: '{{ csrf_token() }}' },
                success: function(response) {
                    alert(response.message || 'Registros excluídos.');
                    carregarListaDadosCadastraisHome();
                },
                error: function(xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao excluir os registros.');
                },
                complete: function() {
                    $btn.prop('disabled', false).html('<i class="fas fa-trash me-1"></i>Excluir todos registros');
                }
            });
        });
        $('#btn-concluir-dados-cadastrais').off('click.impCad').on('click.impCad', function() {
            if (!confirm('Concluir a regra de dados cadastrais?\n\nIsso atualiza telefones existentes, transfere telefones novos e limpa a tabela de importação cadastral.')) {
                return;
            }
            var $btn = $(this);
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Concluindo...');
            $.ajax({
                url: @json(route('telecom-importacao.dados-cadastrais.concluir')),
                type: 'POST',
                data: { _token: '{{ csrf_token() }}', id_empresa: $('#id_empresa').val() || '' },
                success: function(response) {
                    alert(response.message || 'Regra concluída.');
                    carregarListaDadosCadastraisHome();
                },
                error: function(xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erro ao concluir a regra.');
                },
                complete: function() {
                    $btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i>Concluir');
                }
            });
        });
    }
})();
</script>
