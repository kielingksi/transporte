    var urlImagemMaterialComercialHome = @json(asset('img/material-comercial-coleta.jpg') . '?v=' . filemtime(public_path('img/material-comercial-coleta.jpg')));
    var urlImagemCrachaComercialHome = @json(asset('img/material-comercial-cracha.jpg') . '?v=' . filemtime(public_path('img/material-comercial-cracha.jpg')));
    var urlImagemCartaoComercialHome = @json(asset('img/material-comercial-cartao.jpg') . '?v=' . filemtime(public_path('img/material-comercial-cartao.jpg')));
    var urlImagemCartaoVersoComercialHome = @json(asset('img/material-comercial-cartao-verso.jpg') . '?v=' . (is_file(public_path('img/material-comercial-cartao-verso.jpg')) ? filemtime(public_path('img/material-comercial-cartao-verso.jpg')) : time()));
    var urlImagemUniformeComercialHome = @json(asset('img/material-comercial-uniforme.jpg') . '?v=' . (is_file(public_path('img/material-comercial-uniforme.jpg')) ? filemtime(public_path('img/material-comercial-uniforme.jpg')) : time()));
    var urlImagemUniformeVersoComercialHome = @json(asset('img/material-comercial-uniforme-verso.jpg') . '?v=' . (is_file(public_path('img/material-comercial-uniforme-verso.jpg')) ? filemtime(public_path('img/material-comercial-uniforme-verso.jpg')) : time()));
    var urlImagemUniformeBoneComercialHome = @json(asset('img/material-comercial-uniforme-bone.jpg') . '?v=' . (is_file(public_path('img/material-comercial-uniforme-bone.jpg')) ? filemtime(public_path('img/material-comercial-uniforme-bone.jpg')) : time()));
    var urlImagemCalcaComercialHome = @json(asset('img/material-comercial-calca.jpg') . '?v=' . (is_file(public_path('img/material-comercial-calca.jpg')) ? filemtime(public_path('img/material-comercial-calca.jpg')) : time()));
    var urlImagemVeiculoComercialHome = @json(asset('img/material-comercial-veiculo.jpg') . '?v=' . (is_file(public_path('img/material-comercial-veiculo.jpg')) ? filemtime(public_path('img/material-comercial-veiculo.jpg')) : time()));
    var urlImagemVeiculoLateralComercialHome = @json(asset('img/material-comercial-veiculo-lateral.jpg') . '?v=' . (is_file(public_path('img/material-comercial-veiculo-lateral.jpg')) ? filemtime(public_path('img/material-comercial-veiculo-lateral.jpg')) : time()));
    var urlImagemVeiculoVersoComercialHome = @json(asset('img/material-comercial-veiculo-verso.jpg') . '?v=' . (is_file(public_path('img/material-comercial-veiculo-verso.jpg')) ? filemtime(public_path('img/material-comercial-veiculo-verso.jpg')) : time()));
    var urlImagemJaquetaComercialHome = @json(asset('img/material-comercial-jaqueta.jpg') . '?v=' . (is_file(public_path('img/material-comercial-jaqueta.jpg')) ? filemtime(public_path('img/material-comercial-jaqueta.jpg')) : time()));
    var urlImagemJaquetaVersoComercialHome = @json(asset('img/material-comercial-jaqueta-verso.jpg') . '?v=' . (is_file(public_path('img/material-comercial-jaqueta-verso.jpg')) ? filemtime(public_path('img/material-comercial-jaqueta-verso.jpg')) : time()));
    var urlImagemJalecoComercialHome = @json(asset('img/material-comercial-jaleco.jpg') . '?v=' . (is_file(public_path('img/material-comercial-jaleco.jpg')) ? filemtime(public_path('img/material-comercial-jaleco.jpg')) : time()));
    var urlImagemJalecoVersoComercialHome = @json(asset('img/material-comercial-jaleco-verso.jpg') . '?v=' . (is_file(public_path('img/material-comercial-jaleco-verso.jpg')) ? filemtime(public_path('img/material-comercial-jaleco-verso.jpg')) : time()));
    var urlLogoKsiComercialHome = @json(asset('img/logo-ksi-transportes.png') . '?v=' . filemtime(public_path('img/logo-ksi-transportes.png')));
    var routeBaseRegiaoComercialHome = @json(Route::has('transportadora.comercial.base-regiao') ? route('transportadora.comercial.base-regiao') : '');
    var routePesquisaComercialHome = @json(Route::has('transportadora.comercial.pesquisar') ? route('transportadora.comercial.pesquisar') : '');
    var routeHomeTransportadoraComercial = @json(Route::has('home.transportadora') ? route('home.transportadora') : '');
    var routeSalvarMaterialComercialHome = @json(Route::has('transportadora.comercial.material') ? route('transportadora.comercial.material') : '');
    var routeListarMaterialComercialHome = @json(Route::has('transportadora.comercial.material.listar') ? route('transportadora.comercial.material.listar') : '');
    var routeExcluirMaterialComercialHome = @json(Route::has('transportadora.comercial.material.excluir') ? route('transportadora.comercial.material.excluir') : '');

    function textoComercialHome(valor) {
        return $('<div>').text(valor == null ? '' : valor).html();
    }

    function mostrarPainelComercialHome() {
        $('#painel-historico-home, #painel-cadastro-home, #painel-evolucao-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-gps-home, #painel-rh-home, #painel-manifestar-entrega-home, #painel-material-comercial-home, #painel-declaracao-home').addClass('d-none');
        $('#painel-comercial-home').removeClass('d-none');
        $('#btn-atualizar-cadastro-home, #btn-evolucao-grafica-home, #btn-importar-home, #btn-tratar-telefonia-home, #btn-sistemas-apoio-home, #btn-previsao-custo-home, #btn-gps-home, #btn-rh-home, #btn-manifestar-entrega-home, #btn-comercial-home').addClass('d-none');
        $('#btn-voltar-historico-home')
            .html('<i class="fas fa-history me-1"></i>Home Transportes')
            .attr('title', 'Voltar à home de transportes')
            .removeClass('d-none');
        ilustracaoAcessoRapidoNfe('comercial');
    }

    function abrirBaseRegiaoComercialHome() {
        $('#aviso-comercial-home').addClass('d-none');
        $('#consulta-base-regiao-home').removeClass('d-none');
        $('#btn-base-regiao-comercial').addClass('ativo');
    }

    function limparBaseRegiaoComercialHome() {
        $('#filtro-cidade-base-regiao').val('');
        $('#filtro-bairro-base-regiao').val('');
        $('#filtro-empresa-base-regiao').val('');
        $('#aviso-base-regiao').addClass('d-none').text('');
        $('#tbody-base-regiao-comercial').html('<tr><td colspan="8" class="text-muted">Informe a cidade, o bairro ou a empresa e pesquise.</td></tr>');
    }

    function renderizarBaseRegiaoComercialHome(empresas, mensagem) {
        var linhas = Array.isArray(empresas) ? empresas : [];
        if (mensagem) {
            $('#aviso-base-regiao').removeClass('d-none').text(mensagem);
        } else {
            $('#aviso-base-regiao').addClass('d-none').text('');
        }
        if (!linhas.length) {
            $('#tbody-base-regiao-comercial').html('<tr><td colspan="8" class="text-muted">Nenhuma empresa encontrada na base da região.</td></tr>');
            return;
        }
        var html = '';
        linhas.forEach(function(item) {
            var razao = String(item.razao_social || '');
            var nome = String(item.empresa || '');
            var extra = razao && razao.toLocaleLowerCase('pt-BR') !== nome.toLocaleLowerCase('pt-BR')
                ? '<div class="text-muted">' + textoComercialHome(razao) + '</div>'
                : '';
            var endereco = String(item.endereco || '');
            if (item.cep) {
                endereco = endereco ? (endereco + ' · CEP ' + item.cep) : ('CEP ' + item.cep);
            }
            html += '<tr>' +
                '<td>' + textoComercialHome(nome) + extra + '</td>' +
                '<td style="white-space: nowrap;">' + textoComercialHome(item.base) + '</td>' +
                '<td style="white-space: nowrap;">' + textoComercialHome(item.cnpj) + '</td>' +
                '<td>' + textoComercialHome(item.cidade) + '</td>' +
                '<td>' + textoComercialHome(item.bairro) + '</td>' +
                '<td>' + textoComercialHome(endereco) + '</td>' +
                '<td style="white-space: nowrap;">' + textoComercialHome(item.telefone) + '</td>' +
                '<td>' + textoComercialHome(item.email) + '</td>' +
            '</tr>';
        });
        $('#tbody-base-regiao-comercial').html(html);
    }

    function pesquisarBaseRegiaoComercialHome() {
        if (!routeBaseRegiaoComercialHome) {
            alert('Rota da base da região não encontrada.');
            return;
        }
        var $botao = $('#btn-pesquisar-base-regiao');
        var textoBotao = $botao.html();
        $botao.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Pesquisando...');
        $.ajax({
            url: routeBaseRegiaoComercialHome,
            type: 'GET',
            timeout: 60000,
            data: {
                cidade: $('#filtro-cidade-base-regiao').val(),
                bairro: $.trim($('#filtro-bairro-base-regiao').val()),
                empresa: $.trim($('#filtro-empresa-base-regiao').val())
            },
            success: function(response) {
                renderizarBaseRegiaoComercialHome(response.empresas || [], response.message || '');
            },
            error: function(xhr) {
                var mensagem = 'Não foi possível consultar a base da região.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    mensagem = xhr.responseJSON.message;
                }
                $('#aviso-base-regiao').removeClass('d-none').text(mensagem);
                $('#tbody-base-regiao-comercial').html('<tr><td colspan="8" class="text-muted">' + textoComercialHome(mensagem) + '</td></tr>');
            },
            complete: function() {
                $botao.prop('disabled', false).html(textoBotao);
            }
        });
    }


    $('#btn-base-regiao-comercial').on('click', function() {
        abrirBaseRegiaoComercialHome();
    });

    $('#form-base-regiao-comercial').on('submit', function(evento) {
        evento.preventDefault();
        pesquisarBaseRegiaoComercialHome();
    });

    $('#btn-limpar-base-regiao').on('click', function() {
        limparBaseRegiaoComercialHome();
    });

    $(document).on('click', '.btn-foto-comercial-home', function() {
        var url = $(this).attr('data-foto') || '';
        if (!url) {
            return;
        }
        $('#titulo-foto-comercial-home').text($(this).attr('data-empresa') || 'Foto do local');
        $('#iframe-foto-comercial-home').attr('src', url);
        $('#modal-foto-comercial-home').modal('show');
    });

    $('#modal-foto-comercial-home').on('hidden.bs.modal', function() {
        $('#iframe-foto-comercial-home').attr('src', 'about:blank');
    });

    function prepararAcoesFormularioComercialHome() {
        $('#btn-material-comercial-home, #btn-declaracao-home, #btn-gps-home').addClass('d-none').removeClass('ativo');
        $('#btn-voltar-historico-home')
            .html('<i class="fas fa-handshake me-1"></i>Home Comercial')
            .attr('title', 'Voltar à home comercial')
            .removeClass('d-none');
        if (typeof ilustracaoAcessoRapidoNfe === 'function') {
            ilustracaoAcessoRapidoNfe('');
        }
    }

    function mostrarPainelMaterialComercialHome() {
        $('#painel-historico-home, #painel-cadastro-home, #painel-evolucao-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-gps-home, #painel-rh-home, #painel-manifestar-entrega-home, #painel-comercial-home, #painel-declaracao-home').addClass('d-none');
        $('#painel-material-comercial-home').removeClass('d-none');
        prepararAcoesFormularioComercialHome();
    }

    function mostrarPainelDeclaracaoHome() {
        $('#painel-historico-home, #painel-cadastro-home, #painel-evolucao-home, #painel-importar-home, #painel-tratar-telefonia-home, #painel-sistemas-apoio-home, #painel-previsao-custo-home, #painel-gps-home, #painel-rh-home, #painel-manifestar-entrega-home, #painel-comercial-home, #painel-material-comercial-home').addClass('d-none');
        $('#painel-declaracao-home').removeClass('d-none');
        prepararAcoesFormularioComercialHome();
    }

    function definirDpiJpegMaterialComercial(blob, dpi) {
        return blob.arrayBuffer().then(function(buffer) {
            var bytes = new Uint8Array(buffer);
            if (bytes.length > 20 && bytes[0] === 0xFF && bytes[1] === 0xD8 && bytes[2] === 0xFF && bytes[3] === 0xE0) {
                var marca = String.fromCharCode(bytes[6], bytes[7], bytes[8], bytes[9]);
                if (marca === 'JFIF') {
                    bytes[13] = 1;
                    bytes[14] = (dpi >> 8) & 255;
                    bytes[15] = dpi & 255;
                    bytes[16] = (dpi >> 8) & 255;
                    bytes[17] = dpi & 255;
                }
            }
            return new Blob([bytes], { type: 'image/jpeg' });
        });
    }

    function carregarImagemMaterial(urlImagem) {
        return fetch(urlImagem, {
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function(resposta) {
            if (!resposta.ok) {
                throw new Error('Não foi possível ler a imagem do material comercial.');
            }
            return resposta.blob();
        }).then(function(blob) {
            var url = URL.createObjectURL(blob);
            return new Promise(function(resolve, reject) {
                var imagem = new Image();
                imagem.onload = function() {
                    URL.revokeObjectURL(url);
                    resolve(imagem);
                };
                imagem.onerror = function() {
                    URL.revokeObjectURL(url);
                    reject(new Error('Não foi possível ler a imagem do material comercial.'));
                };
                imagem.src = url;
            });
        });
    }

    function gerarFolhaA4MaterialComercialHome(urlImagem, urlVerso) {
        var frente = carregarImagemMaterial(urlImagem || urlImagemMaterialComercialHome);
        var verso = urlVerso ? carregarImagemMaterial(urlVerso) : Promise.resolve(null);
        return Promise.all([frente, verso]).then(function(imagens) {
            var imagem = imagens[0];
            var imagemVerso = imagens[1];
            var dpi = 200;
            var pxPorMm = dpi / 25.4;
            var largura = Math.round(210 * pxPorMm);
            var altura = Math.round(297 * pxPorMm);
            var margem = Math.round(6 * pxPorMm);
            var vao = Math.round(4 * pxPorMm);
            var celulaL = Math.floor((largura - margem * 2 - vao) / 2);
            var celulaA = Math.floor((altura - margem * 2 - vao) / 2);
            var tela = document.createElement('canvas');
            tela.width = largura;
            tela.height = altura;
            var ctx = tela.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, largura, altura);
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            var desenhar = function(figura, linha, coluna) {
                var escala = Math.min(celulaL / figura.naturalWidth, celulaA / figura.naturalHeight);
                var imgL = Math.round(figura.naturalWidth * escala);
                var imgA = Math.round(figura.naturalHeight * escala);
                var x = margem + coluna * (celulaL + vao) + Math.round((celulaL - imgL) / 2);
                var y = margem + linha * (celulaA + vao) + Math.round((celulaA - imgA) / 2);
                ctx.drawImage(figura, x, y, imgL, imgA);
            };
            var linha;
            var coluna;
            for (linha = 0; linha < 2; linha++) {
                for (coluna = 0; coluna < 2; coluna++) {
                    desenhar((imagemVerso && linha === 1) ? imagemVerso : imagem, linha, coluna);
                }
            }
            return new Promise(function(resolve, reject) {
                tela.toBlob(function(arquivo) {
                    if (!arquivo) {
                        reject(new Error('Não foi possível montar a folha A4.'));
                        return;
                    }
                    definirDpiJpegMaterialComercial(arquivo, dpi).then(resolve, reject);
                }, 'image/jpeg', 0.92);
            });
        });
    }

    function salvarJpgMaterialComercialHome(urlImagem, urlVerso) {
        if (!window.ProgressoExportacao || typeof window.ProgressoExportacao.executar !== 'function') {
            gerarFolhaA4MaterialComercialHome(urlImagem, urlVerso).then(function(blob) {
                var url = URL.createObjectURL(blob);
                var link = document.createElement('a');
                link.href = url;
                link.download = 'material-comercial-4-por-a4.jpg';
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function() {
                    URL.revokeObjectURL(url);
                }, 1000);
            });
            return;
        }
        window.ProgressoExportacao.executar({
            titulo: 'Salvar imagem',
            arquivo: 'material-comercial-4-por-a4.jpg',
            tipo: 'jpg',
            estimado: 4,
            registros: '4',
            gerar: function() {
                return gerarFolhaA4MaterialComercialHome(urlImagem, urlVerso);
            }
        });
    }

    function copiarImagemMaterialComercialHome(url, avisoId, larguraFixa) {
        var aviso = document.getElementById(avisoId);
        var imagem = new Image();
        imagem.onload = function() {
            var largura = imagem.naturalWidth || imagem.width;
            var altura = imagem.naturalHeight || imagem.height;
            var fixa = Number(larguraFixa) || 0;
            if (fixa > 0 && largura > 0) {
                var fator = fixa / largura;
                largura = fixa;
                altura = Math.max(1, Math.round(altura * fator));
            }
            var tela = document.createElement('canvas');
            tela.width = largura;
            tela.height = altura;
            var ctx = tela.getContext('2d');
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            ctx.drawImage(imagem, 0, 0, largura, altura);
            tela.toBlob(function(blob) {
                if (!blob || !navigator.clipboard || !window.ClipboardItem) {
                    if (aviso) {
                        aviso.textContent = 'Não foi possível copiar a imagem.';
                    }
                    return;
                }
                navigator.clipboard.write([
                    new ClipboardItem({ 'image/png': blob })
                ]).then(function() {
                    if (aviso) {
                        aviso.textContent = 'Imagem copiada. Cole com Ctrl+V.';
                    }
                }).catch(function() {
                    if (aviso) {
                        aviso.textContent = 'Não foi possível copiar a imagem.';
                    }
                });
            }, 'image/png');
        };
        imagem.onerror = function() {
            if (aviso) {
                aviso.textContent = 'Não foi possível copiar a imagem.';
            }
        };
        imagem.src = url;
    }

    function canvasLogoAltaResolucao(imagem) {
        var origemL = imagem.naturalWidth || imagem.width || 1;
        var origemA = imagem.naturalHeight || imagem.height || 1;
        var largura = Math.max(origemL, 2048);
        var altura = Math.max(1, Math.round(origemA * (largura / origemL)));
        var tela = document.createElement('canvas');
        tela.width = largura;
        tela.height = altura;
        var ctx = tela.getContext('2d');
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(imagem, 0, 0, largura, altura);
        return tela;
    }

    function carregarLogoParaExportar(urlImagem) {
        return new Promise(function(resolve, reject) {
            var imagem = new Image();
            imagem.onload = function() {
                resolve(imagem);
            };
            imagem.onerror = function() {
                reject(new Error('Não foi possível ler o logo.'));
            };
            imagem.src = urlImagem;
        });
    }

    function salvarJpgLogoComercialHome(urlImagem) {
        var arquivo = 'logo-ksi-transportes.jpg';
        var gerar = function() {
            return carregarLogoParaExportar(urlImagem).then(function(imagem) {
                var tela = canvasLogoAltaResolucao(imagem);
                return new Promise(function(resolve, reject) {
                    tela.toBlob(function(blob) {
                        if (!blob) {
                            reject(new Error('Não foi possível salvar o logo.'));
                            return;
                        }
                        resolve(blob);
                    }, 'image/jpeg', 0.95);
                });
            });
        };
        if (!window.ProgressoExportacao || typeof window.ProgressoExportacao.executar !== 'function') {
            gerar().then(function(blob) {
                var url = URL.createObjectURL(blob);
                var link = document.createElement('a');
                link.href = url;
                link.download = arquivo;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function() {
                    URL.revokeObjectURL(url);
                }, 1000);
            });
            return;
        }
        window.ProgressoExportacao.executar({
            titulo: 'Salvar logo',
            arquivo: arquivo,
            tipo: 'jpg',
            estimado: 1,
            registros: '1',
            gerar: gerar
        });
    }

    function salvarJpgCrachaComercialHome(urlImagem, nomeArquivo) {
        var endereco = urlImagem || urlImagemCrachaComercialHome;
        var arquivo = nomeArquivo || 'material-comercial-cracha.jpg';
        var gerar = function() {
            return fetch(endereco, {
                credentials: 'same-origin',
                cache: 'no-store'
            }).then(function(resposta) {
                if (!resposta.ok) {
                    throw new Error('Não foi possível ler o crachá.');
                }
                return resposta.blob();
            }).then(function(blob) {
                return definirDpiJpegMaterialComercial(blob, 200);
            });
        };
        if (!window.ProgressoExportacao || typeof window.ProgressoExportacao.executar !== 'function') {
            gerar().then(function(blob) {
                var url = URL.createObjectURL(blob);
                var link = document.createElement('a');
                link.href = url;
                link.download = arquivo;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function() {
                    URL.revokeObjectURL(url);
                }, 1000);
            });
            return;
        }
        window.ProgressoExportacao.executar({
            titulo: 'Salvar imagem',
            arquivo: arquivo,
            tipo: 'jpg',
            estimado: 1,
            registros: '1',
            gerar: gerar
        });
    }

    function carregarImagemUrlMaterial(urlImagem) {
        return fetch(urlImagem, {
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function(resposta) {
            if (!resposta.ok) {
                throw new Error('Não foi possível ler a imagem do cartão.');
            }
            return resposta.blob();
        }).then(function(blob) {
            var url = URL.createObjectURL(blob);
            return new Promise(function(resolve, reject) {
                var imagem = new Image();
                imagem.onload = function() {
                    URL.revokeObjectURL(url);
                    resolve(imagem);
                };
                imagem.onerror = function() {
                    URL.revokeObjectURL(url);
                    reject(new Error('Não foi possível ler a imagem do cartão.'));
                };
                imagem.src = url;
            });
        });
    }

    function gerarCartaoFrenteVersoMaterial(urlFrente, urlVerso, urlExtra) {
        var enderecos = [urlFrente, urlVerso];
        if (urlExtra) {
            enderecos.push(urlExtra);
        }
        return Promise.all(enderecos.map(carregarImagemUrlMaterial)).then(function(imagens) {
            var vao = 28;
            var largura = 0;
            var altura = 0;
            var i;
            for (i = 0; i < imagens.length; i++) {
                largura = Math.max(largura, imagens[i].naturalWidth);
                altura += imagens[i].naturalHeight;
            }
            altura += vao * (imagens.length - 1);
            var tela = document.createElement('canvas');
            tela.width = largura;
            tela.height = altura;
            var ctx = tela.getContext('2d');
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, largura, altura);
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            var y = 0;
            for (i = 0; i < imagens.length; i++) {
                ctx.drawImage(imagens[i], Math.round((largura - imagens[i].naturalWidth) / 2), y);
                y += imagens[i].naturalHeight + vao;
            }
            return new Promise(function(resolve, reject) {
                tela.toBlob(function(arquivo) {
                    if (!arquivo) {
                        reject(new Error('Não foi possível montar o cartão.'));
                        return;
                    }
                    definirDpiJpegMaterialComercial(arquivo, 200).then(resolve, reject);
                }, 'image/jpeg', 0.92);
            });
        });
    }

    function salvarJpgCartaoComercialHome(urlFrente, urlVerso, nomeArquivo, urlExtra) {
        var arquivo = nomeArquivo || 'material-comercial-cartao.jpg';
        var gerar = function() {
            return gerarCartaoFrenteVersoMaterial(urlFrente, urlVerso, urlExtra);
        };
        if (!window.ProgressoExportacao || typeof window.ProgressoExportacao.executar !== 'function') {
            gerar().then(function(blob) {
                var url = URL.createObjectURL(blob);
                var link = document.createElement('a');
                link.href = url;
                link.download = arquivo;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(function() {
                    URL.revokeObjectURL(url);
                }, 1000);
            });
            return;
        }
        window.ProgressoExportacao.executar({
            titulo: 'Salvar imagem',
            arquivo: arquivo,
            tipo: 'jpg',
            estimado: 2,
            registros: '2',
            gerar: gerar
        });
    }

    $('#btn-material-comercial-home').on('click', function() {
        mostrarPainelMaterialComercialHome();
    });

    $('#btn-declaracao-home').on('click', function() {
        mostrarPainelDeclaracaoHome();
    });

    $('#btn-imprimir-declaracao-home').on('click', function() {
        window.print();
    });

    var copiasMaterialComercial = {
        folder: [{ id: 'base', url: urlImagemMaterialComercialHome }],
        logo: [{ id: 'base', url: urlLogoKsiComercialHome }],
        cracha: [{ id: 'base', url: urlImagemCrachaComercialHome }],
        cartao: [{ id: 'base', url: urlImagemCartaoComercialHome, verso: urlImagemCartaoVersoComercialHome }],
        uniforme: [{ id: 'base', url: urlImagemUniformeComercialHome, verso: urlImagemUniformeVersoComercialHome }],
        bone: [{ id: 'base', url: urlImagemUniformeBoneComercialHome }],
        calca: [{ id: 'base', url: urlImagemCalcaComercialHome }],
        jaqueta: [{ id: 'base', url: urlImagemJaquetaComercialHome, verso: urlImagemJaquetaVersoComercialHome }],
        jaleco: [{ id: 'base', url: urlImagemJalecoComercialHome, verso: urlImagemJalecoVersoComercialHome }],
        veiculo: [{ id: 'base', url: urlImagemVeiculoComercialHome, verso: urlImagemVeiculoVersoComercialHome, lateral: urlImagemVeiculoLateralComercialHome }]
    };
    var abaMaterialAtiva = 'folder';
    var copiaEditorMaterial = { tipo: 'folder', id: 'base' };

    function lerPendentesMaterial() {
        try {
            var dados = JSON.parse(window.localStorage.getItem('ksiMaterialCopiasPendentes') || '{}');
            return {
                folder: Array.isArray(dados.folder) ? dados.folder : [],
                cracha: Array.isArray(dados.cracha) ? dados.cracha : [],
                cartao: Array.isArray(dados.cartao) ? dados.cartao : [],
                uniforme: Array.isArray(dados.uniforme) ? dados.uniforme : [],
                bone: Array.isArray(dados.bone) ? dados.bone : [],
                calca: Array.isArray(dados.calca) ? dados.calca : [],
                jaqueta: Array.isArray(dados.jaqueta) ? dados.jaqueta : [],
                jaleco: Array.isArray(dados.jaleco) ? dados.jaleco : [],
                veiculo: Array.isArray(dados.veiculo) ? dados.veiculo : []
            };
        } catch (erro) {
            return { folder: [], cracha: [], cartao: [], uniforme: [], bone: [], calca: [], jaqueta: [], jaleco: [], veiculo: [] };
        }
    }

    function gravarPendentesMaterial() {
        var pendentes = { folder: [], cracha: [], cartao: [], uniforme: [], bone: [], calca: [], jaqueta: [], jaleco: [], veiculo: [] };
        ['folder', 'cracha', 'cartao', 'uniforme', 'bone', 'calca', 'jaqueta', 'jaleco', 'veiculo'].forEach(function(tipo) {
            copiasMaterialComercial[tipo].forEach(function(item) {
                if (item.pendente && item.id !== 'base') {
                    pendentes[tipo].push({ id: item.id });
                }
            });
        });
        window.localStorage.setItem('ksiMaterialCopiasPendentes', JSON.stringify(pendentes));
    }

    function escaparHtmlMaterial(valor) {
        return String(valor == null ? '' : valor)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;');
    }

    function tipoMaterialComercial(valor) {
        if (valor === 'logo' || valor === 'cracha' || valor === 'cartao' || valor === 'uniforme' || valor === 'bone' || valor === 'calca' || valor === 'jaqueta' || valor === 'jaleco' || valor === 'veiculo') {
            return valor;
        }
        return 'folder';
    }

    function gradeMaterialId(tipo) {
        if (tipo === 'logo') {
            return 'grade-logo-material';
        }
        if (tipo === 'cracha') {
            return 'grade-cracha-material';
        }
        if (tipo === 'cartao') {
            return 'grade-cartao-material';
        }
        if (tipo === 'veiculo') {
            return 'grade-veiculo-material';
        }
        if (tipo === 'uniforme') {
            return 'grade-uniforme-material';
        }
        return 'grade-folder-material';
    }

    function acoesPecaMaterial(avisoId) {
        return ''
            + '<div class="acoes-material-comercial">'
            + '<button type="button" class="btn btn-sm btn-salvar-jpg-copia"><i class="fas fa-download me-1"></i>Salvar JPG</button>'
            + '<button type="button" class="btn btn-sm btn-editar-copia-material"><i class="fas fa-pen me-1"></i>Editar</button>'
            + '<span class="grupo-excluir-adicionar">'
            + '<button type="button" class="btn btn-sm btn-excluir-copia-material"><i class="fas fa-trash me-1"></i>Excluir</button>'
            + '<button type="button" class="btn btn-sm btn-adicionar-peca-material"><i class="fas fa-plus me-1"></i>Adicionar</button>'
            + '</span>'
            + '<span class="aviso-copia-material" id="' + avisoId + '">Clique na imagem para copiá-la.</span>'
            + '</div>';
    }

    function desenharGradeVeiculo() {
        var grade = document.getElementById('grade-veiculo-material');
        if (!grade) {
            return;
        }
        grade.innerHTML = '';
        (copiasMaterialComercial.veiculo || []).forEach(function(item, indice) {
            var peca = document.createElement('div');
            var avisoId = 'aviso-copia-veiculo-' + item.id;
            var lateral = item.lateral || urlImagemVeiculoLateralComercialHome;
            var verso = item.verso || urlImagemVeiculoVersoComercialHome;
            peca.className = 'peca-material';
            peca.setAttribute('data-tipo', 'veiculo');
            peca.setAttribute('data-id', item.id);
            peca.setAttribute('data-modelo', item.modelo || '');
            peca.innerHTML = ''
                + '<div class="lados-cartao">'
                + '<div><span class="rotulo-lado-cartao">Frente</span>'
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar a frente">'
                + '<img src="' + escaparHtmlMaterial(item.url) + '" alt="Frente da Fiorino ' + (indice + 1) + '">'
                + '</div></div>'
                + '<div><span class="rotulo-lado-cartao">Lateral</span>'
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar a lateral">'
                + '<img src="' + escaparHtmlMaterial(lateral) + '" alt="Lateral da Fiorino ' + (indice + 1) + '">'
                + '</div></div>'
                + '<div><span class="rotulo-lado-cartao">Atrás</span>'
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar a traseira">'
                + '<img src="' + escaparHtmlMaterial(verso) + '" alt="Traseira da Fiorino ' + (indice + 1) + '">'
                + '</div></div>'
                + '</div>'
                + acoesPecaMaterial(avisoId);
            grade.appendChild(peca);
        });
    }

    function desenharGradeUniforme() {
        var grade = document.getElementById('grade-uniforme-material');
        if (!grade) {
            return;
        }
        grade.innerHTML = '';
        (copiasMaterialComercial.uniforme || []).forEach(function(item, indice) {
            var peca = document.createElement('div');
            var avisoId = 'aviso-copia-uniforme-' + item.id;
            var verso = item.verso || urlImagemUniformeVersoComercialHome;
            peca.className = 'peca-material';
            peca.setAttribute('data-tipo', 'uniforme');
            peca.setAttribute('data-id', item.id);
            peca.setAttribute('data-modelo', item.modelo || '');
            peca.innerHTML = ''
                + '<div class="lados-cartao">'
                + '<div><span class="rotulo-lado-cartao">Frente</span>'
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar a frente">'
                + '<img src="' + escaparHtmlMaterial(item.url) + '" alt="Frente da camiseta ' + (indice + 1) + '">'
                + '</div></div>'
                + '<div><span class="rotulo-lado-cartao">Costas</span>'
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar as costas">'
                + '<img src="' + escaparHtmlMaterial(verso) + '" alt="Costas da camiseta ' + (indice + 1) + '">'
                + '</div></div>'
                + '</div>'
                + acoesPecaMaterial(avisoId);
            grade.appendChild(peca);
        });
        (copiasMaterialComercial.jaqueta || []).forEach(function(item, indice) {
            var peca = document.createElement('div');
            var avisoId = 'aviso-copia-jaqueta-' + item.id;
            var verso = item.verso || urlImagemJaquetaVersoComercialHome;
            peca.className = 'peca-material';
            peca.setAttribute('data-tipo', 'jaqueta');
            peca.setAttribute('data-id', item.id);
            peca.setAttribute('data-modelo', item.modelo || '');
            peca.innerHTML = ''
                + '<div class="lados-cartao">'
                + '<div><span class="rotulo-lado-cartao">Frente</span>'
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar a frente">'
                + '<img src="' + escaparHtmlMaterial(item.url) + '" alt="Frente da jaqueta ' + (indice + 1) + '">'
                + '</div></div>'
                + '<div><span class="rotulo-lado-cartao">Costas</span>'
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar as costas">'
                + '<img src="' + escaparHtmlMaterial(verso) + '" alt="Costas da jaqueta ' + (indice + 1) + '">'
                + '</div></div>'
                + '</div>'
                + acoesPecaMaterial(avisoId);
            grade.appendChild(peca);
        });
        (copiasMaterialComercial.jaleco || []).forEach(function(item, indice) {
            var peca = document.createElement('div');
            var avisoId = 'aviso-copia-jaleco-' + item.id;
            var verso = item.verso || urlImagemJalecoVersoComercialHome;
            peca.className = 'peca-material';
            peca.setAttribute('data-tipo', 'jaleco');
            peca.setAttribute('data-id', item.id);
            peca.setAttribute('data-modelo', item.modelo || '');
            peca.innerHTML = ''
                + '<div class="lados-cartao">'
                + '<div><span class="rotulo-lado-cartao">Frente</span>'
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar a frente">'
                + '<img src="' + escaparHtmlMaterial(item.url) + '" alt="Frente do jaleco ' + (indice + 1) + '">'
                + '</div></div>'
                + '<div><span class="rotulo-lado-cartao">Costas</span>'
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar as costas">'
                + '<img src="' + escaparHtmlMaterial(verso) + '" alt="Costas do jaleco ' + (indice + 1) + '">'
                + '</div></div>'
                + '</div>'
                + acoesPecaMaterial(avisoId);
            grade.appendChild(peca);
        });
        (copiasMaterialComercial.calca || []).forEach(function(item, indice) {
            var peca = document.createElement('div');
            var avisoId = 'aviso-copia-calca-' + item.id;
            peca.className = 'peca-material';
            peca.setAttribute('data-tipo', 'calca');
            peca.setAttribute('data-id', item.id);
            peca.setAttribute('data-modelo', item.modelo || '');
            peca.innerHTML = ''
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar a calça">'
                + '<img src="' + escaparHtmlMaterial(item.url) + '" alt="Calça ' + (indice + 1) + '">'
                + '</div>'
                + acoesPecaMaterial(avisoId);
            grade.appendChild(peca);
        });
        (copiasMaterialComercial.bone || []).forEach(function(item, indice) {
            var peca = document.createElement('div');
            var avisoId = 'aviso-copia-bone-' + item.id;
            peca.className = 'peca-material';
            peca.setAttribute('data-tipo', 'bone');
            peca.setAttribute('data-id', item.id);
            peca.setAttribute('data-modelo', item.modelo || '');
            peca.innerHTML = ''
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar o boné">'
                + '<img src="' + escaparHtmlMaterial(item.url) + '" alt="Boné ' + (indice + 1) + '">'
                + '</div>'
                + acoesPecaMaterial(avisoId);
            grade.appendChild(peca);
        });
    }

    function mascaraCelularAssinatura(valor) {
        var digitos = String(valor || '').replace(/\D/g, '').slice(0, 11);
        if (!digitos) {
            return '';
        }
        if (digitos.length <= 2) {
            return '(' + digitos;
        }
        if (digitos.length <= 6) {
            return '(' + digitos.slice(0, 2) + ') ' + digitos.slice(2);
        }
        if (digitos.length <= 10) {
            return '(' + digitos.slice(0, 2) + ') ' + digitos.slice(2, 6) + '-' + digitos.slice(6);
        }
        return '(' + digitos.slice(0, 2) + ') ' + digitos.slice(2, 7) + '-' + digitos.slice(7);
    }

    function dadosAssinaturaEmailPadrao(id) {
        return {
            id: id || 'base',
            nome: 'Nome',
            cargo: 'Cargo',
            celular: '(55) 99692-4678',
            atendimento: ''
        };
    }

    function normalizarAssinaturaEmail(dados, id) {
        dados = dados && typeof dados === 'object' ? dados : {};
        var atendimento = mascaraCelularAssinatura(dados.atendimento);
        if (!atendimento) {
            atendimento = mascaraCelularAssinatura(dados.contato);
        }
        return {
            id: String(dados.id || id || 'base'),
            nome: dados.nome != null ? String(dados.nome) : 'Nome',
            cargo: dados.cargo != null ? String(dados.cargo) : 'Cargo',
            celular: dados.celular != null ? mascaraCelularAssinatura(dados.celular) : '(55) 99692-4678',
            atendimento: atendimento
        };
    }

    function lerAssinaturasEmail() {
        try {
            var lista = JSON.parse(window.localStorage.getItem('ksiAssinaturasEmailV2') || 'null');
            if (Array.isArray(lista) && lista.length) {
                return lista.map(function(item) {
                    return normalizarAssinaturaEmail(item);
                });
            }
        } catch (erro) {}
        var antiga = null;
        try {
            antiga = JSON.parse(window.localStorage.getItem('ksiAssinaturaEmailV1') || 'null');
        } catch (erro) {}
        var inicial = [normalizarAssinaturaEmail(antiga || dadosAssinaturaEmailPadrao(), 'base')];
        window.localStorage.setItem('ksiAssinaturasEmailV2', JSON.stringify(inicial));
        return inicial;
    }

    function gravarAssinaturasEmail() {
        var lista = [];
        document.querySelectorAll('.peca-assinatura-email').forEach(function(peca) {
            lista.push(dadosPecaAssinatura(peca));
        });
        if (lista.length) {
            window.localStorage.setItem('ksiAssinaturasEmailV2', JSON.stringify(lista));
        }
    }

    function dadosPecaAssinatura(peca) {
        return {
            id: peca.getAttribute('data-id') || 'base',
            nome: (peca.querySelector('.ed-assinatura-nome') || {}).value || '',
            cargo: (peca.querySelector('.ed-assinatura-cargo') || {}).value || '',
            celular: (peca.querySelector('.ed-assinatura-celular') || {}).value || '',
            atendimento: (peca.querySelector('.ed-assinatura-atendimento') || {}).value || ''
        };
    }

    function escreverTextoAssinatura(ctx, texto, x, y, maxLargura, fonte, cor) {
        var tamanho = fonte;
        ctx.fillStyle = cor;
        ctx.font = 'bold ' + tamanho + 'px Arial';
        var valor = String(texto || '').trim();
        while (tamanho > 12 && ctx.measureText(valor).width > maxLargura) {
            tamanho -= 1;
            ctx.font = 'bold ' + tamanho + 'px Arial';
        }
        ctx.fillText(valor, x, y);
        return tamanho;
    }

    function escreverLinhaAssinatura(ctx, rotulo, valor, x, y, maxLargura) {
        var coluna = 148;
        ctx.font = 'bold 15px Arial';
        ctx.fillStyle = '#5c6b82';
        ctx.fillText(rotulo, x, y);
        var texto = String(valor || '').trim();
        ctx.fillStyle = texto ? '#0b1f4d' : '#9aa6b8';
        if (!texto) {
            texto = '—';
        }
        var tamanho = 16;
        ctx.font = tamanho + 'px Arial';
        var limite = maxLargura - coluna;
        while (tamanho > 12 && ctx.measureText(texto).width > limite) {
            tamanho -= 1;
            ctx.font = tamanho + 'px Arial';
        }
        ctx.fillText(texto, x + coluna, y);
    }

    var logoAssinaturaEmail = null;

    function garantirLogoAssinatura(pronto) {
        if (logoAssinaturaEmail && logoAssinaturaEmail.width) {
            pronto();
            return;
        }
        logoAssinaturaEmail = new Image();
        logoAssinaturaEmail.onload = pronto;
        logoAssinaturaEmail.onerror = pronto;
        logoAssinaturaEmail.src = urlLogoKsiComercialHome;
    }

    function desenharAssinaturaEmail(peca) {
        var pecas = peca ? [peca] : Array.prototype.slice.call(document.querySelectorAll('.peca-assinatura-email'));
        if (!pecas.length) {
            return;
        }
        garantirLogoAssinatura(function() {
            pecas.forEach(function(item) {
                desenharUmaAssinaturaEmail(item);
            });
        });
    }

    function desenharUmaAssinaturaEmail(peca) {
        var img = peca.querySelector('img');
        if (!img) {
            return;
        }
        var dados = dadosPecaAssinatura(peca);
        var largura = 860;
        var altura = 240;
        var faixaLogo = 280;
        var tela = document.createElement('canvas');
        tela.width = largura;
        tela.height = altura;
        var ctx = tela.getContext('2d');
        var logo = logoAssinaturaEmail;
        var fundoLogo = '#071a4a';
        if (logo && logo.width) {
            try {
                var amostra = document.createElement('canvas');
                amostra.width = logo.width;
                amostra.height = logo.height;
                var actx = amostra.getContext('2d');
                actx.drawImage(logo, 0, 0);
                var pixel = actx.getImageData(2, 2, 1, 1).data;
                if (pixel[3] > 200) {
                    fundoLogo = 'rgb(' + pixel[0] + ',' + pixel[1] + ',' + pixel[2] + ')';
                }
            } catch (erro) {}
        }
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, largura, altura);
        ctx.fillStyle = fundoLogo;
        ctx.fillRect(0, 0, faixaLogo, altura);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(faixaLogo, 0, 8, altura);
        if (logo && logo.width) {
            var maxLarguraLogo = 230;
            var maxAlturaLogo = 150;
            var larguraLogo = maxLarguraLogo;
            var alturaLogo = logo.height * (larguraLogo / logo.width);
            if (alturaLogo > maxAlturaLogo) {
                alturaLogo = maxAlturaLogo;
                larguraLogo = logo.width * (alturaLogo / logo.height);
            }
            ctx.drawImage(logo, (faixaLogo - larguraLogo) / 2, (altura - alturaLogo) / 2, larguraLogo, alturaLogo);
        }
        ctx.textBaseline = 'middle';
        ctx.textAlign = 'left';
        escreverTextoAssinatura(ctx, dados.nome || 'Nome', 316, 52, 510, 28, '#0b1f4d');
        escreverTextoAssinatura(ctx, dados.cargo || 'Cargo', 316, 96, 510, 18, '#f26522');
        escreverLinhaAssinatura(ctx, 'Celular', dados.celular, 316, 156, 520);
        escreverLinhaAssinatura(ctx, 'Atendimento', dados.atendimento, 316, 198, 520);
        img.src = tela.toDataURL('image/png');
    }

    function anexarAssinaturaEmail(grade) {
        var lista = lerAssinaturasEmail();
        var podeExcluir = lista.length > 1;
        lista.forEach(function(dados, indice) {
            var peca = document.createElement('div');
            var avisoId = 'aviso-copia-assinatura-' + dados.id;
            peca.className = 'peca-material peca-assinatura-email';
            peca.setAttribute('data-tipo', 'assinatura');
            peca.setAttribute('data-id', dados.id);
            peca.innerHTML = ''
                + '<span class="rotulo-lado-cartao">Assinatura de e-mail ' + (indice + 1) + '</span>'
                + '<div class="moldura-material-comercial moldura-assinatura-email imagem-copia-material" title="Clique para copiar a assinatura e colar no e-mail">'
                + '<img alt="Assinatura de e-mail da KSI Transportes">'
                + '</div>'
                + '<form class="campos-assinatura-email" autocomplete="off">'
                + '<div><label>Nome</label>'
                + '<input type="text" class="form-control ed-assinatura-nome" maxlength="60" value="' + escaparHtmlMaterial(dados.nome) + '"></div>'
                + '<div><label>Cargo</label>'
                + '<input type="text" class="form-control ed-assinatura-cargo" maxlength="40" value="' + escaparHtmlMaterial(dados.cargo) + '"></div>'
                + '<div><label>Celular</label>'
                + '<input type="tel" class="form-control ed-assinatura-celular" maxlength="16" inputmode="numeric" placeholder="(00) 00000-0000" value="' + escaparHtmlMaterial(dados.celular) + '"></div>'
                + '<div><label>Atendimento</label>'
                + '<input type="tel" class="form-control ed-assinatura-atendimento" maxlength="16" inputmode="numeric" placeholder="(00) 00000-0000" value="' + escaparHtmlMaterial(dados.atendimento) + '"></div>'
                + '</form>'
                + '<div class="acoes-material-comercial">'
                + '<button type="button" class="btn btn-sm btn-nova-assinatura-email"><i class="fas fa-plus me-1"></i>Nova assinatura</button>'
                + (podeExcluir ? '<button type="button" class="btn btn-sm btn-excluir-assinatura-email"><i class="fas fa-trash me-1"></i>Excluir</button>' : '')
                + '<span class="aviso-copia-material" id="' + avisoId + '">Clique na imagem para copiar e colar no e-mail.</span>'
                + '</div>';
            grade.appendChild(peca);
        });
        desenharAssinaturaEmail();
    }

    function desenharGradeMaterial(tipo) {
        if (tipo === 'veiculo') {
            desenharGradeVeiculo();
            return;
        }
        if (tipo === 'uniforme' || tipo === 'bone' || tipo === 'calca' || tipo === 'jaqueta' || tipo === 'jaleco') {
            desenharGradeUniforme();
            return;
        }
        var grade = document.getElementById(gradeMaterialId(tipo));
        if (!grade) {
            return;
        }
        var titulo = tipo === 'logo' ? 'Logo' : (tipo === 'cracha' ? 'Crachá' : (tipo === 'cartao' ? 'Cartão' : (tipo === 'uniforme' ? 'Uniforme' : 'Folder')));
        grade.innerHTML = '';
        copiasMaterialComercial[tipo].forEach(function(item, indice) {
            var peca = document.createElement('div');
            peca.className = 'peca-material';
            peca.setAttribute('data-tipo', tipo);
            peca.setAttribute('data-id', item.id);
            peca.setAttribute('data-modelo', item.modelo || '');
            var avisoId = 'aviso-copia-' + tipo + '-' + item.id;
            if (tipo === 'cartao') {
                var verso = item.verso || urlImagemCartaoVersoComercialHome;
                peca.innerHTML = ''
                    + '<div class="lados-cartao">'
                    + '<div><span class="rotulo-lado-cartao">Frente</span>'
                    + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar a frente">'
                    + '<img src="' + escaparHtmlMaterial(item.url) + '" alt="Frente do cartão ' + (indice + 1) + '">'
                    + '</div></div>'
                    + '<div><span class="rotulo-lado-cartao">Verso</span>'
                    + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar o verso">'
                    + '<img src="' + escaparHtmlMaterial(verso) + '" alt="Verso do cartão ' + (indice + 1) + '">'
                    + '</div></div>'
                    + '</div>'
                    + acoesPecaMaterial(avisoId);
            } else if (tipo === 'logo') {
                peca.innerHTML = ''
                    + '<span class="rotulo-lado-cartao">Logo</span>'
                    + '<div class="moldura-material-comercial moldura-logo-material imagem-envio-whats imagem-copia-material" title="Clique para copiar o logo">'
                    + '<img src="' + escaparHtmlMaterial(item.url) + '" alt="Logo KSI Transportes">'
                    + '</div>'
                    + '<div class="acoes-material-comercial">'
                    + '<button type="button" class="btn btn-sm btn-salvar-jpg-copia"><i class="fas fa-download me-1"></i>Salvar JPG</button>'
                    + '<span class="aviso-copia-material" id="' + avisoId + '">Clique na imagem para copiá-la.</span>'
                    + '</div>';
            } else {
            peca.innerHTML = ''
                + '<div class="moldura-material-comercial imagem-envio-whats imagem-copia-material" title="Clique para copiar">'
                + '<img src="' + escaparHtmlMaterial(item.url) + '" alt="' + escaparHtmlMaterial(titulo + ' ' + (indice + 1)) + '">'
                + '</div>'
                + acoesPecaMaterial(avisoId);
            }
            grade.appendChild(peca);
        });
        if (tipo === 'logo') {
            anexarAssinaturaEmail(grade);
        }
        if (tipo === 'folder') {
            anexarPlacaFachada(grade);
        }
    }

    var nomesFachadaEmpresa = ['TW', 'Rodonaves', 'Centrosul', 'Ouro e Prata', 'Lovato'];
    var logosFachadaEmpresa = [null, null, null, null, null];

    function textosFachadaPadrao() {
        return {
            telefone: mascaraCelularAssinatura('55996687695'),
            horario: 'Segunda a sexta, 8h às 12h e 12h às 18h'
        };
    }

    function lerTextosFachada() {
        var padrao = textosFachadaPadrao();
        try {
            var dados = JSON.parse(window.localStorage.getItem('ksiPlacaFachadaAtendimento') || 'null');
            if (!dados || typeof dados !== 'object') {
                return padrao;
            }
            return {
                telefone: dados.telefone != null ? String(dados.telefone) : padrao.telefone,
                horario: dados.horario != null ? String(dados.horario) : padrao.horario
            };
        } catch (erro) {
            return padrao;
        }
    }

    function textosFachadaAtuais() {
        var telefone = document.getElementById('ed-fachada-telefone');
        var horario = document.getElementById('ed-fachada-horario');
        if (!telefone || !horario) {
            return lerTextosFachada();
        }
        return {
            telefone: telefone.value,
            horario: horario.value
        };
    }

    function gravarTextosFachada(dados) {
        window.localStorage.setItem('ksiPlacaFachadaAtendimento', JSON.stringify(dados));
    }

    function lerLogosFachadaSalvos() {
        try {
            var lista = JSON.parse(window.localStorage.getItem('ksiPlacaFachadaParceiros') || '[]');
            return Array.isArray(lista) ? lista : [];
        } catch (erro) {
            return [];
        }
    }

    function carregarLogosFachada(pronto) {
        var salvos = lerLogosFachadaSalvos();
        var fila = [];
        nomesFachadaEmpresa.forEach(function(_, indice) {
            if (logosFachadaEmpresa[indice] && logosFachadaEmpresa[indice].width) {
                return;
            }
            if (salvos[indice]) {
                fila.push(indice);
            }
        });
        if (!fila.length) {
            pronto();
            return;
        }
        var pendentes = fila.length;
        fila.forEach(function(indice) {
            var imagem = new Image();
            var fim = function() {
                pendentes -= 1;
                if (pendentes === 0) {
                    pronto();
                }
            };
            imagem.onload = function() {
                logosFachadaEmpresa[indice] = imagem;
                fim();
            };
            imagem.onerror = fim;
            imagem.src = salvos[indice];
        });
    }

    function desenharPlacaFachada() {
        var img = document.getElementById('img-placa-fachada');
        if (!img) {
            return;
        }
        garantirLogoAssinatura(function() {
            carregarLogosFachada(function() {
                var alvo = document.getElementById('img-placa-fachada');
                if (!alvo) {
                    return;
                }
                var largura = 1600;
                var altura = 900;
                var faixa = 340;
                var dadosAtendimento = textosFachadaAtuais();
                var tela = document.createElement('canvas');
                tela.width = largura;
                tela.height = altura;
                var ctx = tela.getContext('2d');
                var logo = logoAssinaturaEmail;
                var fundoLogo = '#071a4a';
                if (logo && logo.width) {
                    try {
                        var amostra = document.createElement('canvas');
                        amostra.width = logo.width;
                        amostra.height = logo.height;
                        var actx = amostra.getContext('2d');
                        actx.drawImage(logo, 0, 0);
                        var pixel = actx.getImageData(2, 2, 1, 1).data;
                        if (pixel[3] > 200) {
                            fundoLogo = 'rgb(' + pixel[0] + ',' + pixel[1] + ',' + pixel[2] + ')';
                        }
                    } catch (erro) {}
                }
                ctx.fillStyle = '#f4f7fb';
                ctx.fillRect(0, 0, largura, altura);
                ctx.fillStyle = fundoLogo;
                ctx.fillRect(0, 0, largura, faixa);
                ctx.fillStyle = '#f26522';
                ctx.fillRect(0, faixa, largura, 14);
                if (logo && logo.width) {
                    var maxLarguraLogo = 760;
                    var maxAlturaLogo = 280;
                    var larguraLogo = maxLarguraLogo;
                    var alturaLogo = logo.height * (larguraLogo / logo.width);
                    if (alturaLogo > maxAlturaLogo) {
                        alturaLogo = maxAlturaLogo;
                        larguraLogo = logo.width * (alturaLogo / logo.height);
                    }
                    ctx.drawImage(logo, (largura - larguraLogo) / 2, (faixa - alturaLogo) / 2, larguraLogo, alturaLogo);
                }
                var margem = 36;
                var espaco = 22;
                var quantidade = nomesFachadaEmpresa.length;
                var larguraCaixa = (largura - (margem * 2) - (espaco * (quantidade - 1))) / quantidade;
                var topoCaixa = faixa + 36;
                var alturaCaixa = 250;
                var topoRodape = topoCaixa + alturaCaixa + 28;
                nomesFachadaEmpresa.forEach(function(nome, indice) {
                    var x = margem + (indice * (larguraCaixa + espaco));
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(x, topoCaixa, larguraCaixa, alturaCaixa);
                    ctx.strokeStyle = '#d5deea';
                    ctx.lineWidth = 3;
                    ctx.strokeRect(x, topoCaixa, larguraCaixa, alturaCaixa);
                    var parceiro = logosFachadaEmpresa[indice];
                    if (parceiro && parceiro.width) {
                        var escala = Math.min((larguraCaixa - 28) / parceiro.width, (alturaCaixa - 28) / parceiro.height);
                        var dw = parceiro.width * escala;
                        var dh = parceiro.height * escala;
                        ctx.drawImage(parceiro, x + (larguraCaixa - dw) / 2, topoCaixa + (alturaCaixa - dh) / 2, dw, dh);
                        return;
                    }
                    ctx.fillStyle = '#0b1f4d';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    var tamanho = 28;
                    ctx.font = 'bold ' + tamanho + 'px Arial';
                    while (tamanho > 14 && ctx.measureText(nome).width > larguraCaixa - 24) {
                        tamanho -= 1;
                        ctx.font = 'bold ' + tamanho + 'px Arial';
                    }
                    ctx.fillText(nome, x + (larguraCaixa / 2), topoCaixa + (alturaCaixa / 2));
                });
                ctx.fillStyle = fundoLogo;
                ctx.fillRect(0, topoRodape, largura, altura - topoRodape);
                ctx.fillStyle = '#ffffff';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                var telefone = String(dadosAtendimento.telefone || '').trim();
                var horario = String(dadosAtendimento.horario || '').trim();
                var meio = largura / 2;
                var tamanhoTelefone = 40;
                ctx.font = 'bold ' + tamanhoTelefone + 'px Arial';
                while (tamanhoTelefone > 18 && ctx.measureText(telefone).width > largura - 80) {
                    tamanhoTelefone -= 1;
                    ctx.font = 'bold ' + tamanhoTelefone + 'px Arial';
                }
                ctx.fillText(telefone, meio, topoRodape + 58);
                var tamanhoHorario = 30;
                ctx.font = tamanhoHorario + 'px Arial';
                while (tamanhoHorario > 16 && ctx.measureText(horario).width > largura - 80) {
                    tamanhoHorario -= 1;
                    ctx.font = tamanhoHorario + 'px Arial';
                }
                ctx.fillText(horario, meio, topoRodape + 118);
                ctx.textAlign = 'left';
                ctx.textBaseline = 'alphabetic';
                alvo.src = tela.toDataURL('image/png');
            });
        });
    }

    function anexarPlacaFachada(grade) {
        var peca = document.createElement('div');
        var campos = '';
        nomesFachadaEmpresa.forEach(function(nome, indice) {
            campos += '<div><label>Logo ' + escaparHtmlMaterial(nome) + '</label>'
                + '<input type="file" class="form-control form-control-sm ed-fachada-parceiro" data-indice="' + indice + '" accept="image/*"></div>';
        });
        var textos = lerTextosFachada();
        peca.className = 'peca-material peca-fachada-empresa';
        peca.setAttribute('data-tipo', 'fachada');
        peca.innerHTML = ''
            + '<span class="rotulo-lado-cartao">Placa de fachada</span>'
            + '<div class="moldura-material-comercial imagem-copia-material" title="Clique para copiar a placa de fachada">'
            + '<img id="img-placa-fachada" alt="Placa de fachada da KSI Transportes">'
            + '</div>'
            + '<div class="logos-fachada-empresa">' + campos
            + '<div class="largo"><label for="ed-fachada-telefone">Telefone de atendimento</label>'
            + '<input type="tel" class="form-control form-control-sm ed-fachada-telefone" id="ed-fachada-telefone" maxlength="16" inputmode="numeric" placeholder="(00) 00000-0000" value="' + escaparHtmlMaterial(textos.telefone) + '"></div>'
            + '<div class="largo"><label for="ed-fachada-horario">Horário de atendimento</label>'
            + '<input type="text" class="form-control form-control-sm ed-fachada-horario" id="ed-fachada-horario" maxlength="80" value="' + escaparHtmlMaterial(textos.horario) + '"></div>'
            + '</div>'
            + '<div class="acoes-material-comercial">'
            + '<span class="aviso-copia-material" id="aviso-copia-fachada">Clique na imagem para copiar a placa.</span>'
            + '</div>';
        var primeira = grade.querySelector('.peca-material');
        if (primeira) {
            grade.insertBefore(peca, primeira.nextSibling);
        } else {
            grade.appendChild(peca);
        }
        desenharPlacaFachada();
    }

    function mostrarAbaMaterial(aba) {
        abaMaterialAtiva = tipoMaterialComercial(aba);
        $('.aba-material').removeClass('ativo');
        $('.aba-material[data-aba="' + abaMaterialAtiva + '"]').addClass('ativo');
        $('.painel-aba-material').addClass('d-none');
        $('.painel-aba-material[data-aba="' + abaMaterialAtiva + '"]').removeClass('d-none');
        if (alvoEditorMaterial !== abaMaterialAtiva && !(abaMaterialAtiva === 'uniforme' && (alvoEditorMaterial === 'bone' || alvoEditorMaterial === 'calca' || alvoEditorMaterial === 'jaqueta' || alvoEditorMaterial === 'jaleco'))) {
            $('#editor-material-comercial').addClass('d-none');
        }
    }

    function adicionarCopiaMaterial(tipo) {
        var id = 'c' + Date.now();
        var origem = copiasMaterialComercial[tipo][0];
        var urlPadrao = tipo === 'cracha' ? urlImagemCrachaComercialHome : (tipo === 'cartao' ? urlImagemCartaoComercialHome : (tipo === 'uniforme' ? urlImagemUniformeComercialHome : (tipo === 'bone' ? urlImagemUniformeBoneComercialHome : urlImagemMaterialComercialHome)));
        copiasMaterialComercial[tipo].push({
            id: id,
            url: origem ? origem.url : urlPadrao,
            pendente: true
        });
        gravarPendentesMaterial();
        desenharGradeMaterial(tipo);
    }

    function lerModelosFolder() {
        try {
            var dados = JSON.parse(window.localStorage.getItem('ksiMaterialModelosFolderV2') || '{}');
            return dados && typeof dados === 'object' ? dados : {};
        } catch (erro) {
            return {};
        }
    }

    function gravarModelosFolder() {
        var mapa = {};
        copiasMaterialComercial.folder.forEach(function(item) {
            if (item.modelo) {
                mapa[item.id] = item.modelo;
            }
        });
        window.localStorage.setItem('ksiMaterialModelosFolderV2', JSON.stringify(mapa));
    }

    function copiarMaterialAtual(tipo, idOrigem) {
        var lista = copiasMaterialComercial[tipo] || [];
        var origem = null;
        if (idOrigem) {
            lista.forEach(function(item) {
                if (item.id === idOrigem) {
                    origem = item;
                }
            });
        }
        if (!origem) {
            origem = lista.length ? lista[lista.length - 1] : null;
        }
        var urlPadrao = tipo === 'cartao' ? urlImagemCartaoComercialHome : (tipo === 'uniforme' ? urlImagemUniformeComercialHome : (tipo === 'jaqueta' ? urlImagemJaquetaComercialHome : (tipo === 'jaleco' ? urlImagemJalecoComercialHome : (tipo === 'veiculo' ? urlImagemVeiculoComercialHome : (tipo === 'calca' ? urlImagemCalcaComercialHome : (tipo === 'bone' ? urlImagemUniformeBoneComercialHome : urlImagemMaterialComercialHome))))));
        var versoPadrao = tipo === 'cartao' ? urlImagemCartaoVersoComercialHome : (tipo === 'uniforme' ? urlImagemUniformeVersoComercialHome : (tipo === 'jaqueta' ? urlImagemJaquetaVersoComercialHome : (tipo === 'jaleco' ? urlImagemJalecoVersoComercialHome : (tipo === 'veiculo' ? urlImagemVeiculoVersoComercialHome : ''))));
        copiasMaterialComercial[tipo].push({
            id: 'c' + Date.now(),
            url: origem ? origem.url : urlPadrao,
            verso: (tipo === 'cartao' || tipo === 'uniforme' || tipo === 'jaqueta' || tipo === 'jaleco' || tipo === 'veiculo') ? (origem && origem.verso ? origem.verso : versoPadrao) : '',
            pendente: true,
            modelo: origem && origem.modelo ? origem.modelo : '',
            lateral: origem && origem.lateral ? origem.lateral : (tipo === 'veiculo' ? urlImagemVeiculoLateralComercialHome : '')
        });
        gravarPendentesMaterial();
        if (tipo === 'folder') {
            gravarModelosFolder();
        }
        desenharGradeMaterial(tipo);
    }

    function copiarFolderAtual() {
        copiarMaterialAtual('folder');
    }

    function carregarCopiasMaterialComercial() {
        desenharGradeMaterial('folder');
        desenharGradeMaterial('logo');
        desenharGradeMaterial('cracha');
        desenharGradeMaterial('cartao');
        desenharGradeMaterial('uniforme');
        desenharGradeMaterial('veiculo');
        if (!routeListarMaterialComercialHome) {
            return;
        }
        fetch(routeListarMaterialComercialHome, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(resposta) {
            return resposta.ok ? resposta.json() : null;
        }).then(function(json) {
            if (!json) {
                return;
            }
            var pendentes = lerPendentesMaterial();
            ['folder', 'cracha', 'cartao', 'uniforme', 'bone', 'calca', 'jaqueta', 'jaleco', 'veiculo'].forEach(function(tipo) {
                var lista = Array.isArray(json[tipo]) ? json[tipo] : copiasMaterialComercial[tipo];
                var ids = {};
                lista.forEach(function(item) {
                    ids[item.id] = true;
                });
                (pendentes[tipo] || []).forEach(function(item) {
                    if (item.id && !ids[item.id]) {
                        lista.push({
                            id: item.id,
                            url: lista[0] ? lista[0].url : '',
                            verso: lista[0] && lista[0].verso ? lista[0].verso : '',
                            lateral: lista[0] && lista[0].lateral ? lista[0].lateral : '',
                            bone: lista[0] && lista[0].bone ? lista[0].bone : '',
                            pendente: true
                        });
                    }
                });
                if (tipo === 'folder') {
                    var modelosFolder = lerModelosFolder();
                    lista.forEach(function(item) {
                        if (modelosFolder[item.id]) {
                            item.modelo = modelosFolder[item.id];
                        }
                    });
                }
                copiasMaterialComercial[tipo] = lista;
                if (tipo === 'folder' && lista[0]) {
                    urlImagemMaterialComercialHome = lista[0].url;
                }
                if (tipo === 'cracha' && lista[0]) {
                    urlImagemCrachaComercialHome = lista[0].url;
                }
                if (tipo === 'cartao' && lista[0]) {
                    urlImagemCartaoComercialHome = lista[0].url;
                    if (lista[0].verso) {
                        urlImagemCartaoVersoComercialHome = lista[0].verso;
                    }
                }
                if (tipo === 'uniforme' && lista[0]) {
                    urlImagemUniformeComercialHome = lista[0].url;
                    if (lista[0].verso) {
                        urlImagemUniformeVersoComercialHome = lista[0].verso;
                    }
                }
                if (tipo === 'bone' && lista[0]) {
                    urlImagemUniformeBoneComercialHome = lista[0].url;
                }
                if (tipo === 'calca' && lista[0]) {
                    urlImagemCalcaComercialHome = lista[0].url;
                }
                if (tipo === 'veiculo' && lista[0]) {
                    urlImagemVeiculoComercialHome = lista[0].url;
                    if (lista[0].verso) {
                        urlImagemVeiculoVersoComercialHome = lista[0].verso;
                    }
                    if (lista[0].lateral) {
                        urlImagemVeiculoLateralComercialHome = lista[0].lateral;
                    }
                }
                if (tipo === 'jaqueta' && lista[0]) {
                    urlImagemJaquetaComercialHome = lista[0].url;
                    if (lista[0].verso) {
                        urlImagemJaquetaVersoComercialHome = lista[0].verso;
                    }
                }
                if (tipo === 'jaleco' && lista[0]) {
                    urlImagemJalecoComercialHome = lista[0].url;
                    if (lista[0].verso) {
                        urlImagemJalecoVersoComercialHome = lista[0].verso;
                    }
                }
            });
            desenharGradeMaterial('folder');
            desenharGradeMaterial('logo');
            desenharGradeMaterial('cracha');
            desenharGradeMaterial('cartao');
            desenharGradeMaterial('uniforme');
            desenharGradeMaterial('veiculo');
        }).catch(function() {});
    }

    $('.aba-material').on('click', function() {
        mostrarAbaMaterial($(this).attr('data-aba'));
    });

    $(document).on('click', '.btn-adicionar-peca-material', function() {
        var peca = $(this).closest('.peca-material');
        copiarMaterialAtual(tipoMaterialComercial(peca.attr('data-tipo')), peca.attr('data-id'));
    });

    $(document).on('click', '.imagem-copia-material', function() {
        var peca = $(this).closest('.peca-material');
        var avisoId = peca.find('.aviso-copia-material').attr('id');
        var url = $(this).find('img').attr('src');
        if (peca.attr('data-tipo') === 'logo') {
            var aviso = document.getElementById(avisoId);
            carregarLogoParaExportar(url).then(function(imagem) {
                canvasLogoAltaResolucao(imagem).toBlob(function(blob) {
                    if (!blob || !navigator.clipboard || !window.ClipboardItem) {
                        if (aviso) {
                            aviso.textContent = 'Não foi possível copiar o logo.';
                        }
                        return;
                    }
                    navigator.clipboard.write([
                        new ClipboardItem({ 'image/png': blob })
                    ]).then(function() {
                        if (aviso) {
                            aviso.textContent = 'Logo em alta resolução copiado. Cole com Ctrl+V.';
                        }
                    }).catch(function() {
                        if (aviso) {
                            aviso.textContent = 'Não foi possível copiar o logo.';
                        }
                    });
                }, 'image/png');
            }).catch(function() {
                if (aviso) {
                    aviso.textContent = 'Não foi possível copiar o logo.';
                }
            });
            return;
        }
        copiarImagemMaterialComercialHome(url, avisoId);
    });

    $(document).on('submit', '.campos-assinatura-email', function(evento) {
        evento.preventDefault();
    });

    $(document).on('input', '.campos-assinatura-email input', function() {
        if (this.classList.contains('ed-assinatura-celular') || this.classList.contains('ed-assinatura-atendimento')) {
            var inicio = this.selectionStart;
            var anterior = this.value;
            this.value = mascaraCelularAssinatura(this.value);
            var deslocamento = this.value.length - anterior.length;
            var posicao = Math.max(0, (inicio || 0) + deslocamento);
            if (this.setSelectionRange) {
                this.setSelectionRange(posicao, posicao);
            }
        }
        var peca = this.closest('.peca-assinatura-email');
        gravarAssinaturasEmail();
        desenharAssinaturaEmail(peca);
    });

    $(document).on('click', '.btn-nova-assinatura-email', function() {
        var lista = [];
        document.querySelectorAll('.peca-assinatura-email').forEach(function(peca) {
            lista.push(dadosPecaAssinatura(peca));
        });
        lista.push({
            id: 'a' + Date.now(),
            nome: '',
            cargo: '',
            celular: '',
            atendimento: ''
        });
        window.localStorage.setItem('ksiAssinaturasEmailV2', JSON.stringify(lista));
        desenharGradeMaterial('logo');
    });

    $(document).on('click', '.btn-excluir-assinatura-email', function() {
        var pecas = document.querySelectorAll('.peca-assinatura-email');
        if (pecas.length < 2) {
            return;
        }
        $(this).closest('.peca-assinatura-email').remove();
        gravarAssinaturasEmail();
        desenharGradeMaterial('logo');
    });

    $(document).on('click', '.btn-salvar-jpg-copia', function() {
        var peca = $(this).closest('.peca-material');
        var url = peca.find('img').attr('src');
        var tipoImagem = peca.attr('data-tipo');
        if (tipoImagem === 'logo') {
            salvarJpgLogoComercialHome(url);
            return;
        }
        if (tipoImagem === 'cracha') {
            salvarJpgCrachaComercialHome(url, 'material-comercial-cracha-' + peca.attr('data-id') + '.jpg');
            return;
        }
        if (tipoImagem === 'bone') {
            salvarJpgCrachaComercialHome(url, 'material-comercial-bone-' + peca.attr('data-id') + '.jpg');
            return;
        }
        if (tipoImagem === 'calca') {
            salvarJpgCrachaComercialHome(url, 'material-comercial-calca-' + peca.attr('data-id') + '.jpg');
            return;
        }
        if (tipoImagem === 'veiculo') {
            var imagensVeiculo = peca.find('img');
            salvarJpgCartaoComercialHome(
                imagensVeiculo.eq(0).attr('src'),
                imagensVeiculo.eq(1).attr('src') || urlImagemVeiculoLateralComercialHome,
                'material-comercial-veiculo-' + peca.attr('data-id') + '.jpg',
                imagensVeiculo.eq(2).attr('src') || urlImagemVeiculoVersoComercialHome
            );
            return;
        }
        if (tipoImagem === 'cartao' || tipoImagem === 'uniforme' || tipoImagem === 'jaqueta' || tipoImagem === 'jaleco') {
            var imagensCartao = peca.find('img');
            var prefixoArquivo = tipoImagem === 'jaleco' ? 'material-comercial-jaleco-' : (tipoImagem === 'jaqueta' ? 'material-comercial-jaqueta-' : (tipoImagem === 'uniforme' ? 'material-comercial-uniforme-' : 'material-comercial-cartao-'));
            var versoPadraoSalvar = tipoImagem === 'jaleco' ? urlImagemJalecoVersoComercialHome : (tipoImagem === 'jaqueta' ? urlImagemJaquetaVersoComercialHome : (tipoImagem === 'uniforme' ? urlImagemUniformeVersoComercialHome : urlImagemCartaoVersoComercialHome));
            salvarJpgCartaoComercialHome(
                imagensCartao.eq(0).attr('src'),
                imagensCartao.eq(1).attr('src') || versoPadraoSalvar,
                prefixoArquivo + peca.attr('data-id') + '.jpg'
            );
            return;
        }
        salvarJpgMaterialComercialHome(url);
    });

    $(document).on('click', '.btn-excluir-copia-material', function() {
        var peca = $(this).closest('.peca-material');
        var tipo = tipoMaterialComercial(peca.attr('data-tipo'));
        var id = peca.attr('data-id');
        if (!id) {
            return;
        }
        if (!window.confirm('Deseja mesmo excluir esta imagem?')) {
            return;
        }
        var retirar = function() {
            copiasMaterialComercial[tipo] = copiasMaterialComercial[tipo].filter(function(item) {
                return item.id !== id;
            });
            gravarPendentesMaterial();
            if (copiaEditorMaterial.tipo === tipo && copiaEditorMaterial.id === id) {
                $('#editor-material-comercial').addClass('d-none');
            }
            desenharGradeMaterial(tipo);
        };
        var salva = copiasMaterialComercial[tipo].some(function(item) {
            return item.id === id && !item.pendente;
        });
        if (!salva || !routeExcluirMaterialComercialHome) {
            retirar();
            return;
        }
        var dados = new FormData();
        dados.append('destino', tipo);
        dados.append('copia', id);
        dados.append('_token', $('meta[name="csrf-token"]').attr('content') || '');
        fetch(routeExcluirMaterialComercialHome, {
            method: 'POST',
            body: dados,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(resposta) {
            if (resposta.ok) {
                retirar();
            }
        }).catch(function() {});
    });

    carregarCopiasMaterialComercial();

    var modeloMaterialComercial = 'atual';
    var alvoEditorMaterial = 'folder';
    var fotoEditorMaterial = null;
    var logoEditorMaterial = null;
    var logoPadraoCracha = null;
    var arteAtualMaterial = null;
    var arteCrachaMaterial = null;
    var arteCartaoMaterial = null;
    var arteUniformeMaterial = null;
    var arteJaquetaMaterial = null;
    var arteJalecoMaterial = null;
    var arteBoneMaterial = null;
    var arteCalcaMaterial = null;
    var arteVeiculoMaterial = null;
    var nomesParceirosVeiculo = ['TW', 'Rodonaves', 'Centrosul', 'Ouro e Prata', 'Lovato'];
    var logosParceirosVeiculo = [null, null, null, null, null];

    function valorEditorMaterial(id) {
        return $.trim($('#' + id).val() || '');
    }

    function lerFiguraEditorMaterial(input, aoCarregar) {
        var arquivo = input.files && input.files[0];
        if (!arquivo) {
            aoCarregar(null);
            return;
        }
        var leitor = new FileReader();
        leitor.onload = function() {
            var imagem = new Image();
            imagem.onload = function() {
                aoCarregar(imagem);
            };
            imagem.onerror = function() {
                aoCarregar(null);
            };
            imagem.src = leitor.result;
        };
        leitor.readAsDataURL(arquivo);
    }

    function cobrirFiguraMaterial(ctx, imagem) {
        var escala = Math.max(864 / imagem.width, 1152 / imagem.height);
        var largura = imagem.width * escala;
        var altura = imagem.height * escala;
        ctx.drawImage(imagem, (864 - largura) / 2, (1152 - altura) / 2, largura, altura);
    }

    function escreverLinhasMaterial(ctx, texto, x, y, largura, alturaLinha, maximo) {
        var palavras = String(texto || '').split(/\s+/);
        var linha = '';
        var escritas = 0;
        palavras.forEach(function(palavra) {
            if (escritas >= maximo) {
                return;
            }
            var teste = linha ? linha + ' ' + palavra : palavra;
            if (ctx.measureText(teste).width > largura && linha) {
                ctx.fillText(linha, x, y);
                y += alturaLinha;
                linha = palavra;
                escritas++;
            } else {
                linha = teste;
            }
        });
        if (linha && escritas < maximo) {
            ctx.fillText(linha, x, y);
        }
    }

    function desenharMarcaMaterial(ctx, x, y) {
        if (logoEditorMaterial) {
            ctx.drawImage(logoEditorMaterial, x, y, 180, 70);
            return;
        }
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 42px Arial';
        ctx.fillText('KSI', x, y + 42);
        ctx.font = '16px Arial';
        ctx.fillText('TRANSPORTES', x, y + 64);
    }

    function desenharCotacaoMaterial(ctx, dados) {
        ctx.fillStyle = '#f7f8fb';
        ctx.fillRect(0, 0, 864, 1152);
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(0, 0, 864, 250);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(0, 250, 864, 10);
        desenharMarcaMaterial(ctx, 48, 28);
        if (fotoEditorMaterial) {
            ctx.drawImage(fotoEditorMaterial, 500, 70, 320, 240);
        }
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 40px Arial';
        escreverLinhasMaterial(ctx, dados.titulo, 48, 150, fotoEditorMaterial ? 430 : 760, 46, 2);
        ctx.fillStyle = '#10224f';
        ctx.font = 'bold 34px Arial';
        ctx.fillText(dados.destaque, 48, 330);
        ctx.fillStyle = '#33415c';
        ctx.font = '22px Arial';
        escreverLinhasMaterial(ctx, dados.apoio, 48, 390, 760, 30, 3);
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(48, 500, 768, 70);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 26px Arial';
        ctx.fillText(dados.prazo, 72, 544);
        ctx.fillStyle = '#0b1f4d';
        ctx.font = 'bold 28px Arial';
        ctx.fillText(dados.telefone, 48, 650);
        ctx.font = '22px Arial';
        ctx.fillText(dados.endereco, 48, 690);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(0, 980, 864, 172);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 22px Arial';
        escreverLinhasMaterial(ctx, dados.parceiros, 48, 1048, 768, 32, 3);
    }

    function desenharInstitucionalMaterial(ctx, dados) {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, 864, 1152);
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(0, 0, 864, 280);
        desenharMarcaMaterial(ctx, 48, 24);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 42px Arial';
        escreverLinhasMaterial(ctx, dados.titulo, 48, 160, 760, 48, 2);
        ctx.fillStyle = '#f26522';
        ctx.font = 'bold 28px Arial';
        ctx.fillText(dados.destaque, 48, 340);
        ctx.fillStyle = '#24324d';
        ctx.font = '24px Arial';
        escreverLinhasMaterial(ctx, dados.apoio, 48, 400, 760, 34, 3);
        if (fotoEditorMaterial) {
            ctx.drawImage(fotoEditorMaterial, 48, 500, 768, 280);
        }
        ctx.fillStyle = '#0b1f4d';
        ctx.font = 'bold 26px Arial';
        ctx.fillText(dados.prazo, 48, 840);
        ctx.font = '24px Arial';
        ctx.fillText(dados.telefone, 48, 890);
        ctx.fillText(dados.endereco, 48, 930);
        ctx.fillStyle = '#e8eef8';
        ctx.fillRect(0, 1000, 864, 152);
        ctx.fillStyle = '#0b1f4d';
        ctx.font = 'bold 22px Arial';
        escreverLinhasMaterial(ctx, dados.parceiros, 48, 1060, 768, 32, 3);
    }

    function desenharFotoMaterial(ctx, dados) {
        if (fotoEditorMaterial) {
            cobrirFiguraMaterial(ctx, fotoEditorMaterial);
        } else if (arteAtualMaterial) {
            cobrirFiguraMaterial(ctx, arteAtualMaterial);
        } else {
            ctx.fillStyle = '#0b1f4d';
            ctx.fillRect(0, 0, 864, 1152);
        }
        ctx.fillStyle = 'rgba(7, 18, 48, 0.82)';
        ctx.fillRect(0, 760, 864, 392);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 40px Arial';
        escreverLinhasMaterial(ctx, dados.titulo, 48, 830, 768, 46, 2);
        ctx.fillStyle = '#ffb088';
        ctx.font = 'bold 28px Arial';
        ctx.fillText(dados.destaque, 48, 920);
        ctx.fillStyle = '#ffffff';
        ctx.font = '22px Arial';
        ctx.fillText(dados.telefone, 48, 980);
        ctx.fillText(dados.endereco, 48, 1020);
        ctx.font = 'bold 20px Arial';
        escreverLinhasMaterial(ctx, dados.parceiros, 48, 1080, 768, 28, 2);
    }

    function cobrirFiguraNoCanvas(ctx, imagem, largura, altura) {
        var escala = Math.max(largura / imagem.width, altura / imagem.height);
        var desenhoL = imagem.width * escala;
        var desenhoA = imagem.height * escala;
        ctx.drawImage(imagem, (largura - desenhoL) / 2, (altura - desenhoA) / 2, desenhoL, desenhoA);
    }

    function desenharMarcaCracha(ctx, topo) {
        var logo = logoEditorMaterial || logoPadraoCracha;
        ctx.textAlign = 'center';
        if (logo && logo.width) {
            var largura = 520;
            var altura = logo.height * (largura / logo.width);
            if (altura > 160) {
                altura = 160;
                largura = logo.width * (altura / logo.height);
            }
            ctx.drawImage(logo, (640 - largura) / 2, topo, largura, altura);
            ctx.textAlign = 'left';
            return;
        }
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 72px Arial';
        ctx.fillText('KSI', 320, topo + 78);
        ctx.font = 'bold 22px Arial';
        ctx.fillText('TRANSPORTES', 320, topo + 112);
        ctx.textAlign = 'left';
    }

    function dadosCrachaEditor() {
        return {
            nome: valorEditorMaterial('ed-cracha-nome'),
            cargo: valorEditorMaterial('ed-cracha-cargo'),
            telefone: valorEditorMaterial('ed-telefone'),
            endereco: valorEditorMaterial('ed-endereco')
        };
    }

    function escreverCentralCracha(ctx, texto, y, fonte, maximo) {
        ctx.textAlign = 'center';
        ctx.font = fonte;
        var tamanho = parseInt(fonte, 10) || 28;
        while (tamanho > 16 && ctx.measureText(texto).width > maximo) {
            tamanho -= 2;
            ctx.font = fonte.replace(/\d+px/, tamanho + 'px');
        }
        ctx.fillText(texto, 320, y);
    }

    function desenharFotoFuncionarioCracha(ctx, cx, cy, raio) {
        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, raio, 0, Math.PI * 2);
        ctx.fillStyle = '#d7deea';
        ctx.fill();
        ctx.clip();
        if (fotoEditorMaterial && fotoEditorMaterial.width) {
            var escala = Math.max((raio * 2) / fotoEditorMaterial.width, (raio * 2) / fotoEditorMaterial.height);
            var desenhoL = fotoEditorMaterial.width * escala;
            var desenhoA = fotoEditorMaterial.height * escala;
            ctx.drawImage(fotoEditorMaterial, cx - desenhoL / 2, cy - desenhoA / 2, desenhoL, desenhoA);
        } else {
            ctx.fillStyle = '#0b1f4d';
            ctx.beginPath();
            ctx.arc(cx, cy - raio * 0.22, raio * 0.34, 0, Math.PI * 2);
            ctx.fill();
            ctx.beginPath();
            ctx.ellipse(cx, cy + raio * 0.78, raio * 0.62, raio * 0.5, 0, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.restore();
        ctx.beginPath();
        ctx.arc(cx, cy, raio, 0, Math.PI * 2);
        ctx.strokeStyle = '#f26522';
        ctx.lineWidth = 6;
        ctx.stroke();
    }

    function desenharEnderecoEmpresaCracha(ctx, endereco, y) {
        var texto = endereco || 'Rua Nilo Milano, 122 — Alegrete/RS';
        var partes = texto.split(/\s*[—–]\s*/);
        var rua = partes[0] || texto;
        var cidade = partes.length > 1 ? partes.slice(1).join(' — ') : 'Alegrete/RS';
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'center';
        ctx.font = 'bold 32px Arial';
        ctx.fillText(rua, 320, y);
        ctx.font = 'bold 28px Arial';
        ctx.fillText(cidade, 320, y + 44);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(150, y + 64, 340, 10);
    }

    function desenharCrachaIdentificacao(ctx, dados) {
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(0, 0, 640, 1000);
        desenharMarcaCracha(ctx, 18);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(0, 186, 640, 12);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(36, 220, 568, 450);
        desenharFotoFuncionarioCracha(ctx, 320, 370, 108);
        ctx.fillStyle = '#0b1f4d';
        escreverCentralCracha(ctx, dados.nome || 'Nome do funcionário', 530, 'bold 32px Arial', 500);
        ctx.fillStyle = '#f26522';
        escreverCentralCracha(ctx, dados.cargo || 'Cargo', 582, 'bold 22px Arial', 500);
        desenharEnderecoEmpresaCracha(ctx, dados.endereco, 780);
        ctx.textAlign = 'left';
    }

    function desenharCrachaInstitucional(ctx, dados) {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, 640, 1000);
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(0, 0, 640, 210);
        desenharMarcaCracha(ctx, 16);
        desenharFotoFuncionarioCracha(ctx, 320, 400, 108);
        ctx.fillStyle = '#0b1f4d';
        escreverCentralCracha(ctx, dados.nome || 'Nome do funcionário', 560, 'bold 32px Arial', 520);
        ctx.fillStyle = '#f26522';
        escreverCentralCracha(ctx, dados.cargo || 'Cargo', 612, 'bold 22px Arial', 520);
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(0, 820, 640, 180);
        desenharEnderecoEmpresaCracha(ctx, dados.endereco, 900);
        ctx.textAlign = 'left';
    }

    function desenharCrachaFoto(ctx, dados) {
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(0, 0, 640, 1000);
        desenharMarcaCracha(ctx, 12);
        desenharFotoFuncionarioCracha(ctx, 320, 400, 132);
        ctx.fillStyle = '#ffffff';
        escreverCentralCracha(ctx, dados.nome || 'Nome do funcionário', 600, 'bold 32px Arial', 540);
        ctx.fillStyle = '#f26522';
        escreverCentralCracha(ctx, dados.cargo || 'Cargo', 652, 'bold 22px Arial', 540);
        desenharEnderecoEmpresaCracha(ctx, dados.endereco, 820);
        ctx.textAlign = 'left';
    }

    function desenharEntregaMaterial(ctx, dados) {
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(0, 0, 864, 1152);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(0, 0, 864, 420);
        desenharMarcaMaterial(ctx, 48, 36);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 46px Arial';
        escreverLinhasMaterial(ctx, dados.titulo, 48, 190, 760, 54, 2);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 32px Arial';
        escreverLinhasMaterial(ctx, dados.prazo, 48, 540, 760, 40, 2);
        ctx.font = '24px Arial';
        escreverLinhasMaterial(ctx, dados.apoio, 48, 640, 760, 34, 3);
        ctx.font = 'bold 32px Arial';
        ctx.fillText(dados.telefone, 48, 980);
        ctx.font = '22px Arial';
        ctx.fillText(dados.endereco, 48, 1030);
    }

    function desenharContatoMaterial(ctx, dados) {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, 864, 1152);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(0, 0, 28, 1152);
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(28, 0, 836, 220);
        desenharMarcaMaterial(ctx, 64, 24);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 32px Arial';
        escreverLinhasMaterial(ctx, dados.titulo, 64, 150, 740, 40, 2);
        ctx.fillStyle = '#0b1f4d';
        ctx.font = 'bold 48px Arial';
        ctx.fillText(dados.telefone, 64, 420);
        ctx.fillStyle = '#f26522';
        ctx.font = 'bold 28px Arial';
        ctx.fillText(dados.destaque, 64, 500);
        ctx.fillStyle = '#24324d';
        ctx.font = '26px Arial';
        escreverLinhasMaterial(ctx, dados.endereco, 64, 580, 740, 36, 2);
        ctx.font = '22px Arial';
        escreverLinhasMaterial(ctx, dados.apoio, 64, 700, 740, 32, 4);
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(28, 1000, 836, 152);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 22px Arial';
        escreverLinhasMaterial(ctx, dados.parceiros, 64, 1060, 740, 30, 2);
    }

    function desenharParceirosMaterial(ctx, dados) {
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(0, 0, 864, 1152);
        desenharMarcaMaterial(ctx, 48, 24);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 38px Arial';
        escreverLinhasMaterial(ctx, dados.titulo, 48, 170, 760, 46, 2);
        ctx.fillStyle = '#f26522';
        ctx.font = 'bold 24px Arial';
        ctx.fillText(dados.destaque, 48, 270);
        var nomes = String(dados.parceiros || '').split(/\s*[·•|,]\s*/).filter(function(nome) {
            return nome;
        });
        var topo = 320;
        nomes.slice(0, 5).forEach(function(nome) {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(48, topo, 768, 86);
            ctx.fillStyle = '#0b1f4d';
            ctx.font = 'bold 26px Arial';
            ctx.fillText(nome, 72, topo + 52);
            topo += 102;
        });
        ctx.fillStyle = '#ffffff';
        ctx.font = '22px Arial';
        ctx.fillText(dados.telefone, 48, 1040);
        ctx.fillText(dados.endereco, 48, 1080);
    }

    function desenharBrasilMaterial(ctx, dados) {
        ctx.fillStyle = '#f7f4ef';
        ctx.fillRect(0, 0, 864, 1152);
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(0, 0, 864, 180);
        desenharMarcaMaterial(ctx, 48, 24);
        ctx.fillStyle = '#0b1f4d';
        ctx.font = 'bold 48px Arial';
        escreverLinhasMaterial(ctx, dados.destaque, 48, 320, 760, 58, 3);
        ctx.fillStyle = '#f26522';
        ctx.font = 'bold 32px Arial';
        escreverLinhasMaterial(ctx, dados.titulo, 48, 530, 760, 40, 2);
        ctx.fillStyle = '#24324d';
        ctx.font = '24px Arial';
        escreverLinhasMaterial(ctx, dados.apoio, 48, 650, 760, 34, 3);
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(48, 790, 768, 80);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 26px Arial';
        ctx.fillText(dados.prazo, 72, 838);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(0, 960, 864, 192);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 28px Arial';
        ctx.fillText(dados.telefone, 48, 1040);
        ctx.font = '22px Arial';
        ctx.fillText(dados.endereco, 48, 1090);
    }

    function desenharModeloFolder(ctx, modelo, dados) {
        if (modelo === 'entrega') {
            desenharEntregaMaterial(ctx, dados);
            return;
        }
        if (modelo === 'contato') {
            desenharContatoMaterial(ctx, dados);
            return;
        }
        if (modelo === 'parceiros') {
            desenharParceirosMaterial(ctx, dados);
            return;
        }
        if (modelo === 'brasil') {
            desenharBrasilMaterial(ctx, dados);
            return;
        }
        desenharCotacaoMaterial(ctx, dados);
    }

    var logoFrenteCartaoCache = null;
    var logoFrenteCartaoOrigem = null;

    function obterLogoFrenteCartao(logo) {
        if (!logo || !logo.width) {
            return null;
        }
        if (logoFrenteCartaoCache && logoFrenteCartaoOrigem === logo) {
            return logoFrenteCartaoCache;
        }
        var tmp = document.createElement('canvas');
        tmp.width = logo.width;
        tmp.height = logo.height;
        var tctx = tmp.getContext('2d');
        tctx.drawImage(logo, 0, 0);
        try {
            var img = tctx.getImageData(0, 0, tmp.width, tmp.height);
        } catch (e) {
            return logo;
        }
        var d = img.data;
        var i;
        for (i = 0; i < d.length; i += 4) {
            var r = d[i];
            var g = d[i + 1];
            var b = d[i + 2];
            if (r > 150 && g > 40 && g < 200 && b < 130 && (r - b) > 50 && r >= g) {
                continue;
            }
            var lum = (r * 299 + g * 587 + b * 114) / 1000;
            var t = lum >= 190 ? 1 : (lum <= 80 ? 0 : (lum - 80) / 110);
            d[i] = Math.round(255 + (11 - 255) * t);
            d[i + 1] = Math.round(255 + (31 - 255) * t);
            d[i + 2] = Math.round(255 + (77 - 255) * t);
        }
        tctx.putImageData(img, 0, 0);
        logoFrenteCartaoCache = tmp;
        logoFrenteCartaoOrigem = logo;
        return tmp;
    }

    var logoSobreAzulCache = null;
    var logoSobreAzulOrigem = null;

    function obterLogoSobreAzul(logo) {
        if (!logo || !logo.width) {
            return null;
        }
        if (logoSobreAzulCache && logoSobreAzulOrigem === logo) {
            return logoSobreAzulCache;
        }
        var tmp = document.createElement('canvas');
        tmp.width = logo.width;
        tmp.height = logo.height;
        var tctx = tmp.getContext('2d');
        tctx.drawImage(logo, 0, 0);
        try {
            var img = tctx.getImageData(0, 0, tmp.width, tmp.height);
        } catch (e) {
            return logo;
        }
        var d = img.data;
        var i;
        for (i = 0; i < d.length; i += 4) {
            var r = d[i];
            var g = d[i + 1];
            var b = d[i + 2];
            if (r > 150 && g > 40 && g < 210 && b < 140 && (r - b) > 40 && r >= (g - 10)) {
                d[i + 3] = 255;
                continue;
            }
            var lum = (r * 299 + g * 587 + b * 114) / 1000;
            var azulado = b > (r + 15) && b > g;
            if (lum < 105 || (azulado && lum < 175)) {
                d[i + 3] = 0;
                continue;
            }
            d[i] = 255;
            d[i + 1] = 255;
            d[i + 2] = 255;
            d[i + 3] = lum >= 210 ? 255 : Math.round(((lum - 105) / 105) * 255);
        }
        tctx.putImageData(img, 0, 0);
        logoSobreAzulCache = tmp;
        logoSobreAzulOrigem = logo;
        return tmp;
    }

    function desenharSilhuetaCamiseta(ctx) {
        ctx.fillStyle = '#eef1f6';
        ctx.fillRect(0, 0, 800, 780);
        ctx.fillStyle = 'rgba(11, 31, 77, 0.11)';
        ctx.beginPath();
        ctx.ellipse(400, 742, 190, 12, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#0b1f4d';
        ctx.beginPath();
        ctx.moveTo(330, 108);
        ctx.lineTo(198, 168);
        ctx.lineTo(46, 292);
        ctx.lineTo(128, 418);
        ctx.lineTo(214, 338);
        ctx.lineTo(196, 660);
        ctx.lineTo(270, 688);
        ctx.lineTo(400, 702);
        ctx.lineTo(530, 688);
        ctx.lineTo(604, 660);
        ctx.lineTo(586, 338);
        ctx.lineTo(672, 418);
        ctx.lineTo(754, 292);
        ctx.lineTo(602, 168);
        ctx.lineTo(470, 108);
        ctx.closePath();
        ctx.fill();
        ctx.fillStyle = '#eef1f6';
        ctx.beginPath();
        ctx.ellipse(400, 101, 68, 59, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.strokeStyle = '#e8ecf4';
        ctx.lineWidth = 7;
        ctx.beginPath();
        ctx.ellipse(400, 101, 68, 59, 0, 8 * Math.PI / 180, 172 * Math.PI / 180);
        ctx.stroke();
    }

    function textoCentralUniforme(ctx, texto, y, tamanho, cor, limite) {
        ctx.fillStyle = cor;
        ctx.textAlign = 'center';
        var atual = tamanho;
        ctx.font = 'bold ' + atual + 'px Arial';
        while (atual > 12 && ctx.measureText(texto).width > limite) {
            atual -= 1;
            ctx.font = 'bold ' + atual + 'px Arial';
        }
        ctx.fillText(texto, 400, y);
    }

    function desenharUniformeFrente(ctx) {
        desenharSilhuetaCamiseta(ctx);
        var logo = obterLogoSobreAzul(logoEditorMaterial || logoPadraoCracha);
        if (logo && logo.width) {
            ctx.drawImage(logo, 508, 246, 64, 22);
            return;
        }
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'left';
        ctx.font = 'bold 14px Arial';
        ctx.fillText('KSI', 512, 262);
    }

    function desenharUniformeCostas(ctx, dados) {
        desenharSilhuetaCamiseta(ctx);
        var chamada = (dados.chamada || 'Atendemos todo o Brasil').trim();
        var partes = chamada.split(/\s+/).filter(Boolean);
        var linha1 = (partes[0] || 'Atendemos').toUpperCase();
        var linha2 = partes.length > 1 ? partes.slice(1).join(' ').toUpperCase() : '';
        textoCentralUniforme(ctx, linha1, 248, 26, '#ffffff', 340);
        if (linha2) {
            textoCentralUniforme(ctx, linha2, 278, 20, '#ffffff', 360);
        }
        ctx.fillStyle = '#f26522';
        ctx.fillRect(352, 296, 96, 3);
        textoCentralUniforme(ctx, dados.prazo || 'Prazo de 1 a 8 dias úteis', 322, 15, '#f26522', 380);
        ctx.textAlign = 'left';
    }

    function desenharSilhuetaJaqueta(ctx, frente) {
        ctx.fillStyle = '#eef1f6';
        ctx.fillRect(0, 0, 800, 780);
        ctx.fillStyle = 'rgba(11, 31, 77, 0.11)';
        ctx.beginPath();
        ctx.ellipse(400, 736, 210, 14, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#0b1f4d';
        ctx.beginPath();
        ctx.moveTo(348, 72);
        ctx.lineTo(318, 156);
        ctx.lineTo(176, 186);
        ctx.lineTo(48, 286);
        ctx.lineTo(86, 528);
        ctx.lineTo(168, 512);
        ctx.lineTo(214, 332);
        ctx.lineTo(186, 668);
        ctx.lineTo(270, 700);
        ctx.lineTo(400, 716);
        ctx.lineTo(530, 700);
        ctx.lineTo(614, 668);
        ctx.lineTo(586, 332);
        ctx.lineTo(632, 512);
        ctx.lineTo(714, 528);
        ctx.lineTo(752, 286);
        ctx.lineTo(624, 186);
        ctx.lineTo(482, 156);
        ctx.lineTo(452, 72);
        ctx.closePath();
        ctx.fill();
        ctx.fillStyle = '#eef1f6';
        ctx.beginPath();
        ctx.moveTo(372, 78);
        ctx.quadraticCurveTo(400, 176, 428, 78);
        ctx.closePath();
        ctx.fill();
        if (frente) {
            ctx.strokeStyle = '#d7deea';
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.moveTo(400, 168);
            ctx.lineTo(400, 692);
            ctx.stroke();
            ctx.fillStyle = '#e8ecf4';
            ctx.fillRect(392, 286, 16, 24);
        }
    }

    function desenharJaquetaFrente(ctx) {
        desenharSilhuetaJaqueta(ctx, true);
        var logo = obterLogoSobreAzul(logoEditorMaterial || logoPadraoCracha);
        if (logo && logo.width) {
            ctx.drawImage(logo, 508, 268, 64, 22);
            return;
        }
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'left';
        ctx.font = 'bold 14px Arial';
        ctx.fillText('KSI', 512, 284);
    }

    function desenharJaquetaCostas(ctx, dados) {
        desenharSilhuetaJaqueta(ctx, false);
        var chamada = (dados.chamada || 'Atendemos todo o Brasil').trim();
        var partes = chamada.split(/\s+/).filter(Boolean);
        var linha1 = (partes[0] || 'Atendemos').toUpperCase();
        var linha2 = partes.length > 1 ? partes.slice(1).join(' ').toUpperCase() : '';
        textoCentralUniforme(ctx, linha1, 248, 26, '#ffffff', 340);
        if (linha2) {
            textoCentralUniforme(ctx, linha2, 278, 20, '#ffffff', 360);
        }
        ctx.fillStyle = '#f26522';
        ctx.fillRect(352, 296, 96, 3);
        textoCentralUniforme(ctx, dados.prazo || 'Prazo de 1 a 8 dias úteis', 322, 15, '#f26522', 380);
        ctx.textAlign = 'left';
    }

    function desenharSilhuetaJaleco(ctx, frente) {
        ctx.fillStyle = '#eef1f6';
        ctx.fillRect(0, 0, 800, 780);
        ctx.fillStyle = 'rgba(11, 31, 77, 0.11)';
        ctx.beginPath();
        ctx.ellipse(400, 728, 210, 14, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#2f6cb8';
        ctx.beginPath();
        ctx.ellipse(400, 214, 64, 46, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.beginPath();
        ctx.moveTo(250, 206);
        ctx.bezierCurveTo(188, 236, 142, 286, 156, 332);
        ctx.bezierCurveTo(176, 360, 214, 378, 242, 388);
        ctx.closePath();
        ctx.fill();
        ctx.beginPath();
        ctx.moveTo(550, 206);
        ctx.bezierCurveTo(612, 236, 658, 286, 644, 332);
        ctx.bezierCurveTo(624, 360, 586, 378, 558, 388);
        ctx.closePath();
        ctx.fill();
        ctx.fillStyle = '#0b1f4d';
        ctx.beginPath();
        ctx.moveTo(348, 158);
        ctx.lineTo(262, 176);
        ctx.bezierCurveTo(228, 230, 196, 310, 214, 392);
        ctx.lineTo(204, 630);
        ctx.quadraticCurveTo(400, 692, 596, 630);
        ctx.lineTo(586, 392);
        ctx.bezierCurveTo(604, 310, 572, 230, 538, 176);
        ctx.lineTo(452, 158);
        if (frente) {
            ctx.quadraticCurveTo(400, 248, 348, 158);
        } else {
            ctx.quadraticCurveTo(400, 196, 348, 158);
        }
        ctx.closePath();
        ctx.fill();
        ctx.strokeStyle = 'rgba(214, 224, 240, 0.55)';
        ctx.lineWidth = 3;
        ctx.stroke();
        if (frente) {
            ctx.strokeStyle = '#d7deea';
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.moveTo(400, 236);
            ctx.lineTo(400, 668);
            ctx.stroke();
            ctx.fillStyle = '#e8ecf4';
            ctx.fillRect(392, 318, 16, 26);
        }
    }

    function desenharJalecoFrente(ctx) {
        desenharSilhuetaJaleco(ctx, true);
        var logo = obterLogoSobreAzul(logoEditorMaterial || logoPadraoCracha);
        if (logo && logo.width) {
            ctx.drawImage(logo, 452, 292, 90, 31);
            return;
        }
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'left';
        ctx.font = 'bold 16px Arial';
        ctx.fillText('KSI', 468, 314);
    }

    function desenharJalecoCostas(ctx, dados) {
        desenharSilhuetaJaleco(ctx, false);
        var chamada = (dados.chamada || 'Atendemos todo o Brasil').trim();
        var partes = chamada.split(/\s+/).filter(Boolean);
        var linha1 = (partes[0] || 'Atendemos').toUpperCase();
        var linha2 = partes.length > 1 ? partes.slice(1).join(' ').toUpperCase() : '';
        textoCentralUniforme(ctx, linha1, 348, 34, '#ffffff', 320);
        if (linha2) {
            textoCentralUniforme(ctx, linha2, 390, 28, '#ffffff', 340);
        }
        ctx.fillStyle = '#f26522';
        ctx.fillRect(345, 408, 110, 4);
        textoCentralUniforme(ctx, dados.prazo || 'Prazo de 1 a 8 dias úteis', 436, 16, '#f26522', 340);
        ctx.textAlign = 'left';
    }

    function desenharCalcaUniforme(ctx) {
        ctx.fillStyle = '#eef1f6';
        ctx.fillRect(0, 0, 800, 780);
        ctx.fillStyle = 'rgba(11, 31, 77, 0.11)';
        ctx.beginPath();
        ctx.ellipse(400, 734, 168, 13, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#0b1f4d';
        ctx.beginPath();
        ctx.moveTo(300, 108);
        ctx.quadraticCurveTo(400, 90, 500, 108);
        ctx.lineTo(536, 190);
        ctx.lineTo(524, 704);
        ctx.lineTo(418, 710);
        ctx.lineTo(412, 360);
        ctx.quadraticCurveTo(400, 338, 388, 360);
        ctx.lineTo(382, 710);
        ctx.lineTo(276, 704);
        ctx.lineTo(264, 190);
        ctx.closePath();
        ctx.fill();
        ctx.fillStyle = '#081632';
        ctx.beginPath();
        ctx.moveTo(300, 108);
        ctx.quadraticCurveTo(400, 96, 500, 108);
        ctx.lineTo(494, 138);
        ctx.quadraticCurveTo(400, 126, 306, 138);
        ctx.closePath();
        ctx.fill();
        ctx.strokeStyle = 'rgba(214, 224, 240, 0.55)';
        ctx.lineWidth = 2;
        [330, 365, 400, 435, 470].forEach(function(x) {
            ctx.beginPath();
            ctx.moveTo(x, 98);
            ctx.lineTo(x, 132);
            ctx.stroke();
        });
        ctx.beginPath();
        ctx.moveTo(400, 136);
        ctx.quadraticCurveTo(394, 190, 400, 232);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(328, 150);
        ctx.quadraticCurveTo(356, 206, 322, 250);
        ctx.stroke();
        ctx.beginPath();
        ctx.moveTo(472, 150);
        ctx.quadraticCurveTo(444, 206, 484, 250);
        ctx.stroke();
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(448, 220, 84, 16);
        ctx.strokeRect(448, 220, 84, 16);
        ctx.fillStyle = '#081632';
        ctx.fillRect(454, 236, 76, 108);
        ctx.strokeRect(454, 236, 76, 108);
        ctx.beginPath();
        ctx.moveTo(462, 276);
        ctx.lineTo(522, 276);
        ctx.moveTo(462, 306);
        ctx.lineTo(522, 306);
        ctx.stroke();
        ctx.fillStyle = '#f26522';
        ctx.fillRect(290, 624, 86, 18);
        ctx.fillRect(424, 624, 90, 18);
        var logo = obterLogoSobreAzul(logoEditorMaterial || logoPadraoCracha);
        if (logo && logo.width) {
            ctx.drawImage(logo, 307, 596, 52, 18);
            ctx.drawImage(logo, 443, 596, 52, 18);
            return;
        }
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 12px Arial';
        ctx.textAlign = 'left';
        ctx.fillText('KSI', 316, 610);
        ctx.fillText('KSI', 452, 610);
    }

    function desenharRodaFiorino(ctx, x, y) {
        ctx.fillStyle = '#1c1c1c';
        ctx.beginPath();
        ctx.arc(x, y, 42, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#d7dbe3';
        ctx.beginPath();
        ctx.arc(x, y, 18, 0, Math.PI * 2);
        ctx.fill();
    }

    function desenharCaixaParceiro(ctx, indice, x, y, w, h) {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(x, y, w, h);
        ctx.strokeStyle = '#9aa6b5';
        ctx.lineWidth = 2;
        ctx.strokeRect(x, y, w, h);
        var img = logosParceirosVeiculo[indice];
        if (img && img.width) {
            var escala = Math.min((w - 10) / img.width, (h - 10) / img.height);
            var dw = img.width * escala;
            var dh = img.height * escala;
            ctx.drawImage(img, x + (w - dw) / 2, y + (h - dh) / 2, dw, dh);
            return;
        }
        ctx.fillStyle = '#0b1f4d';
        ctx.textAlign = 'center';
        var rotulo = nomesParceirosVeiculo[indice] || '';
        var tamRotulo = 12;
        ctx.font = 'bold ' + tamRotulo + 'px Arial';
        while (tamRotulo > 8 && ctx.measureText(rotulo).width > (w - 8)) {
            tamRotulo -= 1;
            ctx.font = 'bold ' + tamRotulo + 'px Arial';
        }
        ctx.fillText(rotulo, x + (w / 2), y + (h / 2) + 4);
        ctx.textAlign = 'left';
    }

    function textoVeiculo(ctx, texto, x, y, tamanho, cor, limite) {
        ctx.fillStyle = cor;
        ctx.textAlign = 'center';
        var atual = tamanho;
        ctx.font = 'bold ' + atual + 'px Arial';
        while (atual > 11 && ctx.measureText(texto).width > limite) {
            atual -= 1;
            ctx.font = 'bold ' + atual + 'px Arial';
        }
        ctx.fillText(texto, x, y);
        ctx.textAlign = 'left';
    }

    function dadosVeiculoEditor() {
        return {
            chamada: valorEditorMaterial('ed-veiculo-lateral-chamada') || 'Atendemos todo o Brasil',
            prazo: valorEditorMaterial('ed-veiculo-lateral-prazo') || 'Prazo de 1 a 8 dias úteis',
            telefone: valorEditorMaterial('ed-veiculo-lateral-telefone') || '(55) 99692-4678',
            nome: valorEditorMaterial('ed-veiculo-nome') || 'KSI TRANSPORTES',
            endereco: valorEditorMaterial('ed-veiculo-endereco') || 'Rua Nilo Milano, 122 - Lara - Alegrete/RS',
            trasNome: valorEditorMaterial('ed-veiculo-tras-nome') || 'KSI TRANSPORTES',
            trasTelefone: valorEditorMaterial('ed-veiculo-tras-telefone') || '(55) 99692-4678',
            trasEndereco: valorEditorMaterial('ed-veiculo-tras-endereco') || 'Rua Nilo Milano, 122 - Lara - Alegrete/RS'
        };
    }

    function desenharLogoEmpresaVeiculo(ctx, x, y, maxW, maxH) {
        var logo = logoEditorMaterial || logoPadraoCracha;
        ctx.fillStyle = '#071a4a';
        ctx.fillRect(x, y, maxW, maxH);
        if (!logo || !logo.width) {
            textoVeiculo(ctx, 'KSI', x + (maxW / 2), y + (maxH / 2) + 6, 16, '#ffffff', maxW - 8);
            return;
        }
        var escala = Math.min((maxW - 10) / logo.width, (maxH - 10) / logo.height);
        var dw = logo.width * escala;
        var dh = logo.height * escala;
        ctx.drawImage(logo, x + (maxW - dw) / 2, y + (maxH - dh) / 2, dw, dh);
    }

    function aplicarTextosVeiculoSalvos() {
        var dados = null;
        try {
            dados = JSON.parse(window.localStorage.getItem('ksiVeiculoEscrita') || 'null');
        } catch (erro) {
            dados = null;
        }
        if (!dados || typeof dados !== 'object') {
            return;
        }
        var campos = {
            chamada: 'ed-veiculo-lateral-chamada',
            prazo: 'ed-veiculo-lateral-prazo',
            telefone: 'ed-veiculo-lateral-telefone',
            nome: 'ed-veiculo-nome',
            endereco: 'ed-veiculo-endereco',
            trasNome: 'ed-veiculo-tras-nome',
            trasTelefone: 'ed-veiculo-tras-telefone',
            trasEndereco: 'ed-veiculo-tras-endereco'
        };
        Object.keys(campos).forEach(function(chave) {
            var campo = document.getElementById(campos[chave]);
            if (campo && dados[chave] != null) {
                campo.value = String(dados[chave]);
            }
        });
    }

    function gravarTextosVeiculo() {
        try {
            window.localStorage.setItem('ksiVeiculoEscrita', JSON.stringify(dadosVeiculoEditor()));
        } catch (erro) {}
    }

    var logosParceirosVeiculoProntos = false;

    function garantirLogosParceirosVeiculo(pronto) {
        if (logosParceirosVeiculoProntos) {
            pronto();
            return;
        }
        var salvos = [];
        try {
            salvos = JSON.parse(window.localStorage.getItem('ksiVeiculoParceiros') || '[]');
        } catch (erro) {
            salvos = [];
        }
        if (!Array.isArray(salvos)) {
            salvos = [];
        }
        var fila = [];
        salvos.forEach(function(src, indice) {
            if (src && indice < logosParceirosVeiculo.length && !(logosParceirosVeiculo[indice] && logosParceirosVeiculo[indice].width)) {
                fila.push({ indice: indice, src: src });
            }
        });
        logosParceirosVeiculoProntos = true;
        if (!fila.length) {
            pronto();
            return;
        }
        var pendentes = fila.length;
        fila.forEach(function(item) {
            var imagem = new Image();
            var fim = function() {
                pendentes -= 1;
                if (pendentes === 0) {
                    pronto();
                }
            };
            imagem.onload = function() {
                logosParceirosVeiculo[item.indice] = imagem;
                fim();
            };
            imagem.onerror = fim;
            imagem.src = item.src;
        });
    }

    function gravarLogosParceirosVeiculo() {
        var lista = logosParceirosVeiculo.map(function(imagem) {
            return imagem && imagem.src ? imagem.src : '';
        });
        try {
            window.localStorage.setItem('ksiVeiculoParceiros', JSON.stringify(lista));
        } catch (erro) {}
    }

    function garantirLogoVeiculo(pronto) {
        if (logoEditorMaterial && logoEditorMaterial.width) {
            pronto();
            return;
        }
        var src = '';
        try {
            src = window.localStorage.getItem('ksiVeiculoLogo') || '';
        } catch (erro) {
            src = '';
        }
        if (!src) {
            pronto();
            return;
        }
        var imagem = new Image();
        imagem.onload = function() {
            logoEditorMaterial = imagem;
            pronto();
        };
        imagem.onerror = pronto;
        imagem.src = src;
    }

    function desenharFiorinoFrente(ctx) {
        ctx.fillStyle = '#eef1f6';
        ctx.fillRect(0, 0, 800, 780);
        var logo = obterLogoFrenteCartao(logoEditorMaterial || logoPadraoCracha);
        if (logo && logo.width) {
            var largura = 300;
            var altura = logo.height * (largura / logo.width);
            if (altura > 100) {
                altura = 100;
                largura = logo.width * (altura / logo.height);
            }
            ctx.drawImage(logo, (800 - largura) / 2, 28, largura, altura);
        } else {
            textoVeiculo(ctx, 'KSI TRANSPORTES', 400, 96, 36, '#0b1f4d', 640);
        }
        ctx.fillStyle = 'rgba(11, 31, 77, 0.12)';
        ctx.beginPath();
        ctx.ellipse(400, 720, 250, 16, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#f7f8fa';
        ctx.strokeStyle = '#b7c0cc';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(170, 200);
        ctx.lineTo(630, 200);
        ctx.lineTo(700, 300);
        ctx.lineTo(700, 600);
        ctx.lineTo(100, 600);
        ctx.lineTo(100, 300);
        ctx.closePath();
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = '#8ea4be';
        ctx.beginPath();
        ctx.moveTo(210, 222);
        ctx.lineTo(590, 222);
        ctx.lineTo(648, 340);
        ctx.lineTo(152, 340);
        ctx.closePath();
        ctx.fill();
        ctx.strokeStyle = '#c5ced8';
        ctx.beginPath();
        ctx.moveTo(152, 390);
        ctx.lineTo(648, 390);
        ctx.stroke();
        ctx.fillStyle = '#e8eef5';
        ctx.strokeStyle = '#9aa6b5';
        ctx.fillRect(140, 420, 150, 58);
        ctx.strokeRect(140, 420, 150, 58);
        ctx.fillRect(510, 420, 150, 58);
        ctx.strokeRect(510, 420, 150, 58);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(140, 462, 36, 16);
        ctx.fillRect(624, 462, 36, 16);
        ctx.fillStyle = '#1b2433';
        ctx.fillRect(330, 418, 140, 64);
        ctx.fillStyle = '#2a3038';
        ctx.fillRect(120, 530, 560, 52);
        desenharRodaFiorino(ctx, 190, 608);
        desenharRodaFiorino(ctx, 610, 608);
    }

    function desenharFiorinoLateral(ctx, dados) {
        ctx.fillStyle = '#eef1f6';
        ctx.fillRect(0, 0, 800, 780);
        ctx.fillStyle = 'rgba(11, 31, 77, 0.12)';
        ctx.beginPath();
        ctx.ellipse(400, 730, 300, 16, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#f7f8fa';
        ctx.strokeStyle = '#b7c0cc';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(70, 430);
        ctx.lineTo(150, 250);
        ctx.lineTo(250, 188);
        ctx.lineTo(752, 188);
        ctx.lineTo(752, 620);
        ctx.lineTo(78, 620);
        ctx.lineTo(56, 500);
        ctx.closePath();
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = '#8ea4be';
        ctx.beginPath();
        ctx.moveTo(100, 430);
        ctx.lineTo(168, 268);
        ctx.lineTo(248, 214);
        ctx.lineTo(248, 470);
        ctx.lineTo(112, 490);
        ctx.closePath();
        ctx.fill();
        ctx.fillRect(268, 214, 92, 120);
        ctx.strokeStyle = '#9aa6b5';
        ctx.beginPath();
        ctx.moveTo(250, 200);
        ctx.lineTo(250, 620);
        ctx.moveTo(370, 200);
        ctx.lineTo(370, 500);
        ctx.stroke();
        var i;
        for (i = 0; i < 5; i++) {
            desenharCaixaParceiro(ctx, i, 388 + (i * 74), 210, 68, 52);
        }
        desenharLogoEmpresaVeiculo(ctx, 455, 268, 230, 46);
        var chamada = (dados.chamada || 'Atendemos todo o Brasil').trim();
        var partes = chamada.split(/\s+/).filter(Boolean);
        var linha1 = (partes[0] || 'Atendemos').toUpperCase();
        var linha2 = partes.length > 1 ? partes.slice(1).join(' ').toUpperCase() : '';
        textoVeiculo(ctx, linha1, 570, 348, 20, '#0b1f4d', 360);
        if (linha2) {
            textoVeiculo(ctx, linha2, 570, 370, 17, '#0b1f4d', 360);
        }
        ctx.fillStyle = '#f26522';
        ctx.fillRect(510, 380, 120, 3);
        textoVeiculo(ctx, dados.prazo || 'Prazo de 1 a 8 dias úteis', 570, 400, 14, '#f26522', 360);
        textoVeiculo(ctx, dados.nome || 'KSI TRANSPORTES', 570, 432, 18, '#0b1f4d', 360);
        textoVeiculo(ctx, dados.telefone || '(55) 99692-4678', 570, 454, 15, '#0b1f4d', 360);
        textoVeiculo(ctx, dados.endereco || 'Rua Nilo Milano, 122 - Lara - Alegrete/RS', 570, 476, 13, '#0b1f4d', 370);
        desenharRodaFiorino(ctx, 200, 620);
        desenharRodaFiorino(ctx, 640, 620);
    }

    function desenharFiorinoTras(ctx, dados) {
        ctx.fillStyle = '#eef1f6';
        ctx.fillRect(0, 0, 800, 780);
        ctx.fillStyle = 'rgba(11, 31, 77, 0.12)';
        ctx.beginPath();
        ctx.ellipse(400, 720, 240, 16, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#f7f8fa';
        ctx.strokeStyle = '#b7c0cc';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(160, 190);
        ctx.lineTo(640, 190);
        ctx.lineTo(690, 280);
        ctx.lineTo(690, 610);
        ctx.lineTo(110, 610);
        ctx.lineTo(110, 280);
        ctx.closePath();
        ctx.fill();
        ctx.stroke();
        ctx.fillStyle = '#8ea4be';
        ctx.fillRect(190, 210, 180, 80);
        ctx.fillRect(430, 210, 180, 80);
        ctx.strokeRect(190, 210, 180, 80);
        ctx.strokeRect(430, 210, 180, 80);
        ctx.beginPath();
        ctx.moveTo(400, 210);
        ctx.lineTo(400, 560);
        ctx.stroke();
        ctx.fillStyle = '#c0392b';
        ctx.fillRect(128, 470, 32, 70);
        ctx.fillRect(640, 470, 32, 70);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(128, 526, 32, 14);
        ctx.fillRect(640, 526, 32, 14);
        ctx.fillStyle = '#2a3038';
        ctx.fillRect(128, 548, 544, 48);
        desenharLogoEmpresaVeiculo(ctx, 290, 292, 220, 52);
        textoVeiculo(ctx, dados.trasNome || dados.nome || 'KSI TRANSPORTES', 400, 378, 28, '#0b1f4d', 340);
        textoVeiculo(ctx, dados.trasTelefone || dados.telefone || '(55) 99692-4678', 400, 418, 22, '#0b1f4d', 340);
        textoVeiculo(ctx, dados.trasEndereco || dados.endereco || 'Rua Nilo Milano, 122 - Lara - Alegrete/RS', 400, 454, 16, '#0b1f4d', 360);
        desenharRodaFiorino(ctx, 180, 618);
        desenharRodaFiorino(ctx, 620, 618);
    }

    function desenharBoneUniforme(ctx) {
        ctx.fillStyle = '#eef1f6';
        ctx.fillRect(0, 0, 800, 780);
        ctx.fillStyle = 'rgba(11, 31, 90, 0.13)';
        ctx.beginPath();
        ctx.ellipse(400, 657, 230, 17, 0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#0b1f4d';
        ctx.beginPath();
        ctx.moveTo(246, 468);
        ctx.bezierCurveTo(190, 300, 250, 155, 400, 146);
        ctx.bezierCurveTo(550, 155, 610, 300, 554, 468);
        ctx.closePath();
        ctx.fill();
        ctx.beginPath();
        ctx.moveTo(214, 448);
        ctx.bezierCurveTo(150, 520, 186, 598, 400, 628);
        ctx.bezierCurveTo(614, 598, 650, 520, 586, 448);
        ctx.closePath();
        ctx.fill();
        var logo = obterLogoSobreAzul(logoEditorMaterial || logoPadraoCracha);
        if (logo && logo.width) {
            ctx.drawImage(logo, 297, 318, 206, 72);
            return;
        }
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'center';
        ctx.font = 'bold 52px Arial';
        ctx.fillText('KSI', 400, 362);
        ctx.font = 'bold 16px Arial';
        ctx.fillText('TRANSPORTES', 400, 386);
        ctx.textAlign = 'left';
    }

    function desenharCartaoFrente(ctx, dados) {
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, 1050, 600);
        var logo = obterLogoFrenteCartao(logoEditorMaterial || logoPadraoCracha);
        var alturaLogo = 0;
        if (logo && logo.width) {
            var largura = 400;
            alturaLogo = logo.height * (largura / logo.width);
            if (alturaLogo > 148) {
                alturaLogo = 148;
                largura = logo.width * (alturaLogo / logo.height);
            }
            ctx.drawImage(logo, 48, 28, largura, alturaLogo);
        } else {
            ctx.fillStyle = '#0b1f4d';
            ctx.textAlign = 'left';
            ctx.font = 'bold 64px Arial';
            ctx.fillText('KSI', 48, 100);
            ctx.font = 'bold 22px Arial';
            ctx.fillText('TRANSPORTES', 48, 136);
            alturaLogo = 120;
        }
        ctx.fillStyle = '#f26522';
        ctx.fillRect(0, 28 + alturaLogo + 18, 1050, 10);
        ctx.textAlign = 'center';
        ctx.fillStyle = '#0b1f4d';
        ctx.font = 'bold 58px Arial';
        var nome = dados.nome || 'Nome';
        var tamanho = 58;
        while (tamanho > 28 && ctx.measureText(nome).width > 940) {
            tamanho -= 2;
            ctx.font = 'bold ' + tamanho + 'px Arial';
        }
        ctx.fillText(nome, 525, 330);
        ctx.font = 'bold 36px Arial';
        ctx.fillText(dados.setor || 'Administrativo', 525, 392);
        ctx.font = 'bold 32px Arial';
        ctx.fillText(dados.telefone || '(55) 99692-4678', 525, 450);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(0, 512, 1050, 10);
        ctx.fillStyle = '#0b1f4d';
        ctx.font = 'bold 40px Arial';
        var endereco = dados.endereco || 'Rua Nilo Milano, 122 - Lara - Alegrete/RS';
        var tamEnd = 40;
        while (tamEnd > 24 && ctx.measureText(endereco).width > 980) {
            tamEnd -= 2;
            ctx.font = 'bold ' + tamEnd + 'px Arial';
        }
        ctx.fillText(endereco, 525, 568);
        ctx.textAlign = 'left';
    }

    function desenharCartaoVerso(ctx) {
        ctx.fillStyle = '#0b1f4d';
        ctx.fillRect(0, 0, 1050, 600);
        ctx.fillStyle = '#f26522';
        ctx.fillRect(0, 0, 18, 600);
        var logo = logoEditorMaterial || logoPadraoCracha;
        if (logo && logo.width) {
            var largura = 560;
            var altura = logo.height * (largura / logo.width);
            if (altura > 260) {
                altura = 260;
                largura = logo.width * (altura / logo.height);
            }
            ctx.drawImage(logo, 18 + ((1032 - largura) / 2), (600 - altura) / 2, largura, altura);
            return;
        }
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'center';
        ctx.font = 'bold 84px Arial';
        ctx.fillText('KSI', 534, 290);
        ctx.font = 'bold 24px Arial';
        ctx.fillText('TRANSPORTES', 534, 330);
        ctx.textAlign = 'left';
    }

    function desenharFolderAtual(ctx, telefone) {
        var base = arteAtualMaterial;
        if (!base || !base.width) {
            ctx.fillStyle = '#0b1f4d';
            ctx.fillRect(0, 0, 864, 1152);
            return;
        }
        ctx.drawImage(base, 0, 0, 864, 1152);
        var numero = String(telefone || '').trim();
        if (!numero || numero === '(55) 99692-4678') {
            return;
        }
        var x = 152;
        var y = 1104;
        var largura = 368;
        var altura = 46;
        var cor = '#0d1e38';
        try {
            var amostra = ctx.getImageData(148, 1126, 1, 1).data;
            cor = 'rgb(' + amostra[0] + ',' + amostra[1] + ',' + amostra[2] + ')';
        } catch (erro) {}
        ctx.fillStyle = cor;
        ctx.fillRect(x, y, largura, altura);
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        var tamanho = 36;
        ctx.font = 'bold ' + tamanho + 'px Arial';
        while (tamanho > 16 && ctx.measureText(numero).width > largura - 12) {
            tamanho -= 1;
            ctx.font = 'bold ' + tamanho + 'px Arial';
        }
        ctx.fillText(numero, 160, y + (altura / 2));
        ctx.textBaseline = 'alphabetic';
    }

    function desenharEditorMaterial() {
        var tela = document.getElementById('tela-editor-material');
        if (!tela) {
            return;
        }
        var ctx = tela.getContext('2d');
        if (alvoEditorMaterial === 'uniforme' || alvoEditorMaterial === 'jaqueta' || alvoEditorMaterial === 'jaleco') {
            var dadosUniforme = {
                chamada: valorEditorMaterial('ed-uniforme-chamada'),
                prazo: valorEditorMaterial('ed-uniforme-prazo')
            };
            var artePeca = alvoEditorMaterial === 'jaqueta' ? arteJaquetaMaterial : (alvoEditorMaterial === 'jaleco' ? arteJalecoMaterial : arteUniformeMaterial);
            var desenharFrentePeca = alvoEditorMaterial === 'jaqueta' ? desenharJaquetaFrente : (alvoEditorMaterial === 'jaleco' ? desenharJalecoFrente : desenharUniformeFrente);
            var desenharCostasPeca = alvoEditorMaterial === 'jaqueta' ? desenharJaquetaCostas : (alvoEditorMaterial === 'jaleco' ? desenharJalecoCostas : desenharUniformeCostas);
            if (modeloMaterialComercial === 'substituir') {
                var baseUniforme = fotoEditorMaterial || artePeca;
                if (baseUniforme && baseUniforme.width) {
                    cobrirFiguraNoCanvas(ctx, baseUniforme, 800, 780);
                } else {
                    desenharFrentePeca(ctx);
                }
            } else {
                desenharFrentePeca(ctx);
            }
            var telaCostas = document.getElementById('tela-editor-cartao-verso');
            if (telaCostas) {
                telaCostas.width = 800;
                telaCostas.height = 780;
                desenharCostasPeca(telaCostas.getContext('2d'), dadosUniforme);
            }
            return;
        }
        if (alvoEditorMaterial === 'bone') {
            if (modeloMaterialComercial === 'substituir') {
                var baseBone = fotoEditorMaterial || arteBoneMaterial;
                if (baseBone && baseBone.width) {
                    cobrirFiguraNoCanvas(ctx, baseBone, 800, 780);
                    return;
                }
            }
            desenharBoneUniforme(ctx);
            return;
        }
        if (alvoEditorMaterial === 'calca') {
            if (modeloMaterialComercial === 'substituir') {
                var baseCalca = fotoEditorMaterial || arteCalcaMaterial;
                if (baseCalca && baseCalca.width) {
                    cobrirFiguraNoCanvas(ctx, baseCalca, 800, 780);
                    return;
                }
            }
            desenharCalcaUniforme(ctx);
            return;
        }
        if (alvoEditorMaterial === 'veiculo') {
            garantirLogosParceirosVeiculo(function() {
                garantirLogoVeiculo(function() {
                    var dadosVeiculo = dadosVeiculoEditor();
                    if (modeloMaterialComercial === 'substituir') {
                        var baseVeiculo = fotoEditorMaterial || arteVeiculoMaterial;
                        if (baseVeiculo && baseVeiculo.width) {
                            cobrirFiguraNoCanvas(ctx, baseVeiculo, 800, 780);
                        } else {
                            desenharFiorinoFrente(ctx);
                        }
                    } else {
                        desenharFiorinoFrente(ctx);
                    }
                    var telaLateral = document.getElementById('tela-editor-veiculo-lateral');
                    if (telaLateral) {
                        telaLateral.width = 800;
                        telaLateral.height = 780;
                        desenharFiorinoLateral(telaLateral.getContext('2d'), dadosVeiculo);
                    }
                    var telaTras = document.getElementById('tela-editor-cartao-verso');
                    if (telaTras) {
                        telaTras.width = 800;
                        telaTras.height = 780;
                        desenharFiorinoTras(telaTras.getContext('2d'), dadosVeiculo);
                    }
                });
            });
            return;
        }
        if (alvoEditorMaterial === 'cartao') {
            var dadosCartao = {
                nome: valorEditorMaterial('ed-cartao-nome'),
                setor: valorEditorMaterial('ed-cartao-setor'),
                telefone: valorEditorMaterial('ed-telefone'),
                endereco: valorEditorMaterial('ed-cartao-endereco')
            };
            if (modeloMaterialComercial === 'substituir') {
                var baseCartao = fotoEditorMaterial || arteCartaoMaterial;
                if (baseCartao && baseCartao.width) {
                    cobrirFiguraNoCanvas(ctx, baseCartao, 1050, 600);
                } else {
                    desenharCartaoFrente(ctx, dadosCartao);
                }
            } else {
                desenharCartaoFrente(ctx, dadosCartao);
            }
            var telaVerso = document.getElementById('tela-editor-cartao-verso');
            if (telaVerso) {
                telaVerso.width = 1050;
                telaVerso.height = 600;
                desenharCartaoVerso(telaVerso.getContext('2d'));
            }
            return;
        }
        if (alvoEditorMaterial === 'cracha') {
            var dadosCracha = dadosCrachaEditor();
            if (modeloMaterialComercial === 'substituir') {
                var baseCracha = fotoEditorMaterial || arteCrachaMaterial;
                if (baseCracha && baseCracha.width) {
                    cobrirFiguraNoCanvas(ctx, baseCracha, 640, 1000);
                } else {
                    ctx.fillStyle = '#0b1f4d';
                    ctx.fillRect(0, 0, 640, 1000);
                }
                return;
            }
            if (modeloMaterialComercial === 'institucional-cracha') {
                desenharCrachaInstitucional(ctx, dadosCracha);
                return;
            }
            if (modeloMaterialComercial === 'foto-cracha') {
                desenharCrachaFoto(ctx, dadosCracha);
                return;
            }
            desenharCrachaIdentificacao(ctx, dadosCracha);
            return;
        }
        var dados = {
            titulo: valorEditorMaterial('ed-titulo'),
            destaque: valorEditorMaterial('ed-destaque'),
            apoio: valorEditorMaterial('ed-apoio'),
            prazo: valorEditorMaterial('ed-prazo'),
            telefone: valorEditorMaterial('ed-telefone'),
            endereco: valorEditorMaterial('ed-endereco'),
            parceiros: valorEditorMaterial('ed-parceiros')
        };
        if (modeloMaterialComercial === 'atual') {
            desenharFolderAtual(ctx, dados.telefone);
            return;
        }
        if (modeloMaterialComercial === 'substituir') {
            var base = fotoEditorMaterial || arteAtualMaterial;
            if (base) {
                cobrirFiguraMaterial(ctx, base);
            } else {
                ctx.fillStyle = '#0b1f4d';
                ctx.fillRect(0, 0, 864, 1152);
            }
            return;
        }
        if (modeloMaterialComercial === 'institucional') {
            desenharInstitucionalMaterial(ctx, dados);
            return;
        }
        if (modeloMaterialComercial === 'foto') {
            desenharFotoMaterial(ctx, dados);
            return;
        }
        if (modeloMaterialComercial === 'entrega') {
            desenharEntregaMaterial(ctx, dados);
            return;
        }
        if (modeloMaterialComercial === 'contato') {
            desenharContatoMaterial(ctx, dados);
            return;
        }
        if (modeloMaterialComercial === 'parceiros') {
            desenharParceirosMaterial(ctx, dados);
            return;
        }
        if (modeloMaterialComercial === 'brasil') {
            desenharBrasilMaterial(ctx, dados);
            return;
        }
        desenharCotacaoMaterial(ctx, dados);
    }

    function ajustarAlvoEditorMaterial(alvo, modelo) {
        alvoEditorMaterial = tipoMaterialComercial(alvo);
        var cracha = alvoEditorMaterial === 'cracha';
        var cartao = alvoEditorMaterial === 'cartao';
        var uniforme = alvoEditorMaterial === 'uniforme';
        var jaqueta = alvoEditorMaterial === 'jaqueta';
        var jaleco = alvoEditorMaterial === 'jaleco';
        var bone = alvoEditorMaterial === 'bone';
        var calca = alvoEditorMaterial === 'calca';
        var veiculo = alvoEditorMaterial === 'veiculo';
        $('.campo-folder').toggleClass('d-none', cracha || cartao || uniforme || jaqueta || jaleco || bone || calca || veiculo);
        $('.campo-cracha').toggleClass('d-none', !cracha);
        $('.modelos-folder').toggleClass('d-none', alvoEditorMaterial !== 'folder');
        $('.modelos-cracha').toggleClass('d-none', !cracha);
        $('.modelos-cartao').toggleClass('d-none', !cartao);
        $('.modelos-uniforme').toggleClass('d-none', !uniforme);
        $('.modelos-jaqueta').toggleClass('d-none', !jaqueta);
        $('.modelos-jaleco').toggleClass('d-none', !jaleco);
        $('.modelos-bone').toggleClass('d-none', !bone);
        $('.modelos-calca').toggleClass('d-none', !calca);
        $('.modelos-veiculo').toggleClass('d-none', !veiculo);
        $('.campo-veiculo').toggleClass('d-none', !veiculo);
        var tela = document.getElementById('tela-editor-material');
        if (tela) {
            tela.width = (veiculo || uniforme || jaqueta || jaleco || bone || calca) ? 800 : (cartao ? 1050 : (cracha ? 640 : 864));
            tela.height = (veiculo || uniforme || jaqueta || jaleco || bone || calca) ? 780 : (cartao ? 600 : (cracha ? 1000 : 1152));
        }
        $('.campo-cartao').toggleClass('d-none', !cartao);
        $('.campo-uniforme').toggleClass('d-none', !(uniforme || jaqueta || jaleco));
        $('.campo-telefone').toggleClass('d-none', uniforme || jaqueta || jaleco || bone || calca || veiculo);
        $('.campo-endereco').toggleClass('d-none', cartao || uniforme || jaqueta || jaleco || bone || calca || veiculo);
        $('.campo-foto').toggleClass('d-none', cartao || uniforme || jaqueta || jaleco);
        $('#tela-editor-cartao-verso').toggleClass('d-none', !(cartao || uniforme || jaqueta || jaleco || veiculo));
        $('#tela-editor-veiculo-lateral').toggleClass('d-none', !veiculo);
        $('#tela-editor-uniforme-bone').addClass('d-none');
        $('#rotulo-ed-foto').text(cracha ? 'Foto do funcionário' : 'Figura principal');
        $('#rotulo-ed-endereco').text((cracha || cartao) ? 'Endereço da empresa' : 'Endereço');
        $('label[for="ed-logo"]').text(veiculo ? 'Logo da empresa' : 'Logo');
        if (veiculo) {
            modeloMaterialComercial = modelo || 'fiorino';
            $('.modelos-veiculo .modelo-material').removeClass('ativo');
            var $veiculo = $('.modelos-veiculo .modelo-material[data-modelo="' + modeloMaterialComercial + '"]');
            ($veiculo.length ? $veiculo : $('.modelos-veiculo .modelo-material').first()).addClass('ativo');
            aplicarTextosVeiculoSalvos();
            $('#intro-editor-material').text('Edite o logo da empresa, os logos dos parceiros e a escrita da lateral e de trás. A frente, a lateral e a traseira atualizam juntas.');
        } else if (jaleco) {
            modeloMaterialComercial = modelo || 'jaleco';
            $('.modelos-jaleco .modelo-material').removeClass('ativo');
            var $jaleco = $('.modelos-jaleco .modelo-material[data-modelo="' + modeloMaterialComercial + '"]');
            ($jaleco.length ? $jaleco : $('.modelos-jaleco .modelo-material').first()).addClass('ativo');
            $('#intro-editor-material').text('A frente do jaleco leva o logo no peito. As costas repetem a chamada e o prazo da camiseta.');
        } else if (jaqueta) {
            modeloMaterialComercial = modelo || 'jaqueta';
            $('.modelos-jaqueta .modelo-material').removeClass('ativo');
            var $jaqueta = $('.modelos-jaqueta .modelo-material[data-modelo="' + modeloMaterialComercial + '"]');
            ($jaqueta.length ? $jaqueta : $('.modelos-jaqueta .modelo-material').first()).addClass('ativo');
            $('#intro-editor-material').text('A frente da jaqueta leva o logo no peito. As costas repetem a chamada e o prazo da camiseta.');
        } else if (calca) {
            modeloMaterialComercial = modelo || 'calca';
            $('.modelos-calca .modelo-material').removeClass('ativo');
            var $calca = $('.modelos-calca .modelo-material[data-modelo="' + modeloMaterialComercial + '"]');
            ($calca.length ? $calca : $('.modelos-calca .modelo-material').first()).addClass('ativo');
            $('#intro-editor-material').text('A calça segue o modelo, com uma faixa laranja no fim de cada perna e o logo pequeno acima dela nas duas pernas.');
        } else if (bone) {
            modeloMaterialComercial = modelo || 'bone';
            $('.modelos-bone .modelo-material').removeClass('ativo');
            var $bone = $('.modelos-bone .modelo-material[data-modelo="' + modeloMaterialComercial + '"]');
            ($bone.length ? $bone : $('.modelos-bone .modelo-material').first()).addClass('ativo');
            $('#intro-editor-material').text('O boné usa o azul da camiseta e o logo sobreposto na frente. Salvar substitui só esta imagem.');
        } else if (uniforme) {
            modeloMaterialComercial = modelo || 'camiseta';
            $('.modelos-uniforme .modelo-material').removeClass('ativo');
            var $uniforme = $('.modelos-uniforme .modelo-material[data-modelo="' + modeloMaterialComercial + '"]');
            ($uniforme.length ? $uniforme : $('.modelos-uniforme .modelo-material').first()).addClass('ativo');
            $('#intro-editor-material').text('A frente é a camiseta azul com o logo no peito direito. As costas levam a chamada e o prazo.');
        } else if (cartao) {
            modeloMaterialComercial = modelo || 'empresa';
            $('.modelos-cartao .modelo-material').removeClass('ativo');
            var $cartao = $('.modelos-cartao .modelo-material[data-modelo="' + modeloMaterialComercial + '"]');
            ($cartao.length ? $cartao : $('.modelos-cartao .modelo-material').first()).addClass('ativo');
            $('#intro-editor-material').text('A frente leva o logo à esquerda, o nome, o setor, o telefone e o endereço no rodapé. O verso fica com o logo centralizado.');
        } else if (cracha) {
            modeloMaterialComercial = 'identificacao';
            $('.modelos-cracha .modelo-material').removeClass('ativo').first().addClass('ativo');
            $('#intro-editor-material').text('Ajuste a foto, o nome, o cargo e o endereço. Salvar substitui o crachá usado na tela e na cópia.');
        } else {
            modeloMaterialComercial = modelo || 'atual';
            $('.modelos-folder .modelo-material').removeClass('ativo');
            var $modelo = $('.modelos-folder .modelo-material[data-modelo="' + modeloMaterialComercial + '"]');
            ($modelo.length ? $modelo : $('.modelos-folder .modelo-material').first()).addClass('ativo');
            $('#intro-editor-material').text('O folder atual permanece. Alterar o telefone troca só o número. Os outros modelos montam um layout novo.');
        }
    }

    function garantirLogoCracha(pronto) {
        if (logoEditorMaterial || (logoPadraoCracha && logoPadraoCracha.width)) {
            pronto();
            return;
        }
        logoPadraoCracha = new Image();
        logoPadraoCracha.onload = pronto;
        logoPadraoCracha.onerror = pronto;
        logoPadraoCracha.src = urlLogoKsiComercialHome;
    }

    function abrirEditorMaterial(alvo, idCopia, modeloInicial) {
        var editor = document.getElementById('editor-material-comercial');
        if (!editor) {
            return;
        }
        copiaEditorMaterial = {
            tipo: tipoMaterialComercial(alvo),
            id: idCopia || 'base'
        };
        ajustarAlvoEditorMaterial(alvo, modeloInicial);
        editor.classList.remove('d-none');
        if (alvoEditorMaterial === 'cracha' || alvoEditorMaterial === 'cartao' || alvoEditorMaterial === 'uniforme' || alvoEditorMaterial === 'jaqueta' || alvoEditorMaterial === 'jaleco' || alvoEditorMaterial === 'bone' || alvoEditorMaterial === 'calca' || alvoEditorMaterial === 'veiculo') {
            garantirLogoCracha(function() {
                var arte = alvoEditorMaterial === 'cartao' ? arteCartaoMaterial : (alvoEditorMaterial === 'uniforme' ? arteUniformeMaterial : (alvoEditorMaterial === 'jaqueta' ? arteJaquetaMaterial : (alvoEditorMaterial === 'jaleco' ? arteJalecoMaterial : (alvoEditorMaterial === 'bone' ? arteBoneMaterial : (alvoEditorMaterial === 'calca' ? arteCalcaMaterial : (alvoEditorMaterial === 'veiculo' ? arteVeiculoMaterial : arteCrachaMaterial))))));
                var endereco = alvoEditorMaterial === 'cartao' ? urlImagemCartaoComercialHome : (alvoEditorMaterial === 'uniforme' ? urlImagemUniformeComercialHome : (alvoEditorMaterial === 'jaqueta' ? urlImagemJaquetaComercialHome : (alvoEditorMaterial === 'jaleco' ? urlImagemJalecoComercialHome : (alvoEditorMaterial === 'bone' ? urlImagemUniformeBoneComercialHome : (alvoEditorMaterial === 'calca' ? urlImagemCalcaComercialHome : (alvoEditorMaterial === 'veiculo' ? urlImagemVeiculoComercialHome : urlImagemCrachaComercialHome))))));
                if (!arte) {
                    arte = new Image();
                    arte.onload = function() {
                        if (alvoEditorMaterial === 'cartao') {
                            arteCartaoMaterial = arte;
                        } else if (alvoEditorMaterial === 'uniforme') {
                            arteUniformeMaterial = arte;
                        } else if (alvoEditorMaterial === 'jaqueta') {
                            arteJaquetaMaterial = arte;
                        } else if (alvoEditorMaterial === 'jaleco') {
                            arteJalecoMaterial = arte;
                        } else if (alvoEditorMaterial === 'bone') {
                            arteBoneMaterial = arte;
                        } else if (alvoEditorMaterial === 'calca') {
                            arteCalcaMaterial = arte;
                        } else if (alvoEditorMaterial === 'veiculo') {
                            arteVeiculoMaterial = arte;
                        } else {
                            arteCrachaMaterial = arte;
                        }
                        desenharEditorMaterial();
                    };
                    arte.src = endereco;
                    if (alvoEditorMaterial === 'cartao') {
                        arteCartaoMaterial = arte;
                    } else if (alvoEditorMaterial === 'uniforme') {
                        arteUniformeMaterial = arte;
                    } else if (alvoEditorMaterial === 'jaqueta') {
                        arteJaquetaMaterial = arte;
                    } else if (alvoEditorMaterial === 'jaleco') {
                        arteJalecoMaterial = arte;
                    } else if (alvoEditorMaterial === 'bone') {
                        arteBoneMaterial = arte;
                    } else if (alvoEditorMaterial === 'calca') {
                        arteCalcaMaterial = arte;
                    } else if (alvoEditorMaterial === 'veiculo') {
                        arteVeiculoMaterial = arte;
                    } else {
                        arteCrachaMaterial = arte;
                    }
                } else {
                    desenharEditorMaterial();
                }
            });
        } else if (!arteAtualMaterial) {
            arteAtualMaterial = new Image();
            arteAtualMaterial.onload = function() {
                desenharEditorMaterial();
            };
            arteAtualMaterial.src = urlImagemMaterialComercialHome;
        } else {
            desenharEditorMaterial();
        }
        editor.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    $(document).on('click', '.btn-editar-copia-material', function() {
        var peca = $(this).closest('.peca-material');
        var tipo = tipoMaterialComercial(peca.attr('data-tipo'));
        var id = peca.attr('data-id') || 'base';
        if (copiaEditorMaterial.tipo !== tipo || copiaEditorMaterial.id !== id) {
            fotoEditorMaterial = null;
            $('#ed-foto').val('');
        }
        var url = peca.find('img').attr('src');
        if (tipo === 'cracha') {
            arteCrachaMaterial = null;
            urlImagemCrachaComercialHome = url;
        } else if (tipo === 'cartao') {
            arteCartaoMaterial = null;
            urlImagemCartaoComercialHome = url;
        } else if (tipo === 'uniforme') {
            arteUniformeMaterial = null;
            urlImagemUniformeComercialHome = url;
        } else if (tipo === 'jaqueta') {
            arteJaquetaMaterial = null;
            urlImagemJaquetaComercialHome = url;
        } else if (tipo === 'jaleco') {
            arteJalecoMaterial = null;
            urlImagemJalecoComercialHome = url;
        } else if (tipo === 'bone') {
            arteBoneMaterial = null;
            urlImagemUniformeBoneComercialHome = url;
        } else if (tipo === 'calca') {
            arteCalcaMaterial = null;
            urlImagemCalcaComercialHome = url;
        } else if (tipo === 'veiculo') {
            arteVeiculoMaterial = null;
            urlImagemVeiculoComercialHome = url;
        } else {
            arteAtualMaterial = null;
            urlImagemMaterialComercialHome = url;
        }
        abrirEditorMaterial(tipo, id, peca.attr('data-modelo') || '');
    });

    $('#btn-fechar-editor-material').on('click', function() {
        $('#editor-material-comercial').addClass('d-none');
    });

    $('.modelo-material').on('click', function() {
        modeloMaterialComercial = $(this).attr('data-modelo') || 'cotacao';
        $('.modelo-material').removeClass('ativo');
        $(this).addClass('ativo');
        desenharEditorMaterial();
    });

    $('#form-editor-material').on('input', 'input[type="text"]', function() {
        if (alvoEditorMaterial === 'veiculo') {
            gravarTextosVeiculo();
        }
        desenharEditorMaterial();
    });

    $('#ed-foto').on('change', function() {
        lerFiguraEditorMaterial(this, function(imagem) {
            fotoEditorMaterial = imagem;
            desenharEditorMaterial();
        });
    });

    $(document).on('change', '.ed-fachada-parceiro', function() {
        var indice = parseInt(this.getAttribute('data-indice'), 10);
        var campo = this;
        lerFiguraEditorMaterial(campo, function(imagem) {
            if (isNaN(indice) || !imagem) {
                return;
            }
            logosFachadaEmpresa[indice] = imagem;
            var salvos = lerLogosFachadaSalvos();
            salvos[indice] = imagem.src;
            try {
                window.localStorage.setItem('ksiPlacaFachadaParceiros', JSON.stringify(salvos));
            } catch (erro) {}
            desenharPlacaFachada();
        });
    });

    $(document).on('input', '#ed-fachada-telefone, #ed-fachada-horario', function() {
        if (this.id === 'ed-fachada-telefone') {
            var inicio = this.selectionStart;
            var anterior = this.value;
            this.value = mascaraCelularAssinatura(this.value);
            var posicao = Math.max(0, (inicio || 0) + (this.value.length - anterior.length));
            if (this.setSelectionRange) {
                this.setSelectionRange(posicao, posicao);
            }
        }
        gravarTextosFachada(textosFachadaAtuais());
        desenharPlacaFachada();
    });

    $('.ed-veiculo-parceiro').on('change', function() {
        var indice = parseInt($(this).attr('data-indice'), 10);
        var campo = this;
        lerFiguraEditorMaterial(campo, function(imagem) {
            if (!isNaN(indice)) {
                logosParceirosVeiculo[indice] = imagem;
            }
            logosParceirosVeiculoProntos = true;
            gravarLogosParceirosVeiculo();
            desenharEditorMaterial();
        });
    });

    $('#ed-logo').on('change', function() {
        lerFiguraEditorMaterial(this, function(imagem) {
            logoEditorMaterial = imagem;
            if (alvoEditorMaterial === 'veiculo' && imagem && imagem.src) {
                try {
                    window.localStorage.setItem('ksiVeiculoLogo', imagem.src);
                } catch (erro) {}
            }
            desenharEditorMaterial();
        });
    });

    $('#btn-salvar-editor-material').on('click', function() {
        var tela = document.getElementById('tela-editor-material');
        var aviso = document.getElementById('aviso-editor-material');
        var $botao = $(this);
        if (!tela || !routeSalvarMaterialComercialHome) {
            if (aviso) {
                aviso.textContent = 'Não foi possível salvar a imagem.';
            }
            return;
        }
        $botao.prop('disabled', true);
        if (aviso) {
            aviso.textContent = 'Salvando...';
        }
        tela.toBlob(function(blob) {
            if (!blob) {
                $botao.prop('disabled', false);
                if (aviso) {
                    aviso.textContent = 'Não foi possível montar a imagem.';
                }
                return;
            }
            var tipoSalvo = tipoMaterialComercial(alvoEditorMaterial);
            var nomeArquivoSalvo = tipoSalvo === 'cracha'
                ? 'material-comercial-cracha.jpg'
                : (tipoSalvo === 'cartao' ? 'material-comercial-cartao.jpg' : (tipoSalvo === 'uniforme' ? 'material-comercial-uniforme.jpg' : (tipoSalvo === 'jaqueta' ? 'material-comercial-jaqueta.jpg' : (tipoSalvo === 'jaleco' ? 'material-comercial-jaleco.jpg' : (tipoSalvo === 'bone' ? 'material-comercial-bone.jpg' : (tipoSalvo === 'calca' ? 'material-comercial-calca.jpg' : (tipoSalvo === 'veiculo' ? 'material-comercial-veiculo.jpg' : 'material-comercial-coleta.jpg')))))));
            var enviarImagemMaterial = function(blobVerso, blobLateral) {
            var dados = new FormData();
            dados.append('imagem', blob, nomeArquivoSalvo);
            dados.append('destino', tipoSalvo);
            dados.append('copia', copiaEditorMaterial.id || 'base');
            dados.append('_token', $('meta[name="csrf-token"]').attr('content') || '');
            if (blobVerso) {
                dados.append('verso', blobVerso, 'material-comercial-cartao-verso.jpg');
            }
            if (blobLateral) {
                dados.append('lateral', blobLateral, 'material-comercial-veiculo-lateral.jpg');
            }
            fetch(routeSalvarMaterialComercialHome, {
                method: 'POST',
                body: dados,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function(resposta) {
                return resposta.json().catch(function() { return {}; }).then(function(json) {
                    json = json || {};
                    json.ok = resposta.ok;
                    return json;
                });
            }).then(function(json) {
                $botao.prop('disabled', false);
                if (!json.ok || !json.url) {
                    if (aviso) {
                        aviso.textContent = json.message || 'Não foi possível salvar a imagem.';
                    }
                    return;
                }
                var tipoSalvo = tipoMaterialComercial(alvoEditorMaterial);
                var idSalvo = (json.id || copiaEditorMaterial.id || 'base');
                copiasMaterialComercial[tipoSalvo].forEach(function(item) {
                    if (item.id === idSalvo) {
                        item.url = json.url;
                        item.pendente = false;
                        if (json.verso) {
                            item.verso = json.verso;
                        }
                        if (json.lateral) {
                            item.lateral = json.lateral;
                        }
                        if (tipoSalvo === 'folder') {
                            item.modelo = modeloMaterialComercial;
                        }
                    }
                });
                gravarPendentesMaterial();
                gravarModelosFolder();
                desenharGradeMaterial(tipoSalvo);
                if (idSalvo === 'base' && tipoSalvo === 'cracha') {
                    urlImagemCrachaComercialHome = json.url;
                }
                if (idSalvo === 'base' && tipoSalvo === 'cartao') {
                    urlImagemCartaoComercialHome = json.url;
                    if (json.verso) {
                        urlImagemCartaoVersoComercialHome = json.verso;
                    }
                }
                if (idSalvo === 'base' && tipoSalvo === 'uniforme') {
                    urlImagemUniformeComercialHome = json.url;
                    if (json.verso) {
                        urlImagemUniformeVersoComercialHome = json.verso;
                    }
                }
                if (idSalvo === 'base' && tipoSalvo === 'jaqueta') {
                    urlImagemJaquetaComercialHome = json.url;
                    if (json.verso) {
                        urlImagemJaquetaVersoComercialHome = json.verso;
                    }
                }
                if (idSalvo === 'base' && tipoSalvo === 'jaleco') {
                    urlImagemJalecoComercialHome = json.url;
                    if (json.verso) {
                        urlImagemJalecoVersoComercialHome = json.verso;
                    }
                }
                if (idSalvo === 'base' && tipoSalvo === 'bone') {
                    urlImagemUniformeBoneComercialHome = json.url;
                }
                if (idSalvo === 'base' && tipoSalvo === 'calca') {
                    urlImagemCalcaComercialHome = json.url;
                }
                if (idSalvo === 'base' && tipoSalvo === 'veiculo') {
                    urlImagemVeiculoComercialHome = json.url;
                    if (json.verso) {
                        urlImagemVeiculoVersoComercialHome = json.verso;
                    }
                    if (json.lateral) {
                        urlImagemVeiculoLateralComercialHome = json.lateral;
                    }
                }
                if (idSalvo === 'base' && tipoSalvo === 'folder') {
                    urlImagemMaterialComercialHome = json.url;
                }
                if (tipoSalvo === 'cracha') {
                    arteCrachaMaterial = new Image();
                    arteCrachaMaterial.src = json.url;
                } else if (tipoSalvo === 'cartao') {
                    arteCartaoMaterial = new Image();
                    arteCartaoMaterial.src = json.url;
                } else if (tipoSalvo === 'uniforme') {
                    arteUniformeMaterial = new Image();
                    arteUniformeMaterial.src = json.url;
                } else if (tipoSalvo === 'jaqueta') {
                    arteJaquetaMaterial = new Image();
                    arteJaquetaMaterial.src = json.url;
                } else if (tipoSalvo === 'jaleco') {
                    arteJalecoMaterial = new Image();
                    arteJalecoMaterial.src = json.url;
                } else if (tipoSalvo === 'bone') {
                    arteBoneMaterial = new Image();
                    arteBoneMaterial.src = json.url;
                } else if (tipoSalvo === 'calca') {
                    arteCalcaMaterial = new Image();
                    arteCalcaMaterial.src = json.url;
                } else if (tipoSalvo === 'veiculo') {
                    arteVeiculoMaterial = new Image();
                    arteVeiculoMaterial.src = json.url;
                } else {
                    arteAtualMaterial = new Image();
                    arteAtualMaterial.src = json.url;
                }
                if (aviso) {
                    aviso.textContent = 'Imagem atualizada.';
                }
            }).catch(function() {
                $botao.prop('disabled', false);
                if (aviso) {
                    aviso.textContent = 'Não foi possível salvar a imagem.';
                }
            });
            };
            if (tipoSalvo === 'veiculo') {
                var telaLateralVeiculo = document.getElementById('tela-editor-veiculo-lateral');
                var telaTrasVeiculo = document.getElementById('tela-editor-cartao-verso');
                if (telaLateralVeiculo && telaTrasVeiculo) {
                    telaLateralVeiculo.toBlob(function(blobLateral) {
                        telaTrasVeiculo.toBlob(function(blobVerso) {
                            enviarImagemMaterial(blobVerso, blobLateral);
                        }, 'image/jpeg', 0.92);
                    }, 'image/jpeg', 0.92);
                    return;
                }
            }
            if (tipoSalvo === 'cartao' || tipoSalvo === 'uniforme' || tipoSalvo === 'jaqueta' || tipoSalvo === 'jaleco') {
                var telaVerso = document.getElementById('tela-editor-cartao-verso');
                if (telaVerso) {
                    telaVerso.toBlob(function(blobVerso) {
                        enviarImagemMaterial(blobVerso);
                    }, 'image/jpeg', 0.92);
                    return;
                }
            }
            enviarImagemMaterial(null);
        }, 'image/jpeg', 0.92);
    });
