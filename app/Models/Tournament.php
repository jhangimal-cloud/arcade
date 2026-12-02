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

    public const ELIMINACION = 'eliminacion';
    public const DOBLE = 'doble';
    public const GRUPOS = 'grupos';

    /** Formatos para torneos de duelo. Los de puntos o tiempo se clasifican por mejor marca. */
    public const FORMATOS = [
        self::ELIMINACION => 'Eliminación simple',
        self::DOBLE       => 'Doble eliminación',
        self::GRUPOS      => 'Grupos y eliminatoria',
    ];

    protected $fillable = ['event_id', 'game_id', 'name', 'type', 'formato', 'grupo_tamano', 'clasifican', 'status', 'finished_at', 'podio_at'];

    protected $casts = ['finished_at' => 'datetime', 'podio_at' => 'datetime'];

    /** @var array<string,int>|null */
    private ?array $rondas = null;

    /** El mismo valor por defecto que la base, para que una instancia recién creada ya sepa en qué estado está. */
    protected $attributes = ['status' => self::INSCRIPCION, 'formato' => self::ELIMINACION];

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
        return $this->rondasDe(GameMatch::GANADORES);
    }

    /** Rondas de cada llave del cuadro, calculadas una vez por petición. */
    public function rondasDe(string $llave): int
    {
        $this->rondas ??= GameMatch::where('tournament_id', $this->id)
            ->selectRaw('llave, MAX(round) as rondas')->groupBy('llave')
            ->pluck('rondas', 'llave')->map(fn ($r) => (int) $r)->all();

        return $this->rondas[$llave] ?? 0;
    }

    public function olvidarRondas(): void
    {
        $this->rondas = null;
    }

    /** Todos los cruces con sus jugadores y el propio torneo ya colgado, para pintar el cuadro sin consultas de más. */
    public function crucesParaCuadro()
    {
        return $this->matches()->with('participant1', 'participant2', 'winner')->get()
            ->each(fn (GameMatch $m) => $m->setRelation('tournament', $this));
    }

    /** Puesto => nombres (el tercero puede ser compartido), para el podio. */
    public function podio(): array
    {
        $podio = [1 => [], 2 => [], 3 => []];
        foreach ($this->entries()->with('participant')->whereBetween('final_position', [1, 3])->orderBy('final_position')->get() as $e) {
            $podio[$e->final_position][] = $e->participant->name;
        }

        return $podio;
    }

    public function formatoLegible(): string
    {
        if (! $this->esDuelo()) {
            return 'Mejor marca';
        }

        $texto = self::FORMATOS[$this->formato] ?? $this->formato;

        return $this->formato === self::GRUPOS
            ? "$texto · grupos de {$this->grupo_tamano}, pasan {$this->clasifican}"
            : $texto;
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
