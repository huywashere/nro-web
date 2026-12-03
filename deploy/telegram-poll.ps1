$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

$configPath = 'C:\xampp\apache\conf\extra\nro-env.conf'
$stateDir = 'C:\xampp\nro-web\state'
$offsetPath = Join-Path $stateDir 'telegram-offset.txt'
$config = Get-Content -LiteralPath $configPath -Raw
function Get-ConfigValue([string]$name) {
    $match = [regex]::Match($config, ('(?m)^\s*SetEnv\s+' + $name + '\s+"?([^"\r\n]+)'))
    if ($match.Success) { return $match.Groups[1].Value.Trim() }
    return ''
}

$token = Get-ConfigValue 'TELEGRAM_BOT_TOKEN'
$secret = Get-ConfigValue 'TELEGRAM_WEBHOOK_SECRET'
if (!$token -or !$secret) { throw 'Telegram bot config incomplete' }
if (!(Test-Path -LiteralPath $stateDir)) { New-Item -ItemType Directory -Path $stateDir | Out-Null }
$offset = 0L
if (Test-Path -LiteralPath $offsetPath) {
    $saved = (Get-Content -LiteralPath $offsetPath -Raw).Trim()
    if ($saved -match '^\d+$') { $offset = [long]$saved }
}

$apiUrl = 'https://api.telegram.org/bot' + $token + '/getUpdates?timeout=0&limit=100&offset=' + $offset
$updates = Invoke-RestMethod -Uri $apiUrl -TimeoutSec 20
if (!$updates.ok) { throw 'Telegram getUpdates failed' }
foreach ($update in @($updates.result)) {
    $body = ConvertTo-Json -InputObject $update -Depth 20 -Compress
    $response = Invoke-WebRequest -Uri 'http://127.0.0.1/telegram-bot.php' -Method Post `
        -Headers @{'X-Telegram-Bot-Api-Secret-Token'=$secret; Host='nro2.online'} `
        -ContentType 'application/json' -Body $body -UseBasicParsing -TimeoutSec 15
    if ([int]$response.StatusCode -ne 204) { throw 'Local Telegram handler failed' }
    $offset = [long]$update.update_id + 1L
    $tempPath = $offsetPath + '.tmp'
    Set-Content -LiteralPath $tempPath -Value $offset -Encoding Ascii
    Move-Item -LiteralPath $tempPath -Destination $offsetPath -Force
}
