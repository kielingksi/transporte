<script>
    (function () {
        function campo(id) {
            return document.getElementById(id);
        }

        function digitos(valor) {
            return String(valor || '').replace(/\D/g, '');
        }

        function mascaraCep(valor) {
            var numero = digitos(valor).slice(0, 8);
            return numero.length > 5 ? numero.slice(0, 5) + '-' + numero.slice(5) : numero;
        }

        function mascaraDocumento(valor) {
            var numero = digitos(valor).slice(0, 14);
            if (numero.length <= 11) {
                return numero
                    .replace(/(\d{3})(\d)/, '$1.$2')
                    .replace(/(\d{3})(\d)/, '$1.$2')
                    .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            }
            return numero
                .replace(/^(\d{2})(\d)/, '$1.$2')
                .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
                .replace(/\.(\d{3})(\d)/, '.$1/$2')
                .replace(/(\d{4})(\d)/, '$1-$2');
        }

        function mascaraTelefone(valor) {
            var numero = digitos(valor).slice(0, 11);
            if (numero.length <= 10) {
                return numero.replace(/^(\d{2})(\d)/, '($1) $2').replace(/(\d{4})(\d)/, '$1-$2');
            }
            return numero.replace(/^(\d{2})(\d)/, '($1) $2').replace(/(\d{5})(\d)/, '$1-$2');
        }

        function mascaraDecimal(valor) {
            var digitosValor = String(valor || '').replace(/\D/g, '').replace(/^0+/, '').slice(0, 11);
            if (!digitosValor) return '';
            while (digitosValor.length < 3) digitosValor = '0' + digitosValor;
            var inteiro = digitosValor.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return inteiro + ',' + digitosValor.slice(-2);
        }

        function aplicar(id, mascara) {
            var alvo = campo(id);
            if (!alvo) return;
            alvo.addEventListener('input', function () {
                var posicao = alvo.selectionStart;
                var antes = alvo.value.length;
                alvo.value = mascara(alvo.value);
                var depois = alvo.value.length;
                var novo = Math.max(0, (posicao || 0) + (depois - antes));
                if (alvo.setSelectionRange) alvo.setSelectionRange(novo, novo);
            });
        }

        ['dec-remetente-cep', 'dec-destinatario-cep', 'rec-cep'].forEach(function (id) {
            aplicar(id, mascaraCep);
        });
        ['dec-remetente-documento', 'dec-destinatario-documento', 'rec-documento'].forEach(function (id) {
            aplicar(id, mascaraDocumento);
        });
        ['dec-remetente-telefone', 'dec-destinatario-telefone', 'rec-telefone'].forEach(function (id) {
            aplicar(id, mascaraTelefone);
        });
        ['dec-remetente-uf', 'dec-destinatario-uf', 'rec-uf'].forEach(function (id) {
            var alvo = campo(id);
            if (!alvo) return;
            alvo.addEventListener('input', function () {
                alvo.value = alvo.value.replace(/[^a-zA-Z]/g, '').slice(0, 2).toUpperCase();
            });
        });
        (function () {
            var alvo = campo('rec-valor');
            if (!alvo) return;
            alvo.addEventListener('input', function () {
                var cursor = alvo.selectionStart || 0;
                var noFim = cursor >= alvo.value.length;
                var digitosAntes = alvo.value.slice(0, cursor).replace(/\D/g, '').length;
                var formatado = mascaraDecimal(alvo.value);
                alvo.value = formatado;
                var posicao = formatado.length;
                if (!noFim) {
                    posicao = 0;
                    var vistos = 0;
                    while (posicao < formatado.length && vistos < digitosAntes) {
                        if (/\d/.test(formatado.charAt(posicao))) vistos++;
                        posicao++;
                    }
                }
                if (alvo.setSelectionRange) alvo.setSelectionRange(posicao, posicao);
            });
        })();

        var imprimir = campo('imprimir-carta');
        if (imprimir) {
            imprimir.addEventListener('click', function () {
                document.body.classList.add('imprimindo-carta');
                window.print();
            });
            window.addEventListener('afterprint', function () {
                document.body.classList.remove('imprimindo-carta');
            });
        }

        var limpar = campo('limpar-carta');
        if (limpar) {
            limpar.addEventListener('click', function () {
                var carta = document.querySelector('.painel-documento .carta');
                if (!carta) return;
                carta.querySelectorAll('input').forEach(function (item) {
                    item.value = '';
                });
            });
        }
    })();
</script>
