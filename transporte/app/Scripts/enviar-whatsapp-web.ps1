param(
    [Parameter(Position = 0)]
    [string]$Url = '',
    [string]$Telefone = '',
    [string]$Imagem = '',
    [string]$LegendaArquivo = ''
)

$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'

$raiz = Split-Path (Split-Path $PSScriptRoot -Parent) -Parent
$pastaResultado = Join-Path $raiz 'storage\app\whatsapp-envios'
$caminhoImagem = Join-Path $raiz 'public\img\material-comercial-coleta.jpg'
$script:Id = ''
$script:Telefone = ''
$script:Legenda = ''
$script:ResultadoGravado = $false

function Gravar-Resultado([bool]$ok, [string]$mensagem) {
    if ($script:ResultadoGravado -or $script:Id -notmatch '^[A-Za-z0-9]{8,40}$') {
        return
    }
    New-Item -ItemType Directory -Force -Path $pastaResultado | Out-Null
    $arquivo = Join-Path $pastaResultado ($script:Id + '.json')
    $json = @{
        success = [bool]$ok
        message = $mensagem
        id = $script:Id
    } | ConvertTo-Json -Compress
    [System.IO.File]::WriteAllText($arquivo, $json, [System.Text.UTF8Encoding]::new($false))
    $script:ResultadoGravado = $true
}

function Fail([string]$mensagem) {
    Gravar-Resultado $false $mensagem
    [Console]::Error.WriteLine($mensagem)
    exit 1
}

function Ler-Protocolo([string]$bruto) {
    $texto = $bruto.Trim().Trim('"')
    $telefone = ''
    $id = ''
    $legenda = ''
    if ($texto -match '(?:^|[?&])telefone=(\d+)') {
        $telefone = $Matches[1]
    }
    if ($texto -match '(?:^|[?&])id=([A-Za-z0-9]{8,40})') {
        $id = $Matches[1]
    }
    if ($texto -match '(?:^|[?&])texto=([^&]*)') {
        $legenda = [Uri]::UnescapeDataString(($Matches[1] -replace '\+', ' '))
    }
    return @{
        Telefone = $telefone
        Id = $id
        Legenda = $legenda.Trim()
    }
}

$pedido = Ler-Protocolo $Url
$script:Id = $pedido.Id
$script:Telefone = $(if ($Telefone) { ($Telefone -replace '\D', '') } else { $pedido.Telefone })
$script:Legenda = $pedido.Legenda
if ($LegendaArquivo -and (Test-Path -LiteralPath $LegendaArquivo)) {
    $script:Legenda = [System.IO.File]::ReadAllText($LegendaArquivo, [System.Text.UTF8Encoding]::new($false))
}
if ($Imagem -and (Test-Path -LiteralPath $Imagem)) {
    $caminhoImagem = $Imagem
}
if ([string]::IsNullOrWhiteSpace($script:Legenda)) {
    $script:Legenda = 'Olá! Segue o material comercial da KSI Transportes.'
}
if ($script:Legenda.Length -gt 1000) {
    $script:Legenda = $script:Legenda.Substring(0, 1000)
}

if ($script:Id -notmatch '^[A-Za-z0-9]{8,40}$') {
    [Console]::Error.WriteLine('Envio inválido.')
    exit 1
}
trap {
    Gravar-Resultado $false 'Não foi possível enviar a imagem pelo WhatsApp.'
    exit 1
}

if ($script:Telefone -notmatch '^\d{12,13}$') {
    Fail 'Informe um telefone válido com DDD.'
}
if (-not (Test-Path -LiteralPath $caminhoImagem)) {
    Fail 'A imagem do material comercial não foi encontrada.'
}

Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing
Add-Type -AssemblyName UIAutomationClient
Add-Type -AssemblyName UIAutomationTypes

Add-Type -TypeDefinition @"
using System;
using System.Text;
using System.Runtime.InteropServices;
public class WhatsAppWin32 {
    [DllImport("user32.dll")] public static extern bool SetCursorPos(int x, int y);
    [DllImport("user32.dll")] public static extern void mouse_event(int dwFlags, int dx, int dy, int dwData, int dwExtraInfo);
    [DllImport("user32.dll")] public static extern bool SetForegroundWindow(IntPtr hWnd);
    [DllImport("user32.dll")] public static extern bool ShowWindow(IntPtr hWnd, int nCmdShow);
    [DllImport("user32.dll")] public static extern IntPtr GetForegroundWindow();
    [DllImport("user32.dll")] public static extern uint GetWindowThreadProcessId(IntPtr hWnd, IntPtr processId);
    [DllImport("user32.dll")] public static extern bool AttachThreadInput(uint idAttach, uint idAttachTo, bool fAttach);
    [DllImport("user32.dll", CharSet = CharSet.Unicode)] public static extern int GetWindowText(IntPtr hWnd, StringBuilder lpString, int nMaxCount);
    [DllImport("kernel32.dll")] public static extern uint GetCurrentThreadId();
    [DllImport("user32.dll")] public static extern void keybd_event(byte bVk, byte bScan, uint dwFlags, UIntPtr dwExtraInfo);
    public static void TrazerFrente(IntPtr hWnd) {
        ShowWindow(hWnd, 9);
        keybd_event(0x12, 0, 0, UIntPtr.Zero);
        keybd_event(0x12, 0, 2, UIntPtr.Zero);
        IntPtr frente = GetForegroundWindow();
        uint threadFrente = GetWindowThreadProcessId(frente, IntPtr.Zero);
        uint threadAtual = GetCurrentThreadId();
        if (threadFrente != threadAtual) {
            AttachThreadInput(threadFrente, threadAtual, true);
            SetForegroundWindow(hWnd);
            AttachThreadInput(threadFrente, threadAtual, false);
        } else {
            SetForegroundWindow(hWnd);
        }
    }
    public static string TituloFrente() {
        IntPtr h = GetForegroundWindow();
        StringBuilder sb = new StringBuilder(512);
        GetWindowText(h, sb, sb.Capacity);
        return sb.ToString();
    }
}
"@

function Get-PainelWhatsApp($janela) {
    if (-not $janela) { return '' }
    try {
    $cond = New-Object System.Windows.Automation.PropertyCondition(
        [System.Windows.Automation.AutomationElement]::ControlTypeProperty,
        [System.Windows.Automation.ControlType]::Pane
    )
    $paineis = $janela.FindAll([System.Windows.Automation.TreeScope]::Descendants, $cond)
    foreach ($painel in $paineis) {
        $nome = $painel.Current.Name
        if ($nome -like 'web.whatsapp.com*') { return $nome }
    }
    return ''
    } catch {
        return ''
    }
}

function Get-JanelasWhatsApp {
    $lista = @()
    $root = [System.Windows.Automation.AutomationElement]::RootElement
    $condJanela = New-Object System.Windows.Automation.PropertyCondition(
        [System.Windows.Automation.AutomationElement]::ControlTypeProperty,
        [System.Windows.Automation.ControlType]::Window
    )
    $janelas = $root.FindAll([System.Windows.Automation.TreeScope]::Children, $condJanela)
    foreach ($janela in $janelas) {
        $nome = ''
        try { $nome = $janela.Current.Name } catch { continue }
        if ($nome -notlike '*WhatsApp*') { continue }
        $retangulo = $janela.Current.BoundingRectangle
        if ($retangulo.Width -lt 180 -or $retangulo.Height -lt 180) { continue }
        $painel = Get-PainelWhatsApp $janela
        if ($painel -and $painel -notlike 'web.whatsapp.com*') { continue }
        $lista += $janela
    }
    return $lista
}

function Get-JanelaWhatsApp {
    $preferida = $null
    foreach ($janela in (Get-JanelasWhatsApp)) {
        if (Get-ElementoPorNome $janela @('Usar nesta janela')) { continue }
        $caixa = Get-CaixaMensagem $janela
        if ($caixa) { return $janela }
        if (-not $preferida) { $preferida = $janela }
    }
    if ($preferida) { return $preferida }
    foreach ($janela in (Get-JanelasWhatsApp)) {
        return $janela
    }
    return $null
}

function Test-TelaLogin($janela) {
    if (-not $janela) { return $false }
    foreach ($rotulo in @('Usar o WhatsApp no seu computador', 'Etapas para acessar', 'Entrar com o número de telefone')) {
        $nome = New-Object System.Windows.Automation.PropertyCondition(
            [System.Windows.Automation.AutomationElement]::NameProperty,
            $rotulo
        )
        $el = $janela.FindFirst([System.Windows.Automation.TreeScope]::Descendants, $nome)
        if ($el) { return $true }
    }
    return $false
}

function Test-PainelConversa([string]$painel) {
    return [bool]($painel -and $painel -like 'web.whatsapp.com:*' -and $painel -notlike '*: WhatsApp' -and $painel -notlike '*: WhatsApp Web')
}

function Get-CaixaMensagem($janela) {
    if (-not $janela) { return $null }
    $cond = New-Object System.Windows.Automation.PropertyCondition(
        [System.Windows.Automation.AutomationElement]::ControlTypeProperty,
        [System.Windows.Automation.ControlType]::Edit
    )
    $edits = $janela.FindAll([System.Windows.Automation.TreeScope]::Descendants, $cond)
    foreach ($edit in $edits) {
        $nome = ''
        try { $nome = $edit.Current.Name } catch { continue }
        if ($nome -like 'Digite uma mensagem*' -or $nome -like 'Type a message*') { return $edit }
    }
    return $null
}

function Test-CaixaMensagem($janela) {
    return [bool](Get-CaixaMensagem $janela)
}

function Confirmar-AbrirConversa($janela) {
    if (-not $janela) { return }
    foreach ($rotulo in @('Conversar no WhatsApp', 'Continuar para a conversa', 'Continue to chat')) {
        $nome = New-Object System.Windows.Automation.PropertyCondition(
            [System.Windows.Automation.AutomationElement]::NameProperty,
            $rotulo
        )
        $el = $janela.FindFirst([System.Windows.Automation.TreeScope]::Descendants, $nome)
        if (-not $el) { continue }
        try {
            $el.GetCurrentPattern([System.Windows.Automation.InvokePattern]::Pattern).Invoke()
            Start-Sleep -Milliseconds 500
        } catch {}
        return
    }
}

function Fechar-AvisoMicrofone($janela) {
    if (-not $janela) { return }
    $nome = New-Object System.Windows.Automation.PropertyCondition(
        [System.Windows.Automation.AutomationElement]::NameProperty,
        'web.whatsapp.com quer Usar os microfones'
    )
    $dialogo = $janela.FindFirst([System.Windows.Automation.TreeScope]::Descendants, $nome)
    if (-not $dialogo) { return }
    $botao = New-Object System.Windows.Automation.AndCondition(
        (New-Object System.Windows.Automation.PropertyCondition(
            [System.Windows.Automation.AutomationElement]::ControlTypeProperty,
            [System.Windows.Automation.ControlType]::Button
        )),
        (New-Object System.Windows.Automation.PropertyCondition(
            [System.Windows.Automation.AutomationElement]::NameProperty,
            'Fechar'
        ))
    )
    $fechar = $dialogo.FindFirst([System.Windows.Automation.TreeScope]::Descendants, $botao)
    if ($fechar) {
        $fechar.GetCurrentPattern([System.Windows.Automation.InvokePattern]::Pattern).Invoke()
        Start-Sleep -Milliseconds 400
    }
}

function Ativar-WhatsApp {
    $janela = Get-JanelaWhatsApp
    if (-not $janela) { Fail 'Não foi possível abrir o WhatsApp Web.' }
    $hwnd = [IntPtr]$janela.Current.NativeWindowHandle
    [WhatsAppWin32]::TrazerFrente($hwnd)
    Start-Sleep -Milliseconds 350
    $titulo = [WhatsAppWin32]::TituloFrente()
    if ($titulo -notlike '*WhatsApp*') { Fail 'Não foi possível abrir o WhatsApp Web.' }
    return (Get-JanelaWhatsApp)
}

function Enviar-Teclas([string]$teclas) {
    $janela = Ativar-WhatsApp
    Start-Sleep -Milliseconds 150
    [System.Windows.Forms.SendKeys]::SendWait($teclas)
    return $janela
}

function Definir-AreaTransferenciaTexto([string]$texto) {
    [System.Windows.Forms.Clipboard]::SetText($texto)
}

function Definir-AreaTransferenciaImagem([string]$caminho) {
    $absoluto = (Resolve-Path -LiteralPath $caminho).Path
    $lista = New-Object System.Collections.Specialized.StringCollection
    [void]$lista.Add($absoluto)
    $dados = New-Object System.Windows.Forms.DataObject
    $dados.SetFileDropList($lista)
    $origem = [System.Drawing.Image]::FromFile($absoluto)
    $bitmap = New-Object System.Drawing.Bitmap $origem
    $origem.Dispose()
    $png = New-Object System.IO.MemoryStream
    $bitmap.Save($png, [System.Drawing.Imaging.ImageFormat]::Png)
    $png.Position = 0
    $dados.SetData([System.Windows.Forms.DataFormats]::Bitmap, $true, $bitmap)
    $dados.SetData('PNG', $false, $png)
    [System.Windows.Forms.Clipboard]::SetDataObject($dados, $true)
    Start-Sleep -Milliseconds 200
    $bitmap.Dispose()
    $png.Dispose()
}

function Ir-ParaConversa($janela, [string]$url) {
    $barra = Get-ElementoPorNome $janela @('Barra de endereço e de pesquisa')
    if (-not $barra) { return $false }
    try {
        $valor = $barra.GetCurrentPattern([System.Windows.Automation.ValuePattern]::Pattern)
    } catch {
        return $false
    }
    $atual = ''
    try { $atual = [string]$valor.Current.Value } catch { $atual = '' }
    $telefone = $script:Telefone
    if ($atual -match [regex]::Escape($telefone)) { return $true }
    $valor.SetValue($url)
    Start-Sleep -Milliseconds 200
    if (-not (Focar-Elemento $barra)) { return $false }
    Start-Sleep -Milliseconds 150
    Enviar-Teclas '{ENTER}' | Out-Null
    return $true
}

function Get-ElementoPorNome($janela, [string[]]$rotulos) {
    if (-not $janela) { return $null }
    foreach ($rotulo in $rotulos) {
        $nome = New-Object System.Windows.Automation.PropertyCondition(
            [System.Windows.Automation.AutomationElement]::NameProperty,
            $rotulo
        )
        $el = $janela.FindFirst([System.Windows.Automation.TreeScope]::Descendants, $nome)
        if ($el) { return $el }
    }
    return $null
}

function Focar-Elemento($elemento) {
    if (-not $elemento) { return $false }
    $retangulo = $elemento.Current.BoundingRectangle
    if ($retangulo.Width -lt 2 -or $retangulo.Height -lt 2) { return $false }
    $x = [int]($retangulo.X + ($retangulo.Width / 2))
    $y = [int]($retangulo.Y + ($retangulo.Height / 2))
    [WhatsAppWin32]::SetCursorPos($x, $y) | Out-Null
    Start-Sleep -Milliseconds 120
    [WhatsAppWin32]::mouse_event(0x0002, 0, 0, 0, 0)
    [WhatsAppWin32]::mouse_event(0x0004, 0, 0, 0, 0)
    return $true
}

function Get-Navegador {
    $candidatos = @(
        "$env:ProgramFiles\Google\Chrome\Application\chrome.exe",
        "${env:ProgramFiles(x86)}\Google\Chrome\Application\chrome.exe",
        "$env:LOCALAPPDATA\Google\Chrome\Application\chrome.exe",
        "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe",
        "${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe"
    )
    foreach ($caminho in $candidatos) {
        if ($caminho -and (Test-Path -LiteralPath $caminho)) { return $caminho }
    }
    return ''
}

function Abrir-Url([string]$destino) {
    Definir-AreaTransferenciaTexto $destino
    Enviar-Teclas '^l' | Out-Null
    Start-Sleep -Milliseconds 200
    Enviar-Teclas '^a' | Out-Null
    Start-Sleep -Milliseconds 80
    Enviar-Teclas '^v' | Out-Null
    Start-Sleep -Milliseconds 150
    Enviar-Teclas '{ENTER}' | Out-Null
}

function Ler-UrlWhatsApp {
    Enviar-Teclas '^l' | Out-Null
    Start-Sleep -Milliseconds 250
    Enviar-Teclas '^a' | Out-Null
    Start-Sleep -Milliseconds 80
    Enviar-Teclas '^c' | Out-Null
    Start-Sleep -Milliseconds 200
    $lida = ''
    try { $lida = [System.Windows.Forms.Clipboard]::GetText() } catch { $lida = '' }
    Enviar-Teclas '{ESC}' | Out-Null
    return $lida
}

function Clicar-Ponto([double]$largura, [int]$alturaBase) {
    $janela = Ativar-WhatsApp
    $retangulo = $janela.Current.BoundingRectangle
    $x = [int]($retangulo.X + ($retangulo.Width * $largura))
    $y = [int]($retangulo.Y + $retangulo.Height - $alturaBase)
    [WhatsAppWin32]::SetCursorPos($x, $y) | Out-Null
    Start-Sleep -Milliseconds 120
    [WhatsAppWin32]::mouse_event(0x0002, 0, 0, 0, 0)
    [WhatsAppWin32]::mouse_event(0x0004, 0, 0, 0, 0)
}

function Esperar-Janela([int]$segundos) {
    $limite = (Get-Date).AddSeconds($segundos)
    do {
        $janela = Get-JanelaWhatsApp
        if ($janela) { return $janela }
        Start-Sleep -Milliseconds 500
    } while ((Get-Date) -lt $limite)
    return $null
}

function Esperar-Conversa([int]$segundos) {
    $limite = (Get-Date).AddSeconds($segundos)
    $repetido = ''
    do {
        Start-Sleep -Milliseconds 800
        $painel = Get-PainelWhatsApp (Get-JanelaWhatsApp)
        if ((Test-PainelConversa $painel) -and $painel -eq $repetido) { return $painel }
        $repetido = $(if (Test-PainelConversa $painel) { $painel } else { '' })
    } while ((Get-Date) -lt $limite)
    return ''
}

function Ajustar-Legenda([string]$legenda) {
    Enviar-Teclas '^a' | Out-Null
    Start-Sleep -Milliseconds 80
    Enviar-Teclas '^c' | Out-Null
    Start-Sleep -Milliseconds 180
    $atual = ''
    try { $atual = [System.Windows.Forms.Clipboard]::GetText() } catch { $atual = '' }
    if ($atual.Trim() -eq $legenda.Trim()) { return }
    if ($atual.Length -gt 1500) {
        Clicar-Ponto 0.45 90
        Start-Sleep -Milliseconds 250
        Enviar-Teclas '^a' | Out-Null
        Start-Sleep -Milliseconds 80
    }
    Definir-AreaTransferenciaTexto $legenda
    Start-Sleep -Milliseconds 150
    Enviar-Teclas '^v' | Out-Null
}

$urlChat = 'https://web.whatsapp.com/send?phone=' + $script:Telefone
$janelaExistente = Esperar-Janela 8
if (-not $janelaExistente) { Fail 'Abra o WhatsApp uma vez na caixa ao lado da imagem e tente enviar de novo.' }

$usarAqui = Get-ElementoPorNome $janelaExistente @('Usar nesta janela')
if ($usarAqui) {
    try { $usarAqui.GetCurrentPattern([System.Windows.Automation.InvokePattern]::Pattern).Invoke() } catch {}
    Start-Sleep -Seconds 2
    $janelaExistente = Get-JanelaWhatsApp
}

Ativar-WhatsApp | Out-Null
Fechar-AvisoMicrofone (Get-JanelaWhatsApp)
if (-not (Ir-ParaConversa (Get-JanelaWhatsApp) $urlChat)) {
    Abrir-Url $urlChat
}

if (Test-TelaLogin (Get-JanelaWhatsApp)) {
    Fail 'Conecte o WhatsApp Web neste computador e tente de novo.'
}

$limiteConversa = (Get-Date).AddSeconds(25)
$conversaAberta = $false
do {
    $janelaAtual = Get-JanelaWhatsApp
    Confirmar-AbrirConversa $janelaAtual
    $usarAqui = Get-ElementoPorNome $janelaAtual @('Usar nesta janela')
    if ($usarAqui) {
        try { $usarAqui.GetCurrentPattern([System.Windows.Automation.InvokePattern]::Pattern).Invoke() } catch {}
    }
    if (Test-CaixaMensagem $janelaAtual) {
        $conversaAberta = $true
        break
    }
    if (Test-TelaLogin $janelaAtual) {
        Fail 'Conecte o WhatsApp Web neste computador e tente de novo.'
    }
    Start-Sleep -Milliseconds 800
} while ((Get-Date) -lt $limiteConversa)

if (-not $conversaAberta) {
    Fail 'A conversa desse número não abriu no WhatsApp. Deixe o WhatsApp Web conectado neste computador.'
}

$caixa = Get-CaixaMensagem (Get-JanelaWhatsApp)
if (-not (Focar-Elemento $caixa)) {
    Clicar-Ponto 0.55 55
}
Start-Sleep -Milliseconds 400
function Test-PreviaImagem($janela) {
    return [bool](Get-ElementoPorNome $janela @('Adicione uma legenda', 'Adicionar uma legenda', 'Add a caption'))
}

function Colar-ImagemNaConversa {
    $caixaAtual = Get-CaixaMensagem (Get-JanelaWhatsApp)
    if (-not (Focar-Elemento $caixaAtual)) {
        Clicar-Ponto 0.72 78
    }
    Start-Sleep -Milliseconds 250
    Definir-AreaTransferenciaImagem $caminhoImagem
    Start-Sleep -Milliseconds 250
    Enviar-Teclas '^v' | Out-Null
}

Colar-ImagemNaConversa
$limiteImagem = (Get-Date).AddSeconds(8)
$previa = $false
do {
    Start-Sleep -Milliseconds 400
    if (Test-PreviaImagem (Get-JanelaWhatsApp)) {
        $previa = $true
        break
    }
} while ((Get-Date) -lt $limiteImagem)

if (-not $previa) {
    Colar-ImagemNaConversa
    Start-Sleep -Seconds 2
    $previa = Test-PreviaImagem (Get-JanelaWhatsApp)
}
if (-not $previa) {
    Fail 'A imagem não foi anexada na conversa. Deixe o WhatsApp Web aberto na conversa e tente de novo.'
}

$legendaEl = Get-ElementoPorNome (Get-JanelaWhatsApp) @('Adicione uma legenda', 'Adicionar uma legenda', 'Add a caption')
if ($legendaEl) {
    Focar-Elemento $legendaEl | Out-Null
    Start-Sleep -Milliseconds 200
}
Definir-AreaTransferenciaTexto $script:Legenda
Start-Sleep -Milliseconds 150
Enviar-Teclas '^a' | Out-Null
Start-Sleep -Milliseconds 80
Enviar-Teclas '^v' | Out-Null
Start-Sleep -Milliseconds 400
Enviar-Teclas '{ENTER}' | Out-Null
Start-Sleep -Milliseconds 800
Gravar-Resultado $true 'Envio realizado com sucesso!'
Write-Output 'OK'
exit 0
