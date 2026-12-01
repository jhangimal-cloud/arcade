# Arcade

Registro de jugadores por QR, estadísticas, rankings en vivo y torneos para eventos con
consolas y máquinas arcade. Ver `CLAUDE.md` para el mapa de la aplicación.

## Puesta en marcha

```bash
composer install
cp .env.example .env && php artisan key:generate
# Configurar DB_* y ARCADE_MARCA en .env
php artisan migrate
php artisan arcade:usuario operador@correo.com "Nombre" --admin
```

Panel: `/panel/ingresar`. El flujo de un evento: crear evento → agregar estaciones → imprimir
QR → abrir la pantalla de cada estación en una tablet → la gente escanea y juega → la TV en
`/e/{slug}/tv`.
