<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Game;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** La ficha del jugador se refresca sola: el fragmento en vivo trae puestos al día. */
class FichaEnVivoTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_fragmento_trae_el_puesto_actualizado_sin_cache(): void
    {
        $evento = Event::create(['name' => 'Evento', 'status' => 'activo']);
        $juego = Game::create(['name' => 'Pac-Man', 'scoring_type' => Game::PUNTOS]);
        $estacion = $evento->stations()->create(['name' => 'Arcade 1', 'game_id' => $juego->id]);
        $ana = $evento->participants()->create(['name' => 'Ana', 'phone' => '60000001']);
        $beto = $evento->participants()->create(['name' => 'Beto', 'phone' => '60000002']);
        $op = User::factory()->create();

        $this->actingAs($op)->post(route('panel.estacion.puntaje', $estacion), ['code' => $ana->code, 'value' => '100']);
        $this->actingAs($op)->post(route('panel.estacion.puntaje', $estacion), ['code' => $beto->code, 'value' => '50']);

        $this->withCookie(Participant::COOKIE, $beto->token)->get(route('yo'))
            ->assertOk()
            ->assertSee('id="en-vivo"', false)
            ->assertSee('data-pos="2"', false);

        // Beto juega otra vez y supera a Ana: el fragmento ya lo refleja.
        $this->actingAs($op)->post(route('panel.estacion.puntaje', $estacion), ['code' => $beto->code, 'value' => '300']);

        $this->withCookie(Participant::COOKIE, $beto->token)->get(route('yo.en-vivo'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-pos="1"', false)
            ->assertSee('¡Vas primero!')
            ->assertDontSee('<html', false);
    }

    public function test_sin_ficha_el_fragmento_responde_401(): void
    {
        $this->get(route('yo.en-vivo'))->assertStatus(401);
    }

    public function test_quien_aun_no_jugo_aparece_sin_puesto(): void
    {
        $evento = Event::create(['name' => 'Evento', 'status' => 'activo']);
        $juego = Game::create(['name' => 'Galaga', 'scoring_type' => Game::PUNTOS]);
        $evento->stations()->create(['name' => 'Arcade 2', 'game_id' => $juego->id]);
        $p = $evento->participants()->create(['name' => 'Caro', 'phone' => '60000003']);

        $this->withCookie(Participant::COOKIE, $p->token)->get(route('yo.en-vivo'))
            ->assertOk()
            ->assertSee('data-pos=""', false)
            ->assertSee('Todavía no jugaste este juego');
    }
}
