<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un duelo. Suelto (tournament_id nulo) o parte de un cuadro, donde round y
 * position lo ubican y next_match/next_slot dicen a dónde avanza el ganador.
 */
class GameMatch extends Model
{
    protected $table = 'matches';

    public const GANADORES = 'W';
    public const PERDEDORES = 'L';
    public const GRAN_FINAL = 'F';
    public const GRUPO = 'G';

    protected $fillable = [
        'event_id', 'game_id', 'station_id', 'tournament_id', 'llave', 'grupo', 'round', 'position',
        'participant1_id', 'participant2_id', 'slot1_cerrado', 'slot2_cerrado', 'winner_id',
        'next_match_id', 'next_slot', 'loser_next_match_id', 'loser_next_slot', 'status', 'recorded_by',
    ];

    protected $casts = ['slot1_cerrado' => 'boolean', 'slot2_cerrado' => 'boolean'];

    protected $attributes = ['llave' => self::GANADORES, 'status' => 'pendiente', 'slot1_cerrado' => false, 'slot2_cerrado' => false];

    public function participant1(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'participant1_id');
    }

    public function participant2(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'participant2_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'winner_id');
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function next(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'next_match_id');
    }

    public function loserNext(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'loser_next_match_id');
    }

    /** Un hueco que se resolvió sin nadie: no se enseña en ninguna parte. Uno pendiente sin jugadores todavía sí: es "por definir". */
    public function vacio(): bool
    {
        return $this->jugado() && ! $this->participant1_id && ! $this->participant2_id;
    }

    /** Descanso: uno pasó solo porque del otro lado no vino nadie. */
    public function descanso(): bool
    {
        return $this->jugado() && (! $this->participant1_id || ! $this->participant2_id);
    }

    /** Cómo se llama este cruce en pantalla: «Semifinales», «Perdedores · Ronda 2», «Grupo A · Jornada 1». */
    public function etiqueta(): string
    {
        $torneo = $this->tournament;

        if (! $torneo) {
            return 'Duelo';
        }

        return match ($this->llave) {
            self::GRUPO      => 'Grupo '.chr(64 + (int) $this->grupo).' · Jornada '.$this->round,
            self::GRAN_FINAL => 'Gran final',
            self::PERDEDORES => $this->round === $torneo->rondasDe(self::PERDEDORES) ? 'Final de perdedores' : 'Perdedores · Ronda '.$this->round,
            default          => $torneo->formato === Tournament::DOBLE
                ? ($this->round === $torneo->rondasDe(self::GANADORES) ? 'Final de ganadores' : 'Ganadores · '.Tournament::nombreRonda($this->round, $torneo->rondasDe(self::GANADORES)))
                : Tournament::nombreRonda($this->round, $torneo->rondasDe(self::GANADORES)),
        };
    }

    public function jugado(): bool
    {
        return $this->status === 'jugado';
    }

    /** Listo para jugarse: tiene a los dos y aún no se anotó. */
    public function listo(): bool
    {
        return ! $this->jugado() && $this->participant1_id && $this->participant2_id;
    }

    public function perdedorId(): ?int
    {
        if (! $this->winner_id) {
            return null;
        }

        return $this->winner_id === $this->participant1_id ? $this->participant2_id : $this->participant1_id;
    }
}
