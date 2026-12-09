<!-- Modal Lista de Empresas -->
<div class="modal fade modal-cadastro-rapido" id="modalListaEmpresas" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-building me-1"></i>Gerenciar Empresas
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <div class="row mb-2">
                    <div class="col-md-4">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-empresas" placeholder="Nome ou CNPJ..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Status:</label>
                        <select class="form-control form-control-sm" id="filtro-status-empresas" style="font-size: 11px;">
                            <option value="">Todos</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-5 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroEmpresa()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Nova Empresa
                        </button>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px;">Empresa</th>
                                <th style="font-size: 11px;">CNPJ</th>
                                <th style="font-size: 11px; text-align: center; width: 90px;">Vínculos</th>
                                <th style="font-size: 11px;">Status</th>
                                <th style="font-size: 11px; width: 220px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-empresas">
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar empresas.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Fechar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cadastro/Edição de Empresa -->
<div class="modal fade modal-cadastro-rapido" id="modalCadastroEmpresa" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-empresa">
                    <i class="fas fa-building me-1"></i>Cadastrar Empresa
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-empresa-popup">
                    <input type="hidden" name="empresa_id" id="empresa_id_popup">
                    <!-- Primeira linha: Nome Fantasia, Razão Social, CNPJ -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Nome Fantasia <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" name="nome_fantasia" required style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Razão Social <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" name="razao_social" required style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">CNPJ <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" name="cnpj" required style="font-size: 11px;">
                            </div>
                        </div>
                    </div>
                    <!-- Segunda linha: Nome Contato, Telefone Contato, Email Contato -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Nome Contato</label>
                                <input type="text" class="form-control form-control-sm" name="nome_contato" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Telefone Contato</label>
                                <input type="text" class="form-control form-control-sm" name="telefone_contato" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Email Contato</label>
                                <input type="email" class="form-control form-control-sm" name="email_contato" style="font-size: 11px;">
                            </div>
                        </div>
                    </div>
                    <!-- Terceira linha: Endereço (ocupando toda a linha) -->
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Endereço</label>
                                <input type="text" class="form-control form-control-sm" name="endereco" style="font-size: 11px;">
                            </div>
                        </div>
                    </div>
                    <!-- Quarta linha: Bairro, CEP, Cidade -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Bairro</label>
                                <input type="text" class="form-control form-control-sm" name="bairro" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">CEP</label>
                                <input type="text" class="form-control form-control-sm" name="cep" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Cidade</label>
                                <input type="text" class="form-control form-control-sm" name="cidade" style="font-size: 11px;">
                            </div>
                        </div>
                    </div>
                    <!-- Quinta linha: UF, Percentual para Faturamento, Status -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">UF</label>
                                <input type="text" class="form-control form-control-sm" name="uf" maxlength="2" style="font-size: 11px;">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">Percentual para Faturamento</label>
                                <input type="number" step="0.01" class="form-control form-control-sm" name="percentual_faturamento" placeholder="Ex: 1% = 0.01" style="font-size: 11px;">
                                <small class="form-text text-muted" style="font-size: 9px;">
                                    <i class="fas fa-info-circle"></i> Exemplo: 1% = 0.01
                                </small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label style="font-size: 11px;">&nbsp;</label>
                                <div class="form-check mt-2">
                                    <input type="checkbox" class="form-check-input" name="status" value="1" checked id="status_empresa">
                                    <label class="form-check-label" for="status_empresa" style="font-size: 11px;">Empresa Ativa</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarEmpresaPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cadastro de Operadora -->
<div class="modal fade modal-cadastro-rapido" id="modalCadastroOperadora" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-operadora">
                    <i class="fas fa-broadcast-tower me-1"></i>Cadastrar Operadora
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-operadora-popup">
                    <input type="hidden" name="operadora_id" id="operadora_id_popup">
                    <div class="form-group mb-2">
                        <label style="font-size: 11px;">Nome da Operadora <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" name="nome_operadora" required style="font-size: 11px;">
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" class="form-check-input" name="status" value="1" checked id="status_operadora_popup">
                        <label class="form-check-label" for="status_operadora_popup" style="font-size: 11px;">Operadora Ativa</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarOperadoraPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lista de Operadoras -->
<div class="modal fade modal-cadastro-rapido" id="modalListaOperadoras" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-broadcast-tower me-1"></i>Gerenciar Operadoras
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <div class="row mb-2">
                    <div class="col-md-4">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Operadora:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-operadoras" placeholder="Nome da operadora..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Status:</label>
                        <select class="form-control form-control-sm" id="filtro-status-operadoras" style="font-size: 11px;">
                            <option value="">Todos</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-5 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroOperadora()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Nova Operadora
                        </button>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px;">Operadora</th>
                                <th style="font-size: 11px; text-align: center; width: 90px;">Contas</th>
                                <th style="font-size: 11px;">Status</th>
                                <th style="font-size: 11px; width: 220px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-operadoras">
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar operadoras.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Fechar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lista de Contas -->
<div class="modal fade modal-cadastro-rapido" id="modalListaContas" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-credit-card me-1"></i>Gerenciar Contas
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <div class="row mb-2">
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-contas" style="font-size: 11px;">
                            <option value="">Todas as Empresas</option>
                            @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Conta:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-contas" placeholder="Nome da conta..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Status:</label>
                        <select class="form-control form-control-sm" id="filtro-status-contas" style="font-size: 11px;">
                            <option value="">Todos</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-3 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroConta()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Nova Conta
                        </button>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px;">Empresa</th>
                                <th style="font-size: 11px;">Operadora</th>
                                <th style="font-size: 11px;">Conta</th>
                                <th style="font-size: 11px; text-align: center; width: 90px;">Telefones</th>
                                <th style="font-size: 11px;">Status</th>
                                <th style="font-size: 11px; width: 220px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-contas">
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar contas.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Fechar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cadastro/Edição de Conta -->
<div class="modal fade modal-cadastro-rapido" id="modalCadastroConta" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-conta">
                    <i class="fas fa-credit-card me-1"></i>Cadastrar Conta
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-conta-popup">
                    <input type="hidden" name="conta_id" id="conta_id_popup">
                    <div class="form-group mb-2">
                        <label style="font-size: 11px;">Empresa <span class="text-danger">*</span></label>
                        <select class="form-control form-control-sm" name="id_empresa" id="id_empresa_popup" required style="font-size: 11px;">
                            <option value="">Selecione</option>
                            @foreach($empresas as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-2">
                        <label style="font-size: 11px;">Operadora <span class="text-danger">*</span></label>
                        <select class="form-control form-control-sm" name="id_operadora" id="id_operadora_popup" required style="font-size: 11px;">
                            <option value="">Selecione</option>
                            @foreach($operadoras as $operadora)
                                <option value="{{ $operadora->id }}">{{ $operadora->nome_operadora }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-2">
                        <label style="font-size: 11px;">Nome da Conta <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" name="nome_conta" id="nome_conta_popup" required style="font-size: 11px;">
                    </div>
                    <div class="form-group mb-2">
                        <label style="font-size: 11px;">Agrupador de Conta</label>
                        <input type="text" class="form-control form-control-sm" name="agrupador_conta" id="agrupador_conta_popup" style="font-size: 11px;">
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" class="form-check-input" name="status" value="1" id="status_conta_popup" checked>
                        <label class="form-check-label" for="status_conta_popup" style="font-size: 11px;">Conta Ativa</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarContaPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>
