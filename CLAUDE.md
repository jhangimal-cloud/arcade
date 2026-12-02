# Arcade — control de videojuegos para eventos

Aplicación aparte de DocuLegal e Invenza Cash. Es para el negocio del socio: alquiler de
consolas y máquinas arcade para eventos. La marca que ve el público sale de `ARCADE_MARCA`
en `.env` (no es un producto Invenza; el dominio `arcade.invenza.app` es solo hosting).

## Qué hace

- **Evento** → tiene **estaciones** (una consola o arcade con un juego cargado). Cada estación
  imprime un **QR** (`/panel/eventos/{id}/qr`).
- La gente escanea el QR, se registra con nombre y celular y queda con un **código de 4
  letras** (sin 0/O/1/I/L) y una cookie en su celular. En `/yo` ve su ficha: estadísticas,
  puesto por juego y torneos. Si pierde la cookie entra en `/entrar` con código + celular.
- El **operador** (usuario del panel) anota desde la tablet de la estación (`/panel/estacion/{id}`):
  código + marca, o dos códigos + ganador para juegos de duelo. No hay otra fuente de puntajes:
  las consolas no reportan nada.
- **Tres tipos de juego** (`games.scoring_type`): `high_score` (mayor gana), `low_time`
  (menor gana; `value` en milisegundos), `versus` (duelos; se guardan en `matches`).
- **Torneos**: duelo → tres formatos en `App\Services\Cuadro` (`tournaments.formato`):
  eliminación simple, doble eliminación (llaves W/L y gran final F a un partido, sin revancha) y
  grupos (llave G, todos contra todos) con eliminatoria automática al cerrar el último cruce de
  grupos. Un solo motor: cada cruce enlaza ganador (`next_match_id`) y, en doble, perdedor
  (`loser_next_match_id`); las casillas se cierran (`slotN_cerrado`) al resolverse su origen y un
  cruce con menos de dos jugadores se resuelve solo (descansos). Puntos/tiempo → mejor marca
  anotada con `tournament_id`, y "finalizar" fija puestos. `tests/Feature/FormatosDeTorneoTest`
  juega torneos completos al azar de 2 a 12 jugadores.
- **TV** (`/e/{slug}/tv`): pantalla grande que refresca por JSON y rota tarjetas.

## Convenciones

- Laravel 13, PHP 8.3, MariaDB. Código y comentarios en castellano; nombres de modelos en inglés.
- Sin colas (QUEUE_CONNECTION=sync) ni worker. Sin registro público de operadores: se crean con
  `php artisan arcade:usuario correo "Nombre" --admin`.
- Pruebas contra `arcade_test` (MariaDB): `./vendor/bin/phpunit`. `tests/TestCase.php` aborta si
  la base no contiene "test".
- Ranking y empates: `App\Services\Ranking`. Empate comparte puesto (1, 1, 3).
- Colores: `partials/tema` desde `config('arcade.colores')`; en `.env` SIEMPRE entre comillas
  (sin ellas el `#` se lee como comentario).
- DEV se despliega solo desde `main`; producción no existe todavía.
