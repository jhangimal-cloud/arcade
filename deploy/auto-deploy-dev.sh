#!/usr/bin/env bash
#
# Vigila origin/main y lanza el deploy de DEV cuando la rama avanza.
# Pensado para cron. Sólo consulta el remoto (salida por 443), no expone nada.
#
# Vigila main y no desarrollo porque el flujo real es rama de trabajo ->
# pull request -> main. La rama desarrollo se quedó atrás y nadie la usa:
# apuntar aquí a main hace que DEV muestre lo aprobado en cuanto se mergea,
# que es justo lo que hay que revisar antes de publicar en producción.
#
# SOLO DEV. Producción no se despliega sola.
#
set -Eeuo pipefail

RUTA=/var/www/arcade-dev
RAMA=main
LOG=/var/log/arcade/auto-deploy-dev.log
LOCK=/var/run/arcade-auto-deploy-dev.lock

mkdir -p "$(dirname "$LOG")"

# Un solo deploy a la vez: si el anterior sigue corriendo, este ciclo se salta.
exec 9>"$LOCK"
flock -n 9 || exit 0

cd "$RUTA"

REMOTO="$(timeout 30 git ls-remote origin "refs/heads/${RAMA}" 2>/dev/null | cut -f1)"
[ -n "$REMOTO" ] || exit 0

LOCAL="$(git rev-parse HEAD)"
[ "$REMOTO" = "$LOCAL" ] && exit 0

echo "$(date '+%Y-%m-%d %H:%M:%S') | origin/${RAMA} avanzó a ${REMOTO:0:10}, desplegando" >> "$LOG"

# El código 2 no es un fallo del deploy: el sitio quedó actualizado y sirviendo,
# lo que no levantó es el worker de colas. Merece un mensaje propio para que no
# se confunda con una reversa al leer el registro.
set +e
"${RUTA}/deploy/deploy.sh" dev >> "$LOG" 2>&1
CODIGO=$?
set -e

case "$CODIGO" in
    0) echo "$(date '+%Y-%m-%d %H:%M:%S') | deploy OK" >> "$LOG" ;;
    2) echo "$(date '+%Y-%m-%d %H:%M:%S') | deploy OK pero el worker de colas NO se reinició" >> "$LOG" ;;
    *) echo "$(date '+%Y-%m-%d %H:%M:%S') | deploy FALLIDO, código $CODIGO (ver arriba)" >> "$LOG" ;;
esac

chmod 640 "$LOG" 2>/dev/null || true
