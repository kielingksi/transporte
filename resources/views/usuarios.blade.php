@extends('layout')

@section('titulo', 'Colaboradores · Logística')

@section('conteudo')
    <div class="colab" x-data="cadastroColaboradores(@js($estado))" @keydown.escape.window="fechar()">
        <a class="voltar" href="{{ route('painel') }}">Voltar ao painel</a>
        <div class="topo">
            <div>
                <h1>Colaboradores</h1>
                <p class="lead">Equipe de {{ auth()->user()->empresa->nome }}. Quem tem acesso entra no sistema. Ajudante e conferente só entram na rota.</p>
            </div>
            <button type="button" @click="incluir()">Incluir colaborador</button>
        </div>

        @if (session('ok'))<div class="aviso">{{ session('ok') }}</div>@endif
        @if ($errors->any() && ! old('painel'))<div class="erro">{{ $errors->first() }}</div>@endif

        <div class="resumo">
            <button type="button" class="stat" :aria-pressed="filtroSituacao === ''" @click="filtroSituacao = ''; filtrar()">
                <span>Todos</span>
                <strong>{{ $colaboradores->count() }}</strong>
            </button>
            <button type="button" class="stat" :aria-pressed="filtroSituacao === '1'" @click="filtroSituacao = '1'; filtrar()">
                <span>Ativos</span>
                <strong>{{ $ativos }}</strong>
            </button>
            <button type="button" class="stat" :aria-pressed="filtroSituacao === '0'" @click="filtroSituacao = '0'; filtrar()">
                <span>Desativados</span>
                <strong>{{ $inativos }}</strong>
            </button>
        </div>

        <div class="lista">
            <div class="barra">
                <div class="busca">
                    <label class="oculto" for="busca">Buscar</label>
                    <input id="busca" type="search" placeholder="Buscar por nome, e-mail ou telefone" x-model="busca" @input="filtrar()">
                </div>
                <div class="filtro">
                    <label class="oculto" for="filtro-perfil">Função</label>
                    <select id="filtro-perfil" x-model="filtroPerfil" @change="filtrar()">
                        <option value="">Todas as funções</option>
                        @foreach ($perfis as $perfil)
                            <option value="{{ $perfil['valor'] }}">{{ $perfil['rotulo'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" class="secundario miudo" x-show="filtrosAtivos" x-cloak @click="limpar()">Limpar</button>
            </div>
            <div class="rolagem">
                <table>
                    <thead>
                        <tr>
                            <th>Colaborador</th>
                            <th>Função</th>
                            <th>Telefone</th>
                            <th>CNH</th>
                            <th>Situação</th>
                            <th class="direita">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($colaboradores as $pessoa)
                            <tr data-colab data-perfil="{{ $pessoa['perfil'] }}" data-ativo="{{ $pessoa['ativo'] ? '1' : '0' }}" data-busca="{{ $pessoa['nome'] }} {{ $pessoa['email'] }} {{ $pessoa['telefone'] }}">
                                <td>
                                    <div class="quem">
                                        <span class="avatar" aria-hidden="true">{{ $pessoa['iniciais'] }}</span>
                                        <span>
                                            <strong>{{ $pessoa['nome'] }}</strong>
                                            @if ($pessoa['proprio'])<em>Sua conta</em>@endif
                                            @if ($pessoa['email'])<small>{{ $pessoa['email'] }}</small>@endif
                                        </span>
                                    </div>
                                </td>
                                <td><span class="selo selo-{{ $pessoa['perfil'] }}">{{ $pessoa['rotulo'] }}</span></td>
                                <td>@if ($pessoa['telefone']){{ $pessoa['telefone'] }}@else<span class="mudo">Não informado</span>@endif</td>
                                <td>
                                    @if ($pessoa['cnh_texto'])
                                        <span class="status {{ $pessoa['cnh_texto']['aberta'] ? 'problema' : 'entregue' }}">{{ $pessoa['cnh_texto']['texto'] }}</span>
                                    @else
                                        <span class="mudo">Não se aplica</span>
                                    @endif
                                </td>
                                <td><span class="status {{ $pessoa['ativo'] ? 'entregue' : 'inativo' }}">{{ $pessoa['ativo'] ? 'Ativo' : 'Desativado' }}</span></td>
                                <td class="direita">
                                    <div class="acoes">
                                        <button type="button" class="secundario miudo" @click="editar(@js($pessoa))">Editar</button>
                                        @if (! $pessoa['proprio'])
                                            <button type="button" class="secundario miudo" @click="pedirSituacao(@js(['nome' => $pessoa['nome'], 'ativo' => $pessoa['ativo'], 'acesso' => $pessoa['acesso'], 'acao' => $pessoa['acao_situacao']]))">{{ $pessoa['ativo'] ? 'Desativar' : 'Ativar' }}</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Nenhum colaborador cadastrado.</td></tr>
                        @endforelse
                        <tr x-show="vazio" x-cloak><td colspan="6">Nenhum colaborador encontrado com esse filtro.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="overlay" x-show="painel" x-cloak @click.self="painel = null">
            <aside class="painel" role="dialog" aria-modal="true" aria-labelledby="titulo-painel">
                <header>
                    <div>
                        <h2 id="titulo-painel" x-text="painel === 'editar' ? 'Editar colaborador' : 'Incluir colaborador'"></h2>
                        <p class="dica" x-show="painel === 'incluir'">Administrador, operacional e motorista entram com e-mail e senha. Ajudante e conferente ficam só na rota.</p>
                        <p class="dica" x-show="painel === 'editar'" x-text="dicas[ficha.perfil] || ''"></p>
                    </div>
                    <button type="button" class="secundario miudo" @click="painel = null">Fechar</button>
                </header>

                <form x-show="painel === 'incluir'" method="post" action="{{ route('usuarios.store') }}" autocomplete="off">
                    @csrf
                    <input type="hidden" name="painel" value="incluir">
                    <div class="corpo">
                        @if ($errors->any() && old('painel') === 'incluir')
                            <div class="erro">
                                @foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach
                            </div>
                        @endif
                        <div class="grade">
                            <div>
                                <label for="name">Nome</label>
                                <input id="name" name="name" value="{{ old('painel') === 'incluir' ? old('name') : '' }}" maxlength="120" required>
                            </div>
                            <div>
                                <label for="perfil">Função</label>
                                <select id="perfil" name="perfil" x-model="perfilNovo">
                                    @foreach ($perfis as $perfil)
                                        <option value="{{ $perfil['valor'] }}">{{ $perfil['rotulo'] }}</option>
                                    @endforeach
                                </select>
                                <p class="dica" x-text="dicas[perfilNovo] || ''"></p>
                            </div>
                            <div>
                                <label for="telefone">Telefone</label>
                                <input id="telefone" name="telefone" value="{{ old('painel') === 'incluir' ? old('telefone') : '' }}" maxlength="20" placeholder="55 55 99999-0000">
                            </div>
                        </div>
                        <div class="bloco" x-show="temAcesso" x-cloak>
                            <h3>Acesso ao sistema</h3>
                            <div class="grade">
                                <div>
                                    <label for="email">E-mail</label>
                                    <input id="email" name="email" type="email" value="{{ old('painel') === 'incluir' ? old('email') : '' }}" maxlength="160" :required="temAcesso" autocomplete="off">
                                </div>
                                <div>
                                    <label for="password">Senha</label>
                                    <input id="password" name="password" type="password" minlength="6" :required="temAcesso" autocomplete="new-password">
                                    <p class="dica">Mínimo de 6 caracteres.</p>
                                </div>
                            </div>
                        </div>
                        <div class="bloco" x-show="perfilNovo === 'motorista'" x-cloak>
                            <h3>Condução</h3>
                            <label for="cnh_validade">Validade da CNH</label>
                            <input id="cnh_validade" name="cnh_validade" type="date" value="{{ old('painel') === 'incluir' ? old('cnh_validade') : '' }}" :required="perfilNovo === 'motorista'">
                        </div>
                    </div>
                    <footer>
                        <button type="button" class="secundario" @click="painel = null">Cancelar</button>
                        <button type="submit">Cadastrar</button>
                    </footer>
                </form>

                <form x-show="painel === 'editar'" method="post" :action="ficha.acao" autocomplete="off">
                    @csrf
                    <input type="hidden" name="painel" value="editar">
                    <input type="hidden" name="alvo" :value="ficha.chave">
                    <div class="corpo">
                        @if ($errors->any() && old('painel') === 'editar')
                            <div class="erro">
                                @foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach
                            </div>
                        @endif
                        <p class="funcao">Função: <strong x-text="ficha.rotulo"></strong></p>
                        <div class="grade">
                            <div>
                                <label for="editar-nome">Nome</label>
                                <input id="editar-nome" :name="ficha.tipo === 'usuario' ? 'name' : 'nome'" x-model="ficha.nome" maxlength="120" required>
                            </div>
                            <div>
                                <label for="editar-telefone">Telefone</label>
                                <input id="editar-telefone" name="telefone" x-model="ficha.telefone" maxlength="20">
                            </div>
                        </div>
                        <div class="bloco" x-show="ficha.acesso" x-cloak>
                            <h3>Acesso ao sistema</h3>
                            <div class="grade">
                                <div>
                                    <label for="editar-email">E-mail</label>
                                    <input id="editar-email" name="email" type="email" x-model="ficha.email" maxlength="160" :required="ficha.acesso" :disabled="!ficha.acesso" autocomplete="off">
                                </div>
                                <div>
                                    <label for="editar-senha">Nova senha</label>
                                    <input id="editar-senha" name="password" type="password" minlength="6" autocomplete="new-password" :disabled="!ficha.acesso">
                                    <p class="dica">Em branco, a senha atual permanece.</p>
                                </div>
                            </div>
                        </div>
                        <div class="bloco" x-show="ficha.perfil === 'motorista'" x-cloak>
                            <h3>Condução</h3>
                            <label for="editar-cnh">Validade da CNH</label>
                            <input id="editar-cnh" name="cnh_validade" type="date" x-model="ficha.cnh" :required="ficha.perfil === 'motorista'" :disabled="ficha.perfil !== 'motorista'">
                        </div>
                    </div>
                    <footer>
                        <button type="button" class="secundario" @click="painel = null">Cancelar</button>
                        <button type="submit">Salvar alterações</button>
                    </footer>
                </form>
            </aside>
        </div>

        <div class="overlay centro" x-show="confirmacao" x-cloak @click.self="confirmacao = null">
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="titulo-situacao">
                <h2 id="titulo-situacao" x-text="confirmacao && confirmacao.ativo ? 'Desativar colaborador' : 'Ativar colaborador'"></h2>
                <p class="nome" x-text="confirmacao ? confirmacao.nome : ''"></p>
                <p class="dica" x-show="confirmacao && confirmacao.ativo && confirmacao.acesso">Essa pessoa deixa de entrar no sistema. O cadastro fica guardado e pode ser ativado de novo.</p>
                <p class="dica" x-show="confirmacao && confirmacao.ativo && !confirmacao.acesso">Essa pessoa deixa de ser escolhida na rota. O cadastro fica guardado.</p>
                <p class="dica" x-show="confirmacao && !confirmacao.ativo">Essa pessoa volta a ficar disponível.</p>
                <form method="post" :action="confirmacao ? confirmacao.acao : ''">
                    @csrf
                    <footer>
                        <button type="button" class="secundario" @click="confirmacao = null">Cancelar</button>
                        <button type="submit" :class="confirmacao && confirmacao.ativo ? 'perigo' : ''" x-text="confirmacao && confirmacao.ativo ? 'Desativar' : 'Ativar'"></button>
                    </footer>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('estilos')
<style>
    .colab .topo { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 16px; }
    .colab .topo .lead { margin: 0; max-width: 640px; }
    .colab .resumo { display: flex; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
    .conteudo .colab button.stat { background: #fff; color: #1d2939; border: 1px solid #e4e7ec; border-radius: 16px; padding: 14px 18px; min-width: 140px; display: flex; flex-direction: column; align-items: flex-start; gap: 4px; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
    .conteudo .colab button.stat span { font-size: 13px; font-weight: 500; color: #667085; }
    .conteudo .colab button.stat strong { font-size: 22px; line-height: 1.2; }
    .conteudo .colab button.stat:hover { background: #f9fafb; }
    .conteudo .colab button.stat[aria-pressed="true"] { border-color: #465fff; box-shadow: 0 0 0 3px rgba(70, 95, 255, .12); }
    .colab .lista { background: #fff; border: 1px solid #e4e7ec; border-radius: 16px; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); overflow: hidden; }
    .colab .barra { display: flex; gap: 12px; align-items: center; padding: 16px; border-bottom: 1px solid #f2f4f7; }
    .colab .busca { flex: 1; min-width: 180px; }
    .colab .filtro { width: 220px; }
    .conteudo .colab .lista table { border: 0; border-radius: 0; box-shadow: none; min-width: 860px; }
    .colab .rolagem { overflow-x: auto; }
    .conteudo .colab td { vertical-align: middle; }
    .conteudo .colab th.direita, .conteudo .colab td.direita { text-align: right; }
    .colab .quem { display: flex; align-items: center; gap: 12px; }
    .colab .quem strong { display: inline; font-weight: 600; }
    .colab .quem em { margin-left: 8px; font-style: normal; font-size: 12px; font-weight: 500; color: #465fff; }
    .colab .quem small, .colab .mudo, .colab .dica { color: #667085; font-size: 13px; }
    .colab .quem small { display: block; margin-top: 2px; }
    .colab .avatar { width: 40px; height: 40px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; background: #ecf3ff; color: #3538cd; font-size: 13px; font-weight: 600; flex: none; }
    .colab .selo { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 500; background: #f2f4f7; color: #344054; }
    .colab .selo-administrador { background: #ecf3ff; color: #3538cd; }
    .colab .selo-operacional { background: #f4f3ff; color: #5925dc; }
    .colab .selo-motorista { background: #fef6ee; color: #b93815; }
    .conteudo .status.inativo { background: #f2f4f7; color: #344054; }
    .colab .acoes { display: inline-flex; gap: 8px; justify-content: flex-end; }
    .conteudo .colab button.miudo { height: 36px; padding: 0 12px; font-size: 13px; }
    .conteudo .colab button.perigo:hover { background: #b42318; }
    .colab .overlay { position: fixed; inset: 0; z-index: 200; background: rgba(16, 24, 40, .45); display: flex; justify-content: flex-end; }
    .colab .overlay.centro { justify-content: center; align-items: center; z-index: 210; padding: 16px; }
    .colab .painel { width: min(480px, 100%); height: 100%; background: #fff; display: flex; flex-direction: column; box-shadow: 0 20px 24px rgba(16, 24, 40, .12); }
    .colab .painel header, .colab .modal { display: flex; }
    .colab .painel header { justify-content: space-between; align-items: flex-start; gap: 12px; padding: 20px 24px; border-bottom: 1px solid #f2f4f7; }
    .colab .painel h2, .colab .modal h2 { margin: 0; font-size: 18px; }
    .colab .painel .dica, .colab .modal .dica { margin: 6px 0 0; }
    .colab .painel form { display: flex; flex-direction: column; flex: 1; min-height: 0; }
    .colab .corpo { padding: 20px 24px; overflow: auto; }
    .colab .bloco { margin-top: 20px; padding-top: 16px; border-top: 1px solid #f2f4f7; }
    .colab .bloco h3, .colab .funcao { margin: 0 0 12px; font-size: 14px; font-weight: 600; }
    .colab .painel footer, .colab .modal footer { display: flex; justify-content: flex-end; gap: 8px; padding: 16px 24px; border-top: 1px solid #f2f4f7; }
    .colab .modal { width: min(440px, 100%); background: #fff; border-radius: 16px; padding: 20px 24px 0; flex-direction: column; box-shadow: 0 20px 24px rgba(16, 24, 40, .12); }
    .colab .modal .nome { margin: 12px 0 0; font-weight: 600; }
    .colab .modal footer { margin: 16px -24px 0; }
    .colab .oculto { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
    .dark .colab .lista, .dark .conteudo .colab button.stat, .dark .colab .painel, .dark .colab .modal { background: #101828; border-color: #1d2939; color: #f2f4f7; }
    .dark .colab .barra, .dark .colab .painel header, .dark .colab .bloco, .dark .colab .painel footer, .dark .colab .modal footer { border-color: #1d2939; }
    .dark .conteudo .colab button.stat, .dark .conteudo .colab button.secundario { background: #101828; color: #f2f4f7; border-color: #344054; }
    .dark .conteudo .colab button.stat:hover, .dark .conteudo .colab button.secundario:hover { background: #1d2939; }
    .dark .colab .avatar { background: #1d2939; color: #c2d6ff; }
    .dark .conteudo .status.inativo, .dark .colab .selo { background: #1d2939; color: #d0d5dd; }
    @media (max-width: 720px) { .colab .topo, .colab .barra { flex-direction: column; align-items: stretch; } .colab .filtro { width: 100%; } }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('cadastroColaboradores', (estado) => ({
        painel: estado.painel,
        ficha: {
            chave: '', tipo: 'usuario', nome: '', email: '', telefone: '', perfil: 'administrador', rotulo: '', acesso: true, cnh: '', acao: '',
            ...(estado.ficha || {}),
        },
        perfilNovo: estado.perfilNovo || 'administrador',
        confirmacao: null,
        busca: '',
        filtroPerfil: '',
        filtroSituacao: '',
        vazio: false,
        dicas: {
            administrador: 'Entra no sistema, cadastra a equipe e acompanha as rotas.',
            operacional: 'Entra no sistema, monta a equipe, o veículo e as rotas.',
            motorista: 'Entra no sistema e vê as entregas do dia. A CNH é obrigatória.',
            ajudante: 'Não entra no sistema. Entra só na equipe da rota.',
            conferente: 'Não entra no sistema. Entra só na equipe da rota.',
        },
        get temAcesso() {
            return ['administrador', 'operacional', 'motorista'].includes(this.perfilNovo);
        },
        get filtrosAtivos() {
            return this.busca !== '' || this.filtroPerfil !== '' || this.filtroSituacao !== '';
        },
        init() {
            this.ficha = this.preparar(this.ficha);
            this.$nextTick(() => this.filtrar());
        },
        preparar(ficha) {
            return { ...ficha, telefone: ficha.telefone || '', email: ficha.email || '', cnh: ficha.cnh || '' };
        },
        incluir() {
            this.confirmacao = null;
            this.painel = 'incluir';
        },
        editar(ficha) {
            this.confirmacao = null;
            this.ficha = this.preparar(ficha);
            this.painel = 'editar';
        },
        pedirSituacao(dados) {
            this.confirmacao = dados;
        },
        fechar() {
            if (this.confirmacao) {
                this.confirmacao = null;
                return;
            }
            this.painel = null;
        },
        limpar() {
            this.busca = '';
            this.filtroPerfil = '';
            this.filtroSituacao = '';
            this.filtrar();
        },
        normalizar(texto) {
            return (texto || '').toString().toLocaleLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');
        },
        filtrar() {
            const termo = this.normalizar(this.busca);
            const linhas = this.$root.querySelectorAll('[data-colab]');
            if (linhas.length === 0) {
                this.vazio = false;
                return;
            }
            let visiveis = 0;
            linhas.forEach((linha) => {
                const texto = this.normalizar(linha.dataset.busca || '');
                const perfilOk = this.filtroPerfil === '' || linha.dataset.perfil === this.filtroPerfil;
                const situacaoOk = this.filtroSituacao === '' || linha.dataset.ativo === this.filtroSituacao;
                const ok = texto.includes(termo) && perfilOk && situacaoOk;
                linha.hidden = !ok;
                if (ok) {
                    visiveis++;
                }
            });
            this.vazio = visiveis === 0;
        },
    }));
});
</script>
@endpush
