@foreach($eventos as $evento)
<tr>
    <td>{{ $evento->id }}</td>
    <td>{{ $evento->descricao_evento ?: '-' }}</td>
    <td>{{ $evento->empresa ? $evento->empresa->nome_fantasia : '-' }}</td>
    <td>{{ $evento->operadora ? $evento->operadora->nome_operadora : '-' }}</td>
    <td>
        <span class="badge badge-{{ $evento->ve == 1 ? 'success' : 'secondary' }}">
            {{ $evento->ve == 1 ? 'Sim' : 'Não' }}
        </span>
    </td>
    <td>
        @if($evento->posicaoFatura)
            <span class="badge badge-info">{{ $evento->posicaoFatura->nome_agrupador }}</span>
        @else
            <span class="text-muted">-</span>
        @endif
    </td>
    <td>
        <span class="badge badge-{{ $evento->status ? 'success' : 'danger' }}">
            {{ $evento->status ? 'Ativo' : 'Inativo' }}
        </span>
    </td>
    <td>
        <button class="btn btn-sm btn-outline-warning" 
                onclick="editarEvento({{ $evento->id }}, {{ $evento->ve }}, {{ $evento->pf ?: 'null' }})"
                title="Editar">
            <i class="fas fa-edit"></i>
        </button>
    </td>
</tr>
@endforeach

@if($eventos->count() == 0)
<tr>
    <td colspan="8" class="text-center text-muted">
        <i class="fas fa-info-circle mr-1"></i>
        Nenhum evento encontrado
    </td>
</tr>
@endif

