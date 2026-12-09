@php
    $urlCadastro = $urlCadastro ?? route('home.cadastro');
    $tituloBarra = $tituloBarra ?? '';
@endphp
<div class="row mb-3 align-items-center">
    @if($tituloBarra !== '')
        <div class="col-sm pl-0">
            <h1 class="m-0 text-left" style="font-size: 1.5rem;">{{ $tituloBarra }}</h1>
        </div>
    @endif
    <div class="col-sm-auto pl-2 ml-auto">
        <a href="{{ route('home') }}" class="btn btn-info btn-sm" title="Voltar à home inicial" style="font-size: 10px;">
            <i class="fas fa-home me-1"></i>Home Inicial
        </a>
    </div>
</div>
