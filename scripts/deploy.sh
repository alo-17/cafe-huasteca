#!/usr/bin/env bash
# Despliegue por SSH + rsync a un hosting con Apache/PHP/MySQL (lo invoca GitHub Actions).
# Variables: HOST, USER, KEY (llave privada SSH), DIR (carpeta pública en el servidor).
# El archivo config/config.local.php (credenciales) vive SOLO en el servidor y no se sobrescribe.
set -euo pipefail
: "${HOST:?}" "${USER:?}" "${KEY:?}" "${DIR:?}"
mkdir -p ~/.ssh && echo "$KEY" > ~/.ssh/deploy_key && chmod 600 ~/.ssh/deploy_key
ssh-keyscan -H "$HOST" >> ~/.ssh/known_hosts 2>/dev/null
SSH="ssh -i ~/.ssh/deploy_key"

# 1) Respaldo de la base de datos antes de publicar
$SSH "$USER@$HOST" "cd $DIR && php scripts/backup.php ~/respaldos" || echo "Aviso: no se pudo respaldar la base de datos (¿primer despliegue?)"

# 2) Sincroniza archivos (sin tocar configuración local, bitácoras ni archivos de desarrollo)
rsync -az --delete -e "$SSH" \
  --exclude ".git" --exclude ".github" --exclude ".env" --exclude "config/config.local.php" --exclude "logs/" \
  --exclude "tests/" --exclude "documentacion/" --exclude "docs/" --exclude "node_modules/" \
  ./ "$USER@$HOST:$DIR/"

# 3) Verificación
$SSH "$USER@$HOST" "cd $DIR && mkdir -p logs && php -l index.php"
echo "Despliegue completado"
