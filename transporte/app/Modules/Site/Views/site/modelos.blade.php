<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modelos — KSI Transporte</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700&display=swap">
    <style>
        :root { --navy: #071a4a; --card: #10275f; --orange: #f26522; --muted: #d5e2f7; --line: rgba(255,255,255,.16); }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Source Sans Pro", Arial, sans-serif; background: var(--navy); color: #fff; }
        a { color: inherit; }
        .casca { display: flex; min-height: 100vh; align-items: stretch; }
        .miolo { flex: 1; min-width: 0; }
        .menu-lateral { width: 210px; flex: 0 0 210px; background: #061433; border-right: 3px solid var(--orange); padding: 18px 12px; display: flex; flex-direction: column; gap: 10px; }
        .menu-lateral a { display: block; border-radius: 12px; padding: 12px 14px; text-decoration: none; font-weight: 700; background: transparent; border: 2px solid rgba(255,255,255,.35); }
        .menu-lateral a.ativo { background: var(--orange); border-color: var(--orange); }
        .topo { background: #061433; border-bottom: 3px solid var(--orange); }
        .topo-interno, .bloco { max-width: 1120px; margin: 0 auto; padding: 16px; }
        .topo-interno { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        h1 { margin: 0; font-size: 28px; }
        .btn { border: 0; border-radius: 999px; background: var(--orange); color: #fff; font: inherit; font-weight: 700; padding: 10px 16px; cursor: pointer; }
        .consulta { margin-top: 16px; }
        .abas { display: flex; align-items: flex-end; gap: 6px; margin: 0 0 0 14px; flex-wrap: wrap; }
        .aba { position: relative; top: 1px; border: 1px solid var(--line); border-bottom: 0; border-radius: 12px 12px 0 0; background: #0a1c46; color: var(--muted); font: inherit; font-weight: 700; padding: 10px 22px; cursor: pointer; }
        .aba.ativa { background: var(--card); color: #fff; border-color: var(--orange); border-bottom: 1px solid var(--card); z-index: 1; }
        .consulta .moldura { border: 1px solid var(--orange); border-radius: 0 12px 12px 12px; background: var(--card); padding: 16px; }
        .intro { margin: 0 0 14px; color: #d5e2f7; }
        .painel { display: none; }
        .painel.visivel { display: block; }
        .carta {
            width: min(210mm, 100%);
            background: #ffffff;
            color: #111111;
            font-family: "Times New Roman", Times, serif;
            padding: 14mm 16mm 16mm;
            border: 1px solid #d9d9d9;
        }
        .carta .titulo-declaracao,
        .carta .subtitulo-declaracao,
        .carta p { margin: 0; color: #111111; }
        .carta .titulo-declaracao { display: block; font-size: 18px; font-weight: 700; line-height: 1.3; text-align: center; }
        .carta .subtitulo-declaracao { display: block; margin-top: 2px; font-size: 13px; font-weight: 700; line-height: 1.3; text-align: center; }
        .carta p { margin-top: 10px; font-size: 13px; line-height: 1.35; text-align: justify; }
        .carta table { width: 100%; margin-top: 12px; border-collapse: collapse; }
        .carta th,
        .carta td { border: 1px solid #222222; padding: 4px 6px; vertical-align: middle; font-size: 13px; }
        .carta th { width: 1%; font-weight: 700; text-align: left; white-space: nowrap; }
        .carta td.curto { width: 140px; }
        .carta input { width: 100%; border: 0; border-bottom: 1px solid transparent; background: transparent; color: #111111; font-family: "Times New Roman", Times, serif; font-size: 13px; padding: 1px 2px; }
        .carta input:focus { outline: none; border-bottom-color: #f26522; background: #fff8f4; }
        .carta .fixo { font-weight: 700; }
        .carta .data-declaracao { margin-top: 4em; text-align: left; }
        .carta .data-declaracao input { width: 88px; border-bottom: 1px solid #222222; text-align: center; }
        .carta .data-declaracao input.largo { width: 160px; text-align: left; }
        .carta .assinatura-declaracao { margin-top: 4.1em; width: 240px; border-top: 1px solid #222222; padding-top: 4px; font-size: 12px; font-weight: 700; color: #111111; }
        .acoes-declaracao { width: min(210mm, 100%); margin-top: 14px; display: flex; gap: 10px; flex-wrap: wrap; }
        @media (max-width: 760px) {
            .casca { flex-direction: column; }
            .menu-lateral { width: auto; flex-basis: auto; flex-direction: row; flex-wrap: wrap; border-right: 0; border-bottom: 3px solid var(--orange); }
        }
        @media print {
            body { background: #fff; }
            .menu-lateral, .topo, .abas, .intro, .acoes-declaracao { display: none !important; }
            .consulta .moldura { border: 0; background: transparent; padding: 0; border-radius: 0; }
            .casca, .miolo, .bloco { display: block; min-height: 0; padding: 0; max-width: none; }
            .painel { display: none !important; }
            .painel.visivel { display: block !important; }
            .carta { width: 100%; border: 0; }
            .carta input { border-bottom-color: transparent; background: transparent !important; }
        }
    </style>
</head>
<body>
    <div class="casca">
        @include('site.menu')
        <div class="miolo">
            <header class="topo">
                <div class="topo-interno">
                    <h1>Modelos</h1>
                    <form method="post" action="{{ route('site.acesso.sair') }}">
                        @csrf
                        <button class="btn" type="submit">Sair</button>
                    </form>
                </div>
            </header>
            <main class="bloco">
                <div class="consulta">
                <div class="abas" role="tablist">
                    <button type="button" class="aba ativa" data-aba="declaracao" role="tab" aria-selected="true">Declaração</button>
                    <button type="button" class="aba" data-aba="recibo" role="tab" aria-selected="false">Recibo</button>
                </div>
                <div class="moldura">
                <p class="intro" id="intro">Declaração de natureza e valor de conteúdo. Os campos da carta podem ser editados antes da impressão.</p>
                <section class="painel visivel" id="painel-declaracao">
                <article class="carta" id="carta-declaracao" spellcheck="false">
                    <div class="titulo-declaracao">Declaração de natureza e valor de conteúdo</div>
                    <div class="subtitulo-declaracao">(PARA TRANSPORTE DE ENCOMENDA NÃO COMERCIALIZADA)</div>
                    <p>Declaro, para todos os fins de direito e sob pena de Lei, que o(s) volume(s) abaixo relacionado(s), por mim entregues a KSI Transportes, contém apenas objeto(s) de uso pessoal, não contendo correspondência a constituir monopólio postal a União, nem mercadoria(s) destinada(s) a comercialização sujeita(s) a Tributos Municipais, Estaduais ou Federais, nem drogas ou produtos perigosos relacionados a NORMA BRASILEIRA NBR-7502, cujo teor é de meu conhecimento, ou mesmo a terceiros que sejam obrigados a manipulá-la(s).</p>
                    <p>Responsabilizo-me integralmente por quaisquer ônus ou prejuízos que em seu transporte possam decorrer, inclusive em caso de apreensão ou aplicação de multas.</p>
                    <p>Declaro ainda, estar ciente de que só terei direito a receber o valor por mim declarado.</p>
                    <p>Por ser expressão da verdade, passo e assino abaixo.</p>

                    <table>
                        <tbody>
                            <tr>
                                <th>REMETENTE</th>
                                <td colspan="3"><input type="text" id="dec-remetente-nome" maxlength="120" autocomplete="name"></td>
                            </tr>
                            <tr>
                                <th>ENDEREÇO</th>
                                <td><input type="text" id="dec-remetente-endereco" maxlength="160" autocomplete="street-address"></td>
                                <th>CEP</th>
                                <td class="curto"><input type="text" id="dec-remetente-cep" maxlength="9" inputmode="numeric" autocomplete="postal-code"></td>
                            </tr>
                            <tr>
                                <th>CIDADE</th>
                                <td><input type="text" id="dec-remetente-cidade" maxlength="80" autocomplete="address-level2"></td>
                                <th>UF</th>
                                <td class="curto"><input type="text" id="dec-remetente-uf" maxlength="2" autocomplete="address-level1"></td>
                            </tr>
                            <tr>
                                <th>CNPJ/CPF</th>
                                <td colspan="3"><input type="text" id="dec-remetente-documento" maxlength="18" inputmode="numeric"></td>
                            </tr>
                            <tr>
                                <th>TELEFONE</th>
                                <td colspan="3"><input type="tel" id="dec-remetente-telefone" maxlength="15" inputmode="numeric" autocomplete="tel"></td>
                            </tr>
                        </tbody>
                    </table>

                    <table>
                        <tbody>
                            <tr>
                                <th>DESTINATÁRIO</th>
                                <td colspan="3"><input type="text" id="dec-destinatario-nome" maxlength="120" autocomplete="name"></td>
                            </tr>
                            <tr>
                                <th>ENDEREÇO</th>
                                <td><input type="text" id="dec-destinatario-endereco" maxlength="160" autocomplete="street-address"></td>
                                <th>CEP</th>
                                <td class="curto"><input type="text" id="dec-destinatario-cep" maxlength="9" inputmode="numeric" autocomplete="postal-code"></td>
                            </tr>
                            <tr>
                                <th>CIDADE</th>
                                <td><input type="text" id="dec-destinatario-cidade" maxlength="80" autocomplete="address-level2"></td>
                                <th>UF</th>
                                <td class="curto"><input type="text" id="dec-destinatario-uf" maxlength="2" autocomplete="address-level1"></td>
                            </tr>
                            <tr>
                                <th>CNPJ/CPF</th>
                                <td colspan="3"><input type="text" id="dec-destinatario-documento" maxlength="18" inputmode="numeric"></td>
                            </tr>
                            <tr>
                                <th>TELEFONE</th>
                                <td colspan="3"><input type="tel" id="dec-destinatario-telefone" maxlength="15" inputmode="numeric" autocomplete="tel"></td>
                            </tr>
                        </tbody>
                    </table>

                    <table>
                        <tbody>
                            <tr>
                                <th>QTDE DE VOLUMES</th>
                                <td><input type="text" id="dec-volumes" maxlength="20"></td>
                                <th>PESO</th>
                                <td><input type="text" id="dec-peso" maxlength="20"></td>
                            </tr>
                            <tr>
                                <th>VALOR DECLARADO</th>
                                <td colspan="3"><input type="text" id="dec-valor" maxlength="30"></td>
                            </tr>
                            <tr>
                                <th>TIPO DE MERCADORIA</th>
                                <td colspan="3"><input type="text" id="dec-mercadoria" maxlength="120"></td>
                            </tr>
                            <tr>
                                <th>MEDIDAS</th>
                                <td colspan="3"><input type="text" id="dec-medidas" maxlength="80"></td>
                            </tr>
                            <tr>
                                <th>VALOR DO FRETE</th>
                                <td colspan="3"><input type="text" id="dec-frete" maxlength="30"></td>
                            </tr>
                            <tr>
                                <th>COMBINADO COM</th>
                                <td colspan="3"><input type="text" id="dec-combinado" maxlength="80"></td>
                            </tr>
                        </tbody>
                    </table>

                    <p class="data-declaracao">Porto Alegre, <input type="text" id="dec-dia" maxlength="2" inputmode="numeric" aria-label="Dia"> de <input type="text" id="dec-mes" maxlength="12" aria-label="Mês"> de <input type="text" id="dec-ano" maxlength="4" inputmode="numeric" aria-label="Ano">.</p>
                    <div class="assinatura-declaracao">ASSINATURA REMETENTE</div>
                </article>
                </section>
                <section class="painel" id="painel-recibo">
                <article class="carta" id="carta-recibo" spellcheck="false">
                    <div class="titulo-declaracao">Recibo de pagamento</div>
                    <div class="subtitulo-declaracao">PRESTAÇÃO DE SERVIÇOS DE TERCEIROS</div>
                    <p>Recebi de <strong>KSI Transportes</strong>, inscrita no CNPJ sob o nº <strong>55.123.349/0001-02</strong>, a importância abaixo discriminada, referente à prestação de serviços de terceiros por mim executados. Este recibo é emitido pelo recebedor em favor da KSI Transportes.</p>
                    <table>
                        <tbody>
                            <tr>
                                <th>NÚMERO</th>
                                <td class="curto"><input type="text" id="rec-numero" maxlength="20"></td>
                                <th>VALOR (R$)</th>
                                <td><input type="text" id="rec-valor" maxlength="20" inputmode="numeric"></td>
                            </tr>
                            <tr>
                                <th>VALOR POR EXTENSO</th>
                                <td colspan="3"><input type="text" id="rec-extenso" maxlength="180"></td>
                            </tr>
                            <tr>
                                <th>PAGADOR</th>
                                <td colspan="3"><span class="fixo">KSI Transportes — CNPJ 55.123.349/0001-02</span></td>
                            </tr>
                            <tr>
                                <th>RECEBEDOR</th>
                                <td colspan="3"><input type="text" id="rec-nome" maxlength="120" autocomplete="name"></td>
                            </tr>
                            <tr>
                                <th>CNPJ/CPF</th>
                                <td colspan="3"><input type="text" id="rec-documento" maxlength="18" inputmode="numeric"></td>
                            </tr>
                            <tr>
                                <th>ENDEREÇO</th>
                                <td><input type="text" id="rec-endereco" maxlength="160" autocomplete="street-address"></td>
                                <th>CEP</th>
                                <td class="curto"><input type="text" id="rec-cep" maxlength="9" inputmode="numeric" autocomplete="postal-code"></td>
                            </tr>
                            <tr>
                                <th>CIDADE</th>
                                <td><input type="text" id="rec-cidade" maxlength="80" autocomplete="address-level2"></td>
                                <th>UF</th>
                                <td class="curto"><input type="text" id="rec-uf" maxlength="2" autocomplete="address-level1"></td>
                            </tr>
                            <tr>
                                <th>TELEFONE</th>
                                <td colspan="3"><input type="tel" id="rec-telefone" maxlength="15" inputmode="numeric" autocomplete="tel"></td>
                            </tr>
                            <tr>
                                <th>SERVIÇO PRESTADO</th>
                                <td colspan="3"><input type="text" id="rec-servico" maxlength="180"></td>
                            </tr>
                            <tr>
                                <th>PERÍODO</th>
                                <td colspan="3"><input type="text" id="rec-periodo" maxlength="80" placeholder="De 00/00/0000 a 00/00/0000"></td>
                            </tr>
                            <tr>
                                <th>FORMA DE PAGAMENTO</th>
                                <td colspan="3"><input type="text" id="rec-forma" maxlength="80"></td>
                            </tr>
                        </tbody>
                    </table>
                    <p>Declaro, para os devidos fins, que o valor recebido quita integralmente a prestação de serviços de terceiros descrita neste recibo, nada mais havendo a reclamar da KSI Transportes a esse título.</p>
                    <p class="data-declaracao"><input type="text" class="largo" id="rec-local" maxlength="80" aria-label="Local">, <input type="text" id="rec-dia" maxlength="2" inputmode="numeric" aria-label="Dia"> de <input type="text" id="rec-mes" maxlength="12" aria-label="Mês"> de <input type="text" id="rec-ano" maxlength="4" inputmode="numeric" aria-label="Ano">.</p>
                    <div class="assinatura-declaracao">ASSINATURA DO RECEBEDOR</div>
                </article>
                </section>
                <div class="acoes-declaracao">
                    <button type="button" class="btn" id="imprimir">Imprimir</button>
                    <button type="button" class="btn" id="limpar" style="background:#1d6fe8">Limpar</button>
                </div>
                </div>
                </div>
            </main>
        </div>
    </div>
    <script>
        (function () {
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

            function aplicar(campo, mascara) {
                campo.addEventListener('input', function () {
                    var posicao = campo.selectionStart;
                    var antes = campo.value.length;
                    campo.value = mascara(campo.value);
                    var depois = campo.value.length;
                    var novo = Math.max(0, (posicao || 0) + (depois - antes));
                    if (campo.setSelectionRange) campo.setSelectionRange(novo, novo);
                });
            }

            function mascaraDecimal(valor) {
                var digitosValor = String(valor || '').replace(/\D/g, '').replace(/^0+/, '').slice(0, 11);
                if (!digitosValor) return '';
                while (digitosValor.length < 3) digitosValor = '0' + digitosValor;
                var inteiro = digitosValor.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                return inteiro + ',' + digitosValor.slice(-2);
            }

            ['dec-remetente-cep', 'dec-destinatario-cep', 'rec-cep'].forEach(function (id) {
                aplicar(document.getElementById(id), mascaraCep);
            });
            ['dec-remetente-documento', 'dec-destinatario-documento', 'rec-documento'].forEach(function (id) {
                aplicar(document.getElementById(id), mascaraDocumento);
            });
            ['dec-remetente-telefone', 'dec-destinatario-telefone', 'rec-telefone'].forEach(function (id) {
                aplicar(document.getElementById(id), mascaraTelefone);
            });
            ['dec-remetente-uf', 'dec-destinatario-uf', 'rec-uf'].forEach(function (id) {
                var campo = document.getElementById(id);
                campo.addEventListener('input', function () {
                    campo.value = campo.value.replace(/[^a-zA-Z]/g, '').slice(0, 2).toUpperCase();
                });
            });
            (function (campo) {
                campo.addEventListener('input', function () {
                    var cursor = campo.selectionStart || 0;
                    var noFim = cursor >= campo.value.length;
                    var digitosAntes = campo.value.slice(0, cursor).replace(/\D/g, '').length;
                    var formatado = mascaraDecimal(campo.value);
                    campo.value = formatado;
                    var posicao = formatado.length;
                    if (!noFim) {
                        posicao = 0;
                        var vistos = 0;
                        while (posicao < formatado.length && vistos < digitosAntes) {
                            if (/\d/.test(formatado.charAt(posicao))) vistos++;
                            posicao++;
                        }
                    }
                    if (campo.setSelectionRange) campo.setSelectionRange(posicao, posicao);
                });
            })(document.getElementById('rec-valor'));

            var textos = {
                declaracao: 'Declaração de natureza e valor de conteúdo. Os campos da carta podem ser editados antes da impressão.',
                recibo: 'Recibo emitido pelo recebedor para a KSI Transportes, CNPJ 55.123.349/0001-02, referente ao pagamento de prestação de serviços de terceiros.'
            };
            var intro = document.getElementById('intro');
            document.querySelectorAll('.abas button').forEach(function (botao) {
                botao.addEventListener('click', function () {
                    var alvo = botao.getAttribute('data-aba');
                    document.querySelectorAll('.abas button').forEach(function (item) {
                        var ativa = item === botao;
                        item.classList.toggle('ativa', ativa);
                        item.setAttribute('aria-selected', ativa ? 'true' : 'false');
                    });
                    document.querySelectorAll('.painel').forEach(function (painel) {
                        painel.classList.toggle('visivel', painel.id === 'painel-' + alvo);
                    });
                    intro.textContent = textos[alvo] || '';
                });
            });

            document.getElementById('imprimir').addEventListener('click', function () {
                window.print();
            });

            document.getElementById('limpar').addEventListener('click', function () {
                var painel = document.querySelector('.painel.visivel');
                if (!painel) return;
                painel.querySelectorAll('input').forEach(function (campo) {
                    campo.value = '';
                });
            });
        })();
    </script>
</body>
</html>
