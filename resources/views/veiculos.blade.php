@extends('layout')

@section('titulo', 'Veículos · Logística')

@section('conteudo')
    <div class="frota" x-data="cadastroVeiculos(@js($estado))" @keydown.escape.window="fechar()">
        <a class="voltar" href="{{ route('painel') }}">Voltar ao painel</a>
        <div class="topo">
            <div>
                <h1>Veículos</h1>
                <p class="lead">Frota de {{ auth()->user()->empresa->nome }}. A operação escolhe um veículo ativo ao montar a rota.</p>
            </div>
            <button type="button" @click="incluir()">Incluir veículo</button>
        </div>

        @if (session('ok'))<div class="aviso">{{ session('ok') }}</div>@endif
        @if ($errors->any() && ! old('painel'))<div class="erro">{{ $errors->first() }}</div>@endif

        <div class="resumo">
            <button type="button" class="stat" :aria-pressed="filtroSituacao === ''" @click="filtroSituacao = ''; filtrar()">
                <span>Todos</span>
                <strong>{{ $veiculos->count() }}</strong>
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
                    <input id="busca" type="search" placeholder="Buscar por placa, tipo ou vínculo" x-model="busca" @input="filtrar()">
                </div>
                <div class="filtro">
                    <label class="oculto" for="filtro-tipo">Tipo</label>
                    <select id="filtro-tipo" x-model="filtroTipo" @change="filtrar()">
                        <option value="">Todos os tipos</option>
                        @foreach ($tipos as $valor => $rotulo)
                            <option value="{{ $valor }}">{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="filtro">
                    <label class="oculto" for="filtro-vinculo">Vínculo</label>
                    <select id="filtro-vinculo" x-model="filtroVinculo" @change="filtrar()">
                        <option value="">Todos os vínculos</option>
                        @foreach ($vinculos as $valor => $rotulo)
                            <option value="{{ $valor }}">{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" class="secundario miudo" x-show="filtrosAtivos" x-cloak @click="limpar()">Limpar</button>
            </div>
            <div class="rolagem">
                <table>
                    <thead>
                        <tr>
                            <th>Veículo</th>
                            <th>Vínculo</th>
                            <th>Situação</th>
                            <th>Motivo</th>
                            <th class="direita">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($veiculos as $veiculo)
                            <tr data-frota data-tipo="{{ $veiculo['tipo'] }}" data-vinculo="{{ $veiculo['vinculo'] }}" data-ativo="{{ $veiculo['ativo'] ? '1' : '0' }}" data-busca="{{ $veiculo['placa'] }} {{ $veiculo['tipo_rotulo'] }} {{ $veiculo['vinculo_rotulo'] }} {{ $veiculo['motivo'] }}">
                                <td>
                                    <div class="quem">
                                        <span class="avatar" aria-hidden="true">{{ $veiculo['letras'] }}</span>
                                        <span>
                                            <strong>{{ $veiculo['placa'] }}</strong>
                                            <small>{{ $veiculo['tipo_rotulo'] }}</small>
                                        </span>
                                    </div>
                                </td>
                                <td><span class="selo selo-{{ $veiculo['vinculo'] }}">{{ $veiculo['vinculo_rotulo'] }}</span></td>
                                <td><span class="status {{ $veiculo['ativo'] ? 'entregue' : 'inativo' }}">{{ $veiculo['ativo'] ? 'Ativo' : 'Desativado' }}</span></td>
                                <td>@if ($veiculo['motivo']){{ $veiculo['motivo'] }}@else<span class="mudo">—</span>@endif</td>
                                <td class="direita">
                                    <div class="acoes">
                                        <button type="button" class="secundario miudo" @click="editar(@js($veiculo))">Editar</button>
                                        <button type="button" class="secundario miudo" @click="pedirSituacao(@js(['placa' => $veiculo['placa'], 'ativo' => $veiculo['ativo'], 'motivo' => $veiculo['motivo'], 'acao' => $veiculo['acao_situacao']]))">{{ $veiculo['ativo'] ? 'Desativar' : 'Ativar' }}</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Nenhum veículo cadastrado.</td></tr>
                        @endforelse
                        <tr x-show="vazio" x-cloak><td colspan="5">Nenhum veículo encontrado com esse filtro.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="overlay" x-show="painel" x-cloak @click.self="painel = null">
            <aside class="painel" role="dialog" aria-modal="true" aria-labelledby="titulo-painel">
                <header>
                    <div>
                        <h2 id="titulo-painel" x-text="painel === 'editar' ? 'Editar veículo' : 'Incluir veículo'"></h2>
                        <p class="dica" x-show="painel === 'incluir'">A placa segue o padrão antigo ou o Mercosul. Um tipo novo entra na lista da empresa.</p>
                        <p class="dica" x-show="painel === 'editar'" x-text="ficha.tipo_rotulo + ' · ' + (dicas[ficha.vinculo] || '')"></p>
                    </div>
                    <button type="button" class="secundario miudo" @click="painel = null">Fechar</button>
                </header>

                <form x-show="painel === 'incluir'" method="post" action="{{ route('veiculos.store') }}" autocomplete="off">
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
                                <label for="placa">Placa</label>
                                <input id="placa" name="placa" value="{{ old('painel') === 'incluir' ? old('placa') : '' }}" maxlength="8" placeholder="ABC1D23" required>
                                <p class="dica">ABC-1234 ou ABC1D23.</p>
                            </div>
                            <div>
                                <label for="vinculo">Vínculo</label>
                                <select id="vinculo" name="vinculo" x-model="vinculoNovo" required>
                                    @foreach ($vinculos as $valor => $rotulo)
                                        <option value="{{ $valor }}">{{ $rotulo }}</option>
                                    @endforeach
                                </select>
                                <p class="dica" x-text="dicas[vinculoNovo] || ''"></p>
                            </div>
                            <div>
                                <label for="tipo">Tipo</label>
                                <select id="tipo" name="tipo" x-model="tipoNovo">
                                    @foreach ($tipos as $valor => $rotulo)
                                        <option value="{{ $valor }}">{{ $rotulo }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="tipo_novo">Novo tipo</label>
                                <input id="tipo_novo" name="tipo_novo" value="{{ old('painel') === 'incluir' ? old('tipo_novo') : '' }}" maxlength="60" placeholder="Só se não estiver na lista">
                                <p class="dica">Se preenchido, substitui o tipo escolhido.</p>
                            </div>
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
                    <input type="hidden" name="alvo" :value="ficha.id">
                    <div class="corpo">
                        @if ($errors->any() && old('painel') === 'editar')
                            <div class="erro">
                                @foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach
                            </div>
                        @endif
                        <div class="grade">
                            <div>
                                <label for="editar-placa">Placa</label>
                                <input id="editar-placa" name="placa" x-model="ficha.placa" maxlength="8" required>
                                <p class="dica">ABC-1234 ou ABC1D23.</p>
                            </div>
                            <div>
                                <label for="editar-vinculo">Vínculo</label>
                                <select id="editar-vinculo" name="vinculo" x-model="ficha.vinculo" required>
                                    @foreach ($vinculos as $valor => $rotulo)
                                        <option value="{{ $valor }}">{{ $rotulo }}</option>
                                    @endforeach
                                </select>
                                <p class="dica" x-text="dicas[ficha.vinculo] || ''"></p>
                            </div>
                            <div>
                                <label for="editar-tipo">Tipo</label>
                                <select id="editar-tipo" name="tipo" x-model="ficha.tipo">
                                    @foreach ($tipos as $valor => $rotulo)
                                        <option value="{{ $valor }}">{{ $rotulo }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="editar-tipo-novo">Novo tipo</label>
                                <input id="editar-tipo-novo" name="tipo_novo" x-model="ficha.tipo_novo" maxlength="60" placeholder="Só se não estiver na lista">
                                <p class="dica">Se preenchido, substitui o tipo escolhido.</p>
                            </div>
                            <div class="largo">
                                <label for="editar-motivo">Motivo da desativação</label>
                                <input id="editar-motivo" name="motivo" x-model="ficha.motivo" maxlength="200" placeholder="Ex.: em manutenção" :required="!ficha.ativo">
                                <p class="dica">Oficina, manutenção ou outro problema. Obrigatório quando o veículo está desativado.</p>
                            </div>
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
                <h2 id="titulo-situacao" x-text="confirmacao && confirmacao.ativo ? 'Desativar veículo' : 'Ativar veículo'"></h2>
                <p class="nome" x-text="confirmacao ? confirmacao.placa : ''"></p>
                <p class="dica" x-show="confirmacao && confirmacao.ativo">Este veículo deixa de ser escolhido na rota. O cadastro fica guardado.</p>
                <p class="dica" x-show="confirmacao && !confirmacao.ativo">Este veículo volta a ficar disponível para as rotas.</p>
                <form method="post" :action="confirmacao ? confirmacao.acao : ''">
                    @csrf
                    <div class="motivo" x-show="confirmacao && confirmacao.ativo">
                        <label for="motivo">Motivo da desativação</label>
                        <input id="motivo" name="motivo" maxlength="200" placeholder="Ex.: em manutenção" :required="!!(confirmacao && confirmacao.ativo)">
                    </div>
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
    .frota .topo { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 16px; }
    .frota .topo .lead { margin: 0; max-width: 640px; }
    .frota .resumo { display: flex; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
    .conteudo .frota button.stat { background: #fff; color: #1d2939; border: 1px solid #e4e7ec; border-radius: 16px; padding: 14px 18px; min-width: 140px; display: flex; flex-direction: column; align-items: flex-start; gap: 4px; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); }
    .conteudo .frota button.stat span { font-size: 13px; font-weight: 500; color: #667085; }
    .conteudo .frota button.stat strong { font-size: 22px; line-height: 1.2; }
    .conteudo .frota button.stat:hover { background: #f9fafb; }
    .conteudo .frota button.stat[aria-pressed="true"] { border-color: #465fff; box-shadow: 0 0 0 3px rgba(70, 95, 255, .12); }
    .frota .lista { background: #fff; border: 1px solid #e4e7ec; border-radius: 16px; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); overflow: hidden; }
    .frota .barra { display: flex; gap: 12px; align-items: center; padding: 16px; border-bottom: 1px solid #f2f4f7; }
    .frota .busca { flex: 1; min-width: 180px; }
    .frota .filtro { width: 200px; }
    .conteudo .frota .lista table { border: 0; border-radius: 0; box-shadow: none; min-width: 760px; }
    .frota .rolagem { overflow-x: auto; }
    .conteudo .frota td { vertical-align: middle; }
    .conteudo .frota th.direita, .conteudo .frota td.direita { text-align: right; }
    .frota .quem { display: flex; align-items: center; gap: 12px; }
    .frota .quem strong { display: block; font-weight: 600; letter-spacing: .03em; }
    .frota .quem small, .frota .mudo, .frota .dica { color: #667085; font-size: 13px; }
    .frota .quem small { display: block; margin-top: 2px; }
    .frota .avatar { width: 40px; height: 40px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; background: #ecf3ff; color: #3538cd; font-size: 12px; font-weight: 600; flex: none; letter-spacing: .04em; }
    .frota .selo { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 500; background: #f2f4f7; color: #344054; }
    .frota .selo-proprietario { background: #ecf3ff; color: #3538cd; }
    .frota .selo-terceirizado { background: #fef6ee; color: #b93815; }
    .conteudo .status.inativo { background: #f2f4f7; color: #344054; }
    .frota .acoes { display: inline-flex; gap: 8px; justify-content: flex-end; }
    .conteudo .frota button.miudo { height: 36px; padding: 0 12px; font-size: 13px; }
    .conteudo .frota button.perigo:hover { background: #b42318; }
    .frota .overlay { position: fixed; inset: 0; z-index: 200; background: rgba(16, 24, 40, .45); display: flex; justify-content: flex-end; }
    .frota .overlay.centro { justify-content: center; align-items: center; z-index: 210; padding: 16px; }
    .frota .painel { width: min(480px, 100%); height: 100%; background: #fff; display: flex; flex-direction: column; box-shadow: 0 20px 24px rgba(16, 24, 40, .12); }
    .frota .painel header, .frota .modal { display: flex; }
    .frota .painel header { justify-content: space-between; align-items: flex-start; gap: 12px; padding: 20px 24px; border-bottom: 1px solid #f2f4f7; }
    .frota .painel h2, .frota .modal h2 { margin: 0; font-size: 18px; }
    .frota .painel .dica, .frota .modal .dica { margin: 6px 0 0; }
    .frota .painel form { display: flex; flex-direction: column; flex: 1; min-height: 0; }
    .frota .corpo { padding: 20px 24px; overflow: auto; }
    .frota .largo { grid-column: 1 / -1; }
    .frota .painel footer, .frota .modal footer { display: flex; justify-content: flex-end; gap: 8px; padding: 16px 24px; border-top: 1px solid #f2f4f7; }
    .frota .modal { width: min(440px, 100%); background: #fff; border-radius: 16px; padding: 20px 24px 0; flex-direction: column; box-shadow: 0 20px 24px rgba(16, 24, 40, .12); }
    .frota .modal .nome { margin: 12px 0 0; font-weight: 600; letter-spacing: .03em; }
    .frota .modal .motivo { margin-top: 16px; }
    .frota .modal footer { margin: 16px -24px 0; }
    .frota .oculto { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
    .dark .frota .lista, .dark .conteudo .frota button.stat, .dark .frota .painel, .dark .frota .modal { background: #101828; border-color: #1d2939; color: #f2f4f7; }
    .dark .frota .barra, .dark .frota .painel header, .dark .frota .painel footer, .dark .frota .modal footer { border-color: #1d2939; }
    .dark .conteudo .frota button.stat, .dark .conteudo .frota button.secundario { background: #101828; color: #f2f4f7; border-color: #344054; }
    .dark .conteudo .frota button.stat:hover, .dark .conteudo .frota button.secundario:hover { background: #1d2939; }
    .dark .frota .avatar { background: #1d2939; color: #c2d6ff; }
    .dark .conteudo .status.inativo, .dark .frota .selo { background: #1d2939; color: #d0d5dd; }
    @media (max-width: 720px) { .frota .topo, .frota .barra { flex-direction: column; align-items: stretch; } .frota .filtro { width: 100%; } }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('cadastroVeiculos', (estado) => ({
        painel: estado.painel,
        ficha: {
            id: '', placa: '', tipo: '', tipo_rotulo: '', vinculo: 'proprietario', vinculo_rotulo: '', tipo_novo: '', motivo: '', acao: '', ativo: true,
            ...(estado.ficha || {}),
        },
        tipoNovo: estado.tipoNovo || '',
        vinculoNovo: estado.vinculoNovo || 'proprietario',
        confirmacao: null,
        busca: '',
        filtroTipo: '',
        filtroVinculo: '',
        filtroSituacao: '',
        vazio: false,
        dicas: {
            proprietario: 'Veículo da própria empresa.',
            terceirizado: 'Veículo de terceiro, usado na operação.',
        },
        get filtrosAtivos() {
            return this.busca !== '' || this.filtroTipo !== '' || this.filtroVinculo !== '' || this.filtroSituacao !== '';
        },
        init() {
            this.$nextTick(() => this.filtrar());
        },
        incluir() {
            this.confirmacao = null;
            this.painel = 'incluir';
        },
        editar(ficha) {
            this.confirmacao = null;
            this.ficha = { ...ficha, tipo_novo: ficha.tipo_novo || '' };
            this.painel = 'editar';
        },
        pedirSituacao(dados) {
            this.confirmacao = dados;
            this.$nextTick(() => {
                const campo = document.getElementById('motivo');
                if (campo) {
                    campo.value = dados.motivo || '';
                }
            });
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
            this.filtroTipo = '';
            this.filtroVinculo = '';
            this.filtroSituacao = '';
            this.filtrar();
        },
        normalizar(texto) {
            return (texto || '').toString().toLocaleLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');
        },
        filtrar() {
            const termo = this.normalizar(this.busca);
            const linhas = this.$root.querySelectorAll('[data-frota]');
            if (linhas.length === 0) {
                this.vazio = false;
                return;
            }
            let visiveis = 0;
            linhas.forEach((linha) => {
                const texto = this.normalizar(linha.dataset.busca || '');
                const tipoOk = this.filtroTipo === '' || linha.dataset.tipo === this.filtroTipo;
                const vinculoOk = this.filtroVinculo === '' || linha.dataset.vinculo === this.filtroVinculo;
                const situacaoOk = this.filtroSituacao === '' || linha.dataset.ativo === this.filtroSituacao;
                const ok = texto.includes(termo) && tipoOk && vinculoOk && situacaoOk;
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
