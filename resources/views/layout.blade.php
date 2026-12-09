<!DOCTYPE html>
<html lang="pt-BR" class="h-full bg-gray-50 dark:bg-gray-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Logística')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        .conteudo { color: #1d2939; }
        .conteudo h1 { margin: 0 0 4px; font-size: 1.5rem; line-height: 2rem; font-weight: 600; color: #1d2939; }
        .conteudo .lead { margin: 0 0 20px; font-size: 14px; color: #667085; }
        .conteudo .aviso { background: #ecf3ff; border: 1px solid #c2d6ff; padding: 12px 14px; border-radius: 12px; margin-bottom: 16px; color: #3641f5; }
        .conteudo .erro { background: #fef3f2; border: 1px solid #fecdca; color: #b42318; padding: 12px 14px; border-radius: 12px; margin-bottom: 16px; }
        .conteudo form.linha, .conteudo .cartao { background: #fff; border: 1px solid #e4e7ec; border-radius: 16px; padding: 20px; margin-bottom: 16px; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
        .conteudo label { display: block; font-size: 14px; font-weight: 500; margin-bottom: 6px; color: #344054; }
        .conteudo input, .conteudo select, .conteudo textarea { width: 100%; height: 44px; padding: 10px 14px; border: 1px solid #d0d5dd; border-radius: 8px; font: inherit; background: transparent; color: #1d2939; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
        .conteudo textarea { height: auto; }
        .conteudo input:focus, .conteudo select:focus, .conteudo textarea:focus { outline: none; border-color: #9cb9ff; box-shadow: 0 0 0 4px rgba(70, 95, 255, .12); }
        .conteudo .grade { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; }
        .conteudo button, .conteudo .botao { background: #465fff; color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font: inherit; font-size: 14px; font-weight: 500; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
        .conteudo button:hover, .conteudo .botao:hover { background: #3641f5; }
        .conteudo button.secundario { background: #fff; color: #344054; border: 1px solid #d0d5dd; }
        .conteudo button.secundario:hover { background: #f9fafb; }
        .conteudo button.perigo { background: #d92d20; }
        .conteudo table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e4e7ec; border-radius: 16px; overflow: hidden; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
        .conteudo th, .conteudo td { text-align: left; padding: 14px 16px; border-bottom: 1px solid #f2f4f7; vertical-align: top; font-size: 14px; }
        .conteudo th { background: #f9fafb; font-size: 12px; font-weight: 500; color: #667085; text-transform: uppercase; letter-spacing: .02em; }
        .conteudo .modulos { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; }
        .conteudo .modulos a { display: block; background: #fff; border: 1px solid #e4e7ec; border-radius: 16px; padding: 20px; color: inherit; text-decoration: none; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
        .conteudo .modulos a:hover { border-color: #c2d6ff; }
        .conteudo .modulos strong { display: block; margin-bottom: 6px; color: #465fff; font-size: 16px; }
        .conteudo .voltar { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 12px; color: #667085; font-size: 14px; text-decoration: none; }
        .conteudo .voltar:hover { color: #344054; }
        .conteudo .status { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 500; }
        .conteudo .status.pendente { background: #fef0c7; color: #b54708; }
        .conteudo .status.problema { background: #fee4e2; color: #b42318; }
        .conteudo .status.entregue { background: #d1fadf; color: #027a48; }
        .conteudo #mapa { height: 420px; border-radius: 16px; border: 1px solid #e4e7ec; margin-bottom: 16px; }
        .conteudo .parada-form { display: grid; grid-template-columns: 1.1fr 1.4fr 0.7fr 0.9fr auto; gap: 8px; margin-bottom: 8px; align-items: end; }
        .dark .conteudo, .dark .conteudo h1 { color: #f2f4f7; }
        .dark .conteudo form.linha, .dark .conteudo .cartao, .dark .conteudo table, .dark .conteudo .modulos a { background: #101828; border-color: #1d2939; }
        .dark .conteudo th { background: #1d2939; color: #98a2b3; }
        .dark .conteudo td { border-color: #1d2939; }
        .dark .conteudo input, .dark .conteudo select, .dark .conteudo textarea { background: #101828; border-color: #344054; color: #f2f4f7; }
        @media print { .no-print { display: none !important; } }
        @media (max-width: 720px) { .conteudo .parada-form { grid-template-columns: 1fr; } }
    </style>
    @stack('estilos')
    <script>
        (function () {
            const isDark = localStorage.getItem('theme') === 'dark';
            document.documentElement.classList.toggle('dark', isDark);
            document.documentElement.setAttribute('data-color-scheme', isDark ? 'dark' : 'light');
        })();
        document.addEventListener('alpine:init', () => {
            Alpine.store('theme', {
                theme: 'light',
                resolvedTheme: 'light',
                init() {
                    this.theme = localStorage.getItem('theme') === 'dark' ? 'dark' : 'light';
                    this.update();
                },
                toggle() {
                    this.theme = this.theme === 'dark' ? 'light' : 'dark';
                    localStorage.setItem('theme', this.theme);
                    this.update();
                },
                update() {
                    const isDark = this.theme === 'dark';
                    this.resolvedTheme = isDark ? 'dark' : 'light';
                    document.documentElement.classList.toggle('dark', isDark);
                    document.documentElement.setAttribute('data-color-scheme', this.resolvedTheme);
                }
            });
            Alpine.store('sidebar', {
                isExpanded: true,
                isMobileOpen: false,
                isHovered: false,
                init() {
                    const saved = localStorage.getItem('sidebarExpanded');
                    this.isExpanded = window.innerWidth >= 1280 ? (saved === null ? true : saved === 'true') : false;
                    this.isMobileOpen = false;
                    window.addEventListener('resize', () => {
                        if (window.innerWidth < 1280) {
                            this.isMobileOpen = false;
                        } else {
                            const savedState = localStorage.getItem('sidebarExpanded');
                            this.isExpanded = savedState === null ? true : savedState === 'true';
                        }
                    });
                },
                toggleExpanded() {
                    this.isExpanded = !this.isExpanded;
                    this.isMobileOpen = false;
                    if (window.innerWidth >= 1280) localStorage.setItem('sidebarExpanded', this.isExpanded);
                },
                toggleMobileOpen() { this.isMobileOpen = !this.isMobileOpen; },
                setMobileOpen(val) { this.isMobileOpen = val; },
                setHovered(val) {
                    if (window.innerWidth >= 1280 && !this.isExpanded) this.isHovered = val;
                }
            });
        });
    </script>
</head>
<body>
@auth
    @php
        $usuario = auth()->user();
        $grupos = [
            ['titulo' => 'Menu', 'itens' => [
                ['nome' => 'Painel', 'url' => route('painel'), 'icone' => 'bar-chart', 'ativo' => request()->routeIs('painel')],
            ]],
        ];
        if ($usuario->permite(\App\Enums\Perfil::Administrador, \App\Enums\Perfil::Plataforma)) {
            $cadastros = [];
            if ($usuario->permite(\App\Enums\Perfil::Administrador)) {
                $cadastros[] = ['nome' => 'Colaboradores', 'url' => route('usuarios.index'), 'icone' => 'users', 'ativo' => request()->routeIs('usuarios.*')];
                $cadastros[] = ['nome' => 'Veículos', 'url' => route('veiculos.index'), 'icone' => 'box', 'ativo' => request()->routeIs('veiculos.*')];
            }
            if ($usuario->permite(\App\Enums\Perfil::Plataforma)) {
                $cadastros[] = ['nome' => 'Empresas', 'url' => route('empresas.index'), 'icone' => 'page', 'ativo' => request()->routeIs('empresas.*')];
            }
            $grupos[] = ['titulo' => 'Cadastros', 'itens' => $cadastros];
        }
        if ($usuario->permite(\App\Enums\Perfil::Administrador, \App\Enums\Perfil::Operacional, \App\Enums\Perfil::Motorista)) {
            $operacao = [];
            if ($usuario->permite(\App\Enums\Perfil::Administrador, \App\Enums\Perfil::Operacional)) {
                $operacao[] = ['nome' => 'Rotas', 'url' => route('rotas.index'), 'icone' => 'calendar', 'ativo' => request()->routeIs('rotas.*', 'protocolos.*')];
            }
            if ($usuario->permite(\App\Enums\Perfil::Operacional)) {
                $operacao[] = ['nome' => 'Pendências', 'url' => route('pendencias.index'), 'icone' => 'alert', 'ativo' => request()->routeIs('pendencias.*')];
                $operacao[] = ['nome' => 'CNH e multas', 'url' => route('condutor.index'), 'icone' => 'key', 'ativo' => request()->routeIs('condutor.*')];
            }
            if ($usuario->permite(\App\Enums\Perfil::Motorista)) {
                $operacao[] = ['nome' => 'Minhas entregas', 'url' => route('lancamentos.index'), 'icone' => 'list', 'ativo' => request()->routeIs('lancamentos.*')];
            }
            $grupos[] = ['titulo' => 'Operação', 'itens' => $operacao];
        }
        $iniciais = collect(preg_split('/\s+/', trim($usuario->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    @endphp
    <div class="min-h-screen xl:flex" x-data :class="{ 'sidebar-expanded': $store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen }">
        <div x-show="$store.sidebar.isMobileOpen" x-cloak @click="$store.sidebar.setMobileOpen(false)"
            class="fixed inset-0 z-100 bg-gray-900/50 xl:hidden"></div>
        <aside
            class="fixed top-0 start-0 z-101 flex h-screen w-[90px] flex-col border-e border-gray-200 bg-white px-5 text-gray-900 transition-all duration-300 ease-in-out max-xl:w-[290px] max-xl:-translate-x-full [.sidebar-expanded_&]:w-[290px] dark:border-gray-800 dark:bg-gray-900"
            :class="{ 'max-xl:translate-x-0': $store.sidebar.isMobileOpen }"
            @mouseenter="if (!$store.sidebar.isExpanded) $store.sidebar.setHovered(true)"
            @mouseleave="$store.sidebar.setHovered(false)">
            <div class="flex items-center gap-3 py-8" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen) ? 'justify-center' : 'justify-start'">
                <a href="{{ route('painel') }}" class="flex items-center gap-3">
                    <img src="/assets/images/logo/logo-icon.svg" alt="Logística" width="32" height="32">
                    <span x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen" class="text-xl font-semibold text-gray-800 dark:text-white">Logística</span>
                </a>
            </div>
            <div class="no-scrollbar flex flex-1 flex-col overflow-y-auto">
                <nav class="mb-6">
                    <div class="flex flex-col gap-4">
                        @foreach ($grupos as $grupo)
                            <div>
                                <h2 class="mb-4 flex text-xs leading-5 uppercase text-gray-400">
                                    <span x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">{{ $grupo['titulo'] }}</span>
                                    <svg x-show="!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen" x-cloak width="24" height="24" viewBox="0 0 24 24" fill="none">
                                        <path fill-rule="evenodd" clip-rule="evenodd" d="M5.999 10.245a1.75 1.75 0 110 3.51 1.75 1.75 0 010-3.51zm12 0a1.75 1.75 0 110 3.51 1.75 1.75 0 010-3.51zM13.749 12a1.75 1.75 0 10-3.5.01 1.75 1.75 0 003.5-.01z" fill="currentColor"/>
                                    </svg>
                                </h2>
                                <ul class="flex flex-col gap-1">
                                    @foreach ($grupo['itens'] as $item)
                                        <li>
                                            <a href="{{ $item['url'] }}"
                                                class="menu-item group {{ $item['ativo'] ? 'menu-item-active' : 'menu-item-inactive' }}"
                                                :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen) ? 'xl:justify-center' : 'justify-start'">
                                                <span class="{{ $item['ativo'] ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}">
                                                    <x-dynamic-component :component="'svg.'.$item['icone']" class="size-6" />
                                                </span>
                                                <span x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen" class="menu-item-text">{{ $item['nome'] }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </nav>
            </div>
        </aside>
        <div class="min-w-0 flex-1 transition-all duration-300 ease-in-out xl:ms-[90px] [.sidebar-expanded_&]:xl:ms-[290px]">
            <header class="sticky top-0 z-50 flex w-full border-gray-200 bg-white xl:border-b dark:border-gray-800 dark:bg-gray-900" x-data="{ menuAberto: false }">
                <div class="flex w-full grow flex-col items-center justify-between xl:flex-row xl:px-6">
                    <div class="flex w-full items-center justify-between gap-2 border-b border-gray-200 px-3 py-3 sm:gap-4 xl:justify-normal xl:border-b-0 xl:px-0 xl:py-4 dark:border-gray-800">
                        <button type="button" class="hidden size-11 items-center justify-center rounded-lg border border-gray-300 text-gray-500 shadow-theme-xs xl:inline-flex dark:border-gray-700 dark:text-gray-400" @click.stop="$store.sidebar.toggleExpanded()" aria-label="Recolher menu">
                            <x-svg.menu-two />
                        </button>
                        <button type="button" class="inline-flex size-11 items-center justify-center rounded-lg border border-gray-300 text-gray-500 shadow-theme-xs xl:hidden dark:border-gray-700 dark:text-gray-400" @click.stop="$store.sidebar.toggleMobileOpen()" aria-label="Abrir menu">
                            <x-svg.x x-show="$store.sidebar.isMobileOpen" class="size-6" />
                            <x-svg.menu-two x-show="!$store.sidebar.isMobileOpen" />
                        </button>
                        <a href="{{ route('painel') }}" class="flex items-center gap-2 xl:hidden">
                            <img src="/assets/images/logo/logo-icon.svg" alt="" width="32" height="32">
                            <span class="text-lg font-semibold text-gray-800 dark:text-white">Logística</span>
                        </a>
                        <button type="button" class="inline-flex size-11 items-center justify-center rounded-lg text-gray-700 xl:hidden dark:text-gray-400" @click="menuAberto = !menuAberto" aria-label="Abrir conta">
                            <x-svg.horizontal-dots />
                        </button>
                        <div class="hidden xl:block">
                            <div class="flex h-11 w-[430px] items-center gap-3 rounded-lg border border-gray-200 bg-transparent px-4 text-sm text-gray-400 shadow-theme-xs dark:border-gray-800">
                                <x-svg.search class="size-5 text-gray-500" />
                                <span>Buscar no painel</span>
                                <span class="ms-auto rounded-lg border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-xs text-gray-500 dark:border-gray-800 dark:bg-white/5">⌘ K</span>
                            </div>
                        </div>
                    </div>
                    <div :class="menuAberto ? 'flex' : 'hidden'" class="shadow-theme-md w-full items-center justify-between gap-4 px-5 py-4 xl:flex xl:justify-end xl:px-0 xl:shadow-none">
                        <button type="button" class="relative inline-flex size-11 items-center justify-center rounded-lg border border-gray-300 text-gray-500 shadow-theme-xs dark:border-gray-700 dark:text-gray-400" @click="$store.theme.toggle()" aria-label="Alternar tema">
                            <x-svg.sun x-show="$store.theme.resolvedTheme === 'dark'" />
                            <x-svg.moon x-show="$store.theme.resolvedTheme !== 'dark'" />
                        </button>
                        <div class="relative" x-data="{ aberto: false }" @click.outside="aberto = false">
                            <button type="button" class="flex items-center text-gray-700 dark:text-gray-300" @click="aberto = !aberto">
                                <span class="me-3 flex size-11 items-center justify-center rounded-lg bg-brand-500 text-sm font-semibold text-white">{{ $iniciais }}</span>
                                <span class="me-1 hidden text-sm font-medium sm:block">{{ $usuario->name }}</span>
                                <x-svg.chevron-down class="size-5 text-gray-500 transition-transform" x-bind:class="aberto ? 'rotate-180' : ''" />
                            </button>
                            <div x-show="aberto" x-cloak class="shadow-theme-lg absolute end-0 z-50 mt-3 w-[260px] rounded-2xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
                                <div class="px-3 py-2">
                                    <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $usuario->name }}</span>
                                    <span class="mt-0.5 block text-xs text-gray-500">{{ $usuario->perfil->rotulo() }}@if($usuario->empresa) · {{ $usuario->empresa->nome }}@endif</span>
                                    <span class="mt-0.5 block text-xs text-gray-500">{{ $usuario->email }}</span>
                                </div>
                                <div class="my-2 h-px bg-gray-200 dark:bg-gray-800"></div>
                                <form method="post" action="{{ route('sair') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5">
                                        <x-svg.log-out class="size-5" />
                                        Sair
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            <div class="conteudo mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6">
                @yield('conteudo')
            </div>
        </div>
    </div>
@else
    @yield('conteudo')
@endauth
@stack('scripts')
</body>
</html>
