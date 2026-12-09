<script>
(function(window, $) {
    if (!$) {
        return;
    }

    var estado = {
        timer: null,
        inicio: 0,
        estimado: 20,
        pct: 0,
        status: []
    };

    function formatarDuracao(segundos) {
        segundos = Math.max(0, Math.floor(Number(segundos) || 0));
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

    function statusPorPct(pct) {
        var lista = estado.status || [];
        if (pct < 20) {
            return lista[0] || 'Iniciando...';
        }
        if (pct < 50) {
            return lista[1] || 'Processando registros...';
        }
        if (pct < 80) {
            return lista[2] || 'Atualizando informações...';
        }
        return lista[3] || 'Finalizando...';
    }

    function atualizarUi(pct, decorrido, estimado, status) {
        pct = Math.max(0, Math.min(100, Number(pct) || 0));
        var restantePct = Math.max(0, Math.round(100 - pct));
        var restanteSeg = Math.max(0, estimado - decorrido);
        $('#prog-op-barra').css('width', pct.toFixed(1) + '%').text(Math.round(pct) + '%');
        $('#prog-op-decorrido').text(formatarDuracao(decorrido));
        $('#prog-op-restante-pct').text(restantePct + '%');
        $('#prog-op-restante-tempo').text(formatarDuracao(restanteSeg));
        if (status) {
            $('#prog-op-status').text(status);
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
            var decorrido = (Date.now() - estado.inicio) / 1000;
            var pct = Math.min(95, (decorrido / Math.max(1, estado.estimado)) * 95);
            estado.pct = pct;
            atualizarUi(pct, decorrido, estado.estimado, statusPorPct(pct));
        }, 250);
    }

    function resetarBarra() {
        $('#prog-op-barra').removeClass('bg-danger bg-success').addClass('bg-info');
        atualizarUi(0, 0, estado.estimado, estado.status[0] || 'Calculando tempo estimado...');
    }

    function encerrar(sucesso, mensagem) {
        pararTimer();
        var decorrido = estado.inicio ? (Date.now() - estado.inicio) / 1000 : 0;
        if (sucesso) {
            atualizarUi(100, decorrido, estado.estimado, mensagem || 'Operação concluída.');
            $('#prog-op-barra').removeClass('bg-danger bg-info').addClass('bg-success');
        } else {
            atualizarUi(Math.min(95, estado.pct || 0), decorrido, estado.estimado, mensagem || 'Falha na operação.');
            $('#prog-op-barra').removeClass('bg-success bg-info').addClass('bg-danger');
        }
    }

    window.ProgressoOperacao = {
        executar: function(opcoes) {
            opcoes = opcoes || {};
            estado.estimado = Math.max(8, Number(opcoes.estimado) || 20);
            estado.status = opcoes.status || [
                'Preparando...',
                'Processando registros...',
                'Atualizando informações...',
                'Finalizando...'
            ];

            $('#prog-op-titulo').text(opcoes.titulo || 'Operação em andamento');
            $('#prog-op-icone').attr('class', (opcoes.icone || 'fas fa-cogs') + ' mr-1');
            $('#prog-op-header').attr('class', 'modal-header py-2 ' + (opcoes.headerClass || 'bg-primary text-white'));
            $('#prog-op-nome-label').text((opcoes.nomeLabel || 'Operação') + ':');
            $('#prog-op-nome').text(opcoes.nome || '-');
            $('#prog-op-info-label').text((opcoes.infoLabel || 'Detalhe') + ':');
            $('#prog-op-info').text(opcoes.info || '-');
            $('#prog-op-estimado').text(formatarDuracao(estado.estimado));
            resetarBarra();
            $('#modalProgressoOperacao').modal('show');
            iniciarTimer();

            var ajax = $.extend({
                type: 'POST',
                timeout: 0
            }, opcoes.ajax || {});

            return $.Deferred(function(deferred) {
                if (!ajax.url) {
                    encerrar(false, 'Operação sem destino configurado.');
                    setTimeout(function() {
                        $('#modalProgressoOperacao').modal('hide');
                        deferred.reject({ status: 0, responseJSON: { message: 'Operação sem destino configurado.' } });
                    }, 800);
                    return;
                }
                $.ajax(ajax)
                    .done(function(response) {
                        encerrar(true, opcoes.sucesso || 'Operação concluída.');
                        setTimeout(function() {
                            $('#modalProgressoOperacao').modal('hide');
                            deferred.resolve(response);
                        }, 900);
                    })
                    .fail(function(xhr, status, error) {
                        var mensagem = 'Falha na operação.';
                        if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                            mensagem = xhr.responseJSON.message;
                        } else if (status === 'timeout') {
                            mensagem = 'Tempo esgotado.';
                        } else if (error) {
                            mensagem = String(error);
                        }
                        encerrar(false, mensagem);
                        setTimeout(function() {
                            $('#modalProgressoOperacao').modal('hide');
                            deferred.reject(xhr || { status: 0, statusText: error });
                        }, 800);
                    });
            }).promise();
        }
    };

    $(function() {
        $('#modalProgressoOperacao').on('shown.bs.modal', function() {
            $(this).appendTo(document.body);
        });
    });
})(window, window.jQuery);
</script>
