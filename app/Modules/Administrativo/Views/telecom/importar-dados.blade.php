@extends('layouts.app')

@section('title', 'Importar Dados Telecom')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-upload me-2"></i>Importar Dados Telecom
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <a href="{{ route('telecom.cadastro') }}" class="btn btn-secondary btn-sm mb-2">
                            <i class="fas fa-arrow-left me-1"></i>Voltar ao Cadastro
                        </a>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('telecom.cadastro') }}">Telecom</a></li>
                            <li class="breadcrumb-item active">Importar Dados</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-8 offset-md-2">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-file-import me-2"></i>Formulário de Importação de Dados
                            </h3>
                        </div>
                        <div class="card-body">
                            <form action="{{ route('telecom.importar-dados.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="id_empresa" class="form-label">
                                                <strong>Empresa:</strong>
                                            </label>
                                            <select class="form-control @error('id_empresa') is-invalid @enderror" 
                                                    id="id_empresa" name="id_empresa" required>
                                                <option value="">Selecione a empresa</option>
                                                @foreach($empresas as $empresa)
                                                    <option value="{{ $empresa->id }}" 
                                                            {{ old('id_empresa') == $empresa->id ? 'selected' : '' }}>
                                                        {{ $empresa->nome_fantasia }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('id_empresa')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="id_operadora" class="form-label">
                                                <strong>Operadora:</strong>
                                            </label>
                                            <select class="form-control @error('id_operadora') is-invalid @enderror" 
                                                    id="id_operadora" name="id_operadora" required>
                                                <option value="">Selecione a operadora</option>
                                                @foreach($operadoras as $operadora)
                                                    <option value="{{ $operadora->id }}" 
                                                            {{ old('id_operadora') == $operadora->id ? 'selected' : '' }}>
                                                        {{ $operadora->nome_operadora }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('id_operadora')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="id_conta" class="form-label">
                                                <strong>Conta:</strong>
                                            </label>
                                            <select class="form-control @error('id_conta') is-invalid @enderror" 
                                                    id="id_conta" name="id_conta" required>
                                                <option value="">Selecione a conta</option>
                                                @foreach($contas as $conta)
                                                    <option value="{{ $conta->id }}" 
                                                            {{ old('id_conta') == $conta->id ? 'selected' : '' }}>
                                                        {{ $conta->nome_conta }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('id_conta')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="data_vencimento" class="form-label">
                                                <strong>Data de Vencimento:</strong>
                                            </label>
                                            <input type="date" class="form-control @error('data_vencimento') is-invalid @enderror" 
                                                   id="data_vencimento" name="data_vencimento" 
                                                   value="{{ old('data_vencimento') }}" required>
                                            @error('data_vencimento')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="arquivo" class="form-label">
                                                <strong>Arquivo TXT para Importação:</strong>
                                            </label>
                                            <input type="file" class="form-control @error('arquivo') is-invalid @enderror" 
                                                   id="arquivo" name="arquivo" accept=".txt" required>
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Formatos aceitos: TXT (máximo 20MB). O arquivo deve conter o cabeçalho "Tel;Seção" e ser delimitado por ponto-e-vírgula (;).
                                            </small>
                                            @error('arquivo')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mt-4">
                                    <div class="col-12">
                                        <div class="alert alert-info">
                                            <h5><i class="fas fa-info-circle me-2"></i>Informações sobre a Importação:</h5>
                                            <ul class="mb-0">
                                                <li><strong>Formato do Arquivo:</strong> O arquivo deve ser em formato TXT e delimitado por ponto-e-vírgula (;)</li>
                                                <li><strong>Cabeçalho:</strong> O arquivo deve conter uma linha com o cabeçalho "Tel;Seção"</li>
                                                <li><strong>Campos Processados:</strong> Tel (posição 0), Seção (posição 1) e Valor (posição 8)</li>
                                                <li><strong>Tratamento de Dados:</strong> Espaços e hífens serão removidos do campo Tel</li>
                                                <li><strong>Valores:</strong> Valores serão convertidos para formato numérico automaticamente</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mt-3">
                                    <div class="col-12 text-center">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="fas fa-upload me-2"></i>Importar Arquivo
                                        </button>
                                        <a href="{{ route('telecom.cadastro') }}" class="btn btn-secondary btn-lg ms-2">
                                            <i class="fas fa-arrow-left me-2"></i>Voltar
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Validação do arquivo
    const fileInput = document.getElementById('arquivo');
    
    fileInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const fileName = file.name.toLowerCase();
            const fileExtension = fileName.substring(fileName.lastIndexOf('.'));
            
            if (fileExtension !== '.txt') {
                alert('Por favor, selecione apenas arquivos TXT.');
                this.value = '';
                return;
            }
            
            // Verificar tamanho do arquivo (20MB)
            const maxSize = 20 * 1024 * 1024; // 20MB em bytes
            if (file.size > maxSize) {
                alert('O arquivo é muito grande. Tamanho máximo permitido: 20MB.');
                this.value = '';
                return;
            }
        }
    });
    
    // Validação do formulário
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const empresa = document.getElementById('id_empresa').value;
        const operadora = document.getElementById('id_operadora').value;
        const conta = document.getElementById('id_conta').value;
        const vencimento = document.getElementById('data_vencimento').value;
        const arquivo = document.getElementById('arquivo').files[0];
        
        if (!empresa || !operadora || !conta || !vencimento || !arquivo) {
            e.preventDefault();
            alert('Por favor, preencha todos os campos obrigatórios.');
            return;
        }
        
        // Mostrar loading
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Importando...';
        submitBtn.disabled = true;
        
        // Restaurar botão após 30 segundos (caso não redirecione)
        setTimeout(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }, 30000);
    });
});
</script>
@endsection
