<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Quien juega. Se registra desde el celular, queda con un código corto que le
 * dicta al operador y un token en la cookie para volver a su ficha.
 */
class Participant extends Model
{
    public const COOKIE = 'arcade_jugador';

    /** Sin 0/O ni 1/I/L: se dictan en voz alta en un lugar ruidoso. */
    private const ALFABETO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    protected $fillable = ['event_id', 'name', 'phone', 'code', 'token'];

    protected static function booted(): void
    {
        static::creating(function (Participant $p) {
            $p->token ??= Str::random(40);
            $p->code ??= static::codigoLibre($p->event_id);
            $p->phone = static::normalizarTelefono($p->phone);
        });
    }

    public static function codigoLibre(int $eventId): string
    {
        do {
            $codigo = '';
            for ($i = 0; $i < 4; $i++) {
                $codigo .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
            }
        } while (static::where('event_id', $eventId)->where('code', $codigo)->exists());

        return $codigo;
    }

    /**
     * Solo dígitos, y sin el 507 de Panamá: la misma persona escribe su número
     * con o sin prefijo según el día, y tiene que caer en el mismo registro.
     */
    public static function normalizarTelefono(string $telefono): string
    {
        $digitos = preg_replace('/\D+/', '', $telefono);

        if (strlen($digitos) === 11 && str_starts_with($digitos, '507')) {
            $digitos = substr($digitos, 3);
        }

        return $digitos ?: $telefono;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(TournamentEntry::class);
    }

    /** Duelos en los que participó, de cualquier lado. */
    public function duelos()
    {
        return GameMatch::where('status', 'jugado')
            ->where(fn ($q) => $q->where('participant1_id', $this->id)->orWhere('participant2_id', $this->id));
    }

    public function primerNombre(): string
    {
        return Str::before(trim($this->name), ' ');
    }

    public function telefonoCorto(): string
    {
        return '···'.substr($this->phone, -4);
    }
}
