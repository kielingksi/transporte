<style>
    .modal-cadastro-rapido { z-index: 4000 !important; }
    body.modal-cadastro-rapido-aberto .modal-backdrop { z-index: 3990 !important; background-color: rgba(8, 14, 28, 0.75) !important; }
    .modal-cadastro-rapido .modal-content {
        background-color: #fff8e8 !important;
        color: #1a2b3c !important;
        border: 2px solid #1e5aa8 !important;
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.5);
    }
    .modal-cadastro-rapido .modal-header {
        background-color: #1e5aa8 !important;
        color: #ffffff !important;
        border-bottom: 1px solid #164781 !important;
    }
    .modal-cadastro-rapido .modal-title,
    .modal-cadastro-rapido .modal-header .close,
    .modal-cadastro-rapido .modal-header i { color: #ffffff !important; opacity: 1; }
    .modal-cadastro-rapido .modal-body,
    .modal-cadastro-rapido .modal-footer,
    .modal-cadastro-rapido label {
        background-color: #fff8e8 !important;
        color: #1a2b3c !important;
        border-color: #d7c9a3 !important;
    }
    .modal-cadastro-rapido .text-muted { color: #5c6b7a !important; }
    .modal-cadastro-rapido .form-control,
    .modal-cadastro-rapido .form-control:focus {
        background-color: #ffffff !important;
        color: #1a2b3c !important;
        border: 1px solid #8aa4c5 !important;
    }
    .modal-cadastro-rapido .table,
    .modal-cadastro-rapido .table td,
    .modal-cadastro-rapido .table th { color: #1a2b3c !important; border-color: #d3deea !important; }
    .modal-cadastro-rapido .table thead th {
        background-color: #d9e8fb !important;
        color: #0b1220 !important;
        font-size: 12px !important;
    }
    .modal-cadastro-rapido .table tbody tr:nth-child(even) { background-color: #fffdf6 !important; color: #1a2b3c !important; }
    .modal-cadastro-rapido .table tbody tr:nth-child(odd) { background-color: #f4efe0 !important; color: #1a2b3c !important; }
    .btn-abrir-popup-colaborador,
    .btn-abrir-popup-plano,
    .btn-abrir-popup-cc { display: none !important; }
</style>
<!-- Modal Lista de Colaboradores -->
<div class="modal fade modal-cadastro-rapido" id="modalListaColaboradores" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-users me-1"></i>Gerenciar Colaboradores
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <!-- Filtros -->
                <div class="row mb-2">
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-colaboradores" style="font-size: 11px;">
                            <option value="">Todas as Empresas</option>
                            @foreach(($empresas ?? []) as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Colaborador:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-colaboradores" placeholder="Nome do colaborador..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Status:</label>
                        <select class="form-control form-control-sm" id="filtro-status-colaboradores" style="font-size: 11px;">
                            <option value="">Todos</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-3 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroColaborador()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Novo Colaborador
                        </button>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px;">Empresa</th>
                                <th style="font-size: 11px;">Colaborador</th>
                                <th style="font-size: 11px;">CPF</th>
                                <th style="font-size: 11px; text-align: center; width: 90px;">Telefones</th>
                                <th style="font-size: 11px;">Status</th>
                                <th style="font-size: 11px; width: 220px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-colaboradores">
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar colaboradores.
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

<!-- Modal Lista de Planos -->
<div class="modal fade modal-cadastro-rapido" id="modalListaPlanos" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-mobile-alt me-1"></i>Gerenciar Planos
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <!-- Filtros -->
                <div class="row mb-2">
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-planos" style="font-size: 11px;">
                            <option value="">Todas as Empresas</option>
                            @foreach(($empresas ?? []) as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Plano:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-planos" placeholder="Nome do plano..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Status:</label>
                        <select class="form-control form-control-sm" id="filtro-status-planos" style="font-size: 11px;">
                            <option value="">Todos</option>
                            <option value="ativo">Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>
                    <div class="col-md-3 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroPlano()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Novo Plano
                        </button>
                    </div>
                </div>
                <!-- Lista de Planos -->
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px; padding: 6px;">Empresa</th>
                                <th style="font-size: 11px; padding: 6px;">Plano</th>
                                <th style="font-size: 11px; padding: 6px;">Valor</th>
                                <th style="font-size: 11px; padding: 6px; text-align: center; width: 90px;">Telefones</th>
                                <th style="font-size: 11px; padding: 6px; width: 150px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-planos">
                            <tr>
                                <td colspan="5" class="text-center text-muted" style="font-size: 11px;">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar planos.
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

<!-- Modal Cadastro/Edição de Plano -->
<div class="modal fade modal-cadastro-rapido" id="modalCadastroPlano" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-plano">
                    <i class="fas fa-mobile-alt me-1"></i>Cadastrar Plano
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-plano-popup">
                    <input type="hidden" name="plano_id" id="plano_id_popup">
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Empresa <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="id_empresa" id="id_empresa_plano_popup" required style="font-size: 11px;">
                                <option value="">Selecione</option>
                                @foreach(($empresas ?? []) as $empresa)
                                    <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Nome do Plano <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="nome_plano" id="nome_plano_popup" required style="font-size: 11px;">
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Valor</label>
                            <input type="number" step="0.01" class="form-control form-control-sm" name="valor" id="valor_plano_popup" style="font-size: 11px;" placeholder="0.00">
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Status</label>
                            <select class="form-control form-control-sm" name="status" id="status_plano_popup" style="font-size: 11px;">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>
                    <!-- Campo de Telefones para Vinculação (na edição) -->
                    <div class="form-group mb-2" id="div-telefones-vinculacao-edicao-plano" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones para Vincular ao Plano:</label>
                        <textarea class="form-control form-control-sm" name="telefones_vinculacao_edicao" id="telefones_vinculacao_edicao_plano_popup" rows="4" style="font-size: 11px;" placeholder="Digite ou cole os números de telefone (um por linha)"></textarea>
                        <small class="form-text text-muted" style="font-size: 10px;">
                            <i class="fas fa-info-circle"></i> Digite um telefone por linha. Apenas telefones existentes na tabela telecom_telefones serão vinculados.
                        </small>
                    </div>
                    <!-- Lista de Telefones Vinculados (apenas na edição) -->
                    <div id="div-telefones-vinculados-plano" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones Vinculados ao Plano:</label>
                        <div class="table-responsive" style="max-height: 250px; overflow-y: auto; margin-top: 5px;">
                            <table class="table table-sm table-striped table-hover" style="font-size: 10px; margin-bottom: 0;">
                                <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                    <tr>
                                        <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                        <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                        <th style="font-size: 10px; padding: 4px;">Conta</th>
                                        <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                        <th style="font-size: 10px; padding: 4px;">Colaborador</th>
                                        <th style="font-size: 10px; padding: 4px; width: 80px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-telefones-vinculados-plano">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted" style="font-size: 10px;">
                                            <i class="fas fa-spinner fa-spin"></i> Carregando telefones...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- Campo de Telefones para Vinculação (apenas no cadastro) -->
                    <div class="form-group mb-2" id="div-telefones-vinculacao-cadastro-plano" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones para Vincular:</label>
                        <textarea class="form-control form-control-sm" name="telefones_vinculacao" id="telefones_vinculacao_plano_popup" rows="4" style="font-size: 11px;" placeholder="Digite ou cole os números de telefone (um por linha)"></textarea>
                        <small class="form-text text-muted" style="font-size: 10px;">
                            <i class="fas fa-info-circle"></i> Digite um telefone por linha. Apenas telefones existentes na tabela telecom_telefones serão vinculados.
                        </small>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarPlanoPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cadastro/Edição de Colaborador -->
<div class="modal fade modal-cadastro-rapido" id="modalCadastroColaborador" tabindex="-1">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-colaborador">
                    <i class="fas fa-users me-1"></i>Cadastrar Colaborador(es)
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-colaborador-popup">
                    <input type="hidden" name="colaborador_id" id="colaborador_id_popup">
                    <!-- Primeira linha: Empresa, Nome, CPF -->
                    <div class="row mb-2">
                        <div class="col-md-4">
                            <label style="font-size: 11px;">Empresa <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="id_empresa" id="id_empresa_colaborador_popup" required style="font-size: 11px;">
                                <option value="">Selecione</option>
                                @foreach(($empresas ?? []) as $empresa)
                                    <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4" id="div-nome-simples-colaborador" style="display: none;">
                            <label style="font-size: 11px;">Nome do Colaborador <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="nome_colaborador" id="nome_colaborador_popup" required style="font-size: 11px;">
                        </div>
                        <div class="col-md-4" id="div-nome-simples-colaborador-cpf" style="display: none;">
                            <label for="cpf_colaborador_popup" style="font-size: 11px; display: flex; justify-content: space-between; align-items: center; gap: 6px;">
                                <span>Documento <small class="text-muted">(Opcional)</small></span>
                                <select id="tipo_documento_colaborador_popup" aria-label="Tipo de documento" style="font-size: 11px; width: auto; height: 22px; padding: 0 4px;">
                                    <option value="cpf">CPF</option>
                                    <option value="cnpj">CNPJ</option>
                                </select>
                            </label>
                            <input type="text" class="form-control form-control-sm" name="cpf" id="cpf_colaborador_popup" style="font-size: 11px;" inputmode="numeric" maxlength="14" placeholder="000.000.000-00">
                        </div>
                    </div>
                    <!-- Segunda linha: Ativar Login (Checkbox), Senha, Perfil -->
                    <div class="row mb-2" id="div-campos-login-perfil" style="display: none;">
                        <div class="col-md-4">
                            <div class="form-check mt-3">
                                <input type="checkbox" class="form-check-input" name="ativar_login" id="ativar_login_colaborador_popup" style="font-size: 11px;">
                                <label class="form-check-label" for="ativar_login_colaborador_popup" style="font-size: 11px;">
                                    Ativar Login
                                </label>
                            </div>
                            <input type="hidden" name="login" id="login_colaborador_popup" value="">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;" for="senha_colaborador_popup">Senha</label>
                            <input type="password" class="form-control form-control-sm" name="senha" id="senha_colaborador_popup" style="font-size: 11px;" placeholder="Informe a senha" autocomplete="new-password">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;" for="perfil_colaborador_popup">Perfil</label>
                            <select class="form-control form-control-sm" name="perfil" id="perfil_colaborador_popup" style="font-size: 11px;">
                                <option value="">Selecione</option>
                                <option value="master">Master</option>
                                <option value="parceiro">Parceiro</option>
                                <option value="empresa">Empresa</option>
                                <option value="admin">Admin</option>
                                <option value="user">User</option>
                            </select>
                        </div>
                    </div>
                    <!-- Terceira linha: Cidade, UF, CEP -->
                    <div class="row mb-2" id="div-campos-endereco-1" style="display: none;">
                        <div class="col-md-4">
                            <label style="font-size: 11px;">Cidade</label>
                            <input type="text" class="form-control form-control-sm" name="cidade" id="cidade_colaborador_popup" style="font-size: 11px;">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;">UF</label>
                            <input type="text" class="form-control form-control-sm" name="uf" id="uf_colaborador_popup" maxlength="2" style="font-size: 11px;">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;">CEP</label>
                            <input type="text" class="form-control form-control-sm" name="cep" id="cep_colaborador_popup" style="font-size: 11px;">
                        </div>
                    </div>
                    <!-- Quarta linha: Endereço, Bairro, Cargo -->
                    <div class="row mb-2" id="div-campos-endereco-2" style="display: none;">
                        <div class="col-md-4">
                            <label style="font-size: 11px;">Endereço</label>
                            <input type="text" class="form-control form-control-sm" name="endereco" id="endereco_colaborador_popup" style="font-size: 11px;">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;">Bairro</label>
                            <input type="text" class="form-control form-control-sm" name="bairro" id="bairro_colaborador_popup" style="font-size: 11px;">
                        </div>
                        <div class="col-md-4">
                            <label style="font-size: 11px;">Cargo</label>
                            <select class="form-control form-control-sm" name="cargo" id="cargo_colaborador_popup" style="font-size: 11px;">
                                <option value="">Selecione</option>
                                <option value="Proprietario">Proprietário</option>
                                <option value="Gerente">Gerente</option>
                                <option value="Supervisor">Supervisor</option>
                                <option value="Analista">Analista</option>
                                <option value="Funcionario">Funcionário</option>
                                <option value="Associado">Associado</option>
                                <option value="Gestor Unidade">Gestor Unidade</option>
                                <option value="Administrativo">Administrativo</option>
                            </select>
                        </div>
                    </div>
                    <!-- Quinta linha: Email de Contato -->
                    <div class="row mb-2" id="div-campos-email" style="display: none;">
                        <div class="col-md-12">
                            <label style="font-size: 11px;">Email de Contato</label>
                            <input type="email" class="form-control form-control-sm" name="email_contato" id="email_contato_colaborador_popup" style="font-size: 11px;">
                        </div>
                    </div>
                    <!-- Lista de Telefones Vinculados (apenas na edição) -->
                    <div id="div-telefones-vinculados-colaborador" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones Vinculados ao Colaborador:</label>
                        <div class="table-responsive" style="max-height: 250px; overflow-y: auto; margin-top: 5px;">
                            <table class="table table-sm table-striped table-hover" style="font-size: 10px; margin-bottom: 0;">
                                <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                    <tr>
                                        <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                        <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                        <th style="font-size: 10px; padding: 4px;">Conta</th>
                                        <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                        <th style="font-size: 10px; padding: 4px;">Plano</th>
                                        <th style="font-size: 10px; padding: 4px; width: 80px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-telefones-vinculados-colaborador">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted" style="font-size: 10px;">
                                            <i class="fas fa-spinner fa-spin"></i> Carregando telefones...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- Campo de Telefones para Vinculação (apenas no cadastro) -->
                    <div class="form-group mb-2" id="div-telefones-vinculacao-cadastro" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones para Vincular:</label>
                        <textarea class="form-control form-control-sm" name="telefones_vinculacao" id="telefones_vinculacao_popup" rows="4" style="font-size: 11px;" placeholder="Digite ou cole os números de telefone (um por linha)"></textarea>
                        <small class="form-text text-muted" style="font-size: 10px;">
                            <i class="fas fa-info-circle"></i> Digite um telefone por linha. Apenas telefones existentes na tabela telecom_telefones serão vinculados.
                        </small>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarColaboradorPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cadastro/Edição de Categoria CC -->
<div class="modal fade modal-cadastro-rapido" id="modalCadastroCategoriaCC" tabindex="-1" style="z-index: 1060 !important;">
    <div class="modal-dialog modal-md" style="z-index: 1061 !important; position: relative;">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-categoria-cc">
                    <i class="fas fa-tags me-1"></i>Cadastrar Categoria
                </h5>
                <button type="button" class="close" onclick="fecharModalCategoriaCC()">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-categoria-cc-popup">
                    <input type="hidden" name="categoria_id" id="categoria_id_popup">
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Empresa <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="id_empresa" id="id_empresa_categoria_popup" required style="font-size: 11px;">
                                <option value="">Selecione</option>
                                @foreach(($empresas ?? []) as $empresa)
                                    <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Nível CC <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="nivel_cc" id="nivel_cc_popup" required style="font-size: 11px;">
                                <option value="">Selecione</option>
                                <option value="1">C1</option>
                                <option value="2">C2</option>
                                <option value="3">C3</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <label style="font-size: 11px;">Nome da Categoria <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="nome_categoria" id="nome_categoria_popup" required style="font-size: 11px;">
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-12">
                            <label style="font-size: 11px;">Status</label>
                            <select class="form-control form-control-sm" name="status" id="status_categoria_popup" style="font-size: 11px;">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" onclick="fecharModalCategoriaCC()" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarCategoriaCCPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lista de Centros de Custo -->
<div class="modal fade modal-cadastro-rapido" id="modalListaCentrosCusto" tabindex="-1" style="z-index: 1050;">
    <div class="modal-dialog modal-lg" style="z-index: 1051;">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;">
                    <i class="fas fa-sitemap me-1"></i>Gerenciar Centros de Custo
                </h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2">
                <!-- Botões para alternar entre Categoria e Centro de Custo -->
                <div class="row mb-2" style="justify-content: center;">
                    <div class="col-auto">
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btn-mostrar-categorias-cc" style="font-size: 11px;">
                            <i class="fas fa-tags me-1"></i>Categoria
                        </button>
                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-primary btn-sm" id="btn-mostrar-centros-custo" style="font-size: 11px;">
                            <i class="fas fa-sitemap me-1"></i>Centro de Custo
                        </button>
                    </div>
                </div>
                
                <hr style="margin: 10px 0; border-color: #ddd;">
                
                <!-- Filtros - Categorias (mostrar quando botão Categoria estiver ativo) -->
                <div class="row mb-2" id="filtros-categorias-cc" style="display: none;">
                    <div class="col-md-4">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-categorias-cc" style="font-size: 11px;">
                            <option value="">Todas as Empresas</option>
                            @foreach(($empresas ?? []) as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Categoria:</label>
                        <select class="form-control form-control-sm" id="filtro-categoria-categorias-cc" style="font-size: 11px;">
                            <option value="">Todas as Categorias</option>
                        </select>
                    </div>
                    <div class="col-md-4 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroCategoriaCC()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Nova Categoria
                        </button>
                    </div>
                </div>
                
                <!-- Filtros - Centros de Custo (mostrar quando botão Centro de Custo estiver ativo) -->
                <div class="row mb-2" id="filtros-centros-custo">
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Empresa:</label>
                        <select class="form-control form-control-sm" id="filtro-empresa-cc" style="font-size: 11px;">
                            <option value="">Todas as Empresas</option>
                            @foreach(($empresas ?? []) as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Categoria:</label>
                        <select class="form-control form-control-sm" id="filtro-categoria-cc" style="font-size: 11px;">
                            <option value="">Todas as Categorias</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size: 11px; font-weight: bold;">Filtrar por Centro de Custo:</label>
                        <input type="text" class="form-control form-control-sm" id="filtro-nome-cc" placeholder="Nome do centro de custo..." style="font-size: 11px;">
                    </div>
                    <div class="col-md-3 text-right">
                        <label style="font-size: 11px;">&nbsp;</label><br>
                        <button type="button" class="btn btn-primary btn-sm" onclick="abrirCadastroCentroCusto()" style="font-size: 11px;">
                            <i class="fas fa-plus me-1"></i>Cadastrar Novo Centro de Custo
                        </button>
                    </div>
                </div>
                
                <hr style="margin: 10px 0; border-color: #ddd;">
                
                <!-- Lista de Categorias (oculta inicialmente) -->
                <div class="table-responsive" id="div-lista-categorias-cc" style="max-height: 400px; overflow-y: auto; display: none;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px; padding: 6px;">Empresa</th>
                                <th style="font-size: 11px; padding: 6px;">Nome Categoria</th>
                                <th style="font-size: 11px; padding: 6px;">Nível CC</th>
                                <th style="font-size: 11px; padding: 6px; width: 150px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-categorias-cc-modal">
                            <tr>
                                <td colspan="4" class="text-center text-muted" style="font-size: 11px;">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar categorias.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Lista de Centros de Custo -->
                <div class="table-responsive" id="div-lista-centros-custo" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th style="font-size: 11px; padding: 6px;">Empresa</th>
                                <th style="font-size: 11px; padding: 6px;">Categoria (Nível)</th>
                                <th style="font-size: 11px; padding: 6px;">Centro de Custo</th>
                                <th style="font-size: 11px; padding: 6px; text-align: center; width: 90px;">Telefones</th>
                                <th style="font-size: 11px; padding: 6px; width: 230px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-lista-cc">
                            <tr>
                                <td colspan="5" class="text-center text-muted" style="font-size: 11px;">
                                    <i class="fas fa-filter me-1"></i>Use os filtros acima para buscar centros de custo.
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

<!-- Modal Cadastro/Edição de Centro de Custo -->
<div class="modal fade modal-cadastro-rapido" id="modalCadastroCentroCusto" tabindex="-1" style="z-index: 1060 !important;">
    <div class="modal-dialog modal-md" style="z-index: 1061 !important; position: relative;">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size: 14px;" id="titulo-modal-cc">
                    <i class="fas fa-sitemap me-1"></i>Cadastrar Centro de Custo
                </h5>
                <button type="button" class="close" onclick="fecharModalCentroCusto()">&times;</button>
            </div>
            <div class="modal-body py-2">
                <form id="form-cc-popup">
                    <input type="hidden" name="cc_id" id="cc_id_popup">
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Empresa <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="id_empresa" id="id_empresa_cc_popup" required style="font-size: 11px;">
                                <option value="">Selecione</option>
                                @foreach(($empresas ?? []) as $empresa)
                                    <option value="{{ $empresa->id }}">{{ $empresa->nome_fantasia }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Categoria <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm" name="id_categoria" id="id_categoria_cc_popup" required style="font-size: 11px;">
                                <option value="">Selecione primeiro a Empresa</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Nome do Centro de Custo <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" name="nome_cc" id="nome_cc_popup" required style="font-size: 11px;">
                        </div>
                        <div class="col-md-6">
                            <label style="font-size: 11px;">Status</label>
                            <select class="form-control form-control-sm" name="status" id="status_cc_popup" style="font-size: 11px;">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>
                    <!-- Campo de Telefones para Vinculação (na edição) -->
                    <div class="form-group mb-2" id="div-telefones-vinculacao-edicao-cc" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones para Vincular ao Centro de Custo:</label>
                        <textarea class="form-control form-control-sm" name="telefones_vinculacao_edicao" id="telefones_vinculacao_edicao_cc_popup" rows="4" style="font-size: 11px;" placeholder="Digite ou cole os números de telefone (um por linha)"></textarea>
                        <small class="form-text text-muted" style="font-size: 10px;">
                            <i class="fas fa-info-circle"></i> Digite um telefone por linha. Apenas telefones existentes na tabela telecom_telefones serão vinculados.
                            <br><span id="info-nivel-cc" style="font-weight: bold; color: #007bff;"></span>
                        </small>
                    </div>
                    <!-- Lista de Telefones Vinculados (apenas na edição) -->
                    <div id="div-telefones-vinculados-cc" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones Vinculados ao Centro de Custo:</label>
                        <div class="table-responsive" style="max-height: 250px; overflow-y: auto; margin-top: 5px;">
                            <table class="table table-sm table-striped table-hover" style="font-size: 10px; margin-bottom: 0;">
                                <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                    <tr>
                                        <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                        <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                        <th style="font-size: 10px; padding: 4px;">Conta</th>
                                        <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                        <th style="font-size: 10px; padding: 4px;">Colaborador</th>
                                        <th style="font-size: 10px; padding: 4px; width: 80px;">Ações</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-telefones-vinculados-cc">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted" style="font-size: 10px;">
                                            <i class="fas fa-spinner fa-spin"></i> Carregando telefones...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- Campo de Telefones para Vinculação (apenas no cadastro) -->
                    <div class="form-group mb-2" id="div-telefones-vinculacao-cadastro-cc" style="display: none;">
                        <hr style="margin: 10px 0; border-color: #ddd;">
                        <label style="font-size: 11px; font-weight: bold;">Telefones para Vincular:</label>
                        <textarea class="form-control form-control-sm" name="telefones_vinculacao" id="telefones_vinculacao_cc_popup" rows="4" style="font-size: 11px;" placeholder="Digite ou cole os números de telefone (um por linha)"></textarea>
                        <small class="form-text text-muted" style="font-size: 10px;">
                            <i class="fas fa-info-circle"></i> Digite um telefone por linha. Apenas telefones existentes na tabela telecom_telefones serão vinculados.
                            <br><span id="info-nivel-cc-cadastro" style="font-weight: bold; color: #007bff;"></span>
                        </small>
                    </div>
                </form>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" onclick="fecharModalCentroCusto()" style="font-size: 11px;">Cancelar</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="salvarCentroCustoPopup()" style="font-size: 11px;">
                    <i class="fas fa-save me-1"></i>Salvar
                </button>
            </div>
        </div>
    </div>
</div>
