<style>
    #painel-rh-home .form-control,
    #painel-rh-home .form-control:focus {
        background-color: #0b1220 !important;
        border: 1px solid #7eb6ff !important;
        color: #ffffff !important;
        font-size: 11px !important;
        min-height: 31px;
        box-shadow: none !important;
        outline: none !important;
    }
    #painel-rh-home label,
    #modal-rh-home .form-label {
        color: #dbe7f3;
        font-size: 10px;
        margin-bottom: 2px;
    }
    #modal-rh-home .modal-content {
        background-color: #152238;
        color: #dbe7f3;
        border: 1px solid #7eb6ff;
    }
    #modal-rh-home .modal-header,
    #modal-rh-home .modal-footer {
        border-color: #27436b;
        padding: 0.45rem 0.85rem;
    }
    #modal-rh-home .modal-title,
    #modal-rh-home .close {
        color: #dbe7f3;
        font-size: 12px;
    }
    #modal-rh-home .modal-body {
        padding: 0.65rem 0.85rem;
    }
    #modal-rh-home .form-group {
        margin-bottom: 0.55rem;
    }
    #modal-rh-home .form-control,
    #modal-rh-home .form-control:focus {
        background-color: #0b1220 !important;
        border: 1px solid #7eb6ff !important;
        color: #ffffff !important;
        font-size: 12px !important;
        min-height: 31px;
        padding: 0.2rem 0.5rem;
    }
    #modal-rh-home textarea.form-control {
        min-height: 72px;
        height: auto;
    }
    #modal-rh-home .btn-sm {
        min-height: 31px !important;
        height: 31px;
        font-size: 12px !important;
        padding: 0 12px !important;
    }
    #grupo-rh-arquivos {
        border-top: 1px solid #27436b;
        padding: 0.75rem 0.85rem 0.9rem;
    }
    #grupo-rh-arquivos .rh-arquivos-titulo {
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 8px;
    }
    #grupo-rh-arquivos .rh-arquivos-vincular {
        display: flex;
        gap: 8px;
        align-items: center;
        margin-bottom: 10px;
    }
    #grupo-rh-arquivos input[type="file"] {
        flex: 1;
        min-width: 0;
        color: #dbe7f3;
        font-size: 12px;
    }
    #lista-rh-arquivos {
        list-style: none;
        margin: 0;
        padding: 0;
        border: 1px solid #27436b;
        border-radius: 4px;
        background: #0b1220;
    }
    #lista-rh-arquivos li {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 8px;
        border-bottom: 1px solid #27436b;
        font-size: 12px;
    }
    #lista-rh-arquivos li:last-child {
        border-bottom: 0;
    }
    #lista-rh-arquivos .rh-arquivo-nome {
        flex: 1;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    #lista-rh-arquivos .rh-arquivo-acoes {
        display: flex;
        gap: 6px;
        flex-shrink: 0;
    }
    #lista-rh-arquivos .rh-arquivo-acoes .btn {
        min-height: 26px !important;
        height: 26px;
        font-size: 11px !important;
        padding: 0 8px !important;
        white-space: nowrap;
    }
    #tabela-rh-home .btn {
        min-height: 24px !important;
        height: auto;
    }
    #tabela-rh-home th.acao-rh,
    #tabela-rh-home td.acao-rh {
        width: 52px;
        text-align: center;
        vertical-align: middle;
        border-right: 1px solid #4d6d99;
        padding: 6px 4px;
        white-space: nowrap;
    }
</style>

<div class="card d-none" id="painel-rh-home">
    <div class="card-header cabecalho-consulta-transportes">
        <div class="linha-cabecalho-consulta">
            <h3 class="card-title mb-0 titulo-linha-consulta">
                <i class="fas fa-id-badge me-2"></i>RH
            </h3>
            <div class="botoes-linha-consulta d-none" id="botoes-rh-home">
                <a href="{{ route('home') }}" class="btn btn-sm btn-menu-inicial-transportes" title="Voltar ao menu inicial">
                    <i class="fas fa-home me-1"></i>Menu Inicial
                </a>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="px-3 pt-3 pb-2 d-flex align-items-center" style="gap: 10px;">
            <button type="button" class="btn btn-success btn-sm" id="btn-adicionar-rh-home" style="font-size: 11px;">
                <i class="fas fa-plus me-1"></i>Adicionar colaborador
            </button>
        </div>
        <div class="table-responsive px-3 pb-3">
            <table class="table table-sm table-hover mb-0" id="tabela-rh-home" style="font-size: 12px;">
                <thead>
                    <tr>
                        <th class="acao-rh" title="Gerar contrato">Contrato</th>
                        <th class="acao-rh">Editar</th>
                        <th class="acao-rh">Excluir</th>
                        <th>Nome completo</th>
                        <th>CPF</th>
                        <th>Tipo</th>
                        <th>Função</th>
                        <th class="text-right">Diária</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Carregando colaboradores...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-rh-home" tabindex="-1" role="dialog" aria-labelledby="modal-rh-home-titulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <form id="form-rh-home">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-rh-home-titulo">
                        <i class="fas fa-plus me-1"></i>Adicionar colaborador
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="rh-id">
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label for="rh-nome" class="form-label">Nome completo *</label>
                            <input type="text" class="form-control form-control-sm" id="rh-nome" maxlength="255" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="rh-tipo" class="form-label">Tipo *</label>
                            <select class="form-control form-control-sm" id="rh-tipo" required>
                                <option value="pf">Pessoa física</option>
                                <option value="mei">MEI</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="rh-endereco" class="form-label">Endereço</label>
                        <input type="text" class="form-control form-control-sm" id="rh-endereco" maxlength="255">
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="rh-cpf" class="form-label">CPF *</label>
                            <input type="text" class="form-control form-control-sm" id="rh-cpf" maxlength="14" inputmode="numeric" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="rh-rg" class="form-label">RG</label>
                            <input type="text" class="form-control form-control-sm" id="rh-rg" maxlength="30">
                        </div>
                        <div class="col-md-4 form-group">
                            <label for="rh-telefone" class="form-label">Telefone de contato</label>
                            <input type="text" class="form-control form-control-sm" id="rh-telefone" maxlength="20" inputmode="tel">
                        </div>
                        <div class="col-md-4 form-group d-none" id="grupo-rh-cnpj">
                            <label for="rh-cnpj" class="form-label">CNPJ (MEI) *</label>
                            <input type="text" class="form-control form-control-sm" id="rh-cnpj" maxlength="18" inputmode="numeric">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="rh-banco" class="form-label">Banco</label>
                            <input type="text" class="form-control form-control-sm" id="rh-banco" maxlength="255">
                        </div>
                        <div class="col-md-2 form-group">
                            <label for="rh-agencia" class="form-label">Agência</label>
                            <input type="text" class="form-control form-control-sm" id="rh-agencia" maxlength="20">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="rh-conta" class="form-label">Conta</label>
                            <input type="text" class="form-control form-control-sm" id="rh-conta" maxlength="30">
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="rh-pix" class="form-label">Código PIX</label>
                            <input type="text" class="form-control form-control-sm" id="rh-pix" maxlength="255">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="rh-funcao" class="form-label">Função a ser contratada *</label>
                            <select class="form-control form-control-sm" id="rh-funcao" required>
                                <option value="">Selecione...</option>
                                <option value="auxiliar_carga">Auxiliar de carga</option>
                                <option value="conferente">Conferente</option>
                                <option value="motorista">Motorista</option>
                                <option value="gestor_unidade">Gestor Unidade</option>
                                <option value="administrativo">Administrativo</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="rh-diaria" class="form-label">Valor mensal (R$) *</label>
                            <input type="text" class="form-control form-control-sm" id="rh-diaria" inputmode="decimal" placeholder="0,00" maxlength="30" autocomplete="off" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="rh-data-contratacao" class="form-label">Data de contratação *</label>
                            <input type="date" class="form-control form-control-sm" id="rh-data-contratacao" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="rh-perfil" class="form-label">Perfil</label>
                            <select class="form-control form-control-sm" id="rh-perfil">
                                <option value="">Selecione...</option>
                                <option value="master">Master</option>
                                <option value="parceiro">Parceiro</option>
                                <option value="empresa">Empresa</option>
                                <option value="admin">Admin</option>
                                <option value="user">User</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="rh-senha" class="form-label">Senha</label>
                            <input type="password" class="form-control form-control-sm" id="rh-senha" maxlength="255" autocomplete="off" placeholder="Informe a senha">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="rh-obrigacoes" class="form-label">Obrigações</label>
                        <textarea class="form-control form-control-sm" id="rh-obrigacoes" rows="3" maxlength="4000"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger btn-sm" id="btn-contrato-rh-home">
                        <i class="fas fa-file-pdf me-1"></i>Gerar contrato
                    </button>
                    <button type="submit" class="btn btn-success btn-sm" id="btn-salvar-rh-home">
                        <i class="fas fa-save me-1"></i>Salvar
                    </button>
                </div>
            </form>
            <div id="grupo-rh-arquivos" class="d-none">
                <div class="rh-arquivos-titulo">Arquivos vinculados</div>
                <div class="rh-arquivos-vincular">
                    <input type="file" id="rh-arquivo" accept="application/pdf,.pdf,image/jpeg,image/png,image/gif,image/webp,image/bmp,.jpg,.jpeg,.png,.gif,.webp,.bmp" multiple>
                    <button type="button" class="btn btn-primary btn-sm" id="btn-vincular-rh-arquivo">
                        <i class="fas fa-paperclip me-1"></i>Vincular
                    </button>
                </div>
                <ul id="lista-rh-arquivos">
                    <li class="text-muted">Nenhum arquivo vinculado.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
