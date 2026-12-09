<script>
(function(window, $) {
    if (!$) {
        return;
    }

    var estado = {
        cancelado: false,
        timer: null,
        inicio: 0,
        estimado: 12,
        pct: 0,
        xhr: null,
        opcoes: null,
        abaPdf: null
    };

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function formatarDuracao(segundos) {
        var total = Math.max(0, Math.round(Number(segundos) || 0));
        if (total < 60) {
            return total + 's';
        }
        var min = Math.floor(total / 60);
        var seg = total % 60;
        if (min < 60) {
            return min + 'm ' + seg + 's';
        }
        var horas = Math.floor(min / 60);
        min = min % 60;
        return horas + 'h ' + min + 'm';
    }

    function tiposArquivo(tipo, arquivo) {
        var nome = String(arquivo || 'arquivo');
        var ext = (nome.match(/\.([a-z0-9]+)$/i) || [])[1] || '';
        if (tipo === 'pdf' || ext === 'pdf') {
            return {
                tipo: 'pdf',
                icone: 'fas fa-file-pdf',
                header: 'bg-danger text-white',
                botao: 'btn-danger',
                descricao: 'Documento PDF',
                accept: { 'application/pdf': ['.pdf'] }
            };
        }
        if (tipo === 'jpg' || tipo === 'jpeg' || ext === 'jpg' || ext === 'jpeg') {
            return {
                tipo: 'jpg',
                icone: 'fas fa-file-image',
                header: 'bg-primary text-white',
                botao: 'btn-primary',
                descricao: 'Imagem JPEG',
                accept: { 'image/jpeg': ['.jpg', '.jpeg'] }
            };
        }
        if (tipo === 'txt' || ext === 'txt') {
            return {
                tipo: 'txt',
                icone: 'fas fa-file-alt',
                header: 'bg-info text-white',
                botao: 'btn-info',
                descricao: 'Arquivo de texto',
                accept: { 'text/plain': ['.txt'] }
            };
        }
        if (tipo === 'csv' || ext === 'csv') {
            return {
                tipo: 'csv',
                icone: 'fas fa-file-csv',
                header: 'bg-success text-white',
                botao: 'btn-success',
                descricao: 'Arquivo CSV',
                accept: { 'text/csv': ['.csv'] }
            };
        }
        if (ext === 'xls') {
            return {
                tipo: 'excel',
                icone: 'fas fa-file-excel',
                header: 'bg-success text-white',
                botao: 'btn-success',
                descricao: 'Planilha Excel',
                accept: { 'application/vnd.ms-excel': ['.xls'] }
            };
        }
        return {
            tipo: 'excel',
            icone: 'fas fa-file-excel',
            header: 'bg-success text-white',
            botao: 'btn-success',
            descricao: 'Planilha Excel',
            accept: { 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': ['.xlsx'] }
        };
    }

    function atualizarUi(pct, decorrido, estimado, status) {
        pct = Math.max(0, Math.min(100, Number(pct) || 0));
        var restantePct = Math.max(0, Math.round(100 - pct));
        var restanteSeg = Math.max(0, estimado - decorrido);
        $('#prog-exp-arq-barra').css('width', pct.toFixed(1) + '%').text(Math.round(pct) + '%');
        $('#prog-exp-arq-decorrido').text(formatarDuracao(decorrido));
        $('#prog-exp-arq-restante-pct').text(restantePct + '%');
        $('#prog-exp-arq-restante-tempo').text(formatarDuracao(restanteSeg));
        if (status) {
            $('#prog-exp-arq-status').text(status);
        }
    }

    function pararTimer() {
        if (estado.timer) {
            clearInterval(estado.timer);
            estado.timer = null;
        }
    }

    function iniciarTimer() {
        pararTimer();
        estado.inicio = Date.now();
        estado.pct = 0;
        estado.timer = setInterval(function() {
            if (estado.cancelado) {
                return;
            }
            var decorrido = (Date.now() - estado.inicio) / 1000;
            var pctTempo = Math.min(90, (decorrido / Math.max(1, estado.estimado)) * 90);
            var pct = Math.min(95, Math.max(estado.pct, pctTempo));
            var status = 'Gerando arquivo...';
            if (pct < 20) {
                status = 'Preparando arquivo...';
            } else if (pct < 70) {
                status = 'Processando dados...';
            } else {
                status = 'Finalizando exportação...';
            }
            atualizarUi(pct, decorrido, estado.estimado, status);
        }, 250);
    }

    function resetarModal() {
        pararTimer();
        if (estado.xhr) {
            try { estado.xhr.abort(); } catch (e) {}
            estado.xhr = null;
        }
        estado.cancelado = false;
        estado.pct = 0;
        $('#prog-exp-arq-acoes').show();
        $('#btn-exp-arq-cancelar, #btn-exp-arq-iniciar').prop('disabled', false);
        $('#prog-exp-arq-barra').removeClass('bg-danger bg-success').addClass('bg-info').css('width', '0%').text('0%');
        atualizarUi(0, 0, estado.estimado || 12, 'Clique em Exportar para gerar o arquivo.');
    }

    function baixarBlob(blob, nomeArquivo) {
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = url;
        link.download = nomeArquivo;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(function() {
            URL.revokeObjectURL(url);
        }, 1500);
    }

    async function salvarBlob(blob, nomeArquivo, fileHandle) {
        if (fileHandle && fileHandle.createWritable) {
            var stream = await fileHandle.createWritable();
            await stream.write(blob);
            await stream.close();
            return 'local';
        }
        baixarBlob(blob, nomeArquivo);
        return 'download';
    }

    function mensagemErroBlob(blob, status) {
        return new Promise(function(resolve) {
            if (!blob) {
                resolve('Erro ao gerar o arquivo (HTTP ' + status + ').');
                return;
            }
            var reader = new FileReader();
            reader.onload = function() {
                var texto = String(reader.result || '').trim();
                try {
                    var json = JSON.parse(texto);
                    resolve(json.message || json.erro || texto.substring(0, 240));
                    return;
                } catch (e) {}
                var limpo = texto.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
                resolve(limpo ? limpo.substring(0, 240) : ('Erro ao gerar o arquivo (HTTP ' + status + ').'));
            };
            reader.onerror = function() {
                resolve('Erro ao gerar o arquivo (HTTP ' + status + ').');
            };
            reader.readAsText(blob.slice(0, 4000));
        });
    }

    function requisitarBlob(method, url, dados, onProgress) {
        return new Promise(function(resolve, reject) {
            var xhr = new XMLHttpRequest();
            estado.xhr = xhr;
            xhr.open(method, url, true);
            xhr.responseType = 'blob';
            xhr.timeout = 0;
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('Accept', '*/*');
            if (method === 'POST') {
                xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken());
            }
            xhr.onprogress = function(evt) {
                if (evt.lengthComputable && evt.total > 0 && typeof onProgress === 'function') {
                    onProgress(Math.min(0.92, evt.loaded / evt.total));
                }
            };
            xhr.onload = function() {
                estado.xhr = null;
                var blob = xhr.response;
                if (xhr.status >= 200 && xhr.status < 300 && blob) {
                    var tipo = (xhr.getResponseHeader('Content-Type') || '').toLowerCase();
                    if (tipo.indexOf('application/json') !== -1 || tipo.indexOf('text/html') !== -1) {
                        mensagemErroBlob(blob, xhr.status).then(function(msg) {
                            reject(new Error(msg));
                        });
                        return;
                    }
                    resolve(blob);
                    return;
                }
                mensagemErroBlob(blob, xhr.status).then(function(msg) {
                    reject(new Error(msg));
                });
            };
            xhr.onerror = function() {
                estado.xhr = null;
                reject(new Error('Falha de rede ao gerar o arquivo.'));
            };
            xhr.onabort = function() {
                estado.xhr = null;
                var erro = new Error('Exportação cancelada.');
                erro.name = 'AbortError';
                reject(erro);
            };
            if (method === 'GET') {
                xhr.send();
                return;
            }
            var body = new FormData();
            body.append('_token', csrfToken());
            Object.keys(dados || {}).forEach(function(chave) {
                if (dados[chave] === undefined || dados[chave] === null) {
                    return;
                }
                body.append(chave, dados[chave]);
            });
            xhr.send(body);
        });
    }

    function fecharAbaPdf(aba) {
        if (aba && !aba.closed) {
            try { aba.close(); } catch (e) {}
        }
    }

    function prepararAbaPdf() {
        var aba = window.open('about:blank', '_blank');
        if (!aba) {
            return null;
        }
        try {
            aba.document.title = 'PDF';
            aba.document.body.style.margin = '0';
            aba.document.body.style.fontFamily = 'sans-serif';
            aba.document.body.innerHTML = '<p style="padding:24px;color:#333;">Gerando o PDF. O arquivo será exibido nesta aba.</p>';
        } catch (e) {}
        return aba;
    }

    function exibirPdfNaAba(blob, aba) {
        if (!blob) {
            fecharAbaPdf(aba);
            return;
        }
        if (window.abrirPdfComLeitura) {
            var aberta = window.abrirPdfComLeitura(blob, aba);
            if (!aberta) {
                fecharAbaPdf(aba);
            }
            return;
        }
        var url = URL.createObjectURL(blob);
        if (aba && !aba.closed) {
            aba.location.href = url;
        } else {
            aba = window.open(url, '_blank');
        }
        if (!aba) {
            URL.revokeObjectURL(url);
            alert('O PDF foi salvo, mas o navegador bloqueou a nova aba. Permita pop-ups deste site para abrir o arquivo.');
            return;
        }
        setTimeout(function() {
            URL.revokeObjectURL(url);
        }, 180000);
    }

    async function escolherLocal(arquivo, info) {
        if (!window.showSaveFilePicker) {
            return null;
        }
        return window.showSaveFilePicker({
            suggestedName: arquivo,
            types: [{
                description: info.descricao,
                accept: info.accept
            }]
        });
    }

    async function iniciarExportacao() {
        var opcoes = estado.opcoes || {};
        var arquivo = opcoes.arquivo || 'arquivo.xlsx';
        var info = tiposArquivo(opcoes.tipo, arquivo);
        var fileHandle = null;
        var abaPdf = null;

        var exportacaoDireta = opcoes.direto === true && info.tipo !== 'pdf';
        if (!exportacaoDireta) {
            try {
                fileHandle = await escolherLocal(arquivo, info);
            } catch (erro) {
                if (erro && erro.name === 'AbortError') {
                    return;
                }
                alert('Não foi possível escolher o local do arquivo: ' + (erro.message || 'Erro desconhecido'));
                return;
            }
        }

        if (info.tipo === 'pdf') {
            abaPdf = prepararAbaPdf();
            estado.abaPdf = abaPdf;
        }

        estado.cancelado = false;
        $('#prog-exp-arq-acoes').hide();
        $('#prog-exp-arq-barra').removeClass('bg-danger bg-success').addClass('bg-info');
        iniciarTimer();

        try {
            var blob;
            if (typeof opcoes.gerar === 'function') {
                blob = await opcoes.gerar({
                    nomeArquivo: arquivo,
                    setProgresso: function(fracao) {
                        estado.pct = Math.min(92, (Number(fracao) || 0) * 92);
                    }
                });
            } else {
                blob = await requisitarBlob(
                    (opcoes.method || 'POST').toUpperCase(),
                    opcoes.url,
                    opcoes.dados || {},
                    function(fracao) {
                        estado.pct = Math.min(92, fracao * 92);
                    }
                );
            }
            if (estado.cancelado) {
                fecharAbaPdf(abaPdf);
                estado.abaPdf = null;
                return;
            }
            var destino = await salvarBlob(blob, arquivo, fileHandle);
            if (info.tipo === 'pdf') {
                exibirPdfNaAba(blob, abaPdf);
                estado.abaPdf = null;
            }
            pararTimer();
            var decorrido = estado.inicio ? (Date.now() - estado.inicio) / 1000 : 0;
            var mensagem = destino === 'local'
                ? (info.tipo === 'pdf' ? 'Arquivo salvo no local escolhido e aberto em uma nova aba.' : 'Arquivo salvo no local escolhido.')
                : (info.tipo === 'pdf' ? 'Arquivo enviado para a pasta de Downloads e aberto em uma nova aba.' : 'Arquivo enviado para a pasta de Downloads.');
            atualizarUi(100, decorrido, estado.estimado, mensagem);
            $('#prog-exp-arq-barra').removeClass('bg-info bg-danger').addClass('bg-success');
            setTimeout(function() {
                $('#modalProgressoExportacaoArquivo').modal('hide');
                resetarModal();
            }, 900);
        } catch (erro) {
            pararTimer();
            fecharAbaPdf(abaPdf);
            estado.abaPdf = null;
            if (erro && erro.name === 'AbortError') {
                $('#prog-exp-arq-acoes').show();
                atualizarUi(0, 0, estado.estimado, 'Exportação cancelada. Clique em Exportar para tentar novamente.');
                return;
            }
            var mensagemErro = 'Erro ao gerar o arquivo: ' + ((erro && erro.message) ? erro.message : 'Erro desconhecido');
            atualizarUi(
                Math.min(95, estado.pct || 0),
                estado.inicio ? (Date.now() - estado.inicio) / 1000 : 0,
                estado.estimado,
                mensagemErro
            );
            $('#prog-exp-arq-barra').removeClass('bg-info bg-success').addClass('bg-danger');
            $('#prog-exp-arq-acoes').show();
            alert(mensagemErro);
        }
    }

    window.ProgressoExportacao = {
        executar: function(opcoes) {
            opcoes = opcoes || {};
            if (!opcoes.gerar && !opcoes.url) {
                alert('Exportação sem destino configurado.');
                return;
            }
            estado.opcoes = opcoes;
            estado.estimado = Math.max(4, Number(opcoes.estimado) || 12);
            estado.cancelado = false;
            var arquivo = opcoes.arquivo || 'arquivo.xlsx';
            var info = tiposArquivo(opcoes.tipo, arquivo);
            $('#prog-exp-arq-titulo').text(opcoes.titulo || 'Exportação');
            $('#prog-exp-arq-icone').attr('class', info.icone + ' mr-1');
            $('#prog-exp-arq-header').attr('class', 'modal-header py-2 ' + info.header);
            $('#btn-exp-arq-iniciar')
                .attr('class', 'btn ' + info.botao + ' btn-sm')
                .html('<i class="' + info.icone + ' me-1"></i>Exportar');
            $('#prog-exp-arq-nome').text(arquivo);
            $('#prog-exp-arq-registros').text(opcoes.registros != null && opcoes.registros !== '' ? opcoes.registros : '—');
            $('#prog-exp-arq-tamanho').text(opcoes.tamanho || '—');
            $('#prog-exp-arq-estimado').text(formatarDuracao(estado.estimado));
            resetarModal();
            $('#modalProgressoExportacaoArquivo').modal('show');
            if (opcoes.direto === true && info.tipo !== 'pdf') {
                iniciarExportacao();
            }
        }
    };

    $(function() {
        $('#btn-exp-arq-cancelar').on('click', function() {
            estado.cancelado = true;
            fecharAbaPdf(estado.abaPdf);
            estado.abaPdf = null;
            if (estado.xhr) {
                try { estado.xhr.abort(); } catch (e) {}
            }
            $('#modalProgressoExportacaoArquivo').modal('hide');
            resetarModal();
        });
        $('#btn-exp-arq-iniciar').on('click', function() {
            iniciarExportacao();
        });
        $('#modalProgressoExportacaoArquivo').on('shown.bs.modal', function() {
            $(this).appendTo(document.body);
        });
        $(document).on('click', 'a.js-exportar-arquivo, button.js-exportar-arquivo', function(e) {
            e.preventDefault();
            var $el = $(this);
            var url = $el.attr('data-url') || $el.attr('href');
            if (!url || url === '#') {
                return;
            }
            ProgressoExportacao.executar({
                titulo: $el.attr('data-titulo') || 'Exportação',
                arquivo: $el.attr('data-arquivo') || 'exportacao.xlsx',
                tipo: $el.attr('data-tipo') || 'excel',
                method: ($el.attr('data-method') || 'GET').toUpperCase(),
                url: url,
                estimado: Number($el.attr('data-estimado')) || 8
            });
        });
    });
})(window, window.jQuery);
</script>
