@extends('layout')

@section('titulo', 'Pendências · Logística')

@section('conteudo')
    <h1>Pendências de entrega</h1>
    <p class="lead">Ausência, endereço não localizado, avaria e recusa ficam aqui. A pendência só fecha quando a nova entrega é concluída, ou na hora em que a resolução já encerra o caso.</p>
    @if (session('ok'))<div class="aviso">{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="erro">{{ $errors->first() }}</div>@endif

    <h2>Abertas</h2>
    @forelse ($abertas as $pendencia)
        <article class="cartao">
            <strong>{{ $pendencia->protocolo->codigo }}</strong>
            · {{ \App\Support\Catalogo::rotuloTipoPendencia($pendencia->tipo) }}
            <p>{{ $pendencia->protocolo->cliente }} — {{ $pendencia->protocolo->endereco }}</p>
            @if ($pendencia->protocolo->observacao)
                <p>{{ $pendencia->protocolo->observacao }}</p>
            @endif
            <p>{{ $pendencia->resumo() }}</p>
            <form class="resolver" method="post" action="{{ route('pendencias.resolver', $pendencia) }}" data-tipo="{{ $pendencia->tipo }}">
                @csrf
                <div class="grade">
                    <div>
                        <label>Como foi resolvida</label>
                        <select name="resolucao" required>
                            @foreach (\App\Support\Catalogo::resolucoes($pendencia->tipo) as $valor => $rotulo)
                                <option value="{{ $valor }}">{{ $rotulo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label>Observação</label>
                        <input name="observacao" maxlength="255">
                    </div>
                </div>
                <div data-endereco hidden>
                    <label>Endereço corrigido</label>
                    <input name="endereco_novo" maxlength="255">
                </div>
                <div data-retirada hidden>
                    <div class="grade">
                        <div>
                            <label>Quem retirou</label>
                            <input name="retirado_por" maxlength="120">
                        </div>
                        <div>
                            <label>Quem entregou no balcão</label>
                            <input name="entregue_por" maxlength="120">
                        </div>
                    </div>
                </div>
                <p><button type="submit">Registrar resolução</button></p>
            </form>
        </article>
    @empty
        <p>Nenhuma pendência aberta.</p>
    @endforelse

    <h2>Resolvidas</h2>
    <table>
        <thead><tr><th>Protocolo</th><th>Tipo</th><th>Resolução</th><th>Quando</th></tr></thead>
        <tbody>
            @forelse ($resolvidas as $pendencia)
                <tr>
                    <td>{{ $pendencia->protocolo->codigo }}<div>{{ $pendencia->protocolo->cliente }}</div></td>
                    <td>{{ \App\Support\Catalogo::rotuloTipoPendencia($pendencia->tipo) }}</td>
                    <td>
                        {{ $pendencia->resumo() }}
                        @if ($pendencia->observacao) — {{ $pendencia->observacao }} @endif
                        @if ($pendencia->retirada() !== '')<div>{{ $pendencia->retirada() }}</div>@endif
                    </td>
                    <td>{{ $pendencia->resolvido_em?->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Nenhuma pendência resolvida.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection

@push('scripts')
<script>
document.querySelectorAll('form.resolver').forEach((formulario) => {
    const selecao = formulario.querySelector('[name=resolucao]');
    const retirada = formulario.querySelector('[data-retirada]');
    const endereco = formulario.querySelector('[data-endereco]');
    const sincronizar = () => {
        const valor = selecao.value;
        const mostraRetirada = valor === 'cliente_retirou';
        retirada.hidden = !mostraRetirada;
        retirada.querySelectorAll('input').forEach((campo) => { campo.required = mostraRetirada; });
        const mostraEndereco = valor === 'nova_entrega' && formulario.dataset.tipo === 'endereco';
        endereco.hidden = !mostraEndereco;
        endereco.querySelector('input').required = mostraEndereco;
    };
    selecao.addEventListener('change', sincronizar);
    sincronizar();
});
</script>
@endpush
