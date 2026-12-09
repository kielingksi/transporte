<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Atendimento — KSI Transporte</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700&display=swap">
    <style>
        :root { --navy: #071a4a; --card: #10275f; --orange: #f26522; --orange-2: #ffb088; --muted: #d5e2f7; --line: rgba(255,255,255,.16); }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Source Sans Pro", Arial, sans-serif; background: var(--navy); color: #fff; }
        a { color: inherit; }
        .casca { display: flex; min-height: 100vh; align-items: stretch; }
        .miolo { flex: 1; min-width: 0; }
        .menu-lateral { width: 210px; flex: 0 0 210px; background: #061433; border-right: 3px solid var(--orange); padding: 18px 12px; display: flex; flex-direction: column; gap: 10px; }
        .menu-lateral a { display: block; border-radius: 12px; padding: 12px 14px; text-decoration: none; font-weight: 700; background: transparent; border: 2px solid rgba(255,255,255,.35); }
        .menu-lateral a.ativo { background: var(--orange); border-color: var(--orange); }
        .topo { background: #061433; border-bottom: 3px solid var(--orange); }
        .topo-interno, .bloco { max-width: 1400px; margin: 0 auto; padding: 16px; }
        .topo-interno { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        h1 { margin: 0; font-size: 28px; }
        .titulo-painel { margin: 12px 0 0; font-size: 22px; }
        .btn { border: 0; border-radius: 999px; background: var(--orange); color: #fff; font: inherit; font-weight: 700; padding: 10px 16px; cursor: pointer; }
        .abas-principais { display: flex; align-items: flex-end; gap: 6px; margin: 0 0 0 14px; flex-wrap: wrap; }
        .aba-principal { position: relative; top: 1px; border: 1px solid var(--line); border-bottom: 0; border-radius: 12px 12px 0 0; background: #0a1c46; color: var(--muted); font: inherit; font-weight: 700; padding: 10px 22px; cursor: pointer; }
        .aba-principal.ativa { background: var(--card); color: #fff; border-color: var(--orange); border-bottom: 1px solid var(--card); z-index: 1; }
        .painel-aba { display: none; }
        .painel-aba.visivel { display: block; }
        @media (max-width: 760px) {
            .casca { flex-direction: column; }
            .menu-lateral { width: auto; flex-basis: auto; flex-direction: row; flex-wrap: wrap; border-right: 0; border-bottom: 3px solid var(--orange); }
        }
    </style>
</head>
<body>
    <div class="casca">
        @include('site.menu', ['ativo' => 'atendimento'])
        <div class="miolo">
            <header class="topo">
                <div class="topo-interno">
                    <h1>Atendimento</h1>
                    <form method="post" action="{{ route('site.acesso.sair') }}">
                        @csrf
                        <button class="btn" type="submit">Sair</button>
                    </form>
                </div>
            </header>
            <main class="bloco">
                <div class="abas-principais" role="tablist">
                    <button type="button" class="aba-principal{{ $abaAtendimento === 'cotacao' ? ' ativa' : '' }}" id="aba-cotacao" role="tab" aria-selected="{{ $abaAtendimento === 'cotacao' ? 'true' : 'false' }}">Cotação</button>
                    <button type="button" class="aba-principal{{ $abaAtendimento === 'email' ? ' ativa' : '' }}" id="aba-email" role="tab" aria-selected="{{ $abaAtendimento === 'email' ? 'true' : 'false' }}">Email</button>
                </div>
                @include('site.cotacoes')
                @include('site.email')
            </main>
        </div>
    </div>
    <script>
        (function () {
            var atual = @json($abaAtendimento);
            function mostrar(nome) {
                atual = nome;
                document.getElementById('aba-cotacao').classList.toggle('ativa', nome === 'cotacao');
                document.getElementById('aba-email').classList.toggle('ativa', nome === 'email');
                document.getElementById('aba-cotacao').setAttribute('aria-selected', nome === 'cotacao' ? 'true' : 'false');
                document.getElementById('aba-email').setAttribute('aria-selected', nome === 'email' ? 'true' : 'false');
                document.getElementById('painel-cotacao').classList.toggle('visivel', nome === 'cotacao');
                document.getElementById('painel-email').classList.toggle('visivel', nome === 'email');
            }
            document.getElementById('aba-cotacao').addEventListener('click', function () { mostrar('cotacao'); });
            document.getElementById('aba-email').addEventListener('click', function () { mostrar('email'); });
            mostrar(atual);
        })();
    </script>
</body>
</html>
