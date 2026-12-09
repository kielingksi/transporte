#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"

echo
echo "============================================"
echo "  Atualizacao do sistema"
echo "============================================"
echo

if [[ ! -f artisan ]]; then
    echo "Nao encontrei o arquivo artisan nesta pasta."
    echo "Este arquivo precisa ficar na pasta raiz do sistema."
    exit 1
fi

if [[ ! -f .env ]]; then
    echo "Nao encontrei o arquivo .env."
    echo "Mantenha o .env do servidor ao trocar os arquivos da atualizacao."
    exit 1
fi

PHP_BIN="${PHP_BIN:-php}"
if ! command -v "$PHP_BIN" >/dev/null 2>&1; then
    echo "PHP nao encontrado. Ajuste o PATH ou rode: PHP_BIN=/caminho/do/php ./atualizar-sistema.sh"
    exit 1
fi

echo "Usando PHP: $PHP_BIN"
echo

echo "Verificando a chave da aplicacao..."
if grep -Eq "^APP_KEY=['\"]?base64:.+" .env; then
    echo "APP_KEY ja existe. A chave atual foi mantida."
else
    echo "APP_KEY vazia. Gerando chave..."
    "$PHP_BIN" artisan key:generate --force
fi

echo
echo "Executando migrations..."
"$PHP_BIN" artisan migrate --force

echo
echo "Limpando cache de configuracao, rotas e views..."
"$PHP_BIN" artisan optimize:clear

echo
echo "============================================"
echo "  Atualizacao concluida."
echo "============================================"
echo
