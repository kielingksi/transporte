<?php

/**
 * Configurações de timeout para importação de arquivos
 * 
 * Este arquivo contém configurações para aumentar os limites
 * de tempo e memória para processamento de arquivos grandes
 */

return [
    // Limite de tempo de execução (em segundos)
    'max_execution_time' => 600, // 10 minutos
    
    // Limite de memória
    'memory_limit' => '512M',
    
    // Tamanho máximo do arquivo (em MB)
    'max_file_size' => 50,
    
    // Tamanho do lote para inserção em massa
    'batch_size' => 100,
    
    // Configurações do servidor web
    'server' => [
        'nginx_client_max_body_size' => '50M',
        'apache_limit_request_body' => '50M',
    ]
];
