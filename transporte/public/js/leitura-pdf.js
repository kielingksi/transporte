(function () {
    function indiceDe(data, texto, desde) {
        var alvo = [];
        var i;
        for (i = 0; i < texto.length; i++) {
            alvo.push(texto.charCodeAt(i));
        }
        var limite = data.length - alvo.length;
        for (var p = desde; p <= limite; p++) {
            var ok = true;
            for (var j = 0; j < alvo.length; j++) {
                if (data[p + j] !== alvo[j]) {
                    ok = false;
                    break;
                }
            }
            if (ok) {
                return p;
            }
        }
        return -1;
    }

    function ascii(data, inicio, fim) {
        var s = '';
        var ate = Math.min(data.length, fim);
        for (var i = Math.max(0, inicio); i < ate; i++) {
            s += String.fromCharCode(data[i]);
        }
        return s;
    }

    function inflar(bytes) {
        function tentar(formato) {
            var ds = new DecompressionStream(formato);
            return new Response(new Blob([bytes]).stream().pipeThrough(ds)).arrayBuffer().then(function (buf) {
                return new Uint8Array(buf);
            });
        }
        return tentar('deflate').catch(function () {
            return tentar('deflate-raw');
        });
    }

    function lerLiteral(conteudo, pos) {
        var s = '';
        var j = pos + 1;
        var n = conteudo.length;
        while (j < n) {
            var c = conteudo.charAt(j);
            if (c === '\\') {
                var nx = conteudo.charAt(j + 1);
                if (nx === 'n' || nx === 'r') {
                    s += ' ';
                    j += 2;
                    continue;
                }
                if (nx === 't') {
                    s += ' ';
                    j += 2;
                    continue;
                }
                if (nx === 'b' || nx === 'f') {
                    j += 2;
                    continue;
                }
                if (nx === '(' || nx === ')' || nx === '\\') {
                    s += nx;
                    j += 2;
                    continue;
                }
                if (nx >= '0' && nx <= '7') {
                    var oct = nx;
                    var k = j + 2;
                    var extra = 0;
                    while (extra < 2 && k < n && conteudo.charAt(k) >= '0' && conteudo.charAt(k) <= '7') {
                        oct += conteudo.charAt(k);
                        k++;
                        extra++;
                    }
                    s += String.fromCharCode(parseInt(oct, 8));
                    j = k;
                    continue;
                }
                s += nx;
                j += 2;
                continue;
            }
            if (c === ')') {
                return { texto: s, fim: j + 1 };
            }
            s += c;
            j++;
        }
        return { texto: s, fim: j };
    }

    function lerHex(conteudo, pos) {
        var j = pos + 1;
        var hex = '';
        var n = conteudo.length;
        while (j < n && conteudo.charAt(j) !== '>') {
            var c = conteudo.charAt(j);
            if (c !== ' ' && c !== '\n' && c !== '\r' && c !== '\t') {
                hex += c;
            }
            j++;
        }
        if (hex.length % 2) {
            hex += '0';
        }
        var bytes = [];
        for (var h = 0; h < hex.length; h += 2) {
            var valor = parseInt(hex.substr(h, 2), 16);
            if (!isNaN(valor)) {
                bytes.push(valor);
            }
        }
        var texto = '';
        if (bytes.length >= 2 && bytes[0] === 254 && bytes[1] === 255) {
            for (var u = 2; u + 1 < bytes.length; u += 2) {
                texto += String.fromCharCode((bytes[u] << 8) | bytes[u + 1]);
            }
        } else {
            for (var b = 0; b < bytes.length; b++) {
                texto += String.fromCharCode(bytes[b]);
            }
        }
        return { texto: texto, fim: Math.min(n, j + 1) };
    }

    function lerNumero(conteudo, pos) {
        var j = pos;
        var n = conteudo.length;
        var s = '';
        if (conteudo.charAt(j) === '+' || conteudo.charAt(j) === '-') {
            s += conteudo.charAt(j);
            j++;
        }
        var tem = false;
        while (j < n && /[0-9.]/.test(conteudo.charAt(j))) {
            s += conteudo.charAt(j);
            j++;
            tem = true;
        }
        if (!tem) {
            return null;
        }
        var valor = parseFloat(s);
        if (isNaN(valor)) {
            return null;
        }
        return { valor: valor, fim: j };
    }

    function tokenizar(conteudo) {
        var tokens = [];
        var i = 0;
        var n = conteudo.length;
        while (i < n) {
            var c = conteudo.charAt(i);
            if (c === '%') {
                while (i < n && conteudo.charAt(i) !== '\n') {
                    i++;
                }
                continue;
            }
            if (c === ' ' || c === '\n' || c === '\r' || c === '\t' || c === '\f') {
                i++;
                continue;
            }
            if (c === '(') {
                var lit = lerLiteral(conteudo, i);
                tokens.push({ t: 'str', v: lit.texto });
                i = lit.fim;
                continue;
            }
            if (c === '<' && conteudo.charAt(i + 1) !== '<') {
                var hx = lerHex(conteudo, i);
                tokens.push({ t: 'str', v: hx.texto });
                i = hx.fim;
                continue;
            }
            if (c === '[') {
                tokens.push({ t: '[' });
                i++;
                continue;
            }
            if (c === ']') {
                tokens.push({ t: ']' });
                i++;
                continue;
            }
            if (c === '+' || c === '-' || (c >= '0' && c <= '9') || c === '.') {
                var num = lerNumero(conteudo, i);
                if (num) {
                    tokens.push({ t: 'num', v: num.valor });
                    i = num.fim;
                    continue;
                }
            }
            if (c === '/') {
                var nomeFim = i + 1;
                while (nomeFim < n && !/[\s()<>\[\]\/]/.test(conteudo.charAt(nomeFim))) {
                    nomeFim++;
                }
                tokens.push({ t: 'name', v: conteudo.slice(i, nomeFim) });
                i = nomeFim;
                continue;
            }
            var opFim = i;
            while (opFim < n && !/[\s()<>\[\]\/]/.test(conteudo.charAt(opFim))) {
                opFim++;
            }
            if (opFim === i) {
                i++;
                continue;
            }
            tokens.push({ t: 'op', v: conteudo.slice(i, opFim) });
            i = opFim;
        }
        return tokens;
    }

    function numerosAntes(tokens, indice, quantidade) {
        var saida = [];
        var j = indice - 1;
        while (j >= 0 && saida.length < quantidade) {
            if (tokens[j].t !== 'num') {
                return null;
            }
            saida.push(tokens[j].v);
            j--;
        }
        if (saida.length < quantidade) {
            return null;
        }
        saida.reverse();
        return saida;
    }

    function interpretarConteudo(conteudo) {
        var tokens = tokenizar(conteudo);
        var y = 0;
        var posicaoY = 0;
        var temLinha = false;
        var linha = '';
        var blocos = [];
        var separadores = [];

        function adicionarTexto(texto) {
            texto = String(texto || '').replace(/\s+/g, ' ').trim();
            if (!texto) {
                return;
            }
            if (linha && !/\s$/.test(linha)) {
                linha += ' ';
            }
            linha += texto;
        }

        function moverY(novoY) {
            var gap = Math.abs(novoY - y);
            if (temLinha && gap > 0.8 && linha.trim()) {
                blocos.push(linha.replace(/\s+/g, ' ').trim());
                separadores.push(gap > 16 ? '\n' : ' ');
                linha = '';
            }
            y = novoY;
            temLinha = true;
        }

        for (var i = 0; i < tokens.length; i++) {
            var tok = tokens[i];
            if (tok.t !== 'op') {
                continue;
            }
            if (tok.v === 'BT') {
                posicaoY = 0;
                continue;
            }
            if (tok.v === 'Tm') {
                var matriz = numerosAntes(tokens, i, 6);
                if (matriz) {
                    posicaoY = matriz[5];
                    moverY(posicaoY);
                }
                continue;
            }
            if (tok.v === 'Td' || tok.v === 'TD') {
                var desloca = numerosAntes(tokens, i, 2);
                if (desloca) {
                    posicaoY += desloca[1];
                    moverY(posicaoY);
                }
                continue;
            }
            if (tok.v === 'T*') {
                posicaoY -= 14;
                moverY(posicaoY);
                continue;
            }
            if (tok.v === 'Tj' || tok.v === "'") {
                if (tok.v === "'") {
                    posicaoY -= 14;
                    moverY(posicaoY);
                }
                var anterior = tokens[i - 1];
                if (anterior && anterior.t === 'str') {
                    adicionarTexto(anterior.v);
                }
                continue;
            }
            if (tok.v === '"') {
                posicaoY -= 14;
                moverY(posicaoY);
                var mostrado = tokens[i - 1];
                if (mostrado && mostrado.t === 'str') {
                    adicionarTexto(mostrado.v);
                }
                continue;
            }
            if (tok.v === 'TJ' && tokens[i - 1] && tokens[i - 1].t === ']') {
                var itens = [];
                var cursor = i - 2;
                while (cursor >= 0 && tokens[cursor].t !== '[') {
                    itens.push(tokens[cursor]);
                    cursor--;
                }
                itens.reverse();
                for (var k = 0; k < itens.length; k++) {
                    if (itens[k].t === 'str') {
                        adicionarTexto(itens[k].v);
                    } else if (itens[k].t === 'num' && itens[k].v <= -120) {
                        adicionarTexto(' ');
                    }
                }
            }
        }

        var todos = blocos.slice();
        if (linha.trim()) {
            todos.push(linha.replace(/\s+/g, ' ').trim());
        }
        var saida = '';
        for (var p = 0; p < todos.length; p++) {
            if (p > 0) {
                saida += separadores[p - 1] || ' ';
            }
            saida += todos[p];
        }
        return saida.replace(/[ \t]{2,}/g, ' ').trim();
    }

    function extrairTextoPdf(blob) {
        return blob.arrayBuffer().then(function (buffer) {
            var data = new Uint8Array(buffer);
            var pos = 0;
            var tarefas = [];
            while (pos < data.length) {
                var encontrado = indiceDe(data, '/Length', pos);
                if (encontrado < 0) {
                    break;
                }
                var janela = ascii(data, encontrado, encontrado + 80);
                var medida = /\/Length\s+(\d+)/.exec(janela);
                if (!medida) {
                    pos = encontrado + 7;
                    continue;
                }
                var streamIdx = indiceDe(data, 'stream', encontrado);
                if (streamIdx < 0 || streamIdx > encontrado + 160) {
                    pos = encontrado + 7;
                    continue;
                }
                var dictInicio = Math.max(0, encontrado - 220);
                var dict = ascii(data, dictInicio, streamIdx);
                var inicio = streamIdx + 6;
                if (data[inicio] === 13 && data[inicio + 1] === 10) {
                    inicio += 2;
                } else if (data[inicio] === 10 || data[inicio] === 13) {
                    inicio += 1;
                }
                var tamanho = parseInt(medida[1], 10);
                if (!tamanho || inicio + tamanho > data.length) {
                    pos = encontrado + 7;
                    continue;
                }
                pos = inicio + tamanho;
                if (/\/Image|\/DCTDecode|\/JPXDecode|\/CCITTFaxDecode/.test(dict)) {
                    continue;
                }
                var bruto = data.slice(inicio, inicio + tamanho);
                if (dict.indexOf('FlateDecode') !== -1) {
                    tarefas.push(inflar(bruto).catch(function () {
                        return null;
                    }));
                } else if (dict.indexOf('/Filter') === -1) {
                    tarefas.push(Promise.resolve(bruto));
                }
            }
            return Promise.all(tarefas);
        }).then(function (streams) {
            var pedacos = [];
            (streams || []).forEach(function (bytes) {
                if (!bytes || !bytes.length) {
                    return;
                }
                var conteudo = new TextDecoder('windows-1252').decode(bytes);
                if (conteudo.indexOf('Tj') === -1 && conteudo.indexOf('TJ') === -1) {
                    return;
                }
                var trecho = interpretarConteudo(conteudo);
                if (trecho) {
                    pedacos.push(trecho);
                }
            });
            return pedacos.join('\n').replace(/\n{3,}/g, '\n\n').trim();
        });
    }

    function textoParaFala(texto) {
        var linhas = String(texto || '').split('\n').map(function (linha) {
            return linha.replace(/\s+/g, ' ').trim();
        }).filter(Boolean);
        return linhas.map(function (linha, indice) {
            if (indice === linhas.length - 1 || /[.!?;:]$/.test(linha)) {
                return linha;
            }
            return linha + '.';
        }).join(' ').replace(/\s+/g, ' ').trim();
    }

    function fatiarFala(texto) {
        var restante = textoParaFala(texto);
        var fatias = [];
        while (restante.length > 220) {
            var corte = restante.lastIndexOf(' ', 220);
            if (corte < 80) {
                corte = 220;
            }
            fatias.push(restante.slice(0, corte).trim());
            restante = restante.slice(corte).trim();
        }
        if (restante) {
            fatias.push(restante);
        }
        return fatias;
    }

    function vozPortugues() {
        var vozes = window.speechSynthesis ? window.speechSynthesis.getVoices() : [];
        for (var i = 0; i < vozes.length; i++) {
            if (vozes[i].lang && vozes[i].lang.toLowerCase().indexOf('pt-br') === 0) {
                return vozes[i];
            }
        }
        for (var j = 0; j < vozes.length; j++) {
            if (vozes[j].lang && vozes[j].lang.toLowerCase().indexOf('pt') === 0) {
                return vozes[j];
            }
        }
        return null;
    }

    function montarTela(blob) {
        var url = URL.createObjectURL(blob);
        document.title = 'PDF';
        document.body.innerHTML = '';
        document.body.style.margin = '0';
        document.body.style.background = '#111';
        var barra = document.createElement('div');
        barra.style.cssText = 'display:flex;align-items:center;gap:12px;height:52px;padding:0 14px;background:#143d32;color:#fff;font-family:Segoe UI,Arial,sans-serif;';
        var titulo = document.createElement('strong');
        titulo.textContent = 'PDF';
        titulo.style.fontSize = '15px';
        var status = document.createElement('span');
        status.id = 'status-leitura-pdf';
        status.setAttribute('aria-live', 'polite');
        status.style.cssText = 'flex:1;font-size:13px;opacity:.9;';
        status.textContent = 'Preparando o texto para leitura...';
        var botao = document.createElement('button');
        botao.id = 'btn-ler-pdf';
        botao.type = 'button';
        botao.textContent = 'Ler em voz';
        botao.style.cssText = 'border:0;border-radius:6px;background:#1f8f62;color:#fff;font-weight:700;padding:8px 14px;cursor:pointer;font-size:14px;';
        barra.appendChild(titulo);
        barra.appendChild(status);
        barra.appendChild(botao);
        var quadro = document.createElement('iframe');
        quadro.title = 'Arquivo PDF';
        quadro.src = url;
        quadro.style.cssText = 'display:block;width:100%;height:calc(100vh - 52px);border:0;background:#fff;';
        document.body.appendChild(barra);
        document.body.appendChild(quadro);
        window.addEventListener('pagehide', function () {
            URL.revokeObjectURL(url);
        });
        return { botao: botao, status: status };
    }

    function iniciarLeituraPdf(blob) {
        if (!blob) {
            return;
        }
        var tela = montarTela(blob);
        var botao = tela.botao;
        var status = tela.status;
        var textoPronto = null;
        var falando = false;
        var fila = [];
        var indice = 0;
        var pulso = null;
        var geracao = 0;

        if (!window.speechSynthesis) {
            botao.disabled = true;
            status.textContent = 'Este navegador não oferece leitura em voz.';
            return;
        }

        var preparo = extrairTextoPdf(blob).then(function (texto) {
            textoPronto = texto || '';
            if (!falando) {
                status.textContent = textoPronto
                    ? 'Clique em Ler em voz para ouvir o texto deste PDF.'
                    : 'Não foi possível encontrar texto neste PDF.';
            }
            return textoPronto;
        }).catch(function () {
            textoPronto = '';
            if (!falando) {
                status.textContent = 'Não foi possível ler o texto deste PDF.';
            }
            return '';
        });

        function parar() {
            geracao++;
            falando = false;
            fila = [];
            indice = 0;
            if (pulso) {
                clearInterval(pulso);
                pulso = null;
            }
            window.speechSynthesis.cancel();
            botao.textContent = 'Ler em voz';
            botao.setAttribute('aria-pressed', 'false');
            if (textoPronto) {
                status.textContent = 'Leitura interrompida.';
            }
        }

        function falarProxima(id) {
            if (id !== geracao || indice >= fila.length) {
                if (id === geracao) {
                    falando = false;
                    if (pulso) {
                        clearInterval(pulso);
                        pulso = null;
                    }
                    botao.textContent = 'Ler em voz';
                    botao.setAttribute('aria-pressed', 'false');
                    status.textContent = 'Leitura concluída.';
                }
                return;
            }
            var utterance = new SpeechSynthesisUtterance(fila[indice]);
            utterance.lang = 'pt-BR';
            utterance.rate = 1;
            var voz = vozPortugues();
            if (voz) {
                utterance.voice = voz;
            }
            utterance.onend = function () {
                indice++;
                falarProxima(id);
            };
            utterance.onerror = function () {
                if (id !== geracao) {
                    return;
                }
                parar();
                status.textContent = 'A leitura em voz foi interrompida pelo navegador.';
            };
            window.speechSynthesis.speak(utterance);
        }

        function comecar(texto) {
            var fatias = fatiarFala(texto);
            if (!fatias.length) {
                status.textContent = 'Não foi possível encontrar texto neste PDF.';
                botao.textContent = 'Ler em voz';
                return;
            }
            geracao++;
            var id = geracao;
            falando = true;
            fila = fatias;
            indice = 0;
            botao.textContent = 'Parar leitura';
            botao.setAttribute('aria-pressed', 'true');
            status.textContent = 'Lendo o arquivo...';
            if (pulso) {
                clearInterval(pulso);
            }
            pulso = setInterval(function () {
                if (!window.speechSynthesis.speaking) {
                    return;
                }
                window.speechSynthesis.pause();
                window.speechSynthesis.resume();
            }, 10000);
            falarProxima(id);
        }

        botao.addEventListener('click', function () {
            if (falando) {
                parar();
                return;
            }
            if (textoPronto === null) {
                var aviso = new SpeechSynthesisUtterance('Preparando a leitura.');
                aviso.lang = 'pt-BR';
                window.speechSynthesis.cancel();
                window.speechSynthesis.speak(aviso);
                status.textContent = 'Preparando a leitura...';
                preparo.then(function (texto) {
                    window.speechSynthesis.cancel();
                    comecar(texto);
                });
                return;
            }
            comecar(textoPronto);
        });
    }

    window.iniciarLeituraPdf = iniciarLeituraPdf;
    window.extrairTextoPdf = extrairTextoPdf;
    if (window.__blobPdf) {
        iniciarLeituraPdf(window.__blobPdf);
    }
})();
