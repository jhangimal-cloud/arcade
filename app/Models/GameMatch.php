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

    protected $fillable = [
        'event_id', 'game_id', 'station_id', 'tournament_id', 'round', 'position',
        'participant1_id', 'participant2_id', 'winner_id', 'next_match_id', 'next_slot', 'status', 'recorded_by',
    ];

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
