<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Una consola o máquina física del evento, con un juego cargado. El QR impreso
 * en ella lleva al registro, y el operador anota desde su pantalla.
 */
class Station extends Model
{
    protected $fillable = ['event_id', 'game_id', 'name', 'token', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected $attributes = ['is_active' => true];

    protected static function booted(): void
    {
        static::creating(fn (Station $s) => $s->token ??= Str::random(32));
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function urlQr(): string
    {
        return route('qr.mostrar', $this->token);
    }
}
