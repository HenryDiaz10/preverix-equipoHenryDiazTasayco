# Inicia n8n local con acceso a GEMINI_API_KEY desde .env (sin imprimir credenciales).
$ErrorActionPreference = 'Stop'
$repoPath = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $repoPath '.env'
if (Test-Path -LiteralPath $envFile) {
    foreach ($line in Get-Content -LiteralPath $envFile) {
        $trimmed = $line.Trim()
        if ($trimmed -and -not $trimmed.StartsWith('#') -and $trimmed.Contains('=')) {
            $parts = $trimmed.Split('=', 2)
            $key = $parts[0].Trim()
            $val = $parts[1].Trim().Trim('"').Trim("'")
            if ($key -eq 'GEMINI_API_KEY' -or $key -eq 'GEMINI_MODEL') {
                [System.Environment]::SetEnvironmentVariable($key, $val, 'Process')
            }
        }
    }
}
$env:N8N_BLOCK_ENV_ACCESS_IN_NODE = 'false'
$env:N8N_HOST = '127.0.0.1'
$env:N8N_PORT = '5678'
$env:GENERIC_TIMEZONE = 'America/Lima'

$cached = Get-ChildItem "$env:LOCALAPPDATA\npm-cache\_npx\*\node_modules\.bin\n8n.cmd" -ErrorAction SilentlyContinue | Select-Object -First 1
Write-Host 'Iniciando n8n local en http://127.0.0.1:5678/ (sin exponer claves)...'
if ($cached) {
    & $cached.FullName start
} else {
    npx --yes n8n start
}
