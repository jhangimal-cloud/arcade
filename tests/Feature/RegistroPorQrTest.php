<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Game;
use App\Models\Participant;
use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** La gente escanea el QR de una consola, se registra y queda con su código. */
class RegistroPorQrTest extends TestCase
{
    use RefreshDatabase;

    private function estacion(string $estado = 'activo'): Station
    {
        $evento = Event::create(['name' => 'Fiesta ACME', 'status' => $estado]);
        $juego = Game::create(['name' => 'Pac-Man', 'scoring_type' => Game::PUNTOS]);

        return $evento->stations()->create(['name' => 'Arcade 1', 'game_id' => $juego->id]);
    }

    public function test_el_qr_abre_el_registro_del_evento(): void
    {
        $e = $this->estacion();

        $this->get(route('qr.mostrar', $e->token))->assertOk()->assertSee('Fiesta ACME')->assertSee('Pac-Man');
    }

    public function test_registrarse_crea_al_participante_con_codigo_y_lo_lleva_a_su_ficha(): void
    {
        $e = $this->estacion();

        $respuesta = $this->post(route('qr.registrar', $e->token), ['name' => 'Ana Pérez', 'phone' => '6000-1234'])
            ->assertRedirect(route('yo'))
            ->assertCookie(Participant::COOKIE);

        $p = Participant::first();
        $this->assertSame('Ana Pérez', $p->name);
        $this->assertSame('60001234', $p->phone);
        $this->assertSame(4, strlen($p->code));
        $this->assertDoesNotMatchRegularExpression('/[01OIL]/', $p->code);

        $this->withCookie(Participant::COOKIE, $p->token)->get(route('yo'))
            ->assertOk()->assertSee($p->code)->assertSee('Ana Pérez');
    }

    public function test_el_mismo_celular_no_se_duplica_en_el_evento(): void
    {
        $e = $this->estacion();
        $this->post(route('qr.registrar', $e->token), ['name' => 'Ana', 'phone' => '60001234']);
        $this->post(route('qr.registrar', $e->token), ['name' => 'Ana otra vez', 'phone' => '+507 6000 1234'])
            ->assertRedirect(route('yo'))
            ->assertSessionHas('status', 'Ya estabas registrado. ¡Bienvenido de vuelta!');

        $this->assertSame(1, Participant::count());
    }

    public function test_un_evento_finalizado_no_recibe_registros(): void
    {
        $e = $this->estacion('finalizado');

        $this->get(route('qr.mostrar', $e->token))->assertStatus(410)->assertSee('ya terminó');
        $this->post(route('qr.registrar', $e->token), ['name' => 'Ana', 'phone' => '60001234'])->assertStatus(410);
    }

    public function test_recupera_su_ficha_con_codigo_y_celular(): void
    {
        $e = $this->estacion();
        $p = $e->event->participants()->create(['name' => 'Ana', 'phone' => '60001234']);

        $this->post(route('recuperar.enviar'), ['code' => strtolower($p->code), 'phone' => '1234'])
            ->assertRedirect(route('yo'))->assertCookie(Participant::COOKIE, $p->token);

        $this->post(route('recuperar.enviar'), ['code' => $p->code, 'phone' => '9999'])
            ->assertSessionHasErrors('code');
    }

    public function test_sin_ficha_en_el_celular_manda_a_entrar(): void
    {
        $this->get(route('yo'))->assertRedirect(route('recuperar'));
    }
}
