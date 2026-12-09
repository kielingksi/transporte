@php
    $comandosVoz = [];

    $adicionarComandoVoz = function (array $comando) use (&$comandosVoz) {
        $comandosVoz[] = $comando;
    };

    $podeCadastro = empty($isAdmin)
        && function_exists('hasPermission')
        && hasPermission('view_cadastro');
    $podeTelecom = empty($isAdmin)
        && function_exists('hasPermission')
        && (hasPermission('view_telecom') || hasPermission('view_tratar_telecom'));
    $podeUsuarios = $podeCadastro && function_exists('hasPermission') && hasPermission('view_users');
    $podeNiveis = $podeCadastro && function_exists('hasPermission') && hasPermission('view_access_levels');

    $adicionarComandoVoz([
        'id' => 'home',
        'grupo' => 'tela',
        'rotulo' => 'Home',
        'exemplo' => 'abrir home',
        'frases' => ['home', 'inicio', 'tela inicial', 'pagina inicial'],
        'fala' => 'Abrindo a home.',
        'url' => route('home'),
        'prioridade' => 10,
    ]);

    if (Route::has('home.telefonia')) {
        $adicionarComandoVoz([
            'id' => 'telefonia',
            'grupo' => 'tela',
            'rotulo' => 'Telefonia',
            'exemplo' => 'abrir telefonia',
            'frases' => ['telefonia', 'home de telefonia', 'modulo telefonia'],
            'fala' => 'Abrindo a telefonia.',
            'url' => route('home.telefonia'),
            'prioridade' => 20,
        ]);
    }

    if ($podeTelecom && Route::has('transportadora.index')) {
        $adicionarComandoVoz([
            'id' => 'transporte',
            'grupo' => 'tela',
            'rotulo' => 'Transporte',
            'exemplo' => 'abrir transporte',
            'frases' => ['transporte', 'transportadora', 'movimentacao', 'movimentacao bancaria', 'extrato'],
            'fala' => 'Abrindo o transporte.',
            'url' => route('transportadora.index', ['consulta' => 'movimentacao']),
            'prioridade' => 20,
        ]);
        $adicionarComandoVoz([
            'id' => 'notas-fiscais',
            'grupo' => 'tela',
            'rotulo' => 'Notas fiscais',
            'exemplo' => 'abrir notas fiscais',
            'frases' => ['notas fiscais', 'nota fiscal', 'nfe'],
            'fala' => 'Abrindo as notas fiscais.',
            'clique' => '#btn-consulta-nfe-home',
            'url' => route('transportadora.index', ['consulta' => 'nfe']),
            'prioridade' => 15,
        ]);
        $adicionarComandoVoz([
            'id' => 'manifestos',
            'grupo' => 'tela',
            'rotulo' => 'Manifesto CS',
            'exemplo' => 'abrir manifesto cs',
            'frases' => ['manifestos', 'manifesto cs', 'historico de manifestos', 'historico de manifesto cs'],
            'fala' => 'Abrindo o manifesto CS.',
            'clique' => '#btn-consulta-manifestos-home',
            'url' => route('transportadora.index', ['consulta' => 'manifestos']),
            'prioridade' => 15,
        ]);
        $adicionarComandoVoz([
            'id' => 'previsao-custo',
            'grupo' => 'tela',
            'rotulo' => 'Previsão de custo',
            'exemplo' => 'abrir previsão de custo',
            'frases' => ['previsao de custo', 'previsao custo'],
            'fala' => 'Abrindo a previsão de custo.',
            'clique' => '#btn-previsao-custo-home',
            'exigirVisivel' => true,
            'url' => route('transportadora.index', ['consulta' => 'movimentacao']),
            'prioridade' => 15,
        ]);
        $adicionarComandoVoz([
            'id' => 'rh',
            'grupo' => 'tela',
            'rotulo' => 'RH',
            'exemplo' => 'abrir RH',
            'frases' => ['rh', 'recursos humanos', 'cadastro de rh'],
            'fala' => 'Abrindo o RH.',
            'url' => route('home.rh'),
            'prioridade' => 15,
        ]);
    }

    if ($podeCadastro && Route::has('home.cadastro')) {
        $adicionarComandoVoz([
            'id' => 'cadastro',
            'grupo' => 'tela',
            'rotulo' => 'Cadastro',
            'exemplo' => 'abrir cadastro',
            'frases' => ['cadastro', 'home de cadastro', 'acessos', 'menu cadastro'],
            'fala' => 'Abrindo o cadastro.',
            'url' => route('home.cadastro'),
            'prioridade' => 30,
        ]);
    }

    if ($podeUsuarios && Route::has('home.cadastro')) {
        $adicionarComandoVoz([
            'id' => 'usuarios',
            'grupo' => 'tela',
            'rotulo' => 'Usuários',
            'exemplo' => 'abrir usuários',
            'frases' => ['usuarios', 'cadastro de usuarios', 'consulta de usuarios'],
            'fala' => 'Abrindo os usuários.',
            'clique' => '#btn-cadastro-usuarios-home',
            'url' => route('home.cadastro'),
            'prioridade' => 12,
        ]);
    }

    if ($podeNiveis && Route::has('home.cadastro')) {
        $adicionarComandoVoz([
            'id' => 'niveis',
            'grupo' => 'tela',
            'rotulo' => 'Níveis de acesso',
            'exemplo' => 'abrir níveis de acesso',
            'frases' => ['niveis de acesso', 'nivel de acesso', 'niveis'],
            'fala' => 'Abrindo os níveis de acesso.',
            'clique' => '#btn-cadastro-niveis-home',
            'url' => route('home.cadastro', ['painel' => 'niveis']),
            'prioridade' => 12,
        ]);
    }

    if (Route::has('conta.troca-senha')) {
        $adicionarComandoVoz([
            'id' => 'troca-senha',
            'grupo' => 'tela',
            'rotulo' => 'Troca de senha',
            'exemplo' => 'abrir troca de senha',
            'frases' => ['troca de senha', 'trocar senha', 'alterar senha'],
            'fala' => 'Abrindo a troca de senha.',
            'url' => route('conta.troca-senha'),
            'prioridade' => 20,
        ]);
    }

    if (Route::has('home.telefonia')) {
        $adicionarComandoVoz([
            'id' => 'importar-home',
            'grupo' => 'tela',
            'rotulo' => 'Importação',
            'exemplo' => 'abrir importação',
            'frases' => ['importar', 'importacao', 'importar arquivos'],
            'fala' => 'Abrindo a importação.',
            'clique' => '#btn-importar-home',
            'aba' => ($podeTelecom && Route::has('tratar-telecom.index')) ? 'importar' : null,
            'url' => ($podeTelecom && Route::has('tratar-telecom.index'))
                ? route('tratar-telecom.index')
                : route('home.telefonia'),
            'prioridade' => 25,
        ]);
        $adicionarComandoVoz([
            'id' => 'tratar-telefonia',
            'grupo' => 'tela',
            'rotulo' => 'Tratar telefonia',
            'exemplo' => 'abrir tratar telefonia',
            'frases' => ['tratar telefonia', 'tratamento de telefonia', 'tratamento'],
            'fala' => 'Abrindo o tratamento de telefonia.',
            'clique' => '#btn-tratar-telefonia-home',
            'url' => route('home.telefonia'),
            'prioridade' => 18,
        ]);
        $adicionarComandoVoz([
            'id' => 'cadastro-telefones',
            'grupo' => 'tela',
            'rotulo' => 'Cadastro de telefones',
            'exemplo' => 'abrir cadastro de telefones',
            'frases' => ['cadastro de telefones', 'atualizar cadastro', 'telefones'],
            'fala' => 'Abrindo o cadastro de telefones.',
            'clique' => '#btn-atualizar-cadastro-home',
            'url' => route('home.telefonia'),
            'prioridade' => 16,
        ]);
        $adicionarComandoVoz([
            'id' => 'evolucao',
            'grupo' => 'tela',
            'rotulo' => 'Evolução gráfica',
            'exemplo' => 'abrir evolução gráfica',
            'frases' => ['evolucao grafica', 'evolucao', 'grafico'],
            'fala' => 'Abrindo a evolução gráfica.',
            'clique' => '#btn-evolucao-grafica-home',
            'url' => route('home.telefonia'),
            'prioridade' => 22,
        ]);
        $adicionarComandoVoz([
            'id' => 'sistemas-apoio',
            'grupo' => 'tela',
            'rotulo' => 'Sistemas de apoio',
            'exemplo' => 'abrir sistemas de apoio',
            'frases' => ['sistemas de apoio', 'sistema de apoio'],
            'fala' => 'Abrindo os sistemas de apoio.',
            'clique' => '#btn-sistemas-apoio-home',
            'url' => route('home.telefonia'),
            'prioridade' => 20,
        ]);
    }

    if ($podeTelecom && Route::has('tratar-telecom.index')) {
        $urlTelecom = route('tratar-telecom.index');
        $adicionarComandoVoz([
            'id' => 'tratar-telecom',
            'grupo' => 'tela',
            'rotulo' => 'Ferramentas de telecom',
            'exemplo' => 'abrir telecom',
            'frases' => ['tratar telecom', 'ferramentas telecom', 'telecom'],
            'fala' => 'Abrindo as ferramentas de telecom.',
            'url' => $urlTelecom,
            'prioridade' => 24,
        ]);
        $abasTelecom = [
            ['id' => 'aba-importar', 'rotulo' => 'Aba importar', 'exemplo' => 'abrir aba importar', 'frases' => ['aba importar', 'importar telecom'], 'aba' => 'importar', 'fala' => 'Abrindo a importação.'],
            ['id' => 'aba-eventos', 'rotulo' => 'Eventos', 'exemplo' => 'abrir eventos', 'frases' => ['eventos', 'aba eventos'], 'aba' => 'eventos', 'fala' => 'Abrindo os eventos.'],
            ['id' => 'aba-cadastro', 'rotulo' => 'Cadastro telecom', 'exemplo' => 'abrir cadastro telecom', 'frases' => ['cadastro telecom', 'aba cadastro'], 'aba' => 'cadastro', 'fala' => 'Abrindo o cadastro.'],
            ['id' => 'aba-processar', 'rotulo' => 'Processar', 'exemplo' => 'abrir processar', 'frases' => ['processar', 'aba processar'], 'aba' => 'processar', 'fala' => 'Abrindo o processamento.'],
            ['id' => 'aba-analisar', 'rotulo' => 'Analisar', 'exemplo' => 'abrir analisar', 'frases' => ['analisar', 'aba analisar', 'analise'], 'aba' => 'analisar', 'fala' => 'Abrindo a análise.'],
            ['id' => 'aba-historico', 'rotulo' => 'Histórico telecom', 'exemplo' => 'abrir histórico', 'frases' => ['historico', 'aba historico'], 'aba' => 'historico', 'fala' => 'Abrindo o histórico.'],
            ['id' => 'aba-relatorios', 'rotulo' => 'Relatórios', 'exemplo' => 'abrir relatórios', 'frases' => ['relatorios', 'aba relatorios', 'tela de relatorios'], 'aba' => 'relatorios', 'fala' => 'Abrindo os relatórios.'],
        ];
        foreach ($abasTelecom as $aba) {
            $adicionarComandoVoz([
                'id' => $aba['id'],
                'grupo' => 'tela',
                'rotulo' => $aba['rotulo'],
                'exemplo' => $aba['exemplo'],
                'frases' => $aba['frases'],
                'fala' => $aba['fala'],
                'aba' => $aba['aba'],
                'url' => $urlTelecom,
                'prioridade' => 28,
            ]);
        }

        $periodoVozRelatorio = ['inicio' => '', 'fim' => ''];
        try {
            $periodoVozRelatorio = \Illuminate\Support\Facades\Cache::remember('comando_voz_ultimo_vencimento', 600, function () {
                $ultimo = \Illuminate\Support\Facades\DB::table('telecom_historico_contas')->max('data_vencimento');
                if (!$ultimo) {
                    $hoje = now();
                    return [
                        'inicio' => $hoje->copy()->startOfMonth()->toDateString(),
                        'fim' => $hoje->copy()->endOfMonth()->toDateString(),
                    ];
                }
                $data = \Illuminate\Support\Carbon::parse($ultimo)->toDateString();
                return ['inicio' => $data, 'fim' => $data];
            });
        } catch (\Throwable $e) {
            $hoje = now();
            $periodoVozRelatorio = [
                'inicio' => $hoje->copy()->startOfMonth()->toDateString(),
                'fim' => $hoje->copy()->endOfMonth()->toDateString(),
            ];
        }

        $adicionarComandoVoz([
            'id' => 'relatorio-resumo',
            'grupo' => 'relatorio',
            'rotulo' => 'Resumo de fechamento',
            'exemplo' => 'gerar relatório de fechamento',
            'frases' => ['gerar relatorio', 'relatorio de fechamento', 'resumo fechamento', 'resumo de fechamento', 'relatorio telecom'],
            'fala' => 'Gerando o relatório de fechamento.',
            'aba' => 'relatorios',
            'clique' => '#btn-gerar-exportacao-relatorio',
            'periodoInicio' => '#filtro-vencimento-inicio-relatorio',
            'periodoFim' => '#filtro-vencimento-fim-relatorio',
            'periodoInicioValor' => $periodoVozRelatorio['inicio'] ?? '',
            'periodoFimValor' => $periodoVozRelatorio['fim'] ?? '',
            'exportacaoDireta' => true,
            'url' => Route::has('gestao-empresa.index') ? route('gestao-empresa.index') : $urlTelecom,
            'prioridade' => 8,
        ]);
        $adicionarComandoVoz([
            'id' => 'arquivo-integracao',
            'grupo' => 'relatorio',
            'rotulo' => 'Arquivo de integração',
            'exemplo' => 'gerar arquivo de integração',
            'frases' => ['arquivo de integracao', 'arquivo integracao'],
            'fala' => 'Gerando o arquivo de integração.',
            'aba' => 'processar',
            'campo' => '#tipo-exportacao-processar',
            'valor' => 'arquivo_integracao',
            'clique' => '#btn-gerar-exportacao',
            'periodoInicio' => '#filtro-vencimento-inicio-processar',
            'periodoFim' => '#filtro-vencimento-fim-processar',
            'periodoInicioValor' => $periodoVozRelatorio['inicio'] ?? '',
            'periodoFimValor' => $periodoVozRelatorio['fim'] ?? '',
            'exportacaoDireta' => true,
            'url' => $urlTelecom,
            'prioridade' => 8,
        ]);
        $adicionarComandoVoz([
            'id' => 'fechamento-processar',
            'grupo' => 'relatorio',
            'rotulo' => 'Fechamento do processamento',
            'exemplo' => 'gerar fechamento do processamento',
            'frases' => ['fechamento do processamento', 'exportar processamento'],
            'fala' => 'Gerando o fechamento do processamento.',
            'aba' => 'processar',
            'campo' => '#tipo-exportacao-processar',
            'valor' => 'relatorio_fechamento',
            'clique' => '#btn-gerar-exportacao',
            'periodoInicio' => '#filtro-vencimento-inicio-processar',
            'periodoFim' => '#filtro-vencimento-fim-processar',
            'periodoInicioValor' => $periodoVozRelatorio['inicio'] ?? '',
            'periodoFimValor' => $periodoVozRelatorio['fim'] ?? '',
            'exportacaoDireta' => true,
            'url' => $urlTelecom,
            'prioridade' => 8,
        ]);
    }

    if ($podeUsuarios && function_exists('hasPermission') && hasPermission('export_users') && Route::has('home.cadastro')) {
        $adicionarComandoVoz([
            'id' => 'exportar-usuarios',
            'grupo' => 'relatorio',
            'rotulo' => 'Exportar usuários',
            'exemplo' => 'exportar usuários',
            'frases' => ['exportar usuarios', 'relatorio de usuarios', 'baixar usuarios'],
            'fala' => 'Exportando o cadastro de usuários.',
            'clique' => 'a[data-arquivo="cadastro_de_usuarios.csv"]',
            'exportacaoDireta' => true,
            'url' => route('home.cadastro'),
            'prioridade' => 10,
        ]);
    }

    if ($podeNiveis && function_exists('hasPermission') && hasPermission('export_access_levels') && Route::has('home.cadastro')) {
        $adicionarComandoVoz([
            'id' => 'exportar-niveis',
            'grupo' => 'relatorio',
            'rotulo' => 'Exportar níveis',
            'exemplo' => 'exportar níveis de acesso',
            'frases' => ['exportar niveis', 'relatorio de niveis', 'baixar niveis'],
            'fala' => 'Exportando os níveis de acesso.',
            'clique' => 'a[data-arquivo="niveis_de_acesso.csv"]',
            'exportacaoDireta' => true,
            'url' => route('home.cadastro', ['painel' => 'niveis']),
            'prioridade' => 10,
        ]);
    }

    $adicionarComandoVoz([
        'id' => 'pdf-extrato',
        'grupo' => 'relatorio',
        'rotulo' => 'PDF do extrato',
        'exemplo' => 'gerar PDF do extrato',
        'frases' => ['pdf do extrato', 'pdf extrato', 'pdf da movimentacao', 'pdf bancario'],
        'fala' => 'Gerando o PDF do extrato.',
        'clique' => '#btn-gerar-pdf-mov-historico-home',
        'exigirVisivel' => true,
        'somenteTelaAtual' => true,
        'avisoOculto' => 'Consulte a movimentação primeiro. O PDF do extrato aparece depois da consulta.',
        'prioridade' => 6,
    ]);
    $adicionarComandoVoz([
        'id' => 'pdf-gestor',
        'grupo' => 'relatorio',
        'rotulo' => 'PDF gestor',
        'exemplo' => 'gerar PDF gestor',
        'frases' => ['pdf gestor', 'pdf do gestor'],
        'fala' => 'Gerando o PDF gestor.',
        'clique' => '#btn-gerar-pdf-evento-historico-home',
        'exigirVisivel' => true,
        'somenteTelaAtual' => true,
        'avisoOculto' => 'Consulte o histórico de tratamento primeiro. O PDF gestor aparece depois da consulta.',
        'prioridade' => 6,
    ]);
    $adicionarComandoVoz([
        'id' => 'pdf-usuario',
        'grupo' => 'relatorio',
        'rotulo' => 'PDF usuário',
        'exemplo' => 'gerar PDF usuário',
        'frases' => ['pdf usuario', 'pdf do usuario', 'pdf user'],
        'fala' => 'Gerando o PDF usuário.',
        'clique' => '#btn-gerar-pdf-evento-user-home',
        'exigirVisivel' => true,
        'somenteTelaAtual' => true,
        'avisoOculto' => 'Consulte o histórico de tratamento primeiro. O PDF usuário aparece depois da consulta.',
        'prioridade' => 6,
    ]);
    $adicionarComandoVoz([
        'id' => 'pdf-evolucao',
        'grupo' => 'relatorio',
        'rotulo' => 'PDF da evolução',
        'exemplo' => 'gerar PDF da evolução',
        'frases' => ['pdf da evolucao', 'pdf evolucao', 'pdf do grafico'],
        'fala' => 'Gerando o PDF da evolução gráfica.',
        'clique' => '#btn-gerar-pdf-evolucao-home',
        'exigirVisivel' => true,
        'somenteTelaAtual' => true,
        'avisoOculto' => 'Abra a evolução gráfica primeiro para gerar o PDF.',
        'prioridade' => 6,
    ]);
    $adicionarComandoVoz([
        'id' => 'pdf-disponivel',
        'grupo' => 'relatorio',
        'rotulo' => 'PDF disponível',
        'exemplo' => 'gerar PDF',
        'frases' => ['pdf'],
        'fala' => 'Gerando o PDF.',
        'especial' => 'pdf',
        'prioridade' => 40,
    ]);
    $adicionarComandoVoz([
        'id' => 'excel-movimentacao',
        'grupo' => 'relatorio',
        'rotulo' => 'Excel da movimentação',
        'exemplo' => 'exportar excel',
        'frases' => ['excel', 'exportar excel', 'planilha', 'excel da movimentacao'],
        'fala' => 'Exportando a consulta para Excel.',
        'clique' => '#btn-exportar-mov-excel',
        'exportacaoDireta' => true,
        'exigirVisivel' => true,
        'somenteTelaAtual' => true,
        'avisoOculto' => 'Consulte a movimentação primeiro. A exportação para Excel aparece depois da consulta.',
        'prioridade' => 12,
    ]);
    $adicionarComandoVoz([
        'id' => 'voltar',
        'grupo' => 'tela',
        'rotulo' => 'Voltar',
        'exemplo' => 'voltar',
        'frases' => ['voltar', 'retornar', 'tela anterior'],
        'fala' => 'Voltando.',
        'especial' => 'voltar',
        'prioridade' => 5,
    ]);
    $adicionarComandoVoz([
        'id' => 'menu-mostrar',
        'grupo' => 'tela',
        'rotulo' => 'Mostrar menu',
        'exemplo' => 'mostrar menu',
        'frases' => ['mostrar menu', 'ativar menu', 'menu lateral'],
        'fala' => 'Menu lateral ativado.',
        'especial' => 'menu',
        'valor' => true,
        'prioridade' => 8,
    ]);
    $adicionarComandoVoz([
        'id' => 'menu-ocultar',
        'grupo' => 'tela',
        'rotulo' => 'Ocultar menu',
        'exemplo' => 'ocultar menu',
        'frases' => ['ocultar menu', 'esconder menu', 'fechar menu'],
        'fala' => 'Menu lateral ocultado.',
        'especial' => 'menu',
        'valor' => false,
        'prioridade' => 8,
    ]);
    $adicionarComandoVoz([
        'id' => 'ajuda',
        'grupo' => 'tela',
        'rotulo' => 'Ajuda',
        'exemplo' => 'ajuda',
        'frases' => ['ajuda', 'comandos', 'o que posso falar'],
        'fala' => 'Diga o nome da tela, como telefonia ou transporte, ou peça um relatório, como gerar relatório de fechamento.',
        'especial' => 'ajuda',
        'prioridade' => 4,
    ]);
    $adicionarComandoVoz([
        'id' => 'parar',
        'grupo' => 'tela',
        'rotulo' => 'Parar',
        'exemplo' => 'parar',
        'frases' => ['parar', 'cancelar', 'parar escuta'],
        'fala' => 'Escuta encerrada.',
        'especial' => 'parar',
        'prioridade' => 1,
    ]);
@endphp

<style>
    .comando-voz {
        position: fixed;
        right: 18px;
        bottom: 72px;
        z-index: 1045;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 10px;
        font-family: "Source Sans Pro", sans-serif;
    }

    .comando-voz-mic {
        width: 58px;
        height: 58px;
        border-radius: 50%;
        border: 2px solid #ffe066;
        background: #000080;
        color: #ffe066;
        box-shadow: 0 8px 18px rgba(0, 0, 0, 0.35);
        font-size: 22px;
    }

    .comando-voz-mic.ouvindo {
        background: #8b1e1e;
        color: #ffffff;
        border-color: #ff8a8a;
        animation: comando-voz-pulso 1s ease-in-out infinite;
    }

    .comando-voz-painel {
        width: min(360px, calc(100vw - 28px));
        max-height: min(62vh, 520px);
        overflow: auto;
        background: #152238;
        color: #ffffff;
        border: 2px solid #7eb6ff;
        border-radius: 12px;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.4);
        padding: 14px 14px 12px;
    }

    .comando-voz-cabecalho {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 8px;
    }

    .comando-voz-cabecalho strong {
        color: #ffe066;
        font-size: 1rem;
    }

    .comando-voz-fechar {
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: #ffffff;
        font-size: 24px;
        line-height: 1;
    }

    .comando-voz-status,
    .comando-voz-ouvido {
        margin: 0 0 8px;
        font-size: 0.95rem;
        line-height: 1.35;
    }

    .comando-voz-ouvido {
        min-height: 1.2em;
        color: #ffe066;
        font-weight: 700;
    }

    .comando-voz-continuo {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0 0 10px;
        font-size: 0.92rem;
        font-weight: 700;
    }

    .comando-voz-continuo input {
        width: 18px;
        height: 18px;
    }

    .comando-voz-grupo {
        margin: 10px 0 4px;
        color: #7eb6ff;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    .comando-voz-exemplos {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .comando-voz-exemplo {
        border: 1px solid #3d5578;
        background: #0b1220;
        color: #ffffff;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 0.82rem;
        font-weight: 700;
    }

    .comando-voz-aviso {
        margin: 8px 0 0;
        color: #d6e4ff;
        font-size: 0.82rem;
    }

    @keyframes comando-voz-pulso {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.06); }
    }

    @media (max-width: 576px) {
        .comando-voz {
            right: 10px;
            bottom: 64px;
        }
    }
</style>

<div class="comando-voz" id="comando-voz">
    <section class="comando-voz-painel" id="comando-voz-painel" hidden aria-label="Comandos de voz">
        <div class="comando-voz-cabecalho">
            <strong><i class="fas fa-microphone me-1"></i> Comando de voz</strong>
            <button type="button" class="comando-voz-fechar" id="comando-voz-fechar" aria-label="Fechar painel de voz">&times;</button>
        </div>
        <p class="comando-voz-status" id="comando-voz-status">Toque no microfone e diga a tela ou o relatório.</p>
        <p class="comando-voz-ouvido" id="comando-voz-ouvido" aria-live="polite"></p>
        <label class="comando-voz-continuo" for="comando-voz-continuo">
            <input type="checkbox" id="comando-voz-continuo">
            Escuta contínua
        </label>
        <div id="comando-voz-lista"></div>
        <p class="comando-voz-aviso">Use Chrome ou Edge. O navegador pede permissão para o microfone.</p>
    </section>
    <button type="button" class="comando-voz-mic" id="comando-voz-mic" aria-pressed="false" title="Ativar comando de voz">
        <i class="fas fa-microphone" aria-hidden="true"></i>
        <span class="sr-only">Comando de voz</span>
    </button>
</div>

<script>
(function() {
    var comandos = @json($comandosVoz);
    var chaveContinuo = 'comandoVozContinuo';
    var chavePendente = 'comandoVozPendente';
    var painel = document.getElementById('comando-voz-painel');
    var botao = document.getElementById('comando-voz-mic');
    var statusEl = document.getElementById('comando-voz-status');
    var ouvidoEl = document.getElementById('comando-voz-ouvido');
    var continuoEl = document.getElementById('comando-voz-continuo');
    var listaEl = document.getElementById('comando-voz-lista');
    var fecharEl = document.getElementById('comando-voz-fechar');
    var Reconhecimento = window.SpeechRecognition || window.webkitSpeechRecognition;
    var reconhecimento = null;
    var ouvindo = false;
    var querOuvir = false;
    var falando = false;
    var ultimoTexto = '';
    var ultimoEm = 0;
    var reiniciarTimer = null;

    function normalizar(texto) {
        return String(texto || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function preparar(texto) {
        var n = normalizar(texto);
        var lideres = ['por favor', 'quero', 'pode', 'poderia', 'favor', 'abrir', 'abre', 'abra', 'ir', 'va', 'vamos', 'navegar', 'para', 'pra', 'acessar', 'acesse', 'mostrar', 'mostra', 'exibir', 'solicitar', 'o', 'a', 'os', 'as', 'um', 'uma', 'me'];
        var mudou = true;
        while (mudou) {
            mudou = false;
            for (var i = 0; i < lideres.length; i++) {
                var prefixo = lideres[i];
                if (n === prefixo || n.indexOf(prefixo + ' ') === 0) {
                    n = n.substring(prefixo.length).trim();
                    mudou = true;
                    break;
                }
            }
        }
        n = n.replace(/\b(de|da|do|das|dos|para|pra)\b/g, ' ');
        return n.replace(/\s+/g, ' ').trim();
    }

    function contemFrase(texto, frase) {
        if (!frase) {
            return false;
        }
        if (texto === frase) {
            return true;
        }
        if (frase.length < 4) {
            return false;
        }
        var escapada = frase.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        return new RegExp('(^|\\s)' + escapada + '(\\s|$)').test(texto);
    }

    function tamanhoFrase(comando, texto) {
        var melhor = 0;
        (comando.frases || []).forEach(function(frase) {
            var preparada = preparar(frase);
            if (contemFrase(texto, preparada) && preparada.length > melhor) {
                melhor = preparada.length;
            }
        });
        return melhor;
    }

    function estaVisivel(el) {
        if (!el) {
            return false;
        }
        if (el.closest('.d-none')) {
            return false;
        }
        var estilo = window.getComputedStyle(el);
        return estilo.display !== 'none' && estilo.visibility !== 'hidden';
    }

    function podeAgirAqui(comando) {
        if (comando.especial) {
            return true;
        }
        if (comando.aba && document.querySelector('.tab-button[data-tab="' + comando.aba + '"]')) {
            return true;
        }
        if (comando.clique) {
            var alvo = document.querySelector(comando.clique);
            if (alvo && (!comando.exigirVisivel || estaVisivel(alvo))) {
                return true;
            }
        }
        if (comando.campo && document.querySelector(comando.campo)) {
            return true;
        }
        return false;
    }

    function mesmaPagina(url) {
        try {
            var destino = new URL(url, window.location.origin);
            var atual = new URL(window.location.href);
            if (destino.pathname.replace(/\/$/, '') !== atual.pathname.replace(/\/$/, '')) {
                return false;
            }
            var iguais = true;
            destino.searchParams.forEach(function(valor, chave) {
                if (atual.searchParams.get(chave) !== valor) {
                    iguais = false;
                }
            });
            return iguais;
        } catch (e) {
            return false;
        }
    }

    function definirStatus(texto) {
        statusEl.textContent = texto;
    }

    function falar(texto, aoFinal) {
        function concluir() {
            falando = false;
            if (aoFinal) {
                aoFinal();
            }
        }
        if (!window.speechSynthesis || !texto) {
            concluir();
            return;
        }
        falando = true;
        window.speechSynthesis.cancel();
        var frase = new SpeechSynthesisUtterance(texto);
        frase.lang = 'pt-BR';
        frase.rate = 1.05;
        var voz = window.speechSynthesis.getVoices().filter(function(item) {
            return item.lang && item.lang.toLowerCase().indexOf('pt') === 0;
        })[0];
        if (voz) {
            frase.voice = voz;
        }
        frase.onend = concluir;
        frase.onerror = concluir;
        window.speechSynthesis.speak(frase);
    }

    function encontrarComando(texto) {
        var preparado = preparar(texto);
        if (!preparado) {
            return null;
        }
        var candidatos = [];
        comandos.forEach(function(comando) {
            var tamanho = tamanhoFrase(comando, preparado);
            if (tamanho > 0) {
                candidatos.push({ comando: comando, tamanho: tamanho });
            }
        });
        candidatos.sort(function(a, b) {
            if (b.tamanho !== a.tamanho) {
                return b.tamanho - a.tamanho;
            }
            var localA = podeAgirAqui(a.comando) ? 1 : 0;
            var localB = podeAgirAqui(b.comando) ? 1 : 0;
            if (localB !== localA) {
                return localB - localA;
            }
            return (a.comando.prioridade || 50) - (b.comando.prioridade || 50);
        });
        return candidatos.length ? candidatos[0].comando : null;
    }

    function comandoPorId(id) {
        for (var i = 0; i < comandos.length; i++) {
            if (comandos[i].id === id) {
                return comandos[i];
            }
        }
        return null;
    }

    function definirValor(seletor, valor) {
        var campo = document.querySelector(seletor);
        if (!campo) {
            return false;
        }
        campo.value = valor;
        campo.dispatchEvent(new Event('change', { bubbles: true }));
        if (window.jQuery) {
            window.jQuery(campo).trigger('change');
        }
        return true;
    }

    function acaoVoltar() {
        var botoes = document.querySelectorAll('a.btn, button.btn');
        for (var i = 0; i < botoes.length; i++) {
            var texto = (botoes[i].textContent || '').toLowerCase();
            if ((texto.indexOf('retornar') !== -1 || texto.indexOf('voltar') !== -1) && estaVisivel(botoes[i])) {
                botoes[i].click();
                return;
            }
        }
        window.history.back();
    }

    function acaoMenu(ativo) {
        var caixa = document.getElementById('chk-ativar-menu-lateral');
        document.body.classList.toggle('menu-lateral-oculto', !ativo);
        if (caixa) {
            caixa.checked = !!ativo;
        }
        try {
            localStorage.setItem('menuLateralAtivo', ativo ? '1' : '0');
        } catch (e) {}
    }

    function acaoPdf() {
        var ids = [
            'btn-gerar-pdf-mov-historico-home',
            'btn-gerar-pdf-evento-historico-home',
            'btn-gerar-pdf-evento-user-home',
            'btn-gerar-pdf-evolucao-home'
        ];
        var visiveis = ids.map(function(id) {
            return document.getElementById(id);
        }).filter(function(el) {
            return estaVisivel(el);
        });
        if (visiveis.length === 1) {
            visiveis[0].click();
            return 'Gerando o PDF disponível nesta tela.';
        }
        if (visiveis.length > 1) {
            return 'Há mais de um PDF nesta tela. Diga PDF do extrato, PDF gestor, PDF usuário ou PDF da evolução.';
        }
        return 'Nenhum PDF está disponível agora. Abra a consulta ou a evolução gráfica antes.';
    }

    function executarEspecial(comando) {
        if (comando.especial === 'parar') {
            querOuvir = false;
            pararEscuta();
            return comando.fala;
        }
        if (comando.especial === 'ajuda') {
            painel.hidden = false;
            return comando.fala;
        }
        if (comando.especial === 'voltar') {
            acaoVoltar();
            return comando.fala;
        }
        if (comando.especial === 'menu') {
            acaoMenu(!!comando.valor);
            return comando.fala;
        }
        if (comando.especial === 'pdf') {
            return acaoPdf();
        }
        return '';
    }

    function isoData(data) {
        var mes = String(data.getMonth() + 1).padStart(2, '0');
        var dia = String(data.getDate()).padStart(2, '0');
        return data.getFullYear() + '-' + mes + '-' + dia;
    }

    function formatarDataBr(iso) {
        var partes = String(iso || '').split('-');
        if (partes.length !== 3) {
            return iso;
        }
        return partes[2] + '/' + partes[1] + '/' + partes[0];
    }

    function preencherPeriodoRelatorio(comando) {
        if (!comando.periodoInicio || !comando.periodoFim) {
            return '';
        }
        var inicio = comando.periodoInicioValor;
        var fim = comando.periodoFimValor;
        if (!inicio || !fim) {
            var agora = new Date();
            inicio = isoData(new Date(agora.getFullYear(), agora.getMonth(), 1));
            fim = isoData(new Date(agora.getFullYear(), agora.getMonth() + 1, 0));
        }
        var preencheu = false;
        document.querySelectorAll(comando.periodoInicio).forEach(function(campo) {
            if (!campo.value) {
                campo.value = inicio;
                preencheu = true;
            }
        });
        document.querySelectorAll(comando.periodoFim).forEach(function(campo) {
            if (!campo.value) {
                campo.value = fim;
                preencheu = true;
            }
        });
        if (!preencheu) {
            return '';
        }
        if (inicio === fim) {
            return ' Período usado: ' + formatarDataBr(inicio) + '.';
        }
        return ' Período usado: ' + formatarDataBr(inicio) + ' a ' + formatarDataBr(fim) + '.';
    }

    function marcarExportacaoDireta() {
        window.__vozExportacaoDireta = true;
        if (!window.ProgressoExportacao || window.ProgressoExportacao.__envolvidoVoz) {
            return;
        }
        var original = window.ProgressoExportacao.executar.bind(window.ProgressoExportacao);
        window.ProgressoExportacao.executar = function(opcoes) {
            opcoes = opcoes || {};
            if (window.__vozExportacaoDireta && opcoes.tipo !== 'pdf') {
                opcoes.direto = true;
                window.__vozExportacaoDireta = false;
            }
            return original(opcoes);
        };
        window.ProgressoExportacao.__envolvidoVoz = true;
    }

    function possuiClique(alvo) {
        if (!window.jQuery || !alvo) {
            return true;
        }
        var eventos = window.jQuery._data(alvo, 'events');
        if (eventos && eventos.click && eventos.click.length) {
            return true;
        }
        var documento = window.jQuery._data(document, 'events');
        if (!documento || !documento.click || !alvo.id) {
            return false;
        }
        return documento.click.some(function(handler) {
            return handler.selector && handler.selector.indexOf(alvo.id) !== -1;
        });
    }

    function clicarRelatorio(seletor, tentativas) {
        var alvo = document.querySelector(seletor);
        if (!alvo) {
            falar('Não encontrei o botão deste relatório nesta tela.');
            return;
        }
        if (possuiClique(alvo) || tentativas <= 0) {
            alvo.click();
            return;
        }
        window.setTimeout(function() {
            clicarRelatorio(seletor, tentativas - 1);
        }, 60);
    }
    function clicarAlvo(comando, apenasLocal) {
        var abaAtiva = false;
        if (comando.aba) {
            var painelAba = document.querySelector('#tab-' + comando.aba);
            abaAtiva = !!(painelAba && painelAba.classList.contains('active'));
            if (!abaAtiva) {
                var aba = document.querySelector('.tab-button[data-tab="' + comando.aba + '"]');
                if (aba) {
                    aba.click();
                } else if (apenasLocal && !comando.clique) {
                    falar('Não encontrei essa tela aqui.');
                    return;
                }
            }
        }

        window.setTimeout(function() {
            if (comando.campo && comando.valor) {
                definirValor(comando.campo, comando.valor);
            }
            var complemento = preencherPeriodoRelatorio(comando);
            if (complemento) {
                definirStatus((comando.fala || 'Gerando o relatório.') + complemento);
            }
            if (!comando.clique) {
                return;
            }
            var alvo = document.querySelector(comando.clique);
            if (!alvo) {
                if (!comando.aba) {
                    falar('Não encontrei o botão desta ação nesta tela.');
                }
                return;
            }
            if (comando.exigirVisivel && !estaVisivel(alvo)) {
                falar(comando.avisoOculto || 'Essa ação ainda não está disponível nesta tela.');
                return;
            }
            if (comando.exportacaoDireta) {
                marcarExportacaoDireta();
                clicarRelatorio(comando.clique, 8);
                return;
            }
            alvo.click();
        }, comando.aba && !abaAtiva ? 120 : 0);
    }

    function executar(comando, apenasLocal) {
        if (!comando) {
            falar('Não entendi. Diga ajuda para ouvir exemplos.');
            definirStatus('Comando não reconhecido.');
            return;
        }

        if (comando.especial) {
            var mensagem = executarEspecial(comando);
            definirStatus(mensagem);
            falar(mensagem, function() {
                if (comando.especial !== 'parar') {
                    retomarEscuta();
                }
            });
            return;
        }

        if (comando.clique && comando.exigirVisivel) {
            var existente = document.querySelector(comando.clique);
            if (existente && !estaVisivel(existente) && (comando.somenteTelaAtual || !comando.url || mesmaPagina(comando.url))) {
                var avisoOculto = comando.avisoOculto || 'Essa ação ainda não está disponível nesta tela.';
                definirStatus(avisoOculto);
                falar(avisoOculto, retomarEscuta);
                return;
            }
        }

        if (podeAgirAqui(comando)) {
            definirStatus(comando.fala);
            falar(comando.fala, retomarEscuta);
            clicarAlvo(comando, true);
            return;
        }

        if (apenasLocal) {
            if (comando.url && mesmaPagina(comando.url) && !comando.clique && !comando.aba && !comando.campo) {
                definirStatus(comando.fala);
                return;
            }
            var avisoLocal = comando.avisoOculto || 'Não encontrei essa ação nesta tela.';
            definirStatus(avisoLocal);
            falar(avisoLocal, retomarEscuta);
            return;
        }

        if (comando.somenteTelaAtual || !comando.url || mesmaPagina(comando.url)) {
            var aviso = comando.avisoOculto || (mesmaPagina(comando.url) ? 'Você já está nesta tela.' : 'Não encontrei essa ação nesta tela.');
            definirStatus(aviso);
            falar(aviso, retomarEscuta);
            return;
        }

        var temAcaoDepois = !!(comando.clique || comando.aba || comando.campo);
        if (temAcaoDepois) {
            try {
                sessionStorage.setItem(chavePendente, JSON.stringify({ id: comando.id, em: Date.now() }));
            } catch (e) {}
        }
        querOuvir = false;
        pararEscuta();
        definirStatus(comando.fala);
        falar(comando.fala);
        window.location.href = comando.url;
    }

    function interpretar(texto) {
        var preparado = preparar(texto);
        var agora = Date.now();
        if (!preparado || (preparado === ultimoTexto && agora - ultimoEm < 1600)) {
            return;
        }
        ultimoTexto = preparado;
        ultimoEm = agora;
        ouvidoEl.textContent = texto;
        executar(encontrarComando(texto), false);
    }

    function pararEscuta() {
        ouvindo = false;
        botao.classList.remove('ouvindo');
        botao.setAttribute('aria-pressed', 'false');
        if (reiniciarTimer) {
            window.clearTimeout(reiniciarTimer);
            reiniciarTimer = null;
        }
        if (reconhecimento) {
            try {
                reconhecimento.onend = null;
                reconhecimento.stop();
            } catch (e) {}
        }
    }

    function retomarEscuta() {
        if (continuoEl.checked && querOuvir && !painel.hidden) {
            reiniciarTimer = window.setTimeout(iniciarEscuta, 350);
        }
    }

    function iniciarEscuta() {
        if (!Reconhecimento) {
            painel.hidden = false;
            definirStatus('Este navegador não reconhece voz. Abra o sistema no Chrome ou no Edge.');
            return;
        }
        if (!reconhecimento) {
            reconhecimento = new Reconhecimento();
            reconhecimento.lang = 'pt-BR';
            reconhecimento.interimResults = true;
            reconhecimento.continuous = false;
            reconhecimento.onresult = function(evento) {
                var texto = '';
                var finalizado = false;
                for (var i = evento.resultIndex; i < evento.results.length; i++) {
                    texto += evento.results[i][0].transcript;
                    if (evento.results[i].isFinal) {
                        finalizado = true;
                    }
                }
                ouvidoEl.textContent = texto;
                if (finalizado) {
                    interpretar(texto);
                }
            };
            reconhecimento.onerror = function(evento) {
                if (evento.error === 'not-allowed' || evento.error === 'service-not-allowed') {
                    definirStatus('Permita o uso do microfone para navegar por voz.');
                    querOuvir = false;
                } else if (evento.error === 'no-speech') {
                    definirStatus('Não ouvi nada. Fale de novo.');
                } else if (evento.error !== 'aborted') {
                    definirStatus('Não foi possível ouvir agora. Tente outra vez.');
                }
            };
            reconhecimento.onend = function() {
                ouvindo = false;
                botao.classList.remove('ouvindo');
                botao.setAttribute('aria-pressed', 'false');
                if (!falando && continuoEl.checked && querOuvir && !painel.hidden) {
                    retomarEscuta();
                }
            };
        }

        try {
            reconhecimento.start();
            ouvindo = true;
            querOuvir = true;
            botao.classList.add('ouvindo');
            botao.setAttribute('aria-pressed', 'true');
            definirStatus('Ouvindo. Diga a tela ou o relatório.');
        } catch (e) {
            if (!ouvindo) {
                definirStatus('A escuta já está ativa.');
            }
        }
    }

    function montarLista() {
        var grupos = [
            { id: 'tela', titulo: 'Telas' },
            { id: 'relatorio', titulo: 'Relatórios' }
        ];
        listaEl.innerHTML = '';
        grupos.forEach(function(grupo) {
            var itens = comandos.filter(function(comando) {
                return comando.grupo === grupo.id && comando.exemplo && comando.especial !== 'parar' && comando.especial !== 'ajuda' && comando.especial !== 'pdf';
            });
            if (!itens.length) {
                return;
            }
            var titulo = document.createElement('div');
            titulo.className = 'comando-voz-grupo';
            titulo.textContent = grupo.titulo;
            var faixa = document.createElement('div');
            faixa.className = 'comando-voz-exemplos';
            itens.forEach(function(comando) {
                var exemplo = document.createElement('button');
                exemplo.type = 'button';
                exemplo.className = 'comando-voz-exemplo';
                exemplo.textContent = comando.exemplo;
                exemplo.addEventListener('click', function() {
                    ouvidoEl.textContent = comando.exemplo;
                    executar(comando, false);
                });
                faixa.appendChild(exemplo);
            });
            listaEl.appendChild(titulo);
            listaEl.appendChild(faixa);
        });
    }

    function consumirPendente() {
        var bruto = null;
        try {
            bruto = sessionStorage.getItem(chavePendente);
            sessionStorage.removeItem(chavePendente);
        } catch (e) {}
        if (!bruto) {
            return;
        }
        var dados = null;
        try {
            dados = JSON.parse(bruto);
        } catch (e) {
            return;
        }
        if (!dados || !dados.id || Date.now() - dados.em > 20000) {
            return;
        }
        var comando = comandoPorId(dados.id);
        if (!comando) {
            return;
        }
        window.setTimeout(function() {
            executar(comando, true);
        }, 200);
    }

    botao.addEventListener('click', function() {
        painel.hidden = false;
        if (ouvindo) {
            querOuvir = false;
            pararEscuta();
            definirStatus('Escuta pausada.');
            return;
        }
        iniciarEscuta();
    });

    fecharEl.addEventListener('click', function() {
        querOuvir = false;
        pararEscuta();
        painel.hidden = true;
    });

    continuoEl.addEventListener('change', function() {
        try {
            localStorage.setItem(chaveContinuo, continuoEl.checked ? '1' : '0');
        } catch (e) {}
        if (continuoEl.checked && !ouvindo && !painel.hidden) {
            iniciarEscuta();
        }
    });

    try {
        continuoEl.checked = localStorage.getItem(chaveContinuo) === '1';
    } catch (e) {}

    if (window.speechSynthesis) {
        window.speechSynthesis.onvoiceschanged = function() {};
    }

    montarLista();
    consumirPendente();
})();
</script>
