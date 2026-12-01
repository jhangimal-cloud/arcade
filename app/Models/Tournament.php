<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournament extends Model
{
    public const INSCRIPCION = 'inscripcion';
    public const EN_CURSO    = 'en_curso';
    public const FINALIZADO  = 'finalizado';

    protected $fillable = ['event_id', 'game_id', 'name', 'type', 'status'];

    /** El mismo valor por defecto que la base, para que una instancia recién creada ya sepa en qué estado está. */
    protected $attributes = ['status' => self::INSCRIPCION];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(TournamentEntry::class)->orderBy('seed');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(GameMatch::class)->orderBy('round')->orderBy('position');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function esDuelo(): bool
    {
        return $this->type === Game::DUELO;
    }

    public function enInscripcion(): bool
    {
        return $this->status === self::INSCRIPCION;
    }

    public function enCurso(): bool
    {
        return $this->status === self::EN_CURSO;
    }

    public function finalizado(): bool
    {
        return $this->status === self::FINALIZADO;
    }

    public function estadoLegible(): string
    {
        return [
            self::INSCRIPCION => 'Inscripción abierta',
            self::EN_CURSO    => 'En curso',
            self::FINALIZADO  => 'Finalizado',
        ][$this->status] ?? $this->status;
    }

    public function totalRondas(): int
    {
        return (int) $this->matches()->max('round');
    }

    public static function nombreRonda(int $ronda, int $total): string
    {
        $faltan = $total - $ronda;

        return match ($faltan) {
            0 => 'Final',
            1 => 'Semifinales',
            2 => 'Cuartos de final',
            default => "Ronda $ronda",
        };
    }
}
