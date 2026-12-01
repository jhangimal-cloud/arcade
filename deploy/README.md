# Deploy de Arcade

## Uso

```bash
sudo /var/www/arcade-dev/deploy/deploy.sh dev     # rama main
sudo /var/www/arcade-prod/deploy/deploy.sh prod   # rama main
```

Requiere root: ajusta propietarios de `storage` y `bootstrap/cache`, que quedan
en root si `artisan` o `composer` se ejecutan con ese usuario, y reinicia el
worker de colas.

## Qué hace, en orden

1. Exige el working tree limpio y la rama correcta. Si no, aborta sin tocar nada.
2. Guarda el commit actual para poder volver.
3. Respalda la base de datos en `/var/backups/arcade-<ambiente>/` con permisos 600.
4. `git pull --ff-only` de la rama del ambiente.
5. `composer install` (en prod con `--no-dev`; en dev se conservan las dependencias de desarrollo).
6. `php artisan migrate --force`. **Nunca ejecuta seeders.**
7. Limpia y regenera las cachés de config, rutas y vistas.
8. Deja `bootstrap/cache/config.php` y `.env` en 600 y propiedad del usuario del
   ambiente (`arcade-dev` o `arcade-prod`, cada sitio con el suyo).
9. Reinicia `arcade-<ambiente>-queue` y comprueba que volvió a arrancar.
10. Comprueba que el sitio responde 200, 301 o 302.
11. Si no responde, vuelve al commit del paso 2, rehace dependencias y cachés,
    reinicia el worker y anota el fallo.

Cada ejecución queda registrada en `/var/log/arcade/deploy.log` con fecha,
commit previo, commit nuevo y resultado.

## Códigos de salida

| Código | Significado |
|--------|-------------|
| 0 | Todo bien. |
| 1 | Abortado antes de tocar nada, o desplegado, fallido y revertido. |
| 2 | El sitio quedó desplegado y sirviendo, pero el worker de colas no se reinició. |

El 2 no es una reversa: el código está publicado y la web funciona. Lo que no se
puede dar por bueno es la cola.

## Por qué se reinicia el worker

El worker de colas es un proceso de larga vida que cargó las clases al arrancar.
Después de un deploy sigue ejecutando el código anterior, así que un job nuevo
—o uno que cambió de forma— falla al deserializarse.

El síntoma es de los peores que hay: la web responde que el correo salió, el
trabajo revienta en segundo plano, y nadie se entera hasta que el cliente
reclama. Pasó dos veces antes de automatizar esto, con la notificación de
Mailgun y con la de WhatsApp.

`systemctl restart` manda SIGTERM, que Laravel atiende con gracia: termina el
trabajo que tenga entre manos y sale. systemd lo levanta por `Restart=always`.

## Límite conocido de la reversa

La reversa devuelve el **código**, no la base de datos. Si una migración alteró
datos, hay que restaurar a mano el respaldo que el propio script dejó anotado en
el log. Revertir migraciones automáticamente puede destruir datos, así que se
deja como decisión humana.

## Correr las pruebas después de un deploy

Hay que limpiar antes la caché de configuración:

```bash
sudo -u arcade-dev php artisan config:clear
sudo -u arcade-dev php artisan test
sudo -u arcade-dev php artisan config:cache   # dejarla como estaba
```

Con la configuración compilada, Laravel ignora los `env` de `phpunit.xml`, entre
ellos `DB_DATABASE=arcade_test`. Las pruebas apuntarían a la base de
desarrollo y `RefreshDatabase` la borraría.

No llega a pasar: el guardia de `tests/TestCase.php` aborta la tanda al ver que
la base no parece de pruebas. Pero el resultado es una batería entera en rojo
que no tiene nada que ver con el código, y conviene saber por qué.

## Auto-deploy

Sólo en DEV. `auto-deploy-dev.sh` consulta `origin/main` cada dos minutos
desde `/etc/cron.d/arcade-dev-deploy` y lanza el deploy cuando la rama avanza.
Usa `flock`, de modo que dos ejecuciones no se solapan.

Se prefirió el sondeo a un webhook de GitHub porque el mismo droplet sirve
producción: un endpoint de despliegue accesible desde internet añade superficie
de ataque y obliga a conceder permisos de git, composer y `chown` al usuario del
servidor web. El sondeo sólo abre conexiones salientes.

Distingue los tres códigos de salida en su propio registro,
`/var/log/arcade/auto-deploy-dev.log`, para que un worker que no levanta no se
lea como una reversa.

## Auto-deploy de producción

`auto-deploy-prod.sh` publica en producción cuando `main` avanza, desde
`/etc/cron.d/arcade-prod-deploy`. **La autorización es el merge**: sólo quien
puede mergear en GitHub puede publicar.

De eso se sigue un requisito que no es opcional: **la llave de despliegue del
droplet tiene que ser de sólo lectura**. Si pudiera escribir en `main`, quien
comprometiera el servidor podría empujar un commit y hacer que el propio
servidor lo publicara en producción. Se quita desde GitHub, en *Settings → Deploy
keys*, dejando sin marcar «Allow write access».

No es una copia del de DEV. Antes de publicar exige tres cosas, en este orden:

1. Que **DEV haya desplegado ese mismo commit con éxito**, según
   `deploy.log`. No basta con que DEV esté hoy en ese commit: tiene que haber
   llegado ahí por un deploy limpio.
2. Que lleve **al menos diez minutos** sirviéndolo (`DEPLOY_REPOSO_MINUTOS`).
   Es el margen para que un fallo se note mirando el sitio de dev.
3. Que DEV **siga respondiendo** ahora mismo y siga en ese commit.

Si cualquiera falla, no publica, lo anota y vuelve a mirar al siguiente ciclo.
Así DEV sigue siendo el canario y no un espejo que se rompe a la vez.

Su registro es `/var/log/arcade/auto-deploy-prod.log`.

Para publicar algo sin esperar el reposo, el deploy a mano sigue disponible:

```bash
sudo /var/www/arcade-prod/deploy/deploy.sh prod
```

Mientras se trabaja en una rama que no es `main`, conviene pausar el cron: el
deploy abortaría cada dos minutos por rama incorrecta y llenaría el registro.

```bash
mv /etc/cron.d/arcade-dev-deploy /root/arcade-dev-deploy.pausado   # pausar
mv /root/arcade-dev-deploy.pausado /etc/cron.d/arcade-dev-deploy   # reanudar
```

## Planificador de tareas

El resumen semanal lo dispara el planificador de Laravel, que necesita su
propia entrada de cron en cada ambiente:

```
* * * * * root cd /var/www/arcade-prod && php artisan schedule:run >> /dev/null 2>&1
```

Corre cada minuto y Laravel decide qué toca. Hoy sólo hay una tarea:
`arcade:resumen-semanal`, los lunes a las 7:00 hora de Panamá.

Para ver las cifras sin enviar nada:

```bash
sudo -u arcade-prod php /var/www/arcade-prod/artisan arcade:resumen-semanal --mostrar
```

## Probar la reversa

```bash
DEPLOY_SIMULAR_FALLO=1 /var/www/arcade-dev/deploy/deploy.sh dev
```

Fuerza el fallo de la verificación final para ejercitar la reversa sin tumbar el
sitio.
