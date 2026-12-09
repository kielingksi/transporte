@extends('layouts.app')

@section('title', 'Inserir Dados Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-database me-2"></i>Inserir Dados Telecom
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('telecom.cadastro') }}">Telecom</a></li>
                            <li class="breadcrumb-item active">Inserir Dados</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <!-- Painel de Controle - Lado esquerdo -->
                <div class="col-md-3">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-cogs me-2"></i>Painel de Controle
                            </h3>
                        </div>
                        <div class="card-body p-2">
                            <div class="mb-2">
                                <button class="btn btn-success btn-block btn-sm tab-btn active" data-tab="importar">
                                    <i class="fas fa-upload me-2"></i>Importar
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-info btn-block btn-sm tab-btn" data-tab="eventos">
                                    <i class="fas fa-calendar-alt me-2"></i>Eventos
                                </button>
                            </div>
                            <div class="mb-2">
                                <button class="btn btn-primary btn-block btn-sm tab-btn" data-tab="planos">
                                    <i class="fas fa-mobile-alt me-2"></i>Planos
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Conteúdo das Abas - Lado direito -->
                <div class="col-md-9">
                    <!-- Aba Importar -->
                    <div class="card tab-content active" id="tab-importar">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-upload me-2"></i>Importar Arquivos
                            </h3>
                        </div>
                        <div class="card-body">
                            <!-- Formulário de Importação -->
                            <form action="{{ route('telecom-importacao.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="empresa_id">Empresa</label>
                                            <select class="form-control @error('empresa_id') is-invalid @enderror" id="empresa_id" name="empresa_id" required>
                                                <option value="">Selecione uma empresa</option>
                                                @foreach($empresas as $empresa)
                                                    <option value="{{ $empresa->id }}" {{ old('empresa_id') == $empresa->id ? 'selected' : '' }}>
                                                        {{ $empresa->nome_fantasia }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('empresa_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="operadora_id">Operadora</label>
                                            <select class="form-control @error('operadora_id') is-invalid @enderror" id="operadora_id" name="operadora_id" required>
                                                <option value="">Selecione uma operadora</option>
                                                @foreach($operadoras as $operadora)
                                                    <option value="{{ $operadora->id }}" {{ old('operadora_id') == $operadora->id ? 'selected' : '' }}>
                                                        {{ $operadora->nome_operadora }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('operadora_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="conta_id">Conta</label>
                                            <select class="form-control @error('conta_id') is-invalid @enderror" id="conta_id" name="conta_id" required>
                                                <option value="">Selecione uma conta</option>
                                                @foreach($contas as $conta)
                                                    <option value="{{ $conta->id }}" {{ old('conta_id') == $conta->id ? 'selected' : '' }}>
                                                        {{ $conta->conta }} - {{ $conta->nome_conta }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('conta_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="data_vencimento">Data de Vencimento</label>
                                            <input type="date" class="form-control @error('data_vencimento') is-invalid @enderror" 
                                                   id="data_vencimento" name="data_vencimento" value="{{ old('data_vencimento') }}" required>
                                            @error('data_vencimento')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="tipo_importacao">Tipo de Importação</label>
                                            <select class="form-control @error('tipo_importacao') is-invalid @enderror" id="tipo_importacao" name="tipo_importacao" required>
                                                <option value="">Selecione o tipo</option>
                                                <option value="claro_txt" {{ old('tipo_importacao') == 'claro_txt' ? 'selected' : '' }}>Claro TXT</option>
                                                <option value="vivo_tabulador" {{ old('tipo_importacao') == 'vivo_tabulador' ? 'selected' : '' }}>Vivo Tabulador</option>
                                                <option value="dados_cadastrais" {{ old('tipo_importacao') == 'dados_cadastrais' ? 'selected' : '' }}>Dados Cadastrais</option>
                                            </select>
                                            @error('tipo_importacao')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="arquivo">Arquivo</label>
                                            <input type="file" class="form-control @error('arquivo') is-invalid @enderror" 
                                                   id="arquivo" name="arquivo" accept=".txt,.csv,.pdf" required>
                                            <small class="form-text text-muted">Formatos aceitos: .txt, .csv, .pdf</small>
                                            @error('arquivo')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-upload me-2"></i>Importar Arquivo
                                        </button>
                                        <a href="{{ route('telecom-importacao.export') }}" class="btn btn-info js-exportar-arquivo" data-titulo="Baixar modelo de importação" data-arquivo="modelo_importacao.xlsx" data-tipo="excel" data-method="GET" data-estimado="6">
                                            <i class="fas fa-download me-2"></i>Baixar Modelo
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Aba Eventos -->
                    <div class="card tab-content" id="tab-eventos">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-calendar-alt me-2"></i>Tipos de Evento
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="text-center py-4">
                                <i class="fas fa-spinner fa-spin fa-2x text-muted mb-2"></i>
                                <p class="text-muted">Carregando tipos de evento...</p>
                            </div>
                        </div>
                    </div>

                    <!-- Aba Planos -->
                    <div class="card tab-content" id="tab-planos">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-mobile-alt me-2"></i>Planos Telecom
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="text-center py-4">
                                <i class="fas fa-spinner fa-spin fa-2x text-muted mb-2"></i>
                                <p class="text-muted">Carregando planos...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
/* Estilo para botões de navegação das abas */
.tab-btn {
    transition: all 0.2s ease;
    border-radius: 5px;
    font-weight: 500;
}

.tab-btn.active {
    opacity: 0.8;
    transform: scale(0.98);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.tab-btn:hover {
    opacity: 0.9;
    transform: scale(1.02);
    transition: all 0.2s ease;
}

/* Garantir que as abas funcionem corretamente */
.tab-content {
    display: none !important;
}

.tab-content.active {
    display: block !important;
}

/* Melhorar a transição das abas */
.tab-content {
    transition: all 0.3s ease;
}

/* Animação suave para o conteúdo das abas */
.tab-content {
    animation: fadeIn 0.3s ease-in;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Melhorar a aparência dos cards */
.card {
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

/* Estilos para formulários */
.form-group {
    margin-bottom: 1rem;
}

.form-control {
    border-radius: 5px;
    border: 1px solid #ced4da;
    transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
}

.form-control:focus {
    border-color: #80bdff;
    outline: 0;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.btn {
    border-radius: 5px;
    font-weight: 500;
    transition: all 0.2s ease;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
</style>

<script>
$(document).ready(function() {
    console.log('Página carregada, inicializando...');
    
    // Sistema de abas
    console.log('=== SISTEMA DE ABAS INICIALIZADO ===');
    
    // Controle das abas
    $('.tab-btn').click(function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        var $btn = $(this);
        var tabId = $btn.data('tab');
        
        console.log('=== ABA CLICADA ===');
        console.log('Tab ID:', tabId);
        console.log('Botão:', $btn);
        
        // Remove active de todos os botões de aba
        $('.tab-btn').removeClass('active');
        
        // Adiciona active ao botão clicado
        $btn.addClass('active');
        
        // Esconde todos os conteúdos de aba
        $('.tab-content').hide();
        
        // Mostra o conteúdo da aba correspondente
        var $conteudo = $('#tab-' + tabId);
        console.log('Conteúdo da aba encontrado:', $conteudo.length);
        
        if ($conteudo.length > 0) {
            $conteudo.show();
            console.log('Conteúdo da aba exibido:', tabId);
            
            // Carregar dados específicos da aba se necessário
            if (tabId === 'eventos') {
                setTimeout(function() {
                    carregarFormularioEventos();
                }, 100);
            } else if (tabId === 'planos') {
                setTimeout(function() {
                    carregarFormularioPlanos();
                }, 100);
            }
        } else {
            console.error('Conteúdo da aba não encontrado:', '#tab-' + tabId);
        }
    });

    // Função para carregar formulário de eventos
    function carregarFormularioEventos() {
        console.log('Carregando formulário de eventos...');
        
        $.ajax({
            url: '{{ route("telecom-tipo-evento.index") }}',
            type: 'GET',
            success: function(response) {
                console.log('Formulário de eventos carregado com sucesso');
                
                var $response = $(response);
                var $mainContent = $response.find('.content-wrapper .content');
                
                if ($mainContent.length > 0) {
                    $('#tab-eventos .card-body').html($mainContent.html());
                } else {
                    console.error('Conteúdo do formulário de eventos não encontrado');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar formulário de eventos:', error);
                $('#tab-eventos .card-body').html('<div class="alert alert-danger">Erro ao carregar formulário de eventos. Tente novamente.</div>');
            }
        });
    }

    // Função para carregar formulário de planos
    function carregarFormularioPlanos() {
        console.log('Carregando formulário de planos...');
        
        $.ajax({
            url: '{{ route("telecom-planos.index") }}',
            type: 'GET',
            success: function(response) {
                console.log('Formulário de planos carregado com sucesso');
                
                var $response = $(response);
                var $mainContent = $response.find('.content-wrapper .content');
                
                if ($mainContent.length > 0) {
                    $('#tab-planos .card-body').html($mainContent.html());
                } else {
                    console.error('Conteúdo do formulário de planos não encontrado');
                }
            },
            error: function(xhr, status, error) {
                console.error('Erro ao carregar formulário de planos:', error);
                $('#tab-planos .card-body').html('<div class="alert alert-danger">Erro ao carregar formulário de planos. Tente novamente.</div>');
            }
        });
    }

    // Validação do arquivo na aba Importar
    const fileInput = document.getElementById('arquivo');
    const allowedTypes = ['text/plain', 'text/csv', 'application/pdf'];
    const allowedExtensions = ['.txt', '.csv', '.pdf'];
    
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const fileType = file.type;
                const fileName = file.name.toLowerCase();
                const hasValidExtension = allowedExtensions.some(ext => fileName.endsWith(ext));
                
                if (!allowedTypes.includes(fileType) && !hasValidExtension) {
                    alert('Por favor, selecione um arquivo válido (.txt, .csv ou .pdf)');
                    fileInput.value = '';
                    return false;
                }
                
                if (file.size > 10 * 1024 * 1024) { // 10MB
                    alert('O arquivo é muito grande. O tamanho máximo permitido é 10MB.');
                    fileInput.value = '';
                    return false;
                }
            }
        });
    }

    console.log('Use carregarFormularioEventos() para carregar formulário de eventos');
    console.log('Use carregarFormularioPlanos() para carregar formulário de planos');
    
    // Controlar visibilidade dos campos conforme tipo de importação
    $('#tipo_importacao').on('change', function() {
        var tipo = $(this).val();
        
        if (tipo === 'dados_cadastrais') {
            // Ocultar campos: operadora, conta, data_vencimento
            $('#operadora_id').closest('.form-group').closest('.row').hide();
            $('#conta_id').closest('.form-group').closest('.row').hide();
            $('#data_vencimento').closest('.form-group').closest('.row').hide();
        } else {
            // Mostrar campos: operadora, conta, data_vencimento
            $('#operadora_id').closest('.form-group').closest('.row').show();
            $('#conta_id').closest('.form-group').closest('.row').show();
            $('#data_vencimento').closest('.form-group').closest('.row').show();
        }
    });
    
    // Trigger inicial
    $('#tipo_importacao').trigger('change');
});
</script>
@endsection
