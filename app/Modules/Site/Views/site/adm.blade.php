<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Adm Site — KSI Transporte</title>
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
        .painel { display: none; }
        .painel.visivel { display: block; }
        .intro { margin: 0 0 14px; color: #d5e2f7; }
        .ok { margin: 0 0 14px; color: #b7f7c8; font-weight: 700; }
        .erro { margin: 0 0 14px; color: #ffb4a2; font-weight: 700; }
        label { display: block; font-weight: 700; margin: 14px 0 6px; }
        input[type="text"], textarea { width: 100%; border: 1px solid var(--line); border-radius: 10px; background: #071a4a; color: #fff; font: inherit; padding: 10px 12px; }
        textarea { min-height: 90px; resize: vertical; }
        input[type="file"] { color: #d5e2f7; }
        .preview { display: block; max-width: 100%; height: auto; margin-top: 8px; border-radius: 8px; background: #fff; }
        .preview-logo { width: calc(100% / 7); max-width: 180px; height: 96px; object-fit: contain; padding: 8px; background: #071a4a; }
        .remover { display: flex; align-items: center; gap: 8px; font-weight: 600; margin-top: 8px; }
        .aviso-logos { margin: 0 0 8px; color: #d5e2f7; }
        .veiculos-opcoes { display: flex; flex-wrap: wrap; gap: 14px; }
        .veiculos-opcoes label { display: flex; align-items: center; gap: 8px; margin: 0; font-weight: 600; }
        .veiculos-opcoes img { height: 18px; width: auto; background: #071a4a; border-radius: 4px; padding: 4px 6px; }
        .acoes { display: flex; gap: 10px; margin-top: 16px; }
        @media (max-width: 760px) {
            .casca { flex-direction: column; }
            .menu-lateral { width: auto; flex-basis: auto; flex-direction: row; flex-wrap: wrap; border-right: 0; border-bottom: 3px solid var(--orange); }
        }
    </style>
</head>
<body>
    <div class="casca">
        @include('site.menu')
        <div class="miolo">
            <header class="topo">
                <div class="topo-interno">
                    <h1>Adm Site</h1>
                    <form method="post" action="{{ route('site.acesso.sair') }}">
                        @csrf
                        <button class="btn" type="submit">Sair</button>
                    </form>
                </div>
            </header>
            <main class="bloco">
                <p class="intro">Edite o texto e as imagens de cada seção do site. O menu superior usa estes mesmos nomes.</p>
                @if(session('ok'))
                    <p class="ok">{{ session('ok') }}</p>
                @endif
                @if($errors->any())
                    <p class="erro">{{ $errors->first() }}</p>
                @endif
                <div class="consulta">
                <div class="abas" role="tablist">
                    @foreach($secoes as $id => $secao)
                        <button type="button" class="aba {{ $aba === $id ? 'ativa' : '' }}" data-aba="{{ $id }}" role="tab" aria-selected="{{ $aba === $id ? 'true' : 'false' }}">{{ $secao['nome'] }}</button>
                    @endforeach
                </div>
                <div class="moldura">
                @foreach($secoes as $id => $secao)
                    <section class="painel {{ $aba === $id ? 'visivel' : '' }}" id="painel-{{ $id }}">
                        <form method="post" action="{{ route('site.adm.salvar') }}" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="secao" value="{{ $id }}">
                            @if($id === 'parceiros')
                                <p class="aviso-logos">Envie cada logo separadamente, até 7. Abaixo de cada logo, marque caminhão, avião, ônibus ou mais de um. No site o ícone fica pequeno, na base do logo.</p>
                            @endif
                            @foreach($secao['campos'] as $campo)
                                <label for="campo-{{ str_replace('.', '-', $campo['chave']) }}">{{ $campo['rotulo'] }}</label>
                                @if($campo['tipo'] === 'imagem')
                                    <input id="campo-{{ str_replace('.', '-', $campo['chave']) }}" type="file" name="imagens[{{ $campo['chave'] }}]" accept="image/jpeg,image/png,image/webp,image/gif">
                                    @php $urlImagem = \App\Modules\Site\Services\ConteudoSite::imagem($campo['chave']); @endphp
                                    @if($urlImagem !== '')
                                        <img class="preview {{ str_starts_with($campo['chave'], 'parceiros.logo') ? 'preview-logo' : '' }}" src="{{ $urlImagem }}" alt="Imagem atual de {{ $campo['rotulo'] }}">
                                        <label class="remover"><input type="checkbox" name="remover[{{ $campo['chave'] }}]" value="1"> Remover imagem</label>
                                    @endif
                                @elseif($campo['tipo'] === 'veiculos')
                                    @php $marcados = \App\Modules\Site\Services\ConteudoSite::veiculos(\App\Modules\Site\Services\ConteudoSite::valor($campo['chave'])); @endphp
                                    <div class="veiculos-opcoes">
                                        @foreach(\App\Modules\Site\Services\ConteudoSite::opcoesVeiculo() as $valor => $rotulo)
                                            <label>
                                                <input type="checkbox" name="campos[{{ $campo['chave'] }}][]" value="{{ $valor }}" @checked(in_array($valor, $marcados, true))>
                                                <img src="{{ asset('img/veiculo-'.$valor.'.png') }}" alt="">
                                                {{ $rotulo }}
                                            </label>
                                        @endforeach
                                    </div>
                                @elseif($campo['tipo'] === 'texto')
                                    <input id="campo-{{ str_replace('.', '-', $campo['chave']) }}" type="text" name="campos[{{ $campo['chave'] }}]" maxlength="4000" value="{{ \App\Modules\Site\Services\ConteudoSite::valor($campo['chave']) }}">
                                @else
                                    <textarea id="campo-{{ str_replace('.', '-', $campo['chave']) }}" name="campos[{{ $campo['chave'] }}]" maxlength="4000">{{ \App\Modules\Site\Services\ConteudoSite::valor($campo['chave']) }}</textarea>
                                @endif
                            @endforeach
                            <div class="acoes">
                                <button class="btn" type="submit">Salvar {{ $secao['nome'] }}</button>
                            </div>
                        </form>
                    </section>
                @endforeach
                </div>
                </div>
            </main>
        </div>
    </div>
    <script>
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
            });
        });
    </script>
</body>
</html>
