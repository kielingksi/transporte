@php
    $empresasSistemasApoio = $empresasGrafico ?? $empresas ?? [];
    $empresaUnicaSistemasApoio = $empresasSistemasApoio->count() === 1 ? $empresasSistemasApoio->first() : null;
    $bloquearEmpresaSistemasApoio = empty($isMasterOuParceiro);
@endphp
<div class="card d-none" id="painel-sistemas-apoio-home">
    <div class="card-header cabecalho-consulta-transportes">
        <div class="linha-cabecalho-consulta {{ empty($isGestaoTransportes) ? 'linha-historico-telefonia' : '' }}">
            <h3 class="card-title mb-0 titulo-linha-consulta">
                <i class="fas fa-external-link-alt me-2"></i>Sistemas de Apoio
            </h3>
            <div class="botoes-linha-consulta" id="botoes-sistemas-apoio-home">
                @if(empty($isGestaoTransportes))
                <a href="{{ route('home') }}" class="btn btn-sm btn-home-inicial-telefonia" title="Voltar à home inicial">
                    <i class="fas fa-home me-1"></i>Home Inicial
                </a>
                @else
                <a href="{{ route('home') }}" class="btn btn-sm btn-menu-inicial-transportes" title="Voltar ao menu inicial">
                    <i class="fas fa-home me-1"></i>Menu Inicial
                </a>
                @endif
            </div>
        </div>
    </div>
    <div class="card-body">

        <div id="alerta-sistemas-apoio-home" class="alert d-none py-2 px-3 mb-2" style="font-size: 11px;"></div>

        <div id="lista-sistemas-apoio-home">
            <div class="mb-2 d-flex justify-content-end">
                <button type="button" class="btn btn-primary btn-sm" id="btn-novo-sistema-apoio-home" style="font-size: 11px;">
                    <i class="fas fa-plus me-1"></i>Novo Sistema
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0" id="tabela-sistemas-apoio-home" style="font-size: 11px;">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 72px;">Logo</th>
                            <th>Empresa</th>
                            <th>Nome sistema</th>
                            <th>Link sistema</th>
                            <th>Login</th>
                            <th>Senha</th>
                            <th>Descrição sistema</th>
                            <th class="text-center" style="width: 90px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Carregando sistemas...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-sistema-apoio-home" tabindex="-1" role="dialog" aria-labelledby="modal-sistema-apoio-home-titulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <form id="form-cadastro-sistema-apoio-home" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-sistema-apoio-home-titulo">
                        <i class="fas fa-plus me-1"></i>Novo Sistema
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="alerta-modal-sistema-apoio-home" class="alert d-none py-2 px-3 mb-2" style="font-size: 11px;"></div>
                    <input type="hidden" id="sistema-apoio-id-home" value="">
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label for="sistema-apoio-empresa-home" class="form-label" style="font-size: 10px;">Empresa *</label>
                            <select class="form-control form-control-sm" id="sistema-apoio-empresa-home" {{ $bloquearEmpresaSistemasApoio ? 'disabled' : '' }} style="font-size: 11px;">
                                @if(!$bloquearEmpresaSistemasApoio)
                                    <option value="">Selecione</option>
                                @endif
                                @foreach($empresasSistemasApoio as $empresaSistema)
                                    <option value="{{ $empresaSistema->id }}" {{ $empresaUnicaSistemasApoio && (int) $empresaUnicaSistemasApoio->id === (int) $empresaSistema->id ? 'selected' : '' }}>
                                        {{ $empresaSistema->nome_fantasia ?: $empresaSistema->razao_social }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="sistema-apoio-nome-home" class="form-label" style="font-size: 10px;">Nome sistema *</label>
                            <input type="text" class="form-control form-control-sm" id="sistema-apoio-nome-home" maxlength="255" style="font-size: 11px;">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="sistema-apoio-link-home" class="form-label" style="font-size: 10px;">Link sistema *</label>
                            <input type="text" class="form-control form-control-sm" id="sistema-apoio-link-home" maxlength="500" placeholder="https://" style="font-size: 11px;">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label for="sistema-apoio-login-home" class="form-label" style="font-size: 10px;">Login</label>
                            <input type="text" class="form-control form-control-sm" id="sistema-apoio-login-home" maxlength="255" style="font-size: 11px;">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label for="sistema-apoio-senha-home" class="form-label" style="font-size: 10px;">Senha</label>
                            <input type="text" class="form-control form-control-sm" id="sistema-apoio-senha-home" maxlength="255" style="font-size: 11px;">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="sistema-apoio-logo-home" class="form-label" style="font-size: 10px;">Logo do sistema</label>
                            <input type="file" class="form-control form-control-sm" id="sistema-apoio-logo-home" accept="image/*" style="font-size: 11px;">
                            <small class="d-block mt-1" style="font-size: 10px; opacity: 0.8;">JPEG, PNG, GIF, WEBP ou SVG até 2 MB.</small>
                        </div>
                        <div class="col-md-6 mb-2 d-flex align-items-end">
                            <div id="sistema-apoio-logo-preview-wrap-home" class="d-none">
                                <img id="sistema-apoio-logo-preview-home" alt="Prévia do logo" class="logo-sistema-apoio-preview">
                            </div>
                        </div>
                        <div class="col-12 mb-2">
                            <label for="sistema-apoio-descricao-home" class="form-label" style="font-size: 10px;">Descrição sistema</label>
                            <textarea class="form-control form-control-sm" id="sistema-apoio-descricao-home" rows="3" maxlength="2000" style="font-size: 11px;"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="btn-salvar-sistema-apoio-home" style="font-size: 11px;">
                        <i class="fas fa-save me-1"></i>Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
