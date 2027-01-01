#!/usr/bin/env bash
#
# El freno del auto-deploy. No se ejecuta: lo carga con "source"
# auto-deploy-dev.sh.
#
# Sin freno, el cron repite en cada ciclo un commit que no pasa. Pasó aquí el
# 2 de diciembre de 2026: ocho ciclos seguidos, uno cada dos minutos, abortando
# por rama incorrecta y por cambios sin confirmar. Y si lo que falla es el sitio
# ya publicado es peor: publica, revierte y vuelve a empezar, con el sitio
# cambiando de versión y un respaldo nuevo cada vez.
#
# La regla:
#   - Un commit que se publicó y hubo que revertir no se vuelve a intentar.
#   - Uno que falló sin llegar a cambiar el código (el respaldo, el pull) sí se
#     reintenta, porque puede ser pasajero, pero sólo hasta FRENO_INTENTOS.
#
# El freno vale para ese commit y nada más: el siguiente merge a main se
# despliega como siempre. Para repetir el mismo commit se borra el archivo de
# estado, o se lanza deploy.sh a mano.
#
# Espera del script que lo carga: RUTA, RAMA, REGISTRO, FRENO_AMBIENTE (dev) y
# la función anotar.

FRENO_INTENTOS=3
FRENO_ESTADO="/var/lib/arcade/auto-deploy-${FRENO_AMBIENTE}.fallido"
FRENO_LLEVA=0
FRENO_LINEAS=0

# Cuántas veces ha fallado ya este commit. Lo deja en FRENO_LLEVA.
#   $1 = commit completo
freno_leer() {
    local sha='' intentos=''

    FRENO_LLEVA=0
    [ -f "$FRENO_ESTADO" ] || return 0

    read -r sha intentos < "$FRENO_ESTADO" || true
    [ "$sha" = "$1" ] || return 0

    case "$intentos" in
        # Si el archivo no se entiende, mejor no publicar solo que repetir un fallo.
        ''|*[!0-9]*) FRENO_LLEVA="$FRENO_INTENTOS" ;;
        *)           FRENO_LLEVA="$intentos" ;;
    esac
}

freno_echado() { [ "$FRENO_LLEVA" -ge "$FRENO_INTENTOS" ]; }

# Justo antes de lanzar deploy.sh: recuerda hasta dónde llegaba el registro,
# para saber después qué líneas son de este intento.
freno_marcar() {
    FRENO_LINEAS=0
    if [ -f "$REGISTRO" ]; then
        FRENO_LINEAS="$(wc -l < "$REGISTRO")"
    fi
}

# Tras un deploy fallido: apunta el fallo y anota qué va a pasar con el commit.
#   $1 = commit completo   $2 = commit corto
freno_fallo() {
    local lineas

    if [ "$(git -C "$RUTA" rev-parse HEAD)" = "$1" ]; then
        # El deploy falló y aun así el sitio se quedó en el commit nuevo.
        # deploy.sh revierte lo que falla después del pull, así que esto sólo
        # pasa si el proceso murió de golpe (un reinicio, falta de memoria) o
        # si la propia reversa no pudo devolver el código. El cron no lo va a
        # repetir, porque el sitio ya está en ese commit: lo que hace falta es
        # que alguien lo mire.
        anotar "ATENCIÓN: ${FRENO_AMBIENTE} quedó en $2 a medio desplegar y sin reversa: hay que revisarlo a mano"
        return 0
    fi

    # Lo que deploy.sh dejó en el registro durante este intento. El "|| true"
    # cubre el grep sin coincidencias, que con set -e abortaría el script.
    lineas="$(tail -n "+$((FRENO_LINEAS + 1))" "$REGISTRO" 2>/dev/null | grep "| ${FRENO_AMBIENTE} " || true)"

    mkdir -p "$(dirname "$FRENO_ESTADO")"

    case "$lineas" in
        *'FALLO ('*)
            echo "$1 $FRENO_INTENTOS" > "$FRENO_ESTADO"
            anotar "$2 se publicó y hubo que revertirlo: no se reintenta solo. Lo destraba un commit nuevo en ${RAMA}; para repetir este, borrar ${FRENO_ESTADO}"
            ;;
        *)
            FRENO_LLEVA=$((FRENO_LLEVA + 1))
            echo "$1 $FRENO_LLEVA" > "$FRENO_ESTADO"
            if freno_echado; then
                anotar "$2 falló ${FRENO_LLEVA} veces sin llegar a cambiar el código: no se reintenta solo. Lo destraba un commit nuevo en ${RAMA}; para repetir este, borrar ${FRENO_ESTADO}"
            else
                anotar "$2 falló sin llegar a cambiar el código (intento ${FRENO_LLEVA} de ${FRENO_INTENTOS}): se reintenta en el próximo ciclo"
            fi
            ;;
    esac
}

# Tras un deploy bueno ya no hay nada que recordar.
freno_soltar() { rm -f "$FRENO_ESTADO"; }
