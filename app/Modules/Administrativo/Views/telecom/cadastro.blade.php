@extends('layouts.app')

@section('title', 'Cadastro Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-cogs me-2"></i>Cadastro Telecom
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item active">Telecom</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Primeira linha de botões: Empresas, Operadoras, Contas, Categoria CC, Centro de Custo, Colaboradores -->
            <div class="row justify-content-center">
                <div class="col-lg-11 col-xl-10">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <!-- Botão Empresas -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-building fa-2x text-primary"></i>
                                            </div>
                                            <h6 class="card-title">Empresas</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_empresas'))
                                            <a href="{{ route('telecom-empresas.index') }}" class="btn btn-primary btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>


                                <!-- Botão Categoria CC -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-tags fa-2x text-info"></i>
                                            </div>
                                            <h6 class="card-title">Categoria CC</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_categoria_cc'))
                                            <a href="{{ route('telecom-categoria-cc.index') }}" class="btn btn-info btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Botão Centro de Custo -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-calculator fa-2x text-warning"></i>
                                            </div>
                                            <h6 class="card-title">Centro de Custo</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_centro_custo'))
                                            <a href="{{ route('telecom-centro-custo.index') }}" class="btn btn-warning btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Botão Colaboradores -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-users fa-2x text-success"></i>
                                            </div>
                                            <h6 class="card-title">Colaboradores</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_colaboradores'))
                                            <a href="{{ route('telecom-colaboradores.index') }}" class="btn btn-success btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Segunda linha de botões: Operadoras, Contas, Planos, Posição Fatura, Tipo Evento -->
            <div class="row justify-content-center">
                <div class="col-lg-11 col-xl-10">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <!-- Botão Operadoras -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-satellite-dish fa-2x text-primary"></i>
                                            </div>
                                            <h6 class="card-title">Operadoras</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_operadoras'))
                                            <a href="{{ route('telecom-operadoras.index') }}" class="btn btn-primary btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Botão Contas -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-credit-card fa-2x text-success"></i>
                                            </div>
                                            <h6 class="card-title">Contas</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_contas'))
                                            <a href="{{ route('telecom-contas.index') }}" class="btn btn-success btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Botão Planos -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-file-contract fa-2x text-info"></i>
                                            </div>
                                            <h6 class="card-title">Planos</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_planos'))
                                            <a href="{{ route('telecom-planos.index') }}" class="btn btn-info btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Botão Telefones -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-phone fa-2x text-success"></i>
                                            </div>
                                            <h6 class="card-title">Telefones</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_telefones'))
                                            <a href="{{ route('telecom-telefones.index') }}" class="btn btn-success btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Botão Posição Fatura -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-file-invoice-dollar fa-2x text-primary"></i>
                                            </div>
                                            <h6 class="card-title">Posição Fatura</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_posicao_fatura'))
                                            <a href="{{ route('telecom-posicao-fatura.index') }}" class="btn btn-primary btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Botão Tipo Evento -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-calendar-alt fa-2x text-success"></i>
                                            </div>
                                            <h6 class="card-title">Tipo Evento</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_tipo_evento'))
                                            <a href="{{ route('telecom-tipo-evento.index') }}" class="btn btn-success btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Botão Vínculos -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-link fa-2x text-warning"></i>
                                            </div>
                                            <h6 class="card-title">Vínculos</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('view_telecom_vinculos'))
                                            <a href="{{ route('telecom-vinculos.index') }}" class="btn btn-warning btn-block btn-sm">
                                                <i class="fas fa-list me-1"></i>Acessar
                                            </a>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Botão Importar Dados -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="card h-100 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="mb-2">
                                                <i class="fas fa-file-import fa-2x text-success"></i>
                                            </div>
                                            <h6 class="card-title">Importar Dados</h6>
                                            <div class="flex-grow-1"></div>
                                            @if(hasPermission('create_telecom_vinculos'))
                                            <button type="button" class="btn btn-success btn-block btn-sm" data-toggle="modal" data-target="#modalImportarCadastro">
                                                <i class="fas fa-upload me-1"></i>Importar
                                            </button>
                                            @else
                                            <button class="btn btn-secondary btn-block btn-sm" disabled>
                                                <i class="fas fa-lock me-1"></i>Sem Permissão
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal para Importar Dados -->
<div class="modal fade" id="modalImportarCadastro" tabindex="-1" role="dialog" aria-labelledby="modalImportarCadastroLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalImportarCadastroLabel">
                    <i class="fas fa-file-import me-2"></i>Importar Dados de Vínculos
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formImportarCadastro" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="id_empresa_importacao">Empresa <span class="text-danger">*</span></label>
                        <select class="form-control" id="id_empresa_importacao" name="id_empresa" required>
                            <option value="">Selecione a empresa...</option>
                            @foreach(\DB::table('telecom_empresas')->orderBy('razao_social')->get() as $empresa)
                                <option value="{{ $empresa->id }}">{{ $empresa->razao_social }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="arquivo_cadastro">Arquivo Excel (XLSX, XLS ou CSV) <span class="text-danger">*</span></label>
                        <input type="file" class="form-control-file" id="arquivo_cadastro" name="arquivo" accept=".xlsx,.xls,.csv" required>
                        <small class="form-text text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            O arquivo deve conter os campos na <strong>primeira linha</strong> na seguinte ordem:<br>
                            <code>telefone | colaborador | plano | valor | cc1 | cc2 | cc3</code>
                            <br><br>
                            <i class="fas fa-exclamation-triangle me-1 text-warning"></i>
                            Os dados serão importados a partir da <strong>segunda linha</strong> (primeira linha é o cabeçalho).
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Cancelar
                    </button>
                    <button type="submit" class="btn btn-success" id="btnImportarCadastro">
                        <i class="fas fa-upload me-1"></i>Importar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Enviar formulário de importação de cadastro
    $('#formImportarCadastro').on('submit', function(e) {
        e.preventDefault();
        
        var idEmpresa = $('#id_empresa_importacao').val();
        if (!idEmpresa) {
            alert('Por favor, selecione uma empresa.');
            return;
        }
        
        var formData = new FormData(this);
        var $btn = $('#btnImportarCadastro');
        var originalText = $btn.html();
        
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Importando...');
        
        $.ajax({
            url: '{{ route("telecom-vinculos.importar-cadastro") }}',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            timeout: 60000,
            dataType: 'json',
            success: function(response) {
                $btn.prop('disabled', false).html(originalText);
                
                try {
                    if (response && response.success === true) {
                        $('#modalImportarCadastro').modal('hide');
                        $('#formImportarCadastro')[0].reset();
                        
                        // Exibir log detalhado se disponível
                        if (response.log_detalhado) {
                            alert(response.log_detalhado);
                        } else {
                            // Mensagem alternativa se não houver log detalhado
                            var mensagem = 'Sucesso! ' + (response.quantidade || 0) + ' registro(s) foram importados para a tabela telecom_vinculos.';
                            
                            var temColaboradores = (response.colaboradores_criados && response.colaboradores_criados > 0) || 
                                                  (response.vinculos_atualizados && response.vinculos_atualizados > 0);
                            
                            if (temColaboradores) {
                                mensagem += '\n\nProcessamento de Colaboradores:';
                                if (response.colaboradores_criados && response.colaboradores_criados > 0) {
                                    mensagem += '\n- ' + response.colaboradores_criados + ' novo(s) colaborador(es) criado(s)';
                                }
                                if (response.vinculos_atualizados && response.vinculos_atualizados > 0) {
                                    mensagem += '\n- ' + response.vinculos_atualizados + ' vinculo(s) atualizado(s) com ID do colaborador';
                                }
                            }
                            
                            alert(mensagem);
                        }
                        
                    } else {
                        alert('Erro: ' + (response.message || 'Erro desconhecido'));
                    }
                } catch(e) {
                    alert('Erro ao processar resposta: ' + e.message);
                }
            },
            error: function(xhr, status, error) {
                $btn.prop('disabled', false).html(originalText);
                
                var mensagemErro = 'Erro ao importar arquivo.';
                
                if (xhr.status === 400 || xhr.status === 422 || xhr.status === 500) {
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        mensagemErro = xhr.responseJSON.message;
                    } else if (xhr.responseText) {
                        try {
                            var jsonResponse = JSON.parse(xhr.responseText);
                            if (jsonResponse.message) {
                                mensagemErro = jsonResponse.message;
                            }
                        } catch(e) {
                            // Usar mensagem padrão
                        }
                    }
                } else if (status === 'timeout') {
                    mensagemErro = 'Tempo limite de importação excedido. Tente com um arquivo menor.';
                } else if (status === 'abort') {
                    mensagemErro = 'Importação cancelada.';
                }
                
                alert(mensagemErro);
            }
        });
    });
});
</script>
@endsection

@section('styles')
<style>
.card {
    transition: transform 0.2s ease-in-out;
}

.card:hover {
    transform: translateY(-5px);
}

.card-body {
    padding: 1.5rem;
}

.fa-2x {
    font-size: 2rem;
}

.btn-block {
    width: 100%;
}
</style>
@endsection