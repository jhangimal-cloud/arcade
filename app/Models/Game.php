<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Un juego del catálogo. El tipo de puntuación decide cómo se ordena el
 * ranking y qué anota el operador: puntos (mayor gana), tiempo (menor gana) o
 * duelo (se registra quién ganó, no un número).
 */
class Game extends Model
{
    public const PUNTOS = 'high_score';
    public const TIEMPO = 'low_time';
    public const DUELO  = 'versus';

    public const TIPOS = [
        self::PUNTOS => 'Mayor puntaje gana',
        self::TIEMPO => 'Menor tiempo gana',
        self::DUELO  => 'Duelo uno contra uno',
    ];

    protected $fillable = ['name', 'slug', 'platform', 'scoring_type', 'unit', 'description', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected $attributes = ['is_active' => true, 'unit' => 'puntos'];

    protected static function booted(): void
    {
        static::creating(function (Game $game) {
            $game->slug ??= static::slugLibre($game->name);
        });
    }

    public static function slugLibre(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'juego';
        $slug = $base;
        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    public function stations(): HasMany
    {
        return $this->hasMany(Station::class);
    }

    public function esTiempo(): bool
    {
        return $this->scoring_type === self::TIEMPO;
    }

    public function esDuelo(): bool
    {
        return $this->scoring_type === self::DUELO;
    }

    public function tipoLegible(): string
    {
        return self::TIPOS[$this->scoring_type] ?? $this->scoring_type;
    }

    /**
     * Cómo se enseña un valor guardado: puntos con separador de miles, o
     * tiempo en m:ss.cc a partir de los milisegundos.
     */
    public function formatear(?int $valor): string
    {
        if ($valor === null) {
            return '—';
        }

        if ($this->esTiempo()) {
            $min = intdiv($valor, 60000);
            $seg = intdiv($valor % 60000, 1000);
            $cent = intdiv($valor % 1000, 10);

            return $min > 0
                ? sprintf('%d:%02d.%02d', $min, $seg, $cent)
                : sprintf('%d.%02d s', $seg, $cent);
        }

        return number_format($valor, 0, ',', '.').($this->unit && $this->unit !== 'puntos' ? ' '.$this->unit : '');
    }

    /**
     * Lo que escribe el operador, a lo que se guarda. Para tiempo acepta
     * "1:23.45", "83.45" o "83" (segundos) y devuelve milisegundos. Null si no
     * se entiende.
     */
    public function interpretar(string $texto): ?int
    {
        $texto = trim(str_replace(',', '.', $texto));

        if ($texto === '') {
            return null;
        }

        if (! $this->esTiempo()) {
            $limpio = preg_replace('/[^\d]/', '', $texto);

            return $limpio === '' ? null : (int) $limpio;
        }

        if (preg_match('/^(?:(\d+):)?(\d+(?:\.\d{1,3})?)$/', $texto, $m)) {
            $min = (int) ($m[1] ?: 0);
            $seg = (float) $m[2];

            return (int) round(($min * 60 + $seg) * 1000);
        }

        return null;
    }
}
