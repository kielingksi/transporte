@echo off
setlocal EnableExtensions
chcp 65001 >nul
cd /d "%~dp0"
title Atualizar sistema

echo.
echo ============================================
echo   Atualizacao do sistema
echo ============================================
echo.

if not exist "artisan" (
    echo Nao encontrei o arquivo artisan nesta pasta.
    echo Este arquivo precisa ficar na pasta raiz do sistema.
    echo.
    pause
    exit /b 1
)

if not exist ".env" (
    echo Nao encontrei o arquivo .env.
    echo Mantenha o .env do servidor ao trocar os arquivos da atualizacao.
    echo.
    pause
    exit /b 1
)

set "PHP_BIN="
if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if not defined PHP_BIN (
    where php >nul 2>&1
    if not errorlevel 1 set "PHP_BIN=php"
)
if not defined PHP_BIN (
    echo PHP nao encontrado.
    echo Use o XAMPP em C:\xampp\php\php.exe ou deixe o php no PATH.
    echo.
    pause
    exit /b 1
)

echo Usando PHP: %PHP_BIN%
echo.

echo Verificando a chave da aplicacao...
findstr /R "^APP_KEY=.*base64:" .env >nul
if errorlevel 1 (
    echo APP_KEY vazia. Gerando chave...
    "%PHP_BIN%" artisan key:generate --force
    if errorlevel 1 goto :falha
) else (
    echo APP_KEY ja existe. A chave atual foi mantida.
)

echo.
echo Executando migrations...
"%PHP_BIN%" artisan migrate --force
if errorlevel 1 goto :falha

echo.
echo Limpando cache de configuracao, rotas e views...
"%PHP_BIN%" artisan optimize:clear
if errorlevel 1 goto :falha

echo.
echo ============================================
echo   Atualizacao concluida.
echo ============================================
echo.
pause
exit /b 0

:falha
echo.
echo A atualizacao falhou. Veja a mensagem acima.
echo.
pause
exit /b 1
