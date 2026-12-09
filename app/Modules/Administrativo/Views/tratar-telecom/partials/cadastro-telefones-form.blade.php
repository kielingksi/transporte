                            <!-- Filtros -->
                            @php
                                $mostrarFiltroEmpresaCadastro = !empty($mostrarFiltroEmpresaCadastro);
                                $empresasFiltroCadastro = $empresasCadastroFiltro ?? $empresas ?? $empresasGrafico ?? [];
                                $colTelefoneCadastro = $mostrarFiltroEmpresaCadastro ? 'col-md-3' : 'col-md-4';
                                $colColaboradorCadastro = $mostrarFiltroEmpresaCadastro ? 'col-md-3' : 'col-md-4';
                            @endphp
                            <div class="row mb-3" style="font-size: 11px;">
                                @if($mostrarFiltroEmpresaCadastro)
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-empresa-cadastro" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-building me-1"></i>Empresa
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-empresa-cadastro" style="font-size: 10px;">
                                            <option value="">Todas</option>
                                            @foreach($empresasFiltroCadastro as $empresaFiltro)
                                            <option value="{{ $empresaFiltro->id }}">{{ $empresaFiltro->nome_fantasia }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                @endif
                                <div class="{{ $colTelefoneCadastro }}">
                                    <div class="form-group mb-1">
                                        <label for="filtro-telefone" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-phone me-1"></i>Telefone
                                        </label>
                                        <input type="text"
                                               class="form-control form-control-sm"
                                               id="filtro-telefone"
                                               placeholder="Digite parte do número..."
                                               style="font-size: 10px;">
                                    </div>
                                </div>
                                <div class="{{ $colColaboradorCadastro }}">
                                    <div class="form-group mb-1">
                                        <label for="filtro-colaborador" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-user me-1"></i>Colaborador
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-colaborador" style="font-size: 10px;">
                                            <option value="">Todos</option>
                                            @foreach($colaboradoresCadastro ?? $colaboradores ?? [] as $colaborador)
                                            <option value="{{ $colaborador->id }}">{{ $colaborador->nome_colaborador }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label for="filtro-sem-campo" class="form-label" style="font-size: 10px;">
                                            <i class="fas fa-filter me-1"></i>Pré-Filtro
                                        </label>
                                        <select class="form-control form-control-sm" id="filtro-sem-campo" style="font-size: 10px;">
                                            <option value="">Todos</option>
                                            <option value="id_colaborador">Sem Colaborador</option>
                                            <option value="id_plano">Sem Plano</option>
                                            <option value="id_cc1">Sem CC1</option>
                                            <option value="id_cc2">Sem CC2</option>
                                            <option value="id_cc3">Sem CC3</option>
                                            <option value="status_ativo">Status Ativo</option>
                                            <option value="status_inativo">Status Inativo</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-1">
                                        <label class="form-label" style="font-size: 10px;">&nbsp;</label>
                                        <button type="button" class="btn btn-secondary btn-sm btn-block" id="btn-limpar-filtros" style="font-size: 10px;">
                                            <i class="fas fa-eraser"></i> Limpar
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Resumo -->
                            <div class="row mb-2 align-items-center resumo-telefones-cadastro" style="font-size: 11px;">
                                <div class="col">
                                    <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                                        <span class="stat-telefone stat-total" data-filtro="total" title="Clique para exibir todos os telefones da consulta">
                                            <i class="fas fa-phone"></i>
                                            <span>Total: <span id="stat-total-qtd">{{ $resumoTelefonesCadastro['total'] ?? 0 }}</span></span>
                                        </span>
                                        <span class="stat-telefone stat-sem-colaborador" data-filtro="sem_colaborador" title="Clique para filtrar telefones sem colaborador">
                                            <i class="fas fa-user-slash"></i>
                                            <span>Sem Colaborador: <span id="stat-sem-colaborador-qtd">{{ $resumoTelefonesCadastro['sem_colaborador'] ?? 0 }}</span></span>
                                        </span>
                                        <span class="stat-telefone stat-sem-plano" data-filtro="sem_plano" title="Clique para filtrar telefones sem plano">
                                            <i class="fas fa-sim-card"></i>
                                            <span>Sem Plano: <span id="stat-sem-plano-qtd">{{ $resumoTelefonesCadastro['sem_plano'] ?? 0 }}</span></span>
                                        </span>
                                        <span class="stat-telefone stat-sem-importacao" data-filtro="sem_importacao" title="Clique para filtrar telefones cadastrados sem faturamento na importação da operadora (mesma empresa)">
                                            <i class="fas fa-file-invoice"></i>
                                            <span>Sem Faturamento: <span id="stat-sem-importacao-qtd">{{ $resumoTelefonesCadastro['sem_importacao'] ?? 0 }}</span></span>
                                        </span>
                                        <span class="stat-telefone stat-com-faturamento" data-filtro="com_faturamento" title="Clique para filtrar telefones presentes no cadastro e na importação de tratamento com status Inativo">
                                            <i class="fas fa-file-invoice-dollar"></i>
                                            <span>Com Faturamento: <span id="stat-com-faturamento-qtd">{{ $resumoTelefonesCadastro['com_faturamento'] ?? 0 }}</span></span>
                                        </span>
                                        <span class="divisor-vertical-cadastro" aria-hidden="true"></span>
                                        <button type="button" class="btn btn-success btn-sm btn-exportar-excel-cadastro" id="btn-exportar-excel-cadastro-telefones" title="Exportar resultado da consulta para Excel">
                                            <svg class="icone-simbolo-excel" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                <rect x="2" y="2" width="20" height="20" rx="3" fill="#0B5C2E" stroke="#ffffff" stroke-width="1.4"></rect>
                                                <path fill="#ffffff" d="M8.1 7h2.2l1.75 3.45L13.85 7H16l-3.05 5.05L16.2 17h-2.25l-1.9-3.6L10.1 17H7.9l3.2-4.95L8.1 7z"></path>
                                            </svg>
                                            Exportar
                                        </button>
                                        @if(!empty($incluirBotoesCadastroRapido))
                                        <span class="divisor-vertical-cadastro" aria-hidden="true"></span>
                                        <button type="button" class="btn btn-warning btn-sm" id="btn-cadastro-colaborador-popup" title="Cadastrar colaborador" style="font-size: 11px;">
                                            <i class="fas fa-users me-1"></i>Colaborador
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-sm" id="btn-cadastro-plano-popup" title="Cadastrar plano" style="font-size: 11px;">
                                            <i class="fas fa-mobile-alt me-1"></i>Plano Empresa
                                        </button>
                                        <button type="button" class="btn btn-info btn-sm" id="btn-cadastro-cc-popup" title="Cadastrar centro de custo" style="font-size: 11px;">
                                            <i class="fas fa-sitemap me-1"></i>Centro de Custo
                                        </button>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Ações e totalizador da consulta -->
                            <div class="row mb-2 align-items-center" style="font-size: 11px;">
                                <div class="col-auto">
                                    <button type="button" class="btn btn-success btn-sm" id="btn-atualizar-telefones" style="font-size: 10px;">
                                        <i class="fas fa-save"></i> Atualizar Telefones
                                    </button>
                                </div>
                                <div class="col">
                                    <span id="contador-registros-consulta" class="contador-registros-consulta">
                                        Registros apresentados: 0
                                    </span>
                                </div>
                            </div>

                            <!-- Lista de Telefones -->
                            <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                                <table class="table table-sm table-striped table-hover tabela-cadastro-telefones" style="font-size: 11px;">
                                    <colgroup>
                                        <col class="col-tel">
                                        <col class="col-status">
                                        <col class="col-colaborador">
                                        <col class="col-plano">
                                        <col class="col-contrato">
                                    </colgroup>
                                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                        <tr>
                                            <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                            <th style="font-size: 10px; padding: 4px;">Status</th>
                                            <th style="font-size: 10px; padding: 4px;">Colaborador</th>
                                            <th style="font-size: 10px; padding: 4px;">Plano</th>
                                            <th style="font-size: 10px; padding: 4px;">Contr Oper</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody-telefones">
                                        <tr>
                                            <td colspan="5" class="text-center text-muted" style="padding: 20px;">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Clique em um dos botões de pré-filtro para consultar os telefones.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div id="mensagem-sem-telefones" class="text-center py-3" style="display: none;">
                                <small class="text-muted" style="font-size: 11px;">
                                    <i class="fas fa-info-circle me-1"></i>Nenhum telefone encontrado com os filtros aplicados.
                                </small>
                            </div>

                            <div class="modal fade" id="modalProgressoExportacaoCadastro" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header py-2 bg-success text-white">
                                            <h5 class="modal-title mb-0" style="font-size: 14px;">
                                                <i class="fas fa-file-excel mr-1"></i> Exportação de cadastro
                                            </h5>
                                        </div>
                                        <div class="modal-body" style="font-size: 12px;">
                                            <p class="mb-1"><strong>Arquivo:</strong> <span id="prog-exp-cad-nome">-</span></p>
                                            <p class="mb-1"><strong>Registros:</strong> <span id="prog-exp-cad-registros">0</span></p>
                                            <p class="mb-2"><strong>Tamanho estimado:</strong> <span id="prog-exp-cad-tamanho">-</span></p>
                                            <div class="progress mb-3" style="height: 22px;">
                                                <div id="prog-exp-cad-barra" class="progress-bar progress-bar-striped progress-bar-animated bg-info" role="progressbar" style="width: 0%;">0%</div>
                                            </div>
                                            <div class="row text-center mb-2">
                                                <div class="col-4">
                                                    <small class="text-muted d-block">Tempo estimado</small>
                                                    <strong id="prog-exp-cad-estimado">--</strong>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted d-block">Tempo decorrido</small>
                                                    <strong id="prog-exp-cad-decorrido">0s</strong>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted d-block">Percentual restante</small>
                                                    <strong id="prog-exp-cad-restante-pct">100%</strong>
                                                </div>
                                            </div>
                                            <p class="text-center text-muted mb-1" id="prog-exp-cad-status">Clique em Exportar para gerar o arquivo.</p>
                                            <p class="text-center mb-0"><small>Tempo restante: <strong id="prog-exp-cad-restante-tempo">--</strong></small></p>
                                        </div>
                                        <div class="modal-footer py-2" id="prog-exp-cad-acoes">
                                            <button type="button" class="btn btn-secondary btn-sm" id="btn-exp-cad-cancelar">Cancelar</button>
                                            <button type="button" class="btn btn-success btn-sm" id="btn-exp-cad-iniciar">
                                                <i class="fas fa-file-excel me-1"></i>Exportar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
