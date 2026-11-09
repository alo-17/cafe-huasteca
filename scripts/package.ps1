# Arma el paquete para subir al hosting (sin archivos de desarrollo ni credenciales).
# Uso:  powershell -ExecutionPolicy Bypass -File scripts\package.ps1
# Resultado: dist\cafe-huasteca-AAAA-MM-DD.zip
$ErrorActionPreference = "Stop"
$root = Split-Path $PSScriptRoot -Parent
Set-Location $root
$excluir = @('.git', '.github', 'tests', 'documentacion', 'docs', 'logs', 'respaldos', 'node_modules', 'observability', 'dist',
             '.env', '.env.example', 'config\config.local.php', 'docker-compose.yml', 'Dockerfile', '.dockerignore', '.pre-commit-config.yaml',
             'scripts\git-init.ps1', 'scripts\package.ps1', 'tools\check-seo.js')
$files = Get-ChildItem -Recurse -File -Force | Where-Object {
  $rel = $_.FullName.Substring($root.Length + 1)
  -not ($excluir | Where-Object { $rel -eq $_ -or $rel.StartsWith("$_\") })
}
$stage = Join-Path $env:TEMP ("cafe-pkg-" + [guid]::NewGuid())
foreach ($f in $files) {
  $dest = Join-Path $stage $f.FullName.Substring($root.Length + 1)
  New-Item -ItemType Directory -Force (Split-Path $dest) | Out-Null
  Copy-Item $f.FullName $dest
}
New-Item -ItemType Directory -Force (Join-Path $stage 'logs') | Out-Null
Set-Content -Path (Join-Path $stage 'logs\.htaccess') -Value 'Require all denied' -Encoding ascii
New-Item -ItemType Directory -Force dist | Out-Null
$zip = "dist\cafe-huasteca-$(Get-Date -Format yyyy-MM-dd).zip"
if (Test-Path $zip) { Remove-Item $zip }
Compress-Archive -Path (Join-Path $stage '*') -DestinationPath $zip
Remove-Item $stage -Recurse -Force
$kb = [math]::Round((Get-Item $zip).Length / 1KB)
Write-Host "Paquete listo: $zip ($kb KB, $($files.Count) archivos)"
Write-Host "Siguiente paso: documentacion\guia-despliegue.md"
