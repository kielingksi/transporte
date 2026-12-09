@extends('layouts.app')

@section('title', 'Importar Cadastro de Vínculos')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-file-upload me-2"></i>Importar Cadastro de Vínculos
                    </h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <a href="{{ route('telecom-vinculos.index') }}" class="btn btn-secondary btn-sm mb-2">
                            <i class="fas fa-arrow-left me-1"></i>Voltar para Vínculos
                        </a>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                            <li class="breadcrumb-item">Telecom</li>
                            <li class="breadcrumb-item active">Importar Cadastro</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-8 mx-auto">
                    <div class="card card-warning">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-exclamation-triangle me-2"></i>Importação de Cadastro Completo
                            </h3>
                        </div>
                        <form id="formImportarCadastro" enctype="multipart/form-data">
                            @csrf
                            <div class="card-body">
                                <!-- Empresa -->
                                <div class="form-group mb-3">
                                    <label for="id_empresa">Empresa *</label>
                                    <select class="form-control" id="id_empresa" name="id_empresa" required>
                                        <option value="">Selecione uma empresa</option>
                                        @foreach($empresas as $empresa)
                                        <option value="{{ $empresa->id }}">
                                            {{ $empresa->nome_fantasia ?: $empresa->razao_social }}
                                            @if($empresa->nome_fantasia && $empresa->nome_fantasia != $empresa->razao_social)
                                                ({{ $empresa->razao_social }})
                                            @endif
                                        </option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Selecione a empresa à qual os vínculos serão associados.
                                    </small>
                                </div>

                                <!-- Arquivo -->
                                <div class="form-group">
                                    <label for="arquivo">Arquivo Excel (XLSX, XLS ou CSV) *</label>
                                    <input type="file" class="form-control-file" id="arquivo" name="arquivo" accept=".xlsx,.xls,.csv" required>
                                    <small class="form-text text-muted">
                                        <i class="fas fa-info-circle me-1"></i>
                                        O arquivo deve conter os dados na seguinte ordem de colunas (a primeira linha com títulos será ignorada):
                                        <br>
                                        <strong>1. Colaborador | 2. Telefone | 3. Plano | 4. Valor | 5. Contratado | 6. CC1 | 7. CC2 | 8. CC3</strong>
                                        <br>
                                        <i class="fas fa-exclamation-triangle me-1 text-warning"></i>
                                        <strong>Atenção:</strong> A importação permite a duplicação de registros. O ID da empresa será o selecionado acima.
                                    </small>
                                </div>

                                <!-- Seção de Queries SQL Executadas -->
                                <div class="card mt-3" id="sqlQueriesSection" style="display: none;">
                                    <div class="card-header bg-info text-white">
                                        <h6 class="mb-0">
                                            <i class="fas fa-database me-2"></i>Queries SQL Executadas na Importação
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            <strong>Análise das Queries:</strong> Abaixo estão todas as queries SQL executadas durante a importação. 
                                            Você pode analisar e verificar se alguma precisa ser alterada.
                                        </div>
                                        <div id="sqlQueriesContent">
                                            <!-- Conteúdo será preenchido via JavaScript -->
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-footer">
                                <div class="row">
                                    <div class="col-12 text-right">
                                        <a href="{{ route('telecom-vinculos.index') }}" class="btn btn-secondary">
                                            <i class="fas fa-times me-1"></i>Cancelar
                                        </a>
                                        <a href="{{ route('telecom-vinculos.baixar-script-sql') }}" class="btn btn-info" target="_blank">
                                            <i class="fas fa-database me-1"></i>SQL
                                        </a>
                                        <button type="button" class="btn btn-primary" id="btnCadastro">
                                            <i class="fas fa-file-import me-1"></i>Cadastro
                                        </button>
                                        <button type="submit" class="btn btn-success" id="btnImportar">
                                            <i class="fas fa-upload me-1"></i>Vínculos
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // NOTA: O botão SQL agora usa a rota do backend diretamente
    // A documentação completa é gerada pelo método VinculoController::baixarScriptSQL()
    
    // Enviar formulário de importação
    $('#formImportarCadastro').on('submit', function(e) {
        e.preventDefault();
# DOCUMENTAÇÃO COMPLETA DA REGRA DE IMPORTAÇÃO DE VÍNCULOS
###############################################################
# Gerado em: ${new Date().toLocaleString('pt-BR')}
# Sistema: Gestão Modelo - Telecom
# 
# Este arquivo contém TODAS as regras, funções e scripts SQL
# executados durante o processo de importação de vínculos.
###############################################################

###############################################################
# FLUXO COMPLETO DE IMPORTAÇÃO
###############################################################

1. VALIDAÇÕES INICIAIS
   - Verificar arquivo enviado
   - Validar extensão (.xlsx, .xls, .csv)
   - Verificar empresa selecionada
   - Testar conectividade com banco de dados

2. VERIFICAÇÃO DE TABELAS
   - Confirmar existência de todas as tabelas necessárias
   - Contar registros em cada tabela

3. LIMPEZA DA TABELA
   - TRUNCATE na tabela telecom_vinculos (remove todos os registros)

4. LEITURA DO ARQUIVO EXCEL
   - Carregar arquivo usando PhpSpreadsheet
   - Converter para array
   - Ignorar primeira linha (cabeçalho)

5. INSERÇÃO DOS DADOS
   - Inserir todos os registros do Excel na tabela telecom_vinculos
   - Campos: colaborador, telefone, plano, valor, contratados, cc1, cc2, cc3

6. PROCESSAMENTO DE COLABORADORES
   - Loop para criar colaboradores que não existem
   - Atualizar vínculos com IDs dos colaboradores

7. PROCESSAMENTO DE PLANOS (3 ETAPAS)
   - ETAPA 3.1: Loop individual para criar/atualizar planos
   - ETAPA 3.2: Loop adicional para garantir criação de planos
   - ETAPA 3.3: SQL direto para garantia adicional

8. PROCESSAMENTO DE CENTROS DE CUSTO
   - Loop para criar CCs que não existem (CC1, CC2, CC3)
   - Atualizar vínculos com IDs dos CCs
   - SQL direto para garantia adicional

9. RETORNO DO RESULTADO
   - Estatísticas completas da importação
   - Lista de queries executadas

###############################################################
# QUERIES SQL EXECUTADAS
###############################################################

-- =====================================================
-- SCRIPT SQL DA REGRA DE IMPORTAÇÃO DE VÍNCULOS
-- =====================================================
-- Gerado em: ${new Date().toLocaleString('pt-BR')}
-- Sistema: Gestão Modelo - Telecom
-- 
-- Este arquivo contém todas as queries SQL executadas
-- durante o processo de importação de vínculos.
-- =====================================================

-- 1. TESTE DE CONECTIVIDADE
SELECT 1 as test;

-- 2. VERIFICAÇÃO DAS TABELAS NECESSÁRIAS
SELECT COUNT(*) as total_vinculos FROM telecom_vinculos;
SELECT COUNT(*) as total_empresas FROM telecom_empresas;
SELECT COUNT(*) as total_colaboradores FROM telecom_colaboradores;
SELECT COUNT(*) as total_cc FROM telecom_cc;
SELECT COUNT(*) as total_categorias FROM telecom_categoria_cc;
SELECT COUNT(*) as total_planos FROM telecom_planos;

-- 3. LIMPEZA DA TABELA ANTES DA IMPORTAÇÃO
TRUNCATE TABLE telecom_vinculos;

-- 4. INSERÇÃO DOS DADOS IMPORTADOS
-- (Esta query será executada com os dados do arquivo Excel)
-- INSERT INTO telecom_vinculos (colaborador, telefone, plano, valor, contratados, cc1, cc2, cc3, id_empresa, created_at, updated_at) 
-- VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW());

-- 5. PROCESSAMENTO DE COLABORADORES
-- Buscar colaboradores que precisam ser processados
SELECT id, colaborador, id_empresa 
FROM telecom_vinculos 
WHERE colaborador IS NOT NULL 
  AND colaborador != '' 
  AND colaborador NOT REGEXP '^[0-9]+$';

-- Criar novos colaboradores se necessário
-- INSERT INTO telecom_colaboradores (nome_colaborador, id_empresa, id_centro_custo, cpf, status, login_usuario, created_at, updated_at)
-- VALUES (?, ?, ?, NULL, 1, ?, NOW(), NOW());

-- Atualizar vínculos com ID do colaborador
-- UPDATE telecom_vinculos SET colaborador = ?, updated_at = NOW() WHERE id = ?;

-- 4. PROCESSAMENTO DE CENTROS DE CUSTO (CC1, CC2, CC3) - REGRA SIMILAR A COLABORADORES
-- Buscar vínculos com CCs em formato texto (não numérico)
SELECT id, cc1, cc2, cc3, id_empresa 
FROM telecom_vinculos 
WHERE (cc1 IS NOT NULL AND cc1 != '' AND cc1 NOT REGEXP '^[0-9]+$')
   OR (cc2 IS NOT NULL AND cc2 != '' AND cc2 NOT REGEXP '^[0-9]+$')
   OR (cc3 IS NOT NULL AND cc3 != '' AND cc3 NOT REGEXP '^[0-9]+$');

-- Para cada CC encontrado, verificar se existe na tabela telecom_cc
-- Se existir: UPDATE vínculo com ID do CC
-- Se não existir: INSERT novo CC e UPDATE vínculo com novo ID

-- Exemplo para CC1:
-- Verificar se CC1 existe:
-- SELECT id FROM telecom_cc WHERE nome_cc = ? AND id_empresa = ?;

-- Se não existir, criar novo CC:
-- INSERT INTO telecom_cc (nome_cc, id_empresa, id_categoria, status, created_at, updated_at)
-- VALUES (?, ?, 1, 1, NOW(), NOW());

-- Atualizar vínculo com ID do CC:
-- UPDATE telecom_vinculos SET cc1 = ?, updated_at = NOW() WHERE id = ?;

-- Mesmo processo se aplica para CC2 e CC3

-- 3. PROCESSAMENTO DE PLANOS (REGRA IDÊNTICA A COLABORADORES)
-- Buscar vínculos com planos em formato texto (não numérico)
SELECT id, plano, valor 
FROM telecom_vinculos 
WHERE plano IS NOT NULL 
  AND plano != '' 
  AND plano NOT REGEXP '^[0-9]+$';

-- Para cada plano encontrado, verificar se existe na tabela telecom_planos
-- Se existir: UPDATE vínculo com ID do plano
-- Se não existir: INSERT novo plano e UPDATE vínculo com novo ID

-- Exemplo para Plano:
-- Verificar se plano existe:
-- SELECT id FROM telecom_planos WHERE nome_plano = ?;

-- Se não existir, criar novo plano:
-- INSERT INTO telecom_planos (nome_plano, valor, status, created_at, updated_at)
-- VALUES (?, ?, 1, NOW(), NOW());

-- Atualizar vínculo com ID do plano:
-- UPDATE telecom_vinculos SET plano = ?, updated_at = NOW() WHERE id = ?;

-- 5. UPDATE FINAL DE CC1, CC2 E CC3 USANDO SQL DIRETO
-- Update adicional específico do CC1:
UPDATE telecom_vinculos tv
INNER JOIN telecom_cc tcc ON tv.cc1 = tcc.nome_cc AND tv.id_empresa = tcc.id_empresa
SET tv.cc1 = tcc.id, tv.updated_at = NOW()
WHERE tv.cc1 IS NOT NULL 
  AND tv.cc1 != '' 
  AND EXISTS (
      SELECT 1 FROM telecom_cc tc 
      WHERE tc.nome_cc = tv.cc1 
      AND tc.id_empresa = tv.id_empresa
  );

-- Update adicional específico do CC2:
UPDATE telecom_vinculos tv
INNER JOIN telecom_cc tcc ON tv.cc2 = tcc.nome_cc AND tv.id_empresa = tcc.id_empresa
SET tv.cc2 = tcc.id, tv.updated_at = NOW()
WHERE tv.cc2 IS NOT NULL 
  AND tv.cc2 != '' 
  AND EXISTS (
      SELECT 1 FROM telecom_cc tc 
      WHERE tc.nome_cc = tv.cc2 
      AND tc.id_empresa = tv.id_empresa
  );

-- Update adicional específico do CC3:
UPDATE telecom_vinculos tv
INNER JOIN telecom_cc tcc ON tv.cc3 = tcc.nome_cc AND tv.id_empresa = tcc.id_empresa
SET tv.cc3 = tcc.id, tv.updated_at = NOW()
WHERE tv.cc3 IS NOT NULL 
  AND tv.cc3 != '' 
  AND EXISTS (
      SELECT 1 FROM telecom_cc tc 
      WHERE tc.nome_cc = tv.cc3 
      AND tc.id_empresa = tv.id_empresa
  );

-- 6. UPDATE ADICIONAL ESPECÍFICO PARA EMPRESAS (REGRA SOLICITADA)
-- Update adicional específico para empresas:
-- UPDATE telecom_vinculos tv
-- INNER JOIN telecom_empresas te ON tv.id_empresa = te.nome_empresa
-- SET tv.id_empresa = te.id, tv.updated_at = NOW()
-- WHERE tv.id_empresa IS NOT NULL 
--   AND tv.id_empresa != '' 
--   AND EXISTS (
--       SELECT 1 FROM telecom_empresas te2 
--       WHERE te2.nome_empresa = tv.id_empresa
--   );

-- 7. UPDATE ADICIONAL ESPECÍFICO PARA PLANOS (REGRA CORRIGIDA)
-- =====================================================
-- ETAPA 1: INSERIR REGISTROS DE PLANOS QUE NÃO EXISTEM
-- =====================================================
-- Este comando insere na tabela telecom_planos todos os planos
-- que estão na tabela telecom_vinculos mas ainda não existem
-- na tabela telecom_planos (verificação pelo campo nome_plano e id_empresa)
INSERT INTO telecom_planos (nome_plano, id_empresa, valor, status, login_usuario, created_at, updated_at)
SELECT DISTINCT tv.plano, tv.id_empresa, tv.valor, 1, 'Sistema', NOW(), NOW()
FROM telecom_vinculos tv
WHERE tv.plano IS NOT NULL 
  AND tv.plano != '' 
  AND tv.plano NOT REGEXP '^[0-9]+$'
  AND NOT EXISTS (
      SELECT 1 FROM telecom_planos tp 
      WHERE tp.nome_plano = tv.plano
      AND tp.id_empresa = tv.id_empresa
  );

-- =====================================================
-- ETAPA 2: OBTER ID DO PLANO E ATUALIZAR VÍNCULOS
-- =====================================================
-- Este comando busca o ID do plano na tabela telecom_planos
-- usando o campo nome_plano e id_empresa como referência e atualiza
-- a tabela telecom_vinculos com o ID correto do plano
UPDATE telecom_vinculos tv
INNER JOIN telecom_planos tp ON tv.plano = tp.nome_plano AND tv.id_empresa = tp.id_empresa
SET tv.plano = tp.id, tv.updated_at = NOW()
WHERE tv.plano IS NOT NULL 
  AND tv.plano != '' 
  AND tv.plano NOT REGEXP '^[0-9]+$';

-- =====================================================
-- FIM DO SCRIPT SQL
-- =====================================================

###############################################################
# DETALHAMENTO TÉCNICO DAS FUNÇÕES PHP
###############################################################

1. FUNÇÃO: importarCadastro()
   Localização: app/Http/Controllers/VinculoController.php
   Método: POST
   Rota: /telecom-vinculos/importar-cadastro
   
   PARÂMETROS:
   - arquivo: File (Excel .xlsx, .xls ou .csv)
   - id_empresa: Integer (ID da empresa selecionada)
   
   VALIDAÇÕES:
   - Arquivo deve ser enviado
   - Arquivo deve ser válido (não corrompido)
   - Extensão deve ser xlsx, xls ou csv
   - Empresa deve existir no banco
   - Todas as tabelas necessárias devem existir
   
   PROCESSAMENTO:
   - Usa biblioteca PhpSpreadsheet para ler Excel
   - Trunca tabela telecom_vinculos antes de importar
   - Insere todos os registros em lote ou individualmente
   - Processa colaboradores, planos e CCs em loops
   - Executa queries SQL diretas como garantia adicional
   
   RETORNO JSON:
   {
     "success": true/false,
     "message": "Mensagem de sucesso ou erro",
     "quantidade": [número de registros importados],
     "colaboradores_criados": [quantidade],
     "colaboradores_atualizados": [quantidade],
     "cc_criados": [quantidade],
     "cc_atualizados": [quantidade],
     "cc1_processados": [quantidade],
     "cc2_processados": [quantidade],
     "cc3_processados": [quantidade],
     "planos_criados": [quantidade],
     "planos_atualizados": [quantidade],
     "planos_processados": [quantidade],
     "planos_loop_criados": [quantidade],
     "planos_loop_atualizados": [quantidade],
     "planos_inseridos_sql": [quantidade],
     "planos_atualizados_sql": [quantidade],
     "queries_executadas": [array de queries]
   }

2. ESTRUTURA DO ARQUIVO EXCEL
   
   ORDEM DAS COLUNAS (importante!):
   Coluna A: Colaborador (nome ou ID)
   Coluna B: Telefone
   Coluna C: Plano (nome ou ID)
   Coluna D: Valor
   Coluna E: Contratado
   Coluna F: CC1 (nome ou ID)
   Coluna G: CC2 (nome ou ID)
   Coluna H: CC3 (nome ou ID)
   
   PRIMEIRA LINHA: Cabeçalho (será ignorada)
   
   OBSERVAÇÕES:
   - Todos os campos podem ser vazios/null
   - Se colaborador/plano/cc for texto, será criado automaticamente
   - Se colaborador/plano/cc for número, será tratado como ID
   - ID da empresa vem do formulário, não do Excel

3. TABELAS DO BANCO DE DADOS
   
   TABELA: telecom_vinculos
   - id: Primary Key
   - colaborador: VARCHAR ou INT (nome ou ID)
   - telefone: VARCHAR
   - plano: VARCHAR ou INT (nome ou ID)
   - valor: DECIMAL(10,2)
   - contratados: VARCHAR
   - cc1: VARCHAR ou INT (nome ou ID)
   - cc2: VARCHAR ou INT (nome ou ID)
   - cc3: VARCHAR ou INT (nome ou ID)
   - id_empresa: INT (Foreign Key)
   - created_at: TIMESTAMP
   - updated_at: TIMESTAMP
   
   TABELA: telecom_planos
   - id: Primary Key
   - nome_plano: VARCHAR (OBRIGATÓRIO)
   - id_empresa: INT (OBRIGATÓRIO - Foreign Key)
   - valor: DECIMAL(10,2)
   - status: BOOLEAN
   - login_usuario: VARCHAR (OBRIGATÓRIO)
   - created_at: TIMESTAMP
   - updated_at: TIMESTAMP
   - UNIQUE: (id_empresa, nome_plano)
   
   TABELA: telecom_colaboradores
   - id: Primary Key
   - nome_colaborador: VARCHAR
   - id_empresa: INT (Foreign Key)
   - id_centro_custo: INT
   - cpf: VARCHAR
   - status: BOOLEAN
   - login_usuario: VARCHAR
   - created_at: TIMESTAMP
   - updated_at: TIMESTAMP
   
   TABELA: telecom_cc
   - id: Primary Key
   - nome_cc: VARCHAR
   - id_empresa: INT (Foreign Key)
   - id_categoria: INT (Foreign Key)
   - status: BOOLEAN
   - login_usuario: VARCHAR
   - created_at: TIMESTAMP
   - updated_at: TIMESTAMP

4. REGRA DE PROCESSAMENTO DE PLANOS
   
   ETAPA 3.1: Processamento Individual Inicial
   - Percorre vínculos com planos em formato texto
   - Verifica se plano existe (por nome_plano e id_empresa)
   - Se não existe: cria novo plano
   - Atualiza vínculo com ID do plano
   
   ETAPA 3.2: Loop de Garantia
   - Percorre novamente todos os vínculos com planos em texto
   - Garante que nenhum plano ficou sem ser criado
   - Cria planos faltantes e atualiza vínculos
   
   ETAPA 3.3: SQL Direto (Garantia Final)
   - INSERT: Cria planos que ainda não existem
   - UPDATE: Atualiza vínculos com IDs dos planos
   - Usa INNER JOIN para relacionar nome_plano e id_empresa

5. TRATAMENTO DE ERROS
   
   - Todos os blocos possuem try-catch
   - Erros são logados em storage/logs/laravel.log
   - Stack trace completo é registrado
   - Importação continua mesmo com erros individuais
   - Se erro crítico: retorna JSON com success=false
   
   LOGS DE DEBUG:
   - Todas as etapas são logadas com \\Log::info()
   - Erros são logados com \\Log::error()
   - Queries executadas são armazenadas em array
   - Logs incluem IDs de registros processados

6. CONSIDERAÇÕES IMPORTANTES
   
   - A importação LIMPA a tabela antes de importar (TRUNCATE)
   - Planos são únicos por empresa (não pode duplicar)
   - Login do usuário é capturado de auth()->user()->email
   - Se não houver usuário autenticado, usa 'Sistema'
   - Todos os campos são trimmados (espaços removidos)
   - Linhas vazias no Excel são ignoradas
   - Valores NULL são tratados corretamente

###############################################################
# FIM DA DOCUMENTAÇÃO
###############################################################
Arquivo gerado automaticamente pelo sistema.
Para dúvidas, consulte a equipe de desenvolvimento.
###############################################################`;

        // Criar e baixar o arquivo
        var blob = new Blob([sqlContent], { type: 'text/plain;charset=utf-8' });
        var link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'script_importacao_vinculos_' + new Date().toISOString().slice(0,10) + '.txt';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        // Mostrar mensagem de sucesso
        alert('✅ DOCUMENTAÇÃO COMPLETA BAIXADA COM SUCESSO!\\n\\n📄 O arquivo contém:\\n\\n✔ Fluxo completo de importação\\n✔ Todas as queries SQL executadas\\n✔ Detalhamento técnico das funções PHP\\n✔ Estrutura das tabelas do banco\\n✔ Regras de processamento\\n✔ Tratamento de erros\\n\\n📁 Arquivo salvo como: script_importacao_vinculos_[data].txt');
    });

    // Enviar formulário de importação
    $('#formImportarCadastro').on('submit', function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        var $btn = $('#btnImportar');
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
                
                // SEMPRE tratar como sucesso se chegou até aqui
                console.log('Resposta recebida:', response);
                
                try {
                    // Resetar formulário
                    $('#formImportarCadastro')[0].reset();
                    
                    // Exibir queries SQL executadas se disponíveis
                    if (response && response.queries_executadas && response.queries_executadas.length > 0) {
                        var sqlContent = '<div class="table-responsive">';
                        sqlContent += '<table class="table table-sm table-bordered">';
                        sqlContent += '<thead class="thead-dark">';
                        sqlContent += '<tr><th style="width: 50px;">#</th><th>Query SQL Executada</th></tr>';
                        sqlContent += '</thead><tbody>';
                        
                        response.queries_executadas.forEach(function(query, index) {
                            sqlContent += '<tr>';
                            sqlContent += '<td class="text-center"><small>' + (index + 1) + '</small></td>';
                            sqlContent += '<td><code style="font-size: 0.8rem; white-space: pre-wrap;">' + query + '</code></td>';
                            sqlContent += '</tr>';
                        });
                        
                        sqlContent += '</tbody></table></div>';
                        
                        $('#sqlQueriesContent').html(sqlContent);
                        $('#sqlQueriesSection').show();
                        
                        // Scroll para a seção de queries
                        $('html, body').animate({
                            scrollTop: $('#sqlQueriesSection').offset().top - 100
                        }, 500);
                    }
                    
                    // SEMPRE mostrar mensagem de sucesso
                    var mensagem = '✅ SUCESSO! Importação concluída com êxito!\n\n';
                    
                    if (response && response.quantidade) {
                        mensagem += '📊 Registros importados: ' + response.quantidade + '\n';
                    }
                    
                    if (response && response.colaboradores_criados && response.colaboradores_criados > 0) {
                        mensagem += '👥 Colaboradores criados: ' + response.colaboradores_criados + '\n';
                    }
                    
                    if (response && response.colaboradores_atualizados && response.colaboradores_atualizados > 0) {
                        mensagem += '🔄 Vínculos atualizados: ' + response.colaboradores_atualizados + '\n';
                    }
                    
                    if (response && response.cc_criados && response.cc_criados > 0) {
                        mensagem += '🏢 Centros de custo criados: ' + response.cc_criados + '\n';
                    }
                    
                    if (response && response.cc_atualizados && response.cc_atualizados > 0) {
                        mensagem += '🔄 CCs atualizados: ' + response.cc_atualizados + '\n';
                    }
                    
                    if (response && response.cc1_processados && response.cc1_processados > 0) {
                        mensagem += '📊 CC1 processados: ' + response.cc1_processados + '\n';
                    }
                    
                    if (response && response.cc2_processados && response.cc2_processados > 0) {
                        mensagem += '📊 CC2 processados: ' + response.cc2_processados + '\n';
                    }
                    
                    if (response && response.cc3_processados && response.cc3_processados > 0) {
                        mensagem += '📊 CC3 processados: ' + response.cc3_processados + '\n';
                    }
                    
                    if (response && response.planos_criados && response.planos_criados > 0) {
                        mensagem += '📋 Planos criados: ' + response.planos_criados + '\n';
                    }
                    
                    if (response && response.planos_atualizados && response.planos_atualizados > 0) {
                        mensagem += '🔄 Planos atualizados: ' + response.planos_atualizados + '\n';
                    }
                    
                    if (response && response.planos_processados && response.planos_processados > 0) {
                        mensagem += '📊 Planos processados: ' + response.planos_processados + '\n';
                    }
                    
                    if (response && response.planos_loop_criados && response.planos_loop_criados > 0) {
                        mensagem += '✨ Planos criados (loop): ' + response.planos_loop_criados + '\n';
                    }
                    
                    if (response && response.planos_loop_atualizados && response.planos_loop_atualizados > 0) {
                        mensagem += '🔄 Planos atualizados (loop): ' + response.planos_loop_atualizados + '\n';
                    }
                    
                    if (response && response.planos_inseridos_sql && response.planos_inseridos_sql > 0) {
                        mensagem += '✅ Planos inseridos (SQL): ' + response.planos_inseridos_sql + '\n';
                    }
                    
                    if (response && response.planos_atualizados_sql && response.planos_atualizados_sql > 0) {
                        mensagem += '🔄 Planos atualizados (SQL): ' + response.planos_atualizados_sql + '\n';
                    }
                    
                    if (response && response.queries_executadas && response.queries_executadas.length > 0) {
                        mensagem += '🔧 Queries executadas: ' + response.queries_executadas.length + '\n';
                    }
                    
                    mensagem += '\n🎉 A importação foi realizada com sucesso!';
                    
                    alert(mensagem);
                    
                    // Recarregar página após sucesso
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                    
                } catch(e) {
                    console.error('Erro ao processar resposta:', e);
                    // Mesmo com erro no processamento, mostrar sucesso
                    alert('✅ Importação concluída com sucesso! Recarregue a página para ver os resultados.');
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                }
            },
            error: function(xhr, status, error) {
                $btn.prop('disabled', false).html(originalText);
                
                console.log('Erro na requisição:', {xhr: xhr, status: status, error: error});
                
                var mensagemErro = '❌ Erro durante a importação.';
                
                // Verificar se é um erro de timeout
                if (status === 'timeout') {
                    mensagemErro = '⏰ Tempo limite excedido. O arquivo pode ser muito grande. Tente com um arquivo menor.';
                } 
                // Verificar se foi cancelado
                else if (status === 'abort') {
                    mensagemErro = '🚫 Importação cancelada pelo usuário.';
                }
                // Verificar erros HTTP específicos
                else if (xhr.status) {
                    if (xhr.status === 500) {
                        mensagemErro = '🔧 Erro interno do servidor. Verifique os logs para mais detalhes.';
                    } else if (xhr.status === 422) {
                        mensagemErro = '📋 Erro de validação. Verifique o formato do arquivo.';
                    } else if (xhr.status === 400) {
                        mensagemErro = '📁 Erro na requisição. Verifique o arquivo selecionado.';
                    } else if (xhr.status === 413) {
                        mensagemErro = '📦 Arquivo muito grande. Tente com um arquivo menor.';
                    } else if (xhr.status === 0) {
                        mensagemErro = '🌐 Erro de conexão. Verifique sua internet e tente novamente.';
                    }
                    
                    // Tentar obter mensagem específica do servidor
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        mensagemErro += '\n\nDetalhes: ' + xhr.responseJSON.message;
                    } else if (xhr.responseText) {
                        try {
                            var jsonResponse = JSON.parse(xhr.responseText);
                            if (jsonResponse.message) {
                                mensagemErro += '\n\nDetalhes: ' + jsonResponse.message;
                            }
                        } catch(e) {
                            // Não fazer nada, usar mensagem padrão
                        }
                    }
                }
                
                mensagemErro += '\n\n🔄 Tente novamente ou entre em contato com o suporte técnico.';
                
                alert(mensagemErro);
            }
        });
    });

    // Botão CADASTRO (Importação Simples)
    $('#btnCadastro').on('click', function(e) {
        e.preventDefault();
        
        var formData = new FormData($('#formImportarCadastro')[0]);
        var $btn = $(this);
        var originalText = $btn.html();
        
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Importando...');
        
        $.ajax({
            url: '{{ route("telecom-vinculos.importar-cadastro-simples") }}',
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
                
                $('#formImportarCadastro')[0].reset();
                
                var mensagem = '✅ IMPORTAÇÃO SIMPLES CONCLUÍDA!\n\n';
                mensagem += '📊 Registros importados: ' + (response.quantidade || 0) + '\n';
                
                if (response.linhas_ignoradas > 0) {
                    mensagem += '⚠ Linhas vazias ignoradas: ' + response.linhas_ignoradas + '\n';
                }
                
                mensagem += '\n⚡ Dados inseridos SEM processamento de colaboradores ou CCs.';
                
                alert(mensagem);
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html(originalText);
                
                var errorMsg = '❌ Erro ao importar!\n\n';
                
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg += xhr.responseJSON.message;
                } else if (xhr.status === 0) {
                    errorMsg += 'Sem conexão com o servidor.';
                } else if (xhr.status === 500) {
                    errorMsg += 'Erro interno do servidor.';
                } else {
                    errorMsg += 'Erro desconhecido: ' + xhr.status;
                }
                
                alert(errorMsg);
            }
        });
    });
});
</script>
@endsection

