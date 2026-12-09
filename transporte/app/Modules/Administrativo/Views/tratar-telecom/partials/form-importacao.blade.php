                            <!-- Formulário de Importação Compacto -->
                            <form id="form-importar-telecom" action="{{ route('telecom-importacao.store') }}" method="POST" enctype="multipart/form-data" data-url-filtrar-contas="{{ Route::has('telecom-contas.filtrar') ? route('telecom-contas.filtrar') : '' }}">
                                @csrf
                                
                                @if(!empty($isGestaoTransportes))
                                <div class="layout-importar-manifesto {{ (!empty($isConsultaManHome) || !empty($isConsultaRteHome)) ? 'layout-manifesto-ativo' : '' }} {{ (empty($isConsultaManHome) && empty($isConsultaRteHome) && empty($isConsultaMovHome)) ? 'layout-nfe-ativo' : '' }}" id="layout-importar-manifesto">
                                    <div class="moldura-importar-manifesto">
                                        <div class="form-group campo-tipo-importacao mb-2">
                                            <label for="tipo_importacao" class="form-label" style="font-size: 12px;">
                                                <i class="fas fa-cogs mr-1"></i>Tipo de Importação <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-control form-control-sm @error('tipo_importacao') is-invalid @enderror"
                                                    id="tipo_importacao" name="tipo_importacao" required style="font-size: 11px;">
                                                <option value="">Selecione o tipo</option>
                                                <option value="nota_fiscal" {{ old('tipo_importacao') == 'nota_fiscal' ? 'selected' : '' }}>
                                                    📄 Importar Nota Fiscal
                                                </option>
                                                <option value="extrato_sicob" {{ old('tipo_importacao') == 'extrato_sicob' ? 'selected' : '' }}>
                                                    📊 Importar Extrato SICOB
                                                </option>
                                                <option value="manifesto_centro_sul" {{ old('tipo_importacao', in_array(strtolower((string) request('consulta')), ['manifestos', 'comercial'], true) ? 'manifesto_centro_sul' : '') == 'manifesto_centro_sul' ? 'selected' : '' }}>
                                                    📋 Importar Manifesto CS
                                                </option>
                                                <option value="manifesto_rte" {{ old('tipo_importacao') == 'manifesto_rte' ? 'selected' : '' }}>
                                                    📋 Importar Manifesto RTE
                                                </option>
                                            </select>
                                            @error('tipo_importacao')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="form-group mb-2 {{ (!empty($isConsultaManHome) || !empty($isConsultaRteHome)) ? '' : 'd-none' }}" id="campo-empresa-manifesto">
                                            <label for="id_tomador" class="form-label" style="font-size: 12px;">Empresa <span class="text-danger">*</span></label>
                                            <select class="form-control form-control-sm @error('id_tomador') is-invalid @enderror"
                                                    id="id_tomador" name="id_tomador" style="font-size: 11px;">
                                                <option value="">Selecione a empresa</option>
                                                @foreach($tomadoresCadastroNf ?? [] as $tomadorNf)
                                                    <option value="{{ $tomadorNf['id'] }}" {{ (string) old('id_tomador') === (string) $tomadorNf['id'] ? 'selected' : '' }}>
                                                        {{ $tomadorNf['nome_tomador'] }}{{ !empty($tomadorNf['numero_documento_tomador']) ? ' — ' . $tomadorNf['numero_documento_tomador'] : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('id_tomador')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="form-group mb-2 {{ (!empty($isConsultaManHome) || !empty($isConsultaRteHome)) ? '' : 'd-none' }}" id="campo-data-chegada-manifesto">
                                            <label for="data_chegada" class="form-label" style="font-size: 12px;">Data de chegada <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control form-control-sm @error('data_chegada') is-invalid @enderror"
                                                   id="data_chegada" name="data_chegada"
                                                   value="{{ old('data_chegada') }}" style="font-size: 11px;">
                                            @error('data_chegada')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="form-group campo-arquivo-importacao mb-2">
                                            <label for="arquivo" class="form-label" style="font-size: 12px;">Caminho <span class="text-danger">*</span></label>
                                            <div class="custom-file">
                                                <input type="file" class="custom-file-input @error('arquivo') is-invalid @enderror"
                                                       id="arquivo" name="arquivo" accept=".pdf,application/pdf" required style="font-size: 11px;">
                                                <label class="custom-file-label" for="arquivo" style="font-size: 11px;">Selecione...</label>
                                            </div>
                                            @error('arquivo')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="form-group campo-botao-importacao mb-1">
                                            <button type="submit" class="btn btn-primary btn-sm" id="btnImportar" style="font-size: 11px;">
                                                <i class="fas fa-upload me-1"></i>Importar
                                            </button>
                                        </div>
                                        <div id="progressContainer" class="mt-1" style="display: none;">
                                            <div class="progress" style="height: 15px;">
                                                <div class="progress-bar progress-bar-striped progress-bar-animated"
                                                     role="progressbar" style="width: 0%" id="progressBar">
                                                    <small id="progressText" style="font-size: 10px;">0%</small>
                                                </div>
                                            </div>
                                            <small class="text-muted" id="progressStatus" style="font-size: 10px;">Preparando...</small>
                                        </div>
                                    </div>
                                    <div class="moldura-totalizador-manifesto-home" id="moldura-totalizador-importacao-nfe">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th>Mês</th>
                                                    <th>Quantidade</th>
                                                    <th>Valor total</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbody-totalizador-importacao-nfe">
                                                <tr>
                                                    <td colspan="3" class="text-center text-muted">Nenhum registro</td>
                                                </tr>
                                            </tbody>
                                            <tfoot id="tfoot-totalizador-importacao-nfe">
                                                <tr>
                                                    <td>Total geral</td>
                                                    <td>0</td>
                                                    <td>R$ 0,00</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                    <div class="totais-lado-importar-manifesto" id="totais-lado-importar-manifesto">
                                        <div id="totais-manifesto-rte-importacao" class="d-none">
                                            <table style="font-family: Verdana, Geneva, sans-serif; color: #ffffff; border-collapse: collapse;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: left; padding: 6px 14px; border: 1px solid #ffffff;">Destino</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Qtd CTRC</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Peso</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Vol</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Valor CTRC</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">CTRC líquido</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Prev comissão</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tbody-totais-manifesto-rte-importacao">
                                                    <tr>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: left; padding: 6px 14px; border: 1px solid #ffffff;">Total</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0,00</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0,00</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0,00</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0,00</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div id="totais-manifestos-importacao" class="d-none">
                                            <table style="font-family: Verdana, Geneva, sans-serif; color: #ffffff; border-collapse: collapse;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: left; padding: 6px 14px; border: 1px solid #ffffff;">Destino</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Qtd CTRC</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Peso</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Vol</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Valor</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">CTRC líquido</th>
                                                        <th style="font-size: 13px; font-weight: 700; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">Prev comissão</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tbody-totais-manifestos-importacao">
                                                    <tr>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: left; padding: 6px 14px; border: 1px solid #ffffff;">Total</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0,00</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0,00</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0,00</td>
                                                        <td style="font-size: 16px; font-weight: 800; color: #ffffff; text-align: center; padding: 6px 14px; border: 1px solid #ffffff;">0,00</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                                <div id="descricao-tipo" class="alert alert-info py-1 mb-2" style="font-size: 11px;">
                                    <small>
                                        <i class="fas fa-info-circle mr-1"></i>
                                        <strong>Selecione o tipo de importação</strong> para ver as instruções específicas.
                                    </small>
                                </div>
                                <div class="separador-consulta-manifesto">
                                    <div class="botoes-troca-manifesto-importacao">
                                        <button type="button" class="btn btn-secondary" id="btn-mostrar-manifestos-importacao">
                                            <i class="fas fa-clipboard-list me-1"></i>Manifesto CS
                                        </button>
                                        <button type="button" class="btn btn-secondary" id="btn-mostrar-manifesto-rte-importacao">
                                            <i class="fas fa-truck me-1"></i>Manifesto RTE
                                        </button>
                                    </div>
                                    <div class="traco-consulta-importacao"></div>
                                </div>
                                @else
                                <div class="row mb-2">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="tipo_importacao" class="form-label" style="font-size: 12px;">
                                                <i class="fas fa-cogs mr-1"></i>Tipo de Importação <span class="text-danger">*</span>
                                            </label>
                                            <select class="form-control form-control-sm @error('tipo_importacao') is-invalid @enderror"
                                                    id="tipo_importacao" name="tipo_importacao" required style="font-size: 11px;">
                                                <option value="">Selecione o tipo</option>
                                                <option value="claro_txt" {{ old('tipo_importacao') == 'claro_txt' ? 'selected' : '' }}>
                                                    📄 Importar Claro TXT
                                                </option>
                                                <option value="vivo_tabulador" {{ old('tipo_importacao') == 'vivo_tabulador' ? 'selected' : '' }}>
                                                    📊 Importar Vivo Tabulador
                                                </option>
                                                <option value="vivo_txt" {{ old('tipo_importacao') == 'vivo_txt' ? 'selected' : '' }}>
                                                    📄 Importar Vivo Arq TXT
                                                </option>
                                                <option value="dados_cadastrais" {{ old('tipo_importacao') == 'dados_cadastrais' ? 'selected' : '' }}>
                                                    📋 Dados Cadastrais
                                                </option>
                                            </select>
                                            @error('tipo_importacao')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div id="descricao-tipo" class="alert alert-info py-1 mb-0" style="font-size: 11px;">
                                            <small>
                                                <i class="fas fa-info-circle mr-1"></i>
                                                <strong>Selecione o tipo de importação</strong> para ver as instruções específicas.
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                @endif
                                
                                @if(empty($isGestaoTransportes))
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group mb-1">
                                            <label for="arquivo" class="form-label" style="font-size: 12px;">Arquivo <span class="text-danger">*</span></label>
                                            <div class="custom-file">
                                                <input type="file" class="custom-file-input @error('arquivo') is-invalid @enderror" 
                                                       id="arquivo" name="arquivo" accept=".txt,.csv,.xlsx,.xls" required style="font-size: 11px;">
                                                <label class="custom-file-label" for="arquivo" style="font-size: 11px;">Selecione...</label>
                                            </div>
                                            @error('arquivo')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-1">
                                            <label for="data_vencimento" class="form-label" style="font-size: 12px;">Vencimento <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control form-control-sm @error('data_vencimento') is-invalid @enderror" 
                                                   id="data_vencimento" name="data_vencimento" 
                                                   value="{{ old('data_vencimento') }}" style="font-size: 11px;">
                                            @error('data_vencimento')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-1">
                                            <label for="id_empresa" class="form-label" style="font-size: 12px;">Empresa <span class="text-danger">*</span></label>
                                            <select class="form-control form-control-sm @error('id_empresa') is-invalid @enderror" 
                                                    id="id_empresa" name="id_empresa" required style="font-size: 11px;">
                                                <option value="">Selecione</option>
                                                @foreach($empresas ?? [] as $empresa)
                                                <option value="{{ $empresa->id }}" {{ old('id_empresa') == $empresa->id ? 'selected' : '' }}>
                                                    {{ $empresa->nome_fantasia }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_empresa')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-1">
                                            <label for="id_operadora" class="form-label" style="font-size: 12px;">Operadora <span class="text-danger">*</span></label>
                                            <select class="form-control form-control-sm @error('id_operadora') is-invalid @enderror" 
                                                    id="id_operadora" name="id_operadora" style="font-size: 11px;">
                                                <option value="">Selecione</option>
                                                @foreach($operadoras ?? [] as $operadora)
                                                <option value="{{ $operadora->id }}" {{ old('id_operadora') == $operadora->id ? 'selected' : '' }}>
                                                    {{ $operadora->nome_operadora }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_operadora')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group mb-1">
                                            <label for="id_conta" class="form-label" style="font-size: 12px;">Conta <span class="text-danger">*</span></label>
                                            <select class="form-control form-control-sm @error('id_conta') is-invalid @enderror" 
                                                    id="id_conta" name="id_conta" style="font-size: 11px;">
                                                <option value="">Selecione empresa e operadora</option>
                                                @foreach($contas ?? [] as $conta)
                                                <option value="{{ $conta->id }}"
                                                    data-id-empresa="{{ $conta->id_empresa }}"
                                                    data-id-operadora="{{ $conta->id_operadora }}"
                                                    {{ old('id_conta') == $conta->id ? 'selected' : '' }}>
                                                    {{ $conta->nome_conta }}
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('id_conta')
                                                <div class="invalid-feedback" style="font-size: 10px;">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-1">
                                        <div class="form-group mb-1">
                                            <label class="form-label" style="font-size: 12px;">&nbsp;</label>
                                            <button type="submit" class="btn btn-primary btn-sm btn-block" id="btnImportar" style="font-size: 11px;">
                                                <i class="fas fa-upload"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div id="progressContainer" class="mt-1" style="display: none;">
                                    <div class="progress" style="height: 15px;">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                             role="progressbar" style="width: 0%" id="progressBar">
                                            <small id="progressText" style="font-size: 10px;">0%</small>
                                        </div>
                                    </div>
                                    <small class="text-muted" id="progressStatus" style="font-size: 10px;">Preparando...</small>
                                </div>
                                @endif
                            </form>

                            <div class="modal fade" id="modalProgressoImportacao" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header py-2 bg-primary text-white">
                                            <h5 class="modal-title mb-0" style="font-size: 14px;">
                                                <i class="fas fa-file-import mr-1"></i> Importação em andamento
                                            </h5>
                                        </div>
                                        <div class="modal-body" style="font-size: 12px;">
                                            <p class="mb-1"><strong>Arquivo:</strong> <span id="prog-imp-nome">-</span></p>
                                            <p class="mb-2"><strong>Tamanho:</strong> <span id="prog-imp-tamanho">-</span></p>
                                            <div class="progress mb-3" style="height: 22px;">
                                                <div id="prog-imp-barra" class="progress-bar progress-bar-striped progress-bar-animated bg-info" role="progressbar" style="width: 0%;">0%</div>
                                            </div>
                                            <div class="row text-center mb-2">
                                                <div class="col-4">
                                                    <small class="text-muted d-block">Tempo estimado</small>
                                                    <strong id="prog-imp-estimado">--</strong>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted d-block">Tempo decorrido</small>
                                                    <strong id="prog-imp-decorrido">0s</strong>
                                                </div>
                                                <div class="col-4">
                                                    <small class="text-muted d-block">Percentual restante</small>
                                                    <strong id="prog-imp-restante-pct">100%</strong>
                                                </div>
                                            </div>
                                            <p class="text-center text-muted mb-1" id="prog-imp-status">Calculando tempo estimado...</p>
                                            <p class="text-center mb-0"><small>Tempo restante: <strong id="prog-imp-restante-tempo">--</strong></small></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            @if(empty($isGestaoTransportes))
                            <!-- Botões de Cadastro Rápido -->
                            <div class="mt-3 mb-2">
                                <div class="row">
                                    <div class="col-md-12 text-center">
                                        <button type="button" class="btn btn-primary btn-sm me-1" id="btn-cadastro-empresa-popup" style="font-size: 11px;">
                                            <i class="fas fa-building me-1"></i>Empresa
                                        </button>
                                        <button type="button" class="btn btn-dark btn-sm me-1" id="btn-cadastro-operadora-popup" style="font-size: 11px;">
                                            <i class="fas fa-broadcast-tower me-1"></i>Operadora
                                        </button>
                                        <button type="button" class="btn btn-success btn-sm me-1" id="btn-cadastro-conta-popup" style="font-size: 11px;">
                                            <i class="fas fa-credit-card me-1"></i>Conta
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @endif

                            <div class="mt-2 mb-2 text-left {{ !empty($isGestaoTransportes) ? 'd-none' : '' }}" id="botoes-consulta-importacao">
                                <button type="button" class="btn btn-info btn-sm me-1 active" id="btn-mostrar-importacao-telefonia" style="font-size: 11px;">
                                    <i class="fas fa-phone-alt me-1"></i>Mostrar importação telefonia
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm" id="btn-mostrar-dados-cadastrais" style="font-size: 11px;">
                                    <i class="fas fa-address-card me-1"></i>Mostrar dados cadastrais
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm" id="btn-mostrar-vivo-txt" style="font-size: 11px;">
                                    <i class="fas fa-file-alt me-1"></i>Arquivo Vivo TXT
                                </button>
                                <button type="button" class="btn btn-secondary btn-sm" id="btn-mostrar-detalhe-vivo-txt" style="font-size: 11px;">
                                    <i class="fas fa-search me-1"></i>Detalhe Vivo TXT
                                </button>
                            </div>
                            <div class="mt-2 mb-2 text-left {{ empty($isGestaoTransportes) ? 'd-none' : '' }}" id="botoes-consulta-importacao-transportes">
                                <div class="d-flex align-items-start flex-wrap">
                                    <button type="button" class="btn btn-info btn-sm me-1 active" id="btn-mostrar-notas-fiscais-importacao" style="font-family: Verdana, Geneva, sans-serif; font-size: 11px; font-weight: 400;">
                                        <i class="fas fa-file-invoice me-1"></i>Notas fiscais
                                    </button>
                                    <div>
                                        <div id="totais-extrato-sicob-importacao" class="d-none" style="margin-top: 22px;">
                                            <table style="font-family: Verdana, Geneva, sans-serif; color: #ffffff; border-collapse: collapse; min-width: 420px;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 18px; font-weight: 700; color: #ffffff; text-align: center; padding: 8px 16px; border: 1px solid #ffffff;">Credito</th>
                                                        <th style="font-size: 18px; font-weight: 700; color: #ffffff; text-align: center; padding: 8px 16px; border: 1px solid #ffffff;">Debito</th>
                                                        <th style="font-size: 18px; font-weight: 700; color: #ffffff; text-align: center; padding: 8px 16px; border: 1px solid #ffffff;">Saldo</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td id="total-credito-sicob-importacao" style="font-size: 20px; font-weight: 800; color: #ffffff; text-align: center; padding: 8px 16px; border: 1px solid #ffffff;">0,00</td>
                                                        <td id="total-debito-sicob-importacao" style="font-size: 20px; font-weight: 800; color: #ffffff; text-align: center; padding: 8px 16px; border: 1px solid #ffffff;">0,00</td>
                                                        <td id="total-saldo-sicob-importacao" style="font-size: 20px; font-weight: 800; color: #ffffff; text-align: center; padding: 8px 16px; border: 1px solid #ffffff;">0,00</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Lista de Arquivos Importados -->
                                <div class="mt-2" id="lista-importacoes-realizadas">
                                <div class="mb-2 d-flex justify-content-between align-items-center" style="gap: 8px; min-height: 32px;">
                                    @if(!empty($isGestaoTransportes))
                                    <div class="d-flex justify-content-start" id="botoes-transferencia-manifesto-lista">
                                        <button type="button" class="btn btn-sm d-none" id="btn-transferir-manifesto-cs-historico" style="font-size: 11px; background: #2471a3; border-color: #1a5276; color: #ffffff;">
                                            <i class="fas fa-archive me-1"></i>Transferir para histórico
                                        </button>
                                        <button type="button" class="btn btn-sm d-none" id="btn-transferir-manifesto-rte-historico" style="font-size: 11px; background: #2471a3; border-color: #1a5276; color: #ffffff;">
                                            <i class="fas fa-archive me-1"></i>Transferir para histórico
                                        </button>
                                    </div>
                                    @endif
                                    <h6 class="text-muted mb-0" style="font-size: 12px;" id="titulo-lista-importacoes">
                                        <i class="fas fa-list me-1"></i>
                                        @if(!empty($isGestaoTransportes))
                                            Notas Fiscais Importadas
                                        @else
                                            Importações Realizadas
                                        @endif
                                    </h6>
                                    @if(!empty($isGestaoTransportes))
                                    <div class="d-flex justify-content-end" style="flex: 1 1 auto; gap: 6px;">
                                        <button type="button" class="btn btn-warning btn-sm" id="btn-transferir-nf-historico" style="font-size: 11px;">
                                            <i class="fas fa-archive me-1"></i>Transferir para histórico
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm d-none" id="btn-remover-movimentacoes" title="Remover todos os registros da tabela de movimentação" style="font-size: 11px;">
                                            <i class="fas fa-trash-alt me-1"></i>Remover registros
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm d-none" id="btn-excluir-manifesto-cs-importacao" title="Excluir todos os registros do manifesto CS" style="font-size: 11px;">
                                            <i class="fas fa-trash-alt me-1"></i>Excluir registros
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm d-none" id="btn-excluir-manifesto-rte-importacao" title="Excluir todos os registros do manifesto RTE" style="font-size: 11px;">
                                            <i class="fas fa-trash-alt me-1"></i>Excluir registros
                                        </button>
                                        <button type="button" class="btn btn-warning btn-sm d-none" id="btn-transferir-mov-historico" style="font-size: 11px;">
                                            <i class="fas fa-archive me-1"></i>Transferir para histórico
                                        </button>
                                        <button type="button" class="btn btn-success btn-sm d-none" id="btn-cadastrar-mov-sicob-home" title="Cadastrar movimentação no extrato importado" style="font-size: 11px;">
                                            <i class="fas fa-plus me-1"></i>Cadastrar movimentação
                                        </button>
                                        <button type="button" class="btn btn-success btn-sm d-none" id="btn-exportar-mov-excel" title="Exportar registros da consulta para Excel" style="font-size: 11px;">
                                            <i class="fas fa-file-excel me-1"></i>Exportar Excel
                                        </button>
                                    </div>
                                    @endif
                                </div>
                                <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                        <thead id="thead-importacoes">
                                            <!-- Cabeçalho será preenchido dinamicamente -->
                                        </thead>
                                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                            @if(!empty($isGestaoTransportes))
                                            <tr id="thead-colunas-importacao">
                                                <th style="font-size: 10px; padding: 4px;">Nº documento</th>
                                                <th style="font-size: 10px; padding: 4px;">Nome do prestador</th>
                                                <th style="font-size: 10px; padding: 4px;">Nome do tomador</th>
                                                <th style="font-size: 10px; padding: 4px;">Nº doc. tomador</th>
                                                <th style="font-size: 10px; padding: 4px;">Grupo econômico</th>
                                                <th style="font-size: 10px; padding: 4px;">Número da NFS-e</th>
                                                <th style="font-size: 10px; padding: 4px;">Data de emissão</th>
                                                <th style="font-size: 10px; padding: 4px;">Valor total da NFS-e (R$)</th>
                                                <th style="font-size: 10px; padding: 4px;">Descrição</th>
                                            </tr>
                                            @else
                                            <tr>
                                                <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                                <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                                <th style="font-size: 10px; padding: 4px;">Conta</th>
                                                <th style="font-size: 10px; padding: 4px;">Vencimento</th>
                                                <th style="font-size: 10px; padding: 4px;">Qtd Tel</th>
                                                <th style="font-size: 10px; padding: 4px;">Valor Total</th>
                                                <th style="font-size: 10px; padding: 4px;">Ações</th>
                                            </tr>
                                            @endif
                                        </thead>
                                        <tbody id="tbody-importacoes-realizadas">
                                            <tr>
                                                <td colspan="{{ !empty($isGestaoTransportes) ? 9 : 7 }}" class="text-center py-3">
                                                    <i class="fas fa-spinner fa-spin"></i> Carregando...
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="mt-2" id="lista-importacoes-vivo-txt" style="display: none;">
                                <div class="mb-2">
                                    <h6 class="text-muted mb-0" style="font-size: 12px;">
                                        <i class="fas fa-file-alt me-1"></i>Arquivo Vivo TXT
                                    </h6>
                                </div>
                                <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                        <thead id="thead-vivo-txt"></thead>
                                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                            <tr>
                                                <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                                <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                                <th style="font-size: 10px; padding: 4px;">Conta</th>
                                                <th style="font-size: 10px; padding: 4px;">Vencimento</th>
                                                <th style="font-size: 10px; padding: 4px;">Qtd Tel</th>
                                                <th style="font-size: 10px; padding: 4px;">Valor Total</th>
                                                <th style="font-size: 10px; padding: 4px;">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-importacoes-vivo-txt">
                                            <tr>
                                                <td colspan="7" class="text-center text-muted py-3">Nenhum registro do arquivo Vivo TXT.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="mt-2" id="lista-detalhe-vivo-txt" style="display: none;">
                                <div class="mb-2 d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                                    <h6 class="text-muted mb-0" style="font-size: 12px;">
                                        <i class="fas fa-search me-1"></i>Detalhe Vivo TXT
                                    </h6>
                                    <div class="d-flex align-items-center" style="gap: 6px;">
                                        <label for="select-telefone-vivo-txt" class="mb-0" style="font-size: 11px; color: #fff;">Telefone</label>
                                        <select id="select-telefone-vivo-txt" class="form-control form-control-sm" style="font-size: 11px; width: 220px;">
                                            <option value="">Selecione o telefone</option>
                                        </select>
                                        <label for="select-valor-vivo-txt" class="mb-0" style="font-size: 11px; color: #fff;">Valor</label>
                                        <select id="select-valor-vivo-txt" class="form-control form-control-sm" style="font-size: 11px; width: 170px;">
                                            <option value="">Todos</option>
                                            <option value="acima_zero">Acima de zero</option>
                                        </select>
                                        <label for="select-considerado-vivo-txt" class="mb-0" style="font-size: 11px; color: #fff;">Considerado</label>
                                        <select id="select-considerado-vivo-txt" class="form-control form-control-sm" style="font-size: 11px; width: 190px;">
                                            <option value="">Todos</option>
                                            <option value="considerados">Considerados</option>
                                            <option value="nao_considerados">Não considerados</option>
                                        </select>
                                    </div>
                                    <span id="total-detalhe-vivo-txt" style="font-size: 11px; color: #fff;"></span>
                                </div>
                                <div id="aviso-detalhe-vivo-txt" class="text-center text-muted py-3" style="font-size: 12px;">
                                    Selecione um telefone para ver os registros.
                                </div>
                                <div class="table-responsive" id="tabela-detalhe-vivo-txt" style="display: none; max-height: 360px; overflow: auto;">
                                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                            <tr>
                                                <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                                <th style="font-size: 10px; padding: 4px;">Operadora</th>
                                                <th style="font-size: 10px; padding: 4px;">Conta</th>
                                                <th style="font-size: 10px; padding: 4px;">Vencimento</th>
                                                <th style="font-size: 10px; padding: 4px;">Tipo</th>
                                                <th style="font-size: 10px; padding: 4px;">Grupo</th>
                                                <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                                <th style="font-size: 10px; padding: 4px;">Data</th>
                                                <th style="font-size: 10px; padding: 4px;">Período início</th>
                                                <th style="font-size: 10px; padding: 4px;">Período fim</th>
                                                <th style="font-size: 10px; padding: 4px;">Seção</th>
                                                <th style="font-size: 10px; padding: 4px;">Destino</th>
                                                <th style="font-size: 10px; padding: 4px;">Quantidade</th>
                                                <th style="font-size: 10px; padding: 4px;">Unidade</th>
                                                <th style="font-size: 10px; padding: 4px;">Valor</th>
                                                <th style="font-size: 10px; padding: 4px;">Considerado</th>
                                                <th style="font-size: 10px; padding: 4px;">Arquivo</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-detalhe-vivo-txt">
                                            <tr>
                                                <td colspan="17" class="text-center text-muted py-3">Selecione um telefone para ver os registros.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="mt-2" id="lista-importacoes-cadastrais" style="display: none;">
                                <div class="mb-2" id="barra-dados-cadastrais" style="display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 8px; min-height: 38px; padding-right: 4px;">
                                    <h6 class="text-muted mb-0" style="font-size: 12px; justify-self: start; white-space: nowrap;">
                                        <i class="fas fa-address-card me-1"></i>Dados Cadastrais Importados
                                    </h6>
                                    <div id="total-dados-cadastrais" style="justify-self: center; text-align: center; background: rgba(255,193,7,0.12); border: 1px solid rgba(255,193,7,0.35); border-radius: 8px; padding: 4px 22px; line-height: 1.15;">
                                        <span class="qtd-cadastro-num" style="font-size: 26px; font-weight: 800; letter-spacing: 0.5px; color: #ffc107;">0</span>
                                        <span class="qtd-cadastro-label" style="font-size: 12px; font-weight: 800; margin-left: 8px; text-transform: uppercase; color: #fff; letter-spacing: 0.6px;">registros importados</span>
                                    </div>
                                    <div style="justify-self: end; display: flex; flex-direction: row-reverse; gap: 6px; align-items: center; white-space: nowrap;">
                                        <button type="button" class="btn btn-success btn-sm" id="btn-concluir-dados-cadastrais" style="font-size: 11px; flex-shrink: 0;">
                                            <i class="fas fa-check me-1"></i>Concluir
                                        </button>
                                        <button type="button" class="btn btn-danger btn-sm" id="btn-excluir-dados-cadastrais" style="font-size: 11px; flex-shrink: 0;">
                                            <i class="fas fa-trash me-1"></i>Excluir todos registros
                                        </button>
                                    </div>
                                </div>
                                <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                    <table class="table table-sm table-striped table-hover" style="font-size: 11px;">
                                        <thead class="thead-light" style="position: sticky; top: 0; z-index: 10;">
                                            <tr>
                                                <th style="font-size: 10px; padding: 4px;">Empresa</th>
                                                <th style="font-size: 10px; padding: 4px;">Colaborador</th>
                                                <th style="font-size: 10px; padding: 4px;">Telefone</th>
                                                <th style="font-size: 10px; padding: 4px;">Plano</th>
                                                <th style="font-size: 10px; padding: 4px;">Valor</th>
                                                <th style="font-size: 10px; padding: 4px;">Contratados</th>
                                                <th style="font-size: 10px; padding: 4px;">CC1</th>
                                                <th style="font-size: 10px; padding: 4px;">CC2</th>
                                                <th style="font-size: 10px; padding: 4px;">CC3</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbody-importacoes-cadastrais">
                                            <tr>
                                                <td colspan="9" class="text-center text-muted py-3">Nenhum registro cadastral importado.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
@php
    $contasImportacaoJson = collect($contas ?? [])->map(function ($conta) {
        return [
            'id' => (string) $conta->id,
            'texto' => (string) ($conta->nome_conta ?? ''),
            'idEmpresa' => (string) $conta->id_empresa,
            'idOperadora' => (string) $conta->id_operadora,
        ];
    })->values();
@endphp
<script>
    window.contasImportacaoTodas = {!! json_encode($contasImportacaoJson) !!};

    window.filtrarContasImportacaoTelecom = function() {
        var $form = $('#form-importar-telecom');
        var $conta = $form.find('#id_conta');
        if (!$conta.length) {
            $conta = $('#id_conta');
        }
        if (!$conta.length) {
            return;
        }

        var idEmpresa = String($form.find('#id_empresa').val() || $('#id_empresa').val() || '');
        var idOperadora = String($form.find('#id_operadora').val() || $('#id_operadora').val() || '');
        var selecionada = String($conta.val() || '');
        var urlFiltro = $form.attr('data-url-filtrar-contas') || '';

        function contasLocais() {
            return (window.contasImportacaoTodas || []).filter(function(conta) {
                return String(conta.idEmpresa || conta.id_empresa || '') === idEmpresa
                    && String(conta.idOperadora || conta.id_operadora || '') === idOperadora;
            });
        }

        function preencherContas(lista) {
            $conta.empty();
            if (!idEmpresa || !idOperadora) {
                $conta.append($('<option>', { value: '', text: 'Selecione empresa e operadora' }));
                return;
            }
            if (!lista.length) {
                $conta.append($('<option>', { value: '', text: 'Nenhuma conta para esta empresa/operadora' }));
                return;
            }
            $conta.append($('<option>', { value: '', text: 'Selecione' }));
            lista.forEach(function(conta) {
                $conta.append($('<option>', {
                    value: String(conta.id),
                    text: conta.texto || conta.nome_conta || conta.nome || ('Conta ' + conta.id)
                }));
            });
            if (selecionada && $conta.find('option[value="' + selecionada + '"]').length) {
                $conta.val(selecionada);
            } else if (lista.length === 1) {
                $conta.val(String(lista[0].id));
            }
        }

        if (!idEmpresa || !idOperadora) {
            preencherContas([]);
            return;
        }

        if (urlFiltro) {
            $.ajax({
                url: urlFiltro,
                type: 'GET',
                data: { id_empresa: idEmpresa, id_operadora: idOperadora },
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).done(function(response) {
                var lista = (response && response.contas) ? response.contas : [];
                lista = lista.map(function(conta) {
                    return {
                        id: String(conta.id),
                        texto: conta.nome_conta || conta.nome || conta.texto || '',
                        idEmpresa: String(conta.id_empresa || idEmpresa),
                        idOperadora: String(conta.id_operadora || idOperadora)
                    };
                });
                lista.forEach(function(conta) {
                    var existe = (window.contasImportacaoTodas || []).some(function(item) {
                        return String(item.id) === String(conta.id);
                    });
                    if (!existe) {
                        window.contasImportacaoTodas = (window.contasImportacaoTodas || []).concat([conta]);
                    }
                });
                preencherContas(lista.length ? lista : contasLocais());
            }).fail(function() {
                preencherContas(contasLocais());
            });
            return;
        }

        preencherContas(contasLocais());
    };
</script>
