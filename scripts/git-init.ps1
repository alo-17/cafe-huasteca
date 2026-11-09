# Inicializa el repositorio con las ramas main y develop y una rama feature de ejemplo.
# Requiere Git (https://git-scm.com/download/win). Uso, desde la carpeta del proyecto:
#   powershell -ExecutionPolicy Bypass -File scripts\git-init.ps1 [-Remote https://github.com/USUARIO/cafe-huasteca.git]
param([string]$Remote = "")
$ErrorActionPreference = "Stop"
if (-not (Get-Command git -ErrorAction SilentlyContinue)) { Write-Error "Git no está instalado. Descárgalo de https://git-scm.com/download/win"; exit 1 }
if (Test-Path .git) { Write-Host "Ya existe un repositorio Git aquí."; exit 0 }
if (Test-Path config\config.local.php) { Write-Host "config.local.php existe y está en .gitignore: no se subirá." }

git init -b main
git add .
git commit -m "chore: versión inicial de Café Huasteca (PHP + MySQL, ITIL, SEO, CI/CD)"
git branch develop
git checkout -b feature/ejemplo-mejora develop
git checkout develop
Write-Host "`nRamas creadas:"; git branch

if ($Remote) {
  git remote add origin $Remote
  git push -u origin main
  git push -u origin develop
  Write-Host "Publicado en $Remote"
} else {
  Write-Host "`nPara publicar en GitHub: crea un repositorio vacío y ejecuta:"
  Write-Host "  git remote add origin https://github.com/USUARIO/cafe-huasteca.git"
  Write-Host "  git push -u origin main; git push -u origin develop"
}
