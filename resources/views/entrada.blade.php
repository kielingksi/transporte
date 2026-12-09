@extends('layout')

@section('titulo', 'Entrar · Logística')

@section('conteudo')
    <div class="relative bg-white dark:bg-gray-900">
        <div class="relative flex min-h-screen w-full flex-col lg:flex-row">
            <div class="flex w-full flex-1 flex-col lg:w-1/2">
                <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center px-6 py-12">
                    <div class="mb-5 sm:mb-8">
                        <h1 class="text-title-sm sm:text-title-md mb-2 font-semibold text-gray-800 dark:text-white/90">Entrar</h1>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Informe o e-mail e a senha da sua conta.</p>
                    </div>
                    @if ($errors->any())
                        <div class="mb-5 rounded-lg border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-600">{{ $errors->first() }}</div>
                    @endif
                    <form method="post" action="{{ route('entrar') }}" class="space-y-5">
                        @csrf
                        <div>
                            <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">E-mail<span class="text-error-500">*</span></label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="ana@alfa.test"
                                class="shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                        </div>
                        <div x-data="{ mostrar: false }">
                            <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Senha<span class="text-error-500">*</span></label>
                            <div class="relative">
                                <input id="password" name="password" :type="mostrar ? 'text' : 'password'" required placeholder="Digite sua senha"
                                    class="shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pr-11 pl-4 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                                <button type="button" class="absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-500" @click="mostrar = !mostrar" aria-label="Mostrar senha">
                                    <svg x-show="!mostrar" width="20" height="20" viewBox="0 0 20 20" fill="none"><path fill-rule="evenodd" clip-rule="evenodd" d="M10 13.862c-2.767 0-5.132-1.725-6.077-4.16C4.868 7.268 7.233 5.543 10 5.543s5.132 1.725 6.077 4.16c-.945 2.434-3.31 4.159-6.077 4.159zm0-9.819C6.482 4.043 3.495 6.309 2.416 9.459a.75.75 0 000 .486C3.495 13.096 6.482 15.362 10 15.362s6.505-2.266 7.585-5.417a.75.75 0 000-.486C16.505 6.309 13.518 4.043 10 4.043zM9.992 7.844a1.858 1.858 0 100 3.716h.014a1.858 1.858 0 000-3.716H9.992z" fill="#98A2B3"/></svg>
                                    <svg x-show="mostrar" x-cloak width="20" height="20" viewBox="0 0 20 20" fill="none"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.638 3.577a.75.75 0 00-1.06 1.06l1.275 1.276A8.96 8.96 0 002.416 9.46a.75.75 0 000 .486C3.495 13.096 6.482 15.362 10 15.362c1.255 0 2.442-.288 3.499-.802l1.863 1.863a.75.75 0 101.061-1.06L4.638 3.577zM12.36 13.42l-1.913-1.913a1.86 1.86 0 01-2.314-2.314L5.919 6.98A7.1 7.1 0 003.923 9.702c.945 2.435 3.31 4.16 6.077 4.16.833 0 1.629-.156 2.36-.441zm3.717-3.718a7.4 7.4 0 00-1.257 2.029l1.061 1.061a8.96 8.96 0 001.704-2.847.75.75 0 000-.486C16.505 6.309 13.518 4.043 10 4.043c-.865 0-1.698.137-2.478.39l1.229 1.23c.404-.079.821-.12 1.249-.12 2.767 0 5.132 1.725 6.077 4.16z" fill="#98A2B3"/></svg>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 flex w-full items-center justify-center rounded-lg px-4 py-3 text-sm font-medium text-white transition">Entrar</button>
                    </form>
                </div>
            </div>
            <div class="bg-brand-950 relative hidden h-auto min-h-screen w-full items-center lg:grid lg:w-1/2">
                <div class="absolute top-0 right-0 -z-0 w-full max-w-[450px]">
                    <img src="/assets/images/shape/grid-01.svg" alt="">
                </div>
                <div class="absolute bottom-0 left-0 -z-0 w-full max-w-[450px] rotate-180">
                    <img src="/assets/images/shape/grid-01.svg" alt="">
                </div>
                <div class="relative z-1 flex max-w-xs flex-col items-center justify-self-center px-6">
                    <img src="/assets/images/logo/logo-icon.svg" alt="" width="48" height="48" class="mb-4">
                    <p class="text-center text-gray-400">Acompanhe rotas, entregas e a equipe da sua empresa.</p>
                </div>
            </div>
            <div class="fixed right-6 bottom-6 z-50">
                <button type="button" class="bg-brand-500 hover:bg-brand-600 inline-flex size-14 items-center justify-center rounded-full text-white transition-colors" @click.prevent="$store.theme.toggle()" aria-label="Alternar tema">
                    <x-svg.sun class="hidden dark:block" />
                    <x-svg.moon class="dark:hidden" />
                </button>
            </div>
        </div>
    </div>
@endsection
