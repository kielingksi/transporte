@php
    $menusLiberados = $menusSite ?? array_keys(\App\Shared\Models\Colaborador::MENUS_SITE);
    $itensMenu = [
        'home' => ['site.inicio', 'Home'],
        'atendimento' => ['site.atendimento', 'Atendimento'],
        'manifesto' => ['site.manifesto', 'Manifesto'],
        'gps' => ['site.gps', 'Comercial'],
        'financeiro' => ['site.financeiro', 'Financeiro'],
        'rh' => ['site.rh', 'RH'],
        'adm' => ['site.adm', 'Site/Configuração'],
    ];
@endphp
<nav class="menu-lateral" aria-label="Área restrita">
    <div class="marca-menu-caixa">
        <img class="marca-menu" src="{{ asset('img/logo-ksi-transportes.png') }}" alt="KSI Transportes">
    </div>
    <style>
        .menu-lateral .marca-menu-caixa { display: flex; justify-content: center; width: 100%; }
        .menu-lateral .marca-menu { display: block; width: 148px; max-width: 100%; height: auto; margin: 2px 0 12px; }
        .menu-lateral .lupa-controles {
            margin-top: auto;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .menu-lateral .lupa-botao {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 12px;
            padding: 12px 14px;
            font: inherit;
            font-weight: 700;
            color: #fff;
            background: transparent;
            border: 2px solid rgba(255,255,255,.35);
            cursor: pointer;
        }
        .menu-lateral .lupa-botao.ativa { background: #f26522; border-color: #f26522; }
        .menu-lateral .lupa-grau {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .menu-lateral .lupa-grau button {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            border: 2px solid rgba(255,255,255,.35);
            background: transparent;
            color: #fff;
            font: inherit;
            font-size: 22px;
            font-weight: 700;
            line-height: 1;
            padding: 0;
            cursor: pointer;
        }
        .menu-lateral .lupa-grau button:disabled { opacity: .35; cursor: default; }
        .menu-lateral .lupa-nivel { min-width: 4.2ch; text-align: center; color: #fff; font-weight: 700; }
        .lupa-lente {
            position: fixed;
            width: min(920px, 94vw);
            height: min(460px, 47vw);
            margin: 0;
            border-radius: 14px;
            border: 4px solid #f26522;
            box-shadow: 0 12px 32px rgba(0,0,0,.45);
            overflow: hidden;
            z-index: 80;
            pointer-events: none;
            display: none;
            background: #071a4a;
        }
        .lupa-lente.visivel { display: block; }
        .lupa-lente .lupa-copia { position: absolute; top: 0; left: 0; z-index: 1; transform-origin: 0 0; pointer-events: none; }
        .lupa-lente::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 2;
            border-radius: inherit;
            pointer-events: none;
            mix-blend-mode: screen;
            background: radial-gradient(ellipse at 50% 50%,
                rgba(255,255,255,.92) 0%,
                rgba(255,255,255,.5) 12%,
                rgba(255,255,255,.18) 26%,
                rgba(255,255,255,0) 48%);
        }
        .lupa-lente::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 3;
            border-radius: inherit;
            pointer-events: none;
            background: radial-gradient(ellipse at 50% 50%,
                rgba(255,255,255,0) 38%,
                rgba(7,26,74,.16) 66%,
                rgba(0,0,0,.4) 100%);
        }
        .lupa-lente .lupa-mira {
            position: absolute;
            left: 50%;
            top: 50%;
            z-index: 5;
            width: 22px;
            height: 22px;
            transform: translate(-50%, -50%);
            border-radius: 50%;
            background: #fff;
            border: 3px solid #071a4a;
            box-shadow: 0 0 0 3px #fff;
            pointer-events: none;
        }
        body.lupa-ativa, body.lupa-ativa * { cursor: zoom-in; }
        @media (max-width: 760px) {
            .menu-lateral .marca-menu-caixa { flex: 1 0 100%; }
            .menu-lateral .marca-menu { width: 132px; }
            .menu-lateral .lupa-controles { flex: 1 0 100%; margin-top: 0; }
        }
    </style>
    @foreach($itensMenu as $chave => [$rota, $rotulo])
        @if(in_array($chave, $menusLiberados, true))
            <a class="{{ request()->routeIs($rota) || request()->routeIs($rota . '.*') ? 'ativo' : '' }}" href="{{ route($rota) }}">{{ $rotulo }}</a>
        @endif
    @endforeach
    <div class="lupa-controles">
        <button type="button" class="lupa-botao" id="lupa-botao" aria-pressed="false" title="Duplo clique na página liga ou desliga a lupa">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.4">
                <circle cx="10" cy="10" r="6"></circle>
                <path d="M15 15l5 5"></path>
            </svg>
            Lupa
        </button>
        <div class="lupa-grau" aria-label="Grau de aumento">
            <button type="button" id="lupa-menos" aria-label="Diminuir aumento">−</button>
            <span class="lupa-nivel" id="lupa-nivel">8x</span>
            <button type="button" id="lupa-mais" aria-label="Aumentar aumento">+</button>
        </div>
    </div>
</nav>
<div class="lupa-lente" id="lupa-lente" hidden><span class="lupa-mira" aria-hidden="true"></span></div>
<script>
    (function () {
        var botao = document.getElementById('lupa-botao');
        var lente = document.getElementById('lupa-lente');
        var menos = document.getElementById('lupa-menos');
        var mais = document.getElementById('lupa-mais');
        var nivel = document.getElementById('lupa-nivel');
        if (!botao || !lente || !menos || !mais || !nivel) return;
        var escala = 8;
        var escalaMin = 4;
        var escalaMax = 16;
        var passo = 2;
        var copia = null;
        var ativa = false;
        var ultimoX = null;
        var ultimoY = null;

        function metades() {
            return { x: lente.offsetWidth / 2, y: lente.offsetHeight / 2 };
        }

        function atualizarGrau() {
            nivel.textContent = escala + 'x';
            menos.disabled = escala <= escalaMin;
            mais.disabled = escala >= escalaMax;
            if (copia) copia.style.transform = 'scale(' + escala + ')';
            if (ativa && ultimoX !== null) posicionar(ultimoX, ultimoY);
        }

        function montarCopia() {
            var origem = document.querySelector('.casca');
            if (!origem) return;
            copia = origem.cloneNode(true);
            copia.querySelectorAll('script, .lupa-lente, .lupa-controles').forEach(function (item) {
                item.remove();
            });
            copia.classList.add('lupa-copia');
            copia.style.width = document.documentElement.scrollWidth + 'px';
            copia.style.transform = 'scale(' + escala + ')';
            lente.appendChild(copia);
            garantirMira();
        }

        function garantirMira() {
            var mira = lente.querySelector('.lupa-mira');
            if (!mira) {
                mira = document.createElement('span');
                mira.className = 'lupa-mira';
                mira.setAttribute('aria-hidden', 'true');
            }
            lente.appendChild(mira);
        }

        function posicionar(x, y) {
            var metade = metades();
            ultimoX = x;
            ultimoY = y;
            lente.style.left = (x - metade.x) + 'px';
            lente.style.top = (y - metade.y) + 'px';
            if (!copia) return;
            copia.style.left = (metade.x - (x + window.scrollX) * escala) + 'px';
            copia.style.top = (metade.y - (y + window.scrollY) * escala) + 'px';
        }

        function ligar(ligado) {
            ativa = ligado;
            botao.classList.toggle('ativa', ligado);
            botao.setAttribute('aria-pressed', ligado ? 'true' : 'false');
            document.body.classList.toggle('lupa-ativa', ligado);
            if (!ligado) {
                lente.classList.remove('visivel');
                lente.hidden = true;
                if (copia) copia.remove();
                copia = null;
                garantirMira();
                return;
            }
            montarCopia();
            if (ultimoX !== null) posicionar(ultimoX, ultimoY);
        }

        function ajustar(delta, evento) {
            evento.preventDefault();
            evento.stopPropagation();
            var proxima = escala + delta;
            if (proxima < escalaMin || proxima > escalaMax) return;
            escala = proxima;
            atualizarGrau();
        }

        botao.addEventListener('click', function (evento) {
            evento.preventDefault();
            evento.stopPropagation();
            ligar(!ativa);
        });
        menos.addEventListener('click', function (evento) { ajustar(-passo, evento); });
        mais.addEventListener('click', function (evento) { ajustar(passo, evento); });

        document.addEventListener('pointermove', function (evento) {
            if (!ativa || evento.pointerType === 'touch') return;
            if (evento.target && evento.target.closest && evento.target.closest('.lupa-controles')) {
                lente.classList.remove('visivel');
                lente.hidden = true;
                return;
            }
            lente.hidden = false;
            lente.classList.add('visivel');
            posicionar(evento.clientX, evento.clientY);
        });

        document.addEventListener('pointerdown', function (evento) {
            if (!ativa || !evento.target || !evento.target.closest || evento.target.closest('.lupa-controles')) return;
            lente.hidden = false;
            lente.classList.add('visivel');
            posicionar(evento.clientX, evento.clientY);
        });

        document.addEventListener('dblclick', function (evento) {
            if (evento.target && evento.target.closest && evento.target.closest('.lupa-controles, input, textarea, select, [contenteditable="true"]')) return;
            evento.preventDefault();
            var ligando = !ativa;
            ligar(ligando);
            if (!ligando) return;
            lente.hidden = false;
            lente.classList.add('visivel');
            posicionar(evento.clientX, evento.clientY);
        });

        atualizarGrau();
    })();
</script>
<script>
    (function () {
        var limite = 10 * 60 * 1000;
        var intervaloPulso = 4 * 60 * 1000;
        var chaveUso = 'area-restrita-uso';
        var chaveEncerrada = 'area-restrita-encerrada';
        var ultimoUso = Date.now();
        var ultimoPulso = 0;
        var encerrando = false;
        var aguardando = false;
        var urlSair = @json(route('site.acesso.sair'));
        var urlPulso = @json(route('site.acesso.atividade'));
        var urlEntrada = @json(route('site'));

        function gravarUso(momento) {
            ultimoUso = momento;
            try { localStorage.setItem(chaveUso, String(momento)); } catch (erro) {}
        }

        function usoRegistrado() {
            try {
                var gravado = parseInt(localStorage.getItem(chaveUso) || '0', 10);
                if (gravado > 0) {
                    ultimoUso = gravado;
                    return gravado;
                }
            } catch (erro) {}
            return ultimoUso;
        }

        function token() {
            var meta = document.querySelector('meta[name="csrf-token"]');
            if (meta && meta.content) return meta.content;
            var campo = document.querySelector('input[name="_token"]');
            return campo ? campo.value : '';
        }

        function formularioSair() {
            var forms = document.querySelectorAll('form');
            for (var i = 0; i < forms.length; i++) {
                var acao = forms[i].getAttribute('action') || '';
                if (acao === urlSair || acao.indexOf('/site/acesso/sair') !== -1) return forms[i];
            }
            return null;
        }

        function encerrar() {
            if (encerrando) return;
            encerrando = true;
            try { localStorage.setItem(chaveEncerrada, String(Date.now())); } catch (erro) {}
            var form = formularioSair();
            if (form) {
                form.submit();
                return;
            }
            var corpo = new URLSearchParams();
            corpo.set('_token', token());
            fetch(urlSair, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'Accept': 'text/html',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: corpo.toString(),
                credentials: 'same-origin'
            }).finally(function () {
                window.location.href = urlEntrada;
            });
        }

        function pulso() {
            if (encerrando || Date.now() - ultimoPulso < intervaloPulso) return;
            ultimoPulso = Date.now();
            fetch(urlPulso, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            }).then(function (resposta) {
                if (resposta.status === 401) encerrar();
            }).catch(function () {});
        }

        function uso() {
            if (encerrando) return;
            gravarUso(Date.now());
            if (aguardando) return;
            aguardando = true;
            setTimeout(function () {
                aguardando = false;
                pulso();
            }, 1000);
        }

        try { localStorage.removeItem(chaveEncerrada); } catch (erro) {}
        gravarUso(ultimoUso);
        if (window.fetch) {
            var fetchOriginal = window.fetch.bind(window);
            window.fetch = function () {
                return fetchOriginal.apply(window, arguments).then(function (resposta) {
                    if (!encerrando && resposta && resposta.status === 401) encerrar();
                    return resposta;
                });
            };
        }
        ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'wheel', 'click', 'input'].forEach(function (evento) {
            document.addEventListener(evento, uso, { passive: true });
        });
        setInterval(function () {
            if (Date.now() - usoRegistrado() >= limite) encerrar();
        }, 5000);
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible' && Date.now() - usoRegistrado() >= limite) encerrar();
        });
        window.addEventListener('storage', function (evento) {
            if (evento.key === chaveEncerrada && evento.newValue) encerrar();
            if (evento.key === chaveUso && evento.newValue) usoRegistrado();
        });
    })();
</script>
