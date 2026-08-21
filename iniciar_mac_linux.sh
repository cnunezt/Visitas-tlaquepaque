#!/usr/bin/env sh
cd "$(dirname "$0")" || exit 1
if ! command -v php >/dev/null 2>&1; then
  echo "No se encontró PHP. Instala PHP 8.1 o superior y vuelve a ejecutar este archivo."
  exit 1
fi
echo "Abre http://127.0.0.1:8000 en tu navegador."
php -S 127.0.0.1:8000 router.php
