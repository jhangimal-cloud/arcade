<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $fillable = ['name', 'slug', 'venue', 'starts_at', 'ends_at', 'status'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    protected $attributes = ['status' => 'activo'];

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            if (blank($event->slug)) {
                $base = Str::slug($event->name) ?: 'evento';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                    $slug = "$base-$i";
                }
                $event->slug = $slug;
            }
        });
    }

    public function stations(): HasMany
    {
        return $this->hasMany(Station::class)->orderBy('name');
    }

    /**
     * Juegos del evento a través de sus estaciones. Sirve al enlace de rutas
     * anidadas (/e/{evento}/juego/{juego}); para listar sin repetidos, juegos().
     */
    public function games(): HasManyThrough
    {
        return $this->hasManyThrough(Game::class, Station::class, 'event_id', 'id', 'id', 'game_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(GameMatch::class);
    }

    public function tournaments(): HasMany
    {
        return $this->hasMany(Tournament::class)->latest();
    }

    /** Juegos presentes en el evento, por las estaciones que tiene. */
    public function juegos(): Collection
    {
        return $this->stations()->with('game')->get()->pluck('game')->unique('id')->sortBy('name')->values();
    }

    public function estaActivo(): bool
    {
        return $this->status === 'activo';
    }

    public function estadoLegible(): string
    {
        return ['borrador' => 'Borrador', 'activo' => 'Activo', 'finalizado' => 'Finalizado'][$this->status] ?? $this->status;
    }
}
