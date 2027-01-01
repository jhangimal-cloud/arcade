#!/usr/bin/env bash
#
# Deploy de Arcade. Un solo script para los dos ambientes.
#
#   deploy.sh dev    -> /var/www/arcade-dev   rama main
#   deploy.sh prod   -> /var/www/arcade-prod  rama main
#
# Nunca ejecuta seeders. Si algo falla después de traer el código --las
# dependencias, las migraciones, las cachés, los permisos o la verificación
# final--, vuelve solo al commit anterior. Requiere root: ajusta propietarios de
# storage y bootstrap/cache.
#
# Reinicia el worker de colas del ambiente: sin eso la cola sigue ejecutando el
# código anterior y los trabajos nuevos fallan en silencio.
#
# Códigos de salida: 0 todo bien | 1 abortado o revertido | 2 desplegado pero el
# worker de colas no se reinició.
#
# Gancho de prueba: DEPLOY_SIMULAR_FALLO=1 fuerza el fallo de la verificación
# para poder ejercitar la reversa sin tumbar el sitio.
#
set -Eeuo pipefail

AMBIENTE="${1:-}"
case "$AMBIENTE" in
    dev)
        RUTA=/var/www/arcade-dev
        RAMA=main
        DOMINIO=arcade.invenza.app
        USUARIO=arcade-dev                    # usuario propio del pool de FPM de dev
        COMPOSER_FLAGS=(--optimize-autoloader)   # dev conserva sus dependencias de desarrollo
        ;;
    prod)
        # Todavía no existe un ambiente de producción de Arcade. Cuando se cree,
        # ajustar dominio y usuario aquí y crear su pool de FPM.
        RUTA=/var/www/arcade-prod
        RAMA=main
        DOMINIO=arcade.invenza.app
        USUARIO=arcade-prod                   # usuario propio del pool de FPM de producción
        COMPOSER_FLAGS=(--no-dev --optimize-autoloader)
        ;;
    *)
        echo "Uso: $0 dev|prod" >&2
        exit 64
        ;;
esac

RESPALDOS="/var/backups/arcade-${AMBIENTE}"
LOG_DIR=/var/log/arcade
LOG="${LOG_DIR}/deploy.log"
INICIO="$(date '+%Y-%m-%d %H:%M:%S')"
COMMIT_PREVIO=""
COMMIT_NUEVO=""
DUMP=""

mkdir -p "$RESPALDOS" "$LOG_DIR"
chmod 700 "$RESPALDOS"

paso() { echo "  -> $*"; }

registrar() {
    printf '%s | %-4s | previo=%-10s | nuevo=%-10s | %s\n' \
        "$INICIO" "$AMBIENTE" "${COMMIT_PREVIO:-?}" "${COMMIT_NUEVO:-?}" "$1" >> "$LOG"
    chmod 640 "$LOG" 2>/dev/null || true
}

fallar() {
    echo "DEPLOY ABORTADO: $1" >&2
    registrar "ABORTADO: $1"
    exit 1
}

# Reinicia el worker de colas del ambiente.
#
# Es obligatorio, no cosmético: el worker es un proceso de larga vida que cargó
# las clases al arrancar. Tras un deploy sigue ejecutando el código viejo, así
# que un job nuevo --o uno que cambió de forma-- falla al deserializarse. El
# síntoma es de los peores: la web responde que el correo salió, el trabajo
# revienta en segundo plano y nadie se entera hasta que el cliente reclama.
# Ya pasó dos veces: con la notificación de Mailgun y con la de WhatsApp.
#
# systemctl manda SIGTERM y Laravel lo atiende con gracia: termina el trabajo
# que tenga entre manos y sale. systemd lo levanta de nuevo por Restart=always.
reiniciar_worker() {
    local unidad="arcade-${AMBIENTE}-queue"

    if ! systemctl list-unit-files "${unidad}.service" >/dev/null 2>&1 \
        || ! systemctl cat "$unidad" >/dev/null 2>&1; then
        paso "no hay unidad $unidad; no se reinicia ningún worker"
        return 0
    fi

    paso "reiniciando $unidad"
    if ! systemctl restart "$unidad" 2>/dev/null; then
        echo "!! AVISO: no se pudo reiniciar $unidad. El código está desplegado," >&2
        echo "!! pero la cola sigue con el anterior: los correos en cola fallarán." >&2
        echo "!! Revísalo con: systemctl status $unidad" >&2
        return 1
    fi

    # Que haya vuelto de verdad. Un worker que no levanta deja los correos
    # encolados sin que el sitio dé ninguna señal de error.
    sleep 2
    if [ "$(systemctl is-active "$unidad")" != "active" ]; then
        echo "!! AVISO: $unidad no volvió a arrancar tras el reinicio." >&2
        echo "!! Revísalo con: journalctl -u $unidad -n 50" >&2
        return 1
    fi

    return 0
}

# Pregunta al sitio desde la propia máquina y devuelve el código HTTP. Por HTTPS
# si ya tiene certificado; por HTTP mientras no lo tenga (el dominio nuevo espera
# su DNS y su certbot). Si no contesta devuelve 000: curl ya lo escribe así, de
# modo que no hay que añadirlo (añadiéndolo salía 000000 en el registro).
verificar_sitio() {
    local codigo
    if [ -d "/etc/letsencrypt/live/${DOMINIO}" ]; then
        codigo="$(curl -s -o /dev/null -w '%{http_code}' -m 20 -k \
            --resolve "${DOMINIO}:443:127.0.0.1" "https://${DOMINIO}/")" || true
    else
        codigo="$(curl -s -o /dev/null -w '%{http_code}' -m 20 \
            --resolve "${DOMINIO}:80:127.0.0.1" "http://${DOMINIO}/")" || true
    fi
    echo "${codigo:-000}"
}

# Lee un valor del .env sin exponerlo en la salida ni en la lista de procesos.
env_val() {
    grep -E "^$1=" "$RUTA/.env" | head -1 | cut -d= -f2- \
        | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"
}

# Los recorridos de storage pueden tropezar con un archivo que el sitio borró a
# mitad de camino (una sesión, una vista compilada). Eso no es un fallo del
# deploy: se repite una vez, y sólo cuenta si vuelve a fallar.
dos_veces() { "$@" 2>/dev/null || "$@"; }

# Propietarios y permisos. Va en una función para poder revertir si falla: como
# se llama con "|| revertir", aquí dentro set -e no actúa y cada orden que
# importa lleva su "|| return 1".
#
# Todo lo anterior corre como root y deja archivos de root que php-fpm (que corre
# como $USUARIO) no puede escribir; config.php además queda en 644 con los
# secretos legibles. Cada ambiente tiene su propio usuario, así que un sitio no
# puede leer los secretos del otro.
ajustar_permisos() {
    dos_veces chown -R "$USUARIO:$USUARIO" storage bootstrap/cache          || return 1
    dos_veces find storage bootstrap/cache -type d -exec chmod 770 {} +     || return 1
    dos_veces find storage bootstrap/cache -type f -exec chmod 660 {} +     || return 1
    # Lo que nginx sirve como estático debe seguir siendo legible por www-data.
    if [ -d storage/app/public ]; then
        chmod 755 storage storage/app storage/app/public                    || return 1
        find storage/app/public -type d -exec chmod 755 {} + 2>/dev/null || true
        find storage/app/public -type f -exec chmod 644 {} + 2>/dev/null || true
    fi
    chmod 600 bootstrap/cache/config.php                                    || return 1
    chown "$USUARIO:$USUARIO" bootstrap/cache/config.php                    || return 1
    chmod 600 .env                                                          || return 1
    chown "$USUARIO:$USUARIO" .env                                          || return 1
    # deploy/ se queda de root: cron lo ejecuta como root, así que el usuario del
    # sitio no debe poder modificar lo que se ejecutará con privilegios.
    chown -R root:root deploy 2>/dev/null || true
    chmod 700 deploy/*.sh 2>/dev/null || true
}

# Vuelve al commit anterior y termina. La llama cualquier paso posterior al pull
# que falle, no sólo la verificación final. Antes, si fallaban composer, las
# migraciones, las cachés o los permisos, el script salía sin más y el sitio se
# quedaba sirviendo el código nuevo con las dependencias, la base o las cachés
# del anterior: a medio instalar y sin que nada lo devolviera.
#   $1 = qué falló, para el registro: el código HTTP o el nombre del paso
#   $2 = lo mismo en una frase, para la salida
revertir() {
    local que="$1" motivo="$2" orden tras

    echo "!! $motivo. Revirtiendo a $COMMIT_PREVIO" >&2
    if ! git reset --hard "$COMMIT_PREVIO" >/dev/null 2>&1; then
        # Sin el código de antes no tiene sentido rehacer lo demás, y decir
        # "revertido" sería mentir. Queda dicho tal cual, para quien lo revise.
        echo "!! No se pudo volver a $COMMIT_PREVIO: el sitio queda en $COMMIT_NUEVO a medio desplegar." >&2
        echo "!! Hay que revisarlo a mano. Respaldo de la base: $DUMP" >&2
        registrar "FALLO ($que) -> NO se pudo revertir: queda en $COMMIT_NUEVO a medio desplegar"
        exit 1
    fi
    # vendor/ no lo toca git: si el commit que se revierte cambiaba composer.lock,
    # el código viejo se quedaría con las dependencias nuevas. Sin esto la reversa
    # deja el sitio en un estado que no es ni el de antes ni el de después.
    COMPOSER_ALLOW_SUPERUSER=1 composer install "${COMPOSER_FLAGS[@]}" \
        --no-interaction --no-progress --quiet >/dev/null 2>&1 || true
    for orden in config:clear route:clear view:clear config:cache route:cache view:cache; do
        php artisan "$orden" >/dev/null 2>&1 || true
    done
    chown -R "$USUARIO:$USUARIO" storage bootstrap/cache 2>/dev/null || true
    chmod 600 bootstrap/cache/config.php 2>/dev/null || true
    chown "$USUARIO:$USUARIO" bootstrap/cache/config.php 2>/dev/null || true
    chown -R root:root deploy 2>/dev/null || true
    # El worker también volvió atrás: si no, se queda con el código que falló.
    reiniciar_worker || true

    tras="$(verificar_sitio)"

    echo "!! Reversa aplicada. El sitio responde ahora: $tras" >&2
    echo "!! ATENCIÓN: se revirtió el CÓDIGO, no la base de datos." >&2
    echo "!! Si la migración alteró datos, restaura a mano: $DUMP" >&2
    registrar "FALLO ($que) -> revertido a $COMMIT_PREVIO (sitio: $tras)"
    exit 1
}

cd "$RUTA"

echo "== Deploy de Arcade [$AMBIENTE] =="

# --- (a) el working tree debe estar limpio -----------------------------------
paso "verificando working tree"
if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    fallar "hay cambios sin confirmar en $RUTA; no se toca nada"
fi
if [ "$(git rev-parse --abbrev-ref HEAD)" != "$RAMA" ]; then
    fallar "la rama activa no es $RAMA"
fi

# --- (b) commit actual, para poder revertir ----------------------------------
COMMIT_PREVIO="$(git rev-parse --short HEAD)"
paso "commit actual: $COMMIT_PREVIO"

# --- (c) respaldo de la base de datos ----------------------------------------
paso "respaldando la base de datos"
CNF="$(mktemp)"; chmod 600 "$CNF"
trap 'rm -f "$CNF"' EXIT
{
    echo "[client]"
    echo "user=$(env_val DB_USERNAME)"
    echo "password=$(env_val DB_PASSWORD)"
    echo "host=$(env_val DB_HOST)"
} > "$CNF"
DUMP="${RESPALDOS}/db-${AMBIENTE}-$(date +%Y%m%d-%H%M%S).sql"
mysqldump --defaults-extra-file="$CNF" --no-tablespaces --single-transaction \
    --routines --events "$(env_val DB_DATABASE)" > "$DUMP" 2>/dev/null \
    || fallar "no se pudo respaldar la base de datos"
chmod 600 "$DUMP"
rm -f "$CNF"; trap - EXIT
paso "respaldo: $(basename "$DUMP") ($(du -h "$DUMP" | cut -f1))"

# --- (d) traer el código ------------------------------------------------------
paso "git pull --ff-only origin $RAMA"
git pull --ff-only origin "$RAMA" >/dev/null 2>&1 \
    || fallar "el pull no pudo ser fast-forward"
COMMIT_NUEVO="$(git rev-parse --short HEAD)"
paso "commit nuevo: $COMMIT_NUEVO"

# --- (e) dependencias ---------------------------------------------------------
# Desde aquí el código ya es el nuevo: lo que falle no aborta, revierte.
paso "composer install ${COMPOSER_FLAGS[*]}"
COMPOSER_ALLOW_SUPERUSER=1 composer install "${COMPOSER_FLAGS[@]}" \
    --no-interaction --no-progress --quiet \
    || revertir "composer" "composer install falló"

# --- (f) migraciones (NUNCA seeders) -----------------------------------------
paso "php artisan migrate --force"
php artisan migrate --force --no-interaction >/dev/null \
    || revertir "migraciones" "Las migraciones fallaron"

# --- (g) cachés ---------------------------------------------------------------
paso "regenerando cachés"
for ORDEN in config:clear route:clear view:clear config:cache route:cache view:cache; do
    php artisan "$ORDEN" >/dev/null \
        || revertir "cachés" "php artisan $ORDEN falló"
done

# --- (h) propietarios y permisos ---------------------------------------------
paso "ajustando propietarios y permisos para $USUARIO"
ajustar_permisos \
    || revertir "permisos" "No se pudieron ajustar propietarios y permisos"

# --- (i) worker de colas ------------------------------------------------------
# Va después de los permisos y antes de verificar: cuando el sitio conteste, la
# cola ya está corriendo el mismo código que la web.
#
# Un fallo aquí NO revierte el deploy. El código está bien y la web funciona; lo
# que falla es un servicio que systemd va a seguir reintentando por su cuenta.
# Tumbar un deploy sano por eso sería peor. Queda el aviso y queda en el log.
WORKER_OK=1
reiniciar_worker || WORKER_OK=0

# --- (j) verificación ---------------------------------------------------------
paso "verificando que el sitio responde"
if [ "${DEPLOY_SIMULAR_FALLO:-0}" = "1" ]; then
    CODIGO="000"
    paso "DEPLOY_SIMULAR_FALLO=1: se fuerza el fallo de la verificación"
else
    CODIGO="$(verificar_sitio)"
fi
paso "respuesta: $CODIGO"

if [ "$CODIGO" = "200" ] || [ "$CODIGO" = "301" ] || [ "$CODIGO" = "302" ]; then
    if [ "$WORKER_OK" = "1" ]; then
        registrar "OK ($CODIGO)"
        echo "== Deploy completado: $COMMIT_PREVIO -> $COMMIT_NUEVO =="
        exit 0
    fi

    registrar "OK ($CODIGO) pero el worker de colas NO se reinició"
    echo "== Deploy completado: $COMMIT_PREVIO -> $COMMIT_NUEVO ==" >&2
    echo "!! con el worker de colas sin reiniciar: revísalo antes de dar por buena la cola." >&2
    exit 2
fi

# --- (k) reversa --------------------------------------------------------------
revertir "$CODIGO" "El sitio respondió $CODIGO"
